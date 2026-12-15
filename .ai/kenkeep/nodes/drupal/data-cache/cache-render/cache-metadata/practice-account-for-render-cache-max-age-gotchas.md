---
type: practice
title: Account for render cache max-age gotchas
description: >-
  Treat render cache max-age as restrictive and unreliable for some
  anonymous/page-cache cases.
tags:
  - cache
  - render
  - gotcha
kk_schema_version: 3
kk_id: practice-account-for-render-cache-max-age-gotchas
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/cache-api/cache-max-age'
  - 'https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts'
  - 'https://www.drupal.org/docs/administering-a-drupal-site/internal-page-cache'
kk_relates_to:
  - practice-build-render-arrays-with-cache-metadata
  - practice-use-cacheable-dependencies-for-render-cache-metadata
kk_depends_on: []
kk_confidence: medium
---
Merged render metadata keeps the lowest max-age, so one restrictive child lowers the whole build. `addCacheableDependency()` with an object that does not implement `CacheableDependencyInterface` sets max-age to 0.

Internal Page Cache serves one response to all anonymous users of a page and ignores render cache contexts. Do not rely on child max-age for time-dependent anonymous content behind Page Cache or a CDN; use cache tags invalidated from cron.

<!-- kk:related:start -->
# Related

- Related: [practice-build-render-arrays-with-cache-metadata](practice-build-render-arrays-with-cache-metadata.md)
- Related: [practice-use-cacheable-dependencies-for-render-cache-metadata](practice-use-cacheable-dependencies-for-render-cache-metadata.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/cache-api/cache-max-age](https://www.drupal.org/docs/drupal-apis/cache-api/cache-max-age)
[2] [https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts](https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts)
[3] [https://www.drupal.org/docs/administering-a-drupal-site/internal-page-cache](https://www.drupal.org/docs/administering-a-drupal-site/internal-page-cache)
<!-- kk:citations:end -->
