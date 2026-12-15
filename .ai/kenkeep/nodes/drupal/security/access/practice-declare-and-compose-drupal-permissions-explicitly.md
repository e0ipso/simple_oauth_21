---
type: practice
title: Declare and compose Drupal permissions explicitly
description: >-
  Define static or dynamic permissions and use route requirement syntax
  carefully for OR and AND checks.
tags:
  - drupal
  - permissions
  - access
kk_schema_version: 3
kk_id: practice-declare-and-compose-drupal-permissions-explicitly
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes'
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21user%21src%21PermissionHandler.php/class/PermissionHandler/11.x
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/user_api/11.x'
kk_relates_to:
  - practice-route-access-requirements-and-cacheability
  - practice-prefer-entity-query-for-entity-retrieval
  - practice-return-cacheable-access-results
kk_depends_on: []
kk_confidence: medium
---
Declare static permissions in `mymodule.permissions.yml` and generate dynamic ones with `permission_callbacks`. Mark dangerous admin permissions `restrict access: true` so the UI warns.

Check programmatically with `hasPermission()` on the account.

<!-- kk:related:start -->
# Related

- Related: [practice-route-access-requirements-and-cacheability](practice-route-access-requirements-and-cacheability.md)
- Related: [practice-prefer-entity-query-for-entity-retrieval](../../content-model/entities-fields/practice-prefer-entity-query-for-entity-retrieval.md)
- Related: [practice-return-cacheable-access-results](practice-return-cacheable-access-results.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes](https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes)
[2] [https://api.drupal.org/api/drupal/core%21modules%21user%21src%21PermissionHandler.php/class/PermissionHandler/11.x](https://api.drupal.org/api/drupal/core%21modules%21user%21src%21PermissionHandler.php/class/PermissionHandler/11.x)
[3] [https://api.drupal.org/api/drupal/core%21core.api.php/group/user_api/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/user_api/11.x)
<!-- kk:citations:end -->
