<?php
/**
 * Media library backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Stores the image on this site: as an attachment of the post, or, with
 * `is_image_paste_media_library = no`, as a file in the uploads folder only.
 */
final class Media_Library_Uploader implements Image_Uploader {

	/**
	 * Name of the upload field in the request (`$_FILES` key).
	 *
	 * @var string
	 */
	const FIELD = 'file';

	/**
	 * Whether to create an attachment.
	 *
	 * @var bool
	 */
	private $attach;

	/**
	 * Set up the backend.
	 *
	 * @param bool $attach True for an attachment, false for a file only.
	 */
	public function __construct( $attach ) {
		$this->attach = (bool) $attach;
	}

	/**
	 * Store one image.
	 *
	 * @param array $file    Uploaded file; the same as `$_FILES['file']`.
	 * @param int   $post_id Post the image is pasted into.
	 * @return string|WP_Error
	 */
	public function upload( array $file, $post_id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$overrides = self::overrides();

		if ( $this->attach ) {
			$attachment_id = media_handle_upload( self::FIELD, (int) $post_id, array(), $overrides );

			if ( is_wp_error( $attachment_id ) ) {
				// media_handle_upload() reports what wp_handle_upload() refused
				// as `upload_error`; anything else failed on the server.
				$status = 'upload_error' === $attachment_id->get_error_code() ? $this->client_status( $file ) : 500;

				return $this->failure( $attachment_id->get_error_message(), $status );
			}

			$url = wp_get_attachment_url( $attachment_id );
		} else {
			$result = wp_handle_upload( $file, $overrides );

			if ( isset( $result['error'] ) ) {
				return $this->failure( $result['error'], $this->client_status( $file ) );
			}

			$url = $result['url'];
		}

		if ( ! is_string( $url ) || '' === $url ) {
			return $this->failure( __( 'Error while uploading file.', 'wp-githuber-md' ), 500 );
		}

		return is_ssl() ? set_url_scheme( $url, 'https' ) : $url;
	}

	/**
	 * Arguments for wp_handle_upload().
	 *
	 * In the WordPress unit test suite the upload is not a real HTTP upload,
	 * so is_uploaded_file() must be skipped, as core's own
	 * WP_REST_Attachments_Controller::upload_from_file() does. Both test
	 * constants are required, so a site that defines one of them cannot
	 * switch the check off.
	 *
	 * @return array
	 */
	public static function overrides() {
		$overrides = array( 'test_form' => false );

		if ( defined( 'DIR_TESTDATA' ) && DIR_TESTDATA && defined( 'WP_TESTS_DOMAIN' ) ) {
			$overrides['action'] = 'wp_handle_mock_upload';
		}

		return $overrides;
	}

	/**
	 * Status for a file WordPress refused: 413 when it is over the upload
	 * limit, 400 otherwise (a type or a name WordPress cannot store).
	 *
	 * @param array $file Uploaded file.
	 * @return int
	 */
	private function client_status( array $file ) {
		return isset( $file['size'] ) && (int) $file['size'] > wp_max_upload_size() ? 413 : 400;
	}

	/**
	 * The error for a failed upload.
	 *
	 * @param string $message Message from WordPress.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	private function failure( $message, $status ) {
		return new WP_Error( 'githuber_md_upload_failed', $message, array( 'status' => $status ) );
	}
}
