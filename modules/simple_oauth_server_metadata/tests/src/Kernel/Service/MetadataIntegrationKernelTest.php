<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_server_metadata\Kernel\Service;

use Defuse\Crypto\Core;
use Defuse\Crypto\Crypto;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\MemoryStorage;
use Drupal\Core\Config\StorageInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Routing\RouteBuildEvent;
use Drupal\Core\Routing\RoutingEvents;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Site\Settings;
use Drupal\KernelTests\KernelTestBase;
use Drupal\consumers\Entity\Consumer;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\simple_oauth\Authentication\TokenAuthUser;
use Drupal\simple_oauth\Entities\AccessTokenEntity;
use Drupal\simple_oauth\Entities\ClientEntity;
use Drupal\simple_oauth\Entity\Oauth2Scope;
use Drupal\simple_oauth\Entity\Oauth2Token;
use Drupal\simple_oauth\Plugin\Oauth2GrantManager;
use Drupal\simple_oauth\Repositories\OptionalRefreshTokenRepositoryInterface;
use Drupal\simple_oauth_device_flow\DeviceGrantType;
use Drupal\simple_oauth_server_metadata\Controller\OpenIdConfigurationController;
use Drupal\simple_oauth_server_metadata\Controller\ResourceMetadataController;
use Drupal\simple_oauth_server_metadata\Controller\ServerMetadataController;
use Drupal\simple_oauth_server_metadata\Controller\TokenIntrospectionController;
use Drupal\simple_oauth_server_metadata\Controller\TokenRevocationController;
use Drupal\simple_oauth_server_metadata\Event\ResourceMetadataEvent;
use Drupal\simple_oauth_server_metadata\Event\ResourceMetadataEvents;
use Drupal\simple_oauth_server_metadata\Form\ServerMetadataSettingsForm;
use Drupal\simple_oauth_server_metadata\Service\ClaimsAuthDiscoveryService;
use Drupal\simple_oauth_server_metadata\Service\ClientAuthenticationService;
use Drupal\simple_oauth_server_metadata\Service\EndpointDiscoveryService;
use Drupal\simple_oauth_server_metadata\Service\GrantTypeDiscoveryService;
use Drupal\simple_oauth_server_metadata\Service\OpenIdConfigurationService;
use Drupal\simple_oauth_server_metadata\Service\ResourceMetadataService;
use Drupal\simple_oauth_server_metadata\Service\ScopeDiscoveryService;
use Drupal\system\Controller\CsrfTokenController;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use GuzzleHttp\Psr7\ServerRequest;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\ClientEntityInterface as LeagueClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Tests server metadata installation, discovery and token endpoints.
 *
 * One Drupal install runs all scenarios. The module is not in $modules: the
 * first helpers install it. Then the optional modules are installed or
 * enabled in this order: client registration, then PKCE, native apps and
 * device flow, then static scopes, then language with URL prefixes.
 */
#[Group('simple_oauth_server_metadata')]
#[RunTestsInSeparateProcesses]
final class MetadataIntegrationKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'options',
    'serialization',
    'consumers',
    'simple_oauth',
    'simple_oauth_21',
  ];

  /**
   * PEM-encoded RSA private key reused across token signing helpers.
   *
   * @var string
   */
  private string $privateKey = '';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'user', 'simple_oauth']);
    foreach (['user', 'consumer', 'oauth2_token'] as $entity_type) {
      $this->installEntitySchema($entity_type);
    }
    // Module uninstall deletes the user data of the module.
    $this->installSchema('user', ['users_data']);
    // Reserve UID 1 so that no test account gets superuser access.
    User::create(['name' => 'reserved'])->save();
  }

  /**
   * Runs all server metadata scenarios on one Drupal install.
   */
  public function testServerMetadata(): void {
    $this->doSynchronizedInstallKeepsImportedSettings();
    $this->doFreshInstallAddsSiteLocales();
    $this->doLegacyResponseSettingsPostUpdate();
    $this->doGrantTypesWithoutOptionalModules();
    $this->doOpenIdResponseCapabilities();
    $this->doUnavailableEndpointFormPersistence();
    $this->doRegistrationEndpointFollowsAccessSetting();
    $this->doOptionalGrantIdentifiers();
    $this->doPkcePolicyCapabilities();
    $this->doDiscoveryClaimsParameterIsolation();
    $this->doOpenIdClaimsAllowlistMergesConfiguredClaims();
    $this->doConfigOverrideCacheability();
    $this->doTextareaListSubmission();
    $this->doTextareaZeroClaimSubmission();
    $this->doTextareaPartialAndEmptySubmissions();
    $this->doTextareaValidation();
    $this->doResponseSettingsAreNotStoredByForm();
    $this->doSparseDiscoveryLists();
    $this->doPartialEndpointSubmissionCompatibility();
    $this->doEndpointOverrides();
    $this->doDiscoveryVariesBySiteOrigin();
    $this->doOptionalUrlConsistency();
    $this->doCapabilityHelperConsistency();
    $this->doDuplicateOpenIdScopeIsJsonList();
    $this->doScopeCollectionInvalidationAndJsonLists();
    $this->doResourceEventCacheabilityIsolation();
    $this->doResourceExtensionValues();
    $this->doResourceExtensionRequiredFields();
    $this->doLifecycleInvalidation();
    $this->doBasicEncodedAndLegacyCredentials();
    $this->doAuthenticatedIssuerConsistency();
    $this->doRevocationAuthorityAndPrivacy();
    $this->doTokenEndpointsForUnsavedConsumer();
    $this->doIntrospectionUsesTokenScopedPermissions();
    $this->doStaticScopeAdapter();
    $this->doEndpointsHaveNoLanguagePrefix();
    $this->doAutomaticEndpointFormPersistence();
    $this->doEndpointOverrideFormPersistence();
    $this->doAutomaticEndpointRouteMoves();
  }

  /**
   * Tests a syncing module install does not change imported settings.
   *
   * Needs: the module is not installed.
   * Leaves: the module is not installed and has no settings.
   */
  protected function doSynchronizedInstallKeepsImportedSettings(): void {
    $name = 'simple_oauth_server_metadata.settings';
    $data = [
      'registration_endpoint' => 'https://imported.example/Register',
      'revocation_endpoint' => 'https://imported.example/Revoke',
      'introspection_endpoint' => 'https://imported.example/Inspect',
      'device_authorization_endpoint' => 'https://imported.example/Device',
      'ui_locales_supported' => ['fr-CA', 'de-DE'],
      'additional_claims_supported' => ['zeta', 'alpha'],
    ];
    // Imported configuration can exist before the module's install hook runs.
    $this->container->get('config.storage')->write($name, $data);
    $this->container->get('config.factory')->reset($name);
    $installer = $this->container->get('config.installer');
    $installer->setSourceStorage(new MemoryStorage());
    $installer->setSyncing(TRUE);
    try {
      $this->container->get('module_installer')->install(['simple_oauth_server_metadata'], FALSE);
      $this->assertSame($data, $this->container->get('config.storage')->read($name));
    }
    finally {
      $this->container->get('config.installer')->setSyncing(FALSE);
    }
    // Uninstall the module, so that the next helper installs it from zero.
    $this->container->get('module_installer')->uninstall(['simple_oauth_server_metadata']);
  }

  /**
   * Tests a fresh install adds the site languages as UI locales.
   *
   * Needs: the module is not installed and the site has only English.
   * Leaves: the module installed with its default settings and routes.
   */
  protected function doFreshInstallAddsSiteLocales(): void {
    $this->container->get('module_installer')->install(['simple_oauth_server_metadata'], FALSE);
    $this->assertSame(['en-US'], $this->config('simple_oauth_server_metadata.settings')->get('ui_locales_supported'));
    $this->container->get('router.builder')->rebuild();
  }

  /**
   * Tests the post update removes only the legacy response settings.
   *
   * Needs: the module settings.
   * Leaves: Nothing that later helpers use.
   */
  protected function doLegacyResponseSettingsPostUpdate(): void {
    $this->container->get('module_handler')->loadInclude('simple_oauth_server_metadata', 'php', 'simple_oauth_server_metadata.post_update');
    // The keys are no longer in the schema and the config API validates every
    // save, so write the legacy data straight to storage to reproduce a site
    // that installed an earlier version of the module.
    $name = 'simple_oauth_server_metadata.settings';
    $storage = $this->container->get('config.storage');
    $before = $storage->read($name);
    $storage->write($name, $before + [
      'response_types_supported' => ['code', 'id_token'],
      'response_modes_supported' => ['query', 'fragment'],
    ]);
    $this->container->get('config.factory')->reset($name);

    simple_oauth_server_metadata_post_update_remove_legacy_response_settings();

    $this->assertSame($before, $storage->read($name));
  }

  /**
   * Tests grant and response capabilities of the upstream grant plugins.
   *
   * Needs: the PKCE, native apps and device flow modules are not enabled.
   * Leaves: Nothing that later helpers use.
   */
  protected function doGrantTypesWithoutOptionalModules(): void {
    $service = $this->container->get('simple_oauth_server_metadata.grant_type_discovery');
    $this->assertEqualsCanonicalizing([
      'authorization_code',
      'client_credentials',
      'refresh_token',
    ], $service->getGrantTypesSupported());
    $this->assertSame(['code'], $service->getResponseTypesSupported());
    $this->assertSame(['query'], $service->getResponseModesSupported());
    // Without the PKCE module, discovery lists both RFC 7636 methods.
    $claims = $this->container->get('simple_oauth_server_metadata.claims_auth_discovery');
    $this->assertSame(['S256', 'plain'], $claims->getCodeChallengeMethodsSupported());
    $this->assertNotContains('config:simple_oauth_pkce.settings', $claims->getCacheTags());

    // Token endpoint grants do not advertise authorization responses.
    $token_only = $this->createDiscoveryWithGrants(['client_credentials', 'refresh_token']);
    $this->assertEqualsCanonicalizing([
      'client_credentials',
      'refresh_token',
    ], $token_only->getGrantTypesSupported());
    $this->assertSame([], $token_only->getResponseTypesSupported());
    $this->assertSame([], $token_only->getResponseModesSupported());
  }

  /**
   * Tests public OpenID metadata against the real grant capabilities.
   *
   * Needs: the upstream grant plugins.
   * Leaves: OpenID Connect enabled.
   */
  protected function doOpenIdResponseCapabilities(): void {
    $endpoints = $this->createMock(EndpointDiscoveryService::class);
    foreach (['getIssuer', 'getAuthorizationEndpoint', 'getTokenEndpoint', 'getUserInfoEndpoint', 'getJwksUri'] as $method) {
      $endpoints->method($method)->willReturn('https://issuer.example/' . $method);
    }
    $scopes = $this->createMock(ScopeDiscoveryService::class);
    $scopes->method('getScopesSupported')->willReturn(['openid']);
    $scopes->method('getCacheTags')->willReturn([]);
    $scopes->method('getCacheContexts')->willReturn([]);
    $scopes->method('getCacheMaxAge')->willReturn(-1);
    $claims = $this->createMock(ClaimsAuthDiscoveryService::class);
    $claims->method('getCacheTags')->willReturn([]);
    $claims->method('getCacheContexts')->willReturn([]);
    $claims->method('getCacheMaxAge')->willReturn(-1);
    $claims->method('getSubjectTypesSupported')->willReturn(['public']);
    $claims->method('getIdTokenSigningAlgValuesSupported')->willReturn(['RS256']);
    $factory = $this->container->get('config.factory');
    foreach (['OIDC enabled' => FALSE, 'OIDC disabled' => TRUE] as $case => $disabled) {
      $this->config('simple_oauth.settings')->set('disable_openid_connect', $disabled)->save();
      $grants = $this->createDiscoveryWithGrants(['authorization_code']);
      $openid = new OpenIdConfigurationService($factory, $endpoints, $scopes, $grants, $claims, ['sub']);
      $metadata = $openid->getOpenIdConfiguration();
      $this->assertSame(['code'], $metadata['response_types_supported'], "Case '$case': response types.");
      $this->assertTrue($metadata['authorization_code_flow_enabled'], "Case '$case': code flow.");
    }
    // OpenID Connect Discovery requires response_types_supported.
    $grants = $this->createDiscoveryWithGrants(['client_credentials']);
    $openid = new OpenIdConfigurationService($factory, $endpoints, $scopes, $grants, $claims, ['sub']);
    try {
      $openid->getOpenIdConfiguration();
      $this->fail('Case no authorization grant: expected InvalidArgumentException.');
    }
    catch (\InvalidArgumentException $e) {
      $this->assertStringContainsString('response_types_supported', $e->getMessage());
    }
    $this->config('simple_oauth.settings')->set('disable_openid_connect', FALSE)->save();
  }

  /**
   * Tests unavailable optional modules preserve explicit endpoint overrides.
   *
   * Needs: the client registration and device flow modules are not enabled.
   * Leaves: empty registration and device authorization endpoint settings.
   */
  protected function doUnavailableEndpointFormPersistence(): void {
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ServerMetadataSettingsForm::class);
    $this->assertArrayNotHasKey('device_authorization_endpoint', $form['endpoints']);
    $overrides = [
      'registration_endpoint' => 'https://external.example/Register',
      'device_authorization_endpoint' => 'https://external.example/Device',
    ];
    $state = (new FormState())->setValues(['service_documentation' => 'https://updated.example/docs']);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $responses = [
      ServerMetadataController::create($this->container)->__invoke(),
      OpenIdConfigurationController::create($this->container)->configuration(),
    ];
    foreach ($responses as $response) {
      $metadata = json_decode($response->getContent(), TRUE);
      foreach ($overrides as $field => $value) {
        $this->assertArrayNotHasKey($field, $metadata);
      }
    }
    $config = $this->config('simple_oauth_server_metadata.settings');
    foreach ($overrides as $field => $value) {
      $config->set($field, $value);
    }
    $config->save();
    // The device field is absent when its module is unavailable.
    $state = (new FormState())->setValues(['service_documentation' => 'https://partial.example/docs']);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($overrides as $field => $value) {
      $this->assertSame($value, $this->config('simple_oauth_server_metadata.settings')->get($field));
    }
    $responses = [
      ServerMetadataController::create($this->container)->__invoke(),
      OpenIdConfigurationController::create($this->container)->configuration(),
    ];
    foreach ($responses as $response) {
      $metadata = json_decode($response->getContent(), TRUE);
      foreach ($overrides as $field => $value) {
        $this->assertSame($value, $metadata[$field]);
      }
    }
    $this->clearEndpointSettings();
  }

  /**
   * Tests the registration endpoint is advertised only for open registration.
   *
   * Needs: the client registration module is not installed.
   * Leaves: the client registration module installed with open registration.
   */
  protected function doRegistrationEndpointFollowsAccessSetting(): void {
    $this->container->get('module_installer')->install(['simple_oauth_client_registration']);
    $this->container->get('router.builder')->rebuild();
    $discovery = $this->container->get('simple_oauth_server_metadata.endpoint_discovery');
    $this->assertNotNull($discovery->getRegistrationEndpoint());
    $this->config('simple_oauth_server_metadata.settings')->set('registration_endpoint', 'https://example.org/oauth/register')->save();
    foreach (['permission', 'disabled'] as $access) {
      $this->config('simple_oauth_client_registration.settings')->set('registration_access', $access)->save();
      $this->assertNull($discovery->getRegistrationEndpoint(), $access);
      $metadata = $this->container->get('simple_oauth_server_metadata.server_metadata')->getServerMetadata();
      $this->assertArrayNotHasKey('registration_endpoint', $metadata, $access);
      $openid = $this->container->get('simple_oauth_server_metadata.openid_configuration')->getOpenIdConfiguration();
      $this->assertArrayNotHasKey('registration_endpoint', $openid, $access);
    }
    $this->config('simple_oauth_client_registration.settings')->set('registration_access', 'open')->save();
    $metadata = $this->container->get('simple_oauth_server_metadata.server_metadata')->getServerMetadata();
    $this->assertSame('https://example.org/oauth/register', $metadata['registration_endpoint']);
    $this->clearEndpointSettings();
  }

  /**
   * Tests optional grants publish wire identifiers instead of plugin IDs.
   *
   * Needs: the PKCE, native apps and device flow modules are not enabled.
   * Leaves: PKCE enabled with its default settings, device flow enabled with
   *   its routes, native apps disabled again.
   */
  protected function doOptionalGrantIdentifiers(): void {
    $this->enableModules(['simple_oauth_pkce', 'simple_oauth_native_apps', 'simple_oauth_device_flow']);
    $this->installConfig(['simple_oauth_pkce']);
    // Discovery must not change the refresh token repository that later
    // token requests share.
    $refresh = $this->createMock(OptionalRefreshTokenRepositoryInterface::class);
    $refresh->expects($this->never())->method('disableRefreshToken');
    $this->container->set('simple_oauth.repositories.refresh_token', $refresh);
    $this->container->get('plugin.manager.oauth2_grant.processor')->clearCachedDefinitions();
    $service = $this->container->get('simple_oauth_server_metadata.grant_type_discovery');
    $this->assertEqualsCanonicalizing([
      'authorization_code',
      'client_credentials',
      'refresh_token',
      DeviceGrantType::CANONICAL,
    ], $service->getGrantTypesSupported());
    $this->assertSame(['code'], $service->getResponseTypesSupported());
    $native_only = $this->createDiscoveryWithGrants(['native_app_authorization_code']);
    $this->assertSame(['authorization_code'], $native_only->getGrantTypesSupported());
    $this->assertSame(['code'], $native_only->getResponseTypesSupported());
    // Native apps adds consumer base fields that enableModules() does not
    // create in the database. Later helpers save consumers.
    $this->disableModules(['simple_oauth_native_apps']);
    $this->container->get('router.builder')->rebuild();
  }

  /**
   * Tests installed, optional and disabled PKCE policy and method toggles.
   *
   * Needs: the PKCE module and its settings.
   * Leaves: the PKCE default settings.
   */
  protected function doPkcePolicyCapabilities(): void {
    // Discovery must advertise only the methods the policy accepts, so
    // clients never pick the weaker plain method from discovery.
    $config = $this->config('simple_oauth_pkce.settings');
    foreach ([
      ['mandatory', TRUE, FALSE, ['S256']],
      ['optional', FALSE, TRUE, ['plain']],
      ['disabled', FALSE, FALSE, ['S256', 'plain']],
    ] as [$enforcement, $s256, $plain, $expected]) {
      $config->set('enforcement', $enforcement)->set('s256_enabled', $s256)->set('plain_enabled', $plain)->save();
      $responses = [
        ServerMetadataController::create($this->container)->__invoke(),
        OpenIdConfigurationController::create($this->container)->configuration(),
      ];
      foreach ($responses as $response) {
        $this->assertSame($expected, json_decode($response->getContent(), TRUE)['code_challenge_methods_supported'], $enforcement);
        $this->assertContains('config:simple_oauth_pkce.settings', $response->getCacheableMetadata()->getCacheTags(), $enforcement);
      }
    }
    $config->set('enforcement', 'mandatory')->set('s256_enabled', TRUE)->set('plain_enabled', FALSE)->save();
  }

  /**
   * Tests discovery uses its own claims without replacing upstream claims.
   *
   * Needs: OpenID Connect enabled and no additional claims.
   * Leaves: Nothing that later helpers use.
   */
  protected function doDiscoveryClaimsParameterIsolation(): void {
    $upstream = $this->container->getParameter('simple_oauth.openid.claims');
    foreach (['name', 'preferred_username', 'email', 'email_verified'] as $claim) {
      $this->assertContains($claim, $upstream);
    }
    $metadata = $this->container->get('simple_oauth_server_metadata.openid_configuration')->getOpenIdConfiguration();
    $this->assertSame([
      'sub', 'iss', 'aud', 'exp', 'iat', 'auth_time', 'name', 'given_name',
      'family_name', 'preferred_username', 'email', 'email_verified',
      'nonce', 'acr', 'amr', 'azp',
    ], $metadata['claims_supported']);
  }

  /**
   * Tests the claims that UserInfo and the ID token can return.
   *
   * Needs: the module installed and no additional claims.
   * Leaves: no additional claims and no settings.php override.
   */
  protected function doOpenIdClaimsAllowlistMergesConfiguredClaims(): void {
    $name = 'simple_oauth_server_metadata.settings';
    $upstream = $this->container->getParameter('simple_oauth.openid.claims');
    $allowlist = $this->container->get('simple_oauth_server_metadata.openid_claims_allowlist');
    $config = $this->config($name);

    // Sparse keys, the name '0', a duplicate and JWT registered claim names.
    $config->set('additional_claims_supported', [
      2 => '0',
      5 => 'custom_claim',
      6 => 'custom_claim',
      7 => 'iss',
      8 => 'jti',
    ])->save();
    $this->assertSame(array_values(array_unique(array_merge($upstream, ['0', 'custom_claim']))), $allowlist->getClaims());

    $factory = $this->container->get('config.factory');
    $GLOBALS['config'][$name]['additional_claims_supported'] = ['override_claim'];
    $factory->reset($name);
    $this->assertContains('override_claim', $allowlist->getClaims());
    unset($GLOBALS['config'][$name]);
    $factory->reset($name);

    $config->set('additional_claims_supported', [])->save();
  }

  /**
   * Tests real configuration overrides on repeated controller responses.
   *
   * Needs: PKCE and client registration installed, open registration.
   * Leaves: an inactive configuration override on the config factory, no
   *   stored UI locales.
   */
  protected function doConfigOverrideCacheability(): void {
    // Stored list items merge with the sparse list items of the override.
    $this->config('simple_oauth_server_metadata.settings')->set('ui_locales_supported', [])->save();
    $factory = $this->container->get('config.factory');
    $stack = $this->container->get('request_stack');
    $override = new class ($stack) implements ConfigFactoryOverrideInterface {

      /**
       * The current override values, keyed by configuration name.
       */
      public array $values = [];

      /**
       * The current override dependencies, keyed by configuration name.
       *
       * @var \Drupal\Core\Cache\CacheableMetadata[]
       */
      public array $dependencies = [];

      /**
       * Constructs an override that varies by the current request.
       *
       * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
       *   The current request stack.
       */
      public function __construct(private readonly RequestStack $requestStack) {}

      /**
       * {@inheritdoc}
       */
      public function loadOverrides($names): array {
        $values = array_intersect_key($this->values, array_flip($names));
        $variant = $this->requestStack->getCurrentRequest()?->query->get('variant');
        if ($variant !== NULL && isset($values['simple_oauth_server_metadata.settings'])) {
          foreach (['service_documentation', 'resource_documentation'] as $field) {
            $values['simple_oauth_server_metadata.settings'][$field] .= $variant;
          }
          $values['simple_oauth_server_metadata.settings']['ui_locales_supported'] = [
            7 => $variant === 'first' ? 'fr' : 'de',
            3 => 'en',
          ];
        }
        return $values;
      }

      /**
       * {@inheritdoc}
       */
      public function getCacheSuffix(): string {
        return 'metadata-test:' . $this->requestStack->getCurrentRequest()?->query->get('variant');
      }

      /**
       * {@inheritdoc}
       */
      public function createConfigObject($name, $collection = StorageInterface::DEFAULT_COLLECTION) {
        return NULL;
      }

      /**
       * {@inheritdoc}
       */
      public function getCacheableMetadata($name): CacheableMetadata {
        return $this->dependencies[$name] ?? new CacheableMetadata();
      }

    };
    $factory->addOverride($override);
    $dispatcher = $this->container->get('event_dispatcher');
    $listener = static function (ResourceMetadataEvent $event): void {
      $event->addCacheTags(['extension:resource']);
    };
    $dispatcher->addListener(ResourceMetadataEvents::BUILD, $listener);
    $config_names = [
      'metadata' => 'simple_oauth_server_metadata.settings',
      'oauth' => 'simple_oauth.settings',
      'pkce' => 'simple_oauth_pkce.settings',
      'registration' => 'simple_oauth_client_registration.settings',
    ];
    foreach ($config_names as $label => $config_name) {
      // Each case starts without the overrides of the previous case.
      $override->values = [];
      $override->dependencies = [];
      $claims = new class ($factory, $this->container->get('simple_oauth_pkce.settings')) extends ClaimsAuthDiscoveryService {

        /**
         * Sets cacheability defaults supplied by an extending module.
         */
        public function addDefaults(): void {
          $this->cacheTags[] = 'extension:claims';
          $this->cacheContexts[] = 'url.query_args:claims';
        }

      };
      $claims->addDefaults();
      $this->container->set('simple_oauth_server_metadata.claims_auth_discovery', $claims);
      $this->resetServices([
        'simple_oauth_server_metadata.server_metadata',
        'simple_oauth_server_metadata.openid_configuration',
      ]);
      $server = ServerMetadataController::create($this->container);
      $openid = OpenIdConfigurationController::create($this->container);
      $resource = ResourceMetadataController::create($this->container);
      foreach ([0, 120, Cache::PERMANENT] as $generation => $max_age) {
        $case = "Case '$label', generation $generation";
        $context = ['url.query_args:variant', 'languages:language_interface', NULL][$generation];
        $tag = 'override:generation' . $generation;
        $override->dependencies[$config_name] = (new CacheableMetadata())
          ->setCacheTags($generation < 2 ? [$tag] : [])
          ->setCacheContexts($context !== NULL ? [$context] : [])
          ->setCacheMaxAge($max_age);
        $override->values[$config_name] = match ($config_name) {
          'simple_oauth_server_metadata.settings' => [
            'service_documentation' => 'https://docs.example/' . $generation,
            'resource_documentation' => 'https://docs.example/' . $generation,
            'ui_locales_supported' => [2 => 'fr', 5 => 'en'],
            'additional_claims_supported' => [2 => '0', 5 => 'custom'],
            'additional_signing_algorithms' => [2 => 'ES256', 5 => 'RS384'],
          ],
          'simple_oauth.settings' => ['disable_openid_connect' => $generation === 1],
          'simple_oauth_client_registration.settings' => ['registration_access' => $generation === 1 ? 'disabled' : 'open'],
          'simple_oauth_pkce.settings' => [
            'enforcement' => 'optional',
            's256_enabled' => $generation !== 1,
            'plain_enabled' => $generation === 1,
          ],
        };
        $factory->reset();
        $source = serialize($factory->get($config_name)->getRawData());
        $stored_source = serialize($this->container->get('config.storage')->read($config_name));
        $override_source = serialize($override->values);
        $claims->getClaimsSupported();
        $claims->getCodeChallengeMethodsSupported();
        if (in_array($config_name, ['simple_oauth.settings', 'simple_oauth_pkce.settings'], TRUE)) {
          $this->assertSame($max_age, $claims->getCacheMaxAge(), "$case: claims max-age.");
          $this->assertSame($generation < 2, in_array($tag, $claims->getCacheTags(), TRUE), "$case: claims tag.");
        }
        $responses = ['server' => $server()];
        if ($config_name !== 'simple_oauth.settings' || $generation !== 1) {
          $responses['openid'] = $openid->configuration();
        }
        if ($config_name === 'simple_oauth_server_metadata.settings') {
          $responses['resource'] = $resource();
        }
        foreach ($responses as $name => $response) {
          $where = "$case, $name response";
          $metadata = json_decode($response->getContent(), TRUE);
          $cacheability = $response->getCacheableMetadata();
          $this->assertContains('config:' . $config_name, $cacheability->getCacheTags(), $where);
          $this->assertSame($generation < 2 ? $max_age : ($name === 'openid' ? 3600 : Cache::PERMANENT), $cacheability->getCacheMaxAge(), $where);
          if ($generation < 2) {
            $this->assertContains($tag, $cacheability->getCacheTags(), $where);
            $this->assertContains($context, $cacheability->getCacheContexts(), $where);
          }
          if ($generation > 0) {
            $this->assertNotContains('override:generation0', $cacheability->getCacheTags(), $where);
            $this->assertNotContains('url.query_args:variant', $cacheability->getCacheContexts(), $where);
          }
          if ($generation === 2) {
            $this->assertNotContains('override:generation1', $cacheability->getCacheTags(), $where);
            $this->assertNotContains('languages:language_interface', $cacheability->getCacheContexts(), $where);
          }
          if ($config_name === 'simple_oauth_server_metadata.settings') {
            $this->assertSame('https://docs.example/' . $generation, $metadata[$name === 'resource' ? 'resource_documentation' : 'service_documentation'], $where);
            if ($name !== 'resource') {
              $decoded = json_decode($response->getContent());
              $this->assertSame(['fr', 'en'], $decoded->ui_locales_supported, $where);
              $this->assertSame([2 => 'fr', 5 => 'en'], $factory->get($config_name)->get('ui_locales_supported'), $where);
              if ($name === 'server') {
                $this->assertSame(['0', 'custom'], $decoded->additional_claims_supported, $where);
                $this->assertSame(['ES256', 'RS384'], $decoded->additional_signing_algorithms, $where);
              }
              else {
                $this->assertContains('0', $decoded->claims_supported, $where);
                $this->assertSame(['RS256', 'ES256', 'RS384'], $decoded->id_token_signing_alg_values_supported, $where);
              }
            }
          }
          elseif ($config_name === 'simple_oauth_client_registration.settings') {
            $this->assertSame($generation !== 1, isset($metadata['registration_endpoint']), $where);
          }
          elseif ($config_name === 'simple_oauth_pkce.settings') {
            $this->assertSame($generation === 1 ? ['plain'] : ['S256'], $metadata['code_challenge_methods_supported'], $where);
          }
          else {
            $this->assertSame($generation !== 1, in_array('openid', $metadata['scopes_supported'] ?? [], TRUE), $where);
            $this->assertSame($generation !== 1, isset($metadata['claims_supported']), $where);
          }
          if ($name !== 'resource') {
            $this->assertContains('oauth2_scope', $cacheability->getCacheTags(), $where);
            $this->assertContains('extension:claims', $cacheability->getCacheTags(), $where);
            $this->assertContains('url.query_args:claims', $cacheability->getCacheContexts(), $where);
          }
          else {
            $this->assertContains('extension:resource', $cacheability->getCacheTags(), $where);
          }
        }
        $this->assertSame($source, serialize($factory->get($config_name)->getRawData()), "$case: effective configuration.");
        $this->assertSame($stored_source, serialize($this->container->get('config.storage')->read($config_name)), "$case: stored configuration.");
        $this->assertSame($override_source, serialize($override->values), "$case: override values.");
      }
      if ($config_name === 'simple_oauth_server_metadata.settings') {
        $override->dependencies[$config_name] = (new CacheableMetadata())->setCacheContexts(['url.query_args:variant']);
        $override->values[$config_name] = [
          'service_documentation' => 'https://docs.example/context/',
          'resource_documentation' => 'https://docs.example/context/',
        ];
        $keys = [];
        foreach (['first', 'second'] as $variant) {
          $case = "Case '$label', variant $variant";
          $stack->push(Request::create('https://issuer.example/?variant=' . $variant));
          try {
            $variant_responses = [$server(), $openid->configuration(), $resource()];
            foreach ($variant_responses as $variant_response) {
              $metadata = json_decode($variant_response->getContent(), TRUE);
              $this->assertSame('https://docs.example/context/' . $variant, $metadata['resource_documentation'] ?? $metadata['service_documentation'], $case);
              $this->assertContains('url.query_args:variant', $variant_response->getCacheableMetadata()->getCacheContexts(), $case);
              if (!isset($metadata['resource'])) {
                $this->assertSame([$variant === 'first' ? 'fr' : 'de', 'en'], json_decode($variant_response->getContent())->ui_locales_supported, $case);
              }
            }
            $keys[] = $this->container->get('cache_contexts_manager')->convertTokensToKeys($variant_responses[2]->getCacheableMetadata()->getCacheContexts())->getKeys();
          }
          finally {
            $stack->pop();
          }
        }
        $this->assertNotSame($keys[0], $keys[1], "Case '$label': cache keys vary by variant.");
      }
    }
    // The config factory has no API to remove an override, so empty it.
    $override->values = [];
    $override->dependencies = [];
    $factory->reset();
    $dispatcher->removeListener(ResourceMetadataEvents::BUILD, $listener);
    $this->resetServices([
      'simple_oauth_server_metadata.claims_auth_discovery',
      'simple_oauth_server_metadata.server_metadata',
      'simple_oauth_server_metadata.openid_configuration',
    ]);
  }

  /**
   * Tests textarea parsing through the real form build, validation and save.
   *
   * Needs: the module settings.
   * Leaves: saved locale, claim and algorithm lists.
   */
  protected function doTextareaListSubmission(): void {
    $builder = $this->container->get('form_builder');
    $state = (new FormState())->setValues([
      'ui_locales_supported' => " en \n\n fr \n \n en ",
      'additional_claims_supported' => " custom \n\n 0 \n \n custom ",
      'additional_signing_algorithms' => " ES256 \n\n RS384 \n \n ES256 ",
    ]);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $expected = [
      'ui_locales_supported' => ['en', 'fr', 'en'],
      'additional_claims_supported' => ['custom', '0', 'custom'],
      'additional_signing_algorithms' => ['ES256', 'RS384', 'ES256'],
    ];
    $config = $this->config('simple_oauth_server_metadata.settings');
    $form = $builder->getForm(ServerMetadataSettingsForm::class);
    foreach ($expected as $field => $values) {
      $this->assertSame($values, $config->get($field));
      $this->assertSame(implode("\n", $values), $form['capabilities'][$field]['#value']);
    }
    $server = json_decode(ServerMetadataController::create($this->container)->__invoke()->getContent());
    $openid = json_decode(OpenIdConfigurationController::create($this->container)->configuration()->getContent());
    $this->assertSame($expected['ui_locales_supported'], $server->ui_locales_supported);
    $this->assertSame($expected['ui_locales_supported'], $openid->ui_locales_supported);
    $this->assertSame($expected['additional_claims_supported'], $server->additional_claims_supported);
    $this->assertCount(1, array_keys($openid->claims_supported, 'custom', TRUE));
    $this->assertContains('0', $openid->claims_supported);
    $this->assertSame(['RS256', 'ES256', 'RS384', 'ES256'], $openid->id_token_signing_alg_values_supported);
  }

  /**
   * Tests a single zero claim survives actual form validation and submission.
   *
   * Needs: the module settings.
   * Leaves: a saved claim list with one zero claim.
   */
  protected function doTextareaZeroClaimSubmission(): void {
    $state = (new FormState())->setValues(['additional_claims_supported' => '0']);
    $this->container->get('form_builder')->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $this->assertSame(['0'], $this->config('simple_oauth_server_metadata.settings')->get('additional_claims_supported'));
  }

  /**
   * Tests omitted external values and explicitly empty text areas separately.
   *
   * Needs: the module settings.
   * Leaves: no locale, claim and algorithm lists.
   */
  protected function doTextareaPartialAndEmptySubmissions(): void {
    $values = [
      'ui_locales_supported' => ['fr', 'en'],
      'additional_claims_supported' => ['custom', '0'],
      'additional_signing_algorithms' => ['ES256', 'RS384'],
    ];
    $config = $this->config('simple_oauth_server_metadata.settings');
    foreach ($values as $field => $value) {
      $config->set($field, $value);
    }
    $config->save();
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ServerMetadataSettingsForm::class);
    $object = ServerMetadataSettingsForm::create($this->container);
    // External callers may validate and submit only the provided values.
    $state = (new FormState())->setValues([
      'service_documentation' => 'https://updated.example/docs',
    ]);
    $object->validateForm($form, $state);
    $this->assertSame([], $state->getErrors());
    $object->submitForm($form, $state);
    $config = $this->config($config->getName());
    foreach ($values as $field => $value) {
      $this->assertSame($value, $config->get($field));
    }
    $this->assertSame('https://updated.example/docs', $config->get('service_documentation'));

    $state = (new FormState())->setValues(['service_documentation' => 'https://partial.example/docs']);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($values as $field => $value) {
      $this->assertSame($value, $this->config($config->getName())->get($field));
    }
    $state = (new FormState())->setValues([
      'ui_locales_supported' => '',
      'additional_claims_supported' => " \n\n ",
      'additional_signing_algorithms' => '',
    ]);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($values as $field => $value) {
      $this->assertNull($this->config($config->getName())->get($field));
    }
  }

  /**
   * Tests locale and signing algorithm validation rejects invalid input.
   *
   * Needs: the module settings.
   * Leaves: Nothing that later helpers use.
   */
  protected function doTextareaValidation(): void {
    $cases = [
      'locale syntax' => ['ui_locales_supported', "en\n\nen_US"],
      'locale zero' => ['ui_locales_supported', '0'],
      'algorithm syntax' => ['additional_signing_algorithms', "RS256\n\nnone"],
      'algorithm zero' => ['additional_signing_algorithms', '0'],
    ];
    $storage = $this->container->get('config.storage');
    foreach ($cases as $case => [$field, $value]) {
      $before = serialize($storage->read('simple_oauth_server_metadata.settings'));
      $state = (new FormState())->setValues([$field => $value]);
      $this->container->get('form_builder')->submitForm(ServerMetadataSettingsForm::class, $state);
      $this->assertArrayHasKey($field, $state->getErrors(), "Case '$case': validation error.");
      $this->assertSame($before, serialize($storage->read('simple_oauth_server_metadata.settings')), "Case '$case': settings unchanged.");
    }
  }

  /**
   * Tests the settings form neither builds nor stores response settings.
   *
   * Needs: the module settings.
   * Leaves: a changed service documentation URL.
   */
  protected function doResponseSettingsAreNotStoredByForm(): void {
    $legacy_keys = ['response_types_supported', 'response_modes_supported'];
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ServerMetadataSettingsForm::class);
    foreach ($legacy_keys as $key) {
      $this->assertArrayNotHasKey($key, $form['openid_discovery']);
    }
    $this->assertStringNotContainsString('fragment', (string) $form['openid_discovery']['response_capabilities']['#markup']);
    $this->assertStringNotContainsString('form_post', (string) $form['openid_discovery']['response_capabilities']['#markup']);

    // Explicit external submissions of the removed keys must be ignored
    // instead of failing validation or reaching storage.
    $state = (new FormState())->setValues([
      'service_documentation' => 'https://updated.example/docs',
      'response_types_supported' => [],
      'response_modes_supported' => ['unsupported' => 'unsupported'],
    ]);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $config = $this->config('simple_oauth_server_metadata.settings');
    $this->assertSame('https://updated.example/docs', $config->get('service_documentation'));
    $this->assertSame([], array_intersect($legacy_keys, array_keys($config->getRawData())));
  }

  /**
   * Tests sparse discovery collaborator results retain list order and contents.
   *
   * Needs: the module services.
   * Leaves: the real discovery services in the container.
   */
  protected function doSparseDiscoveryLists(): void {
    $grant_values = [
      'getResponseTypesSupported' => ['response_types_supported', [2 => 'code']],
      'getResponseModesSupported' => ['response_modes_supported', [5 => 'query']],
      'getGrantTypesSupported' => ['grant_types_supported', [2 => 'authorization_code', 5 => 'refresh_token']],
    ];
    $claim_values = [
      'getClaimsSupported' => ['claims_supported', [2 => 'sub', 5 => 'custom']],
      'getSubjectTypesSupported' => ['subject_types_supported', [2 => 'public']],
      'getIdTokenSigningAlgValuesSupported' => ['id_token_signing_alg_values_supported', [2 => 'RS256']],
      'getTokenEndpointAuthMethodsSupported' => [
        'token_endpoint_auth_methods_supported',
        [2 => 'client_secret_post', 5 => 'client_secret_basic'],
      ],
      'getTokenEndpointAuthSigningAlgValuesSupported' => [
        'token_endpoint_auth_signing_alg_values_supported',
        [2 => 'RS256'],
      ],
      'getCodeChallengeMethodsSupported' => ['code_challenge_methods_supported', [2 => 'S256', 5 => 'plain']],
      'getClaimsLocalesSupported' => ['claims_locales_supported', [2 => 'fr', 5 => 'en']],
    ];
    $grant = $this->createMock(GrantTypeDiscoveryService::class);
    foreach ($grant_values as $method => [$field, $value]) {
      $grant->method($method)->willReturn($value);
    }
    $claims = $this->getMockBuilder(ClaimsAuthDiscoveryService::class)
      ->setConstructorArgs([$this->container->get('config.factory')])
      ->onlyMethods(array_keys($claim_values))
      ->getMock();
    foreach ($claim_values as $method => [$field, $value]) {
      $claims->method($method)->willReturn($value);
    }
    $scope = $this->createMock(ScopeDiscoveryService::class);
    $scope->method('getScopesSupported')->willReturn([2 => 'profile', 5 => 'openid', 8 => 'profile']);
    $scope->method('getCacheTags')->willReturn(['external:scope']);
    $scope->method('getCacheContexts')->willReturn(['url.query_args:scope']);
    $scope->method('getCacheMaxAge')->willReturn(120);
    $collaborators = [
      'simple_oauth_server_metadata.grant_type_discovery',
      'simple_oauth_server_metadata.claims_auth_discovery',
      'simple_oauth_server_metadata.scope_discovery',
    ];
    $consumers = [
      'simple_oauth_server_metadata.server_metadata',
      'simple_oauth_server_metadata.openid_configuration',
    ];
    $this->container->set($collaborators[0], $grant);
    $this->container->set($collaborators[1], $claims);
    $this->container->set($collaborators[2], $scope);
    $this->resetServices($consumers);
    $server = ServerMetadataController::create($this->container);
    $openid = OpenIdConfigurationController::create($this->container);
    for ($generation = 0; $generation < 2; $generation++) {
      foreach (['server' => $server(), 'openid' => $openid->configuration()] as $name => $response) {
        $metadata = json_decode($response->getContent());
        foreach ($grant_values + $claim_values as [$field, $value]) {
          if ($field === 'claims_locales_supported' && $name === 'server') {
            continue;
          }
          if ($field === 'claims_supported' && $name === 'openid') {
            $this->assertIsArray($metadata->$field);
            $this->assertSame(array_values($value), array_slice($metadata->$field, 0, 2));
          }
          else {
            $this->assertSame(array_values($value), $metadata->$field);
          }
        }
        $this->assertSame($name === 'server' ? ['profile', 'openid', 'profile'] : ['profile', 'openid'], $metadata->scopes_supported);
        $this->assertSame(120, $response->getCacheableMetadata()->getCacheMaxAge());
        $this->assertContains('external:scope', $response->getCacheableMetadata()->getCacheTags());
        $this->assertContains('url.query_args:scope', $response->getCacheableMetadata()->getCacheContexts());
      }
    }
    $this->resetServices(array_merge($collaborators, $consumers));
  }

  /**
   * Tests direct form submissions distinguish omitted and NULL endpoints.
   *
   * Needs: the module settings.
   * Leaves: empty endpoint settings.
   */
  protected function doPartialEndpointSubmissionCompatibility(): void {
    $config = $this->config('simple_oauth_server_metadata.settings');
    $config->set('registration_endpoint', 'https://saved.example/Register')
      ->set('device_authorization_endpoint', 'https://saved.example/Device')
      ->save();
    $object = ServerMetadataSettingsForm::create($this->container);
    $form = $this->container->get('form_builder')->getForm(ServerMetadataSettingsForm::class);
    $state = (new FormState())->setValues([
      'device_authorization_endpoint' => NULL,
    ]);
    $object->submitForm($form, $state);
    $config = $this->config($config->getName());
    $this->assertSame('https://saved.example/Register', $config->get('registration_endpoint'));
    $this->assertNull($config->get('device_authorization_endpoint'));
    $this->clearEndpointSettings();
  }

  /**
   * Tests endpoint override precedence and relative URL conversion.
   *
   * Needs: the module settings.
   * Leaves: empty endpoint settings.
   */
  protected function doEndpointOverrides(): void {
    $fields = [
      'registration_endpoint',
      'revocation_endpoint',
      'introspection_endpoint',
      'device_authorization_endpoint',
    ];
    $config = $this->config('simple_oauth_server_metadata.settings');
    foreach ($fields as $field) {
      $config->set($field, 'https://external.example/' . $field);
    }
    $config->save();
    $server = $this->container->get('simple_oauth_server_metadata.server_metadata');
    $openid = $this->container->get('simple_oauth_server_metadata.openid_configuration');
    foreach ([$server->getServerMetadata(), $openid->getOpenIdConfiguration()] as $metadata) {
      foreach ($fields as $field) {
        $this->assertSame('https://external.example/' . $field, $metadata[$field]);
      }
    }
    foreach ($fields as $field) {
      $metadata = $server->getServerMetadata([$field => 'https://preview.example/' . $field]);
      $this->assertSame('https://preview.example/' . $field, $metadata[$field]);
      $metadata = $server->getServerMetadata([$field => '']);
      $this->assertNotSame('https://external.example/' . $field, $metadata[$field] ?? NULL);
      $config->set($field, '/custom/' . $field);
    }
    $config->save();
    foreach ([$server->getServerMetadata(), $openid->getOpenIdConfiguration()] as $metadata) {
      foreach ($fields as $field) {
        $this->assertSame('/custom/' . $field, parse_url($metadata[$field], PHP_URL_PATH));
        $this->assertNotEmpty(parse_url($metadata[$field], PHP_URL_HOST));
      }
    }
    $this->clearEndpointSettings();
  }

  /**
   * Tests absolute discovery URLs vary by the current site origin in caches.
   *
   * Needs: the module routes.
   * Leaves: Nothing that later helpers use.
   */
  protected function doDiscoveryVariesBySiteOrigin(): void {
    $stack = $this->container->get('request_stack');
    $context = $this->container->get('router.request_context');
    foreach (['first.example.org', 'second.example.org'] as $host) {
      $request = Request::create('https://' . $host . '/.well-known/oauth-authorization-server');
      $stack->push($request);
      $context->fromRequest($request);
      try {
        $responses = [
          ServerMetadataController::create($this->container)->__invoke(),
          OpenIdConfigurationController::create($this->container)->configuration(),
          ResourceMetadataController::create($this->container)->__invoke(),
        ];
        foreach ($responses as $response) {
          $metadata = json_decode($response->getContent(), TRUE);
          $this->assertSame($host, parse_url($metadata['issuer'] ?? $metadata['resource'], PHP_URL_HOST));
          $this->assertContains('url.site', $response->getCacheableMetadata()->getCacheContexts());
        }
      }
      finally {
        $stack->pop();
        $context->fromRequest($stack->getCurrentRequest());
      }
    }
  }

  /**
   * Tests optional URLs share normalization and preserve stored raw values.
   *
   * Needs: the module settings.
   * Leaves: empty service documentation, policy and terms URLs.
   */
  protected function doOptionalUrlConsistency(): void {
    $config = $this->config('simple_oauth_server_metadata.settings');
    $fields = ['service_documentation', 'op_policy_uri', 'op_tos_uri'];
    $stack = $this->container->get('request_stack');
    foreach (['https://first.example/subdir', 'https://second.example/other'] as $site) {
      $request = Request::create($site . '/discovery', 'GET', [], [], [], [
        'SCRIPT_NAME' => parse_url($site, PHP_URL_PATH) . '/index.php',
        'SCRIPT_FILENAME' => '/index.php',
      ]);
      $stack->push($request);
      $this->container->get('router.request_context')->fromRequest($request);
      try {
        foreach (['/docs', 'https://external.example/docs', ''] as $raw) {
          foreach ($fields as $field) {
            $config->set($field, $raw);
          }
          $config->save();
          $stored = $this->container->get('config.storage')->read($config->getName());
          foreach ([
            ServerMetadataController::create($this->container)(),
            OpenIdConfigurationController::create($this->container)->configuration(),
          ] as $response) {
            $metadata = json_decode($response->getContent(), TRUE);
            foreach ($fields as $field) {
              if ($raw === '') {
                $this->assertArrayNotHasKey($field, $metadata);
              }
              else {
                $this->assertSame($raw === '/docs' ? $site . '/docs' : $raw, $metadata[$field]);
              }
            }
            $this->assertContains('url.site', $response->getCacheableMetadata()->getCacheContexts());
            $this->assertContains('config:' . $config->getName(), $response->getCacheableMetadata()->getCacheTags());
          }
          $this->assertSame($stored, $this->container->get('config.storage')->read($config->getName()));
          foreach ($fields as $field) {
            $this->assertSame($raw, $this->container->get('config.factory')->get($config->getName())->get($field));
          }
          $preview = $this->container->get('simple_oauth_server_metadata.server_metadata')->getServerMetadata(['service_documentation' => '/preview']);
          $this->assertSame($site . '/preview', $preview['service_documentation']);
        }
      }
      finally {
        $stack->pop();
        $this->container->get('router.request_context')->fromRequest($stack->getCurrentRequest());
      }
    }
  }

  /**
   * Tests injected capability helpers track repeated discovery builds.
   *
   * Needs: the module services.
   * Leaves: OpenID Connect enabled.
   */
  protected function doCapabilityHelperConsistency(): void {
    $claims = $this->container->get('simple_oauth_server_metadata.claims_auth_discovery');
    foreach ([FALSE, TRUE, FALSE] as $disabled) {
      $this->config('simple_oauth.settings')->set('disable_openid_connect', $disabled)->save();
      $metadata = $this->container->get('simple_oauth_server_metadata.server_metadata')->getServerMetadata();
      $this->assertSame(in_array('code', $metadata['response_types_supported'], TRUE), $claims->getAuthorizationCodeFlowEnabled());
      if (!$disabled) {
        $openid = $this->container->get('simple_oauth_server_metadata.openid_configuration')->getOpenIdConfiguration();
        $this->assertSame($openid['authorization_code_flow_enabled'], $claims->getAuthorizationCodeFlowEnabled());
      }
      $this->assertContains('config:simple_oauth.settings', $claims->getCacheTags());
      $this->assertContains('config:core.extension', $claims->getCacheTags());
    }
  }

  /**
   * Tests an OIDC name duplicated by the scope provider encodes as a JSON list.
   *
   * Needs: OpenID Connect enabled and no OAuth2 scope entities.
   * Leaves: no OAuth2 scope entities.
   */
  protected function doDuplicateOpenIdScopeIsJsonList(): void {
    $scope = $this->createScope('openid', 'access content');
    $responses = [
      ServerMetadataController::create($this->container)->__invoke(),
      OpenIdConfigurationController::create($this->container)->configuration(),
    ];
    foreach ($responses as $response) {
      $this->assertSame(['openid', 'profile', 'email', 'phone', 'address'], json_decode($response->getContent())->scopes_supported);
    }
    $scope->delete();
  }

  /**
   * Tests JSON responses and tag invalidation on scope add, edit and delete.
   *
   * Needs: no OAuth2 scope entities.
   * Leaves: no OAuth2 scope entities.
   */
  protected function doScopeCollectionInvalidationAndJsonLists(): void {
    $cache = $this->container->get('cache.default');
    $scope = NULL;
    foreach (['empty', 'add', 'edit', 'delete'] as $operation) {
      $responses = [
        'server' => ServerMetadataController::create($this->container)->__invoke(),
        'openid' => OpenIdConfigurationController::create($this->container)->configuration(),
      ];
      foreach ($responses as $name => $response) {
        $metadata = json_decode($response->getContent());
        $this->assertIsArray($metadata->scopes_supported);
        $this->assertContains('oauth2_scope', $response->getCacheableMetadata()->getCacheTags());
        $cache->set($name, $metadata, Cache::PERMANENT, $response->getCacheableMetadata()->getCacheTags());
        if ($operation === 'add') {
          $this->assertContains('openid', $metadata->scopes_supported);
          $this->assertContains('config:simple_oauth.oauth2_scope.openid', $response->getCacheableMetadata()->getCacheTags());
        }
        if ($operation === 'delete') {
          $this->assertNotContains('custom', $metadata->scopes_supported);
          $this->assertNotContains('config:simple_oauth.oauth2_scope.custom', $response->getCacheableMetadata()->getCacheTags());
        }
      }
      if ($operation === 'empty') {
        $scope = $this->createScope('openid', 'access content');
      }
      elseif ($operation === 'add') {
        $scope->set('name', 'custom')->save();
      }
      elseif ($operation === 'edit') {
        $scope->delete();
      }
      else {
        break;
      }
      $this->assertFalse($cache->get('server'), $operation);
      $this->assertFalse($cache->get('openid'), $operation);
    }
  }

  /**
   * Tests event dependencies and subclass defaults across repeated generations.
   *
   * Needs: the module services.
   * Leaves: Nothing that later helpers use.
   */
  protected function doResourceEventCacheabilityIsolation(): void {
    $dispatcher = $this->container->get('event_dispatcher');
    $calls = 0;
    $listener = static function (ResourceMetadataEvent $event) use (&$calls): void {
      if ($calls++ === 0) {
        $event->addMetadataField('custom', 'first');
        $event->addCacheableDependency((new CacheableMetadata())->setCacheTags(['custom:first'])->setCacheContexts(['url.query_args'])->setCacheMaxAge(0));
      }
      elseif ($calls === 2) {
        $event->addCacheTags(['custom:second']);
        $event->mergeCacheMaxAge(600);
      }
    };
    $dispatcher->addListener(ResourceMetadataEvents::BUILD, $listener);
    $service = new class ($this->container->get('config.factory'), $this->container->get('simple_oauth_server_metadata.endpoint_discovery'), $dispatcher) extends ResourceMetadataService {

      /**
       * Adds extension defaults without changing the public constructor.
       */
      public function addDefaults(): void {
        $this->cacheTags[] = 'extension:baseline';
        $this->cacheContexts[] = 'url.site';
        $this->cacheMaxAge = 900;
      }

    };
    $service->addDefaults();
    $controller = new ResourceMetadataController($service);
    $first = $controller();
    $this->assertSame('first', json_decode($first->getContent(), TRUE)['custom']);
    $this->assertSame(0, $first->getCacheableMetadata()->getCacheMaxAge());
    $this->assertContains('custom:first', $first->getCacheableMetadata()->getCacheTags());
    $this->assertContains('url.query_args', $first->getCacheableMetadata()->getCacheContexts());
    $second = $controller();
    $this->assertArrayNotHasKey('custom', json_decode($second->getContent(), TRUE));
    $this->assertSame(600, $second->getCacheableMetadata()->getCacheMaxAge());
    $this->assertContains('custom:second', $second->getCacheableMetadata()->getCacheTags());
    $this->assertNotContains('custom:first', $second->getCacheableMetadata()->getCacheTags());
    $third = $controller();
    $this->assertSame(900, $third->getCacheableMetadata()->getCacheMaxAge());
    $this->assertNotContains('custom:second', $third->getCacheableMetadata()->getCacheTags());
    $this->assertNotContains('url.query_args', $third->getCacheableMetadata()->getCacheContexts());
    $this->assertContains('extension:baseline', $third->getCacheableMetadata()->getCacheTags());
    $this->assertContains('url.site', $third->getCacheableMetadata()->getCacheContexts());
    // RFC 6750 bearer tokens are only accepted in the Authorization header.
    $this->assertSame(['header'], json_decode($third->getContent(), TRUE)['bearer_methods_supported']);
    $dispatcher->removeListener(ResourceMetadataEvents::BUILD, $listener);
  }

  /**
   * Tests event extension values survive filtering in cacheable JSON responses.
   *
   * Needs: the module services.
   * Leaves: Nothing that later helpers use.
   */
  protected function doResourceExtensionValues(): void {
    $values = [
      'custom_false' => FALSE,
      'custom_zero' => 0,
      'custom_float_zero' => 0.0,
      'custom_string_zero' => '0',
      'custom_true' => TRUE,
      'custom_number' => 42,
      'custom_object' => ['enabled' => FALSE, 'count' => 0, 'empty' => NULL, 'items' => [2 => 'a', 5 => 'b']],
      'custom_empty_object' => new \stdClass(),
    ];
    $dispatcher = $this->container->get('event_dispatcher');
    $calls = 0;
    $seen = [];
    $extension = static function (ResourceMetadataEvent $event) use ($values, &$calls): void {
      $calls++;
      $event->metadata['authorization_servers'] = [2 => 'https://second.example', 5 => 'https://first.example'];
      $event->metadata['bearer_methods_supported'] = [2 => 'query', 5 => 'header'];
      foreach ($values + ['absent_null' => NULL, 'absent_string' => '', 'absent_array' => []] as $field => $value) {
        $event->addMetadataField($field, $value);
      }
      $event->addCacheableDependency((new CacheableMetadata())->setCacheTags(['extension:' . $calls])->setCacheContexts(['url.query_args:extension'])->setCacheMaxAge($calls === 1 ? 0 : 120));
    };
    $observer = static function (ResourceMetadataEvent $event) use (&$seen): void {
      $seen = $event->metadata;
    };
    $dispatcher->addListener(ResourceMetadataEvents::BUILD, $extension, 100);
    $dispatcher->addListener(ResourceMetadataEvents::BUILD, $observer, -100);
    $service = new class ($this->container->get('config.factory'), $this->container->get('simple_oauth_server_metadata.endpoint_discovery'), $dispatcher) extends ResourceMetadataService {

      /**
       * The subscriber-provided metadata received by the protected filter.
       */
      public array $beforeFilter = [];

      /**
       * {@inheritdoc}
       */
      protected function filterEmptyFields(array $metadata): array {
        $this->beforeFilter = $metadata;
        $metadata = parent::filterEmptyFields($metadata);
        // Extending filters can also supply known list values.
        $metadata['bearer_methods_supported'] = [2 => 'query', 5 => 'header'];
        return $metadata;
      }

    };
    $controller = new ResourceMetadataController($service);
    foreach ([0, 120] as $generation => $max_age) {
      $response = $controller();
      $metadata = json_decode($response->getContent());
      $expected_keys = array_diff(array_keys($seen), ['absent_null', 'absent_string', 'absent_array']);
      $this->assertSame(array_values($expected_keys), array_keys(get_object_vars($metadata)));
      foreach ($values as $field => $value) {
        // JSON preserves numeric zero's meaning, but not its float precision.
        $this->assertSame(json_encode($value), json_encode($metadata->$field));
      }
      $this->assertSame(['https://second.example', 'https://first.example'], $metadata->authorization_servers);
      $this->assertSame(['query', 'header'], $metadata->bearer_methods_supported);
      $this->assertSame([2 => 'query', 5 => 'header'], $seen['bearer_methods_supported']);
      $this->assertSame($seen, $service->beforeFilter);
      $this->assertSame($max_age, $response->getCacheableMetadata()->getCacheMaxAge());
      $this->assertContains('extension:' . ($generation + 1), $response->getCacheableMetadata()->getCacheTags());
      $this->assertNotContains('extension:' . $generation, $response->getCacheableMetadata()->getCacheTags());
      $this->assertContains('url.query_args:extension', $response->getCacheableMetadata()->getCacheContexts());
      $this->assertContains('config:simple_oauth_server_metadata.settings', $response->getCacheableMetadata()->getCacheTags());
    }
    $this->assertSame(2, $calls);
    $dispatcher->removeListener(ResourceMetadataEvents::BUILD, $extension);
    $dispatcher->removeListener(ResourceMetadataEvents::BUILD, $observer);
  }

  /**
   * Tests required empty resource fields remain available for validation.
   *
   * Needs: the module services.
   * Leaves: Nothing that later helpers use.
   */
  protected function doResourceExtensionRequiredFields(): void {
    $dispatcher = $this->container->get('event_dispatcher');
    $listener = static function (ResourceMetadataEvent $event): void {
      $event->metadata['resource'] = '';
      $event->metadata['authorization_servers'] = [];
    };
    $dispatcher->addListener(ResourceMetadataEvents::BUILD, $listener);
    $service = $this->container->get('simple_oauth_server_metadata.resource_metadata');
    $metadata = $service->getResourceMetadata();
    $this->assertSame('', $metadata['resource']);
    $this->assertSame([], $metadata['authorization_servers']);
    $this->assertFalse($service->validateMetadata($metadata));
    try {
      ResourceMetadataController::create($this->container)->__invoke();
      $this->fail('Case empty required fields: expected ServiceUnavailableHttpException.');
    }
    catch (ServiceUnavailableHttpException) {
      // The endpoint does not publish incomplete RFC 9728 metadata.
    }
    $dispatcher->removeListener(ResourceMetadataEvents::BUILD, $listener);
  }

  /**
   * Tests module lifecycle hooks and route rebuilds invalidate discovery.
   *
   * Needs: the module hooks and route subscriber.
   * Leaves: Nothing that later helpers use.
   */
  protected function doLifecycleInvalidation(): void {
    $cache = $this->container->get('cache.default');
    $handler = $this->container->get('module_handler');
    foreach (['modules_installed', 'modules_uninstalled'] as $hook) {
      $cache->set('metadata', TRUE, Cache::PERMANENT, ['simple_oauth_server_metadata']);
      $handler->invoke('simple_oauth_server_metadata', $hook, [['example'], FALSE]);
      $this->assertFalse($cache->get('metadata'), $hook);
    }
    $cache->set('metadata', TRUE, Cache::PERMANENT, ['simple_oauth_server_metadata']);
    $this->container->get('router.builder')->rebuild();
    $this->assertFalse($cache->get('metadata'));
  }

  /**
   * Tests Basic encoding with the real repository and password hashing.
   *
   * Needs: the consumer entity schema.
   * Leaves: confidential consumers with the client IDs of this helper.
   */
  protected function doBasicEncodedAndLegacyCredentials(): void {
    $service = $this->container->get('simple_oauth_server_metadata.client_authentication');
    foreach (['plus+one', 'percent%one', 'colon:one', 'space one', 'ordinary'] as $id) {
      $secret = 'secret+with%: space';
      $consumer = Consumer::create(['label' => $id, 'client_id' => $id, 'secret' => $secret, 'confidential' => TRUE]);
      $consumer->save();
      $request = new ServerRequest('POST', '/oauth/revoke', ['Authorization' => 'Basic ' . base64_encode(urlencode($id) . ':' . urlencode($secret))]);
      $this->assertSame($consumer->id(), $service->authenticateClient($request)?->id(), $id);
      $post = (new ServerRequest('POST', '/oauth/revoke'))->withParsedBody([
        'client_id' => $id,
        'client_secret' => $secret,
      ]);
      $this->assertSame($consumer->id(), $service->authenticateClient($post)?->id());
      if (!str_contains($id, ':')) {
        $raw = $request->withHeader('Authorization', 'basic ' . base64_encode($id . ':' . $secret));
        $this->assertSame($consumer->id(), $service->authenticateClient($raw)?->id());
      }
    }
    $decoded = Consumer::create([
      'label' => 'decoded',
      'client_id' => 'collision+id',
      'secret' => 'decoded-secret',
      'confidential' => TRUE,
    ]);
    $decoded->save();
    $raw = Consumer::create([
      'label' => 'raw',
      'client_id' => 'collision%2Bid',
      'secret' => 'raw-secret',
      'confidential' => TRUE,
    ]);
    $raw->save();
    $request = new ServerRequest('POST', '/oauth/revoke', ['Authorization' => 'Basic ' . base64_encode('collision%2Bid:decoded-secret')]);
    $this->assertNull($service->authenticateClient($request));
    $this->assertSame($raw->id(), $service->authenticateClient($request->withHeader('Authorization', 'Basic ' . base64_encode('collision%2Bid:raw-secret')))?->id());
  }

  /**
   * Tests issuer claims from upstream signing through real resource validation.
   *
   * Needs: the user, consumer and token entity schemas.
   * Leaves: a public key in the OAuth settings, the "owner" user as current
   *   user.
   */
  protected function doAuthenticatedIssuerConsistency(): void {
    $user = User::create(['name' => 'owner', 'status' => 1]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);
    $consumer = Consumer::create(['label' => 'issuer', 'client_id' => 'issuer']);
    $consumer->save();
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $private_key);
    $this->privateKey = $private_key;
    $public_path = $this->siteDirectory . '/issuer-public.key';
    file_put_contents($public_path, openssl_pkey_get_details($key)['key']);
    $this->config('simple_oauth.settings')->set('public_key', $public_path)->save();
    $stack = $this->container->get('request_stack');
    $controller = TokenIntrospectionController::create($this->container);
    $lookup = $this->container->get('simple_oauth_server_metadata.token_lookup');
    $repository = $this->container->get('simple_oauth.repositories.access_token');
    foreach (['http://first.example/subdir', 'http://second.example/other'] as $site) {
      $request = Request::create($site . '/oauth/introspect', 'POST', [], [], [], [
        'SCRIPT_NAME' => parse_url($site, PHP_URL_PATH) . '/index.php',
        'SCRIPT_FILENAME' => '/index.php',
      ]);
      $stack->push($request);
      $this->container->get('router.request_context')->fromRequest($request);
      try {
        $default = $this->container->get('simple_oauth_server_metadata.endpoint_discovery')->getIssuer();
        $this->assertSame(str_replace('http:', 'https:', $site) . '/', $default);
        $this->assertSame($default, $this->container->get('simple_oauth_server_metadata.server_metadata')->getServerMetadata()['issuer']);
        $this->assertSame($default, $this->container->get('simple_oauth_server_metadata.openid_configuration')->getOpenIdConfiguration()['issuer']);
        $refresh = Oauth2Token::create([
          'bundle' => 'refresh_token',
          'auth_user_id' => $user->id(),
          'value' => bin2hex(random_bytes(20)),
          'expire' => time() + 3600,
        ]);
        $refresh->save();
        $payload = [
          'refresh_token_id' => $refresh->get('value')->value,
          'client_id' => $consumer->getClientId(),
          'expire_time' => time() + 3600,
          'scopes' => [],
        ];
        $opaque = Crypto::encryptWithPassword(json_encode($payload), Core::ourSubstr(Settings::getHashSalt(), 0, 32));
        $request->request->set('token', $opaque);
        $this->assertSame($default, json_decode($controller->introspect($request)->getContent(), TRUE)['iss']);
        $legacy = new TokenIntrospectionController($stack, $this->container->get('logger.channel.simple_oauth'), $lookup);
        $this->assertSame($default, json_decode($legacy->introspect($request)->getContent(), TRUE)['iss']);
        foreach ([NULL, 'https://custom.example/tenant'] as $custom) {
          if ($custom === NULL) {
            $issued = $repository->getNewToken(new ClientEntity($consumer), [], (string) $user->id());
          }
          else {
            $handler = $this->createMock(ModuleHandlerInterface::class);
            $handler->method('alter')->willReturnCallback(static function ($type, &$claims) use ($custom): void {
              $claims['iss'] = $custom;
            });
            $issued = new AccessTokenEntity($handler, $this->container->get('datetime.time'), $this->container->get('language_manager'));
            $issued->setClient(new ClientEntity($consumer));
            $issued->setUserIdentifier((string) $user->id());
          }
          $issued->setIdentifier(bin2hex(random_bytes(20)));
          $issued->setExpiryDateTime(new \DateTimeImmutable('+1 hour'));
          $issued->setPrivateKey(new CryptKey($private_key, NULL, FALSE));
          $repository->persistNewAccessToken($issued);
          $value = $issued->toString();
          $expected = $custom ?? $default;
          /** @var \Lcobucci\JWT\UnencryptedToken $parsed */
          $parsed = (new Parser(new JoseEncoder()))->parse($value);
          $this->assertSame($expected, $parsed->claims()->get('iss'));
          $this->assertSame($expected, $lookup->resolveToken($value)['issuer'] ?? NULL);
          $request->request->set('token', $value);
          $this->assertSame($expected, json_decode($controller->introspect($request)->getContent(), TRUE)['iss']);
          // A signed issuer remains usable without any request-stack context.
          $standalone = new TokenIntrospectionController(new RequestStack(), $this->container->get('logger.channel.simple_oauth'), $lookup, $this->container->get('current_user'));
          $this->assertSame($expected, json_decode($standalone->introspect($request)->getContent(), TRUE)['iss']);
          $parts = explode('.', $value);
          $claims = json_decode(base64_decode(strtr($parts[1], '-_', '+/'), TRUE), TRUE);
          $claims['iss'] = 'https://forged.example';
          $parts[1] = rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=');
          foreach ([implode('.', $parts), $issued->getIdentifier()] as $invalid) {
            $request->request->set('token', $invalid);
            $this->assertNull($lookup->resolveToken($invalid));
            $this->assertSame(['active' => FALSE], json_decode($controller->introspect($request)->getContent(), TRUE));
          }
          // A different authenticated caller cannot see the signed issuer.
          $other = User::create(['name' => 'other-' . $issued->getIdentifier(), 'status' => 1]);
          $other->save();
          $this->container->get('current_user')->setAccount($other);
          $request->request->set('token', $value);
          $this->assertSame(['active' => FALSE], json_decode($controller->introspect($request)->getContent(), TRUE));
          $this->container->get('current_user')->setAccount($user);
          // Reuse an authenticated record with a genuinely signed missing-iss
          // JWT. This fixture is independent of upstream token serialization.
          $jwt_config = Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($private_key));
          $missing_issuer = $jwt_config->builder()
            ->permittedFor($consumer->getClientId())
            ->identifiedBy($issued->getIdentifier())
            ->relatedTo((string) $user->id())
            ->issuedAt(new \DateTimeImmutable('-1 minute'))
            ->expiresAt(new \DateTimeImmutable('+1 hour'))
            ->getToken($jwt_config->signer(), $jwt_config->signingKey())->toString();
          $this->assertNull($lookup->resolveToken($missing_issuer)['issuer']);
          $request->request->set('token', $missing_issuer);
          $missing_issuer_response = $controller->introspect($request);
          $this->assertSame($default, json_decode($missing_issuer_response->getContent(), TRUE)['iss']);
          $this->assertArrayNotHasKey('iss', json_decode($standalone->introspect($request)->getContent(), TRUE));
          $issued->setExpiryDateTime(new \DateTimeImmutable('-1 minute'));
          $this->assertNull($lookup->resolveToken($issued->toString()));
          // A valid signature cannot bypass stored client ownership checks.
          $foreign = Consumer::create(['label' => 'foreign', 'client_id' => 'foreign-' . $issued->getIdentifier()]);
          $foreign->save();
          $records = $this->container->get('entity_type.manager')->getStorage('oauth2_token')->loadByProperties(['value' => $issued->getIdentifier()]);
          /** @var \Drupal\simple_oauth\Entity\Oauth2Token $record */
          $record = reset($records);
          $record->set('client', $foreign->id())->save();
          $this->assertNull($lookup->resolveToken($value));
          $record->set('client', $consumer->id())->save();
          $repository->revokeAccessToken($issued->getIdentifier());
          $this->assertNull($lookup->resolveToken($value));
        }
      }
      finally {
        $stack->pop();
        $this->container->get('router.request_context')->fromRequest($stack->getCurrentRequest());
      }
    }
  }

  /**
   * Tests revocation privacy, session header checks and legacy constructors.
   *
   * Needs: the user, consumer and token entity schemas, UID 1 is reserved, and
   *   the signing key pair configured by doAuthenticatedIssuerConsistency().
   * Leaves: the "revoker" user as current user.
   */
  protected function doRevocationAuthorityAndPrivacy(): void {
    $role = Role::create(['id' => 'revoker', 'label' => 'Revoker']);
    $role->grantPermission('bypass token revocation restrictions')->save();
    $user = User::create(['name' => 'revoker', 'status' => 1, 'roles' => [$role->id()]]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);
    $owner = Consumer::create(['label' => 'Owner', 'client_id' => 'owner', 'confidential' => FALSE]);
    $owner->save();
    $foreign = Consumer::create(['label' => 'Foreign', 'client_id' => 'foreign', 'confidential' => FALSE]);
    $foreign->save();
    $controller = TokenRevocationController::create($this->container);
    $legacy = new TokenRevocationController(
      $this->container->get('simple_oauth_server_metadata.client_authentication'),
      $this->container->get('simple_oauth_server_metadata.token_revocation'),
      $this->container->get('psr7.http_message_factory'),
      $this->container->get('logger.channel.simple_oauth'),
    );
    $csrf = CsrfTokenController::create($this->container)->csrfToken()->getContent();
    $jwt_config = Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($this->privateKey));
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_token');
    foreach (['access_token', 'refresh_token'] as $type) {
      $token = Oauth2Token::create([
        'bundle' => $type,
        'auth_user_id' => $user->id(),
        'client' => $owner->id(),
        'value' => bin2hex(random_bytes(20)),
        'expire' => time() + 3600,
      ]);
      $token->save();
      $value = $type === 'access_token'
        ? $jwt_config->builder()->issuedBy('https://issuer.example')
          ->permittedFor($owner->getClientId())->identifiedBy($token->get('value')->value)
          ->relatedTo((string) $user->id())->issuedAt(new \DateTimeImmutable('-1 minute'))
          ->expiresAt(new \DateTimeImmutable('+1 hour'))
          ->getToken($jwt_config->signer(), $jwt_config->signingKey())->toString()
        : Crypto::encryptWithPassword(json_encode([
          'refresh_token_id' => $token->get('value')->value,
          'client_id' => $owner->getClientId(),
          'expire_time' => time() + 3600,
          'scopes' => [],
        ]), Core::ourSubstr(Settings::getHashSalt(), 0, 32));
      $this->assertNotNull($this->container->get('simple_oauth_server_metadata.token_lookup')->resolveToken($value), $type);
      $request = Request::create('https://issuer.example/oauth/revoke', 'POST', [
        'token' => $value,
        'client_id' => $foreign->getClientId(),
      ]);
      $cookie_name = $this->container->get('session_configuration')->getOptions($request)['name'];
      $request->cookies->set($cookie_name, 'session-fixture');
      foreach ([$controller, $legacy] as $entry) {
        foreach ([NULL, 'invalid', $csrf] as $header) {
          if ($header === NULL) {
            $request->headers->remove('X-CSRF-Token');
          }
          else {
            $request->headers->set('X-CSRF-Token', $header);
          }
          // The legacy constructor always enforces ownership, even with CSRF.
          if ($entry === $controller && $header === $csrf) {
            continue;
          }
          $response = $entry->revoke($request);
          $this->assertSame(200, $response->getStatusCode());
          $this->assertSame('', $response->getContent());
          $storage->resetCache([$token->id()]);
          $this->assertFalse(Oauth2Token::load($token->id())->isRevoked(), $type);
        }
        $request->request->set('client_id', $owner->getClientId());
        $request->headers->remove('X-CSRF-Token');
        $this->assertSame(200, $entry->revoke($request)->getStatusCode());
        $storage->resetCache([$token->id()]);
        $record = Oauth2Token::load($token->id());
        $this->assertTrue($record->isRevoked(), $type);
        $record->set('status', TRUE)->save();
        $request->request->set('client_id', $foreign->getClientId());
      }
      // Expired, raw, forged and already revoked values stay privacy successes.
      $parts = explode('.', $value);
      $parts[count($parts) - 1] = 'forged';
      foreach (['invalid', $token->get('value')->value, implode('.', $parts)] as $invalid) {
        $request->request->set('token', $invalid);
        $request->headers->set('X-CSRF-Token', $csrf);
        $this->assertSame(200, $controller->revoke($request)->getStatusCode());
        $storage->resetCache([$token->id()]);
        $this->assertFalse(Oauth2Token::load($token->id())->isRevoked(), $type);
      }
      $request->request->set('token', $value);
      $record = Oauth2Token::load($token->id());
      $record->set('expire', time() - 60)->save();
      $this->assertSame(200, $controller->revoke($request)->getStatusCode());
      $storage->resetCache([$token->id()]);
      $this->assertFalse(Oauth2Token::load($token->id())->isRevoked(), $type);
      $record = Oauth2Token::load($token->id());
      $record->set('expire', time() + 3600)->save();
      $this->assertSame(200, $controller->revoke($request)->getStatusCode());
      $storage->resetCache([$token->id()]);
      $this->assertTrue(Oauth2Token::load($token->id())->isRevoked(), $type);
      $this->assertSame(200, $controller->revoke($request)->getStatusCode());
      $request->request->remove('token');
      $this->assertSame(400, $controller->revoke($request)->getStatusCode());
      $request->request->remove('client_id');
      $this->assertSame(401, $controller->revoke($request)->getStatusCode());
    }
  }

  /**
   * Tests introspection and revocation for a client served unsaved.
   *
   * A decorated client repository serves the consumer of the client, and no
   * consumer with its identifier is saved.
   *
   * Needs: the user, consumer and token entity schemas, and the signing key
   *   pair configured by doAuthenticatedIssuerConsistency().
   * Leaves: the "in-code-owner" user, a revoked token of the unsaved
   *   "in-code" client, an anonymous current user.
   */
  protected function doTokenEndpointsForUnsavedConsumer(): void {
    $user = User::create(['name' => 'in-code-owner', 'status' => 1]);
    $user->save();
    $consumer = Consumer::create([
      'label' => 'In code',
      'client_id' => 'in-code',
      'confidential' => TRUE,
    ]);
    $repository = new class($consumer) implements ClientRepositoryInterface {

      public function __construct(private readonly Consumer $consumer) {}

      /**
       * {@inheritdoc}
       */
      public function getClientEntity(string $clientIdentifier): ?LeagueClientEntityInterface {
        return $clientIdentifier === $this->consumer->getClientId() ? new ClientEntity($this->consumer) : NULL;
      }

      /**
       * {@inheritdoc}
       */
      public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool {
        return $clientIdentifier === $this->consumer->getClientId()
          && is_string($clientSecret) && hash_equals('code-secret', $clientSecret);
      }

    };
    $controller = new TokenRevocationController(
      new ClientAuthenticationService($repository),
      $this->container->get('simple_oauth_server_metadata.token_revocation'),
      $this->container->get('psr7.http_message_factory'),
      $this->container->get('logger.channel.simple_oauth'),
    );
    $access_tokens = $this->container->get('simple_oauth.repositories.access_token');
    $issued = $access_tokens->getNewToken(new ClientEntity($consumer), [], (string) $user->id());
    $issued->setIdentifier(bin2hex(random_bytes(20)));
    $issued->setExpiryDateTime(new \DateTimeImmutable('+1 hour'));
    $issued->setPrivateKey(new CryptKey($this->privateKey, NULL, FALSE));
    $access_tokens->persistNewAccessToken($issued);
    $value = $issued->toString();

    $entity_type_manager = $this->container->get('entity_type.manager');
    $this->assertSame([], $entity_type_manager->getStorage('consumer')->loadByProperties(['client_id' => 'in-code']));
    $storage = $entity_type_manager->getStorage('oauth2_token');
    $records = $storage->loadByProperties(['value' => $issued->getIdentifier()]);
    /** @var \Drupal\simple_oauth\Entity\Oauth2Token $record */
    $record = reset($records);
    $this->assertTrue($record->get('client')->isEmpty());

    // The stored client identifier binds a token without a consumer reference.
    $lookup = $this->container->get('simple_oauth_server_metadata.token_lookup');
    $this->assertSame('in-code', $lookup->resolveToken($value)['client_id'] ?? NULL);
    foreach (['other-client', NULL] as $stored_client_id) {
      $record->set('client_id', $stored_client_id)->save();
      $this->assertNull($lookup->resolveToken($value));
    }
    $record->set('client_id', 'in-code')->save();

    // Introspection gets the consumer from the client repository.
    $current_user = $this->container->get('current_user');
    $current_user->setAccount($user);
    $request_stack = $this->container->get('request_stack');
    $introspection_request = Request::create('https://issuer.example/oauth/introspect', 'POST', ['token' => $value]);
    $request_stack->push($introspection_request);
    $introspect = function (ClientRepositoryInterface $client_repository) use ($request_stack, $lookup, $current_user, $introspection_request): array {
      $introspection = new TokenIntrospectionController(
        $request_stack,
        $this->container->get('logger.channel.simple_oauth'),
        $lookup,
        $current_user,
        $this->container->get('simple_oauth_server_metadata.endpoint_discovery'),
        $client_repository,
      );
      return json_decode($introspection->introspect($introspection_request)->getContent(), TRUE);
    };
    $response = $introspect($repository);
    $this->assertTrue($response['active']);
    $this->assertSame('in-code', $response['client_id']);
    // The base repository does not know the client, and a disabled consumer
    // makes the token inactive.
    $this->assertSame(['active' => FALSE], $introspect($this->container->get('simple_oauth.repositories.client')));
    $consumer->set('status', FALSE);
    $this->assertSame(['active' => FALSE], $introspect($repository));
    $consumer->set('status', TRUE);
    $request_stack->pop();
    $current_user->setAccount(new AnonymousUserSession());

    $request = Request::create('https://issuer.example/oauth/revoke', 'POST', [
      'token' => $value,
      'client_id' => 'in-code',
      'client_secret' => 'wrong-secret',
    ]);
    $this->assertSame(401, $controller->revoke($request)->getStatusCode());
    $request->request->set('client_secret', 'code-secret');
    $this->assertSame(200, $controller->revoke($request)->getStatusCode());
    $storage->resetCache([$record->id()]);
    $this->assertTrue(Oauth2Token::load($record->id())->isRevoked());
  }

  /**
   * Tests scoped bypass permission, owner fallback and inactive responses.
   *
   * Needs: the user, consumer and token entity schemas, UID 1 is reserved.
   * Leaves: the "read" and "introspect" scopes, an anonymous current user.
   */
  protected function doIntrospectionUsesTokenScopedPermissions(): void {
    $role = Role::create(['id' => 'introspector', 'label' => 'Introspector']);
    $role->grantPermission('bypass token introspection restrictions')->save();
    $user = User::create(['name' => 'introspector', 'status' => 1, 'roles' => [$role->id()]]);
    $user->save();
    $consumer = Consumer::create(['label' => 'introspection', 'client_id' => 'introspection', 'user_id' => $user->id()]);
    $consumer->save();
    $denied_scope = $this->createScope('read', 'access content');
    $allowed_scope = $this->createScope('introspect', 'bypass token introspection restrictions');
    $current_user = $this->container->get('current_user');
    $request_stack = $this->container->get('request_stack');
    $controller = TokenIntrospectionController::create($this->container);
    foreach ([$denied_scope, $allowed_scope] as $scope) {
      $auth_token = Oauth2Token::create([
        'bundle' => 'access_token',
        'auth_user_id' => $user->id(),
        'client' => $consumer->id(),
        'scopes' => [$scope->id()],
      ]);
      $account = new TokenAuthUser($this->container->get('permission_checker'), $auth_token, $this->container->get('psr7.http_message_factory'), $request_stack, new ClientEntity($consumer));
      $current_user->setAccount($account);
      $allowed = $scope === $allowed_scope;
      foreach ([NULL, 0, $user->id(), 999] as $owner) {
        $token = Oauth2Token::create([
          'bundle' => 'refresh_token',
          'auth_user_id' => $owner,
          'client' => $consumer->id(),
          'value' => bin2hex(random_bytes(20)),
          'expire' => time() + 3600,
        ]);
        $token->save();
        $payload = [
          'refresh_token_id' => $token->get('value')->value,
          'client_id' => $consumer->getClientId(),
          'expire_time' => time() + 3600,
          'scopes' => ['read'],
        ];
        $value = Crypto::encryptWithPassword(json_encode($payload), Core::ourSubstr(Settings::getHashSalt(), 0, 32));
        $response = $controller->introspect(Request::create('/oauth/introspect', 'POST', ['token' => $value]));
        $data = json_decode($response->getContent(), TRUE);
        // A token of a missing user is inactive. This test has no anonymous
        // user, so only the token owner and the default user exist.
        $owner_exists = $owner === NULL || $owner === $user->id();
        $this->assertSame($owner_exists && ($allowed || $owner === $user->id()), $data['active']);
        if ($data['active']) {
          $expected = $this->container->get('simple_oauth_server_metadata.endpoint_discovery')->getIssuer();
          $this->assertSame($expected, $data['iss']);
          $legacy = new TokenIntrospectionController($request_stack, $this->container->get('logger.channel.simple_oauth'), $this->container->get('simple_oauth_server_metadata.token_lookup'));
          $post = Request::create('/oauth/introspect', 'POST', ['token' => $value]);
          $this->assertSame($expected, json_decode($legacy->introspect($post)->getContent(), TRUE)['iss']);
          $without_context = new TokenIntrospectionController(new RequestStack(), $this->container->get('logger.channel.simple_oauth'), $this->container->get('simple_oauth_server_metadata.token_lookup'), $current_user);
          $this->assertArrayNotHasKey('iss', json_decode($without_context->introspect($post)->getContent(), TRUE));
        }
        if (!$data['active']) {
          $this->assertSame(['active' => FALSE], $data);
        }
        if ($allowed && $owner === $user->id()) {
          $token->set('expire', time() - 60)->save();
          $this->assertSame(['active' => FALSE], json_decode($controller->introspect(Request::create('/oauth/introspect', 'POST', ['token' => $value]))->getContent(), TRUE));
          $token->set('expire', time() + 3600);
          $token->revoke();
          $token->save();
          $this->assertSame(['active' => FALSE], json_decode($controller->introspect(Request::create('/oauth/introspect', 'POST', ['token' => $value]))->getContent(), TRUE));
        }
        $token->delete();
      }
    }
    // A token without a user is inactive when the default user of its
    // consumer is missing.
    $consumer->set('user_id', 999)->save();
    $token = Oauth2Token::create([
      'bundle' => 'refresh_token',
      'auth_user_id' => NULL,
      'client' => $consumer->id(),
      'value' => bin2hex(random_bytes(20)),
      'expire' => time() + 3600,
    ]);
    $token->save();
    $value = Crypto::encryptWithPassword(json_encode([
      'refresh_token_id' => $token->get('value')->value,
      'client_id' => $consumer->getClientId(),
      'expire_time' => time() + 3600,
      'scopes' => ['read'],
    ]), Core::ourSubstr(Settings::getHashSalt(), 0, 32));
    $this->assertSame(['active' => FALSE], json_decode($controller->introspect(Request::create('/oauth/introspect', 'POST', ['token' => $value]))->getContent(), TRUE));
    $current_user->setAccount(new AnonymousUserSession());
    $this->assertSame(401, $controller->introspect(Request::create('/oauth/introspect', 'POST', ['token' => 'invalid']))->getStatusCode());
    // Keep the historical constructor callable without the optional account.
    $legacy = new TokenIntrospectionController($request_stack, $this->container->get('logger.channel.simple_oauth'), $this->container->get('simple_oauth_server_metadata.token_lookup'));
    $this->assertSame(401, $legacy->introspect(Request::create('/oauth/introspect', 'POST'))->getStatusCode());
  }

  /**
   * Tests the supported static scope adapter without imposing dynamic storage.
   *
   * Needs: the static scope modules are not enabled.
   * Leaves: the static scope modules enabled, the dynamic scope provider
   *   selected again.
   */
  protected function doStaticScopeAdapter(): void {
    $this->enableModules(['simple_oauth_static_scope', 'simple_oauth_static_scope_test']);
    $this->config('simple_oauth.settings')->set('scope_provider', 'static')->save();
    /** @var \Drupal\simple_oauth\Oauth2ScopeProviderInterface $provider */
    $provider = $this->container->get('simple_oauth.oauth2_scope.provider.factory')->get();
    $service = new ScopeDiscoveryService($provider, $this->container->get('config.factory'), $this->container->get('logger.factory'));
    $this->assertContains('static_scope:child', $service->getScopesSupported());
    $this->assertContains('config:core.extension', $service->getCacheTags());
    $this->assertNotContains('oauth2_scope', $service->getCacheTags());
    $this->assertSame(Cache::PERMANENT, $service->getCacheMaxAge());
    $this->config('simple_oauth.settings')->set('scope_provider', 'dynamic')->save();
  }

  /**
   * Tests endpoint URLs carry no language prefix on a multilingual site.
   *
   * Needs: the client registration and device flow routes, empty endpoint
   *   settings.
   * Leaves: the language module with French and a URL prefix for each
   *   language.
   */
  protected function doEndpointsHaveNoLanguagePrefix(): void {
    $this->enableModules(['language']);
    $this->installConfig(['language']);
    ConfigurableLanguage::createFromLangcode('fr')->save();
    // Every language has a path prefix, the default one included.
    $this->config('language.negotiation')
      ->set('url.prefixes', ['en' => 'en', 'fr' => 'fr'])
      ->save();
    // The language path processor is only registered on multilingual sites.
    $this->container->get('kernel')->rebuildContainer();
    $this->container->get('router.builder')->rebuild();

    $endpoints = $this->container
      ->get('simple_oauth_server_metadata.endpoint_discovery')
      ->getCoreEndpoints();
    $expected_paths = [
      'authorization_endpoint' => '/oauth/authorize',
      'token_endpoint' => '/oauth/token',
      'jwks_uri' => '/oauth/jwks',
      'userinfo_endpoint' => '/oauth/userinfo',
      'registration_endpoint' => '/oauth/register',
      'device_authorization_endpoint' => '/oauth/device_authorization',
      'revocation_endpoint' => '/oauth/revoke',
      'introspection_endpoint' => '/oauth/introspect',
      'oauth_authorization_server_metadata_endpoint' => '/.well-known/oauth-authorization-server',
    ];
    foreach ($expected_paths as $key => $path) {
      $this->assertSame($path, parse_url($endpoints[$key], PHP_URL_PATH), $key);
    }
  }

  /**
   * Tests form saves keep automatic endpoints portable across site moves.
   *
   * Needs: the multilingual site, empty endpoint settings.
   * Leaves: empty endpoint settings.
   */
  protected function doAutomaticEndpointFormPersistence(): void {
    $paths = [
      'registration_endpoint' => '/oauth/register',
      'revocation_endpoint' => '/oauth/revoke',
      'introspection_endpoint' => '/oauth/introspect',
      'device_authorization_endpoint' => '/oauth/device_authorization',
    ];
    $builder = $this->container->get('form_builder');
    foreach (['https://first.example', 'https://second.example/relocated'] as $site) {
      $request = Request::create($site . '/admin/config', 'GET', [], [], [], [
        'SCRIPT_NAME' => str_ends_with($site, '/relocated') ? '/relocated/index.php' : '/index.php',
        'SCRIPT_FILENAME' => '/index.php',
      ]);
      $stack = $this->container->get('request_stack');
      $request->setSession($stack->getCurrentRequest()->getSession());
      $stack->push($request);
      $this->container->get('router.request_context')->fromRequest($request);
      try {
        $form = $builder->getForm(ServerMetadataSettingsForm::class);
        $values = ['service_documentation' => $site . '/docs'];
        foreach ($paths as $field => $path) {
          $this->assertSame('', $form['endpoints'][$field]['#value'], $field);
          $this->assertSame($site . $path, $form['endpoints'][$field]['#placeholder'], $field);
          // Submit the values displayed by Form API, as an unchanged UI does.
          $values[$field] = $form['endpoints'][$field]['#value'];
        }
        $state = (new FormState())->setValues($values);
        $builder->submitForm(ServerMetadataSettingsForm::class, $state);
        $this->assertSame([], $state->getErrors());
        foreach ($paths as $field => $path) {
          $this->assertEmpty($this->config('simple_oauth_server_metadata.settings')->get($field), $field);
        }
        $this->assertEndpointResponses(array_map(static fn(string $path): string => $site . $path, $paths));
      }
      finally {
        $stack->pop();
        $this->container->get('router.request_context')->fromRequest($stack->getCurrentRequest());
      }
    }
  }

  /**
   * Tests explicit URLs survive ordinary saves and can be explicitly cleared.
   *
   * Needs: the multilingual site.
   * Leaves: empty endpoint settings.
   */
  protected function doEndpointOverrideFormPersistence(): void {
    $config = $this->config('simple_oauth_server_metadata.settings');
    $overrides = [
      'registration_endpoint' => 'https://old.example/oauth/register',
      'revocation_endpoint' => 'https://custom.example/Revoke?tenant=A%2Fb',
      'introspection_endpoint' => 'https://custom.example/Inspect?x=1&y=2',
      'device_authorization_endpoint' => 'https://custom.example/Device',
    ];
    foreach ($overrides as $field => $value) {
      $config->set($field, $value);
    }
    $config->save();
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ServerMetadataSettingsForm::class);
    $values = ['service_documentation' => 'https://changed.example/docs'];
    foreach ($overrides as $field => $value) {
      $this->assertSame($value, $form['endpoints'][$field]['#value']);
      $values[$field] = $form['endpoints'][$field]['#value'];
    }
    $state = (new FormState())->setValues($values);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($overrides as $field => $value) {
      $this->assertSame($value, $this->config($config->getName())->get($field));
    }
    $this->assertEndpointResponses($overrides);

    // An external partial submission must retain omitted endpoint overrides.
    $state = (new FormState())->setValues(['service_documentation' => 'https://partial.example/docs']);
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($overrides as $field => $value) {
      $this->assertSame($value, $this->config($config->getName())->get($field));
    }

    $state = (new FormState())->setValues(array_fill_keys(array_keys($overrides), ''));
    $builder->submitForm(ServerMetadataSettingsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    foreach ($overrides as $field => $value) {
      $this->assertEmpty($this->config($config->getName())->get($field));
    }
    $discovered = $this->container->get('simple_oauth_server_metadata.endpoint_discovery')->getCoreEndpoints();
    $this->assertEndpointResponses(array_intersect_key($discovered, $overrides));
  }

  /**
   * Tests route moves update automatic endpoint hints and response URLs.
   *
   * Needs: the multilingual site, empty endpoint settings.
   * Leaves: moved endpoint routes. Run it last.
   */
  protected function doAutomaticEndpointRouteMoves(): void {
    $routes = [
      'registration_endpoint' => 'simple_oauth_client_registration.register',
      'revocation_endpoint' => 'simple_oauth_server_metadata.revoke',
      'introspection_endpoint' => 'simple_oauth_server_metadata.token_introspection',
      'device_authorization_endpoint' => 'simple_oauth_device_flow.device_authorization',
    ];
    $this->container->get('event_dispatcher')->addListener(RoutingEvents::ALTER, static function (RouteBuildEvent $event) use ($routes): void {
      foreach ($routes as $field => $route_name) {
        $event->getRouteCollection()->get($route_name)->setPath('/moved/' . $field);
      }
    });
    $this->container->get('router.builder')->rebuild();
    $endpoints = $this->container->get('simple_oauth_server_metadata.endpoint_discovery')->getCoreEndpoints();
    $form = $this->container->get('form_builder')->getForm(ServerMetadataSettingsForm::class);
    foreach ($routes as $field => $route_name) {
      $this->assertSame('/moved/' . $field, parse_url($endpoints[$field], PHP_URL_PATH));
      $this->assertSame($endpoints[$field], $form['endpoints'][$field]['#placeholder']);
      $this->assertSame('', $form['endpoints'][$field]['#value']);
    }
    $this->assertEndpointResponses(array_intersect_key($endpoints, $routes));
  }

  /**
   * Asserts optional endpoints in real server and OIDC controller responses.
   *
   * @param array<string, string> $expected
   *   The expected optional endpoint URLs.
   */
  private function assertEndpointResponses(array $expected): void {
    $responses = [
      ServerMetadataController::create($this->container)->__invoke(),
      OpenIdConfigurationController::create($this->container)->configuration(),
    ];
    foreach ($responses as $response) {
      $metadata = json_decode($response->getContent(), TRUE);
      foreach ($expected as $field => $value) {
        $this->assertSame($value, $metadata[$field] ?? NULL, $field);
      }
      $this->assertContains('url.site', $response->getCacheableMetadata()->getCacheContexts());
    }
  }

  /**
   * Sets all endpoint settings back to automatic discovery.
   */
  private function clearEndpointSettings(): void {
    $config = $this->config('simple_oauth_server_metadata.settings');
    foreach (['registration_endpoint', 'revocation_endpoint', 'introspection_endpoint', 'device_authorization_endpoint'] as $field) {
      $config->set($field, '');
    }
    $config->save();
  }

  /**
   * Removes service instances, so that the container builds them again.
   *
   * @param string[] $ids
   *   The service IDs.
   */
  private function resetServices(array $ids): void {
    foreach ($ids as $id) {
      $this->container->set($id, NULL);
    }
  }

  /**
   * Builds a real plugin manager with a subset of discovered plugins.
   *
   * @param string[] $grant_ids
   *   The real grant plugins available in this scenario.
   *
   * @return \Drupal\simple_oauth_server_metadata\Service\GrantTypeDiscoveryService
   *   Discovery backed by real plugins and the kernel configuration factory.
   */
  private function createDiscoveryWithGrants(array $grant_ids): GrantTypeDiscoveryService {
    $definitions = $this->container->get('plugin.manager.oauth2_grant.processor')->getDefinitions();
    $cache = $this->container->get('cache.discovery');
    $cache->set('test.oauth2_grant_plugins', array_intersect_key($definitions, array_flip($grant_ids)));
    $manager = new Oauth2GrantManager(
      $this->container->get('container.namespaces'),
      $cache,
      $this->container->get('module_handler'),
    );
    $manager->setCacheBackend($cache, 'test.oauth2_grant_plugins');
    return new GrantTypeDiscoveryService($manager, $this->container->get('config.factory'));
  }

  /**
   * Creates a real dynamic scope with a single permission.
   *
   * @param string $name
   *   The scope name.
   * @param string $permission
   *   The permission granted by the scope.
   *
   * @return \Drupal\simple_oauth\Entity\Oauth2Scope
   *   The saved scope.
   */
  private function createScope(string $name, string $permission): Oauth2Scope {
    $scope = Oauth2Scope::create([
      'name' => $name,
      'granularity_id' => 'permission',
      'granularity_configuration' => ['permission' => $permission],
    ]);
    $scope->save();
    return $scope;
  }

}
