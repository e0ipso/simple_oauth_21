---
type: practice
title: Declare contrib dependencies in composer.json and .info.yml
description: >-
  A contrib module lists module dependencies as project:module in .info.yml,
  requires contrib projects as drupal/<project> in composer.json, and adds no
  dependency it does not need.
tags:
  - contrib
  - composer
  - dependencies
  - info-yml
kk_schema_version: 3
kk_id: practice-declare-dependencies-in-composer-and-info-yml
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file
  - 'https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file'
kk_relates_to:
  - practice-declare-a-tested-core-version-requirement-range
  - practice-patch-other-projects-with-composer-patches
  - practice-use-jsonrpc-for-business-logic
kk_depends_on: []
kk_confidence: high
---
List each required module under `dependencies` in `mymodule.info.yml` as `{project}:{module}`, using the drupal.org project name. Core modules use `drupal`, such as `drupal:views`, and need no Composer entry. A contrib module such as `jsonrpc:jsonrpc` also goes in `composer.json` as `drupal/jsonrpc` with a version constraint: `.info.yml` makes Drupal enable it, `composer.json` makes Composer download it, and neither replaces the other. Packagist libraries go in `composer.json` too. Use package type `drupal-module`; drupal.org requires a `composer.json` for a module with dependencies and automated tests.

Every dependency is imposed on every site, so add one only when the module's own feature cannot work without it. A node that says "use X for Y" describes a site choice, not a reason to depend on X. Composer cannot make `require` conditional, so for an optional integration use a submodule whose `.info.yml` declares the dependency, or check `moduleHandler->moduleExists()` at run time; the site downloads the other project if it wants the integration.

<!-- kk:related:start -->
# Related

- Related: [practice-declare-a-tested-core-version-requirement-range](practice-declare-a-tested-core-version-requirement-range.md)
- Related: [practice-patch-other-projects-with-composer-patches](practice-patch-other-projects-with-composer-patches.md)
- Related: [practice-use-jsonrpc-for-business-logic](../apis/practice-use-jsonrpc-for-business-logic.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file](https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file)
[2] [https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file](https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file)
<!-- kk:citations:end -->
