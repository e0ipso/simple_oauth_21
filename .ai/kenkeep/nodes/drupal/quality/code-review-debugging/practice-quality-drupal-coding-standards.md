---
type: practice
title: Use Drupal PHPCS and PHPStan for module quality
description: >-
  Custom and contrib Drupal module code should be checked with Drupal and
  DrupalPractice PHPCS standards plus PHPStan, preferably level 5 or higher for
  new code.
tags:
  - quality
  - drupal
  - phpcs
  - phpstan
kk_schema_version: 3
kk_id: practice-quality-drupal-coding-standards
kk_derived_from:
  - 'https://www.drupal.org/docs/develop/standards'
  - 'https://www.drupal.org/project/coder'
  - 'https://github.com/mglaman/phpstan-drupal'
  - 'https://github.com/ddev/ddev-drupal-contrib'
  - 'https://project.pages.drupalcode.org/gitlab_templates/jobs/'
kk_relates_to:
  - practice-quality-prefer-drupal-integration-tests
kk_depends_on: []
kk_confidence: high
---
Install `drupal/coder` and run PHPCS with `--standard=Drupal,DrupalPractice` on the module path; `phpcbf` with the same standards fixes what it can. Add PHPStan with `phpstan/phpstan` and `mglaman/phpstan-drupal`; set `phpstan.neon` to the agreed level, `paths` to the module, and `drupal_root: web`.

In a contrib checkout, `ddev phpcs`, `ddev phpcbf`, and `ddev phpstan` run the same tools; drupal.org CI runs phpcs, and phpstan on current core, unless `SKIP_PHPCS` or `SKIP_PHPSTAN` is set. A pre-commit hook can run PHPCS.

Keep docblocks, parameter and return types, final newlines, the standard's line limits, and no trailing whitespace. Treat `DrupalPractice` findings as important; use `@phpstan-ignore-next-line` sparingly.

<!-- kk:related:start -->
# Related

- Related: [practice-quality-prefer-drupal-integration-tests](../testing/practice-quality-prefer-drupal-integration-tests.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/docs/develop/standards](https://www.drupal.org/docs/develop/standards)
[2] [https://www.drupal.org/project/coder](https://www.drupal.org/project/coder)
[3] [https://github.com/mglaman/phpstan-drupal](https://github.com/mglaman/phpstan-drupal)
[4] [https://github.com/ddev/ddev-drupal-contrib](https://github.com/ddev/ddev-drupal-contrib)
[5] [https://project.pages.drupalcode.org/gitlab_templates/jobs/](https://project.pages.drupalcode.org/gitlab_templates/jobs/)
<!-- kk:citations:end -->
