<?php
/**
 * Plugin Name: Sample Plugin
 * Plugin URI: https://github.com/soderlind/ralph-wp-testing
 * Description: A sample WordPress plugin with full PHPUnit test coverage for demonstrating automated testing with Ralph.
 * Version: 1.0.0
 * Author: Per Soderlind
 * Author URI: https://developer.wordpress.org/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: sample-plugin
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 8.1
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'SAMPLE_PLUGIN_VERSION', '1.0.0' );
define( 'SAMPLE_PLUGIN_FILE', __FILE__ );
define( 'SAMPLE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAMPLE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SAMPLE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader for plugin classes.
 *
 * @param string $class The fully-qualified class name.
 */
spl_autoload_register(
	function ( $class ) {
		$prefix   = 'SamplePlugin\\';
		$base_dir = SAMPLE_PLUGIN_DIR . 'includes/';

		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$file           = $base_dir . 'class-' . strtolower( str_replace( array( '_', '\\' ), array( '-', '/' ), $relative_class ) ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

/**
 * Plugin activation hook.
 */
function activate() {
	// Set default options.
	$defaults = array(
		'enable_feature'   => true,
		'books_per_page'   => 10,
		'show_author_info' => true,
	);

	if ( false === get_option( 'sample_plugin_options' ) ) {
		add_option( 'sample_plugin_options', $defaults );
	}

	// Store plugin version.
	update_option( 'sample_plugin_version', SAMPLE_PLUGIN_VERSION );

	// Register CPT and flush rewrite rules.
	Book_CPT::register();
	Genre_Taxonomy::register();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );

/**
 * Plugin deactivation hook.
 */
function deactivate() {
	// Clean up transients.
	delete_transient( 'sample_plugin_books_cache' );
	delete_transient( 'sample_plugin_genres_cache' );

	// Flush rewrite rules.
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );

/**
 * Initialize the plugin.
 */
function init() {
	// Load text domain.
	load_plugin_textdomain( 'sample-plugin', false, dirname( SAMPLE_PLUGIN_BASENAME ) . '/languages' );

	// Initialize components.
	Book_CPT::init();
	Genre_Taxonomy::init();
	Settings::init();
	Meta_Box::init();
	REST_API::init();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init' );
