<?php
/**
 * Posts that are not edited as Markdown are stored exactly as WordPress
 * stores them.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Post_Meta;

/**
 * The save hooks may be loaded for a request that saves a post which is not
 * edited as Markdown: its type does not support Markdown, or its per-post
 * switch is off. `content_save_pre` cannot know that, so the plugin escapes
 * fenced code before KSES and has to give the content back afterwards.
 *
 * What it gives back must be what core alone would have stored. In
 * particular, text inside a fence must not come out of the save less
 * filtered than text outside of it: a user without `unfiltered_html` could
 * otherwise store markup KSES was meant to remove.
 *
 * The samples are harmless: `<marquee>` and `data-probe` only stand for
 * "something KSES removes".
 */
class Test_Security_Non_Markdown extends Githuber_Test_Case {

	/**
	 * Content with fences, written as a rich-editor post would hold it.
	 *
	 * @return array<string, string[]>
	 */
	public function data_content() {
		$samples = array(
			'tag in a backtick fence'      => "Intro\n\n```\n<marquee data-probe=\"1\">moving</marquee>\n```\n\nOutro",
			'tag in a tilde fence'         => "Intro\n\n~~~\n<marquee data-probe=\"1\">moving</marquee>\n~~~\n\nOutro",
			'tag in a fence with language' => "```html\n<marquee data-probe=\"1\">moving</marquee>\n```",
			'encoded tag in a fence'       => "```\n&lt;marquee data-probe=&quot;1&quot;&gt;moving&lt;/marquee&gt;\n```",
			'entities in a fence'          => "```\n&amp;lt; &copy; &#169; &#x60; a \\\\ b 'q' \"d\"\n```",
			'attribute in a fence'         => "<div>\n```\n<p data-probe=\"1\" class=\"keep\">text</p>\n```\n</div>",
			'tab indented fence'           => "\t```\n\t<marquee>moving</marquee>\n\t```",
			'no fence at all'              => '<p>Plain <marquee data-probe="1">text</marquee></p>',
		);

		$data = array();

		foreach ( array( 'author', 'contributor', 'administrator' ) as $role ) {
			foreach ( array( 'per-post switch off', 'unsupported post type' ) as $reason ) {
				foreach ( $samples as $name => $content ) {
					$data[ "{$role}, {$reason}: {$name}" ] = array( $role, $reason, $content );
				}
			}
		}

		return $data;
	}

	/**
	 * With the save hooks loaded, a non-Markdown post is stored as core
	 * stores it without the plugin.
	 *
	 * @dataProvider data_content
	 *
	 * @param string $role    User role.
	 * @param string $reason  Why the post is not Markdown.
	 * @param string $content Post content.
	 */
	public function test_stored_as_core_stores_it( $role, $reason, $content ) {
		register_post_type( 'githuber_note', array( 'public' => true ) );

		$profile         = Golden_File::profiles()['defaults'];
		$profile['role'] = $role;
		$this->apply_profile( $profile );

		$post_type = 'unsupported post type' === $reason ? 'githuber_note' : 'post';

		// What core stores on its own.
		$expected = $this->get_raw_post( $this->save_plain_post( $content, $post_type, false ) )->post_content;

		// The same save with the plugin's hooks loaded.
		$this->load_markdown_hooks();
		$actual = $this->get_raw_post( $this->save_plain_post( $content, $post_type, true ) );

		$this->assertSame( $expected, $actual->post_content );
		$this->assertSame( '', $actual->post_content_filtered );

		_unregister_post_type( 'githuber_note' );
	}

	/**
	 * Save a post that is not edited as Markdown.
	 *
	 * @param string $content   Content.
	 * @param string $post_type Post type.
	 * @param bool   $turn_off  Turn the per-post switch off (posts only).
	 * @return int Post ID.
	 */
	private function save_plain_post( $content, $post_type, $turn_off ) {
		$post_id = wp_insert_post(
			array(
				'post_title'  => 'Auto Draft',
				'post_status' => 'auto-draft',
				'post_type'   => $post_type,
			),
			true
		);
		$this->assertNotWPError( $post_id );

		if ( $turn_off && 'post' === $post_type ) {
			update_metadata( 'post', $post_id, Post_Meta::ENABLED, 'no' );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => 'Plain',
					'post_content' => $content,
					'post_status'  => 'draft',
					'post_type'    => $post_type,
				)
			),
			true
		);
		$this->assertNotWPError( $result );

		clean_post_cache( $result );

		return $result;
	}
}
