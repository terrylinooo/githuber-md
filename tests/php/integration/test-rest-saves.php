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
	 * Keep the loaded plugin's own REST save path out: the tests register
	 * theirs. rest_api_init runs when a test first starts the REST server,
	 * and with the option on the plugin would add a second set of hooks.
	 * The test case restores the hook after each test.
	 */
	public function set_up() {
		parent::set_up();

		global $wp_filter;

		if ( empty( $wp_filter['rest_api_init'] ) ) {
			return;
		}

		foreach ( $wp_filter['rest_api_init']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Githuber\Plugin && 'register_rest_saves' === $callback['function'][1] ) {
					remove_action( 'rest_api_init', $callback['function'], $priority );
				}
			}
		}
	}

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
	 * The plugin registers the REST save path on rest_api_init without
	 * waiting for REST_REQUEST, which is not defined yet when another plugin
	 * starts the REST server during init (as here, in a test). REST saves
	 * are converted; a save or an edit read outside the REST routes in the
	 * same request is left alone: no edit filter, no conversion.
	 */
	public function test_plugin_registers_before_rest_request_is_known() {
		$this->use_option( 'yes' );
		$this->assertFalse( defined( 'REST_REQUEST' ) && REST_REQUEST );

		$plugin = new Githuber\Plugin();
		$plugin->register_rest_saves();
		$plugin->register_rest_saves();

		$this->assertSame( array( 'filter_post_data@10' ), $this->plugin_callbacks( 'wp_insert_post_data' ) );
		$this->assertSame( array(), $this->plugin_callbacks( 'edit_post_content' ) );

		$rest_id = $this->rest_create( self::MARKDOWN );
		$this->assertSame( self::HTML, $this->get_raw_post( $rest_id )->post_content );

		$direct_id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Direct',
					'post_content' => self::MARKDOWN,
					'post_status'  => 'publish',
				)
			)
		);
		$raw       = $this->get_raw_post( $direct_id );
		$this->assertSame( self::MARKDOWN, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );

		$this->assertSame( self::HTML, get_post_field( 'post_content', $rest_id, 'raw' ) );
		$this->assertStringNotContainsString( '**bold**', get_post_field( 'post_content', $rest_id, 'edit' ) );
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
	 * A media description is not Markdown: its fenced text is stored as
	 * sent, not escaped for a conversion that never comes.
	 */
	public function test_media_description_is_stored_as_sent() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$description   = "Intro\n\n```\n<b>x</b> & y\n```";
		$attachment_id = self::factory()->attachment->create_object( 'x.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );

		$response = $this->rest( 'POST', "/media/{$attachment_id}", array( 'description' => $description ) );
		$this->assertSame( 200, $response->get_status() );

		$this->assertSame( $description, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * Create a Markdown post and an autosave of it with content.
	 *
	 * @param string $markdown The autosave's Markdown.
	 * @return array{0: int, 1: int, 2: array} Post ID, autosave ID, response data.
	 */
	private function create_autosave( $markdown ) {
		$post_id  = $this->rest_create( self::MARKDOWN );
		$response = $this->rest( 'POST', "/posts/{$post_id}/autosaves", array( 'content' => $markdown ) );
		$this->assertSame( 200, $response->get_status() );

		$autosave_id = $response->get_data()['id'];
		$this->assertSame( 'revision', get_post_type( $autosave_id ) );

		return array( $post_id, $autosave_id, $response->get_data() );
	}

	/**
	 * An autosave with content is converted, and read back as Markdown, in
	 * the response and in the edit context.
	 *
	 * In its own process: the autosave route defines DOING_AUTOSAVE, and
	 * no later test in this process would get a revision.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_autosave_reads_back_as_markdown() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$markdown = 'Auto **draft**.';

		list( $post_id, $autosave_id, $created ) = $this->create_autosave( $markdown );

		$raw = $this->get_raw_post( $autosave_id );
		$this->assertSame( '<p>Auto <strong>draft</strong>.</p>', $raw->post_content );
		$this->assertSame( $markdown, $raw->post_content_filtered );
		$this->assertSame( $markdown, $created['content']['raw'] );

		$read = $this->rest( 'GET', "/posts/{$post_id}/autosaves/{$autosave_id}", array( 'context' => 'edit' ) )->get_data();
		$this->assertSame( $markdown, $read['content']['raw'] );

		// The post itself is not touched by its autosave.
		$this->assertSame( self::HTML, $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * An autosave that sends only a title keeps the autosave's Markdown:
	 * core fills in the autosave's HTML, which is not Markdown.
	 *
	 * In its own process: the autosave route defines DOING_AUTOSAVE, and
	 * no later test in this process would get a revision.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_autosave_without_content_keeps_its_markdown() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		list( $post_id, $autosave_id ) = $this->create_autosave( 'Auto **draft**.' );
		$before                        = $this->get_raw_post( $autosave_id );

		$this->rest( 'POST', "/posts/{$post_id}/autosaves", array( 'title' => 'Only the title' ) );
		$this->assertSame( 'Only the title', get_post_field( 'post_title', $autosave_id ) );

		$after = $this->get_raw_post( $autosave_id );
		$this->assertSame( $before->post_content, $after->post_content );
		$this->assertSame( $before->post_content_filtered, $after->post_content_filtered );
	}

	/**
	 * Posts a plugin may insert while core's REST save is under way: their
	 * type, the priority of its rest_pre_insert filter (PHP_INT_MAX, added
	 * after the plugin's, runs after the mark is made), and their content,
	 * which may be the very content sent.
	 *
	 * @return array<string, array{0: string, 1: int, 2: string}>
	 */
	public function companion_posts() {
		return array(
			'edited as Markdown, before the mark'    => array( 'post', 20, '<p>Audit *x*</p>' ),
			'edited as Markdown, after the mark'     => array( 'post', PHP_INT_MAX, '<p>Audit *x*</p>' ),
			'same content, after the mark'           => array( 'post', PHP_INT_MAX, self::MARKDOWN ),
			'not edited as Markdown, after the mark' => array( 'githuber_audit', PHP_INT_MAX, '<p>Audit *x*</p>' ),
		);
	}

	/**
	 * The mark belongs to the REST write it was made for. A post a plugin
	 * inserts from a rest_pre_insert filter shares the new-post ID 0, and
	 * may share the content, but not the write's key: it is stored as sent,
	 * and the REST post is still converted.
	 *
	 * @dataProvider companion_posts
	 *
	 * @param string $post_type Type of the plugin's post.
	 * @param int    $priority  Priority of the plugin's filter.
	 * @param string $companion Content of the plugin's post.
	 */
	public function test_mark_belongs_to_the_rest_write( $post_type, $priority, $companion ) {
		$this->use_option( 'yes' );
		$this->register_rest_saves();
		register_post_type( 'githuber_audit' );

		$insert = function ( $prepared_post ) use ( $post_type, $companion ) {
			wp_insert_post(
				wp_slash(
					array(
						'post_type'    => $post_type,
						'post_title'   => 'Audit',
						'post_content' => $companion,
						'post_status'  => 'publish',
					)
				)
			);
			return $prepared_post;
		};
		add_filter( 'rest_pre_insert_post', $insert, $priority );

		$post_id = $this->rest_create( self::MARKDOWN );

		$this->assertSame( self::HTML, $this->get_raw_post( $post_id )->post_content );

		$audit = get_posts(
			array(
				'post_type'   => $post_type,
				'title'       => 'Audit',
				'post_status' => 'any',
			)
		);
		$this->assertCount( 1, $audit );

		$raw = $this->get_raw_post( $audit[0]->ID );
		$this->assertSame( $companion, $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
	}

	/**
	 * A REST update sent as a form with an `_inline_edit` field is still a
	 * REST write: its Markdown is converted. Only wp-admin's Quick Edit,
	 * which sends the HTML, skips the conversion.
	 */
	public function test_inline_edit_field_does_not_skip_a_rest_write() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( 'First *one*.' );

		// A form-encoded request fills $_POST, as rest_do_request() does not.
		$_POST['_inline_edit'] = 'x'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Test request.
		try {
			$this->rest(
				'POST',
				"/posts/{$post_id}",
				array(
					'content'      => 'Second *two*.',
					'_inline_edit' => 'x',
				)
			);
		} finally {
			unset( $_POST['_inline_edit'] );
		}

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>Second <em>two</em>.</p>', $raw->post_content );
		$this->assertSame( 'Second *two*.', $raw->post_content_filtered );
	}

	/**
	 * A REST request a plugin dispatches while the outer write is under way
	 * forgets only its own marks when it ends: the outer post is converted.
	 */
	public function test_nested_request_keeps_the_outer_mark() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$test   = $this;
		$nested = function ( $prepared_post ) use ( $test ) {
			$test->assertSame( 200, $test->rest( 'GET', '/posts' )->get_status() );
			return $prepared_post;
		};
		add_filter( 'rest_pre_insert_post', $nested, PHP_INT_MAX );

		$post_id = $this->rest_create( self::MARKDOWN );

		$this->assertSame( self::HTML, $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * An attachment saved while a REST write is marked keeps its description
	 * as sent (issue #420). Its fenced text is escaped for the pending
	 * conversion, and attachments skip wp_insert_post_data, so the escaping
	 * is undone on wp_insert_attachment_data. The REST post is converted.
	 */
	public function test_attachment_saved_during_a_rest_write_keeps_its_description() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$description   = "Intro\n\n```\n<b>x</b> & y\n```";
		$attachment_id = self::factory()->attachment->create_object( 'x.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );

		$save_attachment = function ( $prepared_post ) use ( $attachment_id, $description ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $attachment_id,
						'post_content' => $description,
					)
				)
			);
			return $prepared_post;
		};
		add_filter( 'rest_pre_insert_post', $save_attachment, PHP_INT_MAX );

		$post_id = $this->rest_create( self::MARKDOWN );

		$this->assertSame( $description, get_post_field( 'post_content', $attachment_id, 'raw' ) );
		$this->assertSame( self::HTML, $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * A write that fails after it was marked leaves no mark once its
	 * request ends: a media description saved next is not escaped for a
	 * conversion that will not come.
	 */
	public function test_failed_write_leaves_no_mark() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$refuse = function () {
			return new WP_Error( 'refused', 'Refused.', array( 'status' => 400 ) );
		};
		add_filter( 'rest_pre_insert_post', $refuse, PHP_INT_MAX );

		$response = $this->rest( 'POST', '/posts', array( 'content' => self::MARKDOWN ) );
		$this->assertSame( 400, $response->get_status() );

		remove_filter( 'rest_pre_insert_post', $refuse, PHP_INT_MAX );

		$description   = "Intro\n\n```\n<b>x</b> & y\n```";
		$attachment_id = self::factory()->attachment->create_object( 'x.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
		$this->rest( 'POST', "/media/{$attachment_id}", array( 'description' => $description ) );

		$this->assertSame( $description, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * Restoring a revision in a request with the REST save path restores
	 * both fields, as core copies them. The admin's restore, which saves the
	 * Markdown to be converted again, is not on this path: that save would
	 * not be converted, and the Markdown would replace the HTML.
	 */
	public function test_revision_restore_restores_both_fields() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( 'Version **one**.' );
		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => 'Version **two**.' ) );
		$this->rest( 'POST', "/posts/{$post_id}", array( 'content' => 'Version **three**.' ) );

		$revision = null;
		foreach ( wp_get_post_revisions( $post_id ) as $candidate ) {
			if ( 'Version **two**.' === $candidate->post_content_filtered ) {
				$revision = $candidate;
			}
		}
		$this->assertNotNull( $revision );

		wp_restore_post_revision( $revision->ID );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>Version <strong>two</strong>.</p>', $raw->post_content );
		$this->assertSame( 'Version **two**.', $raw->post_content_filtered );
	}

	/**
	 * The Markdown `0` is read back as `0`, not as its HTML: PHP takes the
	 * string for empty.
	 */
	public function test_markdown_zero_round_trips() {
		$this->use_option( 'yes' );
		$this->register_rest_saves();

		$post_id = $this->rest_create( '0' );
		$raw     = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>0</p>', $raw->post_content );
		$this->assertSame( '0', $raw->post_content_filtered );

		$read = $this->rest( 'GET', "/posts/{$post_id}", array( 'context' => 'edit' ) )->get_data();
		$this->assertSame( '0', $read['content']['raw'] );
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
