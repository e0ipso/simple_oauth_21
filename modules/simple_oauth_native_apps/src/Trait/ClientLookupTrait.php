<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_native_apps\Trait;

use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Utility\Error;
use Drupal\simple_oauth\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Gets OAuth clients from the client repository before the OAuth controllers.
 *
 * The client repository can serve consumers that are not saved. A decorated
 * repository can also throw. The OAuth controllers turn an OAuth exception
 * into an OAuth error response, but a request subscriber runs before them.
 */
trait ClientLookupTrait {

  /**
   * Gets the consumer that the client repository serves for a client ID.
   *
   * @param \League\OAuth2\Server\Repositories\ClientRepositoryInterface $client_repository
   *   The OAuth client repository.
   * @param string $client_id
   *   The client ID.
   * @param \Psr\Log\LoggerInterface|null $logger
   *   The logger for an exception that is not an OAuth exception.
   *
   * @return \Drupal\consumers\Entity\Consumer|null
   *   The consumer, or NULL when the repository serves no client for the ID.
   *
   * @throws \League\OAuth2\Server\Exception\OAuthServerException
   *   The repository threw an OAuth exception, or another exception that is
   *   changed to an OAuth server error.
   */
  protected function lookupClient(ClientRepositoryInterface $client_repository, string $client_id, ?LoggerInterface $logger): ?Consumer {
    try {
      $client_entity = $client_repository->getClientEntity($client_id);
    }
    catch (OAuthServerException $exception) {
      throw $exception;
    }
    catch (\Exception $exception) {
      if ($logger !== NULL) {
        Error::logException($logger, $exception);
      }
      // The hint becomes part of the response, so it must not contain the
      // message of the original exception.
      throw OAuthServerException::serverError('The client could not be loaded.', $exception);
    }
    return $client_entity instanceof ClientEntityInterface ? $client_entity->getDrupalEntity() : NULL;
  }

  /**
   * Builds the OAuth error response for an OAuth exception.
   *
   * The response is never a redirect: the redirect URI is not validated yet.
   *
   * @param \League\OAuth2\Server\Exception\OAuthServerException $exception
   *   The OAuth exception.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The JSON error response.
   */
  protected function oauthErrorResponse(OAuthServerException $exception): JsonResponse {
    return new JsonResponse(
      $exception->getPayload(),
      $exception->getHttpStatusCode(),
      ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'] + $exception->getHttpHeaders(),
    );
  }

}
