<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Core;

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\ProviderRegistry;
use DressPress\AiProviders\REST\ProvidersController;

/**
 * Main Plugin class.
 *
 * @since 1.0.0
 */
final class Plugin
{
    /**
     * @var Plugin|null
     */
    private static ?Plugin $instance = null;

    /**
     * Get the singleton instance.
     *
     * @return Plugin
     */
    public static function getInstance(): Plugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the AI Client Registry.
     *
     * @return ProviderRegistry
     */
    public static function getRegistry(): ProviderRegistry
    {
        return AiClient::defaultRegistry();
    }

    /**
     * Initialize the plugin.
     */
    public function init(): void
    {
        // Use priority 5 to run as early as possible, matching other provider plugins.
        add_action('init', [$this, 'registerProviders'], 5);

        // Register settings to REST API
        add_action('init', [$this, 'registerSettings']);

        // Ensure dp_ai_custom_providers option is always read and returned as a pure native array for REST compliance.
        add_filter('option_dp_ai_custom_providers', [$this, 'filterCustomProvidersOption']);

        // Register the "Add Custom" portal in the official Connectors UI.
        add_action('wp_connectors_init', [$this, 'registerCustomConnectorPortal'], 200);

        // Enqueue UI extension on the official Connectors page.
        add_action('admin_enqueue_scripts', [$this, 'enqueueUiExtension']);

        // Listen to custom provider options change to handle API key migration and cleanup.
        add_action('update_option_dp_ai_custom_providers', [$this, 'syncCustomProviderApiKeys'], 10, 2);

        // Dynamically bind preset providers metadata to our script module.
        add_filter('script_module_data_@dresspress/more-connectors', [$this, 'addPresetProvidersModuleData']);

        (new ProvidersController())->init();
    }

    /**
     * Register a placeholder connector that acts as a portal for adding custom endpoints.
     *
     * @param mixed $registry The WP_Connector_Registry instance.
     */
    public function registerCustomConnectorPortal($registry): void
    {
        if (!method_exists($registry, 'register')) {
            return;
        }

        $registry->register('dp-ai-add-provider', [
            'name'           => __('More AI Providers', 'dp-ai-providers'),
            'description'    => __('Connect to more or add custom AI providers.', 'dp-ai-providers'),
            'type'           => 'ai_provider',
            'logo_url'       => plugin_dir_url(DP_AI_PROVIDERS_FILE) . 'assets/logos/more.svg',
            'authentication' => [
                'method' => 'none', // Handled by our custom renderer
            ],
        ]);
    }


    /**
     * Enqueue the UI extension script module.
     */
    public function enqueueUiExtension(string $hook): void
    {
        $current_screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $is_connectors_page = (
            $hook === 'options-connectors.php' ||
            $hook === 'settings_page_options-connectors' ||
            $hook === 'settings_page_options-connectors-wp-admin' ||
            ($current_screen && $current_screen->id === 'options-connectors')
        );

        if (!$is_connectors_page) {
            return;
        }

        if (function_exists('wp_enqueue_script_module')) {
            wp_enqueue_script_module(
                '@dresspress/more-connectors',
                '',
                array( 'wp-ai-client' )
            );
        }
    }

    /**
     * Add preset providers metadata to `@dresspress/more-connectors` script module data.
     *
     * @param array $data Existing module data.
     * @return array
     */
    public function addPresetProvidersModuleData(array $data): array
    {
        $data['presets'] = array_map(
            static function (array $preset, string $slug): array {
                $class = $preset['class'];
                $base_url = method_exists($class, 'getBaseUrl') ? $class::getBaseUrl() : '';
                $capabilities = method_exists($class, 'getCapabilities') ? $class::getCapabilities() : ['text_generation'];
                return [
                    'slug'         => $slug,
                    'name'         => $preset['name'],
                    'logo'         => $preset['logo'],
                    'description'  => $preset['description'],
                    'api_key_url'  => $preset['url'],
                    'is_active'    => (bool) get_option("dp_ai_provider_{$slug}_is_active", false),
                    'base_url'     => $base_url,
                    'capabilities' => $capabilities,
                ];
            },
            self::getPresetProviders(),
            array_keys(self::getPresetProviders())
        );

        $custom_repo = new \DressPress\AiProviders\Storage\CustomProviderRepository();
        $customs = [];
        foreach ($custom_repo->findAll() as $instance) {
            $customs[] = [
                'slug' => $instance['slug'],
                'name' => $instance['name'],
            ];
        }
        $data['customs'] = $customs;

        return $data;
    }

    /**
     * Register all providers (Preset and Custom).
     */
    public function registerProviders(): void
    {
        if (!class_exists(AiClient::class)) {
            return;
        }

        $registry = self::getRegistry();

        // 1. Register Preset Providers.
        foreach (self::getPresetProviders() as $slug => $data) {
            $class = $data['class'];
            $is_active = (bool) get_option("dp_ai_provider_{$slug}_is_active", false);
            if ($is_active && class_exists($class)) {
                $registry->registerProvider($class);
            }
        }


        // 2. Register Custom Instances from Database.
        $repository = new \DressPress\AiProviders\Storage\CustomProviderRepository();
        foreach ($repository->findAll() as $instance) {
            $class = \DressPress\AiProviders\Providers\ProviderFactory::make($instance);
            if ($class && class_exists($class)) {
                $registry->registerProvider($class);
            }
        }
    }

    /**
     * Synchronize API key options when custom providers list is updated.
     *
     * @param mixed $old_value Previous value of option.
     * @param mixed $new_value New value of option.
     */
    public function syncCustomProviderApiKeys($old_value, $new_value): void
    {
        if (is_string($old_value)) {
            $old_value = json_decode($old_value, true);
        }
        if (is_string($new_value)) {
            $new_value = json_decode($new_value, true);
        }
        $old_instances = is_array($old_value) ? $old_value : [];
        $new_instances = is_array($new_value) ? $new_value : [];

        $old_by_id = [];
        foreach ($old_instances as $instance) {
            if (isset($instance['id'])) {
                $old_by_id[$instance['id']] = $instance;
            }
        }

        $new_by_id = [];
        foreach ($new_instances as $instance) {
            if (isset($instance['id'])) {
                $new_by_id[$instance['id']] = $instance;
            }
        }

        // 1. Identify and handle deleted providers.
        foreach ($old_by_id as $id => $old_instance) {
            if (!isset($new_by_id[$id])) {
                $slug = sanitize_title($old_instance['slug'] ?? '');
                if ($slug !== '') {
                    delete_option('connectors_ai_dp_custom_' . str_replace('-', '_', $slug) . '_api_key');
                }
            }
        }

        // 2. Identify and handle slug updates (migrations).
        foreach ($new_by_id as $id => $new_instance) {
            if (isset($old_by_id[$id])) {
                $old_instance = $old_by_id[$id];
                $old_slug     = sanitize_title($old_instance['slug'] ?? '');
                $new_slug     = sanitize_title($new_instance['slug'] ?? '');

                if ($old_slug !== '' && $new_slug !== '' && $old_slug !== $new_slug) {
                    $old_option = 'connectors_ai_dp_custom_' . str_replace('-', '_', $old_slug) . '_api_key';
                    $new_option = 'connectors_ai_dp_custom_' . str_replace('-', '_', $new_slug) . '_api_key';

                    $api_key = get_option($old_option, null);
                    if ($api_key !== null && $api_key !== '') {
                        if (get_option($new_option, null) === null || get_option($new_option, '') === '') {
                            update_option($new_option, $api_key);
                        }
                        delete_option($old_option);
                    }
                }
            }
        }
    }

    /**
     * Register option settings to REST API.
     */
    public function registerSettings(): void
    {
        /* Dynamically register incoming custom provider API keys during authorized REST requests so Settings API accepts them. */
        if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('manage_options')) {
            $input = file_get_contents('php://input');
            if (!empty($input)) {
                $data = json_decode($input, true);
                if (is_array($data)) {
                    foreach ($data as $key => $val) {
                        if (is_string($key) && preg_match('/^connectors_ai_dp_custom_[a-z0-9_]+_api_key$/', $key) === 1) {
                            register_setting(
                                'dp_ai_providers_options',
                                $key,
                                [
                                    'type'              => 'string',
                                    'description'       => 'Dynamic REST custom provider API key',
                                    'sanitize_callback' => 'sanitize_text_field',
                                    'show_in_rest'      => true,
                                    'default'           => '',
                                ]
                            );
                        }
                    }
                }
            }
        }

        register_setting(
            'dp_ai_providers_options',
            'dp_ai_custom_providers',
            [
                'type'         => 'array',
                'description'  => 'Custom AI provider configurations',
                'show_in_rest' => [
                    'schema' => [
                        'type'  => 'array',
                        'items' => [
                            'type'       => 'object',
                            'properties' => [
                                'id'               => [ 'type' => 'string' ],
                                'name'             => [ 'type' => 'string' ],
                                'slug'             => [ 'type' => 'string' ],
                                'base_url'         => [ 'type' => 'string' ],
                                'api_key_url'      => [ 'type' => 'string' ],
                                'logo_url'         => [ 'type' => 'string' ],
                                'active'           => [ 'type' => 'boolean' ],
                                'is_custom'        => [ 'type' => 'boolean' ],
                                'preferred_model'  => [ 'type' => 'string' ],
                                'preferred_models' => [
                                    'type'       => 'object',
                                    'properties' => [
                                        'text_generation'  => [
                                            'type'  => 'array',
                                            'items' => [ 'type' => 'string' ]
                                        ],
                                        'image_generation' => [
                                            'type'  => 'array',
                                            'items' => [ 'type' => 'string' ]
                                        ]
                                    ],
                                    'additionalProperties' => true,
                                ]
                            ],
                            'additionalProperties' => true,
                        ],
                    ],
                ],
                'default'      => [],
            ]
        );

        foreach (array_keys(self::getPresetProviders()) as $slug) {
            $sanitized_slug = str_replace('-', '_', $slug);
            
            register_setting(
                'dp_ai_providers_options',
                "dp_ai_provider_{$slug}_is_active",
                [
                    'type'         => 'boolean',
                    'description'  => sprintf('%s Activation State', ucfirst($slug)),
                    'show_in_rest' => true,
                    'default'      => false,
                ]
            );

            $args = [
                'type'              => 'string',
                'description'       => sprintf('%s API Key', ucfirst($slug)),
                'sanitize_callback' => 'sanitize_text_field',
                'show_in_rest'      => true,
                'default'           => '',
            ];
            if ($slug === 'ollama') {
                $args['sanitize_callback'] = static function($value): string {
                    $sanitized = sanitize_text_field((string) $value);
                    return $sanitized === '' ? 'local' : $sanitized;
                };
            }
            register_setting(
                'dp_ai_providers_options',
                "connectors_ai_{$sanitized_slug}_api_key",
                $args
            );

            register_setting(
                'dp_ai_providers_options',
                "dp_preset_{$sanitized_slug}_preferred_models",
                [
                    'type'         => 'object',
                    'description'  => sprintf('%s Preferred Models', ucfirst($slug)),
                    'show_in_rest' => [
                        'schema' => [
                            'type'       => 'object',
                            'properties' => [
                                'text_generation'  => [
                                    'type'  => 'array',
                                    'items' => [ 'type' => 'string' ]
                                ],
                                'image_generation' => [
                                    'type'  => 'array',
                                    'items' => [ 'type' => 'string' ]
                                ]
                            ],
                            'additionalProperties' => true,
                        ],
                    ],
                    'default'      => [],
                ]
            );
        }

        $repository = new \DressPress\AiProviders\Storage\CustomProviderRepository();
        foreach ($repository->findAll() as $instance) {
            $slug = sanitize_title($instance['slug'] ?? '');
            if ($slug !== '') {
                $option_name = "connectors_ai_dp_custom_" . str_replace('-', '_', $slug) . "_api_key";
                register_setting(
                    'dp_ai_providers_options',
                    $option_name,
                    [
                        'type'              => 'string',
                        'description'       => sprintf('Custom Provider %s API Key', $instance['name'] ?? $slug),
                        'sanitize_callback' => 'sanitize_text_field',
                        'show_in_rest'      => true,
                        'default'           => '',
                    ]
                );
            }
        }
    }

    /**
     * Ensure custom providers option is always returned as a clean native array.
     * This provides bulletproof compatibility for legacy serialized/JSON string options.
     */
    public function filterCustomProvidersOption($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return is_array($value) ? $value : [];
    }

    /**
     * Get all preset providers self-containedly.
     *
     * @return array<string, array{
     *     class: class-string,
     *     name: string,
     *     logo: string,
     *     url: string,
     *     description: string
     * }>
     */
    public static function getPresetProviders(): array
    {
        $classes = [
            'xiaomi'        => \DressPress\AiProviders\Providers\Xiaomi\XiaomiProvider::class,
            'deepseek'      => \DressPress\AiProviders\Providers\DeepSeek\DeepSeekProvider::class,
            'xai'           => \DressPress\AiProviders\Providers\Xai\XaiProvider::class,
            'openrouter'    => \DressPress\AiProviders\Providers\OpenRouter\OpenRouterProvider::class,
            'mistral'       => \DressPress\AiProviders\Providers\Mistral\MistralProvider::class,
            'ollama'        => \DressPress\AiProviders\Providers\Ollama\OllamaProvider::class,
            'groq'          => \DressPress\AiProviders\Providers\Groq\GroqProvider::class,
            'together'      => \DressPress\AiProviders\Providers\Together\TogetherProvider::class,
            'alibaba-cloud' => \DressPress\AiProviders\Providers\AlibabaCloud\AlibabaCloudProvider::class,
            'moonshot'      => \DressPress\AiProviders\Providers\Moonshot\MoonshotProvider::class,
            'siliconflow'   => \DressPress\AiProviders\Providers\SiliconFlow\SiliconFlowProvider::class,
            'replicate'     => \DressPress\AiProviders\Providers\Replicate\ReplicateProvider::class,
            'fal'           => \DressPress\AiProviders\Providers\Fal\FalProvider::class,
        ];

        $result = [];
        foreach ($classes as $slug => $class) {
            if (!class_exists($class)) {
                continue;
            }
            $metadata = $class::metadata();
            
            $logo_path = method_exists($class, 'getLogoPath') ? $class::getLogoPath() : '';
            $logo_url  = '';
            if (!empty($logo_path)) {
                $plugin_path = wp_normalize_path(DP_AI_PROVIDERS_PATH);
                $normalized_logo = wp_normalize_path($logo_path);
                if (str_starts_with($normalized_logo, $plugin_path)) {
                    $logo_url = plugins_url(substr($normalized_logo, strlen($plugin_path)), DP_AI_PROVIDERS_FILE);
                } else {
                    $logo_url = $logo_path;
                }
            }

            $result[$slug] = [
                'class'       => $class,
                'name'        => $metadata->getName(),
                'logo'        => $logo_url,
                'url'         => $metadata->getCredentialsUrl() ?? '',
                'description' => method_exists($class, 'getDescription') ? $class::getDescription() : '',
            ];
        }

        uasort($result, static function (array $a, array $b): int {
            return strcasecmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * Private constructor for singleton.
     */
    private function __construct()
    {
    }
}
