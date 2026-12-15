---
type: practice
title: Cache computed service data with CacheBackendInterface
description: >-
  Use CacheBackendInterface in services for computed data and attach tags for
  invalidation across bins.
tags:
  - drupal
  - services
  - cache
kk_schema_version: 3
kk_id: practice-cache-computed-service-data-with-cachebackendinterface
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/cache-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheBackendInterface.php/interface/CacheBackendInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheTagsInvalidatorInterface.php/interface/CacheTagsInvalidatorInterface/11.x
kk_relates_to:
  - map-advanced-drupal-service-patterns
  - map-drupal-service-definitions-and-common-services
  - practice-use-event-subscribers-for-events-not-entity-operations
kk_depends_on: []
kk_confidence: medium
---
Services cache computed data through `CacheBackendInterface` on an injected bin, such as `@cache.default` or a dedicated one. Use stable cache IDs and set cache tags with the data.

When source data changes, invalidate the tags, preferably through the `cache_tags.invalidator` service; tag invalidation reaches all bins. Render-layer metadata stays on render arrays.

<!-- kk:related:start -->
# Related

- Related: [map-advanced-drupal-service-patterns](../../../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [map-drupal-service-definitions-and-common-services](../../../architecture/services/map-drupal-service-definitions-and-common-services.md)
- Related: [practice-use-event-subscribers-for-events-not-entity-operations](../../../architecture/hooks-events/practice-use-event-subscribers-for-events-not-entity-operations.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/cache-api](https://www.drupal.org/docs/drupal-apis/cache-api)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheBackendInterface.php/interface/CacheBackendInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheBackendInterface.php/interface/CacheBackendInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheTagsInvalidatorInterface.php/interface/CacheTagsInvalidatorInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheTagsInvalidatorInterface.php/interface/CacheTagsInvalidatorInterface/11.x)
<!-- kk:citations:end -->
