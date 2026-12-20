<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Fal;

use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiBasedModel;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Models\ImageGeneration\Contracts\ImageGenerationModelInterface;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\Enums\MessageRoleEnum;
use WordPress\AiClient\Files\DTO\File;
use WordPress\AiClient\Results\DTO\Candidate;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Results\DTO\TokenUsage;
use WordPress\AiClient\Results\Enums\FinishReasonEnum;

/**
 * Fal.ai image generation model.
 *
 * @since 1.0.0
 */
class FalImageGenerationModel extends AbstractApiBasedModel implements ImageGenerationModelInterface
{
    /**
     * {@inheritDoc}
     */
    public function generateImageResult(array $prompt): GenerativeAiResult
    {
        $httpTransporter = $this->getHttpTransporter();
        $auth = $this->getRequestAuthentication();

        $apiKey = '';
        if ($auth instanceof ApiKeyRequestAuthentication) {
            $apiKey = $auth->getApiKey();
        }
        if (empty($apiKey)) {
            $apiKey = get_option('connectors_ai_fal_api_key', '');
        }

        if (empty($apiKey)) {
            throw new \RuntimeException('Fal.ai API key is not configured.');
        }

        // 1. Parse prompt messages to extract text instructions and input images
        $textPrompts = [];
        $images = [];

        foreach ($prompt as $message) {
            if (!$message->getRole()->isUser()) {
                continue;
            }
            foreach ($message->getParts() as $part) {
                if ($part->getType()->isText()) {
                    $textPrompts[] = $part->getText();
                } elseif ($part->getType()->isFile()) {
                    $file = $part->getFile();
                    if ($file && $file->isImage()) {
                        if ($file->isRemote()) {
                            $images[] = $file->getUrl();
                        } else {
                            $images[] = $file->getDataUri();
                        }
                    }
                }
            }
        }

        $modelId = $this->metadata()->getId();

        // 2. Build input parameters depending on the specific model requested
        $input = [
            'prompt' => implode("\n", $textPrompts),
        ];

        $customOptions = $this->getConfig()->getCustomOptions();

        // General image-to-image model fallback: if images are provided in the prompt message parts,
        // map the first one to standard keys if they aren't already set in customOptions.
        if (count($images) >= 1) {
            if (!isset($customOptions['image_url'])) {
                $input['image_url'] = $images[0];
            }
            if (!isset($customOptions['image'])) {
                $input['image'] = $images[0];
            }
        }

        $params = array_merge($input, $customOptions);

        // 3. Initiate the sync prediction request
        $request = new Request(
            HttpMethodEnum::POST(),
            "https://fal.run/{$modelId}",
            [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Key ' . $apiKey,
            ],
            $params,
            $this->getRequestOptions()
        );

        $response = $httpTransporter->send($request);
        if (!$response->isSuccessful()) {
            throw new \RuntimeException('Failed to run Fal.ai generation: ' . esc_html((string) $response->getBody()));
        }

        $responseData = $response->getData();
        $imagesData   = $responseData['images'] ?? null;
        $candidates   = [];

        // 4. Parse response output URLs into Candidates
        if (is_array($imagesData)) {
            foreach ($imagesData as $index => $img) {
                $url = $img['url'] ?? '';
                if (!empty($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                    $imageFile = new File($url, 'image/png');
                    $candidates[] = new Candidate(
                        new Message(MessageRoleEnum::model(), [new MessagePart($imageFile)]),
                        FinishReasonEnum::stop()
                    );
                }
            }
        }

        if (empty($candidates)) {
            throw new \RuntimeException('Fal.ai generation succeeded but returned no valid output images.');
        }

        return new GenerativeAiResult(
            $responseData['request_id'] ?? uniqid('fal-', true),
            $candidates,
            new TokenUsage(0, 0, 0),
            $this->providerMetadata(),
            $this->metadata(),
            $responseData
        );
    }
}
