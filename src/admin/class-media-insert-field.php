<?php
/**
 * The "Code type" field of the media modal.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\View;

defined( 'ABSPATH' ) || exit;

/**
 * Lets the author insert media as Markdown or HTML. The editor script reads
 * the select (`.githuber_image_insert`).
 */
final class Media_Insert_Field {

	/**
	 * Add the field from admin_init on.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'admin_init' ) );
	}

	/**
	 * `admin_init`: hook into the attachment fields.
	 */
	public function admin_init() {
		add_filter( 'attachment_fields_to_edit', array( $this, 'add_field' ), 10, 2 );
	}

	/**
	 * `attachment_fields_to_edit`: add the select.
	 *
	 * @param array $form_fields Attachment form fields.
	 * @return array
	 */
	public function add_field( $form_fields ) {
		$form_fields['githuber_image_insert'] = array(
			'value' => 'markdown',
			'label' => __( 'Code type', 'wp-githuber-md' ),
			'input' => 'html',
			'html'  => View::render( 'metabox/custom-media-library' ),
		);

		return $form_fields;
	}
}
