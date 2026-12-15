---
type: map
title: Drupal menu navigation uses separate YAML files by link type
description: >-
  Menu links, local tasks, and local actions are declared in dedicated YAML
  files with route-based keys.
tags:
  - drupal
  - routing
  - menus
kk_schema_version: 3
kk_id: map-drupal-menu-navigation-yaml-files
kk_derived_from:
  - >-
    https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-menu-links
  - >-
    https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-tasks
  - >-
    https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-actions
kk_relates_to:
  - practice-custom-breadcrumb-builders
  - practice-drupal-redirect-programmatic-redirects-and-events
  - practice-generate-drupal-urls-with-url-and-link-objects
kk_depends_on: []
kk_confidence: medium
---
Navigation is split by type: menu links in `mymodule.links.menu.yml`, local tasks (tabs) in `mymodule.links.task.yml`, local actions in `mymodule.links.action.yml`.

Menu links name a `route_name` and a parent such as `system.admin_config`, `system.admin_config_system`, `system.admin_content`, or `system.admin_structure`. Tasks sharing a `base_route` form one tab set; an action's `appears_on` lists its routes. Lower `weight` comes first. Rebuild caches (`drush cr`) after changes.

<!-- kk:related:start -->
# Related

- Related: [practice-custom-breadcrumb-builders](../../data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md)
- Related: [practice-drupal-redirect-programmatic-redirects-and-events](practice-drupal-redirect-programmatic-redirects-and-events.md)
- Related: [practice-generate-drupal-urls-with-url-and-link-objects](practice-generate-drupal-urls-with-url-and-link-objects.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-menu-links](https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-menu-links)
[2] [https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-tasks](https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-tasks)
[3] [https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-actions](https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-actions)
<!-- kk:citations:end -->
