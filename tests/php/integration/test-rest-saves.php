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
	private function rest( $method, $route, array $params = array() ) {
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
	 * An update that sends no content keeps both fields. Core fills the
	 * content in from the stored HTML; converted, that HTML would replace
	 * the Markdown.
	 */
	public function test_update_without_content_keeps_the_post() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( self::MARKDOWN );
		$before  = $this->get_raw_post( $post_id );

		$response = $this->rest( 'POST', "/posts/{$post_id}", array( 'title' => 'Renamed' ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Renamed', get_post_field( 'post_title', $post_id ) );

		$after = $this->get_raw_post( $post_id );
		$this->assertSame( $before->post_content, $after->post_content );
		$this->assertSame( $before->post_content_filtered, $after->post_content_filtered );

		// The next save with content is converted again.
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
	 * The Markdown the editor gets for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function markdown_of( $post_id ) {
		return $this->rest_saves->markdown_hooks()->edit_handler()->edit_post_content( '', $post_id );
	}
}
