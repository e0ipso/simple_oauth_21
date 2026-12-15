---
type: practice
title: Prevent XSS with context-aware output
description: >-
  Use render arrays, placeholders, URL helpers, drupalSettings, and Twig
  auto-escaping.
tags:
  - security
  - xss
  - rendering
  - drupal
kk_schema_version: 3
kk_id: practice-prevent-xss-with-context-aware-output
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/render-api/render-arrays'
  - 'https://www.drupal.org/docs/theming-drupal/twig-in-drupal'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21Xss.php/class/Xss/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21UrlHelper.php/class/UrlHelper/11.x
kk_relates_to:
  - map-drupal-security-patterns-by-context
  - practice-avoid-common-security-vulnerabilities
  - practice-handle-files-securely
kk_depends_on: []
kk_confidence: high
---
Output through render arrays, with `#plain_text` for user input. `#markup` takes only trusted or escaped/filtered markup; rich text uses `processed_text` with a sanitizing text format.

In `t()`, use placeholders, never concatenation: `@` escaped, `%` escaped and emphasized, `:url` escaped URL. Let Twig auto-escape; use `|raw` only on sanitized content.

Validate URLs with `UrlHelper` and strip dangerous protocols. Pass data to JavaScript through `drupalSettings`, and write output with `textContent`, not `innerHTML`.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-security-patterns-by-context](map-drupal-security-patterns-by-context.md)
- Related: [practice-avoid-common-security-vulnerabilities](practice-avoid-common-security-vulnerabilities.md)
- Related: [practice-handle-files-securely](../input-files/practice-handle-files-securely.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/render-api/render-arrays](https://www.drupal.org/docs/drupal-apis/render-api/render-arrays)
[2] [https://www.drupal.org/docs/theming-drupal/twig-in-drupal](https://www.drupal.org/docs/theming-drupal/twig-in-drupal)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21Xss.php/class/Xss/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21Xss.php/class/Xss/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21UrlHelper.php/class/UrlHelper/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21UrlHelper.php/class/UrlHelper/11.x)
<!-- kk:citations:end -->
