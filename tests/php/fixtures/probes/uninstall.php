<?php
/**
 * Probe: run the plugin's uninstall.php as WordPress does and report what is
 * left.
 *
 * The file uninstall.php needs the constant WP_UNINSTALL_PLUGIN, which cannot be
 * undefined again, so it runs here instead of in the PHPUnit process. As in
 * a real uninstall, the plugin itself is not loaded.
 *
 * Usage: php uninstall.php <clear_all_settings value, "-" for not saved>
 * Result: {"options": {name: bool}, "meta": [keys], "post_content": "...",
 * "post_content_filtered": "..."}.
 *
 * The probe stores the plugin's options, a post and every plugin meta key,
 * runs uninstall.php and reads the result, all in one transaction that it
 * rolls back, so the test database is left as it was.
 *
 * @package Githuber\Tests
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant uninstall.php requires.
define( 'WP_UNINSTALL_PLUGIN', 'wp-githuber-md/githuber-md.php' );

require __DIR__ . '/bootstrap.php';
require ABSPATH . 'wp-settings.php';

$githuber_probe_options = array(
	'githuber_markdown',
	'githuber_modules',
	'githuber_extensions',
	'githuber_preferences',
	'githuber_version',
	'githuber_migration_v162',
);

$githuber_probe_meta = array(
	'_is_githuber_markdown',
	'_is_githuber_markdown_enabled',
	'_githuber_prismjs',
	'_githuber_highlightjs',
	'_is_githuber_sequence',
	'_is_githuber_flow_chart',
	'_is_githuber_katex',
	'_is_githuber_mathjax',
	'_is_githuber_mermaid',
);

$wpdb->query( 'START TRANSACTION' );

try {
	foreach ( $githuber_probe_options as $githuber_option ) {
		update_option( $githuber_option, array( 'stored' => 'yes' ) );
	}

	$githuber_clear = $argv[1] ?? '-';
	update_option( 'githuber_preferences', '-' === $githuber_clear ? array() : array( 'clear_all_settings' => $githuber_clear ) );

	$githuber_post_id = wp_insert_post(
		array(
			'post_title'            => 'Uninstall probe',
			'post_content'          => '<p>HTML</p>',
			'post_content_filtered' => 'Markdown',
		)
	);

	foreach ( $githuber_probe_meta as $githuber_key ) {
		update_post_meta( $githuber_post_id, $githuber_key, 'x' );
	}

	include dirname( __DIR__, 4 ) . '/uninstall.php';

	wp_cache_flush();

	$githuber_result = array(
		'options' => array(),
		'meta'    => array(),
	);

	foreach ( $githuber_probe_options as $githuber_option ) {
		$githuber_result['options'][ $githuber_option ] = false !== get_option( $githuber_option );
	}

	foreach ( $githuber_probe_meta as $githuber_key ) {
		if ( metadata_exists( 'post', $githuber_post_id, $githuber_key ) ) {
			$githuber_result['meta'][] = $githuber_key;
		}
	}

	$githuber_row = $wpdb->get_row( $wpdb->prepare( "SELECT post_content, post_content_filtered FROM {$wpdb->posts} WHERE ID = %d", $githuber_post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	$githuber_result['post_content']          = $githuber_row->post_content;
	$githuber_result['post_content_filtered'] = $githuber_row->post_content_filtered;
} finally {
	$wpdb->query( 'ROLLBACK' );
}

githuber_probe_result( $githuber_result );
