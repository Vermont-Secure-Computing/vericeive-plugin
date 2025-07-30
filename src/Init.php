<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use VermountSecureComputing\DogpayInfoForWoocommerce\Blocks\DogpayGatewayBlockIntegration;
use VermountSecureComputing\DogpayInfoForWoocommerce\Gateway\DogpayGateway;

class Init {
    public static function register() {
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
        add_action('enqueue_block_assets', function () {
            if (is_checkout()) {
                wp_enqueue_script(
                    'dogpay-block-js',
                    plugins_url('build/dogpay-block.build.js', __DIR__ . '/../dogpay-info-for-woocommerce.php'),
                    ['wp-element', 'wc-blocks-checkout'],
                    '1.0',
                    true
                );
        
                wp_localize_script('dogpay-block-js', 'DogPayBlockData', [
                    'logoUrl' => plugins_url('assets/images/logo.svg', __DIR__ . '/../dogpay-info-for-woocommerce.php'),
                ]);
        
                error_log('[DogPay] Script enqueued via enqueue_block_assets');
                error_log('[DogPay] Enqueueing: ' . plugins_url('build/dogpay-block.build.js', __DIR__ . '/../dogpay-info-for-woocommerce.php'));
            }
        });        

        add_action('woocommerce_api_dogpay_webhook', [self::class, 'handle_webhook']);

        // Use type="module"
        add_filter('script_loader_tag', function ($tag, $handle) {
            if ('dogpay-block-js' === $handle) {
                return str_replace('<script ', '<script type="module" ', $tag);
            }
            return $tag;
        }, 10, 2);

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
        
        add_filter('woocommerce_get_settings_pages', function($settings) {
            require_once __DIR__ . '/Admin/DogpayGlobalSettings.php';
            $settings[] = new \VermountSecureComputing\DogpayInfoForWoocommerce\Admin\DogpayGlobalSettings();
            return $settings;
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

