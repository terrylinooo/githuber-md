<?php
/**
 * Copies remote images of a post into the uploads folder.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use WP_HTML_Tag_Processor;

defined( 'ABSPATH' ) || exit;

/**
 * The "Fetch Remote Image" save option (docs/architecture.md 9.6): every
 * `<img src>` on another host is downloaded, checked and saved in the
 * uploads folder of the current month as `post-<id>-<uniqid>.<ext>`, the
 * 1.x name, without an attachment; the HTML then points at the copy.
 *
 * Only the WordPress HTTP API (wp_safe_remote_get(), which refuses private
 * addresses) and the filesystem are used: no hook is added and no post is
 * written, so converting stays free of side effects on WordPress itself
 * (4.1.2, item 5). A URL is replaced only when its own download succeeded.
 */
final class Remote_Images {

	/**
	 * Accepted image types: extension => MIME type.
	 *
	 * @var array<string, string>
	 */
	const MIMES = array(
		'png'  => 'image/png',
		'jpg'  => 'image/jpeg',
		'gif'  => 'image/gif',
		'webp' => 'image/webp',
	);

	/**
	 * Download the remote images of a post and point the HTML at the copies.
	 *
	 * @param string $html    HTML of the post, unslashed.
	 * @param int    $post_id Post the images belong to (the file name).
	 * @return array {
	 *     @type string                $html         HTML with the copied images.
	 *     @type array<string, string> $replacements Remote URL => local URL.
	 * }
	 */
	public function localize( string $html, int $post_id ): array {
		$replacements = array();
		$failed       = array();
		$tags         = new WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag( 'IMG' ) ) {
			$src = $tags->get_attribute( 'src' );

			if ( ! is_string( $src ) || ! $this->is_remote( $src ) || isset( $failed[ $src ] ) ) {
				continue;
			}

			if ( ! isset( $replacements[ $src ] ) ) {
				$local = $this->copy( $src, $post_id );

				if ( '' === $local ) {
					$failed[ $src ] = true;
					continue;
				}

				$replacements[ $src ] = $local;
			}

			$tags->set_attribute( 'src', $replacements[ $src ] );
		}

		return array(
			'html'         => $tags->get_updated_html(),
			'replacements' => $replacements,
		);
	}

	/**
	 * Whether a URL is an http(s) URL on another host than the site.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private function is_remote( $url ) {
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );

		if ( ! is_string( $host ) || ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) ) {
			return false;
		}

		$own = array(
			strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			strtolower( (string) wp_parse_url( site_url(), PHP_URL_HOST ) ),
		);

		return ! in_array( strtolower( $host ), $own, true );
	}

	/**
	 * Download one image and store it.
	 *
	 * @param string $url     Remote URL.
	 * @param int    $post_id Post ID.
	 * @return string Local URL, '' when the image was not stored.
	 */
	private function copy( $url, $post_id ) {
		// Private and local addresses are refused before any request, and
		// wp_safe_remote_get() makes WP_Http refuse them as redirect targets.
		if ( ! wp_http_validate_url( $url ) ) {
			return '';
		}

		$max      = wp_max_upload_size();
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 30,
				'redirection'         => 3,
				'limit_response_size' => $max + 1,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}

		$body = (string) wp_remote_retrieve_body( $response );

		if ( '' === $body || strlen( $body ) > $max ) {
			return '';
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$temp = wp_tempnam( 'githuber-md-remote-image' );

		if ( ! $temp ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file of this request.
		$stored = file_put_contents( $temp, $body );
		$local  = false !== $stored ? $this->store( $temp, $post_id ) : '';

		wp_delete_file( $temp );

		return $local;
	}

	/**
	 * Check a downloaded file and move it into the uploads folder.
	 *
	 * @param string $temp    Temporary file.
	 * @param int    $post_id Post ID.
	 * @return string Local URL, '' when the file is not an accepted image.
	 */
	private function store( $temp, $post_id ) {
		// The type comes from the content: a readable image of an accepted
		// type, which wp_check_filetype_and_ext() confirms for its extension.
		$size = wp_getimagesize( $temp );
		$ext  = is_array( $size ) && isset( $size['mime'] ) ? array_search( $size['mime'], self::MIMES, true ) : false;

		if ( false === $ext ) {
			return '';
		}

		$type = wp_check_filetype_and_ext( $temp, "remote.{$ext}", self::MIMES );

		if ( empty( $type['type'] ) || self::MIMES[ $ext ] !== $type['type'] ) {
			return '';
		}

		$uploads = wp_upload_dir();

		if ( ! empty( $uploads['error'] ) || ! wp_mkdir_p( $uploads['path'] ) ) {
			return '';
		}

		$filename = 'post-' . $post_id . '-' . uniqid() . '.' . $ext;

		if ( ! copy( $temp, $uploads['path'] . '/' . $filename ) ) {
			return '';
		}

		$url = $uploads['url'] . '/' . $filename;

		return is_ssl() ? set_url_scheme( $url, 'https' ) : $url;
	}
}
