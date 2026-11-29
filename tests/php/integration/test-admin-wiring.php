<?php
/**
 * What the plugin registers with WordPress, by option.
 *
 * @package Githuber\Tests
 */

use Githuber\Frontend\Toc_Widget;

/**
 * Pins the wiring that P1b moves into Admin, Meta_Boxes, Media_Insert_Field,
 * Toc_Widget and Frontend: revisions switch, TOC widget, the rich_editing
 * user option, the supported post types filter, the Jetpack and Yoast
 * filters, the meta boxes and their option gates, the media insert field and
 * the ampersand filter.
 *
 * Everything is read from core registries and filters after booting the
 * plugin as a request would, never from plugin class names.
 */
class Test_Admin_Wiring extends Githuber_Test_Case {

	/**
	 * A public post type without Markdown support by default.
	 *
	 * @var string
	 */
	const CUSTOM_TYPE = 'githuber_book';

	/**
	 * Post types that support revisions before the test.
	 *
	 * @var string[]
	 */
	private $revision_types = array();

	/**
	 * Register the custom type, remember revision support, reset registries.
	 */
	public function set_up() {
		parent::set_up();

		register_post_type(
			self::CUSTOM_TYPE,
			array(
				'public'   => true,
				'supports' => array( 'title', 'editor', 'revisions' ),
			)
		);

		$this->revision_types = get_post_types_by_support( 'revisions' );

		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		unregister_widget( Toc_Widget::class );
	}

	/**
	 * Undo what the plugin changed in global registries.
	 */
	public function tear_down() {
		foreach ( $this->revision_types as $post_type ) {
			add_post_type_support( $post_type, 'revisions' );
		}

		unregister_post_type( self::CUSTOM_TYPE );
		unregister_widget( Toc_Widget::class );
		$GLOBALS['wp_meta_boxes'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_rich_edit']  = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['is_chrome']     = false; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * With disable_revision = yes, the plugin removes revision support from every post type
	 * in admin requests (admin_init, priority 999); otherwise nothing changes.
	 */
	public function test_disable_revision_removes_revision_support() {
		$this->boot_admin( array( 'githuber_markdown' => array( 'disable_revision' => 'yes' ) ) );

		$this->assertFalse( post_type_supports( 'post', 'revisions' ) );
		$this->assertFalse( post_type_supports( 'page', 'revisions' ) );
		$this->assertFalse( post_type_supports( self::CUSTOM_TYPE, 'revisions' ) );
	}

	/**
	 * Without disable_revision = yes revisions stay.
	 *
	 * @testWith ["no"]
	 *           [""]
	 *
	 * @param string $value Option value, '' for not saved.
	 */
	public function test_revisions_stay_without_disable_revision( $value ) {
		$this->boot_admin( array( 'githuber_markdown' => '' === $value ? array() : array( 'disable_revision' => $value ) ) );

		$this->assertTrue( post_type_supports( 'post', 'revisions' ) );
		$this->assertTrue( post_type_supports( self::CUSTOM_TYPE, 'revisions' ) );
	}

	/**
	 * The TOC widget (id_base githuber-toc) is registered on widgets_init,
	 * on every request, only when support_toc and is_toc_widget are yes.
	 *
	 * @testWith ["yes", "yes", true]
	 *           ["yes", "no", false]
	 *           ["no", "yes", false]
	 *
	 * @param string $support_toc   Option value.
	 * @param string $is_toc_widget Option value.
	 * @param bool   $registered    Expected.
	 */
	public function test_toc_widget_registration( $support_toc, $is_toc_widget, $registered ) {
		$this->store_options(
			array(
				'githuber_modules' => array(
					'support_toc'   => $support_toc,
					'is_toc_widget' => $is_toc_widget,
				),
			)
		);

		remove_all_actions( 'widgets_init' );
		$this->boot_plugin( false );
		do_action( 'widgets_init' );

		$id_bases = wp_list_pluck( $GLOBALS['wp_widget_factory']->widgets, 'id_base' );

		$this->assertSame( $registered, in_array( 'githuber-toc', $id_bases, true ) );
	}

	/**
	 * Every admin request on a Markdown post writes rich_editing = false to
	 * the user's options (F15); a request for a rich-editor post writes it
	 * back to true.
	 *
	 * @testWith ["", "false"]
	 *           ["no", "true"]
	 *
	 * @param string $per_post Per-post value of the requested post.
	 * @param string $expected rich_editing user option after the request.
	 */
	public function test_admin_request_writes_rich_editing_user_option( $per_post, $expected ) {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		update_user_option( $user_id, 'rich_editing', 'true', true );

		// user_can_richedit() is true only for a known browser.
		$GLOBALS['is_chrome']    = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_rich_edit'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$post_id = $this->create_post( 'post', $per_post );

		$this->set_request( array( 'post' => $post_id ) );
		$this->boot_plugin( true );

		$this->assertSame( $expected, get_user_meta( $user_id, 'rich_editing', true ) );
	}

	/**
	 * Markdown support goes to the enabled post types, as changed by the
	 * githuber_md_suppot_post_types (sic) filter, plus revisions.
	 */
	public function test_supported_post_types_filter() {
		$received = null;

		add_filter(
			'githuber_md_suppot_post_types',
			static function ( $post_types ) use ( &$received ) {
				$received = $post_types;
				return array_merge( $post_types, array( self::CUSTOM_TYPE ) );
			}
		);

		$this->assertFalse( post_type_supports( self::CUSTOM_TYPE, 'githuber_markdown' ) );

		$this->boot_admin( array( 'githuber_markdown' => array( 'enable_markdown_for_post_types' => array( 'post' ) ) ) );

		$this->assertSame( array( 'post' ), $received );
		$this->assertTrue( post_type_supports( self::CUSTOM_TYPE, 'githuber_markdown' ) );
		$this->assertTrue( post_type_supports( 'revision', 'githuber_markdown' ) );
	}

	/**
	 * The filter githuber_md_supported_post_types (added in 2.0) runs first; the old
	 * misspelt filter receives its result.
	 */
	public function test_supported_post_types_filter_runs_before_the_old_one() {
		$received = null;

		add_filter(
			'githuber_md_supported_post_types',
			static function ( $post_types ) {
				return array_merge( $post_types, array( self::CUSTOM_TYPE ) );
			}
		);
		add_filter(
			'githuber_md_suppot_post_types',
			static function ( $post_types ) use ( &$received ) {
				$received = $post_types;
				return $post_types;
			}
		);

		$this->boot_admin( array( 'githuber_markdown' => array( 'enable_markdown_for_post_types' => array( 'post' ) ) ) );

		$this->assertSame( array( 'post', self::CUSTOM_TYPE ), $received );
		$this->assertTrue( post_type_supports( self::CUSTOM_TYPE, 'githuber_markdown' ) );
	}

	/**
	 * Without the filter, the enabled list decides (empty means post, page).
	 */
	public function test_supported_post_types_without_filter() {
		$this->boot_admin( array() );

		$this->assertFalse( post_type_supports( self::CUSTOM_TYPE, 'githuber_markdown' ) );
		$this->assertTrue( post_type_supports( 'page', 'githuber_markdown' ) );
	}

	/**
	 * Jetpack's Markdown module is switched off in admin requests; the other
	 * modules stay.
	 */
	public function test_jetpack_markdown_module_is_switched_off() {
		$modules = array( 'stats', 'markdown', 'sharedaddy' );

		$this->assertSame( $modules, apply_filters( 'option_jetpack_active_modules', $modules ) );

		$this->boot_admin( array() );

		$this->assertSame(
			array( 'stats', 'sharedaddy' ),
			array_values( apply_filters( 'option_jetpack_active_modules', $modules ) )
		);
	}

	/**
	 * Yoast SEO is told the content is Markdown when support_wpseo_analysis
	 * is yes and the request is for a Markdown post.
	 *
	 * @testWith ["yes", "", true]
	 *           ["yes", "no", false]
	 *           ["no", "", false]
	 *
	 * @param string $wpseo    Option value.
	 * @param string $per_post Per-post value of the requested post.
	 * @param bool   $expected Filter result.
	 */
	public function test_yoast_markdown_flag( $wpseo, $per_post, $expected ) {
		$post_id = $this->create_post( 'post', $per_post );

		$this->set_request( array( 'post' => $post_id ) );
		$this->boot_admin( array( 'githuber_preferences' => array( 'support_wpseo_analysis' => $wpseo ) ) );

		$this->assertSame( $expected, apply_filters( 'wpseo_is_markdown_enabled', false ) );
	}

	/**
	 * Meta boxes on the edit screen, by option, role and post.
	 *
	 * Columns: markdown_editor_switcher, html_to_markdown, fetch_remote_image
	 * ('' for not saved), role, requested post; expected meta box ids.
	 *
	 * @return array
	 */
	public function data_meta_boxes() {
		$all = array( 'markdown_this_post_meta_box', 'html2markdown_meta_box', 'remote_image_meta_box' );

		return array(
			'all on, administrator'                => array( 'yes', 'yes', 'yes', 'administrator', 'markdown', $all ),
			'all on, author'                       => array( 'yes', 'yes', 'yes', 'author', 'markdown', $all ),
			'all on, contributor'                  => array( 'yes', 'yes', 'yes', 'contributor', 'markdown', array( 'markdown_this_post_meta_box' ) ),
			'switcher not saved'                   => array( '', 'no', 'no', 'administrator', 'markdown', array( 'markdown_this_post_meta_box' ) ),
			'switcher no'                          => array( 'no', 'yes', 'yes', 'administrator', 'markdown', array( 'html2markdown_meta_box', 'remote_image_meta_box' ) ),
			'html to markdown only'                => array( 'no', 'yes', 'no', 'administrator', 'markdown', array( 'html2markdown_meta_box' ) ),
			'remote image only'                    => array( 'no', 'no', 'yes', 'administrator', 'markdown', array( 'remote_image_meta_box' ) ),
			'all on, post switched to rich editor' => array( 'yes', 'yes', 'yes', 'administrator', 'rich', array( 'markdown_this_post_meta_box' ) ),
			'all on, post type without Markdown'   => array( 'yes', 'yes', 'yes', 'administrator', 'unsupported', array() ),
		);
	}

	/**
	 * The meta boxes registered for the edit screen match the table.
	 *
	 * @dataProvider data_meta_boxes
	 *
	 * @param string   $switcher           markdown_editor_switcher.
	 * @param string   $html_to_markdown   html_to_markdown.
	 * @param string   $fetch_remote_image fetch_remote_image.
	 * @param string   $role               Role of the current user.
	 * @param string   $post_kind          markdown, rich or unsupported.
	 * @param string[] $expected           Meta box ids.
	 */
	public function test_meta_boxes( $switcher, $html_to_markdown, $fetch_remote_image, $role, $post_kind, array $expected ) {
		$markdown = array();

		foreach ( compact( 'html_to_markdown', 'fetch_remote_image' ) + array( 'markdown_editor_switcher' => $switcher ) as $key => $value ) {
			if ( '' !== $value ) {
				$markdown[ $key ] = $value;
			}
		}

		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		$post_id = $this->create_post(
			'unsupported' === $post_kind ? self::CUSTOM_TYPE : 'post',
			'rich' === $post_kind ? 'no' : '',
			$user_id
		);

		wp_set_current_user( $user_id );
		$this->set_request(
			array(
				'post'   => $post_id,
				'action' => 'edit',
			)
		);
		$this->boot_admin( array( 'githuber_markdown' => $markdown ), false );

		// post.php sets the screen and the global post, then asks for boxes.
		$post = get_post( $post_id );
		set_current_screen( $post->post_type );
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'add_meta_boxes', $post->post_type, $post );

		$this->assertSame( $expected, $this->meta_box_ids( $post->post_type ) );
	}

	/**
	 * The media modal always gets the "Code type" field; editor_html_decode
	 * no longer decides (P4b item 1).
	 *
	 * @testWith ["yes", true]
	 *           ["no", true]
	 *           ["", true]
	 *
	 * @param string $html_decode Option value.
	 * @param bool   $expected    Whether the field is added.
	 */
	public function test_media_insert_field( $html_decode, $expected ) {
		$attachment_id = self::factory()->attachment->create();

		$this->boot_admin( array( 'githuber_markdown' => array( 'editor_html_decode' => $html_decode ) ) );

		$fields = apply_filters( 'attachment_fields_to_edit', array(), get_post( $attachment_id ) );

		$this->assertSame( $expected, isset( $fields['githuber_image_insert'] ) );

		if ( $expected ) {
			$this->assertSame( 'markdown', $fields['githuber_image_insert']['value'] );
			$this->assertSame( 'html', $fields['githuber_image_insert']['input'] );
			$this->assertStringContainsString( 'githuber_image_insert', $fields['githuber_image_insert']['html'] );
		}
	}

	/**
	 * With restore_ampersands = yes the plugin turns `&amp;` back into `&` inside link
	 * attributes in the_content, on the front end; the link text is kept.
	 *
	 * @testWith ["yes", "<a href=\"https://example.com/?a=1&b=2\">x &amp; y</a>"]
	 *           ["no", "<a href=\"https://example.com/?a=1&amp;b=2\">x &amp; y</a>"]
	 *
	 * @param string $value    Option value.
	 * @param string $expected Filtered link.
	 */
	public function test_restore_ampersands( $value, $expected ) {
		$this->store_options( array( 'githuber_preferences' => array( 'restore_ampersands' => $value ) ) );

		remove_all_filters( 'the_content' );
		$this->boot_plugin( false );

		$this->assertSame( $expected, apply_filters( 'the_content', '<a href="https://example.com/?a=1&amp;b=2">x &amp; y</a>' ) );
	}

	/**
	 * The restore_ampersands filter never changes the URL the browser sees: an `&amp;`
	 * followed by what would then read as a character reference (`#58;`,
	 * `colon;`, `Tab;`) stays encoded. Otherwise display could turn a
	 * relative URL into one with a scheme that nothing checked.
	 *
	 * KSES already refuses these values for users without unfiltered_html,
	 * so this is a second line of defence. The scheme `probe:` stands for
	 * any scheme a link should not have.
	 *
	 * @testWith ["&amp;#112;robe&amp;#58;value"]
	 *           ["&amp;#x70;robe&amp;#x3a;value"]
	 *           ["probe&amp;colon;value"]
	 *           ["pro&amp;Tab;be&amp;#58;value"]
	 *
	 * @param string $href The href as stored.
	 */
	public function test_restore_ampersands_keeps_the_url( $href ) {
		$this->store_options( array( 'githuber_preferences' => array( 'restore_ampersands' => 'yes' ) ) );

		remove_all_filters( 'the_content' );
		$this->boot_plugin( false );

		$stored = '<a href="' . $href . '">x</a>';

		$this->assertSame( $this->href_of( $stored ), $this->href_of( apply_filters( 'the_content', $stored ) ) );
	}

	/**
	 * The decoded href of the first link, as a browser reads it.
	 *
	 * @param string $html HTML.
	 * @return string|null
	 */
	private function href_of( $html ) {
		$tags = new WP_HTML_Tag_Processor( $html );

		return $tags->next_tag( 'A' ) ? $tags->get_attribute( 'href' ) : null;
	}

	/**
	 * Store option groups.
	 *
	 * @param array $options Option groups.
	 */
	private function store_options( array $options ) {
		foreach ( $options as $group => $values ) {
			update_option( $group, $values );
		}
	}

	/**
	 * Store options, log in as an administrator unless told not to, and boot
	 * the plugin for an admin request.
	 *
	 * @param array $options Option groups.
	 * @param bool  $log_in  Whether to log in a new administrator.
	 */
	private function boot_admin( array $options, $log_in = true ) {
		$this->store_options( $options );

		if ( $log_in ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		}

		$this->boot_plugin( true );
	}

	/**
	 * Create a post with a per-post Markdown value.
	 *
	 * @param string $post_type Post type.
	 * @param string $per_post  Value of _is_githuber_markdown_enabled, '' for none.
	 * @param int    $author    Post author.
	 * @return int Post ID.
	 */
	private function create_post( $post_type, $per_post, $author = 0 ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'   => $post_type,
				'post_author' => $author,
			)
		);

		if ( '' !== $per_post ) {
			update_post_meta( $post_id, '_is_githuber_markdown_enabled', $per_post );
		}

		return $post_id;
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

		if ( empty( $wp_meta_boxes[ $screen ] ) ) {
			return $ids;
		}

		foreach ( $wp_meta_boxes[ $screen ] as $priorities ) {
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
