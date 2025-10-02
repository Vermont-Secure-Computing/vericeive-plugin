<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Drop-in renderer for the "Test Connection" button.
 */
class DogpayTestDropin {

    public function __construct() {
        // Register WooCommerce custom field type renderer
        add_action('woocommerce_admin_field_dogpay_test_button', [$this, 'output_button']);
    }

    /**
     * Output the Test Connection button.
     */
    public function output_button($value) {
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <?php echo esc_html($value['title'] ?? ''); ?>
            </th>
            <td class="forminp">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                    <input type="hidden" name="action" value="dogpay_test_connection" />
                    <?php wp_nonce_field('dogpay_test_connection_action', '_wpnonce'); ?>
                    <button type="submit" class="button button-primary">
                        <?php esc_html_e('Test Connection', 'dogpay-info-for-woocommerce'); ?>
                    </button>
                </form>
            </td>
        </tr>
        <?php
    }
}
