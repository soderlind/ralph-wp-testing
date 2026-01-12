<?php
/**
 * Test Meta Box.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use SamplePlugin\Book_CPT;
use SamplePlugin\Meta_Box;
use WP_UnitTestCase;

/**
 * Class Test_Meta_Box
 *
 * Tests for the book details meta box.
 */
class Test_Meta_Box extends WP_UnitTestCase {

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		Book_CPT::register();
	}

	/**
	 * Test meta keys constant.
	 */
	public function test_meta_keys_constant() {
		$meta_keys = Meta_Box::META_KEYS;

		$this->assertArrayHasKey( 'author', $meta_keys );
		$this->assertArrayHasKey( 'isbn', $meta_keys );
		$this->assertArrayHasKey( 'publication_year', $meta_keys );
		$this->assertArrayHasKey( 'pages', $meta_keys );

		$this->assertSame( '_book_author', $meta_keys[ 'author' ] );
		$this->assertSame( '_book_isbn', $meta_keys[ 'isbn' ] );
	}

	/**
	 * Test get_meta helper method.
	 */
	public function test_get_meta_helper() {
		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		update_post_meta( $post_id, '_book_author', 'Ernest Hemingway' );
		update_post_meta( $post_id, '_book_isbn', '978-0-123-45678-9' );
		update_post_meta( $post_id, '_book_publication_year', '1954' );
		update_post_meta( $post_id, '_book_pages', '128' );

		$this->assertSame( 'Ernest Hemingway', Meta_Box::get_meta( $post_id, 'author' ) );
		$this->assertSame( '978-0-123-45678-9', Meta_Box::get_meta( $post_id, 'isbn' ) );
		$this->assertSame( '1954', Meta_Box::get_meta( $post_id, 'publication_year' ) );
		$this->assertSame( '128', Meta_Box::get_meta( $post_id, 'pages' ) );
	}

	/**
	 * Test get_meta returns null for invalid key.
	 */
	public function test_get_meta_invalid_key_returns_null() {
		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		$this->assertNull( Meta_Box::get_meta( $post_id, 'invalid_key' ) );
	}

	/**
	 * Test that meta box nonce constants are defined.
	 */
	public function test_nonce_constants() {
		$this->assertSame( 'sample_plugin_save_book_details', Meta_Box::NONCE_ACTION );
		$this->assertSame( 'sample_plugin_book_details_nonce', Meta_Box::NONCE_NAME );
	}

	/**
	 * Test meta box save without nonce is rejected.
	 */
	public function test_save_without_nonce_is_rejected() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		// Simulate POST without nonce.
		$_POST[ 'book_author' ] = 'Test Author';

		// Call save directly.
		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );

		// Meta should not be saved.
		$this->assertEmpty( get_post_meta( $post_id, '_book_author', true ) );

		// Clean up.
		unset( $_POST[ 'book_author' ] );
	}

	/**
	 * Test meta box save with invalid nonce is rejected.
	 */
	public function test_save_with_invalid_nonce_is_rejected() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		// Simulate POST with invalid nonce.
		$_POST[ Meta_Box::NONCE_NAME ] = 'invalid_nonce';
		$_POST[ 'book_author' ]          = 'Test Author';

		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );

		// Meta should not be saved.
		$this->assertEmpty( get_post_meta( $post_id, '_book_author', true ) );

		// Clean up.
		unset( $_POST[ Meta_Box::NONCE_NAME ], $_POST[ 'book_author' ] );
	}

	/**
	 * Test meta box save with valid nonce and capability.
	 */
	public function test_save_with_valid_nonce_and_capability() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		// Simulate valid POST.
		$_POST[ Meta_Box::NONCE_NAME ]  = wp_create_nonce( Meta_Box::NONCE_ACTION );
		$_POST[ 'book_author' ]           = 'Valid Author';
		$_POST[ 'book_isbn' ]             = '978-1-234-56789-0';
		$_POST[ 'book_publication_year' ] = '2023';
		$_POST[ 'book_pages' ]            = '350';

		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );

		// Meta should be saved.
		$this->assertSame( 'Valid Author', get_post_meta( $post_id, '_book_author', true ) );
		$this->assertSame( '978-1-234-56789-0', get_post_meta( $post_id, '_book_isbn', true ) );
		$this->assertEquals( 2023, get_post_meta( $post_id, '_book_publication_year', true ) );
		$this->assertEquals( 350, get_post_meta( $post_id, '_book_pages', true ) );

		// Clean up.
		unset(
			$_POST[ Meta_Box::NONCE_NAME ],
			$_POST[ 'book_author' ],
			$_POST[ 'book_isbn' ],
			$_POST[ 'book_publication_year' ],
			$_POST[ 'book_pages' ]
		);
	}

	/**
	 * Test that user without edit_post capability cannot save.
	 */
	public function test_save_without_capability_is_rejected() {
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		$_POST[ Meta_Box::NONCE_NAME ] = wp_create_nonce( Meta_Box::NONCE_ACTION );
		$_POST[ 'book_author' ]          = 'Unauthorized Author';

		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );

		// Meta should not be saved.
		$this->assertEmpty( get_post_meta( $post_id, '_book_author', true ) );

		// Clean up.
		unset( $_POST[ Meta_Box::NONCE_NAME ], $_POST[ 'book_author' ] );
	}

	/**
	 * Test publication year validation.
	 */
	public function test_publication_year_validation() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		$_POST[ Meta_Box::NONCE_NAME ] = wp_create_nonce( Meta_Box::NONCE_ACTION );

		// Test invalid year (too low).
		$_POST[ 'book_publication_year' ] = '500';
		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );
		$this->assertEmpty( get_post_meta( $post_id, '_book_publication_year', true ) );

		// Test valid year.
		$_POST[ 'book_publication_year' ] = '2020';
		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );
		$this->assertEquals( 2020, get_post_meta( $post_id, '_book_publication_year', true ) );

		// Clean up.
		unset( $_POST[ Meta_Box::NONCE_NAME ], $_POST[ 'book_publication_year' ] );
	}

	/**
	 * Test pages validation.
	 */
	public function test_pages_validation() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$post_id = self::factory()->post->create(
			array( 'post_type' => 'book' )
		);

		$_POST[ Meta_Box::NONCE_NAME ] = wp_create_nonce( Meta_Box::NONCE_ACTION );

		// Test invalid pages (zero).
		$_POST[ 'book_pages' ] = '0';
		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );
		$this->assertEmpty( get_post_meta( $post_id, '_book_pages', true ) );

		// Test valid pages.
		$_POST[ 'book_pages' ] = '200';
		Meta_Box::save_meta_box( $post_id, get_post( $post_id ) );
		$this->assertEquals( 200, get_post_meta( $post_id, '_book_pages', true ) );

		// Clean up.
		unset( $_POST[ Meta_Box::NONCE_NAME ], $_POST[ 'book_pages' ] );
	}
}
