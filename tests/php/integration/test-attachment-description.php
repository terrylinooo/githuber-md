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
		$this->assertSame( array( 'preserve_code_blocks@1', 'record_filtered_content@' . PHP_INT_MAX ), $this->plugin_callbacks( 'content_save_pre' ) );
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
	 * Descriptions, with and without fenced text, and the priority of
	 * another plugin's wp_insert_attachment_data filter.
	 *
	 * @return array<string, array{0: string, 1: int}>
	 */
	public function descriptions_edited_by_another_filter() {
		return array(
			'plain, filter at 0'   => array( 'Just a photo.', 0 ),
			'plain, filter at 5'   => array( 'Just a photo.', 5 ),
			'fenced, filter at 5'  => array( self::DESCRIPTION, 5 ),
			'fenced, filter at 0'  => array( self::DESCRIPTION, 0 ),
			'plain, filter at 10'  => array( 'Just a photo.', 10 ),
			'fenced, filter at 10' => array( self::DESCRIPTION, 10 ),
		);
	}

	/**
	 * Another plugin's change to the description on
	 * wp_insert_attachment_data is kept. The description is restored at
	 * priority PHP_INT_MIN, before other filters, and only when fenced text
	 * in it was escaped: a plain one is not touched.
	 *
	 * @dataProvider descriptions_edited_by_another_filter
	 *
	 * @param string $description Description sent.
	 * @param int    $priority    Priority of the other plugin's filter.
	 */
	public function test_other_filters_keep_their_changes( $description, $priority ) {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$edit = function ( $data ) {
			$data['post_content'] .= ' [edited]';
			return $data;
		};
		add_filter( 'wp_insert_attachment_data', $edit, $priority );

		$this->save_description( $attachment_id, $description );

		remove_filter( 'wp_insert_attachment_data', $edit, $priority );

		$this->assertSame( $description . ' [edited]', get_post_field( 'post_content', $attachment_id, 'raw' ) );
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

	/**
	 * An attachment saved while a Markdown post is being saved, from a
	 * `wp_insert_post_data` filter that runs before the plugin's: the
	 * description is stored as sent, and the post's code is escaped once.
	 * The nested save used to clear what the post's own save recorded, and
	 * the post's code came out as `&amp;lt;b&amp;gt;`.
	 */
	public function test_attachment_saved_during_a_markdown_save() {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$nested = function ( $data ) use ( $attachment_id ) {
			if ( 'publish' === $data['post_status'] && 'post' === $data['post_type'] ) {
				$this->save_description( $attachment_id, self::DESCRIPTION );
			}
			return $data;
		};
		add_filter( 'wp_insert_post_data', $nested, 5 );

		$post_id = $this->save_markdown_post( "```\n<b>x</b>\n```" );

		remove_filter( 'wp_insert_post_data', $nested, 5 );

		$this->assertSame( '<pre><code>&lt;b&gt;x&lt;/b&gt;</code></pre>', $this->get_raw_post( $post_id )->post_content );
		$this->assertSame( self::DESCRIPTION, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * A `content_save_pre` callback that runs before the plugin's step
	 * changes a fenced description once. The description is rebuilt from
	 * what that step received, which already holds the callback's output:
	 * only the callbacks after the step run again. A later callback also
	 * changes it once.
	 */
	public function test_content_save_pre_callbacks_run_once() {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$before = function ( $content ) {
			return $content . ' [before]';
		};
		$after  = function ( $content ) {
			return $content . ' [after]';
		};
		add_filter( 'content_save_pre', $before, 0 );
		add_filter( 'content_save_pre', $after, 20 );

		$this->save_description( $attachment_id, self::DESCRIPTION );

		remove_filter( 'content_save_pre', $before, 0 );
		remove_filter( 'content_save_pre', $after, 20 );

		$this->assertSame( self::DESCRIPTION . ' [before] [after]', get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * Descriptions with and without fenced text.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function descriptions() {
		return array(
			'plain'  => array( 'Just a photo.' ),
			'fenced' => array( self::DESCRIPTION ),
		);
	}

	/**
	 * A post saved and rejected while the attachment is saved: a
	 * `wp_insert_post_empty_content` filter saves it, after the
	 * attachment's `content_save_pre`, and rejects it after its own. Its
	 * entry is left above the attachment's, and the attachment used to take
	 * it: the other post's fenced text replaced the description.
	 *
	 * @dataProvider descriptions
	 *
	 * @param string $description Description sent.
	 */
	public function test_rejected_nested_save_leaves_the_description_alone( $description ) {
		$attachment_id = $this->attachment();
		$this->boot_media_modal_request( $attachment_id );

		$nested = function ( $maybe_empty, $postarr ) {
			if ( 'Rejected' === $postarr['post_title'] ) {
				return true;
			}
			if ( 'attachment' === $postarr['post_type'] ) {
				$this->assertSame( 0, wp_insert_post( wp_slash( self::rejected_post() ) ) );
			}
			return $maybe_empty;
		};
		add_filter( 'wp_insert_post_empty_content', $nested, 10, 2 );

		$this->save_description( $attachment_id, $description );

		remove_filter( 'wp_insert_post_empty_content', $nested, 10 );

		$this->assertSame( $description, get_post_field( 'post_content', $attachment_id, 'raw' ) );
	}

	/**
	 * The post a nested save tries to store and is refused.
	 *
	 * @return array
	 */
	private static function rejected_post() {
		return array(
			'post_title'   => 'Rejected',
			'post_type'    => 'post',
			'post_content' => "Other post\n\n```\n<b>secret</b>\n```",
		);
	}
}
