---
type: practice
title: Drupal Pathauto alias generation
description: >-
  Pathauto provides annotated alias type plugins, tokenized alias patterns, and
  services for generating or updating entity aliases.
tags:
  - drupal
  - seo
  - pathauto
  - aliases
kk_schema_version: 3
kk_id: practice-drupal-pathauto-alias-types-patterns-and-generation
kk_derived_from:
  - 'https://www.drupal.org/project/pathauto'
  - >-
    https://www.drupal.org/docs/extending-drupal/contributed-modules/contributed-module-documentation/pathauto
kk_relates_to:
  - practice-drupal-field-group-formatters-use-annotations
  - practice-drupal-metatag-plugins-use-annotated-tags-and-groups
  - practice-drupal-redirect-programmatic-redirects-and-events
kk_depends_on: []
kk_confidence: high
---
If the project already uses `drupal/pathauto`, extend it as follows. This alone does not justify a dependency on `pathauto` (see the contrib dependencies node).

Custom alias types extend `AliasTypeBase` with an `@AliasType` annotation (id, label, types, context definitions; not PHP 8 attributes) and implement `getSourcePrefix()` and `applies()`.

Set token patterns such as `[node:content-type]/[node:title]` at `/admin/config/search/path/patterns`; browse tokens at `/admin/help/token`. Create or update aliases through `pathauto.generator`: `createEntityAlias($entity, 'insert')` or `updateEntityAlias($entity, 'update')`. Bulk generation is at `/admin/config/search/path/update_bulk`. Transliteration and punctuation are configuration; never hard-code them.

<!-- kk:related:start -->
# Related

- Related: [practice-drupal-field-group-formatters-use-annotations](../../presentation/forms/practice-drupal-field-group-formatters-use-annotations.md)
- Related: [practice-drupal-metatag-plugins-use-annotated-tags-and-groups](practice-drupal-metatag-plugins-use-annotated-tags-and-groups.md)
- Related: [practice-drupal-redirect-programmatic-redirects-and-events](../../presentation/routing-navigation/practice-drupal-redirect-programmatic-redirects-and-events.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/pathauto](https://www.drupal.org/project/pathauto)
[2] [https://www.drupal.org/docs/extending-drupal/contributed-modules/contributed-module-documentation/pathauto](https://www.drupal.org/docs/extending-drupal/contributed-modules/contributed-module-documentation/pathauto)
<!-- kk:citations:end -->
