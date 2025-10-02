<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Blocks;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

class DogpayGatewayBlockIntegration extends AbstractPaymentMethodType {
    protected $name = 'dogpay'; // must match your gateway ID

    public function initialize() {
        // error_log('[DogPay] Block integration initialized.');
    
        // Resolve plugin root & main file from /src/Blocks
        $plugin_root = dirname(__DIR__, 2); // /wp-content/plugins/dogpay-info-for-woocommerce
        $plugin_file = $plugin_root . '/dogpay-info-for-woocommerce.php';
    
        $build_file  = $plugin_root . '/build/dogpay-block.build.js';
        $src         = plugins_url('build/dogpay-block.build.js', $plugin_file);
        $version     = file_exists($build_file) ? filemtime($build_file) : time(); // fallback avoids warnings
    
        wp_register_script(
            'dogpay-block-js',
            $src,
            [
                'wc-blocks-registry', // critical so wc.wcBlocksRegistry exists first
                'wp-element',
                'wp-i18n',
                'wp-html-entities',
                'wc-settings',
                'wp-hooks',
                'wp-data',
            ],
            $version,
            true
        );
    
        wp_localize_script('dogpay-block-js', 'DogPayBlockData', [
            'logoUrl' => plugins_url('assets/images/logo.svg', $plugin_file),
        ]);
    
        wp_add_inline_script('dogpay-block-js', 'console.log("[DogPay] script registered via Blocks asset API");', 'before');
    }

    public function is_active() {
        // Ask WooCommerce which gateways are actually available right now
        if ( function_exists('wc') && wc()->payment_gateways() ) {
            $gateways = wc()->payment_gateways()->get_available_payment_gateways();
            $active = isset($gateways['dogpay']) && $gateways['dogpay']->is_available();
            // error_log('[DogPay] blocks is_active via gateways: ' . ($active ? 'yes' : 'no'));
            return $active;
        }
        error_log('[DogPay] blocks is_active: gateways not ready');
        return false;
    }
    

    public function get_payment_method_script_handles() {
        return ['dogpay-block-js']; // must match the handle used in register/enqueue
    }

    public function get_payment_method_data() {
        return [
            'title' => 'DogPay (Crypto)',
            'supports' => [
                'products' => true,
            ],
        ];
    }    
}



