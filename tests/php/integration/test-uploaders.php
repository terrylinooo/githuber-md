<?php
/**
 * Image route and upload backends.
 *
 * @package Githuber\Tests
 */

use Githuber\Settings;
use Githuber\Uploads\Chevereto_Uploader;
use Githuber\Uploads\Imgur_Uploader;
use Githuber\Uploads\Media_Library_Uploader;
use Githuber\Uploads\Smms_Uploader;
use Githuber\Uploads\Uploader_Factory;

/**
 * Covers docs/architecture.md 7.7 and the P3a acceptance (images, HTTP guard),
 * Round 11 (413 and 415, upload_size_limit).
 */
class Test_Uploaders extends Githuber_Test_Case {

	/**
	 * Secrets configured for the remote backends; none may reach a response.
	 *
	 * @var string[]
	 */
	const SECRETS = array(
		'imgur_client_id'   => 'imgur-client-SECRET-1',
		'smms_api_key'      => 'smms-key-SECRET-2',
		'chevereto_api_key' => 'chevereto-key-SECRET-3',
	);

	/**
	 * The site owner's Chevereto API.
	 *
	 * @var string
	 */
	const CHEVERETO_URL = 'https://images.example.org/api/1/upload';

	/**
	 * Remote backends: image_paste_src => endpoint, service name in errors.
	 *
	 * @var array
	 */
	const BACKENDS = array(
		'imgur'     => array( 'https://api.imgur.com/3/image', 'Imgur' ),
		'smms'      => array( 'https://sm.ms/api/v2/upload', 'sm.ms' ),
		'chevereto' => array( self::CHEVERETO_URL, 'Chevereto' ),
	);

	/**
	 * Author and their post.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Requests that reached pre_http_request: URL and arguments.
	 *
	 * @var array[]
	 */
	private $requests = array();

	/**
	 * Image paste on, an author editing their own post.
	 */
	public function set_up() {
		parent::set_up();

		$author        = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->post_id = self::factory()->post->create( array( 'post_author' => $author ) );
		wp_set_current_user( $author );

		$this->requests = array();
		add_filter( 'pre_http_request', array( $this, 'record_request' ), 1, 3 );

		$this->modules( array() );
	}

	/**
	 * Clean up the uploads.
	 */
	public function tear_down() {
		$this->remove_added_uploads();
		parent::tear_down();
	}

	/**
	 * Note every request before the guard (priority 10) answers it.
	 *
	 * @param false|array $response Earlier response.
	 * @param array       $args     Request arguments.
	 * @param string      $url      URL.
	 * @return false|array
	 */
	public function record_request( $response, $args, $url ) {
		$this->requests[] = array(
			'url'  => $url,
			'args' => $args,
		);

		return $response;
	}

	/**
	 * Files that are not a real PNG, JPEG, GIF or WebP.
	 *
	 * @return array
	 */
	public function data_rejected_files() {
		return array(
			'text named .png'  => array( 'text.png', 'text.png', 'image/png' ),
			'PHP named .png'   => array( 'php.png', 'php.png', 'image/png' ),
			'SVG'              => array( 'image.svg', 'image.svg', 'image/svg+xml' ),
			'SVG named .png'   => array( 'svg.png', 'svg.png', 'image/png' ),
			'PHP named .php'   => array( 'php.png', 'shell.php', 'image/png' ),
			'PNG named .php'   => array( 'image.png', 'shell.php', 'image/png' ),
			'PNG named .phtml' => array( 'image.png', 'shell.phtml', 'image/png' ),
			'BMP'              => array( 'image.bmp', 'image.bmp', 'image/bmp' ),
			'TIFF'             => array( 'image.tif', 'image.tif', 'image/tiff' ),
			'BMP named .png'   => array( 'image.bmp', 'image.png', 'image/png' ),
		);
	}

	/**
	 * Rejected with 415 before any backend runs: no request to the remote
	 * backend, no attachment.
	 *
	 * @dataProvider data_rejected_files
	 *
	 * @param string $fixture Fixture file.
	 * @param string $name    Name sent by the browser.
	 * @param string $type    Type sent by the browser.
	 */
	public function test_rejected_before_any_backend( $fixture, $name, $type ) {
		foreach ( array( 'imgur', '' ) as $source ) {
			$this->remote( $source );
			$attachments = $this->count_attachments();

			$response = $this->upload( $this->upload_of( $fixture, $name, $type ) );

			$this->assertSame( 415, $response->get_status(), "{$source}: " . wp_json_encode( $response->get_data() ) );
			$this->assertSame( 'githuber_md_invalid_image', $response->get_data()['code'] );
			$this->assertSame( array(), $this->requests );
			$this->assertSame( $attachments, $this->count_attachments() );
		}
	}

	/**
	 * The wp_getimagesize() call is a check of its own: where the type detection only
	 * reads the signature (exif_imagetype() on sites that have it, simulated
	 * here through the wp_check_filetype_and_ext filter), a file that is not
	 * a readable image is still rejected.
	 */
	public function test_image_must_be_readable_even_if_type_detection_passes() {
		$this->remote( 'imgur' );

		add_filter(
			'wp_check_filetype_and_ext',
			static function () {
				return array(
					'ext'             => 'png',
					'type'            => 'image/png',
					'proper_filename' => false,
				);
			}
		);

		$response = $this->upload( $this->upload_of( 'text.png' ) );

		$this->assertSame( 415, $response->get_status() );
		$this->assertSame( array(), $this->requests );
	}

	/**
	 * A file over wp_max_upload_size() is rejected with 413; a filter on
	 * upload_size_limit moves the boundary.
	 */
	public function test_upload_limit() {
		$this->remote( 'imgur' );
		$size = filesize( dirname( __DIR__ ) . '/fixtures/images/image.png' );

		$this->limit_uploads( $size - 1 );
		$response = $this->upload( $this->upload_of( 'image.png' ) );
		$this->assertSame( 413, $response->get_status() );
		$this->assertSame( 'githuber_md_image_too_large', $response->get_data()['code'] );
		$this->assertSame( array(), $this->requests, 'A backend ran for a file over the limit.' );

		$this->limit_uploads( $size );
		$this->respond( 200, wp_json_encode( $this->success_body( 'imgur' ) ) );
		$this->assertSame( 200, $this->upload( $this->upload_of( 'image.png' ) )->get_status() );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * PHP's own size errors are 413 as well; other upload errors are 400.
	 */
	public function test_php_upload_errors() {
		foreach ( array(
			UPLOAD_ERR_INI_SIZE  => 413,
			UPLOAD_ERR_FORM_SIZE => 413,
			UPLOAD_ERR_PARTIAL   => 400,
			UPLOAD_ERR_NO_FILE   => 400,
		) as $error => $status ) {
			$file          = $this->upload_of( 'image.png' );
			$file['error'] = $error;

			$this->assertSame( $status, $this->upload( $file )->get_status(), "error {$error}" );
		}

		$this->assertSame( 400, $this->rest_post( '/images', array( 'post_id' => $this->post_id ) )->get_status(), 'No file.' );
	}

	/**
	 * The four image types are accepted into the media library, attached to
	 * the post.
	 *
	 * @return array
	 */
	public function data_accepted_files() {
		return array(
			'PNG'  => array( 'image.png', 'image/png' ),
			'JPEG' => array( 'image.jpg', 'image/jpeg' ),
			'GIF'  => array( 'image.gif', 'image/gif' ),
			'WebP' => array( 'image.webp', 'image/webp' ),
		);
	}

	/**
	 * Accepted and stored as an attachment of the post.
	 *
	 * @dataProvider data_accepted_files
	 *
	 * @param string $fixture Fixture file.
	 * @param string $type    MIME type.
	 */
	public function test_accepted_into_media_library( $fixture, $type ) {
		$response = $this->upload( $this->upload_of( $fixture, '', $type ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$attachments = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_parent' => $this->post_id,
				'post_status' => 'any',
			)
		);
		$this->assertCount( 1, $attachments );
		$this->assertSame( $type, $attachments[0]->post_mime_type );
		$this->assertSame( array( 'url' => wp_get_attachment_url( $attachments[0]->ID ) ), $response->get_data() );
	}

	/**
	 * With is_image_paste_media_library = no the file goes to the uploads
	 * folder without an attachment.
	 */
	public function test_file_only_without_media_library() {
		$this->modules( array( 'is_image_paste_media_library' => 'no' ) );

		$response = $this->upload( $this->upload_of( 'image.gif', 'pasted.gif', 'image/gif' ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertSame( 0, $this->count_attachments() );

		$uploads = wp_upload_dir();
		$url     = $response->get_data()['url'];

		$this->assertStringStartsWith( $uploads['url'] . '/pasted', $url );
		$this->assertFileExists( $uploads['path'] . '/' . basename( $url ) );

		wp_delete_file( $uploads['path'] . '/' . basename( $url ) );
	}

	/**
	 * A refusal by WordPress's own upload handling is a client error, 400
	 * githuber_md_upload_failed with WordPress's message, on both media
	 * library paths (P3b item 0, D3; was 500 in P3a).
	 */
	public function test_media_library_failure() {
		$block = static function ( $file ) {
			$file['error'] = 'Blocked by the site.';
			return $file;
		};

		// The tests upload with core's mock action (as core's own REST tests
		// do), so the filter carries that action's name.
		add_filter( 'wp_handle_upload_prefilter', $block );
		add_filter( 'wp_handle_mock_upload_prefilter', $block );

		foreach ( array( 'yes', 'no' ) as $media_library ) {
			$this->modules( array( 'is_image_paste_media_library' => $media_library ) );

			$response = $this->upload( $this->upload_of( 'image.png' ) );

			$this->assertSame( 400, $response->get_status(), $media_library );
			$this->assertSame( 'githuber_md_upload_failed', $response->get_data()['code'] );
			$this->assertSame( 'Blocked by the site.', $response->get_data()['message'] );
			$this->assertSame( 0, $this->count_attachments() );
		}
	}

	/**
	 * Over HTTPS the media library URL is an https URL, as in 1.x.
	 */
	public function test_media_library_url_follows_https() {
		update_option( 'home', 'http://example.org' );
		update_option( 'siteurl', 'http://example.org' );
		$_SERVER['HTTPS'] = 'on';

		try {
			foreach ( array( 'yes', 'no' ) as $media_library ) {
				$this->modules( array( 'is_image_paste_media_library' => $media_library ) );

				$url = $this->upload( $this->upload_of( 'image.png' ) )->get_data()['url'];

				$this->assertStringStartsWith( 'https://', $url, $media_library );

				if ( 'no' === $media_library ) {
					$uploads = wp_upload_dir();
					wp_delete_file( $uploads['path'] . '/' . basename( $url ) );
				}
			}
		} finally {
			unset( $_SERVER['HTTPS'] );
		}
	}

	/**
	 * On the no-attachment path a file whose extension does not match its
	 * content is stored under the extension of its content (the
	 * proper_filename of wp_check_filetype_and_ext()), P3b item 0, D2.
	 */
	public function test_mismatched_extension_is_renamed_without_media_library() {
		$this->modules( array( 'is_image_paste_media_library' => 'no' ) );

		$response = $this->upload( $this->upload_of( 'image.jpg', 'photo.png', 'image/png' ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$url     = $response->get_data()['url'];
		$uploads = wp_upload_dir();

		$this->assertMatchesRegularExpression( '#/photo(-\d+)?\.jpg$#', $url );
		$this->assertSame( 'image/jpeg', wp_check_filetype( basename( $url ) )['type'] );
		$this->assertSame( 0, $this->count_attachments() );

		wp_delete_file( $uploads['path'] . '/' . basename( $url ) );
	}

	/**
	 * The sm.ms multipart header gets a file name without quotes or line
	 * breaks, so a crafted name cannot add a header or a field (D2).
	 */
	public function test_smms_file_name_cannot_break_the_multipart_body() {
		$this->remote( 'smms' );
		$this->respond( 200, wp_json_encode( $this->success_body( 'smms' ) ) );

		$name     = "a\"b\r\nContent-Type: text/html\r\n\r\n<x>\".png";
		$response = $this->upload( $this->upload_of( 'image.png', $name ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$body = $this->requests[0]['args']['body'];

		$this->assertSame( 1, preg_match( '/Content-Disposition: form-data; name="smfile"; filename="([^"\r\n]*)"\r\nContent-Type: image\/png\r\n\r\n/', $body, $match ), $body );
		$this->assertStringEndsWith( '.png', $match[1] );
		$this->assertSame( 1, substr_count( $body, 'Content-Type:' ) );
		$this->assertStringNotContainsString( '<x>', $body );
	}

	/**
	 * A remote backend gets the name and type of the file's content: a JPEG
	 * sent as photo.png reaches sm.ms as photo.jpg, image/jpeg (D2).
	 */
	public function test_remote_backend_gets_the_proper_name_and_type() {
		$this->remote( 'smms' );
		$this->respond( 200, wp_json_encode( $this->success_body( 'smms' ) ) );

		$this->assertSame( 200, $this->upload( $this->upload_of( 'image.jpg', 'photo.png', 'image/png' ) )->get_status() );

		$body = $this->requests[0]['args']['body'];

		$this->assertStringContainsString( "name=\"smfile\"; filename=\"photo.jpg\"\r\nContent-Type: image/jpeg\r\n", $body );
	}

	/**
	 * A name WordPress cannot store is a client error: 400, not 500
	 * (P3b item 0, D3), on both media library paths.
	 */
	public function test_unstorable_name_is_a_client_error() {
		foreach ( array( 'no', 'yes' ) as $media_library ) {
			$this->modules( array( 'is_image_paste_media_library' => $media_library ) );

			$response = $this->upload( $this->upload_of( 'image.png', str_repeat( 'n', 400 ) . '.png' ) );

			$this->assertSame( 400, $response->get_status(), $media_library . ' ' . wp_json_encode( $response->get_data() ) );
			$this->assertSame( 'githuber_md_upload_failed', $response->get_data()['code'] );
			$this->assertSame( 0, $this->count_attachments() );
		}
	}

	/**
	 * A refusal of a file over the upload limit is 413; a failure after the
	 * file was stored (the attachment cannot be created) is 500 (D3).
	 */
	public function test_upload_failure_statuses() {
		$refuse = static function ( $file ) {
			$file['error'] = 'Refused.';
			return $file;
		};
		add_filter( 'wp_handle_mock_upload_prefilter', $refuse );

		$file = $this->upload_of( 'image.png' );
		$this->limit_uploads( $file['size'] - 1 );

		foreach ( array( true, false ) as $attach ) {
			$result = ( new Media_Library_Uploader( $attach ) )->upload( $file, $this->post_id );

			$this->assertWPError( $result );
			$this->assertSame( 413, $result->get_error_data()['status'], $attach ? 'attach' : 'file' );
		}

		remove_filter( 'wp_handle_mock_upload_prefilter', $refuse );
		remove_all_filters( 'upload_size_limit' );

		add_filter( 'wp_insert_post_empty_content', '__return_true' );
		$response = $this->upload( $this->upload_of( 'image.png' ) );
		remove_filter( 'wp_insert_post_empty_content', '__return_true' );

		$this->assertSame( 500, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertSame( 0, $this->count_attachments() );
	}

	/**
	 * The mock upload, which skips is_uploaded_file(), needs both test
	 * constants; a site that defines one of them keeps the check (D4). Each
	 * case runs in a new PHP process, because constants cannot be undone.
	 *
	 * @return array
	 */
	public function data_upload_override_constants() {
		return array(
			'neither'         => array( array(), false ),
			'DIR_TESTDATA'    => array( array( 'DIR_TESTDATA' ), false ),
			'WP_TESTS_DOMAIN' => array( array( 'WP_TESTS_DOMAIN' ), false ),
			'both'            => array( array( 'DIR_TESTDATA', 'WP_TESTS_DOMAIN' ), true ),
		);
	}

	/**
	 * The overrides for each set of constants.
	 *
	 * @dataProvider data_upload_override_constants
	 *
	 * @param string[] $constants Constants the process defines.
	 * @param bool     $mock      Whether the mock upload is used.
	 */
	public function test_mock_upload_needs_both_test_constants( array $constants, $mock ) {
		$overrides = $this->run_probe( 'upload-overrides.php', $constants );

		$expected = array( 'test_form' => false );
		if ( $mock ) {
			$expected['action'] = 'wp_handle_mock_upload';
		}

		$this->assertSame( $expected, $overrides );
	}

	/**
	 * The backend table of 7.7, including the fallbacks.
	 *
	 * @return array
	 */
	public function data_factory() {
		$all = array(
			'imgur_client_id'   => 'id',
			'smms_api_key'      => 'key',
			'chevereto_api_url' => self::CHEVERETO_URL,
			'chevereto_api_key' => 'key',
		);

		return array(
			'imgur with client ID'    => array( array( 'image_paste_src' => 'imgur' ) + $all, Imgur_Uploader::class, null ),
			'imgur without client ID' => array( array( 'image_paste_src' => 'imgur' ), Media_Library_Uploader::class, true ),
			'smms with key'           => array( array( 'image_paste_src' => 'smms' ) + $all, Smms_Uploader::class, null ),
			'smms without key'        => array( array( 'image_paste_src' => 'smms' ), Smms_Uploader::class, null ),
			'chevereto with URL, key' => array( array( 'image_paste_src' => 'chevereto' ) + $all, Chevereto_Uploader::class, null ),
			'chevereto without key'   => array(
				array(
					'image_paste_src'   => 'chevereto',
					'chevereto_api_url' => self::CHEVERETO_URL,
				),
				Media_Library_Uploader::class,
				true,
			),
			'chevereto without URL'   => array(
				array(
					'image_paste_src'   => 'chevereto',
					'chevereto_api_key' => 'key',
				),
				Media_Library_Uploader::class,
				true,
			),
			'default'                 => array( array( 'image_paste_src' => 'default' ) + $all, Media_Library_Uploader::class, true ),
			'unset'                   => array( $all, Media_Library_Uploader::class, true ),
			'unknown'                 => array( array( 'image_paste_src' => 'flickr' ) + $all, Media_Library_Uploader::class, true ),
			'media library off'       => array( array( 'is_image_paste_media_library' => 'no' ), Media_Library_Uploader::class, false ),
			'media library yes'       => array( array( 'is_image_paste_media_library' => 'yes' ), Media_Library_Uploader::class, true ),
			'imgur fallback, files'   => array(
				array(
					'image_paste_src'              => 'imgur',
					'is_image_paste_media_library' => 'no',
				),
				Media_Library_Uploader::class,
				false,
			),
		);
	}

	/**
	 * The factory picks the backend of the table.
	 *
	 * @dataProvider data_factory
	 *
	 * @param array     $options Upload options.
	 * @param string    $expected Expected backend.
	 * @param bool|null $attach  For the media library: whether it attaches.
	 */
	public function test_factory( array $options, $expected, $attach ) {
		update_option( 'githuber_modules', $options );

		$uploader = ( new Uploader_Factory( new Settings() ) )->create();

		$this->assertInstanceOf( $expected, $uploader );

		if ( null !== $attach ) {
			$property = new ReflectionProperty( $uploader, 'attach' );
			$property->setAccessible( true );
			$this->assertSame( $attach, $property->getValue( $uploader ) );
		}
	}

	/**
	 * Each remote backend: the request it sends, with certificate checks on.
	 *
	 * @return array
	 */
	public function data_backends() {
		return array(
			'imgur'     => array( 'imgur' ),
			'smms'      => array( 'smms' ),
			'chevereto' => array( 'chevereto' ),
		);
	}

	/**
	 * Success: the URL the service returned, one POST to the endpoint with
	 * sslverify on and a 30 s timeout, the key only in the request.
	 *
	 * @dataProvider data_backends
	 *
	 * @param string $source image_paste_src.
	 */
	public function test_backend_success( $source ) {
		$this->remote( $source );
		$this->respond( 200, wp_json_encode( $this->success_body( $source ) ) );

		$response = $this->upload( $this->upload_of( 'image.png' ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertSame( array( 'url' => 'https://cdn.example.net/' . $source . '.png' ), $response->get_data() );
		$this->assertSame( 0, $this->count_attachments() );

		$this->assertCount( 1, $this->requests );
		$request = $this->requests[0];
		$this->assertSame( self::BACKENDS[ $source ][0], $request['url'] );
		$this->assertSame( 'POST', $request['args']['method'] );
		$this->assertTrue( $request['args']['sslverify'], 'sslverify must stay on.' );
		$this->assertSame( 30, $request['args']['timeout'] );
		$this->assert_request_carries_image_and_key( $source, $request['args'] );
		$this->assert_no_secret( $response );
	}

	/**
	 * Certificate verification is on in the arguments core hands to every
	 * http_request_args filter, so no backend switches it off.
	 *
	 * @dataProvider data_backends
	 *
	 * @param string $source image_paste_src.
	 */
	public function test_backend_does_not_set_sslverify( $source ) {
		$this->remote( $source );
		$this->respond( 200, wp_json_encode( $this->success_body( $source ) ) );

		$seen = array();
		add_filter(
			'http_request_args',
			static function ( $args ) use ( &$seen ) {
				$seen[] = $args;
				return $args;
			},
			-1000
		);

		$this->upload( $this->upload_of( 'image.png' ) );

		$this->assertCount( 1, $seen );
		$this->assertTrue( $seen[0]['sslverify'] );
	}

	/**
	 * HTTP errors: a status outside 2xx and a transport error both become
	 * 502 githuber_md_upload_failed naming the service, without the key.
	 *
	 * @dataProvider data_backends
	 *
	 * @param string $source image_paste_src.
	 */
	public function test_backend_http_error( $source ) {
		$this->remote( $source );

		foreach ( array( 500, 403, 302 ) as $status ) {
			$this->respond( $status, wp_json_encode( $this->success_body( $source ) ) );
			$this->assert_failed( $source, $this->upload( $this->upload_of( 'image.png' ) ) );
		}

		$this->respond_with_error();
		$this->assert_failed( $source, $this->upload( $this->upload_of( 'image.png' ) ) );
	}

	/**
	 * Malformed bodies: not JSON, JSON without the URL, a failure answer, a
	 * URL that is not http(s).
	 *
	 * @dataProvider data_backends
	 *
	 * @param string $source image_paste_src.
	 */
	public function test_backend_malformed_body( $source ) {
		$this->remote( $source );

		$bodies = array(
			'<html>Bad gateway</html>',
			'',
			'"just a string"',
			wp_json_encode( array( 'unexpected' => true ) ),
			wp_json_encode( $this->failure_body( $source ) ),
			wp_json_encode( $this->success_body( $source, 'javascript:alert(1)' ) ),
			wp_json_encode( $this->success_body( $source, '' ) ),
			wp_json_encode( $this->success_body( $source, array( 'x' ) ) ),
		);

		foreach ( $bodies as $body ) {
			$this->respond( 200, $body );
			$this->assert_failed( $source, $this->upload( $this->upload_of( 'image.png' ) ), $body );
		}
	}

	/**
	 * The guard sees the backends: with no response registered, an upload to
	 * a remote backend is recorded as an unexpected request.
	 *
	 * @dataProvider data_backends
	 *
	 * @param string $source image_paste_src.
	 */
	public function test_guard_sees_remote_backends( $source ) {
		$this->remote( $source );

		$response = $this->upload( $this->upload_of( 'image.png' ) );

		$this->assert_failed( $source, $response );
		$this->assertSame( array( self::BACKENDS[ $source ][0] ), $this->take_unexpected_requests() );
	}

	/**
	 * The upload code reaches the network only through the WordPress HTTP
	 * API, so the guard sees it.
	 */
	public function test_no_raw_network_calls() {
		$root  = dirname( __DIR__, 3 ) . '/src/';
		$files = array_merge( glob( $root . 'uploads/*.php' ), glob( $root . 'rest/*.php' ) );

		$this->assertNotEmpty( $files );

		foreach ( $files as $file ) {
			$code = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

			$this->assertDoesNotMatchRegularExpression( '/curl_|fsockopen|stream_socket_client|file_get_contents\(\s*\$url/', $code, $file );
		}
	}

	/**
	 * Upload through the REST route.
	 *
	 * @param array $file Upload.
	 * @return WP_REST_Response
	 */
	private function upload( array $file ) {
		return $this->rest_post( '/images', array( 'post_id' => $this->post_id ), $file );
	}

	/**
	 * Assert a failed upload: 502, the service named, no key, no attachment.
	 *
	 * @param string           $source   image_paste_src.
	 * @param WP_REST_Response $response Response.
	 * @param string           $context  Message context.
	 */
	private function assert_failed( $source, WP_REST_Response $response, $context = '' ) {
		$this->assertSame( 502, $response->get_status(), $context . ' ' . wp_json_encode( $response->get_data() ) );
		$this->assertSame( 'githuber_md_upload_failed', $response->get_data()['code'], $context );
		$this->assertSame( 'Error while processing your request to ' . self::BACKENDS[ $source ][1] . '!', $response->get_data()['message'], $context );
		$this->assertSame( 0, $this->count_attachments() );
		$this->assert_no_secret( $response );
	}

	/**
	 * No configured secret appears anywhere in a response.
	 *
	 * @param WP_REST_Response $response Response.
	 */
	private function assert_no_secret( WP_REST_Response $response ) {
		$text = wp_json_encode( rest_get_server()->response_to_data( $response, false ) ) . wp_json_encode( $response->get_headers() );

		foreach ( self::SECRETS as $secret ) {
			$this->assertStringNotContainsString( $secret, $text );
		}
	}

	/**
	 * The request carries the image and the backend's credential.
	 *
	 * @param string $source image_paste_src.
	 * @param array  $args   Request arguments.
	 */
	private function assert_request_carries_image_and_key( $source, array $args ) {
		$image = file_get_contents( dirname( __DIR__ ) . '/fixtures/images/image.png' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( 'imgur' === $source ) {
			$this->assertSame( 'Client-ID ' . self::SECRETS['imgur_client_id'], $args['headers']['Authorization'] );
			$this->assertSame( base64_encode( $image ), $args['body']['image'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		} elseif ( 'smms' === $source ) {
			$this->assertSame( self::SECRETS['smms_api_key'], $args['headers']['Authorization'] );
			$this->assertMatchesRegularExpression( '/^multipart\/form-data; boundary=([A-Za-z0-9]+)$/', $args['headers']['Content-Type'] );
			$this->assertStringContainsString( 'name="smfile"; filename="image.png"', $args['body'] );
			$this->assertStringContainsString( "Content-Type: image/png\r\n\r\n" . $image . "\r\n", $args['body'] );
		} else {
			$this->assertSame( self::SECRETS['chevereto_api_key'], $args['body']['key'] );
			$this->assertSame( 'upload', $args['body']['action'] );
			$this->assertSame( 'json', $args['body']['format'] );
			$this->assertSame( base64_encode( $image ), $args['body']['source'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
	}

	/**
	 * Configure a remote backend with its secrets.
	 *
	 * @param string $source image_paste_src.
	 */
	private function remote( $source ) {
		$this->modules(
			array(
				'image_paste_src'   => $source,
				'chevereto_api_url' => self::CHEVERETO_URL,
			) + self::SECRETS
		);
	}

	/**
	 * Store the module options with image paste on.
	 *
	 * @param array $options Options besides support_image_paste.
	 */
	private function modules( array $options ) {
		update_option( 'githuber_modules', array( 'support_image_paste' => 'yes' ) + $options );
	}

	/**
	 * A successful answer of the service.
	 *
	 * @param string $source image_paste_src.
	 * @param mixed  $url    URL to answer with.
	 * @return array
	 */
	private function success_body( $source, $url = null ) {
		$url = null === $url ? 'https://cdn.example.net/' . $source . '.png' : $url;

		if ( 'imgur' === $source ) {
			return array(
				'success' => true,
				'status'  => 200,
				'data'    => array( 'link' => $url ),
			);
		}

		if ( 'smms' === $source ) {
			return array(
				'success' => true,
				'code'    => 'success',
				'data'    => array( 'url' => $url ),
			);
		}

		return array(
			'status_code' => 200,
			'image'       => array( 'url' => $url ),
		);
	}

	/**
	 * A failure answer of the service, with the shape of a success.
	 *
	 * @param string $source image_paste_src.
	 * @return array
	 */
	private function failure_body( $source ) {
		$body = $this->success_body( $source );

		if ( 'imgur' === $source ) {
			$body['success'] = false;
		} elseif ( 'smms' === $source ) {
			$body['code'] = 'image_repeated';
		} else {
			$body['status_code'] = 400;
		}

		return $body;
	}

	/**
	 * Answer the next requests with this status and body.
	 *
	 * @param int    $status HTTP status.
	 * @param string $body   Body.
	 */
	private function respond( $status, $body ) {
		remove_all_filters( 'pre_http_request', 5 );
		add_filter(
			'pre_http_request',
			static function () use ( $status, $body ) {
				return array(
					'headers'  => array( 'content-type' => 'application/json' ),
					'body'     => $body,
					'response' => array(
						'code'    => $status,
						'message' => get_status_header_desc( $status ),
					),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			5
		);
	}

	/**
	 * Answer the next requests with a transport error.
	 */
	private function respond_with_error() {
		remove_all_filters( 'pre_http_request', 5 );
		add_filter(
			'pre_http_request',
			static function () {
				return new WP_Error( 'http_request_failed', 'cURL error 28: timed out ' . self::SECRETS['smms_api_key'] );
			},
			5
		);
	}

	/**
	 * Limit uploads to this many bytes through upload_size_limit.
	 *
	 * @param int $bytes Limit.
	 */
	private function limit_uploads( $bytes ) {
		remove_all_filters( 'upload_size_limit' );
		add_filter(
			'upload_size_limit',
			static function () use ( $bytes ) {
				return $bytes;
			}
		);
	}

	/**
	 * Number of attachments.
	 *
	 * @return int
	 */
	private function count_attachments() {
		return count(
			get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'any',
					'numberposts' => -1,
				)
			)
		);
	}
}
