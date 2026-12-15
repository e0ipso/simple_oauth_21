# kenkeep Index: drupal / security / data-secrets

↑ Parent: [security](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Keep secrets out of code and exported config**](practice-keep-secrets-out-of-code-and-config.md) to learn about: Read secrets from environment variables, settings overrides, or a secret store the site already runs, never from committed code or config. #security #secrets #config #drupal
- Open [**Prevent SQL injection with safe query APIs**](practice-prevent-sql-injection-with-safe-query-apis.md) to learn about: Prefer Entity Query and parameterized Database API calls; never concatenate user input into SQL. #security #sql #database #drupal

## Components (what exists)
_None yet._

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #security
- Open [**Drupal security patterns by context**](../input-output/output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../input-output/output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
### #config
- Open [**Define config entity export and prefix explicitly**](../../data-cache/storage-config/practice-define-config-entity-export-and-prefix-explicitly.md) — Config entities need config_export for persisted properties and config_prefix for generated filenames.
- Open [**Prefer #config_target for settings forms**](../../data-cache/storage-config/practice-prefer-config-target-for-settings-forms.md) — Use #config_target on Drupal 10.2+ settings forms instead of manual config load/save boilerplate.
- Open [**Keep secrets out of code and exported config**](practice-keep-secrets-out-of-code-and-config.md) — Read secrets from environment variables, settings overrides, or a secret store the site already runs, never from committed code or config.
### #database
- Open [**Use Database API only for custom tables**](../../data-cache/database/practice-use-database-api-only-for-custom-tables.md) — Use the Entity API for entity data and reserve the Database API for custom tables, complex joins, migrations, or rare SQL-specific needs.
- Open [**Wrap atomic custom table operations in transactions**](../../data-cache/database/practice-wrap-atomic-custom-table-operations-in-transactions.md) — Use transactions when multiple custom-table writes must succeed or fail together.
- Open [**Prevent SQL injection with safe query APIs**](practice-prevent-sql-injection-with-safe-query-apis.md) — Prefer Entity Query and parameterized Database API calls; never concatenate user input into SQL.
### #secrets
- Open [**Keep secrets out of code and exported config**](practice-keep-secrets-out-of-code-and-config.md) — Read secrets from environment variables, settings overrides, or a secret store the site already runs, never from committed code or config.
### #sql
- Open [**Prevent SQL injection with safe query APIs**](practice-prevent-sql-injection-with-safe-query-apis.md) — Prefer Entity Query and parameterized Database API calls; never concatenate user input into SQL.