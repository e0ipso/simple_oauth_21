---
type: practice
title: Keep secrets out of code and exported config
description: >-
  Read secrets from environment variables, settings overrides, or a secret store
  the site already runs, never from committed code or config.
tags:
  - security
  - secrets
  - config
  - drupal
kk_schema_version: 3
kk_id: practice-keep-secrets-out-of-code-and-config
kk_derived_from:
  - >-
    https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview
  - 'https://www.drupal.org/docs/develop/drupal-apis/state-api'
  - 'https://www.drupal.org/project/key'
  - 'https://www.drupal.org/project/vault'
kk_relates_to:
  - map-drupal-security-patterns-by-context
  - practice-avoid-common-security-vulnerabilities
  - practice-define-config-entity-export-and-prefix-explicitly
kk_depends_on: []
kk_confidence: high
---
Secrets such as database credentials and API keys never go in PHP code or exported config. Read them at runtime from environment variables, uncommitted `settings.php` or `settings.local.php` overrides, or the Key module or a Vault-backed provider when the site already uses one (Vault for production if the site runs it).

Rotate with versioned or date-based key names, and audit access without logging values. A contrib module accepts secrets through settings overrides and keeps Key or Vault support optional; this alone does not justify a dependency on `key` or `vault` (see the contrib dependencies node).

<!-- kk:related:start -->
# Related

- Related: [map-drupal-security-patterns-by-context](../input-output/output-queries/map-drupal-security-patterns-by-context.md)
- Related: [practice-avoid-common-security-vulnerabilities](../input-output/output-queries/practice-avoid-common-security-vulnerabilities.md)
- Related: [practice-define-config-entity-export-and-prefix-explicitly](../../data-cache/storage-config/practice-define-config-entity-export-and-prefix-explicitly.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview](https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview)
[2] [https://www.drupal.org/docs/develop/drupal-apis/state-api](https://www.drupal.org/docs/develop/drupal-apis/state-api)
[3] [https://www.drupal.org/project/key](https://www.drupal.org/project/key)
[4] [https://www.drupal.org/project/vault](https://www.drupal.org/project/vault)
<!-- kk:citations:end -->
