<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_native_apps\Kernel;

// cspell:ignore traduit traduite Faible Moyenne
use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\ConfigImporter;
use Drupal\Core\Config\ConfigImporterException;
use Drupal\Core\Config\MemoryStorage;
use Drupal\Core\Config\StorageComparer;
use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\TranslationManager;
use Drupal\Core\StringTranslation\Translator\TranslatorInterface;
use Drupal\Core\Validation\ConstraintValidatorFactory;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Entities\ClientEntity;
use Drupal\simple_oauth_native_apps\Form\ConsumerNativeAppsFormAlter;
use Drupal\simple_oauth_native_apps\EventSubscriber\AuthorizationRequestSubscriber;
use Drupal\simple_oauth_native_apps\EventSubscriber\PkceValidationSubscriber;
use Drupal\simple_oauth_native_apps\Form\NativeAppsSettingsForm;
use Drupal\simple_oauth_native_apps\Plugin\Validation\Constraint\NativeAppRedirectUri;
use Drupal\simple_oauth_native_apps\Service\ConsumerPolicyResolver;
use Drupal\simple_oauth_native_apps\Service\NativeClientClassifier;
use Drupal\simple_oauth_native_apps\Service\NativeClientDescription;
use Drupal\simple_oauth_native_apps\Service\NativeClientDetector;
use Drupal\simple_oauth_native_apps\Service\NativeSecurityPolicy;
use Drupal\simple_oauth_native_apps\Service\PKCEEnhancementService;
use Drupal\simple_oauth_native_apps\Service\RedirectPolicyValue;
use Drupal\simple_oauth_native_apps\Service\RedirectUriValidator;
use Drupal\Tests\SchemaCheckTestTrait;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\ServerRequest;
use League\OAuth2\Server\Entities\ClientEntityInterface as LeagueClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\EventListener\RouterListener;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Validator\Validation;

/**
 * Tests native apps services, event subscribers and consumer policies.
 */
#[Group('simple_oauth_native_apps')]
#[RunTestsInSeparateProcesses]
final class ServiceIntegrationTest extends KernelTestBase {

  use SchemaCheckTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'consumers',
    'simple_oauth',
    'simple_oauth_native_apps',
    'serialization',
    'options',
  ];

  /**
   * The installed native apps settings, restored before each scenario.
   *
   * @var array
   */
  private array $defaultSettings = [];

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
    $this->installConfig(['simple_oauth', 'simple_oauth_native_apps']);
    $this->defaultSettings = $this->container->get('config.storage')->read('simple_oauth_native_apps.settings');
  }

  /**
   * Tests native apps services, subscribers and policies on one site.
   */
  public function testNativeApps(): void {
    $this->doEffectivePkceMethodDefaults();
    $this->doDetectionCacheEntityInputs();
    $this->doDetectionCacheLifetimeAndExtensions();
    $this->doDetectorExtensionDispatch();
    $this->doNativeClientDetection();
    $this->doPkceVerifierValidation();
    $this->doPkceValidationLoggingPolicy();
    $this->doCapabilityPolicyEnumsAndConsumerOverrides();
    $this->doEntityPolicyPrecedenceAndMasterSwitch();
    $this->doOptionalRuntimeSettingsSchema();
    $this->doOptionalRuntimeSettingsImportAndForm();
    $this->doLegacyGlobalRedirectPermissions();
    $this->doLegacySettingsForm();
    $this->doLegacyValidationBoundaries();
    $this->doLegacyGlobalImport();
    $this->doSharedRedirectUriRules();
    $this->doConsumerRedirectValidation();
    $this->doConsumerFormUsesSubmittedRedirectPolicy();
    $this->doPartialConsumerOverridesPersistIndependently();
    $this->doConsumerOverrideDeletion();
    $this->doClientAdviceAndAccessibleAjax();
    $this->doPkceUsesMatchedRoutesAfterRouting();
    $this->doMalformedClientAndGrantParameters();
    $this->doTokenPkceUsesAuthenticatedClientIdentity();
    $this->doEffectivePkceAtRequestBoundaries();
    $this->doEnhancedPkceMethodForWebClients();
    $this->doConsumerRedirectAuthorizationPolicy();
    $this->doPoliciesForUnsavedRepositoryClient();
    $this->doWebviewDetection();
    $this->doConsumerWebviewPolicyAndWarningResponses();
    $this->doWebviewPoliciesRespectMasterSwitch();
    $this->doWebviewBlockingUsesMatchedAuthorizationRoute();
    $this->doConfiguredWebviewRegexes();
    $this->doNativeGrantServerRequiresPublicChallenge();
    $this->doPolicyConflictIsEntityViolation();
    $this->doBoundPolicyFollowsUuid();
    $this->doBoundForeignDeletionAndOwnerCleanup();
    $this->doBoundOrphanAndRecreatedConsumers();
    $this->doBoundExplicitEmptyPolicyPrecedence();
    $this->doPolicyConflictsNeverSelectOrMerge();
    $this->doCollisionFormRefusesForeignOwner();
    $this->doPolicyFormRejectsInvalidBinding();
    $this->doCollisionOnAssignedIdRollsBackConsumer();
    $this->doPolicyFormBindingAndStableWrites();
    $this->doLegacyOwnershipConfirmationPreservesValues();
    $this->doPolicyMutationFreshnessAndStaleWriteGuard();
    $this->doOriginalPolicyConstructorsAndSerialization();
    $this->doPolicyLookupCost();
    $this->doPolicyUuidSchemaValidation();
    $this->doIndexedPolicyLookupWorkAndFreshness();
    $this->doPolicyIndexConcurrentInvalidation();
    $this->doImportBoundPolicyAndMutationFreshness();
    $this->doImportLegacyRejectionAndUnchangedPreservation();
    $this->doImportRejectsInvalidOwnership();
    $this->doDetectionPresentationTranslationAndEscaping();
    $this->doDetectionPresentationEscapesUnknownValues();
    $this->doMetadataOverrideCacheability();
    $this->doDetectorCollaborators();
    $this->doIndexedPolicyUsesRawOwnership();
    $this->doNativePkceStringsAndPolicyPrecedence();
  }

  /**
   * Tests method enforcement, requirement helpers and metadata agree.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doEffectivePkceMethodDefaults(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Native method policy',
      'client_id' => 'native-method-policy',
      'native_app_override' => 'native',
    ]);
    $config = $this->config('simple_oauth_native_apps.settings');
    $pkce = $this->container->get('simple_oauth_native_apps.pkce_enhancement');
    $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
    foreach ([NULL, 'off', 'plain', 'S256', 'invalid', '', FALSE, 0] as $configured) {
      $config->set('native.enforce', $configured)->save();
      $expected = in_array($configured, ['off', 'plain', 'S256'], TRUE) ? $configured : 'S256';
      $this->assertSame($expected === 'off' || $expected === 'plain', $pkce->validateChallengeMethod('plain', TRUE)['valid']);
      $this->assertSame($expected !== 'plain', $pkce->validateChallengeMethod('S256', TRUE)['valid']);
      $this->assertTrue($pkce->validateChallengeMethod('plain', FALSE)['valid']);
      $this->assertSame($expected === 'S256', $pkce->requiresS256Method($client));
      $this->assertSame($expected === 'S256', $provider->getMetadata()['pkce_s256_enforced']);
      $this->assertSame($expected, $pkce->getConfiguration($client)['enforce_method']);
    }
    $config->clear('native.enforce')->save();
    $this->assertFalse($pkce->validateChallengeMethod('plain', TRUE)['valid']);
    $this->assertTrue($pkce->requiresS256Method($client));
    $this->assertTrue($provider->getMetadata()['pkce_s256_enforced']);
    $this->assertSame('S256', $pkce->getConfiguration($client)['enforce_method']);
  }

  /**
   * Tests cached scores and policy follow every default classifier input.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doDetectionCacheEntityInputs(): void {
    $this->resetNativeAppsState();
    $settings = $this->config('simple_oauth_native_apps.settings');
    $settings->set('cache_detection_results', TRUE)->save();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $native = Consumer::create(['label' => 'Native', 'client_id' => 'cache-native', 'native_app_override' => 'native']);
    $web = Consumer::create(['label' => 'Web', 'client_id' => 'cache-web', 'native_app_override' => 'web']);
    // Different unsaved consumers must not share the NULL-ID score slot.
    $this->assertTrue($detector->requiresEnhancedPkce($native));
    $this->assertFalse($detector->requiresEnhancedPkce($web));
    $native->set('native_app_override', 'web');
    $this->assertFalse($detector->requiresEnhancedPkce($native));
    $native->save();
    $defaults = [
      'label' => 'Browser',
      'native_app_override' => 'auto-detect',
      'redirect' => [['value' => 'org.example:/callback']],
      'confidential' => FALSE,
      'third_party' => FALSE,
    ];
    foreach ([
      ['redirect', [['value' => 'https://example.org/callback']], 0.7, TRUE, FALSE],
      ['native_app_override', 'web', 0.7, TRUE, FALSE],
      ['confidential', TRUE, 0.7, TRUE, FALSE],
      ['third_party', TRUE, 0.9, FALSE, TRUE],
      ['label', 'Mobile app', 0.9, FALSE, TRUE],
    ] as [$field, $value, $threshold, $before, $after]) {
      foreach ($defaults as $key => $default) {
        $native->set($key, $default);
      }
      $settings->set('detection_sensitivity', $threshold)->save();
      $this->assertSame($before, $detector->requiresEnhancedPkce($native), $field);
      $score = $detector->getDetectionConfidence($native);
      $native->set($field, $value);
      $this->assertNotSame($score, $detector->getDetectionConfidence($native), $field);
      $this->assertSame($after, $detector->requiresEnhancedPkce($native), $field);
    }
    $native->set('native_app_override', 'native');
    $native->save();
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $storage->resetCache([$native->id()]);
    /** @var \Drupal\consumers\Entity\Consumer $loaded */
    $loaded = $storage->load($native->id());
    $this->assertNotSame($native, $loaded);
    $this->assertTrue($detector->requiresEnhancedPkce($native));
    $loaded->set('native_app_override', 'web');
    $this->assertFalse($detector->requiresEnhancedPkce($loaded));
    $this->assertTrue($detector->requiresEnhancedPkce($native));
    $clone = clone $loaded;
    $clone->set('native_app_override', 'native');
    $this->assertTrue($detector->requiresEnhancedPkce($clone));
    $this->assertFalse($detector->requiresEnhancedPkce($loaded));
    // A recreated owner with the same numeric ID must not inherit a score.
    $clone->set('uuid', '7bcb6cea-3c47-45ab-8c36-c571393c049f');
    $clone->set('native_app_override', 'web');
    $this->assertFalse($detector->requiresEnhancedPkce($clone));
    $native->set('native_app_override', 'web');
    $native->enforceIsNew();
    $this->assertFalse($detector->requiresEnhancedPkce($native));
  }

  /**
   * Tests bounded score replacement, extension dispatch and explicit clears.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doDetectionCacheLifetimeAndExtensions(): void {
    $this->resetNativeAppsState();
    $settings = $this->config('simple_oauth_native_apps.settings');
    $settings->set('cache_detection_results', TRUE)->save();
    $factory = $this->container->get('config.factory');
    $detector = new class($factory, $this->container->get('logger.factory')) extends NativeClientDetector {

      /**
       * Number of uncached analysis calls.
       *
       * @var int
       */
      public int $calls = 0;

      /**
       * External state explicitly included in this extension's fingerprint.
       *
       * @var bool
       */
      public bool $externalNative = FALSE;

      /**
       * {@inheritdoc}
       */
      protected function analyzeRedirectUris(Consumer $client): float {
        $this->calls++;
        return parent::analyzeRedirectUris($client);
      }

      /**
       * {@inheritdoc}
       */
      protected function analyzeGrantTypes(Consumer $client): float {
        return $this->externalNative || $client->getClientId() === 'extension-native' || $client->uuid() === '7bcb6cea-3c47-45ab-8c36-c571393c049f'
          ? 1.0 : parent::analyzeGrantTypes($client);
      }

      /**
       * {@inheritdoc}
       */
      protected function getDetectionCacheFingerprint(Consumer $client): string {
        return parent::getDetectionCacheFingerprint($client) . (int) $this->externalNative;
      }

      /**
       * Changes the protected URI patterns used by inherited analysis hooks.
       *
       * @param array $native
       *   Native URI patterns.
       * @param array $loopback
       *   Loopback URI patterns.
       * @param array $web
       *   Web URI patterns.
       */
      public function setScoringPatterns(array $native, array $loopback, array $web): void {
        $this->nativeUriPatterns = $native;
        $this->loopbackPatterns = $loopback;
        $this->webUriPatterns = $web;
      }

      /**
       * Counts score slots independently of the existing type cache.
       *
       * @return int
       *   The number of cached consumer scores.
       */
      public function scoreCount(): int {
        return count(array_filter(array_keys($this->detectionCache), static fn(string $key): bool => str_starts_with($key, 'native_detection_')));
      }

    };
    $client = Consumer::create([
      'label' => 'Browser',
      'client_id' => 'browser',
      'confidential' => TRUE,
      'third_party' => FALSE,
      'redirect' => [['value' => 'https://example.org/callback']],
    ]);
    $client->save();
    $this->assertSame(0.0, $detector->getDetectionConfidence($client));
    $this->assertSame(0.0, $detector->getDetectionConfidence(clone $client));
    $this->assertSame(1, $detector->calls);
    $this->assertSame(1, $detector->scoreCount());
    // An existing field read only by the extension must invalidate the score.
    $client->set('client_id', 'extension-native');
    $this->assertSame(0.3, $detector->getDetectionConfidence($client));
    $detector->setScoringPatterns(['/^https:/'], [], []);
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $detector->setScoringPatterns([], ['/^https:/'], []);
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $detector->setScoringPatterns([], [], ['/^https:/']);
    $this->assertFalse($detector->requiresEnhancedPkce($client));
    $detector->setScoringPatterns([], [], []);
    $this->assertSame(0.5, $detector->getDetectionConfidence($client));
    $client->set('client_id', 'browser');
    $this->assertSame(0.2, $detector->getDetectionConfidence($client));
    $detector->setScoringPatterns(['/^https:/'], [], []);
    $foreign = clone $client;
    $foreign->set('uuid', '7bcb6cea-3c47-45ab-8c36-c571393c049f');
    $this->assertFalse($detector->requiresEnhancedPkce($client));
    $this->assertTrue($detector->requiresEnhancedPkce($foreign));
    $this->assertFalse($detector->requiresEnhancedPkce($client));
    $detector->setScoringPatterns([], [], []);
    $detector->externalNative = TRUE;
    $this->assertSame(0.5, $detector->getDetectionConfidence($client));
    $settings->set('detection_sensitivity', 0.4)->save();
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $this->assertSame(1, $detector->scoreCount());
    $calls = $detector->calls;
    $detector->clearClientCache($client);
    $this->assertSame(0, $detector->scoreCount());
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $this->assertSame($calls + 1, $detector->calls);
    $detector->clearCache();
    $this->assertSame(0, $detector->scoreCount());
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $settings->set('cache_detection_results', FALSE)->save();
    $calls = $detector->calls;
    $this->assertTrue($detector->isNativeClient($client));
    $this->assertTrue($detector->isNativeClient($client));
    $this->assertSame($calls + 2, $detector->calls);
    $this->assertSame(0, $detector->scoreCount());
    $settings->set('cache_detection_results', TRUE)->save();
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $this->assertSame(1, $detector->scoreCount());
    $settings->clear('cache_detection_results')->save();
    $calls = $detector->calls;
    $detector->getDetectionConfidence($client);
    $detector->getDetectionConfidence($client);
    $this->assertSame($calls + 2, $detector->calls);
    $settings->set('cache_detection_results', TRUE)->save();
    $detector->getDetectionConfidence($client);
    $pending = clone $client;
    $detector->setSubmittedOverrides($pending, ['enhanced_pkce_override' => 'not-enhanced']);
    $this->assertFalse($detector->requiresEnhancedPkce($pending));
    $this->assertTrue($detector->requiresEnhancedPkce($client));
    $detector->clearClientCache($pending);
    $this->assertTrue($detector->requiresEnhancedPkce($pending));
    $unsaved = $client->createDuplicate();
    $calls = $detector->calls;
    $detector->getDetectionConfidence($unsaved);
    $detector->getDetectionConfidence($unsaved);
    $this->assertSame($calls + 2, $detector->calls);
    $this->assertSame(1, $detector->scoreCount());
  }

  /**
   * Tests protected hooks and patterns still govern nested collaborator calls.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doDetectorExtensionDispatch(): void {
    $this->resetNativeAppsState();
    $factory = $this->container->get('config.factory');
    $logger = $this->container->get('logger.factory');
    $client = Consumer::create(['label' => 'Browser', 'confidential' => TRUE, 'third_party' => FALSE]);
    $detector = new class($factory, $logger) extends NativeClientDetector {

      /**
       * {@inheritdoc}
       */
      protected array $nativeUriPatterns = ['/^https:\/\/native\.example\//'];

      /**
       * {@inheritdoc}
       */
      protected array $loopbackPatterns = [];

      /**
       * {@inheritdoc}
       */
      protected function getRedirectUris(Consumer $client): array {
        return ['https://native.example/callback'];
      }

      /**
       * {@inheritdoc}
       */
      protected function analyzeGrantTypes(Consumer $client): float {
        return 0.9;
      }

      /**
       * {@inheritdoc}
       */
      protected function hasNativeAppNamePattern(string $name): bool {
        return TRUE;
      }

      /**
       * {@inheritdoc}
       */
      protected function resolveCustomUriSchemesAllowed($config, ?Consumer $client = NULL): bool {
        return FALSE;
      }

      /**
       * {@inheritdoc}
       */
      protected function resolveBooleanFromEnum(string $enum_value, ?Consumer $client = NULL): bool {
        return FALSE;
      }

      /**
       * {@inheritdoc}
       */
      protected function getTypeDetails(string $type): array {
        return parent::getTypeDetails($type) + ['extension' => $type];
      }

    };
    $this->assertEqualsWithDelta(0.73, $detector->getDetectionConfidence($client), 0.00001);
    $this->assertTrue($detector->isNativeClient($client));
    $this->assertContains('Strong native URI patterns detected', $detector->getClassificationReasons($client));
    $this->assertTrue($detector->detectNativeFromRedirectUris(['https://native.example/callback']));
    $this->assertFalse($detector->detectNativeFromRedirectUris(['myapp:/callback']));
    $result = $detector->detectClientType(['https://native.example/callback']);
    $this->assertSame('desktop', $result['type']);
    $this->assertSame('desktop', $result['details']['extension']);
    $this->assertFalse($result['details']['custom_schemes_allowed']);
    $this->assertFalse($result['details']['loopback_allowed']);
    $policy = $detector->getEffectivePolicy($client);
    $this->assertTrue($policy['enhanced_pkce']);
    $this->assertFalse($policy['custom_schemes']);
    $this->assertFalse($policy['loopback']);

    $classified = new class($factory, $logger) extends NativeClientDetector {

      /**
       * {@inheritdoc}
       */
      protected function classifyRedirectUri(string $uri): string {
        return 'desktop';
      }

      /**
       * {@inheritdoc}
       */
      protected function analyzeRedirectUris(Consumer $client): float {
        return 1.0;
      }

      /**
       * {@inheritdoc}
       */
      protected function calculateNativeScore(Consumer $client): float {
        return 0.8;
      }

      /**
       * {@inheritdoc}
       */
      public function isNativeClient(Consumer $client): bool {
        return FALSE;
      }

    };
    $this->assertSame('desktop', $classified->detectClientType(['https://example.org/callback'])['type']);
    $this->assertSame(0.8, $classified->getDetectionConfidence($client));
    $this->assertContains('Strong native URI patterns detected', $classified->getClassificationReasons($client));
    $this->assertFalse($classified->getEffectivePolicy($client)['enhanced_pkce']);
    $this->assertFalse($classified->getEffectivePolicy($client)['custom_schemes']);
  }

  /**
   * Tests native client detection in OAuth flow context.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doNativeClientDetection(): void {
    $this->resetNativeAppsState();
    // Create a native app consumer.
    $consumer = Consumer::create([
      'label' => 'OAuth Flow Test Native App',
      'client_id' => 'oauth_flow_test_client',
      'confidential' => FALSE,
      'third_party' => TRUE,
      'redirect' => [
    // cspell:ignore oauthtest
        'com.example.oauthtest://callback',
        'http://127.0.0.1:8080/oauth',
      ],
    ]);
    $consumer->save();

    $native_detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $pkce_service = $this->container->get('simple_oauth_native_apps.pkce_enhancement');

    // Test native detection.
    $is_native = $native_detector->isNativeClient($consumer);
    $this->assertTrue($is_native);

    // Test enhanced PKCE requirement.
    $requires_enhanced = $native_detector->requiresEnhancedPkce($consumer);
    $this->assertTrue($requires_enhanced);

    // Test S256 requirement.
    $requires_s256 = $pkce_service->requiresS256Method($consumer);
    $this->assertTrue($requires_s256);

    // Test classification reasons.
    $reasons = $native_detector->getClassificationReasons($consumer);
    $this->assertContains('Strong native URI patterns detected', $reasons);
    $this->assertContains('Public client (typical for native apps)', $reasons);
  }

  /**
   * Tests verifier, entropy and method checks for a detected native client.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPkceVerifierValidation(): void {
    $this->resetNativeAppsState();
    // Set up configuration for full native app support.
    $config = $this->container->get('config.factory')->getEditable('simple_oauth_native_apps.settings');
    $config->setData([
      'allow' => [
        'custom_uri_schemes' => 'native',
        'loopback_redirects' => 'native',
      ],
      'enforce_native_security' => TRUE,
      'require_exact_redirect_match' => TRUE,
      'webview' => [
        'detection' => 'warn',
      ],
      'native' => [
        'enhanced_pkce' => 'enhanced',
        'enforce' => 'S256',
      ],
      'log' => [
        'pkce_validations' => FALSE,
        'detection_decisions' => FALSE,
      ],
    ])->save();

    // Create a comprehensive native app consumer.
    $consumer = Consumer::create([
      'label' => 'Complete Integration Test App',
      'client_id' => 'complete_integration_client',
      'confidential' => FALSE,
      'third_party' => TRUE,
      'redirect' => [
        'com.example.integration://oauth/callback',
        'http://127.0.0.1:8080/callback',
      ],
    ]);
    $consumer->save();

    $native_detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $pkce_service = $this->container->get('simple_oauth_native_apps.pkce_enhancement');
    $this->assertGreaterThan(0.8, $native_detector->getDetectionConfidence($consumer));

    // PKCE parameter validation.
    $code_verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXkdBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    $code_challenge = rtrim(strtr(base64_encode(hash('sha256', $code_verifier, TRUE)), '+/', '-_'), '=');

    $pkce_validation = $pkce_service->validatePkceParameters(
      $consumer,
      $code_challenge,
      'S256',
      $code_verifier
    );

    $this->assertTrue($pkce_validation['valid']);
    $this->assertTrue($pkce_validation['enhanced_applied']);
    $this->assertEmpty($pkce_validation['errors']);

    // Verifier entropy.
    $entropy_result = $pkce_service->validateCodeVerifierEntropy($code_verifier);
    $this->assertTrue($entropy_result['valid']);
    $this->assertTrue($entropy_result['meets_minimum']);
    $this->assertGreaterThanOrEqual(128, $entropy_result['entropy_bits']);

    // Native clients cannot use the plain method.
    $plain_validation = $pkce_service->validateChallengeMethod('plain', TRUE);
    $this->assertFalse($plain_validation['valid']);
    $this->assertContains('Native clients must use S256 challenge method', $plain_validation['errors']);
  }

  /**
   * Tests validation logging honors its flag and failures remain logged.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPkceValidationLoggingPolicy(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Logging policy client',
      'client_id' => 'logging-policy-client',
      'native_app_override' => 'native',
    ]);
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    foreach ([FALSE, TRUE] as $enabled) {
      $this->config('simple_oauth_native_apps.settings')->set('log.pkce_validations', $enabled)->save();
      $logger = $this->createMock(LoggerInterface::class);
      $logger->expects($this->exactly($enabled ? 2 : 1))->method('log');
      $factory = $this->createMock(LoggerChannelFactoryInterface::class);
      $factory->method('get')->willReturn($logger);
      $service = new PKCEEnhancementService($this->container->get('config.factory'), $detector, $factory);
      $this->assertTrue($service->validatePkceParameters($client, 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk', 'S256')['valid']);
      $this->assertFalse($service->validatePkceParameters($client)['valid']);
      $this->assertSame($enabled, $service->getConfiguration()['log_validations']);
    }
  }

  /**
   * Tests capability outputs describe enum policies and consumer overrides.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doCapabilityPolicyEnumsAndConsumerOverrides(): void {
    $this->resetNativeAppsState();
    $native = Consumer::create([
      'label' => 'Native capability client',
      'client_id' => 'native-capability-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.native://callback'],
    ]);
    $native->save();
    $ordinary = Consumer::create([
      'label' => 'Web capability client',
      'client_id' => 'web-capability-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
    ]);
    $ordinary->save();
    $config = $this->config('simple_oauth_native_apps.settings');
    $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
    $pkce = $this->container->get('simple_oauth_native_apps.pkce_enhancement');
    $cases = [
      'disabled' => ['web', 'web', 'not-enhanced', 'off', FALSE, FALSE, FALSE, FALSE],
      'native' => ['native', 'native', 'enhanced', 'S256', TRUE, TRUE, TRUE, TRUE],
      'automatic' => [
        'auto-detect', 'auto-detect', 'auto-detect', 'S256',
        TRUE, TRUE, TRUE, TRUE,
      ],
      'plain' => ['native', 'web', 'enhanced', 'plain', TRUE, FALSE, TRUE, FALSE],
    ];
    foreach ($cases as $name => $case) {
      [
        $custom, $loopback, $enhanced, $method,
        $custom_expected, $loopback_expected, $pkce_expected, $s256_expected,
      ] = $case;
      $config->set('enforce_native_security', TRUE)
        ->set('allow.custom_uri_schemes', $custom)
        ->set('allow.loopback_redirects', $loopback)
        ->set('native.enhanced_pkce', $enhanced)
        ->set('native.enforce', $method)
        ->save();
      $metadata = $provider->getMetadata();
      $this->assertSame($custom_expected, $metadata['custom_uri_schemes_supported'], $name);
      $this->assertSame($custom_expected, $metadata['private_use_uri_schemes_allowed'], $name);
      $this->assertSame($loopback_expected, $metadata['loopback_redirects_supported'], $name);
      $this->assertSame($loopback_expected, $metadata['terminal_applications_supported'], $name);
      $this->assertSame($pkce_expected, $metadata['pkce_required'], $name);
      $this->assertSame($pkce_expected, $metadata['native_apps_pkce_required'], $name);
      $this->assertSame($s256_expected, $metadata['pkce_s256_enforced'], $name);
      $this->assertSame($pkce_expected, $pkce->getConfiguration()['enhanced_pkce_enabled'], $name);
      $this->assertSame($method, $pkce->getConfiguration()['enforce_method'], $name);
      $this->assertSame($pkce_expected, $pkce->getConfiguration($native)['enhanced_pkce_enabled'], $name);
      $this->assertSame($s256_expected, $pkce->requiresS256Method($native), $name);
      $ordinary_expected = $enhanced === 'enhanced';
      $this->assertSame($ordinary_expected, $pkce->getConfiguration($ordinary)['enhanced_pkce_enabled'], $name);
      $this->assertSame($ordinary_expected && $method === 'S256', $pkce->requiresS256Method($ordinary), $name);
    }

    foreach ([
      ['not-enhanced', 'enhanced', TRUE],
      ['enhanced', 'not-enhanced', FALSE],
      ['auto-detect', 'not-enhanced', FALSE],
      ['not-enhanced', 'auto-detect', TRUE],
      ['enhanced', 'auto-detect', TRUE],
    ] as [$global, $override, $expected]) {
      $config->set('native.enhanced_pkce', $global)->set('native.enforce', 'S256')->save();
      $this->config('simple_oauth_native_apps.consumer.' . $native->id())
        ->set('enhanced_pkce_override', $override)->save();
      $this->assertSame($expected, $pkce->getConfiguration($native)['enhanced_pkce_enabled']);
      $this->assertSame($expected, $pkce->requiresS256Method($native));
    }
  }

  /**
   * Tests entity PKCE controls, explicit config inheritance and master policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doEntityPolicyPrecedenceAndMasterSwitch(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Entity policy client',
      'client_id' => 'entity-policy-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
    ]);
    $client->save();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $config = $this->config('simple_oauth_native_apps.settings');
    $override = $this->config('simple_oauth_native_apps.consumer.' . $client->id());
    foreach (['enhanced', 'not-enhanced', 'auto-detect'] as $global) {
      $config->set('native.enhanced_pkce', $global)->save();
      foreach (['native', 'web', 'auto-detect', ''] as $field) {
        $client->set('native_app_enhanced_pkce', $field);
        foreach (['', 'enhanced', 'not-enhanced', 'auto-detect'] as $value) {
          $override->set('enhanced_pkce_override', $value)->save();
          $effective = $value !== '' ? $value : match ($field) {
            'native' => 'enhanced',
            'web' => 'not-enhanced',
            default => $global,
          };
          $this->assertSame($effective === 'enhanced', $detector->requiresEnhancedPkce($client), "$global / $field / $value");
        }
      }
    }
    $config->set('enforce_native_security', FALSE)->save();
    $override->set('enhanced_pkce_override', 'enhanced')->save();
    $this->assertFalse($detector->requiresEnhancedPkce($client));
    $pkce = $this->container->get('simple_oauth_native_apps.pkce_enhancement');
    $this->assertFalse($pkce->getConfiguration()['enhanced_pkce_enabled']);
    $this->assertFalse($pkce->requiresS256Method($client));
    $config->clear('enforce_native_security')->save();
    $this->assertFalse($detector->getEffectivePolicy($client)['enabled']);
    $this->assertFalse($detector->requiresEnhancedPkce($client));
  }

  /**
   * Tests optional schema, validator boundaries and unchanged runtime defaults.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doOptionalRuntimeSettingsSchema(): void {
    $this->resetNativeAppsState();
    $name = 'simple_oauth_native_apps.settings';
    $raw = $this->container->get('config.storage')->read($name);
    $manager = $this->container->get('config.typed');
    $validator = $this->container->get('simple_oauth_native_apps.configuration_validator');
    $this->assertSame([], $validator->validateConfiguration($raw));
    $this->assertCount(0, $manager->createFromNameAndData($name, $raw)->validate());
    foreach (['detection_sensitivity', 'cache_detection_results', 'allow_plain_pkce'] as $key) {
      $this->assertArrayNotHasKey($key, $raw);
    }
    foreach ([0, 0.0, 0.7, 1, 1.0, '0.5'] as $value) {
      $data = $raw + ['detection_sensitivity' => $value, 'cache_detection_results' => TRUE, 'allow_plain_pkce' => FALSE];
      $typed = $manager->createFromNameAndData($name, $data);
      $this->assertCount(0, $typed->validate());
      $this->assertSame([], $validator->validateConfiguration($data));
      $this->assertConfigSchema($manager, $name, $data);
      $this->assertSame($data, $typed->getValue());
    }
    foreach ([
      'detection_sensitivity' => [-0.01, 1.01, 'invalid-sensitive-input', '1e-9999', '0e9999', [], NULL, TRUE, INF, NAN],
      'cache_detection_results' => ['false', '1', 0, [], NULL],
      'allow_plain_pkce' => ['false', '0', 1, [], NULL],
    ] as $key => $values) {
      foreach ($values as $value) {
        $data = $raw + [$key => $value];
        $violations = $manager->createFromNameAndData($name, $data)->validate();
        $paths = [];
        foreach ($violations as $violation) {
          $paths[] = $violation->getPropertyPath();
        }
        $this->assertContains($key, $paths);
        $errors = array_map('strval', $validator->validateConfiguration($data));
        $this->assertNotSame([], $errors);
        $this->assertStringContainsString($key, implode(' ', $errors));
        $this->assertStringNotContainsString('invalid-sensitive-input', implode(' ', $errors));
      }
    }
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $client = Consumer::create(['label' => 'Browser', 'native_app_override' => 'web']);
    $this->assertFalse($detector->isNativeClient($client));
    $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
    $this->assertSame(['S256'], $provider->getMetadata()['code_challenge_methods_supported']);
    $this->assertSame($raw, $this->container->get('config.storage')->read($name));
  }

  /**
   * Tests imports and unrelated form saves preserve optional settings.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: settings that the next helper resets, plus the system.site UUID and
   *   core.extension values that policyImportSource() sets.
   */
  protected function doOptionalRuntimeSettingsImportAndForm(): void {
    $this->resetNativeAppsState();
    $name = 'simple_oauth_native_apps.settings';
    foreach ([
      [],
      [
        'detection_sensitivity' => 0,
        'cache_detection_results' => FALSE,
        'allow_plain_pkce' => FALSE,
      ],
      [
        'detection_sensitivity' => 1,
        'cache_detection_results' => TRUE,
        'allow_plain_pkce' => TRUE,
      ],
      [
        'detection_sensitivity' => '0.5',
        'cache_detection_results' => TRUE,
        'allow_plain_pkce' => FALSE,
      ],
    ] as $controls) {
      $source = $this->policyImportSource();
      $data = $source->read($name);
      foreach (['detection_sensitivity', 'cache_detection_results', 'allow_plain_pkce'] as $key) {
        unset($data[$key]);
      }
      $data += $controls;
      $source->write($name, $data);
      $this->policyImporter($source)->import();
      $actual = $this->container->get('config.storage')->read($name);
      ksort($data);
      ksort($actual);
      $this->assertSame($data, $actual);
      $values = $this->nativeSettingsValues('auto-detect');
      $values['require_exact_redirect_match'] = $data['require_exact_redirect_match'];
      $values['webview']['custom_message'] = 'Unrelated change';
      $state = (new FormState())->setValues($values);
      $this->container->get('form_builder')->submitForm(NativeAppsSettingsForm::class, $state);
      $this->assertSame([], $state->getErrors());
      $data['webview']['custom_message'] = 'Unrelated change';
      $actual = $this->container->get('config.storage')->read($name);
      ksort($actual);
      $this->assertSame($data, $actual);
      $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
      $this->assertSame(($controls['allow_plain_pkce'] ?? FALSE) ? ['S256', 'plain'] : ['S256'], $provider->getMetadata()['code_challenge_methods_supported']);
      $this->assertTrue($provider->getMetadata()['pkce_s256_enforced']);
    }
    foreach ([
      'detection_sensitivity' => [-0.01, 1.01, 'invalid-sensitive-input', '1e-9999', '0e9999', [], NULL, TRUE],
      'cache_detection_results' => ['false', 1, [], NULL],
      'allow_plain_pkce' => ['true', 0, [], NULL],
    ] as $key => $values) {
      foreach ($values as $value) {
        $source = $this->policyImportSource();
        $before = $this->container->get('config.storage')->read($name);
        $source->write($name, array_replace($before, [$key => $value]));
        $this->assertPolicyImportRejected($source, $key);
        $this->assertSame($before, $this->container->get('config.storage')->read($name));
      }
    }
    // Values written outside validation must be rejected before form casting.
    $storage = $this->container->get('config.storage');
    $raw = $storage->read($name);
    $raw['allow_plain_pkce'] = 'false';
    $storage->write($name, $raw);
    $this->container->get('config.factory')->reset($name);
    $state = (new FormState())->setValues($this->nativeSettingsValues('auto-detect'));
    $this->container->get('form_builder')->submitForm(NativeAppsSettingsForm::class, $state);
    $this->assertNotSame([], $state->getErrors());
    $this->assertSame($raw, $storage->read($name));
  }

  /**
   * Tests declared global legacy values across schema and runtime boundaries.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doLegacyGlobalRedirectPermissions(): void {
    $this->resetNativeAppsState();
    $factory = $this->container->get('config.factory');
    $detectors = [
      $this->container->get('simple_oauth_native_apps.native_client_detector'),
      new NativeClientDetector($factory, $this->container->get('logger.factory')),
    ];
    $validators = [
      $this->container->get('simple_oauth_native_apps.redirect_uri_validator'),
      new RedirectUriValidator($factory, $this->container->get('logger.channel.simple_oauth_native_apps')),
    ];
    $native = Consumer::create(['label' => 'Native policy', 'native_app_override' => 'native']);
    $native->save();
    $web = Consumer::create(['label' => 'Web policy', 'native_app_override' => 'web']);
    $web->save();
    $standalone = Validation::createValidatorBuilder()
      ->setConstraintValidatorFactory(new ConstraintValidatorFactory($this->container->get('class_resolver')))
      ->getValidator();
    $config = $this->config('simple_oauth_native_apps.settings');
    foreach (['1', '0', 'auto-detect', 'native', 'web'] as $value) {
      $config->set('allow.custom_uri_schemes', $value)->set('allow.loopback_redirects', $value)
        ->set('require_exact_redirect_match', FALSE)->save();
      $raw = $this->container->get('config.storage')->read($config->getName());
      $typed = $this->container->get('config.typed')->createFromNameAndData($config->getName(), $raw);
      $this->assertCount(0, $typed->validate(), $value);
      $this->assertSame([], $this->container->get('simple_oauth_native_apps.configuration_validator')->validateConfiguration($raw), $value);
      $global_allowed = in_array($value, ['auto-detect', 'native', '1'], TRUE);
      foreach ($detectors as $detector) {
        foreach ([NULL, $native, $web] as $client) {
          $allowed = $value === 'auto-detect' ? $client !== $web : $global_allowed;
          $policy = $detector->getEffectivePolicy($client);
          $this->assertSame($allowed, $policy['custom_schemes'], $value);
          $this->assertSame($allowed, $policy['loopback'], $value);
          if ($client !== NULL) {
            foreach ($validators as $validator) {
              $this->assertSame($allowed, $validator->validateConsumerRedirectUri('myapp:/callback', $client), $value);
              $this->assertSame($allowed, $validator->validateConsumerRedirectUri('http://127.0.0.1:40000/callback', $client), $value);
              $this->assertTrue($validator->validateConsumerRedirectUri('https://example.org/callback', $client));
            }
          }
        }
        $details = $detector->detectClientType(['myapp:/callback'])['details'];
        $this->assertSame($global_allowed, $details['custom_schemes_allowed'], $value);
        $this->assertSame($global_allowed, $details['loopback_allowed'], $value);
      }
      foreach ($validators as $validator) {
        $this->assertSame($global_allowed, $validator->validateCustomScheme('myapp:/callback'), $value);
        $this->assertSame($global_allowed, $validator->validateLoopbackInterface('http://[::1]:40000/callback'), $value);
        foreach (['myapp:/callback', 'http://127.0.0.1:40000/callback', 'http://localhost:40000/callback'] as $uri) {
          $this->assertSame($global_allowed, $validator->validateRedirectUri($uri), $value);
          $this->assertSame($global_allowed, $validator->getValidationError($uri) === NULL, $value);
          $this->assertSame($global_allowed, count($standalone->validate($uri, new NativeAppRedirectUri())) === 0, $value);
        }
        $this->assertFalse($validator->validateLoopbackInterface('http://localhost.example.org:40000/callback'));
        $this->assertFalse($validator->validateCustomScheme('javascript:/callback'));
      }
      $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
      for ($i = 0; $i < 2; $i++) {
        $metadata = $provider->getMetadata();
        $this->assertSame($global_allowed, $metadata['custom_uri_schemes_supported'], $value);
        $this->assertSame($global_allowed, $metadata['loopback_redirects_supported'], $value);
      }
      $entity_form = $this->createMock(EntityFormInterface::class);
      $entity_form->method('getEntity')->willReturn($native);
      $form_state = (new FormState())->setFormObject($entity_form);
      $form = [];
      $this->container->get('simple_oauth_native_apps.consumer_form_alter')->alterForm($form, $form_state, 'consumer_edit_form');
      $label = match ($value) {
        '1', 'native' => 'Native',
        '0', 'web' => 'Web',
        default => 'Auto-detect',
      };
      foreach (['allow_custom_schemes_override', 'allow_loopback_override'] as $key) {
        $this->assertStringContainsString('global setting (' . $label . ')', (string) $form['native_apps'][$key]['#description']);
      }
      $this->assertSame($raw, $this->container->get('config.storage')->read($config->getName()));
    }
    $config->set('allow.custom_uri_schemes', '0')->set('allow.loopback_redirects', '0')->save();
    $detector = $detectors[0];
    $name = ConsumerPolicyResolver::PREFIX . $native->id();
    $this->config($name)->set('allow_custom_schemes_override', 'native')->set('allow_loopback_override', 'native')->save();
    $this->assertTrue($detector->getEffectivePolicy($native)['custom_schemes']);
    $this->assertTrue($detector->getEffectivePolicy($native)['loopback']);
    $this->config($name)->set('allow_custom_schemes_override', '')->set('allow_loopback_override', '')->save();
    $this->assertFalse($detector->getEffectivePolicy($native)['custom_schemes']);
    $this->assertFalse($detector->getEffectivePolicy($native)['loopback']);
    $pending = clone $native;
    $detector->setSubmittedOverrides($pending, ['allow_custom_schemes_override' => 'native']);
    $this->assertTrue($detector->getEffectivePolicy($pending)['custom_schemes']);
    $this->assertFalse($detector->getEffectivePolicy($native)['custom_schemes']);
    $detector->clearClientCache($pending);
    $this->assertFalse($detector->getEffectivePolicy($pending)['custom_schemes']);
    $config->set('enforce_native_security', FALSE)->save();
    $this->assertTrue($validators[0]->validateConsumerRedirectUri('myapp:/callback', $native));
    $this->assertFalse($detector->getEffectivePolicy($native)['enhanced_pkce']);
    $this->assertSame('off', $detector->getEffectivePolicy($native)['webview']);
  }

  /**
   * Tests real form defaults, legacy submissions and non-destructive saves.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doLegacySettingsForm(): void {
    $this->resetNativeAppsState();
    $builder = $this->container->get('form_builder');
    $config = $this->config('simple_oauth_native_apps.settings');
    foreach (['auto-detect', 'native', 'web', '1', '0'] as $stored) {
      $canonical = match ($stored) {
        '1' => 'native',
        '0' => 'web',
        default => $stored,
      };
      $config->set('allow.custom_uri_schemes', $stored)->set('allow.loopback_redirects', $stored)
        ->set('require_exact_redirect_match', FALSE)->save();
      $form = $builder->getForm(NativeAppsSettingsForm::class);
      foreach (['custom_uri_schemes', 'loopback_redirects'] as $key) {
        $this->assertSame($canonical, $form['allow'][$key]['#default_value'], $stored);
        $this->assertSame($canonical, $form['allow'][$key]['#value'], $stored);
      }
      $raw = $this->container->get('config.storage')->read($config->getName());
      $values = $this->nativeSettingsValues($stored);
      $values['webview']['custom_message'] = 'Unrelated edit';
      $state = (new FormState())->setValues($values);
      $builder->submitForm(NativeAppsSettingsForm::class, $state);
      $this->assertSame([], $state->getErrors(), $stored);
      $raw['webview']['custom_message'] = 'Unrelated edit';
      $this->assertSame($raw, $this->container->get('config.storage')->read($config->getName()), $stored);
      // A canonical selection with the same meaning also retains legacy bytes.
      $state = (new FormState())->setValues($this->nativeSettingsValues($canonical));
      $builder->submitForm(NativeAppsSettingsForm::class, $state);
      $this->assertSame([], $state->getErrors(), $stored);
      $this->assertSame($stored, $config->get('allow.custom_uri_schemes'));
      $this->assertSame($stored, $config->get('allow.loopback_redirects'));
      $changed = $canonical === 'web' ? '1' : '0';
      $state = (new FormState())->setValues($this->nativeSettingsValues($changed));
      $builder->submitForm(NativeAppsSettingsForm::class, $state);
      $this->assertSame([], $state->getErrors(), $stored);
      $expected = $changed === '1' ? 'native' : 'web';
      $this->assertSame($expected, $config->get('allow.custom_uri_schemes'));
      $this->assertSame($expected, $config->get('allow.loopback_redirects'));
    }
    $before = $this->container->get('config.storage')->read($config->getName());
    $state = (new FormState())->setValues($this->nativeSettingsValues('invalid'));
    $builder->submitForm(NativeAppsSettingsForm::class, $state);
    $this->assertNotSame([], $state->getErrors());
    $this->assertSame($before, $this->container->get('config.storage')->read($config->getName()));
  }

  /**
   * Tests invalid values reject without extending unrelated enum domains.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doLegacyValidationBoundaries(): void {
    $this->resetNativeAppsState();
    $config = $this->config('simple_oauth_native_apps.settings');
    $manager = $this->container->get('config.typed');
    $validator = $this->container->get('simple_oauth_native_apps.configuration_validator');
    foreach (['invalid', '', 'true', 'false', '01', '0 ', TRUE, FALSE, 1, 0, []] as $invalid) {
      $this->assertNull(RedirectPolicyValue::normalize($invalid));
      $data = $config->getRawData();
      $data['allow'] = ['custom_uri_schemes' => $invalid, 'loopback_redirects' => $invalid];
      $this->assertNotSame([], $validator->validateRedirectUriConfig($data));
    }
    foreach (['invalid', '', 'true', 'false', '01', '0 '] as $invalid) {
      $data = $config->getRawData();
      $data['allow'] = ['custom_uri_schemes' => $invalid, 'loopback_redirects' => $invalid];
      /** @var \Drupal\Core\TypedData\ComplexDataInterface $typed */
      $typed = $manager->createFromNameAndData($config->getName(), $data);
      $this->assertGreaterThan(0, count($typed->get('allow')->validate()));
    }
    $consumer = Consumer::create(['label' => 'Enum validation']);
    $consumer->save();
    foreach (['1', '0'] as $value) {
      $data = $config->getRawData();
      $data['native']['enhanced_pkce'] = $value;
      /** @var \Drupal\Core\TypedData\ComplexDataInterface $typed */
      $typed = $manager->createFromNameAndData($config->getName(), $data);
      $this->assertGreaterThan(0, count($typed->get('native')->validate()));
      $this->assertNotSame([], $validator->validatePkceConfig($data));
      $typed = $manager->createFromNameAndData(ConsumerPolicyResolver::PREFIX . '1', [
        'allow_custom_schemes_override' => $value,
        'allow_loopback_override' => $value,
      ]);
      $this->assertCount(2, $typed->validate());
      foreach (['allow_custom_schemes_override', 'allow_loopback_override'] as $key) {
        $state = $this->policyFormState($consumer, [$key => $value]);
        $this->container->get('simple_oauth_native_apps.consumer_form_alter')->validateConsumerNativeAppsSettings([], $state);
        $this->assertArrayHasKey('native_apps][' . $key, $state->getErrors());
        $state->clearErrors();
      }
    }
    $canonical = [
      'require_exact_redirect_match' => TRUE,
      'allow' => ['custom_uri_schemes' => 'web', 'loopback_redirects' => 'web'],
    ];
    $legacy = [
      'require_exact_redirect_match' => TRUE,
      'allow' => ['custom_uri_schemes' => '0', 'loopback_redirects' => '0'],
    ];
    $this->assertEquals($validator->validateRedirectUriConfig($canonical), $validator->validateRedirectUriConfig($legacy));
  }

  /**
   * Tests global legacy configuration imports retain accepted raw values.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doLegacyGlobalImport(): void {
    $this->resetNativeAppsState();
    foreach (['1', '0'] as $value) {
      $source = $this->policyImportSource();
      $name = 'simple_oauth_native_apps.settings';
      $data = $source->read($name);
      $data['allow'] = ['custom_uri_schemes' => $value, 'loopback_redirects' => $value];
      $source->write($name, $data);
      $this->policyImporter($source)->import();
      $this->assertSame($data, $this->container->get('config.storage')->read($name));
      $policy = $this->container->get('simple_oauth_native_apps.native_client_detector')->getEffectivePolicy();
      $this->assertSame($value === '1', $policy['custom_schemes']);
      $this->assertSame($value === '1', $policy['loopback']);
    }
  }

  /**
   * Tests URI rules agree across direct, constraint and consumer entry points.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doSharedRedirectUriRules(): void {
    $this->resetNativeAppsState();
    $validator = $this->container->get('simple_oauth_native_apps.redirect_uri_validator');
    $legacy = new RedirectUriValidator($this->container->get('config.factory'), $this->container->get('logger.channel.simple_oauth_native_apps'));
    $consumer = Consumer::create([
      'label' => 'URI rules',
      'client_id' => 'uri-rules',
      'native_app_override' => 'native',
    ]);
    $consumer->save();
    $constraint = new NativeAppRedirectUri();
    $standalone = Validation::createValidatorBuilder()
      ->setConstraintValidatorFactory(new ConstraintValidatorFactory($this->container->get('class_resolver')))
      ->getValidator();
    foreach ([
      'https://example.org/callback' => TRUE,
      'https://127.0.0.1:8443/callback' => TRUE,
      'https://[::1]:8443/callback' => TRUE,
      'http://127.0.0.1:49152/callback' => TRUE,
      'http://[::1]:49153/callback' => TRUE,
      'http://LOCALHOST:43210/callback' => TRUE,
      'http://sub.localhost:43210/callback' => FALSE,
      'http://example.org/callback' => FALSE,
      'http://127.0.0.2:49152/callback' => FALSE,
      'nl.example.app:/callback' => TRUE,
      'technology.example.app:/callback' => TRUE,
      'nl.123example.123:/callback' => TRUE,
      'x.example.app:/callback' => TRUE,
      'xn--p1ai.example.app:/callback' => TRUE,
      'com.example.app://callback' => TRUE,
      'com..app:/callback' => FALSE,
      'com.-example.app:/callback' => FALSE,
      'com.example-.app:/callback' => FALSE,
      'com.example:/callback' => FALSE,
      'javascript:/callback' => FALSE,
      'data:/callback' => FALSE,
      'file:///callback' => FALSE,
      'ftp://example.org/callback' => FALSE,
      'https://user:pass@example.org/callback' => FALSE,
      'nl.example.app://user@example.org/callback' => FALSE,
      'https://example.org/callback#fragment' => FALSE,
      'nl.example.app:/callback#fragment' => FALSE,
      "nl.example.app:/call\nback" => FALSE,
      'nl.example.app:/callback%0a' => FALSE,
      'nl.example.app:/callback%zz' => FALSE,
      'https:///callback' => FALSE,
      'missing-scheme' => FALSE,
    ] as $uri => $expected) {
      $this->assertSame($expected, $validator->validateRedirectUri($uri), $uri);
      $this->assertSame($expected, $legacy->validateRedirectUri($uri), $uri);
      $this->assertSame($expected, $validator->validateConsumerRedirectUri($uri, $consumer), $uri);
      $violations = $standalone->validate($uri, $constraint);
      $this->assertSame($expected, count($violations) === 0, $uri);
    }
    $this->assertFalse($validator->validateLoopbackInterface('https://127.0.0.1/callback'));
    $this->config('simple_oauth_native_apps.settings')->set('allow.custom_uri_schemes', 'web')->set('allow.loopback_redirects', 'web')->save();
    $this->assertFalse($validator->validateRedirectUri('nl.example.app:/callback'));
    $this->assertFalse($validator->validateConsumerRedirectUri('http://127.0.0.1/callback', $consumer));
    $this->assertTrue($validator->validateConsumerRedirectUri('https://example.org/callback', $consumer));
    $this->config(ConsumerPolicyResolver::PREFIX . $consumer->id())
      ->set('allow_custom_schemes_override', 'native')->set('allow_loopback_override', 'native')->save();
    $this->assertTrue($validator->validateConsumerRedirectUri('nl.example.app:/callback', $consumer));
    $this->assertTrue($validator->validateConsumerRedirectUri('http://127.0.0.1/callback', $consumer));
    $this->config('simple_oauth_native_apps.settings')->set('enforce_native_security', FALSE)->save();
    $this->config(ConsumerPolicyResolver::PREFIX . $consumer->id())
      ->set('allow_custom_schemes_override', 'web')->set('allow_loopback_override', 'web')->save();
    $this->assertTrue($validator->validateConsumerRedirectUri('nl.example.app:/callback', $consumer));
    $this->assertTrue($validator->validateConsumerRedirectUri('http://127.0.0.1/callback', $consumer));
    $this->assertFalse($validator->validateRedirectUri('nl.example.app:/callback'));
    $this->assertTrue($validator->validateConsumerRedirectUri('https://example.org/callback', $consumer));
  }

  /**
   * Tests redirect constraint attachment and consumer policy context.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConsumerRedirectValidation(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Entity redirect client',
      'client_id' => 'entity-redirect-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.policy://callback'],
      'native_app_override' => 'native',
    ]);
    $client->save();
    $validator = $this->container->get('simple_oauth_native_apps.redirect_uri_validator');
    $override = $this->config('simple_oauth_native_apps.consumer.' . $client->id());
    $this->config('simple_oauth_native_apps.settings')->set('allow.custom_uri_schemes', 'web')->set('allow.loopback_redirects', 'web')->save();
    foreach (['', 'native', 'web'] as $permission) {
      $override->set('allow_custom_schemes_override', $permission)->set('allow_loopback_override', $permission)->save();
      $uris = [
        'com.example.policy://callback',
        'com.example.policy:/callback',
        'http://127.0.0.1:43210/callback',
        'http://[::1]:43210/callback',
        'http://localhost:43210/callback',
        'https://example.com/callback',
      ];
      foreach ($uris as $uri) {
        $allowed = $permission === 'native' || $uri === 'https://example.com/callback';
        $this->assertSame($allowed, $validator->validateConsumerRedirectUri($uri, $client), "$permission / $uri");
        $client->set('redirect', [$uri]);
        // Validate just this field to exclude unrelated consumer requirements.
        $violations = $client->get('redirect')->validate();
        $native_violations = array_filter(iterator_to_array($violations), static fn ($violation) => $violation->getConstraint() instanceof NativeAppRedirectUri);
        $this->assertSame(!$allowed, $native_violations !== [], "$permission / $uri");
      }
    }
  }

  /**
   * Tests pending form overrides validate without overwriting stored policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConsumerFormUsesSubmittedRedirectPolicy(): void {
    $this->resetNativeAppsState();
    $consumer = Consumer::create([
      'label' => 'Submitted policy client',
      'client_id' => 'submitted-policy-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.submitted://callback'],
      'native_app_override' => 'native',
    ]);
    $consumer->save();
    $this->config('simple_oauth_native_apps.settings')->set('allow.custom_uri_schemes', 'web')->save();
    $form_object = $this->createMock(EntityFormInterface::class);
    $form_object->method('getEntity')->willReturn($consumer);
    $state = (new FormState())->setFormObject($form_object);
    $state->setValue('native_apps', ['allow_custom_schemes_override' => 'native']);
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $form = [];
    $handler->alterForm($form, $state, 'consumer_edit_form');
    $this->assertCount(1, $consumer->get('redirect')->validate());
    // EntityForm builds a clone, so pending overrides must stay on that clone.
    $built = clone $consumer;
    foreach ($form['#entity_builders'] as $builder) {
      $builder('consumer', $built, $form, $state);
    }
    $this->assertCount(0, $built->get('redirect')->validate());
    $this->assertCount(1, $consumer->get('redirect')->validate());
    $name = 'simple_oauth_native_apps.consumer.' . $consumer->id();
    $this->assertTrue($this->container->get('config.factory')->get($name)->isNew());
    $handler->submitConsumerNativeAppsSettings($form, $state);
    $this->assertSame('native', $this->container->get('config.factory')->get($name)->get('allow_custom_schemes_override'));
    $this->assertCount(0, $consumer->get('redirect')->validate());
    $state->setValue('native_apps', ['allow_custom_schemes_override' => 'web']);
    $denied = clone $consumer;
    foreach ($form['#entity_builders'] as $builder) {
      $builder('consumer', $denied, $form, $state);
    }
    $this->assertCount(1, $denied->get('redirect')->validate());
    $this->assertCount(0, $consumer->get('redirect')->validate());
    $this->assertSame('native', $this->container->get('config.factory')->get($name)->get('allow_custom_schemes_override'));
  }

  /**
   * Tests isolated overrides validate, persist and retain inherited settings.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPartialConsumerOverridesPersistIndependently(): void {
    $this->resetNativeAppsState();
    $consumer = Consumer::create([
      'label' => 'Partial override client',
      'client_id' => 'partial-override-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.override://callback'],
    ]);
    $consumer->save();
    $form_object = $this->createMock(EntityFormInterface::class);
    $form_object->method('getEntity')->willReturn($consumer);
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $validator = $this->container->get('simple_oauth_native_apps.configuration_validator');
    $global = $this->config('simple_oauth_native_apps.settings')->get();
    $this->assertEmpty($validator->validateConfiguration($global));

    foreach ([
      ['allow_custom_schemes_override' => 'web'],
      ['allow_loopback_override' => 'web'],
      ['enhanced_pkce_override' => 'not-enhanced'],
    ] as $override) {
      $state = (new FormState())->setFormObject($form_object);
      $state->setValue('native_apps', $override);
      $handler->validateConsumerNativeAppsSettings([], $state);
      $this->assertFalse($state->hasAnyErrors());
      $handler->submitConsumerNativeAppsSettings([], $state);
      $name = 'simple_oauth_native_apps.consumer.' . $consumer->id();
      $this->container->get('config.factory')->reset($name);
      $stored = $this->container->get('config.factory')->get($name)->get();
      $this->assertSame($override, $stored);
      $this->assertArrayNotHasKey('webview_detection_override', $stored);
      $form = [];
      $handler->alterForm($form, $state, 'consumer_edit_form');
      foreach ($override as $field => $value) {
        $this->assertSame($value, $form['native_apps'][$field]['#default_value']);
      }
      $this->assertSame('', $form['native_apps']['webview_detection_override']['#default_value']);
      $this->assertSame($global, $this->config('simple_oauth_native_apps.settings')->get());
    }

    $state = (new FormState())->setFormObject($form_object);
    $state->setValue('native_apps', ['allow_custom_schemes_override' => 'invalid-policy']);
    $handler->validateConsumerNativeAppsSettings([], $state);
    $this->assertTrue($state->hasAnyErrors());
    $this->assertArrayHasKey('native_apps', $state->getErrors());
    $invalid_global = $global;
    $invalid_global['webview']['detection'] = 'invalid-policy';
    $this->assertNotEmpty($validator->validateConfiguration($invalid_global));
    $state->clearErrors();
  }

  /**
   * Tests deleting one consumer removes only its own numeric override config.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConsumerOverrideDeletion(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create(['label' => 'Deleted policy', 'client_id' => 'deleted-policy']);
    $client->save();
    $override = $this->config('simple_oauth_native_apps.consumer.' . $client->id());
    $override->set('enhanced_pkce_override', 'enhanced')->save();
    $other = Consumer::create(['label' => 'Retained policy', 'client_id' => 'retained-policy']);
    $other->save();
    $other_name = 'simple_oauth_native_apps.consumer.' . $other->id();
    $this->config($other_name)->set('enhanced_pkce_override', 'enhanced')->save();
    $name = $override->getName();
    $client->delete();
    $this->assertTrue($this->container->get('config.factory')->get($name)->isNew());
    $this->assertSame('enhanced', $this->container->get('config.factory')->get($other_name)->get('enhanced_pkce_override'));
  }

  /**
   * Tests client advice uses web schemes and announces AJAX results.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doClientAdviceAndAccessibleAjax(): void {
    $this->resetNativeAppsState();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    foreach ([
      'https://example.com/callback' => 'web',
      'http://example.com/callback' => 'web',
      'com.example.policy:/callback' => 'mobile',
      'http://127.0.0.1:43210/callback' => 'terminal',
    ] as $uri => $expected) {
      $this->assertSame($expected, $detector->detectClientType([$uri])['type']);
      $this->assertSame($expected !== 'web', $detector->detectNativeFromRedirectUris([$uri]));
    }
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $form = [];
    foreach ([[], ['redirect' => [['value' => 'https://example.com/callback']]]] as $values) {
      $state = (new FormState())->setValues($values);
      $commands = $handler->detectClientTypeAjax($form, $state)->getCommands();
      $this->assertSame('announce', $commands[1]['command']);
      $this->assertNotSame('', $commands[1]['text']);
    }
  }

  /**
   * Tests real routing precedes validation and paths cannot select policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPkceUsesMatchedRoutesAfterRouting(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Routed native client',
      'client_id' => 'routed-native-client',
      'native_app_override' => 'native',
    ]);
    $client->save();
    $routes = new RouteCollection();
    $provider = $this->container->get('router.route_provider');
    foreach (['authorize' => '/identity/consent', 'token' => '/identity/exchange'] as $endpoint => $path) {
      $route = clone $provider->getRouteByName('oauth2_token.' . $endpoint);
      $route->setPath($path);
      $routes->add('oauth2_token.' . $endpoint, $route);
    }
    $routes->add('unrelated.authorize', new Route('/reports/oauth/authorize/history'));
    $routes->add('unrelated.token', new Route('/reports/oauth/token/history'));
    $dispatcher = new EventDispatcher();
    $dispatcher->addSubscriber(new RouterListener(new UrlMatcher($routes, new RequestContext()), new RequestStack()));
    $dispatcher->addSubscriber($this->container->get('simple_oauth_native_apps.pkce_validation_subscriber'));
    $outcomes = [];
    $expected_outcomes = [];
    foreach ([
      ['/identity/consent', 'GET', 'oauth2_token.authorize', TRUE],
      ['/identity/exchange', 'POST', 'oauth2_token.token', TRUE],
      ['/reports/oauth/authorize/history', 'GET', 'unrelated.authorize', FALSE],
      ['/reports/oauth/token/history', 'POST', 'unrelated.token', FALSE],
    ] as [$path, $method, $route_name, $expected]) {
      $request = Request::create($path, $method, [
        'client_id' => 'routed-native-client',
        'grant_type' => 'authorization_code',
      ]);
      $this->assertFalse($request->attributes->has('_route'));
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $dispatcher->dispatch($event, KernelEvents::REQUEST);
      $outcomes[$route_name] = [$request->attributes->get('_route'), $event->hasResponse()];
      $expected_outcomes[$route_name] = [$route_name, $expected];
      if ($event->hasResponse()) {
        $this->assertSame(400, $event->getResponse()->getStatusCode());
        $this->assertStringContainsString('mandatory', $event->getResponse()->getContent());
      }
    }
    $this->assertSame($expected_outcomes, $outcomes);
  }

  /**
   * Tests malformed credentials and grants do not throw or select a fallback.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doMalformedClientAndGrantParameters(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Parameter shape client',
      'client_id' => 'shape-client',
      'native_app_override' => 'native',
    ]);
    $client->save();
    $subscriber = $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber');
    foreach ([[], ['shape-client'], 1, TRUE] as $malformed) {
      foreach (['authorize', 'token'] as $endpoint) {
        $request = Request::create('/oauth/' . $endpoint, $endpoint === 'authorize' ? 'GET' : 'POST', [
          'client_id' => $malformed,
          'grant_type' => 'authorization_code',
        ]);
        $request->attributes->set('_route', 'oauth2_token.' . $endpoint);
        $request->headers->set('Authorization', 'Basic ' . base64_encode('shape-client:secret'));
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onOauthRequest($event);
        $this->assertTrue($event->hasResponse());
        $this->assertSame(400, $event->getResponse()->getStatusCode());
        $error = json_decode($event->getResponse()->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('invalid_request', $error['error']);
        $this->assertStringContainsString('client_id', $error['error_description']);
        $this->assertFalse($request->attributes->has('oauth_enhanced_pkce_applied'));
      }
      $request = Request::create('/oauth/token', 'POST', [
        'client_id' => 'shape-client',
        'grant_type' => $malformed,
      ]);
      $request->attributes->set('_route', 'oauth2_token.token');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onOauthRequest($event);
      $this->assertTrue($event->hasResponse());
      $this->assertSame(400, $event->getResponse()->getStatusCode());
      $error = json_decode($event->getResponse()->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
      $this->assertSame('invalid_request', $error['error']);
      $this->assertStringContainsString('grant_type', $error['error_description']);
    }
  }

  /**
   * Tests token validation follows credentials instead of query hints.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doTokenPkceUsesAuthenticatedClientIdentity(): void {
    $this->resetNativeAppsState();
    $native = Consumer::create([
      'label' => 'Native credential client',
      'client_id' => 'native-credential-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.native://callback'],
    ]);
    $native->save();
    $ordinary = Consumer::create([
      'label' => 'Ordinary credential client',
      'client_id' => 'ordinary-credential-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
    ]);
    $ordinary->save();
    $subscriber = $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber');
    $verifiers = [
      'low entropy' => str_repeat('a', 43),
      'high entropy' => 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
    ];
    $credentials = [
      'body' => ['native-credential-client', NULL],
      'Basic' => [NULL, 'native-credential-client'],
      'empty body before Basic' => ['', 'native-credential-client'],
      'body before Basic' => ['native-credential-client', 'ordinary-credential-client'],
    ];

    foreach ($credentials as $credential_name => [$body_client, $basic_client]) {
      foreach (['ordinary-credential-client', 'missing-client', '', ['native-credential-client']] as $query_client) {
        foreach ($verifiers as $verifier_name => $verifier) {
          $request = Request::create('/identity/exchange', Request::METHOD_POST, [
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
          ]);
          $request->attributes->set('_route', 'oauth2_token.token');
          $request->query->set('client_id', $query_client);
          if ($body_client !== NULL) {
            $request->request->set('client_id', $body_client);
          }
          if ($basic_client !== NULL) {
            $request->headers->set('Authorization', 'Basic ' . base64_encode($basic_client . ':secret'));
          }
          $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
          $subscriber->onOauthRequest($event);
          $context = $credential_name . ' / ' . json_encode($query_client) . ' / ' . $verifier_name;
          if ($verifier_name === 'low entropy') {
            $this->assertTrue($event->hasResponse(), $context);
            $this->assertSame(400, $event->getResponse()->getStatusCode(), $context);
            $error = json_decode($event->getResponse()->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('invalid_grant', $error['error'], $context);
            $this->assertStringContainsString('entropy', $error['error_description'], $context);
          }
          else {
            $this->assertFalse($event->hasResponse(), $context);
            $this->assertTrue($request->attributes->get('oauth_enhanced_pkce_applied'), $context);
          }
        }
      }
    }

    foreach ([TRUE, FALSE] as $native_query) {
      $request = Request::create('/identity/oauth/token', 'POST', [
        'client_id' => $native_query ? 'ordinary-credential-client' : 'native-credential-client',
      ]);
      $request->query->set('client_id', $native_query ? 'native-credential-client' : 'ordinary-credential-client');
      $request->attributes->set('_route', 'oauth2_token.authorize');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onOauthRequest($event);
      $this->assertSame($native_query, $event->hasResponse());
    }

    // An unrelated native query hint must not impose native policy on a web
    // client, even when a conflicting Basic username names the native client.
    $request = Request::create('/identity/exchange', Request::METHOD_POST, [
      'client_id' => 'ordinary-credential-client',
      'grant_type' => 'authorization_code',
      'code_verifier' => str_repeat('a', 43),
    ]);
    $request->attributes->set('_route', 'oauth2_token.token');
    $request->query->set('client_id', 'native-credential-client');
    $request->headers->set('Authorization', 'Basic ' . base64_encode('native-credential-client:secret'));
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    $subscriber->onOauthRequest($event);
    $this->assertFalse($event->hasResponse());
    $this->assertFalse($request->attributes->has('oauth_enhanced_pkce_applied'));
  }

  /**
   * Tests query-only authorization, plain tokens and enhanced web requirements.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doEffectivePkceAtRequestBoundaries(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Policy boundary client',
      'client_id' => 'boundary-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.boundary:/callback'],
      'native_app_override' => 'native',
      'pkce' => FALSE,
    ]);
    $client->save();
    $subscriber = $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber');
    $config = $this->config('simple_oauth_native_apps.settings');
    $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    foreach (['S256', 'plain'] as $method) {
      $config->set('native.enforce', $method)->save();
      $challenge = $method === 'plain' ? $verifier : rtrim(strtr(base64_encode(hash('sha256', $verifier, TRUE)), '+/', '-_'), '=');
      foreach ([FALSE, TRUE] as $query_pkce) {
        $request = Request::create('/oauth/authorize?client_id=boundary-client', 'POST', [
          'code_challenge' => $challenge,
          'code_challenge_method' => $method,
        ]);
        $request->attributes->set('_route', 'oauth2_token.authorize');
        if ($query_pkce) {
          $request->query->add(['code_challenge' => $challenge, 'code_challenge_method' => $method]);
        }
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onOauthRequest($event);
        $this->assertSame(!$query_pkce, $event->hasResponse(), $method);
      }
      $request = Request::create('/oauth/token', 'POST', [
        'client_id' => 'boundary-client',
        'grant_type' => 'authorization_code',
        'code_verifier' => $verifier,
      ]);
      $request->attributes->set('_route', 'oauth2_token.token');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onOauthRequest($event);
      $this->assertFalse($event->hasResponse(), $method);
      $this->assertTrue($request->attributes->get('oauth_enhanced_pkce_applied'));
    }

    $client->set('native_app_override', 'web')->set('confidential', TRUE)->save();
    $config->set('native.enhanced_pkce', 'enhanced')->set('native.enforce', 'S256')->save();
    foreach ([TRUE, FALSE] as $enabled) {
      $config->set('enforce_native_security', $enabled)->save();
      $request = Request::create('/oauth/authorize', 'GET', ['client_id' => 'boundary-client']);
      $request->attributes->set('_route', 'oauth2_token.authorize');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onOauthRequest($event);
      $this->assertSame($enabled, $event->hasResponse());
    }
  }

  /**
   * Tests enhanced PKCE for all clients enforces the method for web clients.
   *
   * The S256 requirement that requiresS256Method() reports matches the
   * validation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doEnhancedPkceMethodForWebClients(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Enhanced web client',
      'client_id' => 'enhanced-web-client',
      'confidential' => FALSE,
      'redirect' => ['https://client.example/callback'],
      'native_app_override' => 'web',
    ]);
    $client->save();
    $pkce = $this->container->get('simple_oauth_native_apps.pkce_enhancement');
    $config = $this->config('simple_oauth_native_apps.settings');
    $subscriber = $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber');
    $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    $challenges = [
      'plain' => $verifier,
      'S256' => rtrim(strtr(base64_encode(hash('sha256', $verifier, TRUE)), '+/', '-_'), '='),
    ];
    $authorize = function (string $method) use ($subscriber, $challenges): RequestEvent {
      $request = Request::create('/oauth/authorize', 'GET', [
        'client_id' => 'enhanced-web-client',
        'code_challenge' => $challenges[$method],
        'code_challenge_method' => $method,
      ]);
      $request->attributes->set('_route', 'oauth2_token.authorize');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onOauthRequest($event);
      return $event;
    };

    $config->set('native.enhanced_pkce', 'enhanced')->set('native.enforce', 'S256')->save();
    $refused = $authorize('plain');
    $this->assertTrue($refused->hasResponse());
    $this->assertSame(400, $refused->getResponse()->getStatusCode());
    $this->assertFalse($authorize('S256')->hasResponse());
    $this->assertTrue($pkce->requiresS256Method($client));

    $config->set('native.enforce', 'plain')->save();
    $this->assertTrue($authorize('S256')->hasResponse());
    $this->assertFalse($authorize('plain')->hasResponse());
    $this->assertFalse($pkce->requiresS256Method($client));

    // The auto-detect policy keeps standard validation for web clients.
    $config->set('native.enhanced_pkce', 'auto-detect')->set('native.enforce', 'S256')->save();
    $this->assertFalse($authorize('plain')->hasResponse());
    $this->assertFalse($pkce->requiresS256Method($client));
  }

  /**
   * Tests redirect restrictions at the actual authorization boundary.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConsumerRedirectAuthorizationPolicy(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Redirect policy client',
      'client_id' => 'redirect-policy-client',
      'confidential' => FALSE,
      'redirect' => ['com.example.policy:/callback'],
      'native_app_override' => 'native',
    ]);
    $client->save();
    $config = $this->config('simple_oauth_native_apps.settings');
    $config->set('allow.custom_uri_schemes', 'web')->set('allow.loopback_redirects', 'web')->save();
    $subscriber = $this->container->get('simple_oauth_native_apps.authorization_request_subscriber');
    $override = $this->config('simple_oauth_native_apps.consumer.' . $client->id());
    foreach (['', 'native', 'web'] as $permission) {
      $override->set('allow_custom_schemes_override', $permission)->set('allow_loopback_override', $permission)->save();
      $uris = [
        NULL,
        'com.example.policy:/callback',
        'http://127.0.0.1:43123/callback',
        'http://[::1]:43123/callback',
        'http://localhost:43123/callback',
        'https://example.com/callback',
      ];
      foreach ($uris as $uri) {
        $parameters = ['client_id' => 'redirect-policy-client'];
        if ($uri !== NULL) {
          $parameters['redirect_uri'] = $uri;
        }
        $request = Request::create('/oauth/authorize', 'GET', $parameters);
        $request->attributes->set('_route', 'oauth2_token.authorize');
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onAuthorizationRequest($event);
        $this->assertSame($permission !== 'native' && $uri !== 'https://example.com/callback', $event->hasResponse(), $permission . ' / ' . ($uri ?? 'omitted'));
      }
    }
    $config->set('enforce_native_security', FALSE)->save();
    $request = Request::create('/oauth/authorize', 'GET', ['client_id' => 'redirect-policy-client']);
    $request->attributes->set('_route', 'oauth2_token.authorize');
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    $subscriber->onAuthorizationRequest($event);
    $this->assertFalse($event->hasResponse());
  }

  /**
   * Tests native policies for a client that a repository serves unsaved.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: settings that the next helper resets.
   */
  protected function doPoliciesForUnsavedRepositoryClient(): void {
    $this->resetNativeAppsState();
    $consumer = Consumer::create([
      'label' => 'In code native client',
      'client_id' => 'in-code-native',
      'confidential' => FALSE,
      'pkce' => TRUE,
      'redirect' => ['com.example.plugin:/callback'],
      'native_app_override' => 'native',
    ]);
    $repository = new class($consumer) implements ClientRepositoryInterface {

      public function __construct(private readonly Consumer $consumer) {}

      /**
       * {@inheritdoc}
       */
      public function getClientEntity(string $clientIdentifier): ?LeagueClientEntityInterface {
        return match ($clientIdentifier) {
          $this->consumer->getClientId() => new ClientEntity($this->consumer),
          'oauth-failure' => throw OAuthServerException::invalidRequest('client_id', 'The client is not available.'),
          'repository-failure' => throw new \RuntimeException('Internal repository detail'),
          default => NULL,
        };
      }

      /**
       * {@inheritdoc}
       */
      public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool {
        return $clientIdentifier === $this->consumer->getClientId();
      }

    };
    $this->assertSame([], $this->container->get('entity_type.manager')->getStorage('consumer')->loadByProperties(['client_id' => 'in-code-native']));
    $authorization = new AuthorizationRequestSubscriber(
      $this->container->get('simple_oauth_native_apps.user_agent_analyzer'),
      $this->container->get('config.factory'),
      $this->container->get('module_handler'),
      $repository,
      $this->container->get('simple_oauth_native_apps.native_client_detector'),
      $this->container->get('simple_oauth_native_apps.redirect_uri_validator'),
      $this->container->get('logger.channel.simple_oauth_native_apps'),
    );
    $pkce = new PkceValidationSubscriber(
      $this->container->get('simple_oauth_native_apps.pkce_enhancement'),
      $this->container->get('simple_oauth_native_apps.native_client_detector'),
      $this->container->get('logger.factory'),
      $repository,
    );
    $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    $challenges = [
      'plain' => $verifier,
      'S256' => rtrim(strtr(base64_encode(hash('sha256', $verifier, TRUE)), '+/', '-_'), '='),
    ];
    $authorize = function (string $client_id, string $method, callable $subscriber) use ($challenges): RequestEvent {
      $request = Request::create('/oauth/authorize', 'GET', [
        'client_id' => $client_id,
        'redirect_uri' => 'com.example.plugin:/callback',
        'code_challenge' => $challenges[$method],
        'code_challenge_method' => $method,
      ]);
      $request->attributes->set('_route', 'oauth2_token.authorize');
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber($event);
      return $event;
    };

    $config = $this->config('simple_oauth_native_apps.settings');
    $config->set('allow.custom_uri_schemes', 'web')->save();
    $refused = $authorize('in-code-native', 'S256', $authorization->onAuthorizationRequest(...));
    $this->assertSame(400, $refused->getResponse()?->getStatusCode());
    $this->assertFalse($authorize('unknown-client', 'S256', $authorization->onAuthorizationRequest(...))->hasResponse());
    $config->set('allow.custom_uri_schemes', 'native')->save();
    $this->assertFalse($authorize('in-code-native', 'S256', $authorization->onAuthorizationRequest(...))->hasResponse());

    $config->set('native.enhanced_pkce', 'enhanced')->set('native.enforce', 'S256')->save();
    $refused = $authorize('in-code-native', 'plain', $pkce->onOauthRequest(...));
    $this->assertSame(400, $refused->getResponse()?->getStatusCode());
    $this->assertFalse($authorize('in-code-native', 'S256', $pkce->onOauthRequest(...))->hasResponse());

    // A repository failure gets an OAuth error response, not an HTTP 500 page.
    foreach ([$authorization->onAuthorizationRequest(...), $pkce->onOauthRequest(...)] as $subscriber) {
      $failed = $authorize('oauth-failure', 'S256', $subscriber)->getResponse();
      $this->assertSame(400, $failed?->getStatusCode());
      $this->assertSame('invalid_request', json_decode((string) $failed->getContent(), TRUE)['error']);
      $this->assertStringContainsString('no-store', (string) $failed->headers->get('Cache-Control'));
      $failed = $authorize('repository-failure', 'S256', $subscriber)->getResponse();
      $this->assertSame(500, $failed?->getStatusCode());
      $this->assertSame('server_error', json_decode((string) $failed->getContent(), TRUE)['error']);
      $this->assertStringNotContainsString('Internal repository detail', (string) $failed->getContent());
    }
  }

  /**
   * Tests webview detection in OAuth authorization flow.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doWebviewDetection(): void {
    $this->resetNativeAppsState();
    $config = $this->container->get('config.factory')->getEditable('simple_oauth_native_apps.settings');
    $config->set('webview.detection', 'block')->save();

    $user_agent_analyzer = $this->container->get('simple_oauth_native_apps.user_agent_analyzer');

    // Test various user agents in OAuth context.
    $test_cases = [
      // Webview user agents (should be detected).
    // cspell:ignore FBAN FBIOS
      'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 [FBAN/FBIOS]' => TRUE,
      'Mozilla/5.0 (Linux; Android 10; SM-G973F) Chrome/86.0.4240.198 Mobile Safari/537.36 Instagram' => TRUE,
      'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 WKWebView/1.0' => TRUE,

      'Mozilla/5.0 (Linux; Android 10; Pixel; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/120.0.0.0 Mobile Safari/537.36' => TRUE,

      // Safe browser user agents (should not be detected).
      'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Version/16.0 Mobile Safari/604.1' => FALSE,
      'Mozilla/5.0 (Linux; Android 13; SM-G991B) AppleWebKit/537.36 Chrome/108.0.0.0 Mobile Safari/537.36' => FALSE,
    ];

    foreach ($test_cases as $user_agent => $is_webview) {
      $detected = $user_agent_analyzer->isEmbeddedWebview($user_agent);
      $this->assertEquals($is_webview, $detected, "Webview detection failed for: {$user_agent}");

      if ($is_webview) {
        $webview_type = $user_agent_analyzer->getWebviewType($user_agent);
        $this->assertNotNull($webview_type);
        $this->assertSame($user_agent, $webview_type['user_agent']);
        $this->assertArrayHasKey('category', $webview_type);
      }
    }
    $facebook = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 [FBAN/FBIOS]';
    $this->assertSame('social_media', $user_agent_analyzer->getWebviewType($facebook)['category']);
  }

  /**
   * Tests consumer WebView modes, strong markers, and response cache safety.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConsumerWebviewPolicyAndWarningResponses(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'WebView policy client',
      'client_id' => 'webview-policy-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
    ]);
    $client->save();
    $config = $this->config('simple_oauth_native_apps.settings');
    $subscriber = $this->container->get('simple_oauth_native_apps.authorization_request_subscriber');
    $override = $this->config('simple_oauth_native_apps.consumer.' . $client->id());
    $user_agent = 'Mozilla/5.0 (Linux; Android 10; Pixel; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/120.0.0.0 Mobile Safari/537.36';
    foreach (['off', 'warn', 'block'] as $global) {
      $config->set('webview.detection', $global)->save();
      foreach (['', 'off', 'warn', 'block'] as $mode) {
        $override->set('webview_detection_override', $mode)->save();
        $effective = $mode === '' ? $global : $mode;
        $request = Request::create('/oauth/authorize', 'GET', ['client_id' => 'webview-policy-client']);
        $request->attributes->set('_route', 'oauth2_token.authorize');
        $request->headers->set('User-Agent', $user_agent);
        $kernel = $this->createMock(HttpKernelInterface::class);
        $event = new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onAuthorizationRequest($event);
        $this->assertSame($effective === 'block', $event->hasResponse());
        $response = new CacheableResponse();
        $response_event = new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);
        $subscriber->onResponse($response_event);
        $this->assertSame($effective === 'warn', $response->headers->has('X-OAuth-Security-Warning'));
        if ($effective === 'warn') {
          $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
          $this->assertSame(0, $response->getCacheableMetadata()->getCacheMaxAge());
          $this->assertSame('android_native', $response->headers->get('X-OAuth-Webview-Type'));
        }
      }
    }
    $config->set('webview.whitelist', ['Pixel'])->save();
    $request = Request::create('/oauth/authorize', 'GET', ['client_id' => 'webview-policy-client']);
    $request->attributes->set('_route', 'oauth2_token.authorize');
    $request->headers->set('User-Agent', $user_agent);
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    $subscriber->onAuthorizationRequest($event);
    $this->assertFalse($event->hasResponse());
    $analyzer = $this->container->get('simple_oauth_native_apps.user_agent_analyzer');
    $safe = str_replace('; wv', '', $user_agent);
    $this->assertFalse($analyzer->isEmbeddedWebview($safe));
    $config->set('webview.patterns', ['Pixel'])->save();
    $this->assertTrue($analyzer->isEmbeddedWebview($safe));
    $this->assertSame('custom', $analyzer->getWebviewType($safe)['category']);
    $plain_request = Request::create('/oauth/authorize');
    $plain_response = new Response();
    $subscriber->onResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $plain_request, HttpKernelInterface::MAIN_REQUEST, $plain_response));
    $this->assertFalse($plain_response->headers->has('X-OAuth-Security-Warning'));
  }

  /**
   * Tests the master switch controls every WebView enforcement mode.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doWebviewPoliciesRespectMasterSwitch(): void {
    $this->resetNativeAppsState();
    $client = Consumer::create([
      'label' => 'Master policy client',
      'client_id' => 'master-policy-client',
      'native_app_override' => 'native',
    ]);
    $client->save();
    $config = $this->config('simple_oauth_native_apps.settings');
    $analyzer = $this->container->get('simple_oauth_native_apps.user_agent_analyzer');
    $subscriber = $this->container->get('simple_oauth_native_apps.authorization_request_subscriber');
    foreach ([TRUE, FALSE] as $enabled) {
      foreach (['block', 'warn', 'off'] as $policy) {
        $config->set('enforce_native_security', $enabled)->set('webview.detection', $policy)->save();
        $request = Request::create('/oauth/authorize', Request::METHOD_GET, ['response_type' => 'code']);
        $request->attributes->set('_route', 'oauth2_token.authorize');
        $request->headers->set('User-Agent', 'ExampleApp WKWebView/1.0');
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $subscriber->onAuthorizationRequest($event);
        $this->assertSame($enabled ? $policy : 'off', $analyzer->getDetectionMode());
        $this->assertSame($enabled && $policy !== 'off', $analyzer->isDetectionEnabled());
        $this->assertSame($enabled && $policy === 'block', $event->hasResponse());
        $this->assertSame($enabled && $policy === 'warn', $request->attributes->has('oauth_webview_warning'));
        $pkce_request = Request::create('/oauth/authorize', 'GET', ['client_id' => 'master-policy-client']);
        $pkce_request->attributes->set('_route', 'oauth2_token.authorize');
        $pkce_event = new RequestEvent($this->createMock(HttpKernelInterface::class), $pkce_request, HttpKernelInterface::MAIN_REQUEST);
        $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber')->onOauthRequest($pkce_event);
        $this->assertSame($enabled, $pkce_event->hasResponse());
        $metadata = $this->container->get('simple_oauth_native_apps.metadata_provider')->getMetadata();
        $this->assertSame($enabled, $metadata['pkce_required']);
        $this->assertSame($enabled && $policy !== 'off', $metadata['webview_detection_supported']);
        $this->assertSame($enabled ? $policy : 'off', $metadata['webview_detection_policy']);

      }
    }
  }

  /**
   * Tests WebView blocking follows the matched route rather than query hints.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doWebviewBlockingUsesMatchedAuthorizationRoute(): void {
    $this->resetNativeAppsState();
    $config = $this->config('simple_oauth_native_apps.settings');
    $subscriber = $this->container->get('simple_oauth_native_apps.authorization_request_subscriber');
    $route_provider = $this->container->get('router.route_provider');
    $router = $this->container->get('router.no_access_checks');
    $routes = [
      'oauth2_token.authorize',
      'user.login',
      'oauth2_token.user_debug',
    ];
    $parameters = [
      'client_id' => 'webview-context-client',
      'redirect_uri' => 'https://example.com/callback',
      'scope' => 'profile',
      'response_type' => 'code',
    ];

    foreach ([TRUE, FALSE] as $enabled) {
      $config->set('enforce_native_security', $enabled)
        ->set('webview.detection', 'block')
        ->save();
      foreach ($routes as $route_name) {
        $route = $route_provider->getRouteByName($route_name);
        foreach ($parameters as $parameter => $value) {
          $request = Request::create($route->getPath(), 'GET', [$parameter => $value]);
          $router->getContext()->fromRequest($request);
          $request->attributes->add($router->matchRequest($request));
          $request->headers->set('User-Agent', 'ExampleApp WKWebView/1.0');
          $this->assertSame($route_name, $request->attributes->get('_route'));
          $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
          $subscriber->onAuthorizationRequest($event);
          $context = "$route_name / $parameter / " . ($enabled ? 'enabled' : 'disabled');
          $this->assertSame($enabled && $route_name === 'oauth2_token.authorize', $event->hasResponse(), $context);
          $this->assertFalse($request->attributes->has('oauth_webview_warning'), $context);
          if ($event->hasResponse()) {
            $response = $event->getResponse();
            $this->assertSame(400, $response->getStatusCode(), $context);
            $error = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('embedded_webview_blocked', $error['error'], $context);
          }
        }
      }
    }
  }

  /**
   * Tests custom detection and whitelist regexes through the real subscribers.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doConfiguredWebviewRegexes(): void {
    $this->resetNativeAppsState();
    $config = $this->config('simple_oauth_native_apps.settings');
    $config->set('enforce_native_security', TRUE)
      ->set('webview.detection', 'block')
      ->set('webview.patterns', ['^ExampleView/[0-9]+\.[0-9]+$', 'LiteralNativeView', '['])
      ->set('webview.whitelist', ['^ExampleView/2\..*$', '['])
      ->save();
    $analyzer = $this->container->get('simple_oauth_native_apps.user_agent_analyzer');
    $subscriber = $this->container->get('simple_oauth_native_apps.authorization_request_subscriber');
    foreach ([
      'ExampleView/1.2' => [TRUE, TRUE],
      'ExampleView/2.7' => [TRUE, FALSE],
      'LiteralNativeView' => [TRUE, TRUE],
      'OtherBrowser/1.2' => [FALSE, FALSE],
    ] as $user_agent => [$detected, $blocked]) {
      $this->assertSame($detected, $analyzer->isEmbeddedWebview($user_agent), $user_agent);
      $this->assertSame($detected, $analyzer->getWebviewType($user_agent) !== NULL, $user_agent);
      $request = Request::create('/oauth/authorize', Request::METHOD_GET, ['response_type' => 'code']);
      $request->attributes->set('_route', 'oauth2_token.authorize');
      $request->headers->set('User-Agent', $user_agent);
      $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
      $subscriber->onAuthorizationRequest($event);
      $this->assertSame($blocked, $event->hasResponse(), $user_agent);
    }
    $validator = $this->container->get('simple_oauth_native_apps.configuration_validator');
    $this->assertEmpty($validator->validateRegexPatterns(['^ExampleView/[0-9]+\.[0-9]+$', 'LiteralNativeView']));
    $this->assertCount(1, $validator->validateRegexPatterns(['[']));
  }

  /**
   * Tests the native plugin constructs a server retaining public-client PKCE.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers and settings that the next helper resets, a hash_salt
   *   setting, and a simple_oauth private_key path to a deleted file.
   */
  protected function doNativeGrantServerRequiresPublicChallenge(): void {
    $this->resetNativeAppsState();
    $consumer = Consumer::create([
      'label' => 'Native grant client',
      'client_id' => 'native-grant-client',
      'confidential' => FALSE,
      'status' => TRUE,
      'redirect' => ['com.example.grant://callback'],
      'grant_types' => ['native_app_authorization_code'],
      'access_token_expiration' => 300,
    ]);
    $consumer->save();
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    $this->assertNotFalse($key);
    $this->assertTrue(openssl_pkey_export($key, $private_key));
    $key_file = tempnam(sys_get_temp_dir(), 'oauth-native-key-');
    $this->assertNotFalse($key_file);
    try {
      file_put_contents($key_file, $private_key);
      $this->config('simple_oauth.settings')->set('private_key', $key_file)->save();
      $this->setSetting('hash_salt', str_repeat('native-test-salt', 4));
      $factory = $this->container->get('simple_oauth.server.authorization_server.factory');
      $server = $factory->get($consumer);
      $query = [
        'response_type' => 'code',
        'client_id' => 'native-grant-client',
        'redirect_uri' => 'com.example.grant://callback',
      ];
      $request = (new ServerRequest('GET', 'https://example.com/oauth/authorize'))->withQueryParams($query);
      try {
        $server->validateAuthorizationRequest($request);
        $this->fail('A public native client must supply a code challenge.');
      }
      catch (OAuthServerException $exception) {
        $this->assertSame('invalid_request', $exception->getErrorType());
        $this->assertStringContainsString('public clients', $exception->getHint());
      }
      foreach (['native_app_authorization_code', 'authorization_code'] as $grant) {
        $consumer->set('grant_types', [$grant])->set('pkce', FALSE)->save();
        $server = $factory->get($consumer);
        unset($query['code_challenge'], $query['code_challenge_method']);
        $body_only = $request->withQueryParams($query)->withParsedBody([
          'code_challenge' => 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
          'code_challenge_method' => 'S256',
        ]);
        if ($grant === 'authorization_code') {
          $this->assertNull($server->validateAuthorizationRequest($body_only)->getCodeChallenge());
        }
        else {
          try {
            $server->validateAuthorizationRequest($body_only);
            $this->fail('The native grant must require a query challenge.');
          }
          catch (OAuthServerException $exception) {
            $this->assertSame('invalid_request', $exception->getErrorType());
          }
        }
        $query['code_challenge'] = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
        foreach ([NULL, 'S256'] as $method) {
          $query = array_diff_key($query, ['code_challenge_method' => TRUE]);
          if ($method !== NULL) {
            $query['code_challenge_method'] = $method;
          }
          $authorization = $server->validateAuthorizationRequest($request->withQueryParams($query));
          $this->assertSame('native-grant-client', $authorization->getClient()->getIdentifier());
          $this->assertSame($query['code_challenge'], $authorization->getCodeChallenge());
          $this->assertSame($method ?? 'plain', $authorization->getCodeChallengeMethod());
          // Complete a real League exchange using the code's stored method.
          $user = $this->createMock(UserEntityInterface::class);
          $user->method('getIdentifier')->willReturn('1');
          $authorization->setUser($user);
          $authorization->setAuthorizationApproved(TRUE);
          $approved = $server->completeAuthorizationRequest($authorization, new PsrResponse());
          parse_str(parse_url($approved->getHeaderLine('Location'), PHP_URL_QUERY), $redirect_query);
          $token_parameters = [
            'grant_type' => 'authorization_code',
            'client_id' => 'native-grant-client',
            'redirect_uri' => $query['redirect_uri'],
            'code' => $redirect_query['code'],
            'code_verifier' => $query['code_challenge'],
          ];
          if ($method === 'S256') {
            // The chosen challenge has no known preimage: prove League still
            // rejects a valid-format verifier that does not match the code.
            try {
              $server->respondToAccessTokenRequest((new ServerRequest('POST', 'https://example.com/oauth/token'))->withParsedBody($token_parameters), new PsrResponse());
              $this->fail('League must reject an unmatched verifier.');
            }
            catch (OAuthServerException $exception) {
              $this->assertSame('invalid_grant', $exception->getErrorType());
            }
          }
          else {
            $this->config('simple_oauth_native_apps.settings')->set('native.enforce', 'plain')->save();
            $token_request = Request::create('/oauth/token', 'POST', $token_parameters);
            $token_request->attributes->set('_route', 'oauth2_token.token');
            $token_event = new RequestEvent($this->createMock(HttpKernelInterface::class), $token_request, HttpKernelInterface::MAIN_REQUEST);
            $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber')->onOauthRequest($token_event);
            $this->assertFalse($token_event->hasResponse());
            $token_response = $server->respondToAccessTokenRequest((new ServerRequest('POST', 'https://example.com/oauth/token'))->withParsedBody($token_parameters), new PsrResponse());
            $this->assertSame(200, $token_response->getStatusCode());
            $token = json_decode((string) $token_response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
            $this->assertArrayHasKey('access_token', $token);
            $this->config('simple_oauth_native_apps.settings')->set('native.enforce', 'S256')->save();
          }

        }
      }
      // Native policy supplements registered matching, including RFC 8252's
      // literal-loopback port exception and private single-slash syntax.
      $consumer->set('redirect', [
        'com.example.grant:/callback',
        'http://127.0.0.1:10000/callback',
        'http://[::1]:10000/callback',
        'https://example.com/callback',
      ])->save();
      $server = $factory->get($consumer);
      $matching_cases = [
        'com.example.grant:/callback' => TRUE,
        'com.example.grant:/different' => FALSE,
        'http://127.0.0.1:43123/callback' => TRUE,
        'http://[::1]:43123/callback' => TRUE,
        'http://127.0.0.1:43123/different' => FALSE,
        'https://example.com/callback' => TRUE,
        'https://example.com/callback/extra' => FALSE,
      ];
      foreach ($matching_cases as $uri => $matches) {
        $query['redirect_uri'] = $uri;
        $boundary_request = Request::create('/oauth/authorize', 'GET', $query);
        $boundary_request->attributes->set('_route', 'oauth2_token.authorize');
        $boundary_event = new RequestEvent($this->createMock(HttpKernelInterface::class), $boundary_request, HttpKernelInterface::MAIN_REQUEST);
        $this->container->get('simple_oauth_native_apps.pkce_validation_subscriber')->onOauthRequest($boundary_event);
        $this->container->get('simple_oauth_native_apps.authorization_request_subscriber')->onAuthorizationRequest($boundary_event);
        $this->assertFalse($boundary_event->hasResponse(), $uri);
        try {
          $server->validateAuthorizationRequest($request->withQueryParams($query));
          $this->assertTrue($matches, $uri);
        }
        catch (OAuthServerException $exception) {
          $this->assertFalse($matches, $uri);
          $this->assertSame('invalid_client', $exception->getErrorType());
        }
      }
      $this->config('simple_oauth_native_apps.settings')->set('enforce_native_security', FALSE)->save();
      $consumer->set('grant_types', ['native_app_authorization_code'])->save();
      // The factory must still build a server, without an exception.
      $factory->get($consumer);

    }
    finally {
      unlink($key_file);
    }
  }

  /**
   * Tests ambiguous policy ownership becomes an entity validation violation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyConflictIsEntityViolation(): void {
    $this->resetNativeAppsState();
    [$owner, , , $data] = $this->createBoundPolicyCollision();
    $this->config('simple_oauth_native_apps.consumer.999')->setData($data)->save();
    $owner->set('redirect', ['https://example.org/callback']);
    $violations = $owner->get('redirect')->validate();
    $this->assertCount(1, $violations);
    $this->assertSame('Native policy ownership requires reconciliation before this redirect URI can be validated.', (string) $violations[0]->getMessage());
  }

  /**
   * Tests all four controls follow the UUID, never a foreign numeric slot.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doBoundPolicyFollowsUuid(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $this->assertSame([
      'enabled' => TRUE,
      'enhanced_pkce' => FALSE,
      'custom_schemes' => FALSE,
      'loopback' => FALSE,
      'webview' => 'off',
    ], $detector->getEffectivePolicy($owner));
    $this->assertSame([
      'enabled' => TRUE,
      'enhanced_pkce' => TRUE,
      'custom_schemes' => TRUE,
      'loopback' => TRUE,
      'webview' => 'block',
    ], $detector->getEffectivePolicy($unrelated));
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    foreach ([$owner, $unrelated] as $consumer) {
      $state = $this->policyFormState($consumer, []);
      $form = [];
      $handler->alterForm($form, $state, 'consumer_edit_form');
      foreach (array_diff_key($data, ['consumer_uuid' => TRUE]) as $key => $value) {
        $this->assertSame($consumer === $owner ? $value : '', $form['native_apps'][$key]['#default_value']);
      }
      $this->assertArrayNotHasKey('confirm_policy_owner', $form['native_apps']);
    }
    $this->assertSame($data, $this->config($name)->get());
  }

  /**
   * Tests unrelated deletion preserves policy and owner deletion follows UUID.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doBoundForeignDeletionAndOwnerCleanup(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $unrelated->delete();
    $this->assertSame($data, $this->config($name)->get());
    $owner->delete();
    $this->assertTrue($this->container->get('config.factory')->get($name)->isNew());
  }

  /**
   * Tests orphan records never transfer to a recreated numeric consumer.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doBoundOrphanAndRecreatedConsumers(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $id = $owner->id();
    $owner->delete();
    // Model an orphan arriving outside the supported config import boundary.
    $name = 'simple_oauth_native_apps.consumer.' . $id;
    $this->config($name)->setData($data)->save();
    $replacement = Consumer::create([
      'id' => $id,
      'uuid' => 'ecb78c78-8b91-45e0-98d0-0d79168ff167',
      'label' => 'Recreated numeric client',
      'client_id' => 'replacement-client',
    ]);
    $replacement->save();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $this->assertTrue($detector->requiresEnhancedPkce($replacement));
    $replacement->delete();
    $this->assertSame($data, $this->config($name)->get());
    $restored = Consumer::create([
      'uuid' => $data['consumer_uuid'],
      'label' => 'Restored UUID client',
      'client_id' => 'restored-client',
    ]);
    $restored->save();
    $this->assertNotSame($id, $restored->id());
    $this->assertFalse($detector->requiresEnhancedPkce($restored));
    $this->assertTrue($detector->requiresEnhancedPkce($unrelated));
  }

  /**
   * Tests bound explicit-empty values and submitted whole-record precedence.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doBoundExplicitEmptyPolicyPrecedence(): void {
    $this->resetNativeAppsState();
    [$owner, , $name, $data] = $this->createBoundPolicyCollision();
    $owner->set('native_app_enhanced_pkce', 'native')->save();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
    foreach (array_diff(array_keys($data), ['consumer_uuid']) as $key) {
      $data[$key] = '';
    }
    $this->config($name)->setData($data)->save();
    $expected = [
      'enabled' => TRUE,
      'enhanced_pkce' => TRUE,
      'custom_schemes' => TRUE,
      'loopback' => TRUE,
      'webview' => 'block',
    ];
    $this->assertSame($expected, $detector->getEffectivePolicy($owner));
    $data['enhanced_pkce_override'] = 'not-enhanced';
    $data['webview_detection_override'] = 'off';
    $data['allow_custom_schemes_override'] = 'web';
    $this->config($name)->setData($data)->save();
    $detector->setSubmittedOverrides($owner, ['enhanced_pkce_override' => '']);
    $this->assertSame($expected, $detector->getEffectivePolicy($owner));
    $this->assertSame($data, $this->config($name)->get());
  }

  /**
   * Tests duplicates and competing legacy records require reconciliation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyConflictsNeverSelectOrMerge(): void {
    $this->resetNativeAppsState();
    [$owner, , $name, $data] = $this->createBoundPolicyCollision();
    $other_name = 'simple_oauth_native_apps.consumer.' . $owner->id();
    $resolver = $this->container->get('simple_oauth_native_apps.consumer_policy_resolver');
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    foreach ([$data, ['enhanced_pkce_override' => 'enhanced']] as $competing) {
      $this->config($other_name)->setData($competing)->save();
      try {
        $detector->getEffectivePolicy($owner);
        $this->fail('Ambiguous policy must not resolve.');
      }
      catch (\UnexpectedValueException $exception) {
        $this->assertStringContainsString('reconciliation', $exception->getMessage());
      }
      $state = $this->policyFormState($owner, ['enhanced_pkce_override' => 'not-enhanced', 'confirm_policy_owner' => 1]);
      $handler->validateConsumerNativeAppsSettings([], $state);
      $this->assertTrue($state->hasAnyErrors());
      $state->clearErrors();
      foreach (['save', 'delete'] as $operation) {
        try {
          $operation === 'save' ? $resolver->save($owner, ['enhanced_pkce_override' => 'not-enhanced']) : $resolver->delete($owner);
          $this->fail('Ambiguous records must not be written or deleted.');
        }
        catch (\UnexpectedValueException) {
          $this->assertSame($data, $this->config($name)->get());
          $this->assertSame($competing, $this->config($other_name)->get());
        }
      }
    }
  }

  /**
   * Tests foreign slots fail before entity save, including forged confirmation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doCollisionFormRefusesForeignOwner(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $state = $this->policyFormState($unrelated, [
      'enhanced_pkce_override' => 'not-enhanced',
      'confirm_policy_owner' => 1,
    ]);
    $handler->validateConsumerNativeAppsSettings([], $state);
    $this->assertTrue($state->hasAnyErrors());
    $state->clearErrors();
    $label = $unrelated->label();
    $unrelated->set('label', 'Must not be saved');
    $form = [
      'actions' => [
        'submit' => [
          '#submit' => [
            static function () use ($unrelated): void {
              $unrelated->save();
            },
          ],
        ],
      ],
    ];
    $handler->alterForm($form, $state, 'consumer_edit_form');
    try {
      foreach ($form['actions']['submit']['#submit'] as $callback) {
        $callback($form, $state);
      }
      $this->fail('Foreign ownership must stop callbacks before entity save.');
    }
    catch (\UnexpectedValueException) {
      $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
      $storage->resetCache([$unrelated->id()]);
      $this->assertSame($label, $storage->load($unrelated->id())->label());
      $this->assertSame($owner->uuid(), $storage->load($owner->id())->uuid());
      $this->assertSame($data, $this->config($name)->get());
    }
    try {
      $handler->submitConsumerNativeAppsSettings([], $state);
      $this->fail('Direct persistence must recheck foreign ownership.');
    }
    catch (\UnexpectedValueException) {
      $this->assertSame($data, $this->config($name)->get());
    }
  }

  /**
   * Tests explicit binding validation rejects malformed or foreign identity.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyFormRejectsInvalidBinding(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    foreach ([$unrelated->uuid(), 'invalid', '', NULL, []] as $binding) {
      $state = $this->policyFormState($owner, [
        'enhanced_pkce_override' => 'enhanced',
        'consumer_uuid' => $binding,
      ]);
      $handler->validateConsumerNativeAppsSettings([], $state);
      $this->assertTrue($state->hasAnyErrors());
      $state->clearErrors();
      try {
        $handler->submitConsumerNativeAppsSettings([], $state);
        $this->fail('An invalid or foreign explicit binding must not persist.');
      }
      catch (\UnexpectedValueException) {
        $this->assertSame($data, $this->config($name)->get());
      }
    }
  }

  /**
   * Tests an assigned-ID collision rolls back the new consumer and policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first. The
   *   owner that createBoundPolicyCollision() saves must be the last consumer
   *   insert, so the next insert gets the next numeric ID.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doCollisionOnAssignedIdRollsBackConsumer(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, , $data] = $this->createBoundPolicyCollision();
    // This fixture controls its next numeric ID. Production never predicts IDs.
    $next_id = (int) $owner->id() + 1;
    $name = 'simple_oauth_native_apps.consumer.' . $next_id;
    $this->config($name)->setData($data)->save();
    $consumer = Consumer::create(['label' => 'Late collision', 'client_id' => 'late-collision']);
    $uuid = $consumer->uuid();
    $state = $this->policyFormState($consumer, ['enhanced_pkce_override' => 'not-enhanced']);
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $form = [
      'actions' => [
        'submit' => [
          '#submit' => [
            static function () use ($consumer): void {
              $consumer->save();
            },
          ],
        ],
      ],
    ];
    $handler->alterForm($form, $state, 'consumer_add_form');
    $handler->validateConsumerNativeAppsSettings($form, $state);
    $this->assertFalse($state->hasAnyErrors());
    try {
      foreach ($form['actions']['submit']['#submit'] as $callback) {
        $callback($form, $state);
      }
      $this->fail('Late numeric collision must not leave a new consumer saved.');
    }
    catch (\UnexpectedValueException) {
      $this->assertSame($next_id, (int) $consumer->id());
      $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
      $this->assertSame([], $storage->loadByProperties(['uuid' => $uuid]));
      $this->assertNull($storage->load($next_id));
      $this->assertSame($owner->uuid(), $storage->load($owner->id())->uuid());
      $this->assertSame($unrelated->uuid(), $storage->load($unrelated->id())->uuid());
      $this->assertSame($data, $this->config($name)->get());
    }
  }

  /**
   * Tests new policies bind, keep imported names and clear only owned records.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyFormBindingAndStableWrites(): void {
    $this->resetNativeAppsState();
    $consumer = Consumer::create(['label' => 'New policy', 'client_id' => 'new-policy']);
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $state = $this->policyFormState($consumer, ['enhanced_pkce_override' => 'enhanced']);
    $form = [
      'actions' => [
        'submit' => [
          '#submit' => [
            static function () use ($consumer): void {
              $consumer->save();
            },
          ],
        ],
      ],
    ];
    $handler->alterForm($form, $state, 'consumer_add_form');
    $handler->validateConsumerNativeAppsSettings($form, $state);
    $this->assertFalse($state->hasAnyErrors());
    foreach ($form['actions']['submit']['#submit'] as $callback) {
      $callback($form, $state);
    }
    $this->assertSame($consumer->uuid(), $this->container->get('entity_type.manager')->getStorage('consumer')->load($consumer->id())->uuid());
    $name = 'simple_oauth_native_apps.consumer.' . $consumer->id();
    $this->assertSame($consumer->uuid(), $this->config($name)->get('consumer_uuid'));
    $this->config($name)->delete();
    [$owner, , $imported_name] = $this->createBoundPolicyCollision();
    $state = $this->policyFormState($owner, ['enhanced_pkce_override' => 'enhanced']);
    $handler->submitConsumerNativeAppsSettings([], $state);
    $this->assertSame($owner->uuid(), $this->config($imported_name)->get('consumer_uuid'));
    $this->assertSame('enhanced', $this->config($imported_name)->get('enhanced_pkce_override'));
    $this->assertTrue($this->container->get('config.factory')->get('simple_oauth_native_apps.consumer.' . $owner->id())->isNew());
    $state->setValue('native_apps', ['enhanced_pkce_override' => '']);
    $handler->submitConsumerNativeAppsSettings([], $state);
    $this->assertTrue($this->container->get('config.factory')->get($imported_name)->isNew());
  }

  /**
   * Tests legacy reads and saves never bind without explicit operator choice.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doLegacyOwnershipConfirmationPreservesValues(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    unset($data['consumer_uuid']);
    $data['allow_loopback_override'] = '';
    $data['client_detection'] = [];
    $this->config($name)->setData($data)->save();
    $data = $this->config($name)->get();
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $this->assertFalse($detector->requiresEnhancedPkce($unrelated));
    $this->assertTrue($detector->requiresEnhancedPkce($owner));
    $unrelated->save();
    $state = $this->policyFormState($unrelated, $data);
    $form = [];
    $handler->alterForm($form, $state, 'consumer_edit_form');
    $this->assertFalse($form['native_apps']['confirm_policy_owner']['#default_value']);
    $this->assertStringContainsString('historical owner', (string) $form['native_apps']['confirm_policy_owner']['#description']);
    $handler->validateConsumerNativeAppsSettings($form, $state);
    $this->assertFalse($state->hasAnyErrors());
    $handler->submitConsumerNativeAppsSettings($form, $state);
    $this->assertSame($data, $this->config($name)->get());
    $state->setValue(['native_apps', 'confirm_policy_owner'], 1);
    $handler->submitConsumerNativeAppsSettings($form, $state);
    $bound = $this->config($name)->get();
    $this->assertSame($unrelated->uuid(), $bound['consumer_uuid']);
    unset($bound['consumer_uuid']);
    $this->assertSame($data, $bound);
    $this->assertTrue($detector->getEffectivePolicy($unrelated)['loopback']);
  }

  /**
   * Tests fresh decisions after config saves, deletes and consumer updates.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyMutationFreshnessAndStaleWriteGuard(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
    $this->config($name)->set('consumer_uuid', $unrelated->uuid())->set('enhanced_pkce_override', 'enhanced')->save();
    $this->assertTrue($detector->requiresEnhancedPkce($owner));
    $this->assertTrue($detector->requiresEnhancedPkce($unrelated));
    $this->config($name)->set('enhanced_pkce_override', 'not-enhanced')->save();
    $this->assertFalse($detector->requiresEnhancedPkce($unrelated));
    $this->config($name)->delete();
    $this->assertTrue($detector->requiresEnhancedPkce($unrelated));
    $state = $this->policyFormState($unrelated, ['enhanced_pkce_override' => 'enhanced']);
    $handler->validateConsumerNativeAppsSettings([], $state);
    $this->assertFalse($state->hasAnyErrors());
    $this->config($name)->setData($data)->save();
    try {
      $handler->submitConsumerNativeAppsSettings([], $state);
      $this->fail('A destination taken after validation must not be overwritten.');
    }
    catch (\UnexpectedValueException) {
      $this->assertSame($data, $this->config($name)->get());
    }
    $owner->set('native_app_enhanced_pkce', 'native')->save();
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
    $this->config($name)->delete();
    $this->assertTrue($detector->requiresEnhancedPkce($owner));
    $built = clone $owner;
    $detector->setSubmittedOverrides($built, ['enhanced_pkce_override' => 'not-enhanced']);
    $this->assertFalse($detector->requiresEnhancedPkce($built));
    $built->save();
    $this->assertTrue($detector->requiresEnhancedPkce($built));
    $new = Consumer::create(['label' => 'New pending policy', 'client_id' => 'new-pending-policy']);
    $detector->setSubmittedOverrides($new, ['enhanced_pkce_override' => 'not-enhanced']);
    $this->assertFalse($detector->requiresEnhancedPkce($new));
    $new->save();
    $this->assertTrue($detector->requiresEnhancedPkce($new));
  }

  /**
   * Tests original constructors, programmatic saves and service serialization.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doOriginalPolicyConstructorsAndSerialization(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name] = $this->createBoundPolicyCollision();
    $factory = $this->container->get('config.factory');
    $detector = new NativeClientDetector($factory, $this->container->get('logger.factory'));
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
    $handler = new ConsumerNativeAppsFormAlter($factory, $this->container->get('entity_type.manager'), $this->container->get('simple_oauth_native_apps.configuration_validator'), $detector);
    $this->config($name)->delete();
    $state = $this->policyFormState($unrelated, ['enhanced_pkce_override' => 'enhanced']);
    $manual_form = [];
    $handler->alterForm($manual_form, $state, 'consumer_edit_form');
    $handler->submitConsumerNativeAppsSettings($manual_form, $state);
    $this->assertSame(['enhanced_pkce_override' => 'enhanced'], $this->config($name)->get());
    $handler->submitConsumerNativeAppsSettings([], $state);
    $this->assertSame(['enhanced_pkce_override' => 'enhanced'], $this->config($name)->get());
    $state->setValue(['native_apps', 'consumer_uuid'], $unrelated->uuid());
    $handler->submitConsumerNativeAppsSettings([], $state);
    $this->assertSame($unrelated->uuid(), $this->config($name)->get('consumer_uuid'));
    /** @var \Drupal\simple_oauth_native_apps\Form\ConsumerNativeAppsFormAlter $service */
    $service = unserialize(serialize($this->container->get('simple_oauth_native_apps.consumer_form_alter')), ['allowed_classes' => [ConsumerNativeAppsFormAlter::class]]);
    $form = [];
    $service->alterForm($form, $state, 'consumer_edit_form');
    $this->assertSame('enhanced', $form['native_apps']['enhanced_pkce_override']['#default_value']);
    $this->assertSame($unrelated->uuid(), $this->config($name)->get('consumer_uuid'));
  }

  /**
   * Tests one lookup supplies the entire effective policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyLookupCost(): void {
    $this->resetNativeAppsState();
    [$owner] = $this->createBoundPolicyCollision();
    $real_factory = $this->container->get('config.factory');
    $factory = $this->createMock(ConfigFactoryInterface::class);
    $factory->expects($this->once())->method('listAll')->willReturnCallback($real_factory->listAll(...));
    $factory->expects($this->once())->method('loadMultiple')->willReturnCallback($real_factory->loadMultiple(...));
    $factory->method('get')->willReturnCallback($real_factory->get(...));
    $detector = new NativeClientDetector($factory, $this->container->get('logger.factory'), new ConsumerPolicyResolver($factory));
    $this->assertFalse($detector->getEffectivePolicy($owner)['enhanced_pkce']);
  }

  /**
   * Tests Drupal UUID schema validation while binding remains optional.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyUuidSchemaValidation(): void {
    $this->resetNativeAppsState();
    [, , $name, $data] = $this->createBoundPolicyCollision();
    $manager = $this->container->get('config.typed');
    $typed = $manager->createFromNameAndData($name, $data);
    $this->assertCount(0, $typed->validate());
    foreach (['', 'invalid', NULL] as $invalid) {
      $data['consumer_uuid'] = $invalid;
      $this->assertGreaterThan(0, count($manager->createFromNameAndData($name, $data)->validate()));
    }
    unset($data['consumer_uuid']);
    $this->assertCount(0, $manager->createFromNameAndData($name, $data)->validate());
  }

  /**
   * Tests bounded candidate loads across resolvers and live config mutations.
   *
   * Needs: nothing; it resets consumers, policy records and settings first. The
   *   load counts expect no other policy records.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doIndexedPolicyLookupWorkAndFreshness(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    for ($index = 1000; $index < 1050; $index++) {
      $this->config(ConsumerPolicyResolver::PREFIX . $index)->setData([
        'consumer_uuid' => \Drupal::service('uuid')->generate(),
        'enhanced_pkce_override' => 'enhanced',
      ])->save();
    }
    $real_factory = $this->container->get('config.factory');
    $factory = $this->createMock(ConfigFactoryInterface::class);
    $lists = new \ArrayObject();
    $loads = [];
    $factory->method('listAll')->willReturnCallback(static function (string $prefix) use ($real_factory, $lists): array {
      $lists->append($prefix);
      return $real_factory->listAll($prefix);
    });
    $factory->method('loadMultiple')->willReturnCallback(static function (array $names) use ($real_factory, &$loads): array {
      $loads[] = count($names);
      return $real_factory->loadMultiple($names);
    });
    $factory->method('get')->willReturnCallback($real_factory->get(...));
    $cache = $this->container->get('cache.default');
    $resolver = new ConsumerPolicyResolver($factory, $cache, $this->container->get('cache_tags.invalidator.checksum'));
    $this->assertSame($name, $resolver->resolve($owner)['name']);
    $this->assertCount(1, $lists);
    $this->assertSame(51, $loads[0]);
    for ($iteration = 0; $iteration < 5; $iteration++) {
      // A fresh service also reuses the derived index.
      $fresh = new ConsumerPolicyResolver($factory, $cache, $this->container->get('cache_tags.invalidator.checksum'));
      $this->assertSame($data, $fresh->getPolicy($owner));
      $this->assertSame(2, $loads[array_key_last($loads)]);
      $this->assertSame([], $fresh->getPolicy($unrelated));
      $this->assertSame(1, $loads[array_key_last($loads)]);
    }
    $this->assertCount(1, $lists);
    $this->config($name)->set('consumer_uuid', $unrelated->uuid())->save();
    $this->assertNull($resolver->resolve($owner)['name']);
    $this->assertSame($name, $resolver->resolve($unrelated)['name']);
    $this->assertCount(2, $lists);
    $this->config($name)->delete();
    $this->assertNull($resolver->resolve($unrelated)['name']);
    $this->assertCount(3, $lists);
    $this->config($name)->setData($data)->save();
    $this->assertSame($name, $resolver->resolve($owner)['name']);
    $this->assertCount(4, $lists);
    $snapshot = [ConsumerPolicyResolver::PREFIX . '9000' => $data];
    $this->assertSame(array_key_first($snapshot), $resolver->resolve($owner, $snapshot)['name']);
    $this->assertCount(4, $lists);
    $this->config(ConsumerPolicyResolver::PREFIX . $owner->id())->set('consumer_uuid', 'broken')->save();
    try {
      $resolver->resolve($owner);
      $this->fail('Malformed local slots must reject even with a UUID match.');
    }
    catch (\UnexpectedValueException $exception) {
      $this->assertStringContainsString('malformed', $exception->getMessage());
    }
    $this->config(ConsumerPolicyResolver::PREFIX . $owner->id())->delete();
    $invalid_name = ConsumerPolicyResolver::PREFIX . 'invalid';
    $this->config($invalid_name)->setData($data)->save();
    try {
      $resolver->resolve($owner);
      $this->fail('A policy name without a numeric ID must reject.');
    }
    catch (\UnexpectedValueException $exception) {
      $this->assertStringContainsString('numeric', $exception->getMessage());
    }
  }

  /**
   * Tests a write during index construction cannot publish a valid stale index.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doPolicyIndexConcurrentInvalidation(): void {
    $this->resetNativeAppsState();
    [$owner, , $name, $data] = $this->createBoundPolicyCollision();
    $real_factory = $this->container->get('config.factory');
    $factory = $this->createMock(ConfigFactoryInterface::class);
    $factory->method('listAll')->willReturnCallback($real_factory->listAll(...));
    $first_load = TRUE;
    $factory->method('loadMultiple')->willReturnCallback(function (array $names) use ($real_factory, $data, &$first_load): array {
      $loaded = $real_factory->loadMultiple($names);
      if ($first_load) {
        $first_load = FALSE;
        $this->config(ConsumerPolicyResolver::PREFIX . '9000')->setData($data)->save();
      }
      return $loaded;
    });
    $resolver = new ConsumerPolicyResolver($factory, $this->container->get('cache.default'), $this->container->get('cache_tags.invalidator.checksum'));
    // This read started before the competing policy was saved.
    $this->assertSame($name, $resolver->resolve($owner)['name']);
    try {
      $resolver->resolve($owner);
      $this->fail('The stale index must not hide the competing policy.');
    }
    catch (\UnexpectedValueException $exception) {
      $this->assertStringContainsString('Multiple', $exception->getMessage());
    }
  }

  /**
   * Tests actual importer validation and activation preserve portable identity.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doImportBoundPolicyAndMutationFreshness(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name, $data] = $this->createBoundPolicyCollision();
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
    $source = $this->policyImportSource();
    $changed = $data;
    $changed['enhanced_pkce_override'] = 'enhanced';
    $source->write($name, $changed);
    $importer = $this->policyImporter($source);
    $importer->validate();
    $this->assertSame([], $importer->getErrors());
    $importer->import();
    $this->assertSame($changed, $this->config($name)->get());
    $this->assertTrue($detector->requiresEnhancedPkce($owner));
    $this->assertTrue($detector->requiresEnhancedPkce($unrelated));
    $source->delete($name);
    $this->policyImporter($source)->import();
    $this->assertTrue($this->container->get('config.factory')->get($name)->isNew());
    $this->assertTrue($detector->requiresEnhancedPkce($owner));
    $source->write($name, $data);
    $this->policyImporter($source)->import();
    $this->assertSame($data, $this->config($name)->get());
    $this->assertFalse($detector->requiresEnhancedPkce($owner));
  }

  /**
   * Tests unchanged legacy survives imports but changed or new unbound cannot.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doImportLegacyRejectionAndUnchangedPreservation(): void {
    $this->resetNativeAppsState();
    [, , $name, $data] = $this->createBoundPolicyCollision();
    unset($data['consumer_uuid']);
    $this->config($name)->setData($data)->save();
    $source = $this->policyImportSource();
    $settings = $source->read('simple_oauth_native_apps.settings');
    $settings['webview']['detection'] = 'warn';
    $source->write('simple_oauth_native_apps.settings', $settings);
    $this->policyImporter($source)->import();
    $this->assertSame($data, $this->config($name)->get());
    $changed = $data;
    $changed['webview_detection_override'] = 'warn';
    $source->write($name, $changed);
    $this->assertPolicyImportRejected($source, 'Assign this legacy policy');
    $this->assertSame($data, $this->config($name)->get());
    $source->write($name, $data);
    $source->write('simple_oauth_native_apps.consumer.987654', $data);
    $this->assertPolicyImportRejected($source, 'Assign this legacy policy');
    $this->assertTrue($this->container->get('config.factory')->get('simple_oauth_native_apps.consumer.987654')->isNew());
  }

  /**
   * Tests malformed, orphan, duplicate and bound/unbound incoming conflicts.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doImportRejectsInvalidOwnership(): void {
    $this->resetNativeAppsState();
    [$owner, , $name, $data] = $this->createBoundPolicyCollision();
    foreach (['invalid', '', NULL, [], 'ecb78c78-8b91-45e0-98d0-0d79168ff167'] as $uuid) {
      $source = $this->policyImportSource();
      $changed = $data;
      $changed['consumer_uuid'] = $uuid;
      $source->write($name, $changed);
      $this->assertPolicyImportRejected($source, is_string($uuid) && strlen($uuid) === 36 ? 'existing consumer' : 'valid consumer UUID');
      $this->assertSame($data, $this->config($name)->get());
    }
    foreach ([$data, ['enhanced_pkce_override' => 'enhanced']] as $competing) {
      $source = $this->policyImportSource();
      $source->write('simple_oauth_native_apps.consumer.' . $owner->id(), $competing);
      $changed = $data;
      $changed['webview_detection_override'] = 'warn';
      $source->write($name, $changed);
      $this->assertPolicyImportRejected($source, 'conflicts with another incoming policy');
    }
    $source = $this->policyImportSource();
    $source->delete($name);
    $source->write('simple_oauth_native_apps.consumer.invalid', $data);
    $this->assertPolicyImportRejected($source, 'valid consumer UUID');
    foreach (['invalid', []] as $invalid) {
      $source = $this->policyImportSource();
      $changed = $data;
      $changed['webview_detection_override'] = $invalid;
      $source->write($name, $changed);
      $this->assertPolicyImportRejected($source, 'contains invalid settings');
    }
    // The native subscriber must leave core validation enabled.
    $source = $this->policyImportSource();
    $source->delete('core.extension');
    $this->assertPolicyImportRejected($source, 'core.extension');
  }

  /**
   * Tests translation and escaping of detector presentation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers and settings that the next helper resets. It restores the
   *   string translation service of the form alter service.
   */
  protected function doDetectionPresentationTranslationAndEscaping(): void {
    $this->resetNativeAppsState();
    $translations = [
      'Terminal' => 'Terminal traduit',
      'Mobile' => 'Mobile traduit',
      'Desktop' => 'Bureau',
      'Web' => 'Toile',
      'Low' => 'Faible',
      'Medium' => 'Moyenne',
      'High' => 'Haute',
      'Terminal/CLI application using loopback redirects' => 'Application terminal traduite',
      'Mobile native application' => 'Application mobile traduite',
      'Desktop native application' => 'Application bureau traduite',
      'Web application' => 'Application web traduite',
    ];
    $translator = $this->createMock(TranslatorInterface::class);
    $translator->method('getStringTranslation')->willReturnCallback(
      static fn(string $langcode, string $string, string $context): string|false => $translations[$string] ?? FALSE
    );
    $translation = new TranslationManager($this->container->get('language.default'));
    $translation->addTranslator($translator);
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $handler->setStringTranslation($translation);
    $render = new \ReflectionMethod($handler, 'renderDetectionResult');
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    foreach ([
      'http://127.0.0.1:43210/callback' => ['terminal', 'Terminal/CLI application using loopback redirects'],
      'com.example.policy:/callback' => ['mobile', 'Mobile native application'],
      'http://127.0.0.1/callback' => ['desktop', 'Desktop native application'],
      'https://example.com/callback' => ['web', 'Web application'],
    ] as $uri => [$type, $description]) {
      $result = $detector->detectClientType([$uri]);
      $this->assertSame($type, $result['type']);
      $this->assertSame($description, $result['details']['description']);
      $markup = $render->invoke($handler, $result, [$uri]);
      $this->assertStringContainsString($translations[ucfirst($type)], $markup);
      $this->assertStringContainsString('Haute', $markup);
      $this->assertStringContainsString($translations[$description], $markup);
      // Rendering must preserve the public detector result and English values.
      $this->assertSame($result, $detector->detectClientType([$uri]));
    }
    $mixed = $detector->detectClientType([
      'http://127.0.0.1:43210/callback',
      'https://example.com/callback',
    ]);
    $markup = $render->invoke($handler, $mixed, []);
    $this->assertStringContainsString('Moyenne', $markup);
    $this->assertStringContainsString('Terminal traduit, Toile', $markup);
    $markup = $render->invoke($handler, ['type' => 'web', 'confidence' => 'low'], []);
    $this->assertStringContainsString('Faible', $markup);

    $form = [];
    $state = (new FormState())->setValues(['redirect' => [['value' => 'com.example.policy:/callback']]]);
    $commands = $handler->detectClientTypeAjax($form, $state)->getCommands();
    $this->assertSame('announce', $commands[1]['command']);
    $this->assertStringContainsString('Mobile traduit', $commands[1]['text']);
    $this->assertStringContainsString('Application mobile traduite', $commands[1]['text']);
    $this->assertStringContainsString('Enable enhanced PKCE for native app security', $commands[0]['data']);
    // The form alter service is shared, so restore its translation service.
    $handler->setStringTranslation($this->container->get('string_translation'));
  }

  /**
   * Tests unknown detector text and confidence cannot inject markup.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: consumers, policy records and settings that the next helper resets.
   */
  protected function doDetectionPresentationEscapesUnknownValues(): void {
    $this->resetNativeAppsState();
    $handler = $this->container->get('simple_oauth_native_apps.consumer_form_alter');
    $render = new \ReflectionMethod($handler, 'renderDetectionResult');
    $untrusted = '<img src=x onerror=alert(1)>';
    $markup = $render->invoke($handler, [
      'type' => $untrusted,
      'confidence' => 'high" onclick="alert(1)',
      'details' => ['description' => $untrusted],
      'mixed_types' => ['web', $untrusted],
    ], [$untrusted]);
    $this->assertStringContainsString('confidence-unknown', $markup);
    $this->assertStringContainsString('&lt;img', $markup);
    $this->assertStringContainsString('Web, &lt;img', $markup);
    $this->assertStringNotContainsString('<img', $markup);
    $this->assertStringNotContainsString(' onclick="', $markup);
    $this->assertStringNotContainsString('&amp;lt;', $markup);
  }

  /**
   * Tests real configuration override cacheability and recovery per generation.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: an empty configuration override in the config factory, plus
   *   consumers and settings that the next helper resets.
   */
  protected function doMetadataOverrideCacheability(): void {
    $this->resetNativeAppsState();
    $factory = $this->container->get('config.factory');
    $values = [];
    $cacheability = new CacheableMetadata();
    $override = $this->createMock(ConfigFactoryOverrideInterface::class);
    $override->method('getCacheSuffix')->willReturn('native_metadata_test');
    $override->method('loadOverrides')->willReturnCallback(static function (array $names) use (&$values): array {
      return in_array('simple_oauth_native_apps.settings', $names, TRUE)
        ? ['simple_oauth_native_apps.settings' => $values] : [];
    });
    $override->method('getCacheableMetadata')->willReturnCallback(static function (string $name) use (&$cacheability): CacheableMetadata {
      return $cacheability;
    });
    $factory->addOverride($override);
    $provider = $this->container->get('simple_oauth_native_apps.metadata_provider');
    $raw = $this->container->get('config.storage')->read('simple_oauth_native_apps.settings');
    $detector = $this->container->get('simple_oauth_native_apps.native_client_detector');
    $client = Consumer::create(['label' => 'Browser', 'native_app_override' => 'web']);
    foreach ([
      [FALSE, ['user.permissions'], ['native_override:first'], 0],
      [TRUE, ['languages:language_interface'], ['native_override:second'], 120],
      [TRUE, [], [], -1],
    ] as [$enabled, $contexts, $tags, $max_age]) {
      $values = [
        'enforce_native_security' => $enabled,
        'allow_plain_pkce' => !$enabled,
        'cache_detection_results' => $enabled,
        'detection_sensitivity' => $enabled ? 1.0 : 0.0,
      ];
      $cacheability = (new CacheableMetadata())
        ->setCacheContexts($contexts)->setCacheTags($tags)->setCacheMaxAge($max_age);
      $factory->reset();
      for ($iteration = 0; $iteration < 2; $iteration++) {
        $metadata = $provider->getMetadata();
        $this->assertSame(!$enabled, $detector->isNativeClient($client));
        $this->assertSame($raw, $this->container->get('config.storage')->read('simple_oauth_native_apps.settings'));
        $this->assertSame($enabled ? ['S256'] : ['S256', 'plain'], $metadata['code_challenge_methods_supported']);
        $this->assertSame($enabled, $metadata['enhanced_native_security']);
        $this->assertSame($enabled, $metadata['native_apps_pkce_required']);
        $response = new CacheableJsonResponse($metadata);
        $response->addCacheableDependency($provider);
        $actual = $response->getCacheableMetadata();
        $this->assertEqualsCanonicalizing($contexts, $actual->getCacheContexts());
        $this->assertEqualsCanonicalizing(array_merge($tags, [
          'config:simple_oauth_native_apps.settings', 'config:simple_oauth.settings',
        ]), $actual->getCacheTags());
        $this->assertSame($max_age, $actual->getCacheMaxAge());
      }
    }
    // The config factory keeps the override, so empty it for later helpers.
    $values = [];
    $cacheability = new CacheableMetadata();
    $factory->reset();
  }

  /**
   * Tests injected replacements, scoped policy recovery and cache entry points.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: an empty configuration override in the config factory, plus
   *   consumers, policy records and settings that the next helper resets.
   */
  protected function doDetectorCollaborators(): void {
    $this->resetNativeAppsState();
    $factory = $this->container->get('config.factory');
    $logger = $this->container->get('logger.factory');
    $classifier = new class() extends NativeClientClassifier {

      /**
       * {@inheritdoc}
       */
      public function handleEdgeCases(string $uri): string {
        return 'desktop';
      }

    };
    $description = new class() extends NativeClientDescription {

      /**
       * {@inheritdoc}
       */
      public function getTypeDetails(string $type, mixed $enhanced_pkce, \Closure $custom_allowed, \Closure $loopback_allowed): array {
        return parent::getTypeDetails($type, $enhanced_pkce, $custom_allowed, $loopback_allowed) + ['replacement' => TRUE];
      }

    };
    $policy = new class() extends NativeSecurityPolicy {

      /**
       * {@inheritdoc}
       */
      public function resolveBoolean(string $value, \Closure $automatic): bool {
        return FALSE;
      }

    };
    $detector = new NativeClientDetector($factory, $logger, NULL, $policy, $classifier, $description);
    $this->assertSame('desktop', $detector->detectClientType(['unrecognized'])['type']);
    $this->assertTrue($detector->detectClientType(['unrecognized'])['details']['replacement']);
    $this->assertFalse($detector->getEffectivePolicy()['custom_schemes']);
    $this->assertFalse($detector->getEffectivePolicy()['loopback']);
    $original = new NativeClientDetector($factory, $logger);
    $this->assertSame('web', $original->detectClientType(['unrecognized'])['type']);
    $this->assertTrue($original->getEffectivePolicy()['custom_schemes']);

    $native = Consumer::create(['label' => 'Cache native', 'native_app_override' => 'native']);
    $native->save();
    $web = Consumer::create(['label' => 'Cache web', 'native_app_override' => 'web']);
    $web->save();
    $override = $this->createMock(ConfigFactoryOverrideInterface::class);
    $override->method('getCacheSuffix')->willReturn('native_detection_cache');
    $values = ['simple_oauth_native_apps.settings' => ['cache_detection_results' => TRUE]];
    $override->method('loadOverrides')->willReturnCallback(static function () use (&$values): array {
      return $values;
    });
    $override->method('getCacheableMetadata')->willReturn(new CacheableMetadata());
    $factory->addOverride($override);
    $factory->reset();
    $this->assertSame(1.0, $original->getDetectionConfidence($native));
    $this->assertSame(0.0, $original->getDetectionConfidence($web));
    $native->set('native_app_override', 'web');
    $original->clearClientCache($native);
    $this->assertSame(0.0, $original->getDetectionConfidence($native));
    $native->set('native_app_override', 'native');
    $original->clearCache();
    $this->assertSame(1.0, $original->getDetectionConfidence($native));
    $this->assertSame(0.0, $original->getDetectionConfidence($web));
    // Re-entrant policy evaluation must restore the outer whole-record scope.
    $this->config(ConsumerPolicyResolver::PREFIX . $native->id())->set('allow_loopback_override', 'web')->save();
    $nested = new class($factory, $logger) extends NativeClientDetector {

      /**
       * The consumer used for a nested policy calculation.
       *
       * @var \Drupal\consumers\Entity\Consumer
       */
      public Consumer $other;

      /**
       * {@inheritdoc}
       */
      protected function getConsumerEnhancedPkceOverride(Consumer $client): ?string {
        if ($client !== $this->other) {
          $this->getEffectivePolicy($this->other);
        }
        return parent::getConsumerEnhancedPkceOverride($client);
      }

    };
    $nested->other = $web;
    $this->assertFalse($nested->getEffectivePolicy($native)['loopback']);
    $this->assertFalse($nested->getEffectivePolicy($web)['custom_schemes']);
    $this->assertTrue($nested->getEffectivePolicy($native)['custom_schemes']);
    // The config factory keeps the override, so empty it for later helpers.
    $values = [];
    $factory->reset();
  }

  /**
   * Tests runtime configuration overrides never select a different UUID owner.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: an empty configuration override in the config factory, plus
   *   consumers, policy records and settings that the next helper resets.
   */
  protected function doIndexedPolicyUsesRawOwnership(): void {
    $this->resetNativeAppsState();
    [$owner, $unrelated, $name] = $this->createBoundPolicyCollision();
    $factory = $this->container->get('config.factory');
    $override = $this->createMock(ConfigFactoryOverrideInterface::class);
    $override->method('getCacheSuffix')->willReturn('native_policy_test');
    $values = [$name => ['consumer_uuid' => $unrelated->uuid(), 'enhanced_pkce_override' => 'enhanced']];
    $override->method('loadOverrides')->willReturnCallback(static function () use (&$values): array {
      return $values;
    });
    $override->method('getCacheableMetadata')->willReturn(new CacheableMetadata());
    $factory->addOverride($override);
    $factory->reset();
    $resolver = $this->container->get('simple_oauth_native_apps.consumer_policy_resolver');
    for ($iteration = 0; $iteration < 2; $iteration++) {
      $this->assertSame($name, $resolver->resolve($owner)['name']);
      $this->assertSame($owner->uuid(), $resolver->resolve($owner)['data']['consumer_uuid']);
      $this->assertSame('enhanced', $resolver->getPolicy($owner)['enhanced_pkce_override']);
      $this->assertNull($resolver->resolve($unrelated)['name']);
    }
    $restored = unserialize(serialize($resolver), ['allowed_classes' => [ConsumerPolicyResolver::class]]);
    $this->assertSame($name, $restored->resolve($owner)['name']);
    $this->assertSame('enhanced', $restored->getPolicy($owner)['enhanced_pkce_override']);
    // The config factory keeps the override, so empty it for later helpers.
    $values = [];
    $factory->reset();
  }

  /**
   * Preserves native string validation and precedence over global PKCE policy.
   *
   * Needs: nothing; it resets consumers, policy records and settings first.
   * Leaves: simple_oauth_pkce enabled and a rebuilt container, so this helper
   *   runs last.
   */
  protected function doNativePkceStringsAndPolicyPrecedence(): void {
    $this->resetNativeAppsState();
    $this->enableModules(['simple_oauth_pkce']);
    $this->installConfig(['simple_oauth_pkce']);
    $client = Consumer::create([
      'label' => 'Native PKCE policy client',
      'client_id' => 'native-policy-client',
      'confidential' => TRUE,
      'redirect' => ['https://example.com/callback'],
      'native_app_override' => 'native',
    ]);
    $client->save();
    $dispatcher = new EventDispatcher();
    $dispatcher->addSubscriber($this->container->get('simple_oauth_native_apps.pkce_validation_subscriber'));
    $dispatcher->addSubscriber($this->container->get('simple_oauth_pkce.policy_subscriber'));
    $challenge = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';
    $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    /** @var array<string, array{string, array<string, string>, ?string, ?string}> $cases */
    $cases = [
      'valid challenge' => [
        'authorize',
        ['code_challenge' => $challenge, 'code_challenge_method' => 'S256'],
        NULL,
        NULL,
      ],
      'omitted method' => ['authorize', ['code_challenge' => $challenge], 'invalid_request', 'S256'],
      'missing challenge' => ['authorize', [], 'invalid_request', 'mandatory'],
      'empty challenge' => ['authorize', ['code_challenge' => ''], 'invalid_request', 'mandatory'],
      'malformed challenge string' => [
        'authorize',
        ['code_challenge' => 'invalid!'],
        'invalid_request',
        'Invalid code challenge format',
      ],
      'unsupported method string' => [
        'authorize',
        ['code_challenge' => $challenge, 'code_challenge_method' => 'unknown'],
        'invalid_request',
        'Unsupported challenge method',
      ],
      'valid verifier' => ['token', ['code_verifier' => $verifier], NULL, NULL],
      'missing verifier' => ['token', [], 'invalid_grant', 'mandatory'],
      'empty verifier' => ['token', ['code_verifier' => ''], 'invalid_grant', 'mandatory'],
      'malformed verifier string' => [
        'token',
        ['code_verifier' => 'invalid!'],
        'invalid_grant',
        'Invalid code verifier format',
      ],
    ];
    foreach (['enhanced', 'auto-detect'] as $native_policy) {
      $this->config('simple_oauth_native_apps.settings')
        ->set('native.enhanced_pkce', $native_policy)->save();
      foreach (['mandatory', 'optional', 'disabled'] as $global_policy) {
        $this->config('simple_oauth_pkce.settings')
          ->set('enforcement', $global_policy)->save();
        foreach ($cases as $case => [$endpoint, $parameters, $error, $description]) {
          $context = "$native_policy / $global_policy / $case";
          $parameters += ['client_id' => 'native-policy-client'];
          $parameters += $endpoint === 'authorize' ? ['response_type' => 'code'] : ['grant_type' => 'authorization_code'];
          $request = Request::create('/oauth/' . $endpoint, $endpoint === 'authorize' ? 'GET' : 'POST', $parameters);
          $request->attributes->set('_route', 'oauth2_token.' . $endpoint);
          $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
          $dispatcher->dispatch($event, KernelEvents::REQUEST);
          if ($error === NULL) {
            $this->assertFalse($event->hasResponse(), $context);
            $this->assertTrue($request->attributes->get('oauth_enhanced_pkce_applied'), $context);
            continue;
          }
          $response = $event->getResponse();
          $this->assertNotNull($response, $context);
          $this->assertSame(400, $response->getStatusCode(), $context);
          $data = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
          $this->assertSame($error, $data['error'], $context);
          $this->assertStringContainsString($description, $data['error_description'], $context);
          $this->assertSame('pkce_validation_failure', $response->headers->get('X-OAuth-Error-Type'), $context);
          $this->assertTrue($response->headers->hasCacheControlDirective('no-store'), $context);
          $this->assertSame('no-cache', $response->headers->get('Pragma'), $context);
        }
      }
    }

    // A native exemption delegates to global policy, so optional and disabled
    // allow missing parameters while mandatory still rejects them.
    $this->config('simple_oauth_native_apps.consumer.' . $client->id())
      ->set('enhanced_pkce_override', 'not-enhanced')->save();
    foreach (['mandatory', 'optional', 'disabled'] as $global_policy) {
      $this->config('simple_oauth_pkce.settings')
        ->set('enforcement', $global_policy)->save();
      foreach (['authorize', 'token'] as $endpoint) {
        $parameters = ['client_id' => 'native-policy-client'];
        $parameters += $endpoint === 'authorize' ? ['response_type' => 'code'] : ['grant_type' => 'authorization_code'];
        $request = Request::create('/oauth/' . $endpoint, $endpoint === 'authorize' ? 'GET' : 'POST', $parameters);
        $request->attributes->set('_route', 'oauth2_token.' . $endpoint);
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $dispatcher->dispatch($event, KernelEvents::REQUEST);
        $this->assertFalse($request->attributes->has('oauth_enhanced_pkce_applied'));
        $this->assertSame($global_policy === 'mandatory', $event->hasResponse());
        if ($global_policy === 'mandatory') {
          $response = $event->getResponse();
          $this->assertNotNull($response);
          $this->assertSame(400, $response->getStatusCode());
          $data = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
          $this->assertSame('invalid_request', $data['error']);
          $this->assertStringContainsString('required', $data['error_description']);
        }
      }
    }
    $this->config('simple_oauth_native_apps.settings')->set('enforce_native_security', FALSE)->save();
    $this->config('simple_oauth_native_apps.consumer.' . $client->id())
      ->set('enhanced_pkce_override', 'enhanced')->save();
    $this->config('simple_oauth_pkce.settings')->set('enforcement', 'mandatory')->save();
    $request = Request::create('/oauth/authorize', 'GET', [
      'client_id' => 'native-policy-client',
      'response_type' => 'code',
    ]);
    $request->attributes->set('_route', 'oauth2_token.authorize');
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    $dispatcher->dispatch($event, KernelEvents::REQUEST);
    $this->assertTrue($event->hasResponse());
    $this->assertFalse($request->attributes->has('oauth_enhanced_pkce_applied'));
    $data = json_decode($event->getResponse()->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertStringContainsString('required', $data['error_description']);
  }

  /**
   * Removes consumers and policy records and restores installed settings.
   */
  private function resetNativeAppsState(): void {
    foreach ($this->container->get('config.factory')->listAll(ConsumerPolicyResolver::PREFIX) as $name) {
      $this->config($name)->delete();
    }
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $storage->resetCache();
    /** @var \Drupal\consumers\Entity\Consumer[] $consumers */
    $consumers = $storage->loadMultiple();
    foreach ($consumers as $consumer) {
      // Some fixtures have no client ID, but the simple_oauth delete hook
      // reads it. The value is set in memory only.
      if ($consumer->get('client_id')->isEmpty()) {
        $consumer->set('client_id', 'reset-' . $consumer->id());
      }
    }
    $storage->delete($consumers);
    $this->config('simple_oauth_native_apps.settings')->setData($this->defaultSettings)->save();
    // policyImportSource() saves system.site without a langcode. A later
    // container rebuild reads that langcode, so remove the partial record.
    if (!$this->config('system.site')->isNew()) {
      $this->config('system.site')->delete();
    }
    $this->container->get('simple_oauth_native_apps.native_client_detector')->clearCache();
  }

  /**
   * Supplies complete settings input to the actual Form API submission path.
   *
   * @param string $permission
   *   The submitted global redirect permission.
   *
   * @return array
   *   Settings form input.
   */
  private function nativeSettingsValues(string $permission): array {
    return [
      'security' => ['enforce_native_security' => TRUE],
      'webview' => [
        'detection' => 'block',
        'custom_message' => '',
        'advanced' => ['whitelist' => '', 'patterns' => ''],
      ],
      'require_exact_redirect_match' => FALSE,
      'allow' => ['custom_uri_schemes' => $permission, 'loopback_redirects' => $permission],
      'native' => ['enhanced_pkce' => 'auto-detect', 'enforce' => 'S256'],
    ];
  }

  /**
   * Creates the explicit UUID collision used to verify policy portability.
   *
   * @return array
   *   Intended owner, unrelated local consumer, config name and whole record.
   */
  private function createBoundPolicyCollision(): array {
    $this->config('simple_oauth_native_apps.settings')
      ->set('enforce_native_security', TRUE)
      ->set('native.enhanced_pkce', 'enhanced')
      ->set('allow.custom_uri_schemes', 'native')
      ->set('allow.loopback_redirects', 'native')
      ->set('webview.detection', 'block')->save();
    $unrelated = Consumer::create([
      'label' => 'Unrelated local consumer',
      'uuid' => '8d9a15eb-d594-45af-b550-cc49768d16ad',
      'client_id' => 'unrelated-local-client',
    ]);
    $unrelated->save();
    $owner = Consumer::create([
      'label' => 'Portable policy consumer',
      'uuid' => 'd1d85c86-b3e8-4fca-aa39-bc38f9a7569c',
      'client_id' => 'stable-original-client',
    ]);
    $owner->save();
    $data = [
      'consumer_uuid' => $owner->uuid(),
      'webview_detection_override' => 'off',
      'allow_custom_schemes_override' => 'web',
      'allow_loopback_override' => 'web',
      'enhanced_pkce_override' => 'not-enhanced',
    ];
    $name = 'simple_oauth_native_apps.consumer.' . $unrelated->id();
    $this->config($name)->setData($data)->save();
    return [$owner, $unrelated, $name, $data];
  }

  /**
   * Creates form state with a real consumer and a form boundary double.
   *
   * @param \Drupal\consumers\Entity\Consumer $consumer
   *   The real persisted or new consumer.
   * @param array $settings
   *   Submitted native settings.
   *
   * @return \Drupal\Core\Form\FormState
   *   The form state.
   */
  private function policyFormState(Consumer $consumer, array $settings): FormState {
    $form_object = $this->createMock(EntityFormInterface::class);
    $form_object->method('getEntity')->willReturn($consumer);
    return (new FormState())->setFormObject($form_object)->setValue('native_apps', $settings);
  }

  /**
   * Copies active config into an incoming snapshot with core validators.
   *
   * @return \Drupal\Core\Config\MemoryStorage
   *   The incoming configuration storage.
   */
  private function policyImportSource(): MemoryStorage {
    $this->config('system.site')->set('uuid', 'a18d7807-e012-47a8-9517-72763a457666')->save();
    $this->config('core.extension')->set('module', array_fill_keys(array_keys($this->container->get('module_handler')->getModuleList()), 0))->set('theme', [])->save();
    $source = new MemoryStorage();
    $active = $this->container->get('config.storage');
    foreach ($active->readMultiple($active->listAll()) as $name => $data) {
      $source->write($name, $data);
    }
    return $source;
  }

  /**
   * Constructs a real importer with the container's event dispatcher.
   *
   * @param \Drupal\Core\Config\MemoryStorage $source
   *   The incoming storage.
   *
   * @return \Drupal\Core\Config\ConfigImporter
   *   The core importer with a calculated changelist.
   */
  private function policyImporter(MemoryStorage $source): ConfigImporter {
    $comparer = new StorageComparer($source, $this->container->get('config.storage'));
    return new ConfigImporter(
      $comparer->createChangelist(),
      $this->container->get('event_dispatcher'),
      $this->container->get('config.manager'),
      $this->container->get('lock.persistent'),
      $this->container->get('config.typed'),
      $this->container->get('module_handler'),
      $this->container->get('module_installer'),
      $this->container->get('theme_handler'),
      $this->container->get('string_translation'),
      $this->container->get('extension.list.module'),
      $this->container->get('extension.list.theme'),
    );
  }

  /**
   * Asserts core rejects a snapshot without activating any of its policies.
   *
   * @param \Drupal\Core\Config\MemoryStorage $source
   *   The incoming storage.
   * @param string $message
   *   An actionable fragment expected in validation errors.
   */
  private function assertPolicyImportRejected(MemoryStorage $source, string $message): void {
    $importer = $this->policyImporter($source);
    $before = $this->container->get('config.storage')->readMultiple($this->container->get('config.storage')->listAll('simple_oauth_native_apps.consumer.'));
    try {
      $importer->import();
      $this->fail('Unsafe policy import must be rejected before activation.');
    }
    catch (ConfigImporterException $exception) {
      $this->assertStringContainsString($message, $exception->getMessage());
      $this->assertNotEmpty($importer->getErrors());
      $this->assertSame($before, $this->container->get('config.storage')->readMultiple($this->container->get('config.storage')->listAll('simple_oauth_native_apps.consumer.')));
    }
  }

}
