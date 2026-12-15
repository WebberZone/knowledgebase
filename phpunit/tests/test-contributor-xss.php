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

	public static function payloads() {
		return array(
			'alert class attribute breakout' => array( "[kbalert class='x\" onmouseover=\"alert(1)']hi[/kbalert]", 'wzkb-alert' ),
			'alert text'                     => array( '[kbalert text="&lt;script&gt;alert(1)&lt;/script&gt;"]hi[/kbalert]', 'wzkb-alert' ),
			'alert type breakout'            => array( "[kbalert type='x\" onclick=\"alert(1)']hi[/kbalert]", 'wzkb-alert' ),
			'toc title'                      => array( "[kbtoc title='<img src=x onerror=alert(1)>']\n<h2>a</h2><h2>b</h2><h2>c</h2>", 'wzkb-toc' ),
		);
	}
}
