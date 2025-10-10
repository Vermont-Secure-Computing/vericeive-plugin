<?php
/**
 * Plugin Name: DogPay Info for WooCommerce
 * Plugin URI: https://dogpay.info
 * Description: Accept crypto payments (BTC, BCH, LTC, DOGE, ETH, XMR, USDT) using DogPay.
 * Version: 1.0
 * Author: Vermount Secure Computing
 * Author URI: https://dogpay.info
 * License: GPLv2 or later
 * Text Domain: dogpay-info-for-woocommerce
 */

defined('ABSPATH') || exit;

// Autoload all classes via Composer
require_once __DIR__ . '/vendor/autoload.php';

use VermountSecureComputing\DogpayInfoForWoocommerce\Init;

// Register after all plugins (especially WooCommerce) are loaded
add_action('plugins_loaded', [Init::class, 'register']);

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $settings_url  = admin_url('admin.php?page=wc-settings&tab=dogpay_settings');
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'dogpay-info-for-woocommerce') . '</a>';

    array_unshift($links, $settings_link);
    return $links;
});

