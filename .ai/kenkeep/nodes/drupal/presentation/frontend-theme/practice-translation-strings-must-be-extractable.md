---
type: practice
title: Keep translation strings extractable and placeholder-safe
description: >-
  Use Drupal translation APIs with literal source strings, placeholders, and
  plural forms; do not concatenate translated text or pass variables as the
  source string.
tags:
  - i18n
  - strings
  - javascript
kk_schema_version: 3
kk_id: practice-translation-strings-must-be-extractable
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21StringTranslationTrait.php/trait/StringTranslationTrait/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21TranslatableMarkup.php/class/TranslatableMarkup/11.x
  - 'https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x'
kk_relates_to:
  - practice-content-translation-check-existing-translation-first
  - practice-use-drupal-ajax-form-patterns
  - practice-write-idempotent-drupal-javascript-behaviors
kk_depends_on: []
kk_confidence: medium
---
UI text uses `$this->t()` with a literal first argument and placeholders, and `formatPlural()` for counts. Use `TranslatableMarkup` where a translated object is required, and `Drupal.t()` and `Drupal.formatPlural()` in JavaScript. Never call `t($var)` or concatenate translated strings; both break extraction. Placeholders: `@` for user input, `%` for escaped emphasis, `:` for URLs.

<!-- kk:related:start -->
# Related

- Related: [practice-content-translation-check-existing-translation-first](../../content-model/entities-fields/practice-content-translation-check-existing-translation-first.md)
- Related: [practice-use-drupal-ajax-form-patterns](../forms/practice-use-drupal-ajax-form-patterns.md)
- Related: [practice-write-idempotent-drupal-javascript-behaviors](practice-write-idempotent-drupal-javascript-behaviors.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21StringTranslationTrait.php/trait/StringTranslationTrait/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21StringTranslationTrait.php/trait/StringTranslationTrait/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21TranslatableMarkup.php/class/TranslatableMarkup/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21TranslatableMarkup.php/class/TranslatableMarkup/11.x)
[3] [https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x](https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x)
<!-- kk:citations:end -->
