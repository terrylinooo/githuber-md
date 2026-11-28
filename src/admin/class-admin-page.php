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
			'logoUrl'  => GITHUBER_PLUGIN_URL . 'assets/images/icon.svg',
			'locale'   => determine_locale(),
			'texts'    => $texts->fields(),
			'notes'    => $texts->notes(),
			'state'    => ( new Settings_Controller( $this->settings ) )->state(),
		);
	}

	/**
	 * The menu icon: the plugin mark (assets/images/icon.svg) in one colour,
	 * as an SVG data URI; WordPress recolours it to the admin colour scheme.
	 *
	 * @return string
	 */
	public static function icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1009 1009" width="20" height="20"><path fill="black" transform="matrix(1 0 0 -1 0 1009)" d="M204 1007 c-23 -1 -37 -3 -56 -8 -73 -22 -126 -79 -143 -156 l-2 -12 -1 -317 c0 -335 0 -325 5 -347 19 -88 93 -158 175 -165 5 0 153 0 329 0 l319 1 11 2 c84 16 148 83 165 174 1 8 1 32 1 322 0 196 0 316 -1 323 -9 90 -76 162 -167 180 -12 2 -18 2 -43 3 -36 1 -563 1 -592 0z m361 -126 c89 -8 158 -40 217 -100 15 -16 37 -44 37 -47 0 0 -13 -12 -29 -25 -16 -14 -42 -35 -57 -48 -16 -13 -29 -25 -31 -25 -4 -2 -6 0 -16 11 -47 56 -97 81 -164 81 -64 1 -119 -23 -164 -70 -57 -58 -78 -140 -57 -222 18 -72 70 -129 140 -153 54 -19 119 -17 169 6 5 2 8 3 10 3 1 -1 11 -11 21 -22 11 -12 22 -24 25 -27 33 -35 50 -56 50 -59 0 -4 -3 -6 -17 -15 -46 -29 -111 -49 -169 -51 -6 -1 -15 -1 -20 -2 -10 0 -40 2 -55 4 -106 13 -203 72 -267 162 -67 94 -87 226 -50 340 33 100 103 177 201 221 47 22 102 36 150 39 15 1 61 1 76 -1z m270 -331 l4 -3 -1 -84 0 -85 27 0 28 0 2 -3 c6 -5 4 -8 -7 -22 -54 -62 -113 -127 -118 -132 -2 -1 -7 -1 -10 0 -2 2 -61 65 -78 85 -7 7 -21 23 -31 34 -25 28 -25 29 -19 35 l3 3 29 0 29 0 0 29 0 28 -101 0 c-110 0 -105 0 -108 6 -1 2 -1 17 -1 54 1 57 0 55 7 57 1 1 78 1 172 1 l170 0 3 -3z"/></svg>';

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
