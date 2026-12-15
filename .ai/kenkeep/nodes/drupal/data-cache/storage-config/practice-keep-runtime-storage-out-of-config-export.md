---
type: practice
title: Choose the storage API by data lifetime; keep runtime data out of config
description: >-
  Key-Value, State, Config, Cache, and TempStore serve different data; runtime
  values never go in exported Config or the reserved state collection.
tags:
  - state
  - config
  - storage
kk_schema_version: 3
kk_id: practice-keep-runtime-storage-out-of-config-export
kk_derived_from:
  - 'https://www.drupal.org/docs/develop/drupal-apis/state-api/state-api-overview'
  - >-
    https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21State.php/class/State/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueFactoryInterface.php/interface/KeyValueFactoryInterface/11.x
  - 'https://www.drupal.org/docs/drupal-apis/cache-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x
kk_relates_to:
  - map-media-library-three-component-architecture
  - practice-account-for-layout-builder-overrides
kk_depends_on: []
kk_confidence: medium
---
- Key-Value: low-level runtime data, grouped by collection.
- State: environment-specific runtime data, such as cron timestamps, temporary tokens, and non-secret flags.
- Config: user-editable settings shared across environments and version-controlled.
- Cache: computed data that can be regenerated and may expire.
- TempStore: temporary data scoped to a user session or shared workflow, in expirable key-value storage, not the cache.

State and Key-Value are runtime-only; `drush config:export` skips them. Do not put runtime data in Config because it is key-value shaped. State uses the reserved `state` Key-Value collection: never write that collection through Key-Value APIs. Use direct Key-Value stores only for isolated collections or the expirable variant.

<!-- kk:related:start -->
# Related

- Related: [map-media-library-three-component-architecture](../../content-model/media-seo-search/map-media-library-three-component-architecture.md)
- Related: [practice-account-for-layout-builder-overrides](../cache-render/rendering/practice-account-for-layout-builder-overrides.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/drupal-apis/state-api/state-api-overview](https://www.drupal.org/docs/develop/drupal-apis/state-api/state-api-overview)
[2] [https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview](https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21State.php/class/State/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21State.php/class/State/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueFactoryInterface.php/interface/KeyValueFactoryInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueFactoryInterface.php/interface/KeyValueFactoryInterface/11.x)
[5] [https://www.drupal.org/docs/drupal-apis/cache-api](https://www.drupal.org/docs/drupal-apis/cache-api)
[6] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x)
<!-- kk:citations:end -->
