<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Helper;

class DogpayHelper {
	public static function build_authorization_url(): string {
		// 1) Resolve admin email (fallback to site admin)
		$admin_users = get_users([
			'role'    => 'administrator',
			'orderby' => 'ID',
			'order'   => 'DESC',
			'number'  => 1,
		]);
		$email = !empty($admin_users) ? $admin_users[0]->user_email : get_bloginfo('admin_email');

		// 2) Use your registered REST route for the webhook endpoint
		//    Make sure you have a matching register_rest_route('dogpay/v1', '/webhook', ...) elsewhere.
		$webhook = rest_url('dogpay/v1/webhook');

		// 3) Redirect back to the WC settings tab with a nonce the settings page will verify
		$return_nonce = wp_create_nonce('dogpay_connect_return');
		$redirect_url = add_query_arg(
			['_wpnonce' => $return_nonce],
			admin_url('admin.php?page=wc-settings&tab=dogpay_settings')
		);

		// 4) Ensure we have a webhook secret (only generate if empty)
		$webhook_secret = get_option('dogpay_webhook_secret', '');
		if ($webhook_secret === '' || $webhook_secret === null) {
			$webhook_secret = bin2hex(random_bytes(16));
			update_option('dogpay_webhook_secret', $webhook_secret);
		}

		$store_id = get_option('dogpay_store_id', ''); 

		// 5) Use configured DogPay server base (fallback to production)
		$api_base = defined('WP_DEBUG') && WP_DEBUG
		? get_option('dogpay_server_url', 'http://localhost:3000')
		: get_option('dogpay_server_url', 'https://dogpay.mom');

		$api_base = rtrim($api_base, '/');

		// 6) Build request payload
		$payload = [
			'email'          => $email,
			'store_id'		 => $store_id, 
			'webhook'        => esc_url_raw($webhook),
			'webhook_secret' => $webhook_secret,
			'redirect_url'   => esc_url_raw($redirect_url),
			// Optional but often useful context for your backend:
			// 'site_url'       => site_url(),
			// 'site_name'      => get_bloginfo('name'),
			// 'plugin'         => 'dogpay-info-for-woocommerce',
		];

		// 7) POST to DogPay start-auth
		$response = wp_remote_post($api_base . '/plugin/start-auth', [
			'headers'     => ['Content-Type' => 'application/json'],
			'timeout'     => 20,
			'body'        => wp_json_encode($payload),
			'data_format' => 'body',
			// If your server is HTTPS with a valid cert, leave sslverify default (true).
			// Only disable for explicit localhost/dev targets (not recommended in prod).
			// 'sslverify'   => (stripos($api_base, 'https://') === 0),
		]);

		if (is_wp_error($response)) {
			return '#';
		}

		$code = wp_remote_retrieve_response_code($response);
		if ($code < 200 || $code >= 300) {
			return '#';
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (!is_array($data) || empty($data['auth_url'])) {
			return '#';
		}

		// 8) Return DogPay's auth URL
		// return esc_url($data['auth_url']);
		return $data['auth_url']; 
	}
}
