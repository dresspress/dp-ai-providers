<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Fal;

use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\Http\Contracts\WithRequestAuthenticationInterface;
use WordPress\AiClient\Providers\Http\Traits\WithRequestAuthenticationTrait;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Fal.ai AI Provider.
 *
 * @since 1.0.0
 */
final class FalProvider extends AbstractApiProvider
{
    /**
     * Get the API Base URL.
     *
     * @return string
     */
    public static function getBaseUrl(): string
    {
        return 'https://fal.run';
    }

    /**
     * Implementation of the SDK's abstract baseUrl.
     *
     * @return string
     */
    protected static function baseUrl(): string
    {
        return self::getBaseUrl();
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'fal',
            'Fal.ai',
            ProviderTypeEnum::cloud(),
            'https://fal.ai/dashboard/keys',
            RequestAuthenticationMethod::apiKey(),
            self::getDescription(),
            self::getLogoPath()
        );
    }

    /**
     * Get the logo SVG absolute path.
     *
     * @return string
     */
    public static function getLogoPath(): string
    {
        return DP_AI_PROVIDERS_PATH . 'assets/logos/fal.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Run open-source machine learning models with developer-focused Fal.ai cloud APIs.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderAvailability(): ProviderAvailabilityInterface
    {
        return new class() implements ProviderAvailabilityInterface, WithRequestAuthenticationInterface {
            use WithRequestAuthenticationTrait;

            public function isConfigured(): bool
            {
                try {
                    $auth = $this->getRequestAuthentication();
                    if ($auth instanceof ApiKeyRequestAuthentication) {
                        return !empty($auth->getApiKey());
                    }
                } catch (\Exception $e) {
                }

                return !empty(get_option('connectors_ai_fal_api_key'));
            }
        };
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new FalModelMetadataDirectory();
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModel(
        ModelMetadata $modelMetadata,
        ProviderMetadata $providerMetadata
    ): ModelInterface {
        $capabilities = $modelMetadata->getSupportedCapabilities();
        foreach ($capabilities as $capability) {
            if ($capability->isImageGeneration()) {
                return new FalImageGenerationModel($modelMetadata, $providerMetadata);
            }
        }

        throw new \RuntimeException(
            'Unsupported model capabilities for Fal.ai: ' . esc_html(implode(', ', array_map(static fn($c): string => $c->value, $capabilities)))
        );
    }

    /**
     * Get statically declared capabilities of this provider.
     *
     * @return array<string>
     */
    public static function getCapabilities(): array
    {
        return ['image_generation'];
    }
}
