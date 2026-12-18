<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_pkce\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the PKCE settings form.
 */
#[Group('simple_oauth_pkce')]
#[RunTestsInSeparateProcesses]
final class PkceConfigurationFunctionalTest extends BrowserTestBase {

  /**
   * The path of the PKCE settings form.
   */
  private const SETTINGS_PATH = '/admin/config/people/simple_oauth/oauth-21/pkce';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'consumers',
    'image',
    'simple_oauth',
    'simple_oauth_21',
    'simple_oauth_pkce',
    'serialization',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Runs the PKCE settings form scenarios in order on one Drupal site.
   */
  public function testPkceConfiguration(): void {
    $this->doAnonymousCannotOpenSettingsForm();
    $this->doAdminSavesSettings();
  }

  /**
   * Tests that an anonymous user cannot open the PKCE settings form.
   *
   * Needs: a clean install with no user logged in.
   * Leaves: Nothing that later helpers use.
   */
  protected function doAnonymousCannotOpenSettingsForm(): void {
    $this->drupalGet(self::SETTINGS_PATH);
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests that the settings form saves each submitted value.
   *
   * The submitted values differ from the installed defaults, so each saved
   * value shows that the form stored it.
   *
   * Needs: the installed simple_oauth_pkce.settings defaults.
   * Leaves: an admin user logged in, and enforcement 'optional' with only the
   *   plain method enabled.
   */
  protected function doAdminSavesSettings(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer simple_oauth entities']));
    $this->drupalGet(self::SETTINGS_PATH);
    $this->submitForm([
      'enforcement' => 'optional',
      's256_enabled' => FALSE,
      'plain_enabled' => TRUE,
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('PKCE configuration has been saved. Changes apply immediately.');

    $saved_config = $this->config('simple_oauth_pkce.settings');
    $this->assertSame('optional', $saved_config->get('enforcement'));
    $this->assertFalse($saved_config->get('s256_enabled'));
    $this->assertTrue($saved_config->get('plain_enabled'));
  }

}
