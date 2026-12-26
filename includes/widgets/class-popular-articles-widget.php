<?php
/**
 * Popular Knowledge Base articles widget.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Widgets;

defined( 'WPINC' ) || die;

/**
 * Displays the Top 10 ranking for Knowledge Base articles.
 */
final class Popular_Articles_Widget extends Recent_Articles_Widget {

	/**
	 * Whether to use Top 10's popularity ranking.
	 *
	 * @var bool
	 */
	protected const POPULAR = true;
}
