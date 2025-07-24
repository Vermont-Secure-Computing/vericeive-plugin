<?php
/*
Plugin Name: DogPay Info for WooCommerce
Description: Custom DogPay integration for WooCommerce.
Version: 0.1
Author: Robert Gludo II
*/

defined('ABSPATH') || exit;

function dogpay_test_init() {
    error_log("DogPay plugin initialized");
}
add_action('init', 'dogpay_test_init');