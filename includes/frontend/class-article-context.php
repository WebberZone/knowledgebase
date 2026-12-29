<?php
/**
 * Product navigation for shared articles.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Resolve article navigation without changing the canonical permalink.
 *
 * @since 3.4.0
 */
final class Article_Context {

	/**
	 * Register the flat link's product hint.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public static function query_vars( array $vars ): array {
		$vars[] = 'wzkb_from';
		return $vars;
	}

	/**
	 * Find the product owning a section, including inherited assignments.
	 *
	 * @param \WP_Term $section Section term.
	 * @return \WP_Term|false
	 */
	public static function section_product( \WP_Term $section ) {
		$product = wzkb_get_section_product( $section );
		if ( ! $product && $section->parent ) {
			foreach ( get_ancestors( $section->term_id, 'wzkb_category' ) as $ancestor ) {
				$product = wzkb_get_section_product( $ancestor );
				if ( $product ) {
					break;
				}
			}
		}
		return $product;
	}

	/**
	 * Distinguish a product and its same-named root section in navigation.
	 *
	 * @param \WP_Term $section      Section term.
	 * @param string   $product_name Name of the surrounding product.
	 * @return string Display label.
	 */
	public static function section_label( \WP_Term $section, string $product_name ): string {
		return 'wzkb_category' === $section->taxonomy && ! $section->parent && $section->name === $product_name
			? __( 'Sections', 'knowledgebase' )
			: $section->name;
	}

	/**
	 * Match an assigned section to a product.
	 *
	 * @param int $post_id    Article ID.
	 * @param int $product_id Product ID, or zero for an unscoped article.
	 * @return \WP_Term|null
	 */
	public static function section( int $post_id, int $product_id ): ?\WP_Term {
		$sections = get_the_terms( $post_id, 'wzkb_category' );
		if ( ! is_array( $sections ) ) {
			return null;
		}
		foreach ( $sections as $section ) {
			if ( ! $product_id ) {
				return $section;
			}
			$owner = self::section_product( $section );
			if ( $owner && $owner->term_id === $product_id ) {
				return $section;
			}
		}
		return null;
	}

	/**
	 * Prefer the matched route over a flat link hint, then the first assigned product.
	 *
	 * @return \WP_Term|null
	 */
	public static function product(): ?\WP_Term {
		$products = get_the_terms( get_queried_object_id(), 'wzkb_product' );
		if ( ! is_array( $products ) || ! $products ) {
			return null;
		}
		$hint = get_query_var( 'wzkb_route_product', get_query_var( 'wzkb_from' ) );
		if ( is_int( $hint ) || is_string( $hint ) ) {
			foreach ( $products as $product ) {
				if ( (string) $product->term_id === (string) $hint ) {
					return $product;
				}
			}
		}
		return reset( $products );
	}

	/**
	 * Keep the originating listing on links to shared articles.
	 *
	 * @param \WP_Term $term Product or section being rendered.
	 * @return string
	 */
	public static function listing_link( \WP_Term $term ): string {
		$post = get_post();
		$link = (string) get_permalink( $post );
		if ( ! $post || ! wzkb_get_option( 'multi_product' ) || ! in_array( $term->taxonomy, array( 'wzkb_product', 'wzkb_category' ), true ) ) {
			return $link;
		}
		$products = get_the_terms( $post, 'wzkb_product' );
		if ( ! is_array( $products ) || count( $products ) < 2 ) {
			return $link;
		}
		$product = 'wzkb_product' === $term->taxonomy ? $term : self::section_product( $term );
		if ( ! $product || ! in_array( $product->term_id, wp_list_pluck( $products, 'term_id' ), true ) ) {
			return $link;
		}
		$contextual = add_query_arg( 'wzkb_from', $product->term_id, $link );
		/**
		 * Filter a shared article link for the listing's assigned product.
		 *
		 * @since 3.4.0
		 *
		 * @param string   $contextual Link with the product hint.
		 * @param \WP_Post $post       Shared article.
		 * @param \WP_Term $product    Assigned product.
		 */
		return apply_filters( 'wzkb_listing_article_link', $contextual, $post, $product );
	}
}
