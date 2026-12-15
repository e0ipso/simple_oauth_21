---
type: practice
title: Test JSON-RPC through handler and HTTP paths
description: >-
  JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks,
  batch requests, and error responses.
tags:
  - http
  - jsonrpc
  - testing
kk_schema_version: 3
kk_id: practice-test-jsonrpc-through-handler-and-http
kk_derived_from:
  - 'https://www.drupal.org/project/jsonrpc'
  - 'https://www.jsonrpc.org/specification'
kk_relates_to:
  - practice-use-jsonrpc-for-business-logic
  - practice-guard-jsonrpc-entity-crud-access
kk_depends_on: []
kk_confidence: medium
---
For the contrib JSON-RPC module, Kernel-test methods by enabling `jsonrpc` and the owning module, installing needed schemas and config, setting the current user, and sending JSON-RPC bodies to the `jsonrpc.handler` service. Assert `result` payloads on success and `error` payloads for unauthorized or invalid requests.

Add Functional coverage of `/jsonrpc` when transport matters, with authenticated POSTs using `Content-Type: application/json`. Cover mocked dependencies in direct execution, batch requests keeping their IDs, invalid params (`-32602`), and unknown methods (`-32601`).

<!-- kk:related:start -->
# Related

- Related: [practice-use-jsonrpc-for-business-logic](../../apis/practice-use-jsonrpc-for-business-logic.md)
- Related: [practice-guard-jsonrpc-entity-crud-access](../../apis/practice-guard-jsonrpc-entity-crud-access.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/jsonrpc](https://www.drupal.org/project/jsonrpc)
[2] [https://www.jsonrpc.org/specification](https://www.jsonrpc.org/specification)
<!-- kk:citations:end -->
