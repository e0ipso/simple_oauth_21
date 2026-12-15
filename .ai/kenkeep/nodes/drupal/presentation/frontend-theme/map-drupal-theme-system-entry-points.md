---
type: map
title: Drupal theme system entry points
description: >-
  Theme hooks, templates, preprocess functions, suggestions, and Twig helpers
  shape Drupal output.
tags:
  - drupal
  - theme
  - twig
kk_schema_version: 3
kk_id: map-drupal-theme-system-entry-points
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21includes%21theme.inc/function/hook_theme/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Template%21TwigExtension.php/class/TwigExtension/11.x
  - 'https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal'
kk_relates_to:
  - practice-account-for-layout-builder-overrides
  - practice-align-content-entity-keys-with-base-fields
  - practice-alter-and-debug-plugin-definitions-through-managers
kk_depends_on: []
kk_confidence: medium
---
`hook_theme()` registers theme hooks and maps them to Twig templates such as `templates/mymodule-item.html.twig`; preprocess functions adjust variables before rendering. Use hook-specific preprocess for custom hooks and entity preprocess, such as `mymodule_preprocess_node()`, for existing ones. Suggestion hooks return more specific templates based on variables.

Twig helpers: the `t` filter, `path()`, `attach_library()`, and the `without()` filter to exclude fields.

<!-- kk:related:start -->
# Related

- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-align-content-entity-keys-with-base-fields](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-alter-and-debug-plugin-definitions-through-managers](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21includes%21theme.inc/function/hook_theme/11.x](https://api.drupal.org/api/drupal/core%21includes%21theme.inc/function/hook_theme/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Template%21TwigExtension.php/class/TwigExtension/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Template%21TwigExtension.php/class/TwigExtension/11.x)
[3] [https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal](https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal)
<!-- kk:citations:end -->
