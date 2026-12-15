---
type: practice
title: Build field formatters as render-array producers
description: >-
  Field formatters live under Plugin\Field\FieldFormatter and return render
  arrays from viewElements().
tags:
  - drupal
  - fields
  - formatters
kk_schema_version: 3
kk_id: practice-field-formatters-return-render-arrays
kk_derived_from:
  - >-
    https://www.drupal.org/docs/drupal-apis/entity-api/fieldtypes-fieldwidgets-and-fieldformatters
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterBase.php/class/FormatterBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterInterface.php/function/FormatterInterface%3A%3AviewElements/11.x
kk_relates_to:
  - practice-computed-fields-are-computed-on-access
  - practice-field-types-define-storage-and-typed-data
  - practice-field-widgets-build-form-elements
kk_depends_on: []
kk_confidence: medium
---
Field formatters are FieldFormatter plugins, usually extending `FormatterBase`, whose `viewElements(FieldItemListInterface $items, $langcode): array` returns one render element per delta, and an empty array (not NULL) for an empty field.

Configure them with `defaultSettings()`, `settingsForm()`, and `settingsSummary()`. Add `CacheableMetadata` when output depends on external data. Get the parent entity with `$items->getEntity()`.

<!-- kk:related:start -->
# Related

- Related: [practice-computed-fields-are-computed-on-access](../../../content-model/entities-fields/practice-computed-fields-are-computed-on-access.md)
- Related: [practice-field-types-define-storage-and-typed-data](../../storage-config/practice-field-types-define-storage-and-typed-data.md)
- Related: [practice-field-widgets-build-form-elements](../../../presentation/forms/practice-field-widgets-build-form-elements.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/entity-api/fieldtypes-fieldwidgets-and-fieldformatters](https://www.drupal.org/docs/drupal-apis/entity-api/fieldtypes-fieldwidgets-and-fieldformatters)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterBase.php/class/FormatterBase/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterBase.php/class/FormatterBase/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterInterface.php/function/FormatterInterface%3A%3AviewElements/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterInterface.php/function/FormatterInterface%3A%3AviewElements/11.x)
<!-- kk:citations:end -->
