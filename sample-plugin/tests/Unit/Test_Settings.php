<?php
/**
 * Test Settings.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use SamplePlugin\Settings;
use WP_UnitTestCase;

/**
 * Class Test_Settings
 *
 * Tests for the plugin settings.
 */
class Test_Settings extends WP_UnitTestCase {

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		delete_option( Settings::OPTION_NAME );
	}

	/**
	 * Clean up after each test.
	 */
	public function tearDown(): void {
		delete_option( Settings::OPTION_NAME );
		parent::tearDown();
	}

	/**
	 * Test that the option name constant is correct.
	 */
	public function test_option_name_constant() {
		$this->assertSame( 'sample_plugin_options', Settings::OPTION_NAME );
	}

	/**
	 * Test that default options are returned when option is not set.
	 */
	public function test_get_options_returns_defaults() {
		$options = Settings::get_options();

		$this->assertTrue( $options[ 'enable_feature' ] );
		$this->assertSame( 10, $options[ 'books_per_page' ] );
		$this->assertTrue( $options[ 'show_author_info' ] );
	}

	/**
	 * Test that options can be saved and retrieved.
	 */
	public function test_options_can_be_saved_and_retrieved() {
		$new_options = array(
			'enable_feature'   => false,
			'books_per_page'   => 25,
			'show_author_info' => false,
		);

		update_option( Settings::OPTION_NAME, $new_options );

		$options = Settings::get_options();

		$this->assertFalse( $options[ 'enable_feature' ] );
		$this->assertSame( 25, $options[ 'books_per_page' ] );
		$this->assertFalse( $options[ 'show_author_info' ] );
	}

	/**
	 * Test that sanitization removes unwanted values.
	 */
	public function test_sanitize_options_cleans_input() {
		$dirty_input = array(
			'enable_feature'   => 'yes',
			'books_per_page'   => '50',
			'show_author_info' => 1,
		);

		$sanitized = Settings::sanitize_options( $dirty_input );

		$this->assertTrue( $sanitized[ 'enable_feature' ] );
		$this->assertSame( 50, $sanitized[ 'books_per_page' ] );
		$this->assertTrue( $sanitized[ 'show_author_info' ] );
	}

	/**
	 * Test that books_per_page is clamped to valid range.
	 */
	public function test_books_per_page_is_clamped() {
		// Test minimum bound.
		$input     = array( 'books_per_page' => 0 );
		$sanitized = Settings::sanitize_options( $input );
		$this->assertSame( 1, $sanitized[ 'books_per_page' ] );

		// Test maximum bound.
		$input     = array( 'books_per_page' => 500 );
		$sanitized = Settings::sanitize_options( $input );
		$this->assertSame( 100, $sanitized[ 'books_per_page' ] );
	}

	/**
	 * Test that missing checkbox values are handled.
	 */
	public function test_missing_checkbox_values_become_false() {
		$input = array(
			'books_per_page' => 20,
			// enable_feature and show_author_info are missing (unchecked).
		);

		$sanitized = Settings::sanitize_options( $input );

		$this->assertFalse( $sanitized[ 'enable_feature' ] );
		$this->assertFalse( $sanitized[ 'show_author_info' ] );
	}

	/**
	 * Test that the defaults constant has expected values.
	 */
	public function test_defaults_constant() {
		$defaults = Settings::DEFAULTS;

		$this->assertArrayHasKey( 'enable_feature', $defaults );
		$this->assertArrayHasKey( 'books_per_page', $defaults );
		$this->assertArrayHasKey( 'show_author_info', $defaults );
	}

	/**
	 * Test capability check for settings page.
	 */
	public function test_settings_require_manage_options() {
		// Create a subscriber user.
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );

		$this->assertFalse( current_user_can( 'manage_options' ) );

		// Create an admin user.
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$this->assertTrue( current_user_can( 'manage_options' ) );
	}
}
