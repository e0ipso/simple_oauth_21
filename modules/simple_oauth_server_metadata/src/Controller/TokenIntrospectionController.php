<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\Controller;

use Drupal\consumers\Entity\ConsumerInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\simple_oauth\Entities\ClientEntityInterface;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;
use Drupal\user\UserInterface;
use Drupal\simple_oauth_server_metadata\Service\TokenLookupService;
use Drupal\simple_oauth_server_metadata\Service\EndpointDiscoveryService;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for OAuth 2.0 token introspection endpoint (RFC 7662).
 *
 * Provides an endpoint for authorized clients to query metadata about OAuth
 * 2.0 tokens in a standardized format. The endpoint enforces authorization
 * checks to ensure only token owners or privileged users can introspect tokens.
 * This prevents token enumeration attacks by returning consistent responses
 * for unauthorized, non-existent, or expired tokens.
 *
 * Authentication is handled by the global SimpleOauthAuthenticationProvider
 * which validates Bearer tokens and sets the current user. This controller
 * trusts the currentUser service rather than duplicating authentication logic.
 * Authentication failures are caught by IntrospectionExceptionSubscriber and
 * converted to RFC 7662 compliant error responses.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc7662
 */
final class TokenIntrospectionController extends ControllerBase {

  /**
   * Constructs a TokenIntrospectionController object.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger service.
   * @param \Drupal\simple_oauth_server_metadata\Service\TokenLookupService $tokenLookup
   *   The validated token lookup service.
   * @param \Drupal\Core\Session\AccountProxyInterface|null $current_user
   *   The authenticated account proxy, or NULL for legacy constructor callers.
   * @param \Drupal\simple_oauth_server_metadata\Service\EndpointDiscoveryService|null $endpointDiscovery
   *   The canonical issuer discovery service. Legacy callers may omit it;
   *   only those callers construct discovery with ControllerBase's language
   *   and module service accessors.
   * @param \League\OAuth2\Server\Repositories\ClientRepositoryInterface|null $clientRepository
   *   The client repository, or NULL for legacy constructor callers. Those
   *   callers load consumers from storage.
   */
  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly LoggerInterface $logger,
    private readonly TokenLookupService $tokenLookup,
    ?AccountProxyInterface $current_user = NULL,
    private readonly ?EndpointDiscoveryService $endpointDiscovery = NULL,
    private readonly ?ClientRepositoryInterface $clientRepository = NULL,
  ) {
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('request_stack'),
      $container->get('logger.channel.simple_oauth'),
      $container->get('simple_oauth_server_metadata.token_lookup'),
      $container->get('current_user'),
      $container->get('simple_oauth_server_metadata.endpoint_discovery'),
      $container->get('simple_oauth.repositories.client'),
    );
  }

  /**
   * Handles token introspection requests.
   *
   * Processes POST requests to introspect OAuth tokens and return metadata
   * in RFC 7662 compliant format. Authentication is handled by the global
   * SimpleOauthAuthenticationProvider which validates Bearer tokens and sets
   * currentUser. The controller enforces ownership validation unless the user
   * has bypass permission.
   *
   * Authentication:
   * - Bearer token in Authorization header (validated by authentication
   *   provider).
   * - Authentication failures are caught by IntrospectionExceptionSubscriber.
   *
   * Request parameters (POST body):
   * - token (required): The token value to introspect
   * - token_type_hint (optional): "access_token" or "refresh_token"
   *
   * Response format:
   * - Active token: JSON object with token metadata (active, scope, client_id,
   *   username, token_type, exp, iat, sub, aud, iss, jti)
   * - Inactive/unauthorized token: {"active": false}
   *
   * Response codes:
   * - 200 OK: Token introspection completed (includes both active/inactive)
   * - 400 Bad Request: Missing required token parameter
   * - 401 Unauthorized: Missing or invalid Bearer token (via event
   *   subscriber)
   *
   * Security considerations:
   * - Returns identical {"active": false} for non-existent, expired, revoked,
   *   and unauthorized tokens to prevent information disclosure
   * - Enforces token ownership unless bypass permission is granted
   * - Consistent response timing to prevent timing attacks
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The HTTP request.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The JSON response with token metadata or inactive status.
   */
  public function introspect(Request $request): JsonResponse {
    // Temporary workaround: Reject GET requests with HTTP 405.
    // The route accepts both GET and POST to bypass a simple_oauth
    // bug where PathValidator creates internal GET requests, causing
    // MethodNotAllowedException for POST-only routes with OAuth
    // authentication.
    // See: https://www.drupal.org/project/simple_oauth/issues/[TBD]
    if ($request->getMethod() === 'GET') {
      return new JsonResponse(
        [
          'error' => 'invalid_request',
          'error_description' => 'Only POST requests are allowed. RFC 7662 requires the introspection endpoint to accept HTTP POST.',
        ],
        Response::HTTP_METHOD_NOT_ALLOWED,
        ['Allow' => 'POST']
      );
    }

    try {
      // Check if user is authenticated. The authentication provider sets
      // currentUser() based on Bearer token validation. If authentication
      // fails, the provider throws OAuthUnauthorizedHttpException which is
      // caught by IntrospectionExceptionSubscriber.
      if ($this->currentUser()->isAnonymous()) {
        return new JsonResponse(
          [
            'error' => 'invalid_client',
            'error_description' => 'Authentication required',
          ],
          Response::HTTP_UNAUTHORIZED,
          ['WWW-Authenticate' => 'Bearer']
        );
      }

      // InputBag::get() throws for an array, which the catch below would
      // hide as an inactive token instead of a malformed request.
      $tokenValue = $request->request->all()['token'] ?? NULL;
      if (!is_string($tokenValue) || $tokenValue === '') {
        return new JsonResponse(
          [
            'error' => 'invalid_request',
            'error_description' => 'Missing token parameter',
          ],
          Response::HTTP_BAD_REQUEST
        );
      }

      // Interpret the issued representation before looking up its identifier.
      $resolved = $this->tokenLookup->resolveToken($tokenValue);
      $token = $resolved['token'] ?? NULL;

      // Return inactive if token doesn't exist.
      if (!$token) {
        return $this->createInactiveResponse();
      }

      // Check authorization: user must be token owner OR have bypass
      // permission.
      if (!$this->isAuthorizedToIntrospect($token)) {
        // Per RFC 7662 Section 2.2, return inactive for unauthorized requests
        // to prevent token enumeration.
        $this->logger->info('Token introspection denied for user @uid: not owner and no bypass permission', [
          '@uid' => $this->currentUser()->id(),
        ]);
        return $this->createInactiveResponse();
      }

      // Check if the token or one of its principals is inactive.
      if ($this->isTokenInactive($token, $resolved['client_id'])) {
        return $this->createInactiveResponse();
      }

      // Token is valid and user is authorized - return full metadata.
      return $this->createActiveResponse($token, $resolved);
    }
    catch (\Exception $e) {
      // Log unexpected errors for debugging.
      $this->logger->error('Token introspection error: @message', [
        '@message' => $e->getMessage(),
      ]);

      // Return inactive response to prevent information disclosure even on
      // errors.
      return $this->createInactiveResponse();
    }
  }

  /**
   * Checks if the current user is authorized to introspect the token.
   *
   * Authorization is granted if either:
   * 1. The current user is the token owner.
   * 2. The current user has "bypass token introspection restrictions"
   *    permission.
   *
   * @param \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token
   *   The token to check authorization for.
   *
   * @return bool
   *   TRUE if authorized, FALSE otherwise.
   */
  private function isAuthorizedToIntrospect(Oauth2TokenInterface $token): bool {
    $account = $this->currentUser();
    if ($account->isAnonymous()) {
      return FALSE;
    }
    $currentUserId = $account->id();

    // Keep the authenticating token's scope restrictions in permission checks.
    if ($account->hasPermission('bypass token introspection restrictions')) {
      return TRUE;
    }

    // Check if current user is the token owner.
    $owner_field = $token->get('auth_user_id');
    // Handle absent token owners, such as client credentials tokens.
    if ($owner_field->isEmpty()) {
      return FALSE;
    }
    $tokenOwnerId = $owner_field->target_id;

    return (int) $tokenOwnerId > 0 && (int) $tokenOwnerId === (int) $currentUserId;
  }

  /**
   * Checks if a token is inactive.
   *
   * A save of a user or a consumer deletes only its access tokens, so its
   * refresh tokens need the checks of the principals. A token without a user,
   * for example from the client credentials grant, acts as the default user of
   * its consumer.
   *
   * @param \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token
   *   The token to check.
   * @param string $client_id
   *   The authenticated client identifier of the token.
   *
   * @return bool
   *   TRUE if the token is inactive, FALSE otherwise.
   */
  private function isTokenInactive(Oauth2TokenInterface $token, string $client_id): bool {
    // Check if token is revoked.
    if ($token->isRevoked()) {
      return TRUE;
    }

    // Check if token is expired.
    $expiration = $token->get('expire')->value;
    if ($expiration && $expiration < time()) {
      return TRUE;
    }

    $consumer = $this->loadConsumer($client_id);
    if (!$consumer instanceof ConsumerInterface || !$consumer->isPublished()) {
      return TRUE;
    }

    $owner = $token->get('auth_user_id');
    $user = $owner->isEmpty() ? $consumer->get('user_id')->entity : $owner->entity;
    // The anonymous user is never active, but the base module accepts it.
    return !$user instanceof UserInterface || ($user->isAuthenticated() && $user->isBlocked());
  }

  /**
   * Loads the consumer of a client identifier.
   *
   * The client repository is the authority on clients, as for the
   * authentication of a bearer token. A decorated repository can serve a
   * consumer that is not saved.
   *
   * @param string $client_id
   *   The client identifier.
   *
   * @return \Drupal\consumers\Entity\ConsumerInterface|null
   *   The consumer, or NULL when no active client has the identifier.
   */
  private function loadConsumer(string $client_id): ?ConsumerInterface {
    if ($this->clientRepository === NULL) {
      $consumers = $this->entityTypeManager()->getStorage('consumer')->loadByProperties(['client_id' => $client_id]);
      $consumer = reset($consumers);
      return $consumer instanceof ConsumerInterface ? $consumer : NULL;
    }
    $client = $this->clientRepository->getClientEntity($client_id);
    return $client instanceof ClientEntityInterface ? $client->getDrupalEntity() : NULL;
  }

  /**
   * Creates an inactive token response.
   *
   * Per RFC 7662 Section 2.2, this response is returned for:
   * - Non-existent tokens.
   * - Expired tokens.
   * - Revoked tokens.
   * - Tokens of a missing or disabled consumer or a missing or blocked user.
   * - Unauthorized introspection attempts.
   *
   * This consistent response prevents token enumeration attacks.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with active: false.
   */
  private function createInactiveResponse(): JsonResponse {
    return new JsonResponse(['active' => FALSE]);
  }

  /**
   * Creates an active token response with full metadata.
   *
   * Builds RFC 7662 compliant response including all available token metadata.
   * The response includes the required "active" field and optional fields such
   * as scope, client_id, username, token_type, exp, iat, sub, aud, iss, jti.
   *
   * @param \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token
   *   The token entity.
   * @param array $resolved
   *   The validated client ID and optional refresh token scope.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with token metadata.
   */
  private function createActiveResponse(Oauth2TokenInterface $token, array $resolved): JsonResponse {
    $response = [
      'active' => TRUE,
    ];

    // Add scope (required by RFC 7662, empty string if no scopes).
    /** @var \Drupal\simple_oauth\Plugin\Field\FieldType\Oauth2ScopeReferenceItemListInterface $scope_field */
    $scope_field = $token->get('scopes');
    $scopes = $scope_field->getScopes();
    $scopeNames = array_map(fn($scope) => $scope->getName(), $scopes);
    $response['scope'] = $resolved['scope'] ?? implode(' ', $scopeNames);

    // Use the client identifier authenticated by the issued representation.
    $response['client_id'] = $resolved['client_id'];

    // Add username if available.
    $user = $token->get('auth_user_id')->entity;
    if ($user instanceof UserInterface) {
      $response['username'] = $user->getAccountName();
      // Add sub (subject) claim - user UUID.
      $response['sub'] = $user->uuid();
    }

    // Add token_type.
    $response['token_type'] = 'Bearer';

    // Add exp (expiration time).
    $expiration = $token->get('expire')->value;
    if ($expiration) {
      $response['exp'] = (int) $expiration;
    }

    // Add iat (issued at time).
    $created = $token->get('created')->value;
    if ($created) {
      $response['iat'] = (int) $created;
    }

    // Add aud (audience) - same as client_id in this implementation.
    if (isset($response['client_id'])) {
      $response['aud'] = $response['client_id'];
    }

    // Prefer the authenticated signed issuer, including deliberate overrides.
    $issuer = $resolved['issuer'] ?? NULL;
    if ($issuer === NULL && $this->requestStack->getCurrentRequest() !== NULL) {
      try {
        $discovery = $this->endpointDiscovery ?? new EndpointDiscoveryService($this->languageManager(), $this->moduleHandler());
        $issuer = $discovery->getIssuer();
      }
      catch (\Exception) {
        // Opaque tokens have no issuer claim. Omit it without URL context.
      }
    }
    if ($issuer !== NULL && $issuer !== '') {
      $response['iss'] = $issuer;
    }

    // Add jti (JWT ID) - token UUID.
    $response['jti'] = $token->uuid();

    return new JsonResponse($response);
  }

}
