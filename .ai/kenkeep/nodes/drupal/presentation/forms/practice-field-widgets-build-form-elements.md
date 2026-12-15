---
type: practice
title: Build field widgets as field form elements
description: >-
  Field widgets live under Plugin\Field\FieldWidget and add child form elements
  in formElement().
tags:
  - drupal
  - fields
  - widgets
kk_schema_version: 3
kk_id: practice-field-widgets-build-form-elements
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetBase.php/class/WidgetBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetInterface.php/interface/WidgetInterface/11.x
kk_relates_to:
  - practice-computed-fields-are-computed-on-access
  - practice-field-formatters-return-render-arrays
  - practice-field-types-define-storage-and-typed-data
kk_depends_on: []
kk_confidence: medium
---
Field widgets are FieldWidget plugins, usually extending `WidgetBase`, with `formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array`: add controls as children of the given `$element` and return it.

Configure them with `defaultSettings()`, `settingsForm()`, and `settingsSummary()`. Validate fields with `#element_validate`. `massageFormValues()` transforms submitted values before entity validation.

<!-- kk:related:start -->
# Related

- Related: [practice-computed-fields-are-computed-on-access](../../content-model/entities-fields/practice-computed-fields-are-computed-on-access.md)
- Related: [practice-field-formatters-return-render-arrays](../../data-cache/cache-render/rendering/practice-field-formatters-return-render-arrays.md)
- Related: [practice-field-types-define-storage-and-typed-data](../../data-cache/storage-config/practice-field-types-define-storage-and-typed-data.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetBase.php/class/WidgetBase/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetBase.php/class/WidgetBase/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetInterface.php/interface/WidgetInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetInterface.php/interface/WidgetInterface/11.x)
<!-- kk:citations:end -->
