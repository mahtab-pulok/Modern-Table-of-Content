<?php
/**
 * Responsive Condition CSS, shared by the Gutenberg block and the sidebar widget.
 *
 * @package ModernTOC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the CSS that shows / hides an element on mobile, tablet and desktop widths.
 */
class MTOC_Responsive {

	/**
	 * CSS for one "Responsive Condition" tab.
	 *
	 * - "Switch by Sidebar Breakpoint" on: the per-device switches are ignored. The Gutenberg block
	 *   ($prefix '') is shown at the collapse width and below, the sidebar widget ('widget_') above it.
	 * - Every device off: the element is hidden on all screen sizes.
	 * - The switched-on ranges cover every width (the default): no CSS is needed.
	 * - Otherwise the element is hidden by default and shown again inside the range of every
	 *   switched-on device. Maximum widths get +0.98px so fractional viewport widths
	 *   (browser zoom) never fall into a gap between two ranges.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $selector CSS selector of the element.
	 * @param string $prefix   Settings key prefix: '' for the Gutenberg block, 'widget_' for the sidebar widget.
	 * @return string
	 */
	public static function css( $settings, $selector, $prefix = '' ) {
		// Automatic swap: block while the theme sidebar is collapsed, widget while it sits beside the content.
		if ( ! empty( $settings['sidebar_switch'] ) ) {
			$width = isset( $settings['sidebar_collapse_width'] ) ? absint( $settings['sidebar_collapse_width'] ) : 1024;

			if ( '' === $prefix ) {
				return $selector . '{display:none !important;}'
					. '@media (max-width:' . self::max_px( $width ) . 'px){' . $selector . '{display:block !important;}}';
			}

			return $selector . '{display:none !important;}'
				. '@media (min-width:' . ( $width + 1 ) . 'px){' . $selector . '{display:block !important;}}';
		}

		$get = static function ( $key ) use ( $settings, $prefix ) {
			return isset( $settings[ $prefix . $key ] ) ? absint( $settings[ $prefix . $key ] ) : 0;
		};

		$queries   = array();
		$intervals = array(); // [ start, end ] in px, used to detect "covers every width".

		if ( ! empty( $settings[ $prefix . 'mobile_only' ] ) ) {
			$queries[]   = '(max-width:' . self::max_px( $get( 'mobile_max' ) ) . 'px)';
			$intervals[] = array( 0, $get( 'mobile_max' ) );
		}
		if ( ! empty( $settings[ $prefix . 'tablet_only' ] ) ) {
			$queries[]   = '(min-width:' . $get( 'tablet_min' ) . 'px) and (max-width:' . self::max_px( $get( 'tablet_max' ) ) . 'px)';
			$intervals[] = array( $get( 'tablet_min' ), $get( 'tablet_max' ) );
		}
		if ( ! empty( $settings[ $prefix . 'desktop_only' ] ) ) {
			$queries[]   = '(min-width:' . $get( 'desktop_min' ) . 'px)';
			$intervals[] = array( $get( 'desktop_min' ), PHP_INT_MAX );
		}

		if ( empty( $queries ) ) {
			return $selector . '{display:none !important;}';
		}

		if ( self::covers_all_widths( $intervals ) ) {
			return '';
		}

		return $selector . '{display:none !important;}'
			. '@media ' . implode( ', ', $queries ) . '{' . $selector . '{display:block !important;}}';
	}

	/**
	 * Whether the given [ start, end ] pixel ranges together cover every width from 0 upwards.
	 *
	 * @param array $intervals List of [ start, end ].
	 * @return bool
	 */
	private static function covers_all_widths( $intervals ) {
		usort(
			$intervals,
			static function ( $a, $b ) {
				return $a[0] <=> $b[0];
			}
		);

		$reach = -1;
		foreach ( $intervals as $interval ) {
			if ( $interval[0] > $reach + 1 ) {
				return false;
			}
			$reach = max( $reach, $interval[1] );
		}

		return PHP_INT_MAX === $reach;
	}

	/**
	 * Maximum width for a media query (+0.98px, see css()).
	 *
	 * @param int $value Width in px.
	 * @return string
	 */
	private static function max_px( $value ) {
		return number_format( absint( $value ) + 0.98, 2, '.', '' );
	}
}
