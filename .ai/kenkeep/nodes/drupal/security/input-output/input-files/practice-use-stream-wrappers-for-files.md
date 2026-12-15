---
type: practice
title: Use stream wrappers for files
description: >-
  Use Drupal file stream wrappers and explicit collision handling instead of
  absolute filesystem paths.
tags:
  - files
  - storage
  - drupal
kk_schema_version: 3
kk_id: practice-use-stream-wrappers-for-files
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/file-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileSystemInterface.php/interface/FileSystemInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileExists.php/enum/FileExists/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x
kk_relates_to:
  - practice-handle-files-securely
  - map-advanced-drupal-service-patterns
  - map-ajax-command-reference-surface
kk_depends_on: []
kk_confidence: medium
---
Address files with stream wrapper URIs (`public://`, `private://`, `temporary://`), not absolute paths. Create directories with `prepareDirectory()` and `FileSystemInterface::CREATE_DIRECTORY`. On Drupal 10/11, pass explicit collision behavior such as `FileExists::Replace` or `FileExists::Rename`; older Drupal 10 code may use the legacy constants.

<!-- kk:related:start -->
# Related

- Related: [practice-handle-files-securely](practice-handle-files-securely.md)
- Related: [map-advanced-drupal-service-patterns](../../../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [map-ajax-command-reference-surface](../../../presentation/frontend-theme/map-ajax-command-reference-surface.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/file-api](https://www.drupal.org/docs/drupal-apis/file-api)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileSystemInterface.php/interface/FileSystemInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileSystemInterface.php/interface/FileSystemInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileExists.php/enum/FileExists/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileExists.php/enum/FileExists/11.x)
[4] [https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x](https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x)
<!-- kk:citations:end -->
