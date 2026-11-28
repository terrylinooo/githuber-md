<?php
/**
 * REST route: image upload.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Settings;
use Githuber\Uploads\Uploader_Factory;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `POST githuber-md/v1/images` (docs/architecture.md 7.7): checks the
 * pasted file, then hands it to the configured backend.
 */
final class Image_Controller {

	use Post_Permission;

	/**
	 * Accepted image types: extension pattern => MIME type.
	 *
	 * @var array<string, string>
	 */
	const MIMES = array(
		'png'          => 'image/png',
		'jpg|jpeg|jpe' => 'image/jpeg',
		'gif'          => 'image/gif',
		'webp'         => 'image/webp',
	);

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the controller.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * `rest_api_init`: add the route.
	 */
	public function register_routes() {
		register_rest_route(
			self::route_namespace(),
			'/images',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'post_id' => $this->post_id_arg(),
				),
			)
		);
	}

	/**
	 * Permission: `edit_post` for the post and `upload_files` (replaces the
	 * legacy role list).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function permission( WP_REST_Request $request ) {
		return $this->can_edit_post( $request, 'upload_files' );
	}

	/**
	 * Check the file and upload it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function upload( WP_REST_Request $request ) {
		if ( ! $this->settings->is_yes( 'support_image_paste', 'githuber_modules' ) ) {
			return $this->feature_disabled();
		}

		$files = $request->get_file_params();
		$file  = isset( $files['file'] ) && is_array( $files['file'] ) ? $files['file'] : null;

		$checked = $this->check( $file );

		if ( is_wp_error( $checked ) ) {
			return $checked;
		}

		$url = ( new Uploader_Factory( $this->settings ) )->create()->upload( $checked, (int) $request['post_id'] );

		if ( is_wp_error( $url ) ) {
			return $url;
		}

		return new WP_REST_Response( array( 'url' => $url ) );
	}

	/**
	 * Accept only a real PNG, JPEG, GIF or WebP within the upload limit.
	 *
	 * @param array|null $file Uploaded file.
	 * @return array|WP_Error The file, with its type as detected.
	 */
	private function check( $file ) {
		if ( ! $file || ! isset( $file['tmp_name'], $file['name'] ) || '' === $file['tmp_name'] ) {
			return new WP_Error( 'githuber_md_no_file', __( 'No file was uploaded.', 'wp-githuber-md' ), array( 'status' => 400 ) );
		}

		$error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_OK;

		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return $this->too_large();
		}

		if ( UPLOAD_ERR_OK !== $error || ! is_readable( $file['tmp_name'] ) ) {
			return new WP_Error( 'githuber_md_no_file', __( 'Error while uploading file.', 'wp-githuber-md' ), array( 'status' => 400 ) );
		}

		$size = filesize( $file['tmp_name'] );

		if ( false === $size || $size > wp_max_upload_size() ) {
			return $this->too_large();
		}

		$type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::MIMES );

		if ( empty( $type['type'] ) || empty( $type['ext'] ) || ! wp_getimagesize( $file['tmp_name'] ) ) {
			return new WP_Error(
				'githuber_md_invalid_image',
				__( 'Only PNG, JPEG, GIF and WebP images can be uploaded.', 'wp-githuber-md' ),
				array( 'status' => 415 )
			);
		}

		$file['type'] = $type['type'];
		$file['size'] = $size;

		if ( ! empty( $type['proper_filename'] ) ) {
			$file['name'] = $type['proper_filename'];
		}

		return $file;
	}

	/**
	 * The error for a file over the upload limit.
	 *
	 * @return WP_Error
	 */
	private function too_large() {
		return new WP_Error(
			'githuber_md_image_too_large',
			__( 'The image is larger than the upload limit.', 'wp-githuber-md' ),
			array( 'status' => 413 )
		);
	}
}
