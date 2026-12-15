---
type: practice
title: 'Prefer #config_target for settings forms'
description: >-
  Use #config_target on Drupal 10.2+ settings forms instead of manual config
  load/save boilerplate.
tags:
  - forms
  - config
  - drupal
kk_schema_version: 3
kk_id: practice-prefer-config-target-for-settings-forms
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x
kk_relates_to:
  - practice-ship-environment-neutral-default-config-with-schema
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
kk_depends_on: []
kk_confidence: high
---
On Drupal 10.2+ settings forms, bind elements to config keys with `#config_target`. It loads and saves config automatically, supports nested keys and `ConfigTarget` transforms (such as newline-separated textarea input to an array), and removes boilerplate. Do not load config in `buildForm()`, copy defaults into elements, and override `submitForm()` just to save: with `ConfigFormBase`'s default submit, simple settings fields need no `submitForm()` override.

<!-- kk:related:start -->
# Related

- Related: [practice-ship-environment-neutral-default-config-with-schema](../../contrib/practice-ship-environment-neutral-default-config-with-schema.md)
- Related: [map-drupal-entity-form-bases](../../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](../../presentation/forms/map-drupal-form-building-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x)
<!-- kk:citations:end -->
