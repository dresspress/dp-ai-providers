<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Together;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;

/**
 * Together-specific model metadata directory.
 *
 * @since 1.0.0
 */
class TogetherModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        // For large aggregator-like platforms, respect their API's native sorting
        // which typically returns popular/flagship models first.
        return $models;
    }
}
