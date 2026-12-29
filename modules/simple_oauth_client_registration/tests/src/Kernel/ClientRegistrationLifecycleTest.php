<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_client_registration\Kernel;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\Database\StatementInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Form\ConfigTarget;
use Drupal\Core\Form\FormState;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Routing\UrlGenerator;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Session\UserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;
use Drupal\simple_oauth\Entity\Oauth2Scope;
use Drupal\simple_oauth\Entity\Oauth2Token;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth_client_registration\Controller\ClientRegistrationController;
use Drupal\simple_oauth_client_registration\Dto\ClientRegistration;
use Drupal\simple_oauth_client_registration\Form\ClientRegistrationSettingsForm;
use Drupal\simple_oauth_client_registration\Normalizer\ClientRegistrationNormalizer;
use Drupal\simple_oauth_client_registration\RegistrationType;
use Drupal\simple_oauth_client_registration\Service\ClientRegistrationService;
use Drupal\simple_oauth_client_registration\Service\RegistrationTokenService;
use Drupal\simple_oauth_client_registration\Service\TokenEndpointAuthMethodResolverInterface;
use Drupal\simple_oauth_registration_test\RegistrationOperationsDecorator;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use GuzzleHttp\Psr7\ServerRequest;
use League\OAuth2\Server\Exception\OAuthServerException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\EventListener\RouterListener;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

/**
 * Tests registration install, validation, response policy and lifecycle.
 *
 * The module is not in $modules: the first helpers install it alone, then
 * doInstallIntegrationModules() installs the optional integration modules.
 */
#[Group('simple_oauth_client_registration')]
#[RunTestsInSeparateProcesses]
final class ClientRegistrationLifecycleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'file', 'image', 'options', 'serialization', 'consumers',
    'simple_oauth', 'simple_oauth_21',
  ];

  /**
   * Whether the next container build decorates the registration service.
   *
   * @var bool
   */
  private bool $decorateRegistration = FALSE;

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
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    if ($this->decorateRegistration) {
      $container->register('registration_test.decorator', RegistrationOperationsDecorator::class)
        ->setDecoratedService('simple_oauth_client_registration.service.registration')
        ->addArgument(new Reference('registration_test.decorator.inner'));
    }
  }

  /**
   * Tests client registration from module install to module uninstall.
   */
  public function testClientRegistration(): void {
    $this->doInstallationKeepsExistingConsumersManual();
    $this->doRegistrationAccessSetting();
    $this->doRegistrationAccessUpdate();
    $this->doStandaloneManagement();
    $this->doInstallIntegrationModules();
    $this->doRegistrationTypeUpdate();
    $this->doAllowedGrantTypesUpdate();
    $this->doPostUpdatesRestrictSelfRegisteredClients();
    $this->doInstallEndpointPortability();
    $this->doDecoratedRegistrationOperations();
    $this->doConsumerCredentialOwnership();
    $this->doOrphanIdentifierInsertion();
    $this->doUnsavedIdentityDeletion();
    $this->doConsumerIdentityChange();
    $this->doConsumerLifecycleRollback();
    $this->doCleanupCandidateReplacement();
    $this->doResponsePolicy();
    $this->doGrantDefaultPersistence();
    $this->doRegistrationNeverGrantsDeniedTypes();
    $this->doContactsAndProjectionCompatibility();
    $this->doPreparedRegistrationProjection();
    $this->doInvalidPreparedRegistration();
    $this->doLegacyRegistrationIssuance();
    $this->doLegacyProjectionRollback();
    $this->doEffectiveAuthenticationMethods();
    $this->doCustomAuthenticationResolver();
    $this->doResponseMapperRollback();
    $this->doRegistrationRollback();
    $this->doPrivateUriLimitation();
    $this->doMetadataUriSchemes();
    $this->doEntityValidation();
    $this->doSecretRotationValidation();
    $this->doDeletionRollbackAndBulkOutcomes();
    $this->doUpdateRollbackAndMetadataErrors();
    $this->doInstalledGrant();
    $this->doLocalhostRegistration();
    $this->doNativePolicy();
    $this->doDeclaredApplicationTypePolicy();
    $this->doTokenFailureRollback();
    $this->doLifecycleStorageBoundaries();
    $this->doBoundedTokenCron();
    $this->doScopeRestrictionsAndLegacyFields();
    $this->doDeclaredTypeWithoutNativeApps();
    $this->doUninstallOwnership();
  }

  /**
   * Tests that the installation marks each existing consumer as manual.
   *
   * Needs: the module is not installed.
   * Leaves: the module installed without the optional modules, and the
   * "site_app" consumer.
   */
  protected function doInstallationKeepsExistingConsumersManual(): void {
    $consumer = Consumer::create(['client_id' => 'site_app', 'label' => 'Site app']);
    $consumer->save();
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);

    $consumer = $this->container->get('entity_type.manager')->getStorage('consumer')->loadUnchanged($consumer->id());
    $this->assertInstanceOf(Consumer::class, $consumer);
    $this->assertSame(RegistrationType::Manual->value, $consumer->get(RegistrationType::FIELD)->value);
  }

  /**
   * Tests the registration endpoint follows the registration access setting.
   *
   * Needs: the module installed, the real URL generator.
   * Leaves: the "registrar" user and role, registered clients, the "open"
   * access setting and the anonymous current user.
   */
  protected function doRegistrationAccessSetting(): void {
    Role::create(['id' => 'registrar', 'label' => 'Registrar', 'permissions' => ['register oauth clients']])->save();
    $registrar = User::create(['name' => 'registrar', 'roles' => ['registrar']]);
    $registrar->save();
    $anonymous = new AnonymousUserSession();
    $allowed = $this->createMock(TokenAuthUserInterface::class);
    $allowed->method('hasPermission')->willReturnMap([['register oauth clients', TRUE]]);
    $denied = $this->createMock(TokenAuthUserInterface::class);
    $denied->method('hasPermission')->willReturn(FALSE);
    $config = $this->config('simple_oauth_client_registration.settings');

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
      if ($status !== 201) {
        $this->assertSame('access_denied', json_decode((string) $response->getContent(), TRUE)['error'], $access);
      }
      $this->assertSame($status === 401 ? 'Bearer' : NULL, $response->headers->get('WWW-Authenticate'), $access);
    }
    $config->set('registration_access', 'open')->save();
    $this->container->get('current_user')->setAccount($anonymous);
  }

  /**
   * Tests registration before and after the access setting update.
   *
   * Needs: the module installed, the real URL generator.
   * Leaves: the settings as they were before, and a registered client.
   */
  protected function doRegistrationAccessUpdate(): void {
    $config = $this->config('simple_oauth_client_registration.settings');
    $original = $config->getRawData();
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
    simple_oauth_client_registration_update_10002();
    $this->assertSame('disabled', $this->config('simple_oauth_client_registration.settings')->get('registration_access'));
    $this->config('simple_oauth_client_registration.settings')->setData($original)->save();
  }

  /**
   * Tests standalone management when new registrations are disabled.
   *
   * Needs: the module installed without the optional modules.
   * Leaves: the URL generator override, and the "open" access setting.
   */
  protected function doStandaloneManagement(): void {
    $this->setOverrides();
    $controller = ClientRegistrationController::create($this->container);
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}'));
    $this->assertSame(201, $response->getStatusCode(), $response->getContent());
    $data = json_decode($response->getContent(), TRUE);
    // Disabling new registrations must leave existing clients manageable.
    $this->config('simple_oauth_client_registration.settings')->set('registration_access', 'disabled')->save();
    foreach (['GET' => 200, 'PUT' => 200, 'DELETE' => 204] as $method => $status) {
      $response = $this->managementRequest($controller, $data['client_id'], $data['registration_access_token'], $method, '{"client_name":"Standalone edit"}');
      $this->assertSame($status, $response->getStatusCode(), $method . ': ' . $response->getContent());
    }
    // Installation and management never install or configure server metadata.
    $this->assertFalse($this->container->get('module_handler')->moduleExists('simple_oauth_server_metadata'));
    $this->assertFalse($this->container->get('config.storage')->exists('simple_oauth_server_metadata.settings'));
    $this->config('simple_oauth_client_registration.settings')->set('registration_access', 'open')->save();
  }

  /**
   * Installs native apps, the registration test module and server metadata.
   *
   * Needs: the module installed.
   * Leaves: the three modules installed with their default configuration,
   * and the URL generator override.
   */
  protected function doInstallIntegrationModules(): void {
    $this->container->get('module_installer')->install([
      'simple_oauth_native_apps',
      'simple_oauth_registration_test',
      'simple_oauth_server_metadata',
    ]);
    // Core keeps the allowed grant types in a static cache for the request. A
    // site installs modules in a separate request, so the new grants apply.
    drupal_static_reset('options_allowed_values');
    $this->setOverrides();
  }

  /**
   * Tests that the update sets the registration type of existing consumers.
   *
   * The update installs the field with the manual type. A consumer with the
   * description of registration or with a registration access token gets the
   * dynamic type, and it keeps its access tokens.
   *
   * Needs: the integration modules installed.
   * Leaves: the registration type field installed again, and three consumers.
   */
  protected function doRegistrationTypeUpdate(): void {
    $update_manager = $this->container->get('entity.definition_update_manager');
    $update_manager->uninstallFieldStorageDefinition($update_manager->getFieldStorageDefinition(RegistrationType::FIELD, 'consumer'));
    $manual = $this->directConsumer('site-app');
    $described = Consumer::create([
      'client_id' => 'described',
      'label' => 'Described client',
      'description' => ClientRegistrationService::DESCRIPTION,
    ]);
    $described->save();
    $registered = $this->directConsumer('registered');
    $this->container->get('simple_oauth_client_registration.service.token')->generateRegistrationAccessToken('registered');
    $access_token = Oauth2Token::create([
      'bundle' => 'access_token',
      'client' => $registered->id(),
      'value' => 'registered-access-token',
      'expire' => time() + 300,
    ]);
    $access_token->save();

    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'install');
    simple_oauth_client_registration_update_10003();

    $this->container->get('entity_type.manager')->getStorage('consumer')->resetCache();
    $expected = [
      $manual->id() => RegistrationType::Manual->value,
      $described->id() => RegistrationType::Dynamic->value,
      $registered->id() => RegistrationType::Dynamic->value,
    ];
    foreach ($expected as $id => $type) {
      $this->assertSame($type, $this->loadConsumer($id)->get(RegistrationType::FIELD)->value);
    }
    $this->assertNotNull(Oauth2Token::load($access_token->id()));
  }

  /**
   * Tests the update that seeds the allowed grant types of existing sites.
   *
   * Needs: the integration modules installed, so the test module provides a
   * "password" grant plugin.
   * Leaves: the settings as they were before.
   */
  protected function doAllowedGrantTypesUpdate(): void {
    $name = 'simple_oauth_client_registration.settings';
    $original = $this->config($name)->getRawData();
    $this->config($name)->clear('allowed_grant_types')->save();
    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'install');
    simple_oauth_client_registration_update_10004();
    $installed = array_keys($this->container->get('plugin.manager.oauth2_grant.processor')->getDefinitions());
    $this->assertSame(array_values(array_diff($installed, ClientRegistration::DENIED_GRANT_TYPES)), $this->config($name)->get('allowed_grant_types'));
    // An existing list is the administrator's decision.
    $this->config($name)->set('allowed_grant_types', ['authorization_code'])->save();
    simple_oauth_client_registration_update_10004();
    $this->assertSame(['authorization_code'], $this->config($name)->get('allowed_grant_types'));
    $this->config($name)->setData($original)->save();
  }

  /**
   * Tests the post-updates that restrict existing self-registered clients.
   *
   * Needs: the integration modules installed, and the installed
   * allowed_grant_types setting.
   * Leaves: the clients of this helper, and a rebuilt container without the
   * logger mock.
   */
  protected function doPostUpdatesRestrictSelfRegisteredClients(): void {
    $this->deleteClients();
    $device_grant = 'urn:ietf:params:oauth:grant-type:device_code';
    $create = static function (string $client_id, array $grant_types, array $values = []): Consumer {
      $consumer = Consumer::create($values + [
        'client_id' => $client_id,
        'label' => $client_id,
        'grant_types' => $grant_types,
        'confidential' => FALSE,
        'pkce' => FALSE,
        RegistrationType::FIELD => RegistrationType::Dynamic->value,
      ]);
      $consumer->save();
      return $consumer;
    };
    // The kept grant type has delta 1, so the update leaves a gap at delta 0.
    $mixed = $create('mixed', [$device_grant, 'authorization_code']);
    $device_only = $create('device-only', [$device_grant], ['confidential' => TRUE]);
    $manual = $create('manual', [$device_grant], [RegistrationType::FIELD => RegistrationType::Manual->value]);
    // With "mixed", these are more public clients than one batch holds.
    $batch = array_map(static fn (int $i): int|string => $create('public-' . $i, ['authorization_code'])->id(), range(1, 50));
    // An empty registration type counts as self-registered.
    $batch[] = $create('untyped', ['authorization_code'], [RegistrationType::FIELD => NULL])->id();
    $access_tokens = array_map(static function (Consumer $consumer): int|string {
      $token = Oauth2Token::create([
        'bundle' => 'access_token',
        'client' => $consumer->id(),
        'value' => $consumer->getClientId() . '-access-token',
        'expire' => time() + 300,
      ]);
      $token->save();
      return $token->id();
    }, [$mixed, $device_only]);
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $registration_token = $tokens->generateRegistrationAccessToken('mixed');
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('log')->with(RfcLogLevel::WARNING, $this->anything(), $this->callback(static fn (array $context): bool => ($context['@client_id'] ?? NULL) === 'device-only'));
    $this->container->get('logger.factory')->get('simple_oauth_client_registration')->addLogger($logger);

    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'php', 'simple_oauth_client_registration.post_update');
    $sandbox = [];
    do {
      $message = simple_oauth_client_registration_post_update_restrict_self_registered_grant_types($sandbox);
    } while (($sandbox['#finished'] ?? 0) < 1);
    $this->assertSame('Self-registered clients with restricted grant types: 1. Self-registered clients disabled because registration accepts none of their grant types: 1.', $message);
    // The sandbox keeps no ID list, also on a site with many clients.
    $this->assertSame([], array_filter($sandbox, 'is_array'));
    $sandbox = [];
    do {
      $message = simple_oauth_client_registration_post_update_require_pkce_for_self_registered_public_clients($sandbox);
    } while (($sandbox['#finished'] ?? 0) < 1);
    $this->assertSame('Self-registered public clients that now require PKCE: 52.', $message);
    $this->assertSame([], array_filter($sandbox, 'is_array'));

    $state = function (Consumer $consumer): array {
      $consumer = $this->loadConsumer($consumer->id());
      return [
        array_column($consumer->get('grant_types')->getValue(), 'value'),
        $consumer->isPublished(),
        (bool) $consumer->get('pkce')->value,
      ];
    };
    // A confidential client authenticates with its secret, so it needs no PKCE.
    $this->assertSame([
      'mixed' => [['authorization_code'], TRUE, TRUE],
      'device-only' => [[$device_grant], FALSE, FALSE],
      'manual' => [[$device_grant], TRUE, FALSE],
    ], array_map($state, ['mixed' => $mixed, 'device-only' => $device_only, 'manual' => $manual]));
    $this->assertSame([], array_filter(Consumer::loadMultiple($batch), static fn (Consumer $consumer): bool => !(bool) $consumer->get('pkce')->value));
    $this->assertCount(2, Oauth2Token::loadMultiple($access_tokens));
    $this->assertTrue($tokens->validateRegistrationAccessToken('mixed', $registration_token));
    // Detach the logger that expects exactly one call.
    $this->resetContainer();
  }

  /**
   * Tests the install hook preserves absent, blank and explicit settings.
   *
   * Needs: server metadata installed.
   * Leaves: a blank registration endpoint setting, and a rebuilt container.
   */
  protected function doInstallEndpointPortability(): void {
    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'install');
    $name = 'simple_oauth_server_metadata.settings';
    // Server metadata installed its settings. Start without them.
    $this->config($name)->delete();
    simple_oauth_client_registration_install(FALSE);
    $this->assertTrue($this->config($name)->isNew());
    foreach (['', 'https://external.example.org/oauth/register', 'https://example.org/oauth/register'] as $endpoint) {
      $this->config($name)->set('registration_endpoint', $endpoint)->save();
      $before = $this->container->get('config.storage')->read($name);
      simple_oauth_client_registration_install(FALSE);
      $this->assertSame($before, $this->container->get('config.storage')->read($name));
    }

    $this->config($name)->set('registration_endpoint', '')->save();
    $before = $this->container->get('config.storage')->read($name);
    $this->container->get('router.builder')->rebuild();
    $generator = new UrlGenerator(
      $this->container->get('router.route_provider'),
      $this->container->get('path_processor_manager'),
      $this->container->get('route_processor_manager'),
      $this->container->get('request_stack'),
    );
    $context = $this->container->get('router.request_context');
    $generator->setContext($context);
    $this->container->set('url_generator', $generator);
    $discovery = $this->container->get('simple_oauth_server_metadata.endpoint_discovery');
    foreach ([['first.example.org', '/old'], ['moved.example.org', '/new/base']] as [$host, $base_path]) {
      $context->setScheme('https');
      $context->setHost($host);
      $context->setBaseUrl($base_path);
      $this->assertSame('https://' . $host . $base_path . '/oauth/register', $discovery->getRegistrationEndpoint());
      $this->assertSame($before, $this->container->get('config.storage')->read($name));
    }
    // Drop the real URL generator and the changed request context.
    $this->resetContainer();
  }

  /**
   * Tests a compiled composition decorator through every consuming factory.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client, and a container without the decorator.
   */
  protected function doDecoratedRegistrationOperations(): void {
    $this->decorateRegistration = TRUE;
    $this->resetContainer();
    // The calls that the decorator records prove that each consumer uses it.
    $decorator = $this->container->get('registration_test.decorator');
    $this->assertInstanceOf(RegistrationOperationsDecorator::class, $decorator);
    $controller = $this->container->get('simple_oauth_client_registration.controller.registration');
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}'));
    $this->assertSame(201, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    $controller = ClientRegistrationController::create($this->container);
    $id = $data['client_id'];
    $token = $data['registration_access_token'];
    $this->assertSame(400, $this->managementRequest($controller, $id, 'wrong-token')->getStatusCode());
    $read = $this->managementRequest($controller, $id, $token);
    $this->assertSame(200, $read->getStatusCode());
    $this->assertSame('*', $read->headers->get('Access-Control-Allow-Origin'));
    $this->assertArrayNotHasKey('client_secret', json_decode($read->getContent(), TRUE));
    $this->assertSame(200, $this->managementRequest($controller, $id, $token, 'POST')->getStatusCode());
    $this->assertSame(200, $this->managementRequest($controller, $id, $token, 'PUT', '{"client_name":"Decorated edit"}')->getStatusCode());
    $state = $this->container->get('state');
    $state->set('simple_oauth_registration_test.fail_update', TRUE);
    $this->assertSame(500, $this->managementRequest($controller, $id, $token, 'PUT', '{"client_name":"Must roll back"}')->getStatusCode());
    $state->delete('simple_oauth_registration_test.fail_update');
    $this->assertSame('Decorated edit', json_decode($this->managementRequest($controller, $id, $token)->getContent(), TRUE)['client_name']);
    $other = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/other"]}'));
    $this->assertSame(201, $other->getStatusCode(), $other->getContent());
    $other_data = json_decode($other->getContent(), TRUE);
    $this->assertSame(400, $this->managementRequest($controller, $other_data['client_id'], $token)->getStatusCode());
    $form = ClientRegistrationSettingsForm::create($this->container);
    $form_state = new FormState();
    $items = [['client_id' => $id, 'operation' => 'update', 'metadata' => ['client_name' => 'Bulk edit']]];
    $form_state->set('bulk_items', $items);
    $build = [];
    // The decorator preserves the original administrative permission check.
    try {
      $form->submitBulk($build, $form_state);
      $this->fail('An anonymous account must not manage clients.');
    }
    catch (AccessDeniedHttpException) {
      $this->container->get('current_user')->setAccount(new UserSession(['uid' => 1]));
    }
    $form->submitBulk($build, $form_state);
    $this->assertSame('success', $form_state->get('bulk_results')[0][1]['data']['#plain_text']);
    $state->set('simple_oauth_registration_test.fail_delete_id', $this->consumer($id)->id());
    $this->assertSame(500, $this->managementRequest($controller, $id, $token, 'DELETE')->getStatusCode());
    $state->delete('simple_oauth_registration_test.fail_delete_id');
    $this->assertSame(200, $this->managementRequest($controller, $id, $token)->getStatusCode());
    $this->assertSame(204, $this->managementRequest($controller, $id, $token, 'DELETE')->getStatusCode());
    $this->assertSame(400, $this->managementRequest($controller, $id, $token)->getStatusCode());
    $operations = [
      'registerClient', 'getClientMetadata', 'validateRegistrationToken',
      'rotateClientSecret', 'updateClientMetadata', 'deleteClient', 'manageClients',
    ];
    foreach ($operations as $operation) {
      $this->assertContains($operation, $decorator->calls);
    }
    $this->decorateRegistration = FALSE;
    $this->resetContainer();
  }

  /**
   * Tests direct entity deletion, identifier reuse and metadata-only updates.
   *
   * Needs: the integration modules installed.
   * Leaves: a consumer without credentials.
   */
  protected function doConsumerCredentialOwnership(): void {
    $this->deleteClients();
    $controller = ClientRegistrationController::create($this->container);
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}'));
    $this->assertSame(201, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    $id = $data['client_id'];
    $token = $data['registration_access_token'];
    $consumer = $this->consumer($id);
    $consumer->set('label', 'Administrative edit')->save();
    $this->assertSame('Administrative edit', json_decode($this->managementRequest($controller, $id, $token)->getContent(), TRUE)['client_name']);
    $this->assertSame(1, $this->tokenCount());
    $consumer->delete();
    $this->assertSame(0, $this->tokenCount());
    $this->assertSame(400, $this->managementRequest($controller, $id, $token)->getStatusCode());
    $this->directConsumer($id);
    $this->assertSame(400, $this->managementRequest($controller, $id, $token)->getStatusCode());
    $this->assertSame(0, $this->tokenCount());
  }

  /**
   * Tests insertion clears preexisting orphan credentials without issuing any.
   *
   * Needs: the integration modules installed.
   * Leaves: the "orphan-id" consumer.
   */
  protected function doOrphanIdentifierInsertion(): void {
    $this->deleteClients();
    $controller = ClientRegistrationController::create($this->container);
    // A new entity also clears tokens orphaned before these safeguards existed.
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $orphan = $tokens->generateRegistrationAccessToken('orphan-id');
    $this->directConsumer('orphan-id');
    $this->assertSame(400, $this->managementRequest($controller, 'orphan-id', $orphan)->getStatusCode());
    $this->directConsumer('no-token')->set('client_id', 'no-token-changed')->save();
    $this->consumer('no-token-changed')->delete();
    $this->assertSame(0, $this->tokenCount());
  }

  /**
   * Tests deletion uses stored ownership when the entity has unsaved ID edits.
   *
   * Needs: the integration modules installed.
   * Leaves: an unrelated "unsaved-id" credential.
   */
  protected function doUnsavedIdentityDeletion(): void {
    $this->deleteClients();
    $data = $this->registration()->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $unrelated = $tokens->generateRegistrationAccessToken('unsaved-id');
    $consumer = $this->consumer($data['client_id']);
    $consumer->set('client_id', 'unsaved-id')->delete();
    $this->assertSame(1, $this->tokenCount());
    $this->assertTrue($tokens->validateRegistrationAccessToken('unsaved-id', $unrelated));
    $controller = ClientRegistrationController::create($this->container);
    $this->assertSame(400, $this->managementRequest($controller, $data['client_id'], $data['registration_access_token'])->getStatusCode());
  }

  /**
   * Tests identifier changes revoke both previous and destination credentials.
   *
   * Needs: the integration modules installed.
   * Leaves: the "new-id" consumer and a consumer with the old identifier.
   */
  protected function doConsumerIdentityChange(): void {
    $this->deleteClients();
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $old = $data['client_id'];
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $orphan = $tokens->generateRegistrationAccessToken('new-id');
    $consumer = $this->consumer($old);
    $consumer->set('client_id', 'new-id')->save();
    $this->assertSame(0, $this->tokenCount());
    $controller = ClientRegistrationController::create($this->container);
    $invalid_credentials = [
      [$old, $data['registration_access_token']],
      ['new-id', $orphan],
      ['new-id', $data['registration_access_token']],
    ];
    foreach ($invalid_credentials as [$id, $token]) {
      $this->assertSame(400, $this->managementRequest($controller, $id, $token)->getStatusCode());
    }
    $this->directConsumer($old);
    $this->assertSame(400, $this->managementRequest($controller, $old, $data['registration_access_token'])->getStatusCode());
    $this->assertSame($consumer->id(), $this->consumer('new-id')->id());
  }

  /**
   * Tests failed direct lifecycle writes restore consumer credentials.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client and a "rollback-id" credential.
   */
  protected function doConsumerLifecycleRollback(): void {
    $this->deleteClients();
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $orphan = $tokens->generateRegistrationAccessToken('rollback-id');
    $state = $this->container->get('state');
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    foreach (['insert', 'update', 'delete'] as $operation) {
      $consumer = $this->consumer($data['client_id']);
      $key = 'simple_oauth_registration_test.fail_' . ($operation === 'delete' ? 'delete_id' : $operation);
      $state->set($key, $operation === 'delete' ? $consumer->id() : TRUE);
      try {
        match ($operation) {
          'insert' => $this->directConsumer('rollback-id'),
          'update' => $consumer->set('client_id', 'rollback-id')->save(),
          'delete' => $consumer->delete(),
        };
        $this->fail('The lifecycle write must fail.');
      }
      catch (EntityStorageException) {
        $state->delete($key);
        $storage->resetCache();
        $this->assertSame($data['client_id'], $this->consumer($data['client_id'])->getClientId());
        $this->assertSame([], $storage->loadByProperties(['client_id' => 'rollback-id']));
        $this->assertTrue($tokens->validateRegistrationAccessToken('rollback-id', $orphan));
        $controller = ClientRegistrationController::create($this->container);
        $this->assertSame(200, $this->managementRequest($controller, $data['client_id'], $data['registration_access_token'])->getStatusCode());
        $this->assertSame(2, $this->tokenCount());
      }
    }
  }

  /**
   * Tests cleanup cannot delete a renewed or replaced candidate snapshot.
   *
   * Needs: the integration modules installed.
   * Leaves: the "renewed" and "replaced" credentials.
   */
  protected function doCleanupCandidateReplacement(): void {
    $this->deleteClients();
    $database = $this->container->get('database');
    $table = 'simple_oauth_client_registration_tokens';
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    foreach (['renewed', 'replaced', 'expired'] as $id) {
      $tokens->generateRegistrationAccessToken($id);
    }
    $database->update($table)->fields(['expires' => 1])->execute();
    // Capture actual candidates, then change storage before deletion starts.
    $candidates = $database->select($table, 't')->fields('t', ['id', 'token_hash', 'expires'])->execute()->fetchAll();
    $database->update($table)->fields(['expires' => time() + 31536000])->condition('client_id', 'renewed')->execute();
    $database->update($table)->fields(['token_hash' => 'replacement-hash'])->condition('client_id', 'replaced')->execute();
    $statement = $this->createMock(StatementInterface::class);
    $statement->method('fetchAll')->willReturn($candidates);
    $query = $this->createMock(SelectInterface::class);
    foreach (['fields', 'condition', 'orderBy', 'range'] as $method) {
      $query->method($method)->willReturnSelf();
    }
    $query->method('execute')->willReturn($statement);
    $connection = $this->createMock(Connection::class);
    $connection->method('schema')->willReturn($database->schema());
    $connection->method('select')->willReturn($query);
    $connection->method('delete')->willReturnCallback($database->delete(...));
    $service = new RegistrationTokenService($connection, $this->container->get('logger.channel.simple_oauth_client_registration'));
    $service->cleanupExpiredTokens(100);
    $this->assertSame(2, $this->tokenCount());
    $this->assertTrue($tokens->hasRegistrationAccessToken('renewed'));
    $this->assertTrue($tokens->hasRegistrationAccessToken('replaced'));
    $this->assertFalse($tokens->hasRegistrationAccessToken('expired'));
  }

  /**
   * Tests final response headers with the real core response subscribers.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client.
   */
  protected function doResponsePolicy(): void {
    $controller = new ClientRegistrationController($this->registration(), $this->container->get('serializer'));
    $request = Request::create('/oauth/register', 'POST', content: '{"redirect_uris":["https://example.org/callback"]}');
    $request->attributes->set('_route', 'simple_oauth_client_registration.register');
    $response = $controller->register($request);
    $this->assertSame(201, $response->getStatusCode(), $response->getContent());
    foreach (['simple_oauth_client_registration.register', 'simple_oauth_client_registration.manage'] as $route) {
      foreach ([200, 201, 400, 500] as $status) {
        $request->attributes->set('_route', $route);
        $response->setStatusCode($status);
        $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response);
        $this->container->get('event_dispatcher')->dispatch($event, KernelEvents::RESPONSE);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame(0, $response->getCacheableMetadata()->getCacheMaxAge());
      }
    }
    $request->attributes->set('_route', 'unrelated.route');
    $response = new CacheableJsonResponse([]);
    $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response);
    $this->container->get('event_dispatcher')->dispatch($event, KernelEvents::RESPONSE);
    $this->assertFalse($response->headers->hasCacheControlDirective('no-store'));
  }

  /**
   * Tests the form's actual config target preserves subset and empty lists.
   *
   * Needs: the module settings.
   * Leaves: the settings as they were before.
   */
  protected function doGrantDefaultPersistence(): void {
    $form = ClientRegistrationSettingsForm::create($this->container);
    $state = new FormState();
    $built = $form->buildForm([], $state);
    $target = $built['grant_defaults']['default_grant_types']['#config_target'];
    if (is_string($target)) {
      $target = ConfigTarget::fromString($target);
    }
    $config = $this->config('simple_oauth_client_registration.settings');
    $original = $config->getRawData();
    foreach ([
      [['authorization_code' => 'authorization_code', 'refresh_token' => 0], ['authorization_code']],
      [['authorization_code' => 0, 'refresh_token' => 0], []],
    ] as [$input, $expected]) {
      $target->setValue($config, $input, $state);
      $config->save();
      $this->container->get('config.factory')->reset($config->getName());
      $this->assertSame($expected, $this->container->get('config.factory')->get($config->getName())->get('default_grant_types'));
    }
    $this->config($config->getName())->setData($original)->save();
  }

  /**
   * Tests that registration grants only allowed and never denied grant types.
   *
   * The test module provides a "password" grant plugin, so a "password" value
   * that reaches the consumer would pass entity validation. The settings list
   * the denied grant types, so only the denylist keeps them out. Native apps
   * provide "native_app_authorization_code", which the settings do not list,
   * so only the allowlist keeps it out.
   *
   * Needs: the registration test module and native apps.
   * Leaves: the settings as they were before, and a registered client.
   */
  protected function doRegistrationNeverGrantsDeniedTypes(): void {
    $this->assertArrayHasKey('password', $this->container->get('plugin.manager.oauth2_grant.processor')->getDefinitions());
    $settings = $this->config('simple_oauth_client_registration.settings');
    $original = $settings->getRawData();
    $settings->set('allowed_grant_types', ['authorization_code', 'password', 'implicit'])->save();
    $form = ClientRegistrationSettingsForm::create($this->container)->buildForm([], new FormState());
    $this->assertArrayNotHasKey('password', $form['grant_defaults']['default_grant_types']['#options']);

    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $count = $storage->getQuery()->accessCheck(FALSE)->count()->execute();
    $register = fn (array $grant_types): array => $this->registration()->registerClient(new ClientRegistration(
      redirectUris: ['https://example.org/callback'],
      grantTypes: $grant_types,
    ));

    // Requested grant types. An empty list selects the configured defaults.
    $cases = [
      [['authorization_code', 'password'], 'Invalid grant type: password'],
      [['implicit'], 'Invalid grant type: implicit'],
      // The field API reads a nested item as its "value" property.
      [[['value' => 'password']], 'grant_types must be a list of strings'],
      [['grant' => 'authorization_code'], 'grant_types must be a list of strings'],
      [[1], 'grant_types must be a list of strings'],
      // Case and whitespace variants are not listed.
      [['PASSWORD'], 'Invalid grant type: PASSWORD'],
      [[' password'], 'Invalid grant type:  password'],
      [['native_app_authorization_code'], 'Invalid grant type: native_app_authorization_code'],
    ];
    // Stored defaults may predate the denylist. Nothing is left to grant here.
    $settings->set('default_grant_types', ['password', 'implicit'])->save();
    $cases[] = [[], 'Invalid client metadata'];
    foreach ($cases as [$grant_types, $message]) {
      try {
        $register($grant_types);
        $this->fail('Registered grant types ' . json_encode($grant_types));
      }
      catch (\InvalidArgumentException | BadRequestHttpException $e) {
        $this->assertSame($message, $e->getMessage(), json_encode($grant_types));
      }
    }
    $this->assertSame($count, $storage->getQuery()->accessCheck(FALSE)->count()->execute());

    // Stored defaults may also predate the allowlist.
    $settings->set('default_grant_types', ['password', 'native_app_authorization_code', 'authorization_code'])->save();
    $client = $register([]);
    $this->assertSame(['authorization_code'], array_column($this->consumer($client['client_id'])->get('grant_types')->getValue(), 'value'));

    $this->assertSame(0, $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('grant_types', ClientRegistration::DENIED_GRANT_TYPES, 'IN')
      ->count()
      ->execute());
    $settings->setData($original)->save();
  }

  /**
   * Tests missing, empty and direct-constructor contacts retain their meaning.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client.
   */
  protected function doContactsAndProjectionCompatibility(): void {
    $service = $this->registration();
    $data = $service->registerClient(ClientRegistration::fromArray([
      'redirect_uris' => ['https://example.org/callback'],
      'contacts' => ['owner@example.org'],
      'logo_uri' => 'https://example.org/logo.png',
    ]));
    $client_id = $data['client_id'];
    $this->assertSame(['owner@example.org'], $service->updateClientMetadata($client_id, ClientRegistration::fromArray([]))['contacts']);
    $this->assertSame(['owner@example.org'], $service->updateClientMetadata($client_id, new ClientRegistration())['contacts']);
    $this->assertArrayNotHasKey('contacts', $service->updateClientMetadata($client_id, ClientRegistration::fromArray(['contacts' => []])));
    $service->updateClientMetadata($client_id, new ClientRegistration(contacts: ['new@example.org']));
    $consumer = $this->consumer($client_id);
    $normalizer = $this->container->get('serializer');
    $normalized = $normalizer->normalize($consumer, 'json');
    $metadata = $service->getClientMetadata($client_id);
    $this->assertArrayHasKey('scope', $metadata);
    $this->assertArrayNotHasKey('scope', $normalized);
    unset($metadata['scope']);
    $this->assertSame($metadata, $normalized);
    $legacy_normalizer = new ClientRegistrationNormalizer(
      $this->container->get('simple_oauth_client_registration.service.token'),
      $this->container->get('file_url_generator'),
    );
    $this->assertSame($normalized, $legacy_normalizer->normalize($consumer, 'json'));
    $this->assertSame('https://example.org/logo.png', $normalized['logo_uri']);
    $this->container->get('simple_oauth_client_registration.service.token')->revokeRegistrationAccessToken($client_id);
    $context = $normalizer->normalize($consumer, 'json', [
      'include_registration_response' => TRUE,
      'client_secret' => 'response-only',
    ]);
    $this->assertSame('response-only', $context['client_secret']);
    $this->assertSame(0, $context['client_secret_expires_at']);
    $this->assertTrue($service->validateRegistrationToken($client_id, $context['registration_access_token']));
  }

  /**
   * Tests prepared projection repeats without token writes or scope changes.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client.
   */
  protected function doPreparedRegistrationProjection(): void {
    $service = $this->registration();
    $response = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $consumer = $this->consumer($response['client_id']);
    $serializer = $this->container->get('serializer');
    $prepared = ClientRegistration::fromArray($response);
    $database = $this->container->get('database');
    $rows = $database->select('simple_oauth_client_registration_tokens')->fields('simple_oauth_client_registration_tokens')->execute()->fetchAll();
    $context = [
      'include_registration_response' => TRUE,
      'prepared_registration_response' => $prepared,
    ];
    $expected = $response;
    // The serializer preserves its established omission of registered scopes.
    unset($expected['scope']);
    for ($i = 0; $i < 3; $i++) {
      $this->assertEquals($expected, $serializer->normalize($consumer, 'json', $context));
      $this->assertEquals($expected, $serializer->normalize($consumer, 'json', ['prepared_registration_response' => $prepared]));
      $this->assertArrayNotHasKey('client_secret', $serializer->normalize($consumer, 'json'));
      $this->assertEquals($rows, $database->select('simple_oauth_client_registration_tokens')->fields('simple_oauth_client_registration_tokens')->execute()->fetchAll());
      $this->assertTrue($service->validateRegistrationToken($response['client_id'], $response['registration_access_token']));
    }
    // DTO projection itself remains an immutable response snapshot.
    $this->assertEquals($response, $serializer->normalize($prepared, 'json'));
  }

  /**
   * Tests incompatible prepared credentials fail without altering token rows.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client.
   */
  protected function doInvalidPreparedRegistration(): void {
    $service = $this->registration();
    $response = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $consumer = $this->consumer($response['client_id']);
    foreach ([
      ClientRegistration::fromArray(array_replace($response, ['client_id' => 'other-client'])),
      new ClientRegistration(clientId: $response['client_id']),
      $response,
      NULL,
    ] as $prepared) {
      try {
        $this->container->get('serializer')->normalize($consumer, 'json', [
          'include_registration_response' => TRUE,
          'prepared_registration_response' => $prepared,
        ]);
        $this->fail('Invalid prepared context must be rejected.');
      }
      catch (\InvalidArgumentException) {
        $this->assertTrue($service->validateRegistrationToken($response['client_id'], $response['registration_access_token']));
      }
    }
  }

  /**
   * Tests legacy first issuance and safe handling of all existing token rows.
   *
   * Needs: the integration modules installed.
   * Leaves: a consumer with one expired credential.
   */
  protected function doLegacyRegistrationIssuance(): void {
    $this->deleteClients();
    $service = $this->registration();
    $consumer = $service->createConsumer(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $normalizer = new ClientRegistrationNormalizer(
      $this->container->get('simple_oauth_client_registration.service.token'),
      $this->container->get('file_url_generator'),
    );
    $database = $this->container->get('database');
    $normalizer->normalize($consumer);
    $this->assertSame(0, $this->tokenCount());
    $response = $normalizer->normalize($consumer, 'json', [
      'include_registration_response' => TRUE,
      'client_secret' => 'newly-issued-secret',
    ]);
    $this->assertSame('newly-issued-secret', $response['client_secret']);
    $this->assertTrue($service->validateRegistrationToken($consumer->getClientId(), $response['registration_access_token']));
    foreach ([time() + 12345, time() - 12345] as $expiry) {
      $database->update('simple_oauth_client_registration_tokens')->fields(['expires' => $expiry])->execute();
      $before = $database->select('simple_oauth_client_registration_tokens')->fields('simple_oauth_client_registration_tokens')->execute()->fetchAll();
      try {
        $normalizer->normalize($consumer, 'json', ['include_registration_response' => TRUE]);
        $this->fail('Legacy normalization must not recover or replace a token.');
      }
      catch (\LogicException $e) {
        $this->assertSame('Registration credentials already exist; supply the original prepared response', $e->getMessage());
      }
      $this->assertEquals($before, $database->select('simple_oauth_client_registration_tokens')->fields('simple_oauth_client_registration_tokens')->execute()->fetchAll());
      // Even an expired prepared response can be projected without cleanup.
      $normalizer->normalize($consumer, 'json', ['prepared_registration_response' => ClientRegistration::fromArray($response)]);
      $this->assertEquals($before, $database->select('simple_oauth_client_registration_tokens')->fields('simple_oauth_client_registration_tokens')->execute()->fetchAll());
    }
  }

  /**
   * Tests legacy issuance also rolls back if the pure mapper fails afterward.
   *
   * Needs: the integration modules installed.
   * Leaves: a consumer without credentials, and a rebuilt container.
   */
  protected function doLegacyProjectionRollback(): void {
    $this->deleteClients();
    $this->resetContainer();
    $resolver = $this->createMock(TokenEndpointAuthMethodResolverInterface::class);
    $resolver->method('resolve')->willThrowException(new \RuntimeException('Projection failed'));
    $this->container->set('simple_oauth_client_registration.auth_method_resolver', $resolver);
    $consumer = $this->registration()->createConsumer(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    try {
      $this->container->get('serializer')->normalize($consumer, 'json', ['include_registration_response' => TRUE]);
      $this->fail('Projection must fail.');
    }
    catch (\RuntimeException $e) {
      $this->assertSame('Projection failed', $e->getMessage());
    }
    $this->assertSame(0, $this->tokenCount());
    $this->assertCount(1, $this->container->get('entity_type.manager')->getStorage('consumer')->loadMultiple());
    $this->resetContainer();
  }

  /**
   * Tests effective methods through the installed client authentication flow.
   *
   * Needs: the integration modules installed, the default resolver and the
   * default grant types.
   * Leaves: six registered clients.
   */
  protected function doEffectiveAuthenticationMethods(): void {
    $service = $this->registration();
    $serializer = $this->container->get('serializer');
    foreach ([NULL, 'none', 'client_secret_basic', 'client_secret_post', 'client_secret_jwt', 'private_key_jwt'] as $requested) {
      $input = ['redirect_uris' => ['https://example.org/callback']];
      if ($requested !== NULL) {
        $input['token_endpoint_auth_method'] = $requested;
      }
      $response = $service->registerClient($serializer->denormalize($input, ClientRegistration::class));
      $client_id = $response['client_id'];
      $consumer = $this->consumer($client_id);
      $effective = $requested === 'none' ? 'none' : 'client_secret_basic';
      $this->assertSame($effective, $response['token_endpoint_auth_method']);
      $updated = $service->updateClientMetadata($client_id, new ClientRegistration(clientName: 'Updated', tokenEndpointAuthMethod: 'private_key_jwt'));
      $this->assertSame($effective, $updated['token_endpoint_auth_method']);
      $this->assertArrayNotHasKey('client_secret', $updated);

      // Run the installed grant's client-auth stage against its real repository
      // and password checker. No token/key fixture obscures authentication.
      $grant = $this->container->get('plugin.manager.oauth2_grant.processor')->createInstance('refresh_token')->getGrantType($consumer);
      $grant->setClientRepository($this->container->get('simple_oauth.repositories.client'));
      $authenticate = new \ReflectionMethod($grant, 'validateClient');
      if ($effective === 'none') {
        $this->assertArrayNotHasKey('client_secret', $response);
        $request = (new ServerRequest('POST', 'https://example.org/oauth/token'))->withParsedBody(['client_id' => $client_id]);
        $this->assertSame($client_id, $authenticate->invoke($grant, $request)->getIdentifier());
        continue;
      }
      $secret = $response['client_secret'];
      $basic = new ServerRequest('POST', 'https://example.org/oauth/token', ['Authorization' => 'Basic ' . base64_encode($client_id . ':' . $secret)]);
      $this->assertSame($client_id, $authenticate->invoke($grant, $basic)->getIdentifier());
      $post = (new ServerRequest('POST', 'https://example.org/oauth/token'))->withParsedBody([
        'client_id' => $client_id,
        'client_secret' => $secret,
      ]);
      $this->assertSame($client_id, $authenticate->invoke($grant, $post)->getIdentifier());
      try {
        $authenticate->invoke($grant, $basic->withHeader('Authorization', 'Basic ' . base64_encode($client_id . ':wrong-secret')));
        $this->fail('An incorrect shared secret must fail authentication.');
      }
      catch (OAuthServerException $e) {
        $this->assertSame('invalid_client', $e->getErrorType());
      }
    }
  }

  /**
   * Tests a custom resolver controls projections without storing a method.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client, and a rebuilt container.
   */
  protected function doCustomAuthenticationResolver(): void {
    $this->resetContainer();
    $resolver = $this->createMock(TokenEndpointAuthMethodResolverInterface::class);
    // A post-capable integration can select post instead of built-in Basic.
    $resolver->method('resolve')->willReturn('client_secret_post');
    $this->container->set('simple_oauth_client_registration.auth_method_resolver', $resolver);
    $service = $this->registration();
    $response = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $this->assertSame('client_secret_post', $response['token_endpoint_auth_method']);
    $this->assertSame('client_secret_post', $service->getClientMetadata($response['client_id'])['token_endpoint_auth_method']);
    $this->assertSame('client_secret_post', $service->updateClientMetadata($response['client_id'], new ClientRegistration(clientName: 'Custom'))['token_endpoint_auth_method']);
    $this->assertSame('client_secret_post', $this->container->get('serializer')->normalize($this->consumer($response['client_id']))['token_endpoint_auth_method']);
    // The old service constructor still selects the built-in supported profile.
    $legacy = new ClientRegistrationService(
      $this->container->get('entity_type.manager'),
      $this->container->get('config.factory'),
      $this->container->get('logger.channel.simple_oauth_client_registration'),
      $this->container->get('simple_oauth_client_registration.service.token'),
      $this->container->get('file_url_generator'),
      $this->container->get('simple_oauth.oauth2_scope.provider'),
    );
    $this->assertSame('client_secret_basic', $legacy->getClientMetadata($response['client_id'])['token_endpoint_auth_method']);
    $this->resetContainer();
  }

  /**
   * Tests a mapper failure rolls back entity and token writes during creation.
   *
   * Needs: the integration modules installed.
   * Leaves: no clients, and a rebuilt container.
   */
  protected function doResponseMapperRollback(): void {
    $this->deleteClients();
    $this->resetContainer();
    $resolver = $this->createMock(TokenEndpointAuthMethodResolverInterface::class);
    $resolver->method('resolve')->willThrowException(new \RuntimeException('Method resolution failed'));
    $this->container->set('simple_oauth_client_registration.auth_method_resolver', $resolver);
    try {
      $this->registration()->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
      $this->fail('Method resolution must fail.');
    }
    catch (\RuntimeException $e) {
      $this->assertSame('Method resolution failed', $e->getMessage());
    }
    $this->assertCount(0, $this->container->get('entity_type.manager')->getStorage('consumer')->loadMultiple());
    $this->assertSame(0, $this->tokenCount());
    $this->resetContainer();
  }

  /**
   * Tests registration rollback after response preparation fails.
   *
   * Needs: the integration modules installed.
   * Leaves: no clients, and the URL generator override.
   */
  protected function doRegistrationRollback(): void {
    $this->deleteClients();
    $service = $this->registration();
    $generator = $this->createMock(UrlGeneratorInterface::class);
    $generator->method('generateFromRoute')->willThrowException(new \RuntimeException('Response preparation failure'));
    $this->container->set('url_generator', $generator);
    try {
      $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
      $this->fail('Response preparation must fail.');
    }
    catch (\RuntimeException $e) {
      $this->assertSame('Response preparation failure', $e->getMessage());
    }
    $this->assertCount(0, $this->container->get('entity_type.manager')->getStorage('consumer')->loadMultiple());
    $this->assertSame(0, $this->tokenCount());
    $this->setOverrides();
  }

  /**
   * Tests private URI syntax without suppressing the parent field constraint.
   *
   * Needs: the integration modules installed.
   * Leaves: Nothing that later helpers use.
   */
  protected function doPrivateUriLimitation(): void {
    $service = $this->registration();
    $normalizer = $this->container->get('serializer');
    $private = $normalizer->denormalize([
      'redirect_uris' => ['com.example.app:/oauth2redirect/example-provider'],
      'application_type' => 'native',
    ], ClientRegistration::class);
    // DTO syntax permits RFC 8252; the installed parent still rejects it.
    $private->validateRedirectUris();
    try {
      $service->registerClient($private);
      $this->fail('A private-use URI without "//" must fail the parent constraint.');
    }
    catch (BadRequestHttpException $e) {
      $this->assertStringContainsString('Invalid client metadata', $e->getMessage());
    }
  }

  /**
   * Tests client metadata URI fields accept only http and https URLs.
   *
   * Needs: the module installed.
   * Leaves: Nothing that later helpers use.
   */
  protected function doMetadataUriSchemes(): void {
    $serializer = $this->container->get('serializer');
    $fields = ['client_uri', 'logo_uri', 'tos_uri', 'policy_uri', 'jwks_uri'];
    foreach ($fields as $field) {
      foreach (['internal://x///example.org', 'ftp://example.org/file', 'javascript://example.org/'] as $uri) {
        try {
          $serializer->denormalize([$field => $uri], ClientRegistration::class);
          $this->fail(sprintf('%s must reject %s.', $field, $uri));
        }
        // The serializer type does not declare the HTTP exception.
        catch (\Exception $e) {
          $this->assertInstanceOf(BadRequestHttpException::class, $e, sprintf('%s must reject %s.', $field, $uri));
          $this->assertStringStartsWith('Invalid URI for ' . $field, $e->getMessage());
        }
      }
      foreach (['http://example.org/', 'HTTPS://example.org/path'] as $uri) {
        $registration = $serializer->denormalize([$field => $uri], ClientRegistration::class);
        $this->assertSame($uri, $registration->toArray()[$field]);
      }
    }
  }

  /**
   * Tests Drupal validates completed fields before creation and partial update.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client with the "original" software ID.
   */
  protected function doEntityValidation(): void {
    $this->deleteClients();
    $service = $this->registration();
    foreach ([
      new ClientRegistration(redirectUris: ['https://example.org/callback'], softwareId: str_repeat('a', 256)),
      new ClientRegistration(redirectUris: ['https://example.org/callback'], softwareVersion: str_repeat('b', 256)),
      new ClientRegistration(redirectUris: ['https://example.org/callback'], contacts: ['not an email']),
      new ClientRegistration(redirectUris: ['https://example.org/' . str_repeat('a', 256)]),
    ] as $input) {
      try {
        $service->registerClient($input);
        $this->fail('Invalid completed consumer must be rejected.');
      }
      catch (BadRequestHttpException $e) {
        $this->assertSame('Invalid client metadata', $e->getMessage());
      }
    }
    $this->assertCount(0, $this->container->get('entity_type.manager')->getStorage('consumer')->loadMultiple());
    $data = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback'], softwareId: 'original'));
    $cached = $this->consumer($data['client_id']);
    try {
      $service->updateClientMetadata($data['client_id'], new ClientRegistration(softwareId: str_repeat('x', 256)));
      $this->fail('Invalid partial update must be rejected.');
    }
    catch (BadRequestHttpException) {
      $this->assertSame('original', $cached->get('software_id')->value);
      $this->assertSame('original', $service->getClientMetadata($data['client_id'])['software_id']);
    }
  }

  /**
   * Tests rotation validates the replacement without changing rejected secrets.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client with a rotated secret.
   */
  protected function doSecretRotationValidation(): void {
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    $cached = $this->consumer($data['client_id']);
    $hash = $cached->get('secret')->value;
    $metadata = $service->getClientMetadata($data['client_id']);
    $definition = $cached->getFieldDefinition('secret');
    $this->assertInstanceOf(BaseFieldDefinition::class, $definition);
    /** @var \Drupal\Core\TypedData\DataDefinition $item_definition */
    $item_definition = $definition->getItemDefinition();
    $constraints = $item_definition->getConstraints();
    // Model an installed field constraint that rejects a new plaintext value.
    $definition->addPropertyConstraints('value', ['Regex' => ['pattern' => '/^\$/']]);
    $this->assertCount(0, $cached->validate());
    try {
      $service->rotateClientSecret($data['client_id']);
      $this->fail('An installed field constraint must reject the replacement.');
    }
    catch (BadRequestHttpException $exception) {
      $this->assertSame('Invalid client metadata', $exception->getMessage());
    }
    finally {
      $item_definition->setConstraints($constraints);
    }
    $this->assertSame($hash, $cached->get('secret')->value);
    $this->container->get('entity_type.manager')->getStorage('consumer')->resetCache();
    $this->assertSame($hash, $this->consumer($data['client_id'])->get('secret')->value);
    $this->assertSame($metadata, $service->getClientMetadata($data['client_id']));
    $this->assertTrue($service->validateRegistrationToken($data['client_id'], $data['registration_access_token']));

    $rotated = $service->rotateClientSecret($data['client_id']);
    $stored = $this->consumer($data['client_id'])->get('secret')->value;
    $password = $this->container->get('password');
    $this->assertTrue($password->check($rotated['client_secret'], $stored));
    $this->assertFalse($password->check($data['client_secret'], $stored));
    $this->assertSame($hash, $cached->get('secret')->value);
    $this->assertSame($metadata, $service->getClientMetadata($data['client_id']));
    $this->assertTrue($service->validateRegistrationToken($data['client_id'], $data['registration_access_token']));
  }

  /**
   * Tests failed deletion preserves credentials and native policy per item.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client with a stored native policy.
   */
  protected function doDeletionRollbackAndBulkOutcomes(): void {
    $service = $this->registration();
    $first = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/first']));
    $second = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/second']));
    $consumer = $this->consumer($first['client_id']);
    $name = 'simple_oauth_native_apps.consumer.' . $consumer->id();
    $this->config($name)->set('allow_custom_schemes_override', 'native')->save();
    $state = $this->container->get('state');
    $state->set('simple_oauth_registration_test.fail_delete_id', $consumer->id());
    $account = new UserSession(['uid' => 1]);
    $outcomes = $service->manageClients([
      ['client_id' => $first['client_id'], 'operation' => 'delete'],
      ['client_id' => $second['client_id'], 'operation' => 'delete'],
    ], $account, $this->container->get('serializer'));
    $state->delete('simple_oauth_registration_test.fail_delete_id');
    $this->assertSame([['status' => 'server_error'], ['status' => 'success']], $outcomes);
    $this->assertTrue($service->validateRegistrationToken($first['client_id'], $first['registration_access_token']));
    $this->assertSame($consumer->id(), $this->consumer($first['client_id'])->id());
    $this->assertSame('native', $this->container->get('config.factory')->get($name)->get('allow_custom_schemes_override'));
    $this->assertSame('native', $this->container->get('config.storage')->read($name)['allow_custom_schemes_override']);
    $this->assertFalse($service->validateRegistrationToken($second['client_id'], $second['registration_access_token']));
  }

  /**
   * Tests failed updates preserve storage, cache and safe per-item errors.
   *
   * Needs: the integration modules installed.
   * Leaves: a registered client named "Updated".
   */
  protected function doUpdateRollbackAndMetadataErrors(): void {
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(clientName: 'Original', redirectUris: ['https://example.org/callback']));
    $cached = $this->consumer($data['client_id']);
    $state = $this->container->get('state');
    $state->set('simple_oauth_registration_test.fail_update', TRUE);
    try {
      $service->updateClientMetadata($data['client_id'], new ClientRegistration(clientName: 'Changed'));
      $this->fail('The update write must fail.');
    }
    catch (EntityStorageException) {
      $state->delete('simple_oauth_registration_test.fail_update');
    }
    $this->assertSame('Original', $cached->label());
    $this->assertSame('Original', $service->getClientMetadata($data['client_id'])['client_name']);
    $controller = new ClientRegistrationController($service, $this->container->get('serializer'));
    $request = Request::create('/oauth/register/' . $data['client_id'], 'PUT', content: json_encode(['software_id' => str_repeat('x', 256)]));
    $request->headers->set('Authorization', 'Bearer ' . $data['registration_access_token']);
    $response = $controller->manage($request, $data['client_id']);
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame([
      'error' => 'invalid_client_metadata',
      'error_description' => 'Invalid client metadata',
    ], json_decode($response->getContent(), TRUE));
    $results = $service->manageClients([
      [
        'client_id' => $data['client_id'],
        'operation' => 'update',
        'metadata' => ['software_id' => str_repeat('x', 256)],
      ],
      [
        'client_id' => $data['client_id'],
        'operation' => 'update',
        'metadata' => ['client_name' => 'Updated'],
      ],
    ], new UserSession(['uid' => 1]), $this->container->get('serializer'));
    $this->assertSame([['status' => 'invalid_client_metadata'], ['status' => 'success']], $results);
  }

  /**
   * Tests an allowed plugin grant and the redirect URIs that grants require.
   *
   * Needs: native apps installed, and allowed_grant_types without
   * "native_app_authorization_code".
   * Leaves: a registered native client, and the settings as they were before.
   */
  protected function doInstalledGrant(): void {
    $serializer = $this->container->get('serializer');
    $metadata = [
      'redirect_uris' => ['com.example.app://oauth/callback'],
      'grant_types' => ['native_app_authorization_code'],
      'token_endpoint_auth_method' => 'none',
    ];
    try {
      $serializer->denormalize($metadata, ClientRegistration::class);
      $this->fail('A grant type that the settings do not list must be rejected.');
    }
    // The serializer type does not declare the HTTP exception.
    catch (\Exception $e) {
      $this->assertInstanceOf(BadRequestHttpException::class, $e);
      $this->assertSame('Invalid grant type: native_app_authorization_code', $e->getMessage());
    }
    $settings = $this->config('simple_oauth_client_registration.settings');
    $original = $settings->getRawData();
    $settings->set('allowed_grant_types', [...$original['allowed_grant_types'], 'native_app_authorization_code'])->save();
    $data = $this->registration()->registerClient($serializer->denormalize($metadata, ClientRegistration::class));
    $this->assertSame(['native_app_authorization_code'], $data['grant_types']);

    // Requested grant types. An empty list selects the configured defaults.
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $count = $storage->getQuery()->accessCheck(FALSE)->count()->execute();
    foreach ([[], ['authorization_code'], ['native_app_authorization_code']] as $grant_types) {
      try {
        $this->registration()->registerClient(new ClientRegistration(grantTypes: $grant_types));
        $this->fail('Registered without a redirect URI: ' . json_encode($grant_types));
      }
      catch (BadRequestHttpException $e) {
        $this->assertSame('redirect_uris must be a non-empty array', $e->getMessage());
      }
    }
    $this->assertSame($count, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    $settings->setData($original)->save();
  }

  /**
   * Tests localhost registration with native app validation enabled.
   *
   * Needs: native apps installed.
   * Leaves: a registered loopback client.
   */
  protected function doLocalhostRegistration(): void {
    $controller = ClientRegistrationController::create($this->container);
    $metadata = [
      'redirect_uris' => ['http://localhost:53500/callback'],
      'token_endpoint_auth_method' => 'none',
      'grant_types' => ['authorization_code', 'refresh_token'],
    ];
    $response = $controller->register(Request::create('/oauth/register', 'POST', content: json_encode($metadata)));
    $this->assertSame(201, $response->getStatusCode(), $response->getContent());
    $this->assertSame($metadata['redirect_uris'], json_decode($response->getContent(), TRUE)['redirect_uris']);
  }

  /**
   * Tests stored native policy is applied to completed consumer values.
   *
   * Needs: native apps installed.
   * Leaves: two registered clients, one with a stored "web" policy.
   */
  protected function doNativePolicy(): void {
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(
      redirectUris: ['com.example.app://oauth/callback'],
      tokenEndpointAuthMethod: 'none',
    ));
    $consumer = $this->consumer($data['client_id']);
    $this->config('simple_oauth_native_apps.consumer.' . $consumer->id())->set('allow_custom_schemes_override', 'web')->save();
    try {
      $service->updateClientMetadata($data['client_id'], new ClientRegistration(redirectUris: ['com.example.app://oauth/changed']));
      $this->fail('Stored consumer policy must reject custom redirects.');
    }
    catch (BadRequestHttpException) {
      $this->assertSame(['com.example.app://oauth/callback'], $service->getClientMetadata($data['client_id'])['redirect_uris']);
    }
    $web = $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/web'], applicationType: 'web'));
    $this->assertSame(['https://example.org/web'], $web['redirect_uris']);
  }

  /**
   * Tests declared native HTTPS clients retain routed PKCE policy and metadata.
   *
   * Needs: native apps installed with its default settings.
   * Leaves: three registered clients with administrative overrides.
   */
  protected function doDeclaredApplicationTypePolicy(): void {
    $service = $this->registration();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    foreach (['native', 'web', NULL] as $type) {
      $case = 'Case ' . ($type ?? 'undeclared') . ': ';
      $data = $service->registerClient(new ClientRegistration(
        redirectUris: ['https://example.org/callback'],
        tokenEndpointAuthMethod: 'none', applicationType: $type,
      ));
      $id = $data['client_id'];
      $consumer = $this->consumer($id);
      $expected = $type === 'native';
      $this->assertSame($expected, $detector->isNativeClient($consumer), $case . 'native classification.');
      $this->assertSame($expected ? 'native' : 'auto-detect', $consumer->get('native_app_override')->value, $case . 'stored override.');
      $this->assertSame('auto-detect', $consumer->get('native_app_enhanced_pkce')->value, $case . 'stored PKCE override.');
      $responses = [
        $data,
        $service->getClientMetadata($id),
        $service->updateClientMetadata($id, new ClientRegistration(clientName: 'Renamed')),
      ];
      foreach ($responses as $metadata) {
        $this->assertSame($expected ? 'native' : NULL, $metadata['application_type'] ?? NULL, $case . 'application_type.');
      }
      $this->assertRoutedNativePkce($id, $expected);
      // A web declaration cannot weaken a retained native classification.
      $service->updateClientMetadata($id, new ClientRegistration(applicationType: 'web'));
      $this->assertRoutedNativePkce($id, $expected);
      $service->updateClientMetadata($id, new ClientRegistration(applicationType: 'native'));
      $this->assertRoutedNativePkce($id, TRUE);
      // Explicit administrative classification and PKCE controls survive input.
      $consumer = $this->consumer($id);
      $consumer->set('native_app_override', 'web')->set('native_app_enhanced_pkce', 'native')->save();
      $updated = $service->updateClientMetadata($id, new ClientRegistration(applicationType: 'native'));
      $this->assertSame('web', $updated['application_type'], $case . 'administrative classification.');
      $this->assertSame('native', $this->consumer($id)->get('native_app_enhanced_pkce')->value, $case . 'administrative PKCE override.');
      $this->assertRoutedNativePkce($id, TRUE);
    }
  }

  /**
   * Tests a token storage failure cannot leave an orphaned consumer.
   *
   * Needs: the integration modules installed.
   * Leaves: no clients, and an empty credential table.
   */
  protected function doTokenFailureRollback(): void {
    $this->deleteClients();
    $service = $this->registration();
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $this->container->get('database')->schema()->dropTable('simple_oauth_client_registration_tokens');
    // fail() throws an \Exception subclass, so a flag records the failure.
    $failed = FALSE;
    try {
      $service->registerClient(new ClientRegistration(redirectUris: ['https://example.org/callback']));
    }
    catch (\Exception) {
      $failed = TRUE;
    }
    $this->assertTrue($failed, 'Token persistence must fail.');
    $this->assertCount(0, $storage->loadMultiple());
    $this->restoreTokenTable();
  }

  /**
   * Tests absent token storage and rollback after real revocation failures.
   *
   * Needs: the integration modules installed.
   * Leaves: no clients, and an empty credential table.
   */
  protected function doLifecycleStorageBoundaries(): void {
    $this->deleteClients();
    $consumer = $this->directConsumer('unregistered');
    $database = $this->container->get('database');
    $table = 'simple_oauth_client_registration_tokens';
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $token = $tokens->generateRegistrationAccessToken('unregistered');
    $broken = $this->createMock(Connection::class);
    $broken->method('schema')->willReturn($database->schema());
    $broken->method('delete')->willThrowException(new \RuntimeException('Credential storage failure'));
    $this->container->set('simple_oauth_client_registration.service.token', new RegistrationTokenService($broken, $this->container->get('logger.channel.simple_oauth_client_registration')));
    try {
      $consumer->delete();
      $this->fail('A real credential deletion failure must abort entity deletion.');
    }
    catch (EntityStorageException) {
      $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
      $storage->resetCache();
      $this->assertNotNull($storage->load($consumer->id()));
      $this->assertTrue($tokens->validateRegistrationAccessToken('unregistered', $token));
    }
    $this->container->set('simple_oauth_client_registration.service.token', $tokens);
    $database->schema()->dropTable($table);
    $consumer->delete();
    $consumer = $this->directConsumer('without-table');
    $consumer->set('client_id', 'still-without-table')->save();
    $consumer->delete();
    simple_oauth_client_registration_cron();
    $this->assertSame([], $this->container->get('entity_type.manager')->getStorage('consumer')->loadMultiple());
    $this->restoreTokenTable();
  }

  /**
   * Tests actual cron bounds cleanup and retains active and boundary tokens.
   *
   * Needs: the integration modules installed.
   * Leaves: an empty credential table, and a rebuilt container without the
   * clock and logger mocks.
   */
  protected function doBoundedTokenCron(): void {
    $this->deleteClients();
    // The clock must reach every service, so start from a new container.
    $this->resetContainer();
    $clock = $this->createMock(TimeInterface::class);
    $clock->method('getCurrentTime')->willReturn(2000000000);
    $this->container->set('datetime.time', $clock);
    $tokens = $this->container->get('simple_oauth_client_registration.service.token');
    $database = $this->container->get('database');
    $table = 'simple_oauth_client_registration_tokens';
    $insert = $database->insert($table)->fields(['client_id', 'token_hash', 'created', 'expires']);
    for ($i = 0; $i < 205; $i++) {
      $insert->values(['expired-' . $i, 'stable-hash-' . $i, 1, 1999999999]);
    }
    $insert->execute();
    $active = $tokens->generateRegistrationAccessToken('active');
    $boundary = $tokens->generateRegistrationAccessToken('boundary');
    $database->update($table)->fields(['expires' => 2000000000])->condition('client_id', 'boundary')->execute();
    $before = $database->select($table, 't')->fields('t')->condition('client_id', ['active', 'boundary'], 'IN')->execute()->fetchAllAssoc('client_id');
    $this->assertSame(2000000000, (int) $before['active']->created);
    $this->assertSame(2031536000, (int) $before['active']->expires);
    foreach ([107, 7, 2, 2] as $remaining) {
      $this->container->get('cron')->run();
      $this->assertSame($remaining, $this->tokenCount());
    }
    $after = $database->select($table, 't')->fields('t')->condition('client_id', ['active', 'boundary'], 'IN')->execute()->fetchAllAssoc('client_id');
    $this->assertEquals($before, $after);
    $this->assertTrue($tokens->validateRegistrationAccessToken('active', $active));
    $this->assertTrue($tokens->validateRegistrationAccessToken('boundary', $boundary));
    // The manual no-argument call still drains more than one cron batch.
    for ($i = 0; $i < 101; $i++) {
      $insert->values(['manual-' . $i, 'stable-hash-' . $i, 1, 1999999999]);
    }
    $insert->execute();
    $database->update($table)->fields(['expires' => 1999999999])->execute();
    $tokens->cleanupExpiredTokens();
    $this->assertSame(0, $this->tokenCount());
    $legacy = new RegistrationTokenService($database, $this->container->get('logger.channel.simple_oauth_client_registration'));
    $legacy->cleanupExpiredTokens();
    $tokens->generateRegistrationAccessToken('survives-failure');
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('log')->with(3, 'Registration token cleanup failed: @exception_type', $this->callback(static fn(array $context): bool => isset($context['@exception_type']) && !isset($context['exception']) && !isset($context['@message'])));
    $this->container->get('logger.factory')->get('simple_oauth_client_registration')->addLogger($logger);
    $database->schema()->dropField($table, 'expires');
    $this->container->get('cron')->run();
    $this->assertSame(1, $this->tokenCount());
    $this->restoreTokenTable();
    // Detach the logger that expects exactly one call, and the clock.
    $this->resetContainer();
  }

  /**
   * Tests grant scope filtering and the administrative client allowlist.
   *
   * Needs: the registration test module.
   * Leaves: the "test:read" and "test:machine" scopes, the current schema
   * fields and the anonymous current user.
   */
  protected function doScopeRestrictionsAndLegacyFields(): void {
    Role::create(['id' => 'scope_manager', 'label' => 'Scope manager'])
      ->grantPermission('administer consumer access settings')->save();
    $manager = User::create([
      'uid' => 2,
      'name' => 'Scope manager',
      'status' => 1,
      'roles' => ['scope_manager'],
    ]);
    $manager->save();
    $this->container->get('current_user')->setAccount($manager);
    foreach (['read' => ['authorization_code'], 'machine' => ['client_credentials']] as $name => $grants) {
      Oauth2Scope::create([
        'name' => 'test:' . $name,
        'description' => 'Registration scope fixture',
        'grant_types' => array_fill_keys($grants, ['status' => TRUE]),
        'umbrella' => FALSE,
        'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
        'granularity_configuration' => ['permission' => 'access content'],
      ])->save();
    }
    $service = $this->registration();
    $state = $this->container->get('state');
    foreach ([FALSE, TRUE] as $legacy) {
      if ($legacy) {
        $state->set('simple_oauth_registration_test.legacy_scope_field', TRUE);
        $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
        $this->container->get('entity_type.manager')->clearCachedDefinitions();
      }
      $data = $service->registerClient(new ClientRegistration(
        redirectUris: ['https://example.org/callback'],
        grantTypes: ['authorization_code', 'client_credentials'],
        scope: 'test:read test:machine unknown:scope',
      ));
      $consumer = $this->consumer($data['client_id']);
      $this->assertSame(!$legacy, $consumer->hasField('authorization_code_scopes'));
      $expected = $legacy ? ['test:machine'] : ['test:read', 'test:machine'];
      $this->assertEqualsCanonicalizing($expected, explode(' ', $data['scope']));
      $allowlist = $consumer->get('scopes')->getValue();
      $this->assertCount(1, $allowlist);
      foreach (['test:read', '', 'unknown:scope'] as $scope) {
        $updated = $service->updateClientMetadata($data['client_id'], new ClientRegistration(scope: $scope));
        $this->assertSame($allowlist, $this->consumer($data['client_id'])->get('scopes')->getValue());
        $expected = !$legacy && $scope === 'test:read' ? ['test:read', 'test:machine'] : ['test:machine'];
        $this->assertEqualsCanonicalizing($expected, explode(' ', $updated['scope']));
      }
    }
    $state->delete('simple_oauth_registration_test.legacy_scope_field');
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    $this->container->get('entity_type.manager')->clearCachedDefinitions();
    $this->container->get('current_user')->setAccount(new AnonymousUserSession());
  }

  /**
   * Tests registration remains usable without native fields or dependencies.
   *
   * Needs: native apps installed.
   * Leaves: native apps disabled, and a registered client.
   */
  protected function doDeclaredTypeWithoutNativeApps(): void {
    $this->disableModules(['simple_oauth_native_apps']);
    $this->setOverrides();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    $service = $this->registration();
    $data = $service->registerClient(new ClientRegistration(
      redirectUris: ['https://example.org/callback'],
      tokenEndpointAuthMethod: 'none', applicationType: 'native',
    ));
    $this->assertFalse($this->consumer($data['client_id'])->hasField('native_app_override'));
    $this->assertArrayNotHasKey('application_type', $service->getClientMetadata($data['client_id']));
    $this->assertSame('none', $service->updateClientMetadata($data['client_id'], new ClientRegistration(clientName: 'Renamed'))['token_endpoint_auth_method']);
  }

  /**
   * Tests uninstall preserves settings whose ownership cannot be proved.
   *
   * Needs: server metadata installed.
   * Leaves: Nothing that later helpers use.
   */
  protected function doUninstallOwnership(): void {
    $this->container->get('module_handler')->loadInclude('simple_oauth_client_registration', 'install');
    $name = 'simple_oauth_server_metadata.settings';
    $this->config($name)->delete();
    simple_oauth_client_registration_uninstall(FALSE);
    $this->assertTrue($this->config($name)->isNew());
    foreach ([
      'https://external.example.org/oauth/register',
      'https://example.org/oauth/register/extra',
      'https://example.org/oauth/register',
    ] as $endpoint) {
      $this->config($name)->set('registration_endpoint', $endpoint)->save();
      simple_oauth_client_registration_uninstall(FALSE);
      $this->assertSame($endpoint, $this->config($name)->get('registration_endpoint'));
    }
  }

  /**
   * Sets the container overrides that the registration helpers use.
   *
   * The standalone helpers before doStandaloneManagement() use the real URL
   * generator, as the module routes exist only after its installation. Call
   * this again after each module install, uninstall or container rebuild.
   */
  protected function setOverrides(): void {
    $generator = $this->createMock(UrlGeneratorInterface::class);
    $generator->method('generateFromRoute')->willReturn('https://example.org/oauth/register');
    $this->container->set('url_generator', $generator);
  }

  /**
   * Rebuilds the container and sets the overrides again.
   *
   * New service instances drop the mocks that earlier helpers injected.
   */
  private function resetContainer(): void {
    // The rebuild calls register(), which stores the new container.
    $this->container->get('kernel')->rebuildContainer();
    $this->setOverrides();
  }

  /**
   * Deletes all consumers and registration credentials.
   */
  private function deleteClients(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $storage->delete($storage->loadMultiple());
    $this->container->get('database')->truncate('simple_oauth_client_registration_tokens')->execute();
  }

  /**
   * Creates the credential table again after a helper dropped or changed it.
   */
  private function restoreTokenTable(): void {
    $this->container->get('database')->schema()->dropTable('simple_oauth_client_registration_tokens');
    $this->installSchema('simple_oauth_client_registration', ['simple_oauth_client_registration_tokens']);
  }

  /**
   * Asserts actual route matching selects authorization and token PKCE policy.
   *
   * @param string $client_id
   *   The registered client's public identifier.
   * @param bool $required
   *   Whether the native subscriber must reject a missing challenge/verifier.
   */
  private function assertRoutedNativePkce(string $client_id, bool $required): void {
    $routes = new RouteCollection();
    $provider = $this->container->get('router.route_provider');
    foreach (['authorize' => '/identity/consent', 'token' => '/identity/exchange'] as $endpoint => $path) {
      $route = clone $provider->getRouteByName('oauth2_token.' . $endpoint);
      $route->setPath($path);
      $routes->add('oauth2_token.' . $endpoint, $route);
    }
    $dispatcher = new EventDispatcher();
    $dispatcher->addSubscriber(new RouterListener(
      new UrlMatcher($routes, new RequestContext()),
      new RequestStack(),
    ));
    $dispatcher->addSubscriber($this->container->get('simple_oauth_native_apps.pkce_validation_subscriber'));
    $requests = [
      'authorize' => ['GET', '/identity/consent'],
      'token' => ['POST', '/identity/exchange'],
    ];
    foreach ($requests as $endpoint => [$method, $path]) {
      $request = Request::create($path, $method, ['client_id' => $client_id, 'grant_type' => 'authorization_code']);
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $dispatcher->dispatch($event, KernelEvents::REQUEST);
      $this->assertSame('oauth2_token.' . $endpoint, $request->attributes->get('_route'));
      $this->assertSame($required, $event->hasResponse(), $endpoint);
      if ($required) {
        $this->assertSame(400, $event->getResponse()->getStatusCode());
      }
    }
  }

  /**
   * Loads a consumer by its entity ID.
   *
   * @param int|string $id
   *   The entity ID.
   *
   * @return \Drupal\consumers\Entity\Consumer
   *   The consumer.
   */
  private function loadConsumer(int|string $id): Consumer {
    $consumer = Consumer::load($id);
    $this->assertInstanceOf(Consumer::class, $consumer);
    return $consumer;
  }

  /**
   * Sends an authenticated management request through the real controller.
   *
   * @param \Drupal\simple_oauth_client_registration\Controller\ClientRegistrationController $controller
   *   The controller under test.
   * @param string $id
   *   The public client identifier.
   * @param string $token
   *   The management credential.
   * @param string $method
   *   The HTTP method.
   * @param string $content
   *   The request body.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The management response.
   */
  private function managementRequest(ClientRegistrationController $controller, string $id, string $token, string $method = 'GET', string $content = ''): JsonResponse {
    $request = Request::create('/oauth/register/' . $id, $method, content: $content);
    $request->headers->set('Authorization', 'Bearer ' . $token);
    $request->attributes->set('_route', 'simple_oauth_client_registration.manage');
    $response = $controller->manage($request, $id);
    $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response);
    $this->container->get('event_dispatcher')->dispatch($event, KernelEvents::RESPONSE);
    return $response;
  }

  /**
   * Creates an administrative consumer with an explicit public identifier.
   *
   * @param string $id
   *   The public identifier.
   *
   * @return \Drupal\consumers\Entity\Consumer
   *   The saved consumer.
   */
  private function directConsumer(string $id): Consumer {
    $consumer = Consumer::create(['client_id' => $id, 'label' => 'Administrative client']);
    $consumer->save();
    return $consumer;
  }

  /**
   * Counts persisted registration credentials.
   *
   * @return int
   *   The number of credential records.
   */
  private function tokenCount(): int {
    return (int) $this->container->get('database')->select('simple_oauth_client_registration_tokens')->countQuery()->execute()->fetchField();
  }

  /**
   * Gets the registration service.
   *
   * @return \Drupal\simple_oauth_client_registration\Service\ClientRegistrationService
   *   The registration service.
   */
  private function registration(): ClientRegistrationService {
    return $this->container->get('simple_oauth_client_registration.service.registration');
  }

  /**
   * Loads a registered consumer.
   *
   * @param string $client_id
   *   The registered client identifier.
   *
   * @return \Drupal\consumers\Entity\Consumer
   *   The stored consumer.
   */
  private function consumer(string $client_id): Consumer {
    $consumers = $this->container->get('entity_type.manager')->getStorage('consumer')->loadByProperties(['client_id' => $client_id]);
    /** @var \Drupal\consumers\Entity\Consumer $consumer */
    $consumer = reset($consumers);
    return $consumer;
  }

}
