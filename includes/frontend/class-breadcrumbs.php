<?php
/**
 * Breadcrumbs module.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Frontend;

use WebberZone\Knowledge_Base\Util\Helpers;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Breadcrumbs Class.
 *
 * @since 2.3.0
 */
class Breadcrumbs {

	/**
	 * Converts Unicode sequence to character.
	 *
	 * @since 2.3.0
	 *
	 * @param string $unicode Unicode sequence (e.g., '\2192' for →).
	 * @return string Converted character.
	 */
	private static function unicode_to_char( $unicode ) {
		// Remove backslash if present.
		$unicode = ltrim( $unicode, '\\' );

		// Convert Unicode sequence to character.
		return html_entity_decode( '&#x' . $unicode . ';', ENT_COMPAT, 'UTF-8' );
	}

	/**
	 * Get the product term for the current context.
	 *
	 * @return \WP_Term|false
	 */
	private static function get_product_for_context() {
		if ( is_tax( 'wzkb_product' ) ) {
			$product = get_queried_object();
			if ( $product ) {
				return $product;
			}
		}
		if ( is_tax( 'wzkb_category' ) || is_tax( 'wzkb_tag' ) ) {
			$tax = get_queried_object();
			if ( $tax instanceof \WP_Term ) {
				$product = 'wzkb_category' === $tax->taxonomy ? Article_Context::section_product( $tax ) : wzkb_get_section_product( $tax );
				if ( $product ) {
					return $product;
				}
			}
		}
		return false;
	}

	/**
	 * Check if current page is displaying Knowledge Base content via shortcode or block.
	 *
	 * @since 2.3.0
	 *
	 * @return bool True if KB content is displayed via shortcode or block.
	 */
	private static function is_kb_context() {
		// Check if current page content contains knowledgebase shortcode or block.
		if ( is_front_page() || is_home() || is_page() ) {
			$post = get_post();
			if ( $post ) {
				// Check for shortcode.
				if ( has_shortcode( $post->post_content, 'knowledgebase' ) ) {
					return true;
				}

				// Check for block in Gutenberg content.
				if ( has_block( 'knowledgebase/knowledgebase', $post ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Creates the breadcrumb.
	 *
	 * @since 2.3.0
	 *
	 * @param  array $args Parameters array.
	 * @return string|bool Formatted HTML output. False if not a WZKB post type archive or post.
	 */
	public static function get_breadcrumb( $args = array() ) {

		$defaults = array(
			'separator' => '»',
		);

		$args = wp_parse_args( $args, $defaults );
		$args = Helpers::sanitize_args( $args );

		if ( strpos( $args['separator'], '\\' ) === 0 ) {
			$args['separator'] = self::unicode_to_char( $args['separator'] );
		}

		if ( ( ! is_admin() && ! wp_is_json_request() ) &&
		! is_post_type_archive( 'wz_knowledgebase' ) &&
		! is_singular( 'wz_knowledgebase' ) &&
		! is_tax( 'wzkb_category' ) &&
		! is_tax( 'wzkb_tag' ) &&
		! is_tax( 'wzkb_product' ) &&
		! self::is_kb_context()
		) {
			return '';
		}

		$items   = array();
		$items[] = array(
			'url'      => home_url(),
			'label'    => esc_html__( 'Home', 'knowledgebase' ),
			'position' => 1,
			'current'  => false,
		);
		$items[] = array(
			'url'      => wzkb_get_kb_url(),
			'label'    => esc_html( wzkb_get_option( 'kb_title' ) ),
			'position' => 2,
			'current'  => false,
		);

		$position = 3;
		$product  = null;
		if ( wzkb_get_option( 'multi_product' ) && ! is_tax( 'wzkb_product' ) ) {
			$product = is_singular( 'wz_knowledgebase' ) ? Article_Context::product() : self::get_product_for_context();
			if ( $product ) {
				$items[] = array(
					'url'      => get_term_link( $product ),
					'label'    => esc_html( $product->name ),
					'position' => $position,
					'current'  => false,
				);
				++$position;
			}
		}

		$product_name = ! empty( $args['disambiguate_sections'] ) && $product ? $product->name : '';

		if ( is_tax( 'wzkb_category' ) || is_tax( 'wzkb_tag' ) ) {
			$tax   = get_queried_object();
			$trail = self::get_hierarchical_term_trail_array( $tax, $args, $position, $product_name );
			foreach ( $trail as $item ) {
				$items[] = $item;
				++$position;
			}
		}

		if ( is_tax( 'wzkb_product' ) ) {
			$product = get_queried_object();
			$items[] = array(
				'url'      => get_term_link( $product ),
				'label'    => esc_html( $product->name ),
				'position' => $position,
				'current'  => true,
			);
			++$position;
		}

		if ( is_singular( 'wz_knowledgebase' ) ) {
			$post = get_queried_object();
			$tax  = Article_Context::section( $post->ID, $product ? (int) $product->term_id : 0 );
			if ( $tax ) {
				$trail = self::get_hierarchical_term_trail_array( $tax, $args, $position, $product_name );
				foreach ( $trail as $item ) {
					$items[] = $item;
					++$position;
				}
			}
			$items[] = array(
				'url'      => get_permalink( $post ),
				'label'    => esc_html( $post->post_title ),
				'position' => $position,
				'current'  => true,
			);
		}

		/**
		 * Filters the breadcrumb items before they are rendered.
		 *
		 * @since 3.0.0
		 *
		 * @param array $items Array of breadcrumb items, each with url, label, position and current keys.
		 * @param array $args  Parameters array.
		 */
		$items = apply_filters( 'wzkb_breadcrumb_items', $items, $args );

		$output  = '<nav class="wzkb_breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'knowledgebase' ) . '">';
		$output .= '<ol class="wzkb_breadcrumb-list" itemscope itemtype="https://schema.org/BreadcrumbList">';
		$sep     = esc_attr( $args['separator'] );
		foreach ( $items as $item ) {
			$output .= '<li class="wzkb_breadcrumb-item" data-separator="' . $sep . '" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
			$output .= '<a href="' . esc_url( $item['url'] ) . '" itemprop="item"' . ( ! empty( $item['current'] ) ? ' aria-current="page"' : '' ) . '>';
			$output .= '<span itemprop="name">' . $item['label'] . '</span>';
			$output .= '</a>';
			$output .= '<meta itemprop="position" content="' . intval( $item['position'] ) . '" />';
			$output .= '</li>';
		}
		$output .= '</ol>';
		$output .= '</nav>';

		/**
		 * Filters the rendered breadcrumb HTML.
		 *
		 * @since 1.6.0
		 *
		 * @param string $output Breadcrumb HTML.
		 * @param array  $args   Parameters array.
		 */
		return apply_filters( 'wzkb_get_breadcrumb', $output, $args );
	}

	/**
	 * Returns the hierarchical term trail as an array of breadcrumb items.
	 *
	 * @param \WP_Term $taxonomy     Taxonomy object.
	 * @param array    $args         Parameters array.
	 * @param int      $position     Current position in breadcrumb.
	 * @param string   $product_name Name of the surrounding product.
	 * @return array Array of breadcrumb items.
	 */
	private static function get_hierarchical_term_trail_array( \WP_Term $taxonomy, $args = array(), $position = 2, string $product_name = '' ) {
		$defaults = array(
			'separator' => '»',
		);

		$args  = wp_parse_args( $args, $defaults );
		$trail = array();

		if ( ! empty( $taxonomy->parent ) ) {
			$trail     = array_merge(
				self::get_hierarchical_term_trail_array(
					get_term( $taxonomy->parent, $taxonomy->taxonomy ),
					$args,
					$position,
					$product_name
				),
			);
			$position += count( $trail );
		}
		$trail[] = array(
			'url'      => get_term_link( $taxonomy ),
			'label'    => esc_html( Article_Context::section_label( $taxonomy, $product_name ) ),
			'position' => $position,
			'current'  => false,
		);
		return $trail;
	}
}
