<?php
/**
 * Deprecated global helpers of 1.x.
 *
 * @package Githuber\Tests
 */

/**
 * The four helpers kept as shims (decision round 18): each one still works
 * as in 1.x and emits a deprecation notice for 2.0.0.
 */
class Test_Deprecated extends Githuber_Test_Case {

	/**
	 * Reset the globals the helpers read.
	 */
	public function tear_down() {
		$GLOBALS['post']           = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['typenow']        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Every shim is defined by the plugin file and emits the notice with
	 * version 2.0.0.
	 *
	 * @return array
	 */
	public function data_shims() {
		return array(
			array( 'githuber_get_current_post_id', array() ),
			array( 'githuber_get_current_post_type', array() ),
			array( 'githuber_current_user_can', array( 'edit_posts' ) ),
			array( 'githuber_load_view', array( 'any' ) ),
		);
	}

	/**
	 * Each shim emits a deprecation notice naming 2.0.0.
	 *
	 * @dataProvider data_shims
	 *
	 * @param string $name Function.
	 * @param array  $args Arguments.
	 */
	public function test_shim_emits_the_notice( $name, $args ) {
		$this->setExpectedDeprecated( $name );

		$version = null;
		add_action(
			'deprecated_function_run',
			static function ( $function_name, $replacement, $v ) use ( $name, &$version ) {
				if ( $name === $function_name ) {
					$version = $v;
				}
			},
			10,
			3
		);

		$this->assertTrue( function_exists( $name ) );
		call_user_func_array( $name, $args );

		$this->assertSame( '2.0.0', $version );
	}

	/**
	 * The current post ID: the global post first, then the request.
	 */
	public function test_get_current_post_id_still_works() {
		$this->setExpectedDeprecated( 'githuber_get_current_post_id' );

		$this->assertSame( 0, githuber_get_current_post_id() );

		$this->set_request( array( 'post' => '12' ) );
		$this->assertSame( 12, githuber_get_current_post_id() );

		$this->set_request( array(), array( 'post_ID' => '34' ) );
		$this->assertSame( 34, githuber_get_current_post_id() );

		$post_id         = self::factory()->post->create();
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( $post_id, githuber_get_current_post_id() );
	}

	/**
	 * The current post type: post, $typenow, screen, then the request.
	 */
	public function test_get_current_post_type_still_works() {
		$this->setExpectedDeprecated( 'githuber_get_current_post_type' );

		$this->assertSame( '', githuber_get_current_post_type() );

		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->set_request( array( 'post' => (string) $page_id ) );
		$this->assertSame( 'page', githuber_get_current_post_type() );

		$this->set_request( array( 'post_type' => 'Book' ) );
		$this->assertSame( 'book', githuber_get_current_post_type() );

		set_current_screen( 'edit-page' );
		$this->assertSame( 'page', githuber_get_current_post_type() );

		$GLOBALS['typenow'] = 'movie'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( 'movie', githuber_get_current_post_type() );

		$GLOBALS['post'] = get_post( self::factory()->post->create() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( 'post', githuber_get_current_post_type() );
	}

	/**
	 * The capability check is against the current post.
	 */
	public function test_current_user_can_still_works() {
		$this->setExpectedDeprecated( 'githuber_current_user_can' );

		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$own    = self::factory()->post->create( array( 'post_author' => $author ) );
		$other  = self::factory()->post->create( array( 'post_author' => self::factory()->user->create( array( 'role' => 'author' ) ) ) );

		wp_set_current_user( $author );

		$GLOBALS['post'] = get_post( $own ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertTrue( githuber_current_user_can( 'edit_post' ) );

		$GLOBALS['post'] = get_post( $other ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertFalse( githuber_current_user_can( 'edit_post' ) );
		$this->assertTrue( githuber_current_user_can( 'edit_posts' ) );
		$this->assertFalse( githuber_current_user_can( 'manage_options' ) );
	}

	/**
	 * The 1.x templates are gone: like 1.x for a missing template, the view
	 * helper returns null and prints nothing.
	 */
	public function test_load_view_still_works() {
		$this->setExpectedDeprecated( 'githuber_load_view' );

		ob_start();
		$result = githuber_load_view( 'metabox/markdown-this-post', array( 'x' => 1 ) );
		$this->assertSame( '', ob_get_clean() );

		$this->assertNull( $result );
	}
}
