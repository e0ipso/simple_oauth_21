# kenkeep Index: drupal / presentation / forms

↑ Parent: [presentation](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Use Drupal AJAX patterns for forms and dynamic UI**](practice-use-drupal-ajax-form-patterns.md) to learn about: Use #ajax callbacks with wrapper IDs and rebuilds in forms, and Drupal.ajax with AjaxResponse commands for other Drupal-rendered UI updates. #forms #ajax #drupal
- Open [**Build field widgets as field form elements**](practice-field-widgets-build-form-elements.md) to learn about: Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement(). #drupal #fields #widgets
- Open [**Extend AddFormBase for custom Media Library add forms**](practice-extend-addformbase-for-custom-media-add-forms.md) to learn about: Custom Media Library add forms should extend AddFormBase and build their input UI through buildInputElement(). #drupal #media #forms
- Open [**Handle Entity Browser integration gotchas**](practice-entity-browser-integration-gotchas.md) to learn about: Entity Browser integrations need the right Views field, modal library, selection mode, access checks, and annotations. #drupal #media #entity-browser #forms
- Open [**Drupal Field Group custom formatters**](practice-drupal-field-group-formatters-use-annotations.md) to learn about: Field Group extensions define formatter plugins with @FieldGroupFormatter annotations and store groups on entity form/view display configuration. #drupal #seo #field-group #plugins
- Open [**Target form alters precisely**](practice-target-form-alters-precisely.md) to learn about: Prefer specific or base form alter hooks, use #states only for client-side behavior, and validate on the server. #forms #hooks #validation

## Components (what exists)
- Open [**Drupal entity form bases**](map-drupal-entity-form-bases.md) to learn about: Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object. #forms #entities #drupal
- Open [**Drupal form building patterns**](map-drupal-form-building-patterns.md) to learn about: Drupal forms in these docs cover config, basic, confirm, multi-step, validation, elements, and common properties. #forms #drupal #reference
- Open [**Drupal form element types reference**](map-drupal-form-element-types-reference.md) to learn about: Form API element types map #type values to render element classes, key properties, defaults, and gotchas. #forms #elements #reference

## By topic

### #drupal
- Open [**Register custom plugin managers with default_plugin_manager**](../../architecture/services/practice-register-custom-plugin-managers-with-default-plugin-manager-parent.md) — Custom plugin manager services should use parent: default_plugin_manager, not plain autowiring.
- Open [**Extend Layout Builder With Storage Plugins, Filters, And Events**](../../data-cache/storage-config/practice-extend-layout-builder-with-storage-hooks-events.md) — Use SectionStorage plugins, block plugin filters, events, and access checks for advanced Layout Builder behavior.
- Open [**Use Paragraphs Behaviors For Type-Level Configuration**](../../data-cache/storage-config/practice-use-paragraphs-behaviors-for-type-configuration.md) — Behaviors add configurable paragraph functionality through plugins without subclassing paragraph entities.
### #forms
- Open [**Extend AddFormBase for custom Media Library add forms**](practice-extend-addformbase-for-custom-media-add-forms.md) — Custom Media Library add forms should extend AddFormBase and build their input UI through buildInputElement().
- Open [**Drupal form building patterns**](map-drupal-form-building-patterns.md) — Drupal forms in these docs cover config, basic, confirm, multi-step, validation, elements, and common properties.
- Open [**Drupal entity form bases**](map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
### #media
- Open [**Extend AddFormBase for custom Media Library add forms**](practice-extend-addformbase-for-custom-media-add-forms.md) — Custom Media Library add forms should extend AddFormBase and build their input UI through buildInputElement().
- Open [**Handle Entity Browser integration gotchas**](practice-entity-browser-integration-gotchas.md) — Entity Browser integrations need the right Views field, modal library, selection mode, access checks, and annotations.
- Open [**Media Library uses state, openers, and add forms**](../../content-model/media-seo-search/map-media-library-three-component-architecture.md) — Media Library selection is organized around MediaLibraryState, opener services, and AddFormBase implementations.
### #reference
- Open [**Drupal form building patterns**](map-drupal-form-building-patterns.md) — Drupal forms in these docs cover config, basic, confirm, multi-step, validation, elements, and common properties.
- Open [**Drupal form element types reference**](map-drupal-form-element-types-reference.md) — Form API element types map #type values to render element classes, key properties, defaults, and gotchas.
- Open [**AJAX command reference surface**](../frontend-theme/map-ajax-command-reference-surface.md) — Drupal AJAX responses are ordered command lists executed by Drupal.ajax on the client.
### #ajax
- Open [**Use Drupal AJAX patterns for forms and dynamic UI**](practice-use-drupal-ajax-form-patterns.md) — Use #ajax callbacks with wrapper IDs and rebuilds in forms, and Drupal.ajax with AjaxResponse commands for other Drupal-rendered UI updates.
- Open [**AJAX command reference surface**](../frontend-theme/map-ajax-command-reference-surface.md) — Drupal AJAX responses are ordered command lists executed by Drupal.ajax on the client.
- Open [**Open Drupal modal routes with AJAX dialog links and commands**](../routing-navigation/practice-modal-dialog-route-links.md) — Attach the dialog AJAX library and use valid dialog attributes or AJAX commands for modal behavior.
### #elements
- Open [**Non-form render element types**](../frontend-theme/map-non-form-render-element-types.md) — Drupal provides non-form render elements for common output structures in controllers and preprocess code.
- Open [**Drupal form element types reference**](map-drupal-form-element-types-reference.md) — Form API element types map #type values to render element classes, key properties, defaults, and gotchas.
### #entities
- Open [**Typed Entity wrapper structure**](../../content-model/entities-fields/map-typed-entity-wrapper-structure.md) — Business wrappers live under WrappedEntities and typed repository plugins expose wrapped entity loading.
- Open [**Drupal entity form bases**](map-drupal-entity-form-bases.md) — Entity forms use ContentEntityForm or EntityForm, register handlers, and access the edited entity through the form object.
- Open [**Align content entity keys with base fields**](../../content-model/layout-paragraphs/practice-align-content-entity-keys-with-base-fields.md) — Content entity entity_keys must match base field names, with revision and langcode keys added when enabled.
### #entity-browser
- Open [**Handle Entity Browser integration gotchas**](practice-entity-browser-integration-gotchas.md) — Entity Browser integrations need the right Views field, modal library, selection mode, access checks, and annotations.
### #field-group
- Open [**Drupal Field Group custom formatters**](practice-drupal-field-group-formatters-use-annotations.md) — Field Group extensions define formatter plugins with @FieldGroupFormatter annotations and store groups on entity form/view display configuration.
### #fields
- Open [**Build field formatters as render-array producers**](../../data-cache/cache-render/rendering/practice-field-formatters-return-render-arrays.md) — Field formatters live under Plugin\\Field\\FieldFormatter and return render arrays from viewElements().
- Open [**Build field widgets as field form elements**](practice-field-widgets-build-form-elements.md) — Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement().
- Open [**Define field type storage and typed data separately**](../../data-cache/storage-config/practice-field-types-define-storage-and-typed-data.md) — Field types use schema() for database columns and propertyDefinitions() for typed data properties.
### #hooks
- Open [**Use subscribers for events, entity hooks for entities**](../../architecture/hooks-events/practice-use-event-subscribers-for-events-not-entity-operations.md) — Event subscribers are documented for kernel, config, and custom events; entity operations should use entity hooks instead.
- Open [**Choose entity lifecycle hooks by save phase**](../../content-model/entities-fields/practice-choose-entity-lifecycle-hooks-by-save-phase.md) — Use the entity lifecycle hook that matches the phase: presave, insert/update, predelete/delete, load, or view.
- Open [**Use OOP hooks in src/Hook**](../../architecture/hooks-events/practice-prefer-oop-hooks-in-src-hook.md) — Drupal 11.1+ hooks are #\[Hook\] classes under src/Hook; only early install/update and meta hooks stay procedural, and requirements hooks have newer replacements.
### #plugins
- Open [**Derivative plugins generate dynamic plugin instances**](../../architecture/plugins/map-derivative-plugins-generate-dynamic-plugin-instances.md) — A deriver creates multiple plugin definitions from one base plugin using dynamic data.
- Open [**Drupal mail flow**](../../architecture/services/map-drupal-mail-flow.md) — MailManager builds messages with hook_mail(), resolves a mail plugin, formats the body, and sends or captures output.
- Open [**Alter and debug plugin definitions through managers**](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md) — Use plugin alter hooks, Drush generators, and manager inspection commands for plugin definition work.
### #seo
- Open [**Drupal Field Group custom formatters**](practice-drupal-field-group-formatters-use-annotations.md) — Field Group extensions define formatter plugins with @FieldGroupFormatter annotations and store groups on entity form/view display configuration.
- Open [**Drupal Metatag custom tags and groups**](../../content-model/media-seo-search/practice-drupal-metatag-plugins-use-annotated-tags-and-groups.md) — Metatag extensions add annotated tag and group plugins, then read effective tags through the metatag.manager service.
- Open [**Drupal Redirect entities and events**](../routing-navigation/practice-drupal-redirect-programmatic-redirects-and-events.md) — Redirect stores redirects as entities, expects slashless source paths, and exposes lookup and redirect-event extension points.
### #validation
- Open [**Validate input server-side before use**](../../security/input-output/input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
- Open [**Place custom validation constraints by convention**](../../security/input-output/input-files/practice-place-custom-validation-constraints-by-convention.md) — Custom entity validation constraints and validators belong in Plugin/Validation/Constraint with matching names.
- Open [**Target form alters precisely**](practice-target-form-alters-precisely.md) — Prefer specific or base form alter hooks, use #states only for client-side behavior, and validate on the server.
### #widgets
- Open [**Build field widgets as field form elements**](practice-field-widgets-build-form-elements.md) — Field widgets live under Plugin\\Field\\FieldWidget and add child form elements in formElement().