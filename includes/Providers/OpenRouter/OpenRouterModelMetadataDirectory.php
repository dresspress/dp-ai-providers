<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\OpenRouter;

use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;

/**
 * OpenRouter-specific model metadata directory.
 *
 * Parses architecture.modality to distinguish input modalities from
 * output modalities (e.g. "text+image->text+image").
 *
 * @since 1.0.0
 */
class OpenRouterModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory
{
    /**
     * @var string|null
     */
    private ?string $connectorId;

    /**
     * Constructor.
     *
     * @param string|null $connectorId Optional connector ID for filtering.
     */
    public function __construct(?string $connectorId = null)
    {
        $this->connectorId = $connectorId;
    }

    /**
     * {@inheritDoc}
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = [], $data = null): Request
    {
        $url = 'https://openrouter.ai/api/v1/' . ltrim($path, '/');
        if (str_starts_with(ltrim($path, '/'), 'models')) {
            $url .= '?output_modalities=all';
        }

        return new Request(
            $method,
            $url,
            $headers,
            $data
        );
    }

    /**
     * {@inheritDoc}
     */
    protected function parseResponseToModelMetadataList(Response $response): array
    {
        $responseData = $response->getData();

        if (!isset($responseData['data']) || !is_array($responseData['data'])) {
            throw ResponseException::fromMissingData('OpenRouter', 'data');
        }

        $models = [];
        foreach ($responseData['data'] as $modelData) {
            if (empty($modelData['id'])) {
                continue;
            }
            $models[] = $this->parseModelToMetadata($modelData);
        }

        return $this->applyConnectorFilters($models);
    }

    /**
     * Parse a single OpenRouter model payload into ModelMetadata.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @return ModelMetadata
     */
    protected function parseModelToMetadata(array $modelData): ModelMetadata
    {
        $modelId = $modelData['id'];
        $modelName = $modelData['name'] ?? $modelId;

        $capabilities = $this->determineCapabilities($modelData);
        $options = $this->determineSupportedOptions($modelData);

        return new ModelMetadata($modelId, $modelName, $capabilities, $options);
    }

    /**
     * Determine capabilities from the OpenRouter model payload.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @return array<CapabilityEnum>
     */
    protected function determineCapabilities(array $modelData): array
    {
        $capabilities = [
            CapabilityEnum::textGeneration(),
            CapabilityEnum::chatHistory(),
        ];

        $modelId = $modelData['id'] ?? '';
        $modelName = $modelData['name'] ?? $modelId;
        $searchable = strtolower($modelId . ' ' . $modelName);

        // 1. Keyword check for known image generation models to guarantee 100% robust capture
        $hasImageOutput = str_contains($searchable, 'flux')
            || str_contains($searchable, 'stable-diffusion')
            || str_contains($searchable, 'sdxl')
            || str_contains($searchable, 'dall-e')
            || str_contains($searchable, 'dalle')
            || str_contains($searchable, 'midjourney')
            || str_contains($searchable, 'playground')
            || str_contains($searchable, 'cogview');

        // 2. Native check: verify if output_modalities contains 'image'
        if (!$hasImageOutput) {
            $outputModalities = $modelData['architecture']['output_modalities'] ?? [];
            $hasImageOutput = in_array('image', $outputModalities, true);
        }

        // 3. Fallback: check if modality arrow right-side contains 'image' or modality equals 'image'
        if (!$hasImageOutput) {
            $modality = $modelData['architecture']['modality'] ?? '';
            if (str_contains($modality, '->')) {
                $parts = explode('->', $modality, 2);
                $outputPart = $parts[1] ?? '';
                if (str_contains($outputPart, 'image')) {
                    $hasImageOutput = true;
                }
            } elseif ($modality === 'image' || $modality === 'image-generation' || $modality === 'text-to-image') {
                $hasImageOutput = true;
            }
        }

        if ($hasImageOutput) {
            $capabilities[] = CapabilityEnum::imageGeneration();
        }

        return $capabilities;
    }

    /**
     * Determine supported options from the OpenRouter model payload.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @return array<SupportedOption>
     */
    protected function determineSupportedOptions(array $modelData): array
    {
        $modality = $modelData['architecture']['modality'] ?? 'text->text';

        // Parse input and output modalities from architecture string.
        $inputModalities = $this->parseInputModalities($modality);
        $outputModalities = $this->parseOutputModalities($modality);

        $inputModalityOptions = $this->buildInputModalityOptions($inputModalities);
        $outputModalityOptions = $this->buildOutputModalityOptions($outputModalities);

        return [
            new SupportedOption(OptionEnum::inputModalities(), $inputModalityOptions),
            new SupportedOption(OptionEnum::outputModalities(), $outputModalityOptions),
            new SupportedOption(OptionEnum::systemInstruction()),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::maxTokens()),
            new SupportedOption(OptionEnum::temperature()),
            new SupportedOption(OptionEnum::topP()),
            new SupportedOption(OptionEnum::presencePenalty()),
            new SupportedOption(OptionEnum::frequencyPenalty()),
            new SupportedOption(OptionEnum::stopSequences()),
            new SupportedOption(OptionEnum::customOptions()),
        ];
    }

    /**
     * Parse input modality flags from an architecture.modality string.
     *
     * The format is "{input}->{output}", e.g. "text+image->text".
     *
     * @param string $modality Architecture modality string.
     * @return array<ModalityEnum>
     */
    private function parseInputModalities(string $modality): array
    {
        $inputPart = explode('->', $modality, 2)[0];
        $modalities = [ModalityEnum::text()];

        if (str_contains($inputPart, 'image')) {
            $modalities[] = ModalityEnum::image();
        }

        return $modalities;
    }

    /**
     * Parse output modality flags from an architecture.modality string.
     *
     * @param string $modality Architecture modality string.
     * @return array<ModalityEnum>
     */
    private function parseOutputModalities(string $modality): array
    {
        $parts = explode('->', $modality, 2);
        $outputPart = $parts[1] ?? 'text';
        $modalities = [ModalityEnum::text()];

        if (str_contains($outputPart, 'image')) {
            $modalities[] = ModalityEnum::image();
        }

        return $modalities;
    }

    /**
     * Build input modality option combinations.
     *
     * @param array<ModalityEnum> $inputModalities Available input modalities.
     * @return array<array<ModalityEnum>>
     */
    private function buildInputModalityOptions(array $inputModalities): array
    {
        // Text-only is always an option.
        $options = [[ModalityEnum::text()]];

        // If image is available, offer text+image combination.
        if (in_array(ModalityEnum::image(), $inputModalities, true)) {
            $options[] = [ModalityEnum::text(), ModalityEnum::image()];
        }

        return $options;
    }

    /**
     * Build output modality option combinations.
     *
     * @param array<ModalityEnum> $outputModalities Available output modalities.
     * @return array<array<ModalityEnum>>
     */
    private function buildOutputModalityOptions(array $outputModalities): array
    {
        // Text-only is always an option.
        $options = [[ModalityEnum::text()]];

        // If image output is available, offer text+image combination.
        if (in_array(ModalityEnum::image(), $outputModalities, true)) {
            $options[] = [ModalityEnum::text(), ModalityEnum::image()];
        }

        return $options;
    }

    /**
     * Apply connector-level filtering and sorting to the models list.
     *
     * @param array<ModelMetadata> $models Parsed models.
     * @return array<ModelMetadata>
     */
    private function applyConnectorFilters(array $models): array
    {
        if ($this->connectorId) {
            $repository = new \DressPress\AiProviders\Storage\CustomProviderRepository();
            $instance = $repository->findById($this->connectorId);

            if ($instance) {
                // Handle Preferred Models (Sort to top by priority)
                $preferredList = [];
                if (!empty($instance['preferred_models'])) {
                    foreach ((array)$instance['preferred_models'] as $cap => $modelIds) {
                        if (is_array($modelIds)) {
                            foreach ($modelIds as $modelId) {
                                if (!in_array($modelId, $preferredList, true)) {
                                    $preferredList[] = $modelId;
                                }
                            }
                        }
                    }
                }

                if (empty($preferredList) && !empty($instance['preferred_model'])) {
                    $preferredList[] = $instance['preferred_model'];
                }

                if (!empty($preferredList)) {
                    usort(
                        $models,
                        static function (ModelMetadata $left, ModelMetadata $right) use ($preferredList) {
                            $indexLeft = array_search($left->getId(), $preferredList, true);
                            $indexRight = array_search($right->getId(), $preferredList, true);

                            if ($indexLeft !== false && $indexRight !== false) {
                                return $indexLeft <=> $indexRight;
                            }
                            if ($indexLeft !== false) {
                                return -1;
                            }
                            if ($indexRight !== false) {
                                return 1;
                            }
                            return 0;
                        }
                    );
                    return $models;
                }
            }
        }

        // Respect OpenRouter's native API sorting (which typically returns popular/flagship models first)
        return $models;
    }

    /**
     * {@inheritDoc}
     */
    protected function getBaseCacheKey(): string
    {
        return parent::getBaseCacheKey() . '_v3';
    }
}
