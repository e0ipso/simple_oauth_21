# kenkeep Index: drupal / data-cache / database

↑ Parent: [data-cache](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Use Database API only for custom tables**](practice-use-database-api-only-for-custom-tables.md) to learn about: Use the Entity API for entity data and reserve the Database API for custom tables, complex joins, migrations, or rare SQL-specific needs. #database #entities #drupal
- Open [**Wrap atomic custom table operations in transactions**](practice-wrap-atomic-custom-table-operations-in-transactions.md) to learn about: Use transactions when multiple custom-table writes must succeed or fail together. #drupal #database #transactions

## Components (what exists)
_None yet._

## By topic

### #database
- Open [**Use Database API only for custom tables**](practice-use-database-api-only-for-custom-tables.md) — Use the Entity API for entity data and reserve the Database API for custom tables, complex joins, migrations, or rare SQL-specific needs.
- Open [**Wrap atomic custom table operations in transactions**](practice-wrap-atomic-custom-table-operations-in-transactions.md) — Use transactions when multiple custom-table writes must succeed or fail together.
- Open [**Prevent SQL injection with safe query APIs**](../../security/data-secrets/practice-prevent-sql-injection-with-safe-query-apis.md) — Prefer Entity Query and parameterized Database API calls; never concatenate user input into SQL.
### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #entities
- Open [**Typed Entity wrapper structure**](../../content-model/entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #transactions
- Open [**Wrap atomic custom table operations in transactions**](practice-wrap-atomic-custom-table-operations-in-transactions.md) — Use transactions when multiple custom-table writes must succeed or fail together.