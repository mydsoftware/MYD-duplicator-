<?php
/**
 * Plugin Name: MYD Duplicator
 * Plugin URI: https://github.com/mydsoftware/MYD-duplicator-
 * Description: WordPress backup and migration engine maintained by MYD Software.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: MYD Software
 * Text Domain: duplicator
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;

$mydUpstreamPath = __DIR__ . '/vendor/upstream/duplicator-lite';
if (!is_file($mydUpstreamPath . '/duplicator-main.php')) {
    add_action('admin_notices', static function () {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>MYD Duplicator: upstream runtime files are missing.</p></div>';
        }
    });
    return;
}

require_once $mydUpstreamPath . '/src/Utils/DupliPhpVersionCheck.php';
if (DupliPhpVersionCheck::check('7.4', '8.3') === false) {
    return;
}

$currentPluginBootFile = __FILE__;
$currentPluginName = 'MYD Duplicator';
$currentPluginType = 'LITE';
$currentPluginTextDomain = 'duplicator';
$currentPluginHsh = '7b2273223a2262663239222c2272223a5b224c69746542617365225d2c226664223a5b2250726f42617365225d2c2276223a22352e332e31222c226b223a2230626161227d';

require_once $mydUpstreamPath . '/src/Utils/Requirements/ConflictChecker.php';
if (Duplicator\Utils\Requirements\ConflictChecker::canRun($currentPluginBootFile, $currentPluginName) === false) {
    return;
}

define('DUPLICATOR____PATH', $mydUpstreamPath);
define('DUPLICATOR____FILE', $currentPluginBootFile);
define('DUPLICATOR____NAME', $currentPluginName);
define('DUPLICATOR____TYPE', $currentPluginType);
define('DUPLICATOR____TEXT_DOMAIN', $currentPluginTextDomain);

require_once DUPLICATOR____PATH . '/src/Utils/AbstractAutoloader.php';
require_once DUPLICATOR____PATH . '/src/Utils/Autoloader.php';
\Duplicator\Utils\Autoloader::register();
require_once DUPLICATOR____PATH . '/define.php';
\Duplicator\Core\Bootstrap::init($currentPluginHsh);

spl_autoload_register(static function ($class) {
    $prefix = 'MYD\\Duplicator\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/myd/src/' . str_replace('\\\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
}, true, true);

add_action('plugins_loaded', static function () {
    if (class_exists('MYD\\Duplicator\\WordPress\\Plugin')) {
        MYD\Duplicator\WordPress\Plugin::register();
    }
}, 30);
