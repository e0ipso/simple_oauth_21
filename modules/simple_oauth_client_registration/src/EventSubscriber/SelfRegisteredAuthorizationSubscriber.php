<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_client_registration\EventSubscriber;

use Drupal\simple_oauth\Entities\ClientEntity;
use Drupal\simple_oauth_client_registration\RegistrationType;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sends no authorization error redirect to a self-registered client.
 *
 * Each visitor can register a redirect URI, also a loopback address or a
 * custom scheme. An error at the authorization endpoint thus shows a page of
 * the site, so that a link to the site is not an open redirect. A user who
 * denies the request on the consent form still goes back to the client with
 * access_denied, as RFC 6749 requires.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9700#section-4.11
 *
 * @internal
 */
final class SelfRegisteredAuthorizationSubscriber implements EventSubscriberInterface {

  /**
   * The request attribute that the consent form sets when the user denies.
   */
  public const DENIED_ATTRIBUTE = '_simple_oauth_client_registration_denied';

  /**
   * Constructs a SelfRegisteredAuthorizationSubscriber object.
   *
   * @param \League\OAuth2\Server\Repositories\ClientRepositoryInterface $clientRepository
   *   The OAuth client repository. It finds enabled consumers only.
   */
  public function __construct(
    private readonly ClientRepositoryInterface $clientRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Core PsrResponseSubscriber converts the PSR-7 response at priority 0.
    return [KernelEvents::VIEW => ['onView', 10]];
  }

  /**
   * Replaces an error redirect to a self-registered client with a page.
   *
   * @param \Symfony\Component\HttpKernel\Event\ViewEvent $event
   *   The view event.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
   *   When the controller redirects an error to a self-registered client.
   */
  public function onView(ViewEvent $event): void {
    $result = $event->getControllerResult();
    $request = $event->getRequest();
    if (!$result instanceof ResponseInterface || $request->attributes->get('_route') !== 'oauth2_token.authorize') {
      return;
    }
    // League appends its parameters after a "?", a "&" or a "#", also when
    // the registered URI has its own parameters.
    preg_match_all('/[?&#]error=([^&#]*)/', $result->getHeaderLine('Location'), $matches);
    $denied = $request->attributes->get(self::DENIED_ATTRIBUTE) === TRUE && array_diff($matches[1], ['access_denied']) === [];
    if ($matches[1] === [] || $denied) {
      return;
    }
    $client_id = $request->query->all()['client_id'] ?? NULL;
    $client = is_string($client_id) && $client_id !== '' ? $this->clientRepository->getClientEntity($client_id) : NULL;
    if ($client instanceof ClientEntity && !RegistrationType::isManual($client->getDrupalEntity())) {
      throw new BadRequestHttpException('The authorization request is not valid.');
    }
  }

}
