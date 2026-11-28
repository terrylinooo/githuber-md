<?php
/**
 * Class autoloader.
 *
 * @package Githuber
 */

namespace Githuber;

defined( 'ABSPATH' ) || exit;

/**
 * Loads `Githuber\Words_With_Underscores` classes from WPCS file names:
 * `Githuber\Post\Save_Handler` is `src/post/class-save-handler.php`, a trait
 * is `trait-*.php`, an interface `interface-*.php`.
 */
final class Autoloader {

	/**
	 * Register the loader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class of the plugin.
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, __NAMESPACE__ . '\\' ) ) {
			return;
		}

		// A class name only ever holds these characters; anything else (such
		// as "..") must not become part of a path.
		if ( ! preg_match( '/^[A-Za-z0-9_\\\\]+$/', $class_name ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) );
		$name  = str_replace( '_', '-', strtolower( array_pop( $parts ) ) );
		$dir   = __DIR__ . '/' . ( $parts ? strtolower( implode( '/', $parts ) ) . '/' : '' );

		foreach ( array( 'class', 'trait', 'interface' ) as $prefix ) {
			$file = "{$dir}{$prefix}-{$name}.php";

			if ( is_readable( $file ) ) {
				require $file;
				return;
			}
		}
	}
}
