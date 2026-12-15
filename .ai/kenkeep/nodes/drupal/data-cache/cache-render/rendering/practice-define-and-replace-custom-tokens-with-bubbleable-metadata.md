---
type: practice
title: Define and replace custom tokens with bubbleable metadata
description: >-
  Custom tokens declare token info, validate their data, and add bubbleable
  cache metadata for every data source, including chained tokens.
tags:
  - drupal
  - tokens
  - cache
kk_schema_version: 3
kk_id: practice-define-and-replace-custom-tokens-with-bubbleable-metadata
kk_derived_from:
  - 'https://www.drupal.org/docs/develop/drupal-apis/token-api/token-api-hooks'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/class/Token/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/function/Token%3A%3Areplace/11.x
kk_relates_to:
  - practice-account-for-layout-builder-overrides
  - practice-set-cache-metadata-on-block-plugin-builds
kk_depends_on: []
kk_confidence: medium
---
Declare token types in `hook_token_info()` with translatable names and descriptions, and a `needs-data` that matches the data key passed to replacement. Replace them in `hook_tokens()`.

Validate the token type and data object, and honor options such as `langcode`. Add a cacheable dependency to the `BubbleableMetadata` argument for every entity, owner, config, or other source used. For chained tokens, use the token service's `findWithPrefix()` and `generate()` so metadata keeps bubbling.

When replacing into a render array, pass a `BubbleableMetadata` object to `Token::replace()` and apply it to the build.

<!-- kk:related:start -->
# Related

- Related: [practice-account-for-layout-builder-overrides](practice-account-for-layout-builder-overrides.md)
- Related: [practice-set-cache-metadata-on-block-plugin-builds](../cache-metadata/practice-set-cache-metadata-on-block-plugin-builds.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/drupal-apis/token-api/token-api-hooks](https://www.drupal.org/docs/develop/drupal-apis/token-api/token-api-hooks)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/class/Token/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/class/Token/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/function/Token%3A%3Areplace/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/function/Token%3A%3Areplace/11.x)
<!-- kk:citations:end -->
