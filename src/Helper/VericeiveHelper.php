<?php

namespace VermountSecureComputing\VericeiveForWoocommerce\Helper;

class VericeiveHelper {
	/** Returns the webhook secret, creating one if none is saved. */
	public static function ensure_webhook_secret(): string {
		$secret = trim((string) get_option('vericeive_webhook_secret', ''));
		if ($secret === '') {
			$secret = bin2hex(random_bytes(16));
			update_option('vericeive_webhook_secret', $secret);
			// Vericeive doesn't know this secret until the store connects or tests the connection
			update_option('vericeive_webhook_verified', 0);
		}
		return $secret;
	}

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
		//    Make sure you have a matching register_rest_route('vericeive/v1', '/webhook', ...) elsewhere.
		$webhook = home_url('/?wc-api=vericeive_webhook');

		// 3) Redirect back to the WC settings tab with a nonce the settings page will verify
		$return_nonce = wp_create_nonce('vericeive_connect_return');
		$redirect_url = add_query_arg(
			['_wpnonce' => $return_nonce],
			admin_url('admin.php?page=wc-settings&tab=vericeive_settings')
		);

		// 4) Ensure we have a webhook secret (only generate if empty)
		$webhook_secret = self::ensure_webhook_secret();

		$store_id = get_option('vericeive_store_id', ''); 

		$site_host = wp_parse_url(home_url(), PHP_URL_HOST);

		// 5) Use configured Vericeive server base (fallback to production)
		if (in_array($site_host, ['dogpaytest.local', 'localhost', '127.0.0.1'], true)) {
            $server_url = 'http://localhost:3000';
        } else {
            $server_url = 'https://dogpay.mom';
        }

        $server_url = rtrim($server_url, '/');
		// 6) Build request payload
		$payload = [
			'email'          => $email,
			'store_id'		 => $store_id, 
			'webhook'        => esc_url_raw($webhook),
			'webhook_secret' => $webhook_secret,
			'redirect_url'   => esc_url_raw($redirect_url),
			'site'			 => 'vericeive',
			// Optional but often useful context for your backend:
			// 'site_url'       => site_url(),
			// 'site_name'      => get_bloginfo('name'),
			// 'plugin'         => 'vericeive-info-for-woocommerce',
		];

		echo "<p style='font-family:monospace;color:green;'>Attempting POST to: " . esc_html($api_base . '/plugin/start-auth') . "</p>";

		// 7) POST to Vericeive start-auth
		$response = wp_remote_post($server_url . '/plugin/start-auth', [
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

		// 8) Return Vericeive's auth URL
		// return esc_url($data['auth_url']);
		return $data['auth_url']; 
	}
}
