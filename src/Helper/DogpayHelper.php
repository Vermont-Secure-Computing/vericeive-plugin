<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Helper;

class DogpayHelper {
	public static function build_authorization_url(): string {
		$email   = get_bloginfo('admin_email');
		$webhook = home_url('/wp-json/dogpay/v1/webhook');
		$redirect = admin_url('admin.php?page=dogpay_settings');

		// Generate webhook secret if not exists
		$webhook_secret = get_option('dogpay_webhook_secret');
		if (empty($webhook_secret)) {
			$webhook_secret = bin2hex(random_bytes(16));
			update_option('dogpay_webhook_secret', $webhook_secret);
		}

		return 'https://dogpay.info/oauth/authorize?' . http_build_query([
			'email'          => $email,
			'webhook'        => $webhook,
			'webhook_secret' => $webhook_secret,
			'redirect_url'   => $redirect,
		]);
	}
}
