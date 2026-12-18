<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_device_flow\Kernel;

// cspell:ignore BCDF GHJK BCDFGHJKLMNPQRSTVWXZB CDEFGHIJKLMNOPQRSTUVWXYZ ABABAB
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Asset\AttachedAssets;
use Drupal\Core\Config\ConfigImporter;
use Drupal\Core\Config\ConfigImporterException;
use Drupal\Core\Config\MemoryStorage;
use Drupal\Core\Config\StorageComparer;
use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\Sql\SqlContentEntityStorageSchema;
use Drupal\Core\Flood\DatabaseBackend;
use Drupal\Core\Form\FormState;
use Drupal\Core\Lock\DatabaseLockBackend;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Session\UserSession;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\Core\Utility\UpdateException;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\simple_oauth_device_flow\Kernel\Fixture\MaintainedLifecycleInterface;
use Drupal\consumers\Entity\Consumer;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\simple_oauth\Entities\ClientEntity;
use Drupal\simple_oauth\Entities\ScopeEntity;
use Drupal\simple_oauth\Oauth2ScopeProviderInterface;
use Drupal\simple_oauth_device_flow\Controller\DeviceAuthorizationController;
use Drupal\simple_oauth_device_flow\Controller\DeviceVerificationController;
use Drupal\simple_oauth_device_flow\DeviceGrantType;
use Drupal\simple_oauth_device_flow\Entity\DeviceCode;
use Drupal\simple_oauth_device_flow\Entity\DeviceCodeStorageSchema;
use Drupal\simple_oauth_device_flow\Form\DeviceFlowSettingsForm;
use Drupal\simple_oauth_device_flow\Form\DeviceVerificationForm;
use Drupal\simple_oauth_device_flow\Repository\DeviceCodeLifecycleOperationsInterface;
use Drupal\simple_oauth_device_flow\Repository\DeviceCodeLifecycleRepositoryInterface;
use Drupal\simple_oauth_device_flow\Repository\DeviceCodeMaintenanceInterface;
use Drupal\simple_oauth_device_flow\Repository\DeviceCodeRepository;
use Drupal\simple_oauth_device_flow\Repository\DeviceCodeStorageMaintenance;
use Drupal\simple_oauth_device_flow\Repository\DeviceVerificationOperationsInterface;
use Drupal\simple_oauth_device_flow\Repository\DeviceVerificationRepositoryInterface;
use Drupal\simple_oauth_device_flow\Repository\UserCodeLookupInterface;
use Drupal\simple_oauth_device_flow\Service\DeviceCodeService;
use Drupal\simple_oauth_device_flow\Service\DeviceFlowSettingsService;
use Drupal\simple_oauth_device_flow\Service\UserCodeGenerator;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Grant\DeviceCodeGrant as LeagueDeviceCodeGrant;
use League\OAuth2\Server\Repositories\DeviceCodeRepositoryInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Kernel tests for the device flow schema, update path and services.
 *
 * The schema update scenarios run first, before the module is installed. Then
 * the module installer installs the module, and each later scenario starts
 * from resetScenario().
 */
#[Group('simple_oauth_device_flow')]
#[Group('kernel')]
#[RunTestsInSeparateProcesses]
final class DeviceFlowIntegrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * The device flow module is installed by doModuleInstallerCreatesSchema().
   */
  protected static $modules = [
    'system', 'user', 'serialization', 'image', 'file', 'options',
    'consumers', 'simple_oauth', 'simple_oauth_21',
  ];

  /**
   * Services that scenarios replace or build with replaced dependencies.
   */
  private const RESET_SERVICES = [
    'datetime.time',
    'flood',
    'simple_oauth_device_flow.settings',
    'simple_oauth_device_flow.device_code_repository',
    'simple_oauth_device_flow.user_code_generator',
    'simple_oauth_device_flow.device_code_service',
  ];

  /**
   * The role that has the permission to approve a device.
   */
  private const APPROVER_ROLE = 'device_approver';

  /**
   * The scope that device authorization requests name.
   */
  private const REQUEST_SCOPE = 'device:request';

  /**
   * The module settings as the module installer saved them.
   *
   * @var array<string, mixed>
   */
  private array $defaultSettings = [];

  /**
   * The entity ID of the request scope.
   */
  private string $requestScopeId;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'consumer', 'oauth2_scope', 'oauth2_token'] as $entity_type) {
      $this->installEntitySchema($entity_type);
    }
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['simple_oauth']);
    Role::create(['id' => self::APPROVER_ROLE, 'label' => 'Device approver'])
      ->grantPermission('grant simple_oauth codes')
      ->save();
    $storage = $this->container->get('entity_type.manager')->getStorage('user');
    foreach ([7, 8] as $id) {
      $storage->create(['uid' => $id, 'name' => 'device-user-' . $id, 'status' => 1, 'roles' => [self::APPROVER_ROLE]])->save();
    }
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => self::REQUEST_SCOPE,
      'description' => 'Device request',
    ]);
    $scope->save();
    $this->requestScopeId = (string) $scope->id();
  }

  /**
   * Tests the device flow schema, update path, services and endpoints.
   */
  public function testDeviceFlow(): void {
    // Update and install scenarios run before the module is installed.
    $this->doLegacyUpdatePreservesRows();
    $this->doPostUpdateHashesClearTextCodes();
    $this->doLegacyUpdateStopsOnDuplicateUserCodes();
    $this->doLegacyUpdateStopsOnIndexConflict();
    $this->doModuleInstallerCreatesSchema();
    $this->doDeviceCodeColumnsRejectNull();
    $this->doRuntimeRequirementsReportInstalledModule();
    // Logging.
    $this->doLifecycleHooksLogWithoutRequestData();
    $this->doIssuanceAndDecisionLogsOmitCredentials();
    // Verification and issuance endpoints.
    $this->doVerificationLimiterBlocksPerUser();
    $this->doVerificationUriFollowsRequestContext();
    $this->doClientAuthenticationBeforeIssuance();
    $this->doScopeNamesResolveBeforePersistence();
    $this->doRepeatedScopeNamesAreStoredOnce();
    $this->doScopeParameterShapesAndPrecedence();
    $this->doSuppliedVerificationUriIsRetained();
    $this->doDeviceGrantEligibility();
    // Decisions and lifecycle transitions.
    $this->doStalePollingCannotUndoRevocation();
    $this->doConfirmationEscapesAndRejectsStaleDecisions();
    $this->doTransitionReloadsAfterLock();
    $this->doExpiredAndLockedDecisionsFailClosed();
    $this->doCodesNeedScopeAndGrantPermission();
    $this->doFormApiReviewBindingAndCsrf();
    $this->doLeagueOnlyRepositoryFailsClosed();
    $this->doCombinedRepositoryInterfaceVerifies();
    $this->doFocusedVerificationFactory();
    $this->doVerificationInputBoundsBeforeLookup();
    $this->doPendingLookupIgnoresGenerationPolicy();
    $this->doCustomFormatterCodesStayVerifiable();
    // User code generation policy.
    $this->doUserCodeCollisionRetries();
    $this->doGeneratorCharsetExtensionPolicy();
    $this->doGeneratorRawExtensionPolicy();
    $this->doLifecycleRejectsUnsafeGeneratorSettings();
    $this->doGeneratorRejectsMalformedOutput();
    $this->doGenerationPolicyBoundaries();
    $this->doUnsafeIssuanceOverrideNeverPersists();
    $this->doSettingsFormRejectsWeakGeneration();
    // Repository contracts and maintenance.
    $this->doStorageFreeLifecycleRepository();
    $this->doStorageFreeLifecycleWithoutMaintenance();
    $this->doLegacyLifecycleStorageFallback();
    $this->doCronRespectsCleanupSettings();
    $this->doScheduledCleanupAndFailureRetry();
    $this->doBoundedMaintenanceOperations();
    $this->doCompletedIssuanceValidation();
    $this->doDeletedDecisionReferences();
    $this->doInjectedScopeProviderAndSerialization();
    $this->doEmptyScopeItemsDoNotResolve();
    // Global side effects: aliases, base path, scope provider, site config.
    $this->doVerificationAliasAndBasePath();
    $this->doStaticScopeRoundtrip();
    // A container rebuild after this helper fails on its system.site data.
    $this->doGenerationPolicyFullImport();
  }

  /**
   * Tests the update keeps all rows and scope deltas, also when it repeats.
   *
   * Needs: the device flow module not enabled.
   * Leaves: the module enabled without configuration, and an updated legacy
   * table with rows.
   */
  protected function doLegacyUpdatePreservesRows(): void {
    $this->enableModules(['simple_oauth_device_flow']);
    foreach (['entity schema' => FALSE, 'hook schema' => TRUE] as $case => $hook_table) {
      $this->installLegacySchema($hook_table);
      $database = $this->container->get('database');
      $schema = $database->schema();
      $before = $this->snapshotRows();
      $repository = $this->container->get('entity.last_installed_schema.repository');
      $fields_before = $this->snapshotFieldStorageDefinitions($repository->getLastInstalledFieldStorageDefinitions('oauth2_device_code'));
      simple_oauth_device_flow_update_10001();
      $this->assertSame($before, $this->snapshotRows(), "Case '$case': rows are unchanged.");
      $this->assertSame(DeviceCodeStorageSchema::class, $repository->getLastInstalledDefinition('oauth2_device_code')->getHandlerClass('storage_schema'), "Case '$case': the module schema handler owns the table.");
      $this->assertEquals($fields_before, $this->snapshotFieldStorageDefinitions($repository->getLastInstalledFieldStorageDefinitions('oauth2_device_code')), "Case '$case': field storage definitions are unchanged.");
      $tracked = $this->container->get('keyvalue')->get('entity.storage_schema.sql')->get('oauth2_device_code.entity_schema_data');
      $this->assertSame(['user_code'], $tracked['oauth2_device_code']['unique keys']['user_code'], "Case '$case': the unique user code key is tracked.");
      foreach (['client_id', 'expires_at', 'user_id'] as $index) {
        $this->assertTrue($schema->indexExists('oauth2_device_code', $index), "Case '$case': index $index exists.");
      }
      // Repeat after completion, then simulate an interrupted partial DDL pass.
      simple_oauth_device_flow_update_10001();
      $schema->dropIndex('oauth2_device_code', 'expires_at');
      simple_oauth_device_flow_update_10001();
      $this->assertTrue($schema->indexExists('oauth2_device_code', 'expires_at'), "Case '$case': a retry restores a missing index.");
      $this->assertSame($before, $this->snapshotRows(), "Case '$case': retries keep the rows.");
      $this->assertArrayNotHasKey('oauth2_device_code', $this->container->get('entity.definition_update_manager')->getChangeList(), "Case '$case': no entity updates are pending.");
      $row = $database->select('oauth2_device_code', 'd')->fields('d')->condition('device_code', 'pending')->execute()->fetchAssoc();
      $row['device_code'] = 'duplicate';
      try {
        $database->insert('oauth2_device_code')->fields($row)->execute();
        $this->fail("Case '$case': expected IntegrityConstraintViolationException for a duplicate user code.");
      }
      catch (IntegrityConstraintViolationException) {
        $this->addToAssertionCount(1);
      }
    }
  }

  /**
   * Tests the post-update hashes clear text device codes once and completely.
   *
   * Needs: the updated legacy table with clear text rows and scope rows that
   * doLegacyUpdatePreservesRows() leaves.
   * Leaves: the same table with hashed rows, and one more row that was hashed
   * before the update.
   */
  protected function doPostUpdateHashesClearTextCodes(): void {
    $this->container->get('module_handler')->loadInclude('simple_oauth_device_flow', 'php', 'simple_oauth_device_flow.post_update');
    $database = $this->container->get('database');
    // A row that already holds a hash must keep it.
    $hashed = hash('sha256', 'hashed-before-update');
    $row = $database->select('oauth2_device_code', 'd')->fields('d')->condition('device_code', 'pending')->execute()->fetchAssoc();
    $database->insert('oauth2_device_code')->fields(['device_code' => $hashed, 'user_code' => 'BCDF-GHJ9'] + $row)->execute();
    $scope_rows = $database->select('oauth2_device_code__scopes', 's')->fields('s')->condition('entity_id', 'pending')->execute()->fetchAll();
    foreach ($scope_rows as $scope_row) {
      $database->insert('oauth2_device_code__scopes')->fields(['entity_id' => $hashed, 'revision_id' => $hashed] + (array) $scope_row)->execute();
    }
    $before = $this->snapshotRows();

    $to_hash = static fn(string $id): string => preg_match('/^[0-9a-f]{64}$/D', $id) === 1 ? $id : hash('sha256', $id);
    $expected = $before;
    foreach ($expected['base'] as &$base_row) {
      $base_row['device_code'] = $to_hash($base_row['device_code']);
    }
    foreach ($expected['scopes'] as &$expected_scope_row) {
      $expected_scope_row['entity_id'] = $to_hash($expected_scope_row['entity_id']);
      $expected_scope_row['revision_id'] = $to_hash($expected_scope_row['revision_id']);
    }
    unset($base_row, $expected_scope_row);
    // Hashing changes the order of the snapshot rows.
    $by_key = static function (array $snapshot): array {
      $keyed = ['base' => [], 'scopes' => []];
      foreach ($snapshot['base'] as $base_row) {
        $keyed['base'][$base_row['device_code']] = $base_row;
      }
      foreach ($snapshot['scopes'] as $scope_row) {
        $keyed['scopes'][$scope_row['entity_id'] . ':' . $scope_row['delta']] = $scope_row;
      }
      ksort($keyed['base']);
      ksort($keyed['scopes']);
      return $keyed;
    };

    $run_update = function (): void {
      $sandbox = [];
      for ($pass = 0; ($sandbox['#finished'] ?? 0) < 1; $pass++) {
        $this->assertLessThan(10, $pass, 'The post-update finishes.');
        simple_oauth_device_flow_post_update_hash_device_codes($sandbox);
      }
    };
    $run_update();
    $after = $this->snapshotRows();
    $this->assertSame($by_key($expected), $by_key($after), 'Only clear text codes are hashed in both tables.');
    $run_update();
    $this->assertSame($after, $this->snapshotRows(), 'A second run changes nothing.');
    // A code issued before the update is still found by its raw value.
    $this->assertNotNull($this->container->get('simple_oauth_device_flow.device_code_repository')->getDeviceCodeEntityByDeviceCode('pending'));
  }

  /**
   * Tests duplicate user codes stop the update without a change to any state.
   *
   * Needs: the module enabled by doLegacyUpdatePreservesRows().
   * Leaves: a legacy table with duplicate user codes.
   */
  protected function doLegacyUpdateStopsOnDuplicateUserCodes(): void {
    $this->installLegacySchema(FALSE);
    $database = $this->container->get('database');
    $database->update('oauth2_device_code')->fields(['user_code' => 'BCDF-GHJK'])->execute();
    $before = $this->snapshotRows();
    $tracking = $this->container->get('keyvalue')->get('entity.storage_schema.sql')->getAll();
    for ($attempt = 0; $attempt < 2; $attempt++) {
      try {
        simple_oauth_device_flow_update_10001();
        $this->fail('Duplicate user codes must stop the update.');
      }
      catch (UpdateException $exception) {
        $this->assertStringContainsString('Duplicate user codes', $exception->getMessage());
        $this->assertStringNotContainsString('BCDF-GHJK', $exception->getMessage());
      }
      $this->assertSame($before, $this->snapshotRows());
      $this->assertSame($tracking, $this->container->get('keyvalue')->get('entity.storage_schema.sql')->getAll());
    }
  }

  /**
   * Tests a colliding index without uniqueness stops the update safely.
   *
   * Needs: the module enabled by doLegacyUpdatePreservesRows().
   * Leaves: a legacy table with a conflicting user_code index.
   */
  protected function doLegacyUpdateStopsOnIndexConflict(): void {
    $this->installLegacySchema(FALSE);
    $schema = $this->container->get('database')->schema();
    $schema->addIndex('oauth2_device_code', 'user_code', ['client_id'], [
      'fields' => ['client_id' => ['type' => 'varchar', 'length' => 128]],
    ]);
    $before = $this->snapshotRows();
    try {
      simple_oauth_device_flow_update_10001();
      $this->fail('A conflicting index must stop the update.');
    }
    catch (UpdateException $exception) {
      $this->assertStringContainsString('index conflicts', $exception->getMessage());
    }
    $this->assertSame($before, $this->snapshotRows());
    $this->assertTrue($schema->indexExists('oauth2_device_code', 'user_code'));
  }

  /**
   * Tests the module installer creates entity-owned tables and indexes.
   *
   * Needs: the module enabled by doLegacyUpdatePreservesRows().
   * Leaves: the module installed with its configuration, no device codes,
   * and the installed settings in $defaultSettings.
   */
  protected function doModuleInstallerCreatesSchema(): void {
    // Remove the legacy table and the module, so the installer runs in full.
    $this->dropDeviceCodeStorage();
    $this->disableModules(['simple_oauth_device_flow']);
    $this->container->get('module_installer')->install(['simple_oauth_device_flow']);
    $schema = $this->container->get('database')->schema();
    foreach (['client_id', 'expires_at', 'user_id'] as $index) {
      $this->assertTrue($schema->indexExists('oauth2_device_code', $index), $index);
    }
    $this->assertTrue($schema->tableExists('oauth2_device_code__scopes'));
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $values = [
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'schema-client',
      'created_at' => 100,
      'expires_at' => 200,
      'authorized' => FALSE,
    ];
    $first = $storage->create(['device_code' => 'first'] + $values);
    $first->save();
    try {
      $storage->create(['device_code' => 'second'] + $values)->save();
      $this->fail('Duplicate user codes must be rejected by storage.');
    }
    catch (EntityStorageException) {
      $this->assertSame(1, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    }
    $first->delete();
    $this->defaultSettings = $this->config('simple_oauth_device_flow.settings')->getRawData();
  }

  /**
   * Tests the installed table keeps the former hook's required columns.
   *
   * Needs: the installed module and no device codes.
   * Leaves: nothing that later helpers use.
   */
  protected function doDeviceCodeColumnsRejectNull(): void {
    $database = $this->container->get('database');
    foreach (['user_code', 'client_id', 'created_at', 'expires_at'] as $column) {
      $values = [
        'device_code' => 'required-' . $column,
        'user_code' => 'BCDF-GHJK',
        'client_id' => 'required-client',
        'created_at' => 100,
        'expires_at' => 200,
        'langcode' => 'en',
      ];
      $values[$column] = NULL;
      try {
        $database->insert('oauth2_device_code')->fields($values)->execute();
        $this->fail('The required ' . $column . ' must reject NULL.');
      }
      catch (IntegrityConstraintViolationException) {
        $this->assertSame(0, (int) $database->select('oauth2_device_code')->countQuery()->execute()->fetchField());
      }
    }
  }

  /**
   * Tests the status report entries of an installed module.
   *
   * Needs: the module installed with its configuration.
   * Leaves: nothing changed.
   */
  private function doRuntimeRequirementsReportInstalledModule(): void {
    require_once $this->root . '/core/includes/install.inc';
    $this->container->get('module_handler')->loadInclude('simple_oauth_device_flow', 'install');

    $descriptions = array_map(
      static fn(array $requirement): string => (string) $requirement['description'],
      simple_oauth_device_flow_requirements('runtime'),
    );

    $this->assertSame([
      'simple_oauth_device_flow_schema' => 'Database schema is properly installed.',
      'simple_oauth_device_flow_config' => 'Configuration is properly installed.',
    ], $descriptions);
  }

  /**
   * Tests install, cron and uninstall hooks log without request data.
   *
   * Needs: the installed module.
   * Leaves: deleted module settings, which resetScenario() restores.
   */
  protected function doLifecycleHooksLogWithoutRequestData(): void {
    $this->resetScenario();
    $records = [];
    $logger = $this->createMock(LoggerInterface::class);
    $logger->method('log')->willReturnCallback(static function ($level, $message, array $context = []) use (&$records): void {
      $records[] = ['message' => (string) $message, 'context' => $context];
    });
    $this->container->get('simple_oauth_device_flow.logger_factory')->addLogger($logger);
    $module_handler = $this->container->get('module_handler');
    $module_handler->loadInclude('simple_oauth_device_flow', 'install');
    $module_handler->loadInclude('simple_oauth_device_flow', 'module');
    $request = Request::create('https://example.org/oauth/device', 'GET', ['user_code' => 'BCDF-GHJK']);
    $request->headers->set('Referer', $request->getUri());
    $stack = $this->container->get('request_stack');
    $stack->push($request);

    \simple_oauth_device_flow_install(FALSE);
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $storage->create([
      'device_code' => 'expired-log-context-fixture',
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'lifecycle-client',
      'created_at' => time() - 600,
      'expires_at' => time() - 5,
      'authorized' => FALSE,
    ])->save();
    \simple_oauth_device_flow_cron();
    $this->assertNull($storage->load('expired-log-context-fixture'));
    \simple_oauth_device_flow_uninstall(FALSE);
    $serialized = json_encode($records, JSON_THROW_ON_ERROR);
    foreach (['installed successfully', 'Cron cleanup:', 'uninstalled successfully'] as $event) {
      $this->assertStringContainsString($event, $serialized);
    }
    $this->assertStringNotContainsString('BCDF-GHJK', $serialized);
    foreach ($records as $record) {
      $this->assertSame('', $record['context']['request_uri']);
      $this->assertSame('', $record['context']['referer']);
    }
    $this->assertSame($request, $stack->getCurrentRequest());
    $stack->pop();
  }

  /**
   * Tests issuance and decision logs omit credentials and request data.
   *
   * Needs: users 7 and 8 from setUp().
   * Leaves: dblog enabled, and the issuance client.
   */
  protected function doIssuanceAndDecisionLogsOmitCredentials(): void {
    $this->resetScenario();
    $this->enableModules(['dblog']);
    $this->installSchema('dblog', ['watchdog']);
    // An absent lifetime falls back to the default.
    $this->config('simple_oauth_device_flow.settings')
      ->clear('device_code_lifetime')->save();
    $settings = new DeviceFlowSettingsService($this->container->get('config.factory'), $this->container->get('path.validator'));
    $this->assertSame(1800, $settings->getDeviceCodeExpiration());
    $this->config('simple_oauth_device_flow.settings')
      ->set('device_code_lifetime', 143)->save();

    $records = [];
    $logger = $this->createMock(LoggerInterface::class);
    $logger->method('log')->willReturnCallback(static function ($level, $message, array $context = []) use (&$records): void {
      $records[] = ['message' => (string) $message, 'context' => $context];
    });
    $this->container->get('simple_oauth_device_flow.logger_factory')->addLogger($logger);
    $consumer = Consumer::create([
      'label' => 'Device coverage client',
      'client_id' => 'device-coverage-client',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
      'redirect' => ['https://example.org/callback'],
    ]);
    $consumer->save();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $request = Request::create('https://example.org/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'client_secret' => 'device-secret-sentinel',
      'registration_access_token' => 'device-token-sentinel',
      'scope' => self::REQUEST_SCOPE,
    ]);
    $this->container->get('request_stack')->push($request);
    $controller = DeviceAuthorizationController::create($this->container);
    $response = $controller->authorize($request);
    $this->assertSame(200, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame(143, $data['expires_in']);
    $this->assertFalse($repository->isDeviceCodeRevoked($data['device_code']));

    // Anonymous users go to the login form, and the request stays unchanged.
    $anonymous_request = Request::create('https://example.org/oauth/device', 'GET', [
      'user_code' => $data['user_code'],
    ]);
    $anonymous_uri = $anonymous_request->getUri();
    $anonymous_request->headers->set('Referer', $anonymous_uri);
    $this->container->get('request_stack')->push($anonymous_request);
    $login_response = DeviceVerificationController::create($this->container)
      ->form($anonymous_request);
    $this->assertSame(302, $login_response->getStatusCode());
    $this->assertStringContainsString('/user/login?', $login_response->getTargetUrl());
    $login_query = [];
    parse_str((string) parse_url($login_response->getTargetUrl(), PHP_URL_QUERY), $login_query);
    $this->assertSame($anonymous_request->getRequestUri(), $login_query['destination']);
    $this->assertSame($anonymous_request, $this->container->get('request_stack')->getCurrentRequest());
    $this->assertSame($anonymous_uri, $anonymous_request->getUri());
    $this->assertSame($anonymous_uri, $anonymous_request->headers->get('Referer'));
    $this->container->get('request_stack')->pop();

    // The verification form is not cached, and other channels keep request
    // data.
    $this->container->get('current_user')->setAccount($this->deviceApprover(7));
    $verification_request = Request::create('https://example.org/oauth/device', 'GET', [
      'user_code' => $data['user_code'],
    ]);
    $verification_request->headers->set('Referer', $verification_request->getUri());
    $verification_uri = $verification_request->getUri();
    $verification_request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($verification_request);
    $verification_form = DeviceVerificationController::create($this->container)
      ->form($verification_request);
    $this->assertSame($data['user_code'], $verification_form['user_code']['#default_value']);
    $this->assertSame(0, $verification_form['#cache']['max-age']);
    $this->assertContains('user', $verification_form['#cache']['contexts']);
    $this->assertContains('url.query_args:user_code', $verification_form['#cache']['contexts']);
    $this->container->get('renderer')->renderRoot($verification_form);
    $assets = AttachedAssets::createFromRenderArray($verification_form);
    $libraries = $this->container->get('library.dependency_resolver')->getLibrariesWithDependencies($assets->getLibraries());
    $this->assertNotContains('simple_oauth_device_flow/device_verification', $libraries);
    $this->assertSame($verification_request, $this->container->get('request_stack')->getCurrentRequest());
    $this->assertSame($verification_uri, $verification_request->getUri());
    $this->assertSame($verification_uri, $verification_request->headers->get('Referer'));
    $unrelated_records = [];
    $unrelated_logger = $this->createMock(LoggerInterface::class);
    $unrelated_logger->method('log')->willReturnCallback(static function ($level, $message, array $context = []) use (&$unrelated_records): void {
      $unrelated_records[] = $context;
    });
    $this->container->get('logger.factory')->addLogger($unrelated_logger);
    $this->container->get('logger.factory')->get('unrelated')->info('Unrelated logging remains unchanged.');
    $this->assertSame($verification_uri, $unrelated_records[0]['request_uri']);
    $this->assertSame($verification_uri, $unrelated_records[0]['referer']);
    $this->container->get('request_stack')->pop();

    // Approve the first code, expire it, then deny a second code.
    $form_object = DeviceVerificationForm::create($this->container);
    $form = [];
    $state = (new FormState())->setValue('user_code', $data['user_code']);
    $form_object->validateForm($form, $state);
    $form_object->submitForm($form, $state);
    $state->setRebuild(FALSE);
    $form_object->validateForm($form, $state);
    $form_object->submitForm($form, $state);
    $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->resetCache();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $approved */
    $approved = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $this->assertTrue($approved->getUserApproved());
    $approved->setExpiryDateTime(new \DateTimeImmutable());
    $approved->save();
    $this->assertTrue($repository->isDeviceCodeRevoked($data['device_code']));

    $denial_response = $controller->authorize($request);
    $denial_data = json_decode($denial_response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $denial_state = (new FormState())->setValue('user_code', $denial_data['user_code']);
    $form_object->validateForm($form, $denial_state);
    $form_object->submitForm($form, $denial_state);
    $form_object->validateForm($form, $denial_state);
    $form_object->submitDeny($form, $denial_state);

    $backend_records = $this->container->get('database')->select('watchdog', 'w')
      ->fields('w', ['message', 'variables', 'location', 'referer'])
      ->condition('type', 'simple_oauth_device_flow')->execute()->fetchAll();
    $this->assertNotEmpty($backend_records, 'Tagged backends receive device events.');
    foreach ($backend_records as $record) {
      $this->assertSame('', $record->location);
      $this->assertSame('', $record->referer);
    }
    foreach ($records as $record) {
      $this->assertSame('simple_oauth_device_flow', $record['context']['channel']);
      $this->assertSame('', $record['context']['request_uri']);
      $this->assertSame('', $record['context']['referer']);
    }
    $serialized = json_encode([$records, $backend_records], JSON_THROW_ON_ERROR);
    $credentials = [
      'device_code' => $data['device_code'],
      'user_code' => $data['user_code'],
      'denied_device_code' => $denial_data['device_code'],
      'denied_user_code' => $denial_data['user_code'],
      'client_secret' => 'device-secret-sentinel',
      'registration_access_token' => 'device-token-sentinel',
    ];
    $leaked = [];
    foreach ($credentials as $name => $credential) {
      if (str_contains($serialized, $credential)) {
        $leaked[] = $name;
      }
    }
    $this->assertSame([], $leaked, 'Credential values must stay out of logger messages and contexts.');
    foreach ([
      'Device code persisted',
      'Device authorization generated',
      'Device authorization successful',
      'Device authorized successfully',
      'Device verification form accessed',
      'Device authorization denied',
    ] as $event) {
      $this->assertStringContainsString($event, $serialized);
    }

    $this->container->get('request_stack')->pop();
  }

  /**
   * Tests per-user limiting persists across requests and expires.
   *
   * Needs: an empty flood table.
   * Leaves: users 11 and 12, the limiter client, and flood entries.
   */
  protected function doVerificationLimiterBlocksPerUser(): void {
    $this->resetScenario();
    $this->createDeviceClient('limiter-client');
    $user_storage = $this->container->get('entity_type.manager')->getStorage('user');
    foreach ([11, 12] as $id) {
      $user_storage->create([
        'uid' => $id,
        'name' => 'limiter-user-' . $id,
        'status' => 1,
        'roles' => [self::APPROVER_ROLE],
      ])->save();
    }
    $now = 1700000000;
    $time = $this->createMock(TimeInterface::class);
    $time->method('getRequestTime')->willReturnCallback(static fn(): int => $now);
    $request = Request::create('https://example.org/oauth/device');
    $request->setSession(new Session(new MockArraySessionStorage()));
    $stack = $this->container->get('request_stack');
    $stack->push($request);
    $account = $this->container->get('current_user');
    $account->setAccount($this->deviceApprover(11));
    $database = $this->container->get('database');

    for ($attempt = 0; $attempt < 3; $attempt++) {
      $this->container->set('flood', new DatabaseBackend($database, $stack, $time));
      $form_object = DeviceVerificationForm::create($this->container);
      $form = [];
      $state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
      $form_object->validateForm($form, $state);
      $this->assertStringContainsString('Invalid user code', (string) $state->getErrors()['user_code']);
    }
    $this->container->set('flood', new DatabaseBackend($database, $stack, $time));
    $blocked_form = DeviceVerificationForm::create($this->container);
    $form = [];
    $blocked_state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
    $blocked_form->validateForm($form, $blocked_state);
    $this->assertStringContainsString('Too many failed verification attempts', (string) $blocked_state->getErrors()['user_code']);
    $this->assertArrayHasKey('rate_limit', $blocked_form->buildForm([], new FormState()));
    $controller = DeviceVerificationController::create($this->container);
    $this->assertArrayHasKey('rate_limit', $controller->form($request));
    $this->assertArrayHasKey('rate_limit', $controller->verify($request));

    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $device = $storage->create([
      'device_code' => 'opaque-limiter-device-code',
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'limiter-client',
      'scopes' => [['scope_id' => $this->requestScopeId]],
      'created_at' => time(),
      'expires_at' => time() + 600,
      'authorized' => FALSE,
    ]);
    $device->save();
    $account->setAccount($this->deviceApprover(12));
    $this->assertArrayHasKey('user_code', DeviceVerificationForm::create($this->container)->buildForm([], new FormState()));
    $other_state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
    DeviceVerificationForm::create($this->container)->validateForm($form, $other_state);
    $this->assertSame([], $other_state->getErrors());
    $account->setAccount($this->deviceApprover(11));
    $now += 3600;
    $expired_time = $this->createMock(TimeInterface::class);
    $expired_time->method('getRequestTime')->willReturn($now);
    $this->container->set('flood', new DatabaseBackend($database, $stack, $expired_time));
    $this->assertArrayHasKey('user_code', DeviceVerificationForm::create($this->container)->buildForm([], new FormState()));
    $after_window = DeviceVerificationForm::create($this->container);
    $valid_state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
    $after_window->validateForm($form, $valid_state);
    $this->assertSame([], $valid_state->getErrors());
    $after_window->submitForm($form, $valid_state);
    $after_window->validateForm($form, $valid_state);
    $after_window->submitForm($form, $valid_state);
    $storage->resetCache([$device->id()]);
    $approved = $storage->load($device->id());
    $this->assertInstanceOf(DeviceCode::class, $approved);
    $this->assertTrue($approved->getUserApproved());
    $this->assertSame('11', $approved->getUserIdentifier());
    $this->assertSame(3, (int) $database->select('flood', 'f')->countQuery()->execute()->fetchField());
    $stack->pop();
  }

  /**
   * Tests verification URIs with an empty stack and ordinary HTTP requests.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doVerificationUriFollowsRequestContext(): void {
    $this->resetScenario();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->create();
    $stack = $this->container->get('request_stack');
    $requests = [];
    while ($request = $stack->pop()) {
      $requests[] = $request;
    }
    try {
      $expected = Url::fromRoute('simple_oauth_device_flow.device_verification_form', [], ['absolute' => TRUE])->toString();
      $this->assertSame($expected, $device->getVerificationUri());
      foreach (['https://example.org/unrelated/path', 'http://example.org:8081/base/other'] as $uri) {
        $request = Request::create($uri);
        $stack->push($request);
        try {
          $this->assertSame(Url::fromRoute('simple_oauth_device_flow.device_verification_form', [], ['absolute' => TRUE])->toString(), $device->getVerificationUri());
        }
        finally {
          $this->assertSame($request, $stack->pop());
        }
      }
      $this->assertNull($stack->getCurrentRequest());
      $this->assertSame($expected, $device->getVerificationUri());
    }
    finally {
      foreach (array_reverse($requests) as $request) {
        $stack->push($request);
      }
    }
  }

  /**
   * Tests confidential credentials before any device code is issued.
   *
   * Needs: no device codes.
   * Leaves: the public "confidential-device" client and device codes.
   */
  protected function doClientAuthenticationBeforeIssuance(): void {
    $this->resetScenario();
    $consumer = Consumer::create([
      'label' => 'Confidential device',
      'client_id' => 'confidential-device',
      'confidential' => TRUE,
      'secret' => 'correct-device-secret',
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $controller = DeviceAuthorizationController::create($this->container);
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    foreach (['client_id', 'client_secret'] as $parameter) {
      $parameters = [
        'client_id' => $consumer->getClientId(),
        'client_secret' => 'correct-device-secret',
      ];
      $parameters[$parameter] = ['invalid'];
      $request = Request::create('/oauth/device_authorization', 'POST', $parameters);
      $response = $controller->authorize($request);
      $this->assertSame(400, $response->getStatusCode());
      $this->assertSame('invalid_request', json_decode($response->getContent(), TRUE)['error']);
      $this->assertSame(0, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    }
    $request = Request::create('/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'client_secret' => 'correct-device-secret',
    ]);
    $request->query->set('client_id', ['invalid']);
    $response = $controller->authorize($request);
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_request', json_decode($response->getContent(), TRUE)['error']);
    $this->assertSame(0, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    foreach ([NULL, 'wrong-device-secret'] as $secret) {
      $parameters = ['client_id' => $consumer->getClientId()];
      if ($secret !== NULL) {
        $parameters['client_secret'] = $secret;
      }
      $response = $controller->authorize(Request::create('/oauth/device_authorization', 'POST', $parameters));
      $this->assertSame('invalid_client', json_decode($response->getContent(), TRUE)['error']);
      $this->assertSame(0, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    }
    $response = $controller->authorize(Request::create('/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'client_secret' => 'correct-device-secret',
      'scope' => self::REQUEST_SCOPE,
    ]));
    $this->assertSame(200, $response->getStatusCode());
    $request = Request::create('/oauth/device_authorization', 'POST', ['scope' => self::REQUEST_SCOPE]);
    $request->headers->set('Authorization', 'Basic ' . base64_encode('confidential-device:correct-device-secret'));
    $this->assertSame(200, $controller->authorize($request)->getStatusCode());
    $request->headers->set('Authorization', 'Basic ' . base64_encode('confidential-device:wrong-device-secret'));
    $this->assertSame('invalid_client', json_decode($controller->authorize($request)->getContent(), TRUE)['error']);

    $consumer->set('confidential', FALSE)->set('secret', NULL)->save();
    $this->assertSame(200, $controller->authorize(Request::create('/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'scope' => self::REQUEST_SCOPE,
    ]))->getStatusCode());
  }

  /**
   * Tests public scope names resolve to IDs while legacy values still load.
   *
   * Needs: no device codes.
   * Leaves: the "user:auth:login" scope and the "scope-device" client.
   */
  protected function doScopeNamesResolveBeforePersistence(): void {
    $this->resetScenario();
    /** @var \Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface $scope */
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'user:auth:login',
      'description' => 'Sign in',
    ]);
    $scope->save();
    $consumer = Consumer::create([
      'label' => 'Scope client',
      'client_id' => 'scope-device',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $controller = DeviceAuthorizationController::create($this->container);
    $request = Request::create('/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'scope' => 'user:auth:login',
    ]);
    $response = $controller->authorize($request);
    $this->assertSame(200, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $this->assertSame('user_auth_login', $device->get('scopes')->getValue()[0]['scope_id']);
    $this->assertSame('user:auth:login', $device->getScopes()[0]->getIdentifier());
    $device->set('scopes', [['scope_id' => 'user:auth:login']]);
    $this->assertSame('user:auth:login', $device->getScopes()[0]->getIdentifier());
    $device->addScope(new ScopeEntity($scope));
    $this->assertSame([
      ['scope_id' => 'user:auth:login'],
      ['scope_id' => 'user_auth_login'],
    ], $device->get('scopes')->getValue());
    foreach (['unknown-scope', 'user_auth_login'] as $invalid_scope) {
      $request->request->set('scope', $invalid_scope);
      $response = $controller->authorize($request);
      $this->assertSame(400, $response->getStatusCode());
      $this->assertSame('invalid_scope', json_decode($response->getContent(), TRUE)['error']);
      $this->assertSame(1, $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute());
    }
  }

  /**
   * Tests a device code stores each requested scope one time.
   *
   * Needs: the installed module.
   * Leaves: the "example:read" and "example:write" scopes.
   */
  protected function doRepeatedScopeNamesAreStoredOnce(): void {
    $this->resetScenario();
    $scope_storage = $this->container->get('entity_type.manager')->getStorage('oauth2_scope');
    foreach (['example:read', 'example:write'] as $name) {
      $scope_storage->create(['name' => $name, 'description' => $name])->save();
    }
    $consumer = Consumer::create([
      'label' => 'Repeated scope client',
      'client_id' => 'repeated-scope-device',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $names = [...array_fill(0, 300, 'example:read'), 'example:write', 'example:read', 'example:write'];
    $response = DeviceAuthorizationController::create($this->container)->authorize(Request::create('/oauth/device_authorization', 'POST', [
      'client_id' => $consumer->getClientId(),
      'scope' => implode(' ', $names),
    ]));
    $this->assertSame(200, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $this->container->get('simple_oauth_device_flow.device_code_repository')->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $this->assertSame([
      ['scope_id' => 'example_read'],
      ['scope_id' => 'example_write'],
    ], $device->get('scopes')->getValue());
  }

  /**
   * Tests raw scope shape validation and parameter precedence.
   *
   * Needs: the installed module.
   * Leaves: the "shape:read" scope and device codes.
   */
  protected function doScopeParameterShapesAndPrecedence(): void {
    $this->resetScenario();
    $this->createDeviceClient('scope-shape-client');
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'shape:read',
      'description' => 'Read',
    ]);
    $scope->save();
    $controller = DeviceAuthorizationController::create($this->container);
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    foreach (['query', 'request', 'attributes'] as $bag) {
      foreach ([[], ['shape:read'], new \stdClass(), NULL, 1, 1.5, FALSE] as $invalid) {
        $request = Request::create('https://example.org/oauth/device_authorization', 'POST', ['client_id' => 'scope-shape-client']);
        if ($bag === 'attributes') {
          $request->attributes->set('scope', $invalid);
        }
        else {
          // Internal callers can construct raw bags containing object values.
          $request->{$bag} = new InputBag(['scope' => $invalid] + $request->{$bag}->all());
        }
        $before = $storage->getQuery()->accessCheck(FALSE)->count()->execute();
        $response = $controller->authorize($request);
        $this->assertSame(400, $response->getStatusCode(), $bag . ' must reject scope values that are not strings.');
        $this->assertSame('invalid_request', json_decode($response->getContent(), TRUE)['error']);
        $this->assertSame($before, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
      }
    }
    $request = Request::create('https://example.org/oauth/device_authorization', 'POST', ['client_id' => 'scope-shape-client']);
    $request->attributes->set('scope', 'shape:read');
    $request->query->set('scope', ['bad']);
    $request->request->set('scope', ['bad']);
    $response = $controller->authorize($request);
    $this->assertSame(200, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
    $entity = $storage->load(DeviceCode::hashDeviceCode($data['device_code']));
    $this->assertCount(1, $entity->getScopes());
  }

  /**
   * Tests explicit verification URIs survive the League entity contract.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doSuppliedVerificationUriIsRetained(): void {
    $this->resetScenario();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->create();
    $device->setUserCode('BCDF-GHJK');
    $device->setVerificationUri('https://example.org/base/device?language=en');
    $this->assertSame('https://example.org/base/device?language=en', $device->getVerificationUri());
    $this->assertSame('https://example.org/base/device?language=en&user_code=BCDF-GHJK', $device->getVerificationUriComplete());
  }

  /**
   * Tests controller and plugin eligibility and authentication for aliases.
   *
   * Needs: the installed module.
   * Leaves: the "eligibility-client" client and device codes.
   */
  protected function doDeviceGrantEligibility(): void {
    $this->resetScenario();
    $consumer = Consumer::create([
      'label' => 'Grant eligibility',
      'client_id' => 'eligibility-client',
      'confidential' => TRUE,
      'secret' => 'eligibility-secret',
      'grant_types' => [DeviceGrantType::CANONICAL],
    ]);
    $consumer->save();
    $controller = DeviceAuthorizationController::create($this->container);
    $plugin = $this->container->get('plugin.manager.oauth2_grant.processor')->createInstance(DeviceGrantType::CANONICAL);
    $this->assertSame(DeviceGrantType::CANONICAL, $plugin->getGrantType($consumer)->getIdentifier());
    foreach ([
      [DeviceGrantType::CANONICAL],
      [DeviceGrantType::LEGACY],
      [DeviceGrantType::LEGACY, DeviceGrantType::CANONICAL],
      ['authorization_code'],
    ] as $grants) {
      $consumer->set('grant_types', $grants)->save();
      $eligible = $grants !== ['authorization_code'];
      $request = Request::create('/oauth/device_authorization', 'POST', [
        'client_id' => 'eligibility-client',
        'client_secret' => 'wrong-secret',
        'scope' => self::REQUEST_SCOPE,
      ]);
      $this->assertSame('invalid_client', json_decode($controller->authorize($request)->getContent(), TRUE)['error']);
      $request->request->set('client_secret', 'eligibility-secret');
      $response = $controller->authorize($request);
      $this->assertSame($eligible ? 200 : 400, $response->getStatusCode());
      if (!$eligible) {
        $this->assertSame('unauthorized_client', json_decode($response->getContent(), TRUE)['error']);
      }
      $this->assertSame($grants, array_column($consumer->get('grant_types')->getValue(), 'value'));
    }
  }

  /**
   * Tests a retained polling snapshot cannot undo a terminal revocation.
   *
   * Needs: no device codes.
   * Leaves: a revoked device code.
   */
  protected function doStalePollingCannotUndoRevocation(): void {
    $this->resetScenario();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $repository->getStorage()->create([
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'poll-client',
      'expires_at' => time() + 600,
    ]);
    $device->setIdentifier('stale-poll-device');
    $device->save();
    $snapshot = clone $device;
    // Revocation takes the raw device code. Storage state shows whether it
    // found the code, because a missing code also counts as revoked.
    $repository->revokeDeviceCode('stale-poll-device');
    $snapshot->setLastPolledAt(new \DateTimeImmutable());
    $repository->persistDeviceCode($snapshot);
    $repository->getStorage()->resetCache();
    $this->assertTrue($this->loadDeviceCode($device->id())->isRevoked());
    $this->container->get('simple_oauth_device_flow.device_code_service')->validatePollingInterval(clone $device);
    $repository->getStorage()->resetCache();
    $this->assertTrue($this->loadDeviceCode($device->id())->isRevoked());
  }

  /**
   * Tests the review step escapes client and scope data before consent.
   *
   * Also tests that a second, stale decision cannot replace the first one.
   *
   * Needs: users 7 and 8 from setUp().
   * Leaves: the "consent:login" scope and decided device codes.
   */
  protected function doConfirmationEscapesAndRejectsStaleDecisions(): void {
    $this->resetScenario();
    $consumer = Consumer::create([
      'label' => '<script>client</script>',
      'client_id' => 'consent-client',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'consent:login',
      'description' => '<script>scope</script>',
    ]);
    $scope->save();
    $client = $this->container->get('simple_oauth.repositories.client')->getClientEntity('consent-client');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $account = $this->container->get('current_user');
    $account->setAccount($this->deviceApprover(7));
    $request = Request::create('https://example.org/oauth/device');
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
    foreach ([FALSE, TRUE] as $approved) {
      $data = $service->generateDeviceAuthorization($client, 'consent:login');
      $form_object = DeviceVerificationForm::create($this->container);
      $form = [];
      $first = (new FormState())->setValue('user_code', $data['user_code']);
      $second = (new FormState())->setValue('user_code', $data['user_code']);
      foreach ([$first, $second] as $state) {
        $form_object->validateForm($form, $state);
        $this->assertSame([], $state->getErrors());
        $form_object->submitForm($form, $state);
        $this->assertTrue($state->isRebuilding());
      }
      $pending = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
      $this->assertFalse($pending->getUserApproved());
      $this->assertNull($pending->getUserIdentifier());
      $confirmation = $form_object->buildForm([], $first);
      $rendered = (string) $this->container->get('renderer')->renderRoot($confirmation);
      $this->assertStringContainsString('&lt;script&gt;client&lt;/script&gt;', $rendered);
      $this->assertStringContainsString('consent-client', $rendered);
      $this->assertStringContainsString('consent:login', $rendered);
      $this->assertStringContainsString('&lt;script&gt;scope&lt;/script&gt;', $rendered);
      $this->assertStringNotContainsString('<script>', $rendered);
      $this->assertSame(0, $confirmation['#cache']['max-age']);
      $form_object->validateForm($form, $first);
      $form_object->validateForm($form, $second);
      // Both requests validate pending state before saving a decision.
      if ($approved) {
        $form_object->submitForm($form, $first);
      }
      else {
        $form_object->submitDeny($form, $first);
      }
      $account->setAccount($this->deviceApprover(8));
      if ($approved) {
        $form_object->submitDeny($form, $second);
      }
      else {
        $form_object->submitForm($form, $second);
      }
      $repository->getStorage()->resetCache();
      $decided = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
      $this->assertSame($approved, $decided->getUserApproved());
      $this->assertSame('7', $decided->getUserIdentifier());
      $account->setAccount($this->deviceApprover(7));
    }
    $this->container->get('request_stack')->pop();
  }

  /**
   * Tests a transition reloads after the lock and keeps earlier decisions.
   *
   * Needs: users 7 and 8 from setUp().
   * Leaves: the "locked-client" client and a decided device code.
   */
  protected function doTransitionReloadsAfterLock(): void {
    $this->resetScenario();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $storage = $repository->getStorage();
    $this->createDeviceClient('locked-client');
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $storage->create([
      'device_code' => 'locked-device',
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'locked-client',
      'scopes' => [['scope_id' => $this->requestScopeId]],
      'expires_at' => time() + 600,
    ]);
    $device->save();
    $snapshot = clone $device;
    $repository->decide($device->id(), '7', TRUE);
    $snapshot->setLastPolledAt(new \DateTimeImmutable());
    $repository->persistDeviceCode($snapshot);
    $this->container->get('simple_oauth_device_flow.device_code_service')->validatePollingInterval($snapshot);
    $storage->resetCache();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $approved */
    $approved = $storage->load($device->id());
    $this->assertTrue($approved->getUserApproved());
    $this->assertSame('7', $approved->getUserIdentifier());
    $this->assertNotNull($approved->getLastPolledAt());
    $poll_time = time() + 10;
    $clock = $this->createMock(TimeInterface::class);
    $clock->method('getCurrentTime')->willReturn($poll_time);
    $legacy_service = new DeviceCodeService(
      $repository,
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $clock,
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      NULL,
      $this->container->get('state'),
      $this->container->get('lock'),
    );
    $poll_snapshot = clone $device;
    $this->assertSame(['valid' => TRUE], $legacy_service->validatePollingInterval($poll_snapshot));
    $this->assertSame($poll_time, $poll_snapshot->getLastPolledAt()->getTimestamp());
    $storage->resetCache();
    $this->assertSame('7', $this->loadDeviceCode($device->id())->getUserIdentifier());
    // A stale decision snapshot must not replace an approved user.
    $snapshot->setUserIdentifier('8');
    $snapshot->setUserApproved(FALSE);
    try {
      $repository->persistDeviceCode($snapshot);
      $this->fail('A stale repository decision must be rejected.');
    }
    catch (\RuntimeException) {
      $storage->resetCache();
      $this->assertSame('7', $this->loadDeviceCode($device->id())->getUserIdentifier());
    }
    // Simulate another request committing just before this lock is acquired.
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->expects($this->once())->method('acquire')->willReturnCallback(function (string $name) use ($device): bool {
      $this->assertSame('simple_oauth_device_flow:' . hash('sha256', $device->id()), $name);
      $this->container->get('database')->update('oauth2_device_code')
        ->fields(['authorized' => 0, 'user_id' => NULL, 'authorized_at' => time()])
        ->condition('device_code', $device->id())->execute();
      return TRUE;
    });
    $lock->expects($this->once())->method('release');
    $reloading = new DeviceCodeRepository(
      $this->container->get('entity_type.manager'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.client'),
      $lock,
      $this->container->get('datetime.time'),
    );
    try {
      $reloading->decide($device->id(), '8', TRUE);
      $this->fail('A decision on a record decided under the lock must throw DomainException.');
    }
    catch (\DomainException) {
      $this->addToAssertionCount(1);
    }
  }

  /**
   * Tests expired codes and unavailable locks reject decisions.
   *
   * Needs: no device codes.
   * Leaves: an expired device code.
   */
  protected function doExpiredAndLockedDecisionsFailClosed(): void {
    $this->resetScenario();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $storage = $repository->getStorage();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $device */
    $device = $storage->create([
      'device_code' => 'unavailable-device',
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'unavailable-client',
      'expires_at' => time() - 1,
    ]);
    $device->save();
    try {
      $repository->decide($device->id(), '7', TRUE);
      $this->fail('Expired codes must not be approved.');
    }
    catch (\DomainException) {
      $this->assertNull($this->loadDeviceCode($device->id())->getUserIdentifier());
    }
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->expects($this->once())->method('acquire')->willReturn(FALSE);
    $lock->expects($this->never())->method('release');
    $locked = new DeviceCodeRepository(
      $this->container->get('entity_type.manager'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.client'),
      $lock,
      $this->container->get('datetime.time'),
    );
    try {
      $locked->decide($device->id(), '7', TRUE);
      $this->fail('An unavailable lock must throw RuntimeException.');
    }
    catch (\RuntimeException) {
      $this->addToAssertionCount(1);
    }
  }

  /**
   * Tests Form API submissions require review, CSRF and the bound request.
   *
   * Needs: user 7 from setUp().
   * Leaves: the "form-api-client" client and device codes.
   */
  protected function doFormApiReviewBindingAndCsrf(): void {
    $this->resetScenario();
    $consumer = Consumer::create([
      'label' => 'Form API client',
      'client_id' => 'form-api-client',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $client = $this->container->get('simple_oauth.repositories.client')->getClientEntity('form-api-client');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $first = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    $second = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    // Issued records survive unsafe replacement generation settings.
    $this->config('simple_oauth_device_flow.settings')->set('user_code_length', 6)
      ->set('user_code_charset', 'AB')->set('user_code_format', 'XXXXXX')
      ->set('device_code_lifetime', 1)->set('max_authorization_attempts', 1)->save();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $this->container->get('current_user')->setAccount($this->deviceApprover(7));
    $stack = $this->container->get('request_stack');
    $request = Request::create('https://example.org/oauth/device');
    $session = new Session(new MockArraySessionStorage());
    $request->setSession($session);
    $stack->push($request);
    $builder = $this->container->get('form_builder');
    $state = (new FormState())->disableRedirect();
    $form = $builder->buildForm(DeviceVerificationForm::class, $state);
    $input = [
      'form_id' => $form['#form_id'],
      'form_build_id' => $form['form_build_id']['#value'],
      'form_token' => $this->container->get('csrf_token')->get($form['#token']),
      'user_code' => $first['user_code'],
      'op' => 'Review request',
    ];
    $post = Request::create('https://example.org/oauth/device', 'POST', $input);
    $post->setSession($session);
    $stack->push($post);
    $review_state = (new FormState())->disableRedirect();
    $confirmation = $builder->buildForm(DeviceVerificationForm::class, $review_state);
    $this->assertSame([], $review_state->getErrors());
    $this->assertArrayHasKey('client', $confirmation);
    $this->assertNull($repository->getDeviceCodeEntityByDeviceCode($first['device_code'])->getUserIdentifier());
    $stack->pop();
    $input['form_build_id'] = $confirmation['form_build_id']['#value'];
    $input['user_code'] = $second['user_code'];
    $input['op'] = 'Authorize Device';
    $valid_token = $input['form_token'];
    $input['form_token'] = 'invalid-token';
    $invalid = Request::create('https://example.org/oauth/device', 'POST', $input);
    $invalid->setSession($session);
    $stack->push($invalid);
    $invalid_state = (new FormState())->disableRedirect();
    $builder->buildForm(DeviceVerificationForm::class, $invalid_state);
    $this->assertNotEmpty($invalid_state->getErrors());
    $this->assertNull($repository->getDeviceCodeEntityByDeviceCode($first['device_code'])->getUserIdentifier());
    $invalid_state->clearErrors();
    $stack->pop();
    $input['form_token'] = $valid_token;
    $approve = Request::create('https://example.org/oauth/device', 'POST', $input);
    $approve->setSession($session);
    $stack->push($approve);
    $approve_state = (new FormState())->disableRedirect();
    $builder->buildForm(DeviceVerificationForm::class, $approve_state);
    $this->assertSame([], $approve_state->getErrors());
    $repository->getStorage()->resetCache();
    $this->assertSame('7', $repository->getDeviceCodeEntityByDeviceCode($first['device_code'])->getUserIdentifier());
    $this->assertNull($repository->getDeviceCodeEntityByDeviceCode($second['device_code'])->getUserIdentifier());
    $stack->pop();
    $stack->pop();
  }

  /**
   * Tests unsupported League-only repositories fail verification safely.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doLeagueOnlyRepositoryFailsClosed(): void {
    $this->resetScenario();
    $form_object = new DeviceVerificationForm(
      $this->createMock(DeviceCodeRepositoryInterface::class),
      $this->container->get('simple_oauth_device_flow.device_code_service'),
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->deviceApprover(7),
      $this->createMock(LoggerInterface::class),
      $this->container->get('flood'),
      $this->container->get('simple_oauth_device_flow.settings'),
    );
    $form = [];
    $state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
    $form_object->validateForm($form, $state);
    $this->assertSame('Device verification is unavailable.', (string) $state->getErrors()['user_code']);
  }

  /**
   * Tests the combined public repository interface still verifies codes.
   *
   * Needs: the installed module.
   * Leaves: one flood entry for user 7.
   */
  protected function doCombinedRepositoryInterfaceVerifies(): void {
    $this->resetScenario();
    $repository = $this->createMock(DeviceVerificationRepositoryInterface::class);
    $repository->expects($this->exactly(2))->method('getDeviceCodeEntityByUserCode')->willReturn(NULL);
    $form_object = new DeviceVerificationForm(
      $repository, $this->container->get('simple_oauth_device_flow.device_code_service'),
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->deviceApprover(7), $this->createMock(LoggerInterface::class),
      $this->container->get('flood'), $this->container->get('simple_oauth_device_flow.settings'),
    );
    $form = [];
    $state = (new FormState())->setValue('user_code', 'BCDF-GHJK');
    $form_object->validateForm($form, $state);
    $this->assertStringContainsString('Invalid user code.', (string) $state->getErrors()['user_code']);
  }

  /**
   * Tests the form factory with only focused verification operations.
   *
   * Needs: the installed module.
   * Leaves: the "focused-client" client and a device code.
   */
  protected function doFocusedVerificationFactory(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('focused-client', 'Focused application');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $data = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
    $entity = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->load(DeviceCode::hashDeviceCode($data['device_code']));
    $entity->setClient($client);
    $this->container->get('request_stack')->push(Request::create('https://example.org/oauth/device'));
    $verification = $this->createMock(DeviceVerificationOperationsInterface::class);
    // Each validation checks both exact layouts to detect ambiguity, and the
    // review display reloads the request by its bound user code.
    $candidates = [];
    $verification->expects($this->exactly(5))->method('getDeviceCodeEntityByUserCode')
      ->willReturnCallback(static function (string $candidate) use ($entity, $data, &$candidates): ?DeviceCode {
        $candidates[] = $candidate;
        return $candidate === $data['user_code'] ? $entity : NULL;
      });
    $verification->expects($this->once())->method('decide')->with($entity->id(), '7', TRUE);
    $this->container->get('current_user')->setAccount($this->deviceApprover(7));
    $form_container = new ContainerBuilder();
    foreach ([
      'simple_oauth_device_flow.device_code_service',
      'simple_oauth_device_flow.user_code_generator',
      'current_user', 'logger.channel.simple_oauth_device_flow', 'flood',
      'simple_oauth_device_flow.settings',
    ] as $id) {
      $form_container->set($id, $this->container->get($id));
    }
    $form_container->set('simple_oauth_device_flow.verification_repository', $verification);
    $form_container->set('simple_oauth_device_flow.device_code_repository', $verification);
    $form_object = DeviceVerificationForm::create($form_container);
    $form = [];
    $state = (new FormState())->setValue('user_code', $data['user_code']);
    $form_object->validateForm($form, $state);
    $this->assertSame([], $state->getErrors());
    $form_object->submitForm($form, $state);
    $review = $form_object->buildForm([], $state);
    $this->assertSame('Focused application (focused-client)', $review['client']['#plain_text']);
    $state->setRebuild(FALSE);
    $form_object->validateForm($form, $state);
    $this->assertSame([], $state->getErrors());
    $raw = str_replace('-', '', $data['user_code']);
    $this->assertSame([$raw, $data['user_code'], $data['user_code'], $raw, $data['user_code']], $candidates);
    $form_object->submitForm($form, $state);
    $this->assertSame('simple_oauth_device_flow.device_verification_form', $state->getRedirect()->getRouteName());
    $this->container->get('request_stack')->pop();
  }

  /**
   * Tests malformed or huge raw verification input never reaches storage.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doVerificationInputBoundsBeforeLookup(): void {
    $this->resetScenario();
    $lookup = $this->createMock(DeviceVerificationOperationsInterface::class);
    $lookup->expects($this->never())->method('getDeviceCodeEntityByUserCode');
    $form_object = new DeviceVerificationForm(
      $lookup, $this->container->get('simple_oauth_device_flow.device_code_service'),
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->deviceApprover(7), $this->createMock(LoggerInterface::class),
      $this->container->get('flood'), $this->container->get('simple_oauth_device_flow.settings'),
    );
    foreach ([
      str_repeat(' ', 100000) . 'BCDF-GHJK',
      str_repeat('A', 33),
      str_repeat("\u{1F539}", 33),
      '',
      '---',
      '   ',
      [],
      NULL,
    ] as $input) {
      $this->container->get('flood')->clear('simple_oauth_device_flow.verification', '7');
      $state = (new FormState())->setValue('user_code', $input);
      $form = [];
      $form_object->validateForm($form, $state);
      $this->assertArrayHasKey('user_code', $state->getErrors());
      $state->clearErrors();
    }
  }

  /**
   * Tests bounded pending lookup across policy changes and ambiguous layouts.
   *
   * Needs: user 7 from setUp().
   * Leaves: malformed module settings and device codes.
   */
  protected function doPendingLookupIgnoresGenerationPolicy(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('continuity-client');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $issued = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $this->container->get('current_user')->setAccount($this->deviceApprover(7));
    $form = [];
    $config = $this->config('simple_oauth_device_flow.settings');
    foreach ([
      [
        'user_code_length' => 11,
        'user_code_charset' => '0123456789',
        'user_code_format' => 'XXXXXXXXXXX',
        'device_code_lifetime' => 7200,
        'max_authorization_attempts' => 10,
      ],
      [
        'user_code_length' => 6,
        'user_code_charset' => 'AB',
        'device_code_lifetime' => -1,
        'max_authorization_attempts' => [],
      ],
    ] as $changes) {
      foreach ($changes as $key => $value) {
        $config->set($key, $value);
      }
      // Raw storage avoids schema coercion of the deliberately malformed limit.
      $this->container->get('config.storage')->write('simple_oauth_device_flow.settings', $config->getRawData());
      $this->container->get('config.factory')->reset('simple_oauth_device_flow.settings');
      foreach ([
        $issued['user_code'],
        strtolower(str_replace('-', '', $issued['user_code'])),
        str_replace('-', '/', $issued['user_code']),
      ] as $input) {
        $state = (new FormState())->setValue('user_code', $input);
        DeviceVerificationForm::create($this->container)->validateForm($form, $state);
        $this->assertSame([], $state->getErrors());
        $this->assertSame(DeviceCode::hashDeviceCode($issued['device_code']), $state->getTemporaryValue('device_code_entity')->id());
      }
    }
    $storage = $repository->getStorage();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $original */
    $original = $storage->load(DeviceCode::hashDeviceCode($issued['device_code']));
    $raw = str_replace('-', '', $original->getUserCode());
    $duplicate = $original->createDuplicate();
    $duplicate->setIdentifier('ambiguous-layout');
    $duplicate->setUserCode($raw);
    $duplicate->save();
    $state = (new FormState())->setValue('user_code', $raw);
    DeviceVerificationForm::create($this->container)->validateForm($form, $state);
    $this->assertArrayHasKey('user_code', $state->getErrors());
    $state->clearErrors();
    $duplicate->delete();
    // A historic raw code remains authoritative, with a bounded dash variant.
    $original->setUserCode($raw);
    $original->save();
    $state = (new FormState())->setValue('user_code', strtolower($issued['user_code']));
    DeviceVerificationForm::create($this->container)->validateForm($form, $state);
    $this->assertSame([], $state->getErrors());
    $this->assertSame($original->id(), $state->getTemporaryValue('device_code_entity')->id());
    foreach (['ABABAB', str_repeat('Z', 32)] as $historic_code) {
      $historic = $original->createDuplicate();
      $historic->setIdentifier('historic-' . strlen($historic_code));
      $historic->setUserCode($historic_code);
      $historic->save();
      $state = (new FormState())->setValue('user_code', strtolower($historic_code));
      DeviceVerificationForm::create($this->container)->validateForm($form, $state);
      $this->assertSame([], $state->getErrors());
      $this->assertSame($historic->id(), $state->getTemporaryValue('device_code_entity')->id());
    }
  }

  /**
   * Tests custom formatter codes keep bounded exact pending lookup.
   *
   * Needs: user 7 from setUp().
   * Leaves: weak module settings and device codes.
   */
  protected function doCustomFormatterCodesStayVerifiable(): void {
    $cases = [
      'space separator' => [' ', 4],
      'four-byte separator' => ["\u{1F539}", 1],
    ];
    foreach ($cases as $case => [$separator, $group_size]) {
      $this->resetScenario();
      $client = $this->createDeviceClient('custom-format-' . $group_size);
      $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
      $settings = $this->container->get('simple_oauth_device_flow.settings');
      $logger = $this->container->get('simple_oauth_device_flow.logger_factory');
      $generator = new class($this->container->get('config.factory'), $repository, $logger) extends UserCodeGenerator {

        /**
         * The configured display separator.
         */
        public string $separator = ' ';

        /**
         * The number of significant characters per display group.
         */
        public int $groupSize = 4;

        /**
         * {@inheritdoc}
         */
        public function formatUserCode(string $rawCode): string {
          return implode($this->separator, str_split($rawCode, $this->groupSize));
        }

      };
      $generator->separator = $separator;
      $generator->groupSize = $group_size;
      $service = new DeviceCodeService(
        $repository,
        $generator,
        $settings,
        $this->container->get('datetime.time'),
        $logger,
        $this->container->get('simple_oauth.repositories.scope'),
        NULL,
        $this->container->get('state'),
        $this->container->get('lock'),
      );
      $issued = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
      $this->assertStringContainsString($separator, $issued['user_code'], "Case '$case': the code uses the separator.");
      $this->assertTrue($generator->validateCodeFormat($issued['user_code']), "Case '$case': the code has a valid format.");
      $this->assertLessThanOrEqual(32, mb_strlen($issued['user_code'], 'UTF-8'), "Case '$case': the code has at most 32 characters.");
      if ($group_size === 1) {
        $this->assertGreaterThan(32, strlen($issued['user_code']), "Case '$case': the code has more than 32 bytes.");
      }
      $form_object = new DeviceVerificationForm(
        $repository, $service, $generator, $this->deviceApprover(7),
        $logger->get('simple_oauth_device_flow'), $this->container->get('flood'), $settings,
      );
      $stack = $this->container->get('request_stack');
      $stack->push(Request::create('https://example.org/oauth/device', 'GET', ['user_code' => $issued['user_code']]));
      try {
        $built = $form_object->buildForm([], new FormState());
        $this->assertSame($issued['user_code'], $built['user_code']['#default_value'], "Case '$case': the form shows the issued code.");
      }
      finally {
        $stack->pop();
      }
      $form = [];
      foreach ([$issued['user_code'], str_replace($separator, '', $issued['user_code'])] as $input) {
        $state = (new FormState())->setValue('user_code', strtolower($input));
        $form_object->validateForm($form, $state);
        $this->assertSame([], $state->getErrors(), "Case '$case': issued custom formatting remains verifiable.");
        $this->assertSame(DeviceCode::hashDeviceCode($issued['device_code']), $state->getTemporaryValue('device_code_entity')->id(), "Case '$case': the input finds the issued code.");
      }
      // Exact historical output also survives replacing the formatter itself.
      $this->container->get('current_user')->setAccount($this->deviceApprover(7));
      $this->config('simple_oauth_device_flow.settings')->set('user_code_length', 6)->set('user_code_charset', 'AB')->save();
      $state = (new FormState())->setValue('user_code', $issued['user_code']);
      DeviceVerificationForm::create($this->container)->validateForm($form, $state);
      $this->assertSame([], $state->getErrors(), "Case '$case': the default form verifies the historical code.");
      $this->assertSame(DeviceCode::hashDeviceCode($issued['device_code']), $state->getTemporaryValue('device_code_entity')->id(), "Case '$case': the default form finds the issued code.");
    }
  }

  /**
   * Tests user code generation retries a collision through the lookup.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doUserCodeCollisionRetries(): void {
    $this->resetScenario();
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $logger_factory = $this->container->get('simple_oauth_device_flow.logger_factory');
    $lookup = $this->createMock(UserCodeLookupInterface::class);
    $lookup->expects($this->exactly(2))->method('getDeviceCodeEntityByUserCode')
      ->willReturnOnConsecutiveCalls($storage->create(), NULL);
    $generator = new UserCodeGenerator($this->container->get('config.factory'), $lookup, $logger_factory);
    $this->assertTrue($generator->validateCodeFormat($generator->generateUserCode()));
  }

  /**
   * Tests charset overrides keep their hook and satisfy the issuance policy.
   *
   * Needs: the installed module.
   * Leaves: a user code length of 11.
   */
  protected function doGeneratorCharsetExtensionPolicy(): void {
    $this->resetScenario();
    $this->config('simple_oauth_device_flow.settings')->set('user_code_length', 11)->save();
    $generator = new class($this->container->get('config.factory'), $this->container->get('simple_oauth_device_flow.user_code_lookup'), $this->container->get('simple_oauth_device_flow.logger_factory')) extends UserCodeGenerator {

      /**
       * {@inheritdoc}
       */
      protected function getCharset(): string {
        return '0123456789';
      }

    };
    $this->assertMatchesRegularExpression('/^[0-9]{11}$/D', $generator->generateUserCode());
    $weak = new class($this->container->get('config.factory'), $this->container->get('simple_oauth_device_flow.user_code_lookup'), $this->container->get('simple_oauth_device_flow.logger_factory')) extends UserCodeGenerator {

      /**
       * {@inheritdoc}
       */
      protected function getCharset(): string {
        return 'AB';
      }

    };
    try {
      $weak->generateUserCode();
      $this->fail('A weak charset override must throw RuntimeException.');
    }
    catch (\RuntimeException) {
      $this->addToAssertionCount(1);
    }
  }

  /**
   * Tests raw generation extensions cannot bypass unsafe settings.
   *
   * Needs: the installed module.
   * Leaves: weak module settings.
   */
  protected function doGeneratorRawExtensionPolicy(): void {
    $this->resetScenario();
    $this->config('simple_oauth_device_flow.settings')->set('user_code_length', 6)->set('user_code_charset', 'AB')->save();
    $generator = new class($this->container->get('config.factory'), $this->container->get('simple_oauth_device_flow.user_code_lookup'), $this->container->get('simple_oauth_device_flow.logger_factory')) extends UserCodeGenerator {

      /**
       * {@inheritdoc}
       */
      protected function generateRawUserCode(): string {
        throw new \LogicException('Unsafe settings must be rejected before this hook.');
      }

    };
    try {
      $generator->generateUserCode();
      $this->fail('Unsafe settings must throw UnexpectedValueException.');
    }
    catch (\UnexpectedValueException) {
      $this->addToAssertionCount(1);
    }
  }

  /**
   * Tests issuance validates settings before it calls a generator.
   *
   * Needs: no device codes.
   * Leaves: weak module settings.
   */
  protected function doLifecycleRejectsUnsafeGeneratorSettings(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('extension-policy-client');
    $this->config('simple_oauth_device_flow.settings')->set('user_code_length', 6)->set('user_code_charset', 'AB')->save();
    $generator = $this->createMock(UserCodeGenerator::class);
    $generator->expects($this->never())->method('generateUserCode');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $service = new DeviceCodeService(
      $repository,
      $generator,
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('datetime.time'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      NULL,
      $this->container->get('state'),
      $this->container->get('lock'),
    );
    try {
      $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
      $this->fail('Unsafe settings must stop issuance before any generator replacement.');
    }
    catch (\RuntimeException) {
      $this->assertSame(0, $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute());
    }
  }

  /**
   * Tests malformed subclass output cannot issue a shorter pending code.
   *
   * Needs: no device codes.
   * Leaves: nothing that later helpers use.
   */
  protected function doGeneratorRejectsMalformedOutput(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('malformed-output-client');
    $generator = new class($this->container->get('config.factory'), $this->container->get('simple_oauth_device_flow.user_code_lookup'), $this->container->get('simple_oauth_device_flow.logger_factory')) extends UserCodeGenerator {

      /**
       * The number of raw generation attempts.
       */
      public int $calls = 0;

      /**
       * {@inheritdoc}
       */
      protected function generateRawUserCode(): string {
        $this->calls++;
        return 'BCDF';
      }

    };
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $service = new DeviceCodeService(
      $repository,
      $generator,
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('datetime.time'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      NULL,
      $this->container->get('state'),
      $this->container->get('lock'),
    );
    try {
      $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
      $this->fail('Malformed generator output must not create a pending code.');
    }
    catch (\RuntimeException) {
      $this->assertSame(UserCodeGenerator::MAX_GENERATION_ATTEMPTS, $generator->calls);
      $this->assertSame(0, $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute());
    }
  }

  /**
   * Tests the issuance policy through schema, raw storage and overrides.
   *
   * Needs: the installed module.
   * Leaves: the "policy-client" client and device codes.
   */
  protected function doGenerationPolicyBoundaries(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('policy-client');
    $name = 'simple_oauth_device_flow.settings';
    $defaults = $this->config($name)->getRawData();
    $storage = $this->container->get('config.storage');
    $factory = $this->container->get('config.factory');
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $cases = [
      'packaged default strength' => [[], TRUE],
      'tiny space' => [['user_code_length' => 6, 'user_code_charset' => 'AB'], FALSE],
      'tiny budget still needs floor' => [
        [
          'user_code_length' => 6,
          'user_code_charset' => 'AB',
          'device_code_lifetime' => 1,
          'max_authorization_attempts' => 1,
        ],
        FALSE,
      ],
      'sufficient nondefault' => [['user_code_length' => 11, 'user_code_charset' => '0123456789'], TRUE],
      'exact budget' => [
        [
          'user_code_charset' => $alphabet,
          'max_authorization_attempts' => 256,
          'device_code_lifetime' => 3600,
        ],
        TRUE,
      ],
      'one attempt beyond budget' => [['user_code_charset' => $alphabet, 'max_authorization_attempts' => 257], FALSE],
      'second window' => [
        [
          'user_code_charset' => $alphabet,
          'max_authorization_attempts' => 128,
          'device_code_lifetime' => 3601,
        ],
        TRUE,
      ],
      'window rounding' => [
        [
          'user_code_charset' => $alphabet,
          'max_authorization_attempts' => 256,
          'device_code_lifetime' => 3601,
        ],
        FALSE,
      ],
      'default five attempts' => [['max_authorization_attempts' => 5], TRUE],
      'default six attempts' => [['max_authorization_attempts' => 6], FALSE],
      'large product' => [['max_authorization_attempts' => PHP_INT_MAX, 'device_code_lifetime' => PHP_INT_MAX], FALSE],
      'long lifetime' => [['device_code_lifetime' => 86400], FALSE],
      'zero lifetime' => [['device_code_lifetime' => 0], FALSE],
      'negative attempts' => [['max_authorization_attempts' => -1], FALSE],
      'zero attempts' => [['max_authorization_attempts' => 0], FALSE],
      'string lifetime' => [['device_code_lifetime' => '1800'], FALSE],
      'null lifetime' => [['device_code_lifetime' => NULL], FALSE],
      'array lifetime' => [['device_code_lifetime' => []], FALSE],
      'boolean attempts' => [['max_authorization_attempts' => TRUE], FALSE],
      'fractional length' => [['user_code_length' => 8.5], FALSE],
      'length bounds' => [['user_code_length' => 13], FALSE],
      'duplicate alphabet' => [['user_code_charset' => 'BCDFGHJKLMNPQRSTVWXZB'], FALSE],
      'lowercase alphabet' => [['user_code_charset' => 'abcdefghijklmnopqrstuvwxyz'], FALSE],
      'array alphabet' => [['user_code_charset' => []], FALSE],
      'oversized alphabet' => [['user_code_charset' => str_repeat('A', 10000)], FALSE],
      'empty charset legacy fallback' => [['user_code_charset' => ''], TRUE],
      'legacy excludes all fallback' => [
        [
          'user_code_charset' => '',
          'user_code_excluded_chars' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
        ],
        TRUE,
      ],
      'legacy weak exclusion' => [
        [
          'user_code_charset' => '',
          'user_code_excluded_chars' => 'CDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
        ],
        FALSE,
      ],
      'malformed exclusion' => [['user_code_charset' => '', 'user_code_excluded_chars' => []], FALSE],
    ];
    foreach ($cases as $case => [$changes, $valid]) {
      $data = $changes + $defaults;
      $typed = $this->container->get('config.typed')->createFromNameAndData($name, $data);
      $this->assertSame($valid, $typed->validate()->count() === 0, "Case '$case': typed schema enforces the issuance policy.");
      $storage->write($name, $data);
      $factory->reset($name);
      $this->assertIssuancePolicy($client, $valid, "Case '$case' (stored)");
      $this->assertSame($data, $storage->read($name), "Case '$case': runtime validation never rewrites configuration.");
      // Overrides in settings.php must pass the same runtime boundary.
      $storage->write($name, $defaults);
      $overrides = $GLOBALS['config'] ?? [];
      $GLOBALS['config'][$name] = $changes;
      try {
        $factory->reset($name);
        $this->assertIssuancePolicy($client, $valid, "Case '$case' (override)");
        $this->assertSame($defaults, $storage->read($name), "Case '$case': overrides never rewrite configuration.");
      }
      finally {
        $GLOBALS['config'] = $overrides;
        $factory->reset($name);
      }
    }
  }

  /**
   * Tests a weak settings override stops the endpoint before persistence.
   *
   * Needs: no device codes.
   * Leaves: the "unsafe-policy-client" client.
   */
  protected function doUnsafeIssuanceOverrideNeverPersists(): void {
    $this->resetScenario();
    $this->createDeviceClient('unsafe-policy-client');
    $name = 'simple_oauth_device_flow.settings';
    $active = $this->container->get('config.storage');
    $defaults = $active->read($name);
    $weak = ['user_code_length' => 6, 'user_code_charset' => 'AB'];
    $active->write($name, $weak + $defaults);
    $factory = $this->container->get('config.factory');
    $factory->reset($name);
    $generator = $this->container->get('simple_oauth_device_flow.user_code_generator');
    $this->assertTrue($generator->validateCodeFormat('AAAAAA'), 'Context-free format validation retains its original contract.');
    $active->write($name, $defaults);
    $request = Request::create('https://example.org/oauth/device_authorization', 'POST', [
      'client_id' => 'unsafe-policy-client',
      'scope' => self::REQUEST_SCOPE,
    ]);
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    // Overrides have the same endpoint behavior, with valid active defaults.
    $overrides = $GLOBALS['config'] ?? [];
    $GLOBALS['config'][$name] = $weak;
    try {
      $factory->reset($name);
      $response = DeviceAuthorizationController::create($this->container)->authorize($request);
      $this->assertSame(500, $response->getStatusCode());
      $this->assertSame('server_error', json_decode($response->getContent(), TRUE)['error']);
      $this->assertSame(0, $storage->getQuery()->accessCheck(FALSE)->count()->execute());
    }
    finally {
      $GLOBALS['config'] = $overrides;
      $factory->reset($name);
    }
  }

  /**
   * Tests the settings form rejects weak cross-field generation settings.
   *
   * Needs: the installed module settings.
   * Leaves: nothing that later helpers use.
   */
  protected function doSettingsFormRejectsWeakGeneration(): void {
    $this->resetScenario();
    $initial = $this->config('simple_oauth_device_flow.settings')->getRawData();
    $values = $initial + ['verification_uri_complete_enabled' => TRUE];
    $values['user_code_charset'] = 'AB';
    $values['user_code_length'] = 6;
    $state = (new FormState())->setValues($values);
    $this->container->get('form_builder')->submitForm(DeviceFlowSettingsForm::class, $state);
    $this->assertArrayHasKey('user_code_charset', $state->getErrors());
    $this->assertSame($initial, $this->config('simple_oauth_device_flow.settings')->getRawData());
  }

  /**
   * Tests storage-free issuance, lookup, polling and bounded maintenance.
   *
   * Needs: user 7 from setUp().
   * Leaves: the "focused:read" scope, the lifecycle clients and device codes.
   */
  protected function doStorageFreeLifecycleRepository(): void {
    $this->resetScenario();
    $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'focused:read',
      'description' => 'Read',
    ])->save();
    foreach (['independent maintenance' => FALSE, 'combined maintenance' => TRUE] as $case => $combined) {
      $this->resetScenario();
      $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
      $lifecycle = $combined
        ? $this->createMock(MaintainedLifecycleInterface::class)
        : $this->createMock(DeviceCodeLifecycleOperationsInterface::class);
      foreach (['getNewDeviceCode', 'persistDeviceCode', 'getDeviceCodeEntityByDeviceCode', 'recordPolling'] as $method) {
        $lifecycle->expects($this->atLeastOnce())->method($method)->willReturnCallback([$repository, $method]);
      }
      $maintenance = $combined ? $lifecycle : $this->createMock(DeviceCodeMaintenanceInterface::class);
      $now = $this->container->get('datetime.time')->getCurrentTime();
      $maintenance->expects($this->exactly(2))->method('countDeviceCodes')->with($now)
        ->willReturnCallback([$repository, 'countDeviceCodes']);
      $maintenance->expects($this->once())->method('deleteExpired')->with($now, 2)
        ->willReturnCallback([$repository, 'deleteExpired']);
      $maintenance->expects($this->once())->method('deleteOldAuthorized')->with($now - 7 * 86400, 2)
        ->willReturnCallback([$repository, 'deleteOldAuthorized']);
      $time = $this->createMock(TimeInterface::class);
      $time->method('getCurrentTime')->willReturn($now);
      $this->config('simple_oauth_device_flow.settings')->set('max_cleanup_batch_size', 2)->save();
      $generator = $this->container->get('simple_oauth_device_flow.user_code_generator');
      if ($combined) {
        // The default alias resolves the lifecycle dependency.
        $this->container->set('simple_oauth_device_flow.device_code_repository', $lifecycle);
      }
      $this->container->set('datetime.time', $time);
      $service = $combined
        ? $this->container->get('simple_oauth_device_flow.device_code_service')
        : new DeviceCodeService(
          $lifecycle,
          $generator,
          $this->container->get('simple_oauth_device_flow.settings'),
          $time,
          $this->container->get('simple_oauth_device_flow.logger_factory'),
          $this->container->get('simple_oauth.repositories.scope'),
          $maintenance,
          $this->container->get('state'),
          $this->container->get('lock'),
        );
      $client = $this->createDeviceClient('lifecycle-client-' . (int) $combined);
      $data = $service->generateDeviceAuthorization($client, 'focused:read');
      /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
      $entity = $lifecycle->getDeviceCodeEntityByDeviceCode($data['device_code']);
      $this->assertCount(0, $entity->validate(), "Case '$case': the issued entity is valid.");
      $this->assertSame($data['user_code'], $entity->getUserCode(), "Case '$case': the user code is stored.");
      $this->assertSame('lifecycle-client-' . (int) $combined, $entity->getClient()->getIdentifier(), "Case '$case': the client is stored.");
      $this->assertSame('focused:read', $entity->getScopes()[0]->getIdentifier(), "Case '$case': the scope is stored.");
      $first_poll = $service->validatePollingInterval($entity);
      $second_poll = $service->validatePollingInterval($entity);
      $this->assertSame(['valid' => TRUE], $first_poll, "Case '$case': the first poll is valid.");
      $this->assertSame('slow_down', $second_poll['error'] ?? NULL, "Case '$case': a fast second poll must slow down.");
      for ($number = 0; $number < 3; $number++) {
        $expired = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
        /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $expired_entity */
        $expired_entity = $lifecycle->getDeviceCodeEntityByDeviceCode($expired['device_code']);
        $expired_entity->setExpiryDateTime(new \DateTimeImmutable('@' . ($now - 1)));
        $expired_entity->save();
        $authorized = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
        $repository->decide(DeviceCode::hashDeviceCode($authorized['device_code']), '7', TRUE);
        /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $authorized_entity */
        $authorized_entity = $lifecycle->getDeviceCodeEntityByDeviceCode($authorized['device_code']);
        $authorized_entity->set('created_at', $now - 8 * 86400);
        $authorized_entity->save();
      }
      $statistics = $service->getStatistics();
      $this->assertSame($repository->countDeviceCodes($now) + [
        'timestamp' => $now,
        'retention_days' => 7,
        'cleanup_batch_size' => 2,
      ], $statistics, "Case '$case': statistics use the maintenance counts.");
      $this->assertSame(7, $statistics['total_codes'], "Case '$case': total codes.");
      $this->assertSame(3, $statistics['expired_codes'], "Case '$case': expired codes.");
      $this->assertSame(3, $statistics['authorized_codes'], "Case '$case': authorized codes.");
      $this->assertSame(1, $statistics['active_codes'], "Case '$case': active codes.");
      $result = $service->performCleanup();
      $this->assertSame(2, $result['expired_codes_deleted'], "Case '$case': cleanup deletes one batch of expired codes.");
      $this->assertSame(2, $result['old_authorized_codes_deleted'], "Case '$case': cleanup deletes one batch of old authorized codes.");
      $this->assertSame(4, $result['total_deleted'], "Case '$case': total deleted.");
      $this->assertSame(3, $service->getStatistics()['total_codes'], "Case '$case': codes left after cleanup.");
    }
  }

  /**
   * Tests unavailable maintenance keeps public failure and retry behavior.
   *
   * Needs: the installed module.
   * Leaves: the cleanup success time in state.
   */
  protected function doStorageFreeLifecycleWithoutMaintenance(): void {
    $this->resetScenario();
    $lifecycle = $this->createMock(DeviceCodeLifecycleOperationsInterface::class);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->exactly(7))->method('error')->with(
      $this->anything(), ['@exception_type' => \RuntimeException::class],
    );
    $factory = $this->createMock(LoggerChannelFactoryInterface::class);
    $factory->method('get')->with('simple_oauth_device_flow')->willReturn($logger);
    $state = $this->container->get('state');
    $last_success = time() - 86400;
    $state->set('simple_oauth_device_flow.cleanup_last_success', $last_success);
    $service = new DeviceCodeService(
      $lifecycle,
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('datetime.time'),
      $factory,
      $this->container->get('simple_oauth.repositories.scope'),
      NULL,
      $state,
      $this->container->get('lock'),
    );
    $this->assertSame(0, $service->cleanupExpiredCodes());
    $this->assertSame(0, $service->cleanupOldAuthorizedCodes());
    $this->assertSame(0, $service->performCleanup()['total_deleted']);
    $this->assertNull($service->runScheduledCleanup());
    $this->assertSame($last_success, $state->get('simple_oauth_device_flow.cleanup_last_success'));
    $this->assertTrue($this->container->get('lock')->acquire('simple_oauth_device_flow.cleanup'));
    $this->container->get('lock')->release('simple_oauth_device_flow.cleanup');
    $statistics = $service->getStatistics();
    $this->assertSame('Device code maintenance operations are not available.', $statistics['error']);
    foreach (['active_codes', 'authorized_codes', 'expired_codes', 'total_codes'] as $key) {
      $this->assertSame(0, $statistics[$key]);
    }
  }

  /**
   * Tests the retained lifecycle storage contract uses bounded maintenance.
   *
   * Needs: no device codes.
   * Leaves: one device code.
   */
  protected function doLegacyLifecycleStorageFallback(): void {
    $this->resetScenario();
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $legacy = $this->createMock(DeviceCodeLifecycleRepositoryInterface::class);
    $legacy->expects($this->atLeastOnce())->method('getStorage')->willReturn($storage);
    $client = $this->createDeviceClient('legacy-storage-client');
    $this->container->get('simple_oauth_device_flow.device_code_service')->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    $legacy_service = new DeviceCodeService(
      $legacy,
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('datetime.time'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      NULL,
      $this->container->get('state'),
      $this->container->get('lock'),
    );
    $this->assertSame(1, $legacy_service->getStatistics()['total_codes']);
    $this->assertSame(0, $legacy_service->performCleanup()['total_deleted']);
  }

  /**
   * Tests the cron bridge honors disabled cleanup and the configured interval.
   *
   * Needs: no cleanup success time in state.
   * Leaves: the cleanup success time in state.
   */
  protected function doCronRespectsCleanupSettings(): void {
    $this->resetScenario();
    $this->createDeviceClient('cron-client');
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $create_expired = static function (string $id) use ($storage): void {
      $storage->create([
        'device_code' => $id,
        'user_code' => $id,
        'client_id' => 'cron-client',
        'created_at' => time() - 100,
        'expires_at' => time() - 1,
      ])->save();
    };
    $settings = $this->config('simple_oauth_device_flow.settings');
    $settings->set('cleanup_enabled', FALSE)->save();
    $this->container->get('module_handler')->loadInclude('simple_oauth_device_flow', 'module');
    $create_expired('disabled');
    simple_oauth_device_flow_cron();
    $this->assertNotNull($storage->load('disabled'));
    $settings->set('cleanup_enabled', TRUE)->set('cleanup_interval', 3600)->save();
    simple_oauth_device_flow_cron();
    $this->assertNull($storage->load('disabled'));
    $create_expired('too-soon');
    simple_oauth_device_flow_cron();
    $this->assertNotNull($storage->load('too-soon'));
    $this->container->get('state')->set('simple_oauth_device_flow.cleanup_last_success', time() - 3601);
    simple_oauth_device_flow_cron();
    $this->assertNull($storage->load('too-soon'));
  }

  /**
   * Tests scheduler controls, locking, retry and manual cleanup independence.
   *
   * Needs: no cleanup success time in state.
   * Leaves: no cleanup success time in state.
   */
  protected function doScheduledCleanupAndFailureRetry(): void {
    $this->resetScenario();
    $records = [];
    $logger = $this->createMock(LoggerInterface::class);
    $logger->method('log')->willReturnCallback(static function ($level, $message, array $context = []) use (&$records): void {
      $records[] = ['message' => (string) $message, 'context' => $context];
    });
    $this->container->get('simple_oauth_device_flow.logger_factory')->addLogger($logger);
    $now = 10000;
    $time = $this->createMock(TimeInterface::class);
    $time->method('getCurrentTime')->willReturnCallback(static function () use (&$now): int {
      return $now;
    });
    $state = $this->container->get('state');
    $lock = new DatabaseLockBackend($this->container->get('database'));
    // The maintenance double reads and counts through this shared object.
    $control = new class() {

      /**
       * The number of expired-code deletions.
       */
      public int $calls = 0;

      /**
       * Whether the expired-code deletion fails.
       */
      public bool $fail = FALSE;

      /**
       * Whether the old authorized-code deletion fails.
       */
      public bool $failAuthorized = FALSE;

    };
    $maintenance = $this->createMock(DeviceCodeMaintenanceInterface::class);
    $maintenance->method('deleteExpired')->willReturnCallback(static function (int $timestamp, int $limit) use ($control): int {
      $control->calls++;
      if ($control->fail) {
        throw new \RuntimeException('credential-sentinel');
      }
      return $control->failAuthorized ? 1 : 0;
    });
    $maintenance->method('deleteOldAuthorized')->willReturnCallback(static function () use ($control): int {
      if ($control->failAuthorized) {
        throw new \RuntimeException('credential-sentinel');
      }
      return 0;
    });
    $service = new DeviceCodeService(
      $this->container->get('simple_oauth_device_flow.lifecycle_repository'),
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $time,
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      $maintenance,
      $state,
      $lock,
    );
    $key = 'simple_oauth_device_flow.cleanup_last_success';
    $settings = $this->config('simple_oauth_device_flow.settings');
    $settings->set('cleanup_enabled', FALSE)->save();
    // Results are stored in variables, so each call is a separate value.
    $disabled = $service->runScheduledCleanup();
    $this->assertNull($disabled);
    $this->assertSame(0, $control->calls);
    $initial_success = $state->get($key);
    $this->assertNull($initial_success);
    // Both absent settings use their existing defaults.
    $settings->clear('cleanup_enabled')->clear('cleanup_interval')->save();
    $result = $service->runScheduledCleanup();
    $this->assertIsArray($result);
    $this->assertSame(['expired_codes_deleted', 'old_authorized_codes_deleted', 'total_deleted', 'execution_time_ms'], array_keys($result));
    $this->assertSame(0, $result['total_deleted']);
    $first_success = $state->get($key);
    $this->assertSame($now, $first_success);
    $this->assertSame(1, $control->calls);
    $now += 3599;
    $too_soon = $service->runScheduledCleanup();
    $this->assertNull($too_soon);
    $this->assertSame(1, $control->calls);
    $now++;
    $on_time = $service->runScheduledCleanup();
    $this->assertSame(0, $on_time['total_deleted'] ?? NULL);
    $this->assertSame(2, $control->calls);
    $settings->set('cleanup_interval', 10)->save();
    $now += 10;
    // A distinct backend simulates another worker holding the scheduling lock.
    $other_lock = new DatabaseLockBackend($this->container->get('database'));
    $this->assertTrue($other_lock->acquire('simple_oauth_device_flow.cleanup'));
    $locked = $service->runScheduledCleanup();
    $this->assertNull($locked);
    $this->assertSame(2, $control->calls);
    $other_lock->release('simple_oauth_device_flow.cleanup');
    $last_success = $state->get($key);
    $control->fail = TRUE;
    $failed = $service->runScheduledCleanup();
    $this->assertNull($failed);
    $after_failure = $state->get($key);
    $this->assertSame($last_success, $after_failure);
    $this->assertTrue($other_lock->acquire('simple_oauth_device_flow.cleanup'));
    $other_lock->release('simple_oauth_device_flow.cleanup');
    $control->fail = FALSE;
    $retried = $service->runScheduledCleanup();
    $this->assertSame(0, $retried['total_deleted'] ?? NULL);
    $retry_success = $state->get($key);
    $this->assertSame($now, $retry_success);
    $settings->set('cleanup_enabled', FALSE)->save();
    $manual = $service->performCleanup();
    $this->assertSame(0, $manual['total_deleted']);
    $this->assertSame(5, $control->calls);
    $after_manual = $state->get($key);
    $this->assertSame($now, $after_manual);
    $settings->set('cleanup_enabled', TRUE)->save();
    $now += 10;
    $control->failAuthorized = TRUE;
    $failed_authorized = $service->runScheduledCleanup();
    $this->assertNull($failed_authorized);
    $after_authorized_failure = $state->get($key);
    $this->assertSame($retry_success, $after_authorized_failure);
    $control->failAuthorized = FALSE;
    // State write failures also release the lock and do not mark success.
    $broken_state = $this->createMock(StateInterface::class);
    $broken_state->method('set')->willThrowException(new \RuntimeException('state failure'));
    $broken = new DeviceCodeService(
      $this->container->get('simple_oauth_device_flow.lifecycle_repository'),
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $time,
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.scope'),
      $maintenance,
      $broken_state,
      $lock,
    );
    try {
      $broken->runScheduledCleanup();
      $this->fail('A failed state write must propagate to the hook bridge.');
    }
    catch (\RuntimeException) {
      $after_state_failure = $state->get($key);
      $this->assertSame($retry_success, $after_state_failure);
      $this->assertTrue($other_lock->acquire('simple_oauth_device_flow.cleanup'));
      $other_lock->release('simple_oauth_device_flow.cleanup');
    }
    $this->container->get('module_handler')->loadInclude('simple_oauth_device_flow', 'install');
    simple_oauth_device_flow_uninstall(TRUE);
    $this->assertNull($state->get($key));
    $serialized = json_encode($records, JSON_THROW_ON_ERROR);
    $this->assertStringNotContainsString('credential-sentinel', $serialized);
    $this->assertStringContainsString('Failed to cleanup expired device codes', $serialized);
    $this->assertStringContainsString('Failed to cleanup old authorized device codes', $serialized);
  }

  /**
   * Tests bounded deletion, retention in days and aggregate query contracts.
   *
   * Needs: no device codes.
   * Leaves: one retained device code.
   */
  protected function doBoundedMaintenanceOperations(): void {
    $this->resetScenario();
    $this->createDeviceClient('maintenance-client');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $storage = $repository->getStorage();
    $now = time();
    foreach (range(1, 5) as $number) {
      $storage->create([
        'device_code' => 'expired-' . $number,
        'user_code' => 'expired-' . $number,
        'client_id' => 'maintenance-client',
        'created_at' => $now - 100,
        'expires_at' => $now - 1,
      ])->save();
      $storage->create([
        'device_code' => 'authorized-' . $number,
        'user_code' => 'authorized-' . $number,
        'client_id' => 'maintenance-client',
        'created_at' => $now - 8 * 86400,
        'expires_at' => $now + 100,
        'authorized' => TRUE,
        'user_id' => 7,
      ])->save();
    }
    $storage->create([
      'device_code' => 'retained',
      'user_code' => 'retained',
      'client_id' => 'maintenance-client',
      'created_at' => $now - 6 * 86400,
      'expires_at' => $now + 100,
      'authorized' => TRUE,
      'user_id' => 7,
    ])->save();
    $this->config('simple_oauth_device_flow.settings')->set('max_cleanup_batch_size', 2)->set('cleanup_retention_days', 7)->save();
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $this->assertSame(11, $service->getStatistics()['total_codes']);
    $this->assertSame(4, $service->performCleanup()['total_deleted']);
    $this->assertSame(7, $service->getStatistics()['total_codes']);
    $this->assertSame(2, $repository->cleanupExpiredDeviceCodes());
    $adapter = new DeviceCodeStorageMaintenance($this->container->get('entity_type.manager'));
    $this->assertSame(1, $adapter->deleteExpired($now, 2));
    $this->assertSame(2, $adapter->deleteOldAuthorized($now - 7 * 86400, 2));
    $this->assertSame(1, $adapter->deleteOldAuthorized($now - 7 * 86400, 2));
    $this->assertSame(['active_codes' => 0, 'authorized_codes' => 1, 'expired_codes' => 0, 'total_codes' => 1], $adapter->countDeviceCodes($now));
    $this->assertNotNull($storage->load('retained'));
  }

  /**
   * Tests validation of completed issuance and reference integrity.
   *
   * Needs: no device codes, and user 7 from setUp().
   * Leaves: one approved device code.
   */
  protected function doCompletedIssuanceValidation(): void {
    $this->resetScenario();
    $this->createDeviceClient('integrity-client');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'integrity:read',
      'description' => 'Read',
    ]);
    $scope->save();
    $valid = [
      'device_code' => DeviceCode::hashDeviceCode('valid-integrity'),
      'user_code' => 'BCDF-GHJK',
      'client_id' => 'integrity-client',
      'created_at' => time(),
      'expires_at' => time() + 600,
      'scopes' => [['scope_id' => $scope->id()]],
    ];
    $invalid = [];
    foreach (['device_code' => 129, 'user_code' => 33, 'client_id' => 129] as $field => $length) {
      $invalid[] = [$field => str_repeat('x', $length)];
    }
    foreach (['device_code', 'user_code', 'client_id', 'created_at', 'expires_at'] as $field) {
      $invalid[] = [$field => NULL];
    }
    foreach (['device_code', 'user_code', 'client_id'] as $field) {
      $invalid[] = [$field => ''];
    }
    $invalid[] = ['client_id' => 'missing-client'];
    $invalid[] = ['authorized' => TRUE];
    $invalid[] = ['user_id' => 999];
    $invalid[] = ['scopes' => [['scope_id' => 'missing-scope']]];
    foreach ($invalid as $changes) {
      $entity = $repository->getNewDeviceCode();
      foreach ($changes + $valid as $field => $value) {
        $entity->set($field, $value);
      }
      try {
        $repository->persistDeviceCode($entity);
        $this->fail('Invalid completed issuance must not persist: ' . implode(',', array_keys($changes)));
      }
      catch (\RuntimeException $exception) {
        $this->assertSame('Unexpected error during device code persistence', $exception->getMessage());
      }
      $this->assertSame(0, $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute());
    }
    $entity = $repository->getNewDeviceCode();
    foreach ($valid as $field => $value) {
      $entity->set($field, $value);
    }
    $repository->persistDeviceCode($entity);
    $repository->decide($entity->id(), '7', TRUE);
    $this->assertSame('7', $repository->getDeviceCodeEntityByDeviceCode('valid-integrity')->getUserIdentifier());
  }

  /**
   * Tests deleted users, scopes and public clients leave decisions unchanged.
   *
   * Needs: the installed module.
   * Leaves: users, scopes and clients that this helper creates or deletes.
   */
  protected function doDeletedDecisionReferences(): void {
    $this->resetScenario();
    $manager = $this->container->get('entity_type.manager');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    foreach (['user', 'scope', 'client'] as $deleted) {
      $id = 'deleted-' . $deleted;
      $client = $this->createDeviceClient($id);
      $scope = $manager->getStorage('oauth2_scope')->create(['name' => 'read:' . $deleted, 'description' => 'Read']);
      $scope->save();
      $user = $manager->getStorage('user')->create(['name' => $id, 'status' => 1]);
      $user->save();
      $data = $service->generateDeviceAuthorization($client, 'read:' . $deleted);
      /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
      $entity = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
      // Historical names remain eligible without rewriting the field values.
      $entity->set('scopes', [['scope_id' => 'read:' . $deleted]])->save();
      $before = $manager->getStorage('oauth2_device_code')->load($entity->id())->toArray();
      match ($deleted) {
        'user' => $user->delete(),
        'scope' => $scope->delete(),
        'client' => $client->getDrupalEntity()->delete(),
      };
      try {
        $repository->decide($entity->id(), (string) $user->id(), TRUE);
        $this->fail('A deleted reference must reject the decision.');
      }
      catch (\DomainException) {
        $repository->getStorage()->resetCache();
        $this->assertSame($before, $repository->getStorage()->load($entity->id())->toArray());
      }
      if ($deleted !== 'user') {
        /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $stale */
        $stale = $repository->getStorage()->load($entity->id());
        $stale->setUserIdentifier((string) $user->id());
        $stale->setUserApproved(TRUE);
        try {
          $repository->persistDeviceCode($stale);
          $this->fail('Legacy decision persistence must check fresh references.');
        }
        catch (\RuntimeException) {
          $repository->getStorage()->resetCache();
          $this->assertSame($before, $repository->getStorage()->load($entity->id())->toArray());
        }
      }
    }
    $client = $this->createDeviceClient('legacy-scope-client');
    $scope = $manager->getStorage('oauth2_scope')->create(['name' => 'legacy:read', 'description' => 'Read']);
    $scope->save();
    $data = $service->generateDeviceAuthorization($client, 'legacy:read');
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
    $entity = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $entity->set('scopes', [['scope_id' => 'legacy:read']])->save();
    $repository->decide($entity->id(), '7', FALSE);
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $loaded */
    $loaded = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $this->assertSame([['scope_id' => 'legacy:read']], $loaded->get('scopes')->getValue());
    $this->assertSame('legacy:read', $loaded->getScopes()[0]->getIdentifier());
  }

  /**
   * Tests supplied scope providers on issuance, reload and serialization.
   *
   * Needs: no device codes.
   * Leaves: the "provider:read" scope and an approved device code.
   */
  protected function doInjectedScopeProviderAndSerialization(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('provider-client');
    /** @var \Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface $scope */
    $scope = $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => 'provider:read',
      'description' => 'Read',
    ]);
    $scope->save();
    $provider = $this->createMock(Oauth2ScopeProviderInterface::class);
    $provider->method('load')->willReturnCallback(static fn(string $id) => $id === 'provider_read' ? $scope : NULL);
    $provider->method('loadByName')->willReturnCallback(static fn(string $name) => $name === 'provider:read' ? $scope : NULL);
    $repository = new DeviceCodeRepository(
      $this->container->get('entity_type.manager'),
      $this->container->get('simple_oauth_device_flow.settings'),
      $this->container->get('simple_oauth_device_flow.logger_factory'),
      $this->container->get('simple_oauth.repositories.client'),
      $this->container->get('lock'), $this->container->get('datetime.time'), $provider,
    );
    $entity = $repository->getNewDeviceCode();
    // An unavailable global provider detects selection by field helpers.
    $global = $this->container->get('simple_oauth.oauth2_scope.provider');
    $unavailable = $this->createMock(Oauth2ScopeProviderInterface::class);
    $unavailable->method('load')->willReturn(NULL);
    $unavailable->method('loadByName')->willReturn(NULL);
    $this->container->set('simple_oauth.oauth2_scope.provider', $unavailable);
    try {
      $entity->set('scopes', [['scope_id' => 'provider_read']]);
      $this->assertCount(1, $entity->getScopes());
      $entity->set('scopes', []);
      $entity->addScope(new ScopeEntity($scope));
      $this->assertSame([['scope_id' => 'provider_read']], $entity->get('scopes')->getValue());
      $this->assertSame('provider:read', $entity->getScopes()[0]->getIdentifier());
      $entity->set('scopes', [['scope_id' => 'provider:read']]);
      $this->assertSame('provider:read', $entity->getScopes()[0]->getIdentifier());
    }
    finally {
      $this->container->set('simple_oauth.oauth2_scope.provider', $global);
    }
    $entity->set('scopes', [['scope_id' => 'provider_read']]);
    $entity->setIdentifier('provider-device');
    $entity->setUserCode('BCDF-GHJK');
    $entity->setClient($client);
    $entity->setExpiryDateTime(new \DateTimeImmutable('+10 minutes'));
    $repository->persistDeviceCode($entity);
    $repository->getStorage()->resetCache();
    $this->container->set('simple_oauth.oauth2_scope.provider', $unavailable);
    try {
      $loaded = $repository->getDeviceCodeEntityByDeviceCode('provider-device');
      $this->assertSame('provider:read', $loaded->getScopes()[0]->getIdentifier());
      $repository->decide($entity->id(), '7', TRUE);
      $this->assertSame('provider:read', $repository->getDeviceCodeEntityByUserCode('BCDF-GHJK')->getScopes()[0]->getIdentifier());
    }
    finally {
      $this->container->set('simple_oauth.oauth2_scope.provider', $global);
    }
    // Normal entities serialize service references through Drupal's trait.
    // The raw device code that the lookup set stays out of serialized copies.
    $normal = $this->container->get('simple_oauth_device_flow.device_code_repository')->getDeviceCodeEntityByDeviceCode('provider-device');
    $serialized = serialize($normal);
    $this->assertStringNotContainsString('provider-device', $serialized);
    $restored = unserialize($serialized, [
      'allowed_classes' => [DeviceCode::class, ClientEntity::class, Consumer::class],
    ]);
    $this->assertSame('provider:read', $restored->getScopes()[0]->getIdentifier());
    $this->assertSame('provider-client', $restored->getClient()->getIdentifier());
  }

  /**
   * Tests scope reads skip empty field items without provider lookups.
   *
   * Needs: the installed module.
   * Leaves: nothing that later helpers use.
   */
  protected function doEmptyScopeItemsDoNotResolve(): void {
    $this->resetScenario();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $entity = $repository->getNewDeviceCode();
    $provider = $this->createMock(Oauth2ScopeProviderInterface::class);
    $provider->expects($this->never())->method('load');
    $provider->expects($this->never())->method('loadByName');
    $entity->setScopeProvider($provider);
    foreach ([[], [['scope_id' => NULL]], [['scope_id' => '']], [[]]] as $values) {
      $entity->set('scopes', $values);
      $this->assertSame([], $entity->getScopes());
    }
  }

  /**
   * Tests full config imports validate the incoming snapshot.
   *
   * Needs: the installed module.
   * Leaves: a system.site config with only a UUID, and an extension list with
   * weight 0 and no themes. No module can be enabled after this helper.
   */
  protected function doGenerationPolicyFullImport(): void {
    $this->resetScenario();
    $this->config('system.site')->set('uuid', 'fa72695c-c46d-4bee-99b6-2593ab36d6de')->save();
    $this->config('core.extension')->set('module', array_fill_keys(array_keys($this->container->get('module_handler')->getModuleList()), 0))->set('theme', [])->save();
    $name = 'simple_oauth_device_flow.settings';
    $active = $this->container->get('config.storage');
    $before = $active->read($name);
    foreach ([
      ['user_code_length' => 6, 'user_code_charset' => 'AB'],
      ['device_code_lifetime' => PHP_INT_MAX, 'max_authorization_attempts' => PHP_INT_MAX],
      ['user_code_charset' => 'ABAB'],
      ['device_code_lifetime' => 0],
      ['device_code_lifetime' => []],
      ['max_authorization_attempts' => TRUE],
      ['user_code_charset' => []],
      [
        'user_code_length' => 11,
        'user_code_charset' => '0123456789',
        'device_code_lifetime' => 7200,
        'max_authorization_attempts' => 10,
      ],
      [],
    ] as $changes) {
      if ($changes === []) {
        // Incoming absence defaults must not inherit unsafe old active values.
        $active->write($name, ['max_authorization_attempts' => PHP_INT_MAX, 'user_code_charset' => 'AB'] + $before);
      }
      $source = new MemoryStorage();
      foreach ($active->readMultiple($active->listAll()) as $key => $data) {
        $source->write($key, $data);
      }
      $source->write($name, $changes + $before);
      $comparer = new StorageComparer($source, $active);
      $importer = new ConfigImporter(
        $comparer->createChangelist(), $this->container->get('event_dispatcher'),
        $this->container->get('config.manager'), $this->container->get('lock.persistent'),
        $this->container->get('config.typed'), $this->container->get('module_handler'),
        $this->container->get('module_installer'), $this->container->get('theme_handler'),
        $this->container->get('string_translation'), $this->container->get('extension.list.module'),
        $this->container->get('extension.list.theme'),
      );
      $valid = $changes === [] || ($changes['user_code_length'] ?? 0) === 11;
      try {
        $importer->import();
        $this->assertTrue($valid, 'Unsafe incoming settings must stop the full import.');
      }
      catch (ConfigImporterException $exception) {
        $this->assertFalse($valid);
        $this->assertStringContainsString('Invalid device code generation settings', $exception->getMessage());
        $this->assertSame($before, $active->read($name));
      }
      if ($valid) {
        $this->assertEquals($changes + $before, $active->read($name));
      }
    }
  }

  /**
   * Tests aliases and application base paths in both issuance contracts.
   *
   * Needs: the installed module.
   * Leaves: path_alias enabled. The alias, the request and the request context
   * are restored.
   */
  protected function doVerificationAliasAndBasePath(): void {
    $this->resetScenario();
    $this->enableModules(['path_alias']);
    $this->installEntitySchema('path_alias');
    $alias = PathAlias::create([
      'path' => '/oauth/device',
      'alias' => '/verify-device',
    ]);
    $alias->save();
    $this->config('simple_oauth_device_flow.settings')->set('verification_uri', '/verify-device')->save();
    $request = Request::create('https://example.org/base/other', 'GET', [], [], [], [
      'SCRIPT_NAME' => '/base/index.php',
      'PHP_SELF' => '/base/index.php',
      'SCRIPT_FILENAME' => '/index.php',
    ]);
    $stack = $this->container->get('request_stack');
    $stack->push($request);
    $this->container->get('router.request_context')->fromRequest($request);
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $device = $repository->getNewDeviceCode();
    $this->assertSame('https://example.org/base/verify-device', $device->getVerificationUri());
    $consumer = Consumer::create([
      'label' => 'URI client',
      'client_id' => 'uri-client',
      'confidential' => FALSE,
      'grant_types' => ['urn:ietf:params:oauth:grant-type:device_code'],
    ]);
    $consumer->save();
    $plugin = $this->container->get('plugin.manager.oauth2_grant.processor')->createInstance('urn:ietf:params:oauth:grant-type:device_code');
    $grant = $plugin->getGrantType($consumer);
    $this->assertInstanceOf(LeagueDeviceCodeGrant::class, $grant);
    $grant->setClientRepository($this->container->get('simple_oauth.repositories.client'));
    $grant->setScopeRepository($this->container->get('simple_oauth.repositories.scope'));
    $grant->setDefaultScope('');
    $response = $grant->respondToDeviceAuthorizationRequest(
      (new ServerRequest('POST', '/oauth/device_authorization'))->withParsedBody([
        'client_id' => 'uri-client',
        'scope' => self::REQUEST_SCOPE,
      ]),
    )->generateHttpResponse(new Response());
    $data = json_decode((string) $response->getBody(), TRUE);
    $this->assertSame('https://example.org/base/verify-device', $data['verification_uri']);
    // League returns the raw code to the client and storage holds its hash.
    $this->assertNotNull($repository->getStorage()->load(hash('sha256', $data['device_code'])));
    $controller = DeviceAuthorizationController::create($this->container);
    $uri_client_parameters = ['client_id' => 'uri-client', 'scope' => self::REQUEST_SCOPE];
    $response = $controller->authorize(Request::create('/oauth/device_authorization', 'POST', $uri_client_parameters));
    $this->assertSame(200, $response->getStatusCode());
    $data = json_decode($response->getContent(), TRUE);
    $this->assertSame('https://example.org/base/verify-device', $data['verification_uri']);
    $this->config('simple_oauth_device_flow.settings')->set('verification_uri_complete', FALSE)->save();
    $legacy = new DeviceAuthorizationController(
      $this->container->get('psr7.http_message_factory'),
      $this->container->get('simple_oauth.repositories.client'),
      $this->container->get('simple_oauth_device_flow.device_code_service'),
      $this->container->get('logger.channel.simple_oauth_device_flow'),
      $this->container->get('config.factory'), $this->container->get('path.validator'),
    );
    $legacy_data = json_decode($legacy->authorize(Request::create('/oauth/device_authorization', 'POST', $uri_client_parameters))->getContent(), TRUE);
    $this->assertSame($data['verification_uri'], $legacy_data['verification_uri']);
    $this->assertArrayNotHasKey('verification_uri_complete', $legacy_data);
    $before = $repository->countDeviceCodes(time())['total_codes'];
    foreach ([
      '//example.org', 'https://example.org', '/user/login', '/missing',
      '/oauth/device?other=1', '/oauth/device#fragment', 123, ['invalid'],
    ] as $invalid) {
      // Model malformed imported storage without relaxing entity constraints.
      $raw = $this->config('simple_oauth_device_flow.settings')->getRawData();
      $raw['verification_uri'] = $invalid;
      $this->container->get('config.storage')->write('simple_oauth_device_flow.settings', $raw);
      $this->container->get('config.factory')->reset('simple_oauth_device_flow.settings');
      $response = $controller->authorize(Request::create('/oauth/device_authorization', 'POST', $uri_client_parameters));
      $this->assertSame(500, $response->getStatusCode());
      $this->assertSame('server_error', json_decode($response->getContent(), TRUE)['error']);
      try {
        $plugin->getGrantType($consumer);
        $this->fail('Invalid imported paths must fail before grant issuance.');
      }
      catch (\UnexpectedValueException) {
        $this->assertSame($before, $repository->countDeviceCodes(time())['total_codes']);
      }
    }
    // The controller factory must use the configured shared settings boundary.
    $this->config('simple_oauth_device_flow.settings')->set('verification_uri', '/verify-device')->save();
    $validator = $this->createMock(PathValidatorInterface::class);
    $validator->expects($this->once())->method('getUrlIfValid')->willReturn(FALSE);
    $this->container->set('simple_oauth_device_flow.settings', new DeviceFlowSettingsService($this->container->get('config.factory'), $validator));
    $this->assertSame(500, DeviceAuthorizationController::create($this->container)->authorize(Request::create('/oauth/device_authorization', 'POST', $uri_client_parameters))->getStatusCode());
    $this->assertSame($before, $repository->countDeviceCodes(time())['total_codes']);
    $stack->pop();
    $alias->delete();
    $this->container->get('router.request_context')->fromRequest($stack->getCurrentRequest());
  }

  /**
   * Tests optional static scopes through issuance, reload and authorization.
   *
   * Needs: the installed module.
   * Leaves: the static scope modules enabled and the static scope provider.
   */
  protected function doStaticScopeRoundtrip(): void {
    $this->resetScenario();
    $this->enableModules(['simple_oauth_static_scope', 'simple_oauth_static_scope_example']);
    $this->installConfig(['user']);
    $this->config('simple_oauth.settings')->set('scope_provider', 'static')->save();
    $client = $this->createDeviceClient('static-client');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $data = $service->generateDeviceAuthorization($client, 'static_scope:child');
    $repository->getStorage()->resetCache();
    /** @var \Drupal\simple_oauth_device_flow\Entity\DeviceCode $entity */
    $entity = $repository->getDeviceCodeEntityByDeviceCode($data['device_code']);
    $provider = $this->container->get('simple_oauth.oauth2_scope.provider');
    $this->assertSame([['scope_id' => $provider->loadByName('static_scope:child')->id()]], $entity->get('scopes')->getValue());
    $this->assertSame('static_scope:child', $entity->getScopes()[0]->getIdentifier());
    $repository->decide($entity->id(), '7', TRUE);
    $this->assertTrue($repository->getDeviceCodeEntityByUserCode($entity->getUserCode())->getUserApproved());
    $restored = unserialize(serialize($entity), [
      'allowed_classes' => [DeviceCode::class, ClientEntity::class, Consumer::class],
    ]);
    $this->assertSame('static_scope:child', $restored->getScopes()[0]->getIdentifier());
  }

  /**
   * Tests that a code needs a scope and an approver who can grant codes.
   *
   * Needs: users 7 and 8 with the approver role.
   * Leaves: the "scope-rules-client" client, user 13 without the approver
   *   role, and device codes of the client.
   */
  protected function doCodesNeedScopeAndGrantPermission(): void {
    $this->resetScenario();
    $client = $this->createDeviceClient('scope-rules-client');
    $service = $this->container->get('simple_oauth_device_flow.device_code_service');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_scope');

    // Issuance refuses a code without a scope.
    $error = NULL;
    try {
      $service->generateDeviceAuthorization($client);
    }
    catch (\RuntimeException $error) {
    }
    $this->assertInstanceOf(\RuntimeException::class, $error, 'A device code without a scope was issued.');

    // A decision needs the permission of the user who decides.
    $user_storage = $this->container->get('entity_type.manager')->getStorage('user');
    $user_storage->create(['uid' => 13, 'name' => 'no-grant-user', 'status' => 1])->save();
    $pending = $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
    foreach ([TRUE, FALSE] as $approved) {
      try {
        $repository->decide(DeviceCode::hashDeviceCode($pending['device_code']), '13', $approved);
        $this->fail('A user without "grant simple_oauth codes" decided a device code.');
      }
      catch (\DomainException) {
      }
    }
    $this->assertNull($repository->getDeviceCodeEntityByDeviceCode($pending['device_code'])->getUserIdentifier());

    // An approved code gives no token after its scopes are deleted.
    $scope = $storage->create(['name' => 'device:temporary', 'description' => 'Temporary']);
    $scope->save();
    $approved = $service->generateDeviceAuthorization($client, 'device:temporary');
    $repository->decide(DeviceCode::hashDeviceCode($approved['device_code']), '7', TRUE);
    $this->assertNotNull($repository->getDeviceCodeEntityByDeviceCode($approved['device_code']));
    $scope->delete();
    $this->assertNull($repository->getDeviceCodeEntityByDeviceCode($approved['device_code']));
  }

  /**
   * Restores the shared state that scenarios after the module install use.
   *
   * Removes device codes, flood entries, form errors and the cleanup success
   * time, restores the installed module settings, logs out the current user,
   * and rebuilds the services that scenarios replace.
   */
  private function resetScenario(): void {
    foreach (self::RESET_SERVICES as $id) {
      $this->container->set($id, NULL);
    }
    $this->container->get('current_user')->setAccount(new AnonymousUserSession());
    // FormState keeps one static error flag for all forms. When it is set,
    // FormBuilder does not submit forms. A new request starts without it.
    (new FormState())->clearErrors();
    $database = $this->container->get('database');
    $database->delete('oauth2_device_code__scopes')->execute();
    $database->delete('oauth2_device_code')->execute();
    $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->resetCache();
    if ($database->schema()->tableExists('flood')) {
      $database->delete('flood')->execute();
    }
    $this->container->get('state')->delete('simple_oauth_device_flow.cleanup_last_success');
    $this->config('simple_oauth_device_flow.settings')->setData($this->defaultSettings)->save();
  }

  /**
   * Removes the device code tables and their installed schema records.
   */
  private function dropDeviceCodeStorage(): void {
    $schema = $this->container->get('database')->schema();
    foreach (['oauth2_device_code__scopes', 'oauth2_device_code'] as $table) {
      $schema->dropTable($table);
    }
    $this->container->get('entity.last_installed_schema.repository')->deleteLastInstalledDefinition('oauth2_device_code');
    $tracking = $this->container->get('keyvalue')->get('entity.storage_schema.sql');
    foreach (array_keys($tracking->getAll()) as $key) {
      if (str_starts_with($key, 'oauth2_device_code.')) {
        $tracking->delete($key);
      }
    }
    $this->container->get('entity_type.manager')->clearCachedDefinitions();
  }

  /**
   * Makes a new generic entity schema, optionally over the former hook table.
   *
   * @param bool $hook_table
   *   Whether to create the original hook-owned base table first.
   */
  private function installLegacySchema(bool $hook_table): void {
    $this->dropDeviceCodeStorage();
    $manager = $this->container->get('entity_type.manager');
    $definition = clone $manager->getDefinition('oauth2_device_code');
    $definition->setHandlerClass('storage_schema', SqlContentEntityStorageSchema::class);
    if ($hook_table) {
      $fields = [];
      foreach (['device_code' => 128, 'user_code' => 32, 'client_id' => 128, 'langcode' => 12] as $name => $length) {
        $fields[$name] = ['type' => 'varchar', 'length' => $length, 'not null' => TRUE];
      }
      $fields['langcode']['default'] = 'en';
      foreach (['user_id', 'authorized', 'authorized_at', 'created_at', 'expires_at', 'last_polled_at', 'interval'] as $name) {
        $fields[$name] = ['type' => 'int'];
      }
      $fields['user_id']['unsigned'] = TRUE;
      $fields['authorized'] += ['size' => 'tiny', 'default' => 0];
      $fields['interval']['default'] = 5;
      $fields['created_at']['not null'] = TRUE;
      $fields['expires_at']['not null'] = TRUE;
      $this->container->get('database')->schema()->createTable('oauth2_device_code', [
        'fields' => $fields,
        'primary key' => ['device_code'],
        'unique keys' => ['user_code' => ['user_code']],
        'indexes' => ['client_id' => ['client_id'], 'expires_at' => ['expires_at'], 'user_id' => ['user_id']],
      ]);
    }
    $field_manager = $this->container->get('entity_field.manager');
    $fields = $field_manager->getFieldStorageDefinitions('oauth2_device_code');
    $repository = $this->container->get('entity.last_installed_schema.repository');
    $repository->setLastInstalledDefinition($definition);
    $repository->setLastInstalledFieldStorageDefinitions('oauth2_device_code', $fields);
    /** @var \Drupal\Core\Entity\Sql\SqlContentEntityStorage $storage */
    $storage = $manager->getStorage('oauth2_device_code');
    $schema = new SqlContentEntityStorageSchema(
      $manager, $definition, $storage,
      $this->container->get('database'), $field_manager,
    );
    $schema->onFieldableEntityTypeCreate($definition, $fields);
    // Direct saves exercise persisted encodings without validation.
    foreach (['pending', 'approved', 'denied', 'revoked', 'expired'] as $index => $state) {
      $storage->create([
        'device_code' => $state,
        'user_code' => 'BCDF-GHJ' . $index,
        'client_id' => 'legacy-client',
        'created_at' => 100,
        'expires_at' => $state === 'expired' ? 200 : 2000000000,
        'authorized' => $state === 'approved',
        'authorized_at' => in_array($state, ['pending', 'expired'], TRUE) ? NULL : 150,
        'user_id' => in_array($state, ['approved', 'denied'], TRUE) ? 7 : NULL,
        'last_polled_at' => 125,
        'interval' => 5,
        'scopes' => [['scope_id' => 'internal_scope'], ['scope_id' => 'legacy:scope:name']],
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('simple_oauth_device_flow', 'install');
  }

  /**
   * Captures all base and scope rows for exact update comparisons.
   *
   * @return array<string, array>
   *   Ordered rows from both existing tables.
   */
  private function snapshotRows(): array {
    $database = $this->container->get('database');
    return [
      'base' => array_map(static fn(object $row): array => (array) $row, $database->select('oauth2_device_code', 'd')->fields('d')->orderBy('device_code')->execute()->fetchAll()),
      'scopes' => array_map(static fn(object $row): array => (array) $row, $database->select('oauth2_device_code__scopes', 's')->fields('s')->orderBy('entity_id')->orderBy('delta')->execute()->fetchAll()),
    ];
  }

  /**
   * Copies installed field storage definitions for update comparisons.
   *
   * The repository can return the same instances before and after an update,
   * or reload them from storage. Copy them, then resolve the lazily cached
   * schema, so the comparison does not depend on the repository cache.
   *
   * @param \Drupal\Core\Field\FieldStorageDefinitionInterface[] $definitions
   *   The installed field storage definitions, keyed by field name.
   *
   * @return \Drupal\Core\Field\FieldStorageDefinitionInterface[]
   *   Independent copies with resolved schemas, keyed by field name.
   */
  private function snapshotFieldStorageDefinitions(array $definitions): array {
    $copies = [];
    foreach ($definitions as $name => $definition) {
      $copies[$name] = clone $definition;
      $copies[$name]->getSchema();
    }
    return $copies;
  }

  /**
   * Asserts generator and service enforcement without partial persistence.
   *
   * @param \League\OAuth2\Server\Entities\ClientEntityInterface $client
   *   The registered client.
   * @param bool $valid
   *   Whether generation is allowed.
   * @param string $case
   *   The case label for assertion messages.
   */
  private function assertIssuancePolicy(ClientEntityInterface $client, bool $valid, string $case): void {
    $factory = $this->container->get('config.factory');
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $logger = $this->container->get('simple_oauth_device_flow.logger_factory');
    // Exercise the original three-argument constructor and normal DI.
    $generators = [
      $this->container->get('simple_oauth_device_flow.user_code_generator'),
      new UserCodeGenerator($factory, $repository, $logger),
    ];
    foreach ($generators as $generator) {
      $rejected = FALSE;
      try {
        $code = $generator->generateUserCode();
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+(?:-[A-Z0-9]+)?$/D', $code, "$case: the generated code has a valid shape.");
      }
      catch (\UnexpectedValueException) {
        $rejected = TRUE;
      }
      $this->assertSame(!$valid, $rejected, "$case: the generator applies the policy.");
    }
    $services = [
      $this->container->get('simple_oauth_device_flow.device_code_service'),
      new DeviceCodeService(
        $repository,
        $generators[1],
        new DeviceFlowSettingsService($factory, $this->container->get('path.validator')),
        $this->container->get('datetime.time'),
        $logger,
        $this->container->get('simple_oauth.repositories.scope'),
        NULL,
        $this->container->get('state'),
        $this->container->get('lock'),
      ),
    ];
    foreach ($services as $service) {
      $before = $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute();
      $rejected = FALSE;
      try {
        $service->generateDeviceAuthorization($client, self::REQUEST_SCOPE);
      }
      catch (\RuntimeException) {
        $rejected = TRUE;
      }
      $this->assertSame(!$valid, $rejected, "$case: the service applies the policy.");
      $after = $repository->getStorage()->getQuery()->accessCheck(FALSE)->count()->execute();
      $this->assertSame($before + ($valid ? 1 : 0), $after, "$case: only allowed issuance persists a code.");
    }
  }

  /**
   * Creates a registered public client with an identifier distinct from its ID.
   *
   * @param string $identifier
   *   The public identifier.
   * @param string $label
   *   The display label.
   *
   * @return \Drupal\simple_oauth\Entities\ClientEntity
   *   The registered client.
   */
  private function createDeviceClient(string $identifier, string $label = 'Device client'): ClientEntity {
    Consumer::create([
      'label' => $label,
      'client_id' => $identifier,
      'confidential' => FALSE,
      'grant_types' => [DeviceGrantType::CANONICAL],
    ])->save();
    $client = $this->container->get('simple_oauth.repositories.client')->getClientEntity($identifier);
    $this->assertInstanceOf(ClientEntity::class, $client);
    return $client;
  }

  /**
   * Builds an account that has the permission to approve a device.
   *
   * @param int $uid
   *   The user ID.
   *
   * @return \Drupal\Core\Session\UserSession
   *   The account, with the role from setUp().
   */
  private function deviceApprover(int $uid): UserSession {
    return new UserSession(['uid' => $uid, 'roles' => [RoleInterface::AUTHENTICATED_ID, self::APPROVER_ROLE]]);
  }

  /**
   * Loads a device code entity from the entity storage.
   *
   * @param string $id
   *   The stored device identifier, DeviceCode::id(), not the raw device code.
   *
   * @return \Drupal\simple_oauth_device_flow\Entity\DeviceCode
   *   The device code entity.
   */
  private function loadDeviceCode(string $id): DeviceCode {
    $entity = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')->load($id);
    $this->assertInstanceOf(DeviceCode::class, $entity);
    return $entity;
  }

}
