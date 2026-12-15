---
type: practice
title: Validate input server-side before use
description: >-
  Validate request, entity, and form data for type, format, range, and length
  before processing.
tags:
  - security
  - validation
  - forms
  - drupal
kk_schema_version: 3
kk_id: practice-validate-input-server-side
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21FormInterface.php/function/FormInterface%3A%3AvalidateForm/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Avalidate/11.x
  - 'https://www.drupal.org/docs/drupal-apis/security-api'
kk_relates_to:
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
  - map-drupal-security-patterns-by-context
kk_depends_on: []
kk_confidence: high
---
Validate on the server even when the client also validates. Decode JSON with `JSON_THROW_ON_ERROR`, check required fields and types before use, and enforce format, range, length, and allowlists (not blocklists). Compare strictly, including `in_array(..., TRUE)`, and use `mb_*` functions for Unicode-aware length and normalization.

Validate entities with constraints and `validate()`, and forms in `validateForm()`. Validation does not replace output escaping such as `Html::escape()` or `Xss::filter()`.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-entity-form-bases](../../../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](../../../presentation/forms/map-drupal-form-building-patterns.md)
- Related: [map-drupal-security-patterns-by-context](../output-queries/map-drupal-security-patterns-by-context.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21FormInterface.php/function/FormInterface%3A%3AvalidateForm/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21FormInterface.php/function/FormInterface%3A%3AvalidateForm/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Avalidate/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Avalidate/11.x)
[3] [https://www.drupal.org/docs/drupal-apis/security-api](https://www.drupal.org/docs/drupal-apis/security-api)
<!-- kk:citations:end -->
