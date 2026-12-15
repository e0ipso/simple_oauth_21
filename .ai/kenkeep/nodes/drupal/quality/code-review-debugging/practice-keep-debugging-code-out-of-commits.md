---
type: practice
title: Keep debugging code out of commits
description: >-
  Use Devel, Kint, logging, Xdebug, and Web Profiler for debugging, but remove
  debug code before committing.
tags:
  - debugging
  - workflow
  - ddev
kk_schema_version: 3
kk_id: practice-keep-debugging-code-out-of-commits
kk_derived_from:
  - 'https://www.drupal.org/project/devel'
  - 'https://www.drupal.org/project/webprofiler'
  - >-
    https://ddev.readthedocs.io/en/stable/users/debugging-profiling/step-debugging/
kk_relates_to:
  - practice-processing-content-moderation-workflow-guidance
  - practice-alter-and-debug-plugin-definitions-through-managers
kk_depends_on: []
kk_confidence: high
---
Debug locally with Devel, Kint, Drupal logging, Xdebug in DDEV, and Web Profiler. Helpers such as `dpm()`, `dsm()`, `dd()`, `kint()`, and `ksm()` never get committed. `dd()` stops execution; disable Xdebug when unused, because it slows requests.

<!-- kk:related:start -->
# Related

- Related: [practice-processing-content-moderation-workflow-guidance](../../processing/workflows/practice-processing-content-moderation-workflow-guidance.md)
- Related: [practice-alter-and-debug-plugin-definitions-through-managers](practice-alter-and-debug-plugin-definitions-through-managers.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/devel](https://www.drupal.org/project/devel)
[2] [https://www.drupal.org/project/webprofiler](https://www.drupal.org/project/webprofiler)
[3] [https://ddev.readthedocs.io/en/stable/users/debugging-profiling/step-debugging/](https://ddev.readthedocs.io/en/stable/users/debugging-profiling/step-debugging/)
<!-- kk:citations:end -->
