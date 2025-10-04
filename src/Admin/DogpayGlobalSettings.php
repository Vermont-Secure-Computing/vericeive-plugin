<?php

namespace VermountSecureComputing\DogpayInfoForWoocommerce\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class DogpayHandlers {
    public static function handle_test_connection() {
        error_log(">>> handle_test_connection fired");
        if ( ! current_user_can('manage_woocommerce') ) {
            wp_die('Forbidden', 403);
        }

        check_admin_referer('dogpay_test_connection_action', '_wpnonce_dogpay');

        $api_key        = get_option('dogpay_api_key', '');
        $store_id       = get_option('dogpay_store_id', '');
        $webhook_secret = get_option('dogpay_webhook_secret', '');
        $server_url     = untrailingslashit(get_option('dogpay_server_url', ''));
        $webhook_endpoint = home_url('/?wc-api=dogpay_webhook');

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
                    'webhookEndpoint' => $webhook_endpoint 
                ]),
                'timeout' => 15,
            ]);

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                update_option('dogpay_connection_verified', 1, true);
                update_option('dogpay_webhook_verified', 1, true);
                $test = 'success';
            }
        } else {
            $test = 'missing';
        }

        wp_safe_redirect(add_query_arg([
            'page'       => 'wc-settings',
            'tab'        => 'dogpay_settings',
            'dogpay_test'=> $test,
        ], admin_url('admin.php')));
        exit;
    }
}

if ( ! class_exists('WC_Settings_Page') ) {
    return;
}

class DogpayGlobalSettings extends \WC_Settings_Page {

    public function __construct() {
        $this->id    = 'dogpay_settings';
        $this->label = __('DogPay Settings', 'dogpay-info-for-woocommerce');

        parent::__construct();

        add_action('woocommerce_admin_field_dogpay_custom_markup', [$this, 'output_custom_markup_field']);
        add_action('admin_init', [$this, 'maybe_handle_connect_return']);
        add_action('admin_notices', [$this, 'maybe_show_test_notice']);
    }

    public function maybe_handle_connect_return(): void {
        if (!is_admin()) return;
        if (!isset($_GET['page'], $_GET['tab']) ||
            $_GET['page'] !== 'wc-settings' ||
            $_GET['tab'] !== 'dogpay_settings') {
            return;
        }

        if (isset($_GET['api_key'], $_GET['store_id'], $_GET['_wpnonce'])) {
            if (wp_verify_nonce($_GET['_wpnonce'], 'dogpay_connect_return')) {
                update_option('dogpay_api_key', sanitize_text_field($_GET['api_key']), true);
                update_option('dogpay_store_id', sanitize_text_field($_GET['store_id']), true);
                update_option('dogpay_connection_verified', 1, true);
                update_option('dogpay_webhook_verified', 1, true);

                add_action('admin_notices', fn() =>
                    print '<div class="notice notice-success"><p>' .
                        esc_html__('DogPay connected successfully!', 'dogpay-info-for-woocommerce') .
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
    }

    // public static function handle_test_connection() {
    //     error_log(">>> handle_test_connection fired");
    //     if ( ! current_user_can('manage_woocommerce') ) {
    //         wp_die('Forbidden', 403);
    //     }

    //     check_admin_referer('dogpay_test_connection_action', '_wpnonce_dogpay');


    //     $api_key        = get_option('dogpay_api_key', '');
    //     $store_id       = get_option('dogpay_store_id', '');
    //     $webhook_secret = get_option('dogpay_webhook_secret', '');
    //     $server_url     = untrailingslashit(get_option('dogpay_server_url', ''));

    //     $test = 'failed';

    //     if ($api_key && $store_id && $webhook_secret && $server_url) {
    //         $response = wp_remote_post($server_url . '/plugin/test-connection', [
    //             'headers' => [
    //                 'Content-Type' => 'application/json',
    //                 'x-api-key'    => $api_key,
    //             ],
    //             'body'    => wp_json_encode([
    //                 'webhookSecret' => $webhook_secret,
    //             ]),
    //             'timeout' => 15,
    //         ]);

    //         if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
    //             update_option('dogpay_connection_verified', 1, true);
    //             update_option('dogpay_webhook_verified', 1, true);
    //             $test = 'success';
    //         }
    //     } else {
    //         $test = 'missing';
    //     }

    //     wp_safe_redirect(add_query_arg([
    //         'page'       => 'wc-settings',
    //         'tab'        => 'dogpay_settings',
    //         'dogpay_test'=> $test,
    //     ], admin_url('admin.php')));
    //     exit;
    // }

    public function maybe_show_test_notice(): void {
        if (!isset($_GET['page'], $_GET['tab']) ||
            $_GET['page'] !== 'wc-settings' ||
            $_GET['tab'] !== 'dogpay_settings') {
            return;
        }

        if (isset($_GET['dogpay_test'])) {
            $status = sanitize_text_field($_GET['dogpay_test']);
            $messages = [
                'success' => ['notice-success', __('DogPay connection tested successfully! Connection and webhook are configured.', 'dogpay-info-for-woocommerce')],
                'failed'  => ['notice-error',   __('DogPay connection test failed. Check your settings.', 'dogpay-info-for-woocommerce')],
                'missing' => ['notice-warning', __('DogPay settings are incomplete.', 'dogpay-info-for-woocommerce')],
            ];
            if (isset($messages[$status])) {
                [$class, $msg] = $messages[$status];
                echo '<div class="notice ' . esc_attr($class) . '"><p>' . esc_html($msg) . '</p></div>';
            }
        }
    }

    public function get_settings($current_section = ''): array {
        $server_url     = get_option('dogpay_server_url', '');
        $api_key        = get_option('dogpay_api_key', '');
        $store_id       = get_option('dogpay_store_id', '');
        $webhook_secret = get_option('dogpay_webhook_secret', '');

        $connection_verified = (bool) get_option('dogpay_connection_verified', false);
        $webhook_verified    = (bool) get_option('dogpay_webhook_verified', false);

        $connection_status = $connection_verified
            ? '<mark style="color:green;font-weight:bold;">Connected</mark>'
            : '<mark style="color:red;font-weight:bold;">Not Connected</mark>';

        $webhook_status = $webhook_verified
            ? '<mark style="color:green;font-weight:bold;">Webhook OK</mark>'
            : '<mark style="color:red;font-weight:bold;">Webhook not set</mark>';

        $webhook_endpoint = home_url('/?wc-api=dogpay_webhook');

        $connect_url = add_query_arg(
            ['_wpnonce' => wp_create_nonce('dogpay_connect_return')],
            admin_url('admin-post.php?action=dogpay_start_auth')
        );

        return [
            'dogpay_title_connection' => [
                'title' => __('DogPay Connection', 'dogpay-info-for-woocommerce'),
                'type'  => 'title',
                'id'    => 'dogpay_connection_section',
            ],

            'dogpay_server_url' => [
                'title'       => __('DogPay Server URL', 'dogpay-info-for-woocommerce'),
                'type'        => 'text',
                'id'          => 'dogpay_server_url',
                'default'     => $server_url,
                'placeholder' => 'https://dogpay.mom',
            ],

            'dogpay_api_key' => [
                'title'   => __('API Key', 'dogpay-info-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'dogpay_api_key',
                'default' => $api_key,
            ],

            'dogpay_store_id' => [
                'title'   => __('Store ID', 'dogpay-info-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'dogpay_store_id',
                'default' => $store_id,
            ],

            'dogpay_webhook_secret' => [
                'title'   => __('Webhook Secret', 'dogpay-info-for-woocommerce'),
                'type'    => 'text',
                'id'      => 'dogpay_webhook_secret',
                'default' => $webhook_secret,
                'desc'    => __('Leave this field blank to let the plugin automatically create a webhook when you save. Only fill this in if you’ve already created a webhook manually on dogpay.info and know the webhook secret.', 'dogpay-info-for-woocommerce'),
            ],
            

            'dogpay_test_connection' => [
                'title'  => __('Test Connection', 'dogpay-info-for-woocommerce'),
                'type'   => 'dogpay_custom_markup',
                'id'     => 'dogpay_test_connection',
                'markup' => '
                    <input type="hidden" name="action" value="dogpay_test_connection" />
                    ' . wp_nonce_field('dogpay_test_connection_action', '_wpnonce_dogpay', true, false) . '
                    <button type="submit"
                            class="button button-primary"
                            formmethod="post"
                            formaction="' . esc_url(admin_url('admin-post.php')) . '">
                        ' . esc_html__('Test Connection', 'dogpay-info-for-woocommerce') . '
                    </button>
                ',
            ],
            

            'dogpay_wizard' => [
                'title'  => __('Connect to DogPay', 'dogpay-info-for-woocommerce'),
                'type'   => 'dogpay_custom_markup',
                'id'     => 'dogpay_setup_wizard',
                'markup' => '<a href="' . esc_url($connect_url) . '" class="button button-primary">' .
                                esc_html__('Connect to DogPay', 'dogpay-info-for-woocommerce') .
                            '</a>',
            ],

            'dogpay_connection_status' => [
                'title'  => __('Connection Status', 'dogpay-info-for-woocommerce'),
                'type'   => 'dogpay_custom_markup',
                'id'     => 'dogpay_connection_status',
                'markup' => $connection_status,
            ],

            'dogpay_webhook_status' => [
                'title'  => __('Webhook Status', 'dogpay-info-for-woocommerce'),
                'type'   => 'dogpay_custom_markup',
                'id'     => 'dogpay_webhook_status',
                'markup' => $webhook_status .
                    '<div><strong>Endpoint:</strong> <code>' . esc_html($webhook_endpoint) . '</code></div>',
            ],

            'dogpay_sectionend_connection' => [
                'type' => 'sectionend',
                'id'   => 'dogpay_connection_section',
            ],

            'dogpay_title_general' => [
                'title' => __('General', 'dogpay-info-for-woocommerce'),
                'type'  => 'title',
                'id'    => 'dogpay_general_section',
            ],

            'dogpay_debug' => [
                'title'   => __('Enable Debug Logging', 'dogpay-info-for-woocommerce'),
                'type'    => 'checkbox',
                'id'      => 'dogpay_debug',
                'default' => 'no',
            ],

            'dogpay_sectionend_general' => [
                'type' => 'sectionend',
                'id'   => 'dogpay_general_section',
            ],
        ];
    }

    public function output_custom_markup_field($value) {
        echo '<tr valign="top">';
        echo '<th scope="row" class="titledesc">' .
            (!empty($value['title']) ? esc_html($value['title']) : '&nbsp;') .
            '</th>';
        echo '<td class="forminp" id="' . esc_attr($value['id']) . '">';
        echo $value['markup'];
        echo '</td>';
        echo '</tr>';
    }
}
