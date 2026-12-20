<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Fal;

use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;

/**
 * Fal.ai model metadata directory.
 *
 * @since 1.0.0
 */
class FalModelMetadataDirectory implements ModelMetadataDirectoryInterface
{
    /**
     * Map of preset models.
     *
     * @var array<string, array{name: string}>
     */
    private static array $presetModels = [
        'fal-ai/flux/schnell' => [
            'name' => 'FLUX.1 [schnell] (Fast, high-quality)',
        ],
        'fal-ai/flux/dev' => [
            'name' => 'FLUX.1 [dev] (Detailed, high-quality)',
        ],
        'fal-ai/flux-realism' => [
            'name' => 'FLUX Realism (Photorealistic)',
        ],
        'fal-ai/stable-diffusion-v3-medium' => [
            'name' => 'Stable Diffusion 3 Medium',
        ],
    ];

    /**
     * {@inheritDoc}
     */
    public function listModelMetadata(): array
    {
        $list = [];
        foreach (self::$presetModels as $id => $data) {
            $list[] = $this->createModelMetadataObject($id, $data['name']);
        }
        return $list;
    }

    /**
     * {@inheritDoc}
     */
    public function hasModelMetadata(string $modelId): bool
    {
        if (isset(self::$presetModels[$modelId])) {
            return true;
        }

        // Allow any valid-looking Fal model identifier (contains a slash)
        return str_contains($modelId, '/');
    }

    /**
     * {@inheritDoc}
     */
    public function getModelMetadata(string $modelId): ModelMetadata
    {
        if (isset(self::$presetModels[$modelId])) {
            return $this->createModelMetadataObject($modelId, self::$presetModels[$modelId]['name']);
        }

        if ($this->hasModelMetadata($modelId)) {
            // Dynamically construct metadata for custom model IDs
            return $this->createModelMetadataObject($modelId, $modelId);
        }

        throw new \InvalidArgumentException(sprintf('No model with ID %s was found in Fal.ai provider', esc_html($modelId)));
    }

    /**
     * Create a ModelMetadata DTO instance.
     *
     * @param string $id   Model ID.
     * @param string $name Model display name.
     * @return ModelMetadata
     */
    private function createModelMetadataObject(string $id, string $name): ModelMetadata
    {
        $inputModalities = [[ModalityEnum::text()]];

        return new ModelMetadata(
            $id,
            $name,
            [CapabilityEnum::imageGeneration()],
            [
                new SupportedOption(OptionEnum::inputModalities(), $inputModalities),
                new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::image()]]),
                new SupportedOption(OptionEnum::customOptions()),
            ]
        );
    }
}
