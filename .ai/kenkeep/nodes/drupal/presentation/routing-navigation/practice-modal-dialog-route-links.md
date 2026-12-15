---
type: practice
title: Open Drupal modal routes with AJAX dialog links and commands
description: >-
  Attach the dialog AJAX library and use valid dialog attributes or AJAX
  commands for modal behavior.
tags:
  - drupal
  - routing
  - ajax
  - dialogs
kk_schema_version: 3
kk_id: practice-modal-dialog-route-links
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenModalDialogCommand.php/class/OpenModalDialogCommand/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenDialogCommand.php/class/OpenDialogCommand/11.x
  - 'https://www.drupal.org/node/3440844'
kk_relates_to:
  - map-ajax-command-reference-surface
  - map-drupal-menu-navigation-yaml-files
  - map-drupal-route-definition-structure
kk_depends_on: []
kk_confidence: high
---
Any route opens in a modal when its link has the `use-ajax` class and `data-dialog-type="modal"`, and `core/drupal.dialog.ajax` is attached. Build `data-dialog-options` as valid JSON, with `json_encode()` in PHP. Modal forms need `#ajax` on the submit button, or a controller returning `AjaxResponse`, to stay in the modal.

`OpenModalDialogCommand` targets `#drupal-modal` with the modal option. To close and navigate after submit, use `CloseModalDialogCommand` and `RedirectCommand`. Since Drupal 10.3, use `classes` with a `ui-dialog` key instead of the deprecated `dialogClass`.

<!-- kk:related:start -->
# Related

- Related: [map-ajax-command-reference-surface](../frontend-theme/map-ajax-command-reference-surface.md)
- Related: [map-drupal-menu-navigation-yaml-files](map-drupal-menu-navigation-yaml-files.md)
- Related: [map-drupal-route-definition-structure](map-drupal-route-definition-structure.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenModalDialogCommand.php/class/OpenModalDialogCommand/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenModalDialogCommand.php/class/OpenModalDialogCommand/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenDialogCommand.php/class/OpenDialogCommand/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenDialogCommand.php/class/OpenDialogCommand/11.x)
[3] [https://www.drupal.org/node/3440844](https://www.drupal.org/node/3440844)
<!-- kk:citations:end -->
