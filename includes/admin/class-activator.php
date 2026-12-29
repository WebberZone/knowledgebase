<?php
/**
 * Activator class.
 *
 * Handles activation tasks for the Knowledge Base plugin.
 *
 * @since 2.3.0
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Admin;

use WebberZone\Knowledge_Base\CPT;
use WebberZone\Knowledge_Base\Util\Hook_Registry;

/**
 * Class Activator
 *
 * Handles activation tasks for the Knowledge Base plugin.
 */
class Activator {

	/**
	 * Constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'wp_initialize_site', array( $this, 'activate_new_site' ) );
	}

	/**
	 * Activation method.
	 *
	 * @since 2.3.0
	 *
	 * @param boolean $network_wide True if WPMU superadmin uses
	 *                              "Network Activate" action, false if
	 *                              WPMU is disabled or plugin is
	 *                              activated on an individual blog.
	 */
	public static function activate( $network_wide ) {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites(
				array(
					'archived' => 0,
					'spam'     => 0,
					'deleted'  => 0,
					'number'   => 0,
				)
			);

			foreach ( $sites as $site ) {
				switch_to_blog( (int) $site->blog_id );
				try {
					self::schedule_site_activation();
				} finally {
					restore_current_blog();
				}
			}
		} else {
			self::single_activate();
		}
	}

	/**
	 * Activates the plugin on a new site.
	 *
	 * @since 3.3.0
	 *
	 * @param int|\WP_Site $blog The blog ID.
	 */
	public function activate_new_site( $blog ) {
		$network_active_plugins = get_site_option( 'active_sitewide_plugins', array() );
		$plugin                 = plugin_basename( WZKB_PLUGIN_FILE );

		if ( ! isset( $network_active_plugins[ $plugin ] ) ) {
			return;
		}

		$blog_id = $blog instanceof \WP_Site ? (int) $blog->blog_id : absint( $blog );
		if ( ! $blog_id ) {
			return;
		}

		switch_to_blog( $blog_id );
		try {
			self::schedule_site_activation();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * Invalidate rewrite rules on a switched site and let its next request rebuild them.
	 * Avoids changing the original site's in-memory rewrite and post type registrations.
	 */
	private static function schedule_site_activation() {
		delete_option( 'rewrite_rules' );
		set_transient( 'wzkb_activation_redirect', true, 30 );
		self::maybe_offer_setup();
	}

	/**
	 * Activation method.
	 *
	 * @since 2.3.0
	 */
	public static function single_activate() {
		// Register types to register the rewrite rules.
		CPT::register_kb_types();

		// Then flush them.
		global $wp_rewrite;
		$wp_rewrite->init();
		flush_rewrite_rules();

		// Set a transient to trigger wizard redirect (30-second expiry).
		set_transient( 'wzkb_activation_redirect', true, 30 );
		self::maybe_offer_setup();
	}

	/**
	 * Offer setup on fresh sites, including sites added to a network.
	 */
	private static function maybe_offer_setup(): void {
		if ( false === get_option( 'wzkb_settings' ) && ! get_option( 'wzkb_wizard_completed' ) && ! get_option( 'wzkb_wizard_notice_dismissed' ) ) {
			update_option( 'wzkb_show_wizard', true );
		}
	}

	/**
	 * Deactivation method.
	 *
	 * @since 2.3.0
	 *
	 * @param boolean $network_wide True if WPMU superadmin uses
	 *                              "Network Activate" action, false if
	 *                              WPMU is disabled or plugin is
	 *                              activated on an individual blog.
	 */
	public static function deactivate( $network_wide ) {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites(
				array(
					'archived' => 0,
					'spam'     => 0,
					'deleted'  => 0,
					'number'   => 0,
				)
			);

			foreach ( $sites as $site ) {
				switch_to_blog( (int) $site->blog_id );
				try {
					global $wp_rewrite;
					$wp_rewrite->init();
					flush_rewrite_rules();
				} finally {
					restore_current_blog();
				}
			}
		}

		// Flush the rewrite rules.
		global $wp_rewrite;
		$wp_rewrite->init();
		flush_rewrite_rules();
	}
}
