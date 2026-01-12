<?php
/**
 * Book Details Meta Box.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

/**
 * Class Meta_Box
 *
 * Handles the book details meta box in the admin.
 */
class Meta_Box {

	/**
	 * Meta box ID.
	 *
	 * @var string
	 */
	const META_BOX_ID = 'sample_plugin_book_details';

	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'sample_plugin_save_book_details';

	/**
	 * Nonce name.
	 *
	 * @var string
	 */
	const NONCE_NAME = 'sample_plugin_book_details_nonce';

	/**
	 * Meta keys.
	 *
	 * @var array
	 */
	const META_KEYS = array(
		'author'           => '_book_author',
		'isbn'             => '_book_isbn',
		'publication_year' => '_book_publication_year',
		'pages'            => '_book_pages',
	);

	/**
	 * Initialize the class.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_box' ) );
		add_action( 'save_post_' . Book_CPT::POST_TYPE, array( __CLASS__, 'save_meta_box' ), 10, 2 );
	}

	/**
	 * Register the meta box.
	 */
	public static function register_meta_box() {
		add_meta_box(
			self::META_BOX_ID,
			__( 'Book Details', 'sample-plugin' ),
			array( __CLASS__, 'render_meta_box' ),
			Book_CPT::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Check if the meta box is registered.
	 *
	 * @return bool
	 */
	public static function is_registered() {
		global $wp_meta_boxes;

		return isset( $wp_meta_boxes[ Book_CPT::POST_TYPE ]['normal']['high'][ self::META_BOX_ID ] );
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post The post object.
	 */
	public static function render_meta_box( $post ) {
		// Add nonce for security.
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		// Get existing values.
		$author           = get_post_meta( $post->ID, self::META_KEYS['author'], true );
		$isbn             = get_post_meta( $post->ID, self::META_KEYS['isbn'], true );
		$publication_year = get_post_meta( $post->ID, self::META_KEYS['publication_year'], true );
		$pages            = get_post_meta( $post->ID, self::META_KEYS['pages'], true );
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="book_author"><?php esc_html_e( 'Author', 'sample-plugin' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="book_author"
						name="book_author"
						value="<?php echo esc_attr( $author ); ?>"
						class="regular-text"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="book_isbn"><?php esc_html_e( 'ISBN', 'sample-plugin' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="book_isbn"
						name="book_isbn"
						value="<?php echo esc_attr( $isbn ); ?>"
						class="regular-text"
						placeholder="978-0-000-00000-0"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="book_publication_year"><?php esc_html_e( 'Publication Year', 'sample-plugin' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						id="book_publication_year"
						name="book_publication_year"
						value="<?php echo esc_attr( $publication_year ); ?>"
						class="small-text"
						min="1000"
						max="<?php echo esc_attr( gmdate( 'Y' ) + 1 ); ?>"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="book_pages"><?php esc_html_e( 'Number of Pages', 'sample-plugin' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						id="book_pages"
						name="book_pages"
						value="<?php echo esc_attr( $pages ); ?>"
						class="small-text"
						min="1"
					/>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the meta box data.
	 *
	 * @param int      $post_id The post ID.
	 * @param \WP_Post $post    The post object.
	 */
	public static function save_meta_box( $post_id, $post ) {
		// Check nonce.
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save author.
		if ( isset( $_POST['book_author'] ) ) {
			$author = sanitize_text_field( wp_unslash( $_POST['book_author'] ) );
			update_post_meta( $post_id, self::META_KEYS['author'], $author );
		}

		// Save ISBN.
		if ( isset( $_POST['book_isbn'] ) ) {
			$isbn = sanitize_text_field( wp_unslash( $_POST['book_isbn'] ) );
			update_post_meta( $post_id, self::META_KEYS['isbn'], $isbn );
		}

		// Save publication year.
		if ( isset( $_POST['book_publication_year'] ) ) {
			$year = absint( $_POST['book_publication_year'] );
			if ( $year >= 1000 && $year <= ( (int) gmdate( 'Y' ) + 1 ) ) {
				update_post_meta( $post_id, self::META_KEYS['publication_year'], $year );
			} else {
				delete_post_meta( $post_id, self::META_KEYS['publication_year'] );
			}
		}

		// Save pages.
		if ( isset( $_POST['book_pages'] ) ) {
			$pages = absint( $_POST['book_pages'] );
			if ( $pages > 0 ) {
				update_post_meta( $post_id, self::META_KEYS['pages'], $pages );
			} else {
				delete_post_meta( $post_id, self::META_KEYS['pages'] );
			}
		}
	}

	/**
	 * Get meta value for a book.
	 *
	 * @param int    $post_id The post ID.
	 * @param string $key     The meta key (author, isbn, publication_year, pages).
	 * @return mixed
	 */
	public static function get_meta( $post_id, $key ) {
		if ( ! isset( self::META_KEYS[ $key ] ) ) {
			return null;
		}

		return get_post_meta( $post_id, self::META_KEYS[ $key ], true );
	}
}
