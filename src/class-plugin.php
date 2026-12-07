<?php
/**
 * Plugin wiring.
 *
 * @package Githuber
 */

namespace Githuber;

use Githuber\Admin\Admin;
use Githuber\Frontend\Assets;
use Githuber\Frontend\Frontend;
use Githuber\Frontend\Toc_Widget;
use Githuber\Post\Preview_Renderer;
use Githuber\Rest\Html_To_Markdown_Controller;
use Githuber\Rest\Image_Controller;
use Githuber\Rest\Post_Markdown_Controller;
use Githuber\Rest\Preview_Controller;
use Githuber\Rest\Rest_Saves;
use Githuber\Rest\Settings_Controller;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the parts of the plugin and adds their hooks. boot() runs when the
 * plugin file is loaded, init() on wp_loaded.
 */
final class Plugin {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Front-end output.
	 *
	 * @var Frontend
	 */
	private $frontend;

	/**
	 * The REST save path, once rest_api_init has run.
	 *
	 * @var Rest_Saves|null
	 */
	private $rest_saves;

	/**
	 * Set up the collaborators.
	 */
	public function __construct() {
		$this->settings = new Settings();
		$this->frontend = new Frontend( $this->settings );
	}

	/**
	 * Hooks that must exist before wp_loaded.
	 */
	public function boot() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		$this->frontend->register();
		( new Assets( $this->settings ) )->register();

		// The classic editor; a rich-editor decision turns the block editor back on.
		if ( is_admin() ) {
			add_filter( 'use_block_editor_for_post', '__return_false', 5 );
		}

		if ( $this->settings->is_yes( 'support_toc', 'githuber_modules' ) && $this->settings->is_yes( 'is_toc_widget', 'githuber_modules' ) ) {
			add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		}

		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_saves' ) );
		add_action( 'wp_loaded', array( $this, 'init' ) );
	}

	/**
	 * `rest_api_init`: the plugin's REST routes. They are always registered; a route whose feature is off
	 * answers 403 after its permission check (Round 11).
	 */
	public function register_rest_routes() {
		( new Preview_Controller( new Preview_Renderer( $this->settings ) ) )->register_routes();
		( new Post_Markdown_Controller( $this->settings ) )->register_routes();
		( new Html_To_Markdown_Controller( $this->settings ) )->register_routes();
		( new Image_Controller( $this->settings ) )->register_routes();
		( new Settings_Controller( $this->settings ) )->register_routes();
	}

	/**
	 * `rest_api_init`: with `convert_rest_saves` on, posts saved through
	 * the REST API are converted (issue #415). Not gated on REST_REQUEST:
	 * rest_api_init runs once per request, and runs before REST_REQUEST is
	 * defined when another plugin starts the REST server during init.
	 * Rest_Saves converts only the save a REST route writes content with.
	 */
	public function register_rest_saves() {
		if ( ! $this->rest_saves ) {
			$this->rest_saves = new Rest_Saves( $this->settings );
			$this->rest_saves->register();
		}
	}

	/**
	 * `wp_loaded`: the admin, then the content filters, in the order of 1.x.
	 */
	public function init() {
		if ( is_admin() ) {
			( new Admin( $this->settings ) )->register();
		}

		$this->frontend->register_content_filters();
	}

	/**
	 * `init`: load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-githuber-md', false, dirname( plugin_basename( GITHUBER_PLUGIN_PATH ) ) . '/languages' );
	}

	/**
	 * `widgets_init`: the TOC widget.
	 */
	public function register_widgets() {
		register_widget( Toc_Widget::class );
	}
}
