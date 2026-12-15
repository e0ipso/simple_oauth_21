---
type: practice
title: Drupal Metatag custom tags and groups
description: >-
  Metatag extensions add annotated tag and group plugins, then read effective
  tags through the metatag.manager service.
tags:
  - drupal
  - seo
  - metatag
  - plugins
kk_schema_version: 3
kk_id: practice-drupal-metatag-plugins-use-annotated-tags-and-groups
kk_derived_from:
  - 'https://www.drupal.org/project/metatag'
  - 'https://www.drupal.org/project/schema_metatag'
kk_relates_to:
  - practice-drupal-field-group-formatters-use-annotations
  - map-derivative-plugins-generate-dynamic-plugin-instances
  - map-drupal-mail-flow
kk_depends_on: []
kk_confidence: high
---
If the project already uses `drupal/metatag`, extend it as follows. This alone does not justify a dependency on `metatag` (see the contrib dependencies node).

Custom tags are `@MetatagTag` annotated plugins on bases such as `MetaNameBase`; admin UI groups are `@MetatagGroup` annotated plugins on `GroupBase`. Discovery uses annotations, not PHP 8 attributes. Set the tag type to `image` for image metadata. Get an entity's tags with defaults applied from `metatag.manager` with `tagsFromEntityWithDefaults($entity)`.

Google Scholar tags are not a Schema.org solution. If the project already uses `schema_metatag`, put Schema.org data there; the same dependency rule applies to `schema_metatag`.

<!-- kk:related:start -->
# Related

- Related: [practice-drupal-field-group-formatters-use-annotations](../../presentation/forms/practice-drupal-field-group-formatters-use-annotations.md)
- Related: [map-derivative-plugins-generate-dynamic-plugin-instances](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md)
- Related: [map-drupal-mail-flow](../../architecture/services/map-drupal-mail-flow.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/metatag](https://www.drupal.org/project/metatag)
[2] [https://www.drupal.org/project/schema_metatag](https://www.drupal.org/project/schema_metatag)
<!-- kk:citations:end -->
