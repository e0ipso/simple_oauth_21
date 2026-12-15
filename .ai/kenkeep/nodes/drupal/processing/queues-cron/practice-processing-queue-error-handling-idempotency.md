---
type: practice
title: Design reliable queue processing for at-least-once delivery
description: >-
  Reliable queues can repeat work: make processing idempotent, and have manual
  processors claim, delete, and release items explicitly.
tags:
  - drupal
  - queue
  - reliability
kk_schema_version: 3
kk_id: practice-processing-queue-error-handling-idempotency
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueInterface.php/interface/QueueInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueFactory.php/class/QueueFactory/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x
kk_relates_to:
  - practice-processing-queueworker-plugin-pattern
  - practice-processing-cron-basic-patterns
  - map-search-api-concepts-and-extension-points
kk_depends_on: []
kk_confidence: high
---
Inject `QueueFactory` and add work with `createItem()`. Choose backends in `settings.php` with `queue_default`, `queue_service_$name`, or `queue_reliable_service_$name`; run, list, or clear queues with Drush.

Reliable queues (the reliable flag) trade scalability for best-effort ordering and at-least-once execution, so an item may run twice: check for prior processing before irreversible work, and mark completion after success.

Manual processors instantiate the QueueWorker by queue name, handle a bounded number of items, and claim each with a lease; a claimed item stays queued until deleted or released. Delete after success or a permanent failure. Release on `RequeueException` and other retryable errors; release and stop on `SuspendQueueException`. `claimItem()` returns FALSE when nothing can be claimed; `numberOfItems()` is approximate.

<!-- kk:related:start -->
# Related

- Related: [practice-processing-queueworker-plugin-pattern](practice-processing-queueworker-plugin-pattern.md)
- Related: [practice-processing-cron-basic-patterns](practice-processing-cron-basic-patterns.md)
- Related: [map-search-api-concepts-and-extension-points](../../content-model/media-seo-search/map-search-api-concepts-and-extension-points.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueInterface.php/interface/QueueInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueInterface.php/interface/QueueInterface/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueFactory.php/class/QueueFactory/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueFactory.php/class/QueueFactory/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x)
<!-- kk:citations:end -->
