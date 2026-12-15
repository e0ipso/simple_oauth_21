---
type: map
title: Drupal form building patterns
description: >-
  Drupal forms in these docs cover config, basic, confirm, multi-step,
  validation, elements, and common properties.
tags:
  - forms
  - drupal
  - reference
kk_schema_version: 3
kk_id: map-drupal-form-building-patterns
kk_derived_from:
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/form_api/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x
kk_relates_to:
  - practice-ship-environment-neutral-default-config-with-schema
  - practice-entity-browser-integration-gotchas
  - practice-extend-addformbase-for-custom-media-add-forms
kk_depends_on: []
kk_confidence: medium
---
Form bases: `ConfigFormBase` for settings, `FormBase` for standalone forms, `ConfirmFormBase` for confirmations. `FormStateInterface` carries values, errors, redirects, and rebuild state. Settings forms bind elements with `#config_target` (see that node).

Common properties: `#required`, `#default_value`, `#access`, `#states`, `#prefix`/`#suffix`. Validate at form level or with element validators.

<!-- kk:related:start -->
# Related

- Related: [practice-ship-environment-neutral-default-config-with-schema](../../contrib/practice-ship-environment-neutral-default-config-with-schema.md)
- Related: [practice-entity-browser-integration-gotchas](practice-entity-browser-integration-gotchas.md)
- Related: [practice-extend-addformbase-for-custom-media-add-forms](practice-extend-addformbase-for-custom-media-add-forms.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21core.api.php/group/form_api/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/form_api/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x)
<!-- kk:citations:end -->
