# kenkeep Index: drupal / processing / queues-cron

↑ Parent: [processing](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Design reliable queue processing for at-least-once delivery**](practice-processing-queue-error-handling-idempotency.md) to learn about: Reliable queues can repeat work: make processing idempotent, and have manual processors claim, delete, and release items explicitly. #drupal #queue #reliability
- Open [**Keep cron bounded, state-gated, and safe to retry**](practice-processing-cron-basic-patterns.md) to learn about: Cron work stays short and interval-gated with State, uses locks and resumable progress for long jobs, and hands bulk work to queues. #drupal #cron #queue
- Open [**Use QueueWorker plugins with matching IDs and typed retry behavior**](practice-processing-queueworker-plugin-pattern.md) to learn about: QueueWorker plugin IDs match the queue name, cron metadata sets the time budget, and the outcome of processItem() decides each item's retry. #drupal #queue #worker
- Open [**Use Drupal Batch API with sandbox progress and a finished callback**](practice-processing-batch-api-pattern.md) to learn about: Long-running browser-initiated processing should be modeled as a Drupal batch with chunked operations, sandbox progress, user-facing messages, and a final success/error callback. #drupal #batch #processing

## Components (what exists)
_None yet._

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #queue
- Open [**Design reliable queue processing for at-least-once delivery**](practice-processing-queue-error-handling-idempotency.md) — Reliable queues can repeat work: make processing idempotent, and have manual processors claim, delete, and release items explicitly.
- Open [**Keep cron bounded, state-gated, and safe to retry**](practice-processing-cron-basic-patterns.md) — Cron work stays short and interval-gated with State, uses locks and resumable progress for long jobs, and hands bulk work to queues.
- Open [**Use QueueWorker plugins with matching IDs and typed retry behavior**](practice-processing-queueworker-plugin-pattern.md) — QueueWorker plugin IDs match the queue name, cron metadata sets the time budget, and the outcome of processItem() decides each item's retry.
### #batch
- Open [**Use Drupal Batch API with sandbox progress and a finished callback**](practice-processing-batch-api-pattern.md) — Long-running browser-initiated processing should be modeled as a Drupal batch with chunked operations, sandbox progress, user-facing messages, and a final success/error callback.
### #cron
- Open [**Keep cron bounded, state-gated, and safe to retry**](practice-processing-cron-basic-patterns.md) — Cron work stays short and interval-gated with State, uses locks and resumable progress for long jobs, and hands bulk work to queues.
### #processing
- Open [**Use Drupal Batch API with sandbox progress and a finished callback**](practice-processing-batch-api-pattern.md) — Long-running browser-initiated processing should be modeled as a Drupal batch with chunked operations, sandbox progress, user-facing messages, and a final success/error callback.
### #reliability
- Open [**Design reliable queue processing for at-least-once delivery**](practice-processing-queue-error-handling-idempotency.md) — Reliable queues can repeat work: make processing idempotent, and have manual processors claim, delete, and release items explicitly.
### #worker
- Open [**Use QueueWorker plugins with matching IDs and typed retry behavior**](practice-processing-queueworker-plugin-pattern.md) — QueueWorker plugin IDs match the queue name, cron metadata sets the time budget, and the outcome of processItem() decides each item's retry.