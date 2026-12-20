<?php
/**
 * Plugin Name:       Modern Table of Content
 * Description:       A Gutenberg Table of Contents block that builds itself from the headings on the page (same system as the Rank Math TOC block), plus a sticky Table of Contents sidebar widget.
 * Version:           1.5.2
 * Author:            Mahtab Pulok
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       modern-table-of-content
 *
 * @package ModernTOC
 */

defined( 'ABSPATH' ) || exit;

define( 'MTOC_VERSION', '1.5.2' );
define( 'MTOC_FILE', __FILE__ );
define( 'MTOC_PATH', plugin_dir_path( __FILE__ ) );
define( 'MTOC_URL', plugin_dir_url( __FILE__ ) );

require_once MTOC_PATH . 'includes/class-mtoc-settings.php';
require_once MTOC_PATH . 'includes/class-mtoc-responsive.php';
require_once MTOC_PATH . 'includes/class-mtoc-block.php';
require_once MTOC_PATH . 'includes/class-mtoc-widget.php';

/**
 * Boot the plugin.
 */
function mtoc_init() {
	MTOC_Settings::get_instance();
	MTOC_Block::get_instance();
	MTOC_Widget::init();
}
add_action( 'plugins_loaded', 'mtoc_init' );

/**
 * Add a "Settings" shortcut on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function mtoc_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=' . MTOC_Settings::PAGE_SLUG );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'modern-table-of-content' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mtoc_action_links' );
