<?php

use WebberZone\Knowledge_Base\Frontend\Display;

class Test_Stored_Order extends WP_UnitTestCase {

	public function test_positions_keep_unpositioned_terms_and_respect_explicit_order() {
		foreach ( array( 'wzkb_product', 'wzkb_category' ) as $taxonomy ) {
			$ids = array();
			foreach ( array( 'apple' => null, 'beta' => 8, 'delta' => 8, 'zulu' => 0 ) as $slug => $position ) {
				$id = self::factory()->term->create(
					array(
						'taxonomy' => $taxonomy,
						'slug'     => $slug,
					)
				);
				$ids[] = $id;
				if ( null !== $position ) {
					update_term_meta( $id, 'wzkb_position', $position );
				}
			}
			$slugs = static function ( $extra = array() ) use ( $taxonomy, $ids ) {
				$args = array(
					'include'    => $ids,
					'hide_empty' => false,
				);
				return wp_list_pluck( Display::fetch_terms( $taxonomy, $extra + $args ), 'slug' );
			};
			$default = array( 'apple', 'beta', 'delta', 'zulu' );
			$this->assertSame( $default, $slugs() );
			add_filter( 'wzkb_get_option_use_stored_order', '__return_true' );
			$this->assertSame( array( 'zulu', 'beta', 'delta', 'apple' ), $slugs() );
			$this->assertSame( array( 'zulu' ), $slugs( array( 'number' => 1 ) ) );
			$this->assertSame( $default, $slugs( array( 'orderby' => 'slug' ) ) );
			update_term_meta( $ids[0], 'wzkb_position', 2 );
			delete_term_meta( $ids[1], 'wzkb_position' );
			$this->assertSame( array( 'zulu', 'apple', 'delta', 'beta' ), $slugs() );
			$override = static function ( $args ) {
				$args['orderby'] = 'slug';
				$args['order']   = 'DESC';
				return $args;
			};
			add_filter( 'wzkb_fetch_terms_args', $override );
			$this->assertSame( array_reverse( $default ), $slugs() );
			remove_filter( 'wzkb_fetch_terms_args', $override );
			add_filter( 'get_terms_args', $override );
			$this->assertSame( array_reverse( $default ), $slugs() );
			remove_filter( 'get_terms_args', $override );
			remove_filter( 'wzkb_get_option_use_stored_order', '__return_true' );
		}
	}

	public function test_mixed_numeric_slugs_sort_lexically() {
		add_filter( 'wzkb_get_option_use_stored_order', '__return_true' );
		$ids = array();
		foreach ( array( '2', '10', '1a' ) as $slug ) {
			$id = self::factory()->term->create( array( 'taxonomy' => 'wzkb_category', 'slug' => $slug ) );
			update_term_meta( $id, 'wzkb_position', 3 );
			$ids[] = $id;
		}
		$reverse = static function ( $terms ) {
			return array_reverse( $terms );
		};
		add_filter( 'get_terms', $reverse );
		$terms = Display::fetch_terms( 'wzkb_category', array( 'include' => $ids, 'hide_empty' => false ) );
		remove_filter( 'get_terms', $reverse );
		$this->assertSame( array( '10', '1a', '2' ), wp_list_pluck( $terms, 'slug' ) );
		remove_filter( 'wzkb_get_option_use_stored_order', '__return_true' );
	}

	public function test_article_order_is_opt_in_and_updates_after_edits() {
		$term = self::factory()->term->create_and_get( array( 'taxonomy' => 'wzkb_category' ) );
		$ids  = array();
		foreach ( array( array( 'Zebra', 0 ), array( 'Apple', 4 ), array( 'Beta', 0 ), array( 'Apple', 4 ) ) as list( $title, $order ) ) {
			$id = self::factory()->post->create(
				array(
					'post_type'  => 'wz_knowledgebase',
					'post_title' => $title,
					'post_date'  => sprintf( '2020-03-%02d 12:00:00', count( $ids ) + 1 ),
					'menu_order' => $order,
				)
			);
			wp_set_object_terms( $id, array( $term->term_id ), 'wzkb_category' );
			$ids[] = $id;
		}

		$articles = static function () use ( $term ) {
			return wp_list_pluck( Display::get_term_posts( $term )->posts, 'ID' );
		};
		$this->assertSame( array_reverse( $ids ), $articles() );
		add_filter( 'wzkb_get_option_use_stored_order', '__return_true' );
		$this->assertSame( array( $ids[2], $ids[0], $ids[1], $ids[3] ), $articles() );
		wp_update_post(
			array(
				'ID'         => $ids[3],
				'menu_order' => 1,
			)
		);
		$this->assertSame( array( $ids[2], $ids[0], $ids[3], $ids[1] ), $articles() );
		add_action(
			'pre_get_posts',
			static function ( $query ) {
				$query->set( 'orderby', 'ID' );
				$query->set( 'order', 'ASC' );
			}
		);
		$this->assertSame( $ids, $articles() );
	}
}
