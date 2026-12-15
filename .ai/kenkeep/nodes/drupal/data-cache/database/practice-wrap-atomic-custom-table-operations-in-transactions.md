---
type: practice
title: Wrap atomic custom table operations in transactions
description: >-
  Use transactions when multiple custom-table writes must succeed or fail
  together.
tags:
  - drupal
  - database
  - transactions
kk_schema_version: 3
kk_id: practice-wrap-atomic-custom-table-operations-in-transactions
kk_derived_from:
  - >-
    https://www.drupal.org/docs/develop/drupal-apis/database-api/database-transactions
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Transaction%21Transaction.php/class/Transaction/11.x
kk_relates_to:
  - practice-prevent-sql-injection-with-safe-query-apis
  - practice-use-database-api-only-for-custom-tables
kk_depends_on: []
kk_confidence: high
---
Wrap multi-step custom-table writes that must succeed or fail together in one transaction, started before the writes, with every dependent write in the same try block. On an exception, call `rollBack()` on the transaction object, then rethrow. Without a rollback, the transaction commits when the object goes out of scope.

<!-- kk:related:start -->
# Related

- Related: [practice-prevent-sql-injection-with-safe-query-apis](../../security/data-secrets/practice-prevent-sql-injection-with-safe-query-apis.md)
- Related: [practice-use-database-api-only-for-custom-tables](practice-use-database-api-only-for-custom-tables.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/drupal-apis/database-api/database-transactions](https://www.drupal.org/docs/develop/drupal-apis/database-api/database-transactions)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Transaction%21Transaction.php/class/Transaction/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Transaction%21Transaction.php/class/Transaction/11.x)
<!-- kk:citations:end -->
