# kenkeep Index: drupal / quality / testing

↑ Parent: [quality](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Prefer Drupal integration tests**](practice-quality-prefer-drupal-integration-tests.md) to learn about: Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier. #quality #testing #drupal #phpunit
- Open [**Make every test assertion pay for itself**](practice-quality-budget-test-assertions.md) to learn about: Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency. #quality #testing #drupal #phpunit
- Open [**Scope tests to the module**](practice-scope-tests-to-the-module.md) to learn about: Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI. #testing #phpunit #workflow
- Open [**Test JSON-RPC through handler and HTTP paths**](practice-test-jsonrpc-through-handler-and-http.md) to learn about: JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks, batch requests, and error responses. #http #jsonrpc #testing
- Open [**Use one test class with one test method per Drupal integration tier**](practice-quality-one-test-class-one-method-per-tier.md) to learn about: Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario. #quality #testing #drupal #phpunit #kernel #functional
- Open [**Write security tests as coverage tests, not exploits**](practice-write-security-tests-as-coverage-tests-not-exploits.md) to learn about: Security tests in the repo pass when the hole is closed and fail while it is open. Exploit tests that pass on the flaw stay out of the repo. #security #testing #functional-tests
- Open [**Use CI on main as the test baseline**](practice-use-ci-on-main-as-the-test-baseline.md) to learn about: Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline. #testing #ci #workflow

## Components (what exists)
_None yet._

## By topic

### #testing
- Open [**Prefer Drupal integration tests**](practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Scope tests to the module**](practice-scope-tests-to-the-module.md) — Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI.
### #phpunit
- Open [**Prefer Drupal integration tests**](practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Use one test class with one test method per Drupal integration tier**](practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.
### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #quality
- Open [**Prefer Drupal integration tests**](practice-quality-prefer-drupal-integration-tests.md) — Test behavior the way a site uses it with Functional or FunctionalJavascript tests by default; use Unit or Kernel tests only when the behavior is well scoped to that tier.
- Open [**Make every test assertion pay for itself**](practice-quality-budget-test-assertions.md) — Tests cost time and resources, so do not assert trivial behavior, behavior that another assertion already covers, or upstream behavior from Drupal core, PHP, or a dependency.
- Open [**Use one test class with one test method per Drupal integration tier**](practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.
### #workflow
- Open [**Scope tests to the module**](practice-scope-tests-to-the-module.md) — Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI.
- Open [**Use CI on main as the test baseline**](practice-use-ci-on-main-as-the-test-baseline.md) — Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline.
- Open [**Treat moderation_state as the source of truth for moderated content**](../../processing/workflows/practice-processing-content-moderation-workflow-guidance.md) — Content Moderation extends Drupal publishing with workflow states and transitions; code should use moderation services and transition validation rather than setting status directly.
### #ci
- Open [**Use the drupal.org GitLab CI templates**](../../contrib/practice-use-the-drupalorg-gitlab-ci-templates.md) — Contrib projects on drupal.org get phpcs, phpstan, cspell, phpunit and other jobs from one .gitlab-ci.yml copied from the gitlab_templates project.
- Open [**Use CI on main as the test baseline**](practice-use-ci-on-main-as-the-test-baseline.md) — Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline.
### #functional
- Open [**Use one test class with one test method per Drupal integration tier**](practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.
### #functional-tests
- Open [**Write security tests as coverage tests, not exploits**](practice-write-security-tests-as-coverage-tests-not-exploits.md) — Security tests in the repo pass when the hole is closed and fail while it is open. Exploit tests that pass on the flaw stay out of the repo.
### #http
- Open [**Guard and validate JSON-RPC methods**](../../apis/practice-guard-jsonrpc-entity-crud-access.md) — JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors.
- Open [**Test JSON-RPC through handler and HTTP paths**](practice-test-jsonrpc-through-handler-and-http.md) — JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks, batch requests, and error responses.
- Open [**Use JSON-RPC for business logic when the project already uses it**](../../apis/practice-use-jsonrpc-for-business-logic.md) — In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior.
### #jsonrpc
- Open [**Test JSON-RPC through handler and HTTP paths**](practice-test-jsonrpc-through-handler-and-http.md) — JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks, batch requests, and error responses.
- Open [**Use JSON-RPC for business logic when the project already uses it**](../../apis/practice-use-jsonrpc-for-business-logic.md) — In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior.
- Open [**Guard and validate JSON-RPC methods**](../../apis/practice-guard-jsonrpc-entity-crud-access.md) — JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors.
### #kernel
- Open [**Use one test class with one test method per Drupal integration tier**](practice-quality-one-test-class-one-method-per-tier.md) — Kernel, Functional, and FunctionalJavascript tests set up a new Drupal environment for each test method and data provider row; use one class per tier and one method that calls a helper for each scenario.
### #security
- Open [**Drupal security patterns by context**](../../security/input-output/output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../../security/input-output/output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../../security/input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.