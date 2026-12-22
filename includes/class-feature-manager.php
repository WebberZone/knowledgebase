<?php
/**
 * Optional Knowledge Base modules.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base;

if ( ! defined( 'WPINC' ) ) {
	exit;
}

/**
 * Read module switches without changing existing site behavior.
 *
 * @since 3.4.0
 */
final class Feature_Manager {
	/**
	 * Return the setting IDs and defaults for all optional modules.
	 *
	 * @return array<string, int> Default values.
	 */
	public static function defaults(): array {
		return array(
			'feature_blocks'    => 1,
			'feature_patterns'  => 1,
			'feature_widgets'   => 1,
			'feature_rest'      => 1,
			'feature_abilities' => 1,
			'feature_github'    => 1,
			'feature_ai'        => 1,
		);
	}

	/**
	 * Check a module on the current site.
	 *
	 * @param string $feature Feature ID without the feature_ prefix.
	 * @return bool Whether the module is enabled.
	 */
	public static function is_enabled( string $feature ): bool {
		return 1 === (int) wzkb_get_option( 'feature_' . $feature, 1 );
	}
}
