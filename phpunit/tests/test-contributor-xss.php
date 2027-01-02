<?php
/**
 * Contributor-authored shortcodes must not render active markup.
 *
 * @package WebberZone\Knowledge_Base
 */

/**
 * Contributor XSS regression tests.
 *
 * @group security
 */
class Test_WZKB_Contributor_XSS extends WP_UnitTestCase {

	/**
	 * Save as a Contributor through the real kses path, then render as a visitor.
	 *
	 * @param string $content Post content.
	 * @return string Rendered HTML.
	 */
	private function render_as_contributor( string $content ): string {
		$user = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $user );
		kses_init();

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Contributor article',
					'post_status'  => 'draft',
					'post_author'  => $user,
					'post_content' => $content,
				)
			)
		);

		wp_set_current_user( 0 );
		kses_init();
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );

		return do_shortcode( get_post( $id )->post_content );
	}

	/**
	 * @dataProvider payloads
	 */
	public function test_contributor_markup_is_not_executable( string $content, string $expected ) {
		$html = $this->render_as_contributor( $content );

		$this->assertStringContainsString( $expected, $html, 'The shortcode must render for the test to mean anything.' );
		$this->assertDoesNotMatchRegularExpression( '/<script|\son\w+\s*=|javascript:|<style|<iframe/i', $html );
	}

	/**
	 * Contributor-saved block query arguments retain parameters after core KSES.
	 */
	public function test_contributor_saved_kb_block_keeps_all_other_attributes() {
		$user = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $user );
		kses_init();

		$content = '<!-- wp:knowledgebase/knowledgebase {"other_attributes":"limit=7&show_excerpt=1&visited_term_ids=1&columns%5B0%5D=2"} /-->';
		$id      = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Contributor KB block',
					'post_status'  => 'draft',
					'post_author'  => $user,
					'post_content' => $content,
				)
			)
		);

		wp_set_current_user( 0 );
		kses_init();
		$blocks = parse_blocks( get_post( $id )->post_content );
		$this->assertSame( 'limit=7&amp;show_excerpt=1&amp;visited_term_ids=1&amp;columns%5B0%5D=2', $blocks[0]['attrs']['other_attributes'] );

		$rendered_arguments = array();
		$capture_arguments  = static function ( $arguments ) use ( &$rendered_arguments ) {
			$rendered_arguments = $arguments;
			return $arguments;
		};
		add_filter( 'wzkb_block_options', $capture_arguments );

		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );
		$html = render_block( $blocks[0] );

		remove_filter( 'wzkb_block_options', $capture_arguments );

		$this->assertNotEmpty( $html );
		$this->assertSame( '7', $rendered_arguments['limit'] );
		$this->assertSame( '1', $rendered_arguments['show_excerpt'] );
		$this->assertArrayNotHasKey( 'visited_term_ids', $rendered_arguments );
		$this->assertIsInt( $rendered_arguments['columns'] );
	}

	/**
	 * Related shortcodes preserve safe headings without exposing nonpublic sources.
	 */
	public function test_related_shortcode_respects_source_visibility() {
		$public  = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase', 'post_status' => 'publish' ) );
		$private = self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase', 'post_status' => 'private' ) );
		self::factory()->post->create( array( 'post_type' => 'wz_knowledgebase', 'post_status' => 'publish' ) );

		$html = $this->render_as_contributor( '[kb_related_articles post="' . $public . '" title="<h3>Related heading</h3>"]' );
		$this->assertStringContainsString( '<h3>Related heading</h3>', $html );
		$html = $this->render_as_contributor( '[kb_related_articles post="' . $public . '" title="<h3>Related heading</h3><iframe></iframe>"]' );
		$this->assertStringContainsString( '<h3>Related heading</h3>', $html );
		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertSame( '', $this->render_as_contributor( '[kb_related_articles post="' . $private . '"]' ) );
	}

	public static function payloads() {
		return array(
			'alert class attribute breakout' => array( "[kbalert class='x\" onmouseover=\"alert(1)']hi[/kbalert]", 'wzkb-alert' ),
		);
	}
}
