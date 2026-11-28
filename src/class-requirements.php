<?php
/**
 * Environment checks.
 *
 * @package Githuber
 */

namespace Githuber;

defined( 'ABSPATH' ) || exit;

/**
 * Checks PHP and WordPress versions, and the DOM extension that Markdown
 * Extra needs, and shows admin notices for what is missing.
 *
 * The facts are passed in so tests can check every condition; the defaults
 * read the running environment. This file is parsed before the version
 * check, so it uses PHP 5.6 syntax only.
 */
final class Requirements {

	/**
	 * Minimum PHP version.
	 *
	 * @var string
	 */
	const MIN_PHP = '7.4';

	/**
	 * Minimum WordPress version.
	 *
	 * @var string
	 */
	const MIN_WP = '6.7';

	/**
	 * PHP version of the site.
	 *
	 * @var string
	 */
	private $php_version;

	/**
	 * WordPress version of the site.
	 *
	 * @var string
	 */
	private $wp_version;

	/**
	 * Whether DOMDocument is available.
	 *
	 * @var bool
	 */
	private $has_dom;

	/**
	 * Set the facts to check.
	 *
	 * @param string|null $php_version PHP version; null for the running one.
	 * @param string|null $wp_version  WordPress version; null for the running one.
	 * @param bool|null   $has_dom     Whether DOMDocument exists; null to check.
	 */
	public function __construct( $php_version = null, $wp_version = null, $has_dom = null ) {
		$this->php_version = null === $php_version ? PHP_VERSION : $php_version;
		$this->wp_version  = null === $wp_version ? $GLOBALS['wp_version'] : $wp_version;
		$this->has_dom     = null === $has_dom ? class_exists( 'DOMDocument' ) : $has_dom;
	}

	/**
	 * Whether PHP and WordPress are new enough for the plugin to load.
	 *
	 * @return bool
	 */
	public function is_met() {
		return version_compare( $this->php_version, self::MIN_PHP, '>=' ) && version_compare( $this->wp_version, self::MIN_WP, '>=' );
	}

	/**
	 * Notices to show, as HTML.
	 *
	 * @param Settings $settings Plugin settings.
	 * @return string[]
	 */
	public function notices( Settings $settings ) {
		$notices = array();

		if ( ! $this->is_met() ) {
			$notices[] = View::render(
				'message/php-version-warning',
				array(
					'php_version'      => self::MIN_PHP,
					'wp_version'       => self::MIN_WP,
					'site_php_version' => $this->php_version,
					'site_wp_version'  => $this->wp_version,
				)
			);
		}

		if ( ! $this->has_dom && $settings->is_yes( 'support_mardown_extra', 'githuber_extensions' ) ) {
			$notices[] = View::render( 'message/php-libxml-warning' );
		}

		return $notices;
	}

	/**
	 * Print the notices on admin_notices in admin requests.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function register_notices( Settings $settings ) {
		if ( ! is_admin() ) {
			return;
		}

		$notices = $this->notices( $settings );

		if ( ! $notices ) {
			return;
		}

		add_action(
			'admin_notices',
			function () use ( $notices ) {
				echo implode( '', $notices ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the templates.
			}
		);
	}
}
