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
    
        return $available;
    }
    

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        $logger  = wc_get_logger();
        $context = ['source' => 'dogpay'];
    
        $api_key   = get_option('dogpay_api_key');
        $store_id  = get_option('dogpay_store_id');
        $amount    = $order->get_total();
        $currency  = $order->get_currency();
        $redirect  = $this->get_return_url($order);
    
        
        $server_url = untrailingslashit(get_option('dogpay_server_url', ''));
        if (empty($server_url)) {
            $server_url = 'https://dogpay.mom';
        }
    
        $api_url = $server_url . '/plugin/create-payment';
        $logger->info("DogPay process_payment() started for Order {$order_id}", $context);
        $logger->info("DogPay API URL: {$api_url}", $context);
    
        // Prepare and send request
        $response = wp_remote_post($api_url, [
            'headers' => [
                'Content-Type'  => 'application/json',
                'x-api-key'     => $api_key,
            ],
            'body'    => wp_json_encode([
                'store_id'     => $store_id,
                'amount'       => $amount,
                'currency'     => $currency,
                'order_id'     => (string) $order->get_id(),
                'redirect_url' => $redirect,
            ]),
            'timeout' => 15,
        ]);
    
        // Handle connection error
        if (is_wp_error($response)) {
            $logger->error('DogPay WP_Error: ' . $response->get_error_message(), $context);
            wc_add_notice(__('DogPay Error: Unable to connect to server.', 'dogpay-info-for-woocommerce'), 'error');
            return ['result' => 'fail'];
        }
    
        // Handle invalid response
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $logger->info("DogPay Response Code: {$code}", $context);
    
        if ($code !== 200 || !isset($body['payment_url'])) {
            wc_add_notice(__('DogPay Error: Invalid response from payment server.', 'dogpay-info-for-woocommerce'), 'error');
            return ['result' => 'fail'];
        }

        // after you get the $body with payment_url or… better… after you receive the txid:
        if ( isset($body['txid']) ) {
            $order->update_meta_data( 'dogpay_txid', sanitize_text_field($body['txid']) );
            $order->save_meta_data();
        }
    
        // Update order status
        $order->update_status('pending', __('Waiting for DogPay payment.', 'dogpay-info-for-woocommerce'));
        wc_add_notice(__('You will now be redirected to DogPay to complete your payment.', 'dogpay-info-for-woocommerce'), 'notice');

    
        // Redirect with intermediate URL (adds security nonce)
        $intermediate_url = add_query_arg([
            'dogpay_redirect' => rawurlencode($body['payment_url']),
            '_wpnonce'        => wp_create_nonce('dogpay_redirect_nonce'),
        ], $redirect);
    
        $logger->info("DogPay redirecting to: {$intermediate_url}", $context);
    
        return [
            'result'   => 'success',
            'redirect' => $intermediate_url,
        ];
    }    
}
