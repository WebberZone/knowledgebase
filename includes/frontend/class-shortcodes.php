<?php
/**
 * Shortcode module
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Frontend;

use WebberZone\Knowledge_Base\Util\Helpers;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Registers the Knowledgebase shortcodes.
 *
 * @since 2.3.0
 */
class Shortcodes {

	/**
	 * Constructor class.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		add_shortcode( 'knowledgebase', array( $this, 'knowledgebase' ) );
		add_shortcode( 'kbsearch', array( $this, 'search_form' ) );
		add_shortcode( 'kbbreadcrumb', array( $this, 'breadcrumb' ) );
		add_shortcode( 'kbalert', array( $this, 'alert' ) );
		add_shortcode( 'kb_related_articles', array( $this, 'related_articles' ) );
		add_shortcode( 'kbtoc', array( $this, 'toc' ) );
	}

	/**
	 * Create the shortcode to display the KB using [knowledgebase].
	 *
	 * @since 2.3.0
	 *
	 * @param  array  $atts    Shortcode attributes array.
	 * @param  string $content Content to wrap in the Shortcode.
	 * @return string $output Formatted shortcode output
	 */
	public static function knowledgebase( $atts, $content = null ) {
		static $kb_rendering = false;
		if ( true === $kb_rendering ) {
			return '';
		}
		$kb_rendering = true;

		if ( wzkb_get_option( 'include_styles' ) ) {
			wp_enqueue_style( 'wz-knowledgebase-styles' );

			if ( 'grid_articles' === wzkb_get_option( 'product_archive_layout', 'sections' ) ) {
				Styles_Handler::add_common_inline_styles( 'wz-knowledgebase-styles' );
			} else {
				$custom_css = wzkb_get_option( 'custom_css' );
				if ( ! empty( $custom_css ) ) {
					wp_add_inline_style( 'wz-knowledgebase-styles', esc_html( $custom_css ) );
				}
			}
		}
		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'category'     => false,
				'product'      => false,
				'is_shortcode' => 1,
			),
			$atts,
			'knowledgebase'
		);

		$output = wzkb_knowledge( $atts );

		$kb_rendering = false;

		/**
		 * Filters knowledgebase shortcode.
		 *
		 * @since 1.0.0
		 *
		 * @param  string $output  Formatted shortcode output
		 * @param  array $att  Shortcode attributes array
		 * @param  string $content Content to wrap in the Shortcode
		 */
		return apply_filters( 'wzkb_shortcode', $output, $atts, $content );
	}

	/**
	 * Create the shortcode to display the search form using [kbsearch].
	 *
	 * @since 2.3.0
	 *
	 * @param  array  $atts    Shortcode attributes array.
	 * @param  string $content Content to wrap in the Shortcode.
	 * @return string $output Formatted shortcode output
	 */
	public static function search_form( $atts, $content = null ) {

		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'echo' => false,
			),
			$atts,
			'kbsearch'
		);

		$output = wzkb_get_search_form();

		/**
		 * Filters knowledge base search form shortcode.
		 *
		 * @since 1.2.0
		 *
		 * @param  string $output  Formatted shortcode output
		 * @param  array $att  Shortcode attributes array
		 * @param  string $content Content to wrap in the Shortcode
		 */
		return apply_filters( 'wzkb_shortcode_search', $output, $atts, $content );
	}


	/**
	 * Create the shortcode to display the breadcrumb using [kbbreadcrumb].
	 *
	 * @since 2.3.0
	 *
	 * @param  array  $atts    Shortcode attributes array.
	 * @param  string $content Content to wrap in the Shortcode.
	 * @return string $output Formatted shortcode output
	 */
	public static function breadcrumb( $atts, $content = null ) {

		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'separator' => ' &raquo; ', // Separator.
			),
			$atts,
			'kbbreadcrumb'
		);

		$output = wzkb_get_breadcrumb( $atts );

		/**
		 * Filters knowledge base breadcrumb shortcode.
		 *
		 * @since 1.6.0
		 *
		 * @param  string $output  Formatted shortcode output
		 * @param  array $att  Shortcode attributes array
		 * @param  string $content Content to wrap in the Shortcode
		 */
		return apply_filters( 'wzkb_shortcode_breadcrumb', $output, $atts, $content );
	}

	/**
	 * Create the shortcode to display alerts using [kbalert].
	 *
	 * @since 2.3.0
	 *
	 * @param  array  $atts    Shortcode attributes array.
	 * @param  string $content Content to wrap in the Shortcode.
	 * @return string $output Formatted shortcode output
	 */
	public static function alert( $atts, $content = null ) {

		if ( wzkb_get_option( 'include_styles' ) ) {
			wp_enqueue_style( 'wz-knowledgebase-styles' );
		}

		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'type'  => 'primary',
				'class' => 'alert',
				'text'  => '',
			),
			$atts,
			'kbalert'
		);

		$output = wzkb_get_alert( $atts, $content );

		/**
		 * Filters knowledge base breadcrumb shortcode.
		 *
		 * @since 1.7.0
		 *
		 * @param  string $output  Formatted shortcode output
		 * @param  array $att  Shortcode attributes array
		 * @param  string $content Content to wrap in the Shortcode
		 */
		return apply_filters( 'wzkb_shortcode_alert', $output, $atts, $content );
	}


	/**
	 * Create the shortcode to display related articles using [kb_related_articles].
	 *
	 * @since 2.3.0
	 *
	 * @param  array  $atts    Shortcode attributes array.
	 * @param  string $content Content to wrap in the Shortcode.
	 * @return string $output Formatted shortcode output
	 */
	public static function related_articles( $atts, $content = null ) {

		if ( wzkb_get_option( 'include_styles' ) ) {
			wp_enqueue_style( 'wz-knowledgebase-styles' );
		}

		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'numberposts' => 5,
				'echo'        => false,
				'post'        => get_post(),
				'exclude'     => array(),
				'show_thumb'  => true,
				'show_date'   => true,
				'title'       => '<h3>' . __( 'Related Articles', 'knowledgebase' ) . '</h3>',
				'thumb_size'  => 'thumbnail',
			),
			$atts,
			'kb_related_articles'
		);

		// An explicit source article ID must refer to a publicly readable post.
		if ( ! $atts['post'] instanceof \WP_Post ) {
			$post_id = filter_var( $atts['post'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			$post    = $post_id ? get_post( $post_id ) : null;
			if ( ! $post || ! is_post_publicly_viewable( $post ) || post_password_required( $post ) ) {
				return '';
			}
			$atts['post'] = $post;
		}

		$output = wzkb_related_articles( $atts );

		/**
		 * Filters knowledge base breadcrumb shortcode.
		 *
		 * @since 2.2.2
		 *
		 * @param  string $output  Formatted shortcode output
		 * @param  array $att  Shortcode attributes array
		 * @param  string $content Content to wrap in the Shortcode
		 */
		return apply_filters( 'wzkb_shortcode_related_articles', $output, $atts, $content );
	}

	/**
	 * Render the [toc] shortcode.
	 *
	 * @since 3.1.0
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string TOC HTML or empty string.
	 */
	public static function toc( $atts ): string {
		// Accept headingdepth/minheadings aliases used by the GitHub import/export format.
		if ( is_array( $atts ) ) {
			foreach ( array(
				'headingdepth' => 'heading_depth',
				'minheadings'  => 'min_headings',
			) as $alias => $key ) {
				if ( ! isset( $atts[ $key ] ) && isset( $atts[ $alias ] ) ) {
					$atts[ $key ] = $atts[ $alias ];
				}
			}
		}

		$atts = Helpers::sanitize_shortcode_atts(
			array(
				'heading_depth' => wzkb_get_option( 'toc_heading_depth', 4 ),
				'min_headings'  => wzkb_get_option( 'toc_min_headings', 3 ),
				'title'         => wzkb_get_option( 'toc_title', __( 'Table of Contents', 'knowledgebase' ) ),
			),
			$atts,
			'kbtoc'
		);

		$post = get_post();
		if ( ! $post || TOC::is_post_locked( $post ) ) {
			return '';
		}

		$result = TOC::process_content(
			$post->post_content,
			array(
				'heading_depth' => (int) $atts['heading_depth'],
				'min_headings'  => (int) $atts['min_headings'],
				'title'         => (string) $atts['title'],
			)
		);

		return isset( $result['toc'] ) ? (string) $result['toc'] : '';
	}
}
