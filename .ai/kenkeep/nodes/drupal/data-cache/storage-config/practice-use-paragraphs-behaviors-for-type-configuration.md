---
type: practice
title: Use Paragraphs Behaviors For Type-Level Configuration
description: >-
  Behaviors add configurable paragraph functionality through plugins without
  subclassing paragraph entities.
tags:
  - drupal
  - paragraphs
  - plugins
kk_schema_version: 3
kk_id: practice-use-paragraphs-behaviors-for-type-configuration
kk_derived_from:
  - 'https://www.drupal.org/project/paragraphs'
  - >-
    https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/ParagraphsBehaviorInterface.php
  - >-
    https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/Entity/Paragraph.php
kk_relates_to:
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-drupal-mail-flow
  - map-paragraphs-advanced-layout-library-performance
kk_depends_on: []
kk_confidence: high
---
If the project uses Paragraphs, extend paragraph functionality with behavior plugins, not subclasses. This alone does not justify a dependency on `paragraphs` (see the contrib dependencies node).

A behavior plugin adds settings fields in `buildBehaviorForm()` and applies them during render alteration or preprocessing. Site builders enable behaviors per paragraph type at `/admin/structure/paragraphs_type/{type}`; providing the plugin does not enable it. Settings are stored per paragraph in the serialized `behavior_settings` base field: read them with `$paragraph->getBehaviorSetting($plugin_id, $key)`, and write them with `$paragraph->setBehaviorSettings($plugin_id, $settings)` before saving.

<!-- kk:related:start -->
# Related

- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-drupal-mail-flow](../../architecture/services/map-drupal-mail-flow.md)
- Related: [map-paragraphs-advanced-layout-library-performance](../../content-model/layout-paragraphs/map-paragraphs-advanced-layout-library-performance.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/paragraphs](https://www.drupal.org/project/paragraphs)
[2] [https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/ParagraphsBehaviorInterface.php](https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/ParagraphsBehaviorInterface.php)
[3] [https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/Entity/Paragraph.php](https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/Entity/Paragraph.php)
<!-- kk:citations:end -->
