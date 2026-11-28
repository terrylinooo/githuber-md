<?php
/**
 * Shared start of the probe scripts in this directory.
 *
 * A probe is a PHP script that a test runs in a new process, for what cannot
 * happen inside the PHPUnit process: checks that run while the plugin's main
 * file is included, or a file that defines a constant for the rest of the
 * process (uninstall.php needs WP_UNINSTALL_PLUGIN).
 *
 * This file loads the test configuration and wp-phpunit's tests_add_filter()
 * and turns cron off, so the request spawns nothing. The probe then adds its
 * filters and requires wp-settings.php itself. Probes talk to the test
 * database that PHPUnit installed; anything they write must be rolled back.
 *
 * A probe prints its result as the last line of its output:
 * `GITHUBER_PROBE <JSON>`. Core may print debug notices before that line.
 *
 * @package Githuber\Tests
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant.
define( 'DISABLE_WP_CRON', true );

require dirname( __DIR__, 3 ) . '/wp-tests-config.php';
require dirname( __DIR__, 4 ) . '/vendor/wp-phpunit/wp-phpunit/includes/functions.php';

tests_reset__SERVER();

/**
 * Print a probe's result for the test.
 *
 * @param array $result Result.
 */
function githuber_probe_result( array $result ) {
	echo "\nGITHUBER_PROBE " . wp_json_encode( $result ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON for the test, not a page.
}
