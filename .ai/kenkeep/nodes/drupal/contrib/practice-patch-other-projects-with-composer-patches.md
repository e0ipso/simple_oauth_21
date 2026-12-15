---
type: practice
title: Patch other projects with composer-patches, never in place
description: >-
  Fix a bug in core or another contrib project with an upstream issue and a
  patch applied by cweagans/composer-patches, not by editing vendor code.
tags:
  - contrib
  - composer
  - patches
kk_schema_version: 3
kk_id: practice-patch-other-projects-with-composer-patches
kk_derived_from:
  - 'https://github.com/cweagans/composer-patches'
  - 'https://docs.cweagans.net/composer-patches/usage/defining-patches/'
  - 'https://www.drupal.org/docs/develop/using-composer/manage-dependencies'
kk_relates_to:
  - practice-declare-dependencies-in-composer-and-info-yml
  - practice-use-the-drupalorg-gitlab-ci-templates
  - practice-keep-backwards-compatibility-with-semver-and-deprecations
kk_depends_on: []
kk_confidence: medium
---
Never edit files in `web/core`, `web/modules/contrib`, or `vendor`; Composer overwrites them. Fix upstream in an issue's merge request or patch, and apply it with `cweagans/composer-patches` in the root `composer.json` of the site or local environment:

```json
"extra": {
    "patches": {
        "drupal/core": {
            "Short description and upstream issue URL": "patches/core-1234567.patch"
        }
    }
}
```

Paths are relative to that root project. Commit the patch file; a remote URL can change. Core patches apply at level `-p2`.

A contrib module must not rely on a patch in its own `composer.json`; whether sites apply dependency patches depends on their setup. Require a release that has the fix, or work around it in the module's code and link the upstream issue.

<!-- kk:related:start -->
# Related

- Related: [practice-declare-dependencies-in-composer-and-info-yml](practice-declare-dependencies-in-composer-and-info-yml.md)
- Related: [practice-use-the-drupalorg-gitlab-ci-templates](practice-use-the-drupalorg-gitlab-ci-templates.md)
- Related: [practice-keep-backwards-compatibility-with-semver-and-deprecations](practice-keep-backwards-compatibility-with-semver-and-deprecations.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://github.com/cweagans/composer-patches](https://github.com/cweagans/composer-patches)
[2] [https://docs.cweagans.net/composer-patches/usage/defining-patches/](https://docs.cweagans.net/composer-patches/usage/defining-patches/)
[3] [https://www.drupal.org/docs/develop/using-composer/manage-dependencies](https://www.drupal.org/docs/develop/using-composer/manage-dependencies)
<!-- kk:citations:end -->
