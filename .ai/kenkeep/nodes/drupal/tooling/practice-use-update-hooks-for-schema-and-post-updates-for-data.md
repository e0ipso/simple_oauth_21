---
type: practice
title: Use install hooks at install time and update hooks after release
description: >-
  Install hooks do install-time setup; after a release, schema changes go in
  hook_update_N and data changes in named post updates.
tags:
  - drupal
  - updates
  - schema
kk_schema_version: 3
kk_id: practice-use-update-hooks-for-schema-and-post-updates-for-data
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/update-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_update_N/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_post_update_NAME/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_install/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21database.api.php/function/hook_schema/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_requirements/11.x
kk_relates_to:
  - map-advanced-drupal-service-patterns
  - map-ajax-command-reference-surface
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-layout-builder-page-assembly
kk_depends_on: []
kk_confidence: medium
---
Use `hook_install()` and `hook_uninstall()` for install-time setup and cleanup, and `hook_schema()` only for non-entity tables. Default config goes in `config/install/*.yml`; dependencies go in `.info.yml`. Requirements checks use `hook_requirements()` before Drupal 11.2 and its replacements from 11.2 (see the OOP hooks node).

After a release, never edit install hooks to change existing sites. Schema changes and needed config changes go in sequentially numbered `hook_update_N()`; one-time data migrations go in named `hook_post_update_NAME()`. Long post updates track progress in `$sandbox` and set `$sandbox['#finished']`. Run `drush updatedb`, and check pending updates with `drush updatedb:status` (or `ddev drush ...`).

<!-- kk:related:start -->
# Related

- Related: [map-advanced-drupal-service-patterns](../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [map-ajax-command-reference-surface](../presentation/frontend-theme/map-ajax-command-reference-surface.md)
- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-layout-builder-page-assembly](../content-model/layout-paragraphs/map-layout-builder-page-assembly.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/update-api](https://www.drupal.org/docs/drupal-apis/update-api)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_update_N/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_update_N/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_post_update_NAME/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_post_update_NAME/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_install/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_install/11.x)
[5] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21database.api.php/function/hook_schema/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21database.api.php/function/hook_schema/11.x)
[6] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_requirements/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_requirements/11.x)
<!-- kk:citations:end -->
