<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Groq;

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * Groq-specific model metadata directory.
 *
 * @since 1.0.0
 */
class GroqModelMetadataDirectory extends DynamicOpenAiModelMetadataDirectory
{
    /**
     * {@inheritDoc}
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static function (ModelMetadata $a, ModelMetadata $b): int {
            $aId = strtolower($a->getId());
            $bId = strtolower($b->getId());

            // Prefer non-preview models
            $aPreview = str_contains($aId, 'preview');
            $bPreview = str_contains($bId, 'preview');
            if ($aPreview && !$bPreview) {
                return 1;
            }
            if ($bPreview && !$aPreview) {
                return -1;
            }

            // Prefer flagship Llama models (llama3.3/llama3.1 70b and above)
            $aIsLlama70b = (str_contains($aId, 'llama-3.3-70b') || str_contains($aId, 'llama3-70b') || str_contains($aId, 'llama-3.1-70b'));
            $bIsLlama70b = (str_contains($bId, 'llama-3.3-70b') || str_contains($bId, 'llama3-70b') || str_contains($bId, 'llama-3.1-70b'));
            if ($aIsLlama70b && !$bIsLlama70b) {
                return -1;
            }
            if ($bIsLlama70b && !$aIsLlama70b) {
                return 1;
            }

            // Prefer smaller llama models (llama 8b)
            $aIsLlama8b = (str_contains($aId, 'llama3-8b') || str_contains($aId, 'llama-3.1-8b') || str_contains($aId, 'llama-3.2-3b') || str_contains($aId, 'llama-3.2-1b'));
            $bIsLlama8b = (str_contains($bId, 'llama3-8b') || str_contains($bId, 'llama-3.1-8b') || str_contains($bId, 'llama-3.2-3b') || str_contains($bId, 'llama-3.2-1b'));
            if ($aIsLlama8b && !$bIsLlama8b) {
                return -1;
            }
            if ($bIsLlama8b && !$aIsLlama8b) {
                return 1;
            }

            // Prefer mixtral models over gemma/whisper
            $aIsMixtral = str_contains($aId, 'mixtral');
            $bIsMixtral = str_contains($bId, 'mixtral');
            if ($aIsMixtral && !$bIsMixtral) {
                return -1;
            }
            if ($bIsMixtral && !$aIsMixtral) {
                return 1;
            }

            return strcasecmp($a->getName(), $b->getName());
        });

        return $models;
    }
}
