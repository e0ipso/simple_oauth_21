<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata\Normalizer;

use Drupal\simple_oauth\Normalizer\UserClaimsNormalizer;
use Drupal\simple_oauth_server_metadata\Service\OpenIdClaimsAllowlistInterface;

/**
 * User claims normalizer that reads the claim names from the allowlist.
 *
 * The upstream normalizer removes every claim that is not in its claim list
 * after hook_simple_oauth_oidc_claims_alter() runs. That list comes from a
 * container parameter, so configured claims never reach UserInfo or the ID
 * token. Replacing the list before each call lets them through.
 *
 * @internal
 */
final class AllowlistedUserClaimsNormalizer extends UserClaimsNormalizer {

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
   * {@inheritdoc}
   */
  public function normalize(mixed $user_entity, ?string $format = NULL, array $context = []): array|string|int|float|bool|\ArrayObject|null {
    if ($this->claimsAllowlist !== NULL) {
      $this->claims = $this->claimsAllowlist->getClaims();
    }
    return parent::normalize($user_entity, $format, $context);
  }

}
