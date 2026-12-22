<?php
/**
 * Recent and popular article lists.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Frontend;

defined( 'WPINC' ) || die;

/**
 * Shares article selection and markup between blocks and widgets.
 */
final class Article_List {

	/**
	 * Clamp the size of the list.
	 *
	 * @param int $limit Requested number of articles.
	 * @return int
	 */
	public static function limit( int $limit ): int {
		return max( 1, min( 20, $limit ) );
	}

	/**
	 * Build an article list and its default title.
	 *
	 * @param bool $popular      Prefer the Top 10 ranking.
	 * @param int  $limit        Number of articles.
	 * @param bool $show_excerpt Whether to display excerpts.
	 * @return array{title: string, html: string}
	 */
	public static function render( bool $popular, int $limit, bool $show_excerpt ): array {
		$args = array(
			'post_type'              => 'wz_knowledgebase',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => self::limit( $limit ),
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$posts       = array();
		$query_class = '\Top_Ten_Query';
		if ( $popular && class_exists( $query_class ) && is_subclass_of( $query_class, '\WP_Query' ) ) {
			$query = new $query_class(
				$args + array(
					'blog_id'              => array( get_current_blog_id() ),
					'daily'                => false,
					'orderby'              => 'visits',
					'order'                => 'DESC',
					'limit'                => $args['posts_per_page'],
					'include_cat_ids'      => 0,
					'include_post_ids'     => 0,
					'exclude_categories'   => '',
					'exclude_post_ids'     => '',
					'exclude_current_post' => false,
					'how_old'              => 0,
					'cache_posts'          => false,
					'cache_results'        => false,
				)
			);
			foreach ( $query->posts as $article ) {
				if ( $article instanceof \WP_Post && 'wz_knowledgebase' === $article->post_type && 'publish' === $article->post_status && '' === $article->post_password && (int) ( $article->visits ?? 0 ) > 0 ) {
					$posts[] = $article;
				}
			}
		}

		$is_ranked = ! empty( $posts );
		if ( ! $is_ranked ) {
			$query = new \WP_Query(
				$args + array(
					'orderby' => array(
						'date' => 'DESC',
						'ID'   => 'DESC',
					),
				)
			);
			$posts = $query->posts;
		}

		$items = '';
		foreach ( array_slice( $posts, 0, $args['posts_per_page'] ) as $article ) {
			$title   = get_the_title( $article );
			$excerpt = $show_excerpt ? wp_strip_all_tags( get_the_excerpt( $article ) ) : '';
			$items  .= sprintf(
				'<li><a href="%s">%s</a>%s</li>',
				esc_url( get_permalink( $article ) ),
				esc_html( '' !== $title ? $title : __( '(no title)', 'knowledgebase' ) ),
				'' !== $excerpt ? '<p>' . esc_html( $excerpt ) . '</p>' : ''
			);
		}

		return array(
			'title' => $is_ranked ? __( 'Popular Articles', 'knowledgebase' ) : __( 'Recent Articles', 'knowledgebase' ),
			'html'  => '' !== $items ? '<ul class="wzkb-article-list">' . $items . '</ul>' : '',
		);
	}
}
