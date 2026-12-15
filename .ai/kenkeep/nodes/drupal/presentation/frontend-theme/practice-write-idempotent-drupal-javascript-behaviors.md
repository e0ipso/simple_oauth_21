---
type: practice
title: Write idempotent Drupal JavaScript behaviors
description: >-
  Use drupalSettings, behaviors, once(), and narrow settings data for Drupal
  JavaScript integration.
tags:
  - frontend
  - javascript
  - behaviors
  - security
kk_schema_version: 3
kk_id: practice-write-idempotent-drupal-javascript-behaviors
kk_derived_from:
  - >-
    https://www.drupal.org/docs/drupal-apis/javascript-api/javascript-api-overview
  - 'https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x'
  - >-
    https://git.drupalcode.org/project/drupal/-/blob/11.x/core/assets/vendor/once/once.js
kk_relates_to:
  - practice-use-drupal-ajax-form-patterns
  - map-ajax-command-reference-surface
  - map-drupal-security-patterns-by-context
kk_depends_on: []
kk_confidence: medium
---
Pass PHP data through `#attached` drupalSettings together with the asset library, and read it inside behaviors, not custom globals. Send only what the client needs; never sensitive data such as email addresses.

Use `Drupal.behaviors` with `attach(context, settings)` and wrap DOM setup in `once()` so AJAX responses and BigPipe replacements do not initialize elements twice; declare `core/once` as a dependency. Clean up in `detach(context, settings, trigger)` before elements are removed, moved, or serialized.

<!-- kk:related:start -->
# Related

- Related: [practice-use-drupal-ajax-form-patterns](../forms/practice-use-drupal-ajax-form-patterns.md)
- Related: [map-ajax-command-reference-surface](map-ajax-command-reference-surface.md)
- Related: [map-drupal-security-patterns-by-context](../../security/input-output/output-queries/map-drupal-security-patterns-by-context.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/javascript-api/javascript-api-overview](https://www.drupal.org/docs/drupal-apis/javascript-api/javascript-api-overview)
[2] [https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x](https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x)
[3] [https://git.drupalcode.org/project/drupal/-/blob/11.x/core/assets/vendor/once/once.js](https://git.drupalcode.org/project/drupal/-/blob/11.x/core/assets/vendor/once/once.js)
<!-- kk:citations:end -->
