<?php
/**
 * The CodeMirror 6 editor on the edit screen.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Frontend\Assets;
use Githuber\Post\Post_Meta;
use Githuber\Rest\Preview_Controller;
use Githuber\Settings;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the Markdown editor (CodeMirror 6) on post.php and post-new.php
 * (docs/architecture.md 7.1): core's textarea without TinyMCE and
 * Quicktags, the editor script with its translations, styles and
 * configuration.
 */
final class Editor_Screen {

	/**
	 * Script handle of the editor.
	 *
	 * @var string
	 */
	const HANDLE = 'githuber-md-editor';

	/**
	 * Option group of the editor settings.
	 *
	 * @var string
	 */
	const GROUP = 'githuber_markdown';

	/**
	 * Values of `editor_editor_theme` that map to the dark theme
	 * (docs/architecture.md 8.3).
	 *
	 * @var string[]
	 */
	const DARK_THEMES = array(
		'3024-night',
		'abcdef',
		'ambiance',
		'base16-dark',
		'bespin',
		'blackboard',
		'cobalt',
		'colorforth',
		'dracula',
		'duotone-dark',
		'erlang-dark',
		'gruvbox-dark',
		'hopscotch',
		'icecoder',
		'isotope',
		'lesser-dark',
		'liquibyte',
		'lucario',
		'material',
		'mbo',
		'midnight',
		'monokai',
		'night',
		'oceanic-next',
		'panda-syntax',
		'paraiso-dark',
		'pastel-on-dark',
		'railscasts',
		'rubyblue',
		'seti',
		'shadowfox',
		'the-matrix',
		'tomorrow-night-bright',
		'tomorrow-night-eighties',
		'twilight',
		'vibrant-ink',
		'xq-dark',
		'zenburn',
		'dark',
	);

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Build entries and the front-end feature configuration.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * False when richeditor_by_default chose the rich editor for this
	 * request (Editor_Switch decision `markdown_this_post`).
	 *
	 * @var bool
	 */
	private $markdown_this_post;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings           Plugin settings.
	 * @param Assets   $assets             Build entries and features.
	 * @param bool     $markdown_this_post See the property.
	 */
	public function __construct( Settings $settings, Assets $assets, $markdown_this_post ) {
		$this->settings           = $settings;
		$this->assets             = $assets;
		$this->markdown_this_post = (bool) $markdown_this_post;
	}

	/**
	 * Add the hooks.
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'wp_script_attributes', array( $this, 'script_attributes' ) );
		add_filter( 'wp_editor_settings', array( $this, 'editor_settings' ), 10, 2 );
		add_filter( 'wp_editor_expand', array( $this, 'editor_expand' ), 10, 2 );
	}

	/**
	 * `admin_enqueue_scripts`: the editor on the edit screen of a Markdown
	 * post; only the per-post switch when the post uses the rich editor.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) || ! $this->supported_screen() ) {
			return;
		}

		$file   = $this->assets->entry_file( 'editor' );
		$active = $this->editor_active();

		if ( '' === $file || ( ! $active && ! $this->switch_on() ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			GITHUBER_PLUGIN_URL . 'build/' . $file,
			array( 'wp-i18n', 'wp-api-fetch', 'wp-a11y', 'media-editor' ),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The file name carries a content hash.
			true
		);
		wp_set_script_translations( self::HANDLE, 'wp-githuber-md', GITHUBER_PLUGIN_DIR . 'languages' );

		foreach ( $this->assets->entry_css( 'editor' ) as $index => $css ) {
			wp_enqueue_style( self::HANDLE . '-' . $index, GITHUBER_PLUGIN_URL . 'build/' . $css, array( 'dashicons' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Hashed file name.
		}

		wp_add_inline_script( self::HANDLE, $this->config_script( $active ), 'before' );
	}

	/**
	 * The inline script that hands the configuration to the editor. The
	 * JSON flags escape `<`, `>`, `&` and quotes, so no value can end the
	 * script element.
	 *
	 * @param bool $active Whether the Markdown editor runs.
	 * @return string
	 */
	public function config_script( $active ) {
		$json = wp_json_encode( $this->config( $active ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES );

		return 'window.githuberMdEditorConfig = ' . $json . ';';
	}

	/**
	 * The editor configuration (docs/architecture.md 7.1). The tool flags
	 * follow the REST API's own checks, capability included; nothing secret
	 * is in it.
	 *
	 * @param bool $active Whether the Markdown editor runs.
	 * @return array
	 */
	public function config( $active ) {
		$front_end = $this->assets->config();

		return array(
			'postId'         => $this->post_id(),
			'restNamespace'  => Preview_Controller::route_namespace(),
			'editorActive'   => (bool) $active,
			'editor'         => array(
				'livePreview'    => $this->settings->is_yes( 'editor_live_preview', self::GROUP ),
				'syncScrolling'  => $this->settings->is_yes( 'editor_sync_scrolling', self::GROUP ),
				'lineNumbers'    => $this->settings->is_yes( 'editor_line_number', self::GROUP ),
				'spellCheck'     => $this->settings->is_yes( 'editor_spell_check', self::GROUP ),
				'matchHighlight' => $this->settings->is_yes( 'editor_match_highlighter', self::GROUP ),
				'theme'          => self::theme( $this->settings->get( 'editor_editor_theme', self::GROUP ) ),
			),
			'imageUpload'    => $this->settings->is_yes( 'support_image_paste', 'githuber_modules' ) && current_user_can( 'upload_files' ),
			'htmlToMarkdown' => $this->settings->is_yes( 'html_to_markdown', self::GROUP ) && current_user_can( 'publish_posts' ),
			'markdownSwitch' => $this->switch_on(),
			// The "Convert to Markdown" notice is offered without it (5.5).
			'hasMarkdown'    => (bool) Post_Meta::has_markdown( $this->post_id() ),
			'features'       => $front_end['features'],
			'text'           => $front_end['text'],
		);
	}

	/**
	 * `editor_editor_theme` as `light` or `dark` (docs/architecture.md 8.3).
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	public static function theme( $value ) {
		return in_array( $value, self::DARK_THEMES, true ) ? 'dark' : 'light';
	}

	/**
	 * `wp_script_attributes`: the editor is an ES module.
	 *
	 * @param array $attributes Script tag attributes.
	 * @return array
	 */
	public function script_attributes( $attributes ) {
		if ( isset( $attributes['id'] ) && self::HANDLE . '-js' === $attributes['id'] ) {
			$attributes['type'] = 'module';
		}

		return $attributes;
	}

	/**
	 * `wp_editor_settings`: the post content box is a plain textarea while
	 * the Markdown editor runs.
	 *
	 * @param array  $settings  Editor settings.
	 * @param string $editor_id Editor ID.
	 * @return array
	 */
	public function editor_settings( $settings, $editor_id ) {
		if ( 'content' === $editor_id && $this->editor_active() ) {
			$settings['tinymce']   = false;
			$settings['quicktags'] = false;
		}

		return $settings;
	}

	/**
	 * `wp_editor_expand`: core's auto-resize fights with the hidden textarea.
	 *
	 * @param bool   $expand    Whether to expand.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public function editor_expand( $expand, $post_type = '' ) {
		unset( $post_type );

		return $this->editor_active() ? false : $expand;
	}

	/**
	 * Whether the Markdown editor runs for this post: the post type is
	 * edited in Markdown, the post did not switch it off, and the request's
	 * editor decision chose Markdown.
	 *
	 * @return bool
	 */
	public function editor_active() {
		return $this->markdown_this_post
			&& $this->supported_screen()
			&& 'no' !== get_metadata( 'post', $this->post_id(), Post_Meta::ENABLED, true );
	}

	/**
	 * Whether the per-post switch is on.
	 *
	 * @return bool
	 */
	private function switch_on() {
		return $this->settings->is_not_no( 'markdown_editor_switcher', self::GROUP );
	}

	/**
	 * Whether the current screen's post type is edited in Markdown.
	 *
	 * @return bool
	 */
	private function supported_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && $screen->post_type && post_type_supports( $screen->post_type, Post_Meta::POST_TYPE_SUPPORT );
	}

	/**
	 * ID of the post being edited.
	 *
	 * @return int
	 */
	private function post_id() {
		$post = get_post();

		return $post instanceof WP_Post ? (int) $post->ID : 0;
	}
}
