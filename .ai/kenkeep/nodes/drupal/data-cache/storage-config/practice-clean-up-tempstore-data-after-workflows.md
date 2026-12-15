---
type: practice
title: Clean up TempStore data after workflows
description: >-
  Delete TempStore entries at the final form step or controller action and
  handle lock failures.
tags:
  - tempstore
  - forms
  - storage
kk_schema_version: 3
kk_id: practice-clean-up-tempstore-data-after-workflows
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueExpirableFactoryInterface.php/interface/KeyValueExpirableFactoryInterface/11.x
kk_relates_to:
  - map-private-and-shared-tempstore-roles
  - practice-keep-runtime-storage-out-of-config-export
  - map-drupal-entity-form-bases
kk_depends_on: []
kk_confidence: medium
---
Delete TempStore entries in the final form step or controller action once their data is processed. Both stores expire entries after one week by default, in expirable key-value storage.

`set()` and `delete()` throw `TempStoreException` when they cannot get a lock; handle it. SharedTempStore's `delete()` skips the owner check, so use `deleteIfOwner()` when ownership matters.

<!-- kk:related:start -->
# Related

- Related: [map-private-and-shared-tempstore-roles](map-private-and-shared-tempstore-roles.md)
- Related: [practice-keep-runtime-storage-out-of-config-export](practice-keep-runtime-storage-out-of-config-export.md)
- Related: [map-drupal-entity-form-bases](../../presentation/forms/map-drupal-entity-form-bases.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueExpirableFactoryInterface.php/interface/KeyValueExpirableFactoryInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueExpirableFactoryInterface.php/interface/KeyValueExpirableFactoryInterface/11.x)
<!-- kk:citations:end -->
