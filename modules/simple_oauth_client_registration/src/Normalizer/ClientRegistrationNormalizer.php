<?php

declare(strict_types=1);

namespace Drupal\simple_oauth_client_registration\Normalizer;

use Drupal\consumers\Entity\ConsumerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface;
use Drupal\simple_oauth_client_registration\Service\ClientMetadataMapper;
use Drupal\simple_oauth_client_registration\Dto\ClientRegistration;
use Drupal\simple_oauth_client_registration\Service\RegistrationTokenService;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Normalizer for ClientRegistration DTOs and Consumer entities.
 *
 * Handles serialization/deserialization according to RFC 7591.
 */
final class ClientRegistrationNormalizer implements NormalizerInterface, DenormalizerInterface {

  /**
   * The only response type OAuth 2.1 allows at the authorization endpoint.
   */
  private const ALLOWED_RESPONSE_TYPE = 'code';

  /**
   * The maximum number of values in a list field, because anyone registers.
   */
  private const MAX_LIST_VALUES = 10;

  /**
   * Constructs the registration normalizer.
   *
   * @param \Drupal\simple_oauth_client_registration\Service\RegistrationTokenService $tokenService
   *   The registration token service.
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $fileUrlGenerator
   *   The file URL generator.
   * @param \Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface|null $grantManager
   *   The installed grant capabilities, when supplied by the container.
   * @param \Drupal\simple_oauth_client_registration\Service\ClientMetadataMapper|null $metadataMapper
   *   The shared response mapper, or the built-in profile for legacy callers.
   * @param \Drupal\Core\Config\ConfigFactoryInterface|null $configFactory
   *   The configuration factory. Without it, registration accepts only
   *   ClientRegistration::DEFAULT_ALLOWED_GRANT_TYPES.
   */
  public function __construct(
    private readonly RegistrationTokenService $tokenService,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly ?Oauth2GrantManagerInterface $grantManager = NULL,
    private readonly ?ClientMetadataMapper $metadataMapper = NULL,
    private readonly ?ConfigFactoryInterface $configFactory = NULL,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function normalize($object, ?string $format = NULL, array $context = []): array {
    if ($object instanceof ClientRegistration) {
      // Normalize DTO to array.
      return $object->toArray();
    }

    if ($object instanceof ConsumerInterface) {
      // Normalize Consumer entity to ClientRegistration array.
      return $this->normalizeConsumer($object, $context);
    }

    throw new \InvalidArgumentException('Expected ClientRegistration or ConsumerInterface');
  }

  /**
   * {@inheritdoc}
   */
  public function denormalize($data, string $type, ?string $format = NULL, array $context = []): ClientRegistration {
    // Preserve nested JSON objects so they cannot masquerade as empty lists.
    if ($data instanceof \stdClass) {
      $data = (array) $data;
    }
    // Validate required data structure.
    if (!is_array($data)) {
      throw new BadRequestHttpException('Invalid request body');
    }

    // Validate client metadata according to RFC 7591.
    $this->validateClientMetadata($data);

    // Create DTO from validated data.
    $registration = ClientRegistration::fromArray($data);
    try {
      $registration->validateRedirectUris();
    }
    catch (\InvalidArgumentException $e) {
      throw new BadRequestHttpException($e->getMessage(), $e);
    }
    return $registration;
  }

  /**
   * {@inheritdoc}
   */
  public function supportsNormalization($data, ?string $format = NULL, array $context = []): bool {
    return $data instanceof ClientRegistration || $data instanceof ConsumerInterface;
  }

  /**
   * {@inheritdoc}
   */
  public function supportsDenormalization($data, string $type, ?string $format = NULL, array $context = []): bool {
    return $type === ClientRegistration::class;
  }

  /**
   * Normalizes a Consumer entity to client metadata array.
   *
   * @param \Drupal\consumers\Entity\ConsumerInterface $consumer
   *   The consumer entity.
   * @param array $context
   *   Normalization context. prepared_registration_response accepts a complete
   *   credential DTO matching this consumer and performs no issuance. The
   *   legacy include_registration_response and client_secret keys still
   *   prepare first-issuance credentials when no prepared DTO is supplied.
   *
   * @return array
   *   The normalized client metadata.
   *
   * @throws \InvalidArgumentException
   *   If the prepared context is invalid or belongs to another consumer.
   * @throws \LogicException
   *   If legacy issuance encounters an existing registration record.
   */
  private function normalizeConsumer(ConsumerInterface $consumer, array $context = []): array {
    // Explicit prepared credentials take precedence and never access storage.
    // Pass the DTO returned by prepareRegistrationResponse(), or construct one
    // with ClientRegistration::fromArray() from the original service response.
    $prepared = $context['prepared_registration_response'] ?? NULL;
    if (array_key_exists('prepared_registration_response', $context) && !$prepared instanceof ClientRegistration) {
      throw new \InvalidArgumentException('prepared_registration_response must be a ClientRegistration DTO');
    }
    $mapper = $this->metadataMapper ?? new ClientMetadataMapper($this->fileUrlGenerator);
    if ($prepared === NULL && !empty($context['include_registration_response'])) {
      // Compatibility for supported first issuance only. Remove this branch
      // only after the public context has completed its deprecation period.
      $transaction = $this->tokenService->startTransaction();
      try {
        $prepared = $this->tokenService->prepareRegistrationResponse($consumer->getClientId(), $context['client_secret'] ?? NULL);
        return $mapper->map($consumer, $prepared);
      }
      catch (\Throwable $e) {
        $transaction->rollBack();
        throw $e;
      }
    }

    return $mapper->map($consumer, $prepared);
  }

  /**
   * Validates client metadata according to RFC 7591.
   *
   * @param array $metadata
   *   The client metadata to validate.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
   *   If validation fails.
   */
  private function validateClientMetadata(array $metadata): void {
    // Check shapes before validation, interpolation or typed DTO construction.
    $string_fields = [
      'client_name', 'scope', 'client_uri', 'logo_uri', 'tos_uri', 'policy_uri',
      'jwks_uri', 'software_id', 'software_version', 'application_type',
      'token_endpoint_auth_method', 'client_id', 'client_secret',
      'registration_access_token', 'registration_client_uri',
    ];
    foreach ($string_fields as $field) {
      if (array_key_exists($field, $metadata) && !is_string($metadata[$field])) {
        throw new BadRequestHttpException($field . ' must be a string');
      }
    }

    foreach (['redirect_uris', 'contacts', 'grant_types', 'response_types'] as $field) {
      if (!array_key_exists($field, $metadata)) {
        continue;
      }
      if (!is_array($metadata[$field]) || !array_is_list($metadata[$field])) {
        throw new BadRequestHttpException($field . ' must be a list of strings');
      }
      if (count($metadata[$field]) > self::MAX_LIST_VALUES) {
        throw new BadRequestHttpException($field . ' must not contain more than ' . self::MAX_LIST_VALUES . ' values');
      }
      foreach ($metadata[$field] as $value) {
        if (!is_string($value)) {
          throw new BadRequestHttpException($field . ' must contain only strings');
        }
      }
    }

    foreach (['client_id_issued_at', 'client_secret_expires_at'] as $field) {
      if (array_key_exists($field, $metadata) && !is_int($metadata[$field])) {
        throw new BadRequestHttpException($field . ' must be an integer');
      }
    }

    // Validate redirect URIs if provided.
    if (isset($metadata['redirect_uris'])) {
      if (!is_array($metadata['redirect_uris']) || empty($metadata['redirect_uris'])) {
        throw new BadRequestHttpException('redirect_uris must be a non-empty array');
      }

    }

    // Validate URI fields.
    $uri_fields = ['client_uri', 'logo_uri', 'tos_uri', 'policy_uri', 'jwks_uri'];
    foreach ($uri_fields as $field) {
      if (isset($metadata[$field]) && !empty($metadata[$field])) {
        if (!$this->isWebUrl($metadata[$field])) {
          throw new BadRequestHttpException('Invalid URI for ' . $field . ': ' . $metadata[$field]);
        }
      }
    }

    // Validate contacts array.
    if (isset($metadata['contacts'])) {
      if (!is_array($metadata['contacts'])) {
        throw new BadRequestHttpException('contacts must be an array');
      }

      foreach ($metadata['contacts'] as $contact) {
        if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) {
          throw new BadRequestHttpException('Invalid email in contacts: ' . $contact);
        }
      }
    }

    // Validate grant types.
    if (isset($metadata['grant_types'])) {
      if (!is_array($metadata['grant_types'])) {
        throw new BadRequestHttpException('grant_types must be an array');
      }
      $allowed = $this->allowedGrantTypes();
      foreach ($metadata['grant_types'] as $grant_type) {
        if (!in_array($grant_type, $allowed, TRUE)) {
          throw new BadRequestHttpException('Invalid grant type: ' . $grant_type);
        }
      }
    }

    // Validate response types.
    if (isset($metadata['response_types'])) {
      if (!is_array($metadata['response_types'])) {
        throw new BadRequestHttpException('response_types must be an array');
      }
      foreach ($metadata['response_types'] as $response_type) {
        // Combinations such as "code id_token" are rejected on purpose: they
        // return tokens from the authorization endpoint.
        if ($response_type !== self::ALLOWED_RESPONSE_TYPE) {
          throw new BadRequestHttpException('Invalid response type: ' . $response_type);
        }
      }
    }

    // Validate token endpoint auth method.
    if (isset($metadata['token_endpoint_auth_method'])) {
      $valid_methods = [
        'none',
        'client_secret_basic',
        'client_secret_post',
        'client_secret_jwt',
        'private_key_jwt',
      ];
      if (!in_array($metadata['token_endpoint_auth_method'], $valid_methods, TRUE)) {
        throw new BadRequestHttpException('Invalid token_endpoint_auth_method: ' . $metadata['token_endpoint_auth_method']);
      }
    }

    // Validate application type.
    if (isset($metadata['application_type'])) {
      if (!in_array($metadata['application_type'], ['web', 'native'], TRUE)) {
        throw new BadRequestHttpException('Invalid application_type: ' . $metadata['application_type']);
      }
    }
  }

  /**
   * Resolves the grant types that registration accepts.
   *
   * Reads simple_oauth_client_registration.settings:allowed_grant_types and
   * resolves it with ClientRegistration::allowedGrantTypes(), so denied grant
   * types are never accepted. An allowed ID without an installed grant plugin
   * cannot work, so it is left out when the grant manager is available.
   *
   * @return string[]
   *   The accepted grant type IDs.
   */
  private function allowedGrantTypes(): array {
    $configured = $this->configFactory?->get('simple_oauth_client_registration.settings')->get('allowed_grant_types');
    $allowed = ClientRegistration::allowedGrantTypes($configured);
    if ($this->grantManager === NULL) {
      return $allowed;
    }
    return array_values(array_intersect($allowed, array_keys($this->grantManager->getDefinitions())));
  }

  /**
   * Checks whether a value is an absolute http or https URL.
   *
   * The consumer stores these values in link fields that its pages show, so
   * other schemes are not accepted.
   *
   * @param string $uri
   *   The URI to check.
   *
   * @return bool
   *   TRUE if the URI is a valid URL with the http or https scheme.
   */
  private function isWebUrl(string $uri): bool {
    if (filter_var($uri, FILTER_VALIDATE_URL) === FALSE) {
      return FALSE;
    }
    $scheme = parse_url($uri, PHP_URL_SCHEME);
    return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function getSupportedTypes(?string $format): array {
    return [
      ClientRegistration::class => TRUE,
      ConsumerInterface::class => TRUE,
    ];
  }

}
