<?php
/**
 * Attachment descriptions saved while the save hooks are loaded (issue #420).
 *
 * @package Githuber\Tests
 */

/**
 * The media modal saves an attachment through admin-ajax
 * (`action=save-attachment`, `id=<attachment>`). The request names no post,
 * so the save hooks are loaded, and the description goes through
 * `content_save_pre`. Attachments skip `wp_insert_post_data`: without
 * `wp_insert_attachment_data` the escaped fenced text was stored, one level
 * deeper on every save.
 */
class Test_Attachment_Description extends Githuber_Test_Case {

	const DESCRIPTION = "Intro\n\n```\n<b>x</b> & y\n```";

	/**
	 * An attachment to edit.
	 *
	 * @return int Attachment ID.
	 */
	private function attachment() {
		return self::factory()->attachment->create_object( 'photo.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
	}

	/**
	 * Boot the admin for the media modal's save request.
	 *
	 * @param int $attachment_id Attachment the modal saves.
	 */
	private function boot_media_modal_request( $attachment_id ) {
		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$this->set_request(
			array(),
			array(
				'action' => 'save-attachment',
				'id'     => (string) $attachment_id,
			)
		);
		$this->boot_plugin( true );

		// The request reaches the save hooks: this is the path of the issue.
		$this->assertSame( array( 'preserve_code_blocks@1' ), $this->plugin_callbacks( 'content_save_pre' ) );
	}

	/**
	 * Save a description as wp_ajax_save_attachment() does.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $description   Description.
	 */
	private function save_description( $attachment_id, $description ) {
		$post                 = get_post( $attachment_id, ARRAY_A );
		$post['post_content'] = $description;

		$this->assertSame( $attachment_id, wp_update_post( wp_slash( $post ) ) );
	}

	/**
	 * The description is stored as sent, and stays so when saved again.
	 */
	public function test_media_modal_stores_the_description_as_sent() {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$this->save_description( $attachment_id, self::DESCRIPTION );
		$this->assertSame( self::DESCRIPTION, get_post_field( 'post_content', $attachment_id, 'raw' ) );

		$this->save_description( $attachment_id, get_post_field( 'post_content', $attachment_id, 'raw' ) );
		$this->assertSame( self::DESCRIPTION, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * A new attachment with a description, as an upload with one creates,
	 * is stored as sent too.
	 */
	public function test_new_attachment_stores_the_description_as_sent() {
		$this->boot_media_modal_request( 0 );

		$attachment_id = wp_insert_attachment(
			wp_slash(
				array(
					'post_title'     => 'Upload',
					'post_content'   => self::DESCRIPTION,
					'post_mime_type' => 'image/jpeg',
				)
			),
			'upload.jpg'
		);

		$this->assertSame( self::DESCRIPTION, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * KSES still filters the description, as core alone does: the
	 * attachment is stored as core would store it, not unfiltered.
	 */
	public function test_description_is_still_filtered_by_kses() {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$this->apply_profile(
			array(
				'options' => array(),
				'role'    => 'author',
			)
		);
		kses_init_filters();

		$this->save_description( $attachment_id, "Text<script>alert(1)</script>\n\n```\n<b>x</b>\n```" );

		$stored = get_post_field( 'post_content', $attachment_id, 'raw' );
		$this->assertStringNotContainsString( '<script>', $stored );
		$this->assertStringContainsString( "```\n<b>x</b>\n```", $stored );

		kses_remove_filters();
	}

	/**
	 * A Markdown post saved after the attachment in the same request is
	 * converted with its code escaped, as before.
	 */
	public function test_markdown_post_after_it_is_converted() {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$this->save_description( $attachment_id, self::DESCRIPTION );

		$post_id = $this->save_markdown_post( "```\n<b>x</b>\n```" );

		$this->assertSame( '<pre><code>&lt;b&gt;x&lt;/b&gt;</code></pre>', $this->get_raw_post( $post_id )->post_content );
	}
}
