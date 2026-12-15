---
type: map
title: Advanced Drupal service patterns
description: >-
  Advanced service definitions cover factories, decorators, tagged collectors,
  HTTP clients, and service providers.
tags:
  - drupal
  - services
  - di
kk_schema_version: 3
kk_id: map-advanced-drupal-service-patterns
kk_derived_from:
  - >-
    https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/structure-of-a-service-file
  - >-
    https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/altering-existing-services-providing-dynamic-services
kk_relates_to:
  - map-drupal-service-definitions-and-common-services
  - practice-cache-computed-service-data-with-cachebackendinterface
  - practice-register-custom-plugin-managers-with-default-plugin-manager-parent
kk_depends_on: []
kk_confidence: medium
---
Advanced service definitions include factories for typed services, decorators (`decorates` with `@.inner`), tagged services collected with `!tagged_iterator`, and HTTP clients built from injected `http_client`, logger channels, and parameters.

A `{ModuleName}ServiceProvider.php` class in `src/` alters the container: `register()` adds compiler passes or definitions during container building, and `alter()` modifies or replaces existing definitions after module registration.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-service-definitions-and-common-services](map-drupal-service-definitions-and-common-services.md)
- Related: [practice-cache-computed-service-data-with-cachebackendinterface](../../data-cache/cache-render/cache-metadata/practice-cache-computed-service-data-with-cachebackendinterface.md)
- Related: [practice-register-custom-plugin-managers-with-default-plugin-manager-parent](practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/structure-of-a-service-file](https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/structure-of-a-service-file)
[2] [https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/altering-existing-services-providing-dynamic-services](https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/altering-existing-services-providing-dynamic-services)
<!-- kk:citations:end -->
