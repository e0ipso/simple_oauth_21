---
type: map
title: AJAX command reference surface
description: >-
  Drupal AJAX responses are ordered command lists executed by Drupal.ajax on the
  client.
tags:
  - frontend
  - ajax
  - reference
  - drupal
kk_schema_version: 3
kk_id: map-ajax-command-reference-surface
kk_derived_from:
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21CommandInterface.php/interface/CommandInterface/11.x
  - 'https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x'
kk_relates_to:
  - practice-use-drupal-ajax-form-patterns
  - practice-attach-frontend-assets-through-libraries
  - practice-modal-dialog-route-links
kk_depends_on: []
kk_confidence: medium
---
AJAX commands are `Drupal\Core\Ajax` objects implementing `CommandInterface`, added to an `AjaxResponse` with `addCommand()`. `Drupal.ajax` runs them in order on the client. They cover CSS and script injection, DOM insertion and removal, jQuery calls, CSS changes, drupalSettings, messages and announcements, dialogs, off-canvas trays, redirects, tabledrag warnings, and form build ID updates.

`HtmlCommand` replaces inner HTML; `ReplaceCommand` replaces the element itself. `InvokeCommand` calls a jQuery method. Dialog commands need `core/drupal.dialog.ajax`. `RedirectCommand` sets `window.location` for a full navigation, so later commands may not run.

<!-- kk:related:start -->
# Related

- Related: [practice-use-drupal-ajax-form-patterns](../forms/practice-use-drupal-ajax-form-patterns.md)
- Related: [practice-attach-frontend-assets-through-libraries](practice-attach-frontend-assets-through-libraries.md)
- Related: [practice-modal-dialog-route-links](../routing-navigation/practice-modal-dialog-route-links.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21CommandInterface.php/interface/CommandInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21CommandInterface.php/interface/CommandInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x](https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x)
<!-- kk:citations:end -->
