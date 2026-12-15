# kenkeep Index: drupal / security / input-output / output-queries

↑ Parent: [input-output](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Avoid common security vulnerability patterns**](practice-avoid-common-security-vulnerabilities.md) to learn about: Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas. #security #vulnerabilities #drupal
- Open [**Prevent XSS with context-aware output**](practice-prevent-xss-with-context-aware-output.md) to learn about: Use render arrays, placeholders, URL helpers, drupalSettings, and Twig auto-escaping. #security #xss #rendering #drupal

## Components (what exists)
- Open [**Drupal security patterns by context**](map-drupal-security-patterns-by-context.md) to learn about: Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks. #security #patterns #drupal

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #security
- Open [**Drupal security patterns by context**](map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
### #patterns
- Open [**Drupal security patterns by context**](map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
### #rendering
- Open [**Prevent XSS with context-aware output**](practice-prevent-xss-with-context-aware-output.md) — Use render arrays, placeholders, URL helpers, drupalSettings, and Twig auto-escaping.
### #vulnerabilities
- Open [**Avoid common security vulnerability patterns**](practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
### #xss
- Open [**Prevent XSS with context-aware output**](practice-prevent-xss-with-context-aware-output.md) — Use render arrays, placeholders, URL helpers, drupalSettings, and Twig auto-escaping.