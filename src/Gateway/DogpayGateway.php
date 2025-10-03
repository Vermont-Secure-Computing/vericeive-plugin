<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Gateway;

if (!class_exists('WC_Payment_Gateway')) {
    return;
}

use WC_Payment_Gateway;

class DogpayGateway extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'dogpay';
        $this->method_title       = 'DogPay';
        $this->method_description = 'Accept crypto payments through DogPay (BTC, BCH, LTC, DOGE, ETH, XMR, USDT)';
        $this->has_fields         = false;
        $this->supports           = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->title   = $this->get_option('title');
        $this->enabled = $this->get_option('enabled');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields() {
        $this->form_fields = [
            'enabled' => [
                'title'   => 'Enable/Disable',
                'label'   => 'Enable DogPay Payment',
                'type'    => 'checkbox',
                'default' => 'no',
            ],
            'title' => [
                'title'   => 'Title',
                'type'    => 'text',
                'default' => 'Cryptocurrency via DogPay',
            ],
        ];
    }

    public function is_available() {
        $enabled = $this->enabled === 'yes';
        $has_config = get_option('dogpay_api_key') && get_option('dogpay_store_id');
        $available = $enabled && $has_config;
    
        // error_log('[DogPay] is_available: ' . ($available ? 'true' : 'false'));
    
        return $available;
    }
    

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);

        $api_key   = get_option('dogpay_api_key');
        $store_id  = get_option('dogpay_store_id');
        $amount    = $order->get_total();
        $currency  = $order->get_currency();
        $redirect  = $this->get_return_url($order);

        $response = wp_remote_post('http://localhost:3000/plugin/create-payment', [
            'headers' => [
                'Content-Type'  => 'application/json',
                'x-api-key' => $api_key,
            ],
            'body' => json_encode([
                'store_id'     => $store_id,
                'amount'       => $amount,
                'currency'     => $currency,
                'order_id'     => (string) $order->get_id(),
                'redirect_url' => $redirect,
            ]),
        ]);

        if (is_wp_error($response)) {
            wc_add_notice(__('DogPay Error: Unable to connect.', 'dogpay-info-for-woocommerce'), 'error');
            error_log('[DogPay] WP Error: ' . $response->get_error_message());
            return ['result' => 'fail'];
        }

        

        $body = json_decode(wp_remote_retrieve_body($response), true);
        error_log(">>> handle_test_connection fired: " . print_r($body, true));
        if (!isset($body['payment_url'])) {
            wc_add_notice(__('DogPay Error: Invalid response.', 'dogpay-info-for-woocommerce'), 'error');
            error_log('[DogPay] Invalid Response: ' . wp_remote_retrieve_body($response));
            return ['result' => 'fail'];
        }

        // Set status and return redirect
        $order->update_status('pending', __('Waiting for DogPay payment.', 'dogpay-info-for-woocommerce'));

        // Add a front-end notice for the customer
        wc_add_notice(__('You will now be redirected to DogPay to complete your payment.', 'dogpay-info-for-woocommerce'), 'notice');


        // $intermediate_url = add_query_arg([
        //     'dogpay_redirect' => urlencode($body['payment_url']),
        // ], $this->get_return_url($order));
        
        return [
            'result'   => 'success',
            'redirect' => $body['payment_url'],
        ];
        
    }
}
