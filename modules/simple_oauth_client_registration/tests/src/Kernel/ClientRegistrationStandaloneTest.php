<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_client_registration\Kernel;

use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Form\FormState;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth_client_registration\Controller\ClientRegistrationController;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;
use Drupal\simple_oauth_client_registration\Form\ClientRegistrationSettingsForm;
use Drupal\simple_oauth_client_registration\RegistrationType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tests actual registration installation without optional metadata integration.
 */
#[Group('simple_oauth_client_registration')]
#[RunTestsInSeparateProcesses]
final class ClientRegistrationStandaloneTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'file', 'image', 'options', 'serialization', 'consumers',
    'simple_oauth', 'simple_oauth_21',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installEntitySchema('file');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_token');
    $this->installConfig(['system', 'simple_oauth']);
    Role::create(['id' => 'authenticated', 'label' => 'Authenticated'])->save();
  }

  /**
   * Tests installation and management do not install or configure metadata.
   */
  public function testStandaloneInstallationAndManagement(): void {
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);
    $this->assertFalse($this->container->get('module_handler')->moduleExists('simple_oauth_server_metadata'));
    $this->assertFalse($this->container->has('simple_oauth_server_metadata.endpoint_discovery'));
    $storage = $this->container->get('config.storage');
    $this->assertFalse($storage->exists('simple_oauth_server_metadata.settings'));
    $generator = $this->createMock(UrlGeneratorInterface::class);
    $generator->method('generateFromRoute')->willReturn('https://example.org/oauth/register');
    $this->container->set('url_generator', $generator);
    $controller = ClientRegistrationController::create($this->container);
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}'));
    $this->assertSame(201, $response->getStatusCode(), $response->getContent());
    $data = json_decode($response->getContent(), TRUE);
    // Disabling new registrations must leave existing clients manageable.
    $this->config('simple_oauth_client_registration.settings')->set('registration_access', 'disabled')->save();
    foreach (['GET' => 200, 'PUT' => 200, 'DELETE' => 204] as $method => $status) {
      $request = Request::create('/oauth/register/' . $data['client_id'], $method, content: '{"client_name":"Standalone edit"}');
      $request->headers->set('Authorization', 'Bearer ' . $data['registration_access_token']);
      $request->attributes->set('_route', 'simple_oauth_client_registration.manage');
      $response = $controller->manage($request, $data['client_id']);
      $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response);
      $this->container->get('event_dispatcher')->dispatch($event, KernelEvents::RESPONSE);
      $this->assertSame($status, $response->getStatusCode(), $response->getContent());
      $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
    $this->assertFalse($storage->exists('simple_oauth_server_metadata.settings'));
    $this->assertFalse($this->container->get('module_handler')->moduleExists('simple_oauth_server_metadata'));
    $this->assertFalse($this->container->get('simple_oauth_client_registration.service.token')->validateRegistrationAccessToken($data['client_id'], $data['registration_access_token']));
  }

  /**
   * Tests that the installation marks each existing consumer as manual.
   */
  public function testInstallationKeepsExistingConsumersManual(): void {
    $consumer = Consumer::create(['client_id' => 'site_app', 'label' => 'Site app']);
    $consumer->save();
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);

    $consumer = $this->container->get('entity_type.manager')->getStorage('consumer')->loadUnchanged($consumer->id());
    $this->assertInstanceOf(Consumer::class, $consumer);
    $this->assertSame(RegistrationType::Manual->value, $consumer->get(RegistrationType::FIELD)->value);
    $this->assertTrue(RegistrationType::isManual($consumer));
  }

  /**
   * Tests the registration endpoint follows the registration access setting.
   */
  public function testRegistrationAccessSetting(): void {
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);
    Role::create(['id' => 'registrar', 'label' => 'Registrar', 'permissions' => ['register oauth clients']])->save();
    $registrar = User::create(['name' => 'registrar', 'roles' => ['registrar']]);
    $registrar->save();
    $anonymous = new AnonymousUserSession();
    $allowed = $this->createMock(TokenAuthUserInterface::class);
    $allowed->method('hasPermission')->willReturnMap([['register oauth clients', TRUE]]);
    $denied = $this->createMock(TokenAuthUserInterface::class);
    $denied->method('hasPermission')->willReturn(FALSE);
    $config = $this->config('simple_oauth_client_registration.settings');
    $this->assertSame('open', $config->get('registration_access'));

    $cases = [
      ['open', $anonymous, 201],
      ['open', $registrar, 201],
      ['permission', $anonymous, 401],
      ['permission', $registrar, 401],
      ['permission', $denied, 403],
      ['permission', $allowed, 201],
      ['disabled', $anonymous, 403],
      ['disabled', $registrar, 403],
      ['disabled', $allowed, 403],
    ];
    foreach ($cases as [$access, $account, $status]) {
      $config->set('registration_access', $access)->save();
      $this->container->get('current_user')->setAccount($account);
      $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
      ];
      $request = Request::create('/oauth/register', 'POST', server: $server, content: '{"redirect_uris":["https://example.org/callback"]}');
      if ($account === $registrar) {
        $options = $this->container->get('session_configuration')->getOptions($request);
        $request->cookies->set($options['name'], 'session');
      }
      $response = $this->container->get('http_kernel')->handle($request);
      $this->assertSame($status, $response->getStatusCode(), $access . ': ' . $response->getContent());
      $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'), $access);
      $this->assertSame('*', $response->headers->get('Access-Control-Allow-Origin'), $access);
      $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
      if ($status !== 201) {
        $this->assertSame('access_denied', json_decode((string) $response->getContent(), TRUE)['error'], $access);
      }
      $this->assertSame($status === 401 ? 'Bearer' : NULL, $response->headers->get('WWW-Authenticate'), $access);
    }
  }

  /**
   * Tests registration before and after the access setting update.
   */
  public function testRegistrationAccessUpdate(): void {
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);
    $config = $this->config('simple_oauth_client_registration.settings');
    $config->clear('registration_access')->save();
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ClientRegistrationSettingsForm::class);
    $this->assertSame('open', $form['registration_access']['#value']);
    $controller = ClientRegistrationController::create($this->container);
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}'));
    $this->assertSame(201, $response->getStatusCode());
    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'install');
    simple_oauth_client_registration_update_10002();
    $this->assertSame('open', $this->config('simple_oauth_client_registration.settings')->get('registration_access'));
    $state = (new FormState())->setValues([
      'registration_access' => 'disabled',
      'default_grant_types' => ['authorization_code' => 'authorization_code'],
    ]);
    $builder->submitForm(ClientRegistrationSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    simple_oauth_client_registration_update_10002();
    $this->assertSame('disabled', $this->config('simple_oauth_client_registration.settings')->get('registration_access'));
  }

}
