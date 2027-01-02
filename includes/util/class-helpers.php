<?php
/**
 * Helpers class.
 *
 * @since 2.3.0
 *
 * @package Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Util;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Helpers class.
 *
 * @since 2.3.0
 */
class Helpers {

	/**
	 * Constructor class.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
	}

	/**
	 * Accept only declared scalar attributes from content and sanitize their values.
	 *
	 * Trusted PHP filters may still add their own arguments after this boundary.
	 *
	 * @param mixed $args Content-authored attributes.
	 * @param array $allowed_keys Names accepted by the renderer.
	 * @return array Sanitized attributes.
	 */
	public static function sanitize_content_args( $args, array $allowed_keys ): array {
		if ( ! is_array( $args ) ) {
			return array();
		}

		$args = array_intersect_key( $args, array_fill_keys( $allowed_keys, true ) );
		return self::sanitize_args( array_filter( $args, 'is_scalar' ) );
	}

	/**
	 * Apply the shared content boundary before merging shortcode defaults.
	 *
	 * @param array  $defaults  Supported attributes and their defaults.
	 * @param mixed  $atts      Shortcode attributes.
	 * @param string $shortcode Shortcode name.
	 * @return array Sanitized attributes merged with defaults.
	 */
	public static function sanitize_shortcode_atts( array $defaults, $atts, string $shortcode ): array {
		return shortcode_atts( $defaults, self::sanitize_content_args( $atts, array_keys( $defaults ) ), $shortcode );
	}

	/**
	 * Sanitize args.
	 *
	 * @since 2.3.1
	 *
	 * @param array $args Array of arguments.
	 * @return array Sanitized array of arguments.
	 */
	public static function sanitize_args( $args ): array {
		foreach ( $args as $key => $value ) {
			if ( is_string( $value ) ) {
				switch ( $key ) {
					case 'class':
					case 'className':
					case 'extra_class':
						$classes           = explode( ' ', $value );
						$sanitized_classes = array_map( 'sanitize_html_class', $classes );
						$args[ $key ]      = implode( ' ', $sanitized_classes );
						break;
					default:
						$args[ $key ] = wp_kses_post( $value );
						break;
				}
			}
		}
		return $args;
	}
}
