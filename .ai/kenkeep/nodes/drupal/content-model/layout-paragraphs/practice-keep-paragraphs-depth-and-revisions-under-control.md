---
type: practice
title: Keep Paragraphs Depth And Revisions Under Control
description: >-
  Limit nesting, plan for ERR revision growth, and choose widget modes that keep
  large paragraph forms usable.
tags:
  - drupal
  - paragraphs
  - performance
  - site-architecture
kk_schema_version: 3
kk_id: practice-keep-paragraphs-depth-and-revisions-under-control
kk_derived_from:
  - 'https://www.drupal.org/project/paragraphs'
  - 'https://www.drupal.org/project/entity_reference_revisions'
  - 'https://www.drupal.org/project/layout_paragraphs'
kk_relates_to:
  - map-paragraphs-advanced-layout-library-performance
  - practice-prefer-entity-query-for-entity-retrieval
kk_depends_on: []
kk_confidence: high
---
Keep nesting shallow, such as `node -> paragraph -> paragraph`; justify anything deeper, because revision loading and edit forms get more expensive.

Entity Reference Revisions grows paragraph revision history with every host revision. Plan reference-aware cleanup; never delete paragraph revisions blindly, because older host revisions may still point at them. Large forms may need module updates, patches, or simpler component models.

With many paragraphs, set the widget's default edit mode to `closed` (collapsed); `preview` shows rendered previews and `open` keeps forms expanded.

<!-- kk:related:start -->
# Related

- Related: [map-paragraphs-advanced-layout-library-performance](map-paragraphs-advanced-layout-library-performance.md)
- Related: [practice-prefer-entity-query-for-entity-retrieval](../entities-fields/practice-prefer-entity-query-for-entity-retrieval.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/paragraphs](https://www.drupal.org/project/paragraphs)
[2] [https://www.drupal.org/project/entity_reference_revisions](https://www.drupal.org/project/entity_reference_revisions)
[3] [https://www.drupal.org/project/layout_paragraphs](https://www.drupal.org/project/layout_paragraphs)
<!-- kk:citations:end -->
