<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Very small drop-in class just for the Test Connection button.
 */
class DogpayTestDropin {

    public function __construct() {
        // Register custom field renderer for WooCommerce settings pages
        add_action('woocommerce_admin_field_dogpay_test_button', [$this, 'output_button']);

        // Register the handler for the admin-post action
        add_action('admin_post_dogpay_test_connection', [$this, 'handle_test_connection']);
    }

    /**
     * Outputs the "Test Connection" button in settings
     */
    public function output_button($value) {
        echo '<tr valign="top">';
        echo '<th scope="row" class="titledesc">' . esc_html__('Test Connection', 'dogpay-info-for-woocommerce') . '</th>';
        echo '<td class="forminp">';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="dogpay_test_connection" />';
        wp_nonce_field('dogpay_test_connection_action', '_wpnonce');
        echo '<button type="submit" class="button button-primary">' . esc_html__('Test Connection', 'dogpay-info-for-woocommerce') . '</button>';
        echo '</form>';

        echo '</td>';
        echo '</tr>';
    }

    /**
     * Handles the POST when button is clicked
     */
    public function handle_test_connection() {
        error_log(">>> DogPay handle_test_connection fired <<<");

        // Verify nonce (important for security)
        check_admin_referer('dogpay_test_connection_action', '_wpnonce');

        // Here you can later add your wp_remote_post to DogPay server.
        // For now just log and redirect.
        error_log(">>> DogPay Test Connection OK (dummy) <<<");

        wp_safe_redirect(add_query_arg([
            'page'       => 'wc-settings',
            'tab'        => 'dogpay_settings',
            'dogpay_test'=> 'success',
        ], admin_url('admin.php')));
        exit;
    }
}
