<?php
/**
 * Check the release zip's contents: what
 * must be in it, what must not, and its size.
 *
 * Usage: php bin/check-dist.php dist/wp-githuber-md-<version>.zip
 *
 * @package Githuber\Tools
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A command-line tool, not WordPress code; ZipArchive::$numFiles is PHP's name.

$githuber_zip = isset( $argv[1] ) ? $argv[1] : '';

$githuber_archive = new ZipArchive();
if ( '' === $githuber_zip || true !== $githuber_archive->open( $githuber_zip ) ) {
	fwrite( STDERR, "Usage: php bin/check-dist.php <zip>\n" );
	exit( 1 );
}

$githuber_names = array();
for ( $githuber_i = 0; $githuber_i < $githuber_archive->numFiles; $githuber_i++ ) {
	$githuber_names[] = $githuber_archive->getNameIndex( $githuber_i );
}

$githuber_errors = array();

// One top-level directory.
$githuber_tops = array_unique(
	array_map(
		static function ( $name ) {
			return strtok( $name, '/' );
		},
		$githuber_names
	)
);
if ( array( 'wp-githuber-md' ) !== array_values( $githuber_tops ) ) {
	$githuber_errors[] = 'Top-level entries: ' . implode( ', ', $githuber_tops );
}

$githuber_paths = array_map(
	static function ( $name ) {
		return substr( $name, strlen( 'wp-githuber-md/' ) );
	},
	$githuber_names
);

// Must be there: files, and directories (a prefix with at least one file).
$githuber_required = array( 'githuber-md.php', 'uninstall.php', 'README.txt', 'LICENSE', 'src/', 'build/entries.php', 'build/js/', 'languages/', 'assets/images/icon.svg', 'vendor-prefixed/autoload.php', 'vendor-prefixed/composer/', 'vendor-prefixed/erusev/parsedown/Parsedown.php', 'vendor-prefixed/erusev/parsedown-extra/ParsedownExtra.php', 'vendor-prefixed/league/html-to-markdown/' );

foreach ( $githuber_required as $githuber_want ) {
	$githuber_found = false;
	foreach ( $githuber_paths as $githuber_path ) {
		if ( $githuber_path === $githuber_want || ( '/' === substr( $githuber_want, -1 ) && 0 === strpos( $githuber_path, $githuber_want ) ) ) {
			$githuber_found = true;
			break;
		}
	}
	if ( ! $githuber_found ) {
		$githuber_errors[] = "Missing: {$githuber_want}";
	}
}

// Only these may sit at the top of the plugin directory, so a new
// development file in the repository root fails here until .distignore
// lists it.
$githuber_top_allowed = array( 'githuber-md.php', 'uninstall.php', 'README.txt', 'LICENSE', 'src', 'build', 'languages', 'assets', 'vendor-prefixed' );

foreach ( $githuber_paths as $githuber_path ) {
	if ( '' !== $githuber_path && ! in_array( strtok( $githuber_path, '/' ), $githuber_top_allowed, true ) ) {
		$githuber_errors[] = "Not allowed at the top level: {$githuber_path}";
	}
}

// Must not be there.
$githuber_vendor_allowed  = array( 'autoload.php', 'composer', 'erusev', 'league' );
$githuber_package_allowed = array( 'erusev/parsedown', 'erusev/parsedown-extra', 'league/html-to-markdown' );
$githuber_top_denied      = array( 'tests', 'resources', 'node_modules', 'docs', 'bin', 'docker', 'dist', 'scratchpad', 'test-results', 'playwright-report' );

foreach ( $githuber_paths as $githuber_path ) {
	$githuber_parts = explode( '/', $githuber_path );

	if ( in_array( $githuber_parts[0], $githuber_top_denied, true ) ) {
		$githuber_errors[] = "Not allowed: {$githuber_path}";
	}

	foreach ( $githuber_parts as $githuber_part ) {
		if ( '' !== $githuber_part && '.' === $githuber_part[0] ) {
			$githuber_errors[] = "Dotfile: {$githuber_path}";
			break;
		}
	}

	if ( 0 === strpos( $githuber_path, 'assets/images/readme/' ) ) {
		$githuber_errors[] = "README image in the zip: {$githuber_path}";
	}

	if ( preg_match( '/\.map$/', $githuber_path ) || in_array( $githuber_path, array( 'README.md', 'composer.json', 'composer.lock', 'package.json', 'Makefile' ), true ) ) {
		$githuber_errors[] = "Not allowed: {$githuber_path}";
	}

	// A package ships only its PHP code and licence (bin/build-dist.php).
	if ( 'vendor-prefixed' === $githuber_parts[0] && isset( $githuber_parts[3] ) && in_array( $githuber_parts[1], array( 'erusev', 'league' ), true ) ) {
		$githuber_file = end( $githuber_parts );
		$githuber_dirs = array_map( 'strtolower', array_slice( $githuber_parts, 3, -1 ) );

		if ( array_intersect( $githuber_dirs, array( 'test', 'tests', 'bin', 'doc', 'docs', 'example', 'examples' ) ) || ! preg_match( '/^(?:.+\.php|LICEN[CS]E(?:\.(?:txt|md))?)$/i', $githuber_file ) ) {
			$githuber_errors[] = "Package file that does not run: {$githuber_path}";
		}
	}

	if ( 'vendor-prefixed' === $githuber_parts[0] && isset( $githuber_parts[1] ) ) {
		if ( ! in_array( $githuber_parts[1], $githuber_vendor_allowed, true ) ) {
			$githuber_errors[] = "Vendor package not allowed: {$githuber_path}";
		} elseif ( in_array( $githuber_parts[1], array( 'erusev', 'league' ), true ) && isset( $githuber_parts[2] ) && ! in_array( $githuber_parts[1] . '/' . $githuber_parts[2], $githuber_package_allowed, true ) ) {
			$githuber_errors[] = "Vendor package not allowed: {$githuber_path}";
		}
	}
}

// Every class of the bundled packages carries the plugin's prefix (Strauss),
// so none can clash with another plugin's copy of the same library: a
// namespace under Githuber\Vendor\, a global class starting Githuber_, and
// no reference left to an unprefixed League\ name.
foreach ( $githuber_names as $githuber_name ) {
	if ( ! preg_match( '#^wp-githuber-md/vendor-prefixed/(?:erusev|league)/.+\.php$#', $githuber_name ) ) {
		continue;
	}

	$githuber_code = (string) $githuber_archive->getFromName( $githuber_name );
	$githuber_path = substr( $githuber_name, strlen( 'wp-githuber-md/' ) );

	if ( preg_match( '/^namespace\s+([^;\s]+)/m', $githuber_code, $githuber_match ) ) {
		if ( 0 !== strpos( $githuber_match[1], 'Githuber\\Vendor\\' ) ) {
			$githuber_errors[] = "Unprefixed namespace {$githuber_match[1]}: {$githuber_path}";
		}
	} elseif ( preg_match( '/^(?:abstract\s+|final\s+)?(?:class|interface|trait)\s+(?!Githuber_)(\w+)/m', $githuber_code, $githuber_match ) ) {
		$githuber_errors[] = "Unprefixed class {$githuber_match[1]}: {$githuber_path}";
	}

	if ( preg_match( '/(?<!Vendor\\\\)\bLeague\\\\HTMLToMarkdown/', $githuber_code ) ) {
		$githuber_errors[] = "Unprefixed League\\HTMLToMarkdown reference: {$githuber_path}";
	}
}

$githuber_errors = array_unique( $githuber_errors );

if ( $githuber_errors ) {
	fwrite( STDERR, implode( "\n", array_slice( $githuber_errors, 0, 40 ) ) . "\n" );
	exit( 1 );
}

$githuber_size = 0;
for ( $githuber_i = 0; $githuber_i < $githuber_archive->numFiles; $githuber_i++ ) {
	$githuber_size += $githuber_archive->statIndex( $githuber_i )['size'];
}

printf( "check-dist: OK, %d files, zip %s KB, unpacked %s KB\n", count( $githuber_names ), number_format( filesize( $githuber_zip ) / 1024 ), number_format( $githuber_size / 1024 ) );
