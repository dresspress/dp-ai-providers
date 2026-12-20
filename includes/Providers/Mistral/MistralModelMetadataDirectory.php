<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Mistral;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Mistral-specific model metadata directory.
 *
 * @since 1.0.0
 */
class MistralModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // mistral-large-latest (flagship text) first
            if (str_contains($aId, 'large-latest') && !str_contains($bId, 'large-latest')) {
                return -1;
            }
            if (str_contains($bId, 'large-latest') && !str_contains($aId, 'large-latest')) {
                return 1;
            }

            // mistral-large other variants second
            if (str_contains($aId, 'large') && !str_contains($bId, 'large')) {
                return -1;
            }
            if (str_contains($bId, 'large') && !str_contains($aId, 'large')) {
                return 1;
            }

            // mistral-medium next
            if (str_contains($aId, 'medium') && !str_contains($bId, 'medium')) {
                return -1;
            }
            if (str_contains($bId, 'medium') && !str_contains($aId, 'medium')) {
                return 1;
            }

            // mistral-small next
            if (str_contains($aId, 'small') && !str_contains($bId, 'small')) {
                return -1;
            }
            if (str_contains($bId, 'small') && !str_contains($aId, 'small')) {
                return 1;
            }

            // codestral (code specific model) next
            if (str_contains($aId, 'codestral') && !str_contains($bId, 'codestral')) {
                return -1;
            }
            if (str_contains($bId, 'codestral') && !str_contains($aId, 'codestral')) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
