<?php
/**
 * Markdown saves through the core REST API (issue #415).
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;
use Githuber\Rest\Rest_Saves;
use Githuber\Settings;

/**
 * With `convert_rest_saves` on, a REST save behaves as an editor save: the
 * Markdown is converted, an update without content keeps the stored post,
 * and the edit context reads the Markdown back. Off, REST saves are stored
 * as sent (test-storage.php, F1).
 */
class Test_Rest_Saves extends Githuber_Test_Case {

	const MARKDOWN = "# Title\n\nSome **bold** text.\n\n```php\nif (\$a < \$b) {}\n```";

	const HTML = "<h1>Title</h1>\n<p>Some <strong>bold</strong> text.</p>\n<pre><code class=\"language-php\">if (\$a &lt; \$b) {}</code></pre>";

	/**
	 * The REST save hooks of the test, once registered.
	 *
	 * @var Rest_Saves|null
	 */
	private $rest_saves;

	/**
	 * Remove the hooks a test registered.
	 */
	public function tear_down() {
		if ( $this->rest_saves ) {
			$this->rest_saves->markdown_hooks()->unregister();

			foreach ( array( 'post', 'page' ) as $post_type ) {
				remove_all_filters( "rest_pre_insert_{$post_type}" );
				remove_all_filters( "rest_prepare_{$post_type}" );
			}
			remove_filter( 'rest_request_after_callbacks', array( $this->rest_saves, 'clear_marks' ) );
			$this->rest_saves = null;
		}

		parent::tear_down();
	}

	/**
	 * Default settings with `convert_rest_saves` set, and Prism on so the
	 * feature meta has a value.
	 *
	 * @param string $value yes or no.
	 */
	private function use_option( $value ) {
		$profile = Golden_File::profiles()['defaults'];

		$profile['options']['githuber_markdown']['convert_rest_saves'] = $value;
		$profile['options']['githuber_modules']['support_prism']       = 'yes';
		$this->apply_profile( $profile );
	}

	/**
	 * Register the REST save path as Plugin::register_rest_saves() does in a
	 * REST request.
	 *
	 * @return bool What register() returned.
	 */
	private function register_rest_saves() {
		$this->rest_saves = new Rest_Saves( new Settings() );

		return $this->rest_saves->register();
	}

	/**
	 * Send a request to wp/v2.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route under wp/v2.
	 * @param array  $params Body or query parameters.
	 * @return WP_REST_Response
	 */
	public function rest( $method, $route, array $params = array() ) {
		$request = new WP_REST_Request( $method, '/wp/v2' . $route );

		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}

		return rest_do_request( $request );
	}

	/**
	 * Create a post through REST.
	 *
	 * @param string $content Content.
	 * @return int Post ID.
	 */
	private function rest_create( $content ) {
		$response = $this->rest(
			'POST',
			'/posts',
			array(
				'title'   => 'REST',
				'content' => $content,
				'status'  => 'publish',
			)
		);
		$this->assertSame( 201, $response->get_status() );

		return $response->get_data()['id'];
	}

	/**
	 * Off, the default: nothing is registered and REST saves are stored as
	 * sent.
	 */
	public function test_off_by_default() {
		$this->apply_profile( Golden_File::profiles()['defaults'] );

		$this->assertFalse( $this->register_rest_saves() );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );

		$raw = $this->get_raw_post( $this->rest_create( self::MARKDOWN ) );

		$this->assertSame( self::MARKDOWN, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
	}

	/**
	 * In wp-admin the admin registers the save path; the REST one stays out,
	 * so the hooks are not added twice.
	 */
	public function test_not_registered_in_admin() {
		$this->use_option( 'yes' );
		set_current_screen( 'dashboard' );

		$this->assertFalse( $this->register_rest_saves() );
		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );
	}

	/**
	 * A route dispatched without a REST request (a page or wp-admin
	 * preloading it) does not load the save path.
	 */
	public function test_plugin_loads_it_only_for_rest_requests() {
		$this->use_option( 'yes' );

		$this->assertFalse( defined( 'REST_REQUEST' ) && REST_REQUEST );

		( new Githuber\Plugin() )->register_rest_saves();

		$this->assertSame( array(), $this->plugin_callbacks( 'wp_insert_post_data' ) );
	}

	/**
	 * On: a REST create stores the HTML, the Markdown, the flag and the
	 * feature meta of the code block, as an editor save does.
	 */
	public function test_create_is_converted() {
		$this->use_option( 'yes' );
		$this->assertTrue( $this->register_rest_saves() );

		$post_id = $this->rest_create( self::MARKDOWN );
		$raw     = $this->get_raw_post( $post_id );

		$this->assertSame( self::HTML, $raw->post_content );
		$this->assertSame( self::MARKDOWN, $this->markdown_of( $post_id ) );

		$meta = $this->get_plugin_meta( $post_id );
		$this->assertSame( '1', $meta['_is_githuber_markdown'] );
		$this->assertSame( 'php,markup-templating', $meta['_githuber_prismjs'] );
	}

	/**
	 * After a save without content, the next save with content is converted
	 * again: the mark is per save, not per post.
	 */
	public function test_content_write_after_one_without_is_converted() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		$this->rest( 'POST', "/posts/{$post_id}", array( 'title' => 'Renamed' ) );
		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => 'Changed *text*.' ) );

		$this->assertSame( '<p>Changed <em>text</em>.</p>', $this->get_raw_post( $post_id )->post_content );
		$this->assertSame( 'Changed *text*.', $this->markdown_of( $post_id ) );
	}

	/**
	 * The edit context reads the Markdown, so reading a post and sending it
	 * back stores the same post. The view context has no raw content.
	 */
	public function test_edit_context_round_trips() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		$before  = $this->get_raw_post( $post_id );

		$read = $this->rest( 'GET', "/posts/{$post_id}", array( 'context' => 'edit' ) )->get_data();
		$this->assertSame( self::MARKDOWN, $read['content']['raw'] );
		$this->assertStringContainsString( '<strong>bold</strong>', $read['content']['rendered'] );

		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => $read['content']['raw'] ) );

		$after = $this->get_raw_post( $post_id );
		$this->assertSame( $before->post_content, $after->post_content );
		$this->assertSame( $before->post_content_filtered, $after->post_content_filtered );

		$view = $this->rest( 'GET', "/posts/{$post_id}" )->get_data();
		$this->assertArrayNotHasKey( 'raw', $view['content'] );
	}

	/**
	 * A post switched to the rich editor (per-post value `no`) is stored as
	 * sent and read back as stored, as from the editor.
	 */
	public function test_rich_editor_post_is_stored_as_sent() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );

		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => '<p>*Rich*</p>' ) );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>*Rich*</p>', $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );

		$read = $this->rest( 'GET', "/posts/{$post_id}", array( 'context' => 'edit' ) )->get_data();
		$this->assertSame( '<p>*Rich*</p>', $read['content']['raw'] );
	}

	/**
	 * Saves in a REST request that do not write the request's content keep
	 * the stored post: Markdown source, HTML and flag. Core hands them the
	 * stored HTML; converted as Markdown, it replaced the source.
	 *
	 * @return array<string, array{0: callable}>
	 */
	public function saves_without_content() {
		return array(
			'trash'                        => array(
				function ( $test, $post_id ) {
					$response = $test->rest( 'DELETE', "/posts/{$post_id}" );
					$test->assertSame( 200, $response->get_status() );
					$test->assertSame( 'trash', get_post_status( $post_id ) );
				},
			),
			'title only'                   => array(
				function ( $test, $post_id ) {
					$test->rest( 'POST', "/posts/{$post_id}", array( 'title' => 'Renamed' ) );
					$test->assertSame( 'Renamed', get_post_field( 'post_title', $post_id ) );
				},
			),
			'another plugin updates in it' => array(
				function ( $test, $post_id ) {
					$update = function ( $post ) {
						wp_update_post(
							array(
								'ID'           => $post->ID,
								'post_excerpt' => 'By another plugin',
							)
						);
					};
					add_action( 'rest_after_insert_post', $update );
					$test->rest( 'POST', "/posts/{$post_id}", array( 'title' => 'Renamed' ) );
					remove_action( 'rest_after_insert_post', $update );
					$test->assertSame( 'By another plugin', get_post_field( 'post_excerpt', $post_id ) );
				},
			),
			'content without raw'          => array(
				function ( $test, $post_id ) {
					$response = $test->rest( 'POST', "/posts/{$post_id}", array( 'content' => array( 'rendered' => '<p>x</p>' ) ) );
					$test->assertSame( 200, $response->get_status() );
				},
			),
			'switched to the rich editor'  => array(
				function ( $test, $post_id ) {
					update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );
					$test->rest( 'POST', "/posts/{$post_id}", array( 'status' => 'draft' ) );
					$test->assertSame( 'draft', get_post_status( $post_id ) );
				},
			),
		);
	}

	/**
	 * A save without new content keeps the stored post.
	 *
	 * @dataProvider saves_without_content
	 *
	 * @param callable $save Makes the save: ( $test, $post_id ).
	 */
	public function test_save_without_content_keeps_the_post( $save ) {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		$before  = $this->get_raw_post( $post_id );

		$save( $this, $post_id );

		$after = $this->get_raw_post( $post_id );
		$this->assertSame( $before->post_content_filtered, $after->post_content_filtered );
		$this->assertSame( $before->post_content, $after->post_content );
		$this->assertSame( '1', get_post_meta( $post_id, Post_Meta::MARKDOWN, true ) );
	}

	/**
	 * An empty `content` is content: the post is emptied, as from the
	 * editor.
	 */
	public function test_empty_content_is_a_content_write() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => '' ) );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '', $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
	}

	/**
	 * A Markdown post switched to the rich editor and saved with content
	 * loses its stale Markdown, as when saved from the rich editor
	 * (decision A1).
	 */
	public function test_switched_post_saved_with_content_drops_its_markdown() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		update_post_meta( $post_id, Post_Meta::ENABLED, 'no' );

		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => '<p>Rich</p>' ) );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>Rich</p>', $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
		$this->assertSame( '', get_post_meta( $post_id, Post_Meta::MARKDOWN, true ) );
	}

	/**
	 * The Markdown the editor gets for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function markdown_of( $post_id ) {
		return $this->rest_saves->markdown_hooks()->edit_handler()->edit_post_content( '', $post_id );
	}
}
