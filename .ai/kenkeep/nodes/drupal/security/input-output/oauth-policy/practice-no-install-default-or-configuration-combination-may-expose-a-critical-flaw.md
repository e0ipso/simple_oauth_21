---
type: practice
title: No install default or configuration combination may expose a critical flaw
description: >-
  Install defaults must be secure, and no combination of module settings or
  enabled sub-modules may expose a critical flaw.
tags:
  - security
  - configuration
  - defaults
kk_schema_version: 3
kk_id: >-
  practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw
kk_derived_from:
  - '9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:4'
kk_relates_to:
  - >-
    practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
  - practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module
kk_depends_on: []
kk_confidence: medium
---
A site that enables the modules with default configuration must be safe, and no combination of settings or enabled sub-modules may expose a critical flaw. Evaluate security with the full ecosystem, with each sub-module alone, and across setting combinations.

Rationale: this code targets inclusion in `simple_oauth` and, through it, Drupal CMS, so a weak default reaches many sites that never review it.

<!-- kk:related:start -->
# Related

- Related: [practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md)
- Related: [practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module](practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:4
<!-- kk:citations:end -->
