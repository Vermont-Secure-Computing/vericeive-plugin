<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use VermountSecureComputing\DogpayInfoForWoocommerce\Blocks\DogpayGatewayBlockIntegration;
use VermountSecureComputing\DogpayInfoForWoocommerce\Gateway\DogpayGateway;

class Init {
    public static function register() {

        add_action('init', function () {
            load_plugin_textdomain(
                'dogpay-info-for-woocommerce',
                false,
                dirname(plugin_basename(__DIR__ . '/../dogpay-info-for-woocommerce.php')) . '/languages'
            );
        });

        // Classic gateway
        add_filter('woocommerce_payment_gateways', function ($gateways) {
            error_log('[DogPay] Registering classic gateway: ' . DogpayGateway::class);
            $gateways[] = DogpayGateway::class;
            return $gateways;
        });

        // Blocks gateway (PHP registration)
        add_action('woocommerce_blocks_loaded', function () {
            if (
                class_exists(PaymentMethodRegistry::class) &&
                class_exists(DogpayGatewayBlockIntegration::class)
            ) {
                $registry = \wc_get_container()->get(PaymentMethodRegistry::class);
                $registry->register(new DogpayGatewayBlockIntegration());
                error_log('[DogPay] Block gateway registered.');
            } else {
                error_log('[DogPay] Missing class for block gateway.');
            }
        });

        // JavaScript registration (enqueue only on checkout)
        // add_action('woocommerce_blocks_enqueue_checkout_block_scripts', function () {
        //     wp_enqueue_script(
        //         'dogpay-block-js',
        //         plugins_url('build/dogpay-block.build.js', __DIR__ . '/../dogpay-info-for-woocommerce.php'),
        //         [
        //             'wp-element',
        //             'wp-i18n',
        //             'wp-html-entities',
        //             'wc-blocks-checkout',
        //             'wc-settings',
        //             'wp-hooks',
        //             'wp-data',
        //         ],
        //         filemtime(plugin_dir_path(__DIR__ . '/../dogpay-info-for-woocommerce.php') . 'build/dogpay-block.build.js'),
        //         true
        //     );
        
        //     wp_localize_script('dogpay-block-js', 'DogPayBlockData', [
        //         'logoUrl' => plugins_url('assets/images/logo.svg', __DIR__ . '/../dogpay-info-for-woocommerce.php'),
        //     ]);
        
        //     error_log('[DogPay] Enqueued JS on woocommerce_blocks_enqueue_checkout_block_scripts');
        // }, 20);
               

        add_action('woocommerce_api_dogpay_webhook', [self::class, 'handle_webhook']);

        // Use type="module"
        // add_filter('script_loader_tag', function ($tag, $handle) {
        //     if ('dogpay-block-js' === $handle) {
        //         return str_replace('<script ', '<script type="module" ', $tag);
        //     }
        //     return $tag;
        // }, 10, 2);

        add_action('rest_api_init', function () {
            require_once __DIR__ . '/Controller/DogpayWebhookController.php';
            register_rest_route('dogpay/v1', '/webhook', [
                'methods'  => 'POST',
                'callback' => [\VermountSecureComputing\DogpayInfoForWoocommerce\Controller\DogpayWebhookController::class, 'handle'],
                'permission_callback' => '__return_true',
            ]);
        });

        
        add_action('admin_post_dogpay_start_auth', function () {
            $auth_url = \VermountSecureComputing\DogpayInfoForWoocommerce\Helper\DogpayHelper::build_authorization_url();
            wp_redirect($auth_url);
            exit;
        });

        add_action('woocommerce_thankyou', function ($order_id) {
            if (isset($_GET['dogpay_redirect'])) {
                $target = esc_url_raw($_GET['dogpay_redirect']);
                echo "<script>window.location.href = '{$target}';</script>";
            }
        });

        add_action('woocommerce_order_details_after_order_table', function($order) {
            // Only show if this is a DogPay order
            if ($order->get_payment_method() !== 'dogpay') {
                return;
            }
        
            $txid     = $order->get_meta('_dogpay_txid');
            $amount   = $order->get_meta('_dogpay_received_amount');
            $currency = $order->get_meta('_dogpay_coin');
        
            if (!$txid || !$amount || !$currency) {
                return; // Don't show if missing
            }
        
            echo '<section class="woocommerce-order-details dogpay-order-details" style="margin-top:2em">';
            echo '<h2>DogPay Transaction Details</h2>';
            echo '<ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details">';
            echo '<li class="order">Transaction ID: <strong style="word-break: break-all;">' . esc_html($txid) . '</strong></li>';
            echo '<li class="order">Amount Received: <strong>' . esc_html($amount) . ' ' . esc_html($currency) . '</strong></li>';
            echo '</ul>';
            echo '</section>';
        });

        add_filter('woocommerce_checkout_update_order_id', function ($order_id) {
            if (!$order_id) return 0;
        
            $order = wc_get_order($order_id);
            if ($order && $order->get_status() === 'pending') {
                $txid = $order->get_meta('_dogpay_txid');
                if (!empty($txid)) {
                    error_log("[DogPay] Forcing new order creation because order #{$order_id} already has TXID: {$txid}");
                    return 0; // Forces WC to create new order
                }
            }
        
            return $order_id;
        });
        
        add_filter('woocommerce_get_settings_pages', function($settings) {
            require_once __DIR__ . '/Admin/DogpayGlobalSettings.php';
            $settings[] = new \VermountSecureComputing\DogpayInfoForWoocommerce\Admin\DogpayGlobalSettings();
            return $settings;
        });

        add_action('woocommerce_admin_order_data_after_order_details', function($order) {
            $txid     = $order->get_meta('_dogpay_txid');
            $amount   = $order->get_meta('_dogpay_received_amount');
            $currency = $order->get_meta('_dogpay_coin');
        
            if ($txid && $amount && $currency) {
                echo '<div class="order_data_column">';
                echo '<h4>DogPay Transaction</h4>';
                echo '<p><strong>TXID:</strong> ' . esc_html($txid) . '</p>';
                echo '<p><strong>Amount:</strong> ' . esc_html($amount . ' ' . $currency) . '</p>';
                echo '</div>';
            }
        });
        
    }

    public static function handle_webhook() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            status_header(405); // Method Not Allowed
            exit;
        }
    
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
    
        if (empty($data)) {
            error_log('[DogPay Webhook] Invalid JSON');
            status_header(400);
            exit;
        }
    
        // Example processing
        error_log('[DogPay Webhook] Received: ' . print_r($data, true));
    
        // You can process the order, store metadata, etc. here.
        // For example:
        if (!empty($data['order_id']) && !empty($data['status'])) {
            $order_id = intval($data['order_id']);
            $status   = sanitize_text_field($data['status']);
    
            if ($order = wc_get_order($order_id)) {
                if ($status === 'paid') {
                    $order->payment_complete();
                    $order->add_order_note('Payment confirmed via DogPay webhook.');
                }
            }
        }
    
        status_header(200);
        echo json_encode(['success' => true]);
        exit;
    }    
}

