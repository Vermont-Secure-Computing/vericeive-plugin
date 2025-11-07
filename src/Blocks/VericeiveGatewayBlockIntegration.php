<?php

namespace VermountSecureComputing\VericeiveForWoocommerce\Blocks;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

class VericeiveGatewayBlockIntegration extends AbstractPaymentMethodType {
    protected $name = 'vericeive'; // must match your gateway ID

    public function initialize() {
        
        // Resolve plugin root & main file from /src/Blocks
        $plugin_root = dirname(__DIR__, 2); // /wp-content/plugins/vericeive-for-woocommerce
        $plugin_file = $plugin_root . '/vericeive-for-woocommerce.php';
    
        $build_file  = $plugin_root . '/build/vericeive-block.build.js';
        $src         = plugins_url('build/vericeive-block.build.js', $plugin_file);
        $version     = file_exists($build_file) ? filemtime($build_file) : time(); // fallback avoids warnings
    
        wp_register_script(
            'vericeive-block-js',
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
    
        wp_localize_script('vericeive-block-js', 'VericeiveBlockData', [
            'logoUrl' => plugins_url('assets/images/logo.svg', $plugin_file),
        ]);
    
        wp_add_inline_script('vericeive-block-js', 'console.log("[Vericeive] script registered via Blocks asset API");', 'before');
    }

    public function is_active() {
        // Ask WooCommerce which gateways are actually available right now
        if ( function_exists('wc') && wc()->payment_gateways() ) {
            $gateways = wc()->payment_gateways()->get_available_payment_gateways();
            $active = isset($gateways['vericeive']) && $gateways['vericeive']->is_available();
            return $active;
        }
        return false;
    }
    

    public function get_payment_method_script_handles() {
        return ['vericeive-block-js']; // must match the handle used in register/enqueue
    }

    public function get_payment_method_data() {
        return [
            'title' => 'Vericeive (Crypto)',
            'supports' => [
                'products' => true,
            ],
        ];
    }    
}



