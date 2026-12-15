# kenkeep Index: drupal / content-model / entities-fields

↑ Parent: [content-model](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Query entity IDs with explicit access checks, then batch-load**](practice-prefer-entity-query-for-entity-retrieval.md) to learn about: Entity queries set accessCheck explicitly and return IDs to load with loadMultiple; the Database API is not for entities. #drupal #entities #queries
- Open [**Implement computed fields as access-time item lists**](practice-computed-fields-are-computed-on-access.md) to learn about: Computed Drupal fields use ComputedItemListTrait, setComputed(TRUE), and are not stored in the database. #drupal #fields #computed
- Open [**Choose entity lifecycle hooks by save phase**](practice-choose-entity-lifecycle-hooks-by-save-phase.md) to learn about: Use the entity lifecycle hook that matches the phase: presave, insert/update, predelete/delete, load, or view. #drupal #entities #hooks
- Open [**Keep business logic out of entity classes**](practice-keep-business-logic-out-of-entity-classes.md) to learn about: Put domain behavior in Typed Entity wrappers instead of scattering it through entity classes or direct field mutations. #drupal #entities #typed-entity #architecture
- Open [**Check content entity translations before loading them**](practice-content-translation-check-existing-translation-first.md) to learn about: When working with translated content entities, check translation availability before calling getTranslation(), use getUntranslated() for the default language, and remember that field translation is configured per field. #i18n #entities #translation

## Components (what exists)
- Open [**Typed Entity wrapper structure**](map-typed-entity-wrapper-structure.md) to learn about: Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading. #drupal #entities #typed-entity

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #entities
- Open [**Typed Entity wrapper structure**](map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #typed-entity
- Open [**Typed Entity wrapper structure**](map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Keep business logic out of entity classes**](practice-keep-business-logic-out-of-entity-classes.md) — Put domain behavior in Typed Entity wrappers instead of scattering it through entity classes or direct field mutations.
### #architecture
- Open [**Media Library uses state, openers, and add forms**](../media-seo-search/map-media-library-three-component-architecture.md) — Media Library selection is organized around MediaLibraryState, opener services, and AddFormBase implementations.
- Open [**Keep business logic out of entity classes**](practice-keep-business-logic-out-of-entity-classes.md) — Put domain behavior in Typed Entity wrappers instead of scattering it through entity classes or direct field mutations.
### #computed
- Open [**Implement computed fields as access-time item lists**](practice-computed-fields-are-computed-on-access.md) — Computed Drupal fields use ComputedItemListTrait, setComputed(TRUE), and are not stored in the database.
### #fields
- Open [**Build field formatters as render-array producers**](../../data-cache/cache-render/rendering/practice-field-formatters-return-render-arrays.md) — Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements().
- Open [**Build field widgets as field form elements**](../../presentation/forms/practice-field-widgets-build-form-elements.md) — Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement().
- Open [**Define field type storage and typed data separately**](../../data-cache/storage-config/practice-field-types-define-storage-and-typed-data.md) — Field types use schema() for database columns and propertyDefinitions() for typed data properties.
### #hooks
- Open [**Use subscribers for events, entity hooks for entities**](../../architecture/hooks-events/practice-use-event-subscribers-for-events-not-entity-operations.md) — Event subscribers are documented for kernel, config, and custom events; entity operations should use entity hooks instead.
- Open [**Choose entity lifecycle hooks by save phase**](practice-choose-entity-lifecycle-hooks-by-save-phase.md) — Use the entity lifecycle hook that matches the phase: presave, insert/update, predelete/delete, load, or view.
- Open [**Use OOP hooks in src/Hook**](../../architecture/hooks-events/practice-prefer-oop-hooks-in-src-hook.md) — Drupal 11.1+ hooks are #\[Hook\] classes under src/Hook; only early install/update and meta hooks stay procedural, and requirements hooks have newer replacements.
### #i18n
- Open [**Check content entity translations before loading them**](practice-content-translation-check-existing-translation-first.md) — When working with translated content entities, check translation availability before calling getTranslation(), use getUntranslated() for the default language, and remember that field translation is configured per field.
- Open [**Keep translation strings extractable and placeholder-safe**](../../presentation/frontend-theme/practice-translation-strings-must-be-extractable.md) — Use Drupal translation APIs with literal source strings, placeholders, and plural forms; do not concatenate translated text or pass variables as the source string.
### #queries
- Open [**Query entity IDs with explicit access checks, then batch-load**](practice-prefer-entity-query-for-entity-retrieval.md) — Entity queries set accessCheck explicitly and return IDs to load with loadMultiple; the Database API is not for entities.
### #translation
- Open [**Check content entity translations before loading them**](practice-content-translation-check-existing-translation-first.md) — When working with translated content entities, check translation availability before calling getTranslation(), use getUntranslated() for the default language, and remember that field translation is configured per field.