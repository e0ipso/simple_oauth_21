<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_21\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Session\AccountInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\simple_oauth\Functional\SimpleOauthTestTrait;
use Drupal\simple_oauth\Entity\Oauth2Scope;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth_21\Trait\DebugLoggingTrait;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests the OAuth 2.1 dashboard and flows across the enabled submodules.
 *
 * The RFC 8414, RFC 9728 and RFC 7591 endpoints have their own tests in the
 * server metadata and client registration submodules. This class tests the
 * compliance dashboard and the checks that need all submodules together.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8414 OAuth 2.0 Authorization Server Metadata
 * @see https://www.rfc-editor.org/rfc/rfc7591 OAuth 2.0 Dynamic Client Registration
 */
#[Group('simple_oauth_21')]
#[Group('functional')]
#[Group('oauth_comprehensive')]
#[RunTestsInSeparateProcesses]
final class ComprehensiveOAuth21FunctionalTest extends BrowserTestBase {

  use DebugLoggingTrait;
  use SimpleOauthTestTrait;

  /**
   * The device code grant type.
   */
  private const DEVICE_GRANT = 'urn:ietf:params:oauth:grant-type:device_code';


  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'consumers',
    'serialization',
    'simple_oauth',
    'simple_oauth_21',
    'simple_oauth_client_registration',
    'simple_oauth_device_flow',
    'simple_oauth_server_metadata',
    'simple_oauth_pkce',
    'simple_oauth_native_apps',
  ];

  /**
   * {@inheritdoc}
   *
   * The device flow module has no schema for its grant type in a scope.
   */
  protected static $configSchemaCheckerExclusions = ['simple_oauth.oauth2_scope.device_content'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\Client
   */
  protected $httpClient;

  /**
   * Admin user with OAuth permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->logDebug('Starting comprehensive OAuth 2.1 test setup');

    // Set up HTTP client.
    $this->httpClient = $this->container->get('http_client_factory')
      ->fromOptions(['base_uri' => $this->baseUrl]);

    // Create admin user.
    $this->adminUser = $this->drupalCreateUser([
      'administer simple_oauth entities',
    ]);

    // Ensure clean cache state.
    $this->clearAllTestCaches();

    // Clear registration_endpoint config to ensure auto-discovery works.
    $config = $this->container->get('config.factory')
      ->getEditable('simple_oauth_server_metadata.settings');
    $config->clear('registration_endpoint')->save();

    $this->logDebug('Setup complete');
  }

  /**
   * Tests the OAuth 2.1 dashboard and the cross-module flows on one site.
   *
   * The configuration helper runs last, because it changes settings.
   */
  public function testComprehensiveOauth21Functionality(): void {
    $this->doDashboardAccessControl();
    $this->doDashboardRfcStatus();
    $this->doRfc8414IssuerFormat();
    $this->doClientRegistrationWorkflow();
    $this->doSelfRegisteredDeviceClient();
    $this->doConfigurationPropagation();
  }

  /**
   * Tests that only users with the admin permission see the dashboard.
   *
   * Needs: the admin user from setUp(), and no logged-in user.
   * Leaves: the admin user logged in.
   */
  protected function doDashboardAccessControl(): void {
    $this->logDebug('Testing dashboard access control');

    // Anonymous users must not have access.
    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21');
    $this->assertSession()->statusCodeEquals(403);

    // Admin users have access.
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21');
    $this->assertSession()->pageTextContains('OAuth 2.1 RFC Implementation Status');
  }

  /**
   * Tests that the dashboard shows a row for each RFC.
   *
   * Needs: the admin user logged in (doDashboardAccessControl()).
   * Leaves: Nothing that later helpers use.
   */
  protected function doDashboardRfcStatus(): void {
    $this->logDebug('Testing dashboard RFC status display');

    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21');

    // Verify RFC matrix displays expected RFCs.
    $this->assertSession()->pageTextContains('PKCE (Proof Key for Code Exchange)');
    $this->assertSession()->pageTextContains('OAuth Server Metadata');
    $this->assertSession()->pageTextContains('OAuth for Native Apps');
    $this->assertSession()->pageTextContains('Dynamic Client Registration');
    $this->assertSession()->pageTextContains('Device Authorization Grant');
  }

  /**
   * Tests the RFC 8414 issuer format with all submodules enabled.
   *
   * Needs: the default server metadata settings.
   * Leaves: Nothing that later helpers use.
   *
   * @see https://www.rfc-editor.org/rfc/rfc8414#section-2
   */
  protected function doRfc8414IssuerFormat(): void {
    $this->logDebug('Testing RFC 8414 issuer format');

    $this->drupalGet('/.well-known/oauth-authorization-server');
    $metadata = Json::decode($this->getSession()->getPage()->getContent());

    // RFC 8414 section 2: the issuer is a URL without a fragment.
    $this->assertStringStartsWith('http', $metadata['issuer'], 'Issuer must be a valid HTTP(S) URL');
    $this->assertStringNotContainsString('#', $metadata['issuer'], 'Issuer URL must not contain fragment');
  }

  /**
   * Tests RFC 7591 registration with all submodules enabled.
   *
   * Checks credential lengths and the metadata fields that the client
   * registration tests do not check.
   *
   * Needs: the registration endpoint.
   * Leaves: one registered client that later helpers do not use.
   *
   * @see https://www.rfc-editor.org/rfc/rfc7591
   */
  protected function doClientRegistrationWorkflow(): void {
    $this->logDebug('Testing client registration workflow');

    $client_metadata = [
      'client_name' => 'Comprehensive Test Client',
      'redirect_uris' => ['https://example.com/callback', 'https://app.example.com/oauth/callback'],
      'grant_types' => ['authorization_code', 'refresh_token'],
      'response_types' => ['code'],
      'scope' => 'openid profile email',
      'client_uri' => 'https://example.com',
      'logo_uri' => 'https://example.com/logo.png',
      'tos_uri' => 'https://example.com/terms',
      'policy_uri' => 'https://example.com/privacy',
      'contacts' => ['admin@example.com', 'support@example.com'],
      'software_id' => 'comprehensive-test-client',
      'software_version' => '1.0.0',
    ];

    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $client_metadata,
      RequestOptions::HEADERS => [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
      ],
    ]);
    $response->getBody()->rewind();
    $client_data = Json::decode($response->getBody()->getContents());

    // Validate security requirements.
    $this->assertGreaterThanOrEqual(16, strlen($client_data['client_id']), 'client_id should be sufficiently long');
    $this->assertGreaterThanOrEqual(32, strlen($client_data['client_secret']), 'client_secret should be sufficiently long');
    $this->assertGreaterThanOrEqual(16, strlen($client_data['registration_access_token']), 'registration_access_token should be secure');

    // Validate metadata preservation.
    $metadata_fields = [
      'redirect_uris',
      'logo_uri',
      'tos_uri',
      'policy_uri',
      'contacts',
      'software_id',
      'software_version',
    ];
    foreach ($metadata_fields as $field) {
      $this->assertEquals($client_metadata[$field], $client_data[$field] ?? NULL, "Client metadata field should match input: $field");
    }
  }

  /**
   * Tests the device flow of a self-registered client with all sub-modules.
   *
   * Needs: the registration endpoint.
   * Leaves: the device grant in allowed_grant_types, the scope
   *   device:content, and an anonymous browser session.
   */
  protected function doSelfRegisteredDeviceClient(): void {
    $this->setUpKeys();
    Oauth2Scope::create([
      'name' => 'device:content',
      'description' => 'Device content',
      'grant_types' => [self::DEVICE_GRANT => ['status' => TRUE]],
      'umbrella' => FALSE,
      'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'granularity_configuration' => ['permission' => 'access content'],
    ])->save();
    $settings = $this->config('simple_oauth_client_registration.settings');
    $settings->set('allowed_grant_types', [...$settings->get('allowed_grant_types'), self::DEVICE_GRANT])->save();
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'client_name' => 'Device client',
        'grant_types' => [self::DEVICE_GRANT],
        'token_endpoint_auth_method' => 'none',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $client_id = Json::decode((string) $response->getBody())['client_id'];

    $authorize = fn (array $scope): ResponseInterface => $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => ['client_id' => $client_id] + $scope,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    // Runs the device flow for a user and returns the token response.
    $device_token = function (AccountInterface $user) use ($client_id, $authorize): array {
      $response = $authorize(['scope' => 'device:content']);
      $this->assertSame(200, $response->getStatusCode());
      $device = Json::decode((string) $response->getBody());
      $this->drupalLogin($user);
      $this->drupalGet('/oauth/device');
      if ($this->getSession()->getPage()->hasButton('Review request')) {
        $this->submitForm(['user_code' => $device['user_code']], 'Review request');
        $this->submitForm([], 'Authorize Device');
      }
      // A logout revokes the tokens of the user.
      $this->getSession()->reset();
      $this->loggedInUser = FALSE;
      $response = $this->httpClient->post($this->buildUrl('/oauth/token'), [
        RequestOptions::FORM_PARAMS => [
          'grant_type' => self::DEVICE_GRANT,
          'client_id' => $client_id,
          'device_code' => $device['device_code'],
        ],
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      return Json::decode((string) $response->getBody());
    };

    $this->assertArrayHasKey('access_token', $device_token($this->drupalCreateUser(['grant simple_oauth codes'])));
    // A user without the permission cannot approve, so the code stays pending.
    $this->assertSame('authorization_pending', $device_token($this->drupalCreateUser())['error'] ?? NULL);
    $response = $authorize([]);
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_scope', Json::decode((string) $response->getBody())['error']);
  }

  /**
   * Tests that registration endpoint settings reach the metadata document.
   *
   * Needs: no registration_endpoint setting (setUp()).
   * Leaves: no registration_endpoint setting.
   */
  protected function doConfigurationPropagation(): void {
    $this->logDebug('Testing configuration propagation');

    $config = $this->container->get('config.factory')
      ->getEditable('simple_oauth_server_metadata.settings');

    // Without a setting, the endpoint of the client registration submodule is
    // detected.
    $this->drupalGet('/.well-known/oauth-authorization-server');
    $http_metadata = Json::decode($this->getSession()->getPage()->getContent());
    $this->assertStringContainsString('/oauth/register', $http_metadata['registration_endpoint'] ?? '', 'HTTP endpoint should advertise the auto-detected endpoint');

    // An explicit setting overrides the detected endpoint.
    $custom_endpoint = 'https://custom.example.com/oauth/register';
    $config->set('registration_endpoint', $custom_endpoint)->save();
    $this->drupalGet('/.well-known/oauth-authorization-server');
    $http_metadata = Json::decode($this->getSession()->getPage()->getContent());
    $this->assertEquals($custom_endpoint, $http_metadata['registration_endpoint'] ?? NULL, 'HTTP endpoint should reflect explicit configuration');

    // Restore auto-detection.
    $config->clear('registration_endpoint')->save();
  }

  /**
   * Clears all test-relevant caches.
   *
   * Ensures clean cache state for reliable testing across contexts.
   */
  protected function clearAllTestCaches(): void {
    $cache_backends = [
      'cache.default',
      'cache.data',
      'cache.config',
      'cache.discovery',
      'cache.bootstrap',
      'cache.render',
      'cache.entity',
      'cache.menu',
    ];

    foreach ($cache_backends as $cache_service) {
      $cache_backend = $this->container->get($cache_service);
      $cache_backend->deleteAll();
    }

    Cache::invalidateTags([
      'simple_oauth_server_metadata',
      'config:simple_oauth.settings',
      'config:simple_oauth_server_metadata.settings',
      'oauth2_grant_plugins',
      'route_match',
    ]);
  }

}
