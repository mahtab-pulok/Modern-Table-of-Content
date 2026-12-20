<?php
/**
 * Sidebar widget: "Modern Table of Content".
 *
 * Markup, CSS and behaviour come from the supplied widget design (.aiseo-toc-widget).
 * The outline is built in the browser from the H2 / H3 headings of the post content.
 * All options live on Settings > Modern TOC > Sidebar Widget Settings / Sidebar Widget Responsive Condition.
 *
 * @package ModernTOC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget class.
 */
class MTOC_Widget extends WP_Widget {

	const ID_BASE = 'mtoc_sidebar_toc';

	/**
	 * Whether the responsive CSS was already added on this request.
	 *
	 * @var bool
	 */
	private static $inline_css_added = false;

	/**
	 * Hook the widget into WordPress.
	 */
	public static function init() {
		add_action( 'widgets_init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
	}

	/**
	 * Register the widget.
	 */
	public static function register() {
		register_widget( __CLASS__ );
	}

	/**
	 * Register (not enqueue) the widget CSS and JS.
	 */
	public static function register_assets() {
		wp_register_style( 'mtoc-widget', MTOC_URL . 'assets/css/widget.css', array(), MTOC_VERSION );
		wp_register_script(
			'mtoc-widget',
			MTOC_URL . 'assets/js/widget.js',
			array(),
			MTOC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Load the CSS in <head> when the widget is placed in a sidebar (avoids an unstyled flash).
	 */
	public static function maybe_enqueue() {
		if ( is_singular() && is_active_widget( false, false, self::ID_BASE, true ) ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueue assets and the Responsive Condition CSS (once per request).
	 */
	public static function enqueue() {
		wp_enqueue_style( 'mtoc-widget' );
		wp_enqueue_script( 'mtoc-widget' );

		if ( self::$inline_css_added ) {
			return;
		}
		self::$inline_css_added = true;

		$css = MTOC_Responsive::css( MTOC_Settings::get(), '.aiseo-toc-widget', 'widget_' );
		if ( '' !== $css ) {
			wp_add_inline_style( 'mtoc-widget', $css );
		}
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			self::ID_BASE,
			__( 'Modern Table of Content', 'modern-table-of-content' ),
			array(
				'classname'   => 'mtoc-sidebar-toc-widget',
				'description' => __( 'Sticky Table of Contents for the sidebar. Lists the H2 and H3 headings of the current post.', 'modern-table-of-content' ),
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Widget area arguments.
	 * @param array $instance Widget settings (unused: everything is on the settings page).
	 */
	public function widget( $args, $instance ) {
		// Headings only exist on single posts and pages.
		if ( ! is_singular() ) {
			return;
		}

		self::enqueue();

		$settings = MTOC_Settings::get();
		$config   = array(
			'contentSelector'  => $settings['widget_content_selector'],
			'maxHeight'        => $settings['widget_max_height'],
			'sticky'           => $settings['widget_sticky'],
			'stickyTopGap'     => $settings['widget_sticky_top'],
			'stickyBottomGap'  => $settings['widget_sticky_bottom'],
			'stickyMinWidth'   => $settings['widget_sticky_min_width'],
			'activeLineOffset' => $settings['widget_active_offset'],
			'skipHeadingText'  => MTOC_Settings::skip_list( $settings ),
		);

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="aiseo-toc-widget" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<p class="aiseo-toc-heading"><?php echo esc_html( $settings['widget_title'] ); ?></p>
			<ul class="aiseo-toc-list"><!-- filled in by widget.js --></ul>
			<?php if ( $settings['widget_show_hide_link'] ) : ?>
				<span class="aiseo-hide-toc"><?php esc_html_e( 'Hide table of contents', 'modern-table-of-content' ); ?></span>
			<?php endif; ?>
		</div>
		<?php
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Widget form: all options are on the plugin settings page.
	 *
	 * @param array $instance Current settings.
	 * @return string
	 */
	public function form( $instance ) {
		$url = admin_url( 'options-general.php?page=' . MTOC_Settings::PAGE_SLUG . '&tab=widget' );
		?>
		<p><?php esc_html_e( 'This widget has no options here. Change its title, height, sticky behaviour and screen sizes on the plugin settings page:', 'modern-table-of-content' ); ?></p>
		<p><a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Settings > Modern TOC > Sidebar Widget Settings', 'modern-table-of-content' ); ?></a></p>
		<?php
		return 'noform';
	}

	/**
	 * Save: nothing to store per widget.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array();
	}
}
