---
type: practice
title: Scope tests to the module
description: >-
  Run PHPUnit against the module path or one tier directory, and leave full-
  suite runs to CI.
tags:
  - testing
  - phpunit
  - workflow
kk_schema_version: 3
kk_id: practice-scope-tests-to-the-module
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests
  - 'https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal'
  - 'https://github.com/ddev/ddev-drupal-contrib'
kk_relates_to:
  - practice-quality-prefer-drupal-integration-tests
  - practice-processing-content-moderation-workflow-guidance
  - practice-keep-debugging-code-out-of-commits
kk_depends_on: []
kk_confidence: high
---
Locally, run PHPUnit on the module under test, not the whole collection: `vendor/bin/phpunit <module-path>`, such as `web/modules/custom/mymodule` or `web/modules/contrib/mymodule`; in a ddev-drupal-contrib checkout, `ddev phpunit`. For one tier, pass its directory, such as `<module-path>/tests/src/Kernel`. Do not combine `--testsuite` with a path; PHPUnit then ignores `--testsuite`.

Use `--filter` for one test or method, `--stop-on-failure` while fixing, and `--coverage-html reports/` for coverage. Full-suite runs belong in CI, release validation, and core-wide regression checks.

<!-- kk:related:start -->
# Related

- Related: [practice-quality-prefer-drupal-integration-tests](practice-quality-prefer-drupal-integration-tests.md)
- Related: [practice-processing-content-moderation-workflow-guidance](../../processing/workflows/practice-processing-content-moderation-workflow-guidance.md)
- Related: [practice-keep-debugging-code-out-of-commits](../code-review-debugging/practice-keep-debugging-code-out-of-commits.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests)
[2] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal)
[3] [https://github.com/ddev/ddev-drupal-contrib](https://github.com/ddev/ddev-drupal-contrib)
<!-- kk:citations:end -->
