---
type: practice
title: Attach frontend assets through libraries
description: >-
  Define CSS and JS in libraries.yml and attach libraries where needed instead
  of loading assets globally.
tags:
  - frontend
  - assets
  - libraries
  - drupal
kk_schema_version: 3
kk_id: practice-attach-frontend-assets-through-libraries
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/creating-modules/adding-assets-css-js-to-a-drupal-module-via-librariesyml
  - 'https://api.drupal.org/api/drupal/core%21core.libraries.yml/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Asset%21LibraryDiscoveryParser.php/class/LibraryDiscoveryParser/11.x
kk_relates_to:
  - map-ajax-command-reference-surface
  - practice-use-drupal-ajax-form-patterns
  - map-advanced-drupal-service-patterns
kk_depends_on: []
kk_confidence: medium
---
Define CSS and JavaScript in the extension's `.libraries.yml` with versions, options, and dependencies written as module/library, such as `core/drupal`, `core/drupalSettings`, `core/once`, `core/jquery`, `core/drupal.ajax`, and `core/drupal.dialog`. Order CSS with the categories base, layout, component, state, and theme.

Attach libraries where they are used: `#attached` in render arrays and forms, `attach_library()` in Twig. Attach feature- or permission-specific assets conditionally, not globally.

<!-- kk:related:start -->
# Related

- Related: [map-ajax-command-reference-surface](map-ajax-command-reference-surface.md)
- Related: [practice-use-drupal-ajax-form-patterns](../forms/practice-use-drupal-ajax-form-patterns.md)
- Related: [map-advanced-drupal-service-patterns](../../architecture/services/map-advanced-drupal-service-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/creating-modules/adding-assets-css-js-to-a-drupal-module-via-librariesyml](https://www.drupal.org/docs/develop/creating-modules/adding-assets-css-js-to-a-drupal-module-via-librariesyml)
[2] [https://api.drupal.org/api/drupal/core%21core.libraries.yml/11.x](https://api.drupal.org/api/drupal/core%21core.libraries.yml/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Asset%21LibraryDiscoveryParser.php/class/LibraryDiscoveryParser/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Asset%21LibraryDiscoveryParser.php/class/LibraryDiscoveryParser/11.x)
<!-- kk:citations:end -->
