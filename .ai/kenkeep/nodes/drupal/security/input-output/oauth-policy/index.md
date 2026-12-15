# kenkeep Index: drupal / security / input-output / oauth-policy

↑ Parent: [input-output](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Treat anonymous client registration and token bypass permissions as design**](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md) to learn about: Anonymous registration at /oauth/register and the token bypass permissions are accepted design, not security findings. #security #client-registration #permissions
- Open [**Keep vulnerability details out of git history**](practice-keep-vulnerability-details-out-of-git-history.md) to learn about: Security reports and exploit tests never go into commits, commit messages or pushed refs, so git history cannot disclose open flaws. #security #git #disclosure
- Open [**Leave flood control and rate limiting to the rate_limits module**](practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md) to learn about: This module does not own flood control or rate limiting. Recommend the rate_limits module; do not file tickets or build limits here. #security #rate-limiting #scope
- Open [**No install default or configuration combination may expose a critical flaw**](practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md) to learn about: Install defaults must be secure, and no combination of module settings or enabled sub-modules may expose a critical flaw. #security #configuration #defaults
- Open [**Registrant updates reset administrator-granted consent trust**](practice-registrant-updates-reset-administrator-granted-consent-trust.md) to learn about: A registrant PUT resets consent trust an administrator gave a client; an admin save never ends RFC 7592 management. #client-registration #rfc7592 #security #consent
- Open [**Ship security fixes as discreet public PRs**](practice-ship-security-fixes-as-discreet-public-prs.md) to learn about: No drupal.org security coverage: security fixes ship as normal public PRs whose text states the behavior change, not the attack. #security #disclosure #pull-requests #commits

## Components (what exists)
- Open [**RegistrationType enum and the registration_type consumer field**](map-registrationtype-enum-and-the-registration-type-consumer-field.md) to learn about: RegistrationType (manual, dynamic) records how a consumer was registered; isManual() is the one check for self-registered client rules. #client-registration #dcr #consumers #enum

## By topic

### #security
- Open [**Drupal security patterns by context**](../output-queries/map-drupal-security-patterns-by-context.md) — Secure sequences for input, operations, and APIs, what to check per work context, and the pre-deployment checks.
- Open [**Avoid common security vulnerability patterns**](../output-queries/practice-avoid-common-security-vulnerabilities.md) — Prefer safe APIs, allowlists, generic errors, and cryptographic randomness for common risk areas.
- Open [**Validate input server-side before use**](../input-files/practice-validate-input-server-side.md) — Validate request, entity, and form data for type, format, range, and length before processing.
### #client-registration
- Open [**Treat anonymous client registration and token bypass permissions as design**](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md) — Anonymous registration at /oauth/register and the token bypass permissions are accepted design, not security findings.
- Open [**Registrant updates reset administrator-granted consent trust**](practice-registrant-updates-reset-administrator-granted-consent-trust.md) — A registrant PUT resets consent trust an administrator gave a client; an admin save never ends RFC 7592 management.
- Open [**RegistrationType enum and the registration_type consumer field**](map-registrationtype-enum-and-the-registration-type-consumer-field.md) — RegistrationType (manual, dynamic) records how a consumer was registered; isManual() is the one check for self-registered client rules.
### #disclosure
- Open [**Keep vulnerability details out of git history**](practice-keep-vulnerability-details-out-of-git-history.md) — Security reports and exploit tests never go into commits, commit messages or pushed refs, so git history cannot disclose open flaws.
- Open [**Ship security fixes as discreet public PRs**](practice-ship-security-fixes-as-discreet-public-prs.md) — No drupal.org security coverage: security fixes ship as normal public PRs whose text states the behavior change, not the attack.
### #commits
- Open [**Ship security fixes as discreet public PRs**](practice-ship-security-fixes-as-discreet-public-prs.md) — No drupal.org security coverage: security fixes ship as normal public PRs whose text states the behavior change, not the attack.
### #configuration
- Open [**No install default or configuration combination may expose a critical flaw**](practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md) — Install defaults must be secure, and no combination of module settings or enabled sub-modules may expose a critical flaw.
### #consent
- Open [**Registrant updates reset administrator-granted consent trust**](practice-registrant-updates-reset-administrator-granted-consent-trust.md) — A registrant PUT resets consent trust an administrator gave a client; an admin save never ends RFC 7592 management.
### #consumers
- Open [**RegistrationType enum and the registration_type consumer field**](map-registrationtype-enum-and-the-registration-type-consumer-field.md) — RegistrationType (manual, dynamic) records how a consumer was registered; isManual() is the one check for self-registered client rules.
- Open [**Repository-served (unsaved) consumers**](../../../../map-repository-served-unsaved-consumers.md) — simple_oauth.repositories.client can be decorated to serve consumers that are never saved; storage lookups by client_id miss them.
### #dcr
- Open [**RegistrationType enum and the registration_type consumer field**](map-registrationtype-enum-and-the-registration-type-consumer-field.md) — RegistrationType (manual, dynamic) records how a consumer was registered; isManual() is the one check for self-registered client rules.
### #defaults
- Open [**No install default or configuration combination may expose a critical flaw**](practice-no-install-default-or-configuration-combination-may-expose-a-critical-flaw.md) — Install defaults must be secure, and no combination of module settings or enabled sub-modules may expose a critical flaw.
### #enum
- Open [**RegistrationType enum and the registration_type consumer field**](map-registrationtype-enum-and-the-registration-type-consumer-field.md) — RegistrationType (manual, dynamic) records how a consumer was registered; isManual() is the one check for self-registered client rules.
### #git
- Open [**Keep vulnerability details out of git history**](practice-keep-vulnerability-details-out-of-git-history.md) — Security reports and exploit tests never go into commits, commit messages or pushed refs, so git history cannot disclose open flaws.
### #permissions
- Open [**Treat anonymous client registration and token bypass permissions as design**](practice-treat-anonymous-client-registration-and-token-bypass-permissions-as-design.md) — Anonymous registration at /oauth/register and the token bypass permissions are accepted design, not security findings.
- Open [**Declare and compose Drupal permissions explicitly**](../../access/practice-declare-and-compose-drupal-permissions-explicitly.md) — Define static or dynamic permissions and use route requirement syntax carefully for OR and AND checks.
### #pull-requests
- Open [**Ship security fixes as discreet public PRs**](practice-ship-security-fixes-as-discreet-public-prs.md) — No drupal.org security coverage: security fixes ship as normal public PRs whose text states the behavior change, not the attack.
### #rate-limiting
- Open [**Leave flood control and rate limiting to the rate_limits module**](practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md) — This module does not own flood control or rate limiting. Recommend the rate_limits module; do not file tickets or build limits here.
### #rfc7592
- Open [**Registrant updates reset administrator-granted consent trust**](practice-registrant-updates-reset-administrator-granted-consent-trust.md) — A registrant PUT resets consent trust an administrator gave a client; an admin save never ends RFC 7592 management.
### #scope
- Open [**Leave flood control and rate limiting to the rate_limits module**](practice-leave-flood-control-and-rate-limiting-to-the-rate-limits-module.md) — This module does not own flood control or rate limiting. Recommend the rate_limits module; do not file tickets or build limits here.