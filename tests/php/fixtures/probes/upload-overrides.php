<?php
/**
 * Probe: the upload overrides of Media_Library_Uploader with only the
 * constants named on the command line defined.
 *
 * Runs without WordPress and without probes/bootstrap.php, because the test
 * configuration defines WP_TESTS_DOMAIN.
 *
 * @package Githuber\Tests
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core and test constants.
define( 'ABSPATH', __DIR__ . '/' );

$githuber_constants = array_slice( $argv, 1 );

if ( in_array( 'DIR_TESTDATA', $githuber_constants, true ) ) {
	define( 'DIR_TESTDATA', __DIR__ );
}

if ( in_array( 'WP_TESTS_DOMAIN', $githuber_constants, true ) ) {
	define( 'WP_TESTS_DOMAIN', 'example.org' );
}
// phpcs:enable

$githuber_src = dirname( __DIR__, 4 ) . '/src/uploads/';

require $githuber_src . 'interface-image-uploader.php';
require $githuber_src . 'class-media-library-uploader.php';

echo "\nGITHUBER_PROBE " . json_encode( Githuber\Uploads\Media_Library_Uploader::overrides() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.json_encode_json_encode -- JSON for the test, without WordPress.
