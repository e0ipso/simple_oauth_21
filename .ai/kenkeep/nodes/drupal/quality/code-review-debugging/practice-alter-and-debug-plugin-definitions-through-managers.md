---
type: practice
title: Alter and debug plugin definitions through managers
description: >-
  Use plugin alter hooks, Drush generators, and manager inspection commands for
  plugin definition work.
tags:
  - drupal
  - plugins
  - debugging
kk_schema_version: 3
kk_id: practice-alter-and-debug-plugin-definitions-through-managers
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21Discovery%21AlterDecorator.php/class/AlterDecorator/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21block%21block.api.php/function/hook_block_alter/11.x
  - 'https://www.drush.org/latest/generators/'
kk_relates_to:
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-drupal-mail-flow
  - practice-set-cache-metadata-on-block-plugin-builds
kk_depends_on: []
kk_confidence: medium
---
Alter other modules' plugin definitions with the type's alter hook, such as `hook_block_alter()` or `hook_field_widget_info_alter()`.

Scaffold other plugin types with Drush generators such as `vendor/bin/drush generate plugin:queue-worker` or `plugin:condition`, plus field and migrate generators; confirm names with `drush generate --list`, because they vary by Drush and contrib version.

Debug discovery through the manager: list definition keys, fetch one definition, and run `drush cr` after definition changes.

<!-- kk:related:start -->
# Related

- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-drupal-mail-flow](../../architecture/services/map-drupal-mail-flow.md)
- Related: [practice-set-cache-metadata-on-block-plugin-builds](../../data-cache/cache-render/cache-metadata/practice-set-cache-metadata-on-block-plugin-builds.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21Discovery%21AlterDecorator.php/class/AlterDecorator/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21Discovery%21AlterDecorator.php/class/AlterDecorator/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21block%21block.api.php/function/hook_block_alter/11.x](https://api.drupal.org/api/drupal/core%21modules%21block%21block.api.php/function/hook_block_alter/11.x)
[3] [https://www.drush.org/latest/generators/](https://www.drush.org/latest/generators/)
<!-- kk:citations:end -->
