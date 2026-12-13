<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\OpenIdConnect;

use Drupal\simple_oauth_server_metadata\Service\OpenIdClaimsAllowlistInterface;
use OpenIDConnectServer\Entities\ClaimSetEntity;

/**
 * Claim set that reads the openid claim names from the allowlist service.
 *
 * The upstream claim set gets its claim names once, from a container
 * parameter. ClaimExtractor calls getClaims() for each ID token, so reading
 * the allowlist here lets configured claims reach the ID token without a
 * container rebuild.
 *
 * @internal
 */
final class AllowlistedClaimSetEntity extends ClaimSetEntity {

  /**
   * The claims allowlist, set by the service container.
   *
   * @var \Drupal\simple_oauth_server_metadata\Service\OpenIdClaimsAllowlistInterface|null
   */
  private ?OpenIdClaimsAllowlistInterface $claimsAllowlist = NULL;

  /**
   * Sets the claims allowlist.
   *
   * Setter injection keeps this class independent of the upstream
   * constructor signature.
   *
   * @param \Drupal\simple_oauth_server_metadata\Service\OpenIdClaimsAllowlistInterface $claims_allowlist
   *   The claims allowlist.
   */
  public function setClaimsAllowlist(OpenIdClaimsAllowlistInterface $claims_allowlist): void {
    $this->claimsAllowlist = $claims_allowlist;
  }

  /**
   * Gets the claim names of this claim set.
   *
   * @return string[]
   *   The allowlist for the openid scope, else the claim names given to the
   *   constructor.
   */
  public function getClaims(): array {
    if ($this->claimsAllowlist !== NULL && $this->getScope() === 'openid') {
      return $this->claimsAllowlist->getClaims();
    }
    return parent::getClaims();
  }

}
