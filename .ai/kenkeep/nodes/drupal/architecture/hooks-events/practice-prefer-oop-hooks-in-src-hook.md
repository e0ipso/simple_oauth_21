---
type: practice
title: Use OOP hooks in src/Hook
description: >-
  Drupal 11.1+ hooks are #[Hook] classes under src/Hook; only early
  install/update and meta hooks stay procedural, and requirements hooks have
  newer replacements.
tags:
  - drupal
  - hooks
  - oop
kk_schema_version: 3
kk_id: practice-prefer-oop-hooks-in-src-hook
kk_derived_from:
  - 'https://www.drupal.org/node/3442349'
  - 'https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x'
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21LegacyHook.php/class/LegacyHook/11.x
  - 'https://www.drupal.org/node/3551652'
  - 'https://www.drupal.org/node/3549685'
  - 'https://www.drupal.org/node/3492429'
  - 'https://www.drupal.org/docs/drupal-apis/update-api'
kk_relates_to:
  - practice-choose-entity-lifecycle-hooks-by-save-phase
  - practice-use-event-subscribers-for-events-not-entity-operations
  - practice-define-drush-commands-with-attributes-and-autowiring
  - practice-account-for-layout-builder-overrides
  - practice-account-for-render-cache-max-age-gotchas
kk_depends_on: []
kk_confidence: medium
---
On Drupal 11.1+, OOP hooks are the source of truth: final classes in `src/Hook/` whose methods, or single-purpose `__invoke()`, carry `#[Hook('hook_name_without_prefix')]`. Inject services through the constructor, with Symfony `#[Autowire]` where needed.

Only hooks that cannot be class methods stay procedural: `hook_hook_info()`, `hook_module_implements_alter()`, and install/update hooks such as `hook_install()`, `hook_schema()`, `hook_update_N()`, and `hook_post_update_NAME()`. On 11.2+, replace `hook_requirements()` phases with `InstallRequirementsInterface`, `hook_runtime_requirements()`, or `hook_update_requirements()`; `hook_requirements()` is deprecated in 11.3.

Themes can use `#[Hook]` classes in `src/Hook/` from 11.3, with limits; older themes need procedural hooks. To support 10.1-11.0, register the hook class as an autowired service and keep a procedural shim marked `#[LegacyHook]` that delegates to it.

Run `drush cr` after changing hook classes; check registration with `\Drupal::service('module_handler')->hasImplementations('form_alter')`.

<!-- kk:related:start -->
# Related

- Related: [practice-choose-entity-lifecycle-hooks-by-save-phase](../../content-model/entities-fields/practice-choose-entity-lifecycle-hooks-by-save-phase.md)
- Related: [practice-use-event-subscribers-for-events-not-entity-operations](practice-use-event-subscribers-for-events-not-entity-operations.md)
- Related: [practice-define-drush-commands-with-attributes-and-autowiring](../../tooling/practice-define-drush-commands-with-attributes-and-autowiring.md)
- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
- Related: [practice-account-for-render-cache-max-age-gotchas](../../data-cache/cache-render/cache-metadata/practice-account-for-render-cache-max-age-gotchas.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/node/3442349](https://www.drupal.org/node/3442349)
[2] [https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x](https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x)
[4] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21LegacyHook.php/class/LegacyHook/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21LegacyHook.php/class/LegacyHook/11.x)
[5] [https://www.drupal.org/node/3551652](https://www.drupal.org/node/3551652)
[6] [https://www.drupal.org/node/3549685](https://www.drupal.org/node/3549685)
[7] [https://www.drupal.org/node/3492429](https://www.drupal.org/node/3492429)
[8] [https://www.drupal.org/docs/drupal-apis/update-api](https://www.drupal.org/docs/drupal-apis/update-api)
<!-- kk:citations:end -->
