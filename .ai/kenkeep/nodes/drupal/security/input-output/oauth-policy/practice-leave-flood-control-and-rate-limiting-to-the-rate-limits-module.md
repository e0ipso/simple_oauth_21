---
type: practice
title: Leave flood control and rate limiting to the rate_limits module
description: >-
  This module does not own flood control or rate limiting. Recommend the
  rate_limits module; do not file tickets or build limits here.
tags:
  - security
  - rate-limiting
  - scope
kk_schema_version: 3
kk_id: practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module
kk_derived_from:
  - '9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:0'
kk_relates_to:
  - >-
    practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
  - >-
    practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw
kk_depends_on: []
kk_confidence: high
---
Flood control and rate limiting are out of scope for this ecosystem. Request volume against any endpoint (client registration, device authorization, secret guessing) is not a security finding, ticket, or feature here; recommend the `rate_limits` contrib module.

<!-- kk:related:start -->
# Related

- Related: [practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md)
- Related: [practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw](practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:0
<!-- kk:citations:end -->
