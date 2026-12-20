<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\OpenRouter;

use DressPress\AiProviders\Models\DynamicOpenAiTextGenerationModel;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;

/**
 * OpenRouter text generation model using the chat completions endpoint.
 *
 * Supports both text-only and multimodal (text+image) models through
 * OpenRouter's unified OpenAI-compatible API.
 *
 * @since 1.0.0
 */
class OpenRouterTextGenerationModel extends DynamicOpenAiTextGenerationModel
{
    /**
     * Create the request object using the OpenRouter API base URL.
     *
     * @param HttpMethodEnum              $method  HTTP method.
     * @param string                      $path    Relative API path.
     * @param array<string, string|list<string>> $headers HTTP headers.
     * @param string|array<string, mixed>|null    $data    Request data.
     * @return Request
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = [], $data = null): Request
    {
        return new Request(
            $method,
            'https://openrouter.ai/api/v1/' . ltrim($path, '/'),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }
}
