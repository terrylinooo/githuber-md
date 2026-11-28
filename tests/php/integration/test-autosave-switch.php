<?php
/**
 * When the plugin switches core's autosave off.
 *
 * @package Githuber\Tests
 */

/**
 * Pins the two rules that turn the `autosave` script off in wp-admin
 * (docs/architecture.md 5.4, decision C6: unchanged in every phase).
 *
 * Rule 1, disable_autosave: `disable_autosave = yes` deregisters the script
 * on wp_print_scripts in every admin request.
 *
 * Rule 2, html_to_markdown: `html_to_markdown = yes` dequeues the script on
 * admin_enqueue_scripts (priority 100) when the request's post type is empty
 * or supports Markdown, the per-post value of the post named by `post` or
 * `post_ID` is not `no`, and the user is an editor, administrator or author.
 * There is no screen test, and richeditor_by_default plays no part.
 *
 * Each case boots the plugin as admin.php does, enqueues `autosave` as the
 * edit screen does, fires admin_enqueue_scripts and wp_print_scripts, then
 * reads whether the script is still registered and still enqueued.
 */
class Test_Autosave_Switch extends Githuber_Test_Case {

	/**
	 * A public post type without Markdown support.
	 *
	 * @var string
	 */
	const UNSUPPORTED_TYPE = 'githuber_plain';

	/**
	 * Request shapes: the screen admin.php would set and the hook suffix it
	 * passes to admin_enqueue_scripts. The request fields are built per case.
	 *
	 * @var array
	 */
	const SHAPES = array(
		// post.php?post=<Markdown post>&action=edit.
		'post'                => array( 'post', 'post.php' ),
		// post.php?post=<post with per-post switch "no">&action=edit.
		'post-switched-no'    => array( 'post', 'post.php' ),
		// post.php?post=<post with per-post switch "yes">&action=edit.
		'post-switched-yes'   => array( 'post', 'post.php' ),
		// post-new.php?post_type=<type without Markdown support>.
		'unsupported-type'    => array( self::UNSUPPORTED_TYPE, 'post-new.php' ),
		// post-new.php without post_type; admin-ajax.php has the same shape.
		'no-post'             => array( 'post', 'post-new.php' ),
		// A screen that is not an edit screen.
		'dashboard'           => array( 'dashboard', 'index.php' ),
		// A form that names the post only by post_ID (condition 3 reads it,
		// the post type lookup does not).
		'post-id-switched-no' => array( 'post', 'post.php' ),
		// post_ID of a post whose type has no Markdown support: the post type
		// is not looked up from post_ID, so it counts as empty.
		'post-id-unsupported' => array( self::UNSUPPORTED_TYPE, 'post.php' ),
	);

	/**
	 * Register the unsupported post type.
	 */
	public function set_up() {
		parent::set_up();

		register_post_type( self::UNSUPPORTED_TYPE, array( 'public' => true ) );
		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Remove what the test registered.
	 */
	public function tear_down() {
		unregister_post_type( self::UNSUPPORTED_TYPE );
		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Every combination of the inputs named in the P1 acceptance criteria.
	 *
	 * @return array
	 */
	public function data_matrix() {
		$cases = array();

		foreach ( array( 'yes', 'no' ) as $disable_autosave ) {
			foreach ( array( 'yes', 'no' ) as $html_to_markdown ) {
				foreach ( array( 'administrator', 'editor', 'author', 'contributor' ) as $role ) {
					foreach ( array( 'yes', 'no' ) as $richeditor_by_default ) {
						foreach ( array_keys( self::SHAPES ) as $shape ) {
							$name = "disable_autosave={$disable_autosave} html_to_markdown={$html_to_markdown} {$role} richeditor_by_default={$richeditor_by_default} {$shape}";

							$cases[ $name ] = array( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default, $shape );
						}
					}
				}
			}
		}

		return $cases;
	}

	/**
	 * The script is on or off exactly as 5.4 describes.
	 *
	 * @dataProvider data_matrix
	 *
	 * @param string $disable_autosave      Option value.
	 * @param string $html_to_markdown      Option value.
	 * @param string $role                  Role of the current user.
	 * @param string $richeditor_by_default Option value.
	 * @param string $shape                 Request shape, a key of SHAPES.
	 */
	public function test_autosave_rules( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default, $shape ) {
		$state = $this->run_request( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default, $shape );

		// Rule 1 removes the registration; the handle stays in the queue.
		$rule_1 = 'yes' === $disable_autosave;

		// Rule 2: the shapes that fail condition 2 or 3, and the role gate.
		$rule_2 = 'yes' === $html_to_markdown
			&& ! in_array( $shape, array( 'post-switched-no', 'unsupported-type', 'post-id-switched-no' ), true )
			&& 'contributor' !== $role;

		$this->assertSame(
			array(
				'registered' => ! $rule_1,
				'enqueued'   => ! $rule_2,
			),
			$state
		);
	}

	/**
	 * The examples of the table in 5.4, spelled out.
	 */
	public function test_examples_from_the_architecture_table() {
		$dequeued = array(
			'registered' => true,
			'enqueued'   => false,
		);
		$stays    = array(
			'registered' => true,
			'enqueued'   => true,
		);

		$this->assertSame( $dequeued, $this->run_request( 'no', 'yes', 'author', 'no', 'post' ), 'Markdown post, author.' );
		$this->assertSame( $stays, $this->run_request( 'no', 'yes', 'contributor', 'no', 'post' ), 'Markdown post, contributor.' );
		$this->assertSame( $stays, $this->run_request( 'no', 'yes', 'author', 'no', 'post-switched-no' ), 'Per-post switch no.' );
		$this->assertSame( $dequeued, $this->run_request( 'no', 'yes', 'author', 'yes', 'post' ), 'Rich editor by default, per-post value empty.' );
		$this->assertSame( $dequeued, $this->run_request( 'no', 'yes', 'author', 'no', 'no-post' ), 'post-new.php without post_type.' );
		$this->assertSame( $stays, $this->run_request( 'no', 'yes', 'author', 'no', 'unsupported-type' ), 'Unsupported post type.' );
		$this->assertSame( $dequeued, $this->run_request( 'no', 'yes', 'author', 'no', 'dashboard' ), 'Dashboard.' );
		$this->assertSame( $stays, $this->run_request( 'no', 'no', 'administrator', 'no', 'post' ), 'Both options off.' );
	}

	/**
	 * Neither rule acts outside wp-admin, even with both options on.
	 */
	public function test_front_end_requests_keep_autosave() {
		$this->apply_profile( $this->profile( 'yes', 'yes', 'administrator', 'no' ) );
		$this->boot_plugin( false );

		wp_enqueue_script( 'autosave' );
		do_action( 'wp_enqueue_scripts' );
		do_action( 'wp_print_scripts' );

		$this->assertTrue( wp_script_is( 'autosave', 'registered' ) );
		$this->assertTrue( wp_script_is( 'autosave', 'enqueued' ) );
	}

	/**
	 * Settings profile for a case: the settings page defaults plus the three
	 * options under test.
	 *
	 * @param string $disable_autosave      Option value.
	 * @param string $html_to_markdown      Option value.
	 * @param string $role                  Role of the current user.
	 * @param string $richeditor_by_default Option value.
	 * @return array
	 */
	private function profile( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default ) {
		$profile = Golden_File::profiles()['defaults'];

		$profile['options']['githuber_markdown']['disable_autosave']         = $disable_autosave;
		$profile['options']['githuber_markdown']['html_to_markdown']         = $html_to_markdown;
		$profile['options']['githuber_preferences']['richeditor_by_default'] = $richeditor_by_default;
		$profile['role'] = $role;

		return $profile;
	}

	/**
	 * Run one admin request and report the state of the autosave script.
	 *
	 * @param string $disable_autosave      Option value.
	 * @param string $html_to_markdown      Option value.
	 * @param string $role                  Role of the current user.
	 * @param string $richeditor_by_default Option value.
	 * @param string $shape                 Request shape, a key of SHAPES.
	 * @return array{registered: bool, enqueued: bool}
	 */
	private function run_request( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default, $shape ) {
		$this->apply_profile( $this->profile( $disable_autosave, $html_to_markdown, $role, $richeditor_by_default ) );
		$this->set_request( $this->request_fields( $shape ) );

		$this->boot_plugin( true );

		// admin.php sets the screen after admin_init; the edit form enqueues
		// autosave before admin-header.php fires admin_enqueue_scripts.
		list( $screen, $hook_suffix ) = self::SHAPES[ $shape ];
		set_current_screen( $screen );
		$GLOBALS['wp_scripts'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_enqueue_script( 'autosave' );

		do_action( 'admin_enqueue_scripts', $hook_suffix );
		do_action( 'wp_print_scripts' );

		return array(
			'registered' => wp_script_is( 'autosave', 'registered' ),
			'enqueued'   => wp_script_is( 'autosave', 'enqueued' ),
		);
	}

	/**
	 * Request fields for a shape. Posts are created on demand.
	 *
	 * @param string $shape Request shape, a key of SHAPES.
	 * @return array
	 */
	private function request_fields( $shape ) {
		switch ( $shape ) {
			case 'post':
				return array(
					'post'   => $this->create_post( 'post', '' ),
					'action' => 'edit',
				);
			case 'post-switched-no':
				return array(
					'post'   => $this->create_post( 'post', 'no' ),
					'action' => 'edit',
				);
			case 'post-switched-yes':
				return array(
					'post'   => $this->create_post( 'post', 'yes' ),
					'action' => 'edit',
				);
			case 'unsupported-type':
				return array( 'post_type' => self::UNSUPPORTED_TYPE );
			case 'post-id-switched-no':
				return array( 'post_ID' => $this->create_post( 'post', 'no' ) );
			case 'post-id-unsupported':
				return array( 'post_ID' => $this->create_post( self::UNSUPPORTED_TYPE, '' ) );
			default:
				return array();
		}
	}

	/**
	 * Create a post with a per-post Markdown value.
	 *
	 * @param string $post_type Post type.
	 * @param string $per_post  Value of _is_githuber_markdown_enabled, '' for none.
	 * @return int Post ID.
	 */
	private function create_post( $post_type, $per_post ) {
		$post_id = self::factory()->post->create( array( 'post_type' => $post_type ) );

		if ( '' !== $per_post ) {
			update_post_meta( $post_id, '_is_githuber_markdown_enabled', $per_post );
		}

		return $post_id;
	}
}
