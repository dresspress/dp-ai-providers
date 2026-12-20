<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\OpenRouter;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;


/**
 * OpenRouter AI Provider.
 *
 * @since 1.0.0
 */
final class OpenRouterProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        return 'https://openrouter.ai/api/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'openrouter',
            'OpenRouter',
            ProviderTypeEnum::cloud(),
            'https://openrouter.ai/settings/keys',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/openrouter.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Text and image generation with various models.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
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
            return new OpenRouterImageGenerationModel($modelMetadata, $providerMetadata, static::class);
        }
        if ($isText) {
            return new OpenRouterTextGenerationModel($modelMetadata, $providerMetadata, static::class);
        }

        throw new \RuntimeException(
            'Unsupported model capabilities: ' . esc_html(implode(', ', array_map(static fn($c): string => $c->value, $capabilities)))
        );
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new OpenRouterModelMetadataDirectory();
    }

    /**
     * {@inheritDoc}
     */
    public static function getCapabilities(): array
    {
        return ['text_generation', 'image_generation'];
    }
}
