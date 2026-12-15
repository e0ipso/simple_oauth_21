---
type: practice
title: Build render arrays with cache metadata
description: >-
  Attach cache tags, the cache contexts the output varies by, max-age,
  libraries, and lazy builders directly to Drupal render arrays.
tags:
  - drupal
  - render
  - cache
kk_schema_version: 3
kk_id: practice-build-render-arrays-with-cache-metadata
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/render-api/render-arrays'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21RenderCallbackInterface.php/interface/RenderCallbackInterface/11.x
  - 'https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Context%21CacheContextsManager.php/class/CacheContextsManager/11.x
kk_relates_to:
  - practice-use-cacheable-dependencies-for-render-cache-metadata
  - map-non-form-render-element-types
kk_depends_on: []
kk_confidence: medium
---
Render arrays carry their own metadata: `#cache` for tags, contexts, and max-age, `#attached` for libraries.

Tags say what the output depends on; contexts say what it varies by. Add a context for each input that varies the output: user, permissions, roles, route, URL, query arguments, language, or theme. A missing context serves stale data to some users. Use `CacheableMetadata` to add dependencies and apply them to the build. Prefer expressing variation over `max-age: 0`.

For personalized parts of cached pages, use `#lazy_builder` with `#create_placeholder`, and implement `TrustedCallbackInterface` for the callback as the render API documents.

<!-- kk:related:start -->
# Related

- Related: [practice-use-cacheable-dependencies-for-render-cache-metadata](practice-use-cacheable-dependencies-for-render-cache-metadata.md)
- Related: [map-non-form-render-element-types](../../../presentation/frontend-theme/map-non-form-render-element-types.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/render-api/render-arrays](https://www.drupal.org/docs/drupal-apis/render-api/render-arrays)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21RenderCallbackInterface.php/interface/RenderCallbackInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21RenderCallbackInterface.php/interface/RenderCallbackInterface/11.x)
[4] [https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts](https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts)
[5] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Context%21CacheContextsManager.php/class/CacheContextsManager/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Context%21CacheContextsManager.php/class/CacheContextsManager/11.x)
<!-- kk:citations:end -->
