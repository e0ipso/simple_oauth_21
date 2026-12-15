---
type: practice
title: Use the drupal.org GitLab CI templates
description: >-
  Contrib projects on drupal.org get phpcs, phpstan, cspell, phpunit and other
  jobs from one .gitlab-ci.yml copied from the gitlab_templates project.
tags:
  - contrib
  - ci
  - quality
kk_schema_version: 3
kk_id: practice-use-the-drupalorg-gitlab-ci-templates
kk_derived_from:
  - 'https://project.pages.drupalcode.org/gitlab_templates/'
  - 'https://project.pages.drupalcode.org/gitlab_templates/info/setup/'
  - 'https://project.pages.drupalcode.org/gitlab_templates/jobs/'
  - >-
    https://git.drupalcode.org/project/gitlab_templates/-/blob/main/gitlab-ci/template.gitlab-ci.yml
kk_relates_to:
  - practice-declare-a-tested-core-version-requirement-range
  - practice-quality-drupal-coding-standards
  - practice-develop-contrib-modules-with-ddev-drupal-contrib
kk_depends_on: []
kk_confidence: high
---
A contrib module on drupal.org uses the Drupal Association GitLab CI templates, not hand-written jobs. Add a root `.gitlab-ci.yml` by picking `template.gitlab-ci.yml` in the GitLab UI, or copy `gitlab-ci/template.gitlab-ci.yml` from the `gitlab_templates` project. It includes `include.drupalci.main.yml`, `include.drupalci.variables.yml`, and `include.drupalci.workflows.yml`.

Validation jobs: composer-lint, cspell, eslint, phpcs, phpstan, secret detection, stylelint. Testing jobs include phpunit, nightwatch, test-only changes, and upgrade status. phpcs and cspell run unless `SKIP_PHPCS` or `SKIP_CSPELL` is `'1'`; phpstan and phpunit run on current core (`OPT_IN_TEST_CURRENT`) unless `SKIP_PHPSTAN` or `SKIP_PHPUNIT` is `'1'`; upgrade status and secret detection run only when `RUN_JOB_UPGRADE_STATUS` or `RUN_JOB_SECRET_DETECTION` is `'1'`. `OPT_IN_TEST_*` adds core versions.

Skip a job only for a documented reason. Fix the code until jobs pass; never edit the included templates or skip a failing job for a green pipeline.

<!-- kk:related:start -->
# Related

- Related: [practice-declare-a-tested-core-version-requirement-range](practice-declare-a-tested-core-version-requirement-range.md)
- Related: [practice-quality-drupal-coding-standards](../quality/code-review-debugging/practice-quality-drupal-coding-standards.md)
- Related: [practice-develop-contrib-modules-with-ddev-drupal-contrib](practice-develop-contrib-modules-with-ddev-drupal-contrib.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://project.pages.drupalcode.org/gitlab_templates/](https://project.pages.drupalcode.org/gitlab_templates/)
[2] [https://project.pages.drupalcode.org/gitlab_templates/info/setup/](https://project.pages.drupalcode.org/gitlab_templates/info/setup/)
[3] [https://project.pages.drupalcode.org/gitlab_templates/jobs/](https://project.pages.drupalcode.org/gitlab_templates/jobs/)
[4] [https://git.drupalcode.org/project/gitlab_templates/-/blob/main/gitlab-ci/template.gitlab-ci.yml](https://git.drupalcode.org/project/gitlab_templates/-/blob/main/gitlab-ci/template.gitlab-ci.yml)
<!-- kk:citations:end -->
