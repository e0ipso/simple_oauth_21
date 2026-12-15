---
schema_version: 3
nodes_hash: 'sha256:0ccbce6017b104ea48b399e2497925c76fca1fa40ef3210ae65caea23ebe72ea'
node_count: 128
---
# kenkeep Graph

Total nodes: 128

## map-advanced-drupal-service-patterns

- **kind:** map
- **title:** Advanced Drupal service patterns
- **path:** drupal/architecture/services/map-advanced-drupal-service-patterns.md
- **tags:** drupal, services, di
- **relates_to:** map-drupal-service-definitions-and-common-services, practice-cache-computed-service-data-with-cachebackendinterface, practice-register-custom-plugin-managers-with-default-plugin-manager-parent
- **derived_from:** https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/structure-of-a-service-file, https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/altering-existing-services-providing-dynamic-services

## map-ajax-command-reference-surface

- **kind:** map
- **title:** AJAX command reference surface
- **path:** drupal/presentation/frontend-theme/map-ajax-command-reference-surface.md
- **tags:** frontend, ajax, reference, drupal
- **relates_to:** practice-use-drupal-ajax-form-patterns, practice-attach-frontend-assets-through-libraries, practice-modal-dialog-route-links
- **derived_from:** https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21CommandInterface.php/interface/CommandInterface/11.x, https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x

## map-derivative-plugins-generate-dynamic-plugin-instances

- **kind:** map
- **title:** Derivative plugins generate dynamic plugin instances
- **path:** drupal/architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md
- **tags:** drupal, plugins, derivatives
- **relates_to:** practice-alter-and-debug-plugin-definitions-through-managers, practice-set-cache-metadata-on-block-plugin-builds, practice-define-action-plugins-with-access-and-type-scope
- **derived_from:** https://www.drupal.org/docs/drupal-apis/plugin-api/plugin-derivatives, https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-entity-dependencies, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Plugin%21Derivative%21DeriverInterface.php/interface/DeriverInterface/11.x

## map-drupal-entity-form-bases

- **kind:** map
- **title:** Drupal entity form bases
- **path:** drupal/presentation/forms/map-drupal-entity-form-bases.md
- **tags:** forms, entities, drupal
- **relates_to:** practice-align-content-entity-keys-with-base-fields, practice-prefer-entity-query-for-entity-retrieval
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21ContentEntityForm.php/class/ContentEntityForm/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityForm.php/class/EntityForm/11.x

## map-drupal-form-building-patterns

- **kind:** map
- **title:** Drupal form building patterns
- **path:** drupal/presentation/forms/map-drupal-form-building-patterns.md
- **tags:** forms, drupal, reference
- **relates_to:** practice-ship-environment-neutral-default-config-with-schema, practice-entity-browser-integration-gotchas, practice-extend-addformbase-for-custom-media-add-forms
- **derived_from:** https://api.drupal.org/api/drupal/core%21core.api.php/group/form_api/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x

## map-drupal-form-element-types-reference

- **kind:** map
- **title:** Drupal form element types reference
- **path:** drupal/presentation/forms/map-drupal-form-element-types-reference.md
- **tags:** forms, elements, reference
- **relates_to:** map-drupal-form-building-patterns, practice-clean-up-tempstore-data-after-workflows, practice-ship-environment-neutral-default-config-with-schema
- **derived_from:** https://api.drupal.org/api/drupal/elements/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21Select.php/class/Select/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21MachineName.php/class/MachineName/11.x

## map-drupal-mail-flow

- **kind:** map
- **title:** Drupal mail flow
- **path:** drupal/architecture/services/map-drupal-mail-flow.md
- **tags:** drupal, mail, plugins
- **relates_to:** practice-alter-and-debug-plugin-definitions-through-managers, practice-set-cache-metadata-on-block-plugin-builds, practice-define-action-plugins-with-access-and-type-scope
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManagerInterface.php/function/MailManagerInterface%3A%3Amail/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManager.php/function/MailManager%3A%3AgetInstance/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21Plugin%21Mail%21TestMailCollector.php/class/TestMailCollector/11.x

## map-drupal-menu-navigation-yaml-files

- **kind:** map
- **title:** Drupal menu navigation uses separate YAML files by link type
- **path:** drupal/presentation/routing-navigation/map-drupal-menu-navigation-yaml-files.md
- **tags:** drupal, routing, menus
- **relates_to:** practice-custom-breadcrumb-builders, practice-drupal-redirect-programmatic-redirects-and-events, practice-generate-drupal-urls-with-url-and-link-objects
- **derived_from:** https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-menu-links, https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-tasks, https://www.drupal.org/docs/drupal-apis/menu-api/providing-module-defined-local-actions

## map-drupal-migrate-api-reference

- **kind:** map
- **title:** Drupal Migrate API Reference
- **path:** drupal/tooling/map-drupal-migrate-api-reference.md
- **tags:** drupal, migration, migrate, drush
- **relates_to:** practice-define-drush-commands-with-attributes-and-autowiring, practice-account-for-layout-builder-overrides, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://www.drupal.org/docs/drupal-apis/migrate-api, https://api.drupal.org/api/drupal/core%21modules%21migrate%21src%21Plugin%21MigrateSourceInterface.php/interface/MigrateSourceInterface/11.x, https://www.drush.org/13.x/commands/migrate_import/, https://www.drupal.org/project/migrate_plus

## map-drupal-route-definition-structure

- **kind:** map
- **title:** Drupal route definitions combine paths, defaults, requirements, and options
- **path:** drupal/presentation/routing-navigation/map-drupal-route-definition-structure.md
- **tags:** drupal, routing, routes
- **relates_to:** practice-custom-breadcrumb-builders, practice-drupal-redirect-programmatic-redirects-and-events, practice-generate-drupal-urls-with-url-and-link-objects
- **derived_from:** https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21ParamConverter%21EntityConverter.php/class/EntityConverter/11.x, https://api.drupal.org/api/drupal/core%21core.api.php/group/routing/11.x

## map-drupal-security-patterns-by-context

- **kind:** map
- **title:** Drupal security patterns by context
- **path:** drupal/security/input-output/output-queries/map-drupal-security-patterns-by-context.md
- **tags:** security, patterns, drupal
- **relates_to:** practice-avoid-common-security-vulnerabilities, practice-handle-files-securely, practice-keep-secrets-out-of-code-and-config
- **derived_from:** https://www.drupal.org/docs/drupal-apis/security-api, https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal, https://www.drupal.org/security, https://www.drupal.org/docs/develop/security

## map-drupal-service-definitions-and-common-services

- **kind:** map
- **title:** Drupal service definitions and common services
- **path:** drupal/architecture/services/map-drupal-service-definitions-and-common-services.md
- **tags:** drupal, services, di
- **relates_to:** map-advanced-drupal-service-patterns, practice-cache-computed-service-data-with-cachebackendinterface, practice-register-custom-plugin-managers-with-default-plugin-manager-parent
- **derived_from:** https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/services-and-dependency-injection-in-drupal, https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/structure-of-a-service-file, https://api.drupal.org/api/drupal/services/11.x

## map-drupal-theme-system-entry-points

- **kind:** map
- **title:** Drupal theme system entry points
- **path:** drupal/presentation/frontend-theme/map-drupal-theme-system-entry-points.md
- **tags:** drupal, theme, twig
- **relates_to:** practice-account-for-layout-builder-overrides, practice-align-content-entity-keys-with-base-fields, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://api.drupal.org/api/drupal/core%21includes%21theme.inc/function/hook_theme/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Template%21TwigExtension.php/class/TwigExtension/11.x, https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal

## map-layout-builder-page-assembly

- **kind:** map
- **title:** Layout Builder Assembles Pages From Sections And Components
- **path:** drupal/content-model/layout-paragraphs/map-layout-builder-page-assembly.md
- **tags:** drupal, layout, content
- **relates_to:** practice-account-for-layout-builder-overrides, practice-align-content-entity-keys-with-base-fields, practice-define-layout-plugins-by-complexity, practice-extend-layout-builder-with-storage-hooks-events
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Section.php/class/Section/11.x, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionComponent.php/class/SectionComponent/11.x, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21DefaultsSectionStorage.php/class/DefaultsSectionStorage/11.x, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Plugin%21SectionStorage%21OverridesSectionStorage.php/class/OverridesSectionStorage/11.x, https://www.drupal.org/project/layout_builder_restrictions, https://www.drupal.org/project/layout_builder_styles, https://www.drupal.org/project/layout_builder_component_attributes

## map-media-library-three-component-architecture

- **kind:** map
- **title:** Media Library uses state, openers, and add forms
- **path:** drupal/content-model/media-seo-search/map-media-library-three-component-architecture.md
- **tags:** drupal, media, architecture
- **relates_to:** practice-entity-browser-integration-gotchas, practice-extend-addformbase-for-custom-media-add-forms, practice-keep-business-logic-out-of-entity-classes, practice-processing-cron-basic-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x, https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryOpenerInterface.php/interface/MediaLibraryOpenerInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Form%21AddFormBase.php/class/AddFormBase/11.x, https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Plugin%21Field%21FieldWidget%21MediaLibraryWidget.php/class/MediaLibraryWidget/11.x

## map-non-form-render-element-types

- **kind:** map
- **title:** Non-form render element types
- **path:** drupal/presentation/frontend-theme/map-non-form-render-element-types.md
- **tags:** drupal, render, elements
- **relates_to:** practice-build-render-arrays-with-cache-metadata, practice-define-layout-plugins-by-complexity, practice-use-cacheable-dependencies-for-render-cache-metadata
- **derived_from:** https://api.drupal.org/api/drupal/elements/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21HtmlTag.php/class/HtmlTag/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21Link.php/class/Link/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21RenderElementBase.php/class/RenderElementBase/11.x

## map-paragraphs-advanced-layout-library-performance

- **kind:** map
- **title:** Paragraphs structure, Layout Paragraphs, and Paragraphs Library
- **path:** drupal/content-model/layout-paragraphs/map-paragraphs-advanced-layout-library-performance.md
- **tags:** drupal, paragraphs, layout, site-architecture
- **relates_to:** practice-account-for-layout-builder-overrides, practice-define-layout-plugins-by-complexity, practice-extend-layout-builder-with-storage-hooks-events, practice-align-content-entity-keys-with-base-fields, practice-keep-paragraphs-depth-and-revisions-under-control, practice-use-entity-reference-revisions-for-paragraph-fields
- **derived_from:** https://www.drupal.org/project/layout_paragraphs, https://www.drupal.org/project/paragraphs_library, https://www.drupal.org/project/paragraphs, https://www.drupal.org/project/entity_reference_revisions

## map-private-and-shared-tempstore-roles

- **kind:** map
- **title:** Private and Shared TempStore roles
- **path:** drupal/data-cache/storage-config/map-private-and-shared-tempstore-roles.md
- **tags:** tempstore, storage, forms
- **relates_to:** practice-clean-up-tempstore-data-after-workflows, practice-ship-environment-neutral-default-config-with-schema, practice-keep-runtime-storage-out-of-config-export
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x

## map-registrationtype-enum-and-the-registration-type-consumer-field

- **kind:** map
- **title:** RegistrationType enum and the registration_type consumer field
- **path:** drupal/security/input-output/oauth-policy/map-registrationtype-enum-and-the-registration-type-consumer-field.md
- **tags:** client-registration, dcr, consumers, enum
- **relates_to:** practice-registrant-updates-reset-administrator-granted-consent-trust, practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
- **derived_from:** 8262b18c-94cb-4fa6-ac62-37606eda41e5:map:0

## map-repository-served-unsaved-consumers

- **kind:** map
- **title:** Repository-served (unsaved) consumers
- **path:** map-repository-served-unsaved-consumers.md
- **tags:** consumers, client-repository, simple-oauth, integration
- **relates_to:** map-registrationtype-enum-and-the-registration-type-consumer-field
- **derived_from:** e8759211-e47c-42b2-9be9-872255cd32af:map:0

## map-rest-resource-plugins

- **kind:** map
- **title:** REST resources are ResourceBase plugins
- **path:** drupal/apis/map-rest-resource-plugins.md
- **tags:** http, rest, plugins
- **relates_to:** practice-use-jsonrpc-for-business-logic, practice-alter-and-debug-plugin-definitions-through-managers, practice-set-cache-metadata-on-block-plugin-builds
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Attribute%21RestResource.php/class/RestResource/11.x, https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21Plugin%21ResourceBase.php/class/ResourceBase/11.x, https://api.drupal.org/api/drupal/core%21modules%21rest%21src%21ModifiedResourceResponse.php/class/ModifiedResourceResponse/11.x

## map-search-api-concepts-and-extension-points

- **kind:** map
- **title:** Search API concepts and extension points
- **path:** drupal/content-model/media-seo-search/map-search-api-concepts-and-extension-points.md
- **tags:** search, drupal, api
- **relates_to:** practice-handle-search-api-indexing-gotchas, practice-processing-queue-error-handling-idempotency, practice-account-for-layout-builder-overrides
- **derived_from:** https://www.drupal.org/project/search_api, https://www.drupal.org/docs/8/modules/search-api/developer-documentation/create-custom-fields-using-a-custom-processor

## map-single-directory-components-structure

- **kind:** map
- **title:** Single Directory Components structure
- **path:** drupal/presentation/frontend-theme/map-single-directory-components-structure.md
- **tags:** drupal, sdc, components
- **relates_to:** practice-account-for-layout-builder-overrides, practice-align-content-entity-keys-with-base-fields, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components, https://api.drupal.org/api/drupal/core%21modules%21sdc%21src%21Element%21ComponentElement.php/class/ComponentElement/11.x, https://api.drupal.org/api/drupal/core%21modules%21sdc%21src%21Component%21ComponentMetadata.php/class/ComponentMetadata/11.x

## map-typed-entity-wrapper-structure

- **kind:** map
- **title:** Typed Entity wrapper structure
- **path:** drupal/content-model/entities-fields/map-typed-entity-wrapper-structure.md
- **tags:** drupal, entities, typed-entity
- **relates_to:** practice-keep-business-logic-out-of-entity-classes, practice-align-content-entity-keys-with-base-fields, practice-prefer-entity-query-for-entity-retrieval
- **derived_from:** https://www.drupal.org/project/typed_entity

## practice-account-for-layout-builder-overrides

- **kind:** practice
- **title:** Account For Layout Builder Override Side Effects
- **path:** drupal/data-cache/cache-render/rendering/practice-account-for-layout-builder-overrides.md
- **tags:** drupal, layout, cache
- **relates_to:** map-layout-builder-page-assembly, map-paragraphs-advanced-layout-library-performance
- **derived_from:** https://www.drupal.org/docs/drupal-apis/layout-api, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Field%21LayoutSectionItemList.php/class/LayoutSectionItemList/11.x, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Entity%21LayoutBuilderEntityViewDisplay.php/class/LayoutBuilderEntityViewDisplay/11.x

## practice-account-for-render-cache-max-age-gotchas

- **kind:** practice
- **title:** Account for render cache max-age gotchas
- **path:** drupal/data-cache/cache-render/cache-metadata/practice-account-for-render-cache-max-age-gotchas.md
- **tags:** cache, render, gotcha
- **relates_to:** practice-build-render-arrays-with-cache-metadata, practice-use-cacheable-dependencies-for-render-cache-metadata
- **derived_from:** https://www.drupal.org/docs/drupal-apis/cache-api/cache-max-age, https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts, https://www.drupal.org/docs/administering-a-drupal-site/internal-page-cache

## practice-align-content-entity-keys-with-base-fields

- **kind:** practice
- **title:** Align content entity keys with base fields
- **path:** drupal/content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md
- **tags:** drupal, entities, content
- **relates_to:** map-drupal-entity-form-bases, map-layout-builder-page-assembly, map-paragraphs-advanced-layout-library-performance
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Attribute%21ContentEntityType.php/class/ContentEntityType/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21BaseFieldDefinition.php/class/BaseFieldDefinition/11.x

## practice-alter-and-debug-plugin-definitions-through-managers

- **kind:** practice
- **title:** Alter and debug plugin definitions through managers
- **path:** drupal/quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md
- **tags:** drupal, plugins, debugging
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-set-cache-metadata-on-block-plugin-builds
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21Discovery%21AlterDecorator.php/class/AlterDecorator/11.x, https://api.drupal.org/api/drupal/core%21modules%21block%21block.api.php/function/hook_block_alter/11.x, https://www.drush.org/latest/generators/

## practice-attach-frontend-assets-through-libraries

- **kind:** practice
- **title:** Attach frontend assets through libraries
- **path:** drupal/presentation/frontend-theme/practice-attach-frontend-assets-through-libraries.md
- **tags:** frontend, assets, libraries, drupal
- **relates_to:** map-ajax-command-reference-surface, practice-use-drupal-ajax-form-patterns, map-advanced-drupal-service-patterns
- **derived_from:** https://www.drupal.org/docs/develop/creating-modules/adding-assets-css-js-to-a-drupal-module-via-librariesyml, https://api.drupal.org/api/drupal/core%21core.libraries.yml/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Asset%21LibraryDiscoveryParser.php/class/LibraryDiscoveryParser/11.x

## practice-avoid-common-security-vulnerabilities

- **kind:** practice
- **title:** Avoid common security vulnerability patterns
- **path:** drupal/security/input-output/output-queries/practice-avoid-common-security-vulnerabilities.md
- **tags:** security, vulnerabilities, drupal
- **relates_to:** map-drupal-security-patterns-by-context, practice-handle-files-securely, practice-keep-secrets-out-of-code-and-config
- **derived_from:** https://www.drupal.org/docs/drupal-apis/security-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21CsrfTokenGenerator.php/class/CsrfTokenGenerator/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Url.php/class/Url/11.x

## practice-build-render-arrays-with-cache-metadata

- **kind:** practice
- **title:** Build render arrays with cache metadata
- **path:** drupal/data-cache/cache-render/cache-metadata/practice-build-render-arrays-with-cache-metadata.md
- **tags:** drupal, render, cache
- **relates_to:** practice-use-cacheable-dependencies-for-render-cache-metadata, map-non-form-render-element-types
- **derived_from:** https://www.drupal.org/docs/drupal-apis/render-api/render-arrays, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21RenderCallbackInterface.php/interface/RenderCallbackInterface/11.x, https://www.drupal.org/docs/drupal-apis/cache-api/cache-contexts, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Context%21CacheContextsManager.php/class/CacheContextsManager/11.x

## practice-cache-computed-service-data-with-cachebackendinterface

- **kind:** practice
- **title:** Cache computed service data with CacheBackendInterface
- **path:** drupal/data-cache/cache-render/cache-metadata/practice-cache-computed-service-data-with-cachebackendinterface.md
- **tags:** drupal, services, cache
- **relates_to:** map-advanced-drupal-service-patterns, map-drupal-service-definitions-and-common-services, practice-use-event-subscribers-for-events-not-entity-operations
- **derived_from:** https://www.drupal.org/docs/drupal-apis/cache-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheBackendInterface.php/interface/CacheBackendInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheTagsInvalidatorInterface.php/interface/CacheTagsInvalidatorInterface/11.x

## practice-choose-entity-lifecycle-hooks-by-save-phase

- **kind:** practice
- **title:** Choose entity lifecycle hooks by save phase
- **path:** drupal/content-model/entities-fields/practice-choose-entity-lifecycle-hooks-by-save-phase.md
- **tags:** drupal, entities, hooks
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/group/entity_crud/11.x

## practice-clean-up-tempstore-data-after-workflows

- **kind:** practice
- **title:** Clean up TempStore data after workflows
- **path:** drupal/data-cache/storage-config/practice-clean-up-tempstore-data-after-workflows.md
- **tags:** tempstore, forms, storage
- **relates_to:** map-private-and-shared-tempstore-roles, practice-keep-runtime-storage-out-of-config-export, map-drupal-entity-form-bases
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21SharedTempStore.php/class/SharedTempStore/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueExpirableFactoryInterface.php/interface/KeyValueExpirableFactoryInterface/11.x

## practice-computed-fields-are-computed-on-access

- **kind:** practice
- **title:** Implement computed fields as access-time item lists
- **path:** drupal/content-model/entities-fields/practice-computed-fields-are-computed-on-access.md
- **tags:** drupal, fields, computed
- **relates_to:** practice-field-formatters-return-render-arrays, practice-field-types-define-storage-and-typed-data, practice-field-widgets-build-form-elements
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TypedData%21ComputedItemListTrait.php/trait/ComputedItemListTrait/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21BaseFieldDefinition.php/class/BaseFieldDefinition/11.x

## practice-content-translation-check-existing-translation-first

- **kind:** practice
- **title:** Check content entity translations before loading them
- **path:** drupal/content-model/entities-fields/practice-content-translation-check-existing-translation-first.md
- **tags:** i18n, entities, translation
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21TranslatableInterface.php/interface/TranslatableInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityRepositoryInterface.php/interface/EntityRepositoryInterface/11.x

## practice-custom-breadcrumb-builders

- **kind:** practice
- **title:** Use tagged breadcrumb builders for route-specific breadcrumb trails
- **path:** drupal/data-cache/cache-render/rendering/practice-custom-breadcrumb-builders.md
- **tags:** drupal, routing, breadcrumbs, cache
- **relates_to:** practice-parameter-converters-and-breadcrumb-priority, practice-route-access-requirements-and-cacheability, map-drupal-menu-navigation-yaml-files
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbManager.php/class/BreadcrumbManager/11.x, https://api.drupal.org/api/drupal/core%21modules%21system%21src%21PathBasedBreadcrumbBuilder.php/class/PathBasedBreadcrumbBuilder/11.x

## practice-declare-a-tested-core-version-requirement-range

- **kind:** practice
- **title:** Declare a core_version_requirement range you test
- **path:** drupal/contrib/practice-declare-a-tested-core-version-requirement-range.md
- **tags:** contrib, info-yml, compatibility
- **relates_to:** practice-use-the-drupalorg-gitlab-ci-templates, practice-keep-backwards-compatibility-with-semver-and-deprecations, practice-declare-dependencies-in-composer-and-info-yml
- **derived_from:** https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file, https://project.pages.drupalcode.org/gitlab_templates/info/variants/, https://www.drupal.org/project/upgrade_status, https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file

## practice-declare-and-compose-drupal-permissions-explicitly

- **kind:** practice
- **title:** Declare and compose Drupal permissions explicitly
- **path:** drupal/security/access/practice-declare-and-compose-drupal-permissions-explicitly.md
- **tags:** drupal, permissions, access
- **relates_to:** practice-route-access-requirements-and-cacheability, practice-prefer-entity-query-for-entity-retrieval, practice-return-cacheable-access-results
- **derived_from:** https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes, https://api.drupal.org/api/drupal/core%21modules%21user%21src%21PermissionHandler.php/class/PermissionHandler/11.x, https://api.drupal.org/api/drupal/core%21core.api.php/group/user_api/11.x

## practice-declare-dependencies-in-composer-and-info-yml

- **kind:** practice
- **title:** Declare contrib dependencies in composer.json and .info.yml
- **path:** drupal/contrib/practice-declare-dependencies-in-composer-and-info-yml.md
- **tags:** contrib, composer, dependencies, info-yml
- **relates_to:** practice-declare-a-tested-core-version-requirement-range, practice-patch-other-projects-with-composer-patches, practice-use-jsonrpc-for-business-logic
- **derived_from:** https://www.drupal.org/docs/develop/creating-modules/let-drupal-know-about-your-module-with-an-infoyml-file, https://www.drupal.org/docs/develop/using-composer/add-a-composerjson-file

## practice-define-action-plugins-with-access-and-type-scope

- **kind:** practice
- **title:** Define action plugins with access and type scope
- **path:** drupal/security/access/practice-define-action-plugins-with-access-and-type-scope.md
- **tags:** drupal, plugins, actions
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Action%21Attribute%21Action.php/class/Action/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Action%21ActionInterface.php/function/ActionInterface%3A%3Aaccess/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Action%21ConfigurableActionBase.php/class/ConfigurableActionBase/11.x

## practice-define-and-replace-custom-tokens-with-bubbleable-metadata

- **kind:** practice
- **title:** Define and replace custom tokens with bubbleable metadata
- **path:** drupal/data-cache/cache-render/rendering/practice-define-and-replace-custom-tokens-with-bubbleable-metadata.md
- **tags:** drupal, tokens, cache
- **relates_to:** practice-account-for-layout-builder-overrides, practice-set-cache-metadata-on-block-plugin-builds
- **derived_from:** https://www.drupal.org/docs/develop/drupal-apis/token-api/token-api-hooks, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/class/Token/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Utility%21Token.php/function/Token%3A%3Areplace/11.x

## practice-define-config-entity-export-and-prefix-explicitly

- **kind:** practice
- **title:** Define config entity export and prefix explicitly
- **path:** drupal/data-cache/storage-config/practice-define-config-entity-export-and-prefix-explicitly.md
- **tags:** drupal, entities, config
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://www.drupal.org/docs/drupal-apis/configuration-api/creating-a-configuration-entity-type, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Config%21Entity%21ConfigEntityType.php/class/ConfigEntityType/11.x

## practice-define-drush-commands-with-attributes-and-autowiring

- **kind:** practice
- **title:** Define Drush commands with attributes and autowiring
- **path:** drupal/tooling/practice-define-drush-commands-with-attributes-and-autowiring.md
- **tags:** drupal, drush, commands
- **relates_to:** map-drupal-migrate-api-reference, practice-handle-drush-command-io-and-failures-explicitly, map-advanced-drupal-service-patterns, practice-review-and-finish-generated-drupal-code
- **derived_from:** https://www.drush.org/14.x/commands/, https://www.drush.org/14.x/dependency-injection/, https://www.drush.org/14.x/output-formats-filters/, https://www.drush.org/14.x/generators/

## practice-define-layout-plugins-by-complexity

- **kind:** practice
- **title:** Define layout plugins by complexity
- **path:** drupal/content-model/layout-paragraphs/practice-define-layout-plugins-by-complexity.md
- **tags:** drupal, layout, render
- **relates_to:** map-layout-builder-page-assembly, map-non-form-render-element-types
- **derived_from:** https://www.drupal.org/docs/drupal-apis/layout-api/how-to-register-layouts, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Layout%21Attribute%21Layout.php/class/Layout/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Layout%21LayoutDefault.php/class/LayoutDefault/11.x

## practice-develop-contrib-modules-with-ddev-drupal-contrib

- **kind:** practice
- **title:** Develop contrib modules locally with ddev-drupal-contrib
- **path:** drupal/contrib/practice-develop-contrib-modules-with-ddev-drupal-contrib.md
- **tags:** contrib, ddev, testing
- **relates_to:** practice-use-the-drupalorg-gitlab-ci-templates, practice-scope-tests-to-the-module, practice-declare-dependencies-in-composer-and-info-yml
- **derived_from:** https://github.com/ddev/ddev-drupal-contrib

## practice-drupal-field-group-formatters-use-annotations

- **kind:** practice
- **title:** Drupal Field Group custom formatters
- **path:** drupal/presentation/forms/practice-drupal-field-group-formatters-use-annotations.md
- **tags:** drupal, seo, field-group, plugins
- **relates_to:** practice-drupal-metatag-plugins-use-annotated-tags-and-groups, map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow
- **derived_from:** https://www.drupal.org/project/field_group, https://git.drupalcode.org/project/field_group/-/blob/4.x/src/Annotation/FieldGroupFormatter.php, https://git.drupalcode.org/project/field_group/-/blob/4.x/field_group.module

## practice-drupal-metatag-plugins-use-annotated-tags-and-groups

- **kind:** practice
- **title:** Drupal Metatag custom tags and groups
- **path:** drupal/content-model/media-seo-search/practice-drupal-metatag-plugins-use-annotated-tags-and-groups.md
- **tags:** drupal, seo, metatag, plugins
- **relates_to:** practice-drupal-field-group-formatters-use-annotations, map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow
- **derived_from:** https://www.drupal.org/project/metatag, https://www.drupal.org/project/schema_metatag

## practice-drupal-pathauto-alias-types-patterns-and-generation

- **kind:** practice
- **title:** Drupal Pathauto alias generation
- **path:** drupal/content-model/media-seo-search/practice-drupal-pathauto-alias-types-patterns-and-generation.md
- **tags:** drupal, seo, pathauto, aliases
- **relates_to:** practice-drupal-field-group-formatters-use-annotations, practice-drupal-metatag-plugins-use-annotated-tags-and-groups, practice-drupal-redirect-programmatic-redirects-and-events
- **derived_from:** https://www.drupal.org/project/pathauto, https://www.drupal.org/docs/extending-drupal/contributed-modules/contributed-module-documentation/pathauto

## practice-drupal-redirect-programmatic-redirects-and-events

- **kind:** practice
- **title:** Drupal Redirect entities and events
- **path:** drupal/presentation/routing-navigation/practice-drupal-redirect-programmatic-redirects-and-events.md
- **tags:** drupal, seo, redirects, routing
- **relates_to:** map-drupal-menu-navigation-yaml-files, map-drupal-route-definition-structure, practice-custom-breadcrumb-builders
- **derived_from:** https://www.drupal.org/project/redirect, https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/Entity/Redirect.php, https://git.drupalcode.org/project/redirect/-/blob/8.x-1.x/src/RedirectRepository.php

## practice-entity-browser-integration-gotchas

- **kind:** practice
- **title:** Handle Entity Browser integration gotchas
- **path:** drupal/presentation/forms/practice-entity-browser-integration-gotchas.md
- **tags:** drupal, media, entity-browser, forms
- **relates_to:** practice-extend-addformbase-for-custom-media-add-forms, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://www.drupal.org/project/entity_browser, https://git.drupalcode.org/project/entity_browser/-/blob/8.x-2.x/src/Annotation/EntityBrowserWidget.php, https://git.drupalcode.org/project/entity_browser/-/blob/8.x-2.x/entity_browser.views.inc, https://git.drupalcode.org/project/entity_browser/-/blob/8.x-2.x/src/Plugin/EntityBrowser/Widget/View.php

## practice-extend-addformbase-for-custom-media-add-forms

- **kind:** practice
- **title:** Extend AddFormBase for custom Media Library add forms
- **path:** drupal/presentation/forms/practice-extend-addformbase-for-custom-media-add-forms.md
- **tags:** drupal, media, forms
- **relates_to:** practice-entity-browser-integration-gotchas, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21Form%21AddFormBase.php/class/AddFormBase/11.x, https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x

## practice-extend-layout-builder-with-storage-hooks-events

- **kind:** practice
- **title:** Extend Layout Builder With Storage Plugins, Filters, And Events
- **path:** drupal/data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md
- **tags:** drupal, layout, plugins
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, map-layout-builder-page-assembly
- **derived_from:** https://www.drupal.org/docs/drupal-apis/layout-api, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21SectionStorageInterface.php/interface/SectionStorageInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21layout_builder%21src%21Event%21LayoutBuilderEvents.php/class/LayoutBuilderEvents/11.x

## practice-field-formatters-return-render-arrays

- **kind:** practice
- **title:** Build field formatters as render-array producers
- **path:** drupal/data-cache/cache-render/rendering/practice-field-formatters-return-render-arrays.md
- **tags:** drupal, fields, formatters
- **relates_to:** practice-computed-fields-are-computed-on-access, practice-field-types-define-storage-and-typed-data, practice-field-widgets-build-form-elements
- **derived_from:** https://www.drupal.org/docs/drupal-apis/entity-api/fieldtypes-fieldwidgets-and-fieldformatters, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterBase.php/class/FormatterBase/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FormatterInterface.php/function/FormatterInterface%3A%3AviewElements/11.x

## practice-field-types-define-storage-and-typed-data

- **kind:** practice
- **title:** Define field type storage and typed data separately
- **path:** drupal/data-cache/storage-config/practice-field-types-define-storage-and-typed-data.md
- **tags:** drupal, fields, types
- **relates_to:** practice-computed-fields-are-computed-on-access, practice-field-formatters-return-render-arrays, practice-field-widgets-build-form-elements
- **derived_from:** https://www.drupal.org/docs/drupal-apis/entity-api/fieldtypes-fieldwidgets-and-fieldformatters, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FieldItemInterface.php/interface/FieldItemInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21FieldItemBase.php/class/FieldItemBase/11.x

## practice-field-widgets-build-form-elements

- **kind:** practice
- **title:** Build field widgets as field form elements
- **path:** drupal/presentation/forms/practice-field-widgets-build-form-elements.md
- **tags:** drupal, fields, widgets
- **relates_to:** practice-computed-fields-are-computed-on-access, practice-field-formatters-return-render-arrays, practice-field-types-define-storage-and-typed-data
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetBase.php/class/WidgetBase/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Field%21WidgetInterface.php/interface/WidgetInterface/11.x

## practice-generate-drupal-urls-with-url-and-link-objects

- **kind:** practice
- **title:** Generate Drupal URLs with Url and Link APIs
- **path:** drupal/presentation/routing-navigation/practice-generate-drupal-urls-with-url-and-link-objects.md
- **tags:** drupal, routing, urls, links
- **relates_to:** map-drupal-menu-navigation-yaml-files, map-drupal-route-definition-structure, practice-custom-breadcrumb-builders
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Url.php/class/Url/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Link.php/class/Link/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityBase.php/function/EntityBase%3A%3AtoUrl/11.x

## practice-guard-jsonrpc-entity-crud-access

- **kind:** practice
- **title:** Guard and validate JSON-RPC methods
- **path:** drupal/apis/practice-guard-jsonrpc-entity-crud-access.md
- **tags:** http, jsonrpc, crud, access
- **relates_to:** practice-use-jsonrpc-for-business-logic, practice-test-jsonrpc-through-handler-and-http, practice-use-jsonapi-for-entity-crud
- **derived_from:** https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Exception/JsonRpcException.php, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php

## practice-handle-drush-command-io-and-failures-explicitly

- **kind:** practice
- **title:** Handle Drush command IO and failures explicitly
- **path:** drupal/tooling/practice-handle-drush-command-io-and-failures-explicitly.md
- **tags:** drush, commands, cli
- **relates_to:** practice-define-drush-commands-with-attributes-and-autowiring
- **derived_from:** https://www.drush.org/14.x/commands/, https://www.drush.org/14.x/output-formats-filters/, https://github.com/drush-ops/drush/blob/14.x/includes/batch.inc

## practice-handle-files-securely

- **kind:** practice
- **title:** Handle uploads and private files securely
- **path:** drupal/security/input-output/input-files/practice-handle-files-securely.md
- **tags:** security, files, uploads, drupal
- **relates_to:** map-drupal-security-patterns-by-context, practice-avoid-common-security-vulnerabilities, practice-keep-secrets-out-of-code-and-config
- **derived_from:** https://www.drupal.org/docs/drupal-apis/file-api, https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x, https://api.drupal.org/api/drupal/core%21modules%21system%21src%21FileDownloadController.php/class/FileDownloadController/11.x

## practice-handle-negation-in-condition-plugins

- **kind:** practice
- **title:** Handle negation in condition plugins
- **path:** drupal/architecture/plugins/practice-handle-negation-in-condition-plugins.md
- **tags:** drupal, plugins, conditions
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Condition%21Attribute%21Condition.php/class/Condition/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Condition%21ConditionInterface.php/interface/ConditionInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21system%21src%21Plugin%21Condition%21CurrentThemeCondition.php/class/CurrentThemeCondition/11.x

## practice-handle-search-api-indexing-gotchas

- **kind:** practice
- **title:** Handle Search API indexing gotchas
- **path:** drupal/content-model/media-seo-search/practice-handle-search-api-indexing-gotchas.md
- **tags:** search, drupal, gotcha
- **relates_to:** map-search-api-concepts-and-extension-points, map-advanced-drupal-service-patterns, map-ajax-command-reference-surface
- **derived_from:** https://www.drupal.org/project/search_api, https://www.drupal.org/docs/8/modules/search-api/developer-documentation/create-custom-fields-using-a-custom-processor

## practice-inject-services-into-plugins-with-container-factory

- **kind:** practice
- **title:** Inject services into plugins with ContainerFactoryPluginInterface
- **path:** drupal/architecture/services/practice-inject-services-into-plugins-with-container-factory.md
- **tags:** drupal, plugins, dependency-injection
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/dependency-injection-in-plugin-block, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21ContainerFactoryPluginInterface.php/interface/ContainerFactoryPluginInterface/11.x, https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-entity-dependencies

## practice-keep-backwards-compatibility-with-semver-and-deprecations

- **kind:** practice
- **title:** Keep backwards compatibility with semver and deprecations
- **path:** drupal/contrib/practice-keep-backwards-compatibility-with-semver-and-deprecations.md
- **tags:** contrib, releases, deprecation, compatibility
- **relates_to:** practice-declare-a-tested-core-version-requirement-range, practice-use-update-hooks-for-schema-and-post-updates-for-data, practice-ship-environment-neutral-default-config-with-schema
- **derived_from:** https://www.drupal.org/node/1015226, https://www.drupal.org/about/core/policies/core-change-policies/drupal-deprecation-policy, https://www.drupal.org/about/core/policies/core-change-policies/how-to-deprecate

## practice-keep-business-logic-out-of-entity-classes

- **kind:** practice
- **title:** Keep business logic out of entity classes
- **path:** drupal/content-model/entities-fields/practice-keep-business-logic-out-of-entity-classes.md
- **tags:** drupal, entities, typed-entity, architecture
- **relates_to:** map-typed-entity-wrapper-structure, map-drupal-entity-form-bases, map-media-library-three-component-architecture
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21ContentEntityBase.php/class/ContentEntityBase/11.x, https://www.drupal.org/project/typed_entity

## practice-keep-debugging-code-out-of-commits

- **kind:** practice
- **title:** Keep debugging code out of commits
- **path:** drupal/quality/code-review-debugging/practice-keep-debugging-code-out-of-commits.md
- **tags:** debugging, workflow, ddev
- **relates_to:** practice-processing-content-moderation-workflow-guidance, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://www.drupal.org/project/devel, https://www.drupal.org/project/webprofiler, https://ddev.readthedocs.io/en/stable/users/debugging-profiling/step-debugging/

## practice-keep-paragraphs-depth-and-revisions-under-control

- **kind:** practice
- **title:** Keep Paragraphs Depth And Revisions Under Control
- **path:** drupal/content-model/layout-paragraphs/practice-keep-paragraphs-depth-and-revisions-under-control.md
- **tags:** drupal, paragraphs, performance, site-architecture
- **relates_to:** map-paragraphs-advanced-layout-library-performance, practice-prefer-entity-query-for-entity-retrieval
- **derived_from:** https://www.drupal.org/project/paragraphs, https://www.drupal.org/project/entity_reference_revisions, https://www.drupal.org/project/layout_paragraphs

## practice-keep-runtime-storage-out-of-config-export

- **kind:** practice
- **title:** Choose the storage API by data lifetime; keep runtime data out of config
- **path:** drupal/data-cache/storage-config/practice-keep-runtime-storage-out-of-config-export.md
- **tags:** state, config, storage
- **relates_to:** map-media-library-three-component-architecture, practice-account-for-layout-builder-overrides
- **derived_from:** https://www.drupal.org/docs/develop/drupal-apis/state-api/state-api-overview, https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21State.php/class/State/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21KeyValueStore%21KeyValueFactoryInterface.php/interface/KeyValueFactoryInterface/11.x, https://www.drupal.org/docs/drupal-apis/cache-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21TempStore%21PrivateTempStore.php/class/PrivateTempStore/11.x

## practice-keep-secrets-out-of-code-and-config

- **kind:** practice
- **title:** Keep secrets out of code and exported config
- **path:** drupal/security/data-secrets/practice-keep-secrets-out-of-code-and-config.md
- **tags:** security, secrets, config, drupal
- **relates_to:** map-drupal-security-patterns-by-context, practice-avoid-common-security-vulnerabilities, practice-define-config-entity-export-and-prefix-explicitly
- **derived_from:** https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-api-overview, https://www.drupal.org/docs/develop/drupal-apis/state-api, https://www.drupal.org/project/key, https://www.drupal.org/project/vault

## practice-keep-vulnerability-details-out-of-git-history

- **kind:** practice
- **title:** Keep vulnerability details out of git history
- **path:** drupal/security/input-output/oauth-policy/practice-keep-vulnerability-details-out-of-git-history.md
- **tags:** security, git, disclosure
- **relates_to:** practice-write-security-tests-as-coverage-tests-not-exploits, practice-ship-security-fixes-as-discreet-public-prs
- **derived_from:** 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:1

## practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module

- **kind:** practice
- **title:** Leave flood control and rate limiting to the rate_limits module
- **path:** drupal/security/input-output/oauth-policy/practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md
- **tags:** security, rate-limiting, scope
- **relates_to:** practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design, practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw
- **derived_from:** 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:0

## practice-modal-dialog-route-links

- **kind:** practice
- **title:** Open Drupal modal routes with AJAX dialog links and commands
- **path:** drupal/presentation/routing-navigation/practice-modal-dialog-route-links.md
- **tags:** drupal, routing, ajax, dialogs
- **relates_to:** map-ajax-command-reference-surface, map-drupal-menu-navigation-yaml-files, map-drupal-route-definition-structure
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenModalDialogCommand.php/class/OpenModalDialogCommand/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21OpenDialogCommand.php/class/OpenDialogCommand/11.x, https://www.drupal.org/node/3440844

## practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw

- **kind:** practice
- **title:** No install default or configuration combination may expose a critical flaw
- **path:** drupal/security/input-output/oauth-policy/practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md
- **tags:** security, configuration, defaults
- **relates_to:** practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design, practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module
- **derived_from:** 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:4

## practice-parameter-converters-and-breadcrumb-priority

- **kind:** practice
- **title:** Register parameter converters with explicit tags
- **path:** drupal/presentation/routing-navigation/practice-parameter-converters-and-breadcrumb-priority.md
- **tags:** drupal, routing, parameters, breadcrumbs
- **relates_to:** practice-custom-breadcrumb-builders, map-drupal-menu-navigation-yaml-files, map-drupal-route-definition-structure
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21ParamConverter%21ParamConverterInterface.php/interface/ParamConverterInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21BreadcrumbBuilderInterface.php/interface/BreadcrumbBuilderInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Breadcrumb%21Breadcrumb.php/class/Breadcrumb/11.x

## practice-patch-other-projects-with-composer-patches

- **kind:** practice
- **title:** Patch other projects with composer-patches, never in place
- **path:** drupal/contrib/practice-patch-other-projects-with-composer-patches.md
- **tags:** contrib, composer, patches
- **relates_to:** practice-declare-dependencies-in-composer-and-info-yml, practice-use-the-drupalorg-gitlab-ci-templates, practice-keep-backwards-compatibility-with-semver-and-deprecations
- **derived_from:** https://github.com/cweagans/composer-patches, https://docs.cweagans.net/composer-patches/usage/defining-patches/, https://www.drupal.org/docs/develop/using-composer/manage-dependencies

## practice-place-custom-validation-constraints-by-convention

- **kind:** practice
- **title:** Place custom validation constraints by convention
- **path:** drupal/security/input-output/input-files/practice-place-custom-validation-constraints-by-convention.md
- **tags:** drupal, entities, validation
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Validation%21Plugin%21Validation%21Constraint%21Constraint.php/class/Constraint/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Validation%21Plugin%21Validation%21Constraint%21UniqueField.php/class/UniqueField/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Avalidate/11.x

## practice-prefer-config-target-for-settings-forms

- **kind:** practice
- **title:** Prefer #config_target for settings forms
- **path:** drupal/data-cache/storage-config/practice-prefer-config-target-for-settings-forms.md
- **tags:** forms, config, drupal
- **relates_to:** practice-ship-environment-neutral-default-config-with-schema, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigTarget.php/class/ConfigTarget/11.x

## practice-prefer-entity-query-for-entity-retrieval

- **kind:** practice
- **title:** Query entity IDs with explicit access checks, then batch-load
- **path:** drupal/content-model/entities-fields/practice-prefer-entity-query-for-entity-retrieval.md
- **tags:** drupal, entities, queries
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure, practice-align-content-entity-keys-with-base-fields, practice-return-cacheable-access-results
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/interface/QueryInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityStorageInterface.php/interface/EntityStorageInterface/11.x, https://www.drupal.org/node/3201242, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21Query%21QueryInterface.php/function/QueryInterface%3A%3AaccessCheck/11.x

## practice-prefer-final-classes-and-promoted-readonly-dependencies

- **kind:** practice
- **title:** Prefer final classes and promoted readonly dependencies
- **path:** drupal/architecture/hooks-events/practice-prefer-final-classes-and-promoted-readonly-dependencies.md
- **tags:** drupal, php, classes
- **relates_to:** map-advanced-drupal-service-patterns, map-ajax-command-reference-surface, map-derivative-plugins-generate-dynamic-plugin-instances
- **derived_from:** https://www.drupal.org/docs/drupal-apis/services-and-dependency-injection/services-and-dependency-injection-in-drupal, https://www.drupal.org/node/3442349

## practice-prefer-oop-hooks-in-src-hook

- **kind:** practice
- **title:** Use OOP hooks in src/Hook
- **path:** drupal/architecture/hooks-events/practice-prefer-oop-hooks-in-src-hook.md
- **tags:** drupal, hooks, oop
- **relates_to:** practice-choose-entity-lifecycle-hooks-by-save-phase, practice-use-event-subscribers-for-events-not-entity-operations, practice-define-drush-commands-with-attributes-and-autowiring, practice-account-for-layout-builder-overrides, practice-account-for-render-cache-max-age-gotchas
- **derived_from:** https://www.drupal.org/node/3442349, https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21LegacyHook.php/class/LegacyHook/11.x, https://www.drupal.org/node/3551652, https://www.drupal.org/node/3549685, https://www.drupal.org/node/3492429, https://www.drupal.org/docs/drupal-apis/update-api

## practice-prevent-sql-injection-with-safe-query-apis

- **kind:** practice
- **title:** Prevent SQL injection with safe query APIs
- **path:** drupal/security/data-secrets/practice-prevent-sql-injection-with-safe-query-apis.md
- **tags:** security, sql, database, drupal
- **relates_to:** map-drupal-security-patterns-by-context, practice-avoid-common-security-vulnerabilities
- **derived_from:** https://www.drupal.org/docs/drupal-apis/database-api/dynamic-queries, https://www.drupal.org/docs/drupal-apis/database-api/static-queries, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/function/Connection%3A%3AescapeLike/11.x

## practice-prevent-xss-with-context-aware-output

- **kind:** practice
- **title:** Prevent XSS with context-aware output
- **path:** drupal/security/input-output/output-queries/practice-prevent-xss-with-context-aware-output.md
- **tags:** security, xss, rendering, drupal
- **relates_to:** map-drupal-security-patterns-by-context, practice-avoid-common-security-vulnerabilities, practice-handle-files-securely
- **derived_from:** https://www.drupal.org/docs/drupal-apis/render-api/render-arrays, https://www.drupal.org/docs/theming-drupal/twig-in-drupal, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21Xss.php/class/Xss/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Utility%21UrlHelper.php/class/UrlHelper/11.x

## practice-processing-batch-api-pattern

- **kind:** practice
- **title:** Use Drupal Batch API with sandbox progress and a finished callback
- **path:** drupal/processing/queues-cron/practice-processing-batch-api-pattern.md
- **tags:** drupal, batch, processing
- **relates_to:** map-advanced-drupal-service-patterns, map-ajax-command-reference-surface, map-derivative-plugins-generate-dynamic-plugin-instances
- **derived_from:** https://api.drupal.org/api/drupal/core%21includes%21form.inc/group/batch/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Batch%21BatchBuilder.php/class/BatchBuilder/11.x

## practice-processing-content-moderation-workflow-guidance

- **kind:** practice
- **title:** Treat moderation_state as the source of truth for moderated content
- **path:** drupal/processing/workflows/practice-processing-content-moderation-workflow-guidance.md
- **tags:** drupal, moderation, workflow
- **relates_to:** map-advanced-drupal-service-patterns, map-ajax-command-reference-surface, practice-account-for-layout-builder-overrides, practice-align-content-entity-keys-with-base-fields
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21ModerationInformationInterface.php/interface/ModerationInformationInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21StateTransitionValidationInterface.php/interface/StateTransitionValidationInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21content_moderation%21src%21Permissions.php/class/Permissions/11.x, https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Attribute%21WorkflowType.php/class/WorkflowType/11.x, https://api.drupal.org/api/drupal/core%21modules%21workflows%21src%21Plugin%21WorkflowTypeBase.php/class/WorkflowTypeBase/11.x

## practice-processing-cron-basic-patterns

- **kind:** practice
- **title:** Keep cron bounded, state-gated, and safe to retry
- **path:** drupal/processing/queues-cron/practice-processing-cron-basic-patterns.md
- **tags:** drupal, cron, queue
- **relates_to:** practice-processing-queueworker-plugin-pattern, practice-processing-queue-error-handling-idempotency, map-media-library-three-component-architecture, map-advanced-drupal-service-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21core.api.php/function/hook_cron/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Hook%21Attribute%21Hook.php/class/Hook/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Lock%21LockBackendInterface.php/interface/LockBackendInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21State%21StateInterface.php/interface/StateInterface/11.x, https://www.drupal.org/project/ultimate_cron

## practice-processing-queue-error-handling-idempotency

- **kind:** practice
- **title:** Design reliable queue processing for at-least-once delivery
- **path:** drupal/processing/queues-cron/practice-processing-queue-error-handling-idempotency.md
- **tags:** drupal, queue, reliability
- **relates_to:** practice-processing-queueworker-plugin-pattern, practice-processing-cron-basic-patterns, map-search-api-concepts-and-extension-points
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueInterface.php/interface/QueueInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueFactory.php/class/QueueFactory/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x

## practice-processing-queueworker-plugin-pattern

- **kind:** practice
- **title:** Use QueueWorker plugins with matching IDs and typed retry behavior
- **path:** drupal/processing/queues-cron/practice-processing-queueworker-plugin-pattern.md
- **tags:** drupal, queue, worker
- **relates_to:** practice-processing-cron-basic-patterns, practice-processing-queue-error-handling-idempotency, map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21Attribute%21QueueWorker.php/class/QueueWorker/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cron.php/class/Cron/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Queue%21QueueWorkerManager.php/class/QueueWorkerManager/11.x

## practice-quality-budget-test-assertions

- **kind:** practice
- **title:** Make every test assertion pay for itself
- **path:** drupal/quality/testing/practice-quality-budget-test-assertions.md
- **tags:** quality, testing, drupal, phpunit
- **relates_to:** practice-quality-prefer-drupal-integration-tests, practice-quality-one-test-class-one-method-per-tier
- **derived_from:** https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal

## practice-quality-drupal-coding-standards

- **kind:** practice
- **title:** Use Drupal PHPCS and PHPStan for module quality
- **path:** drupal/quality/code-review-debugging/practice-quality-drupal-coding-standards.md
- **tags:** quality, drupal, phpcs, phpstan
- **relates_to:** practice-quality-prefer-drupal-integration-tests
- **derived_from:** https://www.drupal.org/docs/develop/standards, https://www.drupal.org/project/coder, https://github.com/mglaman/phpstan-drupal, https://github.com/ddev/ddev-drupal-contrib, https://project.pages.drupalcode.org/gitlab_templates/jobs/

## practice-quality-one-test-class-one-method-per-tier

- **kind:** practice
- **title:** Use one test class with one test method per Drupal integration tier
- **path:** drupal/quality/testing/practice-quality-one-test-class-one-method-per-tier.md
- **tags:** quality, testing, drupal, phpunit, kernel, functional
- **relates_to:** practice-quality-prefer-drupal-integration-tests, practice-quality-budget-test-assertions
- **derived_from:** https://api.drupal.org/api/drupal/core%21tests%21Drupal%21KernelTests%21KernelTestBase.php/class/KernelTestBase/11.x, https://api.drupal.org/api/drupal/core%21tests%21Drupal%21Tests%21BrowserTestBase.php/class/BrowserTestBase/11.x, https://api.drupal.org/api/drupal/core%21tests%21Drupal%21FunctionalJavascriptTests%21WebDriverTestBase.php/class/WebDriverTestBase/11.x, https://docs.phpunit.de/en/11.5/writing-tests-for-phpunit.html#data-providers

## practice-quality-prefer-drupal-integration-tests

- **kind:** practice
- **title:** Prefer Drupal integration tests
- **path:** drupal/quality/testing/practice-quality-prefer-drupal-integration-tests.md
- **tags:** quality, testing, drupal, phpunit
- **relates_to:** practice-quality-budget-test-assertions, practice-quality-one-test-class-one-method-per-tier, practice-quality-drupal-coding-standards, practice-scope-tests-to-the-module
- **derived_from:** https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal, https://www.drupal.org/docs/develop/automated-testing/types-of-tests-in-drupal, https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests, https://github.com/ddev/ddev-drupal-contrib, https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/functional-tests, https://api.drupal.org/api/drupal/core%21tests%21Drupal%21Tests%21BrowserTestBase.php/class/BrowserTestBase/11.x, https://api.drupal.org/api/drupal/core%21tests%21Drupal%21FunctionalJavascriptTests%21WebDriverTestBase.php/class/WebDriverTestBase/11.x, https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/unit-tests, https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/kernel-tests

## practice-register-custom-plugin-managers-with-default-plugin-manager-parent

- **kind:** practice
- **title:** Register custom plugin managers with default_plugin_manager
- **path:** drupal/architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md
- **tags:** drupal, plugins, services
- **relates_to:** map-advanced-drupal-service-patterns, map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow
- **derived_from:** https://www.drupal.org/docs/drupal-apis/plugin-api/creating-your-own-plugin-manager, https://www.drupal.org/docs/drupal-apis/plugin-api/attribute-based-plugins, https://api.drupal.org/api/drupal/core%21core.services.yml/service/default_plugin_manager/11.x

## practice-register-media-library-custom-openers-as-services

- **kind:** practice
- **title:** Register custom Media Library openers as tagged services
- **path:** drupal/presentation/frontend-theme/practice-register-media-library-custom-openers-as-services.md
- **tags:** drupal, media, services
- **relates_to:** map-advanced-drupal-service-patterns, map-drupal-service-definitions-and-common-services, map-media-library-three-component-architecture
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryOpenerInterface.php/interface/MediaLibraryOpenerInterface/11.x, https://api.drupal.org/api/drupal/core%21modules%21media_library%21src%21MediaLibraryState.php/class/MediaLibraryState/11.x, https://git.drupalcode.org/project/drupal/-/blob/11.x/core/modules/media_library/media_library.services.yml

## practice-register-views-handlers-in-views-data

- **kind:** practice
- **title:** Register Views handlers in views data
- **path:** drupal/content-model/media-seo-search/practice-register-views-handlers-in-views-data.md
- **tags:** drupal, plugins, views
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://www.drupal.org/docs/drupal-apis/plugin-api/attribute-based-plugins, https://api.drupal.org/api/drupal/core%21modules%21views%21views.api.php/function/hook_views_data/11.x, https://api.drupal.org/api/drupal/core%21modules%21views%21src%21Attribute%21ViewsField.php/class/ViewsField/11.x, https://api.drupal.org/api/drupal/core%21modules%21views%21src%21Plugin%21views%21field%21FieldPluginBase.php/class/FieldPluginBase/11.x

## practice-registrant-updates-reset-administrator-granted-consent-trust

- **kind:** practice
- **title:** Registrant updates reset administrator-granted consent trust
- **path:** drupal/security/input-output/oauth-policy/practice-registrant-updates-reset-administrator-granted-consent-trust.md
- **tags:** client-registration, rfc7592, security, consent
- **relates_to:** map-registrationtype-enum-and-the-registration-type-consumer-field, practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
- **derived_from:** 8262b18c-94cb-4fa6-ac62-37606eda41e5:practice:1

## practice-return-cacheable-access-results

- **kind:** practice
- **title:** Return cacheable AccessResult decisions
- **path:** drupal/security/access/practice-return-cacheable-access-results.md
- **tags:** security, access, cache, drupal
- **relates_to:** practice-route-access-requirements-and-cacheability, map-drupal-security-patterns-by-context, practice-prefer-entity-query-for-entity-retrieval, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Access%21AccessResult.php/class/AccessResult/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityAccessControlHandler.php/class/EntityAccessControlHandler/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Aaccess/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_FORM_ID_alter/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21entity.api.php/function/hook_entity_access/11.x

## practice-review-and-finish-generated-drupal-code

- **kind:** practice
- **title:** Review and finish generated Drupal code
- **path:** drupal/quality/code-review-debugging/practice-review-and-finish-generated-drupal-code.md
- **tags:** drush, generators, workflow
- **relates_to:** practice-define-drush-commands-with-attributes-and-autowiring, map-drupal-migrate-api-reference, practice-processing-content-moderation-workflow-guidance
- **derived_from:** https://www.drush.org/latest/generators/, https://www.drush.org/latest/commands/generate/, https://www.drupal.org/docs/develop/standards

## practice-route-access-requirements-and-cacheability

- **kind:** practice
- **title:** Define route access with explicit requirements and cache metadata
- **path:** drupal/security/access/practice-route-access-requirements-and-cacheability.md
- **tags:** drupal, routing, access, cache
- **relates_to:** practice-custom-breadcrumb-builders, practice-return-cacheable-access-results
- **derived_from:** https://www.drupal.org/docs/drupal-apis/routing-system/structure-of-routes, https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes/custom-route-access-checking, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Routing%21Access%21AccessInterface.php/interface/AccessInterface/11.x

## practice-scope-tests-to-the-module

- **kind:** practice
- **title:** Scope tests to the module
- **path:** drupal/quality/testing/practice-scope-tests-to-the-module.md
- **tags:** testing, phpunit, workflow
- **relates_to:** practice-quality-prefer-drupal-integration-tests, practice-processing-content-moderation-workflow-guidance, practice-keep-debugging-code-out-of-commits
- **derived_from:** https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests, https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal, https://github.com/ddev/ddev-drupal-contrib

## practice-secure-api-endpoints

- **kind:** practice
- **title:** Secure every API endpoint before processing
- **path:** drupal/apis/practice-secure-api-endpoints.md
- **tags:** security, api, validation, auth
- **relates_to:** practice-validate-input-server-side, map-drupal-security-patterns-by-context, map-search-api-concepts-and-extension-points
- **derived_from:** https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal, https://www.drupal.org/docs/drupal-apis/routing-system/access-checking-on-routes, https://www.drupal.org/docs/develop/security/cross-site-request-forgery

## practice-set-cache-metadata-on-block-plugin-builds

- **kind:** practice
- **title:** Build block plugins with configuration, context, and cache metadata
- **path:** drupal/data-cache/cache-render/cache-metadata/practice-set-cache-metadata-on-block-plugin-builds.md
- **tags:** drupal, plugins, blocks, cache
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Block%21BlockPluginInterface.php/interface/BlockPluginInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Block%21Attribute%21Block.php/class/Block/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21ContextAwarePluginInterface.php/interface/ContextAwarePluginInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Plugin%21ContextAwarePluginTrait.php/trait/ContextAwarePluginTrait/11.x

## practice-ship-environment-neutral-default-config-with-schema

- **kind:** practice
- **title:** Ship environment-neutral default config with a schema
- **path:** drupal/contrib/practice-ship-environment-neutral-default-config-with-schema.md
- **tags:** contrib, config, schema
- **relates_to:** practice-use-update-hooks-for-schema-and-post-updates-for-data, practice-keep-secrets-out-of-code-and-config, practice-prefer-config-target-for-settings-forms, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://www.drupal.org/docs/develop/creating-modules/include-default-configuration-in-your-drupal-module, https://www.drupal.org/docs/drupal-apis/configuration-api/configuration-schemametadata, https://www.drupal.org/docs/drupal-apis/update-api/updating-configuration, https://www.drupal.org/node/2453919, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21ConfigFormBase.php/class/ConfigFormBase/11.x

## practice-ship-security-fixes-as-discreet-public-prs

- **kind:** practice
- **title:** Ship security fixes as discreet public PRs
- **path:** drupal/security/input-output/oauth-policy/practice-ship-security-fixes-as-discreet-public-prs.md
- **tags:** security, disclosure, pull-requests, commits
- **relates_to:** practice-keep-vulnerability-details-out-of-git-history, practice-write-security-tests-as-coverage-tests-not-exploits
- **derived_from:** e8759211-e47c-42b2-9be9-872255cd32af:practice:0

## practice-tag-custom-normalizers-explicitly

- **kind:** practice
- **title:** Tag custom normalizers explicitly
- **path:** drupal/apis/practice-tag-custom-normalizers-explicitly.md
- **tags:** http, serialization, services
- **relates_to:** map-advanced-drupal-service-patterns, map-drupal-service-definitions-and-common-services, practice-use-jsonrpc-for-business-logic
- **derived_from:** https://api.drupal.org/api/drupal/core%21modules%21serialization%21serialization.services.yml/11.x, https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21ContentEntityNormalizer.php/class/ContentEntityNormalizer/11.x, https://api.drupal.org/api/drupal/core%21modules%21serialization%21src%21Normalizer%21NormalizerBase.php/class/NormalizerBase/11.x

## practice-target-form-alters-precisely

- **kind:** practice
- **title:** Target form alters precisely
- **path:** drupal/presentation/forms/practice-target-form-alters-precisely.md
- **tags:** forms, hooks, validation
- **relates_to:** practice-validate-input-server-side, map-drupal-entity-form-bases, map-drupal-form-building-patterns
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_alter/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_BASE_FORM_ID_alter/11.x, https://api.drupal.org/api/drupal/core%21misc%21states.es6.js/11.x

## practice-test-jsonrpc-through-handler-and-http

- **kind:** practice
- **title:** Test JSON-RPC through handler and HTTP paths
- **path:** drupal/quality/testing/practice-test-jsonrpc-through-handler-and-http.md
- **tags:** http, jsonrpc, testing
- **relates_to:** practice-use-jsonrpc-for-business-logic, practice-guard-jsonrpc-entity-crud-access
- **derived_from:** https://www.drupal.org/project/jsonrpc, https://www.jsonrpc.org/specification

## practice-translation-strings-must-be-extractable

- **kind:** practice
- **title:** Keep translation strings extractable and placeholder-safe
- **path:** drupal/presentation/frontend-theme/practice-translation-strings-must-be-extractable.md
- **tags:** i18n, strings, javascript
- **relates_to:** practice-content-translation-check-existing-translation-first, practice-use-drupal-ajax-form-patterns, practice-write-idempotent-drupal-javascript-behaviors
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21StringTranslationTrait.php/trait/StringTranslationTrait/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21StringTranslation%21TranslatableMarkup.php/class/TranslatableMarkup/11.x, https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x

## practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design

- **kind:** practice
- **title:** Treat anonymous client registration and token bypass permissions as design
- **path:** drupal/security/input-output/oauth-policy/practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md
- **tags:** security, client-registration, permissions
- **relates_to:** practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module, practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw, map-registrationtype-enum-and-the-registration-type-consumer-field
- **derived_from:** 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:3

## practice-use-cacheable-dependencies-for-render-cache-metadata

- **kind:** practice
- **title:** Tag cache entries through cacheable dependencies
- **path:** drupal/data-cache/cache-render/cache-metadata/practice-use-cacheable-dependencies-for-render-cache-metadata.md
- **tags:** cache, render, drupal
- **relates_to:** practice-build-render-arrays-with-cache-metadata, map-non-form-render-element-types, practice-account-for-layout-builder-overrides, practice-set-cache-metadata-on-block-plugin-builds
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableMetadata.php/class/CacheableMetadata/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21CacheableDependencyInterface.php/interface/CacheableDependencyInterface/11.x, https://www.drupal.org/docs/drupal-apis/cache-api/cache-tags, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Cache%21Cache.php/function/Cache%3A%3AinvalidateTags/11.x

## practice-use-ci-on-main-as-the-test-baseline

- **kind:** practice
- **title:** Use CI on main as the test baseline
- **path:** drupal/quality/testing/practice-use-ci-on-main-as-the-test-baseline.md
- **tags:** testing, ci, workflow
- **relates_to:** practice-scope-tests-to-the-module
- **derived_from:** a49175bf-248a-45b4-801d-62bb499f1b5f:practice:0

## practice-use-database-api-only-for-custom-tables

- **kind:** practice
- **title:** Use Database API only for custom tables
- **path:** drupal/data-cache/database/practice-use-database-api-only-for-custom-tables.md
- **tags:** database, entities, drupal
- **relates_to:** map-drupal-entity-form-bases, map-typed-entity-wrapper-structure
- **derived_from:** https://www.drupal.org/docs/develop/drupal-apis/database-api, https://www.drupal.org/docs/drupal-apis/entity-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Connection.php/class/Connection/11.x

## practice-use-dedicated-psr3-logger-channels

- **kind:** practice
- **title:** Use dedicated PSR-3 logger channels
- **path:** drupal/architecture/services/practice-use-dedicated-psr3-logger-channels.md
- **tags:** drupal, logging, services
- **relates_to:** map-advanced-drupal-service-patterns, map-drupal-service-definitions-and-common-services, practice-use-event-subscribers-for-events-not-entity-operations
- **derived_from:** https://www.drupal.org/docs/8/api/logging-api/overview, https://api.drupal.org/api/drupal/core%21core.services.yml/service/logger.channel_base/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Logger%21LoggerChannelInterface.php/interface/LoggerChannelInterface/11.x

## practice-use-display-modes-for-entity-rendering

- **kind:** practice
- **title:** Use display modes for entity rendering
- **path:** drupal/data-cache/cache-render/rendering/practice-use-display-modes-for-entity-rendering.md
- **tags:** drupal, render, display
- **relates_to:** map-non-form-render-element-types, practice-build-render-arrays-with-cache-metadata, practice-define-layout-plugins-by-complexity
- **derived_from:** https://www.drupal.org/docs/drupal-apis/entity-api/display-modes-view-modes-and-form-modes, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityViewBuilderInterface.php/interface/EntityViewBuilderInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityDisplayRepositoryInterface.php/interface/EntityDisplayRepositoryInterface/11.x

## practice-use-drupal-ajax-form-patterns

- **kind:** practice
- **title:** Use Drupal AJAX patterns for forms and dynamic UI
- **path:** drupal/presentation/forms/practice-use-drupal-ajax-form-patterns.md
- **tags:** forms, ajax, drupal
- **relates_to:** map-ajax-command-reference-surface, map-drupal-entity-form-bases, map-drupal-form-building-patterns, practice-attach-frontend-assets-through-libraries, practice-modal-dialog-route-links
- **derived_from:** https://api.drupal.org/api/drupal/core%21core.api.php/group/ajax/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Ajax%21AjaxResponse.php/class/AjaxResponse/11.x, https://api.drupal.org/api/drupal/core%21misc%21ajax.js/11.x

## practice-use-entity-reference-revisions-for-paragraph-fields

- **kind:** practice
- **title:** Use Entity Reference Revisions For Paragraph Fields
- **path:** drupal/content-model/layout-paragraphs/practice-use-entity-reference-revisions-for-paragraph-fields.md
- **tags:** drupal, paragraphs, revisions, site-architecture
- **relates_to:** map-paragraphs-advanced-layout-library-performance, practice-keep-paragraphs-depth-and-revisions-under-control
- **derived_from:** https://www.drupal.org/project/paragraphs, https://www.drupal.org/project/entity_reference_revisions

## practice-use-event-subscribers-for-events-not-entity-operations

- **kind:** practice
- **title:** Use subscribers for events, entity hooks for entities
- **path:** drupal/architecture/hooks-events/practice-use-event-subscribers-for-events-not-entity-operations.md
- **tags:** drupal, events, hooks
- **relates_to:** practice-choose-entity-lifecycle-hooks-by-save-phase, practice-prefer-oop-hooks-in-src-hook, practice-cache-computed-service-data-with-cachebackendinterface, practice-register-custom-plugin-managers-with-default-plugin-manager-parent, practice-register-media-library-custom-openers-as-services
- **derived_from:** https://api.drupal.org/api/drupal/core%21core.api.php/group/events/11.x, https://www.drupal.org/node/3357408, https://api.drupal.org/api/drupal/core%21core.api.php/group/hooks/11.x

## practice-use-jsonapi-for-entity-crud

- **kind:** practice
- **title:** Use JSON:API for entity CRUD when the site enables it
- **path:** drupal/apis/practice-use-jsonapi-for-entity-crud.md
- **tags:** http, jsonapi, entities, crud
- **relates_to:** practice-guard-jsonrpc-entity-crud-access, map-drupal-entity-form-bases, practice-use-jsonrpc-for-business-logic
- **derived_from:** https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module, https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21jsonapi.api.php/11.x, https://api.drupal.org/api/drupal/core%21modules%21jsonapi%21src%21Routing%21Routes.php/class/Routes/11.x, https://www.drupal.org/project/jsonapi_extras

## practice-use-jsonrpc-for-business-logic

- **kind:** practice
- **title:** Use JSON-RPC for business logic when the project already uses it
- **path:** drupal/apis/practice-use-jsonrpc-for-business-logic.md
- **tags:** http, jsonrpc, api, workflow
- **relates_to:** practice-guard-jsonrpc-entity-crud-access, practice-test-jsonrpc-through-handler-and-http
- **derived_from:** https://www.drupal.org/project/jsonrpc, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/jsonrpc.routing.yml, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/modules/jsonrpc_discovery/jsonrpc_discovery.routing.yml, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/Error.php, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/Attribute/JsonRpcMethod.php, https://git.drupalcode.org/project/jsonrpc/-/blob/3.0.1/src/JsonRpcObject/ParameterBag.php

## practice-use-messenger-for-user-facing-flash-notices

- **kind:** practice
- **title:** Use Messenger for user-facing flash notices
- **path:** drupal/presentation/frontend-theme/practice-use-messenger-for-user-facing-flash-notices.md
- **tags:** drupal, messenger, ux
- **relates_to:** map-advanced-drupal-service-patterns, map-ajax-command-reference-surface, map-derivative-plugins-generate-dynamic-plugin-instances
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Messenger%21MessengerInterface.php/interface/MessengerInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Messenger%21Messenger.php/class/Messenger/11.x

## practice-use-paragraphs-behaviors-for-type-configuration

- **kind:** practice
- **title:** Use Paragraphs Behaviors For Type-Level Configuration
- **path:** drupal/data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md
- **tags:** drupal, paragraphs, plugins
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, map-paragraphs-advanced-layout-library-performance
- **derived_from:** https://www.drupal.org/project/paragraphs, https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/ParagraphsBehaviorInterface.php, https://git.drupalcode.org/project/paragraphs/-/blob/8.x-1.x/src/Entity/Paragraph.php

## practice-use-php-attributes-for-modern-drupal-plugins

- **kind:** practice
- **title:** Use PHP attributes for modern Drupal plugins
- **path:** drupal/architecture/plugins/practice-use-php-attributes-for-modern-drupal-plugins.md
- **tags:** drupal, plugins, attributes
- **relates_to:** map-derivative-plugins-generate-dynamic-plugin-instances, map-drupal-mail-flow, practice-alter-and-debug-plugin-definitions-through-managers
- **derived_from:** https://www.drupal.org/docs/drupal-apis/plugin-api/attribute-based-plugins, https://www.drupal.org/docs/drupal-apis/plugin-api/annotations-based-plugins, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Component%21Plugin%21Discovery%21AttributeClassDiscovery.php/class/AttributeClassDiscovery/11.x

## practice-use-stream-wrappers-for-files

- **kind:** practice
- **title:** Use stream wrappers for files
- **path:** drupal/security/input-output/input-files/practice-use-stream-wrappers-for-files.md
- **tags:** files, storage, drupal
- **relates_to:** practice-handle-files-securely, map-advanced-drupal-service-patterns, map-ajax-command-reference-surface
- **derived_from:** https://www.drupal.org/docs/drupal-apis/file-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileSystemInterface.php/interface/FileSystemInterface/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21File%21FileExists.php/enum/FileExists/11.x, https://api.drupal.org/api/drupal/core%21modules%21system%21system.api.php/function/hook_file_download/11.x

## practice-use-the-drupalorg-gitlab-ci-templates

- **kind:** practice
- **title:** Use the drupal.org GitLab CI templates
- **path:** drupal/contrib/practice-use-the-drupalorg-gitlab-ci-templates.md
- **tags:** contrib, ci, quality
- **relates_to:** practice-declare-a-tested-core-version-requirement-range, practice-quality-drupal-coding-standards, practice-develop-contrib-modules-with-ddev-drupal-contrib
- **derived_from:** https://project.pages.drupalcode.org/gitlab_templates/, https://project.pages.drupalcode.org/gitlab_templates/info/setup/, https://project.pages.drupalcode.org/gitlab_templates/jobs/, https://git.drupalcode.org/project/gitlab_templates/-/blob/main/gitlab-ci/template.gitlab-ci.yml

## practice-use-update-hooks-for-schema-and-post-updates-for-data

- **kind:** practice
- **title:** Use install hooks at install time and update hooks after release
- **path:** drupal/tooling/practice-use-update-hooks-for-schema-and-post-updates-for-data.md
- **tags:** drupal, updates, schema
- **relates_to:** map-advanced-drupal-service-patterns, map-ajax-command-reference-surface, map-derivative-plugins-generate-dynamic-plugin-instances, map-layout-builder-page-assembly
- **derived_from:** https://www.drupal.org/docs/drupal-apis/update-api, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_update_N/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_post_update_NAME/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_install/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21database.api.php/function/hook_schema/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Extension%21module.api.php/function/hook_requirements/11.x

## practice-validate-input-server-side

- **kind:** practice
- **title:** Validate input server-side before use
- **path:** drupal/security/input-output/input-files/practice-validate-input-server-side.md
- **tags:** security, validation, forms, drupal
- **relates_to:** map-drupal-entity-form-bases, map-drupal-form-building-patterns, map-drupal-security-patterns-by-context
- **derived_from:** https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21FormInterface.php/function/FormInterface%3A%3AvalidateForm/11.x, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Entity%21EntityInterface.php/function/EntityInterface%3A%3Avalidate/11.x, https://www.drupal.org/docs/drupal-apis/security-api

## practice-wrap-atomic-custom-table-operations-in-transactions

- **kind:** practice
- **title:** Wrap atomic custom table operations in transactions
- **path:** drupal/data-cache/database/practice-wrap-atomic-custom-table-operations-in-transactions.md
- **tags:** drupal, database, transactions
- **relates_to:** practice-prevent-sql-injection-with-safe-query-apis, practice-use-database-api-only-for-custom-tables
- **derived_from:** https://www.drupal.org/docs/develop/drupal-apis/database-api/database-transactions, https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Database%21Transaction%21Transaction.php/class/Transaction/11.x

## practice-write-idempotent-drupal-javascript-behaviors

- **kind:** practice
- **title:** Write idempotent Drupal JavaScript behaviors
- **path:** drupal/presentation/frontend-theme/practice-write-idempotent-drupal-javascript-behaviors.md
- **tags:** frontend, javascript, behaviors, security
- **relates_to:** practice-use-drupal-ajax-form-patterns, map-ajax-command-reference-surface, map-drupal-security-patterns-by-context
- **derived_from:** https://www.drupal.org/docs/drupal-apis/javascript-api/javascript-api-overview, https://api.drupal.org/api/drupal/core%21misc%21drupal.js/11.x, https://git.drupalcode.org/project/drupal/-/blob/11.x/core/assets/vendor/once/once.js

## practice-write-security-tests-as-coverage-tests-not-exploits

- **kind:** practice
- **title:** Write security tests as coverage tests, not exploits
- **path:** drupal/quality/testing/practice-write-security-tests-as-coverage-tests-not-exploits.md
- **tags:** security, testing, functional-tests
- **relates_to:** practice-keep-vulnerability-details-out-of-git-history, practice-quality-budget-test-assertions
- **derived_from:** 9225e8a5-9053-49e2-b0c4-4605695bb8e4:practice:2
