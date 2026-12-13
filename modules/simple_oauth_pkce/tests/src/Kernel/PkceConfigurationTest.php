<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_pkce\Kernel;

// cspell:ignore mandatroy
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Form\FormState;
use Drupal\simple_oauth_21\Controller\OAuth21ComplianceController;
use Drupal\simple_oauth_pkce\Form\PkceSettingsForm;
use Drupal\consumers\Entity\Consumer;
use Drupal\simple_oauth_pkce\Service\PkceSettingsService;
use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests the PKCE settings, their validation and the global request policy.
 */
#[Group('simple_oauth_pkce')]
#[RunTestsInSeparateProcesses]
final class PkceConfigurationTest extends EntityKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'file',
    'image',
    'options',
    'consumers',
    'simple_oauth',
    'simple_oauth_21',
    'simple_oauth_pkce',
    'serialization',
  ];

  /**
   * The PKCE settings service.
   *
   * @var \Drupal\simple_oauth_pkce\Service\PkceSettingsService
   */
  private PkceSettingsService $pkceSettings;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['simple_oauth_pkce']);
    $this->pkceSettings = $this->container->get('simple_oauth_pkce.settings');
  }

  /**
   * Runs the PKCE scenarios in order on one Drupal environment.
   */
  public function testPkce(): void {
    $this->doInstalledDefaultsRejectChallengeWithoutMethod();
    $this->doInvalidEnforcementFallsBackToMandatory();
    $this->doEnforcementValidation();
    $this->doGlobalRequestPolicy();
    $this->doGlobalPolicyRejectsMalformedParameters();
    $this->doSettingsSaveInvalidatesOnlyTaggedCaches();
  }

  /**
   * Tests that the installed defaults reject a challenge without a method.
   *
   * RFC 7636 treats an omitted code_challenge_method as plain, which the
   * default configuration does not enable.
   *
   * Needs: the installed simple_oauth_pkce.settings defaults.
   * Leaves: Nothing that later helpers use.
   */
  protected function doInstalledDefaultsRejectChallengeWithoutMethod(): void {
    $request = Request::create('/oauth/authorize', 'GET', [
      'response_type' => 'code',
      'code_challenge' => 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
    ]);
    $request->attributes->set('_route', 'oauth2_token.authorize');
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    $this->container->get('simple_oauth_pkce.policy_subscriber')->onRequest($event);

    $this->assertTrue($event->hasResponse());
    $response = $event->getResponse();
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_request', json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR)['error']);
  }

  /**
   * Tests that a malformed stored policy cannot make PKCE optional.
   *
   * Needs: the settings service from setUp().
   * Leaves: a NULL enforcement value in simple_oauth_pkce.settings.
   */
  protected function doInvalidEnforcementFallsBackToMandatory(): void {
    foreach (['mandatroy', '', 'OPTIONAL', ' optional ', NULL] as $value) {
      $case = sprintf("Case stored %s", var_export($value, TRUE));
      $this->config('simple_oauth_pkce.settings')->set('enforcement', $value)->save();
      $stored = $this->config('simple_oauth_pkce.settings')->getRawData();
      $this->assertSame('mandatory', $this->pkceSettings->getEnforcementLevel(), "$case: enforcement falls back to mandatory.");
      $this->assertSame($stored, $this->config('simple_oauth_pkce.settings')->getRawData(), "$case: stored settings stay unchanged.");
    }
    // Runtime overrides can supply types that configuration saves reject.
    foreach ([FALSE, 0, []] as $value) {
      $case = sprintf("Case override %s", var_export($value, TRUE));
      $config = $this->createMock(ImmutableConfig::class);
      $config->method('get')->with('enforcement')->willReturn($value);
      $factory = $this->createMock(ConfigFactoryInterface::class);
      $factory->method('get')->with('simple_oauth_pkce.settings')->willReturn($config);
      $settings = new PkceSettingsService($factory);
      $this->assertSame('mandatory', $settings->getEnforcementLevel(), "$case: enforcement falls back to mandatory.");
    }
  }

  /**
   * Tests that schema and form validation reject unknown enforcement levels.
   *
   * Needs: simple_oauth_pkce.settings stored.
   * Leaves: Nothing that later helpers use.
   */
  protected function doEnforcementValidation(): void {
    $data = $this->config('simple_oauth_pkce.settings')->getRawData();
    $typed_config = $this->container->get('config.typed');
    $form = PkceSettingsForm::create($this->container);
    foreach (['mandatory', 'optional', 'disabled', 'mandatroy', ''] as $level) {
      $case = "Case '$level'";
      $valid = in_array($level, ['mandatory', 'optional', 'disabled'], TRUE);
      $data['enforcement'] = $level;
      $violations = $typed_config->createFromNameAndData('simple_oauth_pkce.settings', $data)->validate();
      $this->assertSame($valid, $violations->count() === 0, "$case: schema validation result.");
      $state = (new FormState())->setValues([
        'enforcement' => $level,
        's256_enabled' => TRUE,
        'plain_enabled' => TRUE,
      ]);
      $elements = $form->buildForm([], $state);
      $form->validateForm($elements, $state);
      $this->assertSame(!$valid, isset($state->getErrors()['enforcement']), "$case: form validation result.");
    }
  }

  /**
   * Tests the authorization and token policy before controller processing.
   *
   * Needs: the policy subscriber service.
   * Leaves: enforcement 'disabled' with both challenge methods disabled.
   */
  protected function doGlobalRequestPolicy(): void {
    /** @var array<int, array{string, bool, bool, string, array<string, string>, int|null}> $cases */
    $cases = [
      ['mandatory', TRUE, TRUE, 'authorize', [], 400],
      ['mandatroy', TRUE, TRUE, 'authorize', [], 400],
      ['optional', TRUE, TRUE, 'authorize', [], NULL],
      ['disabled', FALSE, FALSE, 'authorize', [], NULL],
      [
        'mandatory', TRUE, FALSE, 'authorize',
        ['code_challenge' => 'challenge', 'code_challenge_method' => 'plain'],
        400,
      ],
      [
        'mandatory', FALSE, TRUE, 'authorize',
        ['code_challenge' => 'challenge', 'code_challenge_method' => 'S256'],
        400,
      ],
      [
        'mandatory', TRUE, FALSE, 'authorize',
        ['code_challenge' => 'challenge', 'code_challenge_method' => 'S256'],
        NULL,
      ],
      [
        'optional', TRUE, TRUE, 'authorize',
        ['code_challenge' => 'challenge', 'code_challenge_method' => 'unsupported'],
        400,
      ],
      ['mandatory', TRUE, TRUE, 'token', [], 400],
      ['mandatroy', TRUE, TRUE, 'token', [], 400],
      ['mandatory', TRUE, TRUE, 'token', ['code_verifier' => 'valid-verifier'], NULL],
      ['optional', TRUE, TRUE, 'token', [], NULL],
      ['disabled', FALSE, FALSE, 'token', [], NULL],
    ];
    $subscriber = $this->container->get('simple_oauth_pkce.policy_subscriber');
    foreach ($cases as $index => [$level, $s256, $plain, $endpoint, $parameters, $status]) {
      $case = "Case $index ($level, $endpoint)";
      $this->config('simple_oauth_pkce.settings')
        ->set('enforcement', $level)
        ->set('s256_enabled', $s256)
        ->set('plain_enabled', $plain)
        ->save();
      $parameters += $endpoint === 'authorize'
        ? ['response_type' => 'code']
        : ['grant_type' => 'authorization_code'];
      $request = Request::create('/oauth/' . $endpoint, $endpoint === 'authorize' ? 'GET' : 'POST', $parameters);
      $request->attributes->set('_route', 'oauth2_token.' . $endpoint);
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onRequest($event);
      $actual = $event->hasResponse() ? $event->getResponse()->getStatusCode() : NULL;
      $this->assertSame($status, $actual, "$case: response status, or NULL when the request continues.");
    }
  }

  /**
   * Tests malformed PKCE values under each global policy with a web client.
   *
   * Needs: the routes of simple_oauth.
   * Leaves: the consumer entity schema, a confidential consumer, and
   *   enforcement 'disabled' with both challenge methods enabled.
   */
  protected function doGlobalPolicyRejectsMalformedParameters(): void {
    $this->installEntitySchema('consumer');
    $consumer = Consumer::create([
      'label' => 'Global PKCE policy client',
      'client_id' => 'global-pkce-policy-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
    ]);
    $consumer->save();
    $challenge = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    /** @var array<int, array{string, array<string, mixed>, bool}> $cases */
    $cases = [
      ['authorize', ['code_challenge' => []], TRUE],
      ['authorize', ['code_challenge' => [$challenge]], TRUE],
      ['authorize', ['code_challenge' => ['nested' => [$challenge]]], TRUE],
      ['authorize', ['code_challenge' => $challenge, 'code_challenge_method' => []], TRUE],
      ['authorize', ['code_challenge' => $challenge, 'code_challenge_method' => ['S256']], TRUE],
      ['token', ['code_verifier' => []], TRUE],
      ['token', ['code_verifier' => [$challenge]], TRUE],
      ['token', ['code_verifier' => ['nested' => [$challenge]]], TRUE],
      ['authorize', ['code_challenge' => $challenge, 'code_challenge_method' => 'S256'], FALSE],
      ['authorize', ['code_challenge' => $challenge, 'code_challenge_method' => 'plain'], FALSE],
      ['token', ['code_verifier' => $challenge], FALSE],
    ];
    $subscriber = $this->container->get('simple_oauth_pkce.policy_subscriber');
    $route_provider = $this->container->get('router.route_provider');
    $router = $this->container->get('router.no_access_checks');

    foreach (['mandatory', 'optional', 'disabled'] as $level) {
      $this->config('simple_oauth_pkce.settings')
        ->set('enforcement', $level)
        ->set('s256_enabled', TRUE)
        ->set('plain_enabled', TRUE)
        ->save();
      foreach ($cases as $index => [$endpoint, $parameters, $malformed]) {
        $parameters += [
          'client_id' => $consumer->getClientId(),
          'redirect_uri' => 'https://example.com/callback',
        ];
        $parameters += $endpoint === 'authorize'
          ? ['response_type' => 'code']
          : ['grant_type' => 'authorization_code'];
        $route = $route_provider->getRouteByName('oauth2_token.' . $endpoint);
        $request = Request::create($route->getPath(), $endpoint === 'authorize' ? 'GET' : 'POST', $parameters);
        $router->getContext()->fromRequest($request);
        $request->attributes->add($router->matchRequest($request));
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onRequest($event);
        $case = "Case '$level/$endpoint/$index'";
        $this->assertSame($malformed && $level !== 'disabled', $event->hasResponse(), $case);
        if ($event->hasResponse()) {
          $response = $event->getResponse();
          $this->assertSame(400, $response->getStatusCode(), $case);
          $error = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
          $this->assertSame('invalid_request', $error['error'], $case);
          $this->assertTrue($response->headers->hasCacheControlDirective('no-store'), $case);
          $this->assertSame('no-cache', $response->headers->get('Pragma'), $case);
        }
      }
    }
  }

  /**
   * Tests that a settings save does not flush unrelated caches or services.
   *
   * Needs: the compliance dashboard controller of simple_oauth_21.
   * Leaves: enforcement 'disabled' with both challenge methods disabled, and
   *   cache entries in cache.default.
   */
  protected function doSettingsSaveInvalidatesOnlyTaggedCaches(): void {
    $build = OAuth21ComplianceController::create($this->container)->display();
    $cache = $this->container->get('cache.default');
    $cache->set('dashboard', $build, -1, $build['#cache']['tags']);
    $cache->set('unrelated', 'keep');
    $routes = $this->container->get('router.route_provider');
    $form = PkceSettingsForm::create($this->container);
    $state = (new FormState())->setValues([
      'enforcement' => 'disabled',
      's256_enabled' => FALSE,
      'plain_enabled' => FALSE,
    ]);
    $elements = [];
    $form->submitForm($elements, $state);
    $this->assertFalse($cache->get('dashboard'));
    $this->assertSame('keep', $cache->get('unrelated')->data);
    $this->assertSame($routes, $this->container->get('router.route_provider'));
    $this->assertSame($this->pkceSettings, $this->container->get('simple_oauth_pkce.settings'));
  }

}
