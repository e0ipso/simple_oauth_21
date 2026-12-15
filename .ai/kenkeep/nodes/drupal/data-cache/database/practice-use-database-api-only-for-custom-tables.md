---
type: practice
title: Use Database API only for custom tables
description: >-
  Use the Entity API for entity data and reserve the Database API for custom
  tables, complex joins, migrations, or rare SQL-specific needs.
tags:
  - database
  - entities
  - drupal
kk_schema_version: 3
kk_id: practice-use-database-api-only-for-custom-tables
kk_derived_from:
  - 'https://www.drupal.org/docs/develop/drupal-apis/database-api'
  - 'https://www.drupal.org/docs/drupal-apis/entity-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/class/Connection/11.x
kk_relates_to:
  - map-drupal-entity-form-bases
  - map-typed-entity-wrapper-structure
kk_depends_on: []
kk_confidence: medium
---
Use the Entity API and Entity Query for entity data. Use the Database API only for custom non-entity tables (legacy, audit, custom schemas), schema changes, data migrations, joins Entity Query cannot express, and rare queries that need specific SQL for performance.

Inject the `database` service rather than calling `\Drupal::database()`. Use `$connection->escapeLike($pattern)` in LIKE conditions, `merge()` for upserts, and `startTransaction()` for transactions.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-entity-form-bases](../../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-typed-entity-wrapper-structure](../../content-model/entities-fields/map-typed-entity-wrapper-structure.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/drupal-apis/database-api](https://www.drupal.org/docs/develop/drupal-apis/database-api)
[2] [https://www.drupal.org/docs/drupal-apis/entity-api](https://www.drupal.org/docs/drupal-apis/entity-api)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/class/Connection/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/class/Connection/11.x)
<!-- kk:citations:end -->
