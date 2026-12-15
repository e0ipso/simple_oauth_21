# kenkeep Index: drupal / content-model / layout-paragraphs

↑ Parent: [content-model](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Align content entity keys with base fields**](practice-align-content-entity-keys-with-base-fields.md) to learn about: Content entity entity_keys must match base field names, with revision and langcode keys added when enabled. #drupal #entities #content
- Open [**Define layout plugins by complexity**](practice-define-layout-plugins-by-complexity.md) to learn about: Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts. #drupal #layout #render
- Open [**Keep Paragraphs Depth And Revisions Under Control**](practice-keep-paragraphs-depth-and-revisions-under-control.md) to learn about: Limit nesting, plan for ERR revision growth, and choose widget modes that keep large paragraph forms usable. #drupal #paragraphs #performance #site-architecture
- Open [**Use Entity Reference Revisions For Paragraph Fields**](practice-use-entity-reference-revisions-for-paragraph-fields.md) to learn about: Paragraph fields should reference specific paragraph revisions so host revisions cascade to child revisions. #drupal #paragraphs #revisions #site-architecture

## Components (what exists)
- Open [**Layout Builder Assembles Pages From Sections And Components**](map-layout-builder-page-assembly.md) to learn about: Layout Builder manages visual page assembly with sections, components, defaults, and optional per-entity overrides. #drupal #layout #content
- Open [**Paragraphs structure, Layout Paragraphs, and Paragraphs Library**](map-paragraphs-advanced-layout-library-performance.md) to learn about: Paragraphs compose content from revisioned components; Layout Paragraphs, Paragraphs Library, and helpers extend editing and reuse. #drupal #paragraphs #layout #site-architecture

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #layout
- Open [**Account For Layout Builder Override Side Effects**](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
- Open [**Layout Builder Assembles Pages From Sections And Components**](map-layout-builder-page-assembly.md) — Layout Builder manages visual page assembly with sections, components, defaults, and optional per-entity overrides.
- Open [**Define layout plugins by complexity**](practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #paragraphs
- Open [**Paragraphs structure, Layout Paragraphs, and Paragraphs Library**](map-paragraphs-advanced-layout-library-performance.md) — Paragraphs compose content from revisioned components; Layout Paragraphs, Paragraphs Library, and helpers extend editing and reuse.
- Open [**Keep Paragraphs Depth And Revisions Under Control**](practice-keep-paragraphs-depth-and-revisions-under-control.md) — Limit nesting, plan for ERR revision growth, and choose widget modes that keep large paragraph forms usable.
- Open [**Use Entity Reference Revisions For Paragraph Fields**](practice-use-entity-reference-revisions-for-paragraph-fields.md) — Paragraph fields should reference specific paragraph revisions so host revisions cascade to child revisions.
### #site-architecture
- Open [**Paragraphs structure, Layout Paragraphs, and Paragraphs Library**](map-paragraphs-advanced-layout-library-performance.md) — Paragraphs compose content from revisioned components; Layout Paragraphs, Paragraphs Library, and helpers extend editing and reuse.
- Open [**Keep Paragraphs Depth And Revisions Under Control**](practice-keep-paragraphs-depth-and-revisions-under-control.md) — Limit nesting, plan for ERR revision growth, and choose widget modes that keep large paragraph forms usable.
- Open [**Use Entity Reference Revisions For Paragraph Fields**](practice-use-entity-reference-revisions-for-paragraph-fields.md) — Paragraph fields should reference specific paragraph revisions so host revisions cascade to child revisions.
### #content
- Open [**Align content entity keys with base fields**](practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
- Open [**Layout Builder Assembles Pages From Sections And Components**](map-layout-builder-page-assembly.md) — Layout Builder manages visual page assembly with sections, components, defaults, and optional per-entity overrides.
### #entities
- Open [**Typed Entity wrapper structure**](../entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #performance
- Open [**Keep Paragraphs Depth And Revisions Under Control**](practice-keep-paragraphs-depth-and-revisions-under-control.md) — Limit nesting, plan for ERR revision growth, and choose widget modes that keep large paragraph forms usable.
### #render
- Open [**Build render arrays with cache metadata**](../../data-cache/cache-render/cache-metadata/practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](../../data-cache/cache-render/cache-metadata/practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Define layout plugins by complexity**](practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #revisions
- Open [**Use Entity Reference Revisions For Paragraph Fields**](practice-use-entity-reference-revisions-for-paragraph-fields.md) — Paragraph fields should reference specific paragraph revisions so host revisions cascade to child revisions.