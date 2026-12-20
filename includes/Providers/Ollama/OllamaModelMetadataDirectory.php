<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Ollama;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Ollama-specific model metadata directory.
 *
 * @since 1.0.0
 */
class OllamaModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // Ollama local default recommendations
            $aLlama = str_contains($aId, 'llama');
            $bLlama = str_contains($bId, 'llama');
            if ($aLlama && !$bLlama) {
                return -1;
            }
            if ($bLlama && !$aLlama) {
                return 1;
            }

            $aQwen = str_contains($aId, 'qwen');
            $bQwen = str_contains($bId, 'qwen');
            if ($aQwen && !$bQwen) {
                return -1;
            }
            if ($bQwen && !$aQwen) {
                return 1;
            }

            $aMistral = str_contains($aId, 'mistral') || str_contains($aId, 'mixtral');
            $bMistral = str_contains($bId, 'mistral') || str_contains($bId, 'mixtral');
            if ($aMistral && !$bMistral) {
                return -1;
            }
            if ($bMistral && !$aMistral) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
