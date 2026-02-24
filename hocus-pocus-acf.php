<?php
/**
 * Plugin Name:       Hocus Pocus ACF
 * Plugin URI:        https://github.com/hocus-pocus/acf
 * Description:       Code-first ACF field registration. Write Blade templates with ff()/ef() helpers, auto-register ACF fields, get dev-mode placeholders, and sync to acf-json — all without touching the ACF admin.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Hocus Pocus
 * License:           MIT
 * Text Domain:       hocus-pocus-acf
 *
 * @package HocusPocus
 */

defined('ABSPATH') || exit;

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------

define('HOCUS_POCUS_VERSION', '0.1.0');
define('HOCUS_POCUS_DIR',     __DIR__);
define('HOCUS_POCUS_FILE',    __FILE__);

// ---------------------------------------------------------------------------
// Autoloader
// ---------------------------------------------------------------------------

$composerAutoload = __DIR__ . '/vendor/autoload.php';

if (!file_exists($composerAutoload)) {
    // Show a friendly admin notice instead of a fatal error
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>Hocus Pocus ACF:</strong> Composer dependencies are missing. ';
        echo 'Run <code>composer install</code> in the plugin directory.';
        echo '</p></div>';
    });
    return;
}

require_once $composerAutoload;

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

add_action('plugins_loaded', static function (): void {
    $plugin = new \HocusPocus\Plugin();
    $plugin->init();

    // Make the plugin instance accessible for external code / add-ons
    $GLOBALS['hocus_pocus'] = $plugin;
}, 5); // priority 5 — before most plugins, after WP core

// ---------------------------------------------------------------------------
// Activation hook
// ---------------------------------------------------------------------------

register_activation_hook(__FILE__, static function (): void {
    $plugin = new \HocusPocus\Plugin();
    $plugin->activate();
});
