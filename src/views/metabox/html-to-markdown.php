<?php
/**
 * Meta box: the HTML to Markdown tool.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="submitbox p-r">
	<div class="misc-publishing-actions">
		<p>
			<?php echo wp_kses( __( 'This tool helps you easily convert an old post into Markdown. If you are not satisfied with the result, do not click the <strong>Update</strong> button.', 'wp-githuber-md' ), array( 'strong' => array() ) ); ?>
		</p>
		<table>
			<tr>
				<td id="githuber-md-h2m-strip-tags">
					<?php esc_html_e( 'Strip tags', 'wp-githuber-md' ); ?>:
				</td>
				<td>
					&nbsp;&nbsp;
					<label><input type="radio" name="h2m_strip_tags" value="yes" aria-describedby="githuber-md-h2m-strip-tags" checked> <?php esc_html_e( 'Yes', 'wp-githuber-md' ); ?></label>
					&nbsp;&nbsp;
					<label><input type="radio" name="h2m_strip_tags" value="no" aria-describedby="githuber-md-h2m-strip-tags"> <?php esc_html_e( 'No', 'wp-githuber-md' ); ?></label>
				</td>
			</tr>
			<tr>
				<td id="githuber-md-h2m-line-break">
					<?php esc_html_e( 'Line break', 'wp-githuber-md' ); ?>:
				</td>
				<td>
					&nbsp;&nbsp;
					<label><input type="radio" name="h2m_line_break" value="yes" aria-describedby="githuber-md-h2m-line-break" checked> <?php esc_html_e( 'Yes', 'wp-githuber-md' ); ?></label>
					&nbsp;&nbsp;
					<label><input type="radio" name="h2m_line_break" value="no" aria-describedby="githuber-md-h2m-line-break"> <?php esc_html_e( 'No', 'wp-githuber-md' ); ?></label><br />
				</td>
			</tr>
		</table>
	</div>
	<div class="clear"></div>
	<hr />
	<div class="major-publishing-actions" style="text-align: right; padding-top: 3px;">
		<div class="publishing-action">
			<button type="button" class="button button-large" onclick="location.reload();"><?php esc_html_e( 'Reload page', 'wp-githuber-md' ); ?></button>&nbsp;
			<button id="btn-html2markdown" class="button button-primary button-large" type="button"><?php esc_html_e( 'Convert', 'wp-githuber-md' ); ?></button>
		</div>
	</div>
</div>
