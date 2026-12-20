<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\AlibabaCloud;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;

/**
 * Alibaba Cloud AI Provider.
 *
 * @since 1.0.0
 */
final class AlibabaCloudProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        return 'https://dashscope.aliyuncs.com/compatible-mode/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'alibaba-cloud',
            'Alibaba Cloud',
            ProviderTypeEnum::cloud(),
            'https://bailian.console.aliyun.com/#/api-key',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/alibaba-cloud.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Text and image generation with Qwen.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new AlibabaCloudModelMetadataDirectory(static::class);
    }

    /**
     * {@inheritDoc}
     */
    public static function getCapabilities(): array
    {
        return ['text_generation', 'image_generation'];
    }
}
