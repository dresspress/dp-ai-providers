<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers;

use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;

/**
 * A generic OpenAI-compatible model metadata directory that works with any base URL.
 *
 * @since 1.0.0
 */
class DynamicOpenAiModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory
{
    /**
     * @var string
     */
    private string $providerClass;

    /**
     * @var string|null
     */
    private ?string $connectorId;

    /**
     * Constructor.
     *
     * @param string      $providerClass The provider class that owns this directory.
     * @param string|null $connectorId   Optional connector ID for filtering.
     */
    public function __construct(string $providerClass, ?string $connectorId = null)
    {
        $this->providerClass = $providerClass;
        $this->connectorId = $connectorId;
    }

    /**
     * Create the request object.
     *
     * @param HttpMethodEnum $method  HTTP method.
     * @param string         $path    Relative API path.
     * @param array          $headers HTTP headers.
     * @param mixed          $data    Request data.
     * @return Request
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = [], $data = null): Request
    {
        $providerClass = $this->providerClass;

        return new Request(
            $method,
            $providerClass::url($path),
            $headers,
            $data
        );
    }

    /**
     * Parse a standard OpenAI-compatible `/models` response into SDK metadata objects.
     *
     * @param Response $response HTTP response.
     * @return array<ModelMetadata>
     */
    protected function parseResponseToModelMetadataList(Response $response): array
    {
        $responseData = $response->getData();

        if (!isset($responseData['data']) || !is_array($responseData['data'])) {
            throw ResponseException::fromMissingData(esc_html($this->providerClass), 'data');
        }

        $models = [];
        foreach ($responseData['data'] as $modelData) {
            if (!is_array($modelData)) {
                continue;
            }

            $modelId = $modelData['id'] ?? '';
            if (!is_string($modelId) || $modelId === '') {
                continue;
            }

            $models[] = new ModelMetadata(
                $modelId,
                $this->resolveModelName($modelData, $modelId),
                $this->resolveCapabilities($modelData, $modelId),
                $this->resolveSupportedOptions($modelData, $modelId)
            );
        }

        // Apply filtering/sorting if a connector ID is provided.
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
                } else {
                    $models = $this->sortPresetModels($models);
                }
            } else {
                $models = $this->sortPresetModels($models);
            }
        } else {
            $class = $this->providerClass;
            $sorted = false;
            if (class_exists($class)) {
                $metadata = $class::metadata();
                $slug     = $metadata->getId();
                $sanitized_slug = str_replace('-', '_', $slug);
                $preset_preferred = get_option("dp_preset_{$sanitized_slug}_preferred_models", null);
                if (is_array($preset_preferred)) {
                    $preferredList = [];
                    foreach ($preset_preferred as $cap => $modelIds) {
                        if (is_array($modelIds)) {
                            foreach ($modelIds as $modelId) {
                                if (!in_array($modelId, $preferredList, true)) {
                                    $preferredList[] = $modelId;
                                }
                            }
                        }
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
                        $sorted = true;
                    }
                }
            }
            if (!$sorted) {
                $models = $this->sortPresetModels($models);
            }
        }

        return $models;
    }

    /**
     * Sort models for preset providers with a highly tailored algorithm.
     *
     * @param array<ModelMetadata> $models Unsorted models list.
     * @return array<ModelMetadata> Sorted models list.
     */
    protected function sortPresetModels(array $models): array
    {
        usort($models, static fn (ModelMetadata $left, ModelMetadata $right): int => strcasecmp($left->getName(), $right->getName()));
        return $models;
    }

    /**
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $fallbackModelId Model ID fallback.
     * @return string
     */
    private function resolveModelName(array $modelData, string $fallbackModelId): string
    {
        $name = $modelData['name'] ?? $modelData['display_name'] ?? $fallbackModelId;

        return is_string($name) && $name !== '' ? $name : $fallbackModelId;
    }

    /**
     * Infer capabilities from the model payload and ID using conservative heuristics.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return array
     */
    private function resolveCapabilities(array $modelData, string $modelId): array
    {
        if ($this->isEmbeddingModel($modelData, $modelId)) {
            return [CapabilityEnum::embeddingGeneration()];
        }

        if ($this->isTextToSpeechModel($modelData, $modelId)) {
            return [CapabilityEnum::textToSpeechConversion()];
        }

        if ($this->isSpeechToTextModel($modelData, $modelId)) {
            return [];
        }

        if ($this->isImageGenerationModel($modelData, $modelId)) {
            return [CapabilityEnum::imageGeneration()];
        }

        return [
            CapabilityEnum::textGeneration(),
            CapabilityEnum::chatHistory(),
        ];
    }

    /**
     * Return a safe baseline of supported options for OpenAI-compatible models depending on their type.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return array<SupportedOption>
     */
    private function resolveSupportedOptions(array $modelData, string $modelId): array
    {
        if ($this->isEmbeddingModel($modelData, $modelId)) {
            return [
                new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
                new SupportedOption(OptionEnum::customOptions()),
            ];
        }

        if ($this->isTextToSpeechModel($modelData, $modelId)) {
            return [
                new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
                new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::audio()]]),
                new SupportedOption(OptionEnum::outputMimeType(), [
                    'audio/mpeg',
                    'audio/ogg',
                    'audio/wav',
                    'audio/flac',
                    'audio/aac',
                ]),
                new SupportedOption(OptionEnum::customOptions()),
            ];
        }

        if ($this->isSpeechToTextModel($modelData, $modelId)) {
            return [
                new SupportedOption(OptionEnum::customOptions()),
            ];
        }

        if ($this->isImageGenerationModel($modelData, $modelId)) {
            return [
                new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
                new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::image()]]),
                new SupportedOption(OptionEnum::candidateCount()),
                new SupportedOption(OptionEnum::customOptions()),
            ];
        }

        // Generic text generation model options
        $hasImageInput = $this->hasImageInput($modelData, $modelId);
        $hasImageOutput = $this->hasImageOutput($modelData, $modelId);

        $inputModalities = [[ModalityEnum::text()]];
        if ($hasImageInput) {
            $inputModalities[] = [ModalityEnum::text(), ModalityEnum::image()];
        }

        $outputModalities = [[ModalityEnum::text()]];
        if ($hasImageOutput) {
            $outputModalities[] = [ModalityEnum::text(), ModalityEnum::image()];
        }

        return [
            new SupportedOption(OptionEnum::inputModalities(), $inputModalities),
            new SupportedOption(OptionEnum::outputModalities(), $outputModalities),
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
     * Check if the model is an embedding model.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function isEmbeddingModel(array $modelData, string $modelId): bool
    {
        $haystack = $this->buildSearchableString($modelData, $modelId);

        return str_contains($haystack, 'embed')
            || str_contains($haystack, 'rerank')
            || str_contains($haystack, 'bge-');
    }

    /**
     * Check if the model is a text-to-speech (TTS) model.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function isTextToSpeechModel(array $modelData, string $modelId): bool
    {
        $haystack = $this->buildSearchableString($modelData, $modelId);

        // Exclude generic LLMs that might support audio modalities but are primarily chat models
        if (str_contains($haystack, 'gpt') || str_contains($haystack, 'qwen') || str_contains($haystack, 'claude')) {
            if (str_contains($modelId, 'tts-') || str_contains($modelId, '-tts')) {
                return true;
            }
            return false;
        }

        return str_contains($haystack, 'tts')
            || str_contains($haystack, 'text-to-speech')
            || str_contains($haystack, 'cosyvoice')
            || str_contains($haystack, 'emoti-voice')
            || str_contains($haystack, 'speech-synthesis')
            || str_contains($haystack, 'chattts')
            || str_contains($haystack, 'fish-speech')
            || str_contains($haystack, 'voice-synthesis')
            || str_contains($haystack, 'voice-generate');
    }

    /**
     * Check if the model is a speech-to-text (ASR) model.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function isSpeechToTextModel(array $modelData, string $modelId): bool
    {
        $haystack = $this->buildSearchableString($modelData, $modelId);

        if (str_contains($haystack, 'gpt') || str_contains($haystack, 'qwen') || str_contains($haystack, 'claude')) {
            return false;
        }

        return str_contains($haystack, 'whisper')
            || str_contains($haystack, 'speech-to-text')
            || str_contains($haystack, 'sensevoice')
            || str_contains($haystack, 'funasr')
            || str_contains($haystack, 'asr');
    }

    /**
     * Check if the model is an image generation model.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function isImageGenerationModel(array $modelData, string $modelId): bool
    {
        if ($this->hasImageOutput($modelData, $modelId)) {
            return true;
        }

        $haystack = $this->buildSearchableString($modelData, $modelId);

        return str_contains($haystack, 'flux')
            || str_contains($haystack, 'stable-diffusion')
            || str_contains($haystack, 'sdxl')
            || str_contains($haystack, 'dall-e')
            || str_contains($haystack, 'dalle')
            || str_contains($haystack, 'midjourney')
            || str_contains($haystack, 'playground-v')
            || str_contains($haystack, 'cogview')
            || str_contains($haystack, 'imagen')
            || str_contains($haystack, 'kolors')
            || str_ends_with(strtolower($modelId), '-image');
    }

    /**
     * Check if the model supports image input (vision).
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function hasImageInput(array $modelData, string $modelId): bool
    {
        $haystack = $this->buildSearchableString($modelData, $modelId);

        return str_contains($haystack, 'vision')
            || str_contains($haystack, 'image')
            || str_contains($haystack, 'multimodal');
    }

    /**
     * Check if the model supports image output (generation).
     *
     * Distinguishes image generation models from vision-only models by
     * looking for output-specific keywords in the model metadata.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return bool
     */
    private function hasImageOutput(array $modelData, string $modelId): bool
    {
        $haystack = $this->buildSearchableString($modelData, $modelId);

        // Check for explicit image-generation keywords.
        if (
            str_contains($haystack, 'image generation')
            || str_contains($haystack, 'image-generation')
            || str_contains($haystack, 'image_gen')
            || str_contains($haystack, 'text-to-image')
            || str_contains($haystack, 'image output')
        ) {
            return true;
        }

        // Check architecture.modality field for "->image" (output direction).
        $modalityField = $modelData['architecture']['modality']
            ?? $modelData['modality']
            ?? '';
        if (is_string($modalityField) && str_contains($modalityField, '->image')) {
            return true;
        }

        return false;
    }

    /**
     * Build a concatenated lowercase string of searchable model metadata fields.
     *
     * @param array<string, mixed> $modelData Raw model payload.
     * @param string               $modelId Model identifier.
     * @return string
     */
    private function buildSearchableString(array $modelData, string $modelId): string
    {
        $searchableValues = array_filter(
            [
                $modelId,
                is_string($modelData['name'] ?? null) ? $modelData['name'] : null,
                is_string($modelData['type'] ?? null) ? $modelData['type'] : null,
                is_string($modelData['modality'] ?? null) ? $modelData['modality'] : null,
            ]
        );

        return strtolower(implode(' ', $searchableValues));
    }

    /**
     * Override the base cache key to include the provider class and optional connector ID.
     * This avoids cache collisions when multiple preset/custom OpenAI-compatible providers
     * share the same generic metadata directory class.
     *
     * @return string The unique cache key base.
     */
    protected function getBaseCacheKey(): string
    {
        return 'ai_client_' . \WordPress\AiClient\AiClient::VERSION . '_' . md5(static::class . '_' . $this->providerClass . '_' . ($this->connectorId ?? ''));
    }
}
