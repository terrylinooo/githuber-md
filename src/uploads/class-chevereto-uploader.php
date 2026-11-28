<?php
/**
 * Chevereto backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

defined( 'ABSPATH' ) || exit;

/**
 * Uploads to the site's own Chevereto installation
 * (`image_paste_src = chevereto`).
 */
final class Chevereto_Uploader implements Image_Uploader {

	use Remote_Request;

	/**
	 * Chevereto API URL set by the site owner.
	 *
	 * @var string
	 */
	private $api_url;

	/**
	 * Chevereto API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Set up the backend.
	 *
	 * @param string $api_url Chevereto API URL.
	 * @param string $api_key Chevereto API key.
	 */
	public function __construct( $api_url, $api_key ) {
		$this->api_url = (string) $api_url;
		$this->api_key = (string) $api_key;
	}

	/**
	 * Upload one image.
	 *
	 * @param array $file    Uploaded file.
	 * @param int   $post_id Post the image is pasted into.
	 * @return string|\WP_Error
	 */
	public function upload( array $file, $post_id ) {
		$data = $this->post_json(
			$this->api_url,
			array(
				'body' => array(
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Chevereto's API takes base64.
					'source' => base64_encode( $this->file_contents( $file ) ),
					'action' => 'upload',
					'key'    => $this->api_key,
					'format' => 'json',
				),
			),
			'Chevereto'
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( 200 !== (int) ( $data['status_code'] ?? 0 ) || ! isset( $data['image']['url'] ) ) {
			return $this->failure( 'Chevereto' );
		}

		return $this->image_url( $data['image']['url'], 'Chevereto' );
	}
}
