---
type: map
title: Typed Entity wrapper structure
description: >-
  Business wrappers live under WrappedEntities and typed repository plugins
  expose wrapped entity loading.
tags:
  - drupal
  - entities
  - typed-entity
kk_schema_version: 3
kk_id: map-typed-entity-wrapper-structure
kk_derived_from:
  - 'https://www.drupal.org/project/typed_entity'
kk_relates_to:
  - practice-keep-business-logic-out-of-entity-classes
  - practice-align-content-entity-keys-with-base-fields
  - practice-prefer-entity-query-for-entity-retrieval
kk_depends_on: []
kk_confidence: medium
---
Typed Entity wrappers extend `WrappedEntityBase`, usually in `src/WrappedEntities`, with an interface when needed.

Repositories are plugins that extend `TypedRepositoryBase`, usually in `src/Plugin/TypedRepositories`, with finder methods such as `findPending()` or `findByAuthor()` that return wrapped entities. Older service-style repositories are migration references only.

<!-- kk:related:start -->
# Related

- Related: [practice-keep-business-logic-out-of-entity-classes](practice-keep-business-logic-out-of-entity-classes.md)
- Related: [practice-align-content-entity-keys-with-base-fields](../layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-prefer-entity-query-for-entity-retrieval](practice-prefer-entity-query-for-entity-retrieval.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/typed_entity](https://www.drupal.org/project/typed_entity)
<!-- kk:citations:end -->
