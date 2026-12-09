<?php
/**
 * Which editor an edit request gets, and whether the save hooks load.
 *
 * @package Githuber\Tests
 */

/**
 * Pins the per-request decision tree of the Markdown controller's init():
 * post type support, richeditor_by_default
 * and the per-post value decide whether the Markdown save hooks are loaded,
 * whether the rich editor is allowed (user_can_richedit) and whether the
 * block editor is used (use_block_editor_for_post).
 *
 * The decision is taken once per request from the post named by
 * `$_REQUEST['post']`; from P4b (decision A2) the save path also asks
 * Post_Meta::is_markdown_active() for the post being saved
 * (test-save-decision.php).
 *
 * Everything is read from hooks and core functions, not from class names.
 */
class Test_Editor_Decision extends Githuber_Test_Case {

	/**
	 * A public post type without Markdown support, shown in REST so the block
	 * editor could be used for it.
	 *
	 * @var string
	 */
	const UNSUPPORTED_TYPE = 'githuber_plain';

	/**
	 * Rich-editor HTML used by the known-bug tests.
	 *
	 * @var string
	 */
	const HTML = '<p>Rich <strong>text</strong></p>';

	/**
	 * Register the unsupported post type and log in.
	 */
	public function set_up() {
		parent::set_up();

		register_post_type(
			self::UNSUPPORTED_TYPE,
			array(
				'public'       => true,
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Remove what the test registered.
	 */
	public function tear_down() {
		unregister_post_type( self::UNSUPPORTED_TYPE );
		$GLOBALS['wp_rich_edit'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Decision matrix.
	 *
	 * Columns: post type supported, richeditor_by_default, per-post value,
	 * request names the post; expected save hooks loaded, user_can_richedit,
	 * use_block_editor_for_post.
	 *
	 * Without a post in the request (heartbeat autosave, admin-ajax) the post
	 * type and the per-post value are unknown: the hooks always load and only
	 * richeditor_by_default counts.
	 *
	 * @return array
	 */
	public function data_decision() {
		$rows = array(
			// Request names the post.
			array( true, 'no', '', true, true, false, false ),
			array( true, 'no', 'yes', true, true, false, false ),
			array( true, 'no', 'no', true, false, true, true ),
			array( true, 'yes', '', true, false, true, true ), // A2: rich editor shown, hooks not loaded (was known bug (b)).
			array( true, 'yes', 'yes', true, true, false, false ),
			array( true, 'yes', 'no', true, false, true, true ),
			array( false, 'no', '', true, false, true, true ),
			array( false, 'no', 'yes', true, false, true, true ),
			array( false, 'no', 'no', true, false, true, true ),
			array( false, 'yes', '', true, false, true, true ),
			array( false, 'yes', 'yes', true, false, true, true ),
			array( false, 'yes', 'no', true, false, true, true ),
			// Request does not name the post.
			array( true, 'no', '', false, true, false, false ),
			array( true, 'no', 'yes', false, true, false, false ),
			array( true, 'no', 'no', false, true, false, false ), // Known bug (a): hooks loaded for a rich post.
			array( true, 'yes', '', false, true, true, true ),
			array( true, 'yes', 'yes', false, true, true, true ),
			array( true, 'yes', 'no', false, true, true, true ),
			array( false, 'no', '', false, true, false, false ),
			array( false, 'no', 'yes', false, true, false, false ),
			array( false, 'no', 'no', false, true, false, false ),
			array( false, 'yes', '', false, true, true, true ),
			array( false, 'yes', 'yes', false, true, true, true ),
			array( false, 'yes', 'no', false, true, true, true ),
		);

		$cases = array();

		foreach ( $rows as $row ) {
			$name = sprintf(
				'%s, richeditor_by_default=%s, per-post=%s, %s',
				$row[0] ? 'supported' : 'unsupported',
				$row[1],
				'' === $row[2] ? 'empty' : $row[2],
				$row[3] ? 'post in request' : 'no post in request'
			);

			$cases[ $name ] = $row;
		}

		return $cases;
	}

	/**
	 * The decision matches the table.
	 *
	 * @dataProvider data_decision
	 *
	 * @param bool   $supported             Whether the post type supports Markdown.
	 * @param string $richeditor_by_default Option value.
	 * @param string $per_post              Per-post value, '' for none.
	 * @param bool   $post_in_request       Whether the request names the post.
	 * @param bool   $hooks_loaded          Expected: save hooks loaded.
	 * @param bool   $rich_editor           Expected: user_can_richedit().
	 * @param bool   $block_editor          Expected: use_block_editor_for_post().
	 */
	public function test_decision( $supported, $richeditor_by_default, $per_post, $post_in_request, $hooks_loaded, $rich_editor, $block_editor ) {
		$post_id = $this->create_post( $supported ? 'post' : self::UNSUPPORTED_TYPE, $per_post );

		$this->boot_for( $richeditor_by_default, $post_in_request ? array( 'post' => $post_id ) : array() );

		$this->assertSame(
			array(
				'hooks_loaded' => $hooks_loaded,
				'rich_editor'  => $rich_editor,
				'block_editor' => $block_editor,
			),
			array(
				'hooks_loaded' => $this->save_hooks_loaded(),
				'rich_editor'  => $this->user_can_richedit(),
				'block_editor' => use_block_editor_for_post( $post_id ),
			)
		);
	}

	/**
	 * Every save hook loads or none does.
	 */
	public function test_save_hooks_load_together() {
		$this->boot_for( 'no', array() );

		foreach ( array( 'wp_insert_post_data', 'wp_insert_attachment_data', 'wp_insert_post', 'edit_post_content', 'edit_post_content_filtered', 'wp_restore_post_revision', '_wp_post_revision_fields' ) as $hook_name ) {
			$this->assertCount( 1, $this->plugin_callbacks( $hook_name ), $hook_name );
		}

		$this->assertSame( array( 'preserve_code_blocks@1', 'record_filtered_content@' . PHP_INT_MAX ), $this->plugin_callbacks( 'content_save_pre' ) );
	}

	/**
	 * Decision A2: a heartbeat autosave names the post only in
	 * `data[wp_autosave][post_id]`; that ID is read too, so the save hooks
	 * do not load and a post switched to the rich editor is stored
	 * unconverted (was a known bug until P4b).
	 *
	 * The heartbeat's draft path ends in edit_post(), that is wp_update_post().
	 */
	public function test_heartbeat_autosave_keeps_rich_post() {
		$post_id = $this->create_post( 'post', 'no' );

		$this->boot_for(
			'no',
			array(),
			array(
				'action' => 'heartbeat',
				'data'   => array(
					'wp_autosave' => array( 'post_id' => $post_id ),
				),
			)
		);

		$this->assertFalse( $this->save_hooks_loaded() );

		$this->update_content( $post_id, self::HTML );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertArrayNotHasKey( '_is_githuber_markdown', $this->get_plugin_meta( $post_id ) );
	}

	/**
	 * Decision A2: with richeditor_by_default = yes, a post without a
	 * per-post value that is not Markdown yet opens in the rich editor and
	 * is stored as sent (was a known bug until P4b: converted as Markdown).
	 */
	public function test_richeditor_by_default_post_is_not_converted() {
		$post_id = $this->create_post( 'post', '' );

		$this->boot_for( 'yes', array( 'post' => $post_id ) );

		$this->assertTrue( $this->user_can_richedit() );
		$this->assertFalse( $this->save_hooks_loaded() );

		$this->update_content( $post_id, self::HTML );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertArrayNotHasKey( '_is_githuber_markdown', $this->get_plugin_meta( $post_id ) );
	}

	/**
	 * A post switched to the rich editor and named by the request is saved as
	 * sent: the hooks are not loaded.
	 */
	public function test_switched_off_post_named_by_request_is_stored_as_sent() {
		$post_id = $this->create_post( 'post', 'no' );

		$this->boot_for( 'no', array( 'post' => $post_id ) );
		$this->update_content( $post_id, self::HTML );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertArrayNotHasKey( '_is_githuber_markdown', $this->get_plugin_meta( $post_id ) );
	}

	/**
	 * Apply the defaults profile with richeditor_by_default, log in as an
	 * administrator and boot the plugin for an admin request.
	 *
	 * @param string $richeditor_by_default Option value.
	 * @param array  $get                   Query string fields.
	 * @param array  $post                  Form fields.
	 */
	private function boot_for( $richeditor_by_default, array $get, array $post = array() ) {
		$profile = Golden_File::profiles()['defaults'];

		$profile['options']['githuber_preferences']['richeditor_by_default'] = $richeditor_by_default;

		$this->apply_profile( $profile );
		$this->set_request( $get, $post );
		$this->boot_plugin( true );
	}

	/**
	 * Whether the plugin's save hooks are registered.
	 *
	 * @return bool
	 */
	private function save_hooks_loaded() {
		return array() !== $this->plugin_callbacks( 'wp_insert_post_data' );
	}

	/**
	 * The rich-editor decision, without core's cached browser check.
	 *
	 * @return bool
	 */
	private function user_can_richedit() {
		$GLOBALS['wp_rich_edit'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		return user_can_richedit();
	}

	/**
	 * Create a post with a per-post Markdown value.
	 *
	 * @param string $post_type Post type.
	 * @param string $per_post  Value of _is_githuber_markdown_enabled, '' for none.
	 * @return int Post ID.
	 */
	private function create_post( $post_type, $per_post ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => $post_type,
				'post_content' => '<p>Old</p>',
			)
		);

		if ( '' !== $per_post ) {
			update_post_meta( $post_id, '_is_githuber_markdown_enabled', $per_post );
		}

		return $post_id;
	}

	/**
	 * Update a post's content as the edit form does (slashed data).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content New content.
	 */
	private function update_content( $post_id, $content ) {
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $content,
				)
			),
			true
		);

		$this->assertNotWPError( $result );
		clean_post_cache( $post_id );
	}
}
