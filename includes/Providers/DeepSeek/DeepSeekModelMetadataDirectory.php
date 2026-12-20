<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\DeepSeek;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * DeepSeek-specific model metadata directory.
 *
 * @since 1.0.0
 */
class DeepSeekModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // deepseek-v4-flash (flash models) first
            if (str_contains($aId, 'flash') && !str_contains($bId, 'flash')) {
                return -1;
            }
            if (str_contains($bId, 'flash') && !str_contains($aId, 'flash')) {
                return 1;
            }

            // deepseek-v4-pro (pro models) second
            if (str_contains($aId, 'pro') && !str_contains($bId, 'pro')) {
                return -1;
            }
            if (str_contains($bId, 'pro') && !str_contains($aId, 'pro')) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
