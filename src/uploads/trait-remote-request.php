<?php
/**
 * Shared request handling of the remote image hosts.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Sends the upload through the WordPress HTTP API (certificate verification
 * stays on, 30 s timeout) and turns every kind of failure into one error
 * that names the service and nothing else: no API key, no response body.
 */
trait Remote_Request {

	/**
	 * POST to the service and decode its JSON answer.
	 *
	 * @param string $url     Endpoint.
	 * @param array  $args    Request arguments (headers, body).
	 * @param string $service Name shown in the error.
	 * @return array|WP_Error Decoded body.
	 */
	private function post_json( $url, array $args, $service ) {
		$args['timeout'] = 30;

		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $this->failure( $service );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			return $this->failure( $service );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) ? $data : $this->failure( $service );
	}

	/**
	 * The URL the service returned, when it is an http(s) URL.
	 *
	 * @param mixed  $url     Value from the response.
	 * @param string $service Name shown in the error.
	 * @return string|WP_Error
	 */
	private function image_url( $url, $service ) {
		if ( is_string( $url ) && '' !== $url && esc_url_raw( $url, array( 'http', 'https' ) ) === $url ) {
			return $url;
		}

		return $this->failure( $service );
	}

	/**
	 * The error for a failed upload.
	 *
	 * @param string $service Name of the service.
	 * @return WP_Error
	 */
	private function failure( $service ) {
		return new WP_Error(
			'githuber_md_upload_failed',
			/* translators: %s: the service provider's name */
			sprintf( __( 'Error while processing your request to %s!', 'wp-githuber-md' ), $service ),
			array( 'status' => 502 )
		);
	}

	/**
	 * The bytes of the uploaded file (a local temporary file, not a URL).
	 *
	 * @param array $file Uploaded file.
	 * @return string
	 */
	private function file_contents( array $file ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- PHP's temporary upload file.
		$contents = file_get_contents( $file['tmp_name'] );

		return false === $contents ? '' : $contents;
	}
}
