---
type: map
title: Drupal security patterns by context
description: >-
  Secure sequences for input, operations, and APIs, what to check per work
  context, and the pre-deployment checks.
tags:
  - security
  - patterns
  - drupal
kk_schema_version: 3
kk_id: map-drupal-security-patterns-by-context
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/security-api'
  - 'https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal'
  - 'https://www.drupal.org/security'
  - 'https://www.drupal.org/docs/develop/security'
kk_relates_to:
  - practice-avoid-common-security-vulnerabilities
  - practice-handle-files-securely
  - practice-keep-secrets-out-of-code-and-config
kk_depends_on: []
kk_confidence: high
---
Secure sequences:

- Input: validate, process safely, log without sensitive data, output safely.
- Operations: check the permission, then entity access, then operate.
- APIs: authenticate, validate, rate limit, process.

By context: form submissions need input validation, plus SQL injection, file, and access rules as relevant. API endpoints need API security, input validation, access control, and secrets handling for keys. Content display needs XSS prevention, access control, and safe queries. File operations need file security, access control, and path traversal protection.

Before deploying, review all of these plus infrastructure configuration. Run `drush cache:rebuild` after changing permissions, access checks, route requirements, form validation, or security headers. Back security controls with tests and static checks: PHPUnit Kernel tests, PHPStan, and Drupal/DrupalPractice standards.

<!-- kk:related:start -->
# Related

- Related: [practice-avoid-common-security-vulnerabilities](practice-avoid-common-security-vulnerabilities.md)
- Related: [practice-handle-files-securely](../input-files/practice-handle-files-securely.md)
- Related: [practice-keep-secrets-out-of-code-and-config](../../data-secrets/practice-keep-secrets-out-of-code-and-config.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/security-api](https://www.drupal.org/docs/drupal-apis/security-api)
[2] [https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal](https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal)
[3] [https://www.drupal.org/security](https://www.drupal.org/security)
[4] [https://www.drupal.org/docs/develop/security](https://www.drupal.org/docs/develop/security)
<!-- kk:citations:end -->
