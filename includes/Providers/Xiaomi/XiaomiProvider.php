<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Xiaomi;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;

/**
 * Xiaomi AI Provider (MiMo).
 *
 * @since 1.0.0
 */
final class XiaomiProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        return 'https://api.xiaomimimo.com/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'xiaomi',
            'Xiaomi',
            ProviderTypeEnum::cloud(),
            'https://platform.xiaomimimo.com/console/api-keys',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/xiaomi.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Text generation with MiMo.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new XiaomiModelMetadataDirectory(static::class);
    }
}
