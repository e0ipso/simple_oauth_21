<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_native_apps\Service;

use Drupal\consumers\Entity\Consumer;
use Drupal\simple_oauth\KnownClientsRepositoryInterface;

/**
 * Applies remembered approvals to confidential clients only.
 *
 * Any program can send the client identifier of a public client, and the
 * authorization server matches a loopback redirect URI on every port. A
 * remembered approval would thus give a code to a different program without
 * the consent of the user. RFC 6749 section 10.2 and RFC 8252 section 8.6 say
 * that the server must not process such a request automatically when it
 * cannot authenticate the client.
 *
 * The "Automatic authorization" consumer option does not use this repository
 * and is not changed.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc6749#section-10.2
 * @see https://datatracker.ietf.org/doc/html/rfc8252#section-8.6
 */
final class ConfidentialKnownClientsRepository implements KnownClientsRepositoryInterface {

  /**
   * Constructs a ConfidentialKnownClientsRepository object.
   *
   * @param \Drupal\simple_oauth\KnownClientsRepositoryInterface $decorated
   *   The known clients repository that this service decorates.
   */
  public function __construct(
    private readonly KnownClientsRepositoryInterface $decorated,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isAuthorized(int $uid, Consumer $client, array $scopes): bool {
    return (bool) $client->get('confidential')->value
      && $this->decorated->isAuthorized($uid, $client, $scopes);
  }

  /**
   * {@inheritdoc}
   */
  public function rememberClient(int $uid, string $client_id, array $scopes) {
    $this->decorated->rememberClient($uid, $client_id, $scopes);
  }

}
