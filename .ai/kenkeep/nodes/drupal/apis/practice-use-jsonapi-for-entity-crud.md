---
type: practice
title: 'Use JSON:API for entity CRUD when the site enables it'
description: >-
  When the site enables core JSON:API, it exposes entity collection, item,
  relationship, upload, filter, include, sort, and pagination endpoints.
tags:
  - http
  - jsonapi
  - entities
  - crud
kk_schema_version: 3
kk_id: practice-use-jsonapi-for-entity-crud
kk_derived_from:
  - >-
    https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21jsonapi.api.php/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21src%21Routing%21Routes.php/class/Routes/11.x
  - 'https://www.drupal.org/project/jsonapi_extras'
kk_relates_to:
  - practice-guard-jsonrpc-entity-crud-access
  - map-drupal-entity-form-bases
  - practice-use-jsonrpc-for-business-logic
kk_depends_on: []
kk_confidence: high
---
If the site already enables core JSON:API, use it for entity CRUD at `/jsonapi/{entity_type}/{bundle}` and `/jsonapi/{entity_type}/{bundle}/{uuid}`: GET, POST, PATCH, DELETE, plus relationship endpoints to read, add, replace, and remove related resources.

Item paths use UUIDs, not IDs. Writes send `Content-Type: application/vnd.api+json`; file uploads use `application/octet-stream`. Control filter access with `hook_jsonapi_entity_filter_access()`, `hook_jsonapi_ENTITY_TYPE_filter_access()`, or `hook_jsonapi_entity_field_filter_access()`. JSON:API Extras adds custom paths, disabled resources, field aliases, and enhancers.

JSON:API exposes entities without module code, so a contrib module never needs it for that. This alone does not justify a dependency on `jsonapi` or `jsonapi_extras` (see the contrib dependencies node).

<!-- kk:related:start -->
# Related

- Related: [practice-guard-jsonrpc-entity-crud-access](practice-guard-jsonrpc-entity-crud-access.md)
- Related: [map-drupal-entity-form-bases](../presentation/forms/map-drupal-entity-form-bases.md)
- Related: [practice-use-jsonrpc-for-business-logic](practice-use-jsonrpc-for-business-logic.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module)
[2] [https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21jsonapi.api.php/11.x](https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21jsonapi.api.php/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21src%21Routing%21Routes.php/class/Routes/11.x](https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21src%21Routing%21Routes.php/class/Routes/11.x)
[4] [https://www.drupal.org/project/jsonapi_extras](https://www.drupal.org/project/jsonapi_extras)
<!-- kk:citations:end -->
