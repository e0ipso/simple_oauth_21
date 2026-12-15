---
type: practice
title: Implement computed fields as access-time item lists
description: >-
  Computed Drupal fields use ComputedItemListTrait, setComputed(TRUE), and are
  not stored in the database.
tags:
  - drupal
  - fields
  - computed
kk_schema_version: 3
kk_id: practice-computed-fields-are-computed-on-access
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TypedData%21ComputedItemListTrait.php/trait/ComputedItemListTrait/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21BaseFieldDefinition.php/class/BaseFieldDefinition/11.x
kk_relates_to:
  - practice-field-formatters-return-render-arrays
  - practice-field-types-define-storage-and-typed-data
  - practice-field-widgets-build-form-elements
kk_depends_on: []
kk_confidence: medium
---
A computed field uses an item list class that extends `FieldItemList`, uses `ComputedItemListTrait`, and fills `$this->list` in `computeValue()`, one `$this->list[$delta]` per value.

Register it with `BaseFieldDefinition::create(...)`, `setComputed(TRUE)`, `setClass(<ItemList>::class)`, and display settings. It has no storage columns; values are computed lazily on access. Use `DependencySerializationTrait` if the list needs injected services.

<!-- kk:related:start -->
# Related

- Related: [practice-field-formatters-return-render-arrays](../../data-cache/cache-render/rendering/practice-field-formatters-return-render-arrays.md)
- Related: [practice-field-types-define-storage-and-typed-data](../../data-cache/storage-config/practice-field-types-define-storage-and-typed-data.md)
- Related: [practice-field-widgets-build-form-elements](../../presentation/forms/practice-field-widgets-build-form-elements.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TypedData%21ComputedItemListTrait.php/trait/ComputedItemListTrait/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TypedData%21ComputedItemListTrait.php/trait/ComputedItemListTrait/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21BaseFieldDefinition.php/class/BaseFieldDefinition/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21BaseFieldDefinition.php/class/BaseFieldDefinition/11.x)
<!-- kk:citations:end -->
