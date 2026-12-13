<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_server_metadata;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceModifierInterface;
use Drupal\simple_oauth_server_metadata\Normalizer\AllowlistedUserClaimsNormalizer;
use Drupal\simple_oauth_server_metadata\OpenIdConnect\AllowlistedClaimSetEntity;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Routes the upstream OpenID Connect claim filters through the allowlist.
 *
 * Only the service definitions change here. Configuration is read later, at
 * call time, by the allowlist service, so config overrides apply and the
 * simple_oauth.openid.claims parameter stays unchanged.
 *
 * @internal
 */
final class SimpleOauthServerMetadataServiceProvider implements ServiceModifierInterface {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    $classes = [
      'OpenIDConnectServer\Entities\ClaimSetEntity' => AllowlistedClaimSetEntity::class,
      'simple_oauth.openid_connect.user_claims_normalizer' => AllowlistedUserClaimsNormalizer::class,
    ];
    foreach ($classes as $id => $class) {
      // An upstream rename must not break the container build.
      if (!$container->hasDefinition($id)) {
        continue;
      }
      $container->getDefinition($id)
        ->setClass($class)
        ->addMethodCall('setClaimsAllowlist', [new Reference('simple_oauth_server_metadata.openid_claims_allowlist')]);
    }
  }

}
