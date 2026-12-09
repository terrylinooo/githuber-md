<?php
/**
 * Content that is not converted keeps earlier filters' edits (issue #422).
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * With the save hooks loaded, a post that is not converted is stored as
 * core stores it: Save_Handler::filter_post_data() puts back what
 * `content_save_pre` received when the plugin's step escaped fenced code
 * in it. It used to do so for every such post, at priority 10 on
 * `wp_insert_post_data`, and a change another plugin made on that hook
 * before it was lost.
 */
class Test_Unconverted_Content extends Githuber_Test_Case {

	/**
	 * Log in and load the posting hooks with the default settings.
	 */
	public function set_up() {
		parent::set_up();

		$this->apply_profile( Golden_File::profiles()['defaults'] );
		$this->load_markdown_hooks();
		register_post_type( 'githuber_note' );
	}

	/**
	 * Posts that are not converted, and the priority of another plugin's
	 * `wp_insert_post_data` filter that runs before the plugin's.
	 *
	 * @return array<string, array{0: string, 1: string, 2: int}>
	 */
	public function unconverted_posts() {
		return array(
			'type not edited as Markdown, filter at 5' => array( 'githuber_note', '', 5 ),
			'type not edited as Markdown, filter at 0' => array( 'githuber_note', '', 0 ),
			'post switched to the rich editor'         => array( 'post', 'no', 5 ),
		);
	}

	/**
	 * Another plugin's edit to the content is kept.
	 *
	 * @dataProvider unconverted_posts
	 *
	 * @param string $post_type Post type.
	 * @param string $per_post  Per-post Markdown value, '' for none.
	 * @param int    $priority  Priority of the other plugin's filter.
	 */
	public function test_earlier_filter_keeps_its_edit( $post_type, $per_post, $priority ) {
		$post_id = self::factory()->post->create( array( 'post_type' => $post_type ) );
		if ( '' !== $per_post ) {
			update_post_meta( $post_id, Post_Meta::ENABLED, $per_post );
		}

		$edit = function ( $data ) {
			$data['post_content'] .= ' [edited]';
			return $data;
		};
		add_filter( 'wp_insert_post_data', $edit, $priority );

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => '<p>Rich *text*</p>',
				)
			)
		);

		remove_filter( 'wp_insert_post_data', $edit, $priority );

		$raw = $this->get_raw_post( $post_id );
		$this->assertSame( '<p>Rich *text*</p> [edited]', $raw->post_content );
		$this->assertSame( '', $raw->post_content_filtered );
	}

	/**
	 * Fenced content is still stored as sent, not escaped, and a filter
	 * after the plugin's keeps its edit.
	 */
	public function test_fenced_content_is_stored_as_sent() {
		$post_id = self::factory()->post->create( array( 'post_type' => 'githuber_note' ) );
		$content = "Intro\n\n```\n<b>x</b> & y\n```";

		$edit = function ( $data ) {
			$data['post_content'] .= ' [edited]';
			return $data;
		};
		add_filter( 'wp_insert_post_data', $edit, 11 );

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $content,
				)
			)
		);

		remove_filter( 'wp_insert_post_data', $edit, 11 );

		$this->assertSame( $content . ' [edited]', $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * A post that is not converted, saved while a Markdown post is being
	 * saved, from a `wp_insert_post_data` filter that runs before the
	 * plugin's. Each save restores or converts its own content: the note is
	 * stored as sent, and the Markdown post's code is escaped once.
	 */
	public function test_post_saved_during_a_markdown_save() {
		$note_id = self::factory()->post->create( array( 'post_type' => 'githuber_note' ) );
		$content = "Intro\n\n```\n<i>y</i>\n```";

		$nested = function ( $data ) use ( $note_id, $content ) {
			if ( 'publish' === $data['post_status'] && 'post' === $data['post_type'] ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $note_id,
							'post_content' => $content,
						)
					)
				);
			}
			return $data;
		};
		add_filter( 'wp_insert_post_data', $nested, 5 );

		$post_id = $this->save_markdown_post( "```\n<b>x</b>\n```" );

		remove_filter( 'wp_insert_post_data', $nested, 5 );

		$this->assertSame( '<pre><code>&lt;b&gt;x&lt;/b&gt;</code></pre>', $this->get_raw_post( $post_id )->post_content );
		$this->assertSame( $content, $this->get_raw_post( $note_id )->post_content );
	}

	/**
	 * Fenced content that is not converted is rebuilt from what the plugin's
	 * `content_save_pre` step received. A callback that ran before the step
	 * is not run a second time.
	 */
	public function test_earlier_content_save_pre_callback_runs_once() {
		$post_id = self::factory()->post->create( array( 'post_type' => 'githuber_note' ) );
		$content = "Intro\n\n```\n<b>x</b>\n```";

		$before = function ( $text ) {
			return $text . ' [before]';
		};
		add_filter( 'content_save_pre', $before, 0 );

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $content,
				)
			)
		);

		remove_filter( 'content_save_pre', $before, 0 );

		$this->assertSame( $content . ' [before]', $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * A post saved and rejected while a post that is not converted is
	 * saved, from a `wp_insert_post_empty_content` filter: its entry is
	 * left above the outer save's and is not taken for it. The outer post
	 * stores its own content, not the rejected one's.
	 */
	public function test_rejected_nested_save_leaves_the_content_alone() {
		$post_id = self::factory()->post->create( array( 'post_type' => 'githuber_note' ) );
		$content = "Intro\n\n```\n<i>y</i>\n```";

		$nested = function ( $maybe_empty, $postarr ) {
			if ( 'Rejected' === $postarr['post_title'] ) {
				return true;
			}
			if ( 'githuber_note' === $postarr['post_type'] ) {
				$rejected = array(
					'post_title'   => 'Rejected',
					'post_type'    => 'githuber_note',
					'post_content' => "Other post\n\n```\n<b>secret</b>\n```",
				);
				$this->assertSame( 0, wp_insert_post( wp_slash( $rejected ) ) );
			}
			return $maybe_empty;
		};
		add_filter( 'wp_insert_post_empty_content', $nested, 10, 2 );

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $content,
				)
			)
		);

		remove_filter( 'wp_insert_post_empty_content', $nested, 10 );

		$this->assertSame( $content, $this->get_raw_post( $post_id )->post_content );
	}
}
