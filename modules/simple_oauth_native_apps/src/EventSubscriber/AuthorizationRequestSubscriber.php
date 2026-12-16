<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_native_apps\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\simple_oauth_native_apps\Service\NativeClientDetector;
use Drupal\simple_oauth_native_apps\Service\RedirectUriValidator;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\simple_oauth_native_apps\Service\UserAgentAnalyzer;
use Drupal\simple_oauth_native_apps\Trait\ClientLookupTrait;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Drupal\Core\Cache\CacheableResponseInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Event subscriber for native app authorization request security.
 *
 * Implements RFC 8252 security recommendations by detecting embedded
 * webviews in OAuth authorization flows and applying configurable
 * security responses (warn, block).
 */
final class AuthorizationRequestSubscriber implements EventSubscriberInterface {

  use ClientLookupTrait;

  /**
   * The user agent analyzer service.
   *
   * @var \Drupal\simple_oauth_native_apps\Service\UserAgentAnalyzer
   */
  protected UserAgentAnalyzer $userAgentAnalyzer;

  /**
   * The configuration factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The module handler service.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected ModuleHandlerInterface $moduleHandler;

  /**
   * Constructs an AuthorizationRequestSubscriber.
   *
   * @param \Drupal\simple_oauth_native_apps\Service\UserAgentAnalyzer $user_agent_analyzer
   *   The user agent analyzer service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler service.
   * @param \League\OAuth2\Server\Repositories\ClientRepositoryInterface|null $clientRepository
   *   The OAuth client repository, optional for existing callers.
   * @param \Drupal\simple_oauth_native_apps\Service\NativeClientDetector|null $nativeClientDetector
   *   The policy resolver, optional for existing callers.
   * @param \Drupal\simple_oauth_native_apps\Service\RedirectUriValidator|null $redirectUriValidator
   *   The redirect validator, optional for existing callers.
   * @param \Psr\Log\LoggerInterface|null $logger
   *   The logger for client repository failures, optional for existing
   *   callers.
   */
  public function __construct(
    UserAgentAnalyzer $user_agent_analyzer,
    ConfigFactoryInterface $config_factory,
    ModuleHandlerInterface $module_handler,
    private readonly ?ClientRepositoryInterface $clientRepository = NULL,
    private readonly ?NativeClientDetector $nativeClientDetector = NULL,
    private readonly ?RedirectUriValidator $redirectUriValidator = NULL,
    private readonly ?LoggerInterface $logger = NULL,
  ) {
    $this->userAgentAnalyzer = $user_agent_analyzer;
    $this->configFactory = $config_factory;
    $this->moduleHandler = $module_handler;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events = [];
    // Run after routing, before OAuth policy and controller processing.
    $events[KernelEvents::REQUEST][] = ['onAuthorizationRequest', 29];
    $events[KernelEvents::RESPONSE][] = ['onResponse', -1000];
    return $events;
  }

  /**
   * Handles authorization requests for webview detection.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function onAuthorizationRequest(RequestEvent $event): void {
    $request = $event->getRequest();

    // Only process OAuth authorization requests.
    if ($request->attributes->get('_route') !== 'oauth2_token.authorize') {
      return;
    }

    if (!$event->isMainRequest()) {
      return;
    }
    $client = NULL;
    $client_id = $request->query->all()['client_id'] ?? NULL;
    if (is_string($client_id) && $this->clientRepository !== NULL) {
      try {
        $client = $this->lookupClient($this->clientRepository, $client_id, $this->logger);
      }
      catch (OAuthServerException $exception) {
        $event->setResponse($this->oauthErrorResponse($exception));
        return;
      }
    }
    if ($client !== NULL && $this->redirectUriValidator !== NULL) {
      $redirects = $request->query->all()['redirect_uri'] ?? NULL;
      // League selects the sole registered URI when the request omits one.
      if ($redirects === NULL) {
        $registered = $client->get('redirect')->getValue();
        $redirects = count($registered) === 1 ? $registered[0]['value'] : NULL;
      }
      if (is_string($redirects) && !$this->redirectUriValidator->validateConsumerRedirectUri($redirects, $client)) {
        $event->setResponse(new JsonResponse([
          'error' => 'invalid_request',
          'error_description' => 'The redirect URI is not permitted by native application policy.',
        ], 400, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']));
        return;
      }
    }
    $mode = $this->nativeClientDetector !== NULL
      ? $this->nativeClientDetector->getEffectivePolicy($client)['webview']
      : $this->userAgentAnalyzer->getDetectionMode();
    if ($mode === 'off') {
      return;
    }

    $userAgent = $request->headers->get('User-Agent', '');
    if (empty($userAgent)) {
      return;
    }

    // Check for embedded webview.
    if ($this->userAgentAnalyzer->isEmbeddedWebview($userAgent)) {
      $this->handleWebviewDetection($event, $userAgent, $mode);
    }
  }

  /**
   * Applies request-specific warnings after Drupal's response subscribers.
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   The response event.
   */
  public function onResponse(ResponseEvent $event): void {
    if (!$event->isMainRequest() || $event->getRequest()->attributes->get('oauth_webview_warning') !== TRUE) {
      return;
    }
    $response = $event->getResponse();
    foreach ($event->getRequest()->attributes->get('oauth_security_headers', []) as $name => $value) {
      $response->headers->set($name, $value);
    }
    $response->headers->set('Cache-Control', 'private, no-store');
    if ($response instanceof CacheableResponseInterface) {
      $response->getCacheableMetadata()->setCacheMaxAge(0);
    }
    // The authorization route also declares no_cache for Drupal's page caches.
  }

  /**
   * Handles webview detection based on configuration.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   * @param string $userAgent
   *   The user agent string.
   * @param string $webviewDetection
   *   The effective consumer detection mode.
   */
  private function handleWebviewDetection(RequestEvent $event, string $userAgent, string $webviewDetection): void {
    $webviewInfo = $this->userAgentAnalyzer->getWebviewType($userAgent);
    $webviewType = $webviewInfo['category'] ?? 'generic';

    // Check whitelist first.
    if ($this->isUserAgentWhitelisted($userAgent)) {
      return;
    }

    switch ($webviewDetection) {
      case 'off':
        // Do nothing.
        break;

      case 'warn':
        $this->addSecurityWarningHeaders($event, $webviewType, $userAgent);
        break;

      case 'block':
        $this->blockWebviewRequest($event, $webviewType, $userAgent);
        break;
    }
  }

  /**
   * Checks if the user agent is whitelisted.
   *
   * @param string $userAgent
   *   The user agent string.
   *
   * @return bool
   *   TRUE if the user agent is whitelisted.
   */
  private function isUserAgentWhitelisted(string $userAgent): bool {
    $config = $this->configFactory->get('simple_oauth_native_apps.settings');
    $whitelist = $config->get('webview.whitelist') ?? [];

    foreach ($whitelist as $pattern) {
      if (@preg_match(UserAgentAnalyzer::getRegexPattern($pattern), $userAgent) === 1) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Adds security warning headers without blocking the request.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   * @param string $webviewType
   *   The detected webview type.
   * @param string $userAgent
   *   The user agent string.
   */
  private function addSecurityWarningHeaders(RequestEvent $event, string $webviewType, string $userAgent): void {
    $request = $event->getRequest();

    // Add security warning attributes to the request for later processing.
    $request->attributes->set('oauth_webview_warning', TRUE);
    $request->attributes->set('oauth_webview_type', $webviewType);
    $request->attributes->set('oauth_security_headers', $this->generateSecurityHeaders($webviewType, $userAgent));
  }

  /**
   * Blocks the webview request with a developer-friendly error.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   * @param string $webviewType
   *   The detected webview type.
   * @param string $userAgent
   *   The user agent string.
   */
  private function blockWebviewRequest(RequestEvent $event, string $webviewType, string $userAgent): void {
    $errorMessage = $this->createBlockingErrorMessage($webviewType);

    // Create comprehensive error response.
    $errorData = [
      'error' => 'embedded_webview_blocked',
      'error_description' => $errorMessage,
      'webview_type' => $webviewType,
      'user_agent_detected' => $userAgent,
      'recommendation' => $this->getDeveloperRecommendation($webviewType),
      'security_reference' => 'https://tools.ietf.org/html/rfc8252#section-8.12',
      'support_info' => [
        'contact' => 'Please contact the application developer for assistance.',
        'alternative_flow' => 'Try opening this link in your device\'s default browser.',
      ],
    ];

    // Add custom message if configured.
    $config = $this->configFactory->get('simple_oauth_native_apps.settings');
    $customMessage = $config->get('webview.custom_message');
    if (!empty($customMessage)) {
      $errorData['custom_message'] = $customMessage;
    }

    $headers = array_merge(
      $this->generateSecurityHeaders($webviewType, $userAgent),
      ['Content-Type' => 'application/json']
    );

    $response = new JsonResponse($errorData, 400, $headers);
    $event->setResponse($response);
  }

  /**
   * Generates security headers for webview responses.
   *
   * @param string $webviewType
   *   The detected webview type.
   * @param string $userAgent
   *   The user agent string.
   *
   * @return array
   *   Array of security headers.
   */
  private function generateSecurityHeaders(string $webviewType, string $userAgent): array {
    return [
      'X-OAuth-Security-Warning' => 'embedded-webview-detected',
      'X-OAuth-Webview-Type' => $webviewType,
      'X-OAuth-Security-Recommendation' => 'use-external-browser',
      'X-OAuth-Developer-Message' => $this->createDeveloperWarningMessage($webviewType),
      'X-OAuth-RFC-Reference' => 'https://tools.ietf.org/html/rfc8252#section-8.12',
    ];
  }

  /**
   * Creates a developer-friendly warning message.
   *
   * @param string $webviewType
   *   The detected webview type.
   *
   * @return string
   *   The developer warning message.
   */
  private function createDeveloperWarningMessage(string $webviewType): string {
    $messages = [
      'social_media' => 'Social media in-app browser detected. Consider using SFSafariViewController (iOS) or Custom Tabs (Android) for better security.',
      'ios_native' => 'iOS WebView detected. Consider using ASWebAuthenticationSession or SFSafariViewController for OAuth flows.',
      'android_native' => 'Android WebView detected. Consider using Custom Tabs or Chrome Custom Tabs for better security.',
      'messaging_browsers' => 'Messaging app browser detected. Redirect to external browser for enhanced security.',
      'other_apps' => 'In-app browser detected. Consider implementing external browser OAuth flow.',
      'custom' => 'Custom webview pattern detected. Review OAuth implementation for security compliance.',
      'generic' => 'Embedded webview detected. RFC 8252 recommends using external user-agent for OAuth.',
    ];

    return $messages[$webviewType] ?? $messages['generic'];
  }

  /**
   * Creates a blocking error message based on webview type.
   *
   * @param string $webviewType
   *   The detected webview type.
   *
   * @return string
   *   The blocking error message.
   */
  private function createBlockingErrorMessage(string $webviewType): string {
    $messages = [
      'social_media' => 'OAuth authentication is not allowed in social media in-app browsers for security reasons.',
      'ios_native' => 'OAuth authentication in embedded iOS WebView is not allowed per RFC 8252 security requirements.',
      'android_native' => 'OAuth authentication in embedded Android WebView is not allowed per RFC 8252 security requirements.',
      'messaging_browsers' => 'OAuth authentication in messaging app browsers is not allowed for security reasons.',
      'other_apps' => 'OAuth authentication in embedded app browsers is not allowed per RFC 8252 security requirements.',
      'custom' => 'OAuth authentication in this webview is blocked by security policy.',
      'generic' => 'OAuth authentication in embedded webview is not allowed per RFC 8252 security requirements.',
    ];

    return $messages[$webviewType] ?? $messages['generic'];
  }

  /**
   * Gets developer recommendations for webview alternatives.
   *
   * @param string $webviewType
   *   The detected webview type.
   *
   * @return string
   *   The developer recommendation.
   */
  private function getDeveloperRecommendation(string $webviewType): string {
    $recommendations = [
      'social_media' => 'Implement deep linking to redirect users to their default browser, or use platform-specific secure web view components.',
      'ios_native' => 'Use ASWebAuthenticationSession or SFSafariViewController instead of WKWebView for OAuth flows.',
      'android_native' => 'Use Chrome Custom Tabs or the default browser instead of WebView for OAuth flows.',
      'messaging_browsers' => 'Implement external browser redirection for OAuth authentication.',
      'other_apps' => 'Use system browser or platform-specific secure authentication components.',
      'custom' => 'Review your OAuth implementation and consider using external browser or secure system components.',
      'generic' => 'Follow RFC 8252 guidelines and use external user-agent (system browser) for OAuth authentication.',
    ];

    return $recommendations[$webviewType] ?? $recommendations['generic'];
  }

}
