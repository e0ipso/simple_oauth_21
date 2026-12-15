---
type: practice
title: Drupal Redirect entities and events
description: >-
  Redirect stores redirects as entities, expects slashless source paths, and
  exposes lookup and redirect-event extension points.
tags:
  - drupal
  - seo
  - redirects
  - routing
kk_schema_version: 3
kk_id: practice-drupal-redirect-programmatic-redirects-and-events
kk_derived_from:
  - 'https://www.drupal.org/project/redirect'
  - >-
    https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/Entity/Redirect.php
  - >-
    https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/RedirectRepository.php
kk_relates_to:
  - map-drupal-menu-navigation-yaml-files
  - map-drupal-route-definition-structure
  - practice-custom-breadcrumb-builders
kk_depends_on: []
kk_confidence: high
---
If the project already uses `drupal/redirect`, work with it as follows. This alone does not justify a dependency on `redirect` (see the contrib dependencies node).

Redirects are Redirect entities with `redirect_source` (no leading slash), `redirect_redirect` (such as `internal:/path` or `entity:node/1`), and `status_code`. Look them up through `redirect.repository`, such as `findBySourcePath()` or `findMatchingRedirect()`. Customize handling by subscribing to `RedirectEvents::REDIRECT` and changing the `RedirectEvent`. Enable `redirect_404` to manage redirects from 404s.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-menu-navigation-yaml-files](map-drupal-menu-navigation-yaml-files.md)
- Related: [map-drupal-route-definition-structure](map-drupal-route-definition-structure.md)
- Related: [practice-custom-breadcrumb-builders](../../data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/redirect](https://www.drupal.org/project/redirect)
[2] [https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/Entity/Redirect.php](https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/Entity/Redirect.php)
[3] [https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/RedirectRepository.php](https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/RedirectRepository.php)
<!-- kk:citations:end -->
