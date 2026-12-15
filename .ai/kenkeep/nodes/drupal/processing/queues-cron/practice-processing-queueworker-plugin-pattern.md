---
type: practice
title: Use QueueWorker plugins with matching IDs and typed retry behavior
description: >-
  QueueWorker plugin IDs match the queue name, cron metadata sets the time
  budget, and the outcome of processItem() decides each item's retry.
tags:
  - drupal
  - queue
  - worker
kk_schema_version: 3
kk_id: practice-processing-queueworker-plugin-pattern
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21Attribute%21QueueWorker.php/class/QueueWorker/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueWorkerManager.php/class/QueueWorkerManager/11.x
kk_relates_to:
  - practice-processing-cron-basic-patterns
  - practice-processing-queue-error-handling-idempotency
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-drupal-mail-flow
  - practice-alter-and-debug-plugin-definitions-through-managers
kk_depends_on: []
kk_confidence: high
---
Use QueueWorker plugins for emails, API calls, synchronization, and other background work run by cron or a manual runner. They live under `Plugin\QueueWorker` with `#[QueueWorker(...)]`; the ID must match the queue name passed to `QueueFactory::get()` or `\Drupal::queue()`. `cron: ['time' => ...]` sets seconds per cron run; an empty `cron` array uses core's default, and no `cron` key keeps the worker out of core cron.

`processItem()` validates data first, and its outcome decides the item's fate:

- Returns normally: deleted. Use after success and for invalid or permanently unprocessable items.
- `DelayedRequeueException`: delayed (rate limits, backoff), if the backend supports delays.
- `RequeueException`: requeued at once (temporary failure).
- `SuspendQueueException`: released, and the queue stops until a later run (dependency outage).
- Any other exception: stays leased until retry.

Inject services through `ContainerFactoryPluginInterface` or the project's plugin autowiring standard.

<!-- kk:related:start -->
# Related

- Related: [practice-processing-cron-basic-patterns](practice-processing-cron-basic-patterns.md)
- Related: [practice-processing-queue-error-handling-idempotency](practice-processing-queue-error-handling-idempotency.md)
- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-drupal-mail-flow](../../architecture/services/map-drupal-mail-flow.md)
- Related: [practice-alter-and-debug-plugin-definitions-through-managers](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21Attribute%21QueueWorker.php/class/QueueWorker/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21Attribute%21QueueWorker.php/class/QueueWorker/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueWorkerManager.php/class/QueueWorkerManager/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueWorkerManager.php/class/QueueWorkerManager/11.x)
<!-- kk:citations:end -->
