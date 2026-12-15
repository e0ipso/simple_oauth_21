---
type: practice
title: Query entity IDs with explicit access checks, then batch-load
description: >-
  Entity queries set accessCheck explicitly and return IDs to load with
  loadMultiple; the Database API is not for entities.
tags:
  - drupal
  - entities
  - queries
kk_schema_version: 3
kk_id: practice-prefer-entity-query-for-entity-retrieval
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/interface/QueryInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityStorageInterface.php/interface/EntityStorageInterface/11.x
  - 'https://www.drupal.org/node/3201242'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x
kk_relates_to:
  - map-drupal-entity-form-bases
  - map-typed-entity-wrapper-structure
  - practice-align-content-entity-keys-with-base-fields
  - practice-return-cacheable-access-results
kk_depends_on: []
kk_confidence: medium
---
Retrieve entities by field, base field, revision, translation, or access-aware condition with entity queries: get IDs from storage `getQuery()`, then batch-load them with `loadMultiple()`. Calling `load()` per ID is an N+1 pattern. For large datasets, reset the storage cache after processing to free memory.

Set access checking explicitly; a SQL entity query without it throws an exception in Drupal 10+. Use `accessCheck(TRUE)` (what `accessCheck()` with no argument means) for user-facing queries, so node grants and entity access apply. Use `accessCheck(FALSE)` only for intentional bypass, such as admin operations, cron, or migrations.

Do not use the Database API for entity operations; it is for custom non-entity tables, complex joins, migrations, and rare SQL-specific performance needs.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-entity-form-bases](../../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-typed-entity-wrapper-structure](map-typed-entity-wrapper-structure.md)
- Related: [practice-align-content-entity-keys-with-base-fields](../layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-return-cacheable-access-results](../../security/access/practice-return-cacheable-access-results.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/interface/QueryInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/interface/QueryInterface/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityStorageInterface.php/interface/EntityStorageInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityStorageInterface.php/interface/EntityStorageInterface/11.x)
[3] [https://www.drupal.org/node/3201242](https://www.drupal.org/node/3201242)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x)
<!-- kk:citations:end -->
