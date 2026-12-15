---
type: practice
title: Use JSON-RPC for business logic when the project already uses it
description: >-
  In projects that already use the contrib JSON-RPC module, it is the documented
  fit for actions, workflows, batch operations, and other non-REST behavior.
tags:
  - http
  - jsonrpc
  - api
  - workflow
kk_schema_version: 3
kk_id: practice-use-jsonrpc-for-business-logic
kk_derived_from:
  - 'https://www.drupal.org/project/jsonrpc'
  - 'https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/jsonrpc.routing.yml'
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/modules/jsonrpc_discovery/jsonrpc_discovery.routing.yml
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php
  - >-
    https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php
kk_relates_to:
  - practice-guard-jsonrpc-entity-crud-access
  - practice-test-jsonrpc-through-handler-and-http
kk_depends_on: []
kk_confidence: medium
---
If the project already uses the contrib JSON-RPC module (`drupal/jsonrpc`), use it for business logic that does not fit REST, such as cache clearing, workflows, and batch operations; if the site also enables JSON:API, keep entity CRUD there. This alone does not justify a dependency on `jsonrpc` (see the contrib dependencies node).

It provides `/jsonrpc` (JSON-RPC 2.0 payloads, `Content-Type: application/json`), JSON Schema parameter validation, and batch requests; the `jsonrpc_discovery` submodule adds `/jsonrpc/methods`.

In 3.x, methods extend `JsonRpcMethodBase` with `#[JsonRpcMethod]`: an ID such as `mymodule.get_item`, usage text, and optional `JsonRpcParameterDefinition` parameters. Methods with parameters implement `execute(\Drupal\jsonrpc\JsonRpcObject\ParameterBag $params): mixed`; 2.x examples may use annotations. Key files: `src/MethodInterface.php`, `src/Attribute/JsonRpcMethod.php`, `src/JsonRpcObject/ParameterBag.php`, `src/Controller/HttpController.php`.

Report expected client failures as errors such as `Error::invalidParams()`, and declare permissions in method `access` metadata when possible.

<!-- kk:related:start -->
# Related

- Related: [practice-guard-jsonrpc-entity-crud-access](practice-guard-jsonrpc-entity-crud-access.md)
- Related: [practice-test-jsonrpc-through-handler-and-http](../quality/testing/practice-test-jsonrpc-through-handler-and-http.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/jsonrpc](https://www.drupal.org/project/jsonrpc)
[2] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/jsonrpc.routing.yml](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/jsonrpc.routing.yml)
[3] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/modules/jsonrpc_discovery/jsonrpc_discovery.routing.yml](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/modules/jsonrpc_discovery/jsonrpc_discovery.routing.yml)
[4] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php)
[5] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php)
[6] [https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php](https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php)
<!-- kk:citations:end -->
