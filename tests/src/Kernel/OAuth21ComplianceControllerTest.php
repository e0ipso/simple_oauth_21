<?php

declare(strict_types=1);

namespace Drupal\Tests\simple_oauth_21\Kernel;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Render\ElementInfoManager;
use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth_21\Controller\OAuth21ComplianceController;
use Drupal\simple_oauth_21\Service\OAuth21ComplianceService;
use Drupal\simple_oauth_server_metadata\Service\ServerMetadataService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Tests rendering with and without the optional component render element.
 *
 * @group simple_oauth_21
 * @runTestsInSeparateProcesses
 */
#[Group('simple_oauth_21')]
#[RunTestsInSeparateProcesses]
final class OAuth21ComplianceControllerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'simple_oauth_21'];

  /**
   * Whether route discovery must throw a transient exception.
   */
  private bool $failDiscovery = FALSE;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $modules = $this->createMock(ModuleHandlerInterface::class);
    $modules->method('moduleExists')->willReturn(FALSE);
    $routes = $this->createMock(RouteProviderInterface::class);
    $routes->method('getRouteByName')->willReturnCallback(function (): never {
      if ($this->failDiscovery) {
        throw new \RuntimeException('Temporary discovery failure');
      }
      throw new RouteNotFoundException();
    });
    $service = new OAuth21ComplianceService($modules, $this->container->get('config.factory'), $routes);
    $this->container->set('simple_oauth_21.compliance_service', $service);
  }

  /**
   * Tests the compliance controller output on each render path.
   *
   * The component helpers run first. The fallback helpers run last, because
   * they remove the component element definition and cannot restore it.
   */
  public function testComplianceController(): void {
    $this->doComponentRendering();
    $this->doTranslationBoundary();
    $this->doFallbackErrorRendering();
    $this->doFallbackSuccessRendering();
  }

  /**
   * Tests the component path for success and transient errors.
   *
   * Needs: the component element and the compliance service from setUp().
   * Leaves: route discovery set to fail.
   */
  protected function doComponentRendering(): void {
    $this->failDiscovery = FALSE;
    $controller = OAuth21ComplianceController::create($this->container);
    $build = $controller->display();
    self::assertSame('simple_oauth_21:rfc-matrix', $build['#component']);
    $this->failDiscovery = TRUE;
    $build = $controller->display();
    self::assertSame('simple_oauth_21:compliance-tip', $build['#component']);
    self::assertSame(0, $build['#cache']['max-age']);
    self::assertStringContainsString('Unable to load compliance status.', (string) $this->container->get('renderer')->renderRoot($build));
  }

  /**
   * Tests translated presentation of titles and recommendations.
   *
   * Needs: the component element.
   * Leaves: Nothing that later helpers use.
   */
  protected function doTranslationBoundary(): void {
    $modules = $this->createMock(ModuleHandlerInterface::class);
    $modules->method('moduleExists')->willReturnCallback(static fn(string $name): bool => $name === 'simple_oauth_server_metadata');
    $routes = $this->createMock(RouteProviderInterface::class);
    $routes->method('getRouteByName')->willThrowException(new RouteNotFoundException());
    $metadata = $this->createMock(ServerMetadataService::class);
    $metadata->method('getServerMetadata')->willReturn([]);
    $metadata->method('getCacheTags')->willReturn([]);
    $metadata->method('getCacheContexts')->willReturn([]);
    $metadata->method('getCacheMaxAge')->willReturn(-1);
    $service = new OAuth21ComplianceService($modules, $this->container->get('config.factory'), $routes, $metadata);
    $controller = new OAuth21ComplianceController($service, $this->container->get('plugin.manager.element_info'));
    $translation = $this->createMock(TranslationInterface::class);
    $translation->method('translateString')->willReturnCallback(static fn(TranslatableMarkup $text): string => 'translated: ' . $text->getUntranslatedString());
    $controller->setStringTranslation($translation);
    $build = $controller->display();
    $rfcs = $build['#props']['rfcs'];
    self::assertSame('translated: PKCE (Proof Key for Code Exchange)', (string) $rfcs[0]['title']);
    self::assertSame('translated: Enable PKCE module for OAuth 2.1 compliance', $rfcs[0]['recommendation']);
    self::assertSame('translated: Discover a valid HTTPS URL for issuer in server metadata; translated: Discover a valid HTTPS URL for authorization_endpoint in server metadata; translated: Discover a valid HTTPS URL for token_endpoint in server metadata', $rfcs[1]['recommendation']);
    $translate = new \ReflectionMethod(OAuth21ComplianceController::class, 'translateRecommendation');
    $unknown = '<script>future message</script>';
    self::assertSame($unknown, $translate->invoke($controller, $unknown));
    foreach ([
      'Server metadata discovery is unavailable; check the metadata module service registration',
      'Require PKCE with S256 only and disable the plain method for OAuth 2.1 compliance',
    ] as $known) {
      self::assertSame('translated: ' . $known, $translate->invoke($controller, $known));
    }
  }

  /**
   * Tests the transient-error fallback without a component element.
   *
   * Needs: the compliance service from setUp().
   * Leaves: no component element definition, and route discovery set to fail.
   */
  protected function doFallbackErrorRendering(): void {
    // Remove the definition from the real manager used by the real renderer.
    // Reflection cannot restore it, so later helpers have no component.
    $element_info = $this->container->get('plugin.manager.element_info');
    $definitions = $element_info->getDefinitions();
    unset($definitions['component']);
    (new \ReflectionProperty(ElementInfoManager::class, 'definitions'))->setValue($element_info, $definitions);
    $this->failDiscovery = TRUE;
    $controller = OAuth21ComplianceController::create($this->container);
    $build = $controller->display();
    self::assertSame('container', $build['#type']);
    self::assertSame(0, $build['#cache']['max-age']);
    self::assertStringContainsString('Unable to load compliance status.', (string) $this->container->get('renderer')->renderRoot($build));
  }

  /**
   * Tests table rendering, cache metadata and escaped presentation text.
   *
   * Needs: no component element definition (doFallbackErrorRendering()).
   * Leaves: Nothing that later helpers use.
   */
  protected function doFallbackSuccessRendering(): void {
    $this->failDiscovery = FALSE;
    $service = $this->container->get('simple_oauth_21.compliance_service');
    $controller = new OAuth21ComplianceController($service, $this->container->get('plugin.manager.element_info'));
    $translation = $this->createMock(TranslationInterface::class);
    $translation->method('translateString')->willReturnCallback(static function (TranslatableMarkup $text): string {
      return $text->getUntranslatedString() === 'S256 challenge method, mandatory enforcement'
        ? '<script>alert("unsafe")</script>'
        : $text->getUntranslatedString();
    });
    $controller->setStringTranslation($translation);
    $build = $controller->display();
    self::assertSame('container', $build['#type']);
    self::assertSame(-1, $build['#cache']['max-age']);
    self::assertContains('config:core.extension', $build['#cache']['tags']);
    $html = (string) $this->container->get('renderer')->renderRoot($build);
    self::assertStringContainsString('<table', $html);
    self::assertStringNotContainsString('<script>', $html);
    self::assertStringContainsString('&lt;script&gt;', $html);
    self::assertStringContainsString('PKCE (Proof Key for Code Exchange)', $html);
    self::assertStringContainsString('Enable PKCE module for OAuth 2.1 compliance', $html);
  }

}
