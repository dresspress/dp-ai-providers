<?php
/**
 * Uninstall handler for AI Providers.
 *
 * @package DressPress\AiProviders
 */

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 1. Delete custom provider API keys and config list.
$custom_providers = get_option('dp_ai_custom_providers', []);
if (is_string($custom_providers)) {
    $decoded = json_decode($custom_providers, true);
    $custom_providers = is_array($decoded) ? $decoded : [];
}

if (is_array($custom_providers)) {
    foreach ($custom_providers as $instance) {
        if (!is_array($instance)) {
            continue;
        }
        $slug = sanitize_title((string) ($instance['slug'] ?? ''));
        if ($slug !== '') {
            delete_option('connectors_ai_dp_custom_' . str_replace('-', '_', $slug) . '_api_key');
        }
    }
}

delete_option('dp_ai_custom_providers');

// 2. Delete preset provider activation flags, API keys, and preferred model options.
$preset_slugs = [
    'xiaomi',
    'deepseek',
    'xai',
    'openrouter',
    'mistral',
    'ollama',
    'groq',
    'together',
    'alibaba-cloud',
    'moonshot',
    'siliconflow',
    'replicate',
    'fal',
];

foreach ($preset_slugs as $slug) {
    $underscored = str_replace('-', '_', $slug);
    delete_option("dp_ai_provider_{$slug}_is_active");
    delete_option("connectors_ai_{$underscored}_api_key");
    delete_option("dp_preset_{$underscored}_preferred_models");
    delete_option("dp_preset_{$underscored}_preferred_model");
    delete_option("dp_preset_{$slug}_preferred_model");
}

delete_transient('dp_ollama_is_online');
