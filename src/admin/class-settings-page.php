<?php
/**
 * The settings page.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Frontend\Assets;
use Githuber\Settings;
use Githuber\View;

defined( 'ABSPATH' ) || exit;

/**
 * Settings → WP Githuber MD (docs/architecture.md P4a): one form per option
 * group, posted to options.php through the WordPress Settings API, cleaned
 * by Settings::sanitize_group(). Also the "Settings" link on the plugins
 * screen and the two links in the plugin's row.
 */
final class Settings_Page {

	/**
	 * Page slug, as in 1.x.
	 *
	 * @var string
	 */
	const SLUG = 'githuber-md';

	/**
	 * Capability to open the page and save it.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Handle of the page's script and style.
	 *
	 * @var string
	 */
	const HANDLE = 'githuber-md-settings';

	/**
	 * Plugin repository.
	 *
	 * @var string
	 */
	const REPOSITORY = 'https://github.com/terrylinooo/githuber-md';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Build entries.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Hook suffix of the page, once added.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 * @param Assets   $assets   Build entries.
	 */
	public function __construct( Settings $settings, Assets $assets ) {
		$this->settings = $settings;
		$this->assets   = $assets;
	}

	/**
	 * Add the hooks.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . GITHUBER_PLUGIN_NAME, array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * `admin_init`: one setting per option group, cleaned by the schema.
	 * From here on every update_option() of a group in this request runs
	 * the sanitiser.
	 */
	public function register_settings() {
		foreach ( Settings::GROUPS as $group ) {
			register_setting(
				$group,
				$group,
				array(
					'type'              => 'array',
					'sanitize_callback' => static function ( $value ) use ( $group ) {
						return Settings::sanitize_group( $group, $value );
					},
				)
			);
		}
	}

	/**
	 * `admin_menu`: Settings → WP Githuber MD.
	 */
	public function add_page() {
		$hook_suffix = add_options_page(
			__( 'WP Githuber MD', 'wp-githuber-md' ),
			__( 'WP Githuber MD', 'wp-githuber-md' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);

		$this->hook_suffix = is_string( $hook_suffix ) ? $hook_suffix : '';
	}

	/**
	 * `admin_enqueue_scripts`: the page's script and style, on this page
	 * only.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue( $hook_suffix ) {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$file = $this->assets->entry_file( 'settings' );

		if ( '' === $file ) {
			return;
		}

		wp_enqueue_script( self::HANDLE, GITHUBER_PLUGIN_URL . 'build/' . $file, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The file name carries a content hash.

		foreach ( $this->assets->entry_css( 'settings' ) as $index => $css ) {
			wp_enqueue_style( self::HANDLE . '-' . $index, GITHUBER_PLUGIN_URL . 'build/' . $css, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Hashed file name.
		}

		add_filter( 'wp_script_attributes', array( $this, 'script_attributes' ) );
	}

	/**
	 * `wp_script_attributes`: the page script is an ES module.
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
	 * The page.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'wp-githuber-md' ), 403 );
		}

		$html = View::render(
			'settings/page',
			array(
				'page'    => $this,
				'tabs'    => $this->tabs(),
				'version' => GITHUBER_PLUGIN_VERSION,
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The templates escape everything they print.
	}

	/**
	 * Tabs: option group (or `githuber_about`) => title.
	 *
	 * @return array<string, string>
	 */
	public function tabs() {
		return array(
			'githuber_markdown'    => __( 'Markdown', 'wp-githuber-md' ),
			'githuber_modules'     => __( 'Modules', 'wp-githuber-md' ),
			'githuber_extensions'  => __( 'Extensions', 'wp-githuber-md' ),
			'githuber_preferences' => __( 'Preferences', 'wp-githuber-md' ),
			'githuber_about'       => __( 'About', 'wp-githuber-md' ),
		);
	}

	/**
	 * The current value a field shows: the stored value, else its default
	 * on this page.
	 *
	 * @param string $group Option group.
	 * @param string $key   Field.
	 * @return mixed
	 */
	public function value( $group, $key ) {
		$schema = Settings::schema();

		// Prism wins when both highlighters are on (C8), so the page shows
		// what the front end does and a save stores it.
		if ( 'githuber_modules' === $group && 'support_highlight' === $key && 'yes' === $this->settings->get( 'support_prism', $group ) ) {
			return 'no';
		}

		return $this->settings->get( $key, $group, $schema[ $group ][ $key ]['default'] );
	}

	/**
	 * Sections of a tab: a title, optionally the toggle that switches the
	 * section's module on, and the rows.
	 *
	 * @param string $group Option group.
	 * @return array[]
	 */
	public function sections( $group ) {
		$sections = $this->layout();

		return isset( $sections[ $group ] ) ? $sections[ $group ] : array();
	}

	/**
	 * Schema entry of a field, with the page's labels.
	 *
	 * @param string $group Option group.
	 * @param string $key   Field.
	 * @param array  $ui    Label, description, option labels.
	 * @return array
	 */
	private function field( $group, $key, array $ui ) {
		$schema = Settings::schema();

		return array_merge(
			$schema[ $group ][ $key ],
			array(
				'group' => $group,
				'key'   => $key,
				'label' => '',
				'desc'  => '',
			),
			$ui
		);
	}

	/**
	 * The page layout: for each group, its sections and fields.
	 *
	 * @return array<string, array[]>
	 */
	private function layout() {
		$markdown   = 'githuber_markdown';
		$modules    = 'githuber_modules';
		$extensions = 'githuber_extensions';
		$prefs      = 'githuber_preferences';
		$cdn_note   = __( 'Every library is bundled with the plugin; nothing is loaded from another site.', 'wp-githuber-md' );

		$post_types = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( 'attachment' !== $post_type->name ) {
				$post_types[ $post_type->name ] = $post_type->label;
			}
		}

		$module = function ( $key, $title, $desc, array $fields = array(), $example = '' ) use ( $modules ) {
			return array(
				'title'   => $title,
				'toggle'  => $this->field( $modules, $key, array( 'desc' => $desc ) ),
				'fields'  => $fields,
				'example' => $example,
			);
		};

		return array(
			$markdown   => array(
				array(
					'title'  => __( 'Writing', 'wp-githuber-md' ),
					'fields' => array(
						$this->field(
							$markdown,
							'enable_markdown_for_post_types',
							array(
								'label'         => __( 'Enable', 'wp-githuber-md' ),
								'desc'          => __( 'Which post types you would like to enable Markdown editor for.', 'wp-githuber-md' ),
								'option_labels' => $post_types,
							)
						),
						$this->field(
							$markdown,
							'disable_revision',
							array(
								'label' => __( 'Disable Revision', 'wp-githuber-md' ),
								'desc'  => __( 'If you think the revision function is annoying when you\'re writing, you can disable it.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'disable_autosave',
							array(
								'label' => __( 'Disable Auto-save', 'wp-githuber-md' ),
								'desc'  => __( 'If you think the auto-save function is annoying when you\'re writing, you can disable it.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_spell_check',
							array(
								'label' => __( 'Spell Check', 'wp-githuber-md' ),
								'desc'  => __( 'Enable spell check on the input. (This feature does not apply to code blocks.)', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_match_highlighter',
							array(
								'label' => __( 'Match Highlighter', 'wp-githuber-md' ),
								'desc'  => __( 'Everywhere else in your text where <strong>current word</strong> appears will automatically illuminate.', 'wp-githuber-md' ),
							)
						),
					),
				),
				array(
					'title'  => __( 'Meta Boxes', 'wp-githuber-md' ),
					'fields' => array(
						$this->field(
							$markdown,
							'html_to_markdown',
							array(
								'label' => __( 'HTML-to-Markdown', 'wp-githuber-md' ),
								'desc'  => __( 'Display a <strong>HTML to Markdown</strong> helper widget beside the Markdown editor to assist in converting an <strong>old post</strong> into Markdown. Turning on this option also turns <strong>auto-save</strong> off on the Markdown editor.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'markdown_editor_switcher',
							array(
								'label' => __( 'Markdown Editor Switcher', 'wp-githuber-md' ),
								'desc'  => __( 'Display a switch to turn the Markdown editor on or off for a single post.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'fetch_remote_image',
							array(
								'label' => __( 'Fetch Remote Image', 'wp-githuber-md' ),
								'desc'  => __( 'A remote image means that it is not a URL from your site. This option allows you to fetch remote images and save them into local folder.', 'wp-githuber-md' ),
							)
						),
					),
				),
				array(
					'title'  => __( 'Markdown Editor', 'wp-githuber-md' ),
					'fields' => array(
						$this->field(
							$markdown,
							'editor_live_preview',
							array(
								'label' => __( 'Live Preview', 'wp-githuber-md' ),
								'desc'  => __( 'Split editor into two panes to display a live preview when editing post.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_sync_scrolling',
							array(
								'label' => __( 'Sync Scrolling', 'wp-githuber-md' ),
								'desc'  => __( 'Synchronize scrolling of two editor panes by content.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_line_number',
							array(
								'label' => __( 'Line Number', 'wp-githuber-md' ),
								'desc'  => __( 'Display line number in the Markdown Editor.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_editor_theme',
							array(
								'label' => __( 'Editing Area', 'wp-githuber-md' ),
								'desc'  => __( 'Choose a preferred style for the Editor\'s editing area.', 'wp-githuber-md' ),
							)
						),
					),
				),
			),
			$modules    => array(
				$module(
					'support_prism',
					__( 'Syntax Highlight: Prism.js', 'wp-githuber-md' ),
					__( 'Highlight the syntax in your code snippets by Prism.js.', 'wp-githuber-md' ) . ' ' . __( 'This option is not available if you choose another highlighter modules.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'prism_theme',
							array(
								'label' => __( 'Theme', 'wp-githuber-md' ),
								'desc'  => __( 'Choose a preferred theme for the syntax highlighter.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'prism_line_number',
							array(
								'label' => __( 'Line Number', 'wp-githuber-md' ),
								'desc'  => __( 'Show line number in code area?', 'wp-githuber-md' ),
							)
						),
					),
					"```php\necho 'Hello! World.';\n```"
				),
				$module(
					'support_highlight',
					__( 'Syntax Highlight: highlight.js', 'wp-githuber-md' ),
					__( 'Highlight the syntax in your code snippets by Highlight.js.', 'wp-githuber-md' ) . ' ' . __( 'This option is not available if you choose another highlighter modules.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'highlight_theme',
							array(
								'label' => __( 'Theme', 'wp-githuber-md' ),
								'desc'  => __( 'Choose a preferred theme for the syntax highlighter.', 'wp-githuber-md' ),
							)
						),
					),
					"```php\necho 'Hello! World.';\n```"
				),
				$module(
					'support_clipboard',
					__( 'Copy to Clipboard', 'wp-githuber-md' ),
					__( 'Display a `Copy` button on the highlighting code block. Copy the text into clipboard by clicking the button.', 'wp-githuber-md' )
				),
				$module(
					'support_image_paste',
					__( 'Image Paste', 'wp-githuber-md' ),
					__( 'Paste or drop an image into the Markdown editor to upload it.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'image_paste_src',
							array(
								'label'         => __( 'Storage Space', 'wp-githuber-md' ),
								'desc'          => __( 'Images are stored in WordPress\'s <strong>uploads</strong> folder by default. However, you can use Imgur instead of the default place.', 'wp-githuber-md' ),
								'option_labels' => array(
									'default'   => __( 'default', 'wp-githuber-md' ),
									'imgur'     => __( 'imgur.com', 'wp-githuber-md' ),
									'smms'      => __( 'sm.ms', 'wp-githuber-md' ),
									'chevereto' => __( 'chevereto', 'wp-githuber-md' ),
								),
							)
						),
						$this->field(
							$modules,
							'imgur_client_id',
							array(
								'label' => __( 'Imgur Client ID', 'wp-githuber-md' ),
								'desc'  => __( 'Required when the chosen storage space is <u>imgur.com</u>.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'smms_api_key',
							array(
								'label' => __( 'sm.ms API Key', 'wp-githuber-md' ),
								'desc'  => __( 'Required when the chosen storage space is <u>sm.ms</u>.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'chevereto_api_url',
							array(
								'label' => __( 'Chevereto API URL', 'wp-githuber-md' ),
								'desc'  => __( 'Example: https://your-server-domain/api/1/upload', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'chevereto_api_key',
							array(
								'label' => __( 'Chevereto API Key', 'wp-githuber-md' ),
								'desc'  => __( 'Visit https://your-server-domain/dashboard/settings/api', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'is_image_paste_media_library',
							array(
								'label' => __( 'Upload to Media Library?', 'wp-githuber-md' ),
								'desc'  => __( 'Store the image as an attachment of the post; otherwise only the file is saved in the uploads folder.', 'wp-githuber-md' ),
							)
						),
					)
				),
				$module(
					'support_toc',
					__( 'Table of Contents', 'wp-githuber-md' ),
					__( 'Support Table of Contents.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'is_toc_widget',
							array(
								'label' => __( 'Widget', 'wp-githuber-md' ),
								'desc'  => __( 'Display a TOC in the widget area for single post.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'display_toc_in_post',
							array(
								'label' => __( 'Inside a Post', 'wp-githuber-md' ),
								'desc'  => __( 'Insert a TOC inside a post header location.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'post_toc_float',
							array(
								'label'         => __( 'Float', 'wp-githuber-md' ),
								'desc'          => __( 'Would you like to float the TOC in the post to left or right?', 'wp-githuber-md' ),
								'option_labels' => array(
									'default' => __( 'default', 'wp-githuber-md' ),
									'right'   => __( 'right', 'wp-githuber-md' ),
									'left'    => __( 'left', 'wp-githuber-md' ),
								),
							)
						),
						$this->field(
							$modules,
							'post_toc_border',
							array(
								'label' => __( 'Border', 'wp-githuber-md' ),
								'desc'  => __( 'Would you like to show the border of the TOC in the post?', 'wp-githuber-md' ),
							)
						),
					)
				),
				$module( 'support_katex', __( 'KaTeX', 'wp-githuber-md' ), __( 'Support KaTeX math typesetting.', 'wp-githuber-md' ), array(), "```katex\nf(x) = \\int_{-\\infty}^\\infty\\hat f(\\xi)\\,e^{2 \\pi i \\xi x}\\,d\\xi\n```" ),
				$module( 'support_mermaid', __( 'Mermaid', 'wp-githuber-md' ), __( 'Support Mermaid.js, a Markdownish syntax for generating charts.', 'wp-githuber-md' ), array(), "```mermaid\ngraph LR; A-->B;\n```" ),
				$module( 'support_flowchart', __( 'Flow Chart', 'wp-githuber-md' ), __( 'Support flowchart.js to draw simple SVG flow chart diagrams.', 'wp-githuber-md' ), array(), "```flow\nst=>start: Start\ne=>end\nst->e\n```" ),
				$module( 'support_sequence_diagram', __( 'Sequence Diagrams', 'wp-githuber-md' ), __( 'Support js-sequence-diagrams to turn text into vector UML sequence diagrams.', 'wp-githuber-md' ), array(), "```seq\nA->B: Message\n```" ),
				$module( 'support_mathjax', __( 'MathJax', 'wp-githuber-md' ), __( 'MathJax displays mathematical notation in web browsers, using LaTeX markup.', 'wp-githuber-md' ), array(), "```mathjax\nx^2 + y^2 = z^2\n```" ),
				$module(
					'support_emojify',
					__( 'Emoji', 'wp-githuber-md' ),
					__( 'Turn emoji shortcodes such as :smile: into emoji in posts.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'emojify_emoji_size',
							array(
								'label'         => __( 'Size', 'wp-githuber-md' ),
								'desc'          => __( 'What size would you want the emojis to be in your posts.', 'wp-githuber-md' ),
								'option_labels' => array(
									'1em'     => '1.00 (em)',
									'1.125em' => '1.125 (em)',
									'1.25em'  => '1.250 (em)',
									'1.375em' => '1.375 (em)',
									'1.5em'   => '1.500 (em) - ' . __( 'default', 'wp-githuber-md' ),
									'1.625em' => '1.625 (em)',
									'1.75em'  => '1.750 (em)',
								),
							)
						),
					)
				),
				array(
					'title'  => '',
					'note'   => $cdn_note,
					'fields' => array(),
				),
			),
			$extensions => array(
				array(
					'title'  => __( 'Markdown', 'wp-githuber-md' ),
					'fields' => array(
						$this->field(
							$extensions,
							'support_mardown_extra',
							array(
								'label' => __( 'Markdown Extra', 'wp-githuber-md' ),
								'desc'  => __( 'Support Markdown Extra.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$extensions,
							'support_task_list',
							array(
								'label' => __( 'GFM Task List', 'wp-githuber-md' ),
								'desc'  => __( 'Support Github Flavored Markdown task lists.', 'wp-githuber-md' ),
							)
						),
					),
				),
				array(
					'title'  => __( 'Githuber MD Extensions', 'wp-githuber-md' ),
					'fields' => array(
						$this->field(
							$extensions,
							'support_html_figure',
							array(
								'label' => __( 'HTML5 Figure', 'wp-githuber-md' ),
								'desc'  => __( '%[Alt text](https://example.com/a.jpg "Caption") becomes a figure with a caption.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$extensions,
							'support_inline_code_keyboard_style',
							array(
								'label' => __( 'Inline Code Block with Keyboard Style', 'wp-githuber-md' ),
								'desc'  => __( '`{ctrl}`+`{c}` is shown as keyboard keys.', 'wp-githuber-md' ),
							)
						),
					),
				),
			),
			$prefs      => array(
				array(
					'title'  => '',
					'fields' => array(
						$this->field(
							$prefs,
							'post_link_target_attribute',
							array(
								'label'         => __( 'Link Opening Method', 'wp-githuber-md' ),
								'desc'          => __( 'For links in posts, please specify where to open the linked document.', 'wp-githuber-md' ),
								'option_labels' => array(
									'_self'  => __( 'Same window. (default)', 'wp-githuber-md' ),
									'_blank' => __( 'New window.', 'wp-githuber-md' ),
								),
							)
						),
						$this->field(
							$prefs,
							'allow_shortcode',
							array(
								'label' => __( 'Shortcode', 'wp-githuber-md' ),
								'desc'  => __( 'Allow using shortcode in Markdown text.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'smart_quotes',
							array(
								'label' => __( 'Smart Quotes', 'wp-githuber-md' ),
								'desc'  => __( 'Turn straight quotes into curly quotes (wptexturize).', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'restore_ampersands',
							array(
								'label' => __( 'Ampersands in URL', 'wp-githuber-md' ),
								'desc'  => __( 'Replace `&amp;amp;` to `&` in URLs.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'support_wpseo_analysis',
							array(
								'label' => __( 'Yoast SEO Analysis', 'wp-githuber-md' ),
								'desc'  => __( 'Support Yoast SEO readability analysis.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'clear_all_settings',
							array(
								'label' => __( 'Clear all Settings', 'wp-githuber-md' ),
								'desc'  => __( 'Clear all settings when uninstalling WP GitHuber MD.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'decode_code_blocks',
							array(
								'label' => __( 'Decode Code Blocks', 'wp-githuber-md' ),
								'desc'  => __( 'Try enabling this if code blocks show HTML entities such as &amp;lt; after saving (issues #30, #89).', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'richeditor_by_default',
							array(
								'label' => __( 'Default: Rich Editor', 'wp-githuber-md' ),
								'desc'  => __( 'Notice: Your users might be confused because if they switch to the Markdown editor and then switch back to the Rich editor or Gutenberg, the Markdown text for that single post will be lost. This is because the Rich editor and Markdown editor use different fields to store data.', 'wp-githuber-md' ),
							)
						),
					),
				),
			),
		);
	}

	/**
	 * Markup allowed in field descriptions.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'strong' => array(),
			'u'      => array(),
			'code'   => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * `plugin_action_links_<plugin>`: the "Settings" link.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		if ( current_user_can( self::CAPABILITY ) ) {
			$links[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ),
				esc_html__( 'Settings', 'wp-githuber-md' )
			);
		}

		return $links;
	}

	/**
	 * `plugin_row_meta`: the repository and issue links in the plugin's row.
	 *
	 * @param string[] $links Links.
	 * @param string   $file  Plugin file.
	 * @return string[]
	 */
	public function row_meta( $links, $file ) {
		if ( GITHUBER_PLUGIN_NAME !== $file || ! current_user_can( 'install_plugins' ) ) {
			return $links;
		}

		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( self::REPOSITORY ), esc_html__( 'View GitHub project', 'wp-githuber-md' ) );
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( self::REPOSITORY . '/issues' ), esc_html__( 'Report issues', 'wp-githuber-md' ) );

		return $links;
	}
}
