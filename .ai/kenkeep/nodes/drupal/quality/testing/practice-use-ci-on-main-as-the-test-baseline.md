---
type: practice
title: Use CI on main as the test baseline
description: >-
  Do not run the full suite on unchanged code before a change. A green CI run on
  main is the baseline.
tags:
  - testing
  - ci
  - workflow
kk_schema_version: 3
kk_id: practice-use-ci-on-main-as-the-test-baseline
kk_derived_from:
  - 'a49175bf-248a-45b4-801d-62bb499f1b5f:practice:0'
kk_relates_to:
  - practice-scope-tests-to-the-module
kk_depends_on: []
kk_confidence: medium
---
Do not run the whole suite on unchanged code before a change to record existing failures. The CI result on `main` is the baseline: start the work, then run the tests that cover the change.

Rationale: the full suite is slow locally, and CI on `main` already separates existing failures from new ones.

<!-- kk:related:start -->
# Related

- Related: [practice-scope-tests-to-the-module](practice-scope-tests-to-the-module.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] a49175bf-248a-45b4-801d-62bb499f1b5f:practice:0
<!-- kk:citations:end -->
