---
type: map
title: Drupal Migrate API Reference
description: >-
  Use migration YAML, process plugins, source plugins, and Drush commands to
  define and run Drupal migrations.
tags:
  - drupal
  - migration
  - migrate
  - drush
kk_schema_version: 3
kk_id: map-drupal-migrate-api-reference
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/migrate-api'
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21migrate%21src%21Plugin%21MigrateSourceInterface.php/interface/MigrateSourceInterface/11.x
  - 'https://www.drush.org/13.x/commands/migrate_import/'
  - 'https://www.drupal.org/project/migrate_plus'
kk_relates_to:
  - practice-define-drush-commands-with-attributes-and-autowiring
  - practice-account-for-layout-builder-overrides
  - practice-align-content-entity-keys-with-base-fields
kk_depends_on: []
kk_confidence: medium
---
A migration YAML has an id, label, source plugin and ids, process mappings, destination plugin, and optional `migration_dependencies` for ordering. Core-style migrations live in a module's `migrations/` directory; Migrate Plus uses `migrate_plus.migration.*` config entities.

Core process plugins include get, default_value, skip_on_empty, migration_lookup, callback, static_map, and concat; `entity_lookup` and `entity_generate` come from Migrate Plus, not core. Custom sources extend `SourcePluginBase` with `initializeIterator()`, `fields()`, and `getIds()`.

Run with `drush migrate:import`, `migrate:rollback`, `migrate:status`, and `migrate:reset-status` (or `ddev drush ...`); pass `--update` to re-import changed items.

<!-- kk:related:start -->
# Related

- Related: [practice-define-drush-commands-with-attributes-and-autowiring](practice-define-drush-commands-with-attributes-and-autowiring.md)
- Related: [practice-account-for-layout-builder-overrides](../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-align-content-entity-keys-with-base-fields](../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/migrate-api](https://www.drupal.org/docs/drupal-apis/migrate-api)
[2] [https://api.drupal.org/api/drupal/core%21modules%21migrate%21src%21Plugin%21MigrateSourceInterface.php/interface/MigrateSourceInterface/11.x](https://api.drupal.org/api/drupal/core%21modules%21migrate%21src%21Plugin%21MigrateSourceInterface.php/interface/MigrateSourceInterface/11.x)
[3] [https://www.drush.org/13.x/commands/migrate_import/](https://www.drush.org/13.x/commands/migrate_import/)
[4] [https://www.drupal.org/project/migrate_plus](https://www.drupal.org/project/migrate_plus)
<!-- kk:citations:end -->
