# Simple OAuth Server Metadata

Provides RFC 8414 Authorization Server Metadata and RFC 9728 Protected Resource Metadata implementation for automatic OAuth server discovery and client configuration with comprehensive metadata endpoint support.

## Overview

The Simple OAuth Server Metadata module implements RFC 8414 "OAuth 2.0 Authorization Server Metadata" and RFC 9728 "OAuth 2.0 Protected Resource Metadata" to provide comprehensive automatic discovery capabilities for OAuth clients. It exposes standardized well-known endpoints that advertise server capabilities, supported features, endpoint URLs, and protected resource information.

### RFC 8414 & RFC 9728 Compliance

This module implements multiple OAuth discovery standards:

**RFC 8414 - Authorization Server Metadata:**

- **Well-Known Endpoint**: Standard `/.well-known/oauth-authorization-server` endpoint
- **Automatic Discovery**: Enables clients to automatically configure OAuth settings
- **Capability Advertisement**: Exposes supported grant types, response types, and extensions
- **Extensible Metadata**: Support for custom metadata fields and OAuth extensions

**RFC 9728 - Protected Resource Metadata:**

- **Resource Metadata**: Standard `/.well-known/oauth-protected-resource` endpoint
- **Resource Discovery**: Advertises protected resource capabilities and requirements
- **Authorization Requirements**: Exposes scope and authentication requirements
- **Resource Server Information**: Provides resource-specific OAuth metadata

**OpenID Connect Discovery:**

- **OIDC Endpoint**: Standard `/.well-known/openid-configuration` endpoint
- **OpenID Compatibility**: Compatible with OpenID Connect discovery protocols
- **Extended Claims**: Support for OpenID Connect specific metadata fields

## Features

### Core Metadata Endpoints

- **Authorization Server Metadata**: RFC 8414 compliant `/.well-known/oauth-authorization-server`
- **Protected Resource Metadata**: RFC 9728 compliant `/.well-known/oauth-protected-resource`
- **OpenID Connect Discovery**: Standard `/.well-known/openid-configuration`
- **JSON Response**: Properly formatted OAuth server metadata for all endpoints
- **Caching**: Optimized performance with intelligent cache invalidation
- **CORS Support**: Cross-origin request support for browser-based clients
- **Error Handling**: Graceful degradation with proper HTTP status codes

### Automatic Discovery Services

- **Endpoint Discovery**: Automatically discovers OAuth endpoints (authorization, token, etc.)
- **Grant Type Discovery**: Detects and advertises supported grant types
- **Scope Discovery**: Discovers and lists available OAuth scopes
- **Authentication Discovery**: Advertises supported client authentication methods
- **Claims Discovery**: Identifies available OpenID Connect claims
- **Resource Discovery**: Detects protected resource capabilities and requirements

### Configurable Metadata

- **Optional Endpoints**: Configurable revocation, introspection, and registration endpoints
- **Service Information**: Service documentation and policy URIs
- **Localization**: Supported UI locales configuration
- **Custom Claims**: Additional claims and signing algorithms
- **Extension Support**: Framework for custom OAuth extensions

### Administrative Interface

- **Dedicated Configuration**: Professional admin interface with metadata guidance
- **Validation**: Real-time metadata validation and RFC compliance checking
- **Preview**: Live preview of metadata endpoint response
- **Integration**: Direct access from compliance dashboard

## Installation

### Requirements

- Drupal 10.3 or later in the 10.x series, or Drupal 11.x
- Simple OAuth 2.1 umbrella module with Simple OAuth >=6.1.4,<7.0
- PHP 8.1+

Selected dependency releases may require a newer Drupal version. Use PHP and
dependency versions supported by the chosen Drupal release.

### Installation Steps

1. Enable the module: `drush pm:enable simple_oauth_server_metadata`
2. Configure metadata: Navigate to **Administration → Configuration → People → Simple OAuth → Server Metadata Settings**
3. Test endpoint: Visit `/.well-known/oauth-authorization-server` to verify metadata

## Configuration

### Access Configuration

Navigate to: **Administration → Configuration → People → Simple OAuth → Server Metadata Settings**
(`/admin/config/people/simple_oauth/oauth-21/server-metadata`)

### Configuration Options

#### Optional Endpoints

```yaml
registration_endpoint: '' # RFC 7591 Client Registration
revocation_endpoint: '' # RFC 7009 Token Revocation
introspection_endpoint: '' # RFC 7662 Token Introspection
```

#### Service Information

```yaml
service_documentation: '' # Human-readable documentation URL
op_policy_uri: '' # Operator policy document URL
op_tos_uri: '' # Terms of service URL
```

#### Localization and Extensions

```yaml
ui_locales_supported: [] # Supported UI locales (e.g., ['en', 'es'])
additional_claims_supported: [] # Custom claims beyond defaults
additional_signing_algorithms: [] # JWT algorithms beyond RS256
```

Each name in `additional_claims_supported` is advertised in discovery `claims_supported` and allowed in UserInfo and the ID token. The setting does not supply a value. A claim provider or a `hook_simple_oauth_oidc_claims_alter()` implementation must set it. JWT registered claim names (`iss`, `sub`, `aud`, `exp`, `nbf`, `iat`, `jti`) are not added to UserInfo or the ID token. A site no longer needs to override the `simple_oauth.openid.claims` container parameter to let these claims through. A cache rebuild is needed after upgrading so the module can route the claim filters through the setting.

### Production Configuration Example

```yaml
registration_endpoint: '/oauth/register'
revocation_endpoint: '/oauth/revoke'
introspection_endpoint: '/oauth/introspect'
service_documentation: 'https://yoursite.com/docs/oauth'
op_policy_uri: 'https://yoursite.com/oauth-policy'
op_tos_uri: 'https://yoursite.com/terms'
ui_locales_supported: ['en', 'es', 'fr']
```

## Metadata Endpoints

### Available Endpoints

#### Authorization Server Metadata (RFC 8414)

```
https://your-drupal-site.com/.well-known/oauth-authorization-server
```

#### Protected Resource Metadata (RFC 9728)

```
https://your-drupal-site.com/.well-known/oauth-protected-resource
```

#### OpenID Connect Discovery

```
https://your-drupal-site.com/.well-known/openid-configuration
```

### Response Formats

#### Authorization Server Metadata (RFC 8414)

The authorization server metadata endpoint returns JSON metadata conforming to RFC 8414:

```json
{
  "issuer": "https://your-drupal-site.com",
  "authorization_endpoint": "https://your-drupal-site.com/oauth/authorize",
  "token_endpoint": "https://your-drupal-site.com/oauth/token",
  "response_types_supported": ["code"],
  "grant_types_supported": ["authorization_code", "refresh_token"],
  "scopes_supported": ["read", "write", "admin"],
  "token_endpoint_auth_methods_supported": [
    "client_secret_basic",
    "client_secret_post"
  ],
  "response_modes_supported": ["query"],
  "code_challenge_methods_supported": ["S256"],
  "revocation_endpoint": "https://your-drupal-site.com/oauth/revoke",
  "introspection_endpoint": "https://your-drupal-site.com/oauth/introspect",
  "service_documentation": "https://your-drupal-site.com/docs/oauth"
}
```

#### Protected Resource Metadata (RFC 9728)

The protected resource metadata endpoint returns JSON metadata conforming to RFC 9728:

```json
{
  "resource": "https://your-drupal-site.com",
  "authorization_servers": ["https://your-drupal-site.com"],
  "scopes_supported": ["read", "write", "admin"],
  "bearer_methods_supported": ["header"],
  "resource_documentation": "https://your-drupal-site.com/docs/api",
  "scope_policy_uri": "https://your-drupal-site.com/scope-policy"
}
```

### Automatic Fields

The following fields are automatically discovered and included:

#### Required Fields

- **issuer**: Server base URL
- **authorization_endpoint**: OAuth authorization endpoint
- **token_endpoint**: Token exchange endpoint

#### Discovered Fields

- **response_types_supported**: Response types of the enabled grant plugins (`["code"]` for the authorization code grant)
- **response_modes_supported**: `["query"]` when the authorization code grant is enabled. That grant returns its response in the query component. Fragment and `form_post` are not implemented
- **grant_types_supported**: Enabled grant types
- **scopes_supported**: Available OAuth scopes
- **token_endpoint_auth_methods_supported**: Client authentication methods
- **code_challenge_methods_supported**: PKCE challenge methods. With PKCE enforcement enabled this is the list of enabled methods: `["S256"]` with the default configuration, and `["S256", "plain"]` on a site that enables `plain`. When enforcement is disabled or `simple_oauth_pkce` is not installed, it is always `["S256", "plain"]`

#### Optional Fields (Configurable)

- **registration_endpoint**: Client registration endpoint
- **revocation_endpoint**: Token revocation endpoint
- **introspection_endpoint**: Token introspection endpoint
- **service_documentation**: Documentation URL
- **op_policy_uri**: Operator policy URI
- **op_tos_uri**: Terms of service URI
- **ui_locales_supported**: Supported locales
- **claims_supported**: Additional claims
- **id_token_signing_alg_values_supported**: Additional signing algorithms

## Client Implementation

### Automatic Discovery

OAuth clients can use the metadata endpoint for automatic configuration:

#### JavaScript Example

```javascript
async function discoverOAuthConfig(issuerUrl) {
  const metadataUrl = `${issuerUrl}/.well-known/oauth-authorization-server`;
  const response = await fetch(metadataUrl);
  const metadata = await response.json();

  return {
    authorizationEndpoint: metadata.authorization_endpoint,
    tokenEndpoint: metadata.token_endpoint,
    revocationEndpoint: metadata.revocation_endpoint,
    supportedGrantTypes: metadata.grant_types_supported,
    supportedScopes: metadata.scopes_supported,
    supportsPKCE: metadata.code_challenge_methods_supported?.includes('S256'),
  };
}

// Usage
const config = await discoverOAuthConfig('https://your-drupal-site.com');
```

#### Python Example

```python
import requests

def discover_oauth_config(issuer_url):
    metadata_url = f"{issuer_url}/.well-known/oauth-authorization-server"
    response = requests.get(metadata_url)
    metadata = response.json()

    return {
        'authorization_endpoint': metadata['authorization_endpoint'],
        'token_endpoint': metadata['token_endpoint'],
        'supported_grant_types': metadata['grant_types_supported'],
        'supported_scopes': metadata['scopes_supported'],
        'supports_pkce': 'S256' in metadata.get('code_challenge_methods_supported', [])
    }

# Usage
config = discover_oauth_config('https://your-drupal-site.com')
```

### Client Library Integration

#### AppAuth Libraries

Most AppAuth libraries support automatic discovery:

<!-- cspell:ignore appauth -->

```javascript
// AppAuth-JS
import { AuthorizationServiceConfiguration } from '@openid/appauth';

const serviceConfiguration =
  await AuthorizationServiceConfiguration.fetchFromIssuer(
    'https://your-drupal-site.com',
  );
```

```swift
// AppAuth-iOS
OIDAuthorizationService.discoverConfiguration(forIssuer: issuerUrl) { configuration, error in
    // Use discovered configuration
}
```

```java
// AppAuth-Android
AuthorizationServiceConfiguration.fetchFromIssuer(issuerUri, callback);
```

## Technical Implementation

### Architecture

**ServerMetadataController**: Authorization server metadata endpoint controller with proper headers and caching
**ResourceMetadataController**: Protected resource metadata endpoint controller (RFC 9728)
**OpenIdConfigurationController**: OpenID Connect discovery endpoint controller
**ServerMetadataService**: Core metadata generation with discovery services
**Discovery Services**: Specialized services for each metadata category
**Cache Management**: Intelligent caching with automatic invalidation

### Discovery Services

#### EndpointDiscoveryService

Discovers OAuth endpoints by analyzing:

- Route definitions
- Enabled modules
- Configuration settings
- URL generation

#### GrantTypeDiscoveryService

Detects supported grant types through:

- Simple OAuth configuration
- Module availability
- Security policies
- Client configurations

#### ScopeDiscoveryService

Discovers available scopes via:

- Drupal entity analysis
- Module-defined scopes
- Custom scope definitions
- Permission mappings

#### ClaimsAuthDiscoveryService

Identifies authentication methods by:

- Client authentication settings
- Security configurations
- Module capabilities
- Extension support

### Caching Strategy

**Cache Duration**: 1 hour default (configurable)
**Cache Tags**: Automatic invalidation on configuration changes
**Performance**: Minimal overhead with efficient discovery algorithms
**Scalability**: Optimized for high-traffic OAuth servers

### URL Handling

- **Absolute URLs**: Automatic conversion from relative to absolute URLs
- **Base URL Detection**: Intelligent base URL discovery
- **HTTPS Enforcement**: Automatic HTTPS URL generation when appropriate
- **Port Handling**: Proper handling of non-standard ports

## Security Considerations

### Information Disclosure

- **Controlled Exposure**: Only exposes intentionally configured metadata
- **Sensitive Information**: Avoids exposing internal system details
- **Scope Limitation**: Only lists scopes available to OAuth clients
- **Endpoint Validation**: Validates all exposed endpoints before inclusion

### CORS and Headers

- **Proper CORS**: Configured for cross-origin client access
- **Cache Headers**: Appropriate caching headers for performance
- **Content Type**: Correct JSON content type headers
- **Security Headers**: Additional security headers as needed

### Token Introspection

The introspection endpoint returns `{"active": false}` for a token that is
unknown, expired or revoked, and for a token whose consumer is missing or
disabled or whose user is missing or blocked. A token without a user, for
example from the client credentials grant, uses the default user of its
consumer. These rules apply to access tokens and to refresh tokens.

### Production Security Checklist

- [ ] HTTPS enforced for metadata endpoint
- [ ] Only necessary endpoints configured
- [ ] Service documentation URLs point to public resources
- [ ] No sensitive information exposed in metadata
- [ ] Proper CORS configuration for client domains
- [ ] Cache settings appropriate for environment

## Integration with OAuth Ecosystem

### Simple OAuth Integration

- **Automatic Discovery**: Detects Simple OAuth configuration and endpoints
- **Grant Type Detection**: Discovers enabled grant types from Simple OAuth
- **Scope Integration**: Integrates with Simple OAuth scope definitions
- **Client Authentication**: Discovers supported authentication methods

### PKCE Integration

- **Challenge Methods**: Advertises supported PKCE challenge methods
- **Capability Detection**: Automatically detects PKCE module availability
- **Method Support**: With enforcement enabled, lists the enabled methods (`["S256"]` by default, since `plain_enabled` is `false`). Lists `S256` and `plain` when enforcement is disabled or `simple_oauth_pkce` is absent

### OpenID Connect

- **OIDC Compatibility**: Compatible with OpenID Connect discovery when available
- **Claim Support**: Supports additional claims for OIDC implementations
- **Algorithm Support**: Advertises supported signing algorithms

### Extension Support

- **Custom Endpoints**: Framework for adding custom endpoint discovery
- **Metadata Extensions**: Support for OAuth extension metadata
- **Plugin System**: Extensible discovery service architecture

## Troubleshooting

### Common Issues

**"Metadata endpoint not accessible"**

- Cause: Module not enabled or configuration incomplete
- Solution: Verify module is enabled and configuration is saved

**"Missing endpoints in metadata"**

- Cause: Endpoints not configured or modules not enabled
- Solution: Configure optional endpoints or enable required modules

**"CORS errors in browser clients"**

- Cause: CORS not properly configured for client domains
- Solution: Verify CORS settings and allowed origins

**"Outdated metadata after configuration changes"**

- Cause: Cache not invalidated after configuration updates
- Solution: Clear caches or wait for automatic cache expiration

### Debug Information

Enable debug logging to troubleshoot discovery issues:

```yaml
# Configuration for detailed logging
logging:
  level: 'debug'
  channels:
    - 'simple_oauth_server_metadata'
    - 'endpoint_discovery'
```

Example debug log entries:

```
server_metadata: Discovered authorization endpoint: /oauth/authorize
server_metadata: Grant type 'authorization_code' detected and enabled
server_metadata: PKCE challenge methods: S256
server_metadata: Metadata cache invalidated due to configuration change
```

### Testing the Endpoint

#### Manual Testing

```bash
# Test metadata endpoint
curl -H "Accept: application/json" \
  https://your-drupal-site.com/.well-known/oauth-authorization-server

# Validate JSON response
curl -s https://your-drupal-site.com/.well-known/oauth-authorization-server | jq .

# Check specific fields
curl -s https://your-drupal-site.com/.well-known/oauth-authorization-server | \
  jq '.authorization_endpoint'
```

#### Automated Testing

```bash
# Run server metadata tests
vendor/bin/phpunit modules/contrib/simple_oauth_21/modules/simple_oauth_server_metadata/tests/

# Test endpoint discovery
vendor/bin/phpunit --filter EndpointDiscoveryTest

# Test metadata generation
vendor/bin/phpunit --filter ServerMetadataTest
```

## Standards Compliance

This module implements:

- **RFC 8414**: OAuth 2.0 Authorization Server Metadata (complete implementation)
- **RFC 9728**: OAuth 2.0 Protected Resource Metadata (complete implementation)
- **RFC 7591**: Dynamic Client Registration endpoint advertisement
- **RFC 7009**: Token Revocation endpoint advertisement
- **RFC 7662**: Token Introspection endpoint advertisement
- **OpenID Connect Discovery**: OpenID Connect configuration endpoint

### RFC 8414 Compliance Checklist

- ✅ Section 2: Authorization Server Metadata Request
- ✅ Section 3: Authorization Server Metadata Response
- ✅ Section 3.1: Required metadata parameters
- ✅ Section 3.2: Optional metadata parameters
- ✅ Section 4: Obtaining Authorization Server Metadata

### RFC 9728 Compliance Checklist

- ✅ Section 2: Protected Resource Metadata Request
- ✅ Section 3: Protected Resource Metadata Response
- ✅ Section 3.1: Required metadata parameters
- ✅ Section 3.2: Optional metadata parameters
- ✅ Section 4: Obtaining Protected Resource Metadata

### Metadata Parameter Support

#### Required Parameters (RFC 8414)

- ✅ **issuer**: Authorization server identifier
- ✅ **authorization_endpoint**: Authorization endpoint URL
- ✅ **token_endpoint**: Token endpoint URL (if applicable)
- ✅ **response_types_supported**: Supported response types
- ✅ **response_modes_supported**: `["query"]`

#### Optional Parameters (RFC 8414)

- ✅ **grant_types_supported**: Supported grant types
- ✅ **scopes_supported**: Available scopes
- ✅ **token_endpoint_auth_methods_supported**: Authentication methods
- ✅ **revocation_endpoint**: Token revocation endpoint
- ✅ **introspection_endpoint**: Token introspection endpoint
- ✅ **code_challenge_methods_supported**: PKCE challenge methods
- ✅ **service_documentation**: Documentation URL
- ✅ **op_policy_uri**: Operator policy URI
- ✅ **op_tos_uri**: Terms of service URI
- ✅ **ui_locales_supported**: Supported UI locales

## Performance Considerations

### Caching Strategy

- **Smart Caching**: Configuration-aware cache invalidation
- **Performance**: Minimal impact on OAuth endpoint performance
- **Scalability**: Designed for high-traffic OAuth servers
- **Efficiency**: Optimized discovery algorithms

### Network Optimization

- **Compression**: Supports HTTP compression for metadata responses
- **CDN Friendly**: Appropriate cache headers for CDN deployment
- **Minimal Payload**: Efficient JSON structure with no unnecessary data
- **HTTP/2**: Compatible with modern HTTP protocols

### Database Impact

- **Read-Only**: Metadata generation is read-only operation
- **No Tables**: Uses existing Drupal configuration system
- **Minimal Queries**: Efficient database access patterns
- **Caching**: Reduces database load through intelligent caching

## Contributing

### Development Guidelines

- Follow Drupal coding standards for all code
- Include comprehensive tests for new discovery features
- Update documentation for new metadata parameters
- Ensure RFC 8414 compliance for all changes
- Consider performance impact of discovery algorithms

### Testing Requirements

- Unit tests for discovery services
- Kernel tests for metadata generation
- Functional tests for endpoint behavior
- Integration tests with Simple OAuth

### Extension Development

The module provides APIs for extending metadata discovery:

- **Discovery Service Interface**: For custom endpoint discovery
- **Metadata Extension Events**: For adding custom metadata
- **Cache Tag System**: For proper cache invalidation
- **Configuration Integration**: For additional configurable fields

## Support

- **Issue Queue**: Part of simple_oauth_21 project
- **Documentation**: RFC 8414 implementation and OAuth discovery guides
- **Standards**: RFC 8414 specification and OAuth working group resources

## License

GPL-2.0+
