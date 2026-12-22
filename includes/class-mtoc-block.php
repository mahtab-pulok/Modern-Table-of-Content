<?php
/**
 * The Modern Table of Content block.
 *
 * Structure follows the Rank Math TOC block:
 * - static `save()` markup stored in post content
 * - default title injected on render when the block has none
 * - default settings passed to the editor script
 *
 * @package ModernTOC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block class.
 */
class MTOC_Block {

	const BLOCK_NAME = 'modern-toc/table-of-content';

	/**
	 * Singleton instance.
	 *
	 * @var MTOC_Block|null
	 */
	private static $instance = null;

	/**
	 * Registered block type.
	 *
	 * @var WP_Block_Type|false|null
	 */
	private $block_type = null;

	/**
	 * Whether the settings CSS (sticky + responsive) was already added on this request.
	 *
	 * @var bool
	 */
	private $inline_css_added = false;

	/**
	 * Get instance.
	 *
	 * @return MTOC_Block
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
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'add_editor_data' ) );
		add_filter( 'render_block_' . self::BLOCK_NAME, array( $this, 'render_block' ), 10, 2 );
	}

	/**
	 * Register the block from block.json.
	 */
	public function register_block() {
		$this->block_type = register_block_type( MTOC_PATH . 'blocks/toc' );
	}

	/**
	 * Register (not enqueue) the front-end design. It is enqueued only when the block is rendered.
	 */
	public function register_frontend_assets() {
		wp_register_style( 'mtoc-frontend', MTOC_URL . 'assets/css/frontend.css', array(), MTOC_VERSION );
		wp_register_script(
			'mtoc-frontend',
			MTOC_URL . 'assets/js/frontend.js',
			array(),
			MTOC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Pass the default settings to the editor script.
	 */
	public function add_editor_data() {
		if ( ! $this->block_type || empty( $this->block_type->editor_script_handles ) ) {
			return;
		}

		$settings = MTOC_Settings::get();

		/**
		 * Filter: 'mtoc/heading_blocks' - register third-party blocks that should be treated as headings.
		 *
		 * Keyed by block name. Each entry holds the attributes to read the level and text from:
		 * `levelAttr`, `levelType` ('tag' for 'h2', 'number' for 2), `contentAttr`, `contentType`
		 * ('string' or 'richText') and an optional `anchorAttr` pointing at an id the block already renders.
		 *
		 * @param array $heading_blocks Blocks to treat as headings.
		 */
		$heading_blocks = apply_filters( 'mtoc/heading_blocks', array() );

		$data = array(
			'title'           => $settings['title'],
			'listStyle'       => $settings['list_style'],
			'excludeHeadings' => $settings['exclude_headings'],
			'headingBlocks'   => (object) $heading_blocks,
		);

		wp_add_inline_script(
			$this->block_type->editor_script_handles[0],
			'window.mtocSettings = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}

	/**
	 * Apply the Settings > Modern TOC > Gutenberg Block options that need CSS (sticky + responsive condition).
	 * Added once, right after the main stylesheet.
	 */
	private function add_inline_css() {
		if ( $this->inline_css_added ) {
			return;
		}
		$this->inline_css_added = true;

		$settings = MTOC_Settings::get();
		$selector = '.wp-block-modern-toc-table-of-content';

		$css = $settings['sticky']
			? $selector . '{position:sticky;top:' . absint( $settings['sticky_top'] ) . 'px;}'
			: $selector . '{position:static;}';

		$css .= MTOC_Responsive::css( $settings, $selector );

		wp_add_inline_style( 'mtoc-frontend', $css );
	}

	/**
	 * Front-end render: load assets and make sure the toggle title always exists.
	 *
	 * The design uses the title as the open/close button, so a block without a title would
	 * stay collapsed forever. If the saved markup has no title, the default one is injected.
	 *
	 * @param string $content Saved block markup.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function render_block( $content, $block ) {
		if ( '' === trim( $content ) ) {
			return $content;
		}

		wp_enqueue_style( 'mtoc-frontend' );
		wp_enqueue_script( 'mtoc-frontend' );
		$this->add_inline_css();

		if ( false !== strpos( $content, 'mtoc-title' ) ) {
			return $content;
		}

		$settings = MTOC_Settings::get();
		$title    = '' !== $settings['title'] ? $settings['title'] : __( 'Table of Contents', 'modern-table-of-content' );

		$allowed_tags = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' );
		$wrapper      = isset( $block['attrs']['titleWrapper'] ) && in_array( $block['attrs']['titleWrapper'], $allowed_tags, true )
			? $block['attrs']['titleWrapper']
			: 'h2';

		$title_html = sprintf(
			'<%1$s class="mtoc-title">%2$s</%1$s>',
			tag_escape( $wrapper ),
			esc_html( $title )
		);

		// Insert the title right after the wrapper's opening tag.
		return preg_replace_callback(
			'/^(\s*<div\b[^>]*>)/i',
			static function ( $matches ) use ( $title_html ) {
				return $matches[1] . $title_html;
			},
			$content,
			1
		);
	}
}
