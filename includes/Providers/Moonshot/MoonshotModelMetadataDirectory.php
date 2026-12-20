<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Moonshot;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Moonshot-specific model metadata directory.
 *
 * @since 1.0.0
 */
class MoonshotModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // moonshot-v1-8k is the most versatile and cost-effective, should be first
            if (str_contains($aId, '8k') && !str_contains($bId, '8k')) {
                return -1;
            }
            if (str_contains($bId, '8k') && !str_contains($aId, '8k')) {
                return 1;
            }

            // moonshot-v1-32k should be second
            if (str_contains($aId, '32k') && !str_contains($bId, '32k')) {
                return -1;
            }
            if (str_contains($bId, '32k') && !str_contains($aId, '32k')) {
                return 1;
            }

            // moonshot-v1-128k should be third
            if (str_contains($aId, '128k') && !str_contains($bId, '128k')) {
                return -1;
            }
            if (str_contains($bId, '128k') && !str_contains($aId, '128k')) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
