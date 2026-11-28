<?php
/**
 * Global functions kept for themes and snippets.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'githuber_get_option' ) ) {
	/**
	 * Get the value of a settings field.
	 *
	 * Returns the stored value, else $default; it never applies a settings
	 * page default (docs/architecture.md F3).
	 *
	 * @param string $option  Settings field name.
	 * @param string $section The option group the field belongs to.
	 * @param mixed  $default Value returned when the field was never saved.
	 * @return mixed
	 */
	function githuber_get_option( $option, $section, $default = '' ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound -- Public signature since 1.0.
		// Settings holds no state; one instance serves every call.
		static $settings = null;

		if ( null === $settings ) {
			$settings = new Githuber\Settings();
		}

		return $settings->get( $option, $section, $default );
	}
}
