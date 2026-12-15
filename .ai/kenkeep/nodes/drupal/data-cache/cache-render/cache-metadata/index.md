# kenkeep Index: drupal / data-cache / cache-render / cache-metadata

↑ Parent: [cache-render](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Build block plugins with configuration, context, and cache metadata**](practice-set-cache-metadata-on-block-plugin-builds.md) to learn about: Block and other configurable plugins save settings through form methods, read context values, and return matching cache metadata. #drupal #plugins #blocks #cache
- Open [**Build render arrays with cache metadata**](practice-build-render-arrays-with-cache-metadata.md) to learn about: Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays. #drupal #render #cache
- Open [**Cache computed service data with CacheBackendInterface**](practice-cache-computed-service-data-with-cachebackendinterface.md) to learn about: Use CacheBackendInterface in services for computed data and attach tags for invalidation across bins. #drupal #services #cache
- Open [**Tag cache entries through cacheable dependencies**](practice-use-cacheable-dependencies-for-render-cache-metadata.md) to learn about: Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies. #cache #render #drupal
- Open [**Account for render cache max-age gotchas**](practice-account-for-render-cache-max-age-gotchas.md) to learn about: Treat render cache max-age as restrictive and unreliable for some anonymous/page-cache cases. #cache #render #gotcha

## Components (what exists)
_None yet._

## By topic

### #cache
- Open [**Build render arrays with cache metadata**](practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Account For Layout Builder Override Side Effects**](../rendering/practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #render
- Open [**Build render arrays with cache metadata**](practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Define layout plugins by complexity**](../../../content-model/layout-paragraphs/practice-define-layout-plugins-by-complexity.md) — Use YAML-only layout plugins for simple regions and PHP layout classes for configurable layouts.
### #blocks
- Open [**Build block plugins with configuration, context, and cache metadata**](practice-set-cache-metadata-on-block-plugin-builds.md) — Block and other configurable plugins save settings through form methods, read context values, and return matching cache metadata.
### #gotcha
- Open [**Account for render cache max-age gotchas**](practice-account-for-render-cache-max-age-gotchas.md) — Treat render cache max-age as restrictive and unreliable for some anonymous/page-cache cases.
- Open [**Handle Search API indexing gotchas**](../../../content-model/media-seo-search/practice-handle-search-api-indexing-gotchas.md) — Clear indexes after field changes, order processors carefully, and use Views for search pages.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../../../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](../../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #services
- Open [**Advanced Drupal service patterns**](../../../architecture/services/map-advanced-drupal-service-patterns.md) — Advanced service definitions cover factories, decorators, tagged collectors, HTTP clients, and service providers.
- Open [**Drupal service definitions and common services**](../../../architecture/services/map-drupal-service-definitions-and-common-services.md) — Module services are PHP classes registered in services.yml with injected core services and optional parameters.
- Open [**Cache computed service data with CacheBackendInterface**](practice-cache-computed-service-data-with-cachebackendinterface.md) — Use CacheBackendInterface in services for computed data and attach tags for invalidation across bins.