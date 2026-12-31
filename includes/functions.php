<?php
/**
 * This class handles the output of the knowledge base.
 *
 * @package WebberZone\Knowledge_Base
 */

use WebberZone\Knowledge_Base\Frontend\Media_Handler;
use WebberZone\Knowledge_Base\Frontend\Related;
use WebberZone\Knowledge_Base\Frontend\TOC;
use WebberZone\Knowledge_Base\Util\Helpers;
use WebberZone\Knowledge_Base\Frontend\Display;
use WebberZone\Knowledge_Base\Frontend\Breadcrumbs;
use WebberZone\Knowledge_Base\Frontend\Search;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The main function to generate the output.
 *
 * @since 1.0.0
 * @since 2.1.0 Added additional parameters that can be passed.
 *
 * @param string|array $args Knowledge base arguments. See Display::get_knowledge_base() for list of accepted args.
 * @return string Knowledge Base output.
 */
function wzkb_knowledge( $args = array() ) {
	return Display::get_knowledge_base( $args );
}

/**
 * Get a hierarchical list of WZ Knowledge Base sections.
 *
 * @param  int   $term_id Term ID.
 * @param  int   $level   Level of the loop.
 * @param  array $args    Array or arguments.
 * @return string HTML output with the categories.
 */
function wzkb_categories_list( $term_id, $level = 0, $args = array() ) {
	return Display::get_categories_list( $term_id, $level, $args );
}


/**
 * Creates the breadcrumb.
 *
 * @since 1.6.0
 *
 * @param  array $args Parameters array.
 * @return string|bool Formatted shortcode output. False if not a WZKB post type archive or post.
 */
function wzkb_get_breadcrumb( $args = array() ) {
	return Breadcrumbs::get_breadcrumb( $args );
}

/**
 * Echo the breadcrumb output.
 *
 * @since 1.6.0
 *
 * @param  array $args Parameters array.
 */
function wzkb_breadcrumb( $args = array() ) {
	echo wzkb_get_breadcrumb( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Display custom search form for WZKB.
 *
 * @since 1.1.0
 *
 * @return string   String when retrieving, null when displaying or if searchform.php exists.
 */
function wzkb_get_search_form() {
	return Search::get_search_form();
}

/**
 * Echo the custom search form for WZKB.
 *
 * @since 2.3.0
 */
function wzkb_search_form() {
	echo wzkb_get_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Get the HTML for alert messages
 *
 * @since 2.7.0
 *
 * @param  array  $args Arguments array.
 * @param  string $content Content to wrap in the alert divs.
 * @return string HTML output.
 */
function wzkb_get_alert( $args = array(), $content = '' ) {

	$defaults = array(
		'type'  => 'primary',
		'class' => 'alert',
		'text'  => '',
	);

	// Parse incomming $args into an array and merge it with $defaults.
	$args = wp_parse_args( $args, $defaults );
	$args = Helpers::sanitize_args( $args );

	$type = 'wzkb-alert-' . sanitize_html_class( $args['type'] );

	$class = implode( ' ', explode( ',', $args['class'] ) );
	$class = $type . ' ' . $class;

	ob_start();
	?>

	<div class="wzkb-alert <?php echo $class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" role="alert">
	<?php
		echo $args['text']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo do_shortcode( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
	</div>

	<?php

	$html = ob_get_clean();

	/**
	 * Filter the HTML for alert messages
	 *
	 * @since 2.7.0
	 *
	 * @param  string $html HTML for alert messages.
	 * @param  array  $args Arguments array.
	 * @param  string $content Content to wrap in the alert divs.
	 */
	return apply_filters( 'wzkb_get_alert', $html, $args, $content );
}

/**
 * Get the post thumbnail.
 *
 * @since 2.1.0
 *
 * @param string|array $args {
 *     Optional. Array or string of parameters.
 *
 *     @type WP_Post $post          Post ID or WP_Post object. Default current post.
 *     @type string  $thumb_default Default thumbnail.
 *     @type string  $class         Thumbnail class.
 *     @type string  $thumb_size    Thumbnail size.
 *     @type string  $link_text     Existing text in the same link.
 * }
 * @return string Image tag.
 */
function wzkb_get_the_post_thumbnail( $args = array() ) {

	$defaults = array(
		'post'          => get_post(),
		'thumb_default' => plugins_url( 'frontend/images/default-thumb.png', __FILE__ ),
		'class'         => 'wzkb-relatd-article-thumb',
		'size'          => 'thumbnail',
		'scan_images'   => true,
	);

	// Parse incomming $args into an array and merge it with $defaults.
	$args = wp_parse_args( $args, $defaults );
	$args = Helpers::sanitize_args( $args );

	return Media_Handler::get_the_post_thumbnail( $args );
}

/**
 * Get related knowledge base articles.
 *
 * @since 2.1.0
 *
 * @param array $args Optional array of parameters. See Related::get_related_articles() for list of accepted args.
 * @return string|void Void if 'echo' argument is true, the post excerpt if 'echo' is false.
 */
function wzkb_related_articles( $args = array() ) {

	$defaults = array(
		'echo' => true,
	);

	$args = wp_parse_args( $args, $defaults );
	$args = Helpers::sanitize_args( $args );

	$related = Related::get_related_articles( $args );

	if ( $args['echo'] ) {
		echo $related; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		return $related;
	}
}

/**
 * Get the table of contents for a knowledge base article.
 *
 * @since 3.0.0
 *
 * @param string $content Post content to parse. Defaults to current post content.
 * @param array  $args    Optional arguments. See TOC::process_content() for accepted keys.
 * @return string TOC HTML, or empty string if not enough headings were found.
 */
function wzkb_get_toc( $content = '', $args = array() ) {
	if ( '' === $content ) {
		$content = get_the_content();
	}
	$result = TOC::process_content( $content, $args );
	return $result['toc'];
}

/**
 * Output the table of contents for a knowledge base article.
 *
 * @since 3.0.0
 *
 * @param string $content Post content to parse. Defaults to current post content.
 * @param array  $args    Optional arguments. See TOC::process_content() for accepted keys.
 */
function wzkb_toc( $content = '', $args = array() ) {
	echo wzkb_get_toc( $content, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Retrieves the URL to the knowledge base archive page.
 *
 * @since 2.3.0
 *
 * @return string The URL to the knowledge base archive page.
 */
function wzkb_get_kb_url() {
	if ( \wzkb_get_option( 'kb_homepage_mode', false ) ) {
		return home_url( '/' );
	}

	$archive_link = get_post_type_archive_link( 'wz_knowledgebase' );
	if ( $archive_link ) {
		return $archive_link;
	}

	$kb_slug = \wzkb_get_option( 'kb_slug', 'knowledgebase' );
	return home_url( "/{$kb_slug}/" );
}

/**
 * Outputs the URL to the knowledge base archive page.
 *
 * @since 2.3.0
 */
function wzkb_the_kb_url() {
	echo wzkb_get_kb_url(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Whether the KB primary sidebar should be output on plugin templates.
 *
 * @since 3.3.1
 *
 * @return bool True when the sidebar option is enabled and not filtered off.
 */
function wzkb_should_show_sidebar() {
	if ( ! wzkb_get_option( 'show_sidebar' ) ) {
		return false;
	}

	/**
	 * Filters whether the KB primary sidebar markup is output.
	 *
	 * @since 3.3.1
	 *
	 * @param bool $show_sidebar Whether to show the sidebar.
	 */
	return (bool) apply_filters( 'wzkb_show_sidebar', true );
}

/**
 * Get a hierarchical list of KB sections for a given product.
 *
 * @param int   $product_id Product term ID.
 * @param array $args       Display arguments.
 * @return string           HTML output.
 */
function wzkb_get_product_sections_list( $product_id, $args = array() ) {
	if ( empty( $product_id ) ) {
		return '';
	}
	return Display::get_product_sections_list( $product_id, $args );
}

/**
 * Echo a hierarchical list of KB sections for a given product.
 *
 * @param int   $product_id Product term ID.
 * @param array $args       Display arguments.
 */
function wzkb_the_product_sections_list( $product_id, $args = array() ) {
	echo wzkb_get_product_sections_list( $product_id, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Get the context-aware knowledge base section tree (Pro).
 *
 * Renders the full products/sections tree on the KB home, or the relevant
 * product's section tree on a product archive, section archive or article.
 * Returns an empty string when the Pro feature is unavailable.
 *
 * @since 3.1.0
 *
 * @param array $args Display arguments. See Pro\Frontend\Section_Tree::get_tree().
 * @return string HTML output.
 */
function wzkb_get_section_tree( $args = array() ) {
	if ( ! class_exists( '\WebberZone\Knowledge_Base\Pro\Frontend\Section_Tree' ) ) {
		return '';
	}
	return \WebberZone\Knowledge_Base\Pro\Frontend\Section_Tree::get_tree( (array) $args );
}

/**
 * Echo the context-aware knowledge base section tree (Pro).
 *
 * @since 3.1.0
 *
 * @param array $args Display arguments. See Pro\Frontend\Section_Tree::get_tree().
 */
function wzkb_the_section_tree( $args = array() ) {
	echo wzkb_get_section_tree( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Get the product term associated with a section.
 *
 * @since 3.0.0
 *
 * @param int|\WP_Term $section Section term ID or object.
 * @return \WP_Term|false Product term object or false if not found.
 */
function wzkb_get_section_product( $section ) {
	$section_id = ( $section instanceof \WP_Term ) ? $section->term_id : absint( $section );
	if ( ! $section_id ) {
		return false;
	}

	$product_id = get_term_meta( $section_id, 'product_id', true );
	if ( ! $product_id ) {
		return false;
	}

	$product = get_term( $product_id, 'wzkb_product' );
	if ( ! $product || is_wp_error( $product ) ) {
		return false;
	}

	return $product;
}

/**
 * Get the featured image for a KB taxonomy term.
 *
 * @since 3.1.0
 *
 * @param int|\WP_Term $term Term ID or object.
 * @param string       $size Image size slug.
 * @param array        $attr HTML attributes for the img tag.
 * @return string img tag HTML, or empty string if no image is set.
 */
function wzkb_get_term_thumbnail( $term, $size = 'thumbnail', $attr = array() ) {
	$term_id  = ( $term instanceof \WP_Term ) ? $term->term_id : absint( $term );
	$image_id = (int) get_term_meta( $term_id, 'wzkb_term_image_id', true );
	if ( ! $image_id ) {
		return '';
	}
	return wp_get_attachment_image( $image_id, $size, false, $attr );
}

/**
 * Get the full section hierarchy path for a term.
 *
 * @since 3.0.0
 *
 * @param \WP_Term $term      Term object.
 * @param bool     $include_product Whether to include the associated product in the path.
 * @param string   $separator Separator between terms.
 * @return string Hierarchy path.
 */
function wzkb_get_term_hierarchy_path( $term, $include_product = true, $separator = ' > ' ) {
	$ancestors = get_ancestors( $term->term_id, $term->taxonomy );
	$ancestors = array_reverse( $ancestors );
	$names     = array();

	if ( $include_product ) {
		$product = wzkb_get_section_product( $term );
		if ( $product ) {
			$names[] = $product->name;
		}
	}

	foreach ( $ancestors as $ancestor_id ) {
		$ancestor = get_term( $ancestor_id, $term->taxonomy );
		if ( $ancestor instanceof \WP_Term ) {
			$names[] = $ancestor->name;
		}
	}
	$names[] = $term->name;
	return implode( $separator, $names );
}
