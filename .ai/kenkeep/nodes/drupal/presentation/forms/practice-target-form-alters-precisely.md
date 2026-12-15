---
type: practice
title: Target form alters precisely
description: >-
  Prefer specific or base form alter hooks, use #states only for client-side
  behavior, and validate on the server.
tags:
  - forms
  - hooks
  - validation
kk_schema_version: 3
kk_id: practice-target-form-alters-precisely
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_alter/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x
  - 'https://api.drupal.org/api/drupal/core%21misc%21states.es6.js/11.x'
kk_relates_to:
  - practice-validate-input-server-side
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
kk_depends_on: []
kk_confidence: medium
---
Use the narrowest alter hook: a form-specific alter such as `mymodule_form_user_login_form_alter()` for one form, a base form ID alter such as `form_node_form_alter` for all node forms, and generic `hook_form_alter()` only for cross-form changes with explicit filtering.

In entity forms, call `$form_state->getFormObject()->getEntity()` only after confirming the form object supports entity access. Add handlers through `#validate` and `#submit`; `array_unshift()` a validator that must run before the form's own.

`#states` handles client-side visibility, required, and enabled states, but enforce required business rules on the server too.

<!-- kk:related:start -->
# Related

- Related: [practice-validate-input-server-side](../../security/input-output/input-files/practice-validate-input-server-side.md)
- Related: [map-drupal-entity-form-bases](map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](map-drupal-form-building-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_alter/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_alter/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x)
[3] [https://api.drupal.org/api/drupal/core%21misc%21states.es6.js/11.x](https://api.drupal.org/api/drupal/core%21misc%21states.es6.js/11.x)
<!-- kk:citations:end -->
