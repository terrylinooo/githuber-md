<?php
/**
 * PHPUnit bootstrap for the WordPress integration suite.
 *
 * @package Githuber\Tests
 */

// PHPUnit polyfills are required by the WordPress test suite.
require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';

// wp-phpunit reads the config path from the environment.
if ( ! getenv( 'WP_PHPUNIT__TESTS_CONFIG' ) ) {
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Required by wp-phpunit.
	putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
}

$githuber_tests_dir = getenv( 'WP_PHPUNIT__DIR' );

if ( ! $githuber_tests_dir ) {
	$githuber_tests_dir = dirname( __DIR__ ) . '/vendor/wp-phpunit/wp-phpunit';
}

require_once $githuber_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/githuber-md.php';
	}
);

require $githuber_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/php/includes/class-githuber-test-case.php';
require_once __DIR__ . '/php/includes/class-golden-file.php';
