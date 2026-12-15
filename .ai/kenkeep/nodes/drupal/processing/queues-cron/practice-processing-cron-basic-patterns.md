---
type: practice
title: Keep cron bounded, state-gated, and safe to retry
description: >-
  Cron work stays short and interval-gated with State, uses locks and
  resumable progress for long jobs, and hands bulk work to queues.
tags:
  - drupal
  - cron
  - queue
kk_schema_version: 3
kk_id: practice-processing-cron-basic-patterns
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21core.api.php/function/hook_cron/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Lock%21LockBackendInterface.php/interface/LockBackendInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21StateInterface.php/interface/StateInterface/11.x
  - 'https://www.drupal.org/project/ultimate_cron'
kk_relates_to:
  - practice-processing-queueworker-plugin-pattern
  - practice-processing-queue-error-handling-idempotency
  - map-media-library-three-component-architecture
  - map-advanced-drupal-service-patterns
kk_depends_on: []
kk_confidence: high
---
On Drupal 11.1+, implement cron as an OOP `#[Hook('cron')]` class; on Drupal 10, `hook_cron()`. Gate runs with `TimeInterface` and `StateInterface`, and update the last-run time only after success so failures retry.

Run directly only short work, under about 30 seconds; queue long work, many items, emails, API calls, and batch-style jobs for QueueWorker plugins. Prevent concurrent runs with a named `LockBackendInterface` lock that has a timeout and is released in `finally`. For resumable jobs, save progress such as `last_id` and a count, process bounded ranges, and clear the progress key after the last range.

Consider Ultimate Cron only when core's single schedule is not enough: per-job intervals, crontab expressions, history, or job-level controls.

<!-- kk:related:start -->
# Related

- Related: [practice-processing-queueworker-plugin-pattern](practice-processing-queueworker-plugin-pattern.md)
- Related: [practice-processing-queue-error-handling-idempotency](practice-processing-queue-error-handling-idempotency.md)
- Related: [map-media-library-three-component-architecture](../../content-model/media-seo-search/map-media-library-three-component-architecture.md)
- Related: [map-advanced-drupal-service-patterns](../../architecture/services/map-advanced-drupal-service-patterns.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21core.api.php/function/hook_cron/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/function/hook_cron/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Lock%21LockBackendInterface.php/interface/LockBackendInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Lock%21LockBackendInterface.php/interface/LockBackendInterface/11.x)
[5] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21StateInterface.php/interface/StateInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21StateInterface.php/interface/StateInterface/11.x)
[6] [https://www.drupal.org/project/ultimate_cron](https://www.drupal.org/project/ultimate_cron)
<!-- kk:citations:end -->
