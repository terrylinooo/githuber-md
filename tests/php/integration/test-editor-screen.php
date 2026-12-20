<?php
/**
 * The CodeMirror 6 editor screen.
 *
 * @package Githuber\Tests
 */

use Githuber\Admin\Editor_Screen;

/**
 * Covers what the edit screen
 * loads with `editor_engine = cm6`, the configuration and its escaping.
 */
class Test_Editor_Screen extends Githuber_Test_Case {

	/**
	 * Build entries the tests pin.
	 *
	 * @var array
	 */
	const ENTRIES = array(
		'frontend' => array(
			'file' => 'js/frontend-test.js',
			'css'  => array(),
		),
		'editor'   => array(
			'file' => 'js/editor-test.js',
			'css'  => array( 'assets/editor-test.css' ),
		),
	);

	/**
	 * Script handles of the legacy editor and its tools.
	 *
	 * @var string[]
	 */
	const LEGACY_SCRIPTS = array(
		'editormd',
		'githuber-md',
		'editor-md-lang',
		'githuber-md-mpp',
		'githuber-md-h2m',
		'image-paste',
		'image-paste-codemirror',
		'githuber-md-typo-check',
		'githuber-md-spell-check',
		'githuber-md-ks',
	);

	/**
	 * Fresh script and style registries; pinned build entries.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		add_filter(
			'githuber_md_asset_entries',
			static function () {
				return self::ENTRIES;
			}
		);
	}

	/**
	 * Undo the screen and the post.
	 */
	public function tear_down() {
		$GLOBALS['post']       = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * A stored `editor_engine` of 1.x-era P3b installs, or none.
	 *
	 * @return array
	 */
	public function data_stored_engine() {
		return array(
			'none'   => array( '' ),
			'legacy' => array( 'legacy' ),
			'cm6'    => array( 'cm6' ),
		);
	}

	/**
	 * The edit screen loads the editor as a module with its dependencies,
	 * translations, styles and configuration, whatever `editor_engine` says
	 * (it is no longer read, P4b); nothing of the legacy editor or its tools
	 * is.
	 *
	 * @dataProvider data_stored_engine
	 *
	 * @param string $engine Stored editor_engine, '' for none.
	 */
	public function test_edit_screen_loads_the_editor( $engine ) {
		$markdown = array(
			'editor_spell_check'       => 'yes',
			'keyword_suggestion_tool'  => 'yes',
			'html_to_markdown'         => 'yes',
			'markdown_editor_switcher' => 'yes',
		);

		if ( '' !== $engine ) {
			$markdown['editor_engine'] = $engine;
		}

		$this->open_edit_screen(
			array(
				'githuber_markdown' => $markdown,
				'githuber_modules'  => array( 'support_image_paste' => 'yes' ),
			)
		);

		$this->assertTrue( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );

		$script = wp_scripts()->registered[ Editor_Screen::HANDLE ];

		$this->assertSame( GITHUBER_PLUGIN_URL . 'build/js/editor-test.js', $script->src );
		$this->assertSame( array( 'wp-i18n', 'wp-api-fetch', 'wp-a11y', 'media-editor' ), $script->deps );
		$this->assertSame( 1, $script->extra['group'] );
		$this->assertSame( 'wp-githuber-md', $script->textdomain );
		$this->assertSame( GITHUBER_PLUGIN_DIR . 'languages', $script->translations_path );
		$this->assertTrue( wp_style_is( Editor_Screen::HANDLE . '-0', 'enqueued' ) );
		$this->assertSame( GITHUBER_PLUGIN_URL . 'build/assets/editor-test.css', wp_styles()->registered[ Editor_Screen::HANDLE . '-0' ]->src );

		foreach ( self::LEGACY_SCRIPTS as $handle ) {
			$this->assertFalse( wp_script_is( $handle, 'enqueued' ), $handle );
		}
		$this->assertFalse( wp_style_is( 'editmd', 'enqueued' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_ajax_githuber_keyword_suggestion' ) );
	}

	/**
	 * The printed tag is a module, and the configuration is valid JSON that
	 * no stored value can break out of, `</script>` included.
	 */
	public function test_printed_tags_and_configuration_escaping() {
		$hostile = '</script><script>alert(1)</script><!-- \' " & >';

		$this->open_edit_screen(
			array(
				'githuber_markdown' => array( 'editor_engine' => 'cm6' ),
				'githuber_modules'  => array(
					'support_prism' => 'yes',
					'prism_theme'   => $hostile,
				),
			),
			array( 'post_title' => $hostile )
		);

		$html = get_echo( 'wp_print_scripts', array( array( Editor_Screen::HANDLE ) ) );

		$tags   = new WP_HTML_Tag_Processor( $html );
		$module = null;
		$before = null;

		while ( $tags->next_tag( 'SCRIPT' ) ) {
			$id = $tags->get_attribute( 'id' );

			if ( 'githuber-md-editor-js' === $id ) {
				$module = $tags->get_attribute( 'type' );
			} elseif ( 'githuber-md-editor-js-before' === $id ) {
				$this->assertNotSame( 'module', $tags->get_attribute( 'type' ) );
				$before = $tags->get_modifiable_text();
			}
		}

		$this->assertSame( 'module', $module );
		$this->assertNotNull( $before, $html );
		// WordPress appends a sourceURL comment to inline scripts.
		$this->assertSame( 1, preg_match( '/^\s*window\.githuberMdEditorConfig = (\{.*\});\s*(\/\/# sourceURL=githuber-md-editor-js-before\s*)?$/s', $before, $match ), $before );
		$this->assertStringNotContainsString( '<', $match[1] );
		$this->assertStringNotContainsString( '>', $match[1] );

		$config = json_decode( $match[1], true );

		$this->assertSame( JSON_ERROR_NONE, json_last_error() );
		$this->assertSame( $hostile, $config['features']['prism']['theme'] );

		// Only the closing tags of the printed scripts end a script element.
		$this->assertSame( substr_count( $html, '<script' ), substr_count( $html, '</script>' ) );
	}

	/**
	 * The configuration the editor receives.
	 */
	public function test_configuration() {
		$post_id = $this->open_edit_screen(
			array(
				'githuber_markdown' => array(
					'editor_engine'            => 'cm6',
					'editor_live_preview'      => 'yes',
					'editor_sync_scrolling'    => 'yes',
					'editor_line_number'       => 'yes',
					'editor_spell_check'       => 'no',
					'editor_match_highlighter' => 'yes',
					'editor_editor_theme'      => 'monokai',
					'html_to_markdown'         => 'yes',
				),
				'githuber_modules'  => array(
					'support_image_paste' => 'yes',
					'support_mermaid'     => 'yes',
					'imgur_client_id'     => 'SECRET-imgur',
					'smms_api_key'        => 'SECRET-smms',
				),
			)
		);

		$config = $this->screen()->config( true );

		$this->assertSame(
			array(
				'postId'         => $post_id,
				'restNamespace'  => 'githuber-md/v1',
				'editorActive'   => true,
				'editor'         => array(
					'livePreview'    => true,
					'syncScrolling'  => true,
					'lineNumbers'    => true,
					'spellCheck'     => false,
					'matchHighlight' => true,
					'theme'          => 'dark',
				),
				'imageUpload'    => true,
				'htmlToMarkdown' => true,
				'markdownSwitch' => true,
				'hasMarkdown'    => false,
				'features'       => array( 'mermaid' => true ),
				'text'           => array(
					'copy'           => 'Copy',
					'copied'         => 'Copied',
					'copyError'      => 'Error',
					'copyLabel'      => 'Copy code',
					'copyErrorLabel' => 'Copy error',
				),
			),
			$config
		);

		$this->assertStringNotContainsString( 'SECRET', $this->screen()->config_script( true ) );
	}

	/**
	 * The tool flags follow the REST API's checks: option and capability.
	 *
	 * @return array
	 */
	public function data_tool_flags() {
		$on = array(
			'githuber_markdown' => array(
				'editor_engine'    => 'cm6',
				'html_to_markdown' => 'yes',
			),
			'githuber_modules'  => array( 'support_image_paste' => 'yes' ),
		);

		$off = array(
			'githuber_markdown' => array(
				'editor_engine'            => 'cm6',
				'html_to_markdown'         => 'no',
				'markdown_editor_switcher' => 'no',
			),
			'githuber_modules'  => array( 'support_image_paste' => 'no' ),
		);

		return array(
			'author, options on'      => array( 'author', $on, true, true, true ),
			'contributor, options on' => array( 'contributor', $on, false, false, true ),
			'editor, options off'     => array( 'editor', $off, false, false, false ),
		);
	}

	/**
	 * Flags per role and options.
	 *
	 * @dataProvider data_tool_flags
	 *
	 * @param string $role            Role.
	 * @param array  $options         Options.
	 * @param bool   $image_upload    imageUpload.
	 * @param bool   $html_to_markdown htmlToMarkdown.
	 * @param bool   $markdown_switch markdownSwitch.
	 */
	public function test_tool_flags( $role, array $options, $image_upload, $html_to_markdown, $markdown_switch ) {
		$this->open_edit_screen( $options, array(), $role );

		$config = $this->screen()->config( true );

		$this->assertSame( $image_upload, $config['imageUpload'] );
		$this->assertSame( $html_to_markdown, $config['htmlToMarkdown'] );
		$this->assertSame( $markdown_switch, $config['markdownSwitch'] );
	}

	/**
	 * Theme mapping.
	 */
	public function test_theme_mapping() {
		foreach ( array( 'dark', 'monokai', 'dracula', 'zenburn', 'tomorrow-night-eighties', '3024-night' ) as $value ) {
			$this->assertSame( 'dark', Editor_Screen::theme( $value ), $value );
		}

		foreach ( array( 'default', '', null, 'eclipse', 'neo', 'Monokai' ) as $value ) {
			$this->assertSame( 'light', Editor_Screen::theme( $value ), (string) $value );
		}
	}

	/**
	 * A post switched to the rich editor gets only the switch: the script
	 * with editorActive false, TinyMCE left alone. With the switch off as
	 * well, nothing is loaded.
	 */
	public function test_rich_post_gets_only_the_switch() {
		$post_id = $this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ), array(), 'administrator', 'no' );

		$this->assertTrue( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );
		$this->assertStringContainsString( '"editorActive":false', implode( '', wp_scripts()->registered[ Editor_Screen::HANDLE ]->extra['before'] ) );
		$this->assertSame( array( 'tinymce' => true ), apply_filters( 'wp_editor_settings', array( 'tinymce' => true ), 'content' ) );
		$this->assertTrue( apply_filters( 'wp_editor_expand', true, 'post' ) );

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->open_edit_screen(
			array(
				'githuber_markdown' => array(
					'editor_engine'            => 'cm6',
					'markdown_editor_switcher' => 'no',
				),
			),
			array(),
			'administrator',
			'no',
			$post_id
		);

		$this->assertFalse( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );
	}

	/**
	 * A Markdown post gets the plain textarea: no TinyMCE, no Quicktags, no
	 * auto-resize, for the content editor only.
	 */
	public function test_editor_settings_for_markdown_post() {
		$this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ) );

		$this->assertSame(
			array(
				'tinymce'   => false,
				'quicktags' => false,
			),
			apply_filters(
				'wp_editor_settings',
				array(
					'tinymce'   => true,
					'quicktags' => true,
				),
				'content'
			)
		);
		$this->assertSame( array( 'tinymce' => true ), apply_filters( 'wp_editor_settings', array( 'tinymce' => true ), 'excerpt' ) );
		$this->assertFalse( apply_filters( 'wp_editor_expand', true, 'post' ) );
	}

	/**
	 * Only post.php and post-new.php, only supported post types, only with
	 * a build.
	 */
	public function test_loads_only_where_it_belongs() {
		$this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ), array(), 'administrator', '', 0, 'edit.php' );
		$this->assertFalse( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ), array(), 'administrator', '', 0, 'post-new.php' );
		$this->assertTrue( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		remove_all_filters( 'githuber_md_asset_entries' );
		add_filter( 'githuber_md_asset_entries', '__return_empty_array' );
		$this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ) );
		$this->assertFalse( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );
	}

	/**
	 * A post type that is not edited in Markdown gets nothing.
	 */
	public function test_unsupported_post_type() {
		register_post_type( 'githuber_other', array( 'public' => true ) );

		$this->open_edit_screen( array( 'githuber_markdown' => array( 'editor_engine' => 'cm6' ) ), array( 'post_type' => 'githuber_other' ) );

		$this->assertFalse( wp_script_is( Editor_Screen::HANDLE, 'enqueued' ) );

		unregister_post_type( 'githuber_other' );
	}

	/**
	 * There is no engine choice any more (P4b): CodeMirror 6 is the editor.
	 */
	public function test_settings_field() {
		$this->assertArrayNotHasKey( 'editor_engine', Githuber\Settings::schema()['githuber_markdown'] );
	}

	/**
	 * The HTML to Markdown box follows the capability of the REST route
	 * (publish_posts) or a tool role; autosave rule 2 stays with the tool
	 * roles (P4b item 1).
	 *
	 * @return array
	 */
	public function data_html_to_markdown_box() {
		return array(
			'author'                    => array( 'author', array(), true, true ),
			'contributor'               => array( 'contributor', array(), false, false ),
			'contributor who publishes' => array( 'contributor', array( 'publish_posts' ), true, false ),
		);
	}

	/**
	 * The box and autosave rule 2 per user.
	 *
	 * @dataProvider data_html_to_markdown_box
	 *
	 * @param string   $role  Role.
	 * @param string[] $caps  Extra capabilities.
	 * @param bool     $box   Whether the box is added.
	 * @param bool     $rule2 Whether autosave rule 2 is added (tool roles).
	 */
	public function test_html_to_markdown_box_with_cm6( $role, array $caps, $box, $rule2 ) {
		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->store(
			array(
				'githuber_markdown' => array(
					'editor_engine'    => 'cm6',
					'html_to_markdown' => 'yes',
				),
			)
		);

		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		$user    = get_user_by( 'id', $user_id );
		foreach ( $caps as $cap ) {
			$user->add_cap( $cap );
		}
		wp_set_current_user( $user_id );

		$post_id = self::factory()->post->create( array( 'post_author' => $user_id ) );
		$this->set_request(
			array(
				'post'   => $post_id,
				'action' => 'edit',
			)
		);
		remove_all_actions( 'admin_enqueue_scripts' );
		remove_all_actions( 'add_meta_boxes' );
		$this->boot_plugin( true );

		set_current_screen( 'post' );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'add_meta_boxes', 'post', $GLOBALS['post'] );

		global $wp_meta_boxes;

		$this->assertSame( $box, isset( $wp_meta_boxes['post']['side']['high']['html2markdown_meta_box'] ) );
		$this->assertSame( $rule2, in_array( 'dequeue_autosave@100', $this->plugin_callbacks( 'admin_enqueue_scripts' ), true ) );
		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * The media modal has the "Code type" field with `editor_html_decode`
	 * unset (P4b item 1): no Markdown option stored at all.
	 */
	public function test_media_insert_field_with_editor_html_decode_unset() {
		$attachment_id = self::factory()->attachment->create();

		delete_option( 'githuber_markdown' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->boot_plugin( true );

		$fields = apply_filters( 'attachment_fields_to_edit', array(), get_post( $attachment_id ) );

		$this->assertArrayHasKey( 'githuber_image_insert', $fields );
	}

	/**
	 * The screen object as Admin builds it, for config().
	 *
	 * @return Editor_Screen
	 */
	private function screen() {
		return new Editor_Screen( new Githuber\Settings(), new Githuber\Frontend\Assets( new Githuber\Settings() ), true );
	}

	/**
	 * Store options, log in, create a post and run an edit screen request
	 * up to admin_enqueue_scripts.
	 *
	 * @param array  $options     Option groups.
	 * @param array  $post_fields Post fields.
	 * @param string $role        Role of the user.
	 * @param string $per_post    Per-post Markdown value.
	 * @param int    $post_id     Existing post, 0 for a new one.
	 * @param string $hook        Admin page.
	 * @return int Post ID.
	 */
	private function open_edit_screen( array $options, array $post_fields = array(), $role = 'administrator', $per_post = '', $post_id = 0, $hook = 'post.php' ) {
		$this->store( $options );

		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user_id );

		if ( ! $post_id ) {
			$post_id = self::factory()->post->create( array_merge( array( 'post_author' => $user_id ), $post_fields ) );
		}

		if ( '' !== $per_post ) {
			update_post_meta( $post_id, '_is_githuber_markdown_enabled', $per_post );
		}

		$post = get_post( $post_id );

		$this->set_request(
			array(
				'post'   => $post_id,
				'action' => 'edit',
			)
		);
		$this->boot_plugin( true );

		set_current_screen( $post->post_type );
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		do_action( 'admin_enqueue_scripts', $hook );

		return $post_id;
	}

	/**
	 * Store option groups.
	 *
	 * @param array $options Option groups.
	 */
	private function store( array $options ) {
		foreach ( $options as $group => $values ) {
			update_option( $group, $values );
		}
	}

	/**
	 * Other admin screens get no stylesheet of the plugin: the 1.x admin
	 * stylesheet, loaded on every admin screen, is gone (P4b item 4); its
	 * meta-box rules are in the editor entry's CSS.
	 */
	public function test_no_plugin_stylesheet_on_other_admin_screens() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->boot_plugin( true );
		do_action( 'admin_enqueue_scripts', 'index.php' );

		foreach ( wp_styles()->queue as $handle ) {
			$src = (string) wp_styles()->registered[ $handle ]->src;
			$this->assertStringNotContainsString( GITHUBER_PLUGIN_URL, $src, $handle );
		}
		$this->assertFalse( wp_style_is( 'custom_wp_admin_css', 'registered' ) );
	}

	/**
	 * `hasMarkdown` follows either Markdown flag: the editor offers the
	 * "Convert to Markdown" notice only without one (5.5, P4b item 8).
	 */
	public function test_config_says_whether_the_post_has_markdown() {
		$post_id = $this->open_edit_screen( array() );

		$this->assertFalse( $this->screen()->config( true )['hasMarkdown'] );

		update_post_meta( $post_id, '_wpcom_is_markdown', '1' );
		$this->assertTrue( $this->screen()->config( true )['hasMarkdown'] );

		delete_post_meta( $post_id, '_wpcom_is_markdown' );
		update_post_meta( $post_id, '_is_githuber_markdown', '1' );
		$this->assertTrue( $this->screen()->config( true )['hasMarkdown'] );
	}
}
