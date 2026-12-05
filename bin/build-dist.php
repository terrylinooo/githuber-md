<?php
/**
 * Build the release zip.
 *
 * Copies the plugin into dist/wp-githuber-md/ without what .distignore
 * lists, installs the runtime Composer packages there (`composer install
 * --no-dev`, never in the working tree, so the dev vendor/ stays as it is),
 * prefixes them into vendor-prefixed/ with Strauss, and writes
 * dist/wp-githuber-md-<version>.zip with the single top-level
 * directory wp-githuber-md/. `make dist` runs it in the tools container after
 * `make assets`; the release workflow calls `make dist` too.
 *
 * Usage: php bin/build-dist.php
 *
 * @package Githuber\Tools
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DiscouragedPHPFunctions.system_calls_passthru -- A command-line tool, not WordPress code.

const GITHUBER_DIST_SLUG = 'wp-githuber-md';

$githuber_root = dirname( __DIR__ );

if ( ! is_file( $githuber_root . '/build/entries.php' ) ) {
	fwrite( STDERR, "build/entries.php is missing: run `make assets` first.\n" );
	exit( 1 );
}

$githuber_version = githuber_dist_version( $githuber_root . '/githuber-md.php' );
$githuber_dist    = $githuber_root . '/dist';
$githuber_stage   = $githuber_dist . '/' . GITHUBER_DIST_SLUG;
$githuber_zip     = $githuber_dist . '/' . GITHUBER_DIST_SLUG . '-' . $githuber_version . '.zip';

githuber_dist_remove( $githuber_dist );
mkdir( $githuber_stage, 0755, true );

// 1. The plugin files.
$githuber_patterns = githuber_dist_patterns( $githuber_root . '/.distignore' );
githuber_dist_copy( $githuber_root, $githuber_stage, '', $githuber_patterns );

// 2. The runtime packages, from the lock file.
copy( $githuber_root . '/composer.json', $githuber_stage . '/composer.json' );
copy( $githuber_root . '/composer.lock', $githuber_stage . '/composer.lock' );
passthru( 'composer install --no-dev --no-autoloader --no-interaction --no-progress --working-dir=' . escapeshellarg( $githuber_stage ), $githuber_status );

if ( 0 !== $githuber_status ) {
	fwrite( STDERR, "composer install failed.\n" );
	exit( 1 );
}

// Packages bring their own dotfiles (.github, .gitattributes); none ship.
// Nor do Composer's command-line proxies in vendor/bin.
githuber_dist_remove_dotfiles( $githuber_stage . '/vendor' );
githuber_dist_remove( $githuber_stage . '/vendor/bin' );

// Of each package only its PHP code and its licence ship: no tests, docs,
// command-line tools or tool configuration. This runs before Strauss, so
// it copies and maps only files that ship.
foreach ( glob( $githuber_stage . '/vendor/*/*', GLOB_ONLYDIR ) as $githuber_package ) {
	githuber_dist_prune_package( $githuber_package );
}

// Strauss copies the packages into vendor-prefixed/ under the plugin's own
// names (composer.json, extra.strauss) and writes their autoloader there.
// Only vendor-prefixed/ ships: with vendor/ gone, no class of the zip can
// clash with another plugin's copy of the same library.
passthru( 'cd ' . escapeshellarg( $githuber_stage ) . ' && strauss --silent', $githuber_status );

if ( 0 !== $githuber_status ) {
	fwrite( STDERR, "strauss failed.\n" );
	exit( 1 );
}

// The bundled packages' PHP 8.4 deprecations (bin/patch-vendor.php).
passthru( 'php ' . escapeshellarg( __DIR__ . '/patch-vendor.php' ) . ' ' . escapeshellarg( $githuber_stage ), $githuber_status );

if ( 0 !== $githuber_status ) {
	fwrite( STDERR, "patch-vendor failed.\n" );
	exit( 1 );
}

githuber_dist_remove( $githuber_stage . '/vendor' );
unlink( $githuber_stage . '/composer.json' );
unlink( $githuber_stage . '/composer.lock' );

// 3. The zip, with sorted entries so two builds of the same tree match.
$githuber_files = array();
$githuber_iter  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $githuber_stage, FilesystemIterator::SKIP_DOTS ) );

foreach ( $githuber_iter as $githuber_file ) {
	$githuber_files[] = substr( $githuber_file->getPathname(), strlen( $githuber_dist ) + 1 );
}
sort( $githuber_files );

$githuber_archive = new ZipArchive();
if ( true !== $githuber_archive->open( $githuber_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
	fwrite( STDERR, "Cannot write {$githuber_zip}.\n" );
	exit( 1 );
}

foreach ( $githuber_files as $githuber_name ) {
	$githuber_archive->addFile( $githuber_dist . '/' . $githuber_name, $githuber_name );
}
$githuber_archive->close();

printf( "%s: %d files, %s KB\n", substr( $githuber_zip, strlen( $githuber_root ) + 1 ), count( $githuber_files ), number_format( filesize( $githuber_zip ) / 1024 ) );

/**
 * The plugin header's version.
 *
 * @param string $file Main plugin file.
 * @return string
 */
function githuber_dist_version( $file ) {
	if ( ! preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', (string) file_get_contents( $file ), $match ) ) {
		fwrite( STDERR, "No Version header in {$file}.\n" );
		exit( 1 );
	}

	return $match[1];
}

/**
 * Patterns of .distignore: one per line, `#` comments; a pattern without a
 * slash matches a file or directory name at any depth, one with a slash
 * matches the path from the plugin root. `*` matches within a name.
 *
 * @param string $file .distignore.
 * @return string[]
 */
function githuber_dist_patterns( $file ) {
	$patterns = array();

	foreach ( file( $file, FILE_IGNORE_NEW_LINES ) as $line ) {
		$line = trim( $line );

		if ( '' !== $line && '#' !== $line[0] ) {
			$patterns[] = $line;
		}
	}

	return $patterns;
}

/**
 * Whether a path is excluded: by .distignore, or as a dotfile.
 *
 * @param string   $path     Path from the plugin root.
 * @param string[] $patterns Patterns.
 * @return bool
 */
function githuber_dist_excluded( $path, array $patterns ) {
	$name = basename( $path );

	if ( '.' === $name[0] ) {
		return true;
	}

	foreach ( $patterns as $pattern ) {
		$subject = false === strpos( $pattern, '/' ) ? $name : $path;

		if ( fnmatch( $pattern, $subject, FNM_PATHNAME ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Copy a directory, leaving out excluded paths.
 *
 * @param string   $from     Source directory.
 * @param string   $to       Target directory.
 * @param string   $relative Path of $from from the plugin root.
 * @param string[] $patterns Patterns.
 */
function githuber_dist_copy( $from, $to, $relative, array $patterns ) {
	foreach ( scandir( $from ) as $name ) {
		if ( '.' === $name || '..' === $name ) {
			continue;
		}

		$path = '' === $relative ? $name : $relative . '/' . $name;

		if ( githuber_dist_excluded( $path, $patterns ) ) {
			continue;
		}

		if ( is_dir( $from . '/' . $name ) ) {
			mkdir( $to . '/' . $name, 0755 );
			githuber_dist_copy( $from . '/' . $name, $to . '/' . $name, $path, $patterns );
		} else {
			copy( $from . '/' . $name, $to . '/' . $name );
		}
	}
}

/**
 * Delete a directory tree.
 *
 * @param string $dir Directory.
 */
function githuber_dist_remove( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}

	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );

	foreach ( $items as $item ) {
		if ( $item->isDir() ) {
			rmdir( $item->getPathname() );
		} else {
			unlink( $item->getPathname() );
		}
	}
	rmdir( $dir );
}

/**
 * Reduce a Composer package to what runs: delete test, bin, doc and example
 * directories, and every file that is not PHP or the licence.
 *
 * @param string $dir Package directory.
 */
function githuber_dist_prune_package( $dir ) {
	foreach ( scandir( $dir ) as $name ) {
		if ( '.' === $name || '..' === $name ) {
			continue;
		}

		$path = $dir . '/' . $name;

		if ( is_dir( $path ) ) {
			if ( in_array( strtolower( $name ), array( 'test', 'tests', 'bin', 'doc', 'docs', 'example', 'examples' ), true ) ) {
				githuber_dist_remove( $path );
			} else {
				githuber_dist_prune_package( $path );
			}
		} elseif ( ! githuber_dist_package_file_ships( $name ) ) {
			unlink( $path );
		}
	}
}

/**
 * Whether a file of a Composer package ships: PHP code or its licence.
 *
 * @param string $name File name.
 * @return bool
 */
function githuber_dist_package_file_ships( $name ) {
	return (bool) preg_match( '/^(?:.+\.php|LICEN[CS]E(?:\.(?:txt|md))?)$/i', $name );
}

/**
 * Delete files and directories whose name starts with a dot.
 *
 * @param string $dir Directory.
 */
function githuber_dist_remove_dotfiles( $dir ) {
	foreach ( scandir( $dir ) as $name ) {
		if ( '.' === $name || '..' === $name ) {
			continue;
		}

		$path = $dir . '/' . $name;

		if ( '.' === $name[0] ) {
			if ( is_dir( $path ) ) {
				githuber_dist_remove( $path );
			} else {
				unlink( $path );
			}
		} elseif ( is_dir( $path ) ) {
			githuber_dist_remove_dotfiles( $path );
		}
	}
}
