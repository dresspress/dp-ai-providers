<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\AlibabaCloud;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Alibaba Cloud-specific model metadata directory.
 *
 * @since 1.0.0
 */
class AlibabaCloudModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // qwen-max (flagship text) first
            if (str_contains($aId, 'qwen-max') && !str_contains($bId, 'qwen-max')) {
                return -1;
            }
            if (str_contains($bId, 'qwen-max') && !str_contains($aId, 'qwen-max')) {
                return 1;
            }

            // qwen-plus (high quality/cost effective text) second
            if (str_contains($aId, 'qwen-plus') && !str_contains($bId, 'qwen-plus')) {
                return -1;
            }
            if (str_contains($bId, 'qwen-plus') && !str_contains($aId, 'qwen-plus')) {
                return 1;
            }

            // qwen-turbo (fast text) third
            if (str_contains($aId, 'qwen-turbo') && !str_contains($bId, 'qwen-turbo')) {
                return -1;
            }
            if (str_contains($bId, 'qwen-turbo') && !str_contains($aId, 'qwen-turbo')) {
                return 1;
            }

            // qwen-vl-max / vl-plus (vision models) next
            $aIsVl = str_contains($aId, 'vl-');
            $bIsVl = str_contains($bId, 'vl-');
            if ($aIsVl && !$bIsVl) {
                return -1;
            }
            if ($bIsVl && !$aIsVl) {
                return 1;
            }

            // qwen-coder (code models) next
            $aIsCoder = str_contains($aId, 'coder');
            $bIsCoder = str_contains($bId, 'coder');
            if ($aIsCoder && !$bIsCoder) {
                return -1;
            }
            if ($bIsCoder && !$aIsCoder) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
