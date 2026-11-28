<?php
/**
 * Who gets the meta boxes.
 *
 * @package Githuber\Tests
 */

/**
 * Every box ("Enable Markdown", "HTML to Markdown", "Fetch Remote Image")
 * needs the `edit_posts` capability, checked on add_meta_boxes. The HTML to
 * Markdown and remote image boxes are also behind the role gate (editor,
 * administrator, author); the switch is not, so contributors get it, as in
 * 1.x (pinned by test-admin-wiring.php).
 *
 * In 1.x the capability check of the HTML to Markdown box could not fail,
 * because every role that passed the gate had the capability. Here a user
 * with the author role loses `edit_posts` through a user_has_cap filter.
 */
class Test_Meta_Boxes extends Githuber_Test_Case {

	/**
	 * The three boxes, in the order they are added.
	 *
	 * @var string[]
	 */
	const ALL = array( 'markdown_this_post_meta_box', 'html2markdown_meta_box', 'remote_image_meta_box' );

	/**
	 * Reset the meta box registry.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Reset the meta box registry.
	 */
	public function tear_down() {
		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Cases: user, and the boxes the user gets with every option on.
	 *
	 * @return array
	 */
	public function data_users() {
		return array(
			'author on their own post'      => array( 'author', false, self::ALL ),
			'author without edit_posts'     => array( 'author', true, array() ),
			'contributor (role gate)'       => array( 'contributor', false, array( 'markdown_this_post_meta_box' ) ),
			'contributor without edit_post' => array( 'contributor', true, array() ),
		);
	}

	/**
	 * The boxes match the table.
	 *
	 * @dataProvider data_users
	 *
	 * @param string   $role            Role of the user editing their own post.
	 * @param bool     $deny_edit_posts Whether a user_has_cap filter removes edit_posts.
	 * @param string[] $expected        Meta box ids.
	 */
	public function test_meta_boxes_by_user( $role, $deny_edit_posts, array $expected ) {
		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		$post_id = self::factory()->post->create(
			array(
				'post_author' => $user_id,
			)
		);

		if ( $deny_edit_posts ) {
			add_filter(
				'user_has_cap',
				static function ( $allcaps ) {
					$allcaps['edit_posts'] = false;
					return $allcaps;
				}
			);
		}

		$this->assertSame( $expected, $this->boxes_for( $user_id, $post_id ) );
	}

	/**
	 * A super admin without a tool role passes the tool gate. On a single
	 * site WordPress counts a user who can delete users as super admin.
	 */
	public function test_super_admin_without_tool_role_gets_the_tool_boxes() {
		add_role(
			'githuber_site_owner',
			'Site owner',
			array(
				'read'         => true,
				'edit_posts'   => true,
				'delete_users' => true,
			)
		);

		try {
			$user_id = self::factory()->user->create( array( 'role' => 'githuber_site_owner' ) );
			$this->assertTrue( is_super_admin( $user_id ) );

			$this->assertSame( self::ALL, $this->boxes_for( $user_id ) );
		} finally {
			remove_role( 'githuber_site_owner' );
		}
	}

	/**
	 * Boxes a user gets on the edit screen of their own post, with every
	 * option on.
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Post ID, 0 to create one by the user.
	 * @return string[] Meta box ids.
	 */
	private function boxes_for( $user_id, $post_id = 0 ) {
		if ( ! $post_id ) {
			$post_id = self::factory()->post->create( array( 'post_author' => $user_id ) );
		}

		update_option(
			'githuber_markdown',
			array(
				'markdown_editor_switcher' => 'yes',
				'html_to_markdown'         => 'yes',
				'fetch_remote_image'       => 'yes',
			)
		);

		wp_set_current_user( $user_id );
		$this->set_request(
			array(
				'post'   => $post_id,
				'action' => 'edit',
			)
		);
		$this->boot_plugin( true );

		// post.php sets the screen and the global post, then asks for boxes.
		$post = get_post( $post_id );
		set_current_screen( 'post' );
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'add_meta_boxes', 'post', $post );

		return $this->meta_box_ids( 'post' );
	}

	/**
	 * Ids of the meta boxes registered for a screen, in registration order.
	 *
	 * @param string $screen Screen id.
	 * @return string[]
	 */
	private function meta_box_ids( $screen ) {
		global $wp_meta_boxes;

		$ids = array();

		foreach ( isset( $wp_meta_boxes[ $screen ] ) ? $wp_meta_boxes[ $screen ] : array() as $priorities ) {
			foreach ( $priorities as $boxes ) {
				foreach ( $boxes as $id => $box ) {
					if ( $box ) {
						$ids[] = $id;
					}
				}
			}
		}

		return $ids;
	}
}
