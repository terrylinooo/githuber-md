<?php
/**
 * Apply a settings profile from tests/golden/profiles.php to the site.
 *
 * Usage: wp eval-file bin/apply-profile.php <profile>
 *
 * @package Githuber\Tests
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$githuber_profile_name = isset( $args[0] ) ? $args[0] : 'all-features';
$githuber_profiles     = require dirname( __DIR__ ) . '/tests/golden/profiles.php';

if ( ! isset( $githuber_profiles[ $githuber_profile_name ] ) ) {
	WP_CLI::error(
		sprintf(
			'Unknown profile "%s". Available: %s',
			$githuber_profile_name,
			implode( ', ', array_keys( $githuber_profiles ) )
		)
	);
}

foreach ( array( 'githuber_markdown', 'githuber_modules', 'githuber_extensions', 'githuber_preferences' ) as $githuber_group ) {
	delete_option( $githuber_group );
}

foreach ( $githuber_profiles[ $githuber_profile_name ]['options'] as $githuber_group => $githuber_values ) {
	update_option( $githuber_group, $githuber_values );
}

WP_CLI::success( "Applied profile {$githuber_profile_name}." );
