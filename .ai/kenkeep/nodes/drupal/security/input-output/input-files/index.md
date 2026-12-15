# kenkeep Index: drupal / security / input-output / input-files

↑ Parent: [input-output](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Handle uploads and private files securely**](practice-handle-files-securely.md) to learn about: Validate uploads server-side, store sensitive files privately, and gate private downloads. #security #files #uploads #drupal
- Open [**Validate input server-side before use**](practice-validate-input-server-side.md) to learn about: Validate request, entity, and form data for type, format, range, and length before processing. #security #validation #forms #drupal
- Open [**Place custom validation constraints by convention**](practice-place-custom-validation-constraints-by-convention.md) to learn about: Custom entity validation constraints and validators belong in Plugin/Validation/Constraint with matching names. #drupal #entities #validation
- Open [**Use stream wrappers for files**](practice-use-stream-wrappers-for-files.md) to learn about: Use Drupal file stream wrappers and explicit collision handling instead of absolute filesystem paths. #files #storage #drupal

## Components (what exists)
_None yet._

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #files
- Open [**Handle uploads and private files securely**](practice-handle-files-securely.md) — Validate uploads server-side, store sensitive files privately, and gate private downloads.
- Open [**Use stream wrappers for files**](practice-use-stream-wrappers-for-files.md) — Use Drupal file stream wrappers and explicit collision handling instead of absolute filesystem paths.
### #security
- Open [**Drupal security patterns by context**](../output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
### #validation
- Open [**Validate input server-side before use**](practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
- Open [**Place custom validation constraints by convention**](practice-place-custom-validation-constraints-by-convention.md) — Custom entity validation constraints and validators belong in Plugin/Validation/Constraint with matching names.
- Open [**Target form alters precisely**](../../../presentation/forms/practice-target-form-alters-precisely.md) — Prefer specific or base form alter hooks, use #states only for client-side behavior, and validate on the server.
### #entities
- Open [**Typed Entity wrapper structure**](../../../content-model/entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #forms
- Open [**Extend AddFormBase for custom Media Library add forms**](../../../presentation/forms/practice-extend-addformbase-for-custom-media-add-forms.md) — Custom Media Library add forms should extend AddFormBase and build their input UI through buildInputElement().
- Open [**Drupal form building patterns**](../../../presentation/forms/map-drupal-form-building-patterns.md) — Drupal forms in these docs cover config, basic, confirm, multi-step, validation, elements, and common properties.
- Open [**Drupal entity form bases**](../../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
### #storage
- Open [**Clean up TempStore data after workflows**](../../../data-cache/storage-config/practice-clean-up-tempstore-data-after-workflows.md) — Delete TempStore entries at the final form step or controller action and handle lock failures.
- Open [**Private and Shared TempStore roles**](../../../data-cache/storage-config/map-private-and-shared-tempstore-roles.md) — PrivateTempStore isolates per-user drafts; SharedTempStore supports shared keys with ownership metadata.
- Open [**Choose the storage API by data lifetime; keep runtime data out of config**](../../../data-cache/storage-config/practice-keep-runtime-storage-out-of-config-export.md) — Key-Value, State, Config, Cache, and TempStore serve different data; runtime values never go in exported Config or the reserved state collection.
### #uploads
- Open [**Handle uploads and private files securely**](practice-handle-files-securely.md) — Validate uploads server-side, store sensitive files privately, and gate private downloads.