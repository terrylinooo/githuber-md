<?php
/**
 * Template renderer.
 *
 * @package Githuber
 */

namespace Githuber;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a template from src/views. Templates read their values from the
 * array `$args`.
 */
final class View {

	/**
	 * Render a template to a string.
	 *
	 * @param string $template Path under src/views without `.php`.
	 * @param array  $args     Values for the template.
	 * @return string
	 */
	public static function render( $template, array $args = array() ) {
		ob_start();
		self::load( __DIR__ . '/views/' . $template . '.php', $args );

		return (string) ob_get_clean();
	}

	/**
	 * Include a template with only $args in scope.
	 *
	 * @param string $file Template file.
	 * @param array  $args Values for the template.
	 */
	private static function load( $file, array $args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $args is read by the template.
		require $file;
	}
}
