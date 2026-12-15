---
type: practice
title: Secure every API endpoint before processing
description: >-
  Authenticate, authorize, validate, rate limit, and avoid exposing internals in
  API responses.
tags:
  - security
  - api
  - validation
  - auth
kk_schema_version: 3
kk_id: practice-secure-api-endpoints
kk_derived_from:
  - 'https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal'
  - >-
    https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes
  - 'https://www.drupal.org/docs/develop/security/cross-site-request-forgery'
kk_relates_to:
  - practice-validate-input-server-side
  - map-drupal-security-patterns-by-context
  - map-search-api-concepts-and-extension-points
kk_depends_on: []
kk_confidence: high
---
Authenticate the caller and authorize the requested resource before processing. Compare tokens with `hash_equals()`, and return consistent errors where revealing existence allows enumeration.

Validate JSON bodies, required fields, types, and formats before use. Rate limit per IP, user, or endpoint as appropriate.

Expose only public fields, never internal status or debug data. Set security headers, use no-store caching for sensitive data, allowlist CORS origins explicitly, and log access and failures without sensitive values.

<!-- kk:related:start -->
# Related

- Related: [practice-validate-input-server-side](../security/input-output/input-files/practice-validate-input-server-side.md)
- Related: [map-drupal-security-patterns-by-context](../security/input-output/output-queries/map-drupal-security-patterns-by-context.md)
- Related: [map-search-api-concepts-and-extension-points](../content-model/media-seo-search/map-search-api-concepts-and-extension-points.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal](https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal)
[2] [https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes](https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes)
[3] [https://www.drupal.org/docs/develop/security/cross-site-request-forgery](https://www.drupal.org/docs/develop/security/cross-site-request-forgery)
<!-- kk:citations:end -->
