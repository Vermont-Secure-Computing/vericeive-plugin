<?php

use PHPUnit\Framework\TestCase;
use VermountSecureComputing\DogpayInfoForWoocommerce\Helper\DogpayHelper;

class DogpayHelperTest extends TestCase {

	public function setUp(): void {
		parent::setUp();

		// Ensure no old webhook secret interferes
		delete_option('dogpay_webhook_secret');
	}

	public function test_build_authorization_url_returns_valid_url_on_success() {
		// Mock wp_remote_post to return a fake auth_url
		add_filter('pre_http_request', function($preempt, $parsed_args, $url) {
			if (strpos($url, 'plugin/start-auth') !== false) {
				return [
					'response' => ['code' => 200],
					'body'     => json_encode(['auth_url' => 'https://dogpay.info/authorize/fake-token'])
				];
			}
			return false;
		}, 10, 3);

		$url = DogpayHelper::build_authorization_url();

		$this->assertStringStartsWith('https://dogpay.info/authorize/', $url);
	}

	public function test_build_authorization_url_returns_hash_on_error() {
		// Simulate a WP_Error
		add_filter('pre_http_request', function() {
			return new WP_Error('http_error', 'Connection failed');
		});

		$url = DogpayHelper::build_authorization_url();

		$this->assertSame('#', $url);
	}

	public function test_webhook_secret_is_saved_if_missing() {
		// Delete webhook secret to simulate a fresh state
		delete_option('dogpay_webhook_secret');

		// Use mock response
		add_filter('pre_http_request', function() {
			return [
				'response' => ['code' => 200],
				'body'     => json_encode(['auth_url' => 'https://dogpay.info/authorize/fake-token'])
			];
		});

		$this->assertEmpty(get_option('dogpay_webhook_secret'));

		DogpayHelper::build_authorization_url();

		$this->assertNotEmpty(get_option('dogpay_webhook_secret'));
	}
}

