# kenkeep Index: drupal / tooling

↑ Parent: [drupal](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Define Drush commands with attributes and autowiring**](practice-define-drush-commands-with-attributes-and-autowiring.md) to learn about: Build Drush 13.7+/14 commands as Symfony Console classes with #\[AsCommand\], AutowireTrait, and constructor injection. #drupal #drush #commands
- Open [**Use install hooks at install time and update hooks after release**](practice-use-update-hooks-for-schema-and-post-updates-for-data.md) to learn about: Install hooks do install-time setup; after a release, schema changes go in hook_update_N and data changes in named post updates. #drupal #updates #schema
- Open [**Handle Drush command IO and failures explicitly**](practice-handle-drush-command-io-and-failures-explicitly.md) to learn about: Use Symfony or Drush output helpers, confirmations, structured rows, batches, validation, and exit codes for CLI behavior. #drush #commands #cli

## Components (what exists)
- Open [**Drupal Migrate API Reference**](map-drupal-migrate-api-reference.md) to learn about: Use migration YAML, process plugins, source plugins, and Drush commands to define and run Drupal migrations. #drupal #migration #migrate #drush

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #drush
- Open [**Define Drush commands with attributes and autowiring**](practice-define-drush-commands-with-attributes-and-autowiring.md) — Build Drush 13.7+/14 commands as Symfony Console classes with #\[AsCommand\], AutowireTrait, and constructor injection.
- Open [**Handle Drush command IO and failures explicitly**](practice-handle-drush-command-io-and-failures-explicitly.md) — Use Symfony or Drush output helpers, confirmations, structured rows, batches, validation, and exit codes for CLI behavior.
- Open [**Drupal Migrate API Reference**](map-drupal-migrate-api-reference.md) — Use migration YAML, process plugins, source plugins, and Drush commands to define and run Drupal migrations.
### #commands
- Open [**Define Drush commands with attributes and autowiring**](practice-define-drush-commands-with-attributes-and-autowiring.md) — Build Drush 13.7+/14 commands as Symfony Console classes with #\[AsCommand\], AutowireTrait, and constructor injection.
- Open [**Handle Drush command IO and failures explicitly**](practice-handle-drush-command-io-and-failures-explicitly.md) — Use Symfony or Drush output helpers, confirmations, structured rows, batches, validation, and exit codes for CLI behavior.
### #cli
- Open [**Handle Drush command IO and failures explicitly**](practice-handle-drush-command-io-and-failures-explicitly.md) — Use Symfony or Drush output helpers, confirmations, structured rows, batches, validation, and exit codes for CLI behavior.
### #migrate
- Open [**Drupal Migrate API Reference**](map-drupal-migrate-api-reference.md) — Use migration YAML, process plugins, source plugins, and Drush commands to define and run Drupal migrations.
### #migration
- Open [**Drupal Migrate API Reference**](map-drupal-migrate-api-reference.md) — Use migration YAML, process plugins, source plugins, and Drush commands to define and run Drupal migrations.
### #schema
- Open [**Ship environment-neutral default config with a schema**](../contrib/practice-ship-environment-neutral-default-config-with-schema.md) — A contrib module puts default configuration in config/install, with values that suit any site and a schema entry for every key.
- Open [**Use install hooks at install time and update hooks after release**](practice-use-update-hooks-for-schema-and-post-updates-for-data.md) — Install hooks do install-time setup; after a release, schema changes go in hook_update_N and data changes in named post updates.
### #updates
- Open [**Use install hooks at install time and update hooks after release**](practice-use-update-hooks-for-schema-and-post-updates-for-data.md) — Install hooks do install-time setup; after a release, schema changes go in hook_update_N and data changes in named post updates.