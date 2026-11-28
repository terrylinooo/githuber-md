<?php
/**
 * Which posts are converted on save (decisions A2 and A1).
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * Covers docs/architecture.md 5.6 and P4b items 5 and 6, cases (a) to (j):
 * the predicate Post_Meta::is_markdown_active(), the fast path that does
 * not load the save hooks for a post that is not edited as Markdown, the
 * bail-out of the save handler for every other request, and the clearing
 * of stale Markdown when a post switched to the rich editor is saved.
 *
 * Every request is booted as admin.php does (Githuber_Test_Case::boot_plugin()).
 */
class Test_Save_Decision extends Githuber_Test_Case {

	/**
	 * A public post type without Markdown support.
	 *
	 * @var string
	 */
	const UNSUPPORTED_TYPE = 'githuber_plain';

	/**
	 * Markdown of the Markdown posts.
	 *
	 * @var string
	 */
	const MARKDOWN = "# Title\n\nSome *Markdown*.";

	/**
	 * HTML that MARKDOWN converts to.
	 *
	 * @var string
	 */
	const MARKDOWN_HTML = "<h1>Title</h1>\n<p>Some <em>Markdown</em>.</p>";

	/**
	 * HTML from the rich editor.
	 *
	 * @var string
	 */
	const HTML = '<p>Rich <strong>text</strong></p>';

	/**
	 * Register the unsupported post type; load the admin post functions.
	 */
	public function set_up() {
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/post.php';

		register_post_type( self::UNSUPPORTED_TYPE, array( 'public' => true ) );
	}

	/**
	 * Remove what the test registered.
	 */
	public function tear_down() {
		unregister_post_type( self::UNSUPPORTED_TYPE );
		$GLOBALS['wp_rich_edit'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_scripts']   = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * (h) Truth table of the predicate: flag × per-post value ×
	 * richeditor_by_default, for a supported type.
	 *
	 * @return array
	 */
	public function data_truth_table() {
		$cases = array();

		foreach ( array( '', Post_Meta::MARKDOWN, Post_Meta::JETPACK_MARKDOWN ) as $flag ) {
			foreach ( array( '', 'yes', 'no' ) as $per_post ) {
				foreach ( array( 'no', 'yes' ) as $richeditor_by_default ) {
					if ( 'yes' === $per_post ) {
						$active = true;
					} elseif ( 'no' === $per_post ) {
						$active = false;
					} else {
						$active = 'no' === $richeditor_by_default || '' !== $flag;
					}

					$name = sprintf( 'flag=%s per-post=%s richeditor_by_default=%s', '' === $flag ? 'none' : $flag, '' === $per_post ? 'empty' : $per_post, $richeditor_by_default );

					$cases[ $name ] = array( $flag, $per_post, $richeditor_by_default, $active );
				}
			}
		}

		return $cases;
	}

	/**
	 * (h) The predicate matches the table; a revision answers as its parent.
	 *
	 * @dataProvider data_truth_table
	 *
	 * @param string $flag                  Flag meta key, '' for none.
	 * @param string $per_post              Per-post value, '' for none.
	 * @param string $richeditor_by_default Option value.
	 * @param bool   $active                Expected.
	 */
	public function test_truth_table( $flag, $per_post, $richeditor_by_default, $active ) {
		$this->options( $richeditor_by_default );
		$this->support_markdown();

		$post_id = $this->rich_post( 'post', $per_post );

		if ( '' !== $flag ) {
			update_post_meta( $post_id, $flag, '1' );
		}

		$this->assertSame( $active, Post_Meta::is_markdown_active( $post_id, 'post' ) );

		$revision_id = $this->revision_of( $post_id );
		$this->assertSame( $active, Post_Meta::is_markdown_active( $revision_id, 'revision' ), 'Revision.' );

		// An unsupported type never is, whatever the post says.
		$this->assertFalse( Post_Meta::is_markdown_active( $post_id, self::UNSUPPORTED_TYPE ) );
	}

	/**
	 * (h) A post that has no ID yet: only the type and richeditor_by_default.
	 */
	public function test_post_without_id() {
		$this->support_markdown();

		$this->options( 'no' );
		$this->assertTrue( Post_Meta::is_markdown_active( 0, 'post' ) );
		$this->assertFalse( Post_Meta::is_markdown_active( 0, self::UNSUPPORTED_TYPE ) );
		$this->assertFalse( Post_Meta::is_markdown_active( 0, '' ) );

		$this->options( 'yes' );
		$this->assertFalse( Post_Meta::is_markdown_active( 0, 'post' ) );
	}

	/**
	 * (a) A heartbeat autosave of a rich post under richeditor_by_default
	 * (no per-post value, no flag) stores it unconverted; the switched-off
	 * case is in test-editor-decision.php.
	 */
	public function test_heartbeat_autosave_of_rich_post_under_richeditor_by_default() {
		$this->options( 'yes' );
		$post_id = $this->rich_post( 'post', '' );

		$this->boot( array(), $this->heartbeat( $post_id ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );

		$this->update_content( $post_id, self::HTML );

		$this->assertStoredAsSent( $post_id, self::HTML );
	}

	/**
	 * (b) Under richeditor_by_default = yes, a post with an empty per-post
	 * value and no flag is stored unconverted also when the request does not
	 * name it (the hooks are loaded and the handler bails out).
	 */
	public function test_richeditor_by_default_bail_out_in_the_handler() {
		$this->options( 'yes' );
		$post_id = $this->rich_post( 'post', '' );

		$this->boot( array() );
		$this->assertNotSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );

		$this->update_content( $post_id, self::HTML );

		$this->assertStoredAsSent( $post_id, self::HTML );
	}

	/**
	 * (c) Quick edit of a Markdown post keeps the Markdown.
	 */
	public function test_quick_edit_of_markdown_post_keeps_markdown() {
		$this->options( 'no' );
		$post_id = $this->markdown_post();

		$this->boot( array(), $this->quick_edit( $post_id ) );
		$this->update_content( $post_id, self::MARKDOWN_HTML, 'Quick edited' );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::MARKDOWN_HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
		$this->assertArrayHasKey( Post_Meta::MARKDOWN, $this->get_plugin_meta( $post_id ) );
	}

	/**
	 * (c) Quick edit of a rich post stores the HTML as sent and does not
	 * flag it.
	 */
	public function test_quick_edit_of_rich_post_stores_html() {
		$this->options( 'yes' );
		$post_id = $this->rich_post( 'post', '' );

		$this->boot( array(), $this->quick_edit( $post_id ) );
		$this->update_content( $post_id, self::HTML, 'Quick edited' );

		$this->assertStoredAsSent( $post_id, self::HTML );
	}

	/**
	 * (d) Bulk edit keeps the Markdown.
	 */
	public function test_bulk_edit_keeps_markdown() {
		$this->options( 'no' );
		$post_id = $this->markdown_post();

		$this->boot(
			array(
				'bulk_edit' => 'Update',
				'post'      => array( $post_id ),
			)
		);
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );

		$post = get_post( $post_id, ARRAY_A );
		wp_update_post( wp_slash( array_merge( $post, array( 'post_status' => 'draft' ) ) ) );
		clean_post_cache( $post_id );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::MARKDOWN_HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
	}

	/**
	 * (e) The autosave revision of a Markdown post is converted; of a rich
	 * post it is not. Both with the heartbeat naming the post (fast path) and
	 * without a post in the request (the handler decides by the parent).
	 *
	 * @testWith [true]
	 *           [false]
	 *
	 * @param bool $named Whether the request names the post.
	 */
	public function test_autosave_revision( $named ) {
		$this->options( 'no' );
		$markdown_id = $this->markdown_post();
		$rich_id     = $this->rich_post( 'post', 'no' );

		$this->boot( array(), $named ? $this->heartbeat( $markdown_id ) : array() );
		$autosave_id = wp_create_post_autosave( wp_slash( $this->autosave_data( $markdown_id, "# Autosaved\n\nText." ) ) );

		$raw = $this->get_raw_post( $autosave_id );
		$this->assertSame( "<h1>Autosaved</h1>\n<p>Text.</p>", $raw->post_content );
		$this->assertSame( "# Autosaved\n\nText.", $raw->post_content_filtered );
		$this->assertArrayHasKey( Post_Meta::MARKDOWN, $this->get_plugin_meta( $autosave_id ) );

		$this->simulate_rich_request( $named ? $this->heartbeat( $rich_id ) : array() );
		$autosave_id = wp_create_post_autosave( wp_slash( $this->autosave_data( $rich_id, self::HTML ) ) );

		$raw = $this->get_raw_post( $autosave_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertArrayNotHasKey( Post_Meta::MARKDOWN, $this->get_plugin_meta( $autosave_id ) );
	}

	/**
	 * (f) A rich post with a fenced block holding `&lt;`, saved through the
	 * fast path, is stored byte for byte.
	 */
	public function test_rich_post_with_fenced_entity_is_stored_byte_identical() {
		$this->options( 'no' );
		$post_id = $this->rich_post( 'post', 'no' );
		$content = "<p>Before</p>\n```\nif ( a &lt; b &amp;&amp; c > d ) {}\n```\n<pre><code>x &lt; y</code></pre>";

		$this->boot( array(), array( 'post_ID' => $post_id ) );
		$this->update_content( $post_id, $content );

		$this->assertStoredAsSent( $post_id, $content );
	}

	/**
	 * (i) A post that already is Markdown stays Markdown under
	 * richeditor_by_default when its per-post value is empty: Markdown
	 * editor, Markdown in the textarea, converted on save. For this
	 * plugin's flag and for Jetpack's.
	 *
	 * @testWith ["_is_githuber_markdown"]
	 *           ["_wpcom_is_markdown"]
	 *
	 * @param string $flag Flag meta key.
	 */
	public function test_flagged_post_stays_markdown_under_richeditor_by_default( $flag ) {
		$this->options( 'no' );
		$post_id = $this->markdown_post();
		$this->options( 'yes' );

		if ( Post_Meta::MARKDOWN !== $flag ) {
			delete_post_meta( $post_id, Post_Meta::MARKDOWN );
			update_post_meta( $post_id, $flag, '1' );
		}

		$this->boot( array( 'post' => $post_id ) );

		$this->assertFalse( $this->user_can_richedit(), 'Markdown editor.' );
		$this->assertNotSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );
		$this->assertSame( self::MARKDOWN, apply_filters( 'edit_post_content', self::MARKDOWN_HTML, $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		$this->update_content( $post_id, "# New\n\nText." );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( "<h1>New</h1>\n<p>Text.</p>", $raw->post_content );
		$this->assertSame( "# New\n\nText.", $raw->post_content_filtered );
	}

	/**
	 * Edit_Handler gives the Markdown only to a post edited as Markdown.
	 */
	public function test_edit_handler_asks_the_predicate() {
		$this->options( 'no' );
		$post_id = $this->markdown_post();

		$this->load_markdown_hooks();
		$this->assertSame( self::MARKDOWN, apply_filters( 'edit_post_content', self::MARKDOWN_HTML, $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );
		$this->assertSame( self::MARKDOWN_HTML, apply_filters( 'edit_post_content', self::MARKDOWN_HTML, $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	/**
	 * A1: a Markdown post switched to the rich editor and saved from it loses
	 * its stale Markdown and its flag; through the fast path (the form names
	 * the post) and through the handler (it does not).
	 *
	 * @testWith [true]
	 *           [false]
	 *
	 * @param bool $named Whether the request names the post.
	 */
	public function test_rich_editor_save_clears_stale_markdown( $named ) {
		$this->options( 'no' );
		$post_id = $this->markdown_post();
		update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );

		$this->boot( array(), $named ? array( 'post_ID' => $post_id ) : array() );
		$this->update_content( $post_id, self::HTML );

		$this->assertStoredAsSent( $post_id, self::HTML );
	}

	/**
	 * A1 only on an explicit `no`: a flagged post with an empty per-post
	 * value is still Markdown (i), and a post without the flag has nothing
	 * to clear.
	 */
	public function test_stale_markdown_is_kept_without_an_explicit_no() {
		$this->options( 'no' );
		$post_id = $this->rich_post( 'post', 'no' );

		$this->boot( array( 'post' => $post_id ) );

		// Nothing to clear: no hook of the plugin on the save.
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post' ) );
	}

	/**
	 * (j) A1 leaves the revision of the last Markdown save as it was: it
	 * still holds the Markdown and the flag and can be restored.
	 */
	public function test_a1_save_keeps_markdown_in_revision() {
		$this->options( 'no' );
		$post_id = $this->markdown_post();

		$revisions = wp_get_post_revisions( $post_id );
		$this->assertNotEmpty( $revisions );
		$last = reset( $revisions );

		update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );
		$this->boot( array(), array( 'post_ID' => $post_id ) );
		$this->update_content( $post_id, self::HTML );

		$this->assertStoredAsSent( $post_id, self::HTML );

		$kept = $this->get_raw_post( $last->ID );
		$this->assertSame( self::MARKDOWN, $kept->post_content_filtered );
		$this->assertArrayHasKey( Post_Meta::MARKDOWN, $this->get_plugin_meta( $last->ID ) );

		// The save added a revision of the HTML state.
		$this->assertCount( count( $revisions ) + 1, wp_get_post_revisions( $post_id ) );
	}

	/**
	 * Autosave rule 2 with the heartbeat shape: `data[wp_autosave][post_id]`
	 * is not read by it (5.6), so the request counts as one without a post,
	 * like `admin-ajax.php` in test-autosave-switch.php, whatever the post.
	 *
	 * @testWith ["markdown"]
	 *           ["no"]
	 *           ["unsupported"]
	 *
	 * @param string $kind Post named by the heartbeat.
	 */
	public function test_autosave_rule_2_ignores_the_heartbeat_post( $kind ) {
		$this->options( 'no' );

		if ( 'markdown' === $kind ) {
			$post_id = $this->markdown_post();
		} else {
			$post_id = $this->rich_post( 'unsupported' === $kind ? self::UNSUPPORTED_TYPE : 'post', 'no' === $kind ? 'no' : '' );
		}

		$roles = array(
			'author'      => false,
			'contributor' => true,
		);

		foreach ( $roles as $role => $enqueued ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$this->boot( array(), $this->heartbeat( $post_id ) );

			set_current_screen( 'post' );
			$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			wp_enqueue_script( 'autosave' );
			do_action( 'admin_enqueue_scripts', 'post-new.php' );
			do_action( 'wp_print_scripts' );

			$this->assertSame( $enqueued, wp_script_is( 'autosave', 'enqueued' ), $role );
			$this->assertTrue( wp_script_is( 'autosave', 'registered' ), $role );
		}
	}

	/**
	 * Store the defaults profile with richeditor_by_default and log in as
	 * an administrator.
	 *
	 * @param string $richeditor_by_default Option value.
	 */
	private function options( $richeditor_by_default ) {
		$profile = Golden_File::profiles()['defaults'];

		$profile['options']['githuber_preferences']['richeditor_by_default'] = $richeditor_by_default;
		$profile['options']['githuber_markdown']['html_to_markdown']         = 'yes';
		$profile['options']['githuber_markdown']['disable_autosave']         = 'no';

		$this->apply_profile( $profile );
	}

	/**
	 * Markdown support as the admin registers it.
	 */
	private function support_markdown() {
		foreach ( array( 'post', 'page', 'revision' ) as $post_type ) {
			add_post_type_support( $post_type, Post_Meta::POST_TYPE_SUPPORT );
		}
	}

	/**
	 * Boot the plugin for an admin request with these fields.
	 *
	 * @param array $get  Query string fields.
	 * @param array $post Form fields.
	 */
	private function boot( array $get, array $post = array() ) {
		$this->set_request( $get, $post );
		$this->boot_plugin( true );
	}

	/**
	 * The next request, for a rich post: drop the plugin's hooks of the
	 * previous boot and boot again.
	 *
	 * @param array $post Form fields.
	 */
	private function simulate_rich_request( array $post ) {
		foreach ( array( 'wp_insert_post_data', 'wp_insert_post', 'content_save_pre', 'edit_post_content', 'edit_post_content_filtered', 'wp_restore_post_revision', '_wp_post_revision_fields' ) as $hook_name ) {
			$this->remove_plugin_callbacks( $hook_name );
		}

		$this->boot( array(), $post );
	}

	/**
	 * Remove the plugin's callbacks from a hook.
	 *
	 * @param string $hook_name Hook name.
	 */
	private function remove_plugin_callbacks( $hook_name ) {
		global $wp_filter;

		if ( empty( $wp_filter[ $hook_name ] ) ) {
			return;
		}

		foreach ( $wp_filter[ $hook_name ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && is_object( $callback['function'][0] ) && 0 === strpos( get_class( $callback['function'][0] ), 'Githuber\\' ) ) {
					remove_filter( $hook_name, $callback['function'], $priority );
				}
			}
		}
	}

	/**
	 * A Markdown post saved through the hooks (with a revision), then the
	 * hooks removed again, so the test boots its own request.
	 *
	 * @return int Post ID.
	 */
	private function markdown_post() {
		$this->load_markdown_hooks();
		$post_id = $this->save_markdown_post( self::MARKDOWN );
		$this->markdown->unregister();
		$this->reset_static_caches();

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::MARKDOWN_HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );

		return $post_id;
	}

	/**
	 * A post written by the rich editor, with a per-post value.
	 *
	 * @param string $post_type Post type.
	 * @param string $per_post  Per-post value, '' for none.
	 * @return int Post ID.
	 */
	private function rich_post( $post_type, $per_post ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => $post_type,
				'post_content' => '<p>Old</p>',
			)
		);

		if ( '' !== $per_post ) {
			update_post_meta( $post_id, Post_Meta::ENABLED, $per_post );
		}

		return $post_id;
	}

	/**
	 * A revision of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return int Revision ID.
	 */
	private function revision_of( $post_id ) {
		return self::factory()->post->create(
			array(
				'post_type'   => 'revision',
				'post_parent' => $post_id,
				'post_status' => 'inherit',
				'post_name'   => $post_id . '-revision-v1',
			)
		);
	}

	/**
	 * Form fields of a heartbeat autosave.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function heartbeat( $post_id ) {
		return array(
			'action' => 'heartbeat',
			'data'   => array(
				'wp_autosave' => array( 'post_id' => $post_id ),
			),
		);
	}

	/**
	 * Form fields of a quick edit (admin-ajax.php, action inline-save).
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function quick_edit( $post_id ) {
		return array(
			'action'       => 'inline-save',
			'post_ID'      => $post_id,
			'_inline_edit' => wp_create_nonce( 'inlineeditnonce' ),
		);
	}

	/**
	 * Autosave data, as the heartbeat sends it.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content Content.
	 * @return array
	 */
	private function autosave_data( $post_id, $content ) {
		return array(
			'post_ID'      => $post_id,
			'post_type'    => 'post',
			'post_title'   => 'Autosaved',
			'post_content' => $content,
			'post_excerpt' => '',
		);
	}

	/**
	 * Update a post as the edit form does (slashed data).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content New content.
	 * @param string $title   New title.
	 */
	private function update_content( $post_id, $content, $title = 'Saved' ) {
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => $title,
					'post_content' => $content,
					'post_status'  => 'publish',
				)
			),
			true
		);

		$this->assertNotWPError( $result );
		clean_post_cache( $post_id );
	}

	/**
	 * The post holds the HTML as sent, no Markdown and no flag.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $html    HTML sent.
	 */
	private function assertStoredAsSent( $post_id, $html ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- PHPUnit naming.
		$raw = $this->get_raw_post( $post_id );

		$this->assertSame( $html, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertArrayNotHasKey( Post_Meta::MARKDOWN, $this->get_plugin_meta( $post_id ) );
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
}
