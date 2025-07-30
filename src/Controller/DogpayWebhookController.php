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

		// Webhook test
		$data = $request->get_json_params();
		if (isset($data['test']) && $data['test'] === true) {
			return new \WP_REST_Response(['success' => true, 'message' => 'Webhook verified'], 200);
		}
	
		// Extract payload
		$data = $request->get_json_params();
	
		if (!isset($data['order_id']) || !isset($data['status'])) {
			return new \WP_REST_Response(['error' => 'Missing order_id or status'], 400);
		}
	
		$order_id = intval($data['order_id']);
		$status   = sanitize_text_field($data['status']); // e.g. "confirmed", "expired", etc.
	
		$order = wc_get_order($order_id);
		if (!$order) {
			return new \WP_REST_Response(['error' => 'Order not found'], 404);
		}
	
		// Process status
		switch ($status) {
			case 'confirmed':
			case 'paid':
				if ($order->get_status() === 'pending') {
					$order->payment_complete(); // sets status to 'processing' or 'completed'
					$order->add_order_note('DogPay: Payment confirmed via webhook.');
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
