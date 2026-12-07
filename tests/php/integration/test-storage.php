<?php
/**
 * Storage behaviour of Markdown posts.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * Pins how Markdown and HTML are stored and swapped across the save paths
 * that the golden tests do not cover: revisions, quick edit, bulk edit,
 * Jetpack posts, unsupported post types and comments.
 *
 * Tests named `test_known_bug_*` pin current behaviour that is wrong. They
 * exist so a rewrite changes it on purpose, not by accident.
 */
class Test_Storage extends Githuber_Test_Case {

	/**
	 * Markdown used by most tests.
	 *
	 * @var string
	 */
	const MARKDOWN = "# Title\n\nSome **bold** text.";

	/**
	 * HTML that MARKDOWN converts to.
	 *
	 * @var string
	 */
	const HTML = "<h1>Title</h1>\n<p>Some <strong>bold</strong> text.</p>";

	/**
	 * Log in and load the posting hooks with the default settings.
	 */
	public function set_up() {
		parent::set_up();

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$this->load_markdown_hooks();
	}

	/**
	 * Clean request globals the tests set.
	 */
	public function tear_down() {
		unset( $_POST['_inline_edit'], $_REQUEST['bulk_edit'] );

		parent::tear_down();
	}

	/**
	 * HTML goes to post_content, Markdown to post_content_filtered.
	 */
	public function test_save_stores_html_and_markdown() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );
		$raw     = $this->get_raw_post( $post_id );

		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
		$this->assertTrue( Post_Meta::has_markdown( $post_id ) );
	}

	/**
	 * Code blocks are escaped once (issue #89).
	 *
	 * The save path escapes code blocks before KSES runs; they must be decoded
	 * again before Parsedown escapes them, or `<` ends up as `&amp;lt;`.
	 */
	public function test_code_block_is_escaped_once() {
		$post_id = $this->save_markdown_post( "```c\n#include <stdio.h>\nputs(\"a & b\");\n```" );

		$this->assertSame(
			'<pre><code class="language-c">#include &lt;stdio.h&gt;' . "\n" . 'puts("a &amp; b");</code></pre>',
			$this->get_raw_post( $post_id )->post_content
		);
	}

	/**
	 * Code blocks stay intact for authors, whose content goes through KSES.
	 */
	public function test_code_block_survives_kses() {
		$this->apply_profile( array_merge( Golden_File::profiles()['defaults'], array( 'role' => 'author' ) ) );
		$this->simulate_new_request();

		$post_id = $this->save_markdown_post( "```html\n<script>alert(1)</script>\n```" );

		$this->assertSame(
			'<pre><code class="language-html">&lt;script&gt;alert(1)&lt;/script&gt;</code></pre>',
			$this->get_raw_post( $post_id )->post_content
		);
	}

	/**
	 * Content that was not escaped by the save path is not decoded (issue #30).
	 */
	public function test_unpreserved_code_block_is_not_decoded() {
		$post_data = array(
			'post_type'    => 'post',
			'post_content' => "```\n&lt;b&gt;\n```",
			'post_name'    => 'direct',
		);

		$result = $this->markdown->save_handler()->filter_post_data(
			$post_data,
			array(
				'ID'        => 0,
				'post_type' => 'post',
			)
		);

		$this->assertSame( '<pre><code>&amp;lt;b&amp;gt;</code></pre>', $result['post_content'] );
	}

	/**
	 * The edit screen receives Markdown, not HTML.
	 */
	public function test_edit_screen_receives_markdown() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );

		$this->assertSame( self::MARKDOWN, get_post_field( 'post_content', $post_id, 'edit' ) );
	}

	/**
	 * Visitors and the REST API get HTML.
	 */
	public function test_front_end_and_rest_receive_html() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );

		$this->assertSame( self::HTML, get_post( $post_id )->post_content );

		$request  = new WP_REST_Request( 'GET', "/wp/v2/posts/{$post_id}" );
		$response = rest_get_server()->dispatch( $request );

		$this->assertStringContainsString( '<strong>bold</strong>', $response->get_data()['content']['rendered'] );
	}

	/**
	 * Revisions keep the Markdown, and restoring one restores both fields.
	 */
	public function test_revision_restore_restores_markdown() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );
		$this->save_markdown_post( "# Changed\n\nNew text.", $post_id );

		$revisions = wp_get_post_revisions( $post_id, array( 'order' => 'ASC' ) );
		$first     = reset( $revisions );

		$this->assertSame( self::MARKDOWN, $first->post_content_filtered );

		wp_restore_post_revision( $first->ID );
		clean_post_cache( $post_id );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
	}

	/**
	 * Quick edit submits HTML as content; it must not overwrite the Markdown.
	 */
	public function test_quick_edit_keeps_markdown() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );

		$_POST['_inline_edit'] = wp_create_nonce( 'inlineeditnonce' );
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => 'Quick edited',
					'post_content' => self::HTML,
				)
			)
		);
		clean_post_cache( $post_id );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
	}

	/**
	 * Bulk edit unloads the hooks so the Markdown survives.
	 */
	public function test_bulk_edit_keeps_markdown() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );

		$_REQUEST['bulk_edit'] = 'Update';
		$this->markdown->maybe_unregister_for_bulk_edit();

		$post = get_post( $post_id, ARRAY_A );
		wp_update_post( wp_slash( array_merge( $post, array( 'post_status' => 'draft' ) ) ) );
		clean_post_cache( $post_id );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $raw->post_content_filtered );
	}

	/**
	 * Posts written with Jetpack Markdown open as Markdown.
	 */
	public function test_jetpack_markdown_post_opens_as_markdown() {
		global $wpdb;

		// Write the row as Jetpack left it, without running our save hooks.
		$post_id = self::factory()->post->create();
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_content'          => self::HTML,
				'post_content_filtered' => self::MARKDOWN,
			),
			array( 'ID' => $post_id )
		);
		clean_post_cache( $post_id );
		update_post_meta( $post_id, '_wpcom_is_markdown', '1' );

		$this->assertTrue( Post_Meta::has_markdown( $post_id ) );
		$this->assertSame( self::MARKDOWN, get_post_field( 'post_content', $post_id, 'edit' ) );
	}

	/**
	 * Post types without Markdown support are saved as they are.
	 */
	public function test_unsupported_post_type_is_not_converted() {
		register_post_type( 'githuber_plain', array( 'public' => true ) );

		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'githuber_plain',
					'post_status'  => 'publish',
					'post_title'   => 'Plain',
					'post_content' => self::MARKDOWN,
				)
			)
		);

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::MARKDOWN, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
	}

	/**
	 * Comments are stored as written; the plugin never converts them.
	 *
	 * Comment Markdown never ran in 1.x (a typo in its check) and was removed
	 * (decision A4).
	 */
	public function test_comments_are_not_converted() {
		$this->assertSame( array(), $this->plugin_callbacks( 'pre_comment_content' ) );

		$comment_id = wp_new_comment(
			wp_slash(
				array(
					'comment_post_ID'      => self::factory()->post->create(),
					'comment_author'       => 'Reader',
					'comment_author_email' => 'reader@example.org',
					'comment_author_url'   => '',
					'comment_content'      => '**bold** and `code`',
					'comment_type'         => 'comment',
					'user_id'              => get_current_user_id(),
				)
			)
		);

		$this->assertSame( '**bold** and `code`', get_comment( $comment_id )->comment_content );
	}

	/**
	 * A post created in one call (XML-RPC, REST, wp_insert_post) with "&#" in
	 * a code block is flagged as Markdown.
	 *
	 * Before the issue #89 fix the code block was escaped twice, the HTML no
	 * longer matched what wp_insert_post() compares, and the post was left
	 * unflagged, so the edit screen showed HTML.
	 */
	public function test_new_post_with_entity_in_code_is_flagged() {
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_status'  => 'publish',
					'post_title'   => 'One call',
					'post_content' => "```php\necho '&#039;';\n```",
				)
			)
		);

		$this->assertSame(
			'<pre><code class="language-php">echo \'&amp;#039;\';</code></pre>',
			$this->get_raw_post( $post_id )->post_content
		);
		$this->assertTrue( Post_Meta::has_markdown( $post_id ) );
	}

	/**
	 * Posts saved outside wp-admin are stored as sent (F1, decision A3).
	 *
	 * The plugin converts only in admin requests. REST, XML-RPC (which ends
	 * in wp_insert_post()), WP-CLI and cron store the text unconverted. This
	 * is intentional: the XML-RPC code removed in P1 never ran. REST saves
	 * are converted only with `convert_rest_saves` on (test-rest-saves.php).
	 */
	public function test_non_admin_saves_are_not_converted() {
		// Undo set_up(), then boot the plugin as a front-end or REST request.
		$this->markdown->unregister();
		$this->boot_plugin( false );

		$this->assertFalse( is_admin() );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'content_save_pre' ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/posts' );
		$request->set_body_params(
			array(
				'title'   => 'REST',
				'content' => self::MARKDOWN,
				'status'  => 'publish',
			)
		);
		$response = rest_do_request( $request );
		$this->assertSame( 201, $response->get_status() );

		$direct_id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Direct',
					'post_content' => self::MARKDOWN,
					'post_status'  => 'publish',
				)
			)
		);

		foreach ( array( $response->get_data()['id'], $direct_id ) as $post_id ) {
			$raw = $this->get_raw_post( $post_id );

			$this->assertSame( self::MARKDOWN, $raw->post_content );
			$this->assertSame( '', $raw->post_content_filtered );
			$this->assertSame( array(), $this->get_plugin_meta( $post_id ) );
		}
	}

	/**
	 * Without "&#" the one-call path does flag the post.
	 */
	public function test_new_post_in_one_call_is_flagged() {
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_status'  => 'publish',
					'post_title'   => 'One call',
					'post_content' => self::MARKDOWN,
				)
			)
		);

		$this->assertTrue( Post_Meta::has_markdown( $post_id ) );
	}
}
