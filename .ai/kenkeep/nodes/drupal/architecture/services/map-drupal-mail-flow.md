---
type: map
title: Drupal mail flow
description: >-
  MailManager builds messages with hook_mail(), resolves a mail plugin, formats
  the body, and sends or captures output.
tags:
  - drupal
  - mail
  - plugins
kk_schema_version: 3
kk_id: map-drupal-mail-flow
kk_derived_from:
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManagerInterface.php/function/MailManagerInterface%3A%3Amail/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManager.php/function/MailManager%3A%3AgetInstance/11.x
  - >-
    https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21Plugin%21Mail%21TestMailCollector.php/class/TestMailCollector/11.x
kk_relates_to:
  - practice-alter-and-debug-plugin-definitions-through-managers
  - practice-set-cache-metadata-on-block-plugin-builds
  - practice-define-action-plugins-with-access-and-type-scope
kk_depends_on: []
kk_confidence: medium
---
Mail goes through the `plugin.manager.mail` service. `MailManager::mail()` invokes `{$module}_mail()` with the key and params, and builds the message ID `{$module}_{$key}`.

Mail plugins implement `MailInterface::format()` and `MailInterface::mail()`. The `system.mail` config routes a message ID, a whole module, or the default to a plugin such as `php_mail`, a custom mailer, or `null_mail`. With the core test mail collector configured, mail is stored in state under `system.test_mail_collector` instead of being sent.

<!-- kk:related:start -->
# Related

- Related: [practice-alter-and-debug-plugin-definitions-through-managers](../../quality/code-review-debugging/practice-alter-and-debug-plugin-definitions-through-managers.md)
- Related: [practice-set-cache-metadata-on-block-plugin-builds](../../data-cache/cache-render/cache-metadata/practice-set-cache-metadata-on-block-plugin-builds.md)
- Related: [practice-define-action-plugins-with-access-and-type-scope](../../security/access/practice-define-action-plugins-with-access-and-type-scope.md)
<!-- kk:related:end -->

<!-- kk:citations:start -->
# Citations

[1] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManagerInterface.php/function/MailManagerInterface%3A%3Amail/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManagerInterface.php/function/MailManagerInterface%3A%3Amail/11.x)
[2] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManager.php/function/MailManager%3A%3AgetInstance/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21MailManager.php/function/MailManager%3A%3AgetInstance/11.x)
[3] [https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21Plugin%21Mail%21TestMailCollector.php/class/TestMailCollector/11.x](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Mail%21Plugin%21Mail%21TestMailCollector.php/class/TestMailCollector/11.x)
<!-- kk:citations:end -->
