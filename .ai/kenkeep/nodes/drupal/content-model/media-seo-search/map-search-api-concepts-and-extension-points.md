---
type: map
title: Search API concepts and extension points
description: >-
  Search API indexes content through indexes, servers, datasources, and
  processors.
tags:
  - search
  - drupal
  - api
kk_schema_version: 3
kk_id: map-search-api-concepts-and-extension-points
kk_derived_from:
  - 'https://www.drupal.org/project/search_api'
  - >-
    https://www.drupal.org/docs/8/modules/search-api/developer-documentation/create-custom-fields-using-a-custom-processor
kk_relates_to:
  - practice-handle-search-api-indexing-gotchas
  - practice-processing-queue-error-handling-idempotency
  - practice-account-for-layout-builder-overrides
kk_depends_on: []
kk_confidence: medium
---
Search API is the indexing framework: an index defines what to index, a server is the backend (Database, Solr, Elasticsearch), a datasource supplies the items, and processors transform indexed data.

Queries come from an index query object with keys, conditions, sorts, and ranges; each result item can load its original object. Extend it with processors (`ProcessorPluginBase`), datasources (`DatasourcePluginBase`), and programmatic indexing through the `Index` entity.

<!-- kk:related:start -->
# Related

- Related: [practice-handle-search-api-indexing-gotchas](practice-handle-search-api-indexing-gotchas.md)
- Related: [practice-processing-queue-error-handling-idempotency](../../processing/queues-cron/practice-processing-queue-error-handling-idempotency.md)
- Related: [practice-account-for-layout-builder-overrides](../../data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://www.drupal.org/project/search_api](https://www.drupal.org/project/search_api)
[2] [https://www.drupal.org/docs/8/modules/search-api/developer-documentation/create-custom-fields-using-a-custom-processor](https://www.drupal.org/docs/8/modules/search-api/developer-documentation/create-custom-fields-using-a-custom-processor)
<!-- kk:citations:end -->
