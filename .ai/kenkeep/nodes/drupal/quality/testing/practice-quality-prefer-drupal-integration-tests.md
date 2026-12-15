---
type: practice
title: Prefer Drupal integration tests
description: >-
  Test behavior the way a site uses it with Functional or FunctionalJavascript
  tests by default; use Unit or Kernel tests only when the behavior is well
  scoped to that tier.
tags:
  - quality
  - testing
  - drupal
  - phpunit
kk_schema_version: 3
kk_id: practice-quality-prefer-drupal-integration-tests
kk_derived_from:
  - 'https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal'
  - >-
    https://www.drupal.org/docs/develop/automated-testing/types-of-tests-in-drupal
  - >-
    https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests
  - 'https://github.com/ddev/ddev-drupal-contrib'
  - >-
    https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/functional-tests
  - >-
    https://api.drupal.org/api/drupal/core%21tests%21Drupal%21Tests%21BrowserTestBase.php/class/BrowserTestBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21tests%21Drupal%21FunctionalJavascriptTests%21WebDriverTestBase.php/class/WebDriverTestBase/11.x
  - >-
    https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/unit-tests
  - >-
    https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/kernel-tests
kk_relates_to:
  - practice-quality-budget-test-assertions
  - practice-quality-one-test-class-one-method-per-tier
  - practice-quality-drupal-coding-standards
  - practice-scope-tests-to-the-module
kk_depends_on: []
kk_confidence: high
---
Default to a Functional test that exercises behavior the way a site uses it. Use another tier only when the behavior is well scoped to it:

| Tier | Base class | Use it when |
| --- | --- | --- |
| Unit | `UnitTestCase` | Self-contained logic; mock collaborators such as a config factory. No bootstrap, database, or real services. |
| Kernel | `KernelTestBase` | A service needs the database, entities, config schema, or the container. |
| Functional | `BrowserTestBase` | Default: routes, forms, access, rendered output, subsystems working together. |
| FunctionalJavascript | `WebDriverTestBase` | Behavior needs JavaScript (AJAX forms, dynamic UI, client-side validation); adds a browser driver's cost. |

Functional tests install a full site: set `$defaultTheme`, list only needed modules, log in users with the needed permissions, use `drupalGet()` and `submitForm()`, and assert status codes, text, elements, and field values through `assertSession()`. Kernel tests declare modules, call `parent::setUp()`, then `installEntitySchema()` and `installConfig()`.

Kernel and the browser tiers install Drupal per test method and per data provider row, so they are expensive: data providers only in Unit tests (for example an input matrix or state transitions), useful assertions only, one environment per class.

<!-- kk:related:start -->
# Related

- Related: [practice-quality-budget-test-assertions](practice-quality-budget-test-assertions.md)
- Related: [practice-quality-one-test-class-one-method-per-tier](practice-quality-one-test-class-one-method-per-tier.md)
- Related: [practice-quality-drupal-coding-standards](../code-review-debugging/practice-quality-drupal-coding-standards.md)
- Related: [practice-scope-tests-to-the-module](practice-scope-tests-to-the-module.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal)
[2] [https://www.drupal.org/docs/develop/automated-testing/types-of-tests-in-drupal](https://www.drupal.org/docs/develop/automated-testing/types-of-tests-in-drupal)
[3] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests)
[4] [https://github.com/ddev/ddev-drupal-contrib](https://github.com/ddev/ddev-drupal-contrib)
[5] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/functional-tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/functional-tests)
[6] [https://api.drupal.org/api/drupal/core%21tests%21Drupal%21Tests%21BrowserTestBase.php/class/BrowserTestBase/11.x](https://api.drupal.org/api/drupal/core%21tests%21Drupal%21Tests%21BrowserTestBase.php/class/BrowserTestBase/11.x)
[7] [https://api.drupal.org/api/drupal/core%21tests%21Drupal%21FunctionalJavascriptTests%21WebDriverTestBase.php/class/WebDriverTestBase/11.x](https://api.drupal.org/api/drupal/core%21tests%21Drupal%21FunctionalJavascriptTests%21WebDriverTestBase.php/class/WebDriverTestBase/11.x)
[8] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/unit-tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/unit-tests)
[9] [https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/kernel-tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/kernel-tests)
<!-- kk:citations:end -->
