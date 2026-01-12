<?php
/**
 * Genre Taxonomy.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

/**
 * Class Genre_Taxonomy
 *
 * Handles registration and functionality of the Genre taxonomy.
 */
class Genre_Taxonomy {

	/**
	 * Taxonomy slug.
	 *
	 * @var string
	 */
	const TAXONOMY = 'genre';

	/**
	 * Initialize the class.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the taxonomy.
	 */
	public static function register() {
		$labels = array(
			'name'                       => _x( 'Genres', 'Taxonomy General Name', 'sample-plugin' ),
			'singular_name'              => _x( 'Genre', 'Taxonomy Singular Name', 'sample-plugin' ),
			'menu_name'                  => __( 'Genres', 'sample-plugin' ),
			'all_items'                  => __( 'All Genres', 'sample-plugin' ),
			'parent_item'                => __( 'Parent Genre', 'sample-plugin' ),
			'parent_item_colon'          => __( 'Parent Genre:', 'sample-plugin' ),
			'new_item_name'              => __( 'New Genre Name', 'sample-plugin' ),
			'add_new_item'               => __( 'Add New Genre', 'sample-plugin' ),
			'edit_item'                  => __( 'Edit Genre', 'sample-plugin' ),
			'update_item'                => __( 'Update Genre', 'sample-plugin' ),
			'view_item'                  => __( 'View Genre', 'sample-plugin' ),
			'separate_items_with_commas' => __( 'Separate genres with commas', 'sample-plugin' ),
			'add_or_remove_items'        => __( 'Add or remove genres', 'sample-plugin' ),
			'choose_from_most_used'      => __( 'Choose from the most used', 'sample-plugin' ),
			'popular_items'              => __( 'Popular Genres', 'sample-plugin' ),
			'search_items'               => __( 'Search Genres', 'sample-plugin' ),
			'not_found'                  => __( 'Not Found', 'sample-plugin' ),
			'no_terms'                   => __( 'No genres', 'sample-plugin' ),
			'items_list'                 => __( 'Genres list', 'sample-plugin' ),
			'items_list_navigation'      => __( 'Genres list navigation', 'sample-plugin' ),
		);

		$args = array(
			'labels'            => $labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'show_tagcloud'     => true,
			'show_in_rest'      => true,
			'rest_base'         => 'genres',
		);

		register_taxonomy( self::TAXONOMY, array( Book_CPT::POST_TYPE ), $args );
	}

	/**
	 * Check if the taxonomy is registered.
	 *
	 * @return bool
	 */
	public static function is_registered() {
		return taxonomy_exists( self::TAXONOMY );
	}

	/**
	 * Get the taxonomy object.
	 *
	 * @return \WP_Taxonomy|null
	 */
	public static function get_taxonomy_object() {
		return get_taxonomy( self::TAXONOMY );
	}
}
