<?php
/**
 * The About tab.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type string $version Plugin version.
 * }
 */

use Githuber\Admin\Settings_Page;

defined( 'ABSPATH' ) || exit;
?>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'Author', 'wp-githuber-md' ); ?></th>
		<td>Terry L. @ Taiwan.</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Version', 'wp-githuber-md' ); ?></th>
		<td><?php echo esc_html( $args['version'] ); ?></td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'GitHub Repository', 'wp-githuber-md' ); ?></th>
		<td><a href="<?php echo esc_url( Settings_Page::REPOSITORY ); ?>" target="_blank" rel="noopener"><?php echo esc_html( Settings_Page::REPOSITORY ); ?></a></td>
	</tr>
</table>
