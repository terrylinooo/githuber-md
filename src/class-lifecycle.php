<?php
/**
 * Activation and deactivation.
 *
 * @package Githuber
 */

namespace Githuber;

defined( 'ABSPATH' ) || exit;

/**
 * What activating and deactivating the plugin writes.
 */
final class Lifecycle {

	/**
	 * The githuber_markdown option stored on first activation.
	 *
	 * @var array
	 */
	const DEFAULTS = array(
		'enable_markdown_for_post_types' => array( 'post', 'page' ),
		'disable_revision'               => 'no',
		'disable_autosave'               => 'yes',
		'html_to_markdown'               => 'yes',
		'markdown_editor_switcher'       => 'yes',
		'fetch_remote_image'             => 'no',
		'editor_live_preview'            => 'yes',
		'editor_sync_scrolling'          => 'yes',
		'editor_html_decode'             => 'yes',
		'editor_toolbar_theme'           => 'default',
		'editor_editor_theme'            => 'default',
	);

	/**
	 * Activation: store the defaults unless the site has settings.
	 */
	public static function activate() {
		if ( empty( get_option( 'githuber_markdown' ) ) ) {
			update_option( 'githuber_markdown', self::DEFAULTS );
		}
	}

	/**
	 * Deactivation: turn the rich editor back on for the current user and
	 * forget the pointers they dismissed.
	 */
	public static function deactivate() {
		$user_id = get_current_user_id();

		update_user_option( $user_id, 'rich_editing', 'true', true );
		delete_user_option( $user_id, 'dismissed_wp_pointers', true );
	}
}
