<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_device_flow\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\consumers\Entity\Consumer;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth_device_flow\Entity\DeviceCode;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\simple_oauth\Functional\SimpleOauthTestTrait;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;

/**
 * Functional tests for RFC 8628 OAuth 2.0 Device Authorization Grant.
 *
 * All scenarios share one site. Helpers that verify device codes reuse one
 * authenticated user and clear the verification flood table after failed
 * attempts. Helpers that change the device flow settings restore them.
 */
#[Group('simple_oauth_device_flow')]
#[Group('functional')]
#[RunTestsInSeparateProcesses]
final class DeviceFlowFunctionalTest extends BrowserTestBase {

  use SimpleOauthTestTrait;

  /**
   * The device code grant type URN.
   */
  private const GRANT_TYPE = 'urn:ietf:params:oauth:grant-type:device_code';

  /**
   * The device flow settings form path.
   */
  private const SETTINGS_PATH = '/admin/config/people/simple_oauth/oauth-21/device-flow';

  /**
   * The scope that the device authorization requests name.
   */
  private const REQUEST_SCOPE = 'device:basic';

  /**
   * {@inheritdoc}
   *
   * The device flow module has no schema for its grant type in a scope.
   */
  protected static $configSchemaCheckerExclusions = ['simple_oauth.oauth2_scope.device_basic'];

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'serialization',
    'simple_oauth',
    'consumers',
    'simple_oauth_21',
    'simple_oauth_device_flow',
    'options',
    'field',
    'text',
    'path_alias',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The HTTP client for API requests.
   *
   * @var \GuzzleHttp\Client
   */
  protected ClientInterface $httpClient;

  /**
   * Test consumer entity.
   *
   * @var \Drupal\consumers\Entity\Consumer
   */
  protected Consumer $consumer;

  /**
   * Test user that owns the consumer.
   *
   * @var \Drupal\user\Entity\User
   */
  protected User $testUser;

  /**
   * Authenticated user reused across device verification helpers.
   *
   * @var \Drupal\user\UserInterface
   */
  private UserInterface $deviceUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Set up HTTP client with base URI for test environment.
    $this->httpClient = $this->container->get('http_client_factory')
      ->fromOptions(['base_uri' => $this->baseUrl]);

    // Set up OAuth keys for testing.
    $this->setUpKeys();

    // Create test user.
    $this->testUser = User::create([
      'name' => 'test_device_user',
      'mail' => 'test@example.com',
      'status' => 1,
    ]);
    $this->testUser->setPassword('test_password');
    $this->testUser->save();

    // Create test consumer for device flow.
    $this->consumer = Consumer::create([
      'label' => 'Test Device Client',
      'client_id' => 'test_device_client',
      'scopes' => [],
    // Device flow typically uses public clients.
      'confidential' => FALSE,
      // Device flow doesn't use redirects, but field is required by
      // simple_oauth.
      'redirect' => ['http://localhost'],
      'access_token_expiration' => 300,
      'refresh_token_expiration' => 1209600,
      'user_id' => $this->testUser->id(),
    ]);

    // Add grant types using appendItem with explicit value structure.
    // Use full URN format per RFC 8628.
    $this->consumer->get('grant_types')->appendItem(['value' => self::GRANT_TYPE]);
    $this->consumer->get('grant_types')->appendItem(['value' => 'refresh_token']);
    $this->consumer->save();

    // The token request refuses a scope that does not enable the device grant.
    $this->container->get('entity_type.manager')->getStorage('oauth2_scope')->create([
      'name' => self::REQUEST_SCOPE,
      'description' => 'Basic device access',
      'grant_types' => [self::GRANT_TYPE => ['status' => TRUE]],
      'umbrella' => FALSE,
      'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'granularity_configuration' => ['permission' => 'access content'],
    ])->save();
  }

  /**
   * Tests the RFC 8628 device flow through its HTTP endpoints and forms.
   *
   * Helpers that change settings run after the helpers that need the
   * installed defaults. The polling rate limit scenario runs last.
   */
  public function testDeviceFlow(): void {
    $this->doAuthorizationRequestErrors();
    $this->doDeviceAuthorizationRequiresScope();
    $this->doApprovedCodeIsRedeemedOnce();
    $this->doUnknownDeviceCodeIsRejected();
    $this->doInvalidUserCodeIsRejected();
    $this->doDenialIsTerminal();
    $this->doRevocationIsTerminal();
    $this->doScopesArePersisted();
    $this->doStoredDeviceCodeIsHashed();
    $this->doStoredHashCannotRedeemCode();
    $this->doExpiredCodeIsRejected();
    $this->doPendingCodesSurvivePolicyChanges();
    $this->doApprovalNeedsGrantCodesPermission();
    $this->doSettingsFormControlsIssuance();
    $this->doVerificationUriSettings();
    $this->doInvalidVerificationDestinationsDoNotIssueCodes();
    $this->doRapidPollingGetsSlowDown();
  }

  /**
   * Rejects bad authorization requests without issuing device codes.
   *
   * Needs: the public test consumer.
   * Leaves: one device code issued by the valid query scope case.
   */
  protected function doAuthorizationRequestErrors(): void {
    $client_id = $this->consumer->getClientId();
    $cases = [
      'invalid client' => [
        [RequestOptions::FORM_PARAMS => ['client_id' => 'invalid_client_id', 'scope' => self::REQUEST_SCOPE]],
        'invalid_client',
      ],
      'missing client_id' => [
        [RequestOptions::FORM_PARAMS => ['scope' => self::REQUEST_SCOPE]],
        'invalid_request',
      ],
      'array scope in body' => [
        [RequestOptions::FORM_PARAMS => ['client_id' => $client_id, 'scope' => ['bad']]],
        'invalid_request',
      ],
      'array scope in query' => [
        [
          RequestOptions::FORM_PARAMS => ['client_id' => $client_id],
          RequestOptions::QUERY => ['scope' => ['bad']],
        ],
        'invalid_request',
      ],
    ];
    foreach ($cases as $case => [$options, $error]) {
      $before = $this->countDeviceCodes();
      $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), $options + [RequestOptions::HTTP_ERRORS => FALSE]);
      $this->assertSame(400, $response->getStatusCode(), "Case '$case': status.");
      $this->assertSame($error, Json::decode((string) $response->getBody())['error'], "Case '$case': error code.");
      $this->assertSame($before, $this->countDeviceCodes(), "Case '$case': no device code is stored.");
    }

    // A valid query value takes precedence over a malformed body value.
    $before = $this->countDeviceCodes();
    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::QUERY => ['scope' => self::REQUEST_SCOPE],
      RequestOptions::FORM_PARAMS => ['client_id' => $client_id, 'scope' => ['bad']],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame($before + 1, $this->countDeviceCodes());
  }

  /**
   * Refuses a device authorization request that names no scope.
   *
   * Needs: the public test consumer and the request scope.
   * Leaves: one device code issued by the request with a scope.
   */
  protected function doDeviceAuthorizationRequiresScope(): void {
    $before = $this->countDeviceCodes();
    $this->postDeviceAuthorization();
    foreach ([[], ['scope' => ' ']] as $scope_parameter) {
      $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
        RequestOptions::FORM_PARAMS => ['client_id' => $this->consumer->getClientId()] + $scope_parameter,
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertSame(400, $response->getStatusCode());
      $this->assertSame('invalid_scope', Json::decode((string) $response->getBody())['error']);
    }
    $this->assertSame($before + 1, $this->countDeviceCodes(), 'Only the request with a scope stores a device code.');
  }

  /**
   * Polls, approves and redeems a device code, then refuses a second use.
   *
   * Needs: the public test consumer and the installed settings.
   * Leaves: a new user with "grant simple_oauth codes" logged in, with one
   *   redeemed device code and tokens.
   */
  protected function doApprovedCodeIsRedeemedOnce(): void {
    $response = $this->postDeviceAuthorization();
    $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
    $data = Json::decode((string) $response->getBody());
    // The device code is the polling secret, so it must not be short.
    $this->assertGreaterThan(20, strlen($data['device_code']));

    $pending = $this->pollToken($data['device_code']);
    $this->assertSame(400, $pending->getStatusCode());
    $this->assertSame('authorization_pending', Json::decode((string) $pending->getBody())['error']);

    $this->deviceUser = $this->drupalCreateUser(['grant simple_oauth codes']);
    $this->drupalLogin($this->deviceUser);
    $this->drupalGet('/oauth/device');
    $this->reviewAndAuthorize(['user_code' => $data['user_code']]);

    $response = $this->pollToken($data['device_code']);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertArrayHasKey('access_token', Json::decode((string) $response->getBody()));

    // A redeemed code can be neither approved again nor redeemed again.
    $token_count = $this->countTokens();
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $data['user_code']], 'Review request');
    $this->assertSession()->pageTextContains('This device authorization is no longer available');
    $response = $this->pollToken($data['device_code']);
    $this->assertSame(400, $response->getStatusCode());
    // The League server can reject the reuse at different validation steps.
    $this->assertContains(Json::decode((string) $response->getBody())['error'], ['invalid_grant', 'invalid_request']);
    $this->assertSame($token_count, $this->countTokens());
  }

  /**
   * Rejects a device code that the server never issued.
   *
   * Needs: the public test consumer.
   * Leaves: Nothing that later helpers use.
   */
  protected function doUnknownDeviceCodeIsRejected(): void {
    $response = $this->pollToken('invalid_device_code');
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_grant', Json::decode((string) $response->getBody())['error']);
  }

  /**
   * Rejects an unknown user code on the verification form.
   *
   * Needs: $this->deviceUser logged in (doApprovedCodeIsRedeemedOnce()).
   * Leaves: $this->deviceUser logged in with the verification flood cleared.
   */
  protected function doInvalidUserCodeIsRejected(): void {
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => 'INVALID_CODE'], 'Review request');
    $this->assertSession()->pageTextContains('Invalid user code');
    $this->clearVerificationFlood();
  }

  /**
   * Keeps a denied code denied through polling and a new approval attempt.
   *
   * Needs: the public test consumer, the installed settings, and
   *   $this->deviceUser logged in.
   * Leaves: $this->deviceUser logged in, with one denied device code.
   */
  protected function doDenialIsTerminal(): void {
    $data = $this->requestDeviceAuthorization();
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $data['user_code']], 'Review request');
    $this->submitForm([], 'Deny Access');
    $this->assertSession()->pageTextContains('Device authorization was denied');

    $denied = $this->loadDeviceCode($data['device_code']);
    $this->assertFalse($denied->getUserApproved());
    $this->assertSame((string) $this->deviceUser->id(), $denied->getUserIdentifier());

    $poll = $this->pollToken($data['device_code']);
    $this->assertSame('access_denied', Json::decode((string) $poll->getBody())['error']);
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $data['user_code']], 'Review request');
    $this->assertSession()->pageTextContains('This device authorization is no longer available');
    $later_poll = $this->pollToken($data['device_code']);
    $this->assertSame('access_denied', Json::decode((string) $later_poll->getBody())['error']);
  }

  /**
   * Keeps a revoked code revoked and its decision time unchanged.
   *
   * Needs: the public test consumer, the installed settings, and
   *   $this->deviceUser logged in.
   * Leaves: $this->deviceUser logged in, with one revoked device code.
   */
  protected function doRevocationIsTerminal(): void {
    $data = $this->requestDeviceAuthorization();
    $repository = $this->container->get('simple_oauth_device_flow.device_code_repository');
    $repository->revokeDeviceCode($data['device_code']);
    $revoked = $this->loadDeviceCode($data['device_code']);
    $decision_time = (int) $revoked->get('authorized_at')->value;
    $this->assertGreaterThan(0, $decision_time);
    $this->assertTrue($repository->isDeviceCodeRevoked($data['device_code']));

    // A distinct persisted time makes an accidental timestamp reset visible.
    $decision_time -= 60;
    $revoked->set('authorized_at', $decision_time)->save();
    $repository->getStorage()->resetCache();
    $repository->revokeDeviceCode($data['device_code']);
    $reloaded = $this->loadDeviceCode($data['device_code']);
    $this->assertSame($decision_time, (int) $reloaded->get('authorized_at')->value);

    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $data['user_code']], 'Review request');
    $this->assertSession()->pageTextContains('This device authorization is no longer available');
  }

  /**
   * Stores the requested scopes on the device code.
   *
   * Needs: nothing from earlier helpers.
   * Leaves: the 'read' and 'write' scopes and a scoped consumer.
   */
  protected function doScopesArePersisted(): void {
    // Scope IDs come from the scope names, so do not set 'id'.
    $scope_storage = $this->container->get('entity_type.manager')->getStorage('oauth2_scope');
    $scope_storage->create([
      'name' => 'read',
      'description' => 'Read access to resources',
    ])->save();
    $scope_storage->create([
      'name' => 'write',
      'description' => 'Write access to resources',
    ])->save();

    $scoped_consumer = Consumer::create([
      'label' => 'Test Scoped Device Client',
      'client_id' => 'test_scoped_client',
      'scopes' => ['read', 'write'],
      'confidential' => FALSE,
      'redirect' => ['http://localhost'],
      'access_token_expiration' => 300,
      'user_id' => $this->testUser->id(),
    ]);
    $scoped_consumer->get('grant_types')->appendItem(['value' => self::GRANT_TYPE]);
    $scoped_consumer->save();

    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => [
        'client_id' => $scoped_consumer->getClientId(),
        'scope' => 'read write',
      ],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $data = Json::decode((string) $response->getBody());

    $device = $this->loadDeviceCode($data['device_code']);
    $scope_ids = array_map(fn($scope) => $scope->getIdentifier(), $device->getScopes());
    $this->assertEqualsCanonicalizing(['read', 'write'], $scope_ids);
  }

  /**
   * Stores only the hash of an issued device code, also for its scopes.
   *
   * Needs: the 'test_scoped_client' consumer and its scopes from
   * doScopesArePersisted().
   * Leaves: one pending scoped device code.
   */
  protected function doStoredDeviceCodeIsHashed(): void {
    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => [
        'client_id' => 'test_scoped_client',
        'scope' => 'read write',
      ],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $raw = Json::decode((string) $response->getBody())['device_code'];
    $hash = hash('sha256', $raw);

    $database = $this->container->get('database');
    $base = $database->select('oauth2_device_code', 'd')
      ->fields('d', ['device_code'])
      ->condition('device_code', [$raw, $hash], 'IN')
      ->execute()->fetchCol();
    $this->assertSame([$hash], $base);
    $scopes = $database->select('oauth2_device_code__scopes', 's')
      ->fields('s', ['entity_id', 'revision_id']);
    $scopes->condition($scopes->orConditionGroup()
      ->condition('entity_id', [$raw, $hash], 'IN')
      ->condition('revision_id', [$raw, $hash], 'IN'));
    // One row for each of the two requested scopes.
    $rows = array_map(static fn(object $row): array => [$row->entity_id, $row->revision_id], $scopes->execute()->fetchAll());
    $this->assertSame([[$hash, $hash], [$hash, $hash]], $rows);
  }

  /**
   * Rejects the stored hash as a device code and accepts the raw code.
   *
   * Needs: the public test consumer, the installed settings, and
   *   $this->deviceUser logged in.
   * Leaves: $this->deviceUser logged in, with one redeemed device code and
   *   tokens.
   */
  protected function doStoredHashCannotRedeemCode(): void {
    $data = $this->requestDeviceAuthorization();
    $this->drupalGet('/oauth/device');
    $this->reviewAndAuthorize(['user_code' => $data['user_code']]);

    // A party that reads the database must not redeem the approved code.
    $token_count = $this->countTokens();
    $response = $this->pollToken(hash('sha256', $data['device_code']));
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_grant', Json::decode((string) $response->getBody())['error']);
    $this->assertSame($token_count, $this->countTokens());

    $this->assertSame(200, $this->pollToken($data['device_code'])->getStatusCode());
  }

  /**
   * Refuses tokens for an approved code after its lifetime ends.
   *
   * Needs: the public test consumer and the test user.
   * Leaves: one expired, approved device code.
   */
  protected function doExpiredCodeIsRejected(): void {
    $data = $this->requestDeviceAuthorization();
    $device = $this->loadDeviceCode($data['device_code']);

    // Keep the issued lifetime while moving issuance into the past.
    $lifetime = (int) $device->get('expires_at')->value - (int) $device->get('created_at')->value;
    $created_at = time() - $lifetime - 1;
    $device->set('created_at', $created_at);
    $device->set('expires_at', $created_at + $lifetime);
    $device->set('authorized_at', $created_at);
    $device->setUserIdentifier((string) $this->testUser->id());
    $device->setUserApproved(TRUE);
    $device->save();

    $token_count = $this->countTokens();
    $response = $this->pollToken($data['device_code']);
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('expired_token', Json::decode((string) $response->getBody())['error']);
    $this->assertSame($token_count, $this->countTokens());
  }

  /**
   * Accepts pending codes after the generation policy changes.
   *
   * Needs: the installed settings and $this->deviceUser logged in with a clear
   *   verification flood table.
   * Leaves: $this->deviceUser logged in. The settings are restored.
   */
  protected function doPendingCodesSurvivePolicyChanges(): void {
    $this->clearVerificationFlood();
    $config = $this->config('simple_oauth_device_flow.settings');
    $initial = $config->getRawData();
    $first = $this->requestDeviceAuthorization();
    $second = $this->requestDeviceAuthorization();
    $config->set('user_code_length', 11)->set('user_code_charset', '0123456789')
      ->set('user_code_format', 'XXXXXXXXXXX')->set('device_code_lifetime', 7200)
      ->set('max_authorization_attempts', 10)->save();
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => strtolower(str_replace('-', '', $first['user_code']))], 'Review request');
    $this->assertSession()->pageTextContains('Test Device Client');
    $this->assertNull($this->loadDeviceCode($first['device_code'])->getUserIdentifier());

    // Invalid runtime configuration blocks only new issuance, including between
    // review and consent, while the server-side confirmation stays bound.
    $config->set('user_code_length', 6)->set('user_code_charset', 'AB')
      ->set('device_code_lifetime', 1)->set('max_authorization_attempts', 1)->save();
    $before = $this->countDeviceCodes();
    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => ['client_id' => $this->consumer->getClientId(), 'scope' => self::REQUEST_SCOPE],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(500, $response->getStatusCode());
    $this->assertSame('server_error', Json::decode((string) $response->getBody())['error']);
    $this->assertSame($before, $this->countDeviceCodes());
    $this->submitForm([], 'Authorize Device');
    $this->assertSame((string) $this->deviceUser->id(), $this->loadDeviceCode($first['device_code'])->getUserIdentifier());
    $this->assertNull($this->loadDeviceCode($second['device_code'])->getUserIdentifier());

    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => strtolower($second['user_code'])], 'Review request');
    $this->submitForm([], 'Deny Access');
    $denied = $this->loadDeviceCode($second['device_code']);
    $this->assertFalse($denied->getUserApproved());
    $this->assertSame((string) $this->deviceUser->id(), $denied->getUserIdentifier());

    $config->setData($initial)->save();
  }

  /**
   * Lets only a user with "grant simple_oauth codes" approve a device.
   *
   * The user can lose the permission after the review step.
   *
   * Needs: the public test consumer and the installed settings.
   * Leaves: a user without the permission logged in, with one approved and
   *   one pending device code.
   */
  protected function doApprovalNeedsGrantCodesPermission(): void {
    $approver = $this->drupalCreateUser(['grant simple_oauth codes']);
    $this->drupalLogin($approver);
    $approved = $this->requestDeviceAuthorization();
    $this->drupalGet('/oauth/device');
    $this->reviewAndAuthorize(['user_code' => $approved['user_code']]);

    $pending = $this->requestDeviceAuthorization();
    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $pending['user_code']], 'Review request');
    user_role_revoke_permissions($approver->getRoles(TRUE)[0], ['grant simple_oauth codes']);
    $this->submitForm([], 'Authorize Device');
    $this->assertSession()->pageTextContains('You do not have permission to authorize devices.');
    $this->assertNull($this->loadDeviceCode($pending['device_code'])->getUserIdentifier());

    $this->drupalGet('/oauth/device');
    $this->assertSession()->pageTextContains('You do not have permission to authorize devices.');
    $this->assertSession()->buttonNotExists('Review request');
  }

  /**
   * Validates the settings form and issues codes with the saved values.
   *
   * Needs: the installed settings.
   * Leaves: an administrator who can approve devices logged in. The settings
   *   are restored.
   */
  protected function doSettingsFormControlsIssuance(): void {
    // Only administrators can open the settings form.
    $this->getSession()->reset();
    $this->loggedInUser = FALSE;
    $this->drupalGet(self::SETTINGS_PATH);
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->drupalCreateUser(['administer simple_oauth entities', 'grant simple_oauth codes']));
    $config = $this->config('simple_oauth_device_flow.settings');
    $initial = $config->getRawData();
    $invalid_values = [
      'lifetime 0' => ['device_code_lifetime' => 0],
      'lifetime 1.5' => ['device_code_lifetime' => 1.5],
      'polling interval 0' => ['polling_interval' => 0],
      'length 5' => ['user_code_length' => 5],
      'length 13' => ['user_code_length' => 13],
      'charset too small' => ['user_code_charset' => 'A'],
      'charset with repeats' => ['user_code_charset' => 'AA'],
      'charset with separator' => ['user_code_charset' => 'A-'],
      'lowercase charset' => ['user_code_charset' => 'ab'],
      'lifetime above attempt budget' => ['device_code_lifetime' => 86400],
    ];
    foreach ($invalid_values as $case => $values) {
      $this->drupalGet(self::SETTINGS_PATH);
      $this->submitForm($values, 'Save configuration');
      $this->assertSession()->pageTextNotContains('The configuration options have been saved');
      $this->assertSame($initial, $this->config('simple_oauth_device_flow.settings')->getRawData(), "Case '$case': settings are unchanged.");
    }

    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm([
      'device_code_lifetime' => 143,
      'polling_interval' => 7,
      // The former six-character setting is below the issuance safety floor.
      'user_code_length' => 9,
      'user_code_charset' => 'BCDFGHJKLMNPQRSTVWXYZ',
    ], 'Save configuration');
    $data = $this->requestDeviceAuthorization();
    $this->assertSame(143, $data['expires_in']);
    $this->assertSame(7, $data['interval']);
    $this->assertSame(9, strlen(str_replace('-', '', $data['user_code'])));
    $this->assertMatchesRegularExpression('/^[BCDFGHJKLMNPQRSTVWXYZ-]+$/D', $data['user_code']);
    $device = $this->loadDeviceCode($data['device_code']);
    $this->assertSame(143, (int) $device->get('expires_at')->value - (int) $device->get('created_at')->value);

    $config->setData($initial)->save();
  }

  /**
   * Uses the saved verification URI and verification_uri_complete settings.
   *
   * Needs: an administrator who can approve devices logged in and the
   *   installed settings.
   * Leaves: the alias deleted. The settings are restored.
   */
  protected function doVerificationUriSettings(): void {
    $config = $this->config('simple_oauth_device_flow.settings');
    $initial = $config->getRawData();
    $alias = PathAlias::create([
      'path' => '/oauth/device',
      'alias' => '/oauth/device-local',
    ]);
    $alias->save();
    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm([
      'verification_uri' => '/oauth/device-local',
      'verification_uri_complete' => FALSE,
    ], 'Save configuration');
    $data = $this->requestDeviceAuthorization();
    $this->assertSame($this->buildUrl('/oauth/device-local'), $data['verification_uri']);
    $this->assertArrayNotHasKey('verification_uri_complete', $data);
    $this->drupalGet($data['verification_uri']);
    $this->reviewAndAuthorize(['user_code' => $data['user_code']]);

    // The form keeps the legacy key in step with the canonical key.
    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm(['verification_uri_complete' => TRUE], 'Save configuration');
    $config = $this->config('simple_oauth_device_flow.settings');
    $this->assertTrue($config->get('verification_uri_complete'));
    $this->assertTrue($config->get('verification_uri_complete_enabled'));

    // Conflicting keys can be imported even though the form synchronizes them.
    $cases = [
      'canonical TRUE, legacy FALSE' => [TRUE, FALSE, TRUE],
      'canonical FALSE, legacy TRUE' => [FALSE, TRUE, FALSE],
      'legacy FALSE only' => [NULL, FALSE, FALSE],
      'legacy TRUE only' => [NULL, TRUE, TRUE],
      'neither key' => [NULL, NULL, TRUE],
    ];
    foreach ($cases as $case => [$canonical, $legacy, $include_complete]) {
      $config->clear('verification_uri_complete')->clear('verification_uri_complete_enabled');
      if ($canonical !== NULL) {
        $config->set('verification_uri_complete', $canonical);
      }
      if ($legacy !== NULL) {
        $config->set('verification_uri_complete_enabled', $legacy);
      }
      $config->save();
      $data = $this->requestDeviceAuthorization();
      $this->assertSame($this->buildUrl('/oauth/device-local'), $data['verification_uri'], "Case '$case': verification_uri.");
      if (!$include_complete) {
        $this->assertArrayNotHasKey('verification_uri_complete', $data, "Case '$case': no verification_uri_complete.");
        continue;
      }
      $complete = $data['verification_uri_complete'];
      $this->assertSame('/oauth/device-local', parse_url($complete, PHP_URL_PATH), "Case '$case': complete URI path.");
      $this->assertSame(parse_url($data['verification_uri'], PHP_URL_HOST), parse_url($complete, PHP_URL_HOST), "Case '$case': complete URI host.");
      parse_str((string) parse_url($complete, PHP_URL_QUERY), $query);
      $this->assertSame(['user_code' => $data['user_code']], $query, "Case '$case': complete URI query.");
      $this->drupalGet($complete);
      $this->assertSession()->fieldValueEquals('user_code', $data['user_code']);
    }

    // Without a stored URI the default path applies.
    $alias->delete();
    $config->clear('verification_uri')->save();
    $data = $this->requestDeviceAuthorization();
    $this->assertSame($this->buildUrl('/oauth/device'), $data['verification_uri']);
    $this->drupalGet($data['verification_uri_complete']);
    $this->assertSession()->fieldValueEquals('user_code', $data['user_code']);
    $this->reviewAndAuthorize([]);

    $config->setData($initial)->save();
  }

  /**
   * Refuses unsafe verification URIs in the form and at issuance.
   *
   * Needs: an administrator logged in, and no '/oauth/device-local' alias.
   * Leaves: the verification URI set to '/oauth/device'.
   */
  protected function doInvalidVerificationDestinationsDoNotIssueCodes(): void {
    $config = $this->config('simple_oauth_device_flow.settings');
    $this->drupalGet(self::SETTINGS_PATH);
    foreach ([
      'https://example.com/device',
      '//example.com/device',
      '/\\example.com',
      '/' . rawurlencode('//example.com'),
      '/oauth/device?redirect=evil',
      '/oauth/device#fragment',
      '',
      '/oauth/../device',
      '/device',
      '/oauth/device-local',
      '/',
      '/user/login',
      '/oauth/device_authorization',
    ] as $invalid) {
      $this->submitForm(['verification_uri' => $invalid], 'Save configuration');
      $this->assertSession()->pageTextNotContains('The configuration options have been saved');
      // Imported configuration skips the form validation.
      $config->set('verification_uri', $invalid)->save();
      $before = $this->countDeviceCodes();
      $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
        RequestOptions::FORM_PARAMS => ['client_id' => $this->consumer->getClientId(), 'scope' => self::REQUEST_SCOPE],
        RequestOptions::HTTP_ERRORS => FALSE,
        RequestOptions::ALLOW_REDIRECTS => FALSE,
      ]);
      $this->assertSame(500, $response->getStatusCode(), "Case '$invalid': status.");
      $error = Json::decode((string) $response->getBody());
      $this->assertSame('server_error', $error['error'], "Case '$invalid': error code.");
      $this->assertArrayNotHasKey('verification_uri', $error, "Case '$invalid': no verification_uri.");
      $this->assertFalse($response->hasHeader('Location'), "Case '$invalid': no redirect.");
      $this->assertSame($before, $this->countDeviceCodes(), "Case '$invalid': no device code is stored.");
      $config->set('verification_uri', '/oauth/device')->save();
    }
  }

  /**
   * Answers slow_down when a device polls before the interval ends.
   *
   * Needs: the public test consumer.
   * Leaves: the polling interval restored to its earlier value.
   */
  protected function doRapidPollingGetsSlowDown(): void {
    $settings = $this->config('simple_oauth_device_flow.settings');
    $original_interval = $settings->get('polling_interval');
    $settings->set('polling_interval', 60)->save();
    try {
      $data = $this->requestDeviceAuthorization();
      // The first poll is pending and stores the polling time.
      $this->pollToken($data['device_code']);
      $device = $this->loadDeviceCode($data['device_code']);
      $this->assertNotNull($device->getLastPolledAt());

      // Store a recent poll so no wall-clock delay is needed. The second
      // round shows that a slow_down answer does not reset the limit.
      foreach (['first early poll', 'repeated early poll'] as $case) {
        $device->setLastPolledAt(new \DateTimeImmutable());
        $device->save();
        $response = $this->pollToken($data['device_code']);
        $this->assertSame(400, $response->getStatusCode(), "Case '$case': status.");
        $this->assertSame('slow_down', Json::decode((string) $response->getBody())['error'], "Case '$case': error code.");
      }
    }
    finally {
      $settings->set('polling_interval', $original_interval)->save();
    }
  }

  /**
   * Clears recorded verification flood entries so helpers can reuse one user.
   */
  private function clearVerificationFlood(): void {
    $database = $this->container->get('database');
    if ($database->schema()->tableExists('flood')) {
      $database->truncate('flood')->execute();
    }
  }

  /**
   * Reviews client identity and requested access before authorizing a device.
   *
   * @param array $edit
   *   The code-entry form values, or an empty array for a prefilled code.
   */
  private function reviewAndAuthorize(array $edit): void {
    $this->submitForm($edit, 'Review request');
    $this->assertSession()->pageTextContains('Test Device Client');
    $this->assertSession()->pageTextContains('Requested access');
    $this->submitForm([], 'Authorize Device');
    $this->assertSession()->pageTextContains('Device authorized successfully');
  }

  /**
   * Posts a device authorization request with the request scope.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The response, after a check for status 200.
   */
  private function postDeviceAuthorization(): ResponseInterface {
    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => [
        'client_id' => $this->consumer->getClientId(),
        'scope' => self::REQUEST_SCOPE,
      ],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    return $response;
  }

  /**
   * Requests device authorization for the test consumer.
   *
   * @return array
   *   The device authorization response data.
   */
  private function requestDeviceAuthorization(): array {
    return Json::decode((string) $this->postDeviceAuthorization()->getBody());
  }

  /**
   * Polls the token endpoint with a device code for the test consumer.
   *
   * @param string $device_code
   *   The device code.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The token endpoint response.
   */
  private function pollToken(string $device_code): ResponseInterface {
    return $this->httpClient->post($this->buildUrl('/oauth/token'), [
      RequestOptions::FORM_PARAMS => [
        'grant_type' => self::GRANT_TYPE,
        'device_code' => $device_code,
        'client_id' => $this->consumer->getClientId(),
      ],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
  }

  /**
   * Loads a device code from storage, without the static cache.
   *
   * @param string $device_code
   *   The raw device code that the client received.
   *
   * @return \Drupal\simple_oauth_device_flow\Entity\DeviceCode
   *   The stored device code entity.
   */
  private function loadDeviceCode(string $device_code): DeviceCode {
    $id = DeviceCode::hashDeviceCode($device_code);
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_device_code');
    $storage->resetCache([$id]);
    $device = $storage->load($id);
    $this->assertInstanceOf(DeviceCode::class, $device);
    return $device;
  }

  /**
   * Counts the stored device codes.
   *
   * @return int
   *   The number of device code entities.
   */
  private function countDeviceCodes(): int {
    return $this->container->get('entity_type.manager')->getStorage('oauth2_device_code')
      ->getQuery()->accessCheck(FALSE)->count()->execute();
  }

  /**
   * Counts the stored OAuth tokens.
   *
   * @return int
   *   The number of token entities.
   */
  private function countTokens(): int {
    return $this->container->get('entity_type.manager')->getStorage('oauth2_token')
      ->getQuery()->accessCheck(FALSE)->count()->execute();
  }

}
