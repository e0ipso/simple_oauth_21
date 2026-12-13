<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\Service;

/**
 * Gives the claim names that UserInfo and the ID token can return.
 *
 * @internal
 */
interface OpenIdClaimsAllowlistInterface {

  /**
   * Gets the allowed OpenID Connect claim names.
   *
   * @return string[]
   *   The upstream claim names, then the configured additional claim names
   *   that are not JWT registered claim names, without duplicates.
   */
  public function getClaims(): array;

}
