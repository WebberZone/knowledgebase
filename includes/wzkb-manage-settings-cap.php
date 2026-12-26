<?php
/**
 * Filterable capability for Knowledge Base Pro settings.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( __NAMESPACE__ . '\\wzkb_manage_settings_capability' ) ) {
	/**
	 * Capability required for KB Pro settings, import, and export.
	 */
	function wzkb_manage_settings_capability(): string {
		return (string) apply_filters( 'wzkb_manage_settings_capability', 'manage_options' );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wzkb_current_user_can_manage_settings' ) ) {
	/**
	 * Whether the current user may manage KB Pro settings.
	 */
	function wzkb_current_user_can_manage_settings(): bool {
		return current_user_can( wzkb_manage_settings_capability() );
	}
}
