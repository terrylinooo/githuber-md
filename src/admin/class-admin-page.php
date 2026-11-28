<?php
/**
 * The plugin's admin pages: Dashboard and Settings.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Frontend\Assets;
use Githuber\Rest\Settings_Controller;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The top-level "Githuber MD" menu (docs/architecture.md P6, D2) with two
 * pages, Dashboard and Settings, both rendered by one React app (the `admin`
 * build) into `#githuber-md-admin`. Settings are read and saved through
 * `githuber-md/v1/settings` (Settings_Controller); the four option groups
 * stay registered so every update_option() in an admin request runs the
 * sanitiser. Also the "Settings" link on the plugins screen and the two
 * links in the plugin's row.
 */
final class Admin_Page {

	/**
	 * Slug of the menu and of the Dashboard page, and of the 1.x/2.0
	 * settings page under Settings, which redirects here.
	 *
	 * @var string
	 */
	const SLUG = 'githuber-md';

	/**
	 * Slug of the Settings page.
	 *
	 * @var string
	 */
	const SETTINGS_SLUG = 'githuber-md-settings';

	/**
	 * Capability to open the pages and save the settings.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Handle of the app's script and style.
	 *
	 * @var string
	 */
	const HANDLE = 'githuber-md-admin';

	/**
	 * Hook suffixes of the two pages.
	 *
	 * @var string[]
	 */
	const SCREENS = array( 'toplevel_page_githuber-md', 'githuber-md_page_githuber-md-settings' );

	/**
	 * Plugin repository.
	 *
	 * @var string
	 */
	const REPOSITORY = 'https://github.com/terrylinooo/githuber-md';

	/**
	 * Menu position: right after Airygen SEO (58) when both are installed.
	 *
	 * @var int
	 */
	const POSITION = 59;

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
		add_action( 'admin_menu', array( $this, 'add_pages' ) );
		add_action( 'admin_menu', array( $this, 'redirect_old_address' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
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
	 * `admin_menu`: the top-level menu with Dashboard and Settings.
	 */
	public function add_pages() {
		add_menu_page(
			__( 'Githuber MD', 'wp-githuber-md' ),
			__( 'Githuber MD', 'wp-githuber-md' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' ),
			self::icon(),
			self::POSITION
		);

		add_submenu_page( self::SLUG, __( 'Dashboard', 'wp-githuber-md' ), __( 'Dashboard', 'wp-githuber-md' ), self::CAPABILITY, self::SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Settings', 'wp-githuber-md' ), __( 'Settings', 'wp-githuber-md' ), self::CAPABILITY, self::SETTINGS_SLUG, array( $this, 'render' ) );
	}

	/**
	 * `admin_menu`, late: the old address `options-general.php?page=githuber-md`
	 * (bookmarks, links of 1.x and 2.0) goes to the dashboard. It runs here
	 * because core refuses an unregistered page before admin_init.
	 */
	public function redirect_old_address() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A redirect, nothing is changed.
		if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		wp_safe_redirect( self::url( 'dashboard' ) );
		exit;
	}

	/**
	 * Address of a page.
	 *
	 * @param string $page `dashboard` or `settings`.
	 * @return string
	 */
	public static function url( $page ) {
		return admin_url( 'admin.php?page=' . ( 'settings' === $page ? self::SETTINGS_SLUG : self::SLUG ) );
	}

	/**
	 * `admin_enqueue_scripts`: the app's script and style, on the two pages
	 * only.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, self::SCREENS, true ) ) {
			return;
		}

		$file = $this->assets->entry_file( 'admin' );

		if ( '' === $file ) {
			return;
		}

		wp_enqueue_script( self::HANDLE, GITHUBER_PLUGIN_URL . 'build/' . $file, array( 'wp-element', 'wp-i18n', 'wp-api-fetch', 'wp-a11y' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The file name carries a content hash.
		wp_set_script_translations( self::HANDLE, 'wp-githuber-md', GITHUBER_PLUGIN_DIR . 'languages' );
		wp_add_inline_script( self::HANDLE, $this->config_script( self::SETTINGS_SCREEN === $hook_suffix ? 'settings' : 'dashboard' ), 'before' );

		foreach ( $this->assets->entry_css( 'admin' ) as $index => $css ) {
			wp_enqueue_style( self::HANDLE . '-' . $index, GITHUBER_PLUGIN_URL . 'build/' . $css, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Hashed file name.
		}

		add_filter( 'wp_script_attributes', array( $this, 'script_attributes' ) );
	}

	/**
	 * Hook suffix of the Settings page.
	 *
	 * @var string
	 */
	const SETTINGS_SCREEN = 'githuber-md_page_githuber-md-settings';

	/**
	 * `wp_script_attributes`: the app is an ES module.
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
	 * `admin_body_class`: the full-width layout of the two pages.
	 *
	 * @param string $classes Body classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && in_array( $screen->id, self::SCREENS, true ) ) {
			$classes .= ' githuber-md-admin-screen';
		}

		return $classes;
	}

	/**
	 * The page: the app's root element.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'wp-githuber-md' ), 403 );
		}

		printf(
			'<div class="wrap githuber-md-wrap"><h1 class="screen-reader-text">%s</h1><div id="githuber-md-admin" class="githuber-md-admin-root" data-locale="%s"></div></div>',
			esc_html__( 'Githuber MD', 'wp-githuber-md' ),
			esc_attr( determine_locale() )
		);
	}

	/**
	 * The inline script that hands the configuration to the app. The JSON
	 * flags escape `<`, `>`, `&` and quotes, so no value can end the script
	 * element.
	 *
	 * @param string $page `dashboard` or `settings`.
	 * @return string
	 */
	public function config_script( $page ) {
		$json = wp_json_encode( $this->config( $page ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES );

		return 'window.githuberMdAdminConfig = ' . $json . ';';
	}

	/**
	 * The app's configuration: where it is, the field texts, and the
	 * settings as the REST route returns them (so the first paint needs no
	 * request).
	 *
	 * @param string $page `dashboard` or `settings`.
	 * @return array
	 */
	public function config( $page ) {
		$texts = new Settings_Texts();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: the tab to open.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return array(
			'page'     => 'settings' === $page ? 'settings' : 'dashboard',
			'tab'      => $tab,
			'restPath' => '/' . Settings_Controller::ROUTE_NAMESPACE . '/settings',
			'urls'     => array(
				'dashboard'  => self::url( 'dashboard' ),
				'settings'   => self::url( 'settings' ),
				'repository' => self::REPOSITORY,
				'issues'     => self::REPOSITORY . '/issues',
			),
			'version'  => GITHUBER_PLUGIN_VERSION,
			'logoUrl'  => GITHUBER_PLUGIN_URL . 'assets/images/logo.png',
			'locale'   => determine_locale(),
			'texts'    => $texts->fields(),
			'notes'    => $texts->notes(),
			'state'    => ( new Settings_Controller( $this->settings ) )->state(),
		);
	}

	/**
	 * The menu icon: the Markdown mark, as an SVG data URI.
	 *
	 * @return string
	 */
	public static function icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 208 128" width="20" height="20"><path fill="black" d="M15 10h178c8 0 15 7 15 15v78c0 8-7 15-15 15H15c-8 0-15-7-15-15V25c0-8 7-15 15-15zm15 83h20V58l15 19 15-19v35h20V35H80L65 54 50 35H30zm134 0 30-33h-20V35h-20v25h-20z"/></svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A static SVG for the menu icon.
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
				esc_url( self::url( 'settings' ) ),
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
