<?php

/**
 * @file
 * Post update functions for Simple OAuth Device Flow.
 */

declare(strict_types=1);

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Utility\UpdateException;
use Drupal\simple_oauth_device_flow\Entity\DeviceCode;

/**
 * Hash the device codes that earlier versions stored in clear text.
 *
 * Earlier versions used the raw device code as the entity ID, so a party that
 * read the database or a backup could redeem pending codes. This update
 * replaces each raw ID in the base table and in the scope field table with
 * DeviceCode::hashDeviceCode() of that ID. The token endpoint hashes the code
 * that the client sends, so pending device authorizations keep working.
 *
 * It is safe to run again: rows that are already hashed are skipped. A hashed
 * row is detected by its shape, 64 lowercase hexadecimal characters. This
 * assumes that no device code generator yields 64 lowercase hexadecimal
 * characters (the module generator yields 43 base64url characters and League
 * yields 80 hexadecimal characters).
 */
function simple_oauth_device_flow_post_update_hash_device_codes(array &$sandbox = []): ?TranslatableMarkup {
  $connection = \Drupal::database();
  if (!isset($sandbox['last'])) {
    $sandbox['last'] = '';
    $sandbox['seen'] = 0;
    $sandbox['hashed'] = 0;
    $sandbox['total'] = (int) $connection->select('oauth2_device_code', 'd')
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  // REGEXP is not portable across database drivers, so the hashed rows are
  // filtered in PHP over an ordered cursor.
  $ids = $connection->select('oauth2_device_code', 'd')
    ->fields('d', ['device_code'])
    ->condition('d.device_code', $sandbox['last'], '>')
    ->orderBy('d.device_code')
    ->range(0, 100)
    ->execute()
    ->fetchCol();
  if ($ids === []) {
    $sandbox['#finished'] = 1;
    return \Drupal::translation()->formatPlural(
      $sandbox['hashed'],
      'Hashed 1 stored device code.',
      'Hashed @count stored device codes.',
    );
  }

  // Hashes written by this chunk can sort after the cursor. They are skipped
  // when a later chunk selects them, so the update ends only on an empty
  // chunk.
  $sandbox['last'] = $ids[array_key_last($ids)];
  $sandbox['seen'] += count($ids);
  $raw_ids = array_values(array_filter(
    $ids,
    static fn(string $id): bool => preg_match('/^[0-9a-f]{64}$/', $id) !== 1,
  ));

  $transaction = $connection->startTransaction();
  try {
    array_walk($raw_ids, static function (string $raw_id) use ($connection): void {
      $hash = DeviceCode::hashDeviceCode($raw_id);
      $connection->update('oauth2_device_code')
        ->fields(['device_code' => $hash])
        ->condition('device_code', $raw_id)
        ->execute();
      // The entity type is not revisionable, so the revision ID column also
      // holds the entity ID.
      $connection->update('oauth2_device_code__scopes')
        ->fields(['entity_id' => $hash, 'revision_id' => $hash])
        ->condition('entity_id', $raw_id)
        ->execute();
    });
  }
  catch (\Throwable $exception) {
    $transaction->rollBack();
    // Database exception messages include the query arguments, which are raw
    // device codes, so the cause is not chained and only its class is given.
    throw new UpdateException(sprintf(
      'Hashing stored device codes failed with %s. No device code in this chunk was changed.',
      $exception::class,
    ));
  }
  // Commit before the cache is cleared, so no reader caches a raw row again.
  unset($transaction);

  // The memory and persistent entity caches are keyed by the raw codes.
  if ($raw_ids !== []) {
    \Drupal::entityTypeManager()->getStorage('oauth2_device_code')->resetCache($raw_ids);
  }
  $sandbox['hashed'] += count($raw_ids);
  // The total excludes hashes that this update writes after the cursor, so
  // the fraction stays below 1 until the empty chunk.
  $sandbox['#finished'] = min($sandbox['seen'] / ($sandbox['total'] + 1), 0.99);
  return NULL;
}
