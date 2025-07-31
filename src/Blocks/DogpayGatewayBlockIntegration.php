<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Blocks;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

class DogpayGatewayBlockIntegration extends AbstractPaymentMethodType {
    protected $name = 'dogpay'; // must match your gateway ID

    public function initialize() {
        error_log('[DogPay] Block integration initialized.');
    }

    public function is_active() {
        error_log('[DogPay] Block is_active check: yes');
        return true;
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



