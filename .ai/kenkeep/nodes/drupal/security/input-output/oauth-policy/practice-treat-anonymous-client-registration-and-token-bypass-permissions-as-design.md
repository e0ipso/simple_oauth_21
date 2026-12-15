---
type: practice
title: Treat anonymous client registration and token bypass permissions as design
description: >-
  Anonymous registration at /oauth/register and the token bypass permissions are
  accepted design, not security findings.
tags:
  - security
  - client-registration
  - permissions
kk_schema_version: 3
kk_id: >-
  practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
kk_derived_from:
  - '9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:3'
kk_relates_to:
  - practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module
  - >-
    practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw
  - map-registrationtype-enum-and-the-registration-type-consumer-field
kk_depends_on: []
kk_confidence: medium
---
By design, and not security findings:

- Anonymous dynamic client registration at `/oauth/register`.
- The `bypass token revocation restrictions` and `bypass token introspection restrictions` permissions of `simple_oauth_server_metadata`, whose descriptions document their effect.

Abuse they enable is still in scope; for example, a client name or redirect URI crafted to phish users on the consent screen is a finding. Request volume is not (see the rate limiting rule).

<!-- kk:related:start -->
# Related

- Related: [practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module](practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md)
- Related: [practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw](practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md)
- Related: [map-registrationtype-enum-and-the-registration-type-consumer-field](map-registrationtype-enum-and-the-registration-type-consumer-field.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:3
<!-- kk:citations:end -->
