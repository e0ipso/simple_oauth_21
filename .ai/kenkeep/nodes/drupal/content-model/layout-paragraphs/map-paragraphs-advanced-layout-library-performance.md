---
type: map
title: Paragraphs structure, Layout Paragraphs, and Paragraphs Library
description: >-
  Paragraphs compose content from revisioned components; Layout Paragraphs,
  Paragraphs Library, and helpers extend editing and reuse.
tags:
  - drupal
  - paragraphs
  - layout
  - site-architecture
kk_schema_version: 3
kk_id: map-paragraphs-advanced-layout-library-performance
kk_derived_from:
  - 'https://www.drupal.org/project/layout_paragraphs'
  - 'https://www.drupal.org/project/paragraphs_library'
  - 'https://www.drupal.org/project/paragraphs'
  - 'https://www.drupal.org/project/entity_reference_revisions'
kk_relates_to:
  - practice-account-for-layout-builder-overrides
  - practice-define-layout-plugins-by-complexity
  - practice-extend-layout-builder-with-storage-hooks-events
  - practice-align-content-entity-keys-with-base-fields
  - practice-keep-paragraphs-depth-and-revisions-under-control
  - practice-use-entity-reference-revisions-for-paragraph-fields
kk_depends_on: []
kk_confidence: high
---
Paragraphs is a contrib module for composing content from reusable components. It depends on Entity Reference Revisions so hosts reference specific paragraph revisions. Paragraphs store parent metadata in `parent_type`, `parent_id`, and `parent_field_name`, and behavior plugin settings in `behavior_settings`. Main tables: `paragraphs_item`, `paragraphs_item_field_data`, `paragraphs_item_revision`, `paragraphs_item_revision_field_data`.

Advanced setups add Layout Paragraphs for drag-and-drop Layout API integration, Paragraphs Library for reusable instances, and helpers such as Paragraphs Browser or Mercury Editor. For Layout Paragraphs, set the host reference field widget to `layout_paragraphs`, with settings such as preview view mode, nesting depth, and required layouts; section paragraph types become layout containers when the type enables the Layout Paragraphs behavior. Paragraphs Library stores reusable library items that editors pick with the widget's `From library` option.

<!-- kk:related:start -->
# Related

- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-define-layout-plugins-by-complexity](practice-define-layout-plugins-by-complexity.md)
- Related: [practice-extend-layout-builder-with-storage-hooks-events](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md)
- Related: [practice-align-content-entity-keys-with-base-fields](practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-keep-paragraphs-depth-and-revisions-under-control](practice-keep-paragraphs-depth-and-revisions-under-control.md)
- Related: [practice-use-entity-reference-revisions-for-paragraph-fields](practice-use-entity-reference-revisions-for-paragraph-fields.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/layout_paragraphs](https://www.drupal.org/project/layout_paragraphs)
[2] [https://www.drupal.org/project/paragraphs_library](https://www.drupal.org/project/paragraphs_library)
[3] [https://www.drupal.org/project/paragraphs](https://www.drupal.org/project/paragraphs)
[4] [https://www.drupal.org/project/entity_reference_revisions](https://www.drupal.org/project/entity_reference_revisions)
<!-- kk:citations:end -->
