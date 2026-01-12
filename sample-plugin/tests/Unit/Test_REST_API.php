<?php
/**
 * Test REST API.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin\Tests\Unit;

use SamplePlugin\Book_CPT;
use SamplePlugin\Genre_Taxonomy;
use SamplePlugin\REST_API;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Class Test_REST_API
 *
 * Tests for the REST API endpoints.
 */
class Test_REST_API extends WP_UnitTestCase {

	/**
	 * REST server instance.
	 *
	 * @var \WP_REST_Server
	 */
	protected $server;

	/**
	 * Set up before each test.
	 */
	public function setUp(): void {
		parent::setUp();

		// Register CPT and taxonomy.
		Book_CPT::register();
		Genre_Taxonomy::register();

		// Set up REST server.
		global $wp_rest_server;
		$this->server = $wp_rest_server = new \WP_REST_Server();

		// Register routes properly via the rest_api_init hook.
		do_action( 'rest_api_init' );
	}

	/**
	 * Clean up after each test.
	 */
	public function tearDown(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tearDown();
	}

	/**
	 * Test that the books endpoint is registered.
	 */
	public function test_books_endpoint_is_registered() {
		$routes = $this->server->get_routes();

		$this->assertArrayHasKey( '/sample-plugin/v1/books', $routes );
		$this->assertArrayHasKey( '/sample-plugin/v1/books/(?P<id>\d+)', $routes );
	}

	/**
	 * Test GET /books returns empty array when no books exist.
	 */
	public function test_get_books_returns_empty_array() {
		$request  = new WP_REST_Request( 'GET', '/sample-plugin/v1/books' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array(), $response->get_data() );
	}

	/**
	 * Test GET /books returns books.
	 */
	public function test_get_books_returns_books() {
		// Create some books.
		$post_ids = self::factory()->post->create_many(
			3,
			array(
				'post_type'   => 'book',
				'post_status' => 'publish',
			)
		);

		$request  = new WP_REST_Request( 'GET', '/sample-plugin/v1/books' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 3, $response->get_data() );
	}

	/**
	 * Test GET /books includes correct data.
	 */
	public function test_get_books_includes_correct_data() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'   => 'book',
				'post_title'  => 'Test Book',
				'post_status' => 'publish',
			)
		);

		update_post_meta( $post_id, '_book_author', 'Test Author' );
		update_post_meta( $post_id, '_book_isbn', '123-456-789' );

		$request  = new WP_REST_Request( 'GET', '/sample-plugin/v1/books' );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertCount( 1, $data );
		$this->assertSame( $post_id, $data[ 0 ][ 'id' ] );
		$this->assertSame( 'Test Book', $data[ 0 ][ 'title' ] );
		$this->assertSame( 'Test Author', $data[ 0 ][ 'author' ] );
		$this->assertSame( '123-456-789', $data[ 0 ][ 'isbn' ] );
	}

	/**
	 * Test GET /books/{id} returns a single book.
	 */
	public function test_get_single_book() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'   => 'book',
				'post_title'  => 'Single Book',
				'post_status' => 'publish',
			)
		);

		$request  = new WP_REST_Request( 'GET', '/sample-plugin/v1/books/' . $post_id );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Single Book', $response->get_data()[ 'title' ] );
	}

	/**
	 * Test GET /books/{id} returns 404 for non-existent book.
	 */
	public function test_get_nonexistent_book_returns_404() {
		$request  = new WP_REST_Request( 'GET', '/sample-plugin/v1/books/999999' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 404, $response->get_status() );
	}

	/**
	 * Test POST /books requires authentication.
	 */
	public function test_create_book_requires_auth() {
		wp_set_current_user( 0 );

		$request = new WP_REST_Request( 'POST', '/sample-plugin/v1/books' );
		$request->set_param( 'title', 'New Book' );

		$response = $this->server->dispatch( $request );

		$this->assertSame( 401, $response->get_status() );
	}

	/**
	 * Test POST /books requires publish_posts capability.
	 */
	public function test_create_book_requires_capability() {
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );

		$request = new WP_REST_Request( 'POST', '/sample-plugin/v1/books' );
		$request->set_param( 'title', 'New Book' );

		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
	}

	/**
	 * Test POST /books creates a book with valid auth.
	 */
	public function test_create_book_with_valid_auth() {
		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor_id );

		$request = new WP_REST_Request( 'POST', '/sample-plugin/v1/books' );
		$request->set_param( 'title', 'New Book' );
		$request->set_param( 'author', 'New Author' );
		$request->set_param( 'isbn', '000-000-000' );

		$response = $this->server->dispatch( $request );

		$this->assertSame( 201, $response->get_status() );

		$data = $response->get_data();
		$this->assertSame( 'New Book', $data[ 'title' ] );
		$this->assertSame( 'New Author', $data[ 'author' ] );
		$this->assertSame( '000-000-000', $data[ 'isbn' ] );
	}

	/**
	 * Test pagination headers are present.
	 */
	public function test_pagination_headers() {
		self::factory()->post->create_many(
			15,
			array(
				'post_type'   => 'book',
				'post_status' => 'publish',
			)
		);

		$request = new WP_REST_Request( 'GET', '/sample-plugin/v1/books' );
		$request->set_param( 'per_page', 5 );

		$response = $this->server->dispatch( $request );

		$this->assertEquals( 15, $response->get_headers()[ 'X-WP-Total' ] );
		$this->assertEquals( 3, $response->get_headers()[ 'X-WP-TotalPages' ] );
	}

	/**
	 * Test genre filter works.
	 */
	public function test_genre_filter() {
		// Create books with genre.
		$post_id_1 = self::factory()->post->create(
			array(
				'post_type'   => 'book',
				'post_status' => 'publish',
			)
		);

		$post_id_2 = self::factory()->post->create(
			array(
				'post_type'   => 'book',
				'post_status' => 'publish',
			)
		);

		$term_id = self::factory()->term->create(
			array(
				'taxonomy' => 'genre',
				'name'     => 'Mystery',
				'slug'     => 'mystery',
			)
		);

		wp_set_object_terms( $post_id_1, $term_id, 'genre' );

		// Request with genre filter.
		$request = new WP_REST_Request( 'GET', '/sample-plugin/v1/books' );
		$request->set_param( 'genre', 'mystery' );

		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 1, $response->get_data() );
		$this->assertSame( $post_id_1, $response->get_data()[ 0 ][ 'id' ] );
	}
}
