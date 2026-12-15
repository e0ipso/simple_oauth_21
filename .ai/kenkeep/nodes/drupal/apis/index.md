# kenkeep Index: drupal / apis

↑ Parent: [drupal](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Use JSON-RPC for business logic when the project already uses it**](practice-use-jsonrpc-for-business-logic.md) to learn about: In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior. #http #jsonrpc #api #workflow
- Open [**Guard and validate JSON-RPC methods**](practice-guard-jsonrpc-entity-crud-access.md) to learn about: JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors. #http #jsonrpc #crud #access
- Open [**Use JSON:API for entity CRUD when the site enables it**](practice-use-jsonapi-for-entity-crud.md) to learn about: When the site enables core JSON:API, it exposes entity collection, item, relationship, upload, filter, include, sort, and pagination endpoints. #http #jsonapi #entities #crud
- Open [**Secure every API endpoint before processing**](practice-secure-api-endpoints.md) to learn about: Authenticate, authorize, validate, rate limit, and avoid exposing internals in API responses. #security #api #validation #auth
- Open [**Tag custom normalizers explicitly**](practice-tag-custom-normalizers-explicitly.md) to learn about: Custom serialization normalizers need an explicit normalizer service tag with priority. #http #serialization #services

## Components (what exists)
- Open [**REST resources are ResourceBase plugins**](map-rest-resource-plugins.md) to learn about: Custom REST endpoints live as Plugin\\rest\\resource classes with RestResource attributes and resource config. #http #rest #plugins

## By topic

### #http
- Open [**Guard and validate JSON-RPC methods**](practice-guard-jsonrpc-entity-crud-access.md) — JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors.
- Open [**Test JSON-RPC through handler and HTTP paths**](../quality/testing/practice-test-jsonrpc-through-handler-and-http.md) — JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks, batch requests, and error responses.
- Open [**Use JSON-RPC for business logic when the project already uses it**](practice-use-jsonrpc-for-business-logic.md) — In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior.
### #api
- Open [**Search API concepts and extension points**](../content-model/media-seo-search/map-search-api-concepts-and-extension-points.md) — Search API indexes content through indexes, servers, datasources, and processors.
- Open [**Use JSON-RPC for business logic when the project already uses it**](practice-use-jsonrpc-for-business-logic.md) — In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior.
- Open [**Secure every API endpoint before processing**](practice-secure-api-endpoints.md) — Authenticate, authorize, validate, rate limit, and avoid exposing internals in API responses.
### #crud
- Open [**Guard and validate JSON-RPC methods**](practice-guard-jsonrpc-entity-crud-access.md) — JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors.
- Open [**Use JSON:API for entity CRUD when the site enables it**](practice-use-jsonapi-for-entity-crud.md) — When the site enables core JSON:API, it exposes entity collection, item, relationship, upload, filter, include, sort, and pagination endpoints.
### #jsonrpc
- Open [**Test JSON-RPC through handler and HTTP paths**](../quality/testing/practice-test-jsonrpc-through-handler-and-http.md) — JSON-RPC testing covers kernel handler calls, functional HTTP calls, mocks, batch requests, and error responses.
- Open [**Use JSON-RPC for business logic when the project already uses it**](practice-use-jsonrpc-for-business-logic.md) — In projects that already use the contrib JSON-RPC module, it is the documented fit for actions, workflows, batch operations, and other non-REST behavior.
- Open [**Guard and validate JSON-RPC methods**](practice-guard-jsonrpc-entity-crud-access.md) — JSON-RPC methods combine permission metadata with runtime access checks, validate before mutating, and return standard errors.
### #access
- Open [**Define route access with explicit requirements and cache metadata**](../security/access/practice-route-access-requirements-and-cacheability.md) — Use YAML requirements or tagged custom checkers, and always cache AccessResult decisions correctly.
- Open [**Return cacheable AccessResult decisions**](../security/access/practice-return-cacheable-access-results.md) — Access checks and entity access handlers return AccessResult objects with matching cache metadata, and stay neutral unless they decide.
- Open [**Declare and compose Drupal permissions explicitly**](../security/access/practice-declare-and-compose-drupal-permissions-explicitly.md) — Define static or dynamic permissions and use route requirement syntax carefully for OR and AND checks.
### #auth
- Open [**Secure every API endpoint before processing**](practice-secure-api-endpoints.md) — Authenticate, authorize, validate, rate limit, and avoid exposing internals in API responses.
### #entities
- Open [**Typed Entity wrapper structure**](../content-model/entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](../presentation/forms/map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #jsonapi
- Open [**Use JSON:API for entity CRUD when the site enables it**](practice-use-jsonapi-for-entity-crud.md) — When the site enables core JSON:API, it exposes entity collection, item, relationship, upload, filter, include, sort, and pagination endpoints.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #rest
- Open [**REST resources are ResourceBase plugins**](map-rest-resource-plugins.md) — Custom REST endpoints live as Plugin\\rest\\resource classes with RestResource attributes and resource config.
### #security
- Open [**Drupal security patterns by context**](../security/input-output/output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../security/input-output/output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../security/input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
### #serialization
- Open [**Tag custom normalizers explicitly**](practice-tag-custom-normalizers-explicitly.md) — Custom serialization normalizers need an explicit normalizer service tag with priority.
### #services
- Open [**Advanced Drupal service patterns**](../architecture/services/map-advanced-drupal-service-patterns.md) — Advanced service definitions cover factories, decorators, tagged collectors, HTTP clients, and service providers.
- Open [**Drupal service definitions and common services**](../architecture/services/map-drupal-service-definitions-and-common-services.md) — Module services are PHP classes registered in services.yml with injected core services and optional parameters.
- Open [**Cache computed service data with CacheBackendInterface**](../data-cache/cache-render/cache-metadata/practice-cache-computed-service-data-with-cachebackendinterface.md) — Use CacheBackendInterface in services for computed data and attach tags for invalidation across bins.
### #validation
- Open [**Validate input server-side before use**](../security/input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
- Open [**Place custom validation constraints by convention**](../security/input-output/input-files/practice-place-custom-validation-constraints-by-convention.md) — Custom entity validation constraints and validators belong in Plugin/Validation/Constraint with matching names.
- Open [**Target form alters precisely**](../presentation/forms/practice-target-form-alters-precisely.md) — Prefer specific or base form alter hooks, use #states only for client-side behavior, and validate on the server.
### #workflow
- Open [**Scope tests to the module**](../quality/testing/practice-scope-tests-to-the-module.md) — Run PHPUnit against the module path or one tier directory, and leave full- suite runs to CI.
- Open [**Use CI on main as the test baseline**](../quality/testing/practice-use-ci-on-main-as-the-test-baseline.md) — Do not run the full suite on unchanged code before a change. A green CI run on main is the baseline.
- Open [**Treat moderation_state as the source of truth for moderated content**](../processing/workflows/practice-processing-content-moderation-workflow-guidance.md) — Content Moderation extends Drupal publishing with workflow states and transitions; code should use moderation services and transition validation rather than setting status directly.