---
type: practice
title: Guard and validate JSON-RPC methods
description: >-
  JSON-RPC methods combine permission metadata with runtime access checks,
  validate before mutating, and return standard errors.
tags:
  - http
  - jsonrpc
  - crud
  - access
kk_schema_version: 3
kk_id: practice-guard-jsonrpc-entity-crud-access
kk_derived_from:
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Exception/JsonRpcException.php
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php
kk_relates_to:
  - practice-use-jsonrpc-for-business-logic
  - practice-test-jsonrpc-through-handler-and-http
  - practice-use-jsonapi-for-entity-crud
kk_depends_on: []
kk_confidence: medium
---
Combine method-level `access` metadata for coarse permissions with runtime checks: `$entity->access('update')` or `$entity->access('delete')` before mutations, `accessCheck(TRUE)` on entity queries, per-item access in batches, and current-user comparisons for own-profile methods.

Validate inside the method before mutating state: entity existence and bundle, state-machine transitions, batch limits such as a maximum item count, and uploaded file extensions and decoded size. Dispatch domain events after successful state changes. Return stable identifiers such as `nid` and `uuid` after creation, and paginate lists with explicit `page` and `limit` parameters.

Use `JsonRpcException::fromError()` with standard `Error` objects for client-visible failures. Wrap storage and unexpected exceptions: log the details and return an internal JSON-RPC error, never raw exception details.

<!-- kk:related:start -->
# Related

- Related: [practice-use-jsonrpc-for-business-logic](practice-use-jsonrpc-for-business-logic.md)
- Related: [practice-test-jsonrpc-through-handler-and-http](../quality/testing/practice-test-jsonrpc-through-handler-and-http.md)
- Related: [practice-use-jsonapi-for-entity-crud](practice-use-jsonapi-for-entity-crud.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x)
[4] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Exception/JsonRpcException.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Exception/JsonRpcException.php)
[5] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php)
[6] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php)
<!-- kk:citations:end -->
