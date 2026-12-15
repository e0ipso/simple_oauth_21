# kenkeep Index: drupal / quality / code-review-debugging

↑ Parent: [quality](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Alter and debug plugin definitions through managers**](practice-alter-and-debug-plugin-definitions-through-managers.md) to learn about: Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work. #drupal #plugins #debugging
- Open [**Use Drupal PHPCS and PHPStan for module quality**](practice-quality-drupal-coding-standards.md) to learn about: Custom and contrib Drupal module code should be checked with Drupal and DrupalPractice PHPCS standards plus PHPStan, preferably level 5 or higher for new code. #quality #drupal #phpcs #phpstan
- Open [**Keep debugging code out of commits**](practice-keep-debugging-code-out-of-commits.md) to learn about: Use Devel, Kint, logging, Xdebug, and Web Profiler for debugging, but remove debug code before committing. #debugging #workflow #ddev
- Open [**Review and finish generated Drupal code**](practice-review-and-finish-generated-drupal-code.md) to learn about: After Drush generation, review files, add logic and dependencies, rebuild cache, add tests, and run quality tools. #drush #generators #workflow

## Components (what exists)
_None yet._

## By topic

### #debugging
- Open [**Alter and debug plugin definitions through managers**](practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
- Open [**Keep debugging code out of commits**](practice-keep-debugging-code-out-of-commits.md) — Use Devel, Kint, logging, Xdebug, and Web Profiler for debugging, but remove debug code before committing.
### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #workflow
- Open [**Scope tests to the module**](../testing/practice-scope-tests-to-the-module.md) — Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI.
- Open [**Use CI on main as the test baseline**](../testing/practice-use-ci-on-main-as-the-test-baseline.md) — Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline.
- Open [**Treat moderation_state as the source of truth for moderated content**](../../processing/workflows/practice-processing-content-moderation-workflow-guidance.md) — Content Moderation extends Drupal publishing with workflow states and transitions; code should use moderation services and transition validation rather than setting status directly.
### #ddev
- Open [**Develop contrib modules locally with ddev-drupal-contrib**](../../contrib/practice-develop-contrib-modules-with-ddev-drupal-contrib.md) — The ddev-drupal-contrib add-on builds a Drupal site around a module checkout and runs many of the quality tools that drupal.org CI runs.
- Open [**Keep debugging code out of commits**](practice-keep-debugging-code-out-of-commits.md) — Use Devel, Kint, logging, Xdebug, and Web Profiler for debugging, but remove debug code before committing.
### #drush
- Open [**Define Drush commands with attributes and autowiring**](../../tooling/practice-define-drush-commands-with-attributes-and-autowiring.md) — Build Drush 13.7+/14 commands as Symfony Console classes with #\[AsCommand\], AutowireTrait, and constructor injection.
- Open [**Handle Drush command IO and failures explicitly**](../../tooling/practice-handle-drush-command-io-and-failures-explicitly.md) — Use Symfony or Drush output helpers, confirmations, structured rows, batches, validation, and exit codes for CLI behavior.
- Open [**Drupal Migrate API Reference**](../../tooling/map-drupal-migrate-api-reference.md) — Use migration YAML, process plugins, source plugins, and Drush commands to define and run Drupal migrations.
### #generators
- Open [**Review and finish generated Drupal code**](practice-review-and-finish-generated-drupal-code.md) — After Drush generation, review files, add logic and dependencies, rebuild cache, add tests, and run quality tools.
### #phpcs
- Open [**Use Drupal PHPCS and PHPStan for module quality**](practice-quality-drupal-coding-standards.md) — Custom and contrib Drupal module code should be checked with Drupal and DrupalPractice PHPCS standards plus PHPStan, preferably level 5 or higher for new code.
### #phpstan
- Open [**Use Drupal PHPCS and PHPStan for module quality**](practice-quality-drupal-coding-standards.md) — Custom and contrib Drupal module code should be checked with Drupal and DrupalPractice PHPCS standards plus PHPStan, preferably level 5 or higher for new code.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #quality
- Open [**Prefer Drupal integration tests**](../testing/practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](../testing/practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Use one test class with one test method per Drupal integration tier**](../testing/practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.