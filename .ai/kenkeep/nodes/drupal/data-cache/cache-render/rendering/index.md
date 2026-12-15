# kenkeep Index: drupal / data-cache / cache-render / rendering

↑ Parent: [cache-render](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Account For Layout Builder Override Side Effects**](practice-account-for-layout-builder-overrides.md) to learn about: Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences. #drupal #layout #cache
- Open [**Use tagged breadcrumb builders for route-specific breadcrumb trails**](practice-custom-breadcrumb-builders.md) to learn about: Create a breadcrumb builder when the route needs a trail that differs from the URL-derived default. #drupal #routing #breadcrumbs #cache
- Open [**Build field formatters as render-array producers**](practice-field-formatters-return-render-arrays.md) to learn about: Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements(). #drupal #fields #formatters
- Open [**Define and replace custom tokens with bubbleable metadata**](practice-define-and-replace-custom-tokens-with-bubbleable-metadata.md) to learn about: Custom tokens declare token info, validate their data, and add bubbleable cache metadata for every data source, including chained tokens. #drupal #tokens #cache
- Open [**Use display modes for entity rendering**](practice-use-display-modes-for-entity-rendering.md) to learn about: Define Drupal view and form modes in config, then render entities through the view builder. #drupal #render #display

## Components (what exists)
_None yet._

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #cache
- Open [**Build render arrays with cache metadata**](../cache-metadata/practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](../cache-metadata/practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Account For Layout Builder Override Side Effects**](practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
### #breadcrumbs
- Open [**Use tagged breadcrumb builders for route-specific breadcrumb trails**](practice-custom-breadcrumb-builders.md) — Create a breadcrumb builder when the route needs a trail that differs from the URL-derived default.
- Open [**Register parameter converters with explicit tags**](../../../presentation/routing-navigation/practice-parameter-converters-and-breadcrumb-priority.md) — Custom parameter converters need an explicit paramconverter tag and priority, and return NULL to produce a 404.
### #display
- Open [**Use display modes for entity rendering**](practice-use-display-modes-for-entity-rendering.md) — Define Drupal view and form modes in config, then render entities through the view builder.
### #fields
- Open [**Build field formatters as render-array producers**](practice-field-formatters-return-render-arrays.md) — Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements().
- Open [**Build field widgets as field form elements**](../../../presentation/forms/practice-field-widgets-build-form-elements.md) — Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement().
- Open [**Define field type storage and typed data separately**](../../storage-config/practice-field-types-define-storage-and-typed-data.md) — Field types use schema() for database columns and propertyDefinitions() for typed data properties.
### #formatters
- Open [**Build field formatters as render-array producers**](practice-field-formatters-return-render-arrays.md) — Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements().
### #layout
- Open [**Account For Layout Builder Override Side Effects**](practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
- Open [**Layout Builder Assembles Pages From Sections And Components**](../../../content-model/layout-paragraphs/map-layout-builder-page-assembly.md) — Layout Builder manages visual page assembly with sections, components, defaults, and optional per-entity overrides.
- Open [**Define layout plugins by complexity**](../../../content-model/layout-paragraphs/practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #render
- Open [**Build render arrays with cache metadata**](../cache-metadata/practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](../cache-metadata/practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Define layout plugins by complexity**](../../../content-model/layout-paragraphs/practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #routing
- Open [**Use tagged breadcrumb builders for route-specific breadcrumb trails**](practice-custom-breadcrumb-builders.md) — Create a breadcrumb builder when the route needs a trail that differs from the URL-derived default.
- Open [**Drupal menu navigation uses separate YAML files by link type**](../../../presentation/routing-navigation/map-drupal-menu-navigation-yaml-files.md) — Menu links, local tasks, and local actions are declared in dedicated YAML files with route-based keys.
- Open [**Drupal route definitions combine paths, defaults, requirements, and options**](../../../presentation/routing-navigation/map-drupal-route-definition-structure.md) — Routes are declared with path patterns, controller/form defaults, access requirements, and optional parameter metadata.
### #tokens
- Open [**Define and replace custom tokens with bubbleable metadata**](practice-define-and-replace-custom-tokens-with-bubbleable-metadata.md) — Custom tokens declare token info, validate their data, and add bubbleable cache metadata for every data source, including chained tokens.