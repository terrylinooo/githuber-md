<?php
/**
 * The front-end loader enqueue and configuration.
 *
 * @package Githuber\Tests
 */

/**
 * Pins Githuber\Frontend\Assets: the loader
 * is enqueued only when a front-end feature is on and the build exists; its
 * configuration lists exactly the enabled features; without a build nothing
 * is enqueued and administrators see a notice.
 */
class Test_Frontend_Assets extends Githuber_Test_Case {

	/**
	 * Entries the tests serve instead of build/entries.php.
	 *
	 * @var array
	 */
	private $entries = array(
		'frontend' => array(
			'file' => 'js/frontend-TEST.js',
			'css'  => array(),
		),
	);

	/**
	 * Reset the module registry and serve the test entries.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! method_exists( 'WP_Script_Modules', 'get_queue' ) ) {
			$this->markTestSkipped( 'WP_Script_Modules::get_queue() and get_registered() arrive after WordPress 6.7; the minimum-version run (P5 item 7) cannot read the module queue.' );
		}

		$GLOBALS['wp_script_modules'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global, reset between tests.

		add_filter(
			'githuber_md_asset_entries',
			function () {
				return $this->entries;
			}
		);
	}

	/**
	 * Reset the module registry.
	 */
	public function tear_down() {
		$GLOBALS['wp_script_modules'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global, reset between tests.

		parent::tear_down();
	}

	/**
	 * No front-end feature on: nothing is enqueued.
	 */
	public function test_nothing_without_a_feature() {
		$this->apply_profile( Golden_File::profiles()['defaults'] );

		$this->assertSame( array(), $this->enqueue_on_single_post() );
	}

	/**
	 * One feature is enough for the loader, from the plugin's build folder.
	 */
	public function test_loader_with_one_feature() {
		update_option( 'githuber_modules', array( 'support_clipboard' => 'yes' ) );

		$this->assertSame(
			array( '@githuber-md/frontend' => GITHUBER_PLUGIN_URL . 'build/js/frontend-TEST.js' ),
			$this->enqueue_on_single_post()
		);
		$this->assertSame(
			array(
				'features'        => array( 'clipboard' => true ),
				'contentSelector' => '',
				'text'            => array(
					'copy'           => 'Copy',
					'copied'         => 'Copied',
					'copyError'      => 'Error',
					'copyLabel'      => 'Copy code',
					'copyErrorLabel' => 'Copy error',
				),
			),
			apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() )
		);
	}

	/**
	 * The configuration follows the options; the TOC is listed on single
	 * posts only; the link target only for `_blank`.
	 */
	public function test_configuration_follows_the_options() {
		update_option(
			'githuber_modules',
			array(
				'support_prism'       => 'yes',
				'prism_theme'         => 'okaidia',
				'prism_line_number'   => 'yes',
				'support_highlight'   => 'yes',
				'highlight_theme'     => 'github',
				'support_mermaid'     => 'yes',
				'support_toc'         => 'yes',
				'display_toc_in_post' => 'yes',
				'is_toc_widget'       => 'no',
				'support_katex'       => 'no',
			)
		);
		update_option( 'githuber_preferences', array( 'post_link_target_attribute' => '_self' ) );

		$this->enqueue_on_single_post();
		$features = apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() )['features'];

		$this->assertSame(
			array(
				'prism'     => array(
					'theme'       => 'okaidia',
					'lineNumbers' => true,
				),
				'highlight' => array( 'theme' => 'github' ),
				'mermaid'   => true,
				'toc'       => array(
					'post'   => true,
					'widget' => false,
				),
			),
			$features
		);

		$this->go_to( get_permalink( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertArrayNotHasKey( 'toc', apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() )['features'] );

		update_option( 'githuber_preferences', array( 'post_link_target_attribute' => '_blank' ) );
		$this->assertSame( '_blank', apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() )['features']['linkTarget'] );
	}

	/**
	 * The content selector comes from a filter.
	 */
	public function test_content_selector_filter() {
		update_option( 'githuber_modules', array( 'support_clipboard' => 'yes' ) );
		add_filter(
			'githuber_md_content_selector',
			static function () {
				return '.my-content';
			}
		);

		$this->enqueue_on_single_post();

		$this->assertSame( '.my-content', apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() )['contentSelector'] );
	}

	/**
	 * Without a build nothing is enqueued and administrators are told to
	 * build; other users see nothing.
	 */
	public function test_missing_build() {
		$this->entries = array();
		update_option( 'githuber_modules', array( 'support_clipboard' => 'yes' ) );

		$this->assertSame( array(), $this->enqueue_on_single_post() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'make assets', $this->admin_notices() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', $this->admin_notices() );
	}

	/**
	 * With a build, administrators see no notice.
	 */
	public function test_no_notice_with_a_build() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertSame( '', $this->admin_notices() );
	}

	/**
	 * Boot the front end, visit a single post and enqueue.
	 *
	 * @return array Queued script modules => source.
	 */
	private function enqueue_on_single_post() {
		$this->boot_plugin( false );
		$this->go_to( get_permalink( self::factory()->post->create() ) );
		do_action( 'wp_enqueue_scripts' );

		$modules = array();

		foreach ( wp_script_modules()->get_queue() as $id ) {
			$modules[ $id ] = wp_script_modules()->get_registered( $id )['src'];
		}

		return $modules;
	}

	/**
	 * Output of admin_notices after booting the plugin.
	 *
	 * @return string
	 */
	private function admin_notices() {
		$this->boot_plugin( false );

		ob_start();
		do_action( 'admin_notices' );
		return ob_get_clean();
	}
}
