---
type: practice
title: Avoid common security vulnerability patterns
description: >-
  Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for
  common risk areas.
tags:
  - security
  - vulnerabilities
  - drupal
kk_schema_version: 3
kk_id: practice-avoid-common-security-vulnerabilities
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/security-api'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21CsrfTokenGenerator.php/class/CsrfTokenGenerator/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Url.php/class/Url/11.x
kk_relates_to:
  - map-drupal-security-patterns-by-context
  - practice-handle-files-securely
  - practice-keep-secrets-out-of-code-and-config
kk_depends_on: []
kk_confidence: high
---
- Never unserialize user input; use JSON, or disable allowed classes when unserializing trusted data.
- File paths: reduce input with `basename()`, check an allowlist, and resolve through Drupal's filesystem services.
- Prefer PHP libraries to shell commands; when shelling out, escape every argument.
- Outbound HTTP: allowlist domains and require HTTPS (SSRF).
- Assign fields explicitly, never by mass assignment.
- Generate secret tokens with `random_bytes()`; use Drupal CSRF token services or Form API tokens against request forgery.
- Show generic errors and log details internally. Regenerate the session after custom authentication. Validate redirect destinations as internal.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-security-patterns-by-context](map-drupal-security-patterns-by-context.md)
- Related: [practice-handle-files-securely](../input-files/practice-handle-files-securely.md)
- Related: [practice-keep-secrets-out-of-code-and-config](../../data-secrets/practice-keep-secrets-out-of-code-and-config.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/security-api](https://www.drupal.org/docs/drupal-apis/security-api)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21CsrfTokenGenerator.php/class/CsrfTokenGenerator/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21CsrfTokenGenerator.php/class/CsrfTokenGenerator/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Url.php/class/Url/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Url.php/class/Url/11.x)
<!-- kk:citations:end -->
