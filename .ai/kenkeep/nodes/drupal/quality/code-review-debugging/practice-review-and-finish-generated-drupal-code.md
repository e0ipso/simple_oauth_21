---
type: practice
title: Review and finish generated Drupal code
description: >-
  After Drush generation, review files, add logic and dependencies, rebuild
  cache, add tests, and run quality tools.
tags:
  - drush
  - generators
  - workflow
kk_schema_version: 3
kk_id: practice-review-and-finish-generated-drupal-code
kk_derived_from:
  - 'https://www.drush.org/latest/generators/'
  - 'https://www.drush.org/latest/commands/generate/'
  - 'https://www.drupal.org/docs/develop/standards'
kk_relates_to:
  - practice-define-drush-commands-with-attributes-and-autowiring
  - map-drupal-migrate-api-reference
  - practice-processing-content-moderation-workflow-guidance
kk_depends_on: []
kk_confidence: medium
---
Drush generator output is boilerplate to review and complete. Preview with `--dry-run`, run non-interactively with `--answer`, and take care with `--replace`. Afterwards, review the files, add the logic, inject dependencies, run `vendor/bin/drush cr`, write tests, and pass `phpcs` and `phpstan`.

<!-- kk:related:start -->
# Related

- Related: [practice-define-drush-commands-with-attributes-and-autowiring](../../tooling/practice-define-drush-commands-with-attributes-and-autowiring.md)
- Related: [map-drupal-migrate-api-reference](../../tooling/map-drupal-migrate-api-reference.md)
- Related: [practice-processing-content-moderation-workflow-guidance](../../processing/workflows/practice-processing-content-moderation-workflow-guidance.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drush.org/latest/generators/](https://www.drush.org/latest/generators/)
[2] [https://www.drush.org/latest/commands/generate/](https://www.drush.org/latest/commands/generate/)
[3] [https://www.drupal.org/docs/develop/standards](https://www.drupal.org/docs/develop/standards)
<!-- kk:citations:end -->
