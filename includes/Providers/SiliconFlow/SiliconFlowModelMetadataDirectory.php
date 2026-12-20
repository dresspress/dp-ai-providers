<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\SiliconFlow;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;

/**
 * SiliconFlow-specific model metadata directory.
 *
 * @since 1.0.0
 */
class SiliconFlowModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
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
