<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Groq;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;

/**
 * Groq AI Provider.
 *
 * @since 1.0.0
 */
final class GroqProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        return 'https://api.groq.com/openai/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'groq',
            'Groq',
            ProviderTypeEnum::cloud(),
            'https://console.groq.com/keys',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/groq.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Text generation with open-source models.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new GroqModelMetadataDirectory(static::class);
    }
}
