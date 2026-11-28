<?php
/**
 * Imgur backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

defined( 'ABSPATH' ) || exit;

/**
 * Uploads to Imgur with the site's client ID (`image_paste_src = imgur`).
 */
final class Imgur_Uploader implements Image_Uploader {

	use Remote_Request;

	/**
	 * Imgur's image endpoint.
	 *
	 * @var string
	 */
	const ENDPOINT = 'https://api.imgur.com/3/image';

	/**
	 * Imgur application client ID.
	 *
	 * @var string
	 */
	private $client_id;

	/**
	 * Set up the backend.
	 *
	 * @param string $client_id Imgur application client ID.
	 */
	public function __construct( $client_id ) {
		$this->client_id = (string) $client_id;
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
			self::ENDPOINT,
			array(
				'headers' => array( 'Authorization' => 'Client-ID ' . $this->client_id ),
				'body'    => array(
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Imgur's API takes base64.
					'image' => base64_encode( $this->file_contents( $file ) ),
					'type'  => 'base64',
				),
			),
			'Imgur'
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( true !== ( $data['success'] ?? null ) || ! isset( $data['data']['link'] ) ) {
			return $this->failure( 'Imgur' );
		}

		return $this->image_url( $data['data']['link'], 'Imgur' );
	}
}
