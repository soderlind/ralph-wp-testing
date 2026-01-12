<?php
/**
 * Settings Page.
 *
 * @package SamplePlugin
 */

namespace SamplePlugin;

/**
 * Class Settings
 *
 * Handles the plugin settings page and options.
 */
class Settings {

	/**
	 * Option name in the database.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'sample_plugin_options';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'sample-plugin-settings';

	/**
	 * Default option values.
	 *
	 * @var array
	 */
	const DEFAULTS = array(
		'enable_feature'   => true,
		'books_per_page'   => 10,
		'show_author_info' => true,
	);

	/**
	 * Initialize the class.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Add the settings page to the admin menu.
	 */
	public static function add_menu_page() {
		add_options_page(
			__( 'Sample Plugin Settings', 'sample-plugin' ),
			__( 'Sample Plugin', 'sample-plugin' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public static function register_settings() {
		register_setting(
			self::PAGE_SLUG,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_options' ),
				'default'           => self::DEFAULTS,
			)
		);

		// Add settings section.
		add_settings_section(
			'sample_plugin_general',
			__( 'General Settings', 'sample-plugin' ),
			array( __CLASS__, 'render_section' ),
			self::PAGE_SLUG
		);

		// Add settings fields.
		add_settings_field(
			'enable_feature',
			__( 'Enable Feature', 'sample-plugin' ),
			array( __CLASS__, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'sample_plugin_general',
			array(
				'label_for' => 'enable_feature',
				'field'     => 'enable_feature',
			)
		);

		add_settings_field(
			'books_per_page',
			__( 'Books Per Page', 'sample-plugin' ),
			array( __CLASS__, 'render_number_field' ),
			self::PAGE_SLUG,
			'sample_plugin_general',
			array(
				'label_for' => 'books_per_page',
				'field'     => 'books_per_page',
			)
		);

		add_settings_field(
			'show_author_info',
			__( 'Show Author Info', 'sample-plugin' ),
			array( __CLASS__, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'sample_plugin_general',
			array(
				'label_for' => 'show_author_info',
				'field'     => 'show_author_info',
			)
		);
	}

	/**
	 * Sanitize options before saving.
	 *
	 * @param array $input The input values.
	 * @return array The sanitized values.
	 */
	public static function sanitize_options( $input ) {
		$sanitized = array();

		// Sanitize enable_feature.
		$sanitized[ 'enable_feature' ] = isset( $input[ 'enable_feature' ] ) && $input[ 'enable_feature' ] ? true : false;

		// Sanitize books_per_page.
		$sanitized[ 'books_per_page' ] = isset( $input[ 'books_per_page' ] )
			? absint( $input[ 'books_per_page' ] )
			: self::DEFAULTS[ 'books_per_page' ];

		// Ensure books_per_page is within reasonable bounds.
		if ( $sanitized[ 'books_per_page' ] < 1 ) {
			$sanitized[ 'books_per_page' ] = 1;
		}
		if ( $sanitized[ 'books_per_page' ] > 100 ) {
			$sanitized[ 'books_per_page' ] = 100;
		}

		// Sanitize show_author_info.
		$sanitized[ 'show_author_info' ] = isset( $input[ 'show_author_info' ] ) && $input[ 'show_author_info' ] ? true : false;

		return $sanitized;
	}

	/**
	 * Get plugin options.
	 *
	 * @return array The plugin options.
	 */
	public static function get_options() {
		$options = get_option( self::OPTION_NAME, self::DEFAULTS );
		return wp_parse_args( $options, self::DEFAULTS );
	}

	/**
	 * Render the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE_SLUG );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render settings section description.
	 */
	public static function render_section() {
		echo '<p>' . esc_html__( 'Configure the Sample Plugin settings below.', 'sample-plugin' ) . '</p>';
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array $args Field arguments.
	 */
	public static function render_checkbox_field( $args ) {
		$options = self::get_options();
		$field   = $args[ 'field' ];
		$value   = isset( $options[ $field ] ) ? $options[ $field ] : false;
		?>
		<input type="checkbox" id="<?php echo esc_attr( $field ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field . ']' ); ?>" value="1" <?php checked( $value, true ); ?> />
		<?php
	}

	/**
	 * Render a number field.
	 *
	 * @param array $args Field arguments.
	 */
	public static function render_number_field( $args ) {
		$options = self::get_options();
		$field   = $args[ 'field' ];
		$value   = isset( $options[ $field ] ) ? $options[ $field ] : self::DEFAULTS[ $field ];
		?>
		<input type="number" id="<?php echo esc_attr( $field ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>"
			min="1" max="100" step="1" />
		<?php
	}
}
