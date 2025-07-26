<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Gateway;

if (!class_exists('WC_Payment_Gateway')) {
    return; // Abort loading the class if WooCommerce is not ready
}

use WC_Payment_Gateway;

class DogpayGateway extends WC_Payment_Gateway {

    public function __construct() {
        $this->id = 'dogpay';
        $this->method_title = 'DogPay';
        $this->method_description = 'Accept crypto payments through DogPay (BTC, BCH, LTC, DOGE, ETH, XMR, USDT)';
        $this->has_fields = false;
        $this->supports = [ 'products' ];

        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title');
        $this->enabled = $this->get_option('enabled');
        

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields() {
        $this->form_fields = [
            'enabled' => [
                'title' => 'Enable/Disable',
                'label' => 'Enable DogPay Payment',
                'type' => 'checkbox',
                'default' => 'no',
            ],
            'title' => [
                'title' => 'Title',
                'type' => 'text',
                'default' => 'Cryptocurrency via DogPay',
            ],
        ];
    }

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url($order),
        ];
    }

    public function is_available() {
        error_log('[DogPay] is_available check: ' . $this->enabled);
        return true;
    }
}
