---
type: practice
title: Develop contrib modules locally with ddev-drupal-contrib
description: >-
  The ddev-drupal-contrib add-on builds a Drupal site around a module checkout
  and runs many of the quality tools that drupal.org CI runs.
tags:
  - contrib
  - ddev
  - testing
kk_schema_version: 3
kk_id: practice-develop-contrib-modules-with-ddev-drupal-contrib
kk_derived_from:
  - 'https://github.com/ddev/ddev-drupal-contrib'
kk_relates_to:
  - practice-use-the-drupalorg-gitlab-ci-templates
  - practice-scope-tests-to-the-module
  - practice-declare-dependencies-in-composer-and-info-yml
kk_depends_on: []
kk_confidence: high
---
A contrib repository holds only the module. Run it locally with the `ddev/ddev-drupal-contrib` add-on in the checkout:

```bash
ddev config --project-type=drupal11 --docroot=web
ddev add-on get ddev/ddev-drupal-contrib
ddev start
ddev poser
ddev symlink-project
```

`ddev poser` writes a temporary `composer.contrib.json` adding `drupal/core-recommended` as a dev dependency and runs `composer update`, leaving the module's `composer.json` unchanged. `ddev symlink-project` links the module into the site, by default under `web/modules/custom`.

Checks: `ddev phpunit`, `ddev phpcs`, `ddev phpcbf`, `ddev phpstan`, `ddev eslint`, `ddev stylelint`, and `ddev nightwatch` (needs the DDEV Selenium Standalone Chrome add-on). A local pass does not guarantee a green pipeline. For another core, run `ddev core-version ^10` (or set `DRUPAL_CORE` in `.ddev/.env.web`, then `ddev restart` and `ddev poser`). Never commit the generated `web/` and `vendor/`.

<!-- kk:related:start -->
# Related

- Related: [practice-use-the-drupalorg-gitlab-ci-templates](practice-use-the-drupalorg-gitlab-ci-templates.md)
- Related: [practice-scope-tests-to-the-module](../quality/testing/practice-scope-tests-to-the-module.md)
- Related: [practice-declare-dependencies-in-composer-and-info-yml](practice-declare-dependencies-in-composer-and-info-yml.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://github.com/ddev/ddev-drupal-contrib](https://github.com/ddev/ddev-drupal-contrib)
<!-- kk:citations:end -->
