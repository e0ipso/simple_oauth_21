---
type: map
title: Layout Builder Assembles Pages From Sections And Components
description: >-
  Layout Builder manages visual page assembly with sections, components,
  defaults, and optional per-entity overrides.
tags:
  - drupal
  - layout
  - content
kk_schema_version: 3
kk_id: map-layout-builder-page-assembly
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Section.php/class/Section/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionComponent.php/class/SectionComponent/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21DefaultsSectionStorage.php/class/DefaultsSectionStorage/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21OverridesSectionStorage.php/class/OverridesSectionStorage/11.x
  - 'https://www.drupal.org/project/layout_builder_restrictions'
  - 'https://www.drupal.org/project/layout_builder_styles'
  - 'https://www.drupal.org/project/layout_builder_component_attributes'
kk_relates_to:
  - practice-account-for-layout-builder-overrides
  - practice-align-content-entity-keys-with-base-fields
  - practice-define-layout-plugins-by-complexity
  - practice-extend-layout-builder-with-storage-hooks-events
kk_depends_on: []
kk_confidence: medium
---
Layout Builder is the core module for visual page assembly: blocks dragged into layout regions, for content type defaults, per-entity overrides, and landing pages.

Defaults live on entity view display config through `DefaultsSectionStorage`; per-entity layouts use `OverridesSectionStorage` and entity field storage. A `Section` holds the layout plugin, its settings, and `SectionComponent` block instances in regions.

Enable it at `/admin/structure/types/manage/{type}/display` with `Use Layout Builder`; enable per-content customization only when entities need their own layouts.

Companion contrib modules: Layout Builder Restrictions limits blocks per bundle or region, Layout Builder Styles adds UI-managed CSS classes to sections and blocks, and Layout Builder Component Attributes sets HTML attributes on components.

<!-- kk:related:start -->
# Related

- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-align-content-entity-keys-with-base-fields](practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-define-layout-plugins-by-complexity](practice-define-layout-plugins-by-complexity.md)
- Related: [practice-extend-layout-builder-with-storage-hooks-events](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Section.php/class/Section/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Section.php/class/Section/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionComponent.php/class/SectionComponent/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionComponent.php/class/SectionComponent/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21DefaultsSectionStorage.php/class/DefaultsSectionStorage/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21DefaultsSectionStorage.php/class/DefaultsSectionStorage/11.x)
[4] [https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21OverridesSectionStorage.php/class/OverridesSectionStorage/11.x](https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21OverridesSectionStorage.php/class/OverridesSectionStorage/11.x)
[5] [https://www.drupal.org/project/layout_builder_restrictions](https://www.drupal.org/project/layout_builder_restrictions)
[6] [https://www.drupal.org/project/layout_builder_styles](https://www.drupal.org/project/layout_builder_styles)
[7] [https://www.drupal.org/project/layout_builder_component_attributes](https://www.drupal.org/project/layout_builder_component_attributes)
<!-- kk:citations:end -->
