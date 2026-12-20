<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Models;

use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleImageGenerationModel;

/**
 * A generic OpenAI-compatible image generation model that works with any base URL.
 *
 * @since 1.0.0
 */
class DynamicOpenAiImageGenerationModel extends AbstractOpenAiCompatibleImageGenerationModel
{
    /**
     * @var string
     */
    private string $providerClass;

    /**
     * Constructor.
     *
     * @param ModelMetadata    $modelMetadata    Model metadata.
     * @param ProviderMetadata $providerMetadata Provider metadata.
     * @param string           $providerClass    The provider class name.
     */
    public function __construct(
        ModelMetadata $modelMetadata,
        ProviderMetadata $providerMetadata,
        string $providerClass
    ) {
        parent::__construct($modelMetadata, $providerMetadata);
        $this->providerClass = $providerClass;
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
            $data,
            $this->getRequestOptions()
        );
    }
}
