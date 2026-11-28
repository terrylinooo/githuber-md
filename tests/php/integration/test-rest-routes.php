<?php
/**
 * REST routes: registration, permissions, preview, per-post switch, HTML to
 * Markdown.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * Covers docs/architecture.md 5.3, 5.5, 7.7 and the P3a acceptance (nonce and
 * capability, permission matrix, preview limit), Round 11.
 */
class Test_Rest_Routes extends Githuber_Test_Case {

	/**
	 * Namespace of the plugin's routes.
	 *
	 * @var string
	 */
	const NS = '/githuber-md/v1';

	/**
	 * The routes the plugin registers.
	 *
	 * @var string[]
	 */
	const ROUTES = array( 'preview', 'switch', 'html-to-markdown', 'images' );

	/**
	 * Users by name.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Posts by owner name.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Users and posts; every feature on.
	 */
	public function set_up() {
		parent::set_up();

		foreach ( array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' ) as $role ) {
			$this->users[ $role ] = self::factory()->user->create( array( 'role' => $role ) );
		}

		foreach ( array( 'administrator', 'author', 'contributor' ) as $owner ) {
			$this->posts[ $owner ] = self::factory()->post->create(
				array(
					'post_author' => $this->users[ $owner ],
					'post_status' => 'draft',
				)
			);
		}

		$this->set_features( 'yes' );
	}

	/**
	 * Clean up the uploads made by the image route.
	 */
	public function tear_down() {
		$this->remove_added_uploads();
		parent::tear_down();
	}

	/**
	 * Every route of the namespace has a permission callback of the plugin
	 * (never __return_true) and a required `post_id` argument.
	 */
	public function test_every_route_has_a_post_permission_and_post_id() {
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global.
		$routes                    = rest_get_server()->get_routes( 'githuber-md/v1' );
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global.

		unset( $routes[ self::NS ] );

		// The settings route (P6) is about the site, not a post: its
		// permission is manage_options (test-rest-settings.php).
		$this->assertArrayHasKey( self::NS . '/settings', $routes );
		unset( $routes[ self::NS . '/settings' ] );

		$this->assertEqualsCanonicalizing(
			array( self::NS . '/preview', self::NS . '/posts/(?P<post_id>\d+)/markdown', self::NS . '/html-to-markdown', self::NS . '/images' ),
			array_keys( $routes )
		);

		foreach ( $routes as $route => $handlers ) {
			foreach ( $handlers as $handler ) {
				$this->assertArrayHasKey( 'permission_callback', $handler, $route );
				$this->assertIsArray( $handler['permission_callback'], "{$route}: the permission callback must be the controller's." );
				$this->assertNotSame( '__return_true', $handler['permission_callback'], $route );
				$this->assertArrayHasKey( 'post_id', $handler['args'], "{$route} has no post_id argument." );
				$this->assertTrue( $handler['args']['post_id']['required'], "{$route}: post_id must be required." );

				// No nonce of its own: no argument looks like one.
				foreach ( array_keys( $handler['args'] ) as $arg ) {
					$this->assertStringNotContainsString( 'nonce', $arg, $route );
				}
			}
		}
	}

	/**
	 * The permission check is on the request's post: a route without
	 * `post_id` is rejected by validation, and a post the user cannot edit
	 * is rejected by the permission callback.
	 */
	public function test_missing_post_id_is_rejected() {
		wp_set_current_user( $this->users['administrator'] );

		$this->assertSame( 400, $this->rest_post( '/preview', array( 'markdown' => 'x' ) )->get_status() );
		$this->assertSame( 400, $this->rest_post( '/html-to-markdown', array( 'html' => 'x' ) )->get_status() );
		$this->assertSame( 400, $this->rest_post( '/images', array() )->get_status() );
	}

	/**
	 * The permission matrix of the P3a acceptance.
	 *
	 * @return array
	 */
	public function data_permission_matrix() {
		$all = static function ( $status ) {
			return array_fill_keys( self::ROUTES, $status );
		};

		return array(
			'logged out'                 => array( '', 'author', $all( 401 ) ),
			'subscriber'                 => array( 'subscriber', 'author', $all( 403 ) ),
			'contributor, other\'s post' => array( 'contributor', 'author', $all( 403 ) ),
			'contributor, own post'      => array(
				'contributor',
				'contributor',
				array(
					'preview'          => 200,
					'switch'           => 200,
					'html-to-markdown' => 403,
					'images'           => 403,
				),
			),
			'author, other\'s post'      => array( 'author', 'administrator', $all( 403 ) ),
			'author, own post'           => array( 'author', 'author', $all( 200 ) ),
			'editor, author\'s post'     => array( 'editor', 'author', $all( 200 ) ),
			'editor, admin\'s post'      => array( 'editor', 'administrator', $all( 200 ) ),
			'editor, contributor\'s'     => array( 'editor', 'contributor', $all( 200 ) ),
		);
	}

	/**
	 * Each route answers each user as the matrix says.
	 *
	 * @dataProvider data_permission_matrix
	 *
	 * @param string $user     User role, '' for logged out.
	 * @param string $owner    Owner of the post.
	 * @param int[]  $expected Status per route.
	 */
	public function test_permission_matrix( $user, $owner, array $expected ) {
		wp_set_current_user( '' === $user ? 0 : $this->users[ $user ] );

		$post_id = $this->posts[ $owner ];
		$meta    = get_post_meta( $post_id, Post_Meta::ENABLED, true );

		foreach ( self::ROUTES as $route ) {
			$response = $this->call( $route, $post_id );

			$this->assertSame( $expected[ $route ], $response->get_status(), "{$route}: " . wp_json_encode( $response->get_data() ) );

			if ( 200 !== $expected[ $route ] ) {
				$this->assertSame( 'rest_forbidden', $response->get_data()['code'], $route );
			}
		}

		if ( 200 !== $expected['switch'] ) {
			$this->assertSame( $meta, get_post_meta( $post_id, Post_Meta::ENABLED, true ), 'A rejected switch stored its value.' );
		}
	}

	/**
	 * A post that does not exist is forbidden, not an error of the handler.
	 */
	public function test_post_that_does_not_exist_is_forbidden() {
		wp_set_current_user( $this->users['administrator'] );

		foreach ( self::ROUTES as $route ) {
			$this->assertSame( 403, $this->call( $route, PHP_INT_MAX )->get_status(), $route );
		}
	}

	/**
	 * Feature switched off: the route still checks permission first, then
	 * answers 403 githuber_md_feature_disabled and does nothing (Round 11).
	 *
	 * @return array
	 */
	public function data_feature_off() {
		return array(
			'switch'           => array( 'switch', 'githuber_markdown', 'markdown_editor_switcher', 'no' ),
			'html-to-markdown' => array( 'html-to-markdown', 'githuber_markdown', 'html_to_markdown', 'no' ),
			'images'           => array( 'images', 'githuber_modules', 'support_image_paste', 'no' ),
		);
	}

	/**
	 * One off case per route.
	 *
	 * @dataProvider data_feature_off
	 *
	 * @param string $route Route.
	 * @param string $group Option group.
	 * @param string $key   Option.
	 * @param string $value Value that turns it off.
	 */
	public function test_feature_off( $route, $group, $key, $value ) {
		$this->set_option( $group, $key, $value );
		$attachments = count(
			get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'any',
					'numberposts' => -1,
				)
			)
		);

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->call( $route, $this->posts['author'] )->get_status(), 'Permission comes before the feature check.' );

		wp_set_current_user( $this->users['author'] );
		$response = $this->call( $route, $this->posts['author'] );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'githuber_md_feature_disabled', $response->get_data()['code'] );
		$this->assertSame( '', get_post_meta( $this->posts['author'], Post_Meta::ENABLED, true ) );
		$this->assertSame(
			$attachments,
			count(
				get_posts(
					array(
						'post_type'   => 'attachment',
						'post_status' => 'any',
						'numberposts' => -1,
					)
				)
			)
		);
	}

	/**
	 * The switch's feature is on when its option was never saved and off
	 * only for an explicit 'no'; the other two need an explicit 'yes'.
	 */
	public function test_feature_defaults() {
		delete_option( 'githuber_markdown' );
		delete_option( 'githuber_modules' );
		wp_set_current_user( $this->users['author'] );

		$this->assertSame( 200, $this->call( 'switch', $this->posts['author'] )->get_status() );
		$this->assertSame( 403, $this->call( 'html-to-markdown', $this->posts['author'] )->get_status() );
		$this->assertSame( 403, $this->call( 'images', $this->posts['author'] )->get_status() );
		$this->assertSame( 200, $this->call( 'preview', $this->posts['author'] )->get_status(), 'Preview is always on.' );
	}

	/**
	 * Preview answers the display HTML, not cached.
	 */
	public function test_preview_response() {
		wp_set_current_user( $this->users['author'] );

		$response = $this->rest_post(
			'/preview',
			array(
				'post_id'  => $this->posts['author'],
				'markdown' => "# Title\n\n**bold**",
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'html' ), array_keys( $response->get_data() ) );
		$this->assertStringContainsString( '<strong>bold</strong>', $response->get_data()['html'] );
		$this->assertSame( 'no-store', $response->get_headers()['Cache-Control'] );
	}

	/**
	 * A body over 1 MiB is refused with 413 before any conversion; exactly
	 * 1 MiB is converted.
	 */
	public function test_preview_limit_is_one_mebibyte() {
		wp_set_current_user( $this->users['author'] );

		$conversions = $this->count_conversions();

		$response = $this->preview( str_repeat( 'a', 1048577 ) );
		$this->assertSame( 413, $response->get_status() );
		$this->assertSame( 'githuber_md_preview_too_large', $response->get_data()['code'] );
		$this->assertSame( 0, $conversions->count, 'The converter ran for a body over the limit.' );

		$this->assertSame( 200, $this->preview( str_repeat( 'a', 1048576 ) )->get_status() );
		$this->assertGreaterThan( 0, $conversions->count );
	}

	/**
	 * The limit counts bytes, not characters.
	 */
	public function test_preview_limit_counts_bytes() {
		wp_set_current_user( $this->users['author'] );

		$this->limit_preview( 4 );

		$this->assertSame( 413, $this->preview( 'äää' )->get_status(), 'Three characters, six bytes.' );
		$this->assertSame( 200, $this->preview( 'ää' )->get_status() );
	}

	/**
	 * The filter moves the limit both ways.
	 */
	public function test_preview_limit_filter() {
		wp_set_current_user( $this->users['author'] );

		$this->limit_preview( 10 );
		$conversions = $this->count_conversions();

		$this->assertSame( 413, $this->preview( str_repeat( 'a', 11 ) )->get_status() );
		$this->assertSame( 0, $conversions->count );
		$this->assertSame( 200, $this->preview( str_repeat( 'a', 10 ) )->get_status() );

		$this->limit_preview( 2 * 1048576 );
		$this->assertSame( 200, $this->preview( str_repeat( 'a', 1048577 ) )->get_status() );
	}

	/**
	 * The markdown argument must be a string.
	 */
	public function test_preview_markdown_must_be_a_string() {
		wp_set_current_user( $this->users['author'] );

		$response = $this->rest_post(
			'/preview',
			array(
				'post_id'  => $this->posts['author'],
				'markdown' => array( 'x' ),
			)
		);

		$this->assertSame( 400, $response->get_status() );
	}

	/**
	 * The switch stores yes and no.
	 */
	public function test_switch_stores_the_value() {
		wp_set_current_user( $this->users['author'] );
		$post_id = $this->posts['author'];

		$off = $this->rest_post( "/posts/{$post_id}/markdown", array( 'enabled' => false ) );
		$this->assertSame( 200, $off->get_status() );
		$this->assertSame(
			array(
				'post_id' => $post_id,
				'enabled' => false,
			),
			$off->get_data()
		);
		$this->assertSame( 'no', get_post_meta( $post_id, Post_Meta::ENABLED, true ) );

		$this->rest_post( "/posts/{$post_id}/markdown", array( 'enabled' => true ) );
		$this->assertSame( 'yes', get_post_meta( $post_id, Post_Meta::ENABLED, true ) );

		$this->assertSame( 400, $this->rest_post( "/posts/{$post_id}/markdown", array() )->get_status(), 'enabled is required.' );
	}

	/**
	 * HTML to Markdown converts with the options and stores nothing.
	 */
	public function test_html_to_markdown() {
		wp_set_current_user( $this->users['author'] );
		$post_id = $this->posts['author'];
		$before  = get_post( $post_id );

		$this->assertSame( '## Title **bold**', $this->html_to_markdown( '<h2>Title <strong>bold</strong></h2>' ) );
		$this->assertSame( "a  \nb", $this->html_to_markdown( 'a<br>b', array( 'hard_break' => false ) ) );
		$this->assertSame( "a\nb", $this->html_to_markdown( 'a<br>b', array( 'hard_break' => true ) ) );
		$this->assertSame( '<span>x</span>', $this->html_to_markdown( '<span>x</span>' ) );
		$this->assertSame( 'x', $this->html_to_markdown( '<span>x</span>', array( 'strip_tags' => true ) ) );

		$this->assertEquals( $before, get_post( $post_id ) );
	}

	/**
	 * Quotes and backslashes survive the REST route: every quote is kept
	 * and backslashes come out as the converter escapes them (the 1.x AJAX
	 * endpoint dropped every double quote; it was removed in P4b).
	 */
	public function test_html_to_markdown_keeps_backslashes_and_quotes() {
		$html = '<p>Say "hi", a quote \" and a backslash \\ or two \\\\ here.</p>';

		wp_set_current_user( $this->users['author'] );
		$rest = $this->html_to_markdown( $html );

		$this->assertSame( 'Say "hi", a quote \\\\" and a backslash \\\\ or two \\\\\\\\ here.', $rest );
		$this->assertSame( 8, substr_count( $rest, '\\' ) );
		$this->assertSame( substr_count( $html, '"' ), substr_count( $rest, '"' ), 'The REST route lost a quote.' );
	}

	/**
	 * HTML over 1 MiB is refused with 413 before the converter is made
	 * (P3b item 0, D1); exactly 1 MiB is converted. Both through the route
	 * and on the controller with a converter that counts its use.
	 */
	public function test_html_to_markdown_limit_is_one_mebibyte() {
		wp_set_current_user( $this->users['author'] );

		$response = $this->rest_post(
			'/html-to-markdown',
			array(
				'post_id' => $this->posts['author'],
				'html'    => str_repeat( 'a', 1048577 ),
			)
		);
		$this->assertSame( 413, $response->get_status() );
		$this->assertSame( 'githuber_md_html_too_large', $response->get_data()['code'] );

		$made = $this->count_html_converters();

		$this->assertSame( 413, $made['controller']->convert( $this->html_request( str_repeat( 'a', 1048577 ) ) )->get_error_data()['status'] );
		$this->assertSame( 0, $made['count']->value, 'The converter was made for HTML over the limit.' );

		$this->assertSame( str_repeat( 'a', 1048576 ), $made['controller']->convert( $this->html_request( str_repeat( 'a', 1048576 ) ) )->get_data()['markdown'] );
		$this->assertSame( 1, $made['count']->value );
	}

	/**
	 * The limit counts bytes, and the filter moves it both ways.
	 */
	public function test_html_to_markdown_limit_filter() {
		wp_set_current_user( $this->users['author'] );
		$made = $this->count_html_converters();

		add_filter(
			'githuber_md_html_max_bytes',
			static function () {
				return 4;
			}
		);

		$this->assertWPError( $made['controller']->convert( $this->html_request( 'äää' ) ), 'Three characters, six bytes.' );
		$this->assertSame( 'ää', $made['controller']->convert( $this->html_request( 'ää' ) )->get_data()['markdown'] );
		$this->assertSame( 1, $made['count']->value );

		remove_all_filters( 'githuber_md_html_max_bytes' );
		add_filter(
			'githuber_md_html_max_bytes',
			static function () {
				return 2 * 1048576;
			}
		);

		$this->assertSame( 200, $made['controller']->convert( $this->html_request( str_repeat( 'a', 1048577 ) ) )->get_status() );
	}

	/**
	 * A controller whose converter factory counts its calls.
	 *
	 * @return array Keys `controller`, `count` (object with `value`).
	 */
	private function count_html_converters() {
		$count        = new stdClass();
		$count->value = 0;

		$controller = new Githuber\Rest\Html_To_Markdown_Controller(
			new Githuber\Settings(),
			static function () use ( $count ) {
				++$count->value;
				return new League\HTMLToMarkdown\HtmlConverter();
			}
		);

		return array(
			'controller' => $controller,
			'count'      => $count,
		);
	}

	/**
	 * A request for the controller, as the route would build it.
	 *
	 * @param string $html HTML.
	 * @return WP_REST_Request
	 */
	private function html_request( $html ) {
		$request = new WP_REST_Request( 'POST', self::NS . '/html-to-markdown' );
		$request->set_param( 'post_id', $this->posts['author'] );
		$request->set_param( 'html', $html );
		$request->set_param( 'strip_tags', false );
		$request->set_param( 'hard_break', false );

		return $request;
	}

	/**
	 * Call a route with valid arguments for the given post.
	 *
	 * @param string $route   Route name from ROUTES.
	 * @param int    $post_id Post ID.
	 * @return WP_REST_Response
	 */
	private function call( $route, $post_id ) {
		switch ( $route ) {
			case 'preview':
				return $this->rest_post(
					'/preview',
					array(
						'post_id'  => $post_id,
						'markdown' => '**x**',
					)
				);
			case 'switch':
				return $this->rest_post( "/posts/{$post_id}/markdown", array( 'enabled' => false ) );
			case 'html-to-markdown':
				return $this->rest_post(
					'/html-to-markdown',
					array(
						'post_id' => $post_id,
						'html'    => '<b>x</b>',
					)
				);
			default:
				return $this->rest_post( '/images', array( 'post_id' => $post_id ), $this->upload_of( 'image.png' ) );
		}
	}

	/**
	 * Preview the author's post.
	 *
	 * @param string $markdown Markdown.
	 * @return WP_REST_Response
	 */
	private function preview( $markdown ) {
		return $this->rest_post(
			'/preview',
			array(
				'post_id'  => $this->posts['author'],
				'markdown' => $markdown,
			)
		);
	}

	/**
	 * Set the preview limit through its filter.
	 *
	 * @param int $bytes Limit.
	 */
	private function limit_preview( $bytes ) {
		remove_all_filters( 'githuber_md_preview_max_bytes' );
		add_filter(
			'githuber_md_preview_max_bytes',
			static function () use ( $bytes ) {
				return $bytes;
			}
		);
	}

	/**
	 * Count runs of content_save_pre, which every conversion goes through.
	 *
	 * @return stdClass Object whose `count` grows.
	 */
	private function count_conversions() {
		$counter        = new stdClass();
		$counter->count = 0;

		add_filter(
			'content_save_pre',
			static function ( $text ) use ( $counter ) {
				++$counter->count;
				return $text;
			}
		);

		return $counter;
	}

	/**
	 * Convert through the REST route.
	 *
	 * @param string $html    HTML.
	 * @param array  $options strip_tags, hard_break.
	 * @return string
	 */
	private function html_to_markdown( $html, array $options = array() ) {
		$response = $this->rest_post(
			'/html-to-markdown',
			array_merge(
				array(
					'post_id' => $this->posts['author'],
					'html'    => $html,
				),
				$options
			)
		);

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		return $response->get_data()['markdown'];
	}

	/**
	 * Turn the three switchable features on or off.
	 *
	 * @param string $value 'yes' or 'no'.
	 */
	private function set_features( $value ) {
		$this->set_option( 'githuber_markdown', 'markdown_editor_switcher', $value );
		$this->set_option( 'githuber_markdown', 'html_to_markdown', $value );
		$this->set_option( 'githuber_modules', 'support_image_paste', $value );
	}

	/**
	 * Set one option field.
	 *
	 * @param string $group Option group.
	 * @param string $key   Field.
	 * @param string $value Value.
	 */
	private function set_option( $group, $key, $value ) {
		$options         = (array) get_option( $group, array() );
		$options[ $key ] = $value;
		update_option( $group, $options );
	}
}
