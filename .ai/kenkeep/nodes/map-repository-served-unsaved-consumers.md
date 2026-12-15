---
type: map
title: Repository-served (unsaved) consumers
description: >-
  simple_oauth.repositories.client can be decorated to serve consumers that are
  never saved; storage lookups by client_id miss them.
tags:
  - consumers
  - client-repository
  - simple-oauth
  - integration
kk_schema_version: 3
kk_id: map-repository-served-unsaved-consumers
kk_derived_from:
  - 'e8759211-e47c-42b2-9be9-872255cd32af:map:0'
kk_relates_to:
  - map-registrationtype-enum-and-the-registration-type-consumer-field
kk_depends_on: []
kk_confidence: medium
---
The League client repository `simple_oauth.repositories.client` is a decoration seam. A decorator, such as the Simple OAuth Consumer Plugin project, can serve a `Consumer` entity that is never saved: no entity ID, no stored `secret`, its own `validateClient()`. Tokens issued to it have an empty `client` reference and only a stored `client_id`.

Code that loads consumers from storage (`loadByProperties(['client_id' => ...])`) or reads stored consumer fields misses these clients. Follow upstream `SimpleOauthAuthenticationProvider::getClient()`: the token's stored `client_id` decides ownership, and the repository (`getClientEntity($client_id)->getDrupalEntity()`) decides whether the client exists and is enabled. Check secrets through the repository's `validateClient()`, as the token endpoint does.

Verify changes here with a Kernel test whose stub repository never saves its consumer.

<!-- kk:related:start -->
# Related

- Related: [map-registrationtype-enum-and-the-registration-type-consumer-field](drupal/security/input-output/oauth-policy/map-registrationtype-enum-and-the-registration-type-consumer-field.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] e8759211-e47c-42b2-9be9-872255cd32af:map:0
<!-- kk:citations:end -->
