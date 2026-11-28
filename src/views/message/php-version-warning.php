<?php
/**
 * Admin notice: PHP or WordPress is too old; the plugin loads nothing.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type string $php_version      Minimum PHP version.
 *     @type string $wp_version       Minimum WordPress version.
 *     @type string $site_php_version PHP version of the site.
 *     @type string $site_wp_version  WordPress version of the site.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="notice notice-error is-dismissible">
	<p>
		<?php
		printf(
			/* translators: 1: minimum PHP version, 2: minimum WordPress version, 3: PHP version of the site, 4: WordPress version of the site. */
			esc_html__( 'WP Githuber MD requires PHP %1$s and WordPress %2$s or later. This site runs PHP %3$s and WordPress %4$s.', 'wp-githuber-md' ),
			esc_html( $args['php_version'] ),
			esc_html( $args['wp_version'] ),
			esc_html( $args['site_php_version'] ),
			esc_html( $args['site_wp_version'] )
		);
		?>
		<br>
		<?php esc_html_e( 'Please remove WP Githuber MD or upgrade PHP and WordPress.', 'wp-githuber-md' ); ?>
	</p>
</div>
