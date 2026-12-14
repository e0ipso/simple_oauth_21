<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_server_metadata\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\simple_oauth\Entity\Oauth2Scope;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\Tests\simple_oauth\Functional\TokenBearerFunctionalTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;
use GuzzleHttp\Cookie\CookieJar;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;

/**
 * Functional tests for the OAuth 2.0 Server Metadata module.
 *
 * Covers RFC 8414 authorization server metadata, OpenID Connect Discovery,
 * RFC 9728 protected resource metadata, RFC 7009 token revocation, RFC 7662
 * token introspection, and discovery on multilingual sites.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc8414
 * @see https://openid.net/specs/openid-connect-discovery-1_0.html
 * @see https://datatracker.ietf.org/doc/html/rfc9728
 * @see https://datatracker.ietf.org/doc/html/rfc7009
 * @see https://datatracker.ietf.org/doc/html/rfc7662
 */
#[Group('simple_oauth_server_metadata')]
#[RunTestsInSeparateProcesses]
final class ServerMetadataFunctionalTest extends TokenBearerFunctionalTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'consumers',
    'simple_oauth',
    'simple_oauth_test',
    'simple_oauth_21',
    'simple_oauth_server_metadata',
    'simple_oauth_pkce',
    'simple_oauth_client_registration',
    'resource_metadata_event_test',
    'simple_oauth_server_metadata_claims_test',
  ];

  /**
   * A user with permission to administer OAuth settings.
   *
   * @var \Drupal\user\UserInterface
   */
  private UserInterface $adminUser;

  /**
   * The confidential client for revocation tests.
   *
   * @var \Drupal\consumers\Entity\Consumer
   */
  private Consumer $testClient;

  /**
   * The client secret of the revocation test client.
   *
   * @var string
   */
  private string $testClientSecret;

  /**
   * The access token entity that setUp() issues to the revocation client.
   *
   * @var \Drupal\simple_oauth\Entity\Oauth2TokenInterface
   */
  private Oauth2TokenInterface $testToken;

  /**
   * The issued credential of the test token entity.
   *
   * @var string
   */
  private string $testTokenValue;

  /**
   * An active access token reused across negative revocation checks.
   *
   * @var \Drupal\simple_oauth\Entity\Oauth2TokenInterface
   */
  private Oauth2TokenInterface $unrevokedToken;

  /**
   * The issued credential of the unrevoked token entity.
   *
   * @var string
   */
  private string $unrevokedTokenValue;

  /**
   * The scope that issueToken() grants.
   *
   * @var \Drupal\simple_oauth\Entity\Oauth2Scope
   */
  private Oauth2Scope $revocationScope;

  /**
   * A second user that does not own the introspection tokens.
   *
   * @var \Drupal\user\UserInterface
   */
  private UserInterface $user2;

  /**
   * A valid access token of $this->user.
   *
   * @var string
   */
  private string $validToken;

  /**
   * An expired access token of $this->user.
   *
   * @var string
   */
  private string $expiredToken;

  /**
   * A revoked access token of $this->user.
   *
   * @var string
   */
  private string $revokedToken;

  /**
   * The access token that authenticates introspection as $this->user.
   *
   * @var string
   */
  private string $user1AuthToken;

  /**
   * The access token that authenticates introspection as $this->user2.
   *
   * @var string
   */
  private string $user2AuthToken;

  /**
   * An access token with scope 'openid' for the configured claims helpers.
   *
   * @var string
   */
  private string $claimsAccessToken;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->adminUser = $this->drupalCreateUser([
      'administer simple_oauth entities',
    ]);

    $this->revocationScope = Oauth2Scope::create([
      'name' => 'metadata:revocation',
      'description' => 'Access for metadata revocation tests',
      'grant_types' => ['authorization_code' => ['status' => TRUE]],
      'umbrella' => FALSE,
      'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'granularity_configuration' => ['permission' => 'access content'],
    ]);
    $this->revocationScope->save();

    $redirect_uri = $this->getAbsoluteUrl('/.well-known/oauth-authorization-server');
    $this->testClientSecret = 'test_client_secret_12345';
    $this->testClient = Consumer::create([
      'label' => 'Test Confidential Client',
      'client_id' => 'test_client_id',
      'secret' => $this->testClientSecret,
      'is_default' => FALSE,
      'confidential' => TRUE,
      'remember_approval' => TRUE,
      'grant_types' => ['authorization_code', 'refresh_token'],
      'redirect' => [$redirect_uri],
      'scopes' => [$this->revocationScope->id()],
    ]);
    $this->testClient->save();

    $this->client->set('remember_approval', TRUE)->save();

    // Issue real credentials rather than persisting synthetic identifiers.
    [$this->testToken, $this->testTokenValue] = $this->issueToken($this->testClient, $this->testClientSecret, clear_session: TRUE);

    $this->config('simple_oauth_server_metadata.settings')
      ->set('service_documentation', 'https://example.com/docs')
      ->set('op_policy_uri', 'https://example.com/policy')
      ->set('op_tos_uri', 'https://example.com/terms')
      ->save();
    $this->config('simple_oauth.settings')
      ->set('disable_openid_connect', FALSE)
      ->save();
  }

  /**
   * Tests the server metadata, revocation and introspection endpoints.
   */
  public function testServerMetadata(): void {
    $this->doAuthorizationServerMetadata();
    $this->doOpenIdConfigurationUsesSettings();
    $this->doOpenIdConfigurationCompliance();
    $this->doSettingsFormSavesEmptyValues();
    $this->doRevocationWithBasicAuth();
    $this->doRevocationWithPostBodyCredentials();
    $this->doRevocationRejectsInvalidCredentials();
    $this->doRevocationRejectsMissingCredentials();
    $this->doRevocationRequiresTokenParameter();
    $this->doRevocationIgnoresPaddedToken();
    $this->doRevocationIsIdempotent();
    $this->doRefreshTokenRevocationRevokesGrant();
    $this->doResourceMetadata();
    $this->doResourceMetadataFieldOverride();
    $this->doIssuedIdTokenPreservesUserClaims();
    $this->doConfiguredClaimsReachUserInfoAndIdToken();
    $this->doRemovedClaimLeavesUserInfoWithoutRebuild();
    $this->doSessionAuthorizedRevocation();
    $this->doStatelessRevocationPermissions();
    $this->doIssueIntrospectionTokens();
    $this->doIntrospectionPreservesIssuedClientIdentity();
    $this->doIntrospectionRequestErrors();
    $this->doIntrospectionInactiveTokens();
    $this->doIntrospectionInactivePrincipals();
    $this->doIntrospectionResponseFormat();
    $this->doTokenParameterMustBeString();
    $this->doRevocationLifecycle();
    $this->doGlobalPkceEnforcement();
    $this->doLanguageNeutralDiscovery();
    $this->doDisabledDiscoveryCacheInvalidation();
  }

  /**
   * Tests the RFC 8414 document that anonymous clients read.
   *
   * Needs: an anonymous browser session.
   * Leaves: Nothing that later helpers use.
   */
  protected function doAuthorizationServerMetadata(): void {
    $this->drupalGet('/.well-known/oauth-authorization-server');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderEquals('Content-Type', 'application/json');
    $metadata = Json::decode($this->getSession()->getPage()->getContent());

    foreach (['issuer', 'scopes_supported', 'token_endpoint_auth_methods_supported', 'code_challenge_methods_supported'] as $key) {
      $this->assertNotEmpty($metadata[$key] ?? NULL, $key);
    }
    $this->assertContains('code', $metadata['response_types_supported']);
    $this->assertContains('authorization_code', $metadata['grant_types_supported']);
    $this->assertSame(['query'], $metadata['response_modes_supported']);
    foreach ([
      'authorization_endpoint' => '/oauth/authorize',
      'token_endpoint' => '/oauth/token',
      'revocation_endpoint' => '/oauth/revoke',
      'introspection_endpoint' => '/oauth/introspect',
    ] as $key => $path) {
      $this->assertStringStartsWith('http', $metadata[$key], $key);
      $this->assertStringContainsString($path, $metadata[$key], $key);
    }
  }

  /**
   * Tests that OpenID Connect Discovery shows the module settings.
   *
   * Needs: the policy URLs that setUp() saves.
   * Leaves: additional claims, signing algorithms and UI locales in the
   *   module settings.
   */
  protected function doOpenIdConfigurationUsesSettings(): void {
    $this->config('simple_oauth_server_metadata.settings')
      ->set('additional_claims_supported', ['custom_claim1', 'custom_claim2'])
      ->set('additional_signing_algorithms', ['ES256', 'PS256'])
      ->set('ui_locales_supported', ['en-US', 'es-ES'])
      ->save();

    $this->drupalGet('/.well-known/openid-configuration');
    $metadata = Json::decode($this->getSession()->getPage()->getContent());

    $this->assertContains('custom_claim1', $metadata['claims_supported']);
    $this->assertContains('custom_claim2', $metadata['claims_supported']);
    $this->assertContains('ES256', $metadata['id_token_signing_alg_values_supported']);
    $this->assertContains('PS256', $metadata['id_token_signing_alg_values_supported']);
    $this->assertContains('en-US', $metadata['ui_locales_supported']);
    $this->assertContains('es-ES', $metadata['ui_locales_supported']);
    $this->assertEquals('https://example.com/docs', $metadata['service_documentation']);
    $this->assertEquals('https://example.com/policy', $metadata['op_policy_uri']);
    $this->assertEquals('https://example.com/terms', $metadata['op_tos_uri']);

    $this->assertTrue($metadata['authorization_code_flow_enabled']);

    $this->assertStringStartsWith('http', $metadata['oauth_authorization_server_metadata_endpoint']);
    $this->assertStringContainsString('/.well-known/oauth-authorization-server', $metadata['oauth_authorization_server_metadata_endpoint']);
  }

  /**
   * Tests the OpenID Connect Discovery 1.0 document for anonymous clients.
   *
   * Needs: an anonymous browser session and OpenID Connect enabled.
   * Leaves: Nothing that later helpers use.
   */
  protected function doOpenIdConfigurationCompliance(): void {
    $this->drupalGet('/.well-known/openid-configuration');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderEquals('Content-Type', 'application/json');
    $metadata = Json::decode($this->getSession()->getPage()->getContent());

    foreach ([
      'issuer',
      'authorization_endpoint',
      'token_endpoint',
      'userinfo_endpoint',
      'jwks_uri',
      'scopes_supported',
      'response_types_supported',
      'subject_types_supported',
      'id_token_signing_alg_values_supported',
      'claims_supported',
    ] as $field) {
      $this->assertNotEmpty($metadata[$field] ?? NULL, "Field $field should not be empty");
    }

    $this->assertContains('public', $metadata['subject_types_supported']);
    $valid_response_types = [
      'code',
      'token',
      'id_token',
      'code id_token',
      'code token',
      'id_token token',
      'code id_token token',
    ];
    foreach ($metadata['response_types_supported'] as $response_type) {
      $this->assertContains($response_type, $valid_response_types, "Invalid response type: $response_type");
    }
    $this->assertContains('openid', $metadata['scopes_supported']);
    foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint', 'jwks_uri'] as $key) {
      $this->assertStringStartsWith('http', $metadata[$key], $key);
    }
    $this->assertNotFalse(filter_var($metadata['issuer'], FILTER_VALIDATE_URL));
    $this->assertContains('RS256', $metadata['id_token_signing_alg_values_supported']);
    // The code grant returns the authorization response in the query.
    $this->assertSame(['query'], $metadata['response_modes_supported']);
    $this->assertContains('authorization_code', $metadata['grant_types_supported']);
  }

  /**
   * Tests that the settings form saves empty values.
   *
   * Needs: the policy URLs that setUp() saves.
   * Leaves: empty module settings and the admin user logged in.
   */
  protected function doSettingsFormSavesEmptyValues(): void {
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21/server-metadata');
    $this->submitForm([
      'service_documentation' => '',
      'op_policy_uri' => '',
      'op_tos_uri' => '',
      'ui_locales_supported' => '',
      'additional_claims_supported' => '',
      'additional_signing_algorithms' => '',
      'registration_endpoint' => '',
      'revocation_endpoint' => '',
      'introspection_endpoint' => '',
      'resource_documentation' => '',
      'resource_policy_uri' => '',
      'resource_tos_uri' => '',
    ], 'Save configuration');

    // Read fresh values from storage.
    $config_factory = $this->container->get('config.factory');
    $config_factory->reset('simple_oauth_server_metadata.settings');
    $config = $config_factory->get('simple_oauth_server_metadata.settings');
    $this->assertEmpty($config->get('service_documentation'));
    $this->assertEmpty($config->get('op_policy_uri'));
    $this->assertEmpty($config->get('op_tos_uri'));
  }

  /**
   * Tests revocation with HTTP Basic client credentials.
   *
   * Needs: the token that setUp() issues to the test client.
   * Leaves: that token revoked and an anonymous browser session.
   */
  protected function doRevocationWithBasicAuth(): void {
    $response = $this->postRevocationRequest([
      'token' => $this->testTokenValue,
    ], $this->basicAuthHeader());
    $this->assertSame(200, $response->getStatusCode(), substr((string) $response->getBody(), 0, 500));
    $this->assertTokenRevoked($this->testToken, TRUE, 'Token should be revoked after successful revocation request');
  }

  /**
   * Tests revocation with client credentials in the POST body.
   *
   * Needs: the test client.
   * Leaves: Nothing that later helpers use.
   */
  protected function doRevocationWithPostBodyCredentials(): void {
    [$token, $token_value] = $this->issueToken($this->testClient, $this->testClientSecret);
    $response = $this->postRevocationRequest([
      'token' => $token_value,
      'client_id' => 'test_client_id',
      'client_secret' => $this->testClientSecret,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertTokenRevoked($token, TRUE);
  }

  /**
   * Tests that a wrong client secret is rejected.
   *
   * Needs: the test client.
   * Leaves: an active token in $this->unrevokedToken and
   *   $this->unrevokedTokenValue.
   */
  protected function doRevocationRejectsInvalidCredentials(): void {
    [$this->unrevokedToken, $this->unrevokedTokenValue] = $this->issueToken($this->testClient, $this->testClientSecret);
    $response = $this->postRevocationRequest([
      'token' => $this->unrevokedTokenValue,
    ], ['Authorization' => 'Basic ' . base64_encode('test_client_id:wrong_secret')]);
    $this->assertSame(401, $response->getStatusCode());
    $this->assertSame('invalid_client', Json::decode((string) $response->getBody())['error']);
    $this->assertTokenRevoked($this->unrevokedToken, FALSE, 'Token should not be revoked when authentication fails');
  }

  /**
   * Tests that a request without client credentials is rejected.
   *
   * Needs: the active token from doRevocationRejectsInvalidCredentials().
   * Leaves: that token still active.
   */
  protected function doRevocationRejectsMissingCredentials(): void {
    $response = $this->postRevocationRequest(['token' => $this->unrevokedTokenValue]);
    $this->assertSame(401, $response->getStatusCode());
    $this->assertSame('invalid_client', Json::decode((string) $response->getBody())['error']);
    $this->assertTokenRevoked($this->unrevokedToken, FALSE);
  }

  /**
   * Tests that a request without a token parameter is rejected.
   *
   * Needs: the test client.
   * Leaves: Nothing that later helpers use.
   */
  protected function doRevocationRequiresTokenParameter(): void {
    $response = $this->postRevocationRequest([], $this->basicAuthHeader());
    $this->assertSame(400, $response->getStatusCode());
    $data = Json::decode((string) $response->getBody());
    $this->assertSame('invalid_request', $data['error']);
    $this->assertArrayHasKey('error_description', $data);
  }

  /**
   * Tests that a valid token with surrounding white space is unknown.
   *
   * Needs: the active token from doRevocationRejectsInvalidCredentials().
   * Leaves: that token revoked.
   */
  protected function doRevocationIgnoresPaddedToken(): void {
    foreach ([$this->unrevokedTokenValue . ' ', ' ' . $this->unrevokedTokenValue] as $padded_value) {
      $response = $this->postRevocationRequest(['token' => $padded_value], $this->basicAuthHeader());
      $this->assertSame(200, $response->getStatusCode());
      $this->assertTokenRevoked($this->unrevokedToken, FALSE);
    }

    // The exact value still revokes the token.
    $response = $this->postRevocationRequest(['token' => $this->unrevokedTokenValue], $this->basicAuthHeader());
    $this->assertSame(200, $response->getStatusCode());
    $this->assertTokenRevoked($this->unrevokedToken, TRUE);
  }

  /**
   * Tests that the revocation of a revoked token succeeds.
   *
   * Needs: the revoked token from doRevocationIgnoresPaddedToken().
   * Leaves: Nothing that later helpers use.
   */
  protected function doRevocationIsIdempotent(): void {
    foreach (['first', 'second'] as $attempt) {
      $response = $this->postRevocationRequest(['token' => $this->unrevokedTokenValue], $this->basicAuthHeader());
      $this->assertSame(200, $response->getStatusCode(), "Case '$attempt revocation'");
    }
  }

  /**
   * Tests that refresh token revocation also revokes its grant's access token.
   *
   * RFC 7009 section 2.1.
   *
   * Needs: the test client.
   * Leaves: the consumer 'introspecting_client_id'.
   */
  protected function doRefreshTokenRevocationRevokesGrant(): void {
    // The access token of another grant authenticates introspection. It is
    // issued first, because a save of a consumer deletes its tokens.
    $introspecting_client = Consumer::create([
      'label' => 'Introspecting client',
      'client_id' => 'introspecting_client_id',
      'secret' => 'introspecting_client_secret',
      'confidential' => TRUE,
    ]);
    $introspecting_client->save();
    [$other_access_token, $other_access_token_value] = $this->issueToken($introspecting_client, 'introspecting_client_secret');

    [$refresh_token, $token_value, $issued] = $this->issueToken($this->testClient, $this->testClientSecret, 'refresh_token');
    $lookup = $this->container->get('simple_oauth_server_metadata.token_lookup');
    $grant_access_token = $lookup->resolveToken($issued['access_token'])['token'] ?? NULL;
    $this->assertInstanceOf(Oauth2TokenInterface::class, $grant_access_token);
    $this->assertTrue($this->introspect($issued['access_token'], $other_access_token_value)['active']);

    $response = $this->postRevocationRequest([
      'token' => $token_value,
      'token_type_hint' => 'refresh_token',
    ], $this->basicAuthHeader());
    $this->assertSame(200, $response->getStatusCode());

    $this->assertTokenRevoked($refresh_token, TRUE);
    $this->assertTokenRevoked($grant_access_token, TRUE);
    $this->assertNull($lookup->resolveToken($issued['access_token']));
    $this->assertTokenRevoked($other_access_token, FALSE);

    // Introspection reports the access token of the grant as inactive.
    $this->assertSame(['active' => FALSE], $this->introspect($issued['access_token'], $other_access_token_value));
  }

  /**
   * Tests RFC 9728 resource metadata with fields from an event subscriber.
   *
   * Needs: the resource_metadata_event_test module.
   * Leaves: Nothing that later helpers use.
   */
  protected function doResourceMetadata(): void {
    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);
    $metadata = Json::decode($this->getSession()->getPage()->getContent());

    // The event subscriber adds this field.
    $this->assertSame('test_capability', $metadata['custom_resource_capability']);

    $this->assertNotFalse(filter_var($metadata['resource'], FILTER_VALIDATE_URL), 'Resource field must be a valid URL per RFC 9728');
    $this->assertNotEmpty($metadata['authorization_servers']);
    foreach ($metadata['authorization_servers'] as $server) {
      $this->assertNotFalse(filter_var($server, FILTER_VALIDATE_URL), 'Authorization server must be a valid URL per RFC 9728');
    }
  }

  /**
   * Tests that event subscribers can override configured resource fields.
   *
   * Needs: the resource_metadata_event_test module.
   * Leaves: empty resource documentation and policy URLs.
   */
  protected function doResourceMetadataFieldOverride(): void {
    $this->config('simple_oauth_server_metadata.settings')
      ->set('resource_documentation', 'https://example.com/original-docs')
      ->set('resource_policy_uri', 'https://example.com/original-policy')
      ->save();

    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);
    $metadata = Json::decode($this->getSession()->getPage()->getContent());
    $this->assertSame('https://override.example.com/docs', $metadata['resource_documentation']);
    $this->assertSame('https://override.example.com/policy', $metadata['resource_policy_uri']);

    $this->config('simple_oauth_server_metadata.settings')
      ->set('resource_documentation', '')
      ->set('resource_policy_uri', '')
      ->save();
  }

  /**
   * Tests that discovery preserves upstream claims in issued ID tokens.
   *
   * Needs: the test client.
   * Leaves: the scopes 'openid', 'profile' and 'email'.
   */
  protected function doIssuedIdTokenPreservesUserClaims(): void {
    foreach (['openid', 'profile', 'email'] as $name) {
      Oauth2Scope::create([
        'name' => $name,
        'description' => $name,
        'grant_types' => ['authorization_code' => ['status' => TRUE]],
        'umbrella' => FALSE,
        'granularity_id' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
        'granularity_configuration' => ['permission' => 'access content'],
      ])->save();
    }
    $owner = $this->drupalCreateUser(['access content', 'grant simple_oauth codes']);
    [, , $response] = $this->issueToken($this->testClient, $this->testClientSecret, 'access_token', $owner, [
      'openid',
      'profile',
      'email',
    ]);
    $this->assertArrayHasKey('id_token', $response);
    $token = (new Parser(new JoseEncoder()))->parse($response['id_token']);
    $this->assertInstanceOf(UnencryptedToken::class, $token);
    $this->assertSame((string) $owner->id(), $token->claims()->get('sub'));
    $this->assertSame($owner->getDisplayName(), $token->claims()->get('name'));
    $this->assertSame($owner->getAccountName(), $token->claims()->get('preferred_username'));
    $this->assertSame($owner->getEmail(), $token->claims()->get('email'));
    // simple_oauth sets the value of this claim. This module must keep it.
    $this->assertIsBool($token->claims()->get('email_verified'));
  }

  /**
   * Tests that configured claims with a value reach UserInfo and the ID token.
   *
   * The test module supplies values for 'custom_claim', '0' and 'iss'. Only
   * the first two are not JWT registered claim names.
   *
   * Needs: the test client, the scopes 'openid', 'profile' and 'email', and
   *   an anonymous browser session.
   * Leaves: the additional claims '0', 'custom_claim' and 'iss' in the module
   *   settings, and an access token in $this->claimsAccessToken.
   */
  protected function doConfiguredClaimsReachUserInfoAndIdToken(): void {
    // Sparse keys are what the settings form stores after a removed line.
    $this->config('simple_oauth_server_metadata.settings')
      ->set('additional_claims_supported', [2 => '0', 5 => 'custom_claim', 7 => 'iss'])
      ->save();

    $this->drupalGet('/.well-known/openid-configuration');
    $metadata = Json::decode($this->getSession()->getPage()->getContent());
    $this->assertContains('custom_claim', $metadata['claims_supported']);
    $this->assertContains('0', $metadata['claims_supported']);

    $owner = $this->drupalCreateUser(['access content', 'grant simple_oauth codes']);
    [, $this->claimsAccessToken, $response] = $this->issueToken($this->testClient, $this->testClientSecret, 'access_token', $owner, [
      'openid',
      'profile',
      'email',
    ]);
    $expected = [
      'sub' => $owner->id(),
      'name' => $owner->getDisplayName(),
      'preferred_username' => $owner->getAccountName(),
      'email' => $owner->getEmail(),
      'custom_claim' => 'custom value',
      0 => 'zero value',
    ];

    $token = (new Parser(new JoseEncoder()))->parse($response['id_token']);
    $this->assertInstanceOf(UnencryptedToken::class, $token);
    $this->assertEquals($expected, array_intersect_key($token->claims()->all(), $expected));
    // The hook value of 'iss' must not replace the issuer of the ID token.
    $this->assertSame($metadata['issuer'], $token->claims()->get('iss'));

    $user_info = $this->requestUserInfo($this->claimsAccessToken);
    $this->assertEquals($expected, array_intersect_key($user_info, $expected));
    $this->assertArrayNotHasKey('iss', $user_info);
  }

  /**
   * Tests that a removed claim leaves UserInfo without a cache rebuild.
   *
   * Needs: the settings and the access token that
   *   doConfiguredClaimsReachUserInfoAndIdToken() leaves.
   * Leaves: no additional claims in the module settings.
   */
  protected function doRemovedClaimLeavesUserInfoWithoutRebuild(): void {
    $config = $this->config('simple_oauth_server_metadata.settings');
    $config->set('additional_claims_supported', ['0'])->save();

    $user_info = $this->requestUserInfo($this->claimsAccessToken);
    $this->assertArrayNotHasKey('custom_claim', $user_info);
    $this->assertSame('zero value', $user_info[0] ?? NULL);

    $config->set('additional_claims_supported', [])->save();
  }

  /**
   * Tests that session bypass of token ownership needs a valid CSRF header.
   *
   * Needs: the test client.
   * Leaves: the consumer 'public-revoker' and the root user logged in.
   */
  protected function doSessionAuthorizedRevocation(): void {
    $public_client = Consumer::create([
      'label' => 'Public revoker',
      'client_id' => 'public-revoker',
      'confidential' => FALSE,
      'remember_approval' => TRUE,
    ]);
    $public_client->save();
    $privileged = $this->createUser(['bypass token revocation restrictions']);
    $ordinary = $this->createUser([]);

    $this->ensureLoggedIn($privileged);
    $privileged_csrf = $this->drupalGet('/session/token');
    $this->getSession()->setCookie('SIMPLETEST_USER_AGENT', drupal_generate_test_ua($this->databasePrefix));
    $privileged_cookies = $this->getSessionCookies();

    $this->ensureLoggedIn($ordinary);
    $ordinary_csrf = $this->drupalGet('/session/token');
    $this->getSession()->setCookie('SIMPLETEST_USER_AGENT', drupal_generate_test_ua($this->databasePrefix));
    $ordinary_cookies = $this->getSessionCookies();

    foreach (['access_token', 'refresh_token'] as $type) {
      [$foreign, $value] = $this->issueToken($this->testClient, $this->testClientSecret, $type);
      foreach ([[], ['X-CSRF-Token' => 'invalid']] as $headers) {
        $response = $this->postRevocationRequest([
          'client_id' => $public_client->getClientId(),
          'token' => $value,
        ], $headers, $privileged_cookies);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('', (string) $response->getBody());
        $this->assertTokenRevoked($foreign, FALSE, 'Session permission requires a valid CSRF header.');
      }
      // Even a valid session token cannot grant a missing permission.
      $response = $this->postRevocationRequest([
        'client_id' => $public_client->getClientId(),
        'token' => $value,
      ], ['X-CSRF-Token' => $ordinary_csrf], $ordinary_cookies);
      $this->assertSame(200, $response->getStatusCode());
      $this->assertTokenRevoked($foreign, FALSE);

      $response = $this->postRevocationRequest([
        'client_id' => $public_client->getClientId(),
        'token' => $value,
      ], ['X-CSRF-Token' => $privileged_csrf], $privileged_cookies);
      $this->assertSame(200, $response->getStatusCode());
      $this->assertTokenRevoked($foreign, TRUE);

      // Ownership needs no session authority, even with an admin cookie.
      foreach ([FALSE, TRUE] as $cookie) {
        [$owned, $owned_value] = $this->issueToken($public_client, NULL, $type);
        $response = $this->postRevocationRequest([
          'client_id' => $public_client->getClientId(),
          'token' => $owned_value,
        ], [], $cookie ? $privileged_cookies : NULL);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTokenRevoked($owned, TRUE);
      }
    }
  }

  /**
   * Tests that stateless OAuth authentication keeps scoped bypass authority.
   *
   * Needs: the revocation scope.
   * Leaves: the revocation scope limited to the permission 'bypass token
   *   revocation restrictions'.
   */
  protected function doStatelessRevocationPermissions(): void {
    $client = Consumer::create([
      'label' => 'Stateless revoker',
      'client_id' => 'stateless-revoker',
      'confidential' => FALSE,
    ]);
    $client->save();
    $actor = $this->createUser(['access content', 'bypass token revocation restrictions', 'grant simple_oauth codes']);
    foreach (['access content', 'bypass token revocation restrictions'] as $permission) {
      $this->revocationScope->set('granularity_configuration', ['permission' => $permission])->save();
      [, $bearer] = $this->issueToken($client, NULL, 'access_token', $actor);
      [$foreign, $value] = $this->issueToken($this->testClient, $this->testClientSecret);
      // issueToken() restarts the browser. Only the bearer authenticates.
      $response = $this->postRevocationRequest([
        'client_id' => $client->getClientId(),
        'token' => $value,
      ], ['Authorization' => 'Bearer ' . $bearer]);
      $this->assertSame(200, $response->getStatusCode(), "Case '$permission'");
      $this->assertTokenRevoked($foreign, $permission === 'bypass token revocation restrictions', "Case '$permission'");
    }
  }

  /**
   * Issues the tokens that the introspection helpers use.
   *
   * Needs: the client and user of the base class.
   * Leaves: the authenticated role with 'grant simple_oauth codes' and
   *   'access content', $this->user2, and valid, expired, revoked and
   *   authenticating tokens.
   */
  protected function doIssueIntrospectionTokens(): void {
    $this->grantPermissions(Role::load(RoleInterface::AUTHENTICATED_ID), [
      'grant simple_oauth codes',
      'access content',
    ]);
    $this->user2 = $this->drupalCreateUser();

    $this->validToken = $this->obtainTokensForUser($this->user)['access_token'];
    $this->expiredToken = $this->obtainTokensForUser($this->user)['access_token'];
    $this->revokedToken = $this->obtainTokensForUser($this->user)['access_token'];

    // Change persisted state without replacing the issued JWT representations.
    $lookup = $this->container->get('simple_oauth_server_metadata.token_lookup');
    $expired = $lookup->resolveToken($this->expiredToken)['token'];
    $expired->set('expire', time() - 3600)->save();
    $revoked = $lookup->resolveToken($this->revokedToken)['token'];
    $revoked->revoke();
    $revoked->save();

    $this->user1AuthToken = $this->obtainTokensForUser($this->user)['access_token'];
    $this->user2AuthToken = $this->obtainTokensForUser($this->user2)['access_token'];
  }

  /**
   * Tests issued client identity for registered and existing consumers.
   *
   * Needs: the introspection tokens.
   * Leaves: a registered consumer. $this->client is restored.
   */
  protected function doIntrospectionPreservesIssuedClientIdentity(): void {
    $response = $this->httpClient->request('POST', $this->buildUrl('/oauth/register'), [
      'json' => [
        'client_name' => 'Registered identity client',
        'redirect_uris' => [$this->redirectUri],
        'grant_types' => ['authorization_code', 'refresh_token'],
      ],
    ]);
    $this->assertSame(201, $response->getStatusCode());
    $registration = Json::decode((string) $response->getBody());
    $storage = $this->container->get('entity_type.manager')->getStorage('consumer');
    $matches = $storage->loadByProperties(['client_id' => $registration['client_id']]);
    $registered = reset($matches);
    $this->assertInstanceOf(Consumer::class, $registered);
    $this->assertNotSame($registered->uuid(), $registered->getClientId());
    $registered->set('scopes', $this->client->get('scopes')->getValue())->save();

    // Keep the existing-consumer path alongside actual dynamic registration.
    $existing = $this->client;
    $existing_secret = $this->clientSecret;
    foreach ([[$existing, $existing_secret], [$registered, $registration['client_secret']]] as [$client, $secret]) {
      $this->client = $client;
      $this->clientSecret = $secret;
      $tokens = $this->obtainTokensForUser($this->user);
      $claims = Json::decode(base64_decode(strtr(explode('.', $tokens['access_token'])[1], '-_', '+/'), TRUE));
      $this->assertSame($client->getClientId(), $claims['aud']);
      foreach (['access_token', 'refresh_token'] as $type) {
        $case = "Case '{$client->label()} $type'";
        $response = $this->postIntrospectionRequest([
          'token' => $tokens[$type],
          'token_type_hint' => $type,
        ], ['Authorization' => 'Bearer ' . $this->user1AuthToken]);
        $this->assertSame(200, $response->getStatusCode(), $case);
        $metadata = Json::decode((string) $response->getBody());
        $this->assertTrue($metadata['active'], $case);
        $this->assertSame($client->getClientId(), $metadata['client_id'], $case);
        $this->assertSame($client->getClientId(), $metadata['aud'], $case);
        $this->assertSame($this->user->uuid(), $metadata['sub'], $case);

        // A user that does not own the token sees it as inactive.
        $this->assertSame(['active' => FALSE], $this->introspect($tokens[$type], $this->user2AuthToken), $case);
      }
    }
    $this->client = $existing;
    $this->clientSecret = $existing_secret;
  }

  /**
   * Tests introspection errors for bearer authentication and parameters.
   *
   * Needs: the introspection tokens.
   * Leaves: Nothing that later helpers use.
   */
  protected function doIntrospectionRequestErrors(): void {
    $response = $this->postIntrospectionRequest(['token' => $this->validToken]);
    $this->assertSame(401, $response->getStatusCode(), 'Missing Bearer token should return 401 Unauthorized');
    $this->assertSame('invalid_client', Json::decode((string) $response->getBody())['error']);

    $response = $this->postIntrospectionRequest(
      ['token' => $this->validToken],
      ['Authorization' => 'Bearer invalid_token_value']
    );
    $this->assertSame(401, $response->getStatusCode(), 'Invalid Bearer token should return 401 Unauthorized');

    $response = $this->postIntrospectionRequest([], ['Authorization' => 'Bearer ' . $this->user1AuthToken]);
    $this->assertSame(400, $response->getStatusCode(), 'Missing token parameter returns 400 Bad Request');
    $body = (string) $response->getBody();
    $json = Json::decode($body);
    $this->assertSame('invalid_request', $json['error']);
    $this->assertArrayHasKey('error_description', $json);
    $this->assertStringNotContainsString('auth_user_id', $body, 'Error response does not leak field names');
    $this->assertStringNotContainsString('oauth2_token', $body, 'Error response does not leak entity type');
  }

  /**
   * Tests that expired and revoked tokens are inactive.
   *
   * Needs: the introspection tokens.
   * Leaves: Nothing that later helpers use.
   */
  protected function doIntrospectionInactiveTokens(): void {
    $this->assertSame(['active' => FALSE], $this->introspect($this->expiredToken, $this->user1AuthToken), 'Expired token returns active: false');
    $this->assertSame(['active' => FALSE], $this->introspect($this->revokedToken, $this->user1AuthToken), 'Revoked token returns active: false');
  }

  /**
   * Tests that tokens of blocked or disabled principals are inactive.
   *
   * A save of a user or a consumer deletes its access tokens, but it keeps its
   * refresh tokens. A deletion of a user also deletes its refresh tokens.
   *
   * Needs: the authenticated role with 'grant simple_oauth codes' and
   *   'access content'.
   * Leaves: a blocked user, the disabled consumer 'disabled-client', the
   *   consumer 'client-credentials-client' and an anonymous browser session.
   */
  protected function doIntrospectionInactivePrincipals(): void {
    // User 1 can introspect the tokens of all users and clients.
    [, $caller] = $this->issueToken($this->testClient, $this->testClientSecret);
    $introspect = fn (string $value): array => $this->introspect($value, $caller);
    $blocked = $this->drupalCreateUser();
    $disabled = Consumer::create([
      'label' => 'Disabled client',
      'client_id' => 'disabled-client',
      'secret' => 'disabled-client-secret',
      'confidential' => TRUE,
    ]);
    $disabled->save();
    $refresh_tokens = [
      'blocked user' => $this->obtainTokensForUser($blocked)['refresh_token'],
      'disabled consumer' => $this->issueToken($disabled, 'disabled-client-secret', 'refresh_token', clear_session: TRUE)[1],
    ];
    // Control: each refresh token is active before its principal changes.
    $this->assertSame(array_fill_keys(array_keys($refresh_tokens), TRUE), array_map(fn (string $value): bool => $introspect($value)['active'], $refresh_tokens));

    $blocked->block()->save();
    $disabled->setUnpublished()->save();
    $this->assertSame(array_fill_keys(array_keys($refresh_tokens), ['active' => FALSE]), array_map($introspect, $refresh_tokens));

    // A token without a user acts as the default user of its consumer.
    Consumer::create([
      'label' => 'Client credentials client',
      'client_id' => 'client-credentials-client',
      'secret' => 'client-credentials-secret',
      'confidential' => TRUE,
      'user_id' => $this->drupalCreateUser()->id(),
      'grant_types' => ['client_credentials'],
      'scopes' => $this->client->get('scopes')->getValue(),
    ])->save();
    $response = $this->post($this->url, [
      'grant_type' => 'client_credentials',
      'client_id' => 'client-credentials-client',
      'client_secret' => 'client-credentials-secret',
      'scope' => $this->scope,
    ]);
    $this->assertTrue($introspect(Json::decode((string) $response->getBody())['access_token'])['active']);
  }

  /**
   * Tests the RFC 7662 response for an active token.
   *
   * The response does not contain the token value.
   *
   * Needs: the introspection tokens.
   * Leaves: Nothing that later helpers use.
   */
  protected function doIntrospectionResponseFormat(): void {
    $response = $this->postIntrospectionRequest(
      ['token' => $this->validToken],
      ['Authorization' => 'Bearer ' . $this->user1AuthToken]
    );
    $body = (string) $response->getBody();
    $this->assertStringNotContainsString($this->validToken, $body, 'Token value never appears in response');
    $json = Json::decode($body);
    $this->assertTrue($json['active']);
    $this->assertArrayHasKey('iss', $json, 'Active token includes iss field');
    $this->assertArrayHasKey('jti', $json, 'Active token includes jti field');
    $this->assertIsInt($json['exp'], 'exp field is integer timestamp');
    $this->assertIsInt($json['iat'], 'iat field is integer timestamp');
    $this->assertIsString($json['scope'], 'scope field is string');
    $this->assertIsString($json['username'], 'username field is string');
    $this->assertSame('Bearer', $json['token_type'], 'token_type is Bearer');
  }

  /**
   * Tests that a token parameter that is not a string is refused.
   *
   * RFC 7009 section 2.2.1 and RFC 7662 section 2.3 expect invalid_request.
   *
   * Needs: the test client and the introspection tokens.
   * Leaves: Nothing that later helpers use.
   */
  protected function doTokenParameterMustBeString(): void {
    [$token, $token_value] = $this->issueToken($this->testClient, $this->testClientSecret);
    $bearer = ['Authorization' => 'Bearer ' . $this->user1AuthToken];
    foreach ([
      $this->postRevocationRequest(['token' => [$token_value]], $this->basicAuthHeader()),
      $this->postIntrospectionRequest(['token' => [$this->validToken]], $bearer),
    ] as $response) {
      $this->assertSame(400, $response->getStatusCode());
      $this->assertSame('invalid_request', Json::decode((string) $response->getBody())['error']);
    }
    $this->assertTokenRevoked($token, FALSE);

    // Control: a string token with a token_type_hint array still works.
    $response = $this->postIntrospectionRequest(['token' => $this->validToken, 'token_type_hint' => ['access_token']], $bearer);
    $this->assertTrue(Json::decode((string) $response->getBody())['active']);
    $response = $this->postRevocationRequest(['token' => $token_value, 'token_type_hint' => ['access_token']], $this->basicAuthHeader());
    $this->assertSame(200, $response->getStatusCode());
    $this->assertTokenRevoked($token, TRUE);
  }

  /**
   * Tests issued tokens through ownership checks and token revocation.
   *
   * Needs: the introspection tokens.
   * Leaves: the consumer 'revocation-other-client'.
   */
  protected function doRevocationLifecycle(): void {
    $other = Consumer::create([
      'client_id' => 'revocation-other-client',
      'label' => 'Other revocation client',
      'secret' => 'other-client-secret',
      'grant_types' => ['authorization_code', 'refresh_token'],
    ]);
    $other->save();
    $credentials = [
      'client_id' => $this->client->getClientId(),
      'client_secret' => $this->clientSecret,
    ];
    $endpoint = Url::fromRoute('simple_oauth_server_metadata.revoke');
    foreach (['access_token', 'refresh_token'] as $type) {
      $value = $this->obtainTokensForUser($this->user)[$type];
      $this->assertTrue($this->introspect($value, $this->user1AuthToken)['active'], "Case '$type'");
      $foreign = $this->post($endpoint, [
        'token' => $value,
        'client_id' => $other->getClientId(),
        'client_secret' => 'other-client-secret',
      ]);
      $this->assertSame(200, $foreign->getStatusCode(), "Case '$type'");
      $this->assertTrue($this->introspect($value, $this->user1AuthToken)['active'], "Case '$type': another client cannot revoke the token.");
      $tampered = ($value[0] === 'a' ? 'b' : 'a') . substr($value, 1);
      $resolved = $this->container->get('simple_oauth_server_metadata.token_lookup')->resolveToken($value);
      $this->assertNotNull($resolved);
      $identifier = (string) $resolved['token']->get('value')->value;
      foreach ([$tampered, 'unknown-token', $identifier] as $invalid) {
        $this->assertSame(['active' => FALSE], $this->introspect($invalid, $this->user1AuthToken), "Case '$type'");
        $response = $this->post($endpoint, $credentials + ['token' => $invalid]);
        $this->assertSame(200, $response->getStatusCode(), "Case '$type'");
      }
      $response = $this->post($endpoint, $credentials + ['token' => $value, 'token_type_hint' => $type]);
      $this->assertSame(200, $response->getStatusCode(), "Case '$type'");
      $this->assertSame('', (string) $response->getBody(), "Case '$type'");
      $this->assertSame(['active' => FALSE], $this->introspect($value, $this->user1AuthToken), "Case '$type'");
      if ($type === 'access_token') {
        $this->assertAccessTokenOnResource($value, 401);
      }
      else {
        $response = $this->post($this->url, $credentials + ['grant_type' => 'refresh_token', 'refresh_token' => $value]);
        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('invalid_grant', Json::decode((string) $response->getBody())['error']);
      }
    }
  }

  /**
   * Tests mandatory PKCE for both client types and real verifier matching.
   *
   * Needs: the client and user of the base class.
   * Leaves: the PKCE enforcement 'disabled', the client of the base class
   *   confidential without PKCE and its tokens deleted, and an anonymous
   *   browser session.
   */
  protected function doGlobalPkceEnforcement(): void {
    $this->ensureLoggedIn($this->user);
    foreach ([TRUE, FALSE] as $confidential) {
      $case = $confidential ? "Case 'confidential client'" : "Case 'public client'";
      $this->client->set('confidential', $confidential)->set('pkce', FALSE)->save();
      $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
        'query' => [
          'response_type' => 'code',
          'client_id' => $this->client->getClientId(),
          'redirect_uri' => $this->redirectUri,
        ],
      ]);
      $this->assertSession()->statusCodeEquals(400);
      $this->assertSame('invalid_request', Json::decode($this->getSession()->getPage()->getContent())['error'], $case);
      $response = $this->post($this->url, [
        'grant_type' => 'authorization_code',
        'client_id' => $this->client->getClientId(),
        'client_secret' => $this->clientSecret,
        'code' => 'missing-verifier-code',
      ]);
      $this->assertSame(400, $response->getStatusCode(), $case);
      $this->assertSame('invalid_request', Json::decode((string) $response->getBody())['error'], $case);
    }
    $this->client->set('confidential', TRUE)->save();
    foreach (['mandatory', 'optional', 'disabled'] as $enforcement) {
      $this->config('simple_oauth_pkce.settings')->set('enforcement', $enforcement)->save();
      $failed = $this->obtainTokensForUser($this->user, str_repeat('z', 64), TRUE);
      $this->assertSame(400, $failed['_status'], "Case '$enforcement'");
      $this->assertSame('invalid_grant', $failed['error'], "Case '$enforcement'");
    }
    $this->clearBrowserSession();
  }

  /**
   * Tests discovery URLs and responses when every language has a URL prefix.
   *
   * Exercises Redirect's route normalizer when that optional module is
   * present.
   *
   * Needs: OpenID Connect enabled.
   * Leaves: the language and page_cache modules (and Redirect, if present)
   *   installed, French added, and URL prefixes for every language.
   */
  protected function doLanguageNeutralDiscovery(): void {
    $modules = ['language', 'page_cache'];
    $has_redirect = $this->container->get('extension.list.module')->exists('redirect');
    if ($has_redirect) {
      $modules[] = 'redirect';
    }
    $this->container->get('module_installer')->install($modules);
    $this->rebuildContainer();
    ConfigurableLanguage::createFromLangcode('fr')->save();
    $this->config('language.negotiation')
      ->set('url.prefixes', ['en' => 'en', 'fr' => 'fr'])
      ->save();
    $this->config('language.types')
      ->set('negotiation.language_interface.enabled', ['language-url' => 0])
      ->save();
    if ($has_redirect) {
      $this->config('redirect.settings')->set('route_normalizer_enabled', TRUE)->save();
    }
    drupal_flush_all_caches();
    $this->container = \Drupal::getContainer();

    // Verify that normalization is active for an ordinary unprefixed route.
    if ($has_redirect) {
      $response = $this->get(Url::fromUri('base:/user/login'), [
        'allow_redirects' => FALSE,
      ]);
      $this->assertSame(301, $response->getStatusCode());
      $this->assertSame('1', $response->getHeaderLine('X-Drupal-Route-Normalizer'));
      $this->assertStringStartsWith('/en', parse_url($response->getHeaderLine('Location'), PHP_URL_PATH));
    }

    foreach ([
      '/.well-known/oauth-authorization-server',
      '/.well-known/oauth-protected-resource',
      '/.well-known/openid-configuration',
    ] as $path) {
      foreach (['', '/en', '/fr'] as $prefix) {
        $response = $this->get(Url::fromUri('base:' . $prefix . $path), [
          'allow_redirects' => FALSE,
        ]);
        $this->assertSame(200, $response->getStatusCode(), $prefix . $path);
        $this->assertFalse($response->hasHeader('Location'), $prefix . $path);
        $metadata = Json::decode((string) $response->getBody());
        foreach ([
          'authorization_endpoint' => '/oauth/authorize',
          'token_endpoint' => '/oauth/token',
          'jwks_uri' => '/oauth/jwks',
          'userinfo_endpoint' => '/oauth/userinfo',
          'registration_endpoint' => '/oauth/register',
          'revocation_endpoint' => '/oauth/revoke',
          'introspection_endpoint' => '/oauth/introspect',
          'oauth_authorization_server_metadata_endpoint' => '/.well-known/oauth-authorization-server',
        ] as $key => $expected_path) {
          if (isset($metadata[$key])) {
            $this->assertSame($expected_path, parse_url($metadata[$key], PHP_URL_PATH), $prefix . $path . ' ' . $key);
          }
        }
      }
    }
  }

  /**
   * Tests that cached discovery errors invalidate when OpenID Connect changes.
   *
   * Needs: an anonymous browser session, page_cache installed
   *   (doLanguageNeutralDiscovery()), and OpenID Connect enabled.
   * Leaves: OpenID Connect disabled.
   */
  protected function doDisabledDiscoveryCacheInvalidation(): void {
    $this->config('simple_oauth.settings')->set('disable_openid_connect', TRUE)->save();
    $path = '/.well-known/openid-configuration';
    $this->drupalGet($path);
    $this->assertSession()->statusCodeEquals(404);
    $this->drupalGet($path);
    $this->assertSession()->statusCodeEquals(404);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');

    // Saving the dependency must invalidate the error without a cache flush.
    $this->config('simple_oauth.settings')->set('disable_openid_connect', FALSE)->save();
    $this->drupalGet($path);
    $this->assertSession()->statusCodeEquals(200);
    $this->drupalGet($path);
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
    $this->config('simple_oauth.settings')->set('disable_openid_connect', TRUE)->save();
    $this->drupalGet($path);
    $this->assertSession()->statusCodeEquals(404);
  }

  /**
   * Returns the HTTP Basic header of the revocation test client.
   *
   * @return array<string, string>
   *   The Authorization header.
   */
  private function basicAuthHeader(): array {
    return ['Authorization' => 'Basic ' . base64_encode('test_client_id:' . $this->testClientSecret)];
  }

  /**
   * Asserts the revocation state of a stored token.
   *
   * @param \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token
   *   The token entity.
   * @param bool $revoked
   *   The expected revocation state.
   * @param string $message
   *   The assertion message.
   */
  private function assertTokenRevoked(Oauth2TokenInterface $token, bool $revoked, string $message = ''): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('oauth2_token');
    $storage->resetCache([$token->id()]);
    $reloaded = $storage->load($token->id());
    $this->assertInstanceOf(Oauth2TokenInterface::class, $reloaded, $message);
    $this->assertSame($revoked, $reloaded->isRevoked(), $message);
  }

  /**
   * Introspects a token with Bearer authentication.
   *
   * @param string $token_value
   *   The token to introspect.
   * @param string $bearer_token
   *   The access token that authenticates the request.
   *
   * @return array
   *   The decoded introspection response.
   */
  private function introspect(string $token_value, string $bearer_token): array {
    $response = $this->postIntrospectionRequest(['token' => $token_value], [
      'Authorization' => 'Bearer ' . $bearer_token,
    ]);
    $this->assertSame(200, $response->getStatusCode());
    return Json::decode((string) $response->getBody());
  }

  /**
   * Requests the OpenID Connect UserInfo endpoint with a bearer token.
   *
   * @param string $access_token
   *   The access token that authenticates the request.
   *
   * @return array
   *   The decoded UserInfo claims.
   */
  private function requestUserInfo(string $access_token): array {
    $response = $this->get(Url::fromRoute('simple_oauth.userinfo'), [
      'headers' => ['Authorization' => 'Bearer ' . $access_token],
    ]);
    $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    return Json::decode((string) $response->getBody());
  }

  /**
   * Sends a POST request to the introspection endpoint.
   *
   * @param array $form_data
   *   The form data to POST.
   * @param array $headers
   *   Optional HTTP headers.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The response object.
   */
  private function postIntrospectionRequest(array $form_data = [], array $headers = []): ResponseInterface {
    return $this->post(Url::fromRoute('simple_oauth_server_metadata.token_introspection'), $form_data, $headers !== [] ? ['headers' => $headers] : []);
  }

  /**
   * Sends a POST request to the revocation endpoint.
   *
   * @param array $form_data
   *   The form data to POST.
   * @param array $headers
   *   Optional HTTP headers.
   * @param \GuzzleHttp\Cookie\CookieJar|null $cookies
   *   Optional session cookies. NULL sends a stateless request without cookies.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The response object.
   */
  private function postRevocationRequest(array $form_data = [], array $headers = [], ?CookieJar $cookies = NULL): ResponseInterface {
    $options = [
      'form_params' => $form_data,
      'http_errors' => FALSE,
      'cookies' => $cookies ?? new CookieJar(),
      'headers' => ['User-Agent' => drupal_generate_test_ua($this->databasePrefix)] + $headers,
    ];
    return $this->container->get('http_client')->request('POST', $this->getAbsoluteUrl('/oauth/revoke'), $options);
  }

  /**
   * Ensures the given user is logged into the browser session.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user to log in.
   */
  private function ensureLoggedIn(AccountInterface $account): void {
    if ($this->loggedInUser instanceof AccountInterface && (string) $this->loggedInUser->id() === (string) $account->id()) {
      return;
    }
    $this->clearBrowserSession();
    $this->drupalLogin($account);
  }

  /**
   * Clears browser authentication without revoking previously issued tokens.
   */
  private function clearBrowserSession(): void {
    $this->getSession()->setRequestHeader('Authorization', '');
    $this->getSession()->restart();
    $this->loggedInUser = FALSE;
  }

  /**
   * Issues a verifiable token through authorization-code flow with PKCE.
   *
   * @param \Drupal\consumers\Entity\Consumer $client
   *   The client receiving the issued token.
   * @param string|null $client_secret
   *   The client secret, or NULL for a public client.
   * @param string $token_type
   *   The issued access_token or refresh_token representation to return.
   * @param \Drupal\user\UserInterface|null $owner
   *   The authorizing user, or NULL to use the root user.
   * @param string[]|null $scope_names
   *   Requested scopes, or NULL to use the revocation test scope.
   * @param bool $clear_session
   *   Whether to clear the browser session after issuing the token.
   *
   * @return array{0: \Drupal\simple_oauth\Entity\Oauth2TokenInterface, 1: string, 2: array}
   *   The persisted token, its credential, and the complete token response.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If an HTTP request cannot be completed.
   */
  private function issueToken(Consumer $client, ?string $client_secret = NULL, string $token_type = 'access_token', ?UserInterface $owner = NULL, ?array $scope_names = NULL, bool $clear_session = FALSE): array {
    $redirect_uri = $this->getAbsoluteUrl('/.well-known/oauth-authorization-server');
    $expected_grants = [
      ['value' => 'authorization_code'],
      ['value' => 'refresh_token'],
    ];
    $expected_redirect = [['value' => $redirect_uri]];
    $expected_scopes = [['scope_id' => $this->revocationScope->id()]];
    if (
      $client->get('grant_types')->getValue() !== $expected_grants
      || $client->get('redirect')->getValue() !== $expected_redirect
      || $client->get('scopes')->getValue() !== $expected_scopes
    ) {
      $client->set('grant_types', ['authorization_code', 'refresh_token']);
      $client->set('redirect', [$redirect_uri]);
      $client->set('scopes', [$this->revocationScope->id()]);
      $client->save();
    }

    $this->ensureLoggedIn($owner ?? $this->rootUser);
    $verifier = str_repeat('m', 64);
    $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
      'query' => [
        'response_type' => 'code',
        'client_id' => $client->getClientId(),
        'redirect_uri' => $redirect_uri,
        'scope' => implode(' ', $scope_names ?? [$this->revocationScope->getName()]),
        'code_challenge' => self::base64urlencode(hash('sha256', $verifier, TRUE)),
        'code_challenge_method' => 'S256',
      ],
    ]);
    if ($this->getSession()->getPage()->hasButton('Allow')) {
      $this->submitForm([], 'Allow');
    }
    parse_str(parse_url($this->getSession()->getCurrentUrl(), PHP_URL_QUERY) ?? '', $query);
    $this->assertArrayHasKey('code', $query);
    $parameters = [
      'grant_type' => 'authorization_code',
      'client_id' => $client->getClientId(),
      'redirect_uri' => $redirect_uri,
      'code' => $query['code'],
      'code_verifier' => $verifier,
    ];
    if ($client_secret !== NULL) {
      $parameters['client_secret'] = $client_secret;
    }
    $response = $this->post(Url::fromRoute('oauth2_token.token'), $parameters);
    $this->assertSame(200, $response->getStatusCode());
    $tokens = Json::decode((string) $response->getBody());
    $this->assertArrayHasKey($token_type, $tokens);
    $resolved = $this->container->get('simple_oauth_server_metadata.token_lookup')
      ->resolveToken($tokens[$token_type]);
    $this->assertIsArray($resolved);
    $token = $resolved['token'];
    $this->assertFalse($token->isRevoked());
    if ($clear_session) {
      $this->clearBrowserSession();
    }
    return [$token, $tokens[$token_type], $tokens];
  }

  /**
   * Obtains tokens for a user from $this->client with PKCE.
   *
   * @param \Drupal\user\UserInterface $user
   *   The user to obtain tokens for.
   * @param string|null $token_verifier
   *   A different code verifier for rejection scenarios.
   * @param bool $allow_failure
   *   Whether to return a failed exchange instead of failing the test.
   *
   * @return array
   *   The token response. With $allow_failure, it also has the HTTP status
   *   in '_status'.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If an HTTP request cannot be completed.
   */
  private function obtainTokensForUser(UserInterface $user, ?string $token_verifier = NULL, bool $allow_failure = FALSE): array {
    $this->getSession()->setRequestHeader('Authorization', '');
    $this->ensureLoggedIn($user);

    $verifier = str_repeat('x', 64);
    $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
      'query' => [
        'response_type' => 'code',
        'code_challenge' => self::base64urlencode(hash('sha256', $verifier, TRUE)),
        'code_challenge_method' => 'S256',
        'client_id' => $this->client->getClientId(),
        'scope' => $this->scope,
        'redirect_uri' => $this->redirectUri,
      ],
    ]);
    // The browser is already at the redirect URI if consent was remembered.
    if ($this->getSession()->getPage()->hasButton('Allow')) {
      $this->submitForm([], 'Allow');
    }
    $current_url = $this->getSession()->getCurrentUrl();
    parse_str(parse_url($current_url, PHP_URL_QUERY) ?? '', $query);
    $this->assertArrayHasKey('code', $query, 'Authorization code not found for ' . $user->getAccountName() . ' at ' . $current_url);

    $response = $this->post($this->url, [
      'grant_type' => 'authorization_code',
      'code_verifier' => $token_verifier ?? $verifier,
      'client_id' => $this->client->getClientId(),
      'client_secret' => $this->clientSecret,
      'code' => $query['code'],
      'redirect_uri' => $this->redirectUri,
    ]);
    if (!$allow_failure) {
      $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    }
    $parsed_response = Json::decode((string) $response->getBody());

    return $allow_failure ? $parsed_response + ['_status' => $response->getStatusCode()] : $parsed_response;
  }

}
