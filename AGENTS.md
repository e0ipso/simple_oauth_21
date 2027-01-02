# Simple OAuth 2.1

Check these rules before every action. They override global defaults.

- Evaluate my claims on their merits. Push back when the evidence warrants it, and explain why.
- Stay within scope. Prefer existing files. Create files only when necessary and ask if unsure. Create documentation (including Markdown and READMEs) only on explicit request.
- Never attribute work to AI in repository content, communications or metadata, including commits, trailers, issues and pull requests.
- Keep Drupal installs portable. No DDEV references, environment-specific paths or localhost except the SQLite test DSN below. Use relative paths in modules and module-root-relative paths in docs.

<!-- >>> kenkeep:kk-index >>> -->

Start at [.ai/kenkeep/ENTRY.md](.ai/kenkeep/ENTRY.md), the root catalog.
Read the `index.md` of each branch matching the task by intent and tags.
Descend only as needed. Open only relevant leaves and follow their
`relates_to` and `depends_on` links across branches.
<!-- <<< kenkeep:kk-index <<< -->

## Modules and dependencies

Before changing code, read nearby implementations and check the applicable OAuth RFCs, dependencies, and compliance reporting.

`simple_oauth_21` coordinates compliance and provides the dashboard. Each submodule under `modules/` must depend on `simple_oauth_21`. Every module must depend on `simple_oauth`. Justify and document additional dependencies.

| Submodule | Responsibility | RFC |
| --- | --- | --- |
| `simple_oauth_device_flow` | Device authorization grant | 8628 |
| `simple_oauth_pkce` | PKCE | 7636 |
| `simple_oauth_native_apps` | OAuth for native apps | 8252 |
| `simple_oauth_client_registration` | Dynamic client registration | 7591 |
| `simple_oauth_server_metadata` | Authorization server and protected resource metadata | 8414, 9728 |

## Security and routing

- Follow each implemented RFC and its security considerations. Never expose plaintext client secrets. Validate redirect URIs and, wherever PKCE is implemented, PKCE challenges.
- Sanitize all user input through Drupal APIs. Follow Drupal access controls and never bypass security layers.
- In `{module_name}.routing.yml`, use the owning module’s route prefix (`simple_oauth_21.*` for the umbrella), enforce appropriate permissions and access checks, and document which routes serve public APIs or administrative interfaces.

## PHP and services

- Follow Drupal coding standards and PSR-4. Start every PHP file with `declare(strict_types=1);`. Use `final` unless inheritance is required. Declare property types and visibility.
- Provide comprehensive PHPDoc for all classes, methods, and properties. For public methods, include typed `@param` and `@return` tags and document exceptions with `@throws`. Include usage examples for complex services.
- Under `src/`, use `Controller/`, `Service/`, `Form/`, `Plugin/`, and `Trait/` for the corresponding classes and traits.
- Declare dependencies in `{module_name}.info.yml`. Follow existing service patterns in code and `{module_name}.services.yml` and preserve service discovery. Use dependency injection for all services, including those from other modules. Integrate with `OAuth21ComplianceService` for compliance reporting.

## Configuration

Follow existing configuration patterns. Put install defaults in `config/install/`. When changing configuration, update the corresponding schema in `config/schema/`. Document every option, its default, and its validation rules there. Validate configuration forms and provide clear descriptions on administrative forms.

## Tests

Name files `{ClassName}Test.php` under `tests/src/`. Use `Unit/` for isolated components and services, `Kernel/` for integration with a minimal Drupal bootstrap, and `Functional/` for complete user workflows.

Run PHPUnit from the Drupal root. For functional tests, replace the placeholders and export these variables.

```sh
export SIMPLETEST_BASE_URL='http://<site-host>'
export SIMPLETEST_DB='mysql://<user>:<password>@<db-host>/<database>'
export BROWSERTEST_OUTPUT_DIRECTORY='<writable-directory>'
```

Run the umbrella and submodule tests.

```sh
vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/contrib/simple_oauth_21
```

For four parallel workers, ensure the web server accepts concurrent requests. Queue Functional, Kernel, then Unit to start longer tiers first.

```sh
for tier in Functional Kernel Unit; do
  find web/modules/contrib/simple_oauth_21 -path '*/.*' -prune -o -path '*/vendor' -prune -o -type d -path "*/tests/src/$tier" -print | sort -r
done | xargs -P 4 -I {} vendor/bin/phpunit -c web/core/phpunit.xml.dist --no-coverage {}
```

Kernel tests can also run against an in-memory SQLite database (`SIMPLETEST_DB='sqlite://localhost/:memory:'`).

For one tier, replace the module path with the tier directory (e.g. append `/modules/simple_oauth_pkce/tests/src/Kernel`). Omit `--testsuite` because PHPUnit ignores it with a path. Select one class with `--filter`.

```sh
vendor/bin/phpunit -c web/core/phpunit.xml.dist --filter DeviceFlowIntegrationTest web/modules/contrib/simple_oauth_21
```
