<?php
/**
 * Public knowledge base search query.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Frontend;

use WP_Query;

defined( 'WPINC' ) || exit;

/**
 * Shares optional search provider selection across public KB surfaces.
 */
final class Search_Query {

	/**
	 * Select an optional server-side search provider before consulting caches.
	 *
	 * @param array $args Native WordPress query arguments.
	 * @return callable|null Provider returning a populated WP_Query or null for native fallback.
	 */
	public static function provider( array $args ): ?callable {
		/**
		 * Filters the optional provider for a public knowledge base search.
		 *
		 * @param callable|null $provider Provider with no arguments, or null to use native search.
		 * @param array         $args     Native WordPress query arguments.
		 */
		$provider = apply_filters( 'wzkb_public_search_provider', null, $args );
		return is_callable( $provider ) ? $provider : null;
	}

	/**
	 * Run the chosen provider or the original WordPress query.
	 *
	 * @param array         $args     Native WordPress query arguments.
	 * @param callable|null $provider Selected provider.
	 * @return WP_Query Search results.
	 */
	public static function run( array $args, ?callable $provider ): WP_Query {
		$query = $provider ? $provider() : null;
		return $query instanceof WP_Query && ! empty( $query->posts ) ? $query : new WP_Query( $args );
	}
}
