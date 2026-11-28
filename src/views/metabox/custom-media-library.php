<?php
/**
 * Media modal field: insert as Markdown or HTML.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;
?>
<select class="githuber_image_insert" name="githuber_image_insert">
	<option value="markdown" selected><?php esc_html_e( 'Markdown', 'wp-githuber-md' ); ?></option>
	<option value="html"><?php esc_html_e( 'HTML', 'wp-githuber-md' ); ?></option>
</select>
