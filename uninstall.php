<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package ModernTOC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mtoc_settings' );
