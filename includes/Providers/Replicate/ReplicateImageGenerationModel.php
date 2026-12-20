<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers\Replicate;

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
 * Replicate image generation model.
 *
 * @since 1.0.0
 */
class ReplicateImageGenerationModel extends AbstractApiBasedModel implements ImageGenerationModelInterface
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
            $apiKey = get_option('connectors_ai_replicate_api_key', '');
        }

        if (empty($apiKey)) {
            throw new \RuntimeException('Replicate API key is not configured.');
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

        $version = '';
        if (str_contains($modelId, ':')) {
            list($modelName, $version) = explode(':', $modelId, 2);
            $modelId = $modelName;
        } elseif (preg_match('/^[a-fA-F0-9]{64}$/', $modelId) === 1) {
            $version = $modelId;
        }

        // 2. Build input parameters depending on the specific model requested
        $input = [
            'prompt' => implode("\n", $textPrompts),
        ];

        $customOptions = $this->getConfig()->getCustomOptions();

        // General image-to-image / controlnet models fallback:
        if (count($images) >= 1 && !isset($customOptions['image'])) {
            $input['image'] = $images[0];
        }
        if (count($images) >= 2 && !isset($customOptions['mask'])) {
            $input['mask'] = $images[1];
        }

        $url = ReplicateProvider::url('predictions');
        $params = [
            'input' => array_merge($input, $customOptions),
        ];

        if (!empty($version)) {
            $params['version'] = $version;
        } else {
            $url = ReplicateProvider::url("models/{$modelId}/predictions");
        }

        // 3. Initiate the prediction request
        $request = new Request(
            HttpMethodEnum::POST(),
            $url,
            [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey,
                'Prefer'        => 'wait', // Sync mode holds connection open up to 60s
            ],
            $params,
            $this->getRequestOptions()
        );

        $response = $httpTransporter->send($request);
        if (!$response->isSuccessful()) {
            throw new \RuntimeException('Failed to create Replicate prediction: ' . esc_html((string) $response->getBody()));
        }

        $responseData = $response->getData();
        $predictionId = $responseData['id'] ?? '';
        $status       = $responseData['status'] ?? 'starting';
        $output       = $responseData['output'] ?? null;

        // 4. Fallback Polling if prediction did not complete within the initial sync request window
        $maxPollAttempts = 20; // Up to 60s extra wait time
        $pollCount = 0;

        while (in_array($status, ['starting', 'processing'], true) && $pollCount < $maxPollAttempts) {
            sleep(3);
            $pollCount++;

            $pollRequest = new Request(
                HttpMethodEnum::GET(),
                ReplicateProvider::url("predictions/{$predictionId}"),
                [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $apiKey,
                ],
                null,
                $this->getRequestOptions()
            );

            $pollResponse = $httpTransporter->send($pollRequest);
            if ($pollResponse->isSuccessful()) {
                $responseData = $pollResponse->getData();
                $status       = $responseData['status'] ?? 'starting';
                $output       = $responseData['output'] ?? null;
            }
        }

        if ($status !== 'succeeded') {
            $errorDetail = $responseData['error'] ?? 'Prediction did not complete successfully (status: ' . $status . ')';
            throw new \RuntimeException('Replicate prediction failed: ' . esc_html(is_string($errorDetail) ? $errorDetail : (string) wp_json_encode($errorDetail)));
        }

        // 5. Parse response output URLs into Candidates
        $candidates = [];
        if (is_array($output)) {
            foreach ($output as $index => $url) {
                if (is_string($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                    $imageFile = new File($url, 'image/png');
                    $candidates[] = new Candidate(
                        new Message(MessageRoleEnum::model(), [new MessagePart($imageFile)]),
                        FinishReasonEnum::stop()
                    );
                }
            }
        } elseif (is_string($output) && filter_var($output, FILTER_VALIDATE_URL)) {
            $imageFile = new File($output, 'image/png');
            $candidates[] = new Candidate(
                new Message(MessageRoleEnum::model(), [new MessagePart($imageFile)]),
                FinishReasonEnum::stop()
            );
        }

        if (empty($candidates)) {
            throw new \RuntimeException('Replicate prediction completed but returned no valid output images.');
        }

        return new GenerativeAiResult(
            $predictionId,
            $candidates,
            new TokenUsage(0, 0, 0),
            $this->providerMetadata(),
            $this->metadata(),
            $responseData
        );
    }
}
