<?php
/**
 * Prepare a throwaway site for its browser run: mark WordPress's update
 * checks as done with every request refused, so no admin request of the run
 * blocks on api.wordpress.org (see tests/e2e/utils/login.js), and make the
 * PHP warnings of this request visible.
 *
 * Usage: wp eval-file /prepare.php
 *
 * @package Githuber\Tests
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

require_once ABSPATH . 'wp-includes/update.php';
add_filter(
	'pre_http_request',
	static function () {
		return new WP_Error( 'githuber_offline', 'Update checks are skipped on throwaway sites.' );
	}
);
wp_version_check( array(), true );
wp_update_plugins();
wp_update_themes();

WP_CLI::success( 'Update checks marked as done.' );
