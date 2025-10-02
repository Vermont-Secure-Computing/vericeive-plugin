<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Controller;

defined('ABSPATH') || exit;

class DogpayWebhookController {
	public static function handle(\WP_REST_Request $request) {
		// Log incoming request for debugging
		error_log('[DogPay] Webhook triggered: ' . json_encode($request->get_json_params()));
	
		// Validate webhook secret
		$secret   = get_option('dogpay_webhook_secret');
		$received = $request->get_header('x-dogpay-secret');
	
		if ($secret && $received !== $secret) {
			return new \WP_REST_Response(['error' => 'Invalid webhook secret'], 403);
		}

		// Parse JSON payload
		$data = $request->get_json_params();

		// TEST HANDLER
		if (isset($data['test']) && $data['test'] === true) {
			return new \WP_REST_Response([
				'success' => true,
				'message' => 'Webhook verified'
			], 200);
		}
	
		// Parse JSON payload
		$data     = $request->get_json_params();
		$order_id = isset($data['order_id']) ? intval($data['order_id']) : 0;
		$status   = isset($data['status']) ? sanitize_text_field($data['status']) : '';
		$txid     = isset($data['txid']) ? sanitize_text_field($data['txid']) : '';
		$amount   = isset($data['amountPaid']) ? sanitize_text_field($data['amountPaid']) : '';
		$currency = isset($data['currency']) ? sanitize_text_field($data['currency']) : '';
	
		if (!$order_id || !$status) {
			return new \WP_REST_Response(['error' => 'Missing order_id or status'], 400);
		}
	
		$order = wc_get_order($order_id);
		if (!$order) {
			return new \WP_REST_Response(['error' => 'Order not found'], 404);
		}

		if ($order->get_status() === 'pending') {
			$order->update_status('on-hold', 'DogPay: TXID received, awaiting blockchain confirmation.');
		}		
	
		// Save transaction info if available
		if ($txid && $amount && $currency) {
			$order->update_meta_data('_dogpay_txid', $txid);
			$order->update_meta_data('_dogpay_received_amount', $amount);
			$order->update_meta_data('_dogpay_coin', $currency);
			$order->add_order_note("DogPay webhook: Received $amount $currency\nTXID: $txid");
			$order->save();
		}
	
		// Handle status
		switch ($status) {
			case 'confirmed':
			case 'paid':
				if (in_array($order->get_status(), ['pending', 'on-hold'], true)) {
					if ($order->needs_processing()) {
						$order->set_transaction_id($txid ?: '');
						$order->payment_complete();
						$order->update_status('processing', 'DogPay: Payment confirmed via webhook (physical product).');
					} else {
						$order->set_transaction_id($txid ?: '');
						$order->payment_complete();
						$order->update_status('completed', 'DogPay: Payment confirmed via webhook (digital product).');
					}
				}
				break;
	
			case 'expired':
				if ($order->get_status() === 'pending') {
					$order->update_status('cancelled', 'DogPay: Payment expired.');
				}
				break;
	
			case 'underpaid':
				$order->add_order_note('DogPay: Payment received but underpaid.');
				break;
	
			case 'overpaid':
				$order->add_order_note('DogPay: Payment received and overpaid.');
				break;
	
			default:
				$order->add_order_note("DogPay: Unknown payment status: {$status}");
		}
	
		return new \WP_REST_Response(['success' => true], 200);
	}	
}
