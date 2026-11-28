<?php
/**
 * Read access to the plugin's options.
 *
 * @package Githuber
 */

namespace Githuber;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the four option groups (githuber_markdown, githuber_modules,
 * githuber_extensions, githuber_preferences).
 *
 * A key that was never saved returns the caller's default, '' when omitted;
 * no settings-page default is applied (docs/architecture.md F3). Each caller
 * keeps the comparison it always had, so is_yes() and is_not_no() mean
 * different things for an unset key.
 */
final class Settings {

	/**
	 * Stored value of a field, else $default.
	 *
	 * @param string $key           Field name.
	 * @param string $group         Option group.
	 * @param mixed  $default_value Value for a field that was never saved.
	 * @return mixed
	 */
	public function get( $key, $group, $default_value = '' ) {
		$options = get_option( $group );

		if ( isset( $options[ $key ] ) ) {
			return $options[ $key ];
		}

		return $default_value;
	}

	/**
	 * Whether a field is exactly 'yes' (unset means no).
	 *
	 * @param string $key   Field name.
	 * @param string $group Option group.
	 * @return bool
	 */
	public function is_yes( $key, $group ) {
		return 'yes' === $this->get( $key, $group );
	}

	/**
	 * Whether a field is anything but 'no' (unset means yes).
	 *
	 * @param string $key   Field name.
	 * @param string $group Option group.
	 * @return bool
	 */
	public function is_not_no( $key, $group ) {
		return 'no' !== $this->get( $key, $group );
	}

	/**
	 * Toggles the code treats as on unless they are exactly `no`
	 * (`'no' !==` / is_not_no()), so an unset key is on. Every other toggle
	 * is on only for `yes`. Derived from the readers of each key at 2.0.0
	 * and pinned by tests/php/integration/test-settings-effective.php.
	 *
	 * @var string[]
	 */
	const ON_UNLESS_NO = array( 'support_html_figure', 'markdown_editor_switcher', 'allow_shortcode', 'is_image_paste_media_library' );

	/**
	 * The value a key acts with (docs/architecture.md P6, D3): the stored
	 * value when there is one; otherwise what the code does for an unset
	 * key. Unlike the schema default, which is only the settings page's
	 * suggestion (F3).
	 *
	 * @param string $key   Field name.
	 * @param string $group Option group.
	 * @return mixed
	 */
	public function effective( $key, $group ) {
		$schema = self::schema();
		$field  = $schema[ $group ][ $key ];
		$stored = $this->get( $key, $group, null );

		if ( 'post_types' === $field['type'] ) {
			// An empty list means post and page (Admin::supported_post_types()).
			return is_array( $stored ) && array() !== $stored ? $stored : array(
				'post' => 'post',
				'page' => 'page',
			);
		}

		if ( 'toggle' === $field['type'] ) {
			// As the readers compare: a stored value other than yes/no acts
			// like unset for `'no' !==` keys and like `no` for the others.
			if ( in_array( $key, self::ON_UNLESS_NO, true ) ) {
				return 'no' === $stored ? 'no' : 'yes';
			}

			return 'yes' === $stored ? 'yes' : 'no';
		}

		if ( null !== $stored ) {
			return $stored;
		}

		switch ( $field['type'] ) {

			case 'select':
			case 'radio':
				return $field['default'];

			default:
				return '';
		}
	}

	/**
	 * The effective() value of every schema key, by group, with the highlighter rule
	 * applied: only Prism runs when both are on (C8), so highlight.js shows
	 * as off while Prism is on.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function effective_values() {
		$values = array();

		foreach ( self::schema() as $group => $fields ) {
			foreach ( array_keys( $fields ) as $key ) {
				$values[ $group ][ $key ] = $this->effective( $key, $group );
			}
		}

		if ( 'yes' === $values['githuber_modules']['support_prism'] ) {
			$values['githuber_modules']['support_highlight'] = 'no';
		}

		return $values;
	}

	/**
	 * Option groups, in the order of the settings page tabs.
	 *
	 * @var string[]
	 */
	const GROUPS = array( 'githuber_markdown', 'githuber_modules', 'githuber_extensions', 'githuber_preferences' );

	/**
	 * Every kept key (docs/architecture.md 8.2), by group: type, default on
	 * the settings page and, for choices, the allowed values. Removed keys
	 * are not here, so the settings page's sanitiser drops them.
	 *
	 * Types: toggle (`yes` / `no`), select and radio (one of `options`),
	 * text (sanitize_text_field), url (esc_url_raw), post_types (keyed
	 * list of post type names). `parent` is the toggle a field depends on.
	 *
	 * The UI default is what an unsaved field shows and what saving the tab
	 * writes; it is not what a reader gets for an unset key (that is the
	 * caller's default, F3).
	 *
	 * @return array<string, array<string, array>>
	 */
	public static function schema() {
		$toggle = static function ( $default_value, $depends_on = '' ) {
			return array(
				'type'    => 'toggle',
				'default' => $default_value,
				'parent'  => $depends_on,
			);
		};
		$choice = static function ( $type, array $options, $default_value, $depends_on = '' ) {
			return array(
				'type'    => $type,
				'default' => $default_value,
				'options' => $options,
				'parent'  => $depends_on,
			);
		};
		$text   = static function ( $type, $depends_on ) {
			return array(
				'type'    => $type,
				'default' => '',
				'parent'  => $depends_on,
			);
		};

		return array(
			'githuber_markdown'    => array(
				'enable_markdown_for_post_types' => array(
					'type'    => 'post_types',
					'default' => array(
						'post' => 'post',
						'page' => 'page',
					),
					'parent'  => '',
				),
				'disable_revision'               => $toggle( 'no' ),
				'disable_autosave'               => $toggle( 'yes' ),
				'editor_spell_check'             => $toggle( 'no' ),
				'editor_match_highlighter'       => $toggle( 'no' ),
				'html_to_markdown'               => $toggle( 'yes' ),
				'markdown_editor_switcher'       => $toggle( 'yes' ),
				'fetch_remote_image'             => $toggle( 'no' ),
				'editor_live_preview'            => $toggle( 'yes' ),
				'editor_sync_scrolling'          => $toggle( 'yes' ),
				'editor_line_number'             => $toggle( 'yes' ),
				'editor_editor_theme'            => $choice( 'select', self::editor_themes(), 'default' ),
			),
			'githuber_modules'     => array(
				'support_prism'                => $toggle( 'no' ),
				'prism_theme'                  => $choice( 'select', array( 'default', 'dark', 'funky', 'okaidia', 'twilight', 'tomorrow', 'coy', 'solarizedlight' ), 'default', 'support_prism' ),
				'prism_line_number'            => $toggle( 'no', 'support_prism' ),
				'support_highlight'            => $toggle( 'no' ),
				'highlight_theme'              => $choice( 'select', self::highlight_themes(), 'default', 'support_highlight' ),
				'support_clipboard'            => $toggle( 'no' ),
				'support_image_paste'          => $toggle( 'no' ),
				'image_paste_src'              => $choice( 'radio', array( 'default', 'imgur', 'smms', 'chevereto' ), 'default', 'support_image_paste' ),
				'imgur_client_id'              => $text( 'text', 'support_image_paste' ),
				'smms_api_key'                 => $text( 'text', 'support_image_paste' ),
				'chevereto_api_url'            => $text( 'url', 'support_image_paste' ),
				'chevereto_api_key'            => $text( 'text', 'support_image_paste' ),
				'is_image_paste_media_library' => $toggle( 'yes', 'support_image_paste' ),
				'support_toc'                  => $toggle( 'no' ),
				'is_toc_widget'                => $toggle( 'yes', 'support_toc' ),
				'display_toc_in_post'          => $toggle( 'yes', 'support_toc' ),
				'post_toc_float'               => $choice( 'radio', array( 'default', 'right', 'left' ), 'default', 'support_toc' ),
				'post_toc_border'              => $toggle( 'yes', 'support_toc' ),
				'support_katex'                => $toggle( 'no' ),
				'support_mermaid'              => $toggle( 'no' ),
				'support_flowchart'            => $toggle( 'no' ),
				'support_sequence_diagram'     => $toggle( 'no' ),
				'support_mathjax'              => $toggle( 'no' ),
				'support_emojify'              => $toggle( 'no' ),
				'emojify_emoji_size'           => $choice( 'radio', array( '1em', '1.125em', '1.25em', '1.375em', '1.5em', '1.625em', '1.75em' ), '1.5em', 'support_emojify' ),
			),
			'githuber_extensions'  => array(
				'support_mardown_extra'              => $toggle( 'no' ),
				'support_task_list'                  => $toggle( 'no' ),
				'support_html_figure'                => $toggle( 'no' ),
				'support_inline_code_keyboard_style' => $toggle( 'no' ),
			),
			'githuber_preferences' => array(
				'post_link_target_attribute' => $choice( 'radio', array( '_self', '_blank' ), '_self' ),
				'allow_shortcode'            => $toggle( 'yes' ),
				'smart_quotes'               => $toggle( 'yes' ),
				'restore_ampersands'         => $toggle( 'no' ),
				'support_wpseo_analysis'     => $toggle( 'no' ),
				'clear_all_settings'         => $toggle( 'no' ),
				'decode_code_blocks'         => $toggle( 'no' ),
				'richeditor_by_default'      => $toggle( 'no' ),
			),
		);
	}

	/**
	 * Values of `editor_editor_theme`: the CodeMirror 5 themes of 1.x, kept
	 * so a stored value survives a save, and `dark` (8.3).
	 *
	 * @return string[]
	 */
	public static function editor_themes() {
		return array( 'default', 'dark', '3024-day', '3024-night', 'abcdef', 'ambiance', 'ambiance-mobile', 'base16-dark', 'base16-light', 'bespin', 'blackboard', 'cobalt', 'colorforth', 'dracula', 'duotone-dark', 'duotone-light', 'eclipse', 'elegant', 'erlang-dark', 'gruvbox-dark', 'hopscotch', 'icecoder', 'idea', 'isotope', 'lesser-dark', 'liquibyte', 'lucario', 'material', 'mbo', 'mdn-like', 'midnight', 'monokai', 'neat', 'neo', 'night', 'oceanic-next', 'panda-syntax', 'paraiso-dark', 'paraiso-light', 'pastel-on-dark', 'railscasts', 'rubyblue', 'seti', 'shadowfox', 'solarized', 'ssms', 'the-matrix', 'tomorrow-night-bright', 'tomorrow-night-eighties', 'ttcn', 'twilight', 'vibrant-ink', 'xq-dark', 'xq-light', 'yeti', 'zenburn' );
	}

	/**
	 * Values of `highlight_theme`: the 1.x list (8.3 maps them to files).
	 *
	 * @return string[]
	 */
	public static function highlight_themes() {
		return array( 'default', 'a11y-dark', 'a11y-light', 'agate', 'an-old-hope', 'androidstudio', 'arduino-light', 'arta', 'ascetic', 'atelier-cave-dark', 'atelier-cave-light', 'atelier-dune-dark', 'atelier-dune-light', 'atelier-estuary-dark', 'atelier-estuary-light', 'atelier-forest-dark', 'atelier-forest-light', 'atelier-heath-dark', 'atelier-heath-light', 'atelier-lakeside-dark', 'atelier-lakeside-light', 'atelier-plateau-dark', 'atelier-plateau-light', 'atelier-savanna-dark', 'atelier-savanna-light', 'atelier-seaside-dark', 'atelier-seaside-light', 'atelier-sulphurpool-dark', 'atelier-sulphurpool-light', 'atom-one-dark-reasonable', 'atom-one-dark', 'atom-one-light', 'brown-paper', 'codepen-embed', 'color-brewer', 'darcula', 'dark', 'darkula', 'docco', 'dracula', 'far', 'foundation', 'github-gist', 'github', 'gml', 'googlecode', 'grayscale', 'gruvbox-dark', 'gruvbox-light', 'hopscotch', 'hybrid', 'idea', 'ir-black', 'isbl-editor-dark', 'isbl-editor-light', 'kimbie.dark', 'kimbie.light', 'lightfair', 'magula', 'mono-blue', 'monokai-sublime', 'monokai', 'nord', 'obsidian', 'ocean', 'paraiso-dark', 'paraiso-light', 'pojoaque', 'purebasic', 'qtcreator_dark', 'qtcreator_light', 'railscasts', 'rainbow', 'routeros', 'school-book', 'shades-of-purple', 'solarized-dark', 'solarized-light', 'sunburst', 'tomorrow-night-blue', 'tomorrow-night-bright', 'tomorrow-night-eighties', 'tomorrow-night', 'tomorrow', 'vs', 'vs2015', 'xcode', 'xt256', 'zenburn' );
	}

	/**
	 * The post types that may be edited in Markdown, name => label: types
	 * with an admin screen (`show_ui`), and any that is stored already, as
	 * its plugin may be switched off for now (P4a S2); never attachments.
	 * The settings page offers exactly these and the sanitiser accepts
	 * exactly these (P6 round 2, F1).
	 *
	 * @return array<string, string>
	 */
	public static function post_type_choices() {
		$choices = array();

		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $post_type ) {
			// Of the core types only posts and pages are written as content;
			// attachments, patterns (wp_block), navigation menus and
			// templates are not.
			if ( ! $post_type->_builtin || in_array( $post_type->name, array( 'post', 'page' ), true ) ) {
				$choices[ $post_type->name ] = $post_type->label;
			}
		}

		foreach ( (array) ( new self() )->get( 'enable_markdown_for_post_types', 'githuber_markdown', array() ) as $name ) {
			$name = is_string( $name ) ? sanitize_key( $name ) : '';

			if ( '' !== $name && 'attachment' !== $name && ! isset( $choices[ $name ] ) ) {
				$choices[ $name ] = $name;
			}
		}

		return $choices;
	}

	/**
	 * Clean a submitted option group with the schema: unknown and removed
	 * keys are dropped, toggles are `yes` or `no`, choices are one of their
	 * values (else the field default). Only keys that were submitted are
	 * kept; a form always submits all of its tab's fields.
	 *
	 * @param string $group Option group.
	 * @param mixed  $value Submitted value.
	 * @return array
	 */
	public static function sanitize_group( $group, $value ) {
		$schema = self::schema();
		$clean  = array();

		if ( ! isset( $schema[ $group ] ) || ! is_array( $value ) ) {
			return $clean;
		}

		foreach ( $schema[ $group ] as $key => $field ) {
			if ( array_key_exists( $key, $value ) ) {
				$clean[ $key ] = self::sanitize_field( $field, $value[ $key ] );
			}
		}

		// Prism wins when both highlighters are on (C8); store what applies.
		if ( isset( $clean['support_prism'], $clean['support_highlight'] ) && 'yes' === $clean['support_prism'] && 'yes' === $clean['support_highlight'] ) {
			$clean['support_highlight'] = 'no';
		}

		return $clean;
	}

	/**
	 * Clean one value.
	 *
	 * @param array $field Schema entry.
	 * @param mixed $value Submitted value.
	 * @return mixed
	 */
	private static function sanitize_field( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'toggle':
				return in_array( $value, array( 'yes', 'no' ), true ) ? $value : $field['default'];

			case 'select':
			case 'radio':
				return is_string( $value ) && in_array( $value, $field['options'], true ) ? $value : $field['default'];

			case 'url':
				return is_string( $value ) ? esc_url_raw( trim( $value ) ) : '';

			case 'post_types':
				// Post types with an admin screen, and any that is stored
				// already: a type whose plugin is switched off for now keeps
				// its Markdown setting. Attachments are never Markdown (the
				// page does not offer them), stored or not.
				$allowed = array_keys( self::post_type_choices() );

				$post_types = array();

				foreach ( is_array( $value ) ? $value : array() as $name ) {
					$name = is_string( $name ) ? sanitize_key( $name ) : '';

					if ( '' !== $name && in_array( $name, $allowed, true ) ) {
						$post_types[ $name ] = $name;
					}
				}

				return $post_types;

			default:
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		}
	}
}
