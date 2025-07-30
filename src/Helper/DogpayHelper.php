<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Helper;

class DogpayHelper {
	public static function build_authorization_url(): string {
		$admin_users = get_users([
			'role'    => 'administrator',
			'orderby' => 'ID', // Or 'registered' if you prefer
			'order'   => 'DESC',
			'number'  => 1,
		]);
		$email = !empty($admin_users) ? $admin_users[0]->user_email : get_bloginfo('admin_email');
		$webhook       = home_url('/wp-json/dogpay/v1/webhook');
		$redirect_url  = admin_url('admin.php?page=wc-settings&tab=dogpay_settings'); 

		$webhook_secret = get_option('dogpay_webhook_secret');
		if (empty($webhook_secret)) {
			$webhook_secret = bin2hex(random_bytes(16));
			update_option('dogpay_webhook_secret', $webhook_secret);
		}

		// Step 1: POST to DogPay
		$response = wp_remote_post('http://localhost:3000/plugin/start-auth', [
			'headers' => ['Content-Type' => 'application/json'],
			'timeout' => 10,
			'body'    => json_encode([
				'email'          => $email,
				'webhook'        => $webhook,
				'webhook_secret' => $webhook_secret,
				'redirect_url'   => $redirect_url,
			]),
		]);

		if (is_wp_error($response)) return '#';
		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (!isset($data['auth_url'])) return '#';

		// Step 2: Redirect to DogPay's auth URL
		return esc_url($data['auth_url']);
	}
}

