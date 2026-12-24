<?php

declare(strict_types=1);

namespace DressPress\AiProviders\REST;

use DressPress\AiProviders\Core\Plugin;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * REST controller for preset and custom AI providers.
 *
 * @since 1.0.0
 */
final class ProvidersController
{
    /**
     * REST namespace.
     */
    private const NAMESPACE = 'dp-ai/v1';

    /**
     * Register hooks.
     */
    public function init(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(
            self::NAMESPACE,
            '/providers',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'getProviders'],
                'permission_callback' => [$this, 'canManageProviders'],
            ]
        );


        register_rest_route(
            self::NAMESPACE,
            '/test-connection',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'testConnection'],
                'permission_callback' => [$this, 'canManageProviders'],
            ]
        );

        register_rest_route(
            self::NAMESPACE,
            '/providers/(?P<slug>[a-zA-Z0-9_-]+)/models',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'getProviderModels'],
                'permission_callback' => [$this, 'canManageProviders'],
            ]
        );

        register_rest_route(
            self::NAMESPACE,
            '/providers/(?P<slug>[a-zA-Z0-9_-]+)/settings',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'updatePresetSettings'],
                'permission_callback' => [$this, 'canManageProviders'],
            ]
        );
    }

    /**
     * Validate that a value is a valid absolute URL.
     *
     * @param mixed $value Value to validate.
     * @return bool|\WP_Error
     */
    public function validateUrl($value): bool|\WP_Error
    {
        if (!is_string($value) || $value === '') {
            return false;
        }

        if (filter_var($value, FILTER_VALIDATE_URL) !== false) {
            return true;
        }

        return new \WP_Error(
            'rest_invalid_url',
            __('The value must be a valid absolute URL.', 'dp-ai-providers'),
            ['status' => 400]
        );
    }

    /**
     * Validate an optional URL.
     *
     * @param mixed $value Value to validate.
     * @return bool|\WP_Error
     */
    public function validateOptionalUrl($value): bool|\WP_Error
    {
        if ($value === null || $value === '') {
            return true;
        }

        return $this->validateUrl($value);
    }

    /**
     * Test connection to an endpoint.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function testConnection(WP_REST_Request $request): WP_REST_Response
    {
        $baseUrl = esc_url_raw((string) $request->get_param('base_url'));
        $apiKey = sanitize_text_field((string) $request->get_param('api_key'));

        if ($baseUrl === '') {
            return new WP_REST_Response(['message' => 'Missing base_url'], 400);
        }

        $urlCheck = $this->validateUrl($baseUrl);
        $scheme = wp_parse_url($baseUrl, PHP_URL_SCHEME);
        if (is_wp_error($urlCheck) || $urlCheck !== true || !in_array($scheme, ['http', 'https'], true)) {
            return new WP_REST_Response(['message' => __('Invalid base_url. Only HTTP and HTTPS URLs are allowed.', 'dp-ai-providers')], 400);
        }

        $headers = [
            'Accept' => 'application/json',
        ];
        if ($apiKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
        }

        $response = wp_remote_get(
            trailingslashit($baseUrl) . 'models',
            [
                'headers'     => $headers,
                'timeout'     => 10,
                'redirection' => 0,
            ]
        );

        if (is_wp_error($response)) {
            return rest_ensure_response(
                [
                    'success' => false,
                    'message' => $response->get_error_message(),
                ]
            );
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code !== 200) {
            $body = json_decode((string) wp_remote_retrieve_body($response), true);
            $errMsg = is_array($body)
                ? ($body['error']['message'] ?? $body['message'] ?? null)
                : null;
            if (is_string($errMsg) && $errMsg !== '') {
                $clean = sanitize_text_field($errMsg);
                if (strlen($clean) > 160) {
                    $clean = substr($clean, 0, 157) . '...';
                }
                $message = sprintf('HTTP %d: %s', $code, $clean);
            } else {
                $message = sprintf('HTTP Error: %d', $code);
            }
            return rest_ensure_response(
                [
                    'success' => false,
                    'message' => $message,
                ]
            );
        }

        return rest_ensure_response(['success' => true]);
    }




    public function updatePresetSettings(WP_REST_Request $request): WP_REST_Response
    {
        $slug = sanitize_key((string) $request->get_param('slug'));
        $sanitized_slug = str_replace('-', '_', $slug);
        $params = $request->get_params();

        if (isset($params['preferred_model'])) {
            update_option("dp_preset_{$sanitized_slug}_preferred_model", sanitize_text_field((string) $params['preferred_model']));
        }

        if (isset($params['preferred_models'])) {
            $sanitized_preferred = [];
            if (is_array($params['preferred_models'])) {
                foreach ($params['preferred_models'] as $cap => $modelVal) {
                    $capKey = sanitize_key((string) $cap);
                    if (is_array($modelVal)) {
                        $sanitized_preferred[$capKey] = array_values(array_filter(array_map(
                            static fn($item): string => sanitize_text_field((string) $item),
                            $modelVal
                        )));
                    } else {
                        $sanitized_preferred[$capKey] = sanitize_text_field((string) $modelVal);
                    }
                }
            }
            // Use underscores in option keys to be fully aligned with DynamicOpenAiModelMetadataDirectory
            update_option("dp_preset_{$sanitized_slug}_preferred_models", $sanitized_preferred);
        }

        return rest_ensure_response(['success' => true]);
    }

    /**
     * Check whether the current user can manage providers.
     *
     * @return bool
     */
    public function canManageProviders(): bool
    {
        return current_user_can('manage_options');
    }

    /**
     * Return the current providers payload.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function getProviders(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);

        $presets = array_map(
            static function (array $preset, string $slug): array {
                $class = $preset['class'];
                $base_url = method_exists($class, 'getBaseUrl') ? $class::getBaseUrl() : '';
                return [
                    'slug'        => $slug,
                    'name'        => $preset['name'],
                    'logo'        => $preset['logo'],
                    'description' => $preset['description'],
                    'is_active'   => (bool) get_option("dp_ai_provider_{$slug}_is_active", false),
                    'api_key_url' => $preset['url'],
                    'base_url'    => $base_url,
                ];
            },
            Plugin::getPresetProviders(),
            array_keys(Plugin::getPresetProviders())
        );

        usort($presets, static function (array $a, array $b): int {
            return strcasecmp($a['name'], $b['name']);
        });


        $repository = new \DressPress\AiProviders\Storage\CustomProviderRepository();
        $customProviders = array_map(
            [$this, 'prepareCustomProviderForResponse'],
            $repository->findAll()
        );

        return rest_ensure_response(
            [
                'presetProviders' => $presets,
                'customProviders' => $customProviders,
            ]
        );
    }

    /**
     * Prepare a custom provider instance for REST responses.
     *
     * @param array $instance Custom connector instance.
     * @return array
     */
    private function prepareCustomProviderForResponse(array $instance): array
    {
        unset($instance['api_key']);

        $slug = sanitize_title($instance['slug'] ?? '');
        $instance['authentication'] = [
            'setting_name' => $this->getCustomProviderApiKeyOptionName($slug),
        ];
        $instance['description'] = __('Custom OpenAI-compatible provider.', 'dp-ai-providers');
        $instance['api_key_url'] = esc_url_raw($instance['api_key_url'] ?? '');



        return $instance;
    }

    /**
     * Get the Core provider API key option name for a custom provider slug.
     *
     * @param string $slug Provider slug.
     * @return string
     */
    private function getCustomProviderApiKeyOptionName(string $slug): string
    {
        return 'connectors_ai_dp_custom_' . str_replace('-', '_', $slug) . '_api_key';
    }

    /**
     * Get models for a specific provider by query delegation to the Core AI Registry.
     *
     * Caching is managed natively by the Core AI's WithDataCachingTrait (transients).
     * This endpoint is fully generic and supports all preset and custom providers.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function getProviderModels(WP_REST_Request $request): WP_REST_Response
    {
        $slug = $request->get_param('slug');
        $registry = \DressPress\AiProviders\Core\Plugin::getRegistry();

        if (!$registry->hasProvider($slug)) {
            return new WP_REST_Response([
                'success' => false,
                /* translators: %s: Provider slug. */
                'message' => sprintf(__('Provider "%s" is not registered.', 'dp-ai-providers'), $slug),
            ], 404);
        }

        if (!$registry->isProviderConfigured($slug)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => __('Credentials not configured for this provider.', 'dp-ai-providers'),
            ], 400);
        }

        try {
            // Query all models via empty ModelRequirements so Core Registry wires credentials and transporter automatically.
            $models = $registry->findProviderModelsMetadataForSupport(
                $slug,
                new \WordPress\AiClient\Providers\Models\DTO\ModelRequirements([], [])
            );
            
            if ($slug === 'ollama') {
                set_transient('dp_ollama_is_online', 1, 120);
            }

            $formatted = [];
            foreach ($models as $m) {
                $formatted[] = [
                    'id'           => $m->getId(),
                    'name'         => $m->getName(),
                    'capabilities' => array_map(static fn($c) => $c->value, $m->getSupportedCapabilities()),
                ];
            }

            return rest_ensure_response([
                'success' => true,
                'models'  => $formatted,
            ]);
        } catch (\Throwable $e) {
            if ($slug === 'ollama') {
                set_transient('dp_ollama_is_online', 0, 120);
            }
            return new WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

}
