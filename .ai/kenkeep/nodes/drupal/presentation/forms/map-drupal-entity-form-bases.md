---
type: map
title: Drupal entity form bases
description: >-
  Entity forms use ContentEntityForm or EntityForm, register handlers, and
  access the edited entity through the form object.
tags:
  - forms
  - entities
  - drupal
kk_schema_version: 3
kk_id: map-drupal-entity-form-bases
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21ContentEntityForm.php/class/ContentEntityForm/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityForm.php/class/EntityForm/11.x
kk_relates_to:
  - practice-align-content-entity-keys-with-base-fields
  - practice-prefer-entity-query-for-entity-retrieval
kk_depends_on: []
kk_confidence: medium
---
Content entity forms extend `ContentEntityForm`, call `parent::form()` to build fields from the form display, and usually override `save()` to add messages and redirects after `parent::save()`.

Config entity forms extend `EntityForm`, usually with label and machine_name elements whose exists callback loads from entity storage. Register form handlers on the entity type for the default, add, edit, and delete operations. The edited entity is `$this->entity`; add custom actions by overriding `actions()`.

<!-- kk:related:start -->
# Related

- Related: [practice-align-content-entity-keys-with-base-fields](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md)
- Related: [practice-prefer-entity-query-for-entity-retrieval](../../content-model/entities-fields/practice-prefer-entity-query-for-entity-retrieval.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21ContentEntityForm.php/class/ContentEntityForm/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21ContentEntityForm.php/class/ContentEntityForm/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityForm.php/class/EntityForm/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityForm.php/class/EntityForm/11.x)
<!-- kk:citations:end -->
