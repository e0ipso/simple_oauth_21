---
type: practice
title: Use tagged breadcrumb builders for route-specific breadcrumb trails
description: >-
  Create a breadcrumb builder when the route needs a trail that differs from the
  URL-derived default.
tags:
  - drupal
  - routing
  - breadcrumbs
  - cache
kk_schema_version: 3
kk_id: practice-custom-breadcrumb-builders
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbManager.php/class/BreadcrumbManager/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21system%21src%21PathBasedBreadcrumbBuilder.php/class/PathBasedBreadcrumbBuilder/11.x
kk_relates_to:
  - practice-parameter-converters-and-breadcrumb-priority
  - practice-route-access-requirements-and-cacheability
  - map-drupal-menu-navigation-yaml-files
kk_depends_on: []
kk_confidence: high
---
The default `PathBasedBreadcrumbBuilder` builds trails from the URL path at priority 0. Implement `BreadcrumbBuilderInterface` when a route needs a different trail.

If builder selection varies, add metadata to the optional `CacheableMetadata` that `BreadcrumbManager` passes to `applies()`. In `build()`, add links and cache metadata to the returned `Breadcrumb`, including the route context and dependencies such as loaded entities.

Register the builder with an explicit `breadcrumb_builder` tag; it is not autoconfigured. Higher priorities are checked first, and the first `applies()` that returns `TRUE` wins.

<!-- kk:related:start -->
# Related

- Related: [practice-parameter-converters-and-breadcrumb-priority](../../../presentation/routing-navigation/practice-parameter-converters-and-breadcrumb-priority.md)
- Related: [practice-route-access-requirements-and-cacheability](../../../security/access/practice-route-access-requirements-and-cacheability.md)
- Related: [map-drupal-menu-navigation-yaml-files](../../../presentation/routing-navigation/map-drupal-menu-navigation-yaml-files.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbManager.php/class/BreadcrumbManager/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbManager.php/class/BreadcrumbManager/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21system%21src%21PathBasedBreadcrumbBuilder.php/class/PathBasedBreadcrumbBuilder/11.x](https://api.drupal.org/api/drupal/core%21modules%21system%21src%21PathBasedBreadcrumbBuilder.php/class/PathBasedBreadcrumbBuilder/11.x)
<!-- kk:citations:end -->
