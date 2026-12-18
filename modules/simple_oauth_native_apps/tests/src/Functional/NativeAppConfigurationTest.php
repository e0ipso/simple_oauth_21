<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_native_apps\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Url;
use Drupal\Tests\simple_oauth\Functional\TokenBearerFunctionalTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the native apps settings form and the RFC 8252 HTTP flows.
 */
#[Group('simple_oauth_native_apps')]
#[RunTestsInSeparateProcesses]
final class NativeAppConfigurationTest extends TokenBearerFunctionalTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'image',
    'options',
    'serialization',
    'simple_oauth_test',
    'simple_oauth_native_apps',
    'text',
    'user',
  ];

  /**
   * Runs all native apps scenarios on one site, in a fixed order.
   */
  public function testNativeAppConfiguration(): void {
    $this->doSettingsFormAccess();
    $this->doMalformedPkceParameters();
    $this->doMissingNativeMethodExchange();
    $this->doRememberedApprovalConsent();
  }

  /**
   * Tests that only an administrator can open the native apps settings form.
   *
   * Needs: a clean install.
   * Leaves: an administrator logged in. Later helpers log in their own users.
   */
  protected function doSettingsFormAccess(): void {
    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21/native-apps');
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->drupalCreateUser(['administer simple_oauth entities']));
    $this->drupalGet('/admin/config/people/simple_oauth/oauth-21/native-apps');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Enforce native app security');
  }

  /**
   * Tests that both native policies reject array PKCE parameters.
   *
   * The authorization and token routes must return an OAuth JSON error that
   * cannot be cached, before grant processing starts.
   *
   * Needs: the client from setUp().
   * Leaves: the client with native_app_override set to "native". The
   * native.enhanced_pkce setting is restored.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If an HTTP request fails.
   */
  protected function doMalformedPkceParameters(): void {
    $this->client->set('native_app_override', 'native')->save();
    $config = $this->config('simple_oauth_native_apps.settings');
    $original_policy = $config->get('native.enhanced_pkce');
    $authorization_url = Url::fromRoute('oauth2_token.authorize');
    $authorization_parameters = [
      'client_id' => $this->client->getClientId(),
      'response_type' => 'code',
      'redirect_uri' => $this->redirectUri,
      'code_challenge' => str_repeat('a', 43),
      'code_challenge_method' => 'S256',
    ];
    $token_parameters = [
      'client_id' => $this->client->getClientId(),
      'grant_type' => 'authorization_code',
      'redirect_uri' => $this->redirectUri,
      'code' => 'unused-malformed-pkce-code',
    ];

    foreach (['enhanced', 'auto-detect'] as $policy) {
      $config->set('native.enhanced_pkce', $policy)->save();
      foreach (['code_challenge', 'code_challenge_method', 'code_verifier'] as $parameter) {
        $message = "Case '$policy: $parameter'";
        if ($parameter === 'code_verifier') {
          $response = $this->post($this->url, [$parameter => ['S256']] + $token_parameters);
        }
        else {
          $response = $this->get($authorization_url, [
            'query' => [$parameter => ['S256']] + $authorization_parameters,
            'allow_redirects' => FALSE,
          ]);
        }

        $this->assertSame(400, $response->getStatusCode(), $message);
        $this->assertStringStartsWith('application/json', $response->getHeaderLine('Content-Type'), $message);
        $error = Json::decode((string) $response->getBody());
        $this->assertSame('invalid_request', $error['error'], $message);
        $this->assertStringContainsString("$parameter parameter must be a string", $error['error_description'], $message);
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'), $message);
        $this->assertSame('no-cache', $response->getHeaderLine('Pragma'), $message);
      }
    }
    $config->set('native.enhanced_pkce', $original_policy)->save();
  }

  /**
   * Tests a full code exchange when the native PKCE method is not configured.
   *
   * A missing or NULL native.enforce value falls back to S256: the
   * authorization route rejects no method and "plain", and the S256 flow
   * issues tokens only for the correct code verifier.
   *
   * Needs: the client from setUp().
   * Leaves: the client set to a public native client without the pkce flag,
   * the code owner logged in. The native.enforce setting is restored.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   If an HTTP request fails.
   */
  protected function doMissingNativeMethodExchange(): void {
    $owner = $this->drupalCreateUser(['grant simple_oauth codes', 'access content']);
    $this->client->set('native_app_override', 'native')
      ->set('pkce', FALSE)->set('confidential', FALSE)->save();
    $this->drupalLogin($owner);
    $config = $this->config('simple_oauth_native_apps.settings');
    $original_method = $config->get('native.enforce');
    $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    foreach (['missing' => TRUE, 'NULL' => FALSE] as $case => $missing) {
      if ($missing) {
        $config->clear('native.enforce')->save();
      }
      else {
        $config->set('native.enforce', NULL)->save();
      }
      $parameters = [
        'client_id' => $this->client->getClientId(),
        'response_type' => 'code',
        'redirect_uri' => $this->redirectUri,
        'scope' => 'test:scope1',
        'code_challenge' => $verifier,
      ];
      foreach ([NULL, 'plain'] as $method) {
        $message = sprintf("Case '%s enforce, %s method'", $case, $method ?? 'no');
        $query = $parameters;
        if ($method !== NULL) {
          $query['code_challenge_method'] = $method;
        }
        $response = $this->get(Url::fromRoute('oauth2_token.authorize'), ['query' => $query]);
        $this->assertSame(400, $response->getStatusCode(), $message);
        $error = Json::decode((string) $response->getBody());
        $this->assertSame('invalid_request', $error['error'], $message);
        $this->assertStringContainsString('S256', $error['error_description'], $message);
      }

      $message = "Case '$case enforce, S256 method'";
      $parameters['code_challenge'] = self::base64urlencode(hash('sha256', $verifier, TRUE));
      $parameters['code_challenge_method'] = 'S256';
      $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), ['query' => $parameters]);
      if ($this->getSession()->getPage()->hasButton('Allow')) {
        $this->submitForm([], 'Allow');
      }
      parse_str(parse_url($this->getSession()->getCurrentUrl(), PHP_URL_QUERY) ?? '', $query);
      $this->assertArrayHasKey('code', $query, $message);

      $exchange = [
        'grant_type' => 'authorization_code',
        'client_id' => $this->client->getClientId(),
        'redirect_uri' => $this->redirectUri,
        'code' => $query['code'],
      ];
      $wrong_verifier = self::base64urlencode(random_bytes(48));
      $response = $this->post($this->url, $exchange + ['code_verifier' => $wrong_verifier]);
      $this->assertSame(400, $response->getStatusCode(), $message);
      $this->assertSame('invalid_grant', Json::decode((string) $response->getBody())['error'], $message);
      $this->assertValidTokenResponse($this->post($this->url, $exchange + ['code_verifier' => $verifier]), TRUE);
    }
    $config->set('native.enforce', $original_method)->save();
  }

  /**
   * Tests that only confidential clients skip the consent form.
   *
   * A public client gets the consent form for each request, also after the
   * user allowed the same scopes before (RFC 8252 section 8.6).
   *
   * Needs: the client from setUp(). Earlier changes to the client do not
   * matter: this helper sets the fields it uses.
   * Leaves: a confidential native client with remember_approval set, and a
   * new user logged in. Nothing that later helpers use.
   */
  protected function doRememberedApprovalConsent(): void {
    $this->drupalLogin($this->drupalCreateUser(['grant simple_oauth codes']));
    $this->client->set('native_app_override', 'native')
      ->set('remember_approval', TRUE)->set('confidential', FALSE)->save();
    $this->assertTrue($this->authorizeWithConsentCheck(), 'A public client gets the consent form.');
    $this->assertTrue($this->authorizeWithConsentCheck(), 'A public client gets the consent form again.');

    $this->client->set('confidential', TRUE)->save();
    $this->assertFalse($this->authorizeWithConsentCheck(), 'A confidential client uses the remembered approval.');
  }

  /**
   * Requests an authorization code, and allows the request if a form shows.
   *
   * @return bool
   *   TRUE if the consent form showed, FALSE otherwise.
   */
  private function authorizeWithConsentCheck(): bool {
    $verifier = self::base64urlencode(random_bytes(32));
    $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
      'query' => [
        'client_id' => $this->client->getClientId(),
        'response_type' => 'code',
        'redirect_uri' => $this->redirectUri,
        'scope' => 'test:scope1',
        'code_challenge' => self::base64urlencode(hash('sha256', $verifier, TRUE)),
        'code_challenge_method' => 'S256',
      ],
    ]);
    $consent = $this->getSession()->getPage()->hasButton('Allow');
    if ($consent) {
      $this->submitForm([], 'Allow');
    }
    parse_str(parse_url($this->getSession()->getCurrentUrl(), PHP_URL_QUERY) ?? '', $query);
    $this->assertArrayHasKey('code', $query);
    return $consent;
  }

}
