<?php
/**
 * Knowledge Base REST controller.
 *
 * @package WebberZone\Knowledge_Base\REST
 */

namespace WebberZone\Knowledge_Base\REST;

use WebberZone\Knowledge_Base\Feature_Manager;

use WP_Error;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WebberZone\Knowledge_Base\Frontend\Related;
use WebberZone\Knowledge_Base\Frontend\Search_Query;
use WebberZone\Knowledge_Base\Util\Cache;
use WebberZone\Knowledge_Base\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	exit;
}

/**
 * Registers Knowledge Base specific REST API endpoints.
 *
 * @since 3.0.0
 */
class REST_Controller {

	/**
	 * REST namespace.
	 */
	private const REST_NAMESPACE = 'wzkb/v1';

	/**
	 * Object cache group name.
	 */
	private const CACHE_GROUP = 'wzkb_rest';

	/**
	 * Default cache lifetime (in seconds).
	 */
	private const DEFAULT_TTL = 300;

	/**
	 * Cache key format version.
	 *
	 * Changing it orphans entries cached by earlier releases, such as 3.2.0 responses
	 * that included password-protected content.
	 *
	 * @since 3.2.1
	 */
	private const CACHE_KEY_VERSION = 'p3';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		Hook_Registry::add_action( 'save_post_wz_knowledgebase', array( $this, 'bump_cache_version' ) );
		Hook_Registry::add_action( 'wzkb_cache_cleared', array( $this, 'bump_cache_version' ) );
		Hook_Registry::add_action( 'transition_post_status', array( $this, 'maybe_bump_on_status_change' ), 10, 3 );
		Hook_Registry::add_action( 'deleted_post', array( $this, 'maybe_bump_on_post_delete' ) );
		Hook_Registry::add_action( 'created_term', array( $this, 'maybe_bump_on_term_change' ), 10, 3 );
		Hook_Registry::add_action( 'edited_term_taxonomy', array( $this, 'maybe_bump_on_term_taxonomy_change' ), 10, 2 );
		Hook_Registry::add_action( 'delete_term', array( $this, 'maybe_bump_on_term_change' ), 10, 5 );
		Hook_Registry::add_action( 'added_term_meta', array( $this, 'maybe_bump_on_term_meta_update' ), 10, 3 );
		Hook_Registry::add_action( 'updated_term_meta', array( $this, 'maybe_bump_on_term_meta_update' ), 10, 3 );
		Hook_Registry::add_action( 'deleted_term_meta', array( $this, 'maybe_bump_on_term_meta_update' ), 10, 3 );
	}

	/**
	 * Register plugin endpoints.
	 */
	public function register_routes() {
		$public_routes = Feature_Manager::is_enabled( 'rest' );

		// The multi-product editor uses this endpoint to load its taxonomy controls.
		if ( $public_routes || (bool) wzkb_get_option( 'multi_product', 0 ) ) {
			$this->register_sections_route( $public_routes );
		}

		if ( ! $public_routes ) {
			return;
		}

		register_rest_route(
			self::REST_NAMESPACE,
			'/knowledgebase',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_knowledgebase_posts' ),
				'permission_callback' => $this->get_permission_callback( 'knowledgebase_list', true ),
				'args'                => $this->get_post_list_args(),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/knowledgebase/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_single_knowledgebase_post' ),
				'permission_callback' => $this->get_permission_callback( 'knowledgebase_single', true ),
				'args'                => array(
					'id'   => array(
						'description' => __( 'Knowledge Base post ID.', 'knowledgebase' ),
						'type'        => 'integer',
						'required'    => true,
					),
					'lang' => $this->get_lang_arg(),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_products' ),
				'permission_callback' => $this->get_permission_callback( 'products', true ),
				'args'                => array(
					'lang' => $this->get_lang_arg(),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_search_results' ),
				'permission_callback' => $this->get_permission_callback( 'search', true ),
				'args'                => array(
					'query'   => array(
						'description' => __( 'Search keywords.', 'knowledgebase' ),
						'type'        => 'string',
						'required'    => true,
						'minLength'   => 2,
					),
					'product' => array(
						'description' => __( 'Filter by product term ID.', 'knowledgebase' ),
						'type'        => 'integer',
					),
					'section' => array(
						'description' => __( 'Filter by section term ID.', 'knowledgebase' ),
						'type'        => 'integer',
					),
					'limit'   => array(
						'description' => __( 'Maximum number of results to return.', 'knowledgebase' ),
						'type'        => 'integer',
						'default'     => 10,
						'minimum'     => 1,
						'maximum'     => 50,
					),
					'lang'    => $this->get_lang_arg(),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/related',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_related_articles' ),
				'permission_callback' => $this->get_permission_callback( 'related', true ),
				'args'                => array(
					'post_id' => array(
						'description' => __( 'Knowledge Base post ID used to fetch related articles.', 'knowledgebase' ),
						'type'        => 'integer',
						'required'    => true,
						'minimum'     => 1,
					),
					'limit'   => array(
						'description' => __( 'Maximum number of related articles to return.', 'knowledgebase' ),
						'type'        => 'integer',
						'default'     => 5,
						'minimum'     => 1,
						'maximum'     => 20,
					),
					'lang'    => $this->get_lang_arg(),
				),
			)
		);

		register_rest_field(
			'wzkb_category',
			'kb_product',
			array(
				'methods'      => WP_REST_Server::READABLE,
				'get_callback' => array( $this, 'get_category_product_data' ),
				'schema'       => array(
					'description' => __( 'Associated product for the section.', 'knowledgebase' ),
					'type'        => 'object',
					'context'     => array( 'view', 'edit' ),
					'properties'  => array(
						'id'   => array(
							'type'        => 'integer',
							'description' => __( 'Product term ID.', 'knowledgebase' ),
						),
						'name' => array(
							'type'        => 'string',
							'description' => __( 'Product term name.', 'knowledgebase' ),
						),
						'slug' => array(
							'type'        => 'string',
							'description' => __( 'Product term slug.', 'knowledgebase' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Register the sections route used by the multi-product editor.
	 *
	 * @param bool $public_routes Whether the optional REST API is enabled.
	 */
	private function register_sections_route( bool $public_routes ): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/sections',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_sections_for_products' ),
				'permission_callback' => $public_routes
					? $this->get_permission_callback( 'sections', true )
					: function (): bool {
						$post_type = get_post_type_object( 'wz_knowledgebase' );
						return $post_type && current_user_can( $post_type->cap->edit_posts ) && $this->check_route_permission( 'sections', true );
					},
				'args'                => array(
					'products' => array(
						'description' => __( 'Comma-separated list of product term IDs.', 'knowledgebase' ),
						'required'    => true,
						'type'        => 'string',
					),
					'lang'     => $this->get_lang_arg(),
				),
			)
		);
	}

	/**
	 * Return product data for a section term.
	 *
	 * @param array $term_data Term data array.
	 * @return array|null Product data or null when unavailable.
	 */
	public function get_category_product_data( $term_data ) {
		$product = wzkb_get_section_product( $term_data['id'] );
		if ( ! $product ) {
			return null;
		}

		return array(
			'id'   => (int) $product->term_id,
			'name' => $product->name,
			'slug' => $product->slug,
		);
	}

	/**
	 * Build a permission callback that supports user overrides.
	 *
	 * @param string $route_slug     Unique slug for the route.
	 * @param bool   $default_public Should the route be public by default.
	 *
	 * @return callable
	 */
	private function get_permission_callback( string $route_slug, bool $default_public = true ): callable {
		return function () use ( $route_slug, $default_public ) {
			return $this->check_route_permission( $route_slug, $default_public );
		};
	}

	/**
	 * Resolve permission based on filters or fallbacks.
	 *
	 * @param string $route_slug     Route identifier.
	 * @param bool   $default_public Default visibility.
	 *
	 * @return bool
	 */
	private function check_route_permission( string $route_slug, bool $default_public ): bool {
		/**
		 * Filters the permission logic for a REST route.
		 *
		 * Returning a boolean short-circuits the check.
		 * Returning a capability string triggers current_user_can().
		 * Returning a callable allows custom evaluation and should return a boolean.
		 *
		 * @since 3.0.0
		 *
		 * @param bool|string|callable|null $permission     Filtered permission directive.
		 * @param string                    $route_slug     Route identifier.
		 * @param bool                      $default_public Whether the route is public by default.
		 */
		$permission = apply_filters( 'wzkb_rest_route_permission', null, $route_slug, $default_public );

		if ( is_bool( $permission ) ) {
			return $permission;
		}

		if ( is_string( $permission ) && '' !== $permission ) {
			return current_user_can( $permission );
		}

		if ( is_callable( $permission ) ) {
			return (bool) call_user_func( $permission, $route_slug, $default_public );
		}

		return $default_public ? true : current_user_can( 'edit_posts' );
	}

	/**
	 * Check whether the current user can read a route-backed ability.
	 *
	 * @since 3.2.0
	 *
	 * @param string $route_slug Route identifier.
	 * @return bool Whether the route is readable.
	 */
	public function can_read_ability_route( string $route_slug ): bool {
		if ( ! in_array( $route_slug, array( 'search', 'sections' ), true ) ) {
			return false;
		}

		return $this->check_route_permission( $route_slug, true );
	}

	/**
	 * REST callback: return hierarchical sections filtered by product IDs.
	 *
	 * @param WP_REST_Request $request Request instance.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_sections_for_products( WP_REST_Request $request ) {
		if ( 0 === (int) wzkb_get_option( 'multi_product', 0 ) ) {
			return new WP_Error(
				'wzkb_rest_sections_disabled',
				__( 'Section filtering is only available when multi-product mode is enabled.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		$product_ids = $this->parse_product_ids( $request->get_param( 'products' ) );

		if ( empty( $product_ids ) ) {
			return rest_ensure_response( array() );
		}

		$cache_key = $this->get_cache_key(
			'sections',
			array(
				'products' => $product_ids,
			)
		);

		$cached = $this->cache_get( $cache_key );
		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'wzkb_category',
				'hide_empty' => false,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => 'product_id',
						'value'   => $product_ids,
						'compare' => 'IN',
					),
					array(
						'key'     => 'product_id',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'product_id',
						'value'   => 0,
						'compare' => '=',
					),
				),
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$response = array_map(
			static function ( $term ) {
				$product = wzkb_get_section_product( $term );
				return array(
					'id'      => (int) $term->term_id,
					'name'    => $term->name,
					'parent'  => (int) $term->parent,
					'product' => (int) ( $product ? $product->term_id : 0 ),
				);
			},
			$terms
		);

		$this->cache_set( $cache_key, $response );

		return rest_ensure_response( $response );
	}

	/**
	 * Get the hierarchical section tree, optionally below a parent section.
	 *
	 * @since 3.2.0
	 *
	 * @param int $parent_id Parent section ID. Zero returns top-level sections.
	 * @return array|WP_Error Section tree or an error.
	 */
	public function get_hierarchical_sections( int $parent_id = 0 ) {
		if ( $parent_id > 0 ) {
			$parent_term = get_term( $parent_id, 'wzkb_category' );
			if ( is_wp_error( $parent_term ) || ! $parent_term instanceof \WP_Term ) {
				return new WP_Error(
					'wzkb_rest_section_not_found',
					__( 'Knowledge Base section not found.', 'knowledgebase' ),
					array( 'status' => 404 )
				);
			}
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'wzkb_category',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$terms_by_parent = array();
		foreach ( $terms as $term ) {
			$terms_by_parent[ (int) $term->parent ][] = $term;
		}

		return $this->prepare_hierarchical_sections( $terms_by_parent, $parent_id );
	}

	/**
	 * Prepare a section subtree for machine-readable responses.
	 *
	 * @since 3.2.0
	 *
	 * @param array $terms_by_parent Terms indexed by parent ID.
	 * @param int   $parent_id       Parent ID to expand.
	 * @return array Section tree.
	 */
	private function prepare_hierarchical_sections( array $terms_by_parent, int $parent_id ): array {
		$sections = array();

		foreach ( $terms_by_parent[ $parent_id ] ?? array() as $term ) {
			$url = get_term_link( $term, 'wzkb_category' );

			$sections[] = array(
				'id'       => (int) $term->term_id,
				'name'     => wp_strip_all_tags( $term->name ),
				'slug'     => (string) $term->slug,
				'url'      => is_wp_error( $url ) ? '' : (string) $url,
				'children' => $this->prepare_hierarchical_sections( $terms_by_parent, (int) $term->term_id ),
			);
		}

		return $sections;
	}

	/**
	 * Fetch paginated knowledgebase posts.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_knowledgebase_posts( WP_REST_Request $request ) {
		$per_page = $this->sanitize_page_size( $request->get_param( 'per_page' ) );
		$page     = max( 1, absint( $request->get_param( 'page' ) ) );
		$search   = sanitize_text_field( $request->get_param( 'search' ) );

		$query_args = array(
			'post_type'           => 'wz_knowledgebase',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'posts_per_page'      => $per_page,
			'paged'               => $page,
			's'                   => $search,
		);

		$tax_query = array();

		if ( $request->get_param( 'product' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'wzkb_product',
				'field'    => 'term_id',
				'terms'    => absint( $request['product'] ),
			);
		}

		if ( $request->get_param( 'section' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'wzkb_category',
				'field'    => 'term_id',
				'terms'    => absint( $request['section'] ),
			);
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$cache_key = $this->get_cache_key(
			'kb_list',
			array(
				'per_page' => $per_page,
				'page'     => $page,
				'search'   => $search,
				'product'  => (int) $request->get_param( 'product' ),
				'section'  => (int) $request->get_param( 'section' ),
			)
		);

		$cached = $this->cache_get( $cache_key );
		if ( false !== $cached ) {
			$response = rest_ensure_response( $cached['body'] );
			$response->header( 'X-WP-Total', (string) $cached['total'] );
			$response->header( 'X-WP-TotalPages', (string) $cached['pages'] );

			return $response;
		}

		$query = new WP_Query( $query_args );

		$posts = array();
		foreach ( $query->posts as $post ) {
			$posts[] = $this->prepare_post_for_response( $post );
		}

		$response = rest_ensure_response( $posts );
		$response->header( 'X-WP-Total', (string) (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (string) (int) $query->max_num_pages );

		if ( ! $this->has_password_protected_post( $query->posts ) ) {
			$this->cache_set(
				$cache_key,
				array(
					'body'  => $posts,
					'total' => (int) $query->found_posts,
					'pages' => (int) $query->max_num_pages,
				)
			);
		}

		return $response;
	}

	/**
	 * Retrieve single Knowledge Base post.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_single_knowledgebase_post( WP_REST_Request $request ) {
		$post_id = absint( $request['id'] );
		$post    = get_post( $post_id );

		if ( ! $post || 'wz_knowledgebase' !== $post->post_type ) {
			return new WP_Error(
				'wzkb_rest_post_not_found',
				__( 'Knowledge Base post not found.', 'knowledgebase' ),
				array( 'status' => 404 )
			);
		}

		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
			return new WP_Error(
				'wzkb_rest_post_unpublished',
				__( 'Knowledge Base post is not published.', 'knowledgebase' ),
				array( 'status' => 403 )
			);
		}

		// Password-protected responses depend on the requester's password cookie, so never cache them.
		if ( '' !== $post->post_password ) {
			return rest_ensure_response( $this->prepare_post_for_response( $post, true ) );
		}

		$cache_key = $this->get_cache_key(
			'kb_single',
			array(
				'id' => $post_id,
			)
		);

		$cached = $this->cache_get( $cache_key );
		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$data = $this->prepare_post_for_response( $post, true );
		$this->cache_set( $cache_key, $data );

		return rest_ensure_response( $data );
	}

	/**
	 * Fetch all knowledge base products.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_products() {
		$cache_key = $this->get_cache_key( 'products' );

		$cached = $this->cache_get( $cache_key );
		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'wzkb_product',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$response = array_map(
			static function ( $term ) {
				return array(
					'id'          => (int) $term->term_id,
					'name'        => $term->name,
					'slug'        => $term->slug,
					'description' => $term->description,
					'count'       => (int) $term->count,
				);
			},
			$terms
		);

		$this->cache_set( $cache_key, $response );

		return rest_ensure_response( $response );
	}

	/**
	 * Fetch related Knowledge Base articles.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_related_articles( WP_REST_Request $request ) {
		$post_id = absint( $request['post_id'] );
		$limit   = absint( $request['limit'] );

		if ( $limit < 1 ) {
			$limit = 5;
		}

		$post = get_post( $post_id );

		// Answer as if the article does not exist when the visitor cannot read it.
		if ( ! $post || 'wz_knowledgebase' !== $post->post_type || ! ( is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID ) ) ) {
			return new WP_Error(
				'wzkb_rest_post_not_found',
				__( 'Knowledge Base post not found.', 'knowledgebase' ),
				array( 'status' => 404 )
			);
		}

		// Render per visitor because protected thumbnails vary with the password cookie.
		$related = Related::get_related_articles(
			array(
				'post'        => $post,
				'numberposts' => $limit,
			)
		);

		return rest_ensure_response( $related );
	}

	/**
	 * Lightweight Knowledge Base search.
	 *
	 * @param WP_REST_Request $request Request instance.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_search_results( WP_REST_Request $request ) {
		$query   = sanitize_text_field( $request['query'] );
		$product = absint( $request->get_param( 'product' ) );
		$section = absint( $request->get_param( 'section' ) );
		$limit   = $this->sanitize_page_size( $request->get_param( 'limit' ) );

		if ( strlen( $query ) < 2 ) {
			return new WP_Error(
				'wzkb_rest_search_short',
				__( 'Search query must be at least two characters long.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		$query_args = array(
			'post_type'           => 'wz_knowledgebase',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			's'                   => $query,
		);

		$tax_query = array();

		if ( $product ) {
			$tax_query[] = array(
				'taxonomy' => 'wzkb_product',
				'field'    => 'term_id',
				'terms'    => $product,
			);
		}

		if ( $section ) {
			$tax_query[] = array(
				'taxonomy' => 'wzkb_category',
				'field'    => 'term_id',
				'terms'    => $section,
			);
		}

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$provider  = Search_Query::provider( $query_args );
		$cache_key = null;
		if ( null === $provider ) {
			$cache_key = $this->get_cache_key(
				'search',
				array(
					'blog'    => get_current_blog_id(),
					'engine'  => 'native',
					'q'       => $query,
					'product' => $product,
					'section' => $section,
					'limit'   => $limit,
				)
			);

			$cached = $this->cache_get( $cache_key );
			if ( false !== $cached ) {
				return rest_ensure_response( $cached );
			}
		}

		$wp_query = Search_Query::run( $query_args, $provider );

		$results = array();
		foreach ( $wp_query->posts as $post ) {
			$results[] = $this->prepare_post_for_response( $post );
		}

		if ( null !== $cache_key && ! $this->has_password_protected_post( $wp_query->posts ) ) {
			$this->cache_set( $cache_key, $results );
		}

		return rest_ensure_response( $results );
	}

	/**
	 * Search Knowledge Base articles and format the Abilities API response.
	 *
	 * @since 3.2.0
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error Search results or an error.
	 */
	public function search_articles_for_ability( $input ) {
		$params = $this->validate_ability_search_input( $input );
		if ( is_wp_error( $params ) ) {
			return $params;
		}

		$request = new WP_REST_Request( 'GET', '/wzkb/v1/search' );
		$request->set_param( 'query', $params['query'] );
		$request->set_param( 'limit', $params['limit'] );
		if ( $params['section_id'] > 0 ) {
			$request->set_param( 'section', $params['section_id'] );
		}

		$response = $this->get_search_results( $request );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$articles = array();
		foreach ( $response instanceof WP_REST_Response ? (array) $response->get_data() : array() as $result ) {
			$article = $this->format_ability_article( $result );
			if ( null !== $article ) {
				$articles[] = $article;
			}
		}

		return $articles;
	}

	/**
	 * Validate the input of the search-articles ability.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $input Ability input.
	 * @return array{query: string, section_id: int, limit: int}|WP_Error Sanitized parameters or an error.
	 */
	private function validate_ability_search_input( $input ) {
		if ( ! is_array( $input ) || ! isset( $input['query'] ) || ! is_string( $input['query'] ) ) {
			return new WP_Error(
				'wzkb_invalid_ability_input',
				__( 'A search query is required.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		$query        = sanitize_text_field( $input['query'] );
		$query_length = mb_strlen( $query );
		if ( mb_strlen( trim( $query, " \t\n\r\0\x0B\f" ) ) < 2 || $query_length > 500 ) {
			return new WP_Error(
				'wzkb_invalid_ability_input',
				__( 'The search query must contain between two and 500 characters.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		$section_id = 0;
		if ( isset( $input['section'] ) ) {
			$section_id = $this->resolve_ability_section_id( $input['section'] );
			if ( is_wp_error( $section_id ) ) {
				return $section_id;
			}
		}

		$limit = 10;
		if ( isset( $input['limit'] ) ) {
			if ( ! rest_is_integer( $input['limit'] ) ) {
				return new WP_Error(
					'wzkb_invalid_ability_input',
					__( 'The result limit must be an integer.', 'knowledgebase' ),
					array( 'status' => 400 )
				);
			}

			$limit = (int) $input['limit'];
		}
		if ( $limit < 1 || $limit > 50 ) {
			return new WP_Error(
				'wzkb_invalid_ability_input',
				__( 'The result limit must be between one and 50.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		return array(
			'query'      => $query,
			'section_id' => $section_id,
			'limit'      => $limit,
		);
	}

	/**
	 * Format one search result for the search-articles ability.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $result Search result from get_search_results().
	 * @return array|null Article data, or null when the result is malformed or not readable.
	 */
	private function format_ability_article( $result ): ?array {
		if ( ! is_array( $result ) || empty( $result['id'] ) ) {
			return null;
		}

		$post_id = absint( $result['id'] );
		if ( ! get_post( $post_id ) || ! current_user_can( 'read_post', $post_id ) ) {
			return null;
		}

		$sections = array();
		foreach ( (array) ( $result['sections'] ?? array() ) as $section ) {
			if ( ! is_array( $section ) || empty( $section['id'] ) ) {
				continue;
			}

			$sections[] = array(
				'id'   => absint( $section['id'] ),
				'name' => $this->to_plain_text( (string) ( $section['name'] ?? '' ) ),
				'slug' => sanitize_title( (string) ( $section['slug'] ?? '' ) ),
			);
		}

		return array(
			'id'      => $post_id,
			'title'   => $this->to_plain_text( (string) ( $result['title'] ?? '' ) ),
			'url'     => (string) ( $result['permalink'] ?? '' ),
			'excerpt' => $this->to_plain_text( (string) ( $result['excerpt'] ?? '' ) ),
			'section' => $sections,
		);
	}

	/**
	 * Get the hierarchical sections response for the Abilities API.
	 *
	 * @since 3.2.0
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error Section tree or an error.
	 */
	public function get_sections_for_ability( $input ) {
		if ( ! is_array( $input ) || ( isset( $input['parent'] ) && ( ! rest_is_integer( $input['parent'] ) || (float) $input['parent'] < 0 ) ) ) {
			return new WP_Error(
				'wzkb_invalid_ability_input',
				__( 'Section input must contain a non-negative parent ID.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		return $this->get_hierarchical_sections( isset( $input['parent'] ) ? absint( $input['parent'] ) : 0 );
	}

	/**
	 * Resolve a section term ID or slug provided to an ability.
	 *
	 * @since 3.2.0
	 *
	 * @param mixed $section Section input.
	 * @return int|WP_Error Section ID or an error.
	 */
	private function resolve_ability_section_id( $section ) {
		if ( is_int( $section ) && $section > 0 ) {
			$term = get_term( $section, 'wzkb_category' );
		} elseif ( is_string( $section ) && '' !== trim( $section, " \t\n\r\0\x0B\f" ) ) {
			$section = trim( $section, " \t\n\r\0\x0B\f" );
			$term    = get_term_by( 'slug', sanitize_title( $section ), 'wzkb_category' );
			if ( ! $term && ctype_digit( $section ) ) {
				$term = get_term( absint( $section ), 'wzkb_category' );
			}
		} else {
			$term = false;
		}

		if ( is_wp_error( $term ) || ! $term instanceof \WP_Term ) {
			return new WP_Error(
				'wzkb_invalid_section',
				__( 'The supplied section ID or slug does not exist.', 'knowledgebase' ),
				array( 'status' => 400 )
			);
		}

		return (int) $term->term_id;
	}

	/**
	 * Convert rendered text to plain text for machine-readable output.
	 *
	 * @since 3.2.0
	 *
	 * @param string $text Rendered text.
	 * @return string Plain text.
	 */
	private function to_plain_text( string $text ): string {
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );

		return trim( $text, " \t\n\r\0\x0B" );
	}

	/**
	 * Convert incoming product string to sanitized array of IDs.
	 *
	 * @param string $raw_products Raw products parameter.
	 * @return int[]
	 */
	private function parse_product_ids( $raw_products ) {
		if ( empty( $raw_products ) ) {
			return array();
		}

		$product_ids = array_filter(
			array_map(
				'absint',
				explode( ',', (string) $raw_products )
			),
			static function ( $value ) {
				return $value > 0;
			}
		);

		return array_values( array_unique( $product_ids ) );
	}

	/**
	 * Sanitize pagination size.
	 *
	 * @param int $value Raw value.
	 * @return int
	 */
	private function sanitize_page_size( $value ) {
		$value = absint( $value );
		if ( $value < 1 ) {
			$value = 10;
		}

		return min( 50, $value );
	}

	/**
	 * Shared argument schema for the TranslatePress language parameter.
	 *
	 * @since 3.1.5
	 *
	 * @return array Argument schema.
	 */
	private function get_lang_arg() {
		return array(
			'description'       => __( 'TranslatePress language code to render the response in.', 'knowledgebase' ),
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'validate_callback' => static function ( $value ) {
				return is_string( $value ) && strlen( $value ) <= 20;
			},
		);
	}

	/**
	 * Arguments for knowledgebase list endpoint.
	 *
	 * @return array
	 */
	private function get_post_list_args() {
		return array(
			'per_page' => array(
				'description' => __( 'Number of posts to return per page.', 'knowledgebase' ),
				'type'        => 'integer',
				'default'     => 10,
				'minimum'     => 1,
				'maximum'     => 50,
			),
			'page'     => array(
				'description' => __( 'Current page of the collection.', 'knowledgebase' ),
				'type'        => 'integer',
				'default'     => 1,
				'minimum'     => 1,
			),
			'search'   => array(
				'description' => __( 'Search term.', 'knowledgebase' ),
				'type'        => 'string',
			),
			'product'  => array(
				'description' => __( 'Filter by product term ID.', 'knowledgebase' ),
				'type'        => 'integer',
			),
			'section'  => array(
				'description' => __( 'Filter by section term ID.', 'knowledgebase' ),
				'type'        => 'integer',
			),
			'lang'     => $this->get_lang_arg(),
		);
	}

	/**
	 * Prepare KB post data.
	 *
	 * Password-protected posts return an empty excerpt and content unless the
	 * requester has entered the post password using WordPress's password form.
	 *
	 * @param \WP_Post $post             Post object.
	 * @param bool     $include_content  Include full content flag.
	 * @return array
	 */
	private function prepare_post_for_response( $post, $include_content = false ) {
		$post = get_post( $post );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return array();
		}

		$is_protected = '' !== $post->post_password;
		$is_locked    = $is_protected && post_password_required( $post );

		$data = array(
			'id'        => (int) $post->ID,
			'title'     => get_the_title( $post ),
			'slug'      => $post->post_name,
			'excerpt'   => $is_locked ? '' : wp_trim_words( wp_strip_all_tags( $post->post_content ), 55 ),
			'permalink' => get_permalink( $post ),
			'products'  => $this->format_terms( get_the_terms( $post, 'wzkb_product' ) ),
			'sections'  => $this->format_terms( get_the_terms( $post, 'wzkb_category' ) ),
			'date'      => mysql2date( DATE_RFC3339, $post->post_date_gmt, false ),
			'modified'  => mysql2date( DATE_RFC3339, $post->post_modified_gmt, false ),
			'protected' => $is_protected,
		);

		if ( $include_content ) {
			$data['content'] = $is_locked ? '' : apply_filters( 'the_content', $post->post_content );
		}

		return $data;
	}

	/**
	 * Check whether any post in a list is password protected.
	 *
	 * Responses containing such posts vary with the requester's password cookie
	 * and must not be cached.
	 *
	 * @since 3.2.1
	 *
	 * @param array $posts Post objects.
	 * @return bool
	 */
	private function has_password_protected_post( array $posts ): bool {
		foreach ( $posts as $post ) {
			if ( $post instanceof \WP_Post && '' !== $post->post_password ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Format terms list.
	 *
	 * @param array|\WP_Error $terms Terms.
	 * @return array
	 */
	private function format_terms( $terms ) {
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return array();
		}

		return array_map(
			static function ( $term ) {
				return array(
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			},
			$terms
		);
	}

	/**
	 * Retrieve cached value.
	 *
	 * @param string $cache_key Cache key.
	 * @return mixed Cached data or false.
	 */
	private function cache_get( $cache_key ) {
		return wp_cache_get( $cache_key, self::CACHE_GROUP );
	}

	/**
	 * Store cached value.
	 *
	 * @param string $cache_key Cache key.
	 * @param mixed  $value     Data.
	 * @param int    $ttl       Time to live.
	 * @return void
	 */
	private function cache_set( $cache_key, $value, $ttl = self::DEFAULT_TTL ) {
		wp_cache_set( $cache_key, $value, self::CACHE_GROUP, $ttl );
	}

	/**
	 * Build deterministic cache key.
	 *
	 * @param string $prefix  Prefix.
	 * @param array  $context Context array.
	 * @return string
	 */
	private function get_cache_key( $prefix, $context = array() ) {
		if ( ! empty( $context ) ) {
			ksort( $context );
		}

		return sprintf(
			'%s_%s_%d_%s',
			$prefix,
			self::CACHE_KEY_VERSION,
			$this->get_cache_version(),
			empty( $context ) ? 'static' : md5( wp_json_encode( $context ) )
		);
	}

	/**
	 * Cache version getter.
	 *
	 * @return int
	 */
	private function get_cache_version() {
		return Cache::get_content_version();
	}

	/**
	 * Increment cache version (global invalidation).
	 *
	 * @return void
	 */
	public function bump_cache_version() {
		Cache::bump_content_version();
	}

	/**
	 * Maybe bump cache on status change.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post object.
	 * @return void
	 */
	public function maybe_bump_on_status_change( $new_status, $old_status, $post ) {
		if ( $post instanceof \WP_Post && 'wz_knowledgebase' === $post->post_type && $new_status !== $old_status ) {
			$this->bump_cache_version();
		}
	}

	/**
	 * Maybe bump cache when KB post deleted.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function maybe_bump_on_post_delete( $post_id ) {
		$post = get_post( $post_id );
		if ( $post && 'wz_knowledgebase' === $post->post_type ) {
			$this->bump_cache_version();
		}
	}

	/**
	 * Maybe bump cache when KB terms change.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Taxonomy term ID.
	 * @param string $taxonomy Taxonomy.
	 * @return void
	 */
	public function maybe_bump_on_term_change( $term_id, $tt_id = 0, $taxonomy = '' ) {
		if ( in_array( $taxonomy, array( 'wzkb_category', 'wzkb_product' ), true ) ) {
			$this->bump_cache_version();
		}
	}

	/**
	 * Invalidate when a KB taxonomy is edited or its article count is updated.
	 *
	 * @since 3.4.0
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 * @return void
	 */
	public function maybe_bump_on_term_taxonomy_change( $tt_id, $taxonomy ) {
		$this->maybe_bump_on_term_change( 0, $tt_id, $taxonomy );
	}

	/**
	 * Maybe bump cache when section product assignment changes.
	 *
	 * @param int    $meta_id  Meta ID.
	 * @param int    $term_id  Term ID.
	 * @param string $meta_key Meta key.
	 * @return void
	 */
	public function maybe_bump_on_term_meta_update( $meta_id, $term_id, $meta_key ) {
		if ( 'product_id' !== $meta_key ) {
			return;
		}

		$term = get_term( $term_id );
		if ( $term && 'wzkb_category' === $term->taxonomy ) {
			$this->bump_cache_version();
		}
	}
}
