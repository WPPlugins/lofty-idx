<?php

/**
 * Plugin Name: Lofty IDX
 * Description: A powerful WordPress plugin that integrates IDX/MLS property listings.
 * Author: loftylisting
 * Version: 2.1.2
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;

// load composer autoloader
require_once __DIR__ . '/vendor/autoload.php';

use LoftyIDX\includes\LoftyIDX;
use Dotenv\Dotenv;

// error_reporting(E_ERROR);

// Build config of a packaged plugin (written by get-zip.cjs). It is a PHP file so the web
// server never serves its content; see VRP-1752. Values already in $_ENV win, and the .env
// loader below does not overwrite what is set here.
$lofty_idx_env_file = __DIR__ . '/lofty-idx-env.php';
if (is_readable($lofty_idx_env_file)) {
    $lofty_idx_env = include $lofty_idx_env_file;
    if (is_array($lofty_idx_env)) {
        foreach ($lofty_idx_env as $lofty_idx_env_key => $lofty_idx_env_value) {
            if (is_string($lofty_idx_env_key) && is_scalar($lofty_idx_env_value) && !isset($_ENV[$lofty_idx_env_key])) {
                $_ENV[$lofty_idx_env_key] = (string) $lofty_idx_env_value;
            }
        }
    }
    unset($lofty_idx_env, $lofty_idx_env_key, $lofty_idx_env_value);
}
unset($lofty_idx_env_file);

// load env file (local development; packaged builds use lofty-idx-env.php above)
$dotenv=Dotenv::createImmutable(__DIR__);
try {
    if (file_exists(__DIR__ . '/.env')) {
        if (method_exists($dotenv, 'safeLoad')) {
            $dotenv->safeLoad();
        } else {
            $dotenv->load();
        }
    }
} catch (Exception $e) {
}

define('LOFTY_IDX_FILE', __FILE__);

// frontend cdn
define('LOFTY_API_PROXY', isset($_ENV['LOFTY_API_PROXY']) ? sanitize_url($_ENV['LOFTY_API_PROXY']) : 'https://wp.lofty.com/wp-api/wp-plugin/');
define('LOFTY_API_REFERRER', isset($_ENV['LOFTY_API_REFERRER']) ? sanitize_url($_ENV['LOFTY_API_REFERRER']) : '');
define('LOFTY_BUILD_ID', isset($_ENV['LOFTY_BUILD_ID']) ? sanitize_text_field($_ENV['LOFTY_BUILD_ID']) : '1753075827662');
define('LOFTY_CURRENCY_SYMBOL', isset($_ENV['LOFTY_CURRENCY_SYMBOL']) ? sanitize_text_field($_ENV['LOFTY_CURRENCY_SYMBOL']) : '$');
define('LOFTY_LANGUAGE', isset($_ENV['LOFTY_LANGUAGE']) ? sanitize_text_field($_ENV['LOFTY_LANGUAGE']) : 'en');

define('LOFTY_IDX_VERSION', '2.1.2');

define('LOFTY_IDX_PATH', plugin_dir_path(__FILE__));
define('LOFTY_IDX_URL', plugin_dir_url(__FILE__));

// Development mode - read from environment, default to false if not set
define('LOFTY_IS_DEV', 
    isset($_ENV['LOFTY_IS_DEV']) 
        ? filter_var($_ENV['LOFTY_IS_DEV'], FILTER_VALIDATE_BOOLEAN) 
        : false
);

// Template cache - read from environment, default to true if not set
define('LOFTY_ENABLE_TEMPLATE_CACHE', 
    isset($_ENV['LOFTY_ENABLE_TEMPLATE_CACHE']) 
        ? filter_var($_ENV['LOFTY_ENABLE_TEMPLATE_CACHE'], FILTER_VALIDATE_BOOLEAN) 
        : true
);

// Template cache path - read from environment for developer control only
// This prevents users from setting dangerous cache paths through UI
//
// Usage in .env file:
// LOFTY_TEMPLATE_CACHE_PATH=/path/to/custom/cache/directory
// LOFTY_TEMPLATE_CACHE_PATH=wp-content/cache/my-custom-cache  (relative path)
//
// Examples:
// - For shared hosting: LOFTY_TEMPLATE_CACHE_PATH=/tmp/lofty-cache
// - For custom location: LOFTY_TEMPLATE_CACHE_PATH=wp-content/lofty-cache
// - Leave empty to use default plugin cache directory
//
// SECURITY: Paths are still validated to prevent dangerous locations
define('LOFTY_TEMPLATE_CACHE_PATH', 
    isset($_ENV['LOFTY_TEMPLATE_CACHE_PATH']) 
        ? sanitize_text_field($_ENV['LOFTY_TEMPLATE_CACHE_PATH']) 
        : ''
);

// How many days a previous version's script files are kept after they are replaced by an
// update. Only used when "Keep previous version's script files" is enabled in settings
// (see LoftyIDXAssetBackup). Defaults to 30.
define('LOFTY_OLD_ASSETS_RETENTION_DAYS',
    isset($_ENV['LOFTY_OLD_ASSETS_RETENTION_DAYS']) && (int) $_ENV['LOFTY_OLD_ASSETS_RETENTION_DAYS'] > 0
        ? (int) $_ENV['LOFTY_OLD_ASSETS_RETENTION_DAYS']
        : 30
);

// Customization env
define('LOFTY_DISABLE_CUSTOMIZATION', filter_var('false', FILTER_VALIDATE_BOOLEAN));

$loftyIDX = LoftyIDX::get_instance();

$loftyIDX->register();
