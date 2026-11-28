<?php
/**
 * Probe: boot WordPress and the plugin as a wp-admin request and report what
 * the plugin prints on admin_notices.
 *
 * The plugin checks its requirements while its main file is included, so a
 * test has to start a new process to change the conditions, for example
 * `php -d disable_functions=mb_strlen`. Used by test-requirements.php.
 *
 * Usage: php admin-notices.php '<JSON of option groups>' [control]
 * Result: {"notices": "<admin_notices output>"}.
 *
 * The options are served through pre_option_* filters, never stored. With
 * `control`, a known notice is added too, so the test can prove that the
 * probe sees notices at all.
 *
 * @package Githuber\Tests
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant of an admin request.
define( 'WP_ADMIN', true );

require __DIR__ . '/bootstrap.php';

$githuber_probe_options = json_decode( $argv[1] ?? '{}', true );

foreach ( (array) $githuber_probe_options as $githuber_group => $githuber_values ) {
	tests_add_filter(
		"pre_option_{$githuber_group}",
		static function () use ( $githuber_values ) {
			return $githuber_values;
		}
	);
}

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 4 ) . '/githuber-md.php';
	}
);

if ( 'control' === ( $argv[2] ?? '' ) ) {
	tests_add_filter(
		'admin_notices',
		static function () {
			echo '<div class="notice">probe control</div>';
		}
	);
}

require ABSPATH . 'wp-settings.php';

ob_start();
do_action( 'admin_notices' );
githuber_probe_result( array( 'notices' => ob_get_clean() ) );
