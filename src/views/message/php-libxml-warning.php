<?php
/**
 * Admin notice: Markdown Extra is on and PHP has no DOMDocument (libxml).
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="notice notice-error is-dismissible" style="margin-top: 15px;">
	<p>
		<?php
		echo wp_kses(
			__( 'Markdown Extra parser requires PHP module <strong>libxml</strong> and your system does not have <strong>libxml</strong> installed. Please disable Markdown Extra.', 'wp-githuber-md' ),
			array( 'strong' => array() )
		);
		?>
		<br>
	</p>
</div>
