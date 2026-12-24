<?php
/**
 * Plugin Name: AI Providers: OpenRouter, DeepSeek & Custom Endpoints
 * Plugin URI: https://dresspress.app/plugins/ai-providers
 * Description: Expands AI provider support for WordPress with preset and custom OpenAI-compatible providers.
 * Version: 1.0.1
 * Author: DressPress
 * Author URI: https://dresspress.app
 * License: GPL-2.0-or-later
 * License URI: https://spdx.org/licenses/GPL-2.0-or-later.html
 * Text Domain: dp-ai-providers
 * Requires at least: 7.0
 * Requires PHP: 8.0
 *
 * @package DressPress\AiProviders
 */

declare(strict_types=1);

namespace DressPress\AiProviders;

use DressPress\AiProviders\Core\Plugin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The plugin main file.
 */
define('DP_AI_PROVIDERS_FILE', __FILE__);

/**
 * The plugin directory path (with trailing slash).
 */
define('DP_AI_PROVIDERS_PATH', WP_PLUGIN_DIR . '/' . basename(__DIR__) . '/');

/**
 * The plugin directory URL (with trailing slash).
 */
define('DP_AI_PROVIDERS_URL', plugins_url('', __FILE__) . '/');

/**
 * PSR-4 Autoloader.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'DressPress\\AiProviders\\';
    $baseDir = __DIR__ . '/includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

if (file_exists(__DIR__ . '/build/build.php')) {
    require_once __DIR__ . '/build/build.php';
}

/**
 * Initialize the plugin.
 */
function boot(): void
{
    // Alias @wordpress/boot only when not already registered by WordPress Core.
    add_action('wp_default_scripts', static function (): void {
        if (function_exists('wp_script_modules') && wp_script_modules()->get_registered('@wordpress/boot') !== null) {
            return;
        }
        $asset_file = __DIR__ . '/build/modules/boot/index.min.asset.php';
        if (!file_exists($asset_file)) {
            return;
        }
        $asset = require $asset_file;
        $base_url = plugins_url('build/modules/', DP_AI_PROVIDERS_FILE);

        // Register @wordpress/boot as a fallback alias for our bundled boot module.
        wp_register_script_module(
            '@wordpress/boot',
            $base_url . 'boot/index.min.js',
            $asset['module_dependencies'] ?? [],
            $asset['version'] ?? false
        );
    }, 20);

    Plugin::getInstance()->init();
}

add_action('plugins_loaded', __NAMESPACE__ . '\\boot');

