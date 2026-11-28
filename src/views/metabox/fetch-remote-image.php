<?php
/**
 * Meta box: fetch remote images on save.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="submitbox p-r">
	<div class="misc-publishing-actions">
		<table>
			<tr>
				<td style="vertical-align: top">
					<input type="hidden" name="fetch_remote_image" value="no">
					<input type="checkbox" name="fetch_remote_image" id="githuber-md-fetch-remote-image" value="yes">
				</td>
				<td>
					<label for="githuber-md-fetch-remote-image"><?php esc_html_e( 'Fetch remote images and save them into local folder.', 'wp-githuber-md' ); ?></label>
				</td>
			</tr>
		</table>
	</div>
</div>
