<?php
/**
 * Front-end and bootstrap hooks.
 *
 * @package Githuber\Tests
 */

/**
 * Pins hooks the golden suites do not reach: the TOC block only on single
 * posts, the WordPress emoji switch-off, and loading the translations on
 * init.
 */
class Test_Frontend_Wiring extends Githuber_Test_Case {

	/**
	 * The TOC container is put before the content of a single post, and only
	 * there: not on a page, not on an archive.
	 */
	public function test_toc_block_only_on_single_posts() {
		update_option(
			'githuber_modules',
			array(
				'support_toc'         => 'yes',
				'display_toc_in_post' => 'yes',
				'post_toc_float'      => 'default',
			)
		);

		$post_id = self::factory()->post->create();
		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		remove_all_filters( 'the_content' );
		$this->boot_plugin( false );

		$this->go_to( get_permalink( $post_id ) );
		$this->assertTrue( is_single() );
		$this->assertStringStartsWith( '<div class="post-toc-block float-default">', apply_filters( 'the_content', '<p>x</p>' ) );

		$this->go_to( get_permalink( $page_id ) );
		$this->assertFalse( is_single() );
		$this->assertSame( '<p>x</p>', apply_filters( 'the_content', '<p>x</p>' ) );

		$this->go_to( home_url( '/?post_type=post' ) );
		$this->assertFalse( is_single() );
		$this->assertSame( '<p>x</p>', apply_filters( 'the_content', '<p>x</p>' ) );
	}

	/**
	 * With support_emojify = yes, WordPress's own emoji script and styles are
	 * switched off on init; otherwise they stay.
	 *
	 * @testWith ["yes", false]
	 *           ["no", 7]
	 *           ["", 7]
	 *
	 * @param string   $support_emojify Option value, '' for not saved.
	 * @param int|bool $expected        Priority of print_emoji_detection_script on wp_head, or false.
	 */
	public function test_wordpress_emoji_switch_off( $support_emojify, $expected ) {
		update_option( 'githuber_modules', '' === $support_emojify ? array() : array( 'support_emojify' => $support_emojify ) );

		$this->assertSame( 7, has_action( 'wp_head', 'print_emoji_detection_script' ) );

		remove_all_actions( 'init' );
		$this->boot_plugin( false );
		do_action( 'init' );

		$this->assertSame( $expected, has_action( 'wp_head', 'print_emoji_detection_script' ) );
		$this->assertSame( false === $expected ? false : 10, has_action( 'wp_print_styles', 'print_emoji_styles' ) );
	}

	/**
	 * The plugin registers its languages folder with WordPress on init, so
	 * its translations load from there.
	 */
	public function test_translations_load_on_init() {
		$saved    = $GLOBALS['wp_textdomain_registry'];
		$registry = new WP_Textdomain_Registry();

		$GLOBALS['wp_textdomain_registry'] = $registry; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global, swapped for the test and restored.

		try {
			remove_all_actions( 'init' );
			$this->boot_plugin( false );

			$this->assertArrayNotHasKey( 'wp-githuber-md', $this->custom_paths( $registry ) );

			do_action( 'init' );

			$this->assertSame(
				WP_PLUGIN_DIR . '/' . dirname( plugin_basename( GITHUBER_PLUGIN_PATH ) ) . '/languages',
				$this->custom_paths( $registry )['wp-githuber-md']
			);
		} finally {
			$GLOBALS['wp_textdomain_registry'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global, swapped for the test and restored.
		}
	}

	/**
	 * The TOC widget form asks core's default text domain for "Title:", so
	 * localized sites keep core's translation, as in 1.x.
	 */
	public function test_toc_widget_form_uses_core_title_string() {
		$requested = array();

		add_filter(
			'gettext',
			static function ( $translation, $text, $domain ) use ( &$requested ) {
				$requested[] = array( $text, $domain );
				return $translation;
			},
			10,
			3
		);

		ob_start();
		( new Githuber\Frontend\Toc_Widget() )->form( array() );
		$html = ob_get_clean();

		$this->assertContains( array( 'Title:', 'default' ), $requested );
		$this->assertNotContains( array( 'Title:', 'wp-githuber-md' ), $requested );
		$this->assertStringContainsString( 'Title:', $html );
	}

	/**
	 * Folders registered with load_plugin_textdomain(), by text domain.
	 *
	 * @param WP_Textdomain_Registry $registry Registry.
	 * @return array
	 */
	private function custom_paths( WP_Textdomain_Registry $registry ) {
		$property = new ReflectionProperty( WP_Textdomain_Registry::class, 'custom_paths' );
		$property->setAccessible( true );

		return $property->getValue( $registry );
	}
}
