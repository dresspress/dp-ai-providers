<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\OpenRouter;

use DressPress\AiProviders\Models\DynamicOpenAiImageGenerationModel;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;

use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;

/**
 * OpenRouter image generation model using the chat completions endpoint.
 *
 * Supports generating images through OpenRouter's unified OpenAI-compatible API.
 *
 * @since 1.0.0
 */
class OpenRouterImageGenerationModel extends DynamicOpenAiImageGenerationModel
{
    /**
     * {@inheritDoc}
     */
    public function generateImageResult(array $prompt): GenerativeAiResult
    {
        $httpTransporter = $this->getHttpTransporter();
        
        $messages = [];
        foreach ($prompt as $msg) {
            $role = $msg->getRole()->__toString();
            $content = [];
            foreach ($msg->getParts() as $part) {
                $text = $part->getText();
                if ($text !== null) {
                    $content[] = [
                        'type' => 'text',
                        'text' => $text,
                    ];
                }
                $file = $part->getFile();
                if ($file !== null) {
                    $url = $file->getUrl() ?: $file->getDataUri();
                    if ($url) {
                        $content[] = [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => $url,
                            ],
                        ];
                    }
                }
            }
            $messages[] = [
                'role' => $role,
                'content' => $content,
            ];
        }

        $params = [
            'model'      => $this->metadata()->getId(),
            'messages'   => $messages,
            'modalities' => ['image'],
        ];

        $request = $this->createRequest(
            HttpMethodEnum::POST(),
            'chat/completions',
            ['Content-Type' => 'application/json'],
            $params
        );

        $request = $this->getRequestAuthentication()->authenticateRequest($request);
        $response = $httpTransporter->send($request);
        $this->throwIfNotSuccessful($response);

        $responseData = $response->getData();
        
        $images = [];
        if (isset($responseData['choices'][0]['message']['images']) && is_array($responseData['choices'][0]['message']['images'])) {
            $images = $responseData['choices'][0]['message']['images'];
        }

        if (empty($images)) {
            throw new \RuntimeException('OpenRouter generation succeeded but returned no valid output images in choice[0].message.images.');
        }

        $adaptedChoices = [];
        foreach ($images as $img) {
            $imgUrl = is_array($img) ? ($img['image_url']['url'] ?? ($img['url'] ?? '')) : $img;
            if (!is_string($imgUrl) || $imgUrl === '') {
                continue;
            }
            if (str_starts_with($imgUrl, 'data:')) {
                $base64 = preg_replace('/^data:image\/[^;]+;base64,/', '', $imgUrl);
                $adaptedChoices[] = ['b64_json' => is_string($base64) ? $base64 : $imgUrl];
            } else {
                $adaptedChoices[] = ['url' => $imgUrl];
            }
        }

        if (empty($adaptedChoices)) {
            throw new \RuntimeException('OpenRouter generation succeeded but returned no valid image URLs or data URIs.');
        }

        $responseData['data'] = $adaptedChoices;
        $encodedBody = wp_json_encode($responseData);

        $adaptedResponse = new \WordPress\AiClient\Providers\Http\DTO\Response(
            $response->getStatusCode(),
            $response->getHeaders(),
            is_string($encodedBody) ? $encodedBody : null
        );

        return $this->parseResponseToGenerativeAiResult($adaptedResponse, 'image/png');
    }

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
