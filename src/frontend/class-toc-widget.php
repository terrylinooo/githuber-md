<?php
/**
 * Table of contents widget.
 *
 * @package Githuber
 */

namespace Githuber\Frontend;

use WP_Widget;

defined( 'ABSPATH' ) || exit;

/**
 * An empty `#md-widget-toc` container that the front-end TOC script fills on
 * single posts. The id_base `githuber-toc` names the stored widget settings
 * and must not change.
 */
class Toc_Widget extends WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$widget_ops = array(
			'classname'                   => 'widget_githuber_toc',
			'description'                 => __( 'Add a Table of Contents for your article. This widget is for single-post pages only.', 'wp-githuber-md' ),
			'customize_selective_refresh' => true,
		);

		parent::__construct( 'githuber-toc', __( 'Githuber MD: TOC', 'wp-githuber-md' ), $widget_ops );
		$this->alt_option_name = 'widget_githuber_toc';
	}

	/**
	 * Print the widget.
	 *
	 * The title is printed as the widget_title filter returns it and the
	 * wrappers as the theme gives them, like core's widgets.
	 *
	 * @param array $args     Display arguments, including before_title and after_title.
	 * @param array $instance Settings of this widget instance.
	 */
	public function widget( $args, $instance ) {
		$title  = apply_filters( 'widget_title', isset( $instance['title'] ) ? $instance['title'] : '' );
		$output = $args['before_widget'];

		if ( ! empty( $title ) ) {
			$output .= $args['before_title'];
			$output .= $title;
			$output .= $args['after_title'];
		}

		$output .= '<nav id="md-widget-toc" class="md-widget-toc" role="navigation"></nav>';
		$output .= $args['after_widget'];

		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme wrappers and the filtered title, as core widgets print them.
	}

	/**
	 * Print the settings form.
	 *
	 * @param array $instance Settings of this widget instance.
	 * @return string
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : __( 'New title', 'wp-githuber-md' );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Core's string, as in 1.x, so localized sites keep core's translation. ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<?php
		return '';
	}
}
