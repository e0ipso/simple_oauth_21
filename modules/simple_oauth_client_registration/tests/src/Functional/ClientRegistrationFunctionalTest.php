<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_client_registration\Functional;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Component\Serialization\Json;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\simple_oauth\Functional\SimpleOauthTestTrait;
use Drupal\consumers\Entity\ConsumerInterface;
use Drupal\simple_oauth\Entity\Oauth2Scope;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth\Plugin\Field\FieldType\Oauth2ScopeReferenceItemListInterface;
use Drupal\simple_oauth\Plugin\Validation\Constraint\Oauth2PrivilegedConsumerField;
use Drupal\simple_oauth_client_registration\Dto\ClientRegistration;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Functional tests for the RFC 7591 and RFC 7592 client registration endpoints.
 *
 * One site runs all scenarios. The test method calls one helper for each
 * scenario. Each helper docblock states the state it needs and leaves.
 */
#[Group('simple_oauth_client_registration')]
#[Group('functional')]
#[RunTestsInSeparateProcesses]
final class ClientRegistrationFunctionalTest extends BrowserTestBase {

  use SimpleOauthTestTrait;

  /**
   * The notice that a self-registered client shows to the user.
   */
  private const SELF_REGISTERED_NOTICE = 'This application registered itself on this site. The site administrators did not review it, and its name is not verified.';

  /**
   * The label of the redirect target on the consent page.
   */
  private const REDIRECT_LABEL = 'After your decision, this site sends you to';

  /**
   * The device authorization grant type.
   */
  private const DEVICE_GRANT = 'urn:ietf:params:oauth:grant-type:device_code';

  /**
   * The path of the registration settings form.
   */
  private const SETTINGS_PATH = '/admin/config/services/simple-oauth/oauth-21/client-registration';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'dblog',
    'simple_oauth',
    'simple_oauth_21',
    'simple_oauth_client_registration',
    'simple_oauth_device_flow',
    'simple_oauth_registration_test',
    'simple_oauth_server_metadata',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The HTTP client, with the site under test as base URI.
   *
   * @var \GuzzleHttp\Client
   */
  protected ClientInterface $httpClient;

  /**
   * The registration response of the client that doClientRegistration() made.
   *
   * @var array<string, mixed>
   */
  private array $registration = [];

  /**
   * Cached session cookies for the privileged fixture administrator.
   *
   * @var \GuzzleHttp\Cookie\CookieJar|null
   */
  private ?CookieJar $registrationAdminCookies = NULL;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->httpClient = $this->container->get('http_client_factory')
      ->fromOptions(['base_uri' => $this->baseUrl]);
    $this->setUpKeys();
  }

  /**
   * Tests the client registration endpoints and their security rules.
   */
  public function testClientRegistration(): void {
    $this->doClientRegistration();
    $this->doClientManagement();
    $this->doRegistrationTokenAuthentication();
    $this->doRegistrationErrorConditions();
    $this->doRegistrationLimitsListValues();
    $this->doRegistrationEndpointAdvertised();
    $this->doRedirectUriFragmentsAreAtomic();
    $this->doRedirectTransportValidationIsAtomic();
    $this->doClientManagementLifecycle();
    $this->doDefaultGrantTypes();
    $this->doGrantTypeAllowlist();
    $this->doGrantTypeAllowlistForm();
    $this->doRequestedScopesArePersistedAndReported();
    $this->doClientCredentialsRegistrationPrivilege();
    $this->doRequestedScopesRespectGrantTypes();
    $this->doClientCredentialsAllowlistCannotBeChanged();
    $this->doPublicClientRequiresCodeChallenge();
    $this->doSelfRegisteredClientNotices();
    $this->doSelfRegisteredAuthorizationErrorRedirects();
    $this->doRegistrantUpdateResetsConsentTrust();
    $this->doSecretFailureAtomicityAndLogging();
    $this->doScopesWithoutAuthorizationCodeField();
    $this->doStaticScopeResponsesMatchStoredScopes();
  }

  /**
   * Tests the RFC 7591 registration response.
   *
   * Needs: a clean install.
   * Leaves: the registered client in $this->registration.
   */
  protected function doClientRegistration(): void {
    $this->registration = $this->registerTestClient();
    $data = $this->registration;

    $this->assertNotEmpty($data['client_id'], 'Client ID is generated.');
    $this->assertNotEmpty($data['client_secret'], 'Client secret is generated.');
    $this->assertNotEmpty($data['registration_access_token'], 'Registration access token is generated.');
    $this->assertStringContainsString('/oauth/register/', $data['registration_client_uri'], 'Registration client URI is provided.');
    $this->assertEquals('Test OAuth Client', $data['client_name'], 'Client name matches.');
    $this->assertEquals(['https://example.com/callback'], $data['redirect_uris'], 'Redirect URIs match.');
    $this->assertEquals(['authorization_code', 'refresh_token'], $data['grant_types'], 'Grant types match.');
    $this->assertEquals('https://example.com', $data['client_uri'], 'Client URI matches.');
    $this->assertEquals(['admin@example.com'], $data['contacts'], 'Contacts match.');
  }

  /**
   * Tests the RFC 7592 read and update operations.
   *
   * Needs: the client in $this->registration.
   * Leaves: that client renamed to "Updated OAuth Client".
   */
  protected function doClientManagement(): void {
    $uri = $this->buildUrl('/oauth/register/' . $this->registration['client_id']);
    $headers = ['Authorization' => 'Bearer ' . $this->registration['registration_access_token']];

    $response = $this->httpClient->get($uri, [RequestOptions::HEADERS => $headers]);
    $this->assertEquals(200, $response->getStatusCode(), 'GET client metadata succeeds.');
    $this->assertEquals('Test OAuth Client', Json::decode((string) $response->getBody())['client_name'], 'GET returns the client name.');

    $response = $this->httpClient->put($uri, [
      RequestOptions::JSON => [
        'client_name' => 'Updated OAuth Client',
        'redirect_uris' => ['https://newexample.com/callback'],
        'client_uri' => 'https://newexample.com',
      ],
      RequestOptions::HEADERS => $headers,
    ]);
    $this->assertEquals(200, $response->getStatusCode(), 'PUT client metadata succeeds.');
    $data = Json::decode((string) $response->getBody());
    $this->assertEquals('Updated OAuth Client', $data['client_name'], 'PUT updates the client name.');
    $this->assertEquals(['https://newexample.com/callback'], $data['redirect_uris'], 'PUT updates the redirect URIs.');
  }

  /**
   * Tests that reading a client needs its registration access token.
   *
   * Needs: the client in $this->registration.
   * Leaves: nothing that later helpers use.
   */
  protected function doRegistrationTokenAuthentication(): void {
    $uri = $this->buildUrl('/oauth/register/' . $this->registration['client_id']);
    $cases = [
      'no token' => [],
      'invalid token' => ['Authorization' => 'Bearer invalid-token'],
    ];
    foreach ($cases as $case => $headers) {
      $response = $this->httpClient->get($uri, [
        RequestOptions::HEADERS => $headers,
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertEquals(400, $response->getStatusCode(), "Case '$case': the request is rejected.");
    }
  }

  /**
   * Tests the RFC 7591 errors for a malformed registration request.
   *
   * Needs: a site with registration open.
   * Leaves: nothing that later helpers use.
   */
  protected function doRegistrationErrorConditions(): void {
    $cases = [
      'empty body' => [],
      'invalid JSON' => [RequestOptions::BODY => 'invalid json{'],
      'empty JSON object' => [RequestOptions::BODY => '{}'],
      'invalid redirect URI' => [
        RequestOptions::JSON => [
          'client_name' => 'Invalid Client',
          'redirect_uris' => ['not-a-url'],
        ],
      ],
    ];
    foreach ($cases as $case => $options) {
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), $options + [
        RequestOptions::HEADERS => ['Content-Type' => 'application/json'],
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertEquals(400, $response->getStatusCode(), "Case '$case': the request is rejected.");
      $this->assertEquals('invalid_client_metadata', Json::decode((string) $response->getBody())['error'], "Case '$case': the error code is correct.");
    }
  }

  /**
   * Tests that each list field of the client metadata has at most 10 values.
   *
   * Needs: a site with registration open and authorization_code allowed.
   * Leaves: one more registered client.
   */
  protected function doRegistrationLimitsListValues(): void {
    $redirect_uris = array_map(static fn (int $i): string => 'https://example.com/callback/' . $i, range(1, 11));
    $send = function (string $method, string $path, array $metadata, array $headers = []): array {
      $response = $this->httpClient->request($method, $this->buildUrl($path), [
        RequestOptions::JSON => $metadata,
        RequestOptions::HEADERS => $headers,
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      return [$response->getStatusCode(), Json::decode((string) $response->getBody())];
    };
    [$status, $registration] = $send('POST', '/oauth/register', ['redirect_uris' => array_slice($redirect_uris, 0, 10)]);
    $this->assertSame(201, $status, 'A list of 10 values is accepted.');

    $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
    $over_limit = [
      'redirect_uris' => $redirect_uris,
      'contacts' => array_map(static fn (int $i): string => 'admin' . $i . '@example.com', range(1, 11)),
      'grant_types' => array_fill(0, 11, 'authorization_code'),
      'response_types' => array_fill(0, 11, 'code'),
    ];
    foreach ($over_limit as $field => $values) {
      $metadata = [$field => $values] + ['redirect_uris' => [$redirect_uris[0]]];
      foreach ([
        'POST' => $send('POST', '/oauth/register', $metadata),
        'PUT' => $send('PUT', '/oauth/register/' . $registration['client_id'], $metadata, $headers),
      ] as $method => [$status, $body]) {
        $this->assertSame(400, $status, "$method with 11 $field values");
        $this->assertSame('invalid_client_metadata', $body['error'], "$method with 11 $field values");
      }
    }
  }

  /**
   * Tests that the RFC 8414 document advertises the registration endpoint.
   *
   * Needs: registration open and no configured registration endpoint.
   * Leaves: nothing that later helpers use.
   */
  protected function doRegistrationEndpointAdvertised(): void {
    $response = $this->httpClient->get($this->buildUrl('/.well-known/oauth-authorization-server'));
    $this->assertEquals(200, $response->getStatusCode(), 'The authorization server metadata is available.');
    $metadata = Json::decode((string) $response->getBody());
    $this->assertStringContainsString('/oauth/register', $metadata['registration_endpoint'] ?? '', 'The metadata advertises the registration endpoint.');
  }

  /**
   * Tests that a fragment in any redirect URI rejects the whole request.
   *
   * Needs: a site with registration open.
   * Leaves: one more registered client.
   */
  protected function doRedirectUriFragmentsAreAtomic(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $redirects = [
      'https://example.com/callback/path?state=one%23two',
      'com.example.app://oauth/callback?source=registration',
      'https://example.org/another/path?mode=login',
    ];
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'client_name' => 'Fragment-free redirects',
        'application_type' => 'native',
        'redirect_uris' => $redirects,
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $registration = Json::decode((string) $response->getBody());
    $this->assertSame($redirects, $registration['redirect_uris']);
    $management_uri = $this->buildUrl('/oauth/register/' . $registration['client_id']);
    $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
    $response = $this->httpClient->get($management_uri, [RequestOptions::HEADERS => $headers]);
    $original_metadata = Json::decode((string) $response->getBody());
    $storage->resetCache();
    $count = count($storage->loadMultiple());

    foreach (array_keys($redirects) as $position) {
      foreach (['#fragment', '#'] as $fragment) {
        $invalid_redirects = $redirects;
        $invalid_redirects[$position] .= $fragment;
        foreach (['POST', 'PUT'] as $method) {
          $case = "Case '$method $fragment at position $position'";
          $response = $this->httpClient->request($method, $method === 'POST' ? $this->buildUrl('/oauth/register') : $management_uri, [
            RequestOptions::JSON => [
              'client_name' => 'Rejected fragment update',
              'application_type' => 'native',
              'redirect_uris' => $invalid_redirects,
            ],
            RequestOptions::HEADERS => $method === 'PUT' ? $headers : [],
            RequestOptions::HTTP_ERRORS => FALSE,
          ]);
          $this->assertSame(400, $response->getStatusCode(), "$case: the request is rejected.");
          $this->assertSame('invalid_client_metadata', Json::decode((string) $response->getBody())['error'], "$case: the error code is correct.");
          $storage->resetCache();
          $this->assertCount($count, $storage->loadMultiple(), "$case: rejected metadata does not create a consumer.");
          $response = $this->httpClient->get($management_uri, [RequestOptions::HEADERS => $headers]);
          $this->assertSame($original_metadata, Json::decode((string) $response->getBody()), "$case: rejected metadata does not change the registered client.");
        }
      }
    }

    $updated_redirects = array_reverse($redirects);
    $response = $this->httpClient->put($management_uri, [
      RequestOptions::JSON => ['redirect_uris' => $updated_redirects],
      RequestOptions::HEADERS => $headers,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame($updated_redirects, Json::decode((string) $response->getBody())['redirect_uris']);
    $response = $this->httpClient->get($management_uri, [RequestOptions::HEADERS => $headers]);
    $this->assertSame($updated_redirects, Json::decode((string) $response->getBody())['redirect_uris']);
  }

  /**
   * Tests the redirect transport rules on creation and on update.
   *
   * Needs: a site with registration open.
   * Leaves: more registered clients.
   */
  protected function doRedirectTransportValidationIsAtomic(): void {
    $registration = $this->registerTestClient();
    $management_uri = $this->buildUrl('/oauth/register/' . $registration['client_id']);
    $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $https = 'https://example.com/callback';
    $custom = 'com.example.app://oauth/callback';
    $ipv4 = 'http://127.0.0.1:49152/callback';
    $ipv6 = 'http://[::1]:49153/callback';
    $public_http = 'http://example.com/callback';
    $cases = [
      'inferred public HTTP' => [NULL, [$public_http], FALSE],
      'web public HTTP' => ['web', [$public_http], FALSE],
      'native public HTTP' => ['native', [$public_http], FALSE],
      'mixed invalid last' => ['native', [$https, $public_http], FALSE],
      'mixed invalid first' => ['native', [$public_http, $custom], FALSE],
      'web custom scheme' => ['web', [$custom], FALSE],
      'web IPv4 loopback' => ['web', [$ipv4], FALSE],
      'web IPv6 loopback' => ['web', [$ipv6], FALSE],
      'web HTTPS' => ['web', [$https], TRUE],
      'native custom scheme' => ['native', [$custom], TRUE],
      'native IPv4 loopback' => ['native', [$ipv4], TRUE],
      'native IPv6 loopback' => ['native', [$ipv6], TRUE],
      'inferred native redirects' => [NULL, [$custom, $ipv4, $ipv6], TRUE],
    ];
    foreach ($cases as $case => [$application_type, $redirects, $valid]) {
      foreach (['POST', 'PUT'] as $method) {
        $context = "Case '$case / $method'";
        $storage->resetCache();
        $original_storage = [];
        foreach ($storage->loadMultiple() as $id => $consumer) {
          $original_storage[$id] = $consumer->toArray();
        }
        $metadata = [
          'client_name' => $context,
          'redirect_uris' => $redirects,
        ];
        if ($application_type !== NULL) {
          $metadata['application_type'] = $application_type;
        }
        $response = $this->httpClient->request($method, $method === 'POST' ? $this->buildUrl('/oauth/register') : $management_uri, [
          RequestOptions::JSON => $metadata,
          RequestOptions::HEADERS => $method === 'PUT' ? $headers : [],
          RequestOptions::HTTP_ERRORS => FALSE,
        ]);
        $this->assertSame($valid ? ($method === 'POST' ? 201 : 200) : 400, $response->getStatusCode(), $context);
        $data = Json::decode((string) $response->getBody());
        $storage->resetCache();
        if (!$valid) {
          $this->assertSame('invalid_client_metadata', $data['error'], $context);
          $current_storage = [];
          foreach ($storage->loadMultiple() as $id => $consumer) {
            $current_storage[$id] = $consumer->toArray();
          }
          $this->assertSame($original_storage, $current_storage, $context . ': rejected metadata leaves storage unchanged.');
          continue;
        }
        $this->assertSame($redirects, $data['redirect_uris'], $context);
        $consumers = $storage->loadByProperties(['client_id' => $data['client_id']]);
        $this->assertCount(1, $consumers, $context);
        $consumer = reset($consumers);
        $this->assertInstanceOf(ConsumerInterface::class, $consumer, $context);
        $this->assertSame($redirects, array_column($consumer->get('redirect')->getValue(), 'value'), $context);
      }
    }

    // application_type applies to the current request. A name-only update must
    // keep the native redirects that the last inferred update stored.
    $response = $this->httpClient->put($management_uri, [
      RequestOptions::JSON => ['client_name' => 'Renamed native client'],
      RequestOptions::HEADERS => $headers,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $response = $this->httpClient->get($management_uri, [RequestOptions::HEADERS => $headers]);
    $data = Json::decode((string) $response->getBody());
    $this->assertSame('Renamed native client', $data['client_name']);
    $this->assertSame([$custom, $ipv4, $ipv6], $data['redirect_uris']);
    $storage->resetCache();
    $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
    $consumer = reset($consumers);
    $this->assertInstanceOf(ConsumerInterface::class, $consumer);
    $this->assertSame([$custom, $ipv4, $ipv6], array_column($consumer->get('redirect')->getValue(), 'value'));
  }

  /**
   * Tests metadata validation, secret rotation and administrative batches.
   *
   * Needs: a site with registration open.
   * Leaves: an administrator logged in in the browser session.
   */
  protected function doClientManagementLifecycle(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $storage->resetCache();
    $initial_count = count($storage->loadMultiple());
    $invalid_cases = [
      'client_name array' => ['client_name' => []],
      'redirect_uris string' => ['redirect_uris' => 'https://example.com/callback'],
      'contacts integer' => ['contacts' => ['admin@example.com', 17]],
      'grant_types nested array' => ['grant_types' => [[]]],
      'implicit grant' => ['grant_types' => ['implicit']],
      'password grant' => ['grant_types' => ['authorization_code', 'password']],
      'token response type' => ['response_types' => ['token']],
      'id_token response type' => ['response_types' => ['id_token']],
      'code id_token response type' => ['response_types' => ['code id_token']],
    ];
    foreach ($invalid_cases as $case => $invalid_metadata) {
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
        RequestOptions::JSON => $invalid_metadata + [
          'client_name' => 'Invalid metadata',
          'redirect_uris' => ['https://example.com/callback'],
        ],
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertSame(400, $response->getStatusCode(), "Case '$case': the request is rejected.");
      $this->assertSame('invalid_client_metadata', Json::decode((string) $response->getBody())['error'], "Case '$case': the error code is correct.");
    }
    $storage->resetCache();
    $this->assertCount($initial_count, $storage->loadMultiple(), 'Rejected metadata does not create a consumer.');

    $registration = $this->registerTestClient();
    $other_registration = $this->registerTestClient();
    $client_id = $registration['client_id'];
    $management_uri = $this->buildUrl('/oauth/register/' . $client_id);
    $headers = [
      'Authorization' => 'Bearer ' . $registration['registration_access_token'],
      'Accept' => 'application/json',
    ];

    // Missing credentials and another client's token cannot rotate this secret.
    $invalid_headers = [
      'no token' => [],
      'other client token' => ['Authorization' => 'Bearer ' . $other_registration['registration_access_token']],
    ];
    foreach ($invalid_headers as $case => $invalid_header) {
      $response = $this->httpClient->post($management_uri, [
        RequestOptions::HEADERS => $invalid_header,
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertSame(400, $response->getStatusCode(), "Case '$case': the rotation is rejected.");
      $this->assertSame('invalid_request', Json::decode((string) $response->getBody())['error'], "Case '$case': the error code is correct.");
    }

    $response = $this->httpClient->post($management_uri, [
      RequestOptions::HEADERS => $headers,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
    $rotated = Json::decode((string) $response->getBody());
    $this->assertSame($client_id, $rotated['client_id']);
    $this->assertNotSame($registration['client_secret'], $rotated['client_secret']);
    $storage->resetCache();
    $consumers = $storage->loadByProperties(['client_id' => $client_id]);
    $consumer = reset($consumers);
    $this->assertInstanceOf(ConsumerInterface::class, $consumer);
    $stored_secret = (string) $consumer->get('secret')->value;
    $password = $this->container->get('password');
    $this->assertTrue($password->check($rotated['client_secret'], $stored_secret));
    $this->assertFalse($password->check($registration['client_secret'], $stored_secret));

    // The original registration token works without disclosing the new secret.
    $response = $this->httpClient->get($management_uri, [
      RequestOptions::HEADERS => $headers,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertArrayNotHasKey('client_secret', Json::decode((string) $response->getBody()));

    // Only administrators can open the settings form.
    $this->getSession()->reset();
    $this->loggedInUser = FALSE;
    $this->drupalGet(self::SETTINGS_PATH);
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->drupalCreateUser(['administer simple_oauth entities']));
    $this->drupalGet(self::SETTINGS_PATH);
    $settings_before = $this->config('simple_oauth_client_registration.settings')->getRawData();
    $client_ids = $client_id . "\n" . str_repeat('x', 32) . "\n" . $other_registration['client_id'];
    $update_values = [
      'bulk_operations[operation]' => 'update',
      'bulk_operations[client_ids]' => $client_ids,
      'bulk_operations[metadata]' => Json::encode(['client_name' => 'Batch updated client']),
    ];
    $this->submitForm($update_values, 'Apply to listed clients');
    $this->assertSession()->pageTextContains('access_denied');
    $this->assertSession()->pageTextContains('not_found');
    $storage->resetCache();
    foreach ([$client_id, $other_registration['client_id']] as $denied_id) {
      $consumers = $storage->loadByProperties(['client_id' => $denied_id]);
      $this->assertSame('Test OAuth Client', reset($consumers)->label(), 'A user without consumer access cannot update the client.');
    }

    $this->drupalLogin($this->drupalCreateUser([
      'administer simple_oauth entities',
      'administer consumer entities',
    ]));
    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm($update_values, 'Apply to listed clients');
    $this->assertSession()->pageTextContains('success');
    $this->assertSession()->pageTextContains('not_found');
    $storage->resetCache();
    foreach ([$client_id, $other_registration['client_id']] as $updated_id) {
      $consumers = $storage->loadByProperties(['client_id' => $updated_id]);
      $this->assertSame('Batch updated client', reset($consumers)->label(), 'A user with consumer access updates the client.');
    }

    $delete_values = [
      'bulk_operations[operation]' => 'delete',
      'bulk_operations[client_ids]' => $client_ids,
    ];
    $this->submitForm($delete_values, 'Apply to listed clients');
    $this->assertSession()->pageTextContains('Confirm deletion before applying this operation.');
    $storage->resetCache();
    $unconfirmed = $storage->loadByProperties(['client_id' => $client_id]);
    $this->assertNotEmpty($unconfirmed, 'Deletion without confirmation keeps the client.');
    $this->submitForm($delete_values + [
      'bulk_operations[confirm_delete]' => TRUE,
    ], 'Apply to listed clients');
    $this->assertSession()->pageTextContains('success');
    $this->assertSession()->pageTextContains('not_found');
    $storage->resetCache();
    $this->assertEmpty($storage->loadByProperties(['client_id' => $client_id]));
    $this->assertEmpty($storage->loadByProperties(['client_id' => $other_registration['client_id']]));
    $this->assertSame($settings_before, $this->config('simple_oauth_client_registration.settings')->getRawData(), 'Batch operations do not change the settings.');
  }

  /**
   * Tests that the default_grant_types setting applies when grants are omitted.
   *
   * Needs: a site with registration open.
   * Leaves: default_grant_types restored to its value before the helper.
   */
  protected function doDefaultGrantTypes(): void {
    $config = $this->config('simple_oauth_client_registration.settings');
    $original = $config->get('default_grant_types');
    $cases = [
      'authorization code and refresh token' => ['authorization_code', 'refresh_token'],
      'authorization code only' => ['authorization_code'],
    ];
    foreach ($cases as $case => $grant_types) {
      $config->set('default_grant_types', $grant_types)->save();
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
        RequestOptions::JSON => [
          'client_name' => 'Default grants: ' . $case,
          'redirect_uris' => ['https://example.com/callback'],
        ],
      ]);
      $this->assertEquals(201, $response->getStatusCode(), "Case '$case': registration succeeds.");
      $data = Json::decode((string) $response->getBody());
      $this->assertEqualsCanonicalizing($grant_types, $data['grant_types'], "Case '$case': the client gets the configured default grant types.");
    }
    $config->set('default_grant_types', $original)->save();
  }

  /**
   * Tests that registration accepts a grant type only after an admin lists it.
   *
   * Needs: the install default of allowed_grant_types, which does not list
   *   the device grant, and an administrator of the settings logged in
   *   (doClientManagementLifecycle()).
   * Leaves: the device grant in allowed_grant_types, and the administrator
   *   logged in in the browser session.
   */
  protected function doGrantTypeAllowlist(): void {
    // The device grant has no redirect, so the client omits redirect_uris.
    $metadata = [
      'client_name' => 'Device grant client',
      'grant_types' => [self::DEVICE_GRANT],
    ];
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $metadata,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(400, $response->getStatusCode(), 'A grant type that is not listed is rejected.');
    $this->assertSame('invalid_client_metadata', Json::decode((string) $response->getBody())['error']);

    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm(['allowed_grant_types[' . self::DEVICE_GRANT . ']' => TRUE], 'Save configuration');
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $metadata,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
    $this->assertSame([self::DEVICE_GRANT], Json::decode((string) $response->getBody())['grant_types']);
  }

  /**
   * Tests that the settings form refuses defaults outside the allowlist.
   *
   * Needs: an administrator of the settings logged in, and refresh_token in
   *   default_grant_types.
   * Leaves: the settings unchanged.
   */
  protected function doGrantTypeAllowlistForm(): void {
    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm(['allowed_grant_types[refresh_token]' => FALSE], 'Save configuration');
    $this->assertSession()->statusMessageContains('Default grant types must be grant types that registration accepts: refresh_token', 'error');
  }

  /**
   * Tests that requested scopes are stored, reported and updated.
   *
   * Needs: default_grant_types set to authorization_code and refresh_token.
   * Leaves: the scopes test:read, test:write and test:machine.
   */
  protected function doRequestedScopesArePersistedAndReported(): void {
    $this->ensureRegistrationScope('test:read', ['authorization_code']);
    $this->ensureRegistrationScope('test:write', ['authorization_code']);
    $this->ensureRegistrationScope('test:machine', ['client_credentials']);

    // Omitted grant_types must use the configured authorization-code defaults.
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'client_name' => 'Scope lifecycle client',
        'redirect_uris' => ['https://example.com/callback'],
        'scope' => 'test:read test:write test:machine unknown:scope test:read',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $registration = Json::decode((string) $response->getBody());
    $this->assertEqualsCanonicalizing(['test:read', 'test:write'], explode(' ', $registration['scope']));

    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
    $consumer = reset($consumers);
    $this->assertInstanceOf(ConsumerInterface::class, $consumer);
    $defaults = $consumer->get('authorization_code_scopes');
    $this->assertInstanceOf(Oauth2ScopeReferenceItemListInterface::class, $defaults);
    $this->assertCount(2, $defaults->getScopes());
    $this->assertTrue($consumer->get('scopes')->isEmpty());

    $uri = $this->buildUrl('/oauth/register/' . $registration['client_id']);
    $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
    $response = $this->httpClient->get($uri, [RequestOptions::HEADERS => $headers]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame($registration['scope'], Json::decode((string) $response->getBody())['scope']);

    // Omission keeps the scopes. An explicit empty value clears them.
    $cases = [
      'replace with test:write' => [['scope' => 'test:write'], 'test:write'],
      'omit scope' => [['client_name' => 'Renamed scope client'], 'test:write'],
      'empty scope' => [['scope' => ''], ''],
      'unknown scope' => [['scope' => 'unknown:scope'], ''],
    ];
    foreach ($cases as $case => [$metadata, $expected]) {
      $response = $this->httpClient->put($uri, [
        RequestOptions::JSON => $metadata,
        RequestOptions::HEADERS => $headers,
      ]);
      $this->assertSame(200, $response->getStatusCode(), "Case '$case': the update succeeds.");
      $this->assertSame($expected, Json::decode((string) $response->getBody())['scope'], "Case '$case': the update response reports the scopes.");
      $response = $this->httpClient->get($uri, [RequestOptions::HEADERS => $headers]);
      $this->assertSame($expected, Json::decode((string) $response->getBody())['scope'], "Case '$case': the read response reports the scopes.");
      $storage->resetCache();
      $stored = $storage->load($consumer->id());
      $this->assertInstanceOf(ConsumerInterface::class, $stored, "Case '$case'");
      $this->assertCount($expected === '' ? 0 : 1, $stored->get('authorization_code_scopes'), "Case '$case': the stored scopes match.");
    }

    // Filtering every requested scope must still report the empty selection.
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'redirect_uris' => ['https://example.com/callback'],
        'scope' => 'unknown:scope',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $this->assertSame('', Json::decode((string) $response->getBody())['scope']);
  }

  /**
   * Tests that anonymous registration keeps the upstream grant privilege check.
   *
   * Needs: a site with registration open.
   * Leaves: a registration administrator logged in in the browser session.
   */
  protected function doClientCredentialsRegistrationPrivilege(): void {
    $metadata = [
      'client_name' => 'Client credentials privilege boundary',
      'redirect_uris' => ['https://example.com/callback'],
      'grant_types' => ['client_credentials'],
    ];
    $protected = class_exists(Oauth2PrivilegedConsumerField::class);
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $storage->resetCache();
    $before = count($storage->loadMultiple());
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $metadata,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    // Older supported upstream versions have no privileged-field constraint.
    $this->assertSame($protected ? 400 : 201, $response->getStatusCode(), 'Anonymous client_credentials registration');
    if ($protected) {
      $this->assertSame('invalid_client_metadata', Json::decode((string) $response->getBody())['error']);
      $storage->resetCache();
      $this->assertCount($before, $storage->loadMultiple());
    }
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $metadata,
      RequestOptions::COOKIES => $this->registrationAdministratorCookies(),
    ]);
    $this->assertSame(201, $response->getStatusCode(), 'Privileged client_credentials registration succeeds.');
    $this->assertSame(['client_credentials'], Json::decode((string) $response->getBody())['grant_types'], 'Explicit grant types are kept as sent.');
  }

  /**
   * Tests scope selection and deduplication across supported grant types.
   *
   * Needs: the scopes test:read and test:machine.
   * Leaves: the scope test:shared.
   */
  protected function doRequestedScopesRespectGrantTypes(): void {
    $this->ensureRegistrationScope('test:read', ['authorization_code']);
    $this->ensureRegistrationScope('test:machine', ['client_credentials']);
    $this->ensureRegistrationScope('test:shared', ['authorization_code', 'client_credentials']);
    $registration_cookies = $this->registrationAdministratorCookies();
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');

    foreach ([['client_credentials'], ['authorization_code', 'client_credentials']] as $grant_types) {
      $case = "Case '" . implode(' + ', $grant_types) . "'";
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
        RequestOptions::COOKIES => $registration_cookies,
        RequestOptions::JSON => [
          'redirect_uris' => ['https://example.com/callback'],
          'grant_types' => $grant_types,
          'scope' => 'test:read test:machine test:shared unknown:scope',
        ],
      ]);
      $this->assertSame(201, $response->getStatusCode(), "$case: registration succeeds.");
      $registration = Json::decode((string) $response->getBody());
      $expected = count($grant_types) === 1
        ? ['test:machine', 'test:shared']
        : ['test:read', 'test:machine', 'test:shared'];
      $this->assertEqualsCanonicalizing($expected, explode(' ', $registration['scope']), "$case: the registration reports the allowed scopes.");

      $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
      $consumer = reset($consumers);
      $this->assertInstanceOf(ConsumerInterface::class, $consumer, $case);
      $this->assertCount(count($grant_types) === 1 ? 0 : 2, $consumer->get('authorization_code_scopes'), "$case: the authorization code defaults are stored.");
      $allowlist = $consumer->get('scopes');
      $this->assertInstanceOf(Oauth2ScopeReferenceItemListInterface::class, $allowlist, $case);
      $this->assertCount(2, $allowlist->getScopes(), "$case: the client credentials allowlist is stored.");

      // Updates replace authorization defaults and preserve the allowlist.
      $response = $this->httpClient->put($this->buildUrl('/oauth/register/' . $registration['client_id']), [
        RequestOptions::JSON => ['scope' => 'test:shared'],
        RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $registration['registration_access_token']],
      ]);
      $this->assertSame(200, $response->getStatusCode(), "$case: the update succeeds.");
      $this->assertEqualsCanonicalizing(['test:machine', 'test:shared'], explode(' ', Json::decode((string) $response->getBody())['scope']), "$case: the update response reports the scopes.");
      $storage->resetCache();
      $stored = $storage->load($consumer->id());
      $this->assertInstanceOf(ConsumerInterface::class, $stored, $case);
      $this->assertCount(count($grant_types) === 1 ? 0 : 1, $stored->get('authorization_code_scopes'), "$case: the update replaces the authorization code defaults.");
      $stored_allowlist = $stored->get('scopes');
      $this->assertInstanceOf(Oauth2ScopeReferenceItemListInterface::class, $stored_allowlist, $case);
      $this->assertCount(2, $stored_allowlist->getScopes(), "$case: the update keeps the allowlist.");
    }
  }

  /**
   * Tests that a client cannot widen or clear its administrative allowlist.
   *
   * Needs: the scope test:machine and the keys from setUp().
   * Leaves: the scope test:admin.
   */
  protected function doClientCredentialsAllowlistCannotBeChanged(): void {
    $allowed = $this->ensureRegistrationScope('test:machine', ['client_credentials']);
    $this->ensureRegistrationScope('test:admin', ['client_credentials'], 'administer site configuration');
    $user = $this->drupalCreateUser();
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::COOKIES => $this->registrationAdministratorCookies(),
      RequestOptions::JSON => [
        'redirect_uris' => ['https://example.com/callback'],
        'grant_types' => ['client_credentials'],
        'scope' => 'test:machine test:admin',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $registration = Json::decode((string) $response->getBody());
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
    $consumer = reset($consumers);
    $this->assertInstanceOf(ConsumerInterface::class, $consumer);
    // An administrator activates the client with a restricted service account.
    $consumer->set('user_id', $user->id());
    $consumer->set('scopes', [['scope_id' => $allowed->id()]]);
    $consumer->save();

    foreach (['test:machine test:admin', 'test:admin', '', 'unknown:scope'] as $requested_scope) {
      $case = "Case '$requested_scope'";
      $response = $this->httpClient->put($this->buildUrl('/oauth/register/' . $registration['client_id']), [
        RequestOptions::JSON => ['scope' => $requested_scope],
        RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $registration['registration_access_token']],
      ]);
      $this->assertSame(200, $response->getStatusCode(), "$case: the update succeeds.");
      $this->assertSame('test:machine', Json::decode((string) $response->getBody())['scope'], "$case: the response reports the allowlist.");
      $storage->resetCache();
      $stored = $storage->load($consumer->id());
      $this->assertInstanceOf(ConsumerInterface::class, $stored, $case);
      $this->assertSame([['scope_id' => $allowed->id()]], $stored->get('scopes')->getValue(), "$case: the stored allowlist does not change.");
    }

    // The token endpoint must still enforce the administrative restriction.
    $parameters = [
      'grant_type' => 'client_credentials',
      'client_id' => $registration['client_id'],
      'client_secret' => $registration['client_secret'],
      'scope' => 'test:admin',
    ];
    $response = $this->httpClient->post($this->buildUrl('/oauth/token'), [
      RequestOptions::FORM_PARAMS => $parameters,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('invalid_scope', Json::decode((string) $response->getBody())['error']);
    unset($parameters['scope']);
    $response = $this->httpClient->post($this->buildUrl('/oauth/token'), [
      RequestOptions::FORM_PARAMS => $parameters,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $tokens = Json::decode((string) $response->getBody());
    $claims = Json::decode(base64_decode(strtr(explode('.', $tokens['access_token'])[1], '-_', '+/'), TRUE));
    $this->assertSame(['test:machine'], $claims['scope']);
  }

  /**
   * Tests that a registered public client must send a code challenge.
   *
   * The optional PKCE module is not installed.
   *
   * Needs: the scope test:read and the keys from setUp().
   * Leaves: a user with "grant simple_oauth codes" logged in.
   */
  protected function doPublicClientRequiresCodeChallenge(): void {
    $this->ensureRegistrationScope('test:read', ['authorization_code']);
    $redirect = 'https://example.com/callback';
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'client_name' => 'Public app',
        'token_endpoint_auth_method' => 'none',
        'redirect_uris' => [$redirect],
        'scope' => 'test:read',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $client_id = Json::decode((string) $response->getBody())['client_id'];
    // Restart the browser instead of logging out so cached admin cookies stay
    // valid.
    $this->getSession()->restart();
    $this->loggedInUser = FALSE;
    $this->drupalLogin($this->drupalCreateUser(['grant simple_oauth codes', 'access content']));

    $query = [
      'response_type' => 'code',
      'client_id' => $client_id,
      'redirect_uri' => $redirect,
      'scope' => 'test:read',
    ];
    $this->drupalGet('oauth/authorize', ['query' => $query]);
    $this->assertSession()->statusCodeEquals(400);
    $this->assertSession()->responseContains('Code challenge must be provided for public clients');

    $this->drupalGet('oauth/authorize', [
      'query' => $query + [
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('v', 64), TRUE)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
      ],
    ]);
    $this->assertSession()->buttonExists('Allow');
  }

  /**
   * Tests the notices that identify self-registered clients to the user.
   *
   * Needs: the keys from setUp() and a user with "grant simple_oauth codes"
   *   logged in (doPublicClientRequiresCodeChallenge()).
   * Leaves: the scope test:self, the consumer "site_app" and that user
   *   logged in.
   */
  protected function doSelfRegisteredClientNotices(): void {
    $redirect = 'https://client.example:8443/callback';
    $this->ensureRegistrationScope('test:self', ['authorization_code']);
    $response = $this->httpClient->post('/oauth/register', [
      RequestOptions::JSON => [
        'client_name' => 'Self-registered app',
        'redirect_uris' => [$redirect],
        'scope' => 'test:self',
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $registration = Json::decode((string) $response->getBody());
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
    $self_registered = reset($consumers);
    $this->assertInstanceOf(ConsumerInterface::class, $self_registered);
    $self_registered->get('grant_types')->appendItem(self::DEVICE_GRANT);
    $self_registered->save();
    $admin_client = $storage->create([
      'label' => 'Site app',
      'client_id' => 'site_app',
      'secret' => 'secret',
      'confidential' => TRUE,
      'redirect' => [$redirect],
      'grant_types' => ['authorization_code', self::DEVICE_GRANT],
    ]);
    $admin_client->save();

    $clients = [
      [$registration['client_id'], $registration['client_secret'], 'Self-registered app', TRUE],
      ['site_app', 'secret', 'Site app', FALSE],
    ];
    foreach ($clients as [$client_id, $client_secret, $label, $is_self_registered]) {
      $this->assertConsentPageNotice($client_id, $redirect, $is_self_registered);
      $this->assertDeviceReviewNotice($client_id, $client_secret, $label, $is_self_registered);
    }
  }

  /**
   * Tests the authorization error redirects of self-registered clients.
   *
   * A client that the site created still gets the error, and a user who
   * denies a self-registered client goes back to it.
   *
   * Needs: the scope test:self, the consumer "site_app" with the redirect URI
   *   https://client.example:8443/callback, and a user with "grant
   *   simple_oauth codes" logged in (doSelfRegisteredClientNotices()).
   * Leaves: that user logged in.
   */
  protected function doSelfRegisteredAuthorizationErrorRedirects(): void {
    $redirects = [
      'https://registrant.example/callback',
      'http://127.0.0.1:8080/callback',
      'intent://registrant.example/open',
    ];
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => ['redirect_uris' => $redirects, 'scope' => 'test:self'],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $client_id = Json::decode((string) $response->getBody())['client_id'];
    $authorize = fn (string $id, string $redirect): ResponseInterface => $this->httpClient->get($this->buildUrl('/oauth/authorize'), [
      RequestOptions::QUERY => [
        'response_type' => 'code',
        'client_id' => $id,
        'redirect_uri' => $redirect,
        'scope' => 'test:unknown',
      ],
      RequestOptions::ALLOW_REDIRECTS => FALSE,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);

    $location = $authorize('site_app', 'https://client.example:8443/callback')->getHeaderLine('Location');
    $this->assertStringStartsWith('https://client.example:8443/callback?', $location);
    $this->assertStringContainsString('error=invalid_scope', $location);
    foreach ($redirects as $redirect) {
      $response = $authorize($client_id, $redirect);
      $this->assertSame(400, $response->getStatusCode(), "The error for $redirect shows a page of the site.");
      $this->assertSame('', $response->getHeaderLine('Location'));
    }

    $this->drupalGet('oauth/authorize', [
      'query' => [
        'response_type' => 'code',
        'client_id' => $client_id,
        'redirect_uri' => $redirects[0],
        'scope' => 'test:self',
      ],
    ]);
    // The redirect goes to a host that the test cannot reach.
    $driver = $this->getSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $driver->getClient()->followRedirects(FALSE);
    $this->submitForm([], 'Deny');
    $driver->getClient()->followRedirects(TRUE);
    $location = (string) $this->getSession()->getResponseHeader('Location');
    $this->assertStringStartsWith($redirects[0] . '?', $location);
    $this->assertStringContainsString('error=access_denied', $location);
  }

  /**
   * Tests that a registrant update removes the consent trust of an admin.
   *
   * A secret rotation and an administrator update keep that trust.
   *
   * Needs: the scope test:self and a user with "grant simple_oauth codes"
   *   logged in (doSelfRegisteredAuthorizationErrorRedirects()).
   * Leaves: that user logged in, and the settings as they were before.
   */
  protected function doRegistrantUpdateResetsConsentTrust(): void {
    $database = $this->container->get('database');
    $last_log_id = (int) $database->query('SELECT MAX([wid]) FROM {watchdog}')->fetchField();
    $trusted_redirect = 'https://partner.example/callback';
    $register = fn (array $metadata): array => Json::decode((string) $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => $metadata + ['redirect_uris' => [$trusted_redirect], 'scope' => 'test:self'],
    ])->getBody());
    $update = fn (array $client, array $metadata): ResponseInterface => $this->httpClient->put($this->buildUrl('/oauth/register/' . $client['client_id']), [
      RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $client['registration_access_token']],
      RequestOptions::JSON => $metadata,
    ]);
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $load = function (array $client) use ($storage): ConsumerInterface {
      $storage->resetCache();
      $consumers = $storage->loadByProperties(['client_id' => $client['client_id']]);
      $consumer = reset($consumers);
      $this->assertInstanceOf(ConsumerInterface::class, $consumer);
      return $consumer;
    };
    $client = $register([]);
    $public = $register(['token_endpoint_auth_method' => 'none']);
    $authorize = fn (string $redirect): ResponseInterface => $this->httpClient->get($this->buildUrl('/oauth/authorize'), [
      RequestOptions::COOKIES => $this->getSessionCookies(),
      RequestOptions::QUERY => [
        'response_type' => 'code',
        'client_id' => $client['client_id'],
        'redirect_uri' => $redirect,
        'scope' => 'test:self',
      ],
      RequestOptions::ALLOW_REDIRECTS => FALSE,
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);

    $consumer = $load($client)->set('automatic_authorization', TRUE)->set('remember_approval', TRUE)->set('third_party', FALSE);
    $consumer->get('grant_types')->appendItem(self::DEVICE_GRANT);
    $consumer->save();
    $this->container->get('user.data')->set('simple_oauth', $this->loggedInUser->id(), 'client:' . $client['client_id'], ['test:self']);
    $load($public)->set('pkce', FALSE)->save();
    // Unlike the default list, this list has the device grant and no refresh
    // token grant.
    $settings = $this->config('simple_oauth_client_registration.settings');
    $allowed_grant_types = $settings->get('allowed_grant_types');
    $settings->set('allowed_grant_types', ['authorization_code', self::DEVICE_GRANT])->save();

    $this->httpClient->post($this->buildUrl('/oauth/register/' . $client['client_id']), [
      RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $client['registration_access_token']],
    ]);
    $results = $this->container->get('simple_oauth_client_registration.service.registration')->manageClients([
      ['client_id' => $client['client_id'], 'operation' => 'update', 'metadata' => ['client_name' => 'Reviewed app']],
    ], $this->rootUser, $this->container->get('serializer'));
    $this->assertSame([['status' => 'success']], $results);
    $this->assertStringStartsWith($trusted_redirect . '?code=', $authorize($trusted_redirect)->getHeaderLine('Location'), 'A secret rotation and an administrator update keep the trust.');

    $changed_redirect = 'https://registrant.example/changed';
    $grant_types = Json::decode((string) $update($client, ['redirect_uris' => [$changed_redirect]])->getBody())['grant_types'];
    $this->assertStringContainsString('value="Allow"', (string) $authorize($changed_redirect)->getBody(), 'The consent form shows again after the registrant changed the client.');
    $this->assertSame(['authorization_code', self::DEVICE_GRANT], $grant_types);
    $this->assertTrue((bool) $load($client)->get('third_party')->value);
    $this->assertFalse((bool) $load($client)->get('remember_approval')->value);
    $update($public, ['client_name' => 'Public app']);
    $this->assertTrue((bool) $load($public)->get('pkce')->value);

    $warnings = $database->query('SELECT [variables] FROM {watchdog} WHERE [wid] > :wid AND [type] = :type AND [severity] = :severity ORDER BY [wid]', [
      ':wid' => $last_log_id,
      ':type' => 'simple_oauth_client_registration',
      ':severity' => RfcLogLevel::WARNING,
    ])->fetchCol();
    $logged_client_ids = array_map(static fn (string $variables): mixed => unserialize($variables, ['allowed_classes' => FALSE])['@client_id'] ?? NULL, $warnings);
    $this->assertSame([$client['client_id'], $public['client_id']], $logged_client_ids);
    $settings->set('allowed_grant_types', $allowed_grant_types)->save();
  }

  /**
   * Tests secret rollback after a failed entity write and safe log contexts.
   *
   * Needs: the simple_oauth_registration_test fixture module.
   * Leaves: a recording logger in the test container.
   */
  protected function doSecretFailureAtomicityAndLogging(): void {
    $records = [];
    $logger = $this->createMock(LoggerInterface::class);
    $logger->method('log')->willReturnCallback(static function ($level, $message, array $context) use (&$records): void {
      $records[] = [(string) $message, $context];
    });
    $this->container->get('logger.factory')->addLogger($logger);
    $service = $this->container->get('simple_oauth_client_registration.service.registration');
    $sentinel = 'registration-credential-sentinel';
    $registered = $service->registerClient(new ClientRegistration(
      clientName: 'Atomic registration fixture',
      redirectUris: ['https://client.example/callback'],
      clientSecret: $sentinel,
      registrationAccessToken: $sentinel . '-token',
    ));
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $matches = $storage->loadByProperties(['client_id' => $registered['client_id']]);
    $consumer = reset($matches);
    $this->assertInstanceOf(ConsumerInterface::class, $consumer);
    $original_hash = $consumer->get('secret')->value;
    $original_metadata = $service->getClientMetadata($registered['client_id']);
    $this->container->get('state')->set('simple_oauth_registration_test.fail_update', TRUE);
    try {
      $service->rotateClientSecret($registered['client_id']);
      $this->fail('The post-write fixture must reject secret persistence.');
    }
    catch (EntityStorageException $exception) {
      $this->assertStringContainsString('Registration fixture persistence failure', $exception->getMessage());
    }
    finally {
      $this->container->get('state')->delete('simple_oauth_registration_test.fail_update');
    }
    $storage->resetCache();
    $matches = $storage->loadByProperties(['client_id' => $registered['client_id']]);
    $reloaded = reset($matches);
    $this->assertInstanceOf(ConsumerInterface::class, $reloaded);
    $this->assertSame($original_hash, $reloaded->get('secret')->value);
    $this->assertSame($original_hash, $consumer->get('secret')->value);
    $this->assertTrue($this->container->get('simple_oauth.repositories.client')->validateClient(
      $registered['client_id'], $registered['client_secret'], 'authorization_code'
    ));
    $this->assertSame($original_metadata, $service->getClientMetadata($registered['client_id']));
    $this->assertTrue($service->validateRegistrationToken($registered['client_id'], $registered['registration_access_token']));
    try {
      $service->registerClient(new ClientRegistration(redirectUris: [$sentinel]));
      $this->fail('The invalid redirect fixture must be rejected.');
    }
    catch (\InvalidArgumentException) {
      $this->assertNotEmpty($records);
    }
    $serialized = serialize($records);
    foreach ([$sentinel, $registered['client_secret'], $registered['registration_access_token']] as $credential) {
      $this->assertStringNotContainsString($credential, $serialized, 'Log records do not contain credentials.');
    }
    $this->assertStringContainsString($registered['client_id'], $serialized);
  }

  /**
   * Tests scope updates without the authorization-code defaults field.
   *
   * Needs: a registration administrator account (made here).
   * Leaves: the scope test:legacy. The helper restores the
   *   authorization_code_scopes field definition before it returns.
   */
  protected function doScopesWithoutAuthorizationCodeField(): void {
    $this->ensureRegistrationScope('test:legacy', ['authorization_code', 'client_credentials']);
    $state = $this->container->get('state');
    $field_manager = $this->container->get('entity_field.manager');
    $state->set('simple_oauth_registration_test.legacy_scope_field', TRUE);
    $field_manager->clearCachedFieldDefinitions();
    $registration_cookies = $this->registrationAdministratorCookies();
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');

    foreach (['authorization_code', 'client_credentials'] as $grant_type) {
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
        RequestOptions::COOKIES => $grant_type === 'client_credentials' ? $registration_cookies : NULL,
        RequestOptions::JSON => [
          'redirect_uris' => ['https://example.com/callback'],
          'grant_types' => [$grant_type],
          'scope' => 'test:legacy',
        ],
        RequestOptions::HTTP_ERRORS => FALSE,
      ]);
      $this->assertSame(201, $response->getStatusCode(), "Case '$grant_type': registration succeeds.");
      $registration = Json::decode((string) $response->getBody());
      $expected = $grant_type === 'client_credentials' ? 'test:legacy' : '';
      $this->assertSame($expected, $registration['scope'], "Case '$grant_type': the registration reports the scopes.");
      $storage->resetCache();
      $consumers = $storage->loadByProperties(['client_id' => $registration['client_id']]);
      $consumer = reset($consumers);
      $this->assertInstanceOf(ConsumerInterface::class, $consumer, "Case '$grant_type'");
      $this->assertFalse($consumer->hasField('authorization_code_scopes'), "Case '$grant_type': the legacy schema has no defaults field.");
      $this->assertCount($grant_type === 'client_credentials' ? 1 : 0, $consumer->get('scopes'), "Case '$grant_type': the allowlist is stored.");

      $uri = $this->buildUrl('/oauth/register/' . $registration['client_id']);
      $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
      foreach (['test:legacy', '', 'unknown:scope'] as $scope) {
        $case = "Case '$grant_type / update to \"$scope\"'";
        $response = $this->httpClient->put($uri, [
          RequestOptions::JSON => ['scope' => $scope],
          RequestOptions::HEADERS => $headers,
          RequestOptions::HTTP_ERRORS => FALSE,
        ]);
        $this->assertSame(200, $response->getStatusCode(), "$case: the update succeeds.");
        $this->assertSame($expected, Json::decode((string) $response->getBody())['scope'], "$case: the update response reports the scopes.");
        $response = $this->httpClient->get($uri, [RequestOptions::HEADERS => $headers]);
        $this->assertSame(200, $response->getStatusCode(), "$case: the read succeeds.");
        $this->assertSame($expected, Json::decode((string) $response->getBody())['scope'], "$case: the read response reports the scopes.");
      }
    }

    $state->delete('simple_oauth_registration_test.legacy_scope_field');
    $field_manager->clearCachedFieldDefinitions();
  }

  /**
   * Tests that empty static scope fields never disclose the scope catalog.
   *
   * Needs: the authorization_code_scopes field definition.
   * Leaves: the static scope modules installed and the static scope provider
   *   active. Run it last.
   */
  protected function doStaticScopeResponsesMatchStoredScopes(): void {
    $this->container->get('module_installer')->install([
      'simple_oauth_static_scope',
      'simple_oauth_static_scope_test',
    ]);
    $this->config('simple_oauth.settings')->set('scope_provider', 'static')->save();
    $this->rebuildContainer();

    $cases = [
      'no scope' => [],
      'unknown scope' => ['scope' => 'unknown:scope'],
      'static scope' => ['scope' => 'static_scope:child:child'],
    ];
    foreach ($cases as $case => $metadata) {
      $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
        RequestOptions::JSON => $metadata + [
          'redirect_uris' => ['https://example.com/callback'],
          'grant_types' => ['authorization_code'],
        ],
      ]);
      $this->assertSame(201, $response->getStatusCode(), "Case '$case': registration succeeds.");
      $registration = Json::decode((string) $response->getBody());
      $expected = ($metadata['scope'] ?? '') === 'static_scope:child:child' ? 'static_scope:child:child' : '';
      $this->assertSame($expected, $registration['scope'], "Case '$case': the registration reports only the stored scopes.");
      $uri = $this->buildUrl('/oauth/register/' . $registration['client_id']);
      $headers = ['Authorization' => 'Bearer ' . $registration['registration_access_token']];
      $response = $this->httpClient->get($uri, [RequestOptions::HEADERS => $headers]);
      $this->assertSame(200, $response->getStatusCode(), "Case '$case': the read succeeds.");
      $this->assertSame($expected, Json::decode((string) $response->getBody())['scope'], "Case '$case': the read reports only the stored scopes.");
      $response = $this->httpClient->put($uri, [
        RequestOptions::JSON => ['scope' => ''],
        RequestOptions::HEADERS => $headers,
      ]);
      $this->assertSame(200, $response->getStatusCode(), "Case '$case': the update succeeds.");
      $this->assertSame('', Json::decode((string) $response->getBody())['scope'], "Case '$case': an empty update reports no scopes.");
    }
  }

  /**
   * Registers a confidential client as an anonymous visitor.
   *
   * @return array<string, mixed>
   *   The decoded registration response.
   */
  private function registerTestClient(): array {
    $response = $this->httpClient->post($this->buildUrl('/oauth/register'), [
      RequestOptions::JSON => [
        'client_name' => 'Test OAuth Client',
        'redirect_uris' => ['https://example.com/callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
        'response_types' => ['code'],
        'scope' => 'openid profile',
        'client_uri' => 'https://example.com',
        'logo_uri' => 'https://example.com/logo.png',
        'contacts' => ['admin@example.com'],
      ],
      RequestOptions::HTTP_ERRORS => FALSE,
    ]);
    $this->assertEquals(201, $response->getStatusCode(), 'Client registration succeeds.');
    return Json::decode((string) $response->getBody());
  }

  /**
   * Creates an actor permitted to assign privileged consumer fields.
   *
   * Use these cookies only for fixture creation, so registration management
   * requests still run without administrative session authority.
   *
   * @return \GuzzleHttp\Cookie\CookieJar
   *   Session cookies for the fixture administrator.
   */
  private function registrationAdministratorCookies(): CookieJar {
    if ($this->registrationAdminCookies instanceof CookieJar) {
      return $this->registrationAdminCookies;
    }
    $definitions = $this->container->get('user.permissions')->getPermissions();
    $permission = 'administer consumer access settings';
    $actor = $this->drupalCreateUser(isset($definitions[$permission]) ? [$permission] : []);
    $this->drupalLogin($actor);
    $this->registrationAdminCookies = $this->getSessionCookies();
    return $this->registrationAdminCookies;
  }

  /**
   * Loads a scope, or creates it restricted to the given grant types.
   *
   * Helpers share one site, so a scope that an earlier helper created is
   * reused.
   *
   * @param string $name
   *   The externally visible scope name.
   * @param string[] $grant_types
   *   The grant types permitted to use the scope.
   * @param string $permission
   *   The permission granted by the scope.
   *
   * @return \Drupal\simple_oauth\Entity\Oauth2Scope
   *   The saved scope entity.
   */
  private function ensureRegistrationScope(string $name, array $grant_types, string $permission = 'access content'): Oauth2Scope {
    $existing = Oauth2Scope::load(Oauth2Scope::scopeToMachineName($name));
    if ($existing instanceof Oauth2Scope) {
      return $existing;
    }
    $scope = Oauth2Scope::create([
      'name' => $name,
      'description' => 'Registration scope fixture',
      'grant_types' => array_fill_keys($grant_types, ['status' => TRUE]),
      'umbrella' => FALSE,
      'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'granularity_configuration' => ['permission' => $permission],
    ]);
    $scope->save();
    return $scope;
  }

  /**
   * Asserts the notice and the redirect target on the consent page.
   *
   * Needs a logged-in user with the "grant simple_oauth codes" permission
   * and the "test:self" scope.
   *
   * @param string $client_id
   *   The client ID.
   * @param string $redirect
   *   The registered redirect URI, with the host client.example:8443.
   * @param bool $self_registered
   *   TRUE when the client registered itself.
   */
  private function assertConsentPageNotice(string $client_id, string $redirect, bool $self_registered): void {
    $this->drupalGet('oauth/authorize', [
      'query' => [
        'response_type' => 'code',
        'client_id' => $client_id,
        'redirect_uri' => $redirect,
        'scope' => 'test:self',
      ],
    ]);
    $this->assertSession()->buttonExists('Allow');
    foreach ([self::SELF_REGISTERED_NOTICE, self::REDIRECT_LABEL, 'https://client.example:8443'] as $text) {
      if ($self_registered) {
        $this->assertSession()->pageTextContains($text);
      }
      else {
        $this->assertSession()->pageTextNotContains($text);
      }
    }
  }

  /**
   * Asserts the notice on the device review step.
   *
   * Needs a logged-in user with "grant simple_oauth codes" and the scope
   * test:self. Leaves a pending device authorization.
   *
   * @param string $client_id
   *   The client ID of a client with the device grant.
   * @param string $client_secret
   *   The client secret.
   * @param string $label
   *   The client label.
   * @param bool $self_registered
   *   TRUE when the client registered itself.
   */
  private function assertDeviceReviewNotice(string $client_id, string $client_secret, string $label, bool $self_registered): void {
    $response = $this->httpClient->post($this->buildUrl('/oauth/device_authorization'), [
      RequestOptions::FORM_PARAMS => [
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'scope' => 'test:self',
      ],
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $user_code = Json::decode((string) $response->getBody())['user_code'];

    $this->drupalGet('/oauth/device');
    $this->submitForm(['user_code' => $user_code], 'Review request');
    $this->assertSession()->pageTextContains($label);
    if ($self_registered) {
      $this->assertSession()->pageTextContains(self::SELF_REGISTERED_NOTICE);
    }
    else {
      $this->assertSession()->pageTextNotContains(self::SELF_REGISTERED_NOTICE);
    }
  }

}
