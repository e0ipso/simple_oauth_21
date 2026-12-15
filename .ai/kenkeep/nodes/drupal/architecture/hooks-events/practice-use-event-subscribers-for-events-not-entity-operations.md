---
type: practice
title: 'Use subscribers for events, entity hooks for entities'
description: >-
  Event subscribers are documented for kernel, config, and custom events; entity
  operations should use entity hooks instead.
tags:
  - drupal
  - events
  - hooks
kk_schema_version: 3
kk_id: practice-use-event-subscribers-for-events-not-entity-operations
kk_derived_from:
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/events/11.x'
  - 'https://www.drupal.org/node/3357408'
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x'
kk_relates_to:
  - practice-choose-entity-lifecycle-hooks-by-save-phase
  - practice-prefer-oop-hooks-in-src-hook
  - practice-cache-computed-service-data-with-cachebackendinterface
  - practice-register-custom-plugin-managers-with-default-plugin-manager-parent
  - practice-register-media-library-custom-openers-as-services
kk_depends_on: []
kk_confidence: medium
---
Put event subscribers in `src/EventSubscriber/` and implement `EventSubscriberInterface` for kernel, config, HTTP exception, and custom events. `getSubscribedEvents()` maps event names to callbacks and priorities. With `autoconfigure: true` the service is tagged automatically; otherwise add the `event_subscriber` tag.

A custom event has its own event object and a stable name, and is dispatched through the event dispatcher.

Entity operations belong in entity hooks, not subscribers: OOP hooks on 11.1+, procedural hooks or legacy shims for 10.x and 11.0.

<!-- kk:related:start -->
# Related

- Related: [practice-choose-entity-lifecycle-hooks-by-save-phase](../../content-model/entities-fields/practice-choose-entity-lifecycle-hooks-by-save-phase.md)
- Related: [practice-prefer-oop-hooks-in-src-hook](practice-prefer-oop-hooks-in-src-hook.md)
- Related: [practice-cache-computed-service-data-with-cachebackendinterface](../../data-cache/cache-render/cache-metadata/practice-cache-computed-service-data-with-cachebackendinterface.md)
- Related: [practice-register-custom-plugin-managers-with-default-plugin-manager-parent](../services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md)
- Related: [practice-register-media-library-custom-openers-as-services](../../presentation/frontend-theme/practice-register-media-library-custom-openers-as-services.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21core.api.php/group/events/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/events/11.x)
[2] [https://www.drupal.org/node/3357408](https://www.drupal.org/node/3357408)
[3] [https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x)
<!-- kk:citations:end -->
