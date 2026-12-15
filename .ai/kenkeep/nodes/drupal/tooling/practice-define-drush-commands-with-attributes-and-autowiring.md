---
type: practice
title: Define Drush commands with attributes and autowiring
description: >-
  Build Drush 13.7+/14 commands as Symfony Console classes with #[AsCommand],
  AutowireTrait, and constructor injection.
tags:
  - drupal
  - drush
  - commands
kk_schema_version: 3
kk_id: practice-define-drush-commands-with-attributes-and-autowiring
kk_derived_from:
  - 'https://www.drush.org/14.x/commands/'
  - 'https://www.drush.org/14.x/dependency-injection/'
  - 'https://www.drush.org/14.x/output-formats-filters/'
  - 'https://www.drush.org/14.x/generators/'
kk_relates_to:
  - map-drupal-migrate-api-reference
  - practice-handle-drush-command-io-and-failures-explicitly
  - map-advanced-drupal-service-patterns
  - practice-review-and-finish-generated-drupal-code
kk_depends_on: []
kk_confidence: medium
---
Drush command classes live in `src/Drush/Commands/`, in a namespace ending in `\Drush\Commands`. On Drush 13.7+/14, write one Symfony Console command per file with `#[AsCommand]`, its class and file name ending in `Command.php`; older annotated commandfiles often end in `Commands`. Attribute/annotation commandfiles and `DrushCommands` are legacy in Drush 14.

Set name, aliases, usage, and visibility with Symfony Console attributes; arguments and options in `configure()` (unless using Symfony 7.4 invokable attributes); the flow in `execute()`. Use Drush attributes only for formatter, optionset, or validation metadata.

Add `AutowireTrait` and inject through the constructor, with `#[Autowire(service: ...)]` only when a specific service ID is needed. Commands matching Drush's discovery rules need no `drush.services.yml`; it is only for old commandfiles that cannot use `AutowireTrait`, and is separate from the module's `.services.yml`. Output through Symfony Console or Drush formatters.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-migrate-api-reference](map-drupal-migrate-api-reference.md)
- Related: [practice-handle-drush-command-io-and-failures-explicitly](practice-handle-drush-command-io-and-failures-explicitly.md)
- Related: [map-advanced-drupal-service-patterns](../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [practice-review-and-finish-generated-drupal-code](../quality/code-review-debugging/practice-review-and-finish-generated-drupal-code.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drush.org/14.x/commands/](https://www.drush.org/14.x/commands/)
[2] [https://www.drush.org/14.x/dependency-injection/](https://www.drush.org/14.x/dependency-injection/)
[3] [https://www.drush.org/14.x/output-formats-filters/](https://www.drush.org/14.x/output-formats-filters/)
[4] [https://www.drush.org/14.x/generators/](https://www.drush.org/14.x/generators/)
<!-- kk:citations:end -->
