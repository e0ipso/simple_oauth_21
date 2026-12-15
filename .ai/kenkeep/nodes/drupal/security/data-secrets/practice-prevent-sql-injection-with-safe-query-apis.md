---
type: practice
title: Prevent SQL injection with safe query APIs
description: >-
  Prefer Entity Query and parameterized Database API calls; never concatenate
  user input into SQL.
tags:
  - security
  - sql
  - database
  - drupal
kk_schema_version: 3
kk_id: practice-prevent-sql-injection-with-safe-query-apis
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/database-api/dynamic-queries'
  - 'https://www.drupal.org/docs/drupal-apis/database-api/static-queries'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/function/Connection%3A%3AescapeLike/11.x
kk_relates_to:
  - map-drupal-security-patterns-by-context
  - practice-avoid-common-security-vulnerabilities
kk_depends_on: []
kk_confidence: high
---
Prefer Entity Query, with `accessCheck(TRUE)` on user-facing queries. With the Database API, including custom tables, use placeholders, `condition()`, `insert()`, and `update()`; never concatenate user input into SQL. For raw SQL, use parameterized `query()`.

Escape LIKE input with `$database->escapeLike()` before adding wildcards, since `%` and `_` are wildcards. Identifiers such as table names (including the table passed to `select()`), columns, and sort fields come only from explicit allowlists, never from user input.

<!-- kk:related:start -->
# Related

- Related: [map-drupal-security-patterns-by-context](../input-output/output-queries/map-drupal-security-patterns-by-context.md)
- Related: [practice-avoid-common-security-vulnerabilities](../input-output/output-queries/practice-avoid-common-security-vulnerabilities.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/database-api/dynamic-queries](https://www.drupal.org/docs/drupal-apis/database-api/dynamic-queries)
[2] [https://www.drupal.org/docs/drupal-apis/database-api/static-queries](https://www.drupal.org/docs/drupal-apis/database-api/static-queries)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/function/Connection%3A%3AescapeLike/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/function/Connection%3A%3AescapeLike/11.x)
<!-- kk:citations:end -->
