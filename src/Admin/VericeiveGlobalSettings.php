<?php

namespace VermountSecureComputing\VericeiveForWoocommerce\Admin;

use VermountSecureComputing\VericeiveForWoocommerce\Helper\VericeiveHelper;

if (!defined('ABSPATH')) {
    exit;
}

class VericeiveHandlers {
    public static function handle_test_connection() {
        if ( ! current_user_can('manage_woocommerce') ) {
            wp_die('Forbidden', 403);
        }

        check_admin_referer('vericeive_test_connection_action', '_wpnonce_vericeive');

        $api_key        = get_option('vericeive_api_key', '');
        $store_id       = get_option('vericeive_store_id', '');
        $webhook_secret = get_option('vericeive_webhook_secret', '');
        // $server_url     = untrailingslashit(get_option('vericeive_server_url', ''));
        $site_host = wp_parse_url(home_url(), PHP_URL_HOST);
        $webhook_endpoint = home_url('/?wc-api=vericeive_webhook');
        if (in_array($site_host, ['dogpaytest.local', 'localhost', '127.0.0.1'], true)) {
            $server_url = 'http://localhost:3000';
        } else {
            $server_url = 'https://dogpay.mom';
        }


        $test = 'failed';

        if ($api_key && $store_id && $webhook_secret && $server_url) {
            $response = wp_remote_post($server_url . '/plugin/test-connection', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'x-api-key'    => $api_key,
                ],
                'body'    => wp_json_encode([
                    'webhookSecret' => $webhook_secret,
                    'storeId' => $store_id,
                    'webhookEndpoint' => $webhook_endpoint,
                    'site'			 => 'vericeive', 
                ]),
                'timeout' => 15,
            ]);

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                update_option('vericeive_connection_verified', 1, true);
                update_option('vericeive_webhook_verified', 1, true);
                $test = 'success';
            }
        } else {
            $test = 'missing';
        }

        wp_safe_redirect(add_query_arg([
            'page'       => 'wc-settings',
            'tab'        => 'vericeive_settings',
            'vericeive_test'=> $test,
            '_wpnonce'   => wp_create_nonce('vericeive_test_notice'),
        ], admin_url('admin.php')));
        exit;        
    }
}

if ( ! class_exists('WC_Settings_Page') ) {
    return;
}

class VericeiveGlobalSettings extends \WC_Settings_Page {

    public function __construct() {
        $this->id    = 'vericeive_settings';
        $this->label = __('Vericeive Settings', 'vericeive-for-woocommerce');

        parent::__construct();

        add_action('woocommerce_admin_field_vericeive_custom_markup', [$this, 'output_custom_markup_field']);
        add_action('admin_init', [$this, 'maybe_handle_connect_return']);
        add_action('admin_notices', [$this, 'maybe_show_test_notice']);
    }

    public function maybe_handle_connect_return(): void {
        if (!is_admin()) return;
        if (!isset($_GET['page'], $_GET['tab']) ||
            $_GET['page'] !== 'wc-settings' ||
            $_GET['tab'] !== 'vericeive_settings') {
            return;
        }

        if (isset($_GET['api_key'], $_GET['store_id'], $_GET['_wpnonce'])) {
            $api_key   = sanitize_text_field( wp_unslash( $_GET['api_key'] ) );
            $store_id  = sanitize_text_field( wp_unslash( $_GET['store_id'] ) );
            $nonce_val = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
        
            if ( wp_verify_nonce( $nonce_val, 'vericeive_connect_return' ) ) {
                update_option( 'vericeive_api_key', $api_key, true );
                update_option( 'vericeive_store_id', $store_id, true );
                update_option( 'vericeive_connection_verified', 1, true );
                update_option( 'vericeive_webhook_verified', 1, true );
        
                add_action( 'admin_notices', fn() =>
                    print '<div class="notice notice-success"><p>' .
                        esc_html__( 'Vericeive connected successfully!', 'vericeive-for-woocommerce' ) .
                    '</p></div>'
                );
            }
        }        
    }

    public function output(): void {
        \WC_Admin_Settings::output_fields($this->get_settings());
    }

    public function save(): void {
        \WC_Admin_Settings::save_fields($this->get_settings());

        if (trim((string) get_option('vericeive_webhook_secret', '')) === '') {
            VericeiveHelper::ensure_webhook_secret();
            \WC_Admin_Settings::add_message(__('A webhook secret was created. Click Test Connection to send it to Vericeive.', 'vericeive-for-woocommerce'));
        }
    }


    public function maybe_show_test_notice(): void {
        if (!isset($_GET['page'], $_GET['tab']) ||
            $_GET['page'] !== 'wc-settings' ||
            $_GET['tab'] !== 'vericeive_settings') {
            return;
        }
    
        if (isset($_GET['vericeive_test'], $_GET['_wpnonce']) &&
            wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'vericeive_test_notice' )) {
    
            $status = sanitize_text_field( wp_unslash( $_GET['vericeive_test'] ) );
            $messages = [
                'success' => ['notice-success', __('Vericeive connection tested successfully! Connection and webhook are configured.', 'vericeive-for-woocommerce')],
                'failed'  => ['notice-error',   __('Vericeive connection test failed. Check your settings.', 'vericeive-for-woocommerce')],
                'missing' => ['notice-warning', __('Vericeive settings are incomplete.', 'vericeive-for-woocommerce')],
            ];
    
            if (isset($messages[$status])) {
                [$class, $msg] = $messages[$status];
                echo '<div class="notice ' . esc_attr($class) . '"><p>' . esc_html($msg) . '</p></div>';
            }
        }
    }    

    public function get_settings($current_section = ''): array {
        // Determine server URL automatically
        if ( defined('WP_DEBUG') && WP_DEBUG ) {
            // Development mode
            $server_url = 'http://localhost:3000';
        } else {
            // Production mode
            $server_url = 'https://dogpay.mom';
        }

        $api_key        = get_option('vericeive_api_key', '');
        $store_id       = get_option('vericeive_store_id', '');
        $webhook_secret = get_option('vericeive_webhook_secret', '');

        $connection_verified = (bool) get_option('vericeive_connection_verified', false);
        $webhook_verified    = (bool) get_option('vericeive_webhook_verified', false);

        $connection_status = $connection_verified
            ? '<mark style="color:green;font-weight:bold;">Connected</mark>'
            : '<mark style="color:red;font-weight:bold;">Not Connected</mark>';

        $webhook_status = $webhook_verified
            ? '<mark style="color:green;font-weight:bold;">Webhook OK</mark>'
            : '<mark style="color:red;font-weight:bold;">Webhook not set</mark>';

        $webhook_endpoint = home_url('/?wc-api=vericeive_webhook');

        $connect_url = add_query_arg(
            ['_wpnonce' => wp_create_nonce('vericeive_connect_return')],
            admin_url('admin-post.php?action=vericeive_start_auth')
        );

        return [
            'vericeive_title_connection' => [
                'title' => __('Vericeive Connection', 'vericeive-for-woocommerce'),
                'type'  => 'title',
                'id'    => 'vericeive_connection_section',
            ],

            'vericeive_wizard' => [
                'title'  => __('Connect to Vericeive', 'vericeive-for-woocommerce'),
                'type'   => 'vericeive_custom_markup',
                'id'     => 'vericeive_setup_wizard',
                'markup' => '<a href="' . esc_url($connect_url) . '" class="button button-primary">' .
                                esc_html__('Connect to Vericeive', 'vericeive-for-woocommerce') .
                            '</a>',
            ],


            'vericeive_api_key' => [
                'title'   => __('API Key', 'vericeive-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'vericeive_api_key',
                'default' => $api_key,
            ],

            'vericeive_store_id' => [
                'title'   => __('Store ID', 'vericeive-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'vericeive_store_id',
                'default' => $store_id,
            ],

            'vericeive_webhook_secret' => [
                'title'   => __('Webhook Secret', 'vericeive-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'vericeive_webhook_secret',
                'default' => $webhook_secret,
                'desc'    => __('Leave this field blank to let the plugin automatically create a webhook when you save. Only fill this in if you’ve already created a webhook manually on vericeive.com and know the webhook secret.', 'vericeive-for-woocommerce'),
            ],
            

            'vericeive_test_connection' => [
                'title'  => __('Test Connection', 'vericeive-for-woocommerce'),
                'type'   => 'vericeive_custom_markup',
                'id'     => 'vericeive_test_connection',
                'markup' => '
                    <input type="hidden" name="action" value="vericeive_test_connection" />
                    ' . wp_nonce_field('vericeive_test_connection_action', '_wpnonce_vericeive', true, false) . '
                    <button type="submit"
                            class="button button-primary"
                            formmethod="post"
                            formaction="' . esc_url(admin_url('admin-post.php')) . '">
                        ' . esc_html__('Test Connection', 'vericeive-for-woocommerce') . '
                    </button>
                ',
            ],
            

            'vericeive_connection_status' => [
                'title'  => __('Connection Status', 'vericeive-for-woocommerce'),
                'type'   => 'vericeive_custom_markup',
                'id'     => 'vericeive_connection_status',
                'markup' => $connection_status,
            ],

            'vericeive_webhook_status' => [
                'title'  => __('Webhook Status', 'vericeive-for-woocommerce'),
                'type'   => 'vericeive_custom_markup',
                'id'     => 'vericeive_webhook_status',
                'markup' => $webhook_status .
                    '<div><strong>Endpoint:</strong> <code>' . esc_html($webhook_endpoint) . '</code></div>',
            ],

            'vericeive_sectionend_connection' => [
                'type' => 'sectionend',
                'id'   => 'vericeive_connection_section',
            ],

            'vericeive_title_general' => [
                'title' => __('General', 'vericeive-for-woocommerce'),
                'type'  => 'title',
                'id'    => 'vericeive_general_section',
            ],

            'vericeive_debug' => [
                'title'   => __('Enable Debug Logging', 'vericeive-for-woocommerce'),
                'type'    => 'checkbox',
                'id'      => 'vericeive_debug',
                'default' => 'no',
            ],

            'vericeive_sectionend_general' => [
                'type' => 'sectionend',
                'id'   => 'vericeive_general_section',
            ],
        ];
    }

    public function output_custom_markup_field($value) {
        echo '<tr valign="top">';
        echo '<th scope="row" class="titledesc">' .
            (!empty($value['title']) ? esc_html($value['title']) : '&nbsp;') .
            '</th>';
        echo '<td class="forminp" id="' . esc_attr($value['id']) . '">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $value['markup'];
        echo '</td>';
        echo '</tr>';
    }
}