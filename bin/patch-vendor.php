<?php
/**
 * Patch the bundled packages after Strauss has copied them.
 *
 * Parsedown 1.7.4 and ParsedownExtra 0.8.1 declare `array $Block = null`,
 * which PHP 8.4 reports as "Implicitly marking parameter $Block as nullable
 * is deprecated" each time the file is loaded. Neither package has a release
 * without it, so the parameter is made explicitly nullable here
 * (`?array`, valid since PHP 7.1). Each patch must match exactly as often as
 * expected: a package update that moves or fixes the code stops the build
 * instead of shipping half-patched.
 *
 * `make install` runs it after Strauss on the working tree, and
 * bin/build-dist.php on the release tree.
 *
 * Usage: php bin/patch-vendor.php [plugin directory]
 *
 * @package Githuber\Tools
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped -- A command-line tool, not WordPress code.

$githuber_root = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : dirname( __DIR__ );

// File => list of array( search, replacement, expected count ).
$githuber_patches = array(
	'vendor-prefixed/erusev/parsedown/Parsedown.php'             => array(
		array( 'protected function blockSetextHeader($Line, array $Block = null)', 'protected function blockSetextHeader($Line, ?array $Block = null)', 1 ),
		array( 'protected function blockTable($Line, array $Block = null)', 'protected function blockTable($Line, ?array $Block = null)', 1 ),
	),
	'vendor-prefixed/erusev/parsedown-extra/ParsedownExtra.php' => array(
		array( 'protected function blockSetextHeader($Line, array $Block = null)', 'protected function blockSetextHeader($Line, ?array $Block = null)', 1 ),
	),
);

$githuber_failed = false;

foreach ( $githuber_patches as $githuber_file => $githuber_edits ) {
	$githuber_path = $githuber_root . '/' . $githuber_file;
	$githuber_code = is_file( $githuber_path ) ? file_get_contents( $githuber_path ) : false;

	if ( false === $githuber_code ) {
		fwrite( STDERR, "patch-vendor: {$githuber_file} is missing: run Strauss first.\n" );
		$githuber_failed = true;
		continue;
	}

	foreach ( $githuber_edits as list( $githuber_search, $githuber_replace, $githuber_expected ) ) {
		// Already patched (a second run): nothing to do.
		if ( 0 === substr_count( $githuber_code, $githuber_search ) && $githuber_expected === substr_count( $githuber_code, $githuber_replace ) ) {
			continue;
		}

		$githuber_found = substr_count( $githuber_code, $githuber_search );

		if ( $githuber_expected !== $githuber_found ) {
			fwrite( STDERR, "patch-vendor: {$githuber_file}: expected {$githuber_expected} of `{$githuber_search}`, found {$githuber_found}.\n" );
			$githuber_failed = true;
			continue;
		}

		$githuber_code = str_replace( $githuber_search, $githuber_replace, $githuber_code );
	}

	file_put_contents( $githuber_path, $githuber_code );
}

exit( $githuber_failed ? 1 : 0 );
