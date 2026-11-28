<?php
/**
 * The settings page.
 *
 * @package Githuber\Tests
 */

use Githuber\Admin\Settings_Page;
use Githuber\Frontend\Assets;
use Githuber\Settings;

/**
 * Covers docs/architecture.md P4a: page, links, Settings API registration,
 * the sanitiser per tab, the 1.17.0 options round trip and the unset
 * meanings of F3.
 */
class Test_Settings_Page extends Githuber_Test_Case {

	/**
	 * Keys of 1.17.0 that 2.0 removed (8.2).
	 *
	 * @var string[]
	 */
	const REMOVED = array( 'editor_engine', 'editor_spell_check_lang', 'keyword_suggestion_tool', 'editor_html_decode', 'editor_toolbar_theme', 'prism_src', 'highlight_src', 'clipboard_src', 'katex_src', 'mermaid_src', 'flowchart_src', 'sequence_diagram_src', 'mathjax_src', 'emojify_src' );

	/**
	 * Undo the menu, settings and screen of a test.
	 */
	public function tear_down() {
		foreach ( Settings::GROUPS as $group ) {
			unregister_setting( $group, $group );
		}

		$GLOBALS['submenu']           = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_registered_pages'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_parent_pages']     = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		unset( $GLOBALS['admin_page_hooks']['options-general.php'] );
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * Same address as 1.x, for manage_options only.
	 */
	public function test_page_address_and_capability() {
		$this->log_in( 'administrator' );
		$page = $this->page();

		$this->with_settings_menu();
		$page->add_page();

		$this->assertSame( admin_url( 'options-general.php?page=githuber-md' ), menu_page_url( 'githuber-md', false ) );
		$this->assertArrayHasKey( 'settings_page_githuber-md', $GLOBALS['_registered_pages'] );

		$GLOBALS['submenu']           = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_registered_pages'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		foreach ( array( 'editor', 'author', 'subscriber' ) as $role ) {
			$this->log_in( $role );
			$page->add_page();

			$this->assertArrayNotHasKey( 'settings_page_githuber-md', $GLOBALS['_registered_pages'], $role );
		}
	}

	/**
	 * A user without manage_options who reaches render() gets nothing.
	 */
	public function test_render_refuses_users_without_the_capability() {
		$this->log_in( 'editor' );

		$this->expectException( WPDieException::class );
		$this->page()->render();
	}

	/**
	 * Saving through options.php: the groups are allowed for the Settings API, and
	 * saving needs manage_options (core's default for option pages).
	 */
	public function test_options_php_needs_manage_options() {
		$this->page()->register_settings();

		$allowed = apply_filters( 'allowed_options', array() );

		foreach ( Settings::GROUPS as $group ) {
			$this->assertSame( array( $group ), $allowed[ $group ], $group );

			$capability = apply_filters( "option_page_capability_{$group}", 'manage_options' );

			$this->log_in( 'editor' );
			$this->assertFalse( current_user_can( $capability ), $group );
			$this->log_in( 'administrator' );
			$this->assertTrue( current_user_can( $capability ), $group );
		}
	}

	/**
	 * The plugin row: "Settings" for administrators, the two project links
	 * for users who may install plugins, nothing for other plugins.
	 */
	public function test_plugin_links() {
		$page = $this->page();

		$this->log_in( 'administrator' );
		$this->assertSame(
			array( 'x', '<a href="' . esc_url( admin_url( 'options-general.php?page=githuber-md' ) ) . '">Settings</a>' ),
			$page->action_links( array( 'x' ) )
		);

		$meta = $page->row_meta( array( 'x' ), GITHUBER_PLUGIN_NAME );
		$this->assertCount( 3, $meta );
		$this->assertStringContainsString( 'href="https://github.com/terrylinooo/githuber-md"', $meta[1] );
		$this->assertStringContainsString( 'href="https://github.com/terrylinooo/githuber-md/issues"', $meta[2] );
		$this->assertSame( array( 'x' ), $page->row_meta( array( 'x' ), 'other/other.php' ) );

		$this->log_in( 'editor' );
		$this->assertSame( array( 'x' ), $page->action_links( array( 'x' ) ) );
		$this->assertSame( array( 'x' ), $page->row_meta( array( 'x' ), GITHUBER_PLUGIN_NAME ) );
	}

	/**
	 * Hooks are added by the admin wiring (Admin::register()).
	 */
	public function test_admin_registers_the_page() {
		$this->log_in( 'administrator' );
		$this->boot_plugin( true );

		$this->assertContains( 'register_settings@10', $this->plugin_callbacks( 'admin_init' ) );
		$this->assertContains( 'add_page@10', $this->plugin_callbacks( 'admin_menu' ) );
		$this->assertContains( 'action_links@10', $this->plugin_callbacks( 'plugin_action_links_' . GITHUBER_PLUGIN_NAME ) );
		$this->assertContains( 'row_meta@10', $this->plugin_callbacks( 'plugin_row_meta' ) );
	}

	/**
	 * Saving each tab as the browser submits it: kept keys stay, removed and
	 * unknown keys go, values outside a choice fall back to the default.
	 *
	 * @return array
	 */
	public function data_groups() {
		return array_combine( Settings::GROUPS, array_map( static fn ( $group ) => array( $group ), Settings::GROUPS ) );
	}

	/**
	 * Submit a tab of the 1.17.0 options.
	 *
	 * @dataProvider data_groups
	 *
	 * @param string $group Option group.
	 */
	public function test_saving_a_tab_keeps_kept_keys_and_drops_the_rest( $group ) {
		$legacy = $this->legacy_options();
		$schema = Settings::schema();

		$this->store( $legacy );
		$this->log_in( 'administrator' );

		$posted = $this->submitted_form( $group );

		// A form posts exactly the fields of the schema.
		$this->assertSame( array_keys( $schema[ $group ] ), array_keys( $posted ) );

		// What the old page could not hold, and keys nobody knows.
		$posted['unknown_key'] = 'yes';
		foreach ( self::REMOVED as $key ) {
			$posted[ $key ] = 'cloudflare';
		}

		$this->page()->register_settings();
		update_option( $group, $posted );
		$stored = get_option( $group );

		$this->assertSame( array_keys( $schema[ $group ] ), array_keys( $stored ) );

		foreach ( $schema[ $group ] as $key => $field ) {
			$expected = isset( $legacy[ $group ][ $key ] ) ? $legacy[ $group ][ $key ] : $field['default'];

			$this->assertSame( $expected, $stored[ $key ], "{$group}[{$key}]" );
		}
	}

	/**
	 * Values outside a field's list fall back to its default; text is
	 * cleaned; the Chevereto URL goes through esc_url_raw().
	 */
	public function test_sanitiser_rejects_values_outside_the_lists() {
		$this->page()->register_settings();

		update_option(
			'githuber_modules',
			array(
				'support_prism'       => 'maybe',
				'prism_theme'         => 'neon',
				'image_paste_src'     => 'flickr',
				'emojify_emoji_size'  => '9em',
				'imgur_client_id'     => " <b>id</b>\n",
				'chevereto_api_url'   => 'javascript:alert(1)',
				'chevereto_api_key'   => array( 'x' ),
				'post_toc_float'      => 'right',
				'is_toc_widget'       => 'no',
				'highlight_theme'     => 'kimbie.dark',
				'support_image_paste' => 'yes',
			)
		);

		$this->assertSame(
			array(
				'support_prism'       => 'no',
				'prism_theme'         => 'default',
				'highlight_theme'     => 'kimbie.dark',
				'support_image_paste' => 'yes',
				'image_paste_src'     => 'default',
				'imgur_client_id'     => 'id',
				'chevereto_api_url'   => '',
				'chevereto_api_key'   => '',
				'is_toc_widget'       => 'no',
				'post_toc_float'      => 'right',
				'emojify_emoji_size'  => '1.5em',
			),
			get_option( 'githuber_modules' ),
			'Schema order, submitted keys only, invalid values replaced.'
		);

		update_option( 'githuber_modules', array( 'chevereto_api_url' => ' https://images.example.org/api/1/upload?x=1&y=2 ' ) );
		$this->assertSame( 'https://images.example.org/api/1/upload?x=1&y=2', get_option( 'githuber_modules' )['chevereto_api_url'] );

		update_option( 'githuber_markdown', array( 'editor_editor_theme' => 'zenburn' ) );
		$this->assertSame( 'zenburn', get_option( 'githuber_markdown' )['editor_editor_theme'], 'Old theme names stay.' );

		update_option( 'githuber_preferences', 'not an array' );
		$this->assertSame( array(), get_option( 'githuber_preferences' ) );
	}

	/**
	 * The sanitiser runs only once the setting is registered (admin_init);
	 * WP-CLI and activation write what they are given.
	 */
	public function test_without_registration_nothing_is_sanitised() {
		update_option( 'githuber_modules', array( 'prism_src' => 'cloudflare' ) );

		$this->assertSame( array( 'prism_src' => 'cloudflare' ), get_option( 'githuber_modules' ) );
	}

	/**
	 * Both stored shapes of enable_markdown_for_post_types: the list of the
	 * activation defaults and the keyed array of the old page. The page
	 * shows both checked and saves the keyed shape; the admin reads both.
	 *
	 * @return array
	 */
	public function data_post_type_shapes() {
		return array(
			'list from activation'    => array( array( 'post', 'page' ) ),
			'keyed from the old page' => array(
				array(
					'post' => 'post',
					'page' => 'page',
				),
			),
			'one type, keyed'         => array( array( 'page' => 'page' ) ),
		);
	}

	/**
	 * Round trip of each shape.
	 *
	 * @dataProvider data_post_type_shapes
	 *
	 * @param array $stored Stored value.
	 */
	public function test_post_types_round_trip( array $stored ) {
		$this->store( array( 'githuber_markdown' => array( 'enable_markdown_for_post_types' => $stored ) ) );
		$this->log_in( 'administrator' );

		$expected = array_combine( array_values( $stored ), array_values( $stored ) );
		$posted   = $this->submitted_form( 'githuber_markdown' );

		$this->assertSame( $expected, $posted['enable_markdown_for_post_types'] );

		$this->page()->register_settings();
		update_option( 'githuber_markdown', $posted );

		$this->assertSame( $expected, get_option( 'githuber_markdown' )['enable_markdown_for_post_types'] );

		// The admin turns Markdown on for exactly these types, from either shape.
		foreach ( array( $stored, $expected ) as $shape ) {
			remove_post_type_support( 'post', 'githuber_markdown' );
			remove_post_type_support( 'page', 'githuber_markdown' );
			unregister_setting( 'githuber_markdown', 'githuber_markdown' );
			update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => $shape ) );
			$this->boot_plugin( true );

			foreach ( array( 'post', 'page' ) as $type ) {
				$this->assertSame( in_array( $type, $shape, true ), post_type_supports( $type, 'githuber_markdown' ), $type );
			}
		}
	}

	/**
	 * Unchecking every type saves an empty list, which the admin reads as
	 * post and page (as 1.x).
	 */
	public function test_no_post_type_checked() {
		$this->page()->register_settings();
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => '' ) );

		$this->assertSame( array(), get_option( 'githuber_markdown' )['enable_markdown_for_post_types'] );
	}

	/**
	 * Only post types with an admin screen are accepted, plus any that is
	 * stored already (its plugin may be off for now); names go through
	 * sanitize_key() (P4a round 2, S2).
	 */
	public function test_post_types_are_filtered() {
		register_post_type( 'githuber_book', array( 'show_ui' => true ) );
		register_post_type( 'githuber_internal', array( 'show_ui' => false ) );

		// A type of a plugin that is switched off: stored, not registered.
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => array( 'githuber_gone' => 'githuber_gone' ) ) );
		$this->page()->register_settings();

		update_option(
			'githuber_markdown',
			array(
				'enable_markdown_for_post_types' => array(
					'post'              => 'post',
					'githuber_book'     => 'githuber_book',
					'githuber_gone'     => 'githuber_gone',
					'githuber_internal' => 'githuber_internal',
					'script'            => 'script',
					'Page'              => 'Page',
					'x'                 => array( 'y' ),
				),
			)
		);

		$this->assertSame(
			array(
				'post'          => 'post',
				'githuber_book' => 'githuber_book',
				'githuber_gone' => 'githuber_gone',
				'page'          => 'page',
			),
			get_option( 'githuber_markdown' )['enable_markdown_for_post_types']
		);

		// Once the author unchecked it, the unregistered type cannot come back.
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => array( 'post' => 'post' ) ) );
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => array( 'githuber_gone' => 'githuber_gone' ) ) );
		$this->assertSame( array(), get_option( 'githuber_markdown' )['enable_markdown_for_post_types'] );

		unregister_post_type( 'githuber_book' );
		unregister_post_type( 'githuber_internal' );
	}

	/**
	 * Attachments are refused, submitted or stored, while other stored but
	 * unregistered types are still kept (P4b item 0).
	 */
	public function test_attachment_is_never_a_markdown_post_type() {
		$this->page()->register_settings();

		update_option(
			'githuber_markdown',
			array(
				'enable_markdown_for_post_types' => array(
					'post'       => 'post',
					'attachment' => 'attachment',
				),
			)
		);
		$this->assertSame( array( 'post' => 'post' ), get_option( 'githuber_markdown' )['enable_markdown_for_post_types'], 'Submitted.' );

		unregister_setting( 'githuber_markdown', 'githuber_markdown' );
		update_option(
			'githuber_markdown',
			array(
				'enable_markdown_for_post_types' => array(
					'post'          => 'post',
					'attachment'    => 'attachment',
					'githuber_gone' => 'githuber_gone',
				),
			)
		);
		$this->page()->register_settings();

		update_option(
			'githuber_markdown',
			array(
				'enable_markdown_for_post_types' => array(
					'post'          => 'post',
					'attachment'    => 'attachment',
					'githuber_gone' => 'githuber_gone',
				),
			)
		);
		$this->assertSame(
			array(
				'post'          => 'post',
				'githuber_gone' => 'githuber_gone',
			),
			get_option( 'githuber_markdown' )['enable_markdown_for_post_types'],
			'Stored: the attachment goes, the unregistered type stays.'
		);
	}

	/**
	 * Both highlighters stored as on (1.x allowed it; the all-features
	 * profile has it): the page shows only Prism on, as the front end
	 * applies Prism (C8), and saving the tab stores highlight.js off
	 * (P4a round 2, S1).
	 */
	public function test_both_highlighters_on() {
		$this->store(
			array(
				'githuber_modules' => array(
					'support_prism'     => 'yes',
					'support_highlight' => 'yes',
				),
			)
		);
		$this->log_in( 'administrator' );

		$posted = $this->submitted_form( 'githuber_modules' );

		$this->assertSame( 'yes', $posted['support_prism'] );
		$this->assertSame( 'no', $posted['support_highlight'] );

		$this->page()->register_settings();
		update_option( 'githuber_modules', $posted );

		$this->assertSame( 'yes', get_option( 'githuber_modules' )['support_prism'] );
		$this->assertSame( 'no', get_option( 'githuber_modules' )['support_highlight'] );

		// A submit that sets both (no JavaScript) is stored the same way.
		update_option(
			'githuber_modules',
			array(
				'support_prism'     => 'yes',
				'support_highlight' => 'yes',
			)
		);
		$this->assertSame(
			array(
				'support_prism'     => 'yes',
				'support_highlight' => 'no',
			),
			get_option( 'githuber_modules' )
		);

		// highlight.js alone stays on.
		update_option(
			'githuber_modules',
			array(
				'support_prism'     => 'no',
				'support_highlight' => 'yes',
			)
		);
		$this->assertSame( 'yes', get_option( 'githuber_modules' )['support_highlight'] );

		$this->store(
			array(
				'githuber_modules' => array(
					'support_prism'     => 'no',
					'support_highlight' => 'yes',
				),
			)
		);
		$this->assertSame( 'yes', $this->submitted_form( 'githuber_modules' )['support_highlight'] );
	}

	/**
	 * The golden profiles do not go through the sanitiser: all-features
	 * keeps both highlighters on, as the golden snapshots expect.
	 */
	public function test_golden_profiles_are_not_sanitised() {
		$options = Golden_File::profiles()['all-features']['options']['githuber_modules'];

		$this->assertSame( 'yes', $options['support_prism'] );
		$this->assertSame( 'yes', $options['support_highlight'] );

		$this->apply_profile( Golden_File::profiles()['all-features'] );

		$this->assertSame( 'yes', get_option( 'githuber_modules' )['support_highlight'] );
	}

	/**
	 * A tab that was never saved shows, and so saves, every field with its
	 * default on this page, exactly as the 1.x page did: the unset meanings
	 * of F3 end for that group in both directions (support_html_figure off,
	 * smart_quotes on), and nothing else.
	 */
	public function test_never_saved_tab_saves_the_page_defaults() {
		$profile = Golden_File::profiles()['fresh-install'];

		$this->store( $profile['options'] );
		$this->log_in( 'administrator' );

		foreach ( array( 'githuber_modules', 'githuber_extensions', 'githuber_preferences' ) as $group ) {
			$this->assertFalse( get_option( $group ), "{$group} was never saved" );

			$defaults = array_map( static fn ( $field ) => $field['default'], Settings::schema()[ $group ] );

			$this->assertSame( $defaults, $this->submitted_form( $group ), $group );
		}

		$this->assertSame( 'no', $this->submitted_form( 'githuber_extensions' )['support_html_figure'] );
		$this->assertSame( 'yes', $this->submitted_form( 'githuber_preferences' )['smart_quotes'] );
	}

	/**
	 * A database with every 1.17.0 key boots without notices in the admin
	 * and on the front end, before and after a save of every tab, and the
	 * front-end configuration names no other host.
	 */
	public function test_legacy_database_boots_without_notices() {
		$legacy = $this->legacy_options();

		// The P3b-era editor switch, never read since P4b.
		$legacy['githuber_markdown']['editor_engine'] = 'legacy';
		$this->store( $legacy );
		$this->log_in( 'administrator' );

		$notices = $this->collect_notices(
			function () {
				$this->boot_plugin( true );
				$this->boot_plugin( false );
				$this->open_editor_screen();
			}
		);
		$this->assertSame( array(), $notices );
		$this->assert_config_names_no_other_host();

		// Save every tab, which drops the removed keys, and boot again.
		$this->page()->register_settings();
		foreach ( Settings::GROUPS as $group ) {
			update_option( $group, $this->submitted_form( $group ) );
		}
		foreach ( self::REMOVED as $key ) {
			$this->assertSame( '', githuber_get_option( $key, 'githuber_markdown' ) . githuber_get_option( $key, 'githuber_modules' ), $key );
		}

		$notices = $this->collect_notices(
			function () {
				$this->boot_plugin( true );
				$this->boot_plugin( false );
				$this->open_editor_screen();
			}
		);
		$this->assertSame( array(), $notices );
		$this->assert_config_names_no_other_host();
	}

	/**
	 * Every field is rendered escaped: a stored value with markup comes back
	 * as text.
	 */
	public function test_values_are_escaped() {
		$this->store( array( 'githuber_modules' => array( 'imgur_client_id' => '"><script>alert(1)</script>' ) ) );
		$this->log_in( 'administrator' );

		$html = $this->render_page();

		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringContainsString( 'value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html );
	}

	/**
	 * The page has four forms posting to options.php with core's fields,
	 * and an About tab.
	 */
	public function test_forms() {
		$this->log_in( 'administrator' );
		$html = $this->render_page();

		foreach ( Settings::GROUPS as $group ) {
			$this->assertStringContainsString( "name='option_page' value='{$group}'", $html );
		}

		$this->assertSame( 4, substr_count( $html, '<form method="post" action="options.php">' ) );
		$this->assertStringContainsString( 'id="githuber_about"', $html );
		$this->assertSame( 4, substr_count( $html, 'name="_wpnonce"' ) );
	}

	/**
	 * The page's build is enqueued on the page only.
	 */
	public function test_assets_only_on_the_page() {
		add_filter(
			'githuber_md_asset_entries',
			static function () {
				return array(
					'settings' => array(
						'file' => 'js/settings-test.js',
						'css'  => array( 'assets/settings-test.css' ),
					),
				);
			}
		);
		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->log_in( 'administrator' );
		$page = $this->page();
		$this->with_settings_menu();
		$page->add_page();

		$page->enqueue( 'options-general.php' );
		$this->assertFalse( wp_script_is( Settings_Page::HANDLE, 'enqueued' ) );

		$page->enqueue( 'settings_page_githuber-md' );
		$this->assertTrue( wp_script_is( Settings_Page::HANDLE, 'enqueued' ) );
		$this->assertSame( GITHUBER_PLUGIN_URL . 'build/js/settings-test.js', wp_scripts()->registered[ Settings_Page::HANDLE ]->src );
		$this->assertTrue( wp_style_is( Settings_Page::HANDLE . '-0', 'enqueued' ) );
		$this->assertSame(
			array(
				'id'   => Settings_Page::HANDLE . '-js',
				'type' => 'module',
			),
			$page->script_attributes( array( 'id' => Settings_Page::HANDLE . '-js' ) )
		);
		$this->assertSame( array( 'id' => 'other-js' ), $page->script_attributes( array( 'id' => 'other-js' ) ) );

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * The Settings menu as wp-admin/menu.php registers it, so an options
	 * page gets core's hook name `settings_page_<slug>`.
	 */
	private function with_settings_menu() {
		$GLOBALS['admin_page_hooks']['options-general.php'] = 'settings'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Run the editor's enqueue as on the edit screen.
	 */
	private function open_editor_screen() {
		$post_id = self::factory()->post->create();

		set_current_screen( 'post' );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->boot_plugin( true );
		do_action( 'admin_enqueue_scripts', 'post.php' );
		$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Assert that the loader configuration holds no URL of another host.
	 */
	private function assert_config_names_no_other_host() {
		$json = wp_json_encode( ( new Assets( new Settings() ) )->config() );

		$this->assertDoesNotMatchRegularExpression( '#https?:|//[a-z]#i', $json, $json );
	}

	/**
	 * Run a callback and return the PHP notices, warnings and deprecations
	 * raised in the plugin's own files.
	 *
	 * @param callable $callback Callback.
	 * @return string[]
	 */
	private function collect_notices( callable $callback ) {
		$notices = array();

		set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
			static function ( $errno, $errstr, $errfile, $errline ) use ( &$notices ) {
				if ( 0 === strpos( $errfile, GITHUBER_PLUGIN_DIR . 'src/' ) || GITHUBER_PLUGIN_PATH === $errfile ) {
					$notices[] = "{$errstr} ({$errfile}:{$errline})";
					return true;
				}
				return false;
			}
		);

		try {
			$callback();
		} finally {
			restore_error_handler();
		}

		return $notices;
	}

	/**
	 * The page's HTML.
	 *
	 * @return string
	 */
	private function render_page() {
		ob_start();
		$this->page()->render();
		return (string) ob_get_clean();
	}

	/**
	 * What the browser submits for a tab: the form's fields in document
	 * order, as PHP parses them into $_POST (a later field of the same name
	 * wins, `a[b]` builds arrays).
	 *
	 * @param string $group Option group.
	 * @return array The group's value.
	 */
	private function submitted_form( $group ) {
		$document = new DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?>' . $this->render_page() );
		libxml_clear_errors();

		$xpath = new DOMXPath( $document );
		$pairs = array();

		foreach ( $xpath->query( "//section[@id='{$group}']//form//*[self::input or self::select]" ) as $element ) {
			$name = $element->getAttribute( 'name' );
			$type = $element->getAttribute( 'type' );

			if ( '' === $name || 'submit' === $type ) {
				continue;
			}

			if ( 'select' === $element->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				foreach ( $xpath->query( './/option', $element ) as $option ) {
					if ( $option->hasAttribute( 'selected' ) ) {
						$pairs[] = rawurlencode( $name ) . '=' . rawurlencode( $option->getAttribute( 'value' ) );
					}
				}
				continue;
			}

			if ( in_array( $type, array( 'checkbox', 'radio' ), true ) && ! $element->hasAttribute( 'checked' ) ) {
				continue;
			}

			$pairs[] = rawurlencode( $name ) . '=' . rawurlencode( $element->getAttribute( 'value' ) );
		}

		$posted = array();
		parse_str( implode( '&', $pairs ), $posted );

		return isset( $posted[ $group ] ) ? $posted[ $group ] : array();
	}

	/**
	 * The 1.17.0 options fixture.
	 *
	 * @return array
	 */
	private function legacy_options() {
		return require dirname( __DIR__ ) . '/fixtures/options-1-17-0.php';
	}

	/**
	 * A page object with the current settings.
	 *
	 * @return Settings_Page
	 */
	private function page() {
		return new Settings_Page( new Settings(), new Assets( new Settings() ) );
	}

	/**
	 * Log in a new user of a role.
	 *
	 * @param string $role Role.
	 */
	private function log_in( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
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
}
