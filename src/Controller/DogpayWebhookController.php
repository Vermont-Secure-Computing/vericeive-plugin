<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Controller;

defined('ABSPATH') || exit;

class DogpayWebhookController {

    public static function handle($request = null) {

        // Determine input source safely
        $headers = [];
        $data    = [];

        if ($request instanceof \WP_REST_Request) {
            // REST route call
            $headers = $request->get_headers();
            $data    = $request->get_json_params();
        } else {
            // Legacy WooCommerce ?wc-api=dogpay_webhook call
            if (function_exists('getallheaders')) {
                $headers = getallheaders();
            }
            $raw  = file_get_contents('php://input');
            $data = json_decode($raw, true);
        }

        // --- Validate webhook secret ---
        $secret   = get_option('dogpay_webhook_secret');
        $received = $headers['x-dogpay-secret'] ?? ($headers['X-Dogpay-Secret'] ?? '');

        if ($secret && $received !== $secret) {
            status_header(403);
            echo json_encode(['error' => 'Invalid webhook secret']);
            exit;
        }

        // --- Handle test ping ---
        if (!empty($data['test'])) {
            wp_send_json(['success' => true, 'message' => 'Webhook verified']);
        }

        // --- Extract payload ---
        $order_id = intval($data['order_id'] ?? 0);
        $status   = sanitize_text_field($data['status'] ?? '');
        $txid     = sanitize_text_field($data['txid'] ?? '');
        $amount   = sanitize_text_field($data['amountPaid'] ?? '');
        $currency = sanitize_text_field($data['currency'] ?? '');

        if (!$order_id || !$status) {
            status_header(400);
            echo json_encode(['error' => 'Missing order_id or status']);
            exit;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            status_header(404);
            echo json_encode(['error' => 'Order not found']);
            exit;
        }

        // --- Log for debugging ---
        $logger = wc_get_logger();
        $logger->info('DogPay webhook: ' . json_encode($data), ['source' => 'dogpay_webhook']);

        // --- Update order metadata ---
        if ($order->get_status() === 'pending') {
            $order->update_status('on-hold', 'DogPay: TXID received, awaiting blockchain confirmation.');
        }

        if ($txid) $order->update_meta_data('_dogpay_txid', $txid);
        if ($amount) $order->update_meta_data('_dogpay_received_amount', $amount);
        if ($currency) $order->update_meta_data('_dogpay_coin', $currency);

        // --- Handle status transitions ---
        switch ($status) {
            case 'paid':
            case 'confirmed':
                if (in_array($order->get_status(), ['pending', 'on-hold'], true)) {
                    $order->set_transaction_id($txid ?: '');
                    $order->payment_complete();

                    if ($order->needs_processing()) {
                        $order->update_status('processing', 'DogPay: Payment confirmed (physical product).');
                    } else {
                        $order->update_status('completed', 'DogPay: Payment confirmed (digital product).');
                    }
                }
                break;

            case 'expired':
                $order->update_status('cancelled', 'DogPay: Payment expired.');
                break;

            case 'underpaid':
                $order->add_order_note('DogPay: Payment received but underpaid.');
                break;

            case 'overpaid':
                $order->add_order_note('DogPay: Payment received and overpaid.');
                break;

            default:
                $order->add_order_note("DogPay: Unknown payment status '{$status}'");
        }

        $order->save();

        wp_send_json(['success' => true]);
    }
}
