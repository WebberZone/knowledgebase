<?php
/**
 * Main plugin class.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base;

use WebberZone\Knowledge_Base\Admin\Admin;
use WebberZone\Knowledge_Base\Admin\Activator;
use WebberZone\Knowledge_Base\Admin\Product_Section_Selector;
use WebberZone\Knowledge_Base\REST\REST_Controller;
use WebberZone\Knowledge_Base\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	exit;
}

/**
 * Main plugin class.
 *
 * @since 2.3.0
 */
final class Main {
	/**
	 * The single instance of the class.
	 *
	 * @var Main
	 */
	private static $instance;

	/**
	 * Admin.
	 *
	 * @since 2.3.0
	 *
	 * @var Admin|null Admin instance.
	 */
	public ?Admin $admin = null;

	/**
	 * Pro features class.
	 *
	 * @since 3.0.0
	 *
	 * @var Pro\Pro|null Pro instance.
	 */
	public ?Pro\Pro $pro = null;

	/**
	 * Whether Pro code can be used.
	 *
	 * @since 4.2.0
	 *
	 * @var bool Whether Pro is enabled.
	 */
	public bool $is_pro_enabled = false;

	/**
	 * Shortcodes.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Shortcodes Shortcodes handler.
	 */
	public Frontend\Shortcodes $shortcodes;

	/**
	 * Styles.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Styles_Handler Styles handler.
	 */
	public Frontend\Styles_Handler $styles;

	/**
	 * Language Handler.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Language_Handler Language handler.
	 */
	public Frontend\Language_Handler $language;

	/**
	 * Display.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Display Display handler.
	 */
	public Frontend\Display $display;

	/**
	 * Template Handler.
	 *
	 * @since 3.0.0
	 *
	 * @var Frontend\Template_Handler Template handler.
	 */
	public Frontend\Template_Handler $template_handler;

	/**
	 * CPT.
	 *
	 * @since 2.3.0
	 *
	 * @var CPT CPT handler.
	 */
	public CPT $cpt;

	/**
	 * Feed.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Feed Feed handler.
	 */
	public Frontend\Feed $feed;

	/**
	 * Search.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Search Search handler.
	 */
	public Frontend\Search $search;

	/**
	 * Blocks.
	 *
	 * @since 2.3.0
	 *
	 * @var Blocks\Blocks|null Blocks handler.
	 */
	public ?Blocks\Blocks $blocks = null;

	/**
	 * REST controller.
	 *
	 * @since 3.0.0
	 *
	 * @var REST\REST_Controller
	 */
	public REST_Controller $rest_controller;

	/**
	 * Abilities API integration.
	 *
	 * @since 3.2.0
	 *
	 * @var Abilities|null
	 */
	public ?Abilities $abilities = null;

	/**
	 * Related articles.
	 *
	 * @since 2.3.0
	 *
	 * @var Frontend\Related Related articles handler.
	 */
	public Frontend\Related $related_articles;

	/**
	 * Table of contents.
	 *
	 * @since 3.0.0
	 *
	 * @var Frontend\TOC TOC handler.
	 */
	public Frontend\TOC $toc;

	/**
	 * Live search.
	 *
	 * @since 3.1.0
	 *
	 * @var Frontend\Live_Search Live search handler.
	 */
	public Frontend\Live_Search $live_search;

	/**
	 * Block patterns.
	 *
	 * @since 3.0.0
	 *
	 * @var Frontend\Patterns|null Patterns handler.
	 */
	public ?Frontend\Patterns $patterns = null;

	/**
	 * Gets the instance of the class.
	 *
	 * @since 2.3.0
	 *
	 * @return Main
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}

		return self::$instance;
	}

	/**
	 * A dummy constructor.
	 *
	 * @since 2.3.0
	 */
	private function __construct() {
		// Do nothing.
	}

	/**
	 * Initializes the plugin.
	 *
	 * @since 2.3.0
	 */
	private function init() {
		new Activator();

		$this->cpt              = new CPT();
		$this->language         = new Frontend\Language_Handler();
		$this->template_handler = new Frontend\Template_Handler();
		$this->styles           = new Frontend\Styles_Handler();
		$this->display          = new Frontend\Display();
		$this->related_articles = new Frontend\Related();
		$this->toc              = new Frontend\TOC();
		$this->search           = new Frontend\Search();
		$this->live_search      = new Frontend\Live_Search();
		$this->shortcodes       = new Frontend\Shortcodes();
		$this->feed             = new Frontend\Feed();
		if ( Feature_Manager::is_enabled( 'blocks' ) ) {
			$this->blocks = new Blocks\Blocks();
		}

		if ( Feature_Manager::is_enabled( 'patterns' ) ) {
			$this->patterns = new Frontend\Patterns();
		}

		$this->hooks();

		// The controller also handles cache invalidation and data for abilities.
		$this->rest_controller = new REST_Controller();
		if ( Feature_Manager::is_enabled( 'abilities' ) ) {
			$this->abilities = new Abilities( $this->rest_controller );
		}

		if ( 0 !== (int) wzkb_get_option( 'multi_product', 0 ) ) {
			new Product_Section_Selector();
		}

		// Initialize admin on init action to ensure translations are loaded.
		add_action( 'init', array( $this, 'init_admin' ) );
	}

	/**
	 * Initialize admin components.
	 *
	 * @since 4.1.0
	 */
	public function init_admin(): void {
		if ( is_admin() ) {
			$this->admin = new Admin();
		}
	}

	/**
	 * Run the hooks.
	 *
	 * @since 2.3.0
	 */
	public function hooks() {
		Hook_Registry::add_action( 'init', array( $this, 'initiate_plugin' ) );
		Hook_Registry::add_filter( 'query_vars', array( Frontend\Article_Context::class, 'query_vars' ) );
		if ( Feature_Manager::is_enabled( 'widgets' ) ) {
			/** Register the optional Knowledge Base widgets on WordPress's widgets_init action. */
			Hook_Registry::add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		}
	}

	/**
	 * Initialise the plugin translations and media.
	 *
	 * @since 2.3.0
	 */
	public function initiate_plugin() {
		Frontend\Media_Handler::add_image_sizes();
	}

	/**
	 * Initialise the Knowledge Base widgets.
	 *
	 * @since 2.3.0
	 */
	public function register_widgets() {
		register_widget( '\WebberZone\Knowledge_Base\Widgets\Articles_Widget' );
		register_widget( Widgets\Recent_Articles_Widget::class );
		register_widget( Widgets\Popular_Articles_Widget::class );
		register_widget( '\WebberZone\Knowledge_Base\Widgets\Sections_Widget' );
		register_widget( '\WebberZone\Knowledge_Base\Widgets\Breadcrumb_Widget' );
		register_widget( '\WebberZone\Knowledge_Base\Widgets\Products_Widget' );
	}
}
