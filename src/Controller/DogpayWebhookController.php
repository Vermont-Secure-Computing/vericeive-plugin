<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Controller;

defined('ABSPATH') || exit;

class DogpayWebhookController {
	public static function handle(\WP_REST_Request $request) {
		// Optional: log raw request
		error_log('[DogPay] Webhook triggered: ' . json_encode($request->get_json_params()));

		// You can validate the webhook secret here
		$secret = get_option('dogpay_webhook_secret');
		$received = $request->get_header('x-dogpay-secret');

		if ($secret && $received !== $secret) {
			return new \WP_REST_Response(['error' => 'Invalid webhook secret'], 403);
		}

		// Process the webhook (you may want to add more handling logic)
		return new \WP_REST_Response(['status' => 'ok'], 200);
	}
}
