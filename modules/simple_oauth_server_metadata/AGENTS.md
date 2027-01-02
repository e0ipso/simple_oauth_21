# Simple OAuth Server Metadata

Follow the repository AGENTS.md for Drupal conventions and PHPUnit setup.
Check `simple_oauth_server_metadata.routing.yml` for access and HTTP methods
and `simple_oauth_server_metadata.services.yml` for wiring.

Evaluate my claims on their merits. Push back when the evidence warrants it, and explain why.

## Discovery

Keep the three `/.well-known/` endpoints public GETs with language-neutral
URLs. Preserve `_disable_route_normalizer` on discovery and token routes so
Redirect cannot add language prefixes. Return validated `CacheableJsonResponse`
objects with `Access-Control-Allow-Origin: *`. Generation failures return 503.

- **oauth-protected-resource (RFC 9728)** — Derive `resource` and the
  `authorization_servers` list from the HTTPS issuer. This module requires
  both even though the RFC makes the list optional. Advertise only `header`
  in `bearer_methods_supported`.
- **oauth-authorization-server (RFC 8414)** — Preserve `issuer` and
  `response_types_supported` for validation. When filtering empty optional
  fields, retain explicit `false` for `request_uri_parameter_supported` and
  `require_request_uri_registration`. Keep known lists as JSON arrays, even
  when providers return keyed collections.
- **openid-configuration (OIDC)** — When `simple_oauth.settings` disables
  OIDC via `disable_openid_connect`, return a cacheable 404 and omit OIDC
  claims from server discovery. Otherwise preserve the separate validation
  in `OpenIdConfigurationService`, including the `openid` scope.

Use `EndpointDiscoveryService` for route URLs. Advertise registration only
when open, preferring the configured URL over the route. Honor device URL
overrides. Auto-discovery requires both device module and route.

Derive capabilities from grant plugins (wire ID, otherwise plugin ID).
Only `authorization_code` or `code` yields type `code` and mode `query`.
Never restore legacy type/mode settings. Report enforced PKCE methods
(default `S256`), or both `S256` and `plain` if enforcement is off or the module absent.

## Extending metadata

- Sync defaults, schema, validation, `ServerMetadataSettingsForm` and its
  consumer. Require `administer simple_oauth entities` for the form.
  Preserve server/resource preview overrides, even empty ones.
  Use `MetadataUrlTrait` for optional URLs. It resolves slash-prefixed paths
  and keeps input on failure.
- Prefer an `event_subscriber` on `ResourceMetadataEvents::BUILD` for resource
  fields. Edit `ResourceMetadataEvent`'s `$event->metadata` after configuration,
  before filtering (higher priorities first, default 0). Namespace fields,
  check collisions and types, document each field and RFC section. Catch and
  safely log optional provider failures without breaking discovery.
- No metadata alter hooks exist. Server and OIDC lack this event. Use
  configuration or decoration. Initialize inherited dependencies and pass
  overrides to the inner generator to preserve extensions.
- Attach dynamic dependencies to the event or generating service. Propagate
  cache tags, contexts (including `url.site`) and max-age to the response.
  Preserve decorator defaults and refresh dependencies on each generation.
  Ensure changes to custom data invalidate the affected responses.

## OIDC claims

OIDC discovery combines `simple_oauth_server_metadata.openid.claims` with
`additional_claims_supported`. Leave upstream `simple_oauth.openid.claims`
unchanged. For UserInfo and ID tokens, `SimpleOauthServerMetadataServiceProvider`
wires the upstream normalizer and `openid` claim set to `OpenIdClaimsAllowlist`.
After the upgrade cache rebuild, the allowlist reads settings and overrides
on each call without another rebuild. It extends the
upstream list only with nonempty strings outside the JWT registered names
(`iss`, `sub`, `aud`, `exp`, `nbf`, `iat`, `jti`). Preserve the valid name `0`.
A claim provider or `hook_simple_oauth_oidc_claims_alter()` must supply values.

## Token endpoints

Use `TokenLookupService` for issued token values. Preserve client repository
lookups for consumers without a stored entity. Distinguish failed caller
authentication (401) from an authenticated POST with a missing, empty or
non-string `token` (400).

- **POST /oauth/revoke (RFC 7009)** — Keep Basic and form authentication
  through `ClientAuthenticationService`. Public clients may use just a client
  ID. Require client ownership unless both `bypass token revocation restrictions`
  and Drupal's CSRF header access check allow bypass. Revoke and save the
  token. For refresh tokens, also revoke the linked access token if present.
  Return an empty 200 even for unknown or unowned tokens.
- **POST /oauth/introspect (RFC 7662)** — Keep GET routable for the
  Simple OAuth PathValidator workaround, then reject it in the controller
  with 405 and `Allow: POST`. Keep OAuth bearer authentication and
  `IntrospectionExceptionSubscriber`'s 401 challenge. Only the authenticated
  owner or a caller with `bypass token introspection restrictions` may see
  active details. Return only `{"active":false}` for invalid, expired,
  revoked or unauthorized target tokens.

## Verification

Run relevant `tests/src/` coverage.

- Policy — `Unit/DiscoveryPolicyTest.php`
- Wiring and caching — `Kernel/Service/MetadataIntegrationKernelTest.php`
- HTTP status, headers and JSON — `Functional/ServerMetadataFunctionalTest.php`

Unit-test subscribers with mocked dependencies and check ordering with
multiple subscribers.
