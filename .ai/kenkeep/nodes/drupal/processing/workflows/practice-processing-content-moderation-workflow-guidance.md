---
type: practice
title: Treat moderation_state as the source of truth for moderated content
description: >-
  Content Moderation extends Drupal publishing with workflow states and
  transitions; code should use moderation services and transition validation
  rather than setting status directly.
tags:
  - drupal
  - moderation
  - workflow
kk_schema_version: 3
kk_id: practice-processing-content-moderation-workflow-guidance
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21ModerationInformationInterface.php/interface/ModerationInformationInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21StateTransitionValidationInterface.php/interface/StateTransitionValidationInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21Permissions.php/class/Permissions/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Attribute%21WorkflowType.php/class/WorkflowType/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Plugin%21WorkflowTypeBase.php/class/WorkflowTypeBase/11.x
kk_relates_to:
  - map-advanced-drupal-service-patterns
  - map-ajax-command-reference-surface
  - practice-account-for-layout-builder-overrides
  - practice-align-content-entity-keys-with-base-fields
kk_depends_on: []
kk_confidence: high
---
`content_moderation` adds editorial states such as Draft, Review, and Published. Bundles join a Workflow entity through the ContentModeration workflow type plugin, which also exposes states and transitions. Custom workflow behavior goes in a `WorkflowType` plugin extending `WorkflowTypeBase`.

Use `content_moderation.moderation_information` (`ModerationInformationInterface`) to detect moderated entities, resolve workflows, and find pending and live revisions. Transition by setting `moderation_state` and saving. Never set `status` directly on moderated entities: presave syncs it from the state's published flag.

Validate user transitions with `content_moderation.state_transition_validation`; transition permissions are `use <workflow_id> transition <transition_id>`. React to state changes in `hook_entity_presave` by comparing original and new `moderation_state`.

<!-- kk:related:start -->
# Related

- Related: [map-advanced-drupal-service-patterns](../../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [map-ajax-command-reference-surface](../../presentation/frontend-theme/map-ajax-command-reference-surface.md)
- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-align-content-entity-keys-with-base-fields](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21ModerationInformationInterface.php/interface/ModerationInformationInterface/11.x](https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21ModerationInformationInterface.php/interface/ModerationInformationInterface/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21StateTransitionValidationInterface.php/interface/StateTransitionValidationInterface/11.x](https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21StateTransitionValidationInterface.php/interface/StateTransitionValidationInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21Permissions.php/class/Permissions/11.x](https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21Permissions.php/class/Permissions/11.x)
[4] [https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Attribute%21WorkflowType.php/class/WorkflowType/11.x](https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Attribute%21WorkflowType.php/class/WorkflowType/11.x)
[5] [https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Plugin%21WorkflowTypeBase.php/class/WorkflowTypeBase/11.x](https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Plugin%21WorkflowTypeBase.php/class/WorkflowTypeBase/11.x)
<!-- kk:citations:end -->
