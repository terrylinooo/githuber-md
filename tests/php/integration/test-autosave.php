<?php
/**
 * What an autosave stores.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * Pins the two autosave paths of wp_autosave() (docs/architecture.md 5.4):
 * the autosave of a published post is a revision named
 * `<parent>-autosave-v1`, converted like a normal save; the autosave of a
 * draft by its author updates the post itself through edit_post().
 *
 * Both store Markdown in post_content_filtered and HTML in post_content,
 * exactly as a normal save of the same text does.
 */
class Test_Autosave extends Githuber_Test_Case {

	/**
	 * Markdown of the saved post.
	 *
	 * @var string
	 */
	const MARKDOWN = "# Title\n\nSome **bold** text.";

	/**
	 * Markdown sent by the autosave.
	 *
	 * @var string
	 */
	const AUTOSAVED_MARKDOWN = "# Autosaved\n\nSome *new* text.";

	/**
	 * HTML that AUTOSAVED_MARKDOWN converts to.
	 *
	 * @var string
	 */
	const AUTOSAVED_HTML = "<h1>Autosaved</h1>\n<p>Some <em>new</em> text.</p>";

	/**
	 * Load the admin functions autosave uses, log in and load the posting
	 * hooks with the default settings.
	 */
	public function set_up() {
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/post.php';

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$this->load_markdown_hooks();
	}

	/**
	 * The autosave of a published post is a converted revision; the post
	 * itself is untouched.
	 */
	public function test_published_post_autosave_revision_is_converted() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );
		$before  = $this->get_raw_post( $post_id );

		$autosave_id = wp_create_post_autosave( wp_slash( $this->autosave_data( $post_id, self::AUTOSAVED_MARKDOWN ) ) );

		$this->assertIsInt( $autosave_id );
		$this->assertSame( "{$post_id}-autosave-v1", get_post_field( 'post_name', $autosave_id ) );

		$raw = $this->get_raw_post( $autosave_id );
		$this->assertSame( self::AUTOSAVED_HTML, $raw->post_content );
		$this->assertSame( self::AUTOSAVED_MARKDOWN, $raw->post_content_filtered );
		$this->assertArrayHasKey( '_is_githuber_markdown', $this->get_plugin_meta( $autosave_id ) );

		$this->assertEquals( $before, $this->get_raw_post( $post_id ) );
	}

	/**
	 * A second autosave updates the same revision and converts again.
	 */
	public function test_second_autosave_updates_the_revision() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );

		$first_id  = wp_create_post_autosave( wp_slash( $this->autosave_data( $post_id, "# First\n\nText." ) ) );
		$second_id = wp_create_post_autosave( wp_slash( $this->autosave_data( $post_id, self::AUTOSAVED_MARKDOWN ) ) );

		$this->assertSame( $first_id, $second_id );

		$raw = $this->get_raw_post( $second_id );
		$this->assertSame( self::AUTOSAVED_HTML, $raw->post_content );
		$this->assertSame( self::AUTOSAVED_MARKDOWN, $raw->post_content_filtered );
	}

	/**
	 * The autosave revision matches what a normal save of the same text
	 * stores.
	 */
	public function test_autosave_revision_equals_normal_save() {
		$post_id     = $this->save_markdown_post( self::MARKDOWN );
		$autosave_id = wp_create_post_autosave( wp_slash( $this->autosave_data( $post_id, self::AUTOSAVED_MARKDOWN ) ) );

		$this->simulate_new_request();
		$saved_id = $this->save_markdown_post( self::AUTOSAVED_MARKDOWN );

		$this->assertEquals( $this->get_raw_post( $saved_id ), $this->get_raw_post( $autosave_id ) );
	}

	/**
	 * The autosave of a draft by its author updates the post as a normal
	 * save does.
	 */
	public function test_draft_autosave_by_author_updates_the_post() {
		$post_id = $this->save_markdown_post( self::MARKDOWN );
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
		$this->simulate_new_request();

		// wp_autosave() calls edit_post() for a draft by its author.
		edit_post( wp_slash( $this->autosave_data( $post_id, self::AUTOSAVED_MARKDOWN ) ) );
		clean_post_cache( $post_id );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( self::AUTOSAVED_HTML, $raw->post_content );
		$this->assertSame( self::AUTOSAVED_MARKDOWN, $raw->post_content_filtered );
		$this->assertTrue( Post_Meta::has_markdown( $post_id ) );
		$this->assertFalse( wp_get_post_autosave( $post_id ) );
	}

	/**
	 * Form fields of an autosave request, as wp_autosave() passes them on.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $markdown Markdown in the editor.
	 * @return array
	 */
	private function autosave_data( $post_id, $markdown ) {
		$post = get_post( $post_id );

		return array(
			'post_ID'      => $post_id,
			'ID'           => $post_id,
			'post_type'    => 'post',
			'post_title'   => $post->post_title,
			'post_content' => $markdown,
			'post_excerpt' => '',
			'post_status'  => $post->post_status,
			'post_author'  => $post->post_author,
		);
	}
}
