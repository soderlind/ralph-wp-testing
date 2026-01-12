<?php
/**
 * PHPUnit bootstrap file for Sample Plugin.
 *
 * @package SamplePlugin
 */

// Composer autoloader.
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// wp-env stores WordPress test library at /wordpress-phpunit/
$wp_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/wordpress-phpunit';

if ( ! file_exists( $wp_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find WordPress test suite at: $wp_tests_dir\n";
	echo "Please ensure wp-env is running.\n";
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once $wp_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 */
tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__ ) . '/sample-plugin.php';
	}
);

// Start up the WP testing environment.
require $wp_tests_dir . '/includes/bootstrap.php';
