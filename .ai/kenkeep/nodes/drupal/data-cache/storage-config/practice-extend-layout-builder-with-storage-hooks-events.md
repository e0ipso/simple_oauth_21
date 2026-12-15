---
type: practice
title: 'Extend Layout Builder With Storage Plugins, Filters, And Events'
description: >-
  Use SectionStorage plugins, block plugin filters, events, and access checks
  for advanced Layout Builder behavior.
tags:
  - drupal
  - layout
  - plugins
kk_schema_version: 3
kk_id: practice-extend-layout-builder-with-storage-hooks-events
kk_derived_from:
  - 'https://www.drupal.org/docs/drupal-apis/layout-api'
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionStorageInterface.php/interface/SectionStorageInterface/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Event%21LayoutBuilderEvents.php/class/LayoutBuilderEvents/11.x
kk_relates_to:
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-drupal-mail-flow
  - map-layout-builder-page-assembly
kk_depends_on: []
kk_confidence: high
---
For layouts outside entities, such as a configuration page, write a `SectionStorage` plugin extending `SectionStorageBase`: it provides a storage ID, returns a `SectionListInterface`, and can declare that it handles permission checks.

Filter available blocks with `hook_plugin_filter_block__layout_builder_alter()`. Change rendered components by subscribing to `LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY` and editing the event's build. Use Layout Builder permissions for admin access and `$section_storage->access('view')` for programmatic checks.

<!-- kk:related:start -->
# Related

- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-drupal-mail-flow](../../architecture/services/map-drupal-mail-flow.md)
- Related: [map-layout-builder-page-assembly](../../content-model/layout-paragraphs/map-layout-builder-page-assembly.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/drupal-apis/layout-api](https://www.drupal.org/docs/drupal-apis/layout-api)
[2] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionStorageInterface.php/interface/SectionStorageInterface/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionStorageInterface.php/interface/SectionStorageInterface/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Event%21LayoutBuilderEvents.php/class/LayoutBuilderEvents/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Event%21LayoutBuilderEvents.php/class/LayoutBuilderEvents/11.x)
<!-- kk:citations:end -->
