---
type: practice
title: Ship environment-neutral default config with a schema
description: >-
  A contrib module puts default configuration in config/install, with values
  that suit any site and a schema entry for every key.
tags:
  - contrib
  - config
  - schema
kk_schema_version: 3
kk_id: practice-ship-environment-neutral-default-config-with-schema
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/creating-modules/include-default-configuration-in-your-drupal-module
  - >-
    https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-schemametadata
  - 'https://www.drupal.org/docs/drupal-apis/update-api/updating-configuration'
  - 'https://www.drupal.org/node/2453919'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x
kk_relates_to:
  - practice-use-update-hooks-for-schema-and-post-updates-for-data
  - practice-keep-secrets-out-of-code-and-config
  - practice-prefer-config-target-for-settings-forms
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
kk_depends_on: []
kk_confidence: high
---
Install-time configuration goes in `config/install/*.yml`. Defaults must work on any site: no hostnames, absolute paths, API keys, user IDs, or other site-specific values. Leave those empty for the site, or read them from `settings.php` overrides.

Config entities that depend on optional modules, such as a view or a field on another module's entity type, go in `config/optional`. Drupal installs each only if it does not exist yet, is a config entity, and its dependencies are met.

Type every value in `config/schema/mymodule.schema.yml`; translation and validation depend on it, and Drupal test base classes fail on a missing or wrong schema. Never set `$strictConfigSchema = FALSE` to pass.

Files in `config/install` and `config/optional` affect only new installs; each site owns its active config. When a release changes the config data model (a key renamed, removed, or restructured), update the shipped files and add a `hook_update_N()` that converts active config, keeping each site's values, and test it on a site with the previous release. A new default alone needs no update hook. A contrib module ships no config sync directory.

<!-- kk:related:start -->
# Related

- Related: [practice-use-update-hooks-for-schema-and-post-updates-for-data](../tooling/practice-use-update-hooks-for-schema-and-post-updates-for-data.md)
- Related: [practice-keep-secrets-out-of-code-and-config](../security/data-secrets/practice-keep-secrets-out-of-code-and-config.md)
- Related: [practice-prefer-config-target-for-settings-forms](../data-cache/storage-config/practice-prefer-config-target-for-settings-forms.md)
- Related: [map-drupal-entity-form-bases](../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](../presentation/forms/map-drupal-form-building-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/creating-modules/include-default-configuration-in-your-drupal-module](https://www.drupal.org/docs/develop/creating-modules/include-default-configuration-in-your-drupal-module)
[2] [https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-schemametadata](https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-schemametadata)
[3] [https://www.drupal.org/docs/drupal-apis/update-api/updating-configuration](https://www.drupal.org/docs/drupal-apis/update-api/updating-configuration)
[4] [https://www.drupal.org/node/2453919](https://www.drupal.org/node/2453919)
[5] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x)
<!-- kk:citations:end -->
