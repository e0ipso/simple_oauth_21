---
type: practice
title: Ship security fixes as discreet public PRs
description: >-
  No drupal.org security coverage: security fixes ship as normal public PRs
  whose text states the behavior change, not the attack.
tags:
  - security
  - disclosure
  - pull-requests
  - commits
kk_schema_version: 3
kk_id: practice-ship-security-fixes-as-discreet-public-prs
kk_derived_from:
  - 'e8759211-e47c-42b2-9be9-872255cd32af:practice:0'
kk_relates_to:
  - practice-keep-vulnerability-details-out-of-git-history
  - practice-write-security-tests-as-coverage-tests-not-exploits
kk_depends_on: []
kk_confidence: medium
---
simple_oauth_21 has no drupal.org security advisory coverage, so there is no Security Team process: security fixes ship as ordinary public GitHub pull requests. Keep them inconspicuous until users can upgrade:

- Split fixes into small, independent PRs per sub-module, each based on `main`, not one large hardening PR.
- Commit messages, PR titles and bodies, and code comments describe the behavior change (citing the RFC), not the attack. Avoid phrases such as "open redirect" or "consent bypass", and never name an audit, its finding IDs, or a paired private branch.
- Do not open or comment on public issues about a flaw that is not public.
- Push, merge, and release in one short window: a pushed branch in this public repository already discloses the fix.

<!-- kk:related:start -->
# Related

- Related: [practice-keep-vulnerability-details-out-of-git-history](practice-keep-vulnerability-details-out-of-git-history.md)
- Related: [practice-write-security-tests-as-coverage-tests-not-exploits](../../../quality/testing/practice-write-security-tests-as-coverage-tests-not-exploits.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] e8759211-e47c-42b2-9be9-872255cd32af:practice:0
<!-- kk:citations:end -->
