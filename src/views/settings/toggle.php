<?php
/**
 * A yes/no switch. The hidden field sends `no` when the box is unchecked.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type array  $field Field (group, key).
 *     @type string $value Current value.
 *     @type string $label Accessible label.
 * }
 */

defined( 'ABSPATH' ) || exit;

$githuber_name = $args['field']['group'] . '[' . $args['field']['key'] . ']';
$githuber_id   = 'wpuf-' . $args['field']['group'] . '-' . $args['field']['key'];
?>
<span class="wpmd setting-toggle" data-setting="<?php echo esc_attr( $args['field']['key'] ); ?>"><input type="hidden" name="<?php echo esc_attr( $githuber_name ); ?>" value="no"><input type="checkbox" class="checkbox" id="<?php echo esc_attr( $githuber_id ); ?>" name="<?php echo esc_attr( $githuber_name ); ?>" value="yes" <?php checked( $args['value'], 'yes' ); ?>><label for="<?php echo esc_attr( $githuber_id ); ?>"><span class="screen-reader-text"><?php echo esc_html( $args['label'] ); ?></span></label></span>
