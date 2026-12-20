<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\SiliconFlow;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;

/**
 * SiliconFlow AI Provider.
 *
 * @since 1.0.0
 */
final class SiliconFlowProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        return 'https://api.siliconflow.cn/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'siliconflow',
            'SiliconFlow',
            ProviderTypeEnum::cloud(),
            'https://cloud.siliconflow.cn/account/ak',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/siliconflow.svg';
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
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new SiliconFlowModelMetadataDirectory(static::class);
    }

    /**
     * {@inheritDoc}
     */
    public static function getCapabilities(): array
    {
        return ['text_generation', 'image_generation'];
    }
}
