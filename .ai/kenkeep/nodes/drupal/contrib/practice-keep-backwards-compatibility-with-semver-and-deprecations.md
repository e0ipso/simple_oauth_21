---
type: practice
title: Keep backwards compatibility with semver and deprecations
description: >-
  Contrib releases follow major.minor.patch; public API changes go through a
  deprecation with @trigger_error and a change record before removal.
tags:
  - contrib
  - releases
  - deprecation
  - compatibility
kk_schema_version: 3
kk_id: practice-keep-backwards-compatibility-with-semver-and-deprecations
kk_derived_from:
  - 'https://www.drupal.org/node/1015226'
  - >-
    https://www.drupal.org/about/core/policies/core-change-policies/drupal-deprecation-policy
  - >-
    https://www.drupal.org/about/core/policies/core-change-policies/how-to-deprecate
kk_relates_to:
  - practice-declare-a-tested-core-version-requirement-range
  - practice-use-update-hooks-for-schema-and-post-updates-for-data
  - practice-ship-environment-neutral-default-config-with-schema
kk_depends_on: []
kk_confidence: medium
---
Releases for Drupal 9+ only use semver tags, `{major}.{minor}.{patch}`; older projects may keep `8.x-*`. Develop on the `{major}.x` release branch, such as `2.x`, not `master`; the project version is independent of core's. Minor and patch releases must not break the public API; breaking changes wait for the next major.

Before changing or removing a public class, method, service, or hook, deprecate it and keep it working. Contrib versions are written `project:major.minor.patch`. Docblock: `@deprecated in mymodule:2.3.0 and is removed from mymodule:3.0.0. Use \Drupal\mymodule\NewThing instead.` plus `@see` with the change record URL. At the start of the backwards-compatibility path: `@trigger_error('... is deprecated in mymodule:2.3.0 and is removed from mymodule:3.0.0. Use ... instead. See https://www.drupal.org/node/...', E_USER_DEPRECATED);`; the `@` hides the notice, while test and development handlers still capture it. Remove deprecated code only in a later major.

Write a change record for each deprecation and each behavior change other code must react to, and link it from the message. Changes to stored data or active config also need an update hook.

<!-- kk:related:start -->
# Related

- Related: [practice-declare-a-tested-core-version-requirement-range](practice-declare-a-tested-core-version-requirement-range.md)
- Related: [practice-use-update-hooks-for-schema-and-post-updates-for-data](../tooling/practice-use-update-hooks-for-schema-and-post-updates-for-data.md)
- Related: [practice-ship-environment-neutral-default-config-with-schema](practice-ship-environment-neutral-default-config-with-schema.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/node/1015226](https://www.drupal.org/node/1015226)
[2] [https://www.drupal.org/about/core/policies/core-change-policies/drupal-deprecation-policy](https://www.drupal.org/about/core/policies/core-change-policies/drupal-deprecation-policy)
[3] [https://www.drupal.org/about/core/policies/core-change-policies/how-to-deprecate](https://www.drupal.org/about/core/policies/core-change-policies/how-to-deprecate)
<!-- kk:citations:end -->
