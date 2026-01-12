<?php
/**
 * Test Plugin Activation.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use WP_UnitTestCase;

/**
 * Class Test_Activation
 *
 * Tests for plugin activation and deactivation hooks.
 */
class Test_Activation extends WP_UnitTestCase {

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		delete_option( 'sample_plugin_options' );
		delete_option( 'sample_plugin_version' );
		delete_transient( 'sample_plugin_books_cache' );
		delete_transient( 'sample_plugin_genres_cache' );
	}

	/**
	 * Clean up after each test.
	 */
	public function tearDown(): void {
		delete_option( 'sample_plugin_options' );
		delete_option( 'sample_plugin_version' );
		delete_transient( 'sample_plugin_books_cache' );
		delete_transient( 'sample_plugin_genres_cache' );
		parent::tearDown();
	}

	/**
	 * Test that activation sets default options.
	 */
	public function test_activation_sets_default_options() {
		// Run activation.
		\SamplePlugin\activate();

		$options = get_option( 'sample_plugin_options' );

		$this->assertIsArray( $options );
		$this->assertTrue( $options[ 'enable_feature' ] );
		$this->assertSame( 10, $options[ 'books_per_page' ] );
		$this->assertTrue( $options[ 'show_author_info' ] );
	}

	/**
	 * Test that activation stores plugin version.
	 */
	public function test_activation_stores_version() {
		\SamplePlugin\activate();

		$version = get_option( 'sample_plugin_version' );

		$this->assertSame( SAMPLE_PLUGIN_VERSION, $version );
	}

	/**
	 * Test that activation does not overwrite existing options.
	 */
	public function test_activation_preserves_existing_options() {
		// Set custom options before activation.
		$custom_options = array(
			'enable_feature'   => false,
			'books_per_page'   => 25,
			'show_author_info' => false,
		);
		add_option( 'sample_plugin_options', $custom_options );

		// Run activation.
		\SamplePlugin\activate();

		// Options should be preserved.
		$options = get_option( 'sample_plugin_options' );

		$this->assertFalse( $options[ 'enable_feature' ] );
		$this->assertSame( 25, $options[ 'books_per_page' ] );
		$this->assertFalse( $options[ 'show_author_info' ] );
	}

	/**
	 * Test that activation registers custom post type.
	 */
	public function test_activation_registers_post_type() {
		\SamplePlugin\activate();

		$this->assertTrue( post_type_exists( 'book' ) );
	}

	/**
	 * Test that activation registers taxonomy.
	 */
	public function test_activation_registers_taxonomy() {
		\SamplePlugin\activate();

		$this->assertTrue( taxonomy_exists( 'genre' ) );
	}

	/**
	 * Test that deactivation cleans up transients.
	 */
	public function test_deactivation_cleans_transients() {
		// Set transients.
		set_transient( 'sample_plugin_books_cache', array( 'test' ), 3600 );
		set_transient( 'sample_plugin_genres_cache', array( 'test' ), 3600 );

		// Verify transients exist.
		$this->assertNotFalse( get_transient( 'sample_plugin_books_cache' ) );
		$this->assertNotFalse( get_transient( 'sample_plugin_genres_cache' ) );

		// Run deactivation.
		\SamplePlugin\deactivate();

		// Transients should be deleted.
		$this->assertFalse( get_transient( 'sample_plugin_books_cache' ) );
		$this->assertFalse( get_transient( 'sample_plugin_genres_cache' ) );
	}

	/**
	 * Test that plugin constants are defined.
	 */
	public function test_plugin_constants_are_defined() {
		$this->assertTrue( defined( 'SAMPLE_PLUGIN_VERSION' ) );
		$this->assertTrue( defined( 'SAMPLE_PLUGIN_FILE' ) );
		$this->assertTrue( defined( 'SAMPLE_PLUGIN_DIR' ) );
		$this->assertTrue( defined( 'SAMPLE_PLUGIN_URL' ) );
		$this->assertTrue( defined( 'SAMPLE_PLUGIN_BASENAME' ) );
	}

	/**
	 * Test version constant value.
	 */
	public function test_version_constant_value() {
		$this->assertSame( '1.0.0', SAMPLE_PLUGIN_VERSION );
	}
}
