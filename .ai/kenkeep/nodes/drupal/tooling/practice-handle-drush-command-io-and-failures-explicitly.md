---
type: practice
title: Handle Drush command IO and failures explicitly
description: >-
  Use Symfony or Drush output helpers, confirmations, structured rows, batches,
  validation, and exit codes for CLI behavior.
tags:
  - drush
  - commands
  - cli
kk_schema_version: 3
kk_id: practice-handle-drush-command-io-and-failures-explicitly
kk_derived_from:
  - 'https://www.drush.org/14.x/commands/'
  - 'https://www.drush.org/14.x/output-formats-filters/'
  - 'https://github.com/drush-ops/drush/blob/14.x/includes/batch.inc'
kk_relates_to:
  - practice-define-drush-commands-with-attributes-and-autowiring
kk_depends_on: []
kk_confidence: medium
---
Commands interact through Symfony Console IO and Drush formatters. Current commands use `SymfonyStyle`, injected logging, `FormatterTrait`, and structured data such as `RowsOfFields` so callers can request table, JSON, YAML, or CSV; legacy `DrushCommands` files still have `$this->io()`, `$this->output()`, and `$this->logger()`.

Confirm destructive operations and throw `UserAbortException` on decline. Run large jobs through Drupal batches and `drush_backend_batch_process()`. Validate constrained input, such as plugin IDs, in `configure()`, `interact()`, `execute()`, or Drush validation attributes/listeners, and return `Command::SUCCESS` or `Command::FAILURE`.

<!-- kk:related:start -->
# Related

- Related: [practice-define-drush-commands-with-attributes-and-autowiring](practice-define-drush-commands-with-attributes-and-autowiring.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drush.org/14.x/commands/](https://www.drush.org/14.x/commands/)
[2] [https://www.drush.org/14.x/output-formats-filters/](https://www.drush.org/14.x/output-formats-filters/)
[3] [https://github.com/drush-ops/drush/blob/14.x/includes/batch.inc](https://github.com/drush-ops/drush/blob/14.x/includes/batch.inc)
<!-- kk:citations:end -->
