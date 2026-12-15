---
type: map
title: 'Media Library uses state, openers, and add forms'
description: >-
  Media Library selection is organized around MediaLibraryState, opener
  services, and AddFormBase implementations.
tags:
  - drupal
  - media
  - architecture
kk_schema_version: 3
kk_id: map-media-library-three-component-architecture
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryOpenerInterface.php/interface/MediaLibraryOpenerInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Form%21AddFormBase.php/class/AddFormBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Plugin%21Field%21FieldWidget%21MediaLibraryWidget.php/class/MediaLibraryWidget/11.x
kk_relates_to:
  - practice-entity-browser-integration-gotchas
  - practice-extend-addformbase-for-custom-media-add-forms
  - practice-keep-business-logic-out-of-entity-classes
  - practice-processing-cron-basic-patterns
kk_depends_on: []
kk_confidence: medium
---
Media Library integration has three pieces: `MediaLibraryState` carries selection parameters, `MediaLibraryOpenerInterface` handles access and the selection response, and `AddFormBase` provides add forms.

`MediaLibraryState` configures the dialog with `media_library_opener_id`, `media_library_allowed_types`, `media_library_selected_type`, `media_library_remaining`, and `media_library_opener_parameters`. Field widgets and CKEditor open the library with these parameters, and the opener returns the selected media IDs to the caller. The field widget opener is `media_library.opener.field_widget`, with parameters such as `field_widget_id`, `field_name`, `entity_type_id`, and `bundle`.

<!-- kk:related:start -->
# Related

- Related: [practice-entity-browser-integration-gotchas](../../presentation/forms/practice-entity-browser-integration-gotchas.md)
- Related: [practice-extend-addformbase-for-custom-media-add-forms](../../presentation/forms/practice-extend-addformbase-for-custom-media-add-forms.md)
- Related: [practice-keep-business-logic-out-of-entity-classes](../entities-fields/practice-keep-business-logic-out-of-entity-classes.md)
- Related: [practice-processing-cron-basic-patterns](../../processing/queues-cron/practice-processing-cron-basic-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x](https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryOpenerInterface.php/interface/MediaLibraryOpenerInterface/11.x](https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryOpenerInterface.php/interface/MediaLibraryOpenerInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Form%21AddFormBase.php/class/AddFormBase/11.x](https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Form%21AddFormBase.php/class/AddFormBase/11.x)
[4] [https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Plugin%21Field%21FieldWidget%21MediaLibraryWidget.php/class/MediaLibraryWidget/11.x](https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Plugin%21Field%21FieldWidget%21MediaLibraryWidget.php/class/MediaLibraryWidget/11.x)
<!-- kk:citations:end -->
