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

		add_filter( 'wzkb_get_option_multi_product', '__return_true' );
		$this->assertStringNotContainsString( 'wzkb_from=', Display::render_product_sections( $product, array( 'limit' => 0 ) ) );
		$other = self::factory()->term->create( array( 'taxonomy' => 'wzkb_category' ) );
		update_term_meta( $other, 'product_id', $direct_product );
		wp_set_object_terms( $nested, array( $direct_product ), 'wzkb_product', true );
		wp_set_object_terms( $nested, array( $other ), 'wzkb_category', true );
		delete_term_meta( $child, 'product_id' );
		$canonical = get_permalink( $nested );

		foreach ( array( $product, $direct_product, $product ) as $origin ) {
			$listing = Display::render_product_sections( $origin, array( 'limit' => 0 ) );
			$link    = add_query_arg( 'wzkb_from', $origin, $canonical );
			$this->assertStringContainsString( esc_url( $link ), $listing );
			$this->go_to( $link );
			$this->assertSame( $nested, get_queried_object_id() );
			$this->assertSame( $canonical, get_permalink( $nested ) );
			$crumbs = wzkb_get_breadcrumb();
			$this->assertStringContainsString( get_term( $origin )->name, $crumbs );
			$this->assertStringContainsString( get_term( $origin === $product ? $child : $other )->name, $crumbs );
			$this->assertStringNotContainsString( get_term( $origin === $product ? $other : $child )->name, $crumbs );
		}

		$this->go_to( $canonical );
		$direct_crumbs = wzkb_get_breadcrumb();
		$foreign       = self::factory()->term->create( array( 'taxonomy' => 'wzkb_product' ) );
		foreach ( array( $foreign, -$direct_product, $direct_product . 'x', array( $direct_product ) ) as $invalid ) {
			$this->go_to( add_query_arg( 'wzkb_from', $invalid, $canonical ) );
			$this->assertSame( $direct_crumbs, wzkb_get_breadcrumb() );
		}
		wp_set_object_terms( $nested, array( $product ), 'wzkb_product' );
		$this->go_to( add_query_arg( 'wzkb_from', $direct_product, $canonical ) );
		$this->assertStringContainsString( get_term( $product )->name, wzkb_get_breadcrumb() );
		$this->assertStringNotContainsString( get_term( $other )->name, wzkb_get_breadcrumb() );
	}

	/**
	 * A taxonomy relationship changed without saving the post invalidates a warm archive cache.
	 */
	public function test_product_visibility_refreshes_when_article_relationship_changes() {
		$options = get_option( 'wzkb_settings' );
		$property = new ReflectionProperty( Display::class, 'options_cache' );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}

		try {
			wzkb_update_option( 'cache', 1 );
			wzkb_update_option( 'use_stored_order', 0 );
			$property->setValue( null, array() );

			$product = self::factory()->term->create( array( 'taxonomy' => 'wzkb_product' ) );
			$section = self::factory()->term->create( array( 'taxonomy' => 'wzkb_category' ) );
			$child = self::factory()->term->create( array( 'taxonomy' => 'wzkb_category', 'parent' => $section ) );
			update_term_meta( $section, 'product_id', $product );
			$article = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase', 'post_status' => 'publish' ) );

			foreach ( array( 'wzkb_category' => $child, 'wzkb_product' => $product ) as $taxonomy => $term ) {
				$this->assertNotContains( $product, wp_list_pluck( Display::fetch_populated_products(), 'term_id' ) );
				wp_set_object_terms( $article, array( $term ), $taxonomy, true );
				$this->assertContains( $product, wp_list_pluck( Display::fetch_populated_products(), 'term_id' ) );
				wp_remove_object_terms( $article, array( $term ), $taxonomy );
				$this->assertNotContains( $product, wp_list_pluck( Display::fetch_populated_products(), 'term_id' ) );
			}
		} finally {
			update_option( 'wzkb_settings', $options );
			$property->setValue( null, array() );
		}
	}
}
