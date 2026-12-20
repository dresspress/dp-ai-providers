<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Ollama;

use DressPress\AiProviders\Providers\BaseOpenAiProvider;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;

/**
 * Ollama AI Provider.
 *
 * @since 1.0.0
 */
final class OllamaProvider extends BaseOpenAiProvider
{
    /**
     * {@inheritDoc}
     */
    public static function getBaseUrl(): string
    {
        // Default local Ollama endpoint.
        return 'http://localhost:11434/v1';
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'ollama',
            'Ollama',
            ProviderTypeEnum::server(),
            'https://ollama.com/',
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
        return DP_AI_PROVIDERS_PATH . 'assets/logos/ollama.svg';
    }

    /**
     * Get the provider description.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return __('Text generation with local models.', 'dp-ai-providers');
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderAvailability(): \WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface
    {
        return new class implements \WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface {
            public function isConfigured(): bool {
                $is_online = get_transient('dp_ollama_is_online');
                if ($is_online !== false) {
                    return (bool) $is_online;
                }

                // Super light local ping to avoid synchronous blocking (800ms limit)
                $response = wp_remote_get('http://localhost:11434/', [
                    'timeout' => 0.8,
                ]);

                $online = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
                set_transient('dp_ollama_is_online', $online ? 1 : 0, 120);

                return $online;
            }
        };
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new OllamaModelMetadataDirectory(static::class);
    }
}
