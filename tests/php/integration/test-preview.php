<?php
/**
 * Preview renderer.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Preview_Renderer;
use Githuber\Settings;

/**
 * The preview runs the save pipeline without writing anything
 * (docs/architecture.md 5.3, P3a acceptance).
 */
class Test_Preview extends Githuber_Test_Case {

	/**
	 * Profiles that only affect display have no save snapshot.
	 *
	 * @var string[]
	 */
	const DISPLAY_ONLY_PROFILES = array( 'plain-display' );

	/**
	 * The video embedded by 10-shortcodes.md.
	 *
	 * @var string
	 */
	const VIDEO_URL = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

	/**
	 * YouTube's oEmbed endpoint for VIDEO_URL, as WP_oEmbed asks it.
	 *
	 * @var string
	 */
	const VIDEO_OEMBED = 'https://www.youtube.com/oembed?maxwidth=500&maxheight=750&url=https%3A%2F%2Fwww.youtube.com%2Fwatch%3Fv%3DdQw4w9WgXcQ&';

	/**
	 * Every (profile, fixture) pair with a save snapshot.
	 *
	 * @return array
	 */
	public function data_profile_fixture() {
		$cases = array();

		foreach ( Golden_File::profiles() as $profile_name => $profile ) {
			if ( in_array( $profile_name, self::DISPLAY_ONLY_PROFILES, true ) ) {
				continue;
			}
			foreach ( Golden_File::fixtures() as $fixture_name => $markdown ) {
				$cases[ "{$profile_name}/{$fixture_name}" ] = array( $profile_name, $fixture_name, $markdown );
			}
		}

		return $cases;
	}

	/**
	 * The stored HTML equals the save snapshot, nothing in wp_posts or
	 * wp_postmeta changes, and no HTTP request is made (the suite's guard
	 * fails the test otherwise), even with remote image download switched
	 * on and ticked.
	 *
	 * @dataProvider data_profile_fixture
	 *
	 * @param string $profile_name Profile name.
	 * @param string $fixture_name Fixture name.
	 * @param string $markdown     Fixture Markdown.
	 */
	public function test_preview_matches_save_and_writes_nothing( $profile_name, $fixture_name, $markdown ) {
		$profile = Golden_File::profiles()[ $profile_name ];

		if ( ! empty( $profile['crlf'] ) ) {
			$markdown = str_replace( "\n", "\r\n", $markdown );
		}

		$this->apply_profile( $profile );
		$this->turn_on_remote_images();

		$post_id = $this->create_post();
		$before  = $this->dump_rows();

		$result = $this->renderer()->render( $markdown, $post_id );

		$this->assertSame( $before, $this->dump_rows(), 'The preview changed wp_posts or wp_postmeta.' );

		// After the post exists, so post IDs of later cases do not shift.
		Golden_File::skip_core_difference( $this, "save/{$profile_name}/{$fixture_name}" );
		$this->assertIsArray( $result );
		$this->assertSame( $this->snapshot( "save/{$profile_name}/{$fixture_name}.html" ), $result['stored'] );
	}

	/**
	 * The display HTML is the stored HTML after `the_content`.
	 */
	public function test_display_is_stored_html_through_the_content() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();

		$result = $this->renderer()->render( "# Title\n\nSome *text*.", $post_id );

		$this->assertStringContainsString( '<em>text</em>', $result['stored'] );
		$this->assertSame( apply_filters( 'the_content', $result['stored'] ), $result['display'] );
		$this->assertNotSame( $result['stored'], $result['display'] );
	}

	/**
	 * Every preview starts from a fresh parser (Converter::reset()), so it
	 * equals the first save of a request even when the process already
	 * holds a parser: here one made for other settings (plain Parsedown),
	 * which would not know Markdown Extra.
	 */
	public function test_each_preview_equals_the_first_save_of_a_request() {
		$markdown = Golden_File::fixtures()['11-markdown-extra'];
		$expected = $this->snapshot( 'save/markdown-extra/11-markdown-extra.html' );

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		( new Githuber\Markdown\Converter( new Settings() ) )->to_html( 'Leftover from an earlier conversion.' );

		foreach ( Golden_File::profiles()['markdown-extra']['options'] as $group => $values ) {
			update_option( $group, $values );
		}
		$post_id = $this->create_post();

		$first  = $this->renderer()->render( $markdown, $post_id );
		$second = $this->renderer()->render( $markdown, $post_id );

		$this->assertSame( $expected, $first['stored'] );
		$this->assertSame( $expected, $second['stored'] );
	}

	/**
	 * Issue #209: the `_!_!_` marker that content_save_pre leaves in the
	 * generated HTML is resolved as on save (test-save-path.php pins the
	 * save side).
	 */
	public function test_issue_209_marker_is_resolved_as_on_save() {
		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$markdown = "<div>\n```\n&#169;\n```\n</div>";

		$result = $this->renderer()->render( $markdown, $this->create_post() );

		$this->load_markdown_hooks();
		$saved = $this->get_raw_post( $this->save_markdown_post( $markdown ) )->post_content;

		$this->assertSame( "<div>\n```\n&amp;#169;\n```\n</div>", $saved );
		$this->assertSame( $saved, $result['stored'] );
	}

	/**
	 * An embed that is not cached yet is shown as a link: no oEmbed request
	 * (the guard would fail the test), no `_oembed_` meta (not even the
	 * failure marker) and no oembed_cache post.
	 */
	public function test_uncached_embed_is_a_link_and_nothing_is_stored() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();

		$meta_before  = get_post_meta( $post_id );
		$cache_before = $this->count_oembed_cache_posts();

		$result = $this->renderer()->render( '[embed]' . self::VIDEO_URL . '[/embed]', $post_id );

		$this->assertStringContainsString( '<a href="' . self::VIDEO_URL . '">' . self::VIDEO_URL . '</a>', $result['display'] );
		$this->assertStringNotContainsString( '<iframe', $result['display'] );
		$this->assertSame( $meta_before, get_post_meta( $post_id ) );
		$this->assertSame( $cache_before, $this->count_oembed_cache_posts() );
	}

	/**
	 * A bare URL on its own line (autoembed) behaves the same.
	 */
	public function test_uncached_autoembed_stores_nothing() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();

		$before = $this->dump_rows();

		$result = $this->renderer()->render( "Before\n\n" . self::VIDEO_URL . "\n\nAfter", $post_id );

		$this->assertStringContainsString( self::VIDEO_URL, $result['display'] );
		$this->assertStringNotContainsString( '<iframe', $result['display'] );
		$this->assertSame( $before, $this->dump_rows() );
	}

	/**
	 * An embed the post's display already cached is shown from the cache.
	 */
	public function test_cached_embed_is_shown() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();

		// Display the post once, as a visitor's page view would: WP_Embed
		// fetches the oEmbed (recorded response) and caches it in the meta.
		$this->add_http_fixture( self::VIDEO_OEMBED, 'youtube-oembed-dQw4w9WgXcQ.json' );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$cached          = $GLOBALS['wp_embed']->shortcode( array(), self::VIDEO_URL );
		$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertStringContainsString( '<iframe', $cached );

		$before = $this->dump_rows();
		$result = $this->renderer()->render( '[embed]' . self::VIDEO_URL . '[/embed]', $post_id );

		// wp_filter_content_tags() adds loading="lazy", so compare the frame's source.
		$this->assertStringContainsString( 'src="https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed"', $cached );
		$this->assertStringContainsString( 'src="https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed"', $result['display'] );
		$this->assertSame( $before, $this->dump_rows() );
	}

	/**
	 * The renderer cannot run without a post, so WP_Embed never falls back to an
	 * oembed_cache post: an ID of 0, or of a post that does not exist, is an
	 * error before any filter is added, and nothing is created.
	 */
	public function test_render_needs_a_post() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );

		$before = $this->dump_rows();

		foreach ( array( 0, -1, PHP_INT_MAX ) as $post_id ) {
			$result = $this->renderer()->render( '[embed]' . self::VIDEO_URL . '[/embed]', $post_id );

			$this->assertWPError( $result );
			$this->assertSame( 'githuber_md_preview_no_post', $result->get_error_code() );
		}

		$this->assertSame( $before, $this->dump_rows() );
		$this->assertSame( 0, $this->count_oembed_cache_posts() );
		$this->assert_no_render_filters();
	}

	/**
	 * The temporary filters go even when the conversion throws.
	 */
	public function test_filters_are_removed_when_conversion_throws() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();

		$throw = static function () {
			throw new RuntimeException( 'conversion failed' );
		};
		add_filter( 'content_save_pre', $throw, 5 );

		try {
			$this->renderer()->render( 'Text', $post_id );
			$this->fail( 'The exception did not reach the caller.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'conversion failed', $e->getMessage() );
		}

		remove_filter( 'content_save_pre', $throw, 5 );

		$this->assert_no_render_filters();
	}

	/**
	 * The temporary filters go, and the global post comes back, when
	 * `the_content` throws.
	 */
	public function test_filters_and_post_are_restored_when_display_throws() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();
		$other   = get_post( $this->create_post() );

		$GLOBALS['post'] = $other; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$throw = static function () {
			throw new RuntimeException( 'display failed' );
		};
		add_filter( 'the_content', $throw, 1 );

		try {
			$this->renderer()->render( 'Text', $post_id );
			$this->fail( 'The exception did not reach the caller.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'display failed', $e->getMessage() );
		}

		remove_filter( 'the_content', $throw, 1 );

		$this->assertSame( $other, $GLOBALS['post'] );
		$this->assert_no_render_filters();
	}

	/**
	 * After a successful render the filters are gone and the global post is
	 * what it was.
	 */
	public function test_filters_and_post_are_restored_after_render() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$post_id = $this->create_post();
		$other   = get_post( $this->create_post() );

		$GLOBALS['post'] = $other; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->renderer()->render( 'Text', $post_id );

		$this->assertSame( $other, $GLOBALS['post'] );
		$this->assert_no_render_filters();
	}

	/**
	 * The oEmbed write guard only covers `_oembed_` keys of the previewed
	 * post; other meta writes during render() are not touched.
	 */
	public function test_meta_guard_is_limited_to_oembed_keys_of_the_post() {
		$renderer = $this->renderer();

		$this->assertNull( $renderer->skip_oembed_cache( null, 5, '_oembed_abc' ), 'Outside render() nothing is skipped.' );
		$this->assertFalse( $renderer->skip_remote_oembed( false ) );
		$this->assertSame( '<p>local</p>', $renderer->skip_remote_oembed( '<p>local</p>' ) );
		$this->assertFalse( $renderer->skip_remote_oembed( null ) );
	}

	/**
	 * Assert that none of render()'s temporary filters is left.
	 */
	private function assert_no_render_filters() {
		$this->assertSame( array(), $this->plugin_callbacks( 'content_save_pre' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'pre_oembed_result' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'update_post_metadata' ) );
	}

	/**
	 * Switch remote image download on and tick its box, as the edit form would.
	 */
	private function turn_on_remote_images() {
		$options                       = (array) get_option( 'githuber_markdown', array() );
		$options['fetch_remote_image'] = 'yes';
		update_option( 'githuber_markdown', $options );

		$this->set_request( array(), array( 'fetch_remote_image' => 'yes' ) );
	}

	/**
	 * A draft by the current user.
	 *
	 * @return int Post ID.
	 */
	private function create_post() {
		return self::factory()->post->create(
			array(
				'post_author'  => get_current_user_id(),
				'post_status'  => 'draft',
				'post_content' => 'Stored before the preview.',
			)
		);
	}

	/**
	 * A renderer with the current settings.
	 *
	 * @return Preview_Renderer
	 */
	private function renderer() {
		return new Preview_Renderer( new Settings() );
	}

	/**
	 * Every row of wp_posts and wp_postmeta.
	 *
	 * @return array
	 */
	private function dump_rows() {
		global $wpdb;

		return array(
			'posts'    => $wpdb->get_results( "SELECT * FROM {$wpdb->posts} ORDER BY ID", ARRAY_A ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'postmeta' => $wpdb->get_results( "SELECT * FROM {$wpdb->postmeta} ORDER BY meta_id", ARRAY_A ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		);
	}

	/**
	 * Number of oembed_cache posts.
	 *
	 * @return int
	 */
	private function count_oembed_cache_posts() {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'oembed_cache'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * A golden snapshot, read only (this test never writes snapshots).
	 *
	 * @param string $relative Path under tests/golden/expected.
	 * @return string
	 */
	private function snapshot( $relative ) {
		$path = Golden_File::root() . '/expected/' . $relative;

		$this->assertFileExists( $path );

		return file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
}
