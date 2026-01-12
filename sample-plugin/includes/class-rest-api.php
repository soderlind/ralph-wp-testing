<?php
/**
 * REST API Endpoints.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

/**
 * Class REST_API
 *
 * Handles custom REST API endpoints for the plugin.
 */
class REST_API {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const NAMESPACE = 'sample-plugin/v1';

	/**
	 * Initialize the class.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register REST API routes.
	 */
	public static function register_routes() {
		// GET /sample-plugin/v1/books - List all books.
		register_rest_route(
			self::NAMESPACE,
			'/books',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_books' ),
					'permission_callback' => '__return_true',
					'args'                => self::get_collection_params(),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_book' ),
					'permission_callback' => array( __CLASS__, 'create_book_permission' ),
					'args'                => self::get_create_params(),
				),
			)
		);

		// GET /sample-plugin/v1/books/{id} - Get a single book.
		register_rest_route(
			self::NAMESPACE,
			'/books/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_book' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'id' => array(
							'description' => __( 'Unique identifier for the book.', 'sample-plugin' ),
							'type'        => 'integer',
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Get collection parameters.
	 *
	 * @return array
	 */
	public static function get_collection_params() {
		return array(
			'per_page' => array(
				'description'       => __( 'Maximum number of books to return.', 'sample-plugin' ),
				'type'              => 'integer',
				'default'           => 10,
				'minimum'           => 1,
				'maximum'           => 100,
				'sanitize_callback' => 'absint',
			),
			'page'     => array(
				'description'       => __( 'Current page of the collection.', 'sample-plugin' ),
				'type'              => 'integer',
				'default'           => 1,
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
			),
			'genre'    => array(
				'description'       => __( 'Filter by genre slug.', 'sample-plugin' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}

	/**
	 * Get create parameters.
	 *
	 * @return array
	 */
	public static function get_create_params() {
		return array(
			'title'   => array(
				'description'       => __( 'The title of the book.', 'sample-plugin' ),
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'content' => array(
				'description'       => __( 'The content/description of the book.', 'sample-plugin' ),
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'wp_kses_post',
			),
			'excerpt' => array(
				'description'       => __( 'A short excerpt for the book.', 'sample-plugin' ),
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
			),
			'author'  => array(
				'description'       => __( 'The author of the book.', 'sample-plugin' ),
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'isbn'    => array(
				'description'       => __( 'The ISBN of the book.', 'sample-plugin' ),
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'genre'   => array(
				'description'       => __( 'Genre term IDs to assign.', 'sample-plugin' ),
				'type'              => 'array',
				'items'             => array( 'type' => 'integer' ),
				'default'           => array(),
			),
		);
	}

	/**
	 * Check if user can create books.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @return bool|\WP_Error
	 */
	public static function create_book_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error(
				'rest_not_logged_in',
				__( 'You must be logged in to create books.', 'sample-plugin' ),
				array( 'status' => 401 )
			);
		}

		if ( ! current_user_can( 'publish_posts' ) ) {
			return new \WP_Error(
				'rest_cannot_create',
				__( 'Sorry, you are not allowed to create books.', 'sample-plugin' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Get all books.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @return \WP_REST_Response
	 */
	public static function get_books( $request ) {
		$args = array(
			'post_type'      => Book_CPT::POST_TYPE,
			'posts_per_page' => $request->get_param( 'per_page' ),
			'paged'          => $request->get_param( 'page' ),
			'post_status'    => 'publish',
		);

		// Filter by genre if provided.
		$genre = $request->get_param( 'genre' );
		if ( ! empty( $genre ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => Genre_Taxonomy::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $genre,
				),
			);
		}

		$query = new \WP_Query( $args );
		$books = array();

		foreach ( $query->posts as $post ) {
			$books[] = self::prepare_book_for_response( $post );
		}

		$response = rest_ensure_response( $books );

		// Add pagination headers.
		$response->header( 'X-WP-Total', $query->found_posts );
		$response->header( 'X-WP-TotalPages', $query->max_num_pages );

		return $response;
	}

	/**
	 * Get a single book.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function get_book( $request ) {
		$post = get_post( $request->get_param( 'id' ) );

		if ( ! $post || Book_CPT::POST_TYPE !== $post->post_type ) {
			return new \WP_Error(
				'rest_book_not_found',
				__( 'Book not found.', 'sample-plugin' ),
				array( 'status' => 404 )
			);
		}

		if ( 'publish' !== $post->post_status ) {
			return new \WP_Error(
				'rest_book_not_found',
				__( 'Book not found.', 'sample-plugin' ),
				array( 'status' => 404 )
			);
		}

		return rest_ensure_response( self::prepare_book_for_response( $post ) );
	}

	/**
	 * Create a new book.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_book( $request ) {
		$post_data = array(
			'post_type'    => Book_CPT::POST_TYPE,
			'post_title'   => $request->get_param( 'title' ),
			'post_content' => $request->get_param( 'content' ),
			'post_excerpt' => $request->get_param( 'excerpt' ),
			'post_status'  => 'publish',
		);

		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// Save meta fields.
		$author = $request->get_param( 'author' );
		if ( ! empty( $author ) ) {
			update_post_meta( $post_id, '_book_author', $author );
		}

		$isbn = $request->get_param( 'isbn' );
		if ( ! empty( $isbn ) ) {
			update_post_meta( $post_id, '_book_isbn', $isbn );
		}

		// Assign genres.
		$genres = $request->get_param( 'genre' );
		if ( ! empty( $genres ) ) {
			wp_set_object_terms( $post_id, array_map( 'intval', $genres ), Genre_Taxonomy::TAXONOMY );
		}

		$post     = get_post( $post_id );
		$response = rest_ensure_response( self::prepare_book_for_response( $post ) );
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * Prepare a book for the REST response.
	 *
	 * @param \WP_Post $post The post object.
	 * @return array
	 */
	public static function prepare_book_for_response( $post ) {
		$genres = wp_get_object_terms( $post->ID, Genre_Taxonomy::TAXONOMY );

		return array(
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'content' => apply_filters( 'the_content', $post->post_content ),
			'excerpt' => get_the_excerpt( $post ),
			'author'  => get_post_meta( $post->ID, '_book_author', true ),
			'isbn'    => get_post_meta( $post->ID, '_book_isbn', true ),
			'genres'  => array_map(
				function ( $term ) {
					return array(
						'id'   => $term->term_id,
						'name' => $term->name,
						'slug' => $term->slug,
					);
				},
				$genres
			),
			'link'    => get_permalink( $post ),
			'date'    => mysql_to_rfc3339( $post->post_date ),
		);
	}
}
