<?php
/**
 * Image upload backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Stores a pasted image somewhere and returns its URL (docs/architecture.md
 * 7.7). The image has been checked by the caller before a backend sees it.
 */
interface Image_Uploader {

	/**
	 * Upload one image.
	 *
	 * @param array $file    Uploaded file: name, type, tmp_name, error, size.
	 * @param int   $post_id Post the image is pasted into.
	 * @return string|WP_Error URL of the stored image.
	 */
	public function upload( array $file, $post_id );
}
