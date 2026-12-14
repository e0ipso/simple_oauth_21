<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\Service;

use Defuse\Crypto\Core;
use Defuse\Crypto\Crypto;
use Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException;
use Drupal\consumers\Entity\ConsumerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Site\Settings;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;
use Drupal\simple_oauth\Server\ResourceServerFactoryInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Resolves authenticated issued tokens to their stored token entities.
 *
 * Access tokens use the upstream resource server's signature, lifetime and
 * revocation validation. Refresh tokens use the same authenticated decryption
 * and salt derivation as the upstream authorization server. Raw identifiers
 * are never accepted as token representations.
 */
final class TokenLookupService {

  /**
   * Constructs a token lookup service.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\simple_oauth\Server\ResourceServerFactoryInterface $resourceServerFactory
   *   The upstream resource server factory.
   * @param \Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface $httpMessageFactory
   *   The PSR-7 request factory.
   * @param \Drupal\Core\Site\Settings $settings
   *   The site settings containing the upstream encryption salt.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ResourceServerFactoryInterface $resourceServerFactory,
    private readonly HttpMessageFactoryInterface $httpMessageFactory,
    private readonly Settings $settings,
  ) {}

  /**
   * Resolves a verified access JWT or decrypted refresh token.
   *
   * Refresh token records do not necessarily contain a client or scopes. Those
   * values come from the authenticated encrypted payload in that case.
   *
   * @param string $token_value
   *   The token representation issued to the client.
   *
   * @return array{token: \Drupal\simple_oauth\Entity\Oauth2TokenInterface, client_id: string, scope: ?string, issuer: ?string, grant_access_token_id: ?string}|null
   *   The token and authenticated metadata, or NULL for an invalid token. For
   *   a refresh token, grant_access_token_id is the identifier of the access
   *   token that was issued with it, from the encrypted payload.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Defuse\Crypto\Exception\EnvironmentIsBrokenException
   */
  public function resolveToken(string $token_value): ?array {
    $scope = NULL;
    $issuer = NULL;
    $grant_access_token_id = NULL;
    if (substr_count($token_value, '.') === 2) {
      // The resource server trims the header value, but the parser below reads
      // the exact value. A value with surrounding white space is not a token
      // that was issued, so it counts as an unknown token.
      if ($token_value !== trim($token_value)) {
        return NULL;
      }
      $request = Request::create('/');
      $request->headers->set('Authorization', 'Bearer ' . $token_value);
      try {
        $validated = $this->resourceServerFactory->get()->validateAuthenticatedRequest(
          $this->httpMessageFactory->createRequest($request)
        );
      }
      catch (OAuthServerException) {
        return NULL;
      }
      // The resource server authenticates these exact bytes before claims are
      // read. Its returned attributes do not include the signed issuer.
      $jwt = (new Parser(new JoseEncoder()))->parse($token_value);
      if ($jwt instanceof UnencryptedToken) {
        $claim = $jwt->claims()->get('iss');
        $issuer = is_string($claim) && $claim !== '' ? $claim : NULL;
      }
      $identifier = $validated->getAttribute('oauth_access_token_id');
      $client_id = $validated->getAttribute('oauth_client_id');
      $bundle = 'access_token';
    }
    else {
      try {
        $payload = json_decode(Crypto::decryptWithPassword(
          $token_value,
          Core::ourSubstr($this->settings::getHashSalt(), 0, 32)
        ), TRUE, 512, JSON_THROW_ON_ERROR);
      }
      catch (WrongKeyOrModifiedCiphertextException | \JsonException) {
        return NULL;
      }
      if (!is_array($payload)
        || !isset($payload['expire_time'], $payload['scopes'])
        || !is_int($payload['expire_time'])
        || $payload['expire_time'] <= time()
        || !is_array($payload['scopes'])
      ) {
        return NULL;
      }
      foreach ($payload['scopes'] as $name) {
        if (!is_string($name)) {
          return NULL;
        }
      }
      $identifier = $payload['refresh_token_id'] ?? NULL;
      $client_id = $payload['client_id'] ?? NULL;
      $scope = implode(' ', $payload['scopes']);
      if (is_string($payload['access_token_id'] ?? NULL) && $payload['access_token_id'] !== '') {
        $grant_access_token_id = $payload['access_token_id'];
      }
      $bundle = 'refresh_token';
    }

    if (!is_string($identifier) || $identifier === ''
      || !is_string($client_id) || $client_id === ''
    ) {
      return NULL;
    }

    $tokens = $this->entityTypeManager->getStorage('oauth2_token')->loadByProperties([
      'value' => $identifier,
      'bundle' => $bundle,
    ]);
    $token = reset($tokens);
    if (!$token instanceof Oauth2TokenInterface || $token->isRevoked()
      || (int) $token->get('expire')->value <= time()
    ) {
      return NULL;
    }

    if (!$this->isBoundToClient($token, $client_id, $bundle)) {
      return NULL;
    }

    return [
      'token' => $token,
      'client_id' => $client_id,
      'scope' => $scope,
      'issuer' => $issuer,
      'grant_access_token_id' => $grant_access_token_id,
    ];
  }

  /**
   * Checks that a stored token belongs to the authenticated client.
   *
   * Upstream stores the client identifier on each token, and a consumer
   * reference only for a saved consumer. A decorated client repository can
   * serve consumers that are not saved, so their tokens have no reference.
   *
   * @param \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token
   *   The stored token.
   * @param string $client_id
   *   The client identifier from the authenticated token representation.
   * @param string $bundle
   *   The token bundle: access_token or refresh_token.
   *
   * @return bool
   *   TRUE if no stored value contradicts the client identifier and an access
   *   token is bound to a client, FALSE otherwise.
   */
  private function isBoundToClient(Oauth2TokenInterface $token, string $client_id, string $bundle): bool {
    $reference = $token->get('client');
    $client = $reference->first()?->get('entity')->getValue();
    if ($client !== NULL && (!$client instanceof ConsumerInterface || $client->getClientId() !== $client_id)) {
      return FALSE;
    }

    $stored_client_id = (string) $token->get('client_id')->value;
    if ($stored_client_id !== '' && $stored_client_id !== $client_id) {
      return FALSE;
    }

    // An access token must reference a consumer that loads, or have no
    // reference and a stored client identifier. A reference to a deleted
    // consumer is rejected.
    if ($bundle === 'access_token' && $client === NULL) {
      return $reference->isEmpty() && $stored_client_id !== '';
    }

    return TRUE;
  }

}
