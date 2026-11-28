<?php
/**
 * The settings page.
 *
 * @package Githuber\Tests
 */

use Githuber\Admin\Admin_Page;
use Githuber\Frontend\Assets;
use Githuber\Settings;

/**
 * Covers docs/architecture.md P4a and P6: Settings API registration, the
 * sanitiser per option group and the 1.17.0 options round trip. The admin
 * pages are covered by test-admin-page.php, the REST route by
 * test-rest-settings.php.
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

		foreach ( array_keys( $schema[ $group ] ) as $key ) {
			$expected = Settings::sanitize_group( $group, array( $key => isset( $legacy[ $group ][ $key ] ) ? $legacy[ $group ][ $key ] : ( new Settings() )->effective( $key, $group ) ) )[ $key ];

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

		$this->assertSame( array_values( $expected ), array_values( $posted['enable_markdown_for_post_types'] ) );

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
	 * The settings page offers exactly the post types the sanitiser accepts
	 * (P6 round 2, F1): types with an admin screen and stored ones, never
	 * attachments.
	 */
	public function test_offered_post_types_are_the_accepted_ones() {
		register_post_type(
			'gh_public_hidden',
			array(
				'public'  => true,
				'show_ui' => false,
			)
		);
		register_post_type(
			'gh_private_ui',
			array(
				'public'  => false,
				'show_ui' => true,
			)
		);
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => array( 'githuber_gone' => 'githuber_gone' ) ) );

		$choices = Settings::post_type_choices();
		$texts   = ( new Githuber\Admin\Settings_Texts() )->fields();

		$this->assertSame( $choices, $texts['githuber_markdown']['enable_markdown_for_post_types']['options'] );
		$this->assertArrayHasKey( 'gh_private_ui', $choices );
		$this->assertArrayHasKey( 'githuber_gone', $choices );
		$this->assertArrayNotHasKey( 'gh_public_hidden', $choices );
		$this->assertArrayNotHasKey( 'attachment', $choices );
		$this->assertArrayHasKey( 'post', $choices );
		$this->assertArrayHasKey( 'page', $choices );
		foreach ( array( 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' ) as $core_type ) {
			$this->assertArrayNotHasKey( $core_type, $choices, $core_type );
		}

		$everything = array();
		foreach ( array_merge( array_keys( get_post_types() ), array( 'githuber_gone', 'nope' ) ) as $name ) {
			$everything[ $name ] = $name;
		}

		$stored = Settings::sanitize_group( 'githuber_markdown', array( 'enable_markdown_for_post_types' => $everything ) );

		$this->assertEqualsCanonicalizing( array_keys( $choices ), array_keys( $stored['enable_markdown_for_post_types'] ) );

		unregister_post_type( 'gh_public_hidden' );
		unregister_post_type( 'gh_private_ui' );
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
	 * What the admin app submits for a group when every key of it is
	 * changed: the value each field shows, Settings::effective() (P6, D3).
	 * The app itself sends only changed keys (test-rest-settings.php).
	 *
	 * @param string $group Option group.
	 * @return array The group's value.
	 */
	private function submitted_form( $group ) {
		return ( new Settings() )->effective_values()[ $group ];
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
	 * The admin page object, which registers the option groups.
	 *
	 * @return Admin_Page
	 */
	private function page() {
		return new Admin_Page( new Settings(), new Assets( new Settings() ) );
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
