<?php

namespace VermountSecureComputing\VericeiveForWoocommerce;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use VermountSecureComputing\VericeiveForWoocommerce\Blocks\VericeiveGatewayBlockIntegration;
use VermountSecureComputing\VericeiveForWoocommerce\Gateway\VericeiveGateway;

class Init {
    public static function register() {

        // Classic gateway
        add_filter('woocommerce_payment_gateways', function ($gateways) {
            $gateways[] = VericeiveGateway::class;
            return $gateways;
        });

        // Blocks gateway (PHP registration)
        add_action('woocommerce_blocks_loaded', function () {
            if (
                class_exists(PaymentMethodRegistry::class) &&
                class_exists(VericeiveGatewayBlockIntegration::class)
            ) {
                $registry = \wc_get_container()->get(PaymentMethodRegistry::class);
                $registry->register(new VericeiveGatewayBlockIntegration());
            }
        });

        // Webhook (legacy wc-api)
        add_action(
            'woocommerce_api_vericeive_webhook',
            [\VermountSecureComputing\VericeiveForWoocommerce\Controller\VericeiveWebhookController::class, 'handle']
        );

        // REST API webhook
        require_once __DIR__ . '/Controller/VericeiveWebhookController.php';
        add_action(
            'woocommerce_api_vericeive_webhook',
            [\VermountSecureComputing\VericeiveForWoocommerce\Controller\VericeiveWebhookController::class, 'handle']
        );

        // Start OAuth flow
        add_action('admin_post_vericeive_start_auth', function () {
            $auth_url = \VermountSecureComputing\VericeiveForWoocommerce\Helper\VericeiveHelper::build_authorization_url();
            wp_redirect($auth_url);
            exit;
        });
        

        add_action('woocommerce_thankyou', function ( $order_id ) {
            $nonce_raw = isset( $_GET['_wpnonce'] )
                ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) )
                : '';
        
            $redirect_raw = isset( $_GET['vericeive_redirect'] )
                ? sanitize_text_field( wp_unslash( $_GET['vericeive_redirect'] ) )
                : '';
            
        
            if ( empty( $nonce_raw ) || empty( $redirect_raw ) ) {
                return;
            }
        
            if ( ! wp_verify_nonce( $nonce_raw, 'vericeive_redirect_nonce' ) ) {
                return;
            }
        
            $redirect_url = esc_url_raw( rawurldecode( $redirect_raw ) );
            if ( empty( $redirect_url ) ) {
                return;
            }
        
            $order = wc_get_order($order_id);
            if ($order) {
                $txid = $order->get_meta('_vericeive_txid');
                if ($txid) {
                    echo '<p><strong>Transaction ID:</strong> ' . esc_html($txid) . '</p>';
                }
            }
            ?>
            <script>
                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.delete('vericeive_redirect');
                currentUrl.searchParams.delete('_wpnonce');
                window.history.replaceState({}, document.title, currentUrl.toString());
                window.location.href = <?php echo wp_json_encode( $redirect_url ); ?>;
            </script>
            <?php
        });
        
        

        // Register WooCommerce settings page (only when WC loads its settings)
        add_filter('woocommerce_get_settings_pages', function ($settings) {
            require_once __DIR__ . '/Admin/VericeiveGlobalSettings.php';
            $settings[] = new \VermountSecureComputing\VericeiveForWoocommerce\Admin\VericeiveGlobalSettings();
            return $settings;
        });

        // Hook "Test Connection" handler globally
        add_action('admin_post_vericeive_test_connection', function () {
            if ( ! class_exists(\VermountSecureComputing\VericeiveForWoocommerce\Admin\VericeiveHandlers::class) ) {
                require_once __DIR__ . '/Admin/VericeiveGlobalSettings.php';
            }
            \VermountSecureComputing\VericeiveForWoocommerce\Admin\VericeiveHandlers::handle_test_connection();
        });

        add_action('woocommerce_order_details_after_order_table', function ($order) {
            if ( ! $order instanceof \WC_Order ) {
                return;
            }
        
            $txid = $order->get_meta('_vericeive_txid');
            $coin = $order->get_meta('_vericeive_coin');
        
            if ( ! empty($txid) ) {
                echo '<section class="woocommerce-vericeive-txid" style="margin-top:20px">';
                echo '<h2>' . esc_html__('Vericeive Transaction', 'vericeive-for-woocommerce') . '</h2>';
                echo '<p><strong>' . esc_html__('Coin:', 'vericeive-for-woocommerce') . '</strong> ' . esc_html($coin ?: '-') . '</p>';
                echo '<p><strong>' . esc_html__('Transaction ID:', 'vericeive-for-woocommerce') . '</strong> ' . esc_html($txid) . '</p>';
                echo '</section>';
            }
        });

        add_action('woocommerce_admin_order_data_after_billing_address', function ($order) {
            if ( ! $order instanceof \WC_Order ) {
                return;
            }
        
            $txid = $order->get_meta('_vericeive_txid');
            $coin = $order->get_meta('_vericeive_coin');
        
            if (empty($txid) && empty($coin)) {
                return;
            }
        
            // natural spacing to separate from billing section
            echo '<div style="margin-top:10px;">';
        
            echo '<h4 style="margin:0 0 5px 0; font-size:14px; font-weight:600; color:#23282d;">' 
                . esc_html__('Vericeive Transaction Info', 'vericeive-for-woocommerce') . 
                '</h4>';
        
            if ($coin) {
                echo '<p style="margin:0 0 4px 0;"><strong>' . esc_html__('Coin:', 'vericeive-for-woocommerce') . '</strong> ' . esc_html($coin) . '</p>';
            }
        
            if ($txid) {
                echo '<p style="margin:0;"><strong>' . esc_html__('Transaction ID:', 'vericeive-for-woocommerce') . '</strong> ' . esc_html($txid) . '</p>';
            }
        
            echo '</div>';
        });                
    }

    public static function handle_webhook() {
        if ( ! isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
            status_header(405);
            exit;
        }
        

        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (empty($data)) {
            status_header(400);
            exit;
        }


        if (!empty($data['order_id']) && !empty($data['status'])) {
            $order_id = intval($data['order_id']);
            $status   = sanitize_text_field($data['status']);

            if ($order = wc_get_order($order_id)) {
                if ($status === 'paid') {
                    $order->payment_complete();
                    $order->add_order_note('Payment confirmed via Vericeive webhook.');
                }
            }
        }

        status_header(200);
        echo json_encode(['success' => true]);
        exit;
    }
}