<?php
/**
 * The front-end loader.
 *
 * @package Githuber
 */

namespace Githuber\Frontend;

use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the loader script module and its configuration.
 * The loader decides from the page which feature
 * chunks to import; PHP only says which features are on.
 */
final class Assets {

	/**
	 * Script module ID.
	 *
	 * @var string
	 */
	const MODULE_ID = '@githuber-md/frontend';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Entries of build/entries.php, loaded on first use.
	 *
	 * @var array|null
	 */
	private $entries;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Add the hooks.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'script_module_data_' . self::MODULE_ID, array( $this, 'module_data' ) );
		add_action( 'admin_notices', array( $this, 'missing_build_notice' ) );
	}

	/**
	 * `wp_enqueue_scripts`: the loader, when a feature is on and the build
	 * exists.
	 */
	public function enqueue() {
		$file = $this->entry_file( 'frontend' );

		if ( '' === $file || ! $this->features() ) {
			return;
		}

		wp_enqueue_script_module( self::MODULE_ID, GITHUBER_PLUGIN_URL . 'build/' . $file, array(), null );
	}

	/**
	 * `script_module_data_@githuber-md/frontend`: the loader configuration.
	 * WordPress prints it as JSON; it holds no markup.
	 *
	 * @param array $data Data from other filters.
	 * @return array
	 */
	public function module_data( $data ) {
		return array_merge( (array) $data, $this->config() );
	}

	/**
	 * The loader configuration.
	 *
	 * @return array
	 */
	public function config() {
		/**
		 * Filters the CSS selector of the element that holds the post
		 * content, for themes the loader does not find it in.
		 *
		 * @since 2.0.0
		 *
		 * @param string $selector Selector; '' to let the loader look.
		 */
		$selector = apply_filters( 'githuber_md_content_selector', '' );

		return array(
			'features'        => $this->features(),
			'contentSelector' => is_string( $selector ) ? $selector : '',
			'text'            => array(
				'copy'           => __( 'Copy', 'wp-githuber-md' ),
				'copied'         => __( 'Copied', 'wp-githuber-md' ),
				'copyError'      => __( 'Error', 'wp-githuber-md' ),
				'copyLabel'      => __( 'Copy code', 'wp-githuber-md' ),
				'copyErrorLabel' => __( 'Copy error', 'wp-githuber-md' ),
			),
		);
	}

	/**
	 * Enabled features and their options. Only enabled features are listed.
	 *
	 * @return array
	 */
	public function features() {
		$features = array();

		if ( $this->module_on( 'prism' ) ) {
			$features['prism'] = array(
				'theme'       => (string) $this->settings->get( 'prism_theme', 'githuber_modules' ),
				'lineNumbers' => $this->settings->is_yes( 'prism_line_number', 'githuber_modules' ),
			);
		}

		if ( $this->module_on( 'highlight' ) ) {
			$features['highlight'] = array(
				'theme' => (string) $this->settings->get( 'highlight_theme', 'githuber_modules' ),
			);
		}

		$switches = array(
			'katex'     => 'katex',
			'mathjax'   => 'mathjax',
			'mermaid'   => 'mermaid',
			'flowchart' => 'flowchart',
			'sequence'  => 'sequence_diagram',
			'clipboard' => 'clipboard',
			'emoji'     => 'emojify',
		);

		foreach ( $switches as $feature => $module ) {
			if ( $this->module_on( $module ) ) {
				$features[ $feature ] = true;
			}
		}

		// The TOC is filled on single posts only, as in 1.x.
		if ( $this->module_on( 'toc' ) && is_single() ) {
			$features['toc'] = array(
				'post'   => $this->settings->is_yes( 'display_toc_in_post', 'githuber_modules' ),
				'widget' => $this->settings->is_yes( 'is_toc_widget', 'githuber_modules' ),
			);
		}

		if ( '_blank' === $this->settings->get( 'post_link_target_attribute', 'githuber_preferences' ) ) {
			$features['linkTarget'] = '_blank';
		}

		return $features;
	}

	/**
	 * `admin_notices`: tell administrators when the build is missing.
	 */
	public function missing_build_notice() {
		if ( '' !== $this->entry_file( 'frontend' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'WP Githuber MD: the front-end build is missing. Run `make assets` (or `npm run build`) in the plugin folder.', 'wp-githuber-md' )
		);
	}

	/**
	 * File of a build entry, relative to build/.
	 *
	 * @param string $name Entry name.
	 * @return string '' when the entry or the build is missing.
	 */
	public function entry_file( $name ) {
		$entries = $this->entries();

		return isset( $entries[ $name ]['file'] ) ? (string) $entries[ $name ]['file'] : '';
	}

	/**
	 * Stylesheets of a build entry, relative to build/.
	 *
	 * @param string $name Entry name.
	 * @return string[]
	 */
	public function entry_css( $name ) {
		$entries = $this->entries();

		return isset( $entries[ $name ]['css'] ) ? array_values( array_map( 'strval', (array) $entries[ $name ]['css'] ) ) : array();
	}

	/**
	 * Build entries from build/entries.php, through a filter.
	 *
	 * @return array
	 */
	private function entries() {
		if ( null === $this->entries ) {
			$file    = GITHUBER_PLUGIN_DIR . 'build/entries.php';
			$entries = is_readable( $file ) ? require $file : array();

			/**
			 * Filters the build entries (entry name => file and stylesheets).
			 * Tests use it to pin the file names.
			 *
			 * @since 2.0.0
			 *
			 * @param array $entries Entries from build/entries.php.
			 */
			$this->entries = (array) apply_filters( 'githuber_md_asset_entries', is_array( $entries ) ? $entries : array() );
		}

		return $this->entries;
	}

	/**
	 * Whether `support_<module>` is exactly 'yes'.
	 *
	 * @param string $module Module name.
	 * @return bool
	 */
	private function module_on( $module ) {
		return $this->settings->is_yes( "support_{$module}", 'githuber_modules' );
	}
}
