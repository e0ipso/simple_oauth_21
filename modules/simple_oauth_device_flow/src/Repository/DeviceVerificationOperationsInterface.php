<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_device_flow\Repository;

use League\OAuth2\Server\Entities\DeviceCodeEntityInterface;

/**
 * Defines the repository operations required by device verification forms.
 *
 * Storage holds only the hash of each device code, so the stored identifier,
 * DeviceCode::id(), is DeviceCode::hashDeviceCode() of the raw device code.
 * Each method states which of the two values it takes.
 */
interface DeviceVerificationOperationsInterface extends UserCodeLookupInterface {

  /**
   * Looks up a request by its raw device code.
   *
   * Implementations look up the hash of the raw device code. They never
   * accept the stored identifier here, because a stored hash must not work as
   * a credential.
   *
   * @param string $deviceCode
   *   The raw device code that the client sent.
   *
   * @return \League\OAuth2\Server\Entities\DeviceCodeEntityInterface|null
   *   The request with its client hydrated, or NULL when unavailable.
   */
  public function getDeviceCodeEntityByDeviceCode(string $deviceCode): ?DeviceCodeEntityInterface;

  /**
   * Records a decision against fresh persistent state under a shared lock.
   *
   * @param string $identifier
   *   The stored device identifier, DeviceCode::id(), not the raw device code.
   * @param string $user_id
   *   The authenticated user's identifier.
   * @param bool $approved
   *   Whether the request was approved.
   *
   * @throws \DomainException
   *   If the code has expired, has a decision, or the user is invalid.
   * @throws \RuntimeException
   *   If storage or locking fails.
   */
  public function decide(string $identifier, string $user_id, bool $approved): void;

  /**
   * Checks whether the persisted request is revoked or unavailable.
   *
   * @param string $codeId
   *   The raw device code that the client sent, not the stored identifier.
   *
   * @return bool
   *   TRUE for revoked, missing or expired codes, or on lookup failure.
   */
  public function isDeviceCodeRevoked(string $codeId): bool;

}
