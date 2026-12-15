---
type: practice
title: Registrant updates reset administrator-granted consent trust
description: >-
  A registrant PUT resets consent trust an administrator gave a client; an admin
  save never ends RFC 7592 management.
tags:
  - client-registration
  - rfc7592
  - security
  - consent
kk_schema_version: 3
kk_id: practice-registrant-updates-reset-administrator-granted-consent-trust
kk_derived_from:
  - '8262b18c-94cb-4fa6-ac62-37606eda41e5:practice:1'
kk_relates_to:
  - map-registrationtype-enum-and-the-registration-type-consumer-field
  - >-
    practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design
kk_depends_on: []
kk_confidence: medium
---
A self-registered client can hold trust an administrator gave it: automatic authorization, remembered approvals, first-party status, or grant types registration does not allow. The registrant must not change what users see while that trust stays.

Every registrant `PUT` (RFC 7592) resets those fields to new-registration values in the same save and logs a warning naming the client and the reset fields (`ClientRegistrationService::resetConsentTrust()`); a public client also gets PKCE forced on. Secret rotation, `GET`, `DELETE`, and the administrator's bulk update keep the trust. The client-credentials default user is not reset: no user consents in that grant, and clearing it breaks admin-configured clients.

Rationale: the owner rejected revoking the registration access token when an administrator saves the consumer. That ends RFC 7592 management after any admin edit, blocks secret rotation and redirect URI fixes, cannot be undone, and misses saves made by code.

<!-- kk:related:start -->
# Related

- Related: [map-registrationtype-enum-and-the-registration-type-consumer-field](map-registrationtype-enum-and-the-registration-type-consumer-field.md)
- Related: [practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] 8262b18c-94cb-4fa6-ac62-37606eda41e5:practice:1
<!-- kk:citations:end -->
