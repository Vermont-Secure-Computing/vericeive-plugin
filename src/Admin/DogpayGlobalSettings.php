<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Admin;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Adds a "DogPay Settings" tab under WooCommerce > Settings.
 */
class DogpayGlobalSettings extends \WC_Settings_Page {

	public function __construct() {
		$this->id    = 'dogpay_settings';
		$this->label = __('DogPay Settings', 'dogpay-info-for-woocommerce');

		parent::__construct();

		// Register our custom field type for raw HTML markup.
		add_action('woocommerce_admin_field_dogpay_custom_markup', [$this, 'output_custom_markup_field']);

		// Handle redirect with API key from DogPay
		if (is_admin() && isset($_GET['page'], $_GET['tab']) && $_GET['page'] === 'wc-settings' && $_GET['tab'] === 'dogpay_settings') {

			// Handle success response
			if (isset($_GET['api_key']) && isset($_GET['store_id'])) {
				update_option('dogpay_api_key', sanitize_text_field($_GET['api_key']));
				update_option('dogpay_store_id', sanitize_text_field($_GET['store_id']));
		
				add_action('admin_notices', function () {
					echo '<div class="notice notice-success"><p>' .
						esc_html__('DogPay connected successfully!', 'dogpay-info-for-woocommerce') .
						'</p></div>';
				});
			}
		
			// Handle error response
			if (isset($_GET['error'])) {
				switch ($_GET['error']) {
					case 'missing_key':
						$error_msg = __('You need to purchase an API key to connect DogPay.', 'dogpay-info-for-woocommerce');
						break;
					case 'login_failed':
						$error_msg = __('Login to DogPay failed. Please try again.', 'dogpay-info-for-woocommerce');
						break;
					default:
						$error_msg = __('An unknown error occurred while connecting to DogPay.', 'dogpay-info-for-woocommerce');
						break;
				}				
		
				add_action('admin_notices', function () use ($error_msg) {
					echo '<div class="notice notice-error"><p>' . esc_html($error_msg) . '</p></div>';
				});
			}
		}
		
		

	}

	/**
	 * Output the page.
	 */
	public function output(): void {
		\WC_Admin_Settings::output_fields($this->get_settings());
	}

	/**
	 * Save settings.
	 */
	public function save(): void {
		// Save manually entered webhook secret
		if (isset($_POST['dogpay_webhook_secret'])) {
			$manual_secret = trim(sanitize_text_field($_POST['dogpay_webhook_secret']));
			if (!empty($manual_secret)) {
				update_option('dogpay_manual_webhook_secret', $manual_secret);
				update_option('dogpay_webhook_secret', $manual_secret);
			}
		}

		// Auto-generate secret if none exists
		if (empty(get_option('dogpay_webhook_secret'))) {
			$generated = bin2hex(random_bytes(16));
			update_option('dogpay_webhook_secret', $generated);
		}

		// Proceed with regular WooCommerce save
		\WC_Admin_Settings::save_fields($this->get_settings());
	}

	/**
	 * Return settings array for the (only) section.
	 */
	public function get_settings($current_section = ''): array {
		$webhook_secret = get_option('dogpay_webhook_secret');
		$is_webhook_configured = !empty($webhook_secret);

		$webhook_status = $is_webhook_configured
			? '<mark style="color: green; font-weight: bold;">' . esc_html__('Webhook configured', 'dogpay-info-for-woocommerce') . '</mark>'
			: '<mark style="color: red; font-weight: bold;">' . esc_html__('Webhook not configured', 'dogpay-info-for-woocommerce') . '</mark>';
		$is_connected = get_option('dogpay_api_key') && get_option('dogpay_store_id');
			$connection_status = $is_connected
				? '<mark style="color: green; font-weight: bold;">' . esc_html__('Connected', 'dogpay-info-for-woocommerce') . '</mark>'
				: '<mark style="color: red; font-weight: bold;">' . esc_html__('Not Connected', 'dogpay-info-for-woocommerce') . '</mark>';

		$manual_secret = get_option('dogpay_manual_webhook_secret', '');
		$auto_secret   = get_option('dogpay_webhook_secret', '');
		
		$webhook_secret_field_value = $manual_secret ?: '';
		return [
			// Connection section.
			'dogpay_title_connection' => [
				'title' => __('DogPay Connection', 'dogpay-info-for-woocommerce'),
				'type'  => 'title',
				'desc'  => __('Configure how WooCommerce talks to your DogPay server.', 'dogpay-info-for-woocommerce'),
				'id'    => 'dogpay_connection_section',
			],

			'dogpay_server_url' => [
				'title'       => __('DogPay Server URL', 'dogpay-info-for-woocommerce'),
				'type'        => 'text',
				'id'          => 'dogpay_server_url',
				'default'     => '',
				'placeholder' => 'https://dogpay.info',
				'desc'        => __('The base URL of DogPay server.', 'dogpay-info-for-woocommerce'),
				'desc_tip'    => true,
			],

			'dogpay_api_key' => [
				'title'       => __('API Key', 'dogpay-info-for-woocommerce'),
				'type'        => 'text',
				'id'          => 'dogpay_api_key',
				'default'     => '',
				'desc'        => __('Paste your DogPay API key here.', 'dogpay-info-for-woocommerce'),
				'desc_tip'    => true,
			],

			'dogpay_store_id' => [
				'title'  => __('Store ID', 'dogpay-info-for-woocommerce'),
				'type'   => 'dogpay_custom_markup',
				'id'     => 'dogpay_store_id',
				'markup' => esc_html(get_option('dogpay_store_id', '—')),
			],

			'dogpay_wizard' => [
				'title'  => __('Connect to DogPay', 'dogpay-info-for-woocommerce'),
				'type'   => 'dogpay_custom_markup',
				'id'     => 'dogpay_setup_wizard',
				'markup' => '<a href="' . esc_url(admin_url('admin-post.php?action=dogpay_start_auth')) . '" class="button button-primary">' .
							 esc_html__('Connect to DogPay', 'dogpay-info-for-woocommerce') .
							 '</a>',
			],
			

			'dogpay_connection_status' => [
				'title'  => __('Connection Status', 'dogpay-info-for-woocommerce'),
				'type'   => 'dogpay_custom_markup',
				'id'     => 'dogpay_connection_status',
				'markup' => $connection_status,
			],
			
			'dogpay_webhook_secret' => [
				'title'    => __('Webhook Secret (optional)', 'dogpay-info-for-woocommerce'),
				'type'     => 'text',
				'id'       => 'dogpay_webhook_secret',
				'default'  => $webhook_secret_field_value,
				'desc'     => $manual_secret
					? __('This is your manually entered secret.', 'dogpay-info-for-woocommerce')
					: __('If left empty, a webhook will be created automatically on save. Only fill out if you know the webhook secret and the webhook was created manually on DogPay Server.', 'dogpay-info-for-woocommerce'),
			],

			'dogpay_webhook_status' => [
				'title'  => __('Webhook Status', 'dogpay-info-for-woocommerce'),
				'type'   => 'dogpay_custom_markup',
				'id'     => 'dogpay_webhook_status',
				'markup' => $webhook_status,
			],
			
			

			'dogpay_sectionend_connection' => [
				'type' => 'sectionend',
				'id'   => 'dogpay_connection_section',
			],

			// General section.
			'dogpay_title_general' => [
				'title' => __('General', 'dogpay-info-for-woocommerce'),
				'type'  => 'title',
				'id'    => 'dogpay_general_section',
			],

			'dogpay_debug' => [
				'title'   => __('Debug Log', 'dogpay-info-for-woocommerce'),
				'type'    => 'checkbox',
				'id'      => 'dogpay_debug',
				'default' => 'no',
				'desc'    => __('Enable DogPay debug logging to WooCommerce logs.', 'dogpay-info-for-woocommerce'),
			],

			'dogpay_sectionend_general' => [
				'type' => 'sectionend',
				'id'   => 'dogpay_general_section',
			],
		];
	}

	/**
	 * Renders custom HTML fields.
	 */
	public function output_custom_markup_field($value) {
		echo '<tr valign="top">';
		if (!empty($value['title'])) {
			echo '<th scope="row" class="titledesc">' . esc_html($value['title']) . '</th>';
		} else {
			echo '<th scope="row" class="titledesc">&nbsp;</th>';
		}

		echo '<td class="forminp" id="' . esc_attr($value['id']) . '">';
		echo wp_kses_post($value['markup']);
		echo '</td>';
		echo '</tr>';
	}
}
