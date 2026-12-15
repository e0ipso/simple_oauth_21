# kenkeep Index: drupal / contrib

↑ Parent: [drupal](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Ship environment-neutral default config with a schema**](practice-ship-environment-neutral-default-config-with-schema.md) to learn about: A contrib module puts default configuration in config/install, with values that suit any site and a schema entry for every key. #contrib #config #schema
- Open [**Declare a core_version_requirement range you test**](practice-declare-a-tested-core-version-requirement-range.md) to learn about: Contrib modules declare supported core versions in core_version_requirement, keep composer.json in line with it, and test the range in CI. #contrib #info-yml #compatibility
- Open [**Declare contrib dependencies in composer.json and .info.yml**](practice-declare-dependencies-in-composer-and-info-yml.md) to learn about: A contrib module lists module dependencies as project:module in .info.yml, requires contrib projects as drupal/<project> in composer.json, and adds no dependency it does not need. #contrib #composer #dependencies #info-yml
- Open [**Use the drupal.org GitLab CI templates**](practice-use-the-drupalorg-gitlab-ci-templates.md) to learn about: Contrib projects on drupal.org get phpcs, phpstan, cspell, phpunit and other jobs from one .gitlab-ci.yml copied from the gitlab_templates project. #contrib #ci #quality
- Open [**Keep backwards compatibility with semver and deprecations**](practice-keep-backwards-compatibility-with-semver-and-deprecations.md) to learn about: Contrib releases follow major.minor.patch; public API changes go through a deprecation with @trigger_error and a change record before removal. #contrib #releases #deprecation #compatibility
- Open [**Develop contrib modules locally with ddev-drupal-contrib**](practice-develop-contrib-modules-with-ddev-drupal-contrib.md) to learn about: The ddev-drupal-contrib add-on builds a Drupal site around a module checkout and runs many of the quality tools that drupal.org CI runs. #contrib #ddev #testing
- Open [**Patch other projects with composer-patches, never in place**](practice-patch-other-projects-with-composer-patches.md) to learn about: Fix a bug in core or another contrib project with an upstream issue and a patch applied by cweagans/composer-patches, not by editing vendor code. #contrib #composer #patches

## Components (what exists)
_None yet._

## By topic

### #contrib
- Open [**Declare a core_version_requirement range you test**](practice-declare-a-tested-core-version-requirement-range.md) — Contrib modules declare supported core versions in core_version_requirement, keep composer.json in line with it, and test the range in CI.
- Open [**Declare contrib dependencies in composer.json and .info.yml**](practice-declare-dependencies-in-composer-and-info-yml.md) — A contrib module lists module dependencies as project:module in .info.yml, requires contrib projects as drupal/<project> in composer.json, and adds no dependency it does not need.
- Open [**Patch other projects with composer-patches, never in place**](practice-patch-other-projects-with-composer-patches.md) — Fix a bug in core or another contrib project with an upstream issue and a patch applied by cweagans/composer-patches, not by editing vendor code.
### #compatibility
- Open [**Declare a core_version_requirement range you test**](practice-declare-a-tested-core-version-requirement-range.md) — Contrib modules declare supported core versions in core_version_requirement, keep composer.json in line with it, and test the range in CI.
- Open [**Keep backwards compatibility with semver and deprecations**](practice-keep-backwards-compatibility-with-semver-and-deprecations.md) — Contrib releases follow major.minor.patch; public API changes go through a deprecation with @trigger_error and a change record before removal.
### #composer
- Open [**Declare contrib dependencies in composer.json and .info.yml**](practice-declare-dependencies-in-composer-and-info-yml.md) — A contrib module lists module dependencies as project:module in .info.yml, requires contrib projects as drupal/<project> in composer.json, and adds no dependency it does not need.
- Open [**Patch other projects with composer-patches, never in place**](practice-patch-other-projects-with-composer-patches.md) — Fix a bug in core or another contrib project with an upstream issue and a patch applied by cweagans/composer-patches, not by editing vendor code.
### #info-yml
- Open [**Declare a core_version_requirement range you test**](practice-declare-a-tested-core-version-requirement-range.md) — Contrib modules declare supported core versions in core_version_requirement, keep composer.json in line with it, and test the range in CI.
- Open [**Declare contrib dependencies in composer.json and .info.yml**](practice-declare-dependencies-in-composer-and-info-yml.md) — A contrib module lists module dependencies as project:module in .info.yml, requires contrib projects as drupal/<project> in composer.json, and adds no dependency it does not need.
### #ci
- Open [**Use the drupal.org GitLab CI templates**](practice-use-the-drupalorg-gitlab-ci-templates.md) — Contrib projects on drupal.org get phpcs, phpstan, cspell, phpunit and other jobs from one .gitlab-ci.yml copied from the gitlab_templates project.
- Open [**Use CI on main as the test baseline**](../quality/testing/practice-use-ci-on-main-as-the-test-baseline.md) — Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline.
### #config
- Open [**Define config entity export and prefix explicitly**](../data-cache/storage-config/practice-define-config-entity-export-and-prefix-explicitly.md) — Config entities need config_export for persisted properties and config_prefix for generated filenames.
- Open [**Prefer #config_target for settings forms**](../data-cache/storage-config/practice-prefer-config-target-for-settings-forms.md) — Use #config_target on Drupal 10.2+ settings forms instead of manual config load/save boilerplate.
- Open [**Keep secrets out of code and exported config**](../security/data-secrets/practice-keep-secrets-out-of-code-and-config.md) — Read secrets from environment variables, settings overrides, or a secret store the site already runs, never from committed code or config.
### #ddev
- Open [**Develop contrib modules locally with ddev-drupal-contrib**](practice-develop-contrib-modules-with-ddev-drupal-contrib.md) — The ddev-drupal-contrib add-on builds a Drupal site around a module checkout and runs many of the quality tools that drupal.org CI runs.
- Open [**Keep debugging code out of commits**](../quality/code-review-debugging/practice-keep-debugging-code-out-of-commits.md) — Use Devel, Kint, logging, Xdebug, and Web Profiler for debugging, but remove debug code before committing.
### #dependencies
- Open [**Declare contrib dependencies in composer.json and .info.yml**](practice-declare-dependencies-in-composer-and-info-yml.md) — A contrib module lists module dependencies as project:module in .info.yml, requires contrib projects as drupal/<project> in composer.json, and adds no dependency it does not need.
### #deprecation
- Open [**Keep backwards compatibility with semver and deprecations**](practice-keep-backwards-compatibility-with-semver-and-deprecations.md) — Contrib releases follow major.minor.patch; public API changes go through a deprecation with @trigger_error and a change record before removal.
### #patches
- Open [**Patch other projects with composer-patches, never in place**](practice-patch-other-projects-with-composer-patches.md) — Fix a bug in core or another contrib project with an upstream issue and a patch applied by cweagans/composer-patches, not by editing vendor code.
### #quality
- Open [**Prefer Drupal integration tests**](../quality/testing/practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](../quality/testing/practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Use one test class with one test method per Drupal integration tier**](../quality/testing/practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.
### #releases
- Open [**Keep backwards compatibility with semver and deprecations**](practice-keep-backwards-compatibility-with-semver-and-deprecations.md) — Contrib releases follow major.minor.patch; public API changes go through a deprecation with @trigger_error and a change record before removal.
### #schema
- Open [**Ship environment-neutral default config with a schema**](practice-ship-environment-neutral-default-config-with-schema.md) — A contrib module puts default configuration in config/install, with values that suit any site and a schema entry for every key.
- Open [**Use install hooks at install time and update hooks after release**](../tooling/practice-use-update-hooks-for-schema-and-post-updates-for-data.md) — Install hooks do install-time setup; after a release, schema changes go in hook_update_N and data changes in named post updates.
### #testing
- Open [**Prefer Drupal integration tests**](../quality/testing/practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](../quality/testing/practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Scope tests to the module**](../quality/testing/practice-scope-tests-to-the-module.md) — Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI.