<?php
/**
 * Activation and deactivation.
 *
 * @package Githuber\Tests
 */

/**
 * Pins what the activation and deactivation hooks write. The hooks are fired
 * by name, as activate_plugin() and deactivate_plugins() do, so the tests do
 * not depend on which function or class handles them.
 */
class Test_Lifecycle extends Githuber_Test_Case {

	/**
	 * The githuber_markdown option written on first activation.
	 *
	 * @var array
	 */
	const ACTIVATION_DEFAULTS = array(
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
	 * Log in; activation and deactivation act for the current user.
	 */
	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * First activation stores the eleven defaults, and only that option.
	 */
	public function test_first_activation_stores_defaults() {
		$this->activate();

		$this->assertSame( self::ACTIVATION_DEFAULTS, get_option( 'githuber_markdown' ) );

		foreach ( array( 'githuber_modules', 'githuber_extensions', 'githuber_preferences' ) as $group ) {
			$this->assertFalse( get_option( $group ), $group );
		}
	}

	/**
	 * A second activation keeps what the site saved.
	 */
	public function test_second_activation_keeps_saved_settings() {
		$saved = array(
			'disable_autosave' => 'no',
			'html_to_markdown' => 'no',
		);
		update_option( 'githuber_markdown', $saved );

		$this->activate();

		$this->assertSame( $saved, get_option( 'githuber_markdown' ) );
	}

	/**
	 * An option that exists but is empty counts as never saved.
	 */
	public function test_activation_replaces_an_empty_option() {
		update_option( 'githuber_markdown', array() );

		$this->activate();

		$this->assertSame( self::ACTIVATION_DEFAULTS, get_option( 'githuber_markdown' ) );
	}

	/**
	 * Deactivation turns the rich editor back on for the current user and
	 * forgets the pointers they dismissed.
	 */
	public function test_deactivation_restores_rich_editing() {
		$user_id = get_current_user_id();
		$other   = self::factory()->user->create();

		update_user_option( $user_id, 'rich_editing', 'false', true );
		update_user_option( $user_id, 'dismissed_wp_pointers', 'wp496_privacy', true );
		update_user_option( $other, 'rich_editing', 'false', true );

		do_action( 'deactivate_' . plugin_basename( GITHUBER_PLUGIN_PATH ), false );

		$this->assertSame( 'true', get_user_meta( $user_id, 'rich_editing', true ) );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'dismissed_wp_pointers' ) );
		$this->assertSame( 'false', get_user_meta( $other, 'rich_editing', true ) );
	}

	/**
	 * Fire the activation hook.
	 */
	private function activate() {
		do_action( 'activate_' . plugin_basename( GITHUBER_PLUGIN_PATH ), false );
	}
}
