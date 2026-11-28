<?php
/**
 * Remote image copies.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Preview_Renderer;
use Githuber\Post\Remote_Images;
use Githuber\Settings;

/**
 * Covers docs/architecture.md 9.6 and P4b item 2. Every request goes
 * through pre_http_request; remote hosts are public IP literals, so
 * wp_http_validate_url() needs no DNS lookup and nothing leaves the
 * machine.
 */
class Test_Remote_Images extends Githuber_Test_Case {

	/**
	 * A public host for the tests.
	 *
	 * @var string
	 */
	const HOST = 'https://93.184.216.34';

	/**
	 * Answers by URL: [ status, body ] or a WP_Error.
	 *
	 * @var array
	 */
	private $answers = array();

	/**
	 * Requested URLs.
	 *
	 * @var string[]
	 */
	private $requested = array();

	/**
	 * Files this test wrote to the uploads folder.
	 *
	 * @var string[]
	 */
	private $written = array();

	/**
	 * Answer requests from $answers before the suite's guard.
	 */
	public function set_up() {
		parent::set_up();

		$this->answers   = array();
		$this->requested = array();
		$this->written   = array();

		add_filter( 'pre_http_request', array( $this, 'answer' ), 5, 3 );
	}

	/**
	 * Remove the copies.
	 */
	public function tear_down() {
		foreach ( $this->written as $file ) {
			wp_delete_file( $file );
		}

		parent::tear_down();
	}

	/**
	 * `pre_http_request`: the registered answer of a URL.
	 *
	 * @param false|array $response Earlier response.
	 * @param array       $args     Request arguments.
	 * @param string      $url      URL.
	 * @return false|array|WP_Error
	 */
	public function answer( $response, $args, $url ) {
		$this->requested[] = $url;

		if ( ! isset( $this->answers[ $url ] ) ) {
			return $response;
		}

		if ( is_wp_error( $this->answers[ $url ] ) ) {
			return $this->answers[ $url ];
		}

		list( $status, $body ) = $this->answers[ $url ];

		$this->assertTrue( $args['reject_unsafe_urls'] );
		$this->assertSame( 30, $args['timeout'] );

		return array(
			'headers'  => array(),
			'body'     => $body,
			'response' => array(
				'code'    => $status,
				'message' => get_status_header_desc( $status ),
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * The four image types are copied with their own extension, named after
	 * the post, and the HTML points at the copy.
	 *
	 * @return array
	 */
	public function data_types() {
		return array(
			'PNG'  => array( 'image.png', 'png' ),
			'JPEG' => array( 'image.jpg', 'jpg' ),
			'GIF'  => array( 'image.gif', 'gif' ),
			'WebP' => array( 'image.webp', 'webp' ),
		);
	}

	/**
	 * Each type.
	 *
	 * @dataProvider data_types
	 *
	 * @param string $fixture Image fixture.
	 * @param string $ext     Expected extension.
	 */
	public function test_image_types( $fixture, $ext ) {
		// The URL has no extension, so the type comes from the content.
		$url = self::HOST . '/picture?id=' . $ext;

		$this->answers[ $url ] = array( 200, $this->image( $fixture ) );

		$result = ( new Remote_Images() )->localize( '<p><img src="' . esc_url( $url ) . '" alt="a"></p>', 42 );
		$local  = $this->local_url( $result['replacements'][ $url ] );

		$this->assertMatchesRegularExpression( '#/post-42-[0-9a-f]+\.' . $ext . '$#', $local );
		$this->assertSame( '<p><img src="' . $local . '" alt="a"></p>', $result['html'] );
		$this->assertFileExists( $this->file_of( $local ) );
		$this->assertSame( $this->image( $fixture ), file_get_contents( $this->file_of( $local ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * A failure leaves that URL as it is; a later image of the same post is
	 * still copied.
	 *
	 * @return array
	 */
	public function data_failures() {
		return array(
			'HTTP error'       => array( 'http', array( 500, 'image' ) ),
			'transport error'  => array( 'http', new WP_Error( 'http_request_failed', 'down' ) ),
			'not an image'     => array( 'http', array( 200, "<?php echo 'x';\n" ) ),
			'empty body'       => array( 'http', array( 200, '' ) ),
			'SVG'              => array( 'http', array( 200, '<svg xmlns="http://www.w3.org/2000/svg"/>' ) ),
			'over the limit'   => array( 'big', array( 200, null ) ),
			'private address'  => array( 'private', null ),
			'loopback address' => array( 'loopback', null ),
		);
	}

	/**
	 * Each failure.
	 *
	 * @dataProvider data_failures
	 *
	 * @param string              $kind   Which URL fails.
	 * @param array|WP_Error|null $answer Answer for that URL.
	 */
	public function test_failure_keeps_the_url_and_the_next_image_is_copied( $kind, $answer ) {
		$urls = array(
			'http'     => self::HOST . '/bad.png',
			'big'      => self::HOST . '/big.png',
			'private'  => 'http://192.168.1.5/a.png',
			'loopback' => 'http://127.0.0.1/a.png',
		);
		$bad  = $urls[ $kind ];
		$good = self::HOST . '/good.png';

		if ( 'big' === $kind ) {
			add_filter(
				'upload_size_limit',
				function () {
					return strlen( $this->image( 'image.png' ) ) - 1;
				}
			);
			$answer = array( 200, $this->image( 'image.png' ) );
		}

		// An error page that is itself an image must not be copied either.
		if ( is_array( $answer ) && 'image' === $answer[1] ) {
			$answer[1] = $this->image( 'image.png' );
		}

		if ( null !== $answer ) {
			$this->answers[ $bad ] = $answer;
		}
		$this->answers[ $good ] = array( 200, $this->image( 'image.gif' ) );

		$html   = '<img src="' . $bad . '"><img src="' . $good . '">';
		$result = ( new Remote_Images() )->localize( $html, 7 );

		$this->assertSame( array( $good ), array_keys( $result['replacements'] ) );
		$this->assertStringContainsString( '<img src="' . $bad . '">', $result['html'] );
		$this->assertStringNotContainsString( $good, $result['html'] );
		$this->local_url( $result['replacements'][ $good ] );

		if ( in_array( $kind, array( 'private', 'loopback' ), true ) ) {
			$this->assertSame( array( $good ), $this->requested, 'A private address is never requested.' );
		}
	}

	/**
	 * WordPress's own type check has the last word: when
	 * wp_check_filetype_and_ext() refuses the file (a site can filter it),
	 * nothing is stored.
	 */
	public function test_wordpress_type_check_is_applied() {
		$url = self::HOST . '/checked.png';

		$this->answers[ $url ] = array( 200, $this->image( 'image.png' ) );

		add_filter(
			'wp_check_filetype_and_ext',
			static function ( $data ) {
				$data['type'] = false;
				$data['ext']  = false;
				return $data;
			}
		);

		$result = ( new Remote_Images() )->localize( '<img src="' . $url . '">', 3 );

		$this->assertSame( array(), $result['replacements'] );
		$this->assertSame( array( $url ), $this->requested );
	}

	/**
	 * Images on the site's own host are not requested; relative URLs and
	 * data URIs neither. The same remote URL is fetched once.
	 */
	public function test_own_and_repeated_images() {
		$remote = self::HOST . '/one.png';

		$this->answers[ $remote ] = array( 200, $this->image( 'image.png' ) );

		$html   = '<img src="' . home_url( '/wp-content/uploads/own.png' ) . '"><img src="/relative.png"><img src="data:image/png;base64,AAAA"><img src="' . $remote . '"><img src="' . $remote . '">';
		$result = ( new Remote_Images() )->localize( $html, 3 );
		$local  = $this->local_url( $result['replacements'][ $remote ] );

		$this->assertSame( array( $remote ), $this->requested );
		$this->assertSame( 2, substr_count( $result['html'], $local ) );
		$this->assertStringContainsString( home_url( '/wp-content/uploads/own.png' ), $result['html'] );
	}

	/**
	 * A URL with no registered response reaches the suite's guard, which
	 * records it; the URL stays.
	 */
	public function test_unregistered_url_reaches_the_guard() {
		$url    = self::HOST . '/unknown.png';
		$result = ( new Remote_Images() )->localize( '<img src="' . $url . '">', 3 );

		$this->assertSame( array(), $result['replacements'] );
		$this->assertSame( '<img src="' . $url . '">', $result['html'] );
		$this->assertSame( array( $url ), $this->take_unexpected_requests() );
	}

	/**
	 * Through a save: copies only with the option on and the box ticked;
	 * HTML and Markdown point at the copy; the preview never requests.
	 */
	public function test_save_and_preview() {
		$remote = self::HOST . '/post.png';

		$this->answers[ $remote ] = array( 200, $this->image( 'image.png' ) );

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$options                       = get_option( 'githuber_markdown' );
		$options['fetch_remote_image'] = 'yes';
		update_option( 'githuber_markdown', $options );
		$this->load_markdown_hooks();

		$markdown = "A ![pic]({$remote}) here.";

		$this->set_request( array(), array() );
		$post_id = $this->save_markdown_post( $markdown );
		$this->assertSame( array(), $this->requested, 'Box not ticked.' );

		( new Preview_Renderer( new Settings() ) )->render( $markdown, $post_id );
		$this->assertSame( array(), $this->requested, 'The preview never requests.' );

		$this->set_request( array(), array( 'fetch_remote_image' => 'yes' ) );
		$this->simulate_new_request();
		$this->save_markdown_post( $markdown, $post_id );

		$saved = $this->get_raw_post( $post_id );

		$this->assertSame( array( $remote ), $this->requested );
		$this->assertSame( 1, preg_match( '#https?://[^"]+/post-' . $post_id . '-[0-9a-f]+\.png#', $saved->post_content, $match ) );
		$this->local_url( $match[0] );
		$this->assertSame( "A ![pic]({$match[0]}) here.", $saved->post_content_filtered );
	}

	/**
	 * A user who cannot upload files cannot have the server store copies:
	 * a contributor who sends the ticked box gets no request and no file.
	 * The meta box is not shown to contributors, but the form field is only
	 * a field.
	 */
	public function test_save_by_a_user_who_cannot_upload_copies_nothing() {
		$remote = self::HOST . '/contributor.png';

		$this->answers[ $remote ] = array( 200, $this->image( 'image.png' ) );

		$profile         = Golden_File::profiles()['defaults'];
		$profile['role'] = 'contributor';
		$this->apply_profile( $profile );

		$options                       = get_option( 'githuber_markdown' );
		$options['fetch_remote_image'] = 'yes';
		update_option( 'githuber_markdown', $options );
		$this->load_markdown_hooks();

		$this->assertFalse( current_user_can( 'upload_files' ) );

		$this->set_request( array(), array( 'fetch_remote_image' => 'yes' ) );
		$post_id = $this->save_markdown_post( "A ![pic]({$remote}) here." );

		$this->assertSame( array(), $this->requested );
		$this->assertStringContainsString( $remote, $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * The image request asks the HTTP layer for its private-address checks:
	 * wp_safe_remote_get() sets `reject_unsafe_urls`, which makes WP_Http
	 * validate the URL and every redirect. With wp_remote_get() it is false.
	 */
	public function test_request_rejects_unsafe_urls() {
		$url  = self::HOST . '/safe.png';
		$seen = array();

		add_filter(
			'pre_http_request',
			static function ( $response, $args, $request_url ) use ( $url, &$seen ) {
				if ( $request_url === $url ) {
					$seen = $args;
				}
				return $response;
			},
			1,
			3
		);
		$this->answers[ $url ] = array( 200, $this->image( 'image.png' ) );

		$result = ( new Remote_Images() )->localize( '<img src="' . $url . '">', 3 );

		$this->local_url( $result['replacements'][ $url ] );
		$this->assertTrue( $seen['reject_unsafe_urls'] );
		$this->assertLessThanOrEqual( 3, $seen['redirection'] );
	}

	/**
	 * Private and local targets.
	 *
	 * @return array
	 */
	public function data_private_targets() {
		return array(
			'loopback'  => array( 'http://127.0.0.1/a.png' ),
			'10.x'      => array( 'http://10.0.0.5/a.png' ),
			'192.168.x' => array( 'http://192.168.1.1/a.png' ),
			'localhost' => array( 'http://localhost/a.png' ),
		);
	}

	/**
	 * A private target is refused both as the image URL (no request is made)
	 * and as a redirect target: a 302 to it stores nothing, and
	 * WP_Http::validate_redirects(), which `reject_unsafe_urls` switches on
	 * for every redirect, throws for it.
	 *
	 * @dataProvider data_private_targets
	 *
	 * @param string $target Private URL.
	 */
	public function test_redirect_to_private_address_is_refused( $target ) {
		// (a) As the image URL itself.
		$result = ( new Remote_Images() )->localize( '<img src="' . $target . '">', 3 );

		$this->assertSame( array(), $result['replacements'] );
		$this->assertSame( '<img src="' . $target . '">', $result['html'] );
		$this->assertNotContains( $target, $this->requested );

		// (b) As a redirect target.
		$url = self::HOST . '/moved.png';

		add_filter(
			'pre_http_request',
			static function ( $response, $args, $request_url ) use ( $url, $target ) {
				if ( $request_url !== $url ) {
					return $response;
				}

				return array(
					'headers'  => array( 'location' => $target ),
					'body'     => '',
					'response' => array(
						'code'    => 302,
						'message' => 'Found',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			1,
			3
		);

		$result = ( new Remote_Images() )->localize( '<img src="' . $url . '">', 3 );

		$this->assertSame( array(), $result['replacements'] );
		$this->assertSame( '<img src="' . $url . '">', $result['html'] );

		$this->expectException( WpOrg\Requests\Exception::class );
		WP_Http::validate_redirects( $target );
	}

	/**
	 * Bytes of an image fixture.
	 *
	 * @param string $name File name.
	 * @return string
	 */
	private function image( $name ) {
		return file_get_contents( dirname( __DIR__ ) . '/fixtures/images/' . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * Check that a local URL is in this month's uploads folder and remember
	 * its file for clean-up.
	 *
	 * @param string $url Local URL.
	 * @return string The URL.
	 */
	private function local_url( $url ) {
		$uploads = wp_upload_dir();

		$this->assertStringStartsWith( $uploads['url'] . '/post-', $url );
		$this->written[] = $this->file_of( $url );

		return $url;
	}

	/**
	 * File of a local URL.
	 *
	 * @param string $url Local URL.
	 * @return string
	 */
	private function file_of( $url ) {
		$uploads = wp_upload_dir();

		return $uploads['path'] . '/' . basename( $url );
	}
}
