---
type: practice
title: Tag custom normalizers explicitly
description: >-
  Custom serialization normalizers need an explicit normalizer service tag with
  priority.
tags:
  - http
  - serialization
  - services
kk_schema_version: 3
kk_id: practice-tag-custom-normalizers-explicitly
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21serialization%21serialization.services.yml/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21ContentEntityNormalizer.php/class/ContentEntityNormalizer/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21NormalizerBase.php/class/NormalizerBase/11.x
kk_relates_to:
  - map-advanced-drupal-service-patterns
  - map-drupal-service-definitions-and-common-services
  - practice-use-jsonrpc-for-business-logic
kk_depends_on: []
kk_confidence: high
---
A custom normalizer extends a base such as `ContentEntityNormalizer`, declares its class or interface in `getSupportedTypes()`, and adds computed values or removes internal fields in `normalize()`.

Register it as a service with an explicit `normalizer` tag and `priority`. These tags are not autoconfigured, so keep the tag even when service defaults use autowire and autoconfigure.

<!-- kk:related:start -->
# Related

- Related: [map-advanced-drupal-service-patterns](../architecture/services/map-advanced-drupal-service-patterns.md)
- Related: [map-drupal-service-definitions-and-common-services](../architecture/services/map-drupal-service-definitions-and-common-services.md)
- Related: [practice-use-jsonrpc-for-business-logic](practice-use-jsonrpc-for-business-logic.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21modules%21serialization%21serialization.services.yml/11.x](https://api.drupal.org/api/drupal/core%21modules%21serialization%21serialization.services.yml/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21ContentEntityNormalizer.php/class/ContentEntityNormalizer/11.x](https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21ContentEntityNormalizer.php/class/ContentEntityNormalizer/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21NormalizerBase.php/class/NormalizerBase/11.x](https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21NormalizerBase.php/class/NormalizerBase/11.x)
<!-- kk:citations:end -->
