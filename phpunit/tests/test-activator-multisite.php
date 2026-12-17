<?php

use WebberZone\Knowledge_Base\Admin\Activator;

/**
 * @group security
 */
class Test_WZKB_Activator_Multisite extends WP_UnitTestCase {

	public function test_network_activation_requests_all_sites() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Requires multisite.' );
		}

		$number = null;
		$capture_query = static function ( $sites, $query ) use ( &$number ) {
			$number = $query->query_vars['number'];
			return array();
		};
		add_filter( 'sites_pre_query', $capture_query, 10, 2 );

		$original_blog_id = get_current_blog_id();
		Activator::activate( true );

		remove_filter( 'sites_pre_query', $capture_query, 10 );

		$this->assertSame( 0, $number );
		$this->assertSame( $original_blog_id, get_current_blog_id() );
	}

	public function test_network_activation_initializes_a_new_site_and_restores_context() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Requires multisite.' );
		}

		$plugin          = plugin_basename( WZKB_PLUGIN_FILE );
		$active_plugins  = get_site_option( 'active_sitewide_plugins', array() );
		$network_plugins = $active_plugins;
		$network_plugins[ $plugin ] = time();
		update_site_option( 'active_sitewide_plugins', $network_plugins );

		$original_blog_id = get_current_blog_id();
		$site_id          = 0;

		try {
			$site_id = self::factory()->blog->create();
			$this->assertSame( $original_blog_id, get_current_blog_id() );

			switch_to_blog( $site_id );
			$initialized = get_transient( 'wzkb_activation_redirect' );
			restore_current_blog();

			$this->assertTrue( $initialized );
		} finally {
			if ( $site_id ) {
				wp_delete_site( get_site( $site_id ) );
			}
			update_site_option( 'active_sitewide_plugins', $active_plugins );
		}
	}
}
