<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_client_registration;

use Drupal\consumers\Entity\ConsumerInterface;

/**
 * The way that a consumer was registered.
 *
 * The registration endpoint accepts requests from each visitor. The site
 * administrators did not review a consumer that it creates.
 */
enum RegistrationType: string {

  /**
   * The consumer field that stores the registration type.
   */
  public const FIELD = 'registration_type';

  // The site created the consumer, for example in the administration form.
  case Manual = 'manual';

  // The client registered itself through the RFC 7591 endpoint.
  case Dynamic = 'dynamic';

  /**
   * Checks if the site created a consumer.
   *
   * A value that is empty or unknown counts as not manual, so that the
   * consumer is treated as a client that registered itself. The field has no
   * stored value until the update that installs it runs, so each consumer is
   * treated that way from the code deployment until that update.
   *
   * @param \Drupal\consumers\Entity\ConsumerInterface $consumer
   *   The consumer.
   *
   * @return bool
   *   TRUE when the registration type of the consumer is manual.
   */
  public static function isManual(ConsumerInterface $consumer): bool {
    if (!$consumer->hasField(self::FIELD)) {
      return TRUE;
    }
    return self::tryFrom((string) $consumer->get(self::FIELD)->value) === self::Manual;
  }

  /**
   * Gets the stored values of all registration types.
   *
   * @return string[]
   *   The values.
   */
  public static function values(): array {
    return array_column(self::cases(), 'value');
  }

}
