# kenkeep Index: drupal / data-cache / storage-config

↑ Parent: [data-cache](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Define field type storage and typed data separately**](practice-field-types-define-storage-and-typed-data.md) to learn about: Field types use schema() for database columns and propertyDefinitions() for typed data properties. #drupal #fields #types
- Open [**Choose the storage API by data lifetime; keep runtime data out of config**](practice-keep-runtime-storage-out-of-config-export.md) to learn about: Key-Value, State, Config, Cache, and TempStore serve different data; runtime values never go in exported Config or the reserved state collection. #state #config #storage
- Open [**Clean up TempStore data after workflows**](practice-clean-up-tempstore-data-after-workflows.md) to learn about: Delete TempStore entries at the final form step or controller action and handle lock failures. #tempstore #forms #storage
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](practice-extend-layout-builder-with-storage-hooks-events.md) to learn about: Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior. #drupal #layout #plugins
- Open [**Define config entity export and prefix explicitly**](practice-define-config-entity-export-and-prefix-explicitly.md) to learn about: Config entities need config_export for persisted properties and config_prefix for generated filenames. #drupal #entities #config
- Open [**Prefer #config_target for settings forms**](practice-prefer-config-target-for-settings-forms.md) to learn about: Use #config_target on Drupal 10.2+ settings forms instead of manual config load/save boilerplate. #forms #config #drupal
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](practice-use-paragraphs-behaviors-for-type-configuration.md) to learn about: Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities. #drupal #paragraphs #plugins

## Components (what exists)
- Open [**Private and Shared TempStore roles**](map-private-and-shared-tempstore-roles.md) to learn about: PrivateTempStore isolates per-user drafts; SharedTempStore supports shared keys with ownership metadata. #tempstore #storage #forms

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #config
- Open [**Define config entity export and prefix explicitly**](practice-define-config-entity-export-and-prefix-explicitly.md) — Config entities need config_export for persisted properties and config_prefix for generated filenames.
- Open [**Prefer #config_target for settings forms**](practice-prefer-config-target-for-settings-forms.md) — Use #config_target on Drupal 10.2+ settings forms instead of manual config load/save boilerplate.
- Open [**Keep secrets out of code and exported config**](../../security/data-secrets/practice-keep-secrets-out-of-code-and-config.md) — Read secrets from environment variables, settings overrides, or a secret store the site already runs, never from committed code or config.
### #forms
- Open [**Extend AddFormBase for custom Media Library add forms**](../../presentation/forms/practice-extend-addformbase-for-custom-media-add-forms.md) — Custom Media Library add forms should extend AddFormBase and build their input UI through buildInputElement().
- Open [**Drupal form building patterns**](../../presentation/forms/map-drupal-form-building-patterns.md) — Drupal forms in these docs cover config, basic, confirm, multi-step, validation, elements, and common properties.
- Open [**Drupal entity form bases**](../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
### #storage
- Open [**Clean up TempStore data after workflows**](practice-clean-up-tempstore-data-after-workflows.md) — Delete TempStore entries at the final form step or controller action and handle lock failures.
- Open [**Private and Shared TempStore roles**](map-private-and-shared-tempstore-roles.md) — PrivateTempStore isolates per-user drafts; SharedTempStore supports shared keys with ownership metadata.
- Open [**Choose the storage API by data lifetime; keep runtime data out of config**](practice-keep-runtime-storage-out-of-config-export.md) — Key-Value, State, Config, Cache, and TempStore serve different data; runtime values never go in exported Config or the reserved state collection.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #tempstore
- Open [**Clean up TempStore data after workflows**](practice-clean-up-tempstore-data-after-workflows.md) — Delete TempStore entries at the final form step or controller action and handle lock failures.
- Open [**Private and Shared TempStore roles**](map-private-and-shared-tempstore-roles.md) — PrivateTempStore isolates per-user drafts; SharedTempStore supports shared keys with ownership metadata.
### #entities
- Open [**Typed Entity wrapper structure**](../../content-model/entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #fields
- Open [**Build field formatters as render-array producers**](../cache-render/rendering/practice-field-formatters-return-render-arrays.md) — Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements().
- Open [**Build field widgets as field form elements**](../../presentation/forms/practice-field-widgets-build-form-elements.md) — Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement().
- Open [**Define field type storage and typed data separately**](practice-field-types-define-storage-and-typed-data.md) — Field types use schema() for database columns and propertyDefinitions() for typed data properties.
### #layout
- Open [**Account For Layout Builder Override Side Effects**](../cache-render/rendering/practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
- Open [**Layout Builder Assembles Pages From Sections And Components**](../../content-model/layout-paragraphs/map-layout-builder-page-assembly.md) — Layout Builder manages visual page assembly with sections, components, defaults, and optional per-entity overrides.
- Open [**Define layout plugins by complexity**](../../content-model/layout-paragraphs/practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #paragraphs
- Open [**Paragraphs structure, Layout Paragraphs, and Paragraphs Library**](../../content-model/layout-paragraphs/map-paragraphs-advanced-layout-library-performance.md) — Paragraphs compose content from revisioned components; Layout Paragraphs, Paragraphs Library, and helpers extend editing and reuse.
- Open [**Keep Paragraphs Depth And Revisions Under Control**](../../content-model/layout-paragraphs/practice-keep-paragraphs-depth-and-revisions-under-control.md) — Limit nesting, plan for ERR revision growth, and choose widget modes that keep large paragraph forms usable.
- Open [**Use Entity Reference Revisions For Paragraph Fields**](../../content-model/layout-paragraphs/practice-use-entity-reference-revisions-for-paragraph-fields.md) — Paragraph fields should reference specific paragraph revisions so host revisions cascade to child revisions.
### #state
- Open [**Choose the storage API by data lifetime; keep runtime data out of config**](practice-keep-runtime-storage-out-of-config-export.md) — Key-Value, State, Config, Cache, and TempStore serve different data; runtime values never go in exported Config or the reserved state collection.
### #types
- Open [**Define field type storage and typed data separately**](practice-field-types-define-storage-and-typed-data.md) — Field types use schema() for database columns and propertyDefinitions() for typed data properties.