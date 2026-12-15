---
type: map
title: Private and Shared TempStore roles
description: >-
  PrivateTempStore isolates per-user drafts; SharedTempStore supports shared
  keys with ownership metadata.
tags:
  - tempstore
  - storage
  - forms
kk_schema_version: 3
kk_id: map-private-and-shared-tempstore-roles
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x
kk_relates_to:
  - practice-clean-up-tempstore-data-after-workflows
  - practice-ship-environment-neutral-default-config-with-schema
  - practice-keep-runtime-storage-out-of-config-export
kk_depends_on: []
kk_confidence: medium
---
`PrivateTempStore` is per-user: keys are prefixed with the owner ID, and anonymous users get a session-based owner. Use it for multi-step forms and drafts.

`SharedTempStore` lets several users share keys and records the owner for conflict detection, with `setIfNotExists()`, `setIfOwner()`, `getIfOwner()`, and `getMetadata()`.

<!-- kk:related:start -->
# Related

- Related: [practice-clean-up-tempstore-data-after-workflows](practice-clean-up-tempstore-data-after-workflows.md)
- Related: [practice-ship-environment-neutral-default-config-with-schema](../../contrib/practice-ship-environment-neutral-default-config-with-schema.md)
- Related: [practice-keep-runtime-storage-out-of-config-export](practice-keep-runtime-storage-out-of-config-export.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x)
<!-- kk:citations:end -->
