---
type: practice
title: Return cacheable AccessResult decisions
description: >-
  Access checks and entity access handlers return AccessResult objects with
  matching cache metadata, and stay neutral unless they decide.
tags:
  - security
  - access
  - cache
  - drupal
kk_schema_version: 3
kk_id: practice-return-cacheable-access-results
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21AccessResult.php/class/AccessResult/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityAccessControlHandler.php/class/EntityAccessControlHandler/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_FORM_ID_alter/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/function/hook_entity_access/11.x
kk_relates_to:
  - practice-route-access-requirements-and-cacheability
  - map-drupal-security-patterns-by-context
  - practice-prefer-entity-query-for-entity-retrieval
  - map-drupal-entity-form-bases
  - map-drupal-form-building-patterns
kk_depends_on: []
kk_confidence: medium
---
Make access decisions with `AccessResult`: `allowed()`, `forbidden()`, `neutral()`, `allowedIf()`, and permission helpers.

Each result carries cache metadata for its inputs: `cachePerPermissions()` for permission decisions, `cachePerUser()` for owner decisions, URL contexts, and the entity as a dependency when its state matters. A missing context caches a stale decision, which is a security bug.

Entity access handlers implement `checkAccess()` and `checkCreateAccess()`; prefer them, or entity-type-specific hooks, over broad `hook_entity_access()`. Return `neutral()` when not deciding, and `forbidden()` only for a final denial. Entity queries call `accessCheck(TRUE)`; pass TRUE as the third argument of entity `access()` to get cache metadata.

In an entity list builder, `parent::buildHeader()` and `parent::buildRow()` add the operations column.

<!-- kk:related:start -->
# Related

- Related: [practice-route-access-requirements-and-cacheability](practice-route-access-requirements-and-cacheability.md)
- Related: [map-drupal-security-patterns-by-context](../input-output/output-queries/map-drupal-security-patterns-by-context.md)
- Related: [practice-prefer-entity-query-for-entity-retrieval](../../content-model/entities-fields/practice-prefer-entity-query-for-entity-retrieval.md)
- Related: [map-drupal-entity-form-bases](../../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [map-drupal-form-building-patterns](../../presentation/forms/map-drupal-form-building-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21AccessResult.php/class/AccessResult/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21AccessResult.php/class/AccessResult/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityAccessControlHandler.php/class/EntityAccessControlHandler/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityAccessControlHandler.php/class/EntityAccessControlHandler/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x)
[5] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_FORM_ID_alter/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_FORM_ID_alter/11.x)
[6] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x)
[7] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/function/hook_entity_access/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/function/hook_entity_access/11.x)
<!-- kk:citations:end -->
