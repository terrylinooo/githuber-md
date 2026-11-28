<?php
/**
 * One row of a settings table.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type array $field Field: group, key, type, label, desc, options, option_labels, parent.
 *     @type mixed $value Current value.
 * }
 */

use Githuber\Admin\Settings_Page;
use Githuber\View;

defined( 'ABSPATH' ) || exit;

$githuber_field = $args['field'];
$githuber_name  = $githuber_field['group'] . '[' . $githuber_field['key'] . ']';
$githuber_id    = 'wpuf-' . $githuber_field['group'] . '-' . $githuber_field['key'];
$githuber_value = $args['value'];
$githuber_names = isset( $githuber_field['option_labels'] ) ? $githuber_field['option_labels'] : array();
?>
<tr class="githuber-md-row <?php echo esc_attr( $githuber_field['key'] ); ?>"<?php echo '' !== $githuber_field['parent'] ? ' data-parent="' . esc_attr( $githuber_field['parent'] ) . '"' : ''; ?>>
	<th scope="row">
		<?php if ( in_array( $githuber_field['type'], array( 'radio', 'post_types' ), true ) ) : ?>
			<?php echo esc_html( $githuber_field['label'] ); ?>
		<?php else : ?>
			<label for="<?php echo esc_attr( $githuber_id ); ?>"><?php echo esc_html( $githuber_field['label'] ); ?></label>
		<?php endif; ?>
	</th>
	<td>
		<?php if ( 'toggle' === $githuber_field['type'] ) : ?>
			<?php
			$githuber_html = View::render(
				'settings/toggle',
				array(
					'field' => $githuber_field,
					'value' => $githuber_value,
					'label' => $githuber_field['label'],
				)
			);
			echo $githuber_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes.
			?>
		<?php elseif ( 'select' === $githuber_field['type'] ) : ?>
			<select id="<?php echo esc_attr( $githuber_id ); ?>" name="<?php echo esc_attr( $githuber_name ); ?>">
				<?php foreach ( $githuber_field['options'] as $githuber_option ) : ?>
					<option value="<?php echo esc_attr( $githuber_option ); ?>" <?php selected( $githuber_value, $githuber_option ); ?>><?php echo esc_html( isset( $githuber_names[ $githuber_option ] ) ? $githuber_names[ $githuber_option ] : $githuber_option ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'radio' === $githuber_field['type'] ) : ?>
			<fieldset>
				<legend class="screen-reader-text"><?php echo esc_html( $githuber_field['label'] ); ?></legend>
				<?php foreach ( $githuber_field['options'] as $githuber_option ) : ?>
					<label><input type="radio" id="<?php echo esc_attr( $githuber_id . '-' . $githuber_option ); ?>" name="<?php echo esc_attr( $githuber_name ); ?>" value="<?php echo esc_attr( $githuber_option ); ?>" <?php checked( $githuber_value, $githuber_option ); ?>> <?php echo esc_html( isset( $githuber_names[ $githuber_option ] ) ? $githuber_names[ $githuber_option ] : $githuber_option ); ?></label><br>
				<?php endforeach; ?>
			</fieldset>
		<?php elseif ( 'post_types' === $githuber_field['type'] ) : ?>
			<fieldset>
				<legend class="screen-reader-text"><?php echo esc_html( $githuber_field['label'] ); ?></legend>
				<input type="hidden" name="<?php echo esc_attr( $githuber_name ); ?>" value="">
				<?php foreach ( $githuber_names as $githuber_type => $githuber_type_label ) : ?>
					<label><input type="checkbox" id="<?php echo esc_attr( $githuber_id . '-' . $githuber_type ); ?>" name="<?php echo esc_attr( $githuber_name . '[' . $githuber_type . ']' ); ?>" value="<?php echo esc_attr( $githuber_type ); ?>" <?php checked( in_array( $githuber_type, array_values( (array) $githuber_value ), true ) ); ?>> <?php echo esc_html( $githuber_type_label ); ?></label><br>
				<?php endforeach; ?>
			</fieldset>
		<?php else : ?>
			<input type="<?php echo 'url' === $githuber_field['type'] ? 'url' : 'text'; ?>" class="regular-text" id="<?php echo esc_attr( $githuber_id ); ?>" name="<?php echo esc_attr( $githuber_name ); ?>" value="<?php echo esc_attr( (string) $githuber_value ); ?>" autocomplete="off">
		<?php endif; ?>
		<?php if ( '' !== $githuber_field['desc'] ) : ?>
			<p class="description"><?php echo wp_kses( $githuber_field['desc'], Settings_Page::allowed_html() ); ?></p>
		<?php endif; ?>
	</td>
</tr>
