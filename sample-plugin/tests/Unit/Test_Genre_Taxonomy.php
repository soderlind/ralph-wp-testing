<?php
/**
 * Test Genre Taxonomy.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use SamplePlugin\Book_CPT;
use SamplePlugin\Genre_Taxonomy;
use WP_UnitTestCase;

/**
 * Class Test_Genre_Taxonomy
 *
 * Tests for the Genre taxonomy.
 */
class Test_Genre_Taxonomy extends WP_UnitTestCase {

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();
		Book_CPT::register();
		Genre_Taxonomy::register();
	}

	/**
	 * Test that the genre taxonomy is registered.
	 */
	public function test_genre_taxonomy_is_registered() {
		$this->assertTrue(
			taxonomy_exists( 'genre' ),
			'The "genre" taxonomy should be registered.'
		);
	}

	/**
	 * Test that the genre taxonomy is hierarchical.
	 */
	public function test_genre_taxonomy_is_hierarchical() {
		$taxonomy = get_taxonomy( 'genre' );

		$this->assertNotNull( $taxonomy );
		$this->assertTrue( $taxonomy->hierarchical );
	}

	/**
	 * Test that the genre taxonomy is associated with the book post type.
	 */
	public function test_genre_taxonomy_is_associated_with_book() {
		$taxonomy = get_taxonomy( 'genre' );

		$this->assertContains( 'book', $taxonomy->object_type );
	}

	/**
	 * Test that a genre term can be created.
	 */
	public function test_can_create_genre_term() {
		$term_id = self::factory()->term->create(
			array(
				'taxonomy' => 'genre',
				'name'     => 'Science Fiction',
			)
		);

		$this->assertIsInt( $term_id );

		$term = get_term( $term_id, 'genre' );
		$this->assertSame( 'Science Fiction', $term->name );
	}

	/**
	 * Test that a genre term can be assigned to a book.
	 */
	public function test_can_assign_genre_to_book() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'  => 'book',
				'post_title' => 'Dune',
			)
		);

		$term_id = self::factory()->term->create(
			array(
				'taxonomy' => 'genre',
				'name'     => 'Science Fiction',
			)
		);

		wp_set_object_terms( $post_id, $term_id, 'genre' );

		$terms = wp_get_object_terms( $post_id, 'genre' );

		$this->assertCount( 1, $terms );
		$this->assertSame( 'Science Fiction', $terms[ 0 ]->name );
	}

	/**
	 * Test that multiple genres can be assigned to a book.
	 */
	public function test_can_assign_multiple_genres() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'  => 'book',
				'post_title' => 'The Time Machine',
			)
		);

		$term_ids = self::factory()->term->create_many(
			3,
			array( 'taxonomy' => 'genre' )
		);

		wp_set_object_terms( $post_id, $term_ids, 'genre' );

		$terms = wp_get_object_terms( $post_id, 'genre' );

		$this->assertCount( 3, $terms );
	}

	/**
	 * Test the Genre_Taxonomy helper methods.
	 */
	public function test_genre_taxonomy_helper_methods() {
		$this->assertTrue( Genre_Taxonomy::is_registered() );

		$taxonomy_obj = Genre_Taxonomy::get_taxonomy_object();
		$this->assertInstanceOf( \WP_Taxonomy::class, $taxonomy_obj );
		$this->assertSame( 'genre', $taxonomy_obj->name );
	}

	/**
	 * Test that the genre taxonomy is available in REST API.
	 */
	public function test_genre_rest_api() {
		$taxonomy = get_taxonomy( 'genre' );

		$this->assertTrue( $taxonomy->show_in_rest );
		$this->assertSame( 'genres', $taxonomy->rest_base );
	}
}
