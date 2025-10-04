<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use VermountSecureComputing\DogpayInfoForWoocommerce\Blocks\DogpayGatewayBlockIntegration;
use VermountSecureComputing\DogpayInfoForWoocommerce\Gateway\DogpayGateway;

class Init {
    public static function register() {
        error_log(">>> Init::register firing");

        // Load translations
        add_action('init', function () {
            load_plugin_textdomain(
                'dogpay-info-for-woocommerce',
                false,
                dirname(plugin_basename(__DIR__ . '/../dogpay-info-for-woocommerce.php')) . '/languages'
            );
        });

        // Classic gateway
        add_filter('woocommerce_payment_gateways', function ($gateways) {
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
            }
        });

        // Webhook (legacy wc-api)
        add_action('woocommerce_api_dogpay_webhook', [self::class, 'handle_webhook']);

        // REST API webhook
        add_action('rest_api_init', function () {
            require_once __DIR__ . '/Controller/DogpayWebhookController.php';
            register_rest_route('dogpay/v1', '/webhook', [
                'methods'             => 'POST',
                'callback'            => [\VermountSecureComputing\DogpayInfoForWoocommerce\Controller\DogpayWebhookController::class, 'handle'],
                'permission_callback' => '__return_true',
            ]);
        });

        // Start OAuth flow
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

        // Register WooCommerce settings page (only when WC loads its settings)
        add_filter('woocommerce_get_settings_pages', function ($settings) {
            require_once __DIR__ . '/Admin/DogpayGlobalSettings.php';
            $settings[] = new \VermountSecureComputing\DogpayInfoForWoocommerce\Admin\DogpayGlobalSettings();
            return $settings;
        });

        // Hook "Test Connection" handler globally
        add_action('admin_post_dogpay_test_connection', function () {
            if ( ! class_exists(\VermountSecureComputing\DogpayInfoForWoocommerce\Admin\DogpayHandlers::class) ) {
                require_once __DIR__ . '/Admin/DogpayGlobalSettings.php';
            }
            \VermountSecureComputing\DogpayInfoForWoocommerce\Admin\DogpayHandlers::handle_test_connection();
        });
    }

    public static function handle_webhook() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            status_header(405);
            exit;
        }

        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (empty($data)) {
            error_log('[DogPay Webhook] Invalid JSON');
            status_header(400);
            exit;
        }

        error_log('[DogPay Webhook] Received: ' . print_r($data, true));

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
