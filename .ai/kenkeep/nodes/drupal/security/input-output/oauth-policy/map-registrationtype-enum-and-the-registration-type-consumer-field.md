---
type: map
title: RegistrationType enum and the registration_type consumer field
description: >-
  RegistrationType (manual, dynamic) records how a consumer was registered;
  isManual() is the one check for self-registered client rules.
tags:
  - client-registration
  - dcr
  - consumers
  - enum
kk_schema_version: 3
kk_id: map-registrationtype-enum-and-the-registration-type-consumer-field
kk_derived_from:
  - '8262b18c-94cb-4fa6-ac62-37606eda41e5:map:0'
kk_relates_to:
  - practice-registrant-updates-reset-administrator-granted-consent-trust
  - >-
    practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
kk_depends_on: []
kk_confidence: medium
---
`modules/simple_oauth_client_registration/src/RegistrationType.php` is a string-backed enum stored in the consumer base field `registration_type` (`RegistrationType::FIELD`). `Manual`: the site created the consumer. `Dynamic`: it registered itself through the RFC 7591 endpoint (`ClientRegistrationService` writes it). Empty, unknown, or missing values count as not manual.

`RegistrationType::isManual()` answers "did an administrator create this client?". Every non-manual consumer gets the self-registered rules: `SelfRegisteredAuthorizationSubscriber` shows a 400 page instead of redirecting an error to the registered URI, and the `.module` form alters add the self-registered notice and redirect target to the consent screen and the device review step. The post-updates also select every non-manual consumer.

It is an enum, not a flag, so other untrusted client kinds, such as Client ID Metadata Document clients, can share those rules. Adding a case needs no update hook (the column is a plain string and allowed values read `RegistrationType::cases()`); check that the consent text "registered itself" fits the new kind.

<!-- kk:related:start -->
# Related

- Related: [practice-registrant-updates-reset-administrator-granted-consent-trust](practice-registrant-updates-reset-administrator-granted-consent-trust.md)
- Related: [practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] 8262b18c-94cb-4fa6-ac62-37606eda41e5:map:0
<!-- kk:citations:end -->
