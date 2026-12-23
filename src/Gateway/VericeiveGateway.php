<?php

namespace VermountSecureComputing\VericeiveForWoocommerce\Gateway;

if (!class_exists('WC_Payment_Gateway')) {
    return;
}

use WC_Payment_Gateway;

class VericeiveGateway extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'vericeive';
        $this->method_title       = 'Vericeive';
        $this->method_description = 'Accept crypto payments through Vericeive (BTC, BCH, LTC, DOGE, ETH, XMR, USDT)';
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
                'label'   => 'Enable Vericeive Payment',
                'type'    => 'checkbox',
                'default' => 'no',
            ],
            'title' => [
                'title'   => 'Title',
                'type'    => 'text',
                'default' => 'Cryptocurrency via Vericeive',
            ],
        ];
    }

    public function is_available() {
        $enabled = $this->enabled === 'yes';
        // Without a webhook secret, payments could never be confirmed
        $has_config = get_option('vericeive_api_key') && get_option('vericeive_store_id') && get_option('vericeive_webhook_secret');
        $available = $enabled && $has_config;
    
        return $available;
    }
    

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        $logger  = wc_get_logger();
        $context = ['source' => 'vericeive'];
    
        $api_key   = get_option('vericeive_api_key');
        $store_id  = get_option('vericeive_store_id');
        $amount    = $order->get_total();
        $currency  = $order->get_currency();
        $redirect  = $this->get_return_url($order);
    
        
        $site_host = wp_parse_url(home_url(), PHP_URL_HOST);

        if (in_array($site_host, ['dogpaytest.local', 'localhost', '127.0.0.1'], true)) {
            $server_url = 'http://localhost:3000';
        } else {
            $server_url = 'https://dogpay.mom';
        }

        $server_url = rtrim($server_url, '/');
    
        $api_url = $server_url . '/plugin/create-payment';
        $logger->info("Vericeive process_payment() started for Order {$order_id}", $context);
        $logger->info("Vericeive API URL: {$api_url}", $context);
    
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
                'site'			 => 'vericeive',
            ]),
            'timeout' => 15,
        ]);
    
        // Handle connection error
        if (is_wp_error($response)) {
            $logger->error('Vericeive WP_Error: ' . $response->get_error_message(), $context);
            wc_add_notice(__('Vericeive Error: Unable to connect to server.', 'vericeive-for-woocommerce'), 'error');
            return ['result' => 'fail'];
        }
    
        // Handle invalid response
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $logger->info("Vericeive Response Code: {$code}", $context);
    
        if ($code !== 200 || !isset($body['payment_url'])) {
            wc_add_notice(__('Vericeive Error: Invalid response from payment server.', 'vericeive-for-woocommerce'), 'error');
            return ['result' => 'fail'];
        }

        // after you get the $body with payment_url or… better… after you receive the txid:
        if ( isset($body['txid']) ) {
            $order->update_meta_data( 'vericeive_txid', sanitize_text_field($body['txid']) );
            $order->save_meta_data();
        }
    
        // Update order status
        $order->update_status('pending', __('Waiting for Vericeive payment.', 'vericeive-for-woocommerce'));
        wc_add_notice(__('You will now be redirected to Vericeive to complete your payment.', 'vericeive-for-woocommerce'), 'notice');

    
        // Redirect with intermediate URL (adds security nonce)
        $intermediate_url = add_query_arg([
            'vericeive_redirect' => rawurlencode($body['payment_url']),
            '_wpnonce'        => wp_create_nonce('vericeive_redirect_nonce'),
        ], $redirect);
    
        $logger->info("Vericeive redirecting to: {$intermediate_url}", $context);
    
        return [
            'result'   => 'success',
            'redirect' => $intermediate_url,
        ];
    }    
}
