<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers;

use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;

/**
 * Registry to bind configuration metadata to static placeholder classes.
 *
 * @since 1.0.0
 */
final class PlaceholderRegistry
{
    /**
     * Bound configuration metadata for placeholder classes.
     *
     * @var array<string, array>
     */
    private static array $bindings = [];

    /**
     * Bind instance configuration to a placeholder class.
     *
     * @param string $class
     * @param array  $instanceData
     * @return void
     */
    public static function bind(string $class, array $instanceData): void
    {
        self::$bindings[$class] = $instanceData;
    }

    /**
     * Get bound metadata value for a class.
     *
     * @param string $class
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get(string $class, string $key, $default = null)
    {
        return self::$bindings[$class][$key] ?? $default;
    }
}

/**
 * Base class for all static placeholder providers.
 *
 * @since 1.0.0
 */
abstract class BasePlaceholder extends BaseOpenAiProvider
{
    /**
     * Get the API Base URL.
     *
     * @return string
     */
    public static function getBaseUrl(): string
    {
        return (string) PlaceholderRegistry::get(static::class, 'base_url', '');
    }

    /**
     * Create the provider metadata.
     *
     * @return ProviderMetadata
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        $slug = (string) PlaceholderRegistry::get(static::class, 'slug', '');
        $name = (string) PlaceholderRegistry::get(static::class, 'name', $slug);
        $apiKeyUrl = trim((string) PlaceholderRegistry::get(static::class, 'api_key_url', ''));
        $description = (string) PlaceholderRegistry::get(static::class, 'description', __('Custom OpenAI-compatible provider.', 'dp-ai-providers'));

        return new ProviderMetadata(
            'dp-custom-' . $slug,
            $name,
            ProviderTypeEnum::cloud(),
            $apiKeyUrl !== '' ? $apiKeyUrl : null,
            RequestAuthenticationMethod::apiKey(),
            $description
        );
    }

    /**
     * Create the model metadata directory.
     *
     * @return ModelMetadataDirectoryInterface
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        $id = PlaceholderRegistry::get(static::class, 'id', null);
        return new DynamicOpenAiModelMetadataDirectory(static::class, $id);
    }
}

// Register 10 static placeholder classes extending BasePlaceholder
final class CustomPlaceholder1 extends BasePlaceholder {}
final class CustomPlaceholder2 extends BasePlaceholder {}
final class CustomPlaceholder3 extends BasePlaceholder {}
final class CustomPlaceholder4 extends BasePlaceholder {}
final class CustomPlaceholder5 extends BasePlaceholder {}
final class CustomPlaceholder6 extends BasePlaceholder {}
final class CustomPlaceholder7 extends BasePlaceholder {}
final class CustomPlaceholder8 extends BasePlaceholder {}
final class CustomPlaceholder9 extends BasePlaceholder {}
final class CustomPlaceholder10 extends BasePlaceholder {}

