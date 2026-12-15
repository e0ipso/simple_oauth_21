---
type: practice
title: Use dedicated PSR-3 logger channels
description: >-
  Define one logger channel per module and inject that channel as
  Psr\Log\LoggerInterface.
tags:
  - drupal
  - logging
  - services
kk_schema_version: 3
kk_id: practice-use-dedicated-psr3-logger-channels
kk_derived_from:
  - 'https://www.drupal.org/docs/8/api/logging-api/overview'
  - >-
    https://api.drupal.org/api/drupal/core%21core.services.yml/service/logger.channel_base/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Logger%21LoggerChannelInterface.php/interface/LoggerChannelInterface/11.x
kk_relates_to:
  - map-advanced-drupal-service-patterns
  - map-drupal-service-definitions-and-common-services
  - practice-use-event-subscribers-for-events-not-entity-operations
kk_depends_on: []
kk_confidence: high
---
Each module defines a `logger.channel.<module>` service from `logger.channel_base` with the module name as argument. Inject it and type-hint `Psr\Log\LoggerInterface`; use static `\Drupal::logger()` only in procedural code such as hooks. Never log to another module's channel.

Choose PSR-3 levels by severity, and pass dynamic values through the context array with Drupal placeholders.

<!-- kk:related:start -->
# Related

- Related: [map-advanced-drupal-service-patterns](map-advanced-drupal-service-patterns.md)
- Related: [map-drupal-service-definitions-and-common-services](map-drupal-service-definitions-and-common-services.md)
- Related: [practice-use-event-subscribers-for-events-not-entity-operations](../hooks-events/practice-use-event-subscribers-for-events-not-entity-operations.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/8/api/logging-api/overview](https://www.drupal.org/docs/8/api/logging-api/overview)
[2] [https://api.drupal.org/api/drupal/core%21core.services.yml/service/logger.channel_base/11.x](https://api.drupal.org/api/drupal/core%21core.services.yml/service/logger.channel_base/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Logger%21LoggerChannelInterface.php/interface/LoggerChannelInterface/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Logger%21LoggerChannelInterface.php/interface/LoggerChannelInterface/11.x)
<!-- kk:citations:end -->
