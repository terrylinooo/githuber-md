<?php
/**
 * Admin wiring.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Frontend\Assets;
use Githuber\Post\Markdown_Hooks;
use Githuber\Post\Post_Meta;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Everything the plugin does in an admin request: the editor decision, the
 * Markdown hooks, the editor screen, meta boxes, the media field, the two
 * autosave rules and the settings page.
 *
 * Hooks are added in the order of 1.x, so callbacks that share a hook and a
 * priority still run in the same order.
 */
final class Admin {

	/**
	 * Roles that may use the HTML to Markdown tool and remote image fetch.
	 *
	 * @var string[]
	 */
	const TOOL_ROLES = array( 'editor', 'administrator', 'author' );

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * The editor decision for this request.
	 *
	 * @var array
	 */
	private $decision;

	/**
	 * Meta boxes.
	 *
	 * @var Meta_Boxes
	 */
	private $meta_boxes;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register the admin hooks. Called on wp_loaded in admin requests.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'turn_off_rich_editing' ) );

		if ( $this->settings->is_yes( 'disable_revision', 'githuber_markdown' ) ) {
			add_action( 'admin_init', array( $this, 'remove_revisions' ), 999 );
		}

		// Autosave rule 1 (docs/architecture.md 5.4).
		if ( $this->settings->is_yes( 'disable_autosave', 'githuber_markdown' ) ) {
			add_action( 'wp_print_scripts', array( $this, 'deregister_autosave' ), 10 );
		}

		( new Settings_Page( $this->settings, new Assets( $this->settings ) ) )->register();

		// The media modal's "Code type" field (7.7).
		( new Media_Insert_Field() )->register();

		$this->register_markdown();
	}

	/**
	 * `admin_init`: Markdown editing needs the plain textarea, so rich
	 * editing is turned off for the user (written to their options, as 1.x
	 * does) and for this request. A rich-editor decision turns it back on.
	 */
	public function turn_off_rich_editing() {
		if ( user_can_richedit() ) {
			update_user_option( get_current_user_id(), 'rich_editing', 'false', true );
		}
		add_filter( 'user_can_richedit', '__return_false', 50 );
	}

	/**
	 * `admin_init`, rich-editor decision: allow the rich editor again.
	 */
	public function turn_on_rich_editing() {
		if ( ! user_can_richedit() ) {
			update_user_option( get_current_user_id(), 'rich_editing', 'true', true );
		}
		add_filter( 'user_can_richedit', '__return_true', 50 );
	}

	/**
	 * `admin_init`, priority 999, with disable_revision = yes: no post type
	 * keeps revisions.
	 */
	public function remove_revisions() {
		foreach ( get_post_types() as $post_type ) {
			remove_post_type_support( $post_type, 'revisions' );
		}
	}

	/**
	 * Autosave rule 1: `wp_print_scripts` with disable_autosave = yes, in
	 * every admin request.
	 */
	public function deregister_autosave() {
		wp_deregister_script( 'autosave' );
	}

	/**
	 * Autosave rule 2: `admin_enqueue_scripts`, priority 100, on every admin
	 * screen, when html_to_markdown = yes, the request reached the Markdown
	 * branch and the user may use the HTML to Markdown tool. Kept exactly
	 * (decision C6).
	 */
	public function dequeue_autosave() {
		wp_dequeue_script( 'autosave' );
	}

	/**
	 * `option_jetpack_active_modules`: Jetpack's own Markdown module stays
	 * off while this plugin runs.
	 *
	 * @param array $modules Active Jetpack modules.
	 * @return array
	 */
	public function disable_jetpack_markdown( $modules ) {
		$found = array_search( 'markdown', $modules, true );
		if ( false !== $found ) {
			unset( $modules[ $found ] );
		}
		return $modules;
	}

	/**
	 * `admin_init`: the Markdown editor screen and the per-post switch's
	 * meta box.
	 */
	public function register_editor_screen() {
		( new Editor_Screen( $this->settings, new Assets( $this->settings ), $this->decision['markdown_this_post'] ) )->register();

		if ( $this->settings->is_not_no( 'markdown_editor_switcher', 'githuber_markdown' ) ) {
			$post_type = ( new Editor_Switch( $this->settings ) )->request_post_type();

			if ( '' !== $post_type && post_type_supports( $post_type, Post_Meta::POST_TYPE_SUPPORT ) ) {
				add_action( 'add_meta_boxes', array( $this->meta_boxes, 'add_markdown_switch' ) );
			}
		}
	}

	/**
	 * `admin_init`, html_to_markdown = yes: two independent parts.
	 *
	 * The meta box is shown to users who may use the REST route (5.7,
	 * `publish_posts`) and, as in 1.x, to users with a tool role
	 * (test-meta-boxes.php). Autosave rule 2 keeps its 1.x condition
	 * exactly: the user has a tool role (decision C6, pinned by
	 * test-autosave-switch.php).
	 */
	public function register_html_to_markdown() {
		$tool_role = $this->user_has_tool_role();

		if ( $tool_role || current_user_can( 'publish_posts' ) ) {
			add_action( 'add_meta_boxes', array( $this->meta_boxes, 'add_html_to_markdown' ) );
		}

		if ( $tool_role ) {
			add_action( 'admin_enqueue_scripts', array( $this, 'dequeue_autosave' ), 100 );
		}
	}

	/**
	 * `admin_init`, fetch_remote_image = yes: the remote image box, for
	 * users with a tool role.
	 */
	public function register_remote_image() {
		if ( $this->user_has_tool_role() ) {
			add_action( 'add_meta_boxes', array( $this->meta_boxes, 'add_remote_image' ) );
		}
	}

	/**
	 * Markdown support for post types, the editor decision and what follows
	 * from it.
	 */
	private function register_markdown() {
		add_filter( 'option_jetpack_active_modules', array( $this, 'disable_jetpack_markdown' ) );

		foreach ( $this->supported_post_types() as $post_type ) {
			add_post_type_support( $post_type, Post_Meta::POST_TYPE_SUPPORT );
		}

		$switch           = new Editor_Switch( $this->settings );
		$this->decision   = $switch->decide();
		$this->meta_boxes = new Meta_Boxes( $this->settings, $this->decision['markdown_this_post'] );

		// Fast path of the save decision (5.6): when the request names a post
		// that is not edited as Markdown, the save hooks are not loaded;
		// content_save_pre has no post to ask. Only A1 may run.
		$saved_post_id = $switch->saved_post_id();
		$markdown      = new Markdown_Hooks( $this->settings );
		$skip_hooks    = $saved_post_id && ! Post_Meta::is_markdown_active( $saved_post_id, (string) get_post_type( $saved_post_id ) );

		if ( $skip_hooks ) {
			$markdown->register_rich_save( $saved_post_id );
		}

		add_action( 'admin_init', array( $this, 'register_editor_screen' ) );

		if ( $this->decision['rich_editor'] ) {
			add_action( 'admin_init', array( $this, 'turn_on_rich_editing' ) );
		}

		if ( $this->decision['block_editor'] ) {
			add_filter( 'use_block_editor_for_post', '__return_true', 5 );
		}

		if ( ! $this->decision['reached_markdown_branch'] ) {
			return;
		}

		// Tell Yoast SEO the content is Markdown.
		if ( $this->settings->is_yes( 'support_wpseo_analysis', 'githuber_preferences' ) ) {
			add_filter( 'wpseo_is_markdown_enabled', '__return_true' );
		}

		if ( ! $skip_hooks ) {
			$markdown->register();
			$markdown->maybe_unregister_for_bulk_edit();
		}

		if ( $this->settings->is_yes( 'html_to_markdown', 'githuber_markdown' ) ) {
			add_action( 'admin_init', array( $this, 'register_html_to_markdown' ) );
		}

		if ( $this->settings->is_yes( 'fetch_remote_image', 'githuber_markdown' ) ) {
			add_action( 'admin_init', array( $this, 'register_remote_image' ) );
		}
	}

	/**
	 * Post types edited in Markdown: the enabled list (empty means post and
	 * page) through the two filters, plus revisions.
	 *
	 * @return string[]
	 */
	private function supported_post_types() {
		$post_types = $this->settings->get( 'enable_markdown_for_post_types', 'githuber_markdown' );

		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		$post_types = array_values( (array) $post_types );

		/**
		 * Filters the post types edited in Markdown.
		 *
		 * @since 2.0.0
		 *
		 * @param string[] $post_types Post type names.
		 */
		$post_types = apply_filters( 'githuber_md_supported_post_types', $post_types );

		/**
		 * Filters the post types edited in Markdown. The misspelt name is
		 * kept for existing code; githuber_md_supported_post_types runs first.
		 *
		 * @since 1.6.0
		 *
		 * @param string[] $post_types Post type names.
		 */
		$post_types = apply_filters( 'githuber_md_suppot_post_types', $post_types );

		$post_types[] = 'revision';

		return $post_types;
	}

	/**
	 * Whether the user is an editor, administrator or author, or a super
	 * admin.
	 *
	 * @return bool
	 */
	private function user_has_tool_role() {
		return array_intersect( self::TOOL_ROLES, wp_get_current_user()->roles ) || is_super_admin();
	}
}
