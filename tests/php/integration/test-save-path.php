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
	 * Issue #209 marker inside the generated HTML.
	 *
	 * A raw HTML block that contains a ``` fence passes through Parsedown
	 * unchanged. content_save_pre then runs on the HTML and preserves that
	 * "code block", turning `&#` into the `_!_!_` marker; the last step of
	 * the save turns the marker into `&amp;#`. The result is what 1.x stores.
	 */
	public function test_issue_209_marker_in_html_is_resolved() {
		$post_id = $this->save_markdown_post( "<div>\n```\n&#169;\n```\n</div>" );
		$html    = $this->get_raw_post( $post_id )->post_content;

		$this->assertStringNotContainsString( '_!_!_', $html );
		$this->assertSame( "<div>\n```\n&amp;#169;\n```\n</div>", $html );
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
