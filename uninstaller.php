<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WebberZone\Knowledge_Base
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) && ! ( defined( 'WP_FS__UNINSTALL_MODE' ) && WP_FS__UNINSTALL_MODE ) ) {
	exit;
}

global $wpdb;

if ( is_multisite() ) {

	// Get all blogs in the network and activate plugin on each one.
	$wzkb_blogids = $wpdb->get_col( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		"
		SELECT blog_id FROM $wpdb->blogs
		WHERE archived = '0' AND spam = '0' AND deleted = '0'
	"
	);

	foreach ( $wzkb_blogids as $wzkb_blogid ) {
		switch_to_blog( $wzkb_blogid );
		wzkb_delete_data();
		restore_current_blog();
	}
} else {
	wzkb_delete_data();
}


/**
 * Delete Data.
 *
 * @since 1.3.0
 */
function wzkb_delete_data() {

	// Ask the Docs is Pro-only, so its data goes even when the free plugin keeps the rest.
	wzkb_delete_ai_data();

	if ( is_plugin_active( 'knowledgebase-pro/knowledgebase.php' ) ) {
		return;
	}

	$settings = get_option( 'wzkb_settings' );

	if ( ! empty( $settings['uninstall_options'] ) ) {

		delete_option( 'wzkb_settings' );

	}

	if ( ! empty( $settings['uninstall_data'] ) ) {

		$wzkbs = get_posts(
			array(
				'post_type'   => 'wz_knowledgebase',
				// WordPress excludes statuses such as trash and auto-draft from 'any' unless listed explicitly.
				'post_status' => array_merge( array( 'any' ), get_post_stati( array( 'exclude_from_search' => true ) ) ),
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);

		foreach ( $wzkbs as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		wzkb_delete_taxonomy( 'wzkb_category' );
		wzkb_delete_taxonomy( 'wzkb_tag' );
		wzkb_delete_taxonomy( 'wzkb_product' );

		// Delete rating data.
		wzkb_delete_rating_data();
	}

	// Delete the cache.
	wzkb_delete_cache();
}


/**
 * Delete Custom Taxonomy.
 *
 * @since 1.3.0
 *
 * @param string $taxonomy Custom taxonomy.
 */
function wzkb_delete_taxonomy( $taxonomy ) {
	$temporary = ! taxonomy_exists( $taxonomy );
	if ( $temporary ) {
		register_taxonomy(
			$taxonomy,
			'wz_knowledgebase',
			array(
				'hierarchical' => 'wzkb_category' === $taxonomy,
				'public'       => false,
				'query_var'    => false,
				'rewrite'      => false,
			)
		);
	}

	$term_ids = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);

	if ( ! is_wp_error( $term_ids ) ) {
		foreach ( $term_ids as $term_id ) {
			wp_delete_term( $term_id, $taxonomy );
		}
	}

	if ( $temporary ) {
		unregister_taxonomy( $taxonomy );
	}
}

/**
 * Delete Cache.
 *
 * @since 1.8.0
 */
function wzkb_delete_cache() {
	global $wpdb;

	$sql = "
		DELETE FROM {$wpdb->termmeta}
		WHERE `meta_key` LIKE '_wzkb_cache_%'
	";

	$wpdb->query( $sql ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Delete Rating Data.
 *
 * Removes all rating-related post meta from the database.
 *
 * @since 3.0.0
 */
function wzkb_delete_rating_data() {
	global $wpdb;

	// Array of rating meta keys to delete.
	$rating_meta_keys = array(
		'_wzkb_rating_total',
		'_wzkb_rating_sum',
		'_wzkb_rating_positive',
		'_wzkb_ratings',
		'_wzkb_rating_ips',
		'_wzkb_rating_user_ids',
		'_wzkb_rating_feedback',
	);

	// Delete all rating meta for each key.
	foreach ( $rating_meta_keys as $meta_key ) {
		 //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s",
				$meta_key
			)
		);
	}

	// Delete rating cache.
	wp_cache_delete( 'wzkb_rating_global_mean_binary', 'wzkb_rating' );
	wp_cache_delete( 'wzkb_rating_global_mean_scale', 'wzkb_rating' );
}


/**
 * Delete Ask the Docs data. Only present in Knowledge Base Pro.
 *
 * @since 3.2.0
 */
function wzkb_delete_ai_data() {
	$class = '\\WebberZone\\Knowledge_Base\\Pro\\AI\\Question_Log';
	$file  = __DIR__ . '/includes/pro/ai/class-question-log.php';

	if ( ! file_exists( $file ) ) {
		return;
	}

	if ( ! class_exists( $class ) ) {
		require_once $file;
	}

	if ( class_exists( $class ) ) {
		$class::uninstall();
	}
}
