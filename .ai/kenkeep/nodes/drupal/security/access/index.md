# kenkeep Index: drupal / security / access

↑ Parent: [security](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Define route access with explicit requirements and cache metadata**](practice-route-access-requirements-and-cacheability.md) to learn about: Use YAML requirements or tagged custom checkers, and always cache AccessResult decisions correctly. #drupal #routing #access #cache
- Open [**Return cacheable AccessResult decisions**](practice-return-cacheable-access-results.md) to learn about: Access checks and entity access handlers return AccessResult objects with matching cache metadata, and stay neutral unless they decide. #security #access #cache #drupal
- Open [**Define action plugins with access and type scope**](practice-define-action-plugins-with-access-and-type-scope.md) to learn about: Action plugins live under Plugin\\Action and should declare scope, access behavior, and configuration as needed. #drupal #plugins #actions
- Open [**Declare and compose Drupal permissions explicitly**](practice-declare-and-compose-drupal-permissions-explicitly.md) to learn about: Define static or dynamic permissions and use route requirement syntax carefully for OR and AND checks. #drupal #permissions #access

## Components (what exists)
_None yet._

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #access
- Open [**Define route access with explicit requirements and cache metadata**](practice-route-access-requirements-and-cacheability.md) — Use YAML requirements or tagged custom checkers, and always cache AccessResult decisions correctly.
- Open [**Return cacheable AccessResult decisions**](practice-return-cacheable-access-results.md) — Access checks and entity access handlers return AccessResult objects with matching cache metadata, and stay neutral unless they decide.
- Open [**Declare and compose Drupal permissions explicitly**](practice-declare-and-compose-drupal-permissions-explicitly.md) — Define static or dynamic permissions and use route requirement syntax carefully for OR and AND checks.
### #cache
- Open [**Build render arrays with cache metadata**](../../data-cache/cache-render/cache-metadata/practice-build-render-arrays-with-cache-metadata.md) — Attach cache tags, the cache contexts the output varies by, max-age, libraries, and lazy builders directly to Drupal render arrays.
- Open [**Tag cache entries through cacheable dependencies**](../../data-cache/cache-render/cache-metadata/practice-use-cacheable-dependencies-for-render-cache-metadata.md) — Tag cache entries with the data they depend on, taking tags from entities and config through cacheable dependencies.
- Open [**Account For Layout Builder Override Side Effects**](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md) — Per-entity overrides, inline blocks, and override edits have cache, entity, and revision consequences.
### #actions
- Open [**Define action plugins with access and type scope**](practice-define-action-plugins-with-access-and-type-scope.md) — Action plugins live under Plugin\\Action and should declare scope, access behavior, and configuration as needed.
### #permissions
- Open [**Treat anonymous client registration and token bypass permissions as design**](../input-output/oauth-policy/practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md) — Anonymous registration at /oauth/register and the token bypass permissions are accepted design, not security findings.
- Open [**Declare and compose Drupal permissions explicitly**](practice-declare-and-compose-drupal-permissions-explicitly.md) — Define static or dynamic permissions and use route requirement syntax carefully for OR and AND checks.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #routing
- Open [**Use tagged breadcrumb builders for route-specific breadcrumb trails**](../../data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md) — Create a breadcrumb builder when the route needs a trail that differs from the URL-derived default.
- Open [**Drupal menu navigation uses separate YAML files by link type**](../../presentation/routing-navigation/map-drupal-menu-navigation-yaml-files.md) — Menu links, local tasks, and local actions are declared in dedicated YAML files with route-based keys.
- Open [**Drupal route definitions combine paths, defaults, requirements, and options**](../../presentation/routing-navigation/map-drupal-route-definition-structure.md) — Routes are declared with path patterns, controller/form defaults, access requirements, and optional parameter metadata.
### #security
- Open [**Drupal security patterns by context**](../input-output/output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../input-output/output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.