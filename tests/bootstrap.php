<?php

// Autoload Composer dependencies (including PHPUnit Polyfills)
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Define test suite path
define('WP_TESTS_DIR', '/tmp/wordpress-tests-lib/');

// Optional: Define polyfills path (if needed manually)
define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname(__DIR__) . '/vendor/yoast/phpunit-polyfills');

// Load the WordPress test functions
require_once WP_TESTS_DIR . 'includes/functions.php';

// Hook to load your plugin
tests_add_filter('muplugins_loaded', function () {
	require dirname(__DIR__) . '/dogpay-info-for-woocommerce.php';
});

// Bootstrap the WordPress test environment
require WP_TESTS_DIR . 'includes/bootstrap.php';
