<?php
/**
 * Details of the save path that the golden fixtures do not reach.
 *
 * @package Githuber\Tests
 */

/**
 * Pins steps of Save_Handler and Converter that change stored output only
 * for unusual input: the trailing-whitespace trim, the `_!_!_` marker of
 * issue #209 when content_save_pre preserves a fenced block inside the
 * generated HTML, and restoring a revision without an extra revision.
 */
class Test_Save_Path extends Githuber_Test_Case {

	/**
	 * Log in and load the posting hooks with the default settings.
	 */
	public function set_up() {
		parent::set_up();

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$this->load_markdown_hooks();
	}

	/**
	 * The HTML is stored without trailing whitespace. Parsedown keeps the
	 * spaces after a raw HTML block at the end of the text.
	 */
	public function test_trailing_whitespace_is_trimmed() {
		$post_id = $this->save_markdown_post( "Text\n\n<div>end</div>   \t" );

		$this->assertSame( "<p>Text</p>\n<div>end</div>", $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * The editor's "Page break" button inserts `<!--nextpage-->` on its own
	 * line. It survives the save between the paragraphs, so WordPress splits
	 * the post into two pages.
	 */
	public function test_page_break_splits_the_post() {
		$post_id = $this->save_markdown_post( "First\n<!--nextpage-->\nSecond" );
		$html    = $this->get_raw_post( $post_id )->post_content;

		$this->assertSame( "<p>First</p>\n<!--nextpage-->\n<p>Second</p>", $html );

		$post = get_post( $post_id );
		setup_postdata( $post );
		$this->assertSame( 2, $GLOBALS['numpages'] );
		wp_reset_postdata();
	}

	/**
	 * A raw HTML block that contains ``` lines passes through Parsedown
	 * unchanged, and its HTML stays HTML: content_save_pre runs on the
	 * generated HTML without preserve_code_blocks(), so no "code block" is
	 * escaped there and no issue #209 marker is left. Until 2.0.1 the
	 * entity came out as `&amp;#169;`, shown as text instead of "©".
	 */
	public function test_fence_lines_in_html_stay_html() {
		$post_id = $this->save_markdown_post( "<div>\n```\n&#169;\n```\n</div>" );
		$html    = $this->get_raw_post( $post_id )->post_content;

		$this->assertStringNotContainsString( '_!_!_', $html );
		$this->assertSame( "<div>\n```\n&#169;\n```\n</div>", $html );
	}

	/**
	 * A longer fence holds a shorter one: the inner fence is code, the text
	 * between two such blocks is a paragraph, and the editor gets the
	 * Markdown back as written, so saving it again stores the same. Until
	 * 2.0.1 the HTML lines that start with ``` were taken for a fence on the
	 * second pass of content_save_pre, and the paragraph was stored escaped.
	 */
	public function test_nested_fence_round_trips() {
		$markdown = "````markdown\n```js\nnested(\"<b>\");\n```\n````\n\nAfter.\n\n````md\n```\nlast\n```\n````";

		$post_id = $this->save_markdown_post( $markdown );
		$html    = $this->get_raw_post( $post_id )->post_content;

		$this->assertSame( "<pre><code class=\"language-markdown\">```js\nnested(\"&lt;b&gt;\");\n```</code></pre>\n<p>After.</p>\n<pre><code class=\"language-md\">```\nlast\n```</code></pre>", $html );

		$this->simulate_new_request();
		$edit = apply_filters( 'edit_post_content', $html, $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$this->assertSame( $markdown, $edit );

		$this->simulate_new_request();
		$this->save_markdown_post( $edit, $post_id );
		$this->assertSame( $html, $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * A fence closed by a longer one, which Parsedown accepts: its inside is
	 * still escaped before KSES, so an author without unfiltered_html keeps
	 * the markup of the code sample as text.
	 */
	public function test_longer_closing_fence_keeps_code_from_kses() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$post_id = $this->save_markdown_post( "```html\n<script>alert(1)</script>\n````\n\nAfter." );

		$this->assertSame( "<pre><code class=\"language-html\">&lt;script&gt;alert(1)&lt;/script&gt;</code></pre>\n<p>After.</p>", $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * Markdown stored before this version opens unchanged: a long fence's
	 * inside was stored as written, so a literal entity in it stays one.
	 */
	public function test_stored_long_fence_opens_unchanged() {
		$post_id = $this->save_markdown_post( 'x' );
		$stored  = "````markdown\n&lt;b&gt; is how you write <b>\n````";

		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content_filtered' => $stored ), array( 'ID' => $post_id ) );
		clean_post_cache( $post_id );
		$this->simulate_new_request();

		$this->assertSame( $stored, apply_filters( 'edit_post_content', '', $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	/**
	 * The save hands Save_Handler::convert() the remote image decision of
	 * filter_post_data(): images are copied only with the option on and the
	 * box ticked, and the copy replaces the URL in the HTML and in the
	 * Markdown (test-remote-images.php covers the copying itself).
	 */
	public function test_save_passes_the_remote_image_decision() {
		// A public address written as an IP: wp_http_validate_url() needs no
		// DNS lookup for it. The guard answers; nothing leaves the machine.
		$remote = 'https://93.184.216.34/a.png';
		$text   = '![x](' . $remote . ')';
		$png    = file_get_contents( dirname( __DIR__ ) . '/fixtures/images/image.png' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$asked  = 0;

		add_filter(
			'pre_http_request',
			static function ( $response, $args, $url ) use ( $remote, $png, &$asked ) {
				if ( $remote !== $url ) {
					return $response;
				}
				++$asked;
				return array(
					'headers'  => array( 'content-type' => 'image/png' ),
					'body'     => $png,
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			5,
			3
		);

		$options                       = get_option( 'githuber_markdown' );
		$options['fetch_remote_image'] = 'yes';
		update_option( 'githuber_markdown', $options );
		$this->simulate_new_request();

		$this->set_request( array(), array() );
		$saved = $this->get_raw_post( $this->save_markdown_post( $text ) );
		$this->assertStringContainsString( $remote, $saved->post_content, 'Box not ticked.' );
		$this->assertSame( 0, $asked );

		$this->set_request( array(), array( 'fetch_remote_image' => 'yes' ) );
		$post_id = $this->save_markdown_post( $text );
		$saved   = $this->get_raw_post( $post_id );
		$uploads = wp_upload_dir();
		$pattern = '#' . preg_quote( $uploads['url'], '#' ) . '/post-' . $post_id . '-[0-9a-f]+\.png#';

		$this->assertSame( 1, $asked );
		$this->assertMatchesRegularExpression( $pattern, $saved->post_content );
		$this->assertMatchesRegularExpression( $pattern, $saved->post_content_filtered );
		$this->assertStringNotContainsString( $remote, $saved->post_content_filtered );

		preg_match( $pattern, $saved->post_content, $match );
		wp_delete_file( $uploads['path'] . '/' . basename( $match[0] ) );
	}

	/**
	 * Restoring a revision adds the one revision core makes, not a second
	 * one for the plugin's own update of the post.
	 */
	public function test_restore_adds_no_extra_revision() {
		$post_id = $this->save_markdown_post( "# One\n\nFirst." );
		$this->save_markdown_post( "# Two\n\nSecond.", $post_id );

		$revisions = wp_get_post_revisions( $post_id, array( 'order' => 'ASC' ) );
		$count     = count( $revisions );

		wp_restore_post_revision( reset( $revisions )->ID );

		$this->assertCount( $count + 1, wp_get_post_revisions( $post_id ) );
	}
}
