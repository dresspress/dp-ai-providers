<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Xai;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * xAI-specific model metadata directory.
 *
 * @since 1.0.0
 */
class XaiModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // grok-2 (flagship text) first
            $aGrok2 = (str_contains($aId, 'grok-2') && !str_contains($aId, 'vision'));
            $bGrok2 = (str_contains($bId, 'grok-2') && !str_contains($bId, 'vision'));
            if ($aGrok2 && !$bGrok2) {
                return -1;
            }
            if ($bGrok2 && !$aGrok2) {
                return 1;
            }

            // grok-2-vision second
            $aGrok2Vision = (str_contains($aId, 'grok-2') && str_contains($aId, 'vision'));
            $bGrok2Vision = (str_contains($bId, 'grok-2') && str_contains($bId, 'vision'));
            if ($aGrok2Vision && !$bGrok2Vision) {
                return -1;
            }
            if ($bGrok2Vision && !$aGrok2Vision) {
                return 1;
            }

            // grok-beta/grok-1 models next
            $aGrokBeta = str_contains($aId, 'beta');
            $bGrokBeta = str_contains($bId, 'beta');
            if ($aGrokBeta && !$bGrokBeta) {
                return -1;
            }
            if ($bGrokBeta && !$aGrokBeta) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
