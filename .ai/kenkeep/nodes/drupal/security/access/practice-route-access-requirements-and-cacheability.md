---
type: practice
title: Define route access with explicit requirements and cache metadata
description: >-
  Use YAML requirements or tagged custom checkers, and always cache AccessResult
  decisions correctly.
tags:
  - drupal
  - routing
  - access
  - cache
kk_schema_version: 3
kk_id: practice-route-access-requirements-and-cacheability
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes'
  - >-
    https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes/custom-route-access-checking
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Routing%21Access%21AccessInterface.php/interface/AccessInterface/11.x
kk_relates_to:
  - practice-custom-breadcrumb-builders
  - practice-return-cacheable-access-results
kk_depends_on: []
kk_confidence: high
---
Routes declare access with requirements such as `_permission`, `_role`, `_entity_access`, or `_custom_access`; in `_permission`, `+` is OR and `,` is AND, and separate requirements are combined.

Custom access checkers receive upcast parameters and return `AccessResult` objects with the cache contexts and tags the decision depends on; missing metadata caches stale decisions. A checker service for a custom requirement key keeps its explicit `access_check` tag and `applies_to` value, which are not autoconfigured.

<!-- kk:related:start -->
# Related

- Related: [practice-custom-breadcrumb-builders](../../data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md)
- Related: [practice-return-cacheable-access-results](practice-return-cacheable-access-results.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes](https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes)
[2] [https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes/custom-route-access-checking](https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes/custom-route-access-checking)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Routing%21Access%21AccessInterface.php/interface/AccessInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Routing%21Access%21AccessInterface.php/interface/AccessInterface/11.x)
<!-- kk:citations:end -->
