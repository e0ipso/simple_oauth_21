---
type: practice
title: Use Entity Reference Revisions For Paragraph Fields
description: >-
  Paragraph fields should reference specific paragraph revisions so host
  revisions cascade to child revisions.
tags:
  - drupal
  - paragraphs
  - revisions
  - site-architecture
kk_schema_version: 3
kk_id: practice-use-entity-reference-revisions-for-paragraph-fields
kk_derived_from:
  - 'https://www.drupal.org/project/paragraphs'
  - 'https://www.drupal.org/project/entity_reference_revisions'
kk_relates_to:
  - map-paragraphs-advanced-layout-library-performance
  - practice-keep-paragraphs-depth-and-revisions-under-control
kk_depends_on: []
kk_confidence: high
---
Paragraph fields use the `entity_reference_revisions` field type targeting `paragraph`, with handler settings that limit the allowed bundles, not plain entity references. A plain reference stores only `target_id`; ERR also stores `target_revision_id`, so each host revision points at the intended paragraph revision, revisions cascade from host to child, and `$item->entity` loads that revision.

Paragraphs already depends on ERR. Do not add `paragraphs` or `entity_reference_revisions` as a dependency for this advice alone; a contrib module declares `entity_reference_revisions` only when its own code uses that API.

<!-- kk:related:start -->
# Related

- Related: [map-paragraphs-advanced-layout-library-performance](map-paragraphs-advanced-layout-library-performance.md)
- Related: [practice-keep-paragraphs-depth-and-revisions-under-control](practice-keep-paragraphs-depth-and-revisions-under-control.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/paragraphs](https://www.drupal.org/project/paragraphs)
[2] [https://www.drupal.org/project/entity_reference_revisions](https://www.drupal.org/project/entity_reference_revisions)
<!-- kk:citations:end -->
