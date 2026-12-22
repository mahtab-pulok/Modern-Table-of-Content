<?php
/**
 * Settings page: Settings > Modern TOC
 *
 * Tabs:
 * 1. Gutenberg Block Settings             - title, list style, sticky, excluded heading levels
 * 2. Gutenberg Block Responsive Condition - show the block on mobile / tablet / desktop
 * 3. Sidebar Widget Settings              - title, content selector, height, sticky, offsets, skipped headings
 * 4. Sidebar Widget Responsive Condition  - show the widget on mobile / tablet / desktop, plus the
 *    "Switch by Sidebar Breakpoint" option that swaps block and widget at one width
 * 5. Info                                 - core features and important notes (no settings)
 *
 * @package ModernTOC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class MTOC_Settings {

	const OPTION    = 'mtoc_settings';
	const PAGE_SLUG = 'modern-toc';
	const GROUP     = 'mtoc_settings_group';

	/**
	 * Singleton instance.
	 *
	 * @var MTOC_Settings|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return MTOC_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Settings tabs, in display order.
	 *
	 * @return array slug => label
	 */
	public static function tabs() {
		return array(
			'general'           => __( 'Gutenberg Block Settings', 'modern-table-of-content' ),
			'responsive'        => __( 'Gutenberg Block Responsive Condition', 'modern-table-of-content' ),
			'widget'            => __( 'Sidebar Widget Settings', 'modern-table-of-content' ),
			'widget-responsive' => __( 'Sidebar Widget Responsive Condition', 'modern-table-of-content' ),
			'info'              => __( 'Info', 'modern-table-of-content' ),
		);
	}

	/**
	 * Key prefixes of the two Responsive Condition tabs ('' = Gutenberg block).
	 *
	 * @return array
	 */
	private static function responsive_prefixes() {
		return array( '', 'widget_' );
	}

	/**
	 * Default values of one Responsive Condition tab.
	 *
	 * @param string $prefix  Key prefix.
	 * @param bool   $mobile  Mobile Only switch.
	 * @param bool   $tablet  Tablet Only switch.
	 * @param bool   $desktop Desktop Only switch.
	 * @return array
	 */
	private static function responsive_defaults( $prefix, $mobile, $tablet, $desktop ) {
		return array(
			$prefix . 'mobile_only'  => $mobile,
			$prefix . 'mobile_max'   => 767,
			$prefix . 'tablet_only'  => $tablet,
			$prefix . 'tablet_min'   => 768,
			$prefix . 'tablet_max'   => 1024,
			$prefix . 'desktop_only' => $desktop,
			$prefix . 'desktop_min'  => 1025,
		);
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array_merge(
			array(
				// Gutenberg Block Settings.
				'title'            => __( 'Table of Contents', 'modern-table-of-content' ),
				'list_style'       => 'ul',
				'exclude_headings' => array( 'h4', 'h5', 'h6' ),
				'sticky'           => true,
				'sticky_top'       => 70,
			),
			self::responsive_defaults( '', true, true, false ), // Gutenberg block: mobile + tablet on, desktop off.
			array(
				// Sidebar Widget Settings.
				'widget_title'            => __( 'TABLE OF CONTENTS', 'modern-table-of-content' ),
				'widget_content_selector' => '.entry-content',
				'widget_max_height'       => 250,
				'widget_sticky'           => true,
				'widget_sticky_top'       => 80,
				'widget_sticky_bottom'    => 24,
				'widget_sticky_min_width' => 922,
				'widget_active_offset'    => 120,
				'widget_skip_headings'    => "table of contents\ntoc",
				'widget_show_hide_link'   => true,
			),
			self::responsive_defaults( 'widget_', false, false, true ), // Sidebar widget: desktop only.
			array(
				// Switch by Sidebar Breakpoint (block <-> widget).
				'sidebar_switch'         => false,
				'sidebar_collapse_width' => 1024,
			)
		);
	}

	/**
	 * Allowed list styles.
	 *
	 * @return array
	 */
	public static function list_styles() {
		return array(
			'div' => __( 'None', 'modern-table-of-content' ),
			'ol'  => __( 'Numbered', 'modern-table-of-content' ),
			'ul'  => __( 'Unordered', 'modern-table-of-content' ),
		);
	}

	/**
	 * Heading level choices.
	 *
	 * @return array
	 */
	public static function heading_levels() {
		return array(
			'h1' => __( 'Heading H1', 'modern-table-of-content' ),
			'h2' => __( 'Heading H2', 'modern-table-of-content' ),
			'h3' => __( 'Heading H3', 'modern-table-of-content' ),
			'h4' => __( 'Heading H4', 'modern-table-of-content' ),
			'h5' => __( 'Heading H5', 'modern-table-of-content' ),
			'h6' => __( 'Heading H6', 'modern-table-of-content' ),
		);
	}

	/**
	 * Lowercase a string (UTF-8 aware when mbstring is available).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * The "skip headings" textarea as a clean list (lowercase, unique, no empty lines).
	 *
	 * @param array $settings Plugin settings.
	 * @return array
	 */
	public static function skip_list( $settings ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $settings['widget_skip_headings'] );
		$lines = array_map( 'trim', $lines );
		$lines = array_map( array( __CLASS__, 'lower' ), $lines );
		return array_values( array_unique( array_filter( $lines, 'strlen' ) ) );
	}

	/**
	 * Get saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, $defaults );

		if ( ! isset( self::list_styles()[ $settings['list_style'] ] ) ) {
			$settings['list_style'] = $defaults['list_style'];
		}

		$settings['exclude_headings'] = is_array( $settings['exclude_headings'] )
			? array_values( array_intersect( array_keys( self::heading_levels() ), $settings['exclude_headings'] ) )
			: $defaults['exclude_headings'];

		foreach ( array( 'sticky', 'widget_sticky', 'widget_show_hide_link', 'sidebar_switch' ) as $key ) {
			$settings[ $key ] = (bool) $settings[ $key ];
		}
		foreach ( array( 'sticky_top', 'widget_max_height', 'widget_sticky_top', 'widget_sticky_bottom', 'widget_sticky_min_width', 'widget_active_offset', 'sidebar_collapse_width' ) as $key ) {
			$settings[ $key ] = absint( $settings[ $key ] );
		}

		$settings['widget_title']            = (string) $settings['widget_title'];
		$settings['widget_content_selector'] = '' !== trim( (string) $settings['widget_content_selector'] ) ? (string) $settings['widget_content_selector'] : $defaults['widget_content_selector'];
		$settings['widget_skip_headings']    = (string) $settings['widget_skip_headings'];

		foreach ( self::responsive_prefixes() as $prefix ) {
			foreach ( array( 'mobile_only', 'tablet_only', 'desktop_only' ) as $key ) {
				$settings[ $prefix . $key ] = (bool) $settings[ $prefix . $key ];
			}
			foreach ( array( 'mobile_max', 'tablet_min', 'tablet_max', 'desktop_min' ) as $key ) {
				$settings[ $prefix . $key ] = absint( $settings[ $prefix . $key ] );
			}
		}

		return $settings;
	}

	/**
	 * Register the option.
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Read a pixel value from the form. Accepts "80" as well as "80px".
	 *
	 * @param array  $input   Raw form input.
	 * @param string $key     Field key.
	 * @param int    $default Fallback when empty / invalid.
	 * @param int    $max     Upper limit.
	 * @return int
	 */
	private static function px( $input, $key, $default, $max = 10000 ) {
		$raw = isset( $input[ $key ] ) ? preg_replace( '/[^0-9]/', '', (string) $input[ $key ] ) : '';
		return '' !== $raw ? min( absint( $raw ), $max ) : $default;
	}

	/**
	 * Sanitize submitted values. Also handles the "Reset Options" button.
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public function sanitize( $input ) {
		// Nonce is already verified by options.php before this callback runs.
		if ( isset( $_POST['mtoc_reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			add_settings_error(
				'mtoc_messages',
				'mtoc_reset',
				__( 'Options have been reset to defaults.', 'modern-table-of-content' ),
				'updated'
			);
			return self::defaults();
		}

		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();
		$swapped  = false;

		/* Tab 1: Gutenberg Block Settings. */
		$clean['title'] = isset( $input['title'] ) ? sanitize_text_field( wp_unslash( $input['title'] ) ) : $defaults['title'];

		$style               = isset( $input['list_style'] ) ? sanitize_key( $input['list_style'] ) : $defaults['list_style'];
		$clean['list_style'] = isset( self::list_styles()[ $style ] ) ? $style : $defaults['list_style'];

		$excluded                  = isset( $input['exclude_headings'] ) && is_array( $input['exclude_headings'] ) ? array_map( 'sanitize_key', $input['exclude_headings'] ) : array();
		$clean['exclude_headings'] = array_values( array_intersect( array_keys( self::heading_levels() ), $excluded ) );

		// A checkbox that is off is not submitted at all.
		$clean['sticky']     = ! empty( $input['sticky'] );
		$clean['sticky_top'] = self::px( $input, 'sticky_top', $defaults['sticky_top'], 500 );

		/* Tab 3: Sidebar Widget Settings. */
		$clean['widget_title'] = isset( $input['widget_title'] ) ? sanitize_text_field( wp_unslash( $input['widget_title'] ) ) : $defaults['widget_title'];

		$selector                         = isset( $input['widget_content_selector'] ) ? sanitize_text_field( wp_unslash( $input['widget_content_selector'] ) ) : '';
		$clean['widget_content_selector'] = '' !== $selector ? $selector : $defaults['widget_content_selector'];

		$clean['widget_max_height']       = max( 50, self::px( $input, 'widget_max_height', $defaults['widget_max_height'], 2000 ) );
		$clean['widget_sticky']           = ! empty( $input['widget_sticky'] );
		$clean['widget_sticky_top']       = self::px( $input, 'widget_sticky_top', $defaults['widget_sticky_top'], 500 );
		$clean['widget_sticky_bottom']    = self::px( $input, 'widget_sticky_bottom', $defaults['widget_sticky_bottom'], 500 );
		$clean['widget_sticky_min_width'] = self::px( $input, 'widget_sticky_min_width', $defaults['widget_sticky_min_width'] );
		$clean['widget_active_offset']    = self::px( $input, 'widget_active_offset', $defaults['widget_active_offset'], 1000 );
		$clean['widget_show_hide_link']   = ! empty( $input['widget_show_hide_link'] );

		if ( isset( $input['widget_skip_headings'] ) ) {
			$skip                         = self::skip_list( array( 'widget_skip_headings' => sanitize_textarea_field( wp_unslash( $input['widget_skip_headings'] ) ) ) );
			$clean['widget_skip_headings'] = implode( "\n", $skip );
		} else {
			$clean['widget_skip_headings'] = $defaults['widget_skip_headings'];
		}

		/* Switch by Sidebar Breakpoint (shown on tab 4, applies to the block and the widget). */
		$clean['sidebar_switch']         = ! empty( $input['sidebar_switch'] );
		$clean['sidebar_collapse_width'] = max( 1, self::px( $input, 'sidebar_collapse_width', $defaults['sidebar_collapse_width'] ) );

		/* Tabs 2 and 4: Responsive Condition (Gutenberg block and sidebar widget). */
		foreach ( self::responsive_prefixes() as $prefix ) {
			$clean[ $prefix . 'mobile_only' ]  = ! empty( $input[ $prefix . 'mobile_only' ] );
			$clean[ $prefix . 'mobile_max' ]   = self::px( $input, $prefix . 'mobile_max', $defaults[ $prefix . 'mobile_max' ] );
			$clean[ $prefix . 'tablet_only' ]  = ! empty( $input[ $prefix . 'tablet_only' ] );
			$clean[ $prefix . 'tablet_min' ]   = self::px( $input, $prefix . 'tablet_min', $defaults[ $prefix . 'tablet_min' ] );
			$clean[ $prefix . 'tablet_max' ]   = self::px( $input, $prefix . 'tablet_max', $defaults[ $prefix . 'tablet_max' ] );
			$clean[ $prefix . 'desktop_only' ] = ! empty( $input[ $prefix . 'desktop_only' ] );
			$clean[ $prefix . 'desktop_min' ]  = self::px( $input, $prefix . 'desktop_min', $defaults[ $prefix . 'desktop_min' ] );

			if ( $clean[ $prefix . 'tablet_min' ] > $clean[ $prefix . 'tablet_max' ] ) {
				$swap                              = $clean[ $prefix . 'tablet_min' ];
				$clean[ $prefix . 'tablet_min' ] = $clean[ $prefix . 'tablet_max' ];
				$clean[ $prefix . 'tablet_max' ] = $swap;
				$swapped                           = true;
			}
		}

		if ( $swapped ) {
			add_settings_error(
				'mtoc_messages',
				'mtoc_range',
				__( 'A tablet minimum width was larger than its maximum width, so the two values were swapped.', 'modern-table-of-content' ),
				'warning'
			);
			// WordPress only adds its own message when there are no other notices.
			add_settings_error( 'mtoc_messages', 'mtoc_saved', __( 'Settings saved.', 'modern-table-of-content' ), 'success' );
		}

		return $clean;
	}

	/**
	 * Add Settings > Modern TOC.
	 */
	public function add_menu() {
		add_options_page(
			__( 'Modern Table of Content', 'modern-table-of-content' ),
			__( 'Modern TOC', 'modern-table-of-content' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load admin CSS/JS on our page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'mtoc-admin', MTOC_URL . 'assets/css/admin.css', array(), MTOC_VERSION );
		wp_enqueue_script( 'mtoc-admin', MTOC_URL . 'assets/js/admin.js', array(), MTOC_VERSION, true );
	}

	/**
	 * Print a number input with a "px" suffix.
	 *
	 * @param string $id    Input id.
	 * @param string $key   Option key.
	 * @param string $label Field label.
	 * @param int    $value Current value.
	 * @param int    $max   Maximum allowed.
	 */
	private function px_field( $id, $key, $label, $value, $max = 10000 ) {
		?>
		<div class="mtoc-range__item">
			<label class="mtoc-range__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<span class="mtoc-unit-input">
				<input type="number" id="<?php echo esc_attr( $id ); ?>" class="mtoc-field__input" name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" min="0" max="<?php echo esc_attr( $max ); ?>" step="1" />
				<span class="mtoc-unit">px</span>
			</span>
		</div>
		<?php
	}

	/**
	 * Print an On / Off switch.
	 *
	 * @param string $id      Input id.
	 * @param string $key     Option key.
	 * @param bool   $checked Current state.
	 * @param string $label   Screen-reader label.
	 * @param string $target  Optional ids (space separated) of elements to show only while the switch is on.
	 * @param string $dim     Optional ids (space separated) of elements to grey out while the switch is on.
	 */
	private function switch_field( $id, $key, $checked, $label, $target = '', $dim = '' ) {
		?>
		<label class="mtoc-switch">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>" value="1" <?php checked( $checked ); ?> <?php echo '' !== $target ? 'data-mtoc-toggle="' . esc_attr( $target ) . '"' : ''; ?> <?php echo '' !== $dim ? 'data-mtoc-dim="' . esc_attr( $dim ) . '"' : ''; ?> />
			<span class="mtoc-switch__slider"></span>
			<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}

	/**
	 * Print a text input field with label and description.
	 *
	 * @param string $id    Input id.
	 * @param string $key   Option key.
	 * @param string $label Label.
	 * @param string $value Current value.
	 * @param string $desc  Description.
	 */
	private function text_field( $id, $key, $label, $value, $desc ) {
		?>
		<div class="mtoc-field">
			<label class="mtoc-field__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="text" id="<?php echo esc_attr( $id ); ?>" class="mtoc-field__input" name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<p class="mtoc-field__desc"><?php echo esc_html( $desc ); ?></p>
		</div>
		<?php
	}

	/**
	 * Print the Mobile / Tablet / Desktop rows (label -> switch -> width box(es)).
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $prefix   '' for the Gutenberg block, 'widget_' for the sidebar widget.
	 * @param string $intro    Intro text.
	 * @param string $extra    Optional method name printing extra content between the intro and the rows.
	 */
	private function responsive_fields( $settings, $prefix, $intro, $extra = '' ) {
		$idp     = str_replace( '_', '-', $prefix ); // '' or 'widget-'.
		$devices = array(
			'mobile'  => array(
				__( 'Mobile Only', 'modern-table-of-content' ),
				array( array( 'mobile_max', __( 'Mobile Maximum Width', 'modern-table-of-content' ) ) ),
			),
			'tablet'  => array(
				__( 'Tablet Only', 'modern-table-of-content' ),
				array(
					array( 'tablet_min', __( 'Tablet Minimum Width', 'modern-table-of-content' ) ),
					array( 'tablet_max', __( 'Tablet Maximum Width', 'modern-table-of-content' ) ),
				),
			),
			'desktop' => array(
				__( 'Desktop Only', 'modern-table-of-content' ),
				array( array( 'desktop_min', __( 'Desktop Minimum Width', 'modern-table-of-content' ) ) ),
			),
		);
		?>
		<p class="mtoc-field__desc mtoc-intro"><?php echo esc_html( $intro ); ?></p>

		<?php
		if ( '' !== $extra ) {
			$this->$extra( $settings );
		}
		?>

		<div class="mtoc-devices<?php echo $settings['sidebar_switch'] ? ' mtoc-dimmed' : ''; ?>" id="mtoc-devices-<?php echo '' === $prefix ? 'block' : 'widget'; ?>">
			<?php foreach ( $devices as $device => $data ) : ?>
				<?php
				$is_on     = $settings[ $prefix . $device . '_only' ];
				$fields_id = 'mtoc-' . $idp . $device . '-fields';
				?>
				<div class="mtoc-field mtoc-device">
					<span class="mtoc-field__label"><?php echo esc_html( $data[0] ); ?></span>
					<?php $this->switch_field( 'mtoc-' . $idp . $device . '-only', $prefix . $device . '_only', $is_on, $data[0], $fields_id ); ?>
					<div class="mtoc-range<?php echo $is_on ? '' : ' mtoc-hidden'; ?>" id="<?php echo esc_attr( $fields_id ); ?>">
						<?php foreach ( $data[1] as $field ) : ?>
							<?php $this->px_field( 'mtoc-' . $idp . str_replace( '_', '-', $field[0] ), $prefix . $field[0], $field[1], $settings[ $prefix . $field[0] ] ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Notice on the Gutenberg Block Responsive Condition tab while the automatic swap is on.
	 *
	 * @param array $settings Plugin settings.
	 */
	private function block_switch_notice( $settings ) {
		?>
		<div class="mtoc-notice<?php echo $settings['sidebar_switch'] ? '' : ' mtoc-hidden'; ?>" id="mtoc-block-notice">
			<?php esc_html_e( 'Switch by Sidebar Breakpoint is on, so the switches below are ignored: the block is shown at the Sidebar Collapse Width and below, and hidden above it. Change this under Sidebar Widget Responsive Condition.', 'modern-table-of-content' ); ?>
		</div>
		<?php
	}

	/**
	 * "Switch by Sidebar Breakpoint" option, on the Sidebar Widget Responsive Condition tab.
	 *
	 * @param array $settings Plugin settings.
	 */
	private function sidebar_switch_fields( $settings ) {
		?>
		<div class="mtoc-field mtoc-auto-switch">
			<span class="mtoc-field__label"><?php esc_html_e( 'Switch by Sidebar Breakpoint', 'modern-table-of-content' ); ?></span>
			<?php $this->switch_field( 'mtoc-sidebar-switch', 'sidebar_switch', $settings['sidebar_switch'], __( 'Switch by Sidebar Breakpoint', 'modern-table-of-content' ), 'mtoc-sidebar-switch-fields mtoc-block-notice', 'mtoc-devices-block mtoc-devices-widget' ); ?>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Show the Gutenberg block and the sidebar widget one at a time. While your theme has moved the sidebar under the content (small screens) the Gutenberg block is shown and the widget is hidden. While the sidebar is in its normal place (wide screens) the widget is shown and the block is hidden. When this is on, the Mobile / Tablet / Desktop switches in both Responsive Condition tabs are ignored.', 'modern-table-of-content' ); ?></p>

			<div id="mtoc-sidebar-switch-fields"<?php echo $settings['sidebar_switch'] ? '' : ' class="mtoc-hidden"'; ?>>
				<div class="mtoc-range">
					<?php $this->px_field( 'mtoc-sidebar-collapse-width', 'sidebar_collapse_width', __( 'Sidebar Collapse Width', 'modern-table-of-content' ), $settings['sidebar_collapse_width'] ); ?>
				</div>
				<p class="mtoc-field__desc"><?php esc_html_e( 'The screen width at which your theme moves the sidebar below the content, for example 1024. At this width and below the Gutenberg block is shown; above it the sidebar widget is shown.', 'modern-table-of-content' ); ?></p>
			</div>
		</div>

		<hr class="mtoc-settings__divider" />
		<?php
	}

	/**
	 * Tab 1: Gutenberg Block Settings.
	 *
	 * @param array $settings Plugin settings.
	 */
	private function panel_general( $settings ) {
		$name = self::OPTION;

		$this->text_field( 'mtoc-title', 'title', __( 'Table of Contents Title', 'modern-table-of-content' ), $settings['title'], __( 'Enter the default title to use for the Table of Contents block.', 'modern-table-of-content' ) );
		?>

		<div class="mtoc-field">
			<label class="mtoc-field__label" for="mtoc-list-style"><?php esc_html_e( 'Table of Contents List style', 'modern-table-of-content' ); ?></label>
			<select id="mtoc-list-style" class="mtoc-field__input" name="<?php echo esc_attr( $name ); ?>[list_style]">
				<?php foreach ( self::list_styles() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['list_style'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Select the default list style for the Table of Contents block.', 'modern-table-of-content' ); ?></p>
		</div>

		<div class="mtoc-field">
			<span class="mtoc-field__label"><?php esc_html_e( 'Sticky Table of Content', 'modern-table-of-content' ); ?></span>
			<?php $this->switch_field( 'mtoc-sticky', 'sticky', $settings['sticky'], __( 'Sticky Table of Content', 'modern-table-of-content' ), 'mtoc-sticky-top-field' ); ?>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Keep the Table of Contents stuck to the top of the screen while the visitor scrolls. Turn it off to let it scroll with the page.', 'modern-table-of-content' ); ?></p>
		</div>

		<div class="mtoc-field mtoc-sticky-top<?php echo $settings['sticky'] ? '' : ' mtoc-hidden'; ?>" id="mtoc-sticky-top-field">
			<div class="mtoc-range">
				<?php $this->px_field( 'mtoc-sticky-top', 'sticky_top', __( 'Sticky Top Margin', 'modern-table-of-content' ), $settings['sticky_top'], 500 ); ?>
			</div>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Distance from the top of the screen while sticky, for example 70 or 80. Increase it if your theme has a sticky header.', 'modern-table-of-content' ); ?></p>
		</div>

		<hr class="mtoc-settings__divider" />

		<div class="mtoc-field">
			<span class="mtoc-field__label"><?php esc_html_e( 'Table of Contents Exclude Headings', 'modern-table-of-content' ); ?></span>
			<button type="button" class="button mtoc-select-all" id="mtoc-select-all"><?php esc_html_e( 'Select / Deselect All', 'modern-table-of-content' ); ?></button>
			<ul class="mtoc-checks" id="mtoc-exclude-list">
				<?php foreach ( self::heading_levels() as $value => $label ) : ?>
					<li>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[exclude_headings][]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $settings['exclude_headings'], true ) ); ?> />
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Choose the headings to exclude from the Table of Contents block.', 'modern-table-of-content' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Tab 3: Sidebar Widget Settings.
	 *
	 * @param array $settings Plugin settings.
	 */
	private function panel_widget( $settings ) {
		$name = self::OPTION;

		$this->text_field( 'mtoc-widget-title', 'widget_title', __( 'Widget Title', 'modern-table-of-content' ), $settings['widget_title'], __( 'The heading shown at the top of the Table of Contents sidebar widget.', 'modern-table-of-content' ) );

		$this->text_field( 'mtoc-widget-content-selector', 'widget_content_selector', __( 'Content Selector', 'modern-table-of-content' ), $settings['widget_content_selector'], __( 'CSS selector of the element that wraps your post content. Most classic themes (Astra, GeneratePress, Divi, OceanWP): .entry-content. Block themes (Twenty Twenty-Four and similar): .wp-block-post-content. If the widget does not appear at all, check this first.', 'modern-table-of-content' ) );
		?>

		<div class="mtoc-field">
			<div class="mtoc-range">
				<?php $this->px_field( 'mtoc-widget-max-height', 'widget_max_height', __( 'Maximum Height', 'modern-table-of-content' ), $settings['widget_max_height'], 2000 ); ?>
			</div>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Height limit of the outline box. When the list is taller, it scrolls inside the box.', 'modern-table-of-content' ); ?></p>
		</div>

		<hr class="mtoc-settings__divider" />

		<div class="mtoc-field">
			<span class="mtoc-field__label"><?php esc_html_e( 'Sticky Sidebar Widget', 'modern-table-of-content' ); ?></span>
			<?php $this->switch_field( 'mtoc-widget-sticky', 'widget_sticky', $settings['widget_sticky'], __( 'Sticky Sidebar Widget', 'modern-table-of-content' ), 'mtoc-widget-sticky-fields' ); ?>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Keep the widget pinned while the visitor reads the article. It scrolls away again when the article ends. Turn it off to let the widget scroll with the page.', 'modern-table-of-content' ); ?></p>
		</div>

		<div class="mtoc-field<?php echo $settings['widget_sticky'] ? '' : ' mtoc-hidden'; ?>" id="mtoc-widget-sticky-fields">
			<div class="mtoc-range">
				<?php $this->px_field( 'mtoc-widget-sticky-top', 'widget_sticky_top', __( 'Sticky Top Gap', 'modern-table-of-content' ), $settings['widget_sticky_top'], 500 ); ?>
				<?php $this->px_field( 'mtoc-widget-sticky-bottom', 'widget_sticky_bottom', __( 'Sticky Bottom Gap', 'modern-table-of-content' ), $settings['widget_sticky_bottom'], 500 ); ?>
				<?php $this->px_field( 'mtoc-widget-sticky-min-width', 'widget_sticky_min_width', __( 'Sticky Minimum Screen Width', 'modern-table-of-content' ), $settings['widget_sticky_min_width'] ); ?>
			</div>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Top gap: space kept between the widget and the top of the screen while pinned. Bottom gap: space kept between the widget and the end of the article. Minimum screen width: the widget is only pinned from this screen width up, because below it most themes move the sidebar under the content.', 'modern-table-of-content' ); ?></p>
		</div>

		<hr class="mtoc-settings__divider" />

		<div class="mtoc-field">
			<div class="mtoc-range">
				<?php $this->px_field( 'mtoc-widget-active-offset', 'widget_active_offset', __( 'Active Heading Offset', 'modern-table-of-content' ), $settings['widget_active_offset'], 1000 ); ?>
			</div>
			<p class="mtoc-field__desc"><?php esc_html_e( 'How far from the top of the screen a heading must be before it is highlighted as the current one. Lower it if your theme has a tall sticky header covering that area.', 'modern-table-of-content' ); ?></p>
		</div>

		<div class="mtoc-field">
			<label class="mtoc-field__label" for="mtoc-widget-skip-headings"><?php esc_html_e( 'Skip Headings', 'modern-table-of-content' ); ?></label>
			<textarea id="mtoc-widget-skip-headings" class="mtoc-field__input mtoc-field__textarea" name="<?php echo esc_attr( $name ); ?>[widget_skip_headings]" rows="4"><?php echo esc_textarea( $settings['widget_skip_headings'] ); ?></textarea>
			<p class="mtoc-field__desc"><?php esc_html_e( 'One heading text per line (not case sensitive). Headings with exactly this text are left out of the widget, for example a "Table of Contents" heading that an SEO plugin adds to the post.', 'modern-table-of-content' ); ?></p>
		</div>

		<div class="mtoc-field">
			<span class="mtoc-field__label"><?php esc_html_e( 'Show "Hide table of contents" link', 'modern-table-of-content' ); ?></span>
			<?php $this->switch_field( 'mtoc-widget-show-hide-link', 'widget_show_hide_link', $settings['widget_show_hide_link'], __( 'Show "Hide table of contents" link', 'modern-table-of-content' ) ); ?>
			<p class="mtoc-field__desc"><?php esc_html_e( 'Show the small link under the widget that lets the visitor collapse the outline.', 'modern-table-of-content' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Core features shown on the Info tab.
	 *
	 * @return array List of [ title, text ].
	 */
	public static function info_features() {
		return array(
			array(
				__( 'Gutenberg block', 'modern-table-of-content' ),
				__( 'Add the Modern Table of Content block to a post or page and it builds the list from your Heading blocks. Rename, hide or re-link any entry in the editor. Rank Math FAQ and HowTo questions are listed too.', 'modern-table-of-content' ),
			),
			array(
				__( 'Automatic heading links', 'modern-table-of-content' ),
				__( 'Headings without an anchor get one automatically, including Bengali and other non-Latin headings, so every entry jumps to the right place. Links you edit by hand are kept.', 'modern-table-of-content' ),
			),
			array(
				__( 'Sticky Table of Content', 'modern-table-of-content' ),
				__( 'The block can stay at the top of the screen while the reader scrolls. Turn it on or off and set the sticky top margin (70px by default) to clear a sticky theme header.', 'modern-table-of-content' ),
			),
			array(
				__( 'Sticky sidebar widget', 'modern-table-of-content' ),
				__( 'A sidebar widget with an outline of the H2 and H3 headings. The heading being read is highlighted, sub-sections open as the reader reaches them, and the list scrolls inside a box with a maximum height.', 'modern-table-of-content' ),
			),
			array(
				__( 'Responsive Condition', 'modern-table-of-content' ),
				__( 'Choose where the block and the widget are shown with Mobile Only, Tablet Only and Desktop Only, in any combination. Breakpoints are editable (767, 768 to 1024 and 1025 by default), and each has its own tab.', 'modern-table-of-content' ),
			),
			array(
				__( 'Switch by Sidebar Breakpoint', 'modern-table-of-content' ),
				__( 'One width swaps the two. When your theme moves the sidebar under the content, the Gutenberg block is shown and the widget is hidden. When the sidebar is back in its place, the widget is shown and the block is hidden.', 'modern-table-of-content' ),
			),
			array(
				__( 'Exclude and skip headings', 'modern-table-of-content' ),
				__( 'Gutenberg block: pick which heading levels, H1 to H6, stay out of the list (H4, H5 and H6 by default). Sidebar widget: list headings to skip by their text, for example a heading that already says Table of Contents.', 'modern-table-of-content' ),
			),
			array(
				__( 'List styles and design', 'modern-table-of-content' ),
				__( 'Choose an Unordered, Numbered or None list. The block opens from a pill-shaped button into a scrollable panel, and entries with sub-headings get a chevron to open or close them.', 'modern-table-of-content' ),
			),
			array(
				__( 'Works with your theme', 'modern-table-of-content' ),
				__( 'The Content Selector tells the sidebar widget where your post content lives (.entry-content for most classic themes, .wp-block-post-content for block themes). The widget only appears on single posts and pages, and hides itself when there are no headings.', 'modern-table-of-content' ),
			),
			array(
				__( 'Lightweight', 'modern-table-of-content' ),
				__( 'No jQuery or external libraries. The block\'s files load only on pages that contain the block, and the widget\'s files only on single posts and pages where the widget is placed.', 'modern-table-of-content' ),
			),
		);
	}

	/**
	 * Important notes shown on the Info tab.
	 *
	 * @return array List of strings.
	 */
	public static function info_notes() {
		return array(
			__( 'Cache: the block\'s list is part of the page HTML, and the sticky, screen-size and widget settings are added to the page as CSS. If you use a cache plugin or a CDN, purge the cache after you change a setting or update a post, or visitors will keep seeing the old version.', 'modern-table-of-content' ),
			__( 'Rank Math: Table of Contents blocks made with Rank Math are not converted. Replace them with the Modern Table of Content block, and do not keep both on the same page, or visitors will see two lists.', 'modern-table-of-content' ),
			__( 'Heading anchors: when you add the block, Heading blocks without an anchor are given one so the links work. This adds an id to those headings in your post content.', 'modern-table-of-content' ),
			__( 'Heading levels: the Gutenberg block follows the Exclude Headings setting. The sidebar widget always lists H2 and H3 headings only, and you can add only one Gutenberg block to a post.', 'modern-table-of-content' ),
			__( 'Screen sizes: Mobile Only, Tablet Only and Desktop Only compare the screen width in pixels, so set the breakpoints to match your theme. If all three are off, the block or widget is hidden on every screen size. While Switch by Sidebar Breakpoint is on, the Mobile, Tablet and Desktop switches in both Responsive Condition tabs are ignored.', 'modern-table-of-content' ),
			__( 'Sidebar widget not showing: the widget builds its list in the browser from the headings inside the Content Selector. If it does not appear, check the Content Selector first. It hides itself when the post has no headings, and it does not appear on archive pages.', 'modern-table-of-content' ),
			__( 'Sticky: if your theme has a sticky header, raise Sticky Top Margin (block) or Sticky Top Gap (widget) so the Table of Contents is not hidden behind it. The widget is only pinned from the Sticky Minimum Screen Width up.', 'modern-table-of-content' ),
			__( 'Settings and updates: settings you saved earlier are kept when you update the plugin, and new options start with their default values. Reset Options returns every tab to its defaults and cannot be undone.', 'modern-table-of-content' ),
			__( 'Deleting the plugin: its settings are removed. Table of Contents blocks already saved in posts stay in the post content, but they lose their design and show as unsupported in the editor.', 'modern-table-of-content' ),
		);
	}

	/**
	 * Tab 5: Info (read-only).
	 */
	private function panel_info() {
		?>
		<div class="mtoc-info">
			<h2 class="mtoc-info__heading"><?php esc_html_e( 'Core features', 'modern-table-of-content' ); ?></h2>
			<div class="mtoc-info__grid">
				<?php foreach ( self::info_features() as $feature ) : ?>
					<div class="mtoc-info__card">
						<h3><?php echo esc_html( $feature[0] ); ?></h3>
						<p><?php echo esc_html( $feature[1] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>

			<h2 class="mtoc-info__heading"><?php esc_html_e( 'Important notes', 'modern-table-of-content' ); ?></h2>
			<ul class="mtoc-info__notes">
				<?php foreach ( self::info_notes() as $note ) : ?>
					<li><?php echo esc_html( $note ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		$tabs     = self::tabs();
		$base_url = admin_url( 'options-general.php' );

		// Which tab to show first (JS switches tabs without reloading).
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		$intro_block  = __( 'Choose on which screen sizes the Table of Contents block in the post content is shown. By default it shows on mobile and tablet and is hidden on desktop. Turn a device on to show the block on it, or off to hide it. If all three are on, it shows on every screen size; if all three are off, it is hidden everywhere. Widths are screen (viewport) widths in pixels, so adjust them to match your theme\'s breakpoints.', 'modern-table-of-content' );
		$intro_widget = __( 'Choose on which screen sizes the Table of Contents sidebar widget is shown. By default it shows on desktop only, where the sidebar sits beside the content. Turn a device on to show the widget on it, or off to hide it. If all three are on, it shows on every screen size; if all three are off, it is hidden everywhere. Widths are screen (viewport) widths in pixels, so adjust them to match your theme\'s breakpoints.', 'modern-table-of-content' );
		?>
		<div class="wrap mtoc-settings">
			<h1><?php esc_html_e( 'Modern Table of Content', 'modern-table-of-content' ); ?></h1>

			<nav class="nav-tab-wrapper mtoc-tabs" aria-label="<?php esc_attr_e( 'Settings tabs', 'modern-table-of-content' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => $slug ), $base_url ) ); ?>" class="nav-tab<?php echo $slug === $tab ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php" class="mtoc-settings__form">
				<?php settings_fields( self::GROUP ); ?>

				<div class="mtoc-settings__body">

					<?php foreach ( $tabs as $slug => $label ) : ?>
						<div class="mtoc-tab-panel" data-panel="<?php echo esc_attr( $slug ); ?>"<?php echo 'info' === $slug ? ' data-no-save="1"' : ''; ?><?php echo $slug === $tab ? '' : ' hidden'; ?>>
							<?php
							switch ( $slug ) {
								case 'general':
									$this->panel_general( $settings );
									break;
								case 'responsive':
									$this->responsive_fields( $settings, '', $intro_block, 'block_switch_notice' );
									break;
								case 'widget':
									$this->panel_widget( $settings );
									break;
								case 'widget-responsive':
									$this->responsive_fields( $settings, 'widget_', $intro_widget, 'sidebar_switch_fields' );
									break;
								case 'info':
									$this->panel_info();
									break;
							}
							?>
						</div>
					<?php endforeach; ?>

				</div>

				<div class="mtoc-settings__footer"<?php echo 'info' === $tab ? ' hidden' : ''; ?>>
					<button type="submit" name="mtoc_reset" value="1" class="button mtoc-btn-reset" onclick="return confirm('<?php echo esc_js( __( 'Reset all options to their defaults?', 'modern-table-of-content' ) ); ?>');"><?php esc_html_e( 'Reset Options', 'modern-table-of-content' ); ?></button>
					<button type="submit" class="button button-primary mtoc-btn-save"><?php esc_html_e( 'Save Changes', 'modern-table-of-content' ); ?></button>
				</div>
			</form>
		</div>
		<?php
	}
}
