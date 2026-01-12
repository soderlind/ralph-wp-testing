<?php
/**
 * Test Book Custom Post Type.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use SamplePlugin\Book_CPT;
use WP_UnitTestCase;

/**
 * Class Test_Book_CPT
 *
 * Tests for the Book custom post type.
 */
class Test_Book_CPT extends WP_UnitTestCase {

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		Book_CPT::register();
	}

	/**
	 * Test that the book post type is registered.
	 */
	public function test_book_post_type_is_registered() {
		$this->assertTrue(
			post_type_exists( 'book' ),
			'The "book" post type should be registered.'
		);
	}

	/**
	 * Test that the book post type is public.
	 */
	public function test_book_post_type_is_public() {
		$post_type_obj = get_post_type_object( 'book' );

		$this->assertNotNull( $post_type_obj );
		$this->assertTrue( $post_type_obj->public );
		$this->assertTrue( $post_type_obj->show_ui );
		$this->assertTrue( $post_type_obj->show_in_rest );
	}

	/**
	 * Test that the book post type supports required features.
	 */
	public function test_book_post_type_supports() {
		$this->assertTrue( post_type_supports( 'book', 'title' ) );
		$this->assertTrue( post_type_supports( 'book', 'editor' ) );
		$this->assertTrue( post_type_supports( 'book', 'thumbnail' ) );
		$this->assertTrue( post_type_supports( 'book', 'excerpt' ) );
		$this->assertTrue( post_type_supports( 'book', 'custom-fields' ) );
		$this->assertTrue( post_type_supports( 'book', 'revisions' ) );
	}

	/**
	 * Test that a book post can be created.
	 */
	public function test_can_create_book_post() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'  => 'book',
				'post_title' => 'Test Book',
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertSame( 'book', get_post_type( $post_id ) );
		$this->assertSame( 'Test Book', get_the_title( $post_id ) );
	}

	/**
	 * Test that post meta can be saved and retrieved for a book.
	 */
	public function test_book_post_meta() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'  => 'book',
				'post_title' => 'Meta Test Book',
			)
		);

		// Test saving meta.
		update_post_meta( $post_id, '_book_author', 'Jane Austen' );
		update_post_meta( $post_id, '_book_isbn', '978-0-000-00000-0' );

		// Test retrieving meta.
		$this->assertSame( 'Jane Austen', get_post_meta( $post_id, '_book_author', true ) );
		$this->assertSame( '978-0-000-00000-0', get_post_meta( $post_id, '_book_isbn', true ) );
	}

	/**
	 * Test the Book_CPT helper methods.
	 */
	public function test_book_cpt_helper_methods() {
		$this->assertTrue( Book_CPT::is_registered() );

		$post_type_obj = Book_CPT::get_post_type_object();
		$this->assertInstanceOf( \WP_Post_Type::class, $post_type_obj );
		$this->assertSame( 'book', $post_type_obj->name );
	}

	/**
	 * Test that the book post type has the correct REST base.
	 */
	public function test_book_rest_base() {
		$post_type_obj = get_post_type_object( 'book' );
		$this->assertSame( 'books', $post_type_obj->rest_base );
	}
}
