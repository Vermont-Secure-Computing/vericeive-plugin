<?php
/**
 * Plugin Name: Vericeive for WooCommerce
 * Plugin URI: https://vericeive.com
 * Description: Accept crypto payments (BTC, BCH, LTC, DOGE, DASH) using Vericeive.
 * Version: 1.0.1
 * Author: Vermount Secure Computing
 * Author URI: https://vtscc.org
 * License: GPLv2 or later
 * Text Domain: vericeive-for-woocommerce
 */

defined('ABSPATH') || exit;

// Autoload all classes via Composer
$autoload = __DIR__ . '/vendor-vericeive/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

use VermountSecureComputing\VericeiveForWoocommerce\Init;

// Register after all plugins (especially WooCommerce) are loaded
add_action('plugins_loaded', [Init::class, 'register']);

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $settings_url  = admin_url('admin.php?page=wc-settings&tab=vericeive_settings');
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'vericeive-for-woocommerce') . '</a>';

    array_unshift($links, $settings_link);
    return $links;
});

