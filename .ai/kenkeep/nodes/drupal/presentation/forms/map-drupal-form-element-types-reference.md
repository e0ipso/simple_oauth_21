---
type: map
title: Drupal form element types reference
description: >-
  Form API element types map #type values to render element classes, key
  properties, defaults, and gotchas.
tags:
  - forms
  - elements
  - reference
kk_schema_version: 3
kk_id: map-drupal-form-element-types-reference
kk_derived_from:
  - 'https://api.drupal.org/api/drupal/elements/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21Select.php/class/Select/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21MachineName.php/class/MachineName/11.x
kk_relates_to:
  - map-drupal-form-building-patterns
  - practice-clean-up-tempstore-data-after-workflows
  - practice-ship-environment-neutral-default-config-with-schema
kk_depends_on: []
kk_confidence: medium
---
Form API `#type` values are backed by RenderElement classes in `core/lib/Drupal/Core/Render/Element/`: text, selection, number, date, container, and table elements, plus autocomplete, option groups, machine names, tableselect, and `#states` selectors.

Gotchas: use the string '0', not integer 0, as a checkboxes option key. A required select with no default adds an empty option. `details` works outside forms; `fieldset` only inside them. A machine_name exists callback runs only when the value differs from `#default_value`.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-form-building-patterns](map-drupal-form-building-patterns.md)
- Related: [practice-clean-up-tempstore-data-after-workflows](../../data-cache/storage-config/practice-clean-up-tempstore-data-after-workflows.md)
- Related: [practice-ship-environment-neutral-default-config-with-schema](../../contrib/practice-ship-environment-neutral-default-config-with-schema.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/elements/11.x](https://api.drupal.org/api/drupal/elements/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21Select.php/class/Select/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21Select.php/class/Select/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21MachineName.php/class/MachineName/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21MachineName.php/class/MachineName/11.x)
<!-- kk:citations:end -->
