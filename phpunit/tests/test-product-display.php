<?php
/**
 * Test product article listings.
 *
 * @package WebberZone\Knowledge_Base
 */

use WebberZone\Knowledge_Base\Frontend\Display;

/**
 * Product display tests.
 */
class Test_Product_Display extends WP_UnitTestCase {

	/**
	 * Direct product articles appear before sections without duplicating nested articles.
	 */
	public function test_product_displays_direct_and_nested_articles() {
		$product = self::factory()->term->create( array( 'taxonomy' => 'wzkb_product' ) );
		$section = self::factory()->term->create( array( 'taxonomy' => 'wzkb_category' ) );
		$child   = self::factory()->term->create(
			array(
				'taxonomy' => 'wzkb_category',
				'parent'   => $section,
			)
		);

		update_term_meta( $section, 'product_id', $product );
		update_term_meta( $child, 'product_id', $product );

		$direct = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase' ) );
		$nested = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase' ) );
		wp_set_object_terms( $direct, array( $product ), 'wzkb_product' );
		wp_set_object_terms( $nested, array( $product ), 'wzkb_product' );
		wp_set_object_terms( $nested, array( $child ), 'wzkb_category' );

		$html = Display::render_product_sections( $product, array( 'limit' => 0 ) );

		$this->assertSame( 1, substr_count( $html, 'wzkb-article-name post-' . $direct . '"' ) );
		$this->assertSame( 1, substr_count( $html, 'wzkb-article-name post-' . $nested . '"' ) );
		$this->assertLessThan(
			strpos( $html, 'wzkb-article-name post-' . $nested . '"' ),
			strpos( $html, 'wzkb-article-name post-' . $direct . '"' )
		);
		$this->assertStringNotContainsString( 'wzkb-product-articles--full-width', $html );

		$direct_product = self::factory()->term->create( array( 'taxonomy' => 'wzkb_product' ) );
		$direct_post    = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase' ) );
		wp_set_object_terms( $direct_post, array( $direct_product ), 'wzkb_product' );

		$direct_html = Display::render_product_sections( $direct_product, array( 'limit' => 0 ) );

		$this->assertStringContainsString( 'wzkb-product-articles wzkb-product-articles--full-width', $direct_html );
	}
}
