---
type: practice
title: Declare a core_version_requirement range you test
description: >-
  Contrib modules declare supported core versions in core_version_requirement,
  keep composer.json in line with it, and test the range in CI.
tags:
  - contrib
  - info-yml
  - compatibility
kk_schema_version: 3
kk_id: practice-declare-a-tested-core-version-requirement-range
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file
  - 'https://project.pages.drupalcode.org/gitlab_templates/info/variants/'
  - 'https://www.drupal.org/project/upgrade_status'
  - 'https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file'
kk_relates_to:
  - practice-use-the-drupalorg-gitlab-ci-templates
  - practice-keep-backwards-compatibility-with-semver-and-deprecations
  - practice-declare-dependencies-in-composer-and-info-yml
kk_depends_on: []
kk_confidence: high
---
Declare supported core versions in the required `core_version_requirement` key of `mymodule.info.yml`. It takes a Composer constraint, so a release can span majors: `core_version_requirement: ^10 || ^11`. Contrib modules usually need a range; single-codebase sites do not. If `composer.json` requires `drupal/core`, use the same range, or Composer can download a module Drupal cannot install.

Declare only versions CI tests. The drupal.org GitLab CI templates test current stable core by default; `OPT_IN_TEST_PREVIOUS_MAJOR: '1'` adds the latest previous-major release (`CORE_PREVIOUS_STABLE`), `OPT_IN_TEST_PREVIOUS_MINOR: '1'` the previous minor, `OPT_IN_TEST_NEXT_MINOR: '1'` the next minor, and `OPT_IN_TEST_NEXT_MAJOR: '1'` the next major's development branch when it exists. None tests the lowest minor of a major, so test a minimum such as `^10.3` separately.

Before adding the next major, remove the deprecated APIs it drops. Upgrade Status's `upgrade-status:analyze` exits with code 3 on next-major problems, so CI can fail on them.

<!-- kk:related:start -->
# Related

- Related: [practice-use-the-drupalorg-gitlab-ci-templates](practice-use-the-drupalorg-gitlab-ci-templates.md)
- Related: [practice-keep-backwards-compatibility-with-semver-and-deprecations](practice-keep-backwards-compatibility-with-semver-and-deprecations.md)
- Related: [practice-declare-dependencies-in-composer-and-info-yml](practice-declare-dependencies-in-composer-and-info-yml.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file](https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file)
[2] [https://project.pages.drupalcode.org/gitlab_templates/info/variants/](https://project.pages.drupalcode.org/gitlab_templates/info/variants/)
[3] [https://www.drupal.org/project/upgrade_status](https://www.drupal.org/project/upgrade_status)
[4] [https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file](https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file)
<!-- kk:citations:end -->
