<?php
/**
 * Settings page.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type Githuber\Admin\Settings_Page $page    The page.
 *     @type array<string, string>        $tabs    Tab id => title.
 *     @type string                       $version Plugin version.
 * }
 */

use Githuber\View;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap githuber-md-settings">
	<div class="githuber-md-info-bar">
		<h1><?php esc_html_e( 'WP Githuber MD', 'wp-githuber-md' ); ?></h1>
		<div class="version-info">
			<a href="<?php echo esc_url( Githuber\Admin\Settings_Page::REPOSITORY . '/issues' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Report an issue', 'wp-githuber-md' ); ?></a>
			<?php esc_html_e( 'Version', 'wp-githuber-md' ); ?>: <?php echo esc_html( $args['version'] ); ?>
		</div>
	</div>

	<?php settings_errors(); ?>

	<nav class="nav-tab-wrapper githuber-md-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wp-githuber-md' ); ?>">
		<?php foreach ( $args['tabs'] as $githuber_tab => $githuber_title ) : ?>
			<a href="#<?php echo esc_attr( $githuber_tab ); ?>" class="nav-tab" id="<?php echo esc_attr( $githuber_tab ); ?>-tab" data-tab="<?php echo esc_attr( $githuber_tab ); ?>"><?php echo esc_html( $githuber_title ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php foreach ( $args['tabs'] as $githuber_tab => $githuber_title ) : ?>
		<section id="<?php echo esc_attr( $githuber_tab ); ?>" class="githuber-md-tab" aria-labelledby="<?php echo esc_attr( $githuber_tab ); ?>-tab">
			<?php if ( 'githuber_about' === $githuber_tab ) : ?>
				<?php echo View::render( 'settings/about', array( 'version' => $args['version'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes. ?>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php settings_fields( $githuber_tab ); ?>
					<?php foreach ( $args['page']->sections( $githuber_tab ) as $githuber_section ) : ?>
						<div class="githuber-md-section">
							<?php if ( '' !== $githuber_section['title'] ) : ?>
								<h2 class="g-section-title">
									<?php echo esc_html( $githuber_section['title'] ); ?>
									<?php if ( ! empty( $githuber_section['toggle'] ) ) : ?>
										<?php
										$githuber_html = View::render(
											'settings/toggle',
											array(
												'field' => $githuber_section['toggle'],
												'value' => $args['page']->value( $githuber_section['toggle']['group'], $githuber_section['toggle']['key'] ),
												'label' => $githuber_section['title'],
											)
										);
										echo $githuber_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes.
										?>
									<?php endif; ?>
								</h2>
							<?php endif; ?>
							<?php if ( ! empty( $githuber_section['toggle']['desc'] ) ) : ?>
								<p class="description githuber-md-section-desc"><?php echo wp_kses( $githuber_section['toggle']['desc'], Githuber\Admin\Settings_Page::allowed_html() ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $githuber_section['note'] ) ) : ?>
								<p class="description"><?php echo esc_html( $githuber_section['note'] ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $githuber_section['fields'] ) || ! empty( $githuber_section['example'] ) ) : ?>
								<table class="form-table" role="presentation">
									<?php foreach ( $githuber_section['fields'] as $githuber_field ) : ?>
										<?php
										$githuber_html = View::render(
											'settings/field',
											array(
												'field' => $githuber_field,
												'value' => $args['page']->value( $githuber_field['group'], $githuber_field['key'] ),
											)
										);
										echo $githuber_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes.
										?>
									<?php endforeach; ?>
									<?php if ( ! empty( $githuber_section['example'] ) ) : ?>
										<tr class="githuber-md-row" data-parent="<?php echo esc_attr( $githuber_section['toggle']['key'] ); ?>">
											<th scope="row"><?php esc_html_e( 'Example', 'wp-githuber-md' ); ?></th>
											<td><pre class="setting-example"><code><?php echo esc_html( $githuber_section['example'] ); ?></code></pre></td>
										</tr>
									<?php endif; ?>
								</table>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
</div>
