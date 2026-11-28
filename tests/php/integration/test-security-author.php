<?php
/**
 * The HTML of a Markdown post is filtered for its author.
 *
 * @package Githuber\Tests
 */

use Githuber\Post\Preview_Renderer;
use Githuber\Settings;

/**
 * When the author of a post does not have `unfiltered_html`, the HTML made
 * from its Markdown goes through KSES whoever saves or previews the post
 * (Save_Handler::author_needs_kses()). An iframe stands for markup only a
 * user with the capability may store.
 */
class Test_Security_Author extends Githuber_Test_Case {

	const MARKDOWN = "Text\n\n<iframe src=\"https://example.com/\"></iframe>";

	/**
	 * A post of each kind of author, saved by an administrator.
	 *
	 * @testWith ["contributor", false]
	 *           ["author", false]
	 *           ["editor", true]
	 *           ["administrator", true]
	 *
	 * @param string $author_role Role of the post's author.
	 * @param bool   $kept        Whether the iframe is stored.
	 */
	public function test_administrator_saves_a_post_of( $author_role, $kept ) {
		$post_id = $this->post_of( $author_role );

		$this->save_markdown_post( self::MARKDOWN, $post_id );

		$this->assertSame( $kept, $this->has_iframe( $this->get_raw_post( $post_id )->post_content ) );

		// The Markdown is what was written, either way.
		$this->assertStringContainsString( '<iframe', $this->get_raw_post( $post_id )->post_content_filtered );
	}

	/**
	 * The preview shows what the save would store.
	 *
	 * @testWith ["contributor", false]
	 *           ["administrator", true]
	 *
	 * @param string $author_role Role of the post's author.
	 * @param bool   $kept        Whether the iframe is shown.
	 */
	public function test_administrator_previews_a_post_of( $author_role, $kept ) {
		$post_id = $this->post_of( $author_role );
		$result  = ( new Preview_Renderer( new Settings() ) )->render( self::MARKDOWN, $post_id );

		$this->assertSame( $kept, $this->has_iframe( $result['stored'] ) );
		$this->assertSame( $kept, $this->has_iframe( $result['display'] ) );
	}

	/**
	 * Once the administrator is the author, the administrator's HTML stays.
	 */
	public function test_taking_over_authorship_lifts_the_filter() {
		$post_id = $this->post_of( 'author' );

		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_author' => get_current_user_id(),
			)
		);
		$this->simulate_new_request();
		$this->save_markdown_post( self::MARKDOWN, $post_id );

		$this->assertStringContainsString( '<iframe', $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * A post without an author, or whose author is gone, is not filtered:
	 * such a post does not come from a user without the capability.
	 *
	 * @testWith [0]
	 *           [987654]
	 *
	 * @param int $author_id Author ID that names no user.
	 */
	public function test_post_without_a_known_author_is_not_filtered( $author_id ) {
		global $wpdb;

		$post_id = $this->post_of( 'administrator' );

		$wpdb->update( $wpdb->posts, array( 'post_author' => $author_id ), array( 'ID' => $post_id ) );
		clean_post_cache( $post_id );

		$this->save_markdown_post( self::MARKDOWN, $post_id );

		$this->assertStringContainsString( '<iframe', $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * The filter githuber_md_filter_html_for_author turns the rule off, and
	 * gets the post and its author.
	 */
	public function test_filter_can_turn_the_rule_off() {
		$post_id = $this->post_of( 'author' );
		$seen    = array();

		add_filter(
			'githuber_md_filter_html_for_author',
			static function ( $filter, $id, $author_id ) use ( &$seen ) {
				$seen = array( $filter, $id, $author_id );
				return false;
			},
			10,
			3
		);

		$this->save_markdown_post( self::MARKDOWN, $post_id );

		$this->assertSame( array( true, $post_id, (int) get_post_field( 'post_author', $post_id ) ), $seen );
		$this->assertStringContainsString( '<iframe', $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * Whether HTML holds an iframe.
	 *
	 * @param string $html HTML.
	 * @return bool
	 */
	private function has_iframe( $html ) {
		return 1 === preg_match( '/<iframe\b/i', $html );
	}

	/**
	 * A draft written by a user of a role, with an administrator logged in
	 * and the save hooks loaded.
	 *
	 * @param string $author_role Role of the author.
	 * @return int Post ID.
	 */
	private function post_of( $author_role ) {
		$profile         = Golden_File::profiles()['defaults'];
		$profile['role'] = $author_role;
		$this->apply_profile( $profile );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( 'First draft.' );

		// The administrator opens the post in a new request.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->simulate_new_request();

		return $post_id;
	}
}
