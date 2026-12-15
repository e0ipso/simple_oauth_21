---
type: practice
title: Register parameter converters with explicit tags
description: >-
  Custom parameter converters need an explicit paramconverter tag and
  priority, and return NULL to produce a 404.
tags:
  - drupal
  - routing
  - parameters
  - breadcrumbs
kk_schema_version: 3
kk_id: practice-parameter-converters-and-breadcrumb-priority
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21ParamConverter%21ParamConverterInterface.php/interface/ParamConverterInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21Breadcrumb.php/class/Breadcrumb/11.x
kk_relates_to:
  - practice-custom-breadcrumb-builders
  - map-drupal-menu-navigation-yaml-files
  - map-drupal-route-definition-structure
kk_depends_on: []
kk_confidence: medium
---
`ParamConverterInterface` implementations convert route parameters before the controller runs. Register them with an explicit `paramconverter` tag and priority; the tag is not autoconfigured. `convert()` returns `NULL` when it cannot convert, which gives a 404. Built-in types include `entity:{entity_type}`, `entity_revision:{entity_type}`, and `menu_link_plugin`. Breadcrumb builders use the same tagging and priority rules.

<!-- kk:related:start -->
# Related

- Related: [practice-custom-breadcrumb-builders](../../data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md)
- Related: [map-drupal-menu-navigation-yaml-files](map-drupal-menu-navigation-yaml-files.md)
- Related: [map-drupal-route-definition-structure](map-drupal-route-definition-structure.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21ParamConverter%21ParamConverterInterface.php/interface/ParamConverterInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21ParamConverter%21ParamConverterInterface.php/interface/ParamConverterInterface/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21Breadcrumb.php/class/Breadcrumb/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21Breadcrumb.php/class/Breadcrumb/11.x)
<!-- kk:citations:end -->
