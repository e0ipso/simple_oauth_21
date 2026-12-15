---
type: practice
title: Tag cache entries through cacheable dependencies
description: >-
  Tag cache entries with the data they depend on, taking tags from entities
  and config through cacheable dependencies.
tags:
  - cache
  - render
  - drupal
kk_schema_version: 3
kk_id: practice-use-cacheable-dependencies-for-render-cache-metadata
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x
  - 'https://www.drupal.org/docs/drupal-apis/cache-api/cache-tags'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Cache.php/function/Cache%3A%3AinvalidateTags/11.x
kk_relates_to:
  - practice-build-render-arrays-with-cache-metadata
  - map-non-form-render-element-types
  - practice-account-for-layout-builder-overrides
  - practice-set-cache-metadata-on-block-plugin-builds
kk_depends_on: []
kk_confidence: medium
---
Cache tags name the data an entry depends on: entity, list, config, or custom tags. Set them when writing cache entries or render metadata. Without tags, entries go stale after updates; `Cache::PERMANENT` entries depend on tags for invalidation.

Transfer tags, contexts, and max-age from entities, users, and config with `addCacheableDependency()` or `CacheableMetadata::createFromObject()`; `CacheableMetadata` collects them before you apply them to a render array. Never build tags such as `node:` plus an ID by hand: use `$entity->getCacheTags()`, and entity type list tags for lists.

Invalidate with `Cache::invalidateTags()`, which reaches all bins.

<!-- kk:related:start -->
# Related

- Related: [practice-build-render-arrays-with-cache-metadata](practice-build-render-arrays-with-cache-metadata.md)
- Related: [map-non-form-render-element-types](../../../presentation/frontend-theme/map-non-form-render-element-types.md)
- Related: [practice-account-for-layout-builder-overrides](../rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-set-cache-metadata-on-block-plugin-builds](practice-set-cache-metadata-on-block-plugin-builds.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x)
[3] [https://www.drupal.org/docs/drupal-apis/cache-api/cache-tags](https://www.drupal.org/docs/drupal-apis/cache-api/cache-tags)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Cache.php/function/Cache%3A%3AinvalidateTags/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Cache.php/function/Cache%3A%3AinvalidateTags/11.x)
<!-- kk:citations:end -->
