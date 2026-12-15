---
type: practice
title: Use Drupal AJAX patterns for forms and dynamic UI
description: >-
  Use #ajax callbacks with wrapper IDs and rebuilds in forms, and Drupal.ajax
  with AjaxResponse commands for other Drupal-rendered UI updates.
tags:
  - forms
  - ajax
  - drupal
kk_schema_version: 3
kk_id: practice-use-drupal-ajax-form-patterns
kk_derived_from:
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21AjaxResponse.php/class/AjaxResponse/11.x
  - 'https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x'
kk_relates_to:
  - map-ajax-command-reference-surface
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
  - practice-attach-frontend-assets-through-libraries
  - practice-modal-dialog-route-links
kk_depends_on: []
kk_confidence: medium
---
In forms, put `#ajax` on the triggering element with a wrapper matching the rendered wrapper element's id, and return the whole wrapper element from the callback, not its inner content.

For several client-side effects, return an `AjaxResponse` with commands such as `ReplaceCommand`, `HtmlCommand`, `InvokeCommand`, `AlertCommand`, `RedirectCommand`, and modal commands. Add/remove buttons can skip validation with `#limit_validation_errors => []`, update form state, and call `setRebuild()`.

Outside forms, use `Drupal.ajax()` when the server returns DOM, messages, settings, redirects, or dialogs; it shares the `#ajax` protocol and Drupal handles its commands and errors. JSON endpoints and fetch suit API-style flows, but then client rendering, cacheability, access, and errors are yours.

<!-- kk:related:start -->
# Related

- Related: [map-ajax-command-reference-surface](../frontend-theme/map-ajax-command-reference-surface.md)
- Related: [map-drupal-entity-form-bases](map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](map-drupal-form-building-patterns.md)
- Related: [practice-attach-frontend-assets-through-libraries](../frontend-theme/practice-attach-frontend-assets-through-libraries.md)
- Related: [practice-modal-dialog-route-links](../routing-navigation/practice-modal-dialog-route-links.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21AjaxResponse.php/class/AjaxResponse/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21AjaxResponse.php/class/AjaxResponse/11.x)
[3] [https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x](https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x)
<!-- kk:citations:end -->
