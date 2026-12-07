<?php
/**
 * Texts of the settings fields.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Labels, descriptions and option labels of every settings field.
 * They stay in PHP, translated by the PHP
 * catalogues, and reach the admin app through its inline configuration.
 * The layout array moved here from the 2.0 settings page unchanged; the app
 * lays the fields out on its own tabs.
 */
final class Settings_Texts {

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
	public function layout() {
		$markdown   = 'githuber_markdown';
		$modules    = 'githuber_modules';
		$extensions = 'githuber_extensions';
		$prefs      = 'githuber_preferences';
		$cdn_note   = __( 'Every library is bundled with the plugin; nothing is loaded from another site.', 'wp-githuber-md' );

		$post_types = Settings::post_type_choices();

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
								'desc'          => __( 'The post types edited with the Markdown editor.', 'wp-githuber-md' ),
								'option_labels' => $post_types,
							)
						),
						$this->field(
							$markdown,
							'disable_revision',
							array(
								'label' => __( 'Disable Revision', 'wp-githuber-md' ),
								'desc'  => __( 'Stop WordPress from keeping revisions of posts.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'disable_autosave',
							array(
								'label' => __( 'Disable Auto-save', 'wp-githuber-md' ),
								'desc'  => __( 'Stop WordPress from saving drafts automatically while you write.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'convert_rest_saves',
							array(
								'label' => __( 'Convert REST API Saves', 'wp-githuber-md' ),
								'desc'  => __( 'Convert the Markdown of posts saved through the REST API (apps, scripts, static site tools), as if saved from the editor. Reading a post in the edit context returns its Markdown. Leave off if something sends HTML to the REST API.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_spell_check',
							array(
								'label' => __( 'Spell Check', 'wp-githuber-md' ),
								'desc'  => __( 'Let the browser check the spelling of the text you type (code blocks are not checked).', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_match_highlighter',
							array(
								'label' => __( 'Match Highlighter', 'wp-githuber-md' ),
								'desc'  => __( 'Highlight the other places where the word at the cursor appears.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Add an HTML to Markdown box to the edit screen, to convert an old post into Markdown.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'markdown_editor_switcher',
							array(
								'label' => __( 'Markdown Editor Switcher', 'wp-githuber-md' ),
								'desc'  => __( 'Add a switch to the edit screen that turns the Markdown editor on or off for that post.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'fetch_remote_image',
							array(
								'label' => __( 'Fetch Remote Image', 'wp-githuber-md' ),
								'desc'  => __( 'Add a box to the edit screen: when it is ticked, images from other sites are copied into your uploads folder on save.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Show the editor and a live preview side by side.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_sync_scrolling',
							array(
								'label' => __( 'Sync Scrolling', 'wp-githuber-md' ),
								'desc'  => __( 'Keep the preview scrolled to the part you are editing.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_line_number',
							array(
								'label' => __( 'Line Number', 'wp-githuber-md' ),
								'desc'  => __( 'Show line numbers in the Markdown editor.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$markdown,
							'editor_editor_theme',
							array(
								'label' => __( 'Editing Area', 'wp-githuber-md' ),
								'desc'  => __( 'The look of the editing area: light or dark.', 'wp-githuber-md' ),
							)
						),
					),
				),
			),
			$modules    => array(
				$module(
					'support_prism',
					__( 'Syntax Highlight: Prism.js', 'wp-githuber-md' ),
					__( 'Highlight code blocks with Prism. Only one highlighter runs at a time.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Show line numbers in highlighted code blocks.', 'wp-githuber-md' ),
							)
						),
					),
					"```php\necho 'Hello! World.';\n```"
				),
				$module(
					'support_highlight',
					__( 'Syntax Highlight: highlight.js', 'wp-githuber-md' ),
					__( 'Highlight code blocks with highlight.js. Only one highlighter runs at a time.', 'wp-githuber-md' ),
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
					__( 'Add a Copy button to highlighted code blocks.', 'wp-githuber-md' )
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
								'desc'          => __( 'Where pasted images go: your uploads folder (default) or an image hosting service.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Add pasted images to the media library as attachments of the post; when off, only the file is saved in the uploads folder.', 'wp-githuber-md' ),
							)
						),
					)
				),
				$module(
					'support_toc',
					__( 'Table of Contents', 'wp-githuber-md' ),
					__( 'Add a table of contents of the post\'s headings to single posts.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'is_toc_widget',
							array(
								'label' => __( 'Widget', 'wp-githuber-md' ),
								'desc'  => __( 'Show the table of contents in a widget on single posts.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'display_toc_in_post',
							array(
								'label' => __( 'Inside a Post', 'wp-githuber-md' ),
								'desc'  => __( 'Show the table of contents at the top of the post.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$modules,
							'post_toc_float',
							array(
								'label'         => __( 'Float', 'wp-githuber-md' ),
								'desc'          => __( 'Float the table of contents in the post to the left or right.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Draw a border around the table of contents in the post.', 'wp-githuber-md' ),
							)
						),
					)
				),
				$module( 'support_katex', __( 'KaTeX', 'wp-githuber-md' ), __( 'Typeset math with KaTeX.', 'wp-githuber-md' ), array(), "```katex\nf(x) = \\int_{-\\infty}^\\infty\\hat f(\\xi)\\,e^{2 \\pi i \\xi x}\\,d\\xi\n```" ),
				$module( 'support_mermaid', __( 'Mermaid', 'wp-githuber-md' ), __( 'Draw diagrams and charts written in Mermaid syntax.', 'wp-githuber-md' ), array(), "```mermaid\ngraph LR; A-->B;\n```" ),
				$module( 'support_flowchart', __( 'Flow Chart', 'wp-githuber-md' ), __( 'Draw flow charts written in flowchart.js syntax.', 'wp-githuber-md' ), array(), "```flow\nst=>start: Start\ne=>end\nst->e\n```" ),
				$module( 'support_sequence_diagram', __( 'Sequence Diagrams', 'wp-githuber-md' ), __( 'Draw UML sequence diagrams written as text.', 'wp-githuber-md' ), array(), "```seq\nA->B: Message\n```" ),
				$module( 'support_mathjax', __( 'MathJax', 'wp-githuber-md' ), __( 'Typeset LaTeX math with MathJax.', 'wp-githuber-md' ), array(), "```mathjax\nx^2 + y^2 = z^2\n```" ),
				$module(
					'support_emojify',
					__( 'Emoji', 'wp-githuber-md' ),
					__( 'Turn shortcodes such as :smile: into emoji in posts.', 'wp-githuber-md' ),
					array(
						$this->field(
							$modules,
							'emojify_emoji_size',
							array(
								'label'         => __( 'Size', 'wp-githuber-md' ),
								'desc'          => __( 'The size of emoji in posts.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Add the Markdown Extra syntax: tables, footnotes, definition lists, abbreviations and attributes.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$extensions,
							'support_task_list',
							array(
								'label' => __( 'GFM Task List', 'wp-githuber-md' ),
								'desc'  => __( 'Show GitHub-style task lists (- [ ] and - [x]) as checkboxes.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Turn an image written with a leading % into a figure, with its title as the caption.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$extensions,
							'support_inline_code_keyboard_style',
							array(
								'label' => __( 'Inline Code Block with Keyboard Style', 'wp-githuber-md' ),
								'desc'  => __( 'Show inline code in braces, such as {Ctrl}, as a keyboard key.', 'wp-githuber-md' ),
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
								'desc'          => __( 'Where links in posts open.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Run shortcodes written in the Markdown.', 'wp-githuber-md' ),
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
								'desc'  => __( 'Write & instead of &amp;amp; in the URLs of posts.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'support_wpseo_analysis',
							array(
								'label' => __( 'Yoast SEO Analysis', 'wp-githuber-md' ),
								'desc'  => __( 'Let Yoast SEO analyze the readability of the Markdown.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'clear_all_settings',
							array(
								'label' => __( 'Clear all Settings', 'wp-githuber-md' ),
								'desc'  => __( 'Delete the plugin\'s options and post meta when it is uninstalled. Post content is kept.', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'decode_code_blocks',
							array(
								'label' => __( 'Decode Code Blocks', 'wp-githuber-md' ),
								'desc'  => __( 'Turn this on if code blocks show HTML entities such as &amp;lt; after saving (issues #30, #89).', 'wp-githuber-md' ),
							)
						),
						$this->field(
							$prefs,
							'richeditor_by_default',
							array(
								'label' => __( 'Default: Rich Editor', 'wp-githuber-md' ),
								'desc'  => __( 'Posts that are not Markdown yet open in the rich editor or the block editor; posts that are already Markdown keep the Markdown editor.', 'wp-githuber-md' ),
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
	 * Texts by group and key: `label`, `desc` (HTML, filtered by
	 * allowed_html()), `options` (value => label) for choices. A module's
	 * switch takes the module's title as its label.
	 *
	 * @return array<string, array<string, array>>
	 */
	public function fields() {
		$texts = array();

		foreach ( $this->layout() as $group => $sections ) {
			foreach ( $sections as $section ) {
				$fields = isset( $section['fields'] ) ? $section['fields'] : array();

				if ( ! empty( $section['toggle'] ) ) {
					$fields[] = array_merge( $section['toggle'], array( 'label' => $section['title'] ) );
				}

				foreach ( $fields as $field ) {
					$texts[ $group ][ $field['key'] ] = array(
						'label'   => (string) $field['label'],
						'desc'    => wp_kses( (string) $field['desc'], self::allowed_html() ),
						'options' => isset( $field['option_labels'] ) ? (array) $field['option_labels'] : (object) array(),
						'example' => isset( $section['example'] ) && ! empty( $section['toggle'] ) && $section['toggle']['key'] === $field['key'] ? (string) $section['example'] : '',
					);
				}
			}
		}

		return $texts;
	}

	/**
	 * Notes shown with groups of fields.
	 *
	 * @return array<string, string>
	 */
	public function notes() {
		return array(
			'bundled' => __( 'Every library is bundled with the plugin; nothing is loaded from another site.', 'wp-githuber-md' ),
		);
	}
}
