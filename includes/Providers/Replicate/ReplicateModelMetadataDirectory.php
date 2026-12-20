<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Replicate;

use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;

/**
 * Replicate model metadata directory.
 *
 * @since 1.0.0
 */
class ReplicateModelMetadataDirectory implements ModelMetadataDirectoryInterface
{
    /**
     * Map of preset models.
     *
     * @var array<string, array{name: string}>
     */
    private static array $presetModels = [
        'black-forest-labs/flux-schnell' => [
            'name' => 'FLUX.1 [schnell] (Fast, high-quality)',
        ],
        'black-forest-labs/flux-dev' => [
            'name' => 'FLUX.1 [dev] (Detailed, high-quality)',
        ],
        'stability-ai/sdxl' => [
            'name' => 'Stable Diffusion XL (SDXL)',
        ],
        'stability-ai/stable-diffusion-3' => [
            'name' => 'Stable Diffusion 3 (SD3)',
        ],
        'bytedance/sdxl-lightning-4step' => [
            'name' => 'SDXL Lightning 4-Step (Ultra fast)',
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

        // Allow any valid-looking model identifier (contains a slash or is a 64-char hex version hash)
        return str_contains($modelId, '/') || preg_match('/^[a-fA-F0-9]{64}$/', $modelId) === 1;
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

        throw new \InvalidArgumentException(sprintf('No model with ID %s was found in Replicate provider', esc_html($modelId)));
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
