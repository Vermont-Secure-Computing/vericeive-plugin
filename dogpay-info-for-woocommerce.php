<?php
/**
 * Plugin Name: DogPay Info for WooCommerce
 * Description: Accept crypto payments (BTC, BCH, LTC, DOGE, ETH, XMR, USDT) using DogPay.
 * Version: 1.0.0
 * Author: Vermount Secure Computing
 * Text Domain: dogpay-info-for-woocommerce
 */

defined('ABSPATH') || exit;

// Autoload all classes via Composer
require_once __DIR__ . '/vendor/autoload.php';

use VermountSecureComputing\DogpayInfoForWoocommerce\Init;

// Register after all plugins (especially WooCommerce) are loaded
add_action('plugins_loaded', [Init::class, 'register']);

