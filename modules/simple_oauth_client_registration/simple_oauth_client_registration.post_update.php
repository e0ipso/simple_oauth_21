<?php

/**
 * @file
 * Post update functions for Simple OAuth Client Registration.
 *
 * An entity save of a consumer deletes its access tokens. These updates write
 * the consumer tables directly, so the clients keep their tokens.
 */

declare(strict_types=1);

use Drupal\consumers\Entity\ConsumerInterface;
use Drupal\Core\Entity\Sql\SqlEntityStorageInterface;
use Drupal\Core\Utility\UpdateException;
use Drupal\simple_oauth_client_registration\Dto\ClientRegistration;
use Drupal\simple_oauth_client_registration\RegistrationType;

/**
 * Removes the grant types that registration does not accept.
 *
 * Each self-registered client keeps only the grant types of the
 * allowed_grant_types setting. A client without such a grant type keeps its
 * grant types and is disabled, so that an administrator can review it.
 */
function simple_oauth_client_registration_post_update_restrict_self_registered_grant_types(array &$sandbox): ?string {
  $storage = _simple_oauth_client_registration_consumer_storage();
  $allowed = ClientRegistration::allowedGrantTypes(
    \Drupal::config('simple_oauth_client_registration.settings')->get('allowed_grant_types'),
  );
  $sandbox += ['restricted' => 0, 'disabled' => 0];
  $consumers = _simple_oauth_client_registration_next_self_registered($storage, $sandbox);
  $grant_types = array_map(
    static fn (ConsumerInterface $consumer): array => array_column($consumer->get('grant_types')->getValue(), 'value'),
    $consumers,
  );
  $restricted = array_keys(array_filter(
    $grant_types,
    static fn (array $values): bool => array_intersect($values, $allowed) !== [] && array_diff($values, $allowed) !== [],
  ));
  $disabled = array_filter(
    $consumers,
    static fn (ConsumerInterface $consumer, int|string $id): bool => array_intersect($grant_types[$id], $allowed) === [] && $consumer->isPublished(),
    ARRAY_FILTER_USE_BOTH,
  );

  if ($restricted !== []) {
    $mapping = $storage->getTableMapping();
    // One statement needs no transaction. The field list renumbers the
    // remaining deltas when it loads them.
    \Drupal::database()->delete($mapping->getFieldTableName('grant_types'))
      ->condition('entity_id', $restricted, 'IN')
      ->condition($mapping->getColumnNames('grant_types')['value'], $allowed, 'NOT IN')
      ->execute();
  }
  _simple_oauth_client_registration_write_boolean($storage, 'status', FALSE, array_keys($disabled));
  foreach ($disabled as $id => $consumer) {
    \Drupal::logger('simple_oauth_client_registration')->warning('Disabled client @client_id, because registration accepts none of its grant types (@grant_types). Review the client before you enable it again.', [
      '@client_id' => $consumer->getClientId(),
      '@grant_types' => implode(', ', $grant_types[$id]),
    ]);
  }
  $storage->resetCache(array_keys($consumers));
  $sandbox['restricted'] += count($restricted);
  $sandbox['disabled'] += count($disabled);

  if ($sandbox['#finished'] < 1) {
    return NULL;
  }
  return (string) t('Self-registered clients with restricted grant types: @restricted. Self-registered clients disabled because registration accepts none of their grant types: @disabled.', [
    '@restricted' => $sandbox['restricted'],
    '@disabled' => $sandbox['disabled'],
  ]);
}

/**
 * Requires PKCE for the public clients that registered themselves.
 *
 * A public client has no secret, so PKCE keeps an intercepted authorization
 * code useless. Registration sets PKCE on each new public client. This update
 * sets it on the public clients that registered before.
 */
function simple_oauth_client_registration_post_update_require_pkce_for_self_registered_public_clients(array &$sandbox): ?string {
  $storage = _simple_oauth_client_registration_consumer_storage();
  $sandbox += ['changed' => 0];
  $batch = _simple_oauth_client_registration_next_self_registered($storage, $sandbox, TRUE);
  $consumers = array_filter(
    $batch,
    static fn (ConsumerInterface $consumer): bool => !(bool) $consumer->get('pkce')->value,
  );

  _simple_oauth_client_registration_write_boolean($storage, 'pkce', TRUE, array_keys($consumers));
  $storage->resetCache(array_keys($batch));
  $sandbox['changed'] += count($consumers);

  if ($sandbox['#finished'] < 1) {
    return NULL;
  }
  return (string) t('Self-registered public clients that now require PKCE: @changed.', [
    '@changed' => $sandbox['changed'],
  ]);
}

/**
 * Gets the consumer storage for a direct write.
 *
 * @return \Drupal\Core\Entity\Sql\SqlEntityStorageInterface
 *   The consumer storage.
 *
 * @throws \Drupal\Core\Utility\UpdateException
 *   When the consumer storage does not use SQL tables.
 */
function _simple_oauth_client_registration_consumer_storage(): SqlEntityStorageInterface {
  $storage = \Drupal::entityTypeManager()->getStorage('consumer');
  if (!$storage instanceof SqlEntityStorageInterface) {
    throw new UpdateException('The consumer storage does not use SQL tables. Restrict the grant types and set PKCE of the self-registered clients manually.');
  }
  return $storage;
}

/**
 * Loads the next batch of self-registered consumers for a post-update.
 *
 * The batch follows the consumer IDs in ascending order, so the sandbox keeps
 * only the last ID and the counts, also on a site with many clients. The
 * caller resets the entity cache of the batch, so memory does not grow.
 *
 * @param \Drupal\Core\Entity\Sql\SqlEntityStorageInterface $storage
 *   The consumer storage.
 * @param array $sandbox
 *   The sandbox of the post-update. This function sets '#finished'.
 * @param bool $public_only
 *   TRUE to load only public clients.
 *
 * @return \Drupal\consumers\Entity\ConsumerInterface[]
 *   The consumers of the batch, keyed by ID.
 */
function _simple_oauth_client_registration_next_self_registered(SqlEntityStorageInterface $storage, array &$sandbox, bool $public_only = FALSE): array {
  $id_key = $storage->getEntityType()->getKey('id');
  $query = $storage->getQuery()->accessCheck(FALSE);
  // RegistrationType::isManual() treats an empty type as self-registered.
  $query->condition($query->orConditionGroup()
    ->condition(RegistrationType::FIELD, RegistrationType::Manual->value, '<>')
    ->notExists(RegistrationType::FIELD));
  if ($public_only) {
    // SQLite stores a boolean as an integer, and FALSE matches no row there.
    $query->condition('confidential', 0);
  }
  $sandbox += ['last_id' => 0, 'processed' => 0];
  $sandbox['total'] ??= (clone $query)->count()->execute();

  $ids = $query
    ->condition($id_key, $sandbox['last_id'], '>')
    ->sort($id_key)
    ->range(0, 50)
    ->execute();
  $sandbox['last_id'] = $ids === [] ? $sandbox['last_id'] : (int) max($ids);
  $sandbox['processed'] += count($ids);
  $sandbox['#finished'] = $ids === [] || $sandbox['processed'] >= $sandbox['total'] ? 1 : $sandbox['processed'] / $sandbox['total'];

  return array_filter(
    $storage->loadMultiple($ids),
    static fn ($consumer): bool => $consumer instanceof ConsumerInterface,
  );
}

/**
 * Sets a boolean field of consumers without an entity save.
 *
 * The caller resets the entity cache of the consumers.
 *
 * @param \Drupal\Core\Entity\Sql\SqlEntityStorageInterface $storage
 *   The consumer storage.
 * @param string $field_name
 *   A single-value boolean field.
 * @param bool $value
 *   The new value.
 * @param array<int|string> $ids
 *   The consumer IDs.
 */
function _simple_oauth_client_registration_write_boolean(SqlEntityStorageInterface $storage, string $field_name, bool $value, array $ids): void {
  if ($ids === []) {
    return;
  }
  $mapping = $storage->getTableMapping();
  \Drupal::database()->update($mapping->getFieldTableName($field_name))
    ->fields([$mapping->getColumnNames($field_name)['value'] => (int) $value])
    ->condition($storage->getEntityType()->getKey('id'), $ids, 'IN')
    ->execute();
}
