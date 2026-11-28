<?php
/**
 * The admin pages: Dashboard and Settings.
 *
 * @package Githuber\Tests
 */

use Githuber\Admin\Admin_Page;
use Githuber\Frontend\Assets;
use Githuber\Settings;

/**
 * Covers docs/architecture.md P6, D2 and D6: the menu, the redirect of the
 * old address, the assets on the two screens only (never on the edit
 * screen), the inline configuration and the plugin row links.
 */
class Test_Admin_Page extends Githuber_Test_Case {

	/**
	 * Fresh registries.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		add_filter(
			'githuber_md_asset_entries',
			static function () {
				return array(
					'editor' => array(
						'file' => 'js/editor-test.js',
						'css'  => array( 'assets/editor-test.css' ),
					),
					'admin'  => array(
						'file' => 'js/admin-test.js',
						'css'  => array( 'assets/admin-test.css' ),
					),
				);
			}
		);
	}

	/**
	 * Undo menus, settings, screen.
	 */
	public function tear_down() {
		foreach ( Settings::GROUPS as $group ) {
			unregister_setting( $group, $group );
		}

		$GLOBALS['menu']              = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['submenu']           = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_registered_pages'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_parent_pages']     = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_scripts']        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']         = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['post']              = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * A page object.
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
	 * Top-level menu with Dashboard and Settings, manage_options only.
	 */
	public function test_menu() {
		$this->log_in( 'administrator' );
		$this->page()->add_pages();

		$this->assertSame( admin_url( 'admin.php?page=githuber-md' ), menu_page_url( 'githuber-md', false ) );
		$this->assertSame( admin_url( 'admin.php?page=githuber-md-settings' ), menu_page_url( 'githuber-md-settings', false ) );
		$this->assertArrayHasKey( 'toplevel_page_githuber-md', $GLOBALS['_registered_pages'] );
		$this->assertArrayHasKey( 'githuber-md_page_githuber-md-settings', $GLOBALS['_registered_pages'] );
		$this->assertSame( array( 'githuber-md', 'githuber-md-settings' ), array_column( $GLOBALS['submenu']['githuber-md'], 2 ) );

		$top = array_values( array_filter( $GLOBALS['menu'], static fn ( $item ) => 'githuber-md' === $item[2] ) )[0];
		$this->assertSame( 'manage_options', $top[1] );
		$this->assertStringStartsWith( 'data:image/svg+xml;base64,', $top[6] );
		$this->assertArrayHasKey( Admin_Page::POSITION, $GLOBALS['menu'] );

		$GLOBALS['menu']              = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['_registered_pages'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		foreach ( array( 'editor', 'author', 'subscriber' ) as $role ) {
			$this->log_in( $role );
			$this->page()->add_pages();

			// Core lists the top-level item for everyone and hides it by its
			// capability; the submenu is not registered at all.
			$this->assertArrayNotHasKey( 'githuber-md_page_githuber-md-settings', $GLOBALS['_registered_pages'], $role );
			$this->assertFalse( current_user_can( Admin_Page::CAPABILITY ), $role );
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
	 * The page prints only the app's root.
	 */
	public function test_render() {
		$this->log_in( 'administrator' );

		ob_start();
		$this->page()->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<div id="githuber-md-admin" class="githuber-md-admin-root" data-locale="en_US"></div>', $html );
		$this->assertStringNotContainsString( '<form', $html );
	}

	/**
	 * The old address redirects to the dashboard; other pages do not.
	 */
	public function test_old_address_redirects() {
		global $pagenow;

		$this->log_in( 'administrator' );
		$target = null;

		add_filter(
			'wp_redirect',
			static function ( $location ) use ( &$target ) {
				$target = $location;
				throw new RuntimeException( 'redirected' );
			}
		);

		$pagenow = 'options-general.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->set_request( array( 'page' => 'other' ) );
		$this->page()->redirect_old_address();
		$this->assertNull( $target );

		$this->set_request( array( 'page' => 'githuber-md' ) );

		try {
			$this->page()->redirect_old_address();
		} catch ( RuntimeException $exception ) {
			unset( $exception );
		}

		$this->assertSame( admin_url( 'admin.php?page=githuber-md' ), $target );
		$pagenow = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * The app on its two screens only; a module script with wp-element and
	 * friends; translations set.
	 */
	public function test_assets_on_the_two_screens_only() {
		$this->log_in( 'administrator' );
		$page = $this->page();

		foreach ( array( 'index.php', 'options-general.php', 'post.php', 'edit.php' ) as $hook ) {
			$page->enqueue( $hook );
			$this->assertFalse( wp_script_is( Admin_Page::HANDLE, 'enqueued' ), $hook );
			$this->assertFalse( wp_style_is( Admin_Page::HANDLE . '-0', 'enqueued' ), $hook );
		}

		foreach ( Admin_Page::SCREENS as $hook ) {
			$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$GLOBALS['wp_styles']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

			$page->enqueue( $hook );

			$this->assertTrue( wp_script_is( Admin_Page::HANDLE, 'enqueued' ), $hook );
			$script = wp_scripts()->registered[ Admin_Page::HANDLE ];
			$this->assertSame( GITHUBER_PLUGIN_URL . 'build/js/admin-test.js', $script->src );
			$this->assertSame( array( 'wp-element', 'wp-i18n', 'wp-api-fetch', 'wp-a11y' ), $script->deps );
			$this->assertSame( 'wp-githuber-md', $script->textdomain );
			$this->assertTrue( wp_style_is( Admin_Page::HANDLE . '-0', 'enqueued' ), $hook );
		}

		$this->assertSame(
			array(
				'id'   => Admin_Page::HANDLE . '-js',
				'type' => 'module',
			),
			$page->script_attributes( array( 'id' => Admin_Page::HANDLE . '-js' ) )
		);
		$this->assertSame( array( 'id' => 'other-js' ), $page->script_attributes( array( 'id' => 'other-js' ) ) );
	}

	/**
	 * The edit screen never gets the admin app, so its Tailwind cannot reach
	 * the CodeMirror editor (D6).
	 */
	public function test_edit_screen_has_no_admin_app() {
		$this->log_in( 'administrator' );
		$post_id = self::factory()->post->create();

		$this->set_request(
			array(
				'post'   => $post_id,
				'action' => 'edit',
			)
		);
		$this->boot_plugin( true );
		set_current_screen( 'post' );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'admin_enqueue_scripts', 'post.php' );

		$this->assertTrue( wp_script_is( 'githuber-md-editor', 'enqueued' ) );
		$this->assertFalse( wp_script_is( Admin_Page::HANDLE, 'enqueued' ) );

		foreach ( wp_styles()->queue as $handle ) {
			$this->assertStringNotContainsString( 'admin-test', (string) wp_styles()->registered[ $handle ]->src, $handle );
		}
	}

	/**
	 * The inline configuration is valid JSON that no value can break out
	 * of, and carries the texts and the state.
	 */
	public function test_config_script() {
		$this->log_in( 'administrator' );
		update_option( 'githuber_modules', array( 'imgur_client_id' => '</script><script>alert(1)</script>' ) );

		$script = $this->page()->config_script( 'settings' );

		$this->assertStringStartsWith( 'window.githuberMdAdminConfig = ', $script );
		$this->assertStringNotContainsString( '</script>', $script );
		$this->assertStringNotContainsString( '<', $script );

		$config = json_decode( substr( $script, strlen( 'window.githuberMdAdminConfig = ' ), -1 ), true );

		$this->assertSame( 'settings', $config['page'] );
		$this->assertSame( '/githuber-md/v1/settings', $config['restPath'] );
		$this->assertSame( GITHUBER_PLUGIN_VERSION, $config['version'] );
		$this->assertSame( '</script><script>alert(1)</script>', $config['state']['values']['githuber_modules']['imgur_client_id'] );
		$this->assertSame( 'Live Preview', $config['texts']['githuber_markdown']['editor_live_preview']['label'] );
		$this->assertSame( admin_url( 'admin.php?page=githuber-md-settings' ), $config['urls']['settings'] );

		// Every schema key has its texts.
		foreach ( Settings::schema() as $group => $fields ) {
			foreach ( array_keys( $fields ) as $key ) {
				$this->assertNotSame( '', $config['texts'][ $group ][ $key ]['label'], "{$group}[{$key}]" );
			}
		}
	}

	/**
	 * Descriptions keep only the allowed markup.
	 */
	public function test_descriptions_are_filtered() {
		$texts = ( new Githuber\Admin\Settings_Texts() )->fields();

		$this->assertStringContainsString( '<u>imgur.com</u>', $texts['githuber_modules']['imgur_client_id']['desc'] );

		foreach ( $texts as $fields ) {
			foreach ( $fields as $text ) {
				$this->assertSame( wp_kses( $text['desc'], Githuber\Admin\Settings_Texts::allowed_html() ), $text['desc'] );
			}
		}
	}

	/**
	 * Body class on the two screens only.
	 */
	public function test_body_class() {
		set_current_screen( 'toplevel_page_githuber-md' );
		$this->assertSame( 'x githuber-md-admin-screen', $this->page()->body_class( 'x' ) );

		set_current_screen( 'dashboard' );
		$this->assertSame( 'x', $this->page()->body_class( 'x' ) );
	}

	/**
	 * The plugin row: "Settings" for administrators (to the new page), the
	 * two project links for users who may install plugins.
	 */
	public function test_plugin_links() {
		$page = $this->page();

		$this->log_in( 'administrator' );
		$this->assertSame(
			array( 'x', '<a href="' . esc_url( admin_url( 'admin.php?page=githuber-md-settings' ) ) . '">Settings</a>' ),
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
	 * The admin wiring adds the hooks.
	 */
	public function test_admin_registers_the_page() {
		$this->log_in( 'administrator' );
		$this->boot_plugin( true );

		$this->assertContains( 'register_settings@10', $this->plugin_callbacks( 'admin_init' ) );
		$this->assertContains( 'add_pages@10', $this->plugin_callbacks( 'admin_menu' ) );
		$this->assertContains( 'redirect_old_address@999', $this->plugin_callbacks( 'admin_menu' ) );
		$this->assertContains( 'action_links@10', $this->plugin_callbacks( 'plugin_action_links_' . GITHUBER_PLUGIN_NAME ) );
		$this->assertContains( 'row_meta@10', $this->plugin_callbacks( 'plugin_row_meta' ) );
	}
}
