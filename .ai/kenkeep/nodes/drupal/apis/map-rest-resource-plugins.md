---
type: map
title: REST resources are ResourceBase plugins
description: >-
  Custom REST endpoints live as Plugin\rest\resource classes with RestResource
  attributes and resource config.
tags:
  - http
  - rest
  - plugins
kk_schema_version: 3
kk_id: map-rest-resource-plugins
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Attribute%21RestResource.php/class/RestResource/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Plugin%21ResourceBase.php/class/ResourceBase/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21ModifiedResourceResponse.php/class/ModifiedResourceResponse/11.x
kk_relates_to:
  - practice-use-jsonrpc-for-business-logic
  - practice-alter-and-debug-plugin-definitions-through-managers
  - practice-set-cache-metadata-on-block-plugin-builds
kk_depends_on: []
kk_confidence: medium
---
Custom REST resources live in the `Plugin\rest\resource` namespace and extend `ResourceBase`. Drupal 10/11 use the `#[RestResource]` attribute with an ID, label, and URI paths such as canonical and create; annotations are legacy.

Configuration such as `rest.resource.mymodule_items.yml` enables the resource and declares methods, formats, and authentication providers. Reads return `ResourceResponse` with cacheable dependencies; mutations return `ModifiedResourceResponse` with an explicit status such as 201.

<!-- kk:related:start -->
# Related

- Related: [practice-use-jsonrpc-for-business-logic](practice-use-jsonrpc-for-business-logic.md)
- Related: [practice-alter-and-debug-plugin-definitions-through-managers](../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md)
- Related: [practice-set-cache-metadata-on-block-plugin-builds](../data-cache/cache-render/cache-metadata/practice-set-cache-metadata-on-block-plugin-builds.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Attribute%21RestResource.php/class/RestResource/11.x](https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Attribute%21RestResource.php/class/RestResource/11.x)
[2] [https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Plugin%21ResourceBase.php/class/ResourceBase/11.x](https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Plugin%21ResourceBase.php/class/ResourceBase/11.x)
[3] [https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21ModifiedResourceResponse.php/class/ModifiedResourceResponse/11.x](https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21ModifiedResourceResponse.php/class/ModifiedResourceResponse/11.x)
<!-- kk:citations:end -->
