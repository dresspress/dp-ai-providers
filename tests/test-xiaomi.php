<?php
/**
 * Test script for Xiaomi Provider.
 */

declare(strict_types=1);

// Ensure we are in WP environment.
if (!defined('ABSPATH')) {
    echo "This script must be run via WP-CLI.\n";
    exit(1);
}

echo "=== START XIAOMI PROVIDER TEST ===\n";

use DressPress\AiProviders\Core\Plugin;
use DressPress\AiProviders\Providers\XiaomiProvider;

// 1. Check classes.
if (!class_exists(XiaomiProvider::class)) {
    echo "❌ Error: XiaomiProvider class does not exist.\n";
    exit(1);
}
echo "✅ XiaomiProvider class is loaded.\n";

// 2. Check if registered.
$registry = Plugin::getRegistry();
$providerIds = $registry->getRegisteredProviderIds();

$isRegistered = false;
foreach ($providerIds as $id) {
    if ($id === 'xiaomi') {
        $isRegistered = true;
        break;
    }
}

if ($isRegistered) {
    echo "✅ XiaomiProvider (ID: 'xiaomi') is registered in AI Client Registry.\n";
} else {
    echo "❌ Error: XiaomiProvider is NOT registered. Registered provider IDs are:\n";
    print_r($providerIds);
    exit(1);
}

// 3. Check credentials bound.
$auth = $registry->getProviderRequestAuthentication(XiaomiProvider::class);
if ($auth !== null) {
    echo "✅ Authentication credentials are bound to XiaomiProvider in registry.\n";
} else {
    echo "⚠️ Warning: No credentials bound to XiaomiProvider in registry. Attempting to check option...\n";
    $key = get_option('connectors_ai_xiaomi_api_key');
    if (empty($key)) {
        echo "❌ Error: connectors_ai_xiaomi_api_key option is empty!\n";
        exit(1);
    } else {
        echo "✅ API key option exists in DB. However, it was not bound. This might mean the registry boot priority or active provider checks failed.\n";
    }
}

// 4. Test Model Discovery (Fetch Models from API).
echo "\n--- Testing Model Discovery ---\n";
try {
    $modelDirectory = XiaomiProvider::modelMetadataDirectory();
    
    // Bind HTTP Transporter and Authentication to the directory manually if needed for stand-alone call
    $registry->bindModelDependencies(new class implements \WordPress\AiClient\Providers\Models\Contracts\ModelInterface {
        public function providerMetadata(): \WordPress\AiClient\Providers\DTO\ProviderMetadata {
            return XiaomiProvider::metadata();
        }
        public function metadata(): \WordPress\AiClient\Providers\Models\DTO\ModelMetadata {
            return new \WordPress\AiClient\Providers\Models\DTO\ModelMetadata('dummy', 'dummy', [], []);
        }
        public function config(): ?\WordPress\AiClient\Providers\Models\DTO\ModelConfig {
            return null;
        }
    });
    
    // Bind transporter and auth.
    $transporter = $registry->getHttpTransporter();
    if ($modelDirectory instanceof \WordPress\AiClient\Providers\Http\Contracts\WithHttpTransporterInterface) {
        $modelDirectory->setHttpTransporter($transporter);
    }
    if ($auth !== null && $modelDirectory instanceof \WordPress\AiClient\Providers\Http\Contracts\WithRequestAuthenticationInterface) {
        $modelDirectory->setRequestAuthentication($auth);
    }

    $models = $modelDirectory->listModelMetadata();
    echo "✅ Successfully fetched models from Xiaomi. Models available:\n";
    foreach ($models as $model) {
        echo " - " . $model->getId() . " (" . $model->getName() . ")\n";
    }
} catch (\Throwable $e) {
    echo "❌ Failed to fetch models from Xiaomi. Error: " . $e->getMessage() . "\n";
    if ($e instanceof \WordPress\AiClient\Providers\Http\Exception\ResponseException) {
        echo "Response Data: " . print_r($e->getResponse()->getData(), true) . "\n";
    }
}

// 5. Test Text Generation.
echo "\n--- Testing Text Generation ---\n";
$targetModelId = 'mimo-v2-flash';
echo "Using model: {$targetModelId}\n";

try {
    // Attempt to resolve model from registry to bind all dependencies properly.
    $model = $registry->getProviderModel(XiaomiProvider::class, $targetModelId);
    
    echo "Sending prompt: 'Explain gravity in one short sentence.'\n";
    $response = $model->generateText("Explain gravity in one short sentence.");
    
    echo "✅ Success! Response:\n";
    echo "----------------------------------------\n";
    echo $response->getText() . "\n";
    echo "----------------------------------------\n";
} catch (\Throwable $e) {
    echo "❌ Failed to generate text. Error: " . $e->getMessage() . "\n";
}

echo "=== END XIAOMI PROVIDER TEST ===\n";
