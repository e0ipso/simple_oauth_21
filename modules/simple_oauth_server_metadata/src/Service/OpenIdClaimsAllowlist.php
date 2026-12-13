<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Lcobucci\JWT\Token\RegisteredClaims;

/**
 * Merges the upstream claim list with the configured additional claims.
 *
 * The configuration is read on each call, not at container compile time, so
 * config overrides apply and a settings change takes effect without a
 * container rebuild.
 *
 * @internal
 */
final class OpenIdClaimsAllowlist implements OpenIdClaimsAllowlistInterface {

  /**
   * Constructs an OpenIdClaimsAllowlist object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory.
   * @param string[] $upstreamClaims
   *   The claim names from the simple_oauth.openid.claims parameter.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly array $upstreamClaims,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getClaims(): array {
    $configured = $this->configFactory
      ->get('simple_oauth_server_metadata.settings')
      ->get('additional_claims_supported');
    $claims = $this->upstreamClaims;
    if (!is_array($configured)) {
      return array_values(array_unique($claims));
    }
    // A plain loop is used because array_filter() without a callback drops
    // the valid claim name '0'.
    foreach ($configured as $name) {
      if ($this->isAddableClaimName($name)) {
        $claims[] = $name;
      }
    }
    return array_values(array_unique($claims));
  }

  /**
   * Checks if a configured value can be added to the allowlist.
   *
   * JWT registered claim names are refused because the ID token response uses
   * a claim 'iss' as the token issuer, and the upstream list already holds the
   * registered names that it needs, such as 'sub'.
   *
   * @param mixed $name
   *   The configured value.
   *
   * @return bool
   *   TRUE if the value is a non-empty string that is not a JWT registered
   *   claim name.
   */
  private function isAddableClaimName(mixed $name): bool {
    return is_string($name)
      && $name !== ''
      && !in_array($name, RegisteredClaims::ALL, TRUE);
  }

}
