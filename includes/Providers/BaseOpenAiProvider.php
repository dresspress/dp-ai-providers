<?php
 
 declare(strict_types=1);
 
 namespace DressPress\AiProviders\Providers;
 
 use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
 use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
 use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
 use WordPress\AiClient\Providers\Http\Contracts\WithRequestAuthenticationInterface;
 use WordPress\AiClient\Providers\Http\Traits\WithRequestAuthenticationTrait;
 use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
 use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
 use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
 use WordPress\AiClient\Providers\DTO\ProviderMetadata;
 use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
 use DressPress\AiProviders\Models\DynamicOpenAiTextGenerationModel;
 use DressPress\AiProviders\Models\DynamicOpenAiImageGenerationModel;
 
 /**
  * Base class for all OpenAI-compatible providers in AI Providers.
  *
  * @since 1.0.0
  */
 abstract class BaseOpenAiProvider extends AbstractApiProvider
 {
     /**
      * Get the API Base URL.
      *
      * @return string
      */
     abstract public static function getBaseUrl(): string;
 
     /**
      * Implementation of the SDK's abstract baseUrl.
      *
      * @return string
      */
     protected static function baseUrl(): string
     {
         return static::getBaseUrl();
     }
 
     /**
      * Create a model instance dynamically based on model capability (multimodal or image).
      *
      * @param ModelMetadata    $modelMetadata    Model metadata.
      * @param ProviderMetadata $providerMetadata Provider metadata.
      * @return ModelInterface
      */
     protected static function createModel(
         ModelMetadata $modelMetadata,
         ProviderMetadata $providerMetadata
     ): ModelInterface {
         $capabilities = $modelMetadata->getSupportedCapabilities();
         $isImage = false;
         $isText = false;
         foreach ($capabilities as $capability) {
             if ($capability->isImageGeneration()) {
                 $isImage = true;
             }
             if ($capability->isTextGeneration()) {
                 $isText = true;
             }
         }
 
         if ($isImage) {
             return new DynamicOpenAiImageGenerationModel($modelMetadata, $providerMetadata, static::class);
         }
         if ($isText) {
             return new DynamicOpenAiTextGenerationModel($modelMetadata, $providerMetadata, static::class);
         }
 
         throw new \RuntimeException(
             'Unsupported model capabilities: ' . esc_html(implode(', ', array_map(static fn($c): string => $c->value, $capabilities)))
         );
     }
 
     /**
      * Create the provider availability checker.
      *
      * @return ProviderAvailabilityInterface
      */
     protected static function createProviderAvailability(): ProviderAvailabilityInterface
     {
         $metadata = static::metadata();
         $slug     = $metadata->getId();
 
         return new class( $slug ) implements ProviderAvailabilityInterface, WithRequestAuthenticationInterface {
             use WithRequestAuthenticationTrait;
 
             private string $slug;
 
             public function __construct( string $slug ) {
                 $this->slug = $slug;
             }
 
             public function isConfigured(): bool {
                 try {
                     $auth = $this->getRequestAuthentication();
                     if ( $auth instanceof ApiKeyRequestAuthentication ) {
                         return ! empty( $auth->getApiKey() );
                     }
                 } catch ( \Exception $e ) {
                 }
 
                 $sanitized_slug = str_replace( '-', '_', $this->slug );
                 $option_name    = "connectors_ai_{$sanitized_slug}_api_key";
                 return ! empty( get_option( $option_name ) );
             }
         };
     }
 
     /**
      * Create the model metadata directory.
      *
      * @return ModelMetadataDirectoryInterface
      */
     protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
     {
         // Pass the current provider class name to the directory so it can resolve the URL.
         return new DynamicOpenAiModelMetadataDirectory(static::class);
     }
 
     /**
      * Get statically declared capabilities of this provider.
      *
      * @return array<string>
      */
     public static function getCapabilities(): array
     {
         return ['text_generation'];
     }
 }
