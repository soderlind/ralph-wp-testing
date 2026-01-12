<?php
/**
 * Book Custom Post Type.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

/**
 * Class Book_CPT
 *
 * Handles registration and functionality of the Book custom post type.
 */
class Book_CPT {

	/**
	 * Post type slug.
	 *
	 * @var string
	 */
	const POST_TYPE = 'book';

	/**
	 * Initialize the class.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the custom post type.
	 */
	public static function register() {
		$labels = array(
			'name'                  => _x( 'Books', 'Post Type General Name', 'sample-plugin' ),
			'singular_name'         => _x( 'Book', 'Post Type Singular Name', 'sample-plugin' ),
			'menu_name'             => __( 'Books', 'sample-plugin' ),
			'name_admin_bar'        => __( 'Book', 'sample-plugin' ),
			'archives'              => __( 'Book Archives', 'sample-plugin' ),
			'attributes'            => __( 'Book Attributes', 'sample-plugin' ),
			'parent_item_colon'     => __( 'Parent Book:', 'sample-plugin' ),
			'all_items'             => __( 'All Books', 'sample-plugin' ),
			'add_new_item'          => __( 'Add New Book', 'sample-plugin' ),
			'add_new'               => __( 'Add New', 'sample-plugin' ),
			'new_item'              => __( 'New Book', 'sample-plugin' ),
			'edit_item'             => __( 'Edit Book', 'sample-plugin' ),
			'update_item'           => __( 'Update Book', 'sample-plugin' ),
			'view_item'             => __( 'View Book', 'sample-plugin' ),
			'view_items'            => __( 'View Books', 'sample-plugin' ),
			'search_items'          => __( 'Search Book', 'sample-plugin' ),
			'not_found'             => __( 'Not found', 'sample-plugin' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'sample-plugin' ),
			'featured_image'        => __( 'Book Cover', 'sample-plugin' ),
			'set_featured_image'    => __( 'Set book cover', 'sample-plugin' ),
			'remove_featured_image' => __( 'Remove book cover', 'sample-plugin' ),
			'use_featured_image'    => __( 'Use as book cover', 'sample-plugin' ),
			'insert_into_item'      => __( 'Insert into book', 'sample-plugin' ),
			'uploaded_to_this_item' => __( 'Uploaded to this book', 'sample-plugin' ),
			'items_list'            => __( 'Books list', 'sample-plugin' ),
			'items_list_navigation' => __( 'Books list navigation', 'sample-plugin' ),
			'filter_items_list'     => __( 'Filter books list', 'sample-plugin' ),
		);

		$args = array(
			'label'               => __( 'Book', 'sample-plugin' ),
			'description'         => __( 'A collection of books', 'sample-plugin' ),
			'labels'              => $labels,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
			'taxonomies'          => array( 'genre' ),
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 5,
			'menu_icon'           => 'dashicons-book',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => true,
			'can_export'          => true,
			'has_archive'         => true,
			'exclude_from_search' => false,
			'publicly_queryable'  => true,
			'capability_type'     => 'post',
			'show_in_rest'        => true,
			'rest_base'           => 'books',
		);

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Check if the post type is registered.
	 *
	 * @return bool
	 */
	public static function is_registered() {
		return post_type_exists( self::POST_TYPE );
	}

	/**
	 * Get the post type object.
	 *
	 * @return \WP_Post_Type|null
	 */
	public static function get_post_type_object() {
		return get_post_type_object( self::POST_TYPE );
	}
}
