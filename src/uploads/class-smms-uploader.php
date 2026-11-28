<?php
/**
 * The sm.ms backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

defined( 'ABSPATH' ) || exit;

/**
 * Sends images to sm.ms with the site's API key (`image_paste_src = smms`).
 */
final class Smms_Uploader implements Image_Uploader {

	use Remote_Request;

	/**
	 * The sm.ms upload endpoint (API v2).
	 *
	 * @var string
	 */
	const ENDPOINT = 'https://sm.ms/api/v2/upload';

	/**
	 * The sm.ms API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Set up the backend.
	 *
	 * @param string $api_key sm.ms API key.
	 */
	public function __construct( $api_key ) {
		$this->api_key = (string) $api_key;
	}

	/**
	 * Upload one image as the multipart field `smfile`.
	 *
	 * @param array $file    Uploaded file.
	 * @param int   $post_id Post the image is pasted into.
	 * @return string|\WP_Error
	 */
	public function upload( array $file, $post_id ) {
		$boundary = wp_generate_password( 24, false );
		// sanitize_file_name() removes quotes and line breaks, so the name
		// cannot end the header or start another part.
		$filename = sanitize_file_name( $file['name'] );

		$body  = "--{$boundary}\r\n";
		$body .= "Content-Disposition: form-data; name=\"smfile\"; filename=\"{$filename}\"\r\n";
		$body .= 'Content-Type: ' . $file['type'] . "\r\n\r\n";
		$body .= $this->file_contents( $file ) . "\r\n";
		$body .= "--{$boundary}--\r\n";

		$data = $this->post_json(
			self::ENDPOINT,
			array(
				'headers' => array(
					'Authorization' => $this->api_key,
					'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
				),
				'body'    => $body,
			),
			'sm.ms'
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( 'success' !== ( $data['code'] ?? null ) || ! isset( $data['data']['url'] ) ) {
			return $this->failure( 'sm.ms' );
		}

		return $this->image_url( $data['data']['url'], 'sm.ms' );
	}
}
