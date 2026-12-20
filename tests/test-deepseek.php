<?php
/**
 * Test script for DeepSeek Provider.
 */

declare(strict_types=1);

// Ensure we are in WP environment.
if (!defined('ABSPATH')) {
    echo "This script must be run via WP-CLI.\n";
    exit(1);
}

echo "=== START DEEPSEEK PROVIDER TEST ===\n";

use DressPress\AiProviders\Core\Plugin;
use DressPress\AiProviders\Providers\DeepSeekProvider;

// 1. Check classes.
if (!class_exists(DeepSeekProvider::class)) {
    echo "❌ Error: DeepSeekProvider class does not exist.\n";
    exit(1);
}
echo "✅ DeepSeekProvider class is loaded.\n";

// 2. Check if registered.
$registry = Plugin::getRegistry();
$providerIds = $registry->getRegisteredProviderIds();

$isRegistered = false;
foreach ($providerIds as $id) {
    if ($id === 'deepseek') {
        $isRegistered = true;
        break;
    }
}

if ($isRegistered) {
    echo "✅ DeepSeekProvider (ID: 'deepseek') is registered in AI Client Registry.\n";
} else {
    echo "❌ Error: DeepSeekProvider is NOT registered. Registered provider IDs are:\n";
    print_r($providerIds);
    exit(1);
}

// 3. Check credentials bound.
$auth = $registry->getProviderRequestAuthentication(DeepSeekProvider::class);
if ($auth !== null) {
    echo "✅ Authentication credentials are bound to DeepSeekProvider in registry.\n";
} else {
    echo "⚠️ Warning: No credentials bound to DeepSeekProvider in registry. Attempting to check option...\n";
    $key = get_option('connectors_ai_deepseek_api_key');
    if (empty($key)) {
        echo "❌ Error: connectors_ai_deepseek_api_key option is empty!\n";
        exit(1);
    } else {
        echo "✅ API key option exists in DB. However, it was not bound. This might mean the registry boot priority or active provider checks failed.\n";
    }
}

// 4. Test Model Discovery (Fetch Models from API).
echo "\n--- Testing Model Discovery ---\n";
try {
    $modelDirectory = DeepSeekProvider::modelMetadataDirectory();
    
    // Bind HTTP Transporter and Authentication to the directory manually if needed for stand-alone call
    $registry->bindModelDependencies(new class implements \WordPress\AiClient\Providers\Models\Contracts\ModelInterface {
        public function providerMetadata(): \WordPress\AiClient\Providers\DTO\ProviderMetadata {
            return DeepSeekProvider::metadata();
        }
        public function metadata(): \WordPress\AiClient\Providers\Models\DTO\ModelMetadata {
            return new \WordPress\AiClient\Providers\Models\DTO\ModelMetadata('dummy', 'dummy', [], []);
        }
        public function config(): ?\WordPress\AiClient\Providers\Models\DTO\ModelConfig {
            return null;
        }
    });
    
    // Let's bind the transporter and authentication to directory manually.
    // ProviderRegistry does this during findProviderModelsMetadataForSupport, but we want to test modelDirectory directly
    $transporter = $registry->getHttpTransporter();
    if ($modelDirectory instanceof \WordPress\AiClient\Providers\Http\Contracts\WithHttpTransporterInterface) {
        $modelDirectory->setHttpTransporter($transporter);
    }
    if ($auth !== null && $modelDirectory instanceof \WordPress\AiClient\Providers\Http\Contracts\WithRequestAuthenticationInterface) {
        $modelDirectory->setRequestAuthentication($auth);
    }

    $models = $modelDirectory->listModelMetadata();
    echo "✅ Successfully fetched models from DeepSeek. Models available:\n";
    foreach ($models as $model) {
        echo " - " . $model->getId() . " (" . $model->getName() . ")\n";
    }
} catch (\Throwable $e) {
    echo "❌ Failed to fetch models from DeepSeek. Error: " . $e->getMessage() . "\n";
    if ($e instanceof \WordPress\AiClient\Providers\Http\Exception\ResponseException) {
        echo "Response Data: " . print_r($e->getResponse()->getData(), true) . "\n";
    }
    // We don't exit here, we will still try to run text generation using hardcoded fallback.
}

// 5. Test Text Generation.
echo "\n--- Testing Text Generation ---\n";
$targetModelId = 'deepseek-chat';
echo "Using model: {$targetModelId}\n";

try {
    // Attempt to resolve model from registry to bind all dependencies properly.
    $model = $registry->getProviderModel(DeepSeekProvider::class, $targetModelId);
    
    echo "Sending prompt: 'Hello, who are you? Reply in 5 words.'\n";
    $response = $model->generateText("Hello, who are you? Reply in 5 words.");
    
    echo "✅ Success! Response:\n";
    echo "----------------------------------------\n";
    echo $response->getText() . "\n";
    echo "----------------------------------------\n";
} catch (\Throwable $e) {
    echo "❌ Failed to generate text. Error: " . $e->getMessage() . "\n";
}

echo "=== END DEEPSEEK PROVIDER TEST ===\n";
