---
type: practice
title: Handle uploads and private files securely
description: >-
  Validate uploads server-side, store sensitive files privately, and gate
  private downloads.
tags:
  - security
  - files
  - uploads
  - drupal
kk_schema_version: 3
kk_id: practice-handle-files-securely
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/file-api'
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21system%21src%21FileDownloadController.php/class/FileDownloadController/11.x
kk_relates_to:
  - map-drupal-security-patterns-by-context
  - practice-avoid-common-security-vulnerabilities
  - practice-keep-secrets-out-of-code-and-config
kk_depends_on: []
kk_confidence: high
---
Uploads need an extension allowlist, server-side MIME checks, size limits, and sanitized filenames. Never allow executables such as PHP, PHTML, PHAR, EXE, or shell scripts. HTML, JavaScript, and SVG are active content: only for trusted roles, sanitized and served safely.

Store sensitive files under `private://`, verifying the scheme where private storage is required, and serve them through Drupal: core's download controller honors `hook_file_download()`, returns not found for missing files, and denies when no module grants access. Custom controllers check access before returning a `BinaryFileResponse`. Track usage with the file usage service; use signed, time-limited URLs for direct links.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-security-patterns-by-context](../output-queries/map-drupal-security-patterns-by-context.md)
- Related: [practice-avoid-common-security-vulnerabilities](../output-queries/practice-avoid-common-security-vulnerabilities.md)
- Related: [practice-keep-secrets-out-of-code-and-config](../../data-secrets/practice-keep-secrets-out-of-code-and-config.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/file-api](https://www.drupal.org/docs/drupal-apis/file-api)
[2] [https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x](https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21system%21src%21FileDownloadController.php/class/FileDownloadController/11.x](https://api.drupal.org/api/drupal/core%21modules%21system%21src%21FileDownloadController.php/class/FileDownloadController/11.x)
<!-- kk:citations:end -->
