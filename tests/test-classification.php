<?php
/**
 * Test script to verify model classification logic in DynamicOpenAiModelMetadataDirectory.
 */

// Ensure we are inside WP environment
if (!defined('ABSPATH')) {
    echo "This script must be run via WP-CLI.\n";
    exit(1);
}

use DressPress\AiProviders\Providers\DynamicOpenAiModelMetadataDirectory;

// We can use reflection to test the private classification methods of DynamicOpenAiModelMetadataDirectory.
$directory = new DynamicOpenAiModelMetadataDirectory('DressPress\\AiProviders\\Providers\\XiaomiProvider');

$reflection = new \ReflectionClass($directory);

$resolveCapabilities = $reflection->getMethod('resolveCapabilities');
$resolveCapabilities->setAccessible(true);

$resolveSupportedOptions = $reflection->getMethod('resolveSupportedOptions');
$resolveSupportedOptions->setAccessible(true);

// Define standard mock model IDs and payloads from various provider APIs to test
$testModels = [
    // Xiaomi Models
    ['id' => 'mimo-v2-flash', 'name' => 'MiMo v2 Flash'],
    ['id' => 'mimo-v2-pro', 'name' => 'MiMo v2 Pro'],
    ['id' => 'cosyvoice-300s', 'name' => 'CosyVoice 300S (TTS)'],
    ['id' => 'cosyvoice-2.5', 'name' => 'CosyVoice 2.5'],
    ['id' => 'emoti-voice', 'name' => 'Emoti Voice TTS'],
    
    // SiliconFlow Models
    ['id' => 'Qwen/Qwen2.5-7B-Instruct', 'name' => 'Qwen 2.5 7B Instruct'],
    ['id' => 'deepseek-ai/DeepSeek-V3', 'name' => 'DeepSeek V3'],
    ['id' => 'black-forest-labs/FLUX.1-schnell', 'name' => 'Flux.1 Schnell', 'modality' => 'text->image'],
    ['id' => 'stabilityai/stable-diffusion-xl-base-1.0', 'name' => 'Stable Diffusion XL'],
    ['id' => 'BAAI/bge-large-zh-v1.5', 'name' => 'BGE Large ZH v1.5'],
    ['id' => 'bge-m3', 'name' => 'BGE M3 (Embedding)'],
    ['id' => 'text-embedding-3-small', 'name' => 'Text Embedding 3 Small'],
    
    // Groq Models
    ['id' => 'llama-3.3-70b-versatile', 'name' => 'Llama 3.3 70B Versatile'],
    ['id' => 'whisper-large-v3', 'name' => 'Whisper Large v3 (ASR)'],
    ['id' => 'distil-whisper-large-v3-en', 'name' => 'Distil Whisper Large v3'],
    
    // Multimodal LLM check
    ['id' => 'qwen-audio-turbo', 'name' => 'Qwen Audio Turbo'], // Primarily chat but has audio input capability
];

echo "=== START MODEL CLASSIFICATION TEST ===\n\n";

$passed = 0;
$failed = 0;

foreach ($testModels as $m) {
    $modelId = $m['id'];
    $name = $m['name'];
    $modelData = $m;
    
    $capabilities = $resolveCapabilities->invoke($directory, $modelData, $modelId);
    $options = $resolveSupportedOptions->invoke($directory, $modelData, $modelId);
    
    $capValues = array_map(fn($c) => $c->value, $capabilities);
    $capList = implode(', ', $capValues);
    
    // Check if classification matches our expected heuristics
    $isTts = str_contains(strtolower($modelId), 'cosyvoice') || str_contains(strtolower($modelId), 'emoti-voice') || str_contains(strtolower($modelId), 'tts');
    $isEmbedding = str_contains(strtolower($modelId), 'bge') || str_contains(strtolower($modelId), 'embedding') || str_contains(strtolower($modelId), 'embed') || str_contains(strtolower($modelId), 'rerank');
    $isAsr = str_contains(strtolower($modelId), 'whisper');
    $isImage = str_contains(strtolower($modelId), 'flux') || str_contains(strtolower($modelId), 'stable-diffusion');
    
    $expectedCap = '';
    if ($isTts) {
        $expectedCap = 'text_to_speech_conversion';
    } elseif ($isEmbedding) {
        $expectedCap = 'embedding_generation';
    } elseif ($isAsr) {
        $expectedCap = ''; // empty
    } elseif ($isImage) {
        $expectedCap = 'image_generation';
    } else {
        $expectedCap = 'text_generation';
    }
    
    $ok = false;
    if ($expectedCap === '') {
        $ok = empty($capabilities);
    } else {
        $ok = in_array($expectedCap, $capValues, true);
    }
    
    // Assert: non-text models MUST NOT have text_generation capability
    if ($isTts || $isEmbedding || $isAsr || $isImage) {
        if (in_array('text_generation', $capValues, true)) {
            $ok = false;
        }
    }
    
    if ($ok) {
        echo "✅ [PASS] Model: $modelId ($name)\n";
        echo "   -> Capabilities: [$capList]\n";
        $passed++;
    } else {
        echo "❌ [FAIL] Model: $modelId ($name)\n";
        echo "   -> Capabilities: [$capList] (Expected capability including '$expectedCap' and NO 'text_generation')\n";
        $failed++;
    }
    
    echo "   -> Supported Options Count: " . count($options) . "\n\n";
}

echo "=== TEST RESULT SUMMARY ===\n";
echo "Total: " . ($passed + $failed) . " models tested.\n";
echo "Passed: $passed, Failed: $failed\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
