<?php

namespace VermountSecureComputing\VericeiveForWoocommerce\Controller;

defined('ABSPATH') || exit;

class VericeiveWebhookController {

    public static function handle($request = null) {

        // Determine input source safely
        $headers = [];
        $data    = [];

        if ($request instanceof \WP_REST_Request) {
            // REST route call
            $headers = $request->get_headers();
            $data    = $request->get_json_params();
        } else {
            // Legacy WooCommerce ?wc-api=vericeive_webhook call
            if (function_exists('getallheaders')) {
                $headers = getallheaders();
            }
            $raw  = file_get_contents('php://input');
            $data = json_decode($raw, true);
        }

        // --- Validate webhook secret ---
        // Safely extract possible secrets from $_SERVER with unslash and sanitization first.
        $server_veri = '';
        $server_dog  = '';

        if ( isset( $_SERVER['HTTP_X_VERICEIVE_SECRET'] ) ) {
            $server_veri = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_VERICEIVE_SECRET'] ) );
        }

        if ( isset( $_SERVER['HTTP_X_DOGPAY_SECRET'] ) ) {
            $server_dog = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_DOGPAY_SECRET'] ) );
        }

        // Now check the same keys in REST headers (these are already strings).
        $raw_veri = isset( $headers['x-vericeive-secret'] ) ? sanitize_text_field( $headers['x-vericeive-secret'] ) :
                    ( isset( $headers['X-Vericeive-Secret'] ) ? sanitize_text_field( $headers['X-Vericeive-Secret'] ) : $server_veri );

        $raw_dog  = isset( $headers['x-dogpay-secret'] ) ? sanitize_text_field( $headers['x-dogpay-secret'] ) :
                    ( isset( $headers['X-DogPay-Secret'] ) ? sanitize_text_field( $headers['X-DogPay-Secret'] ) : $server_dog );

        // Pick whichever secret header is present.
        $received = $raw_veri ?: $raw_dog;

        // Load stored option (sanitized just in case)
        $stored = sanitize_text_field( get_option( 'vericeive_webhook_secret' ) );

        // Without a stored secret we can't tell who is calling, so refuse
        if ( $stored === '' ) {
            wp_send_json( [ 'error' => 'Webhook secret not configured' ], 403 );
        }

        // Timing-safe compare
        if ( ! hash_equals( $stored, $received ) ) {
            wp_send_json( [ 'error' => 'Invalid webhook secret' ], 403 );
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
        $logger->info('Vericeive webhook: ' . json_encode($data), ['source' => 'vericeive_webhook']);

        // --- Update order metadata ---
        if ($order->get_status() === 'pending') {
            $order->update_status('on-hold', 'Vericeive: TXID received, awaiting blockchain confirmation.');
        }

        if ($txid) $order->update_meta_data('_vericeive_txid', $txid);
        if ($amount) $order->update_meta_data('_vericeive_received_amount', $amount);
        if ($currency) $order->update_meta_data('_vericeive_coin', $currency);

        // --- Handle status transitions ---
        switch ($status) {
            case 'paid':
            case 'confirmed':
                if (in_array($order->get_status(), ['pending', 'on-hold'], true)) {
                    $order->set_transaction_id($txid ?: '');
                    $order->payment_complete();

                    if ($order->needs_processing()) {
                        $order->update_status('processing', 'Vericeive: Payment confirmed (physical product).');
                    } else {
                        $order->update_status('completed', 'Vericeive: Payment confirmed (digital product).');
                    }
                }
                break;

            case 'expired':
                $order->update_status('cancelled', 'Vericeive: Payment expired.');
                break;

            case 'underpaid':
                $order->add_order_note('Vericeive: Payment received but underpaid.');
                break;

            case 'overpaid':
                $order->add_order_note('Vericeive: Payment received and overpaid.');
                break;

            default:
                $order->add_order_note("Vericeive: Unknown payment status '{$status}'");
        }

        $order->save();

        wp_send_json(['success' => true]);
    }
}
