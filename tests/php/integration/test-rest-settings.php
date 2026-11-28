<?php
/**
 * The settings REST route.
 *
 * @package Githuber\Tests
 */

use Githuber\Settings;

/**
 * `githuber-md/v1/settings` (docs/architecture.md P6, D3): permissions, the
 * response shape, parity with the sanitiser, and the diff-only save that
 * leaves never-stored keys unset.
 */
class Test_Rest_Settings extends Githuber_Test_Case {

	/**
	 * Send a request to the route.
	 *
	 * @param string     $method GET or POST.
	 * @param array|null $values Body `values`, or null for none.
	 * @return WP_REST_Response
	 */
	private function call( $method, $values = null ) {
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global.
		rest_get_server();

		$request = new WP_REST_Request( $method, '/githuber-md/v1/settings' );

		if ( null !== $values ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( wp_json_encode( array( 'values' => $values ) ) );
		}

		return rest_do_request( $request );
	}

	/**
	 * Log in a new user of a role.
	 *
	 * @param string $role Role, '' for logged out.
	 */
	private function log_in( $role ) {
		wp_set_current_user( '' === $role ? 0 : self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * Store option groups, without the sanitiser.
	 *
	 * @param array $options Option groups.
	 */
	private function store( array $options ) {
		foreach ( Settings::GROUPS as $group ) {
			delete_option( $group );
		}

		foreach ( $options as $group => $values ) {
			update_option( $group, $values );
		}
	}

	/**
	 * Permission matrix: only manage_options reads or writes.
	 *
	 * @return array
	 */
	public function data_permissions() {
		return array(
			'logged out'    => array( '', 401 ),
			'subscriber'    => array( 'subscriber', 403 ),
			'author'        => array( 'author', 403 ),
			'editor'        => array( 'editor', 403 ),
			'administrator' => array( 'administrator', 200 ),
		);
	}

	/**
	 * Each role.
	 *
	 * @dataProvider data_permissions
	 *
	 * @param string $role   Role.
	 * @param int    $status Expected status.
	 */
	public function test_permissions( $role, $status ) {
		$this->store( array( 'githuber_modules' => array( 'support_prism' => 'no' ) ) );
		$this->log_in( $role );

		$this->assertSame( $status, $this->call( 'GET' )->get_status(), 'GET' );

		$response = $this->call( 'POST', array( 'githuber_modules' => array( 'support_prism' => 'yes' ) ) );
		$this->assertSame( $status, $response->get_status(), 'POST' );

		if ( 200 !== $status ) {
			$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
			$this->assertSame( 'no', get_option( 'githuber_modules' )['support_prism'], 'A refused save stored nothing.' );
		}
	}

	/**
	 * GET: values (effective), stored (schema keys only), schema, choices.
	 */
	public function test_get_shape() {
		$this->store(
			array(
				'githuber_modules' => array(
					'support_prism'     => 'yes',
					'support_highlight' => 'yes',
					'prism_src'         => 'cloudflare',
				),
			)
		);
		$this->log_in( 'administrator' );

		$data = $this->call( 'GET' )->get_data();

		$this->assertSame( array( 'values', 'stored', 'schema', 'choices' ), array_keys( $data ) );
		$this->assertSame( ( new Settings() )->effective_values(), $data['values'] );
		$this->assertSame( 'no', $data['values']['githuber_modules']['support_highlight'] );
		$this->assertEquals(
			(object) array(
				'support_prism'     => 'yes',
				'support_highlight' => 'yes',
			),
			$data['stored']['githuber_modules'],
			'Stored, schema keys only.'
		);
		$this->assertEquals( (object) array(), $data['stored']['githuber_extensions'] );
		$this->assertSame( Settings::schema(), $data['schema'] );
		$this->assertArrayHasKey( 'post', (array) $data['choices']['postTypes'] );
		$this->assertArrayNotHasKey( 'attachment', (array) $data['choices']['postTypes'] );
	}

	/**
	 * Submissions, for the parity test: what is stored through the route
	 * equals Settings::sanitize_group() of the stored group merged with the
	 * submission.
	 *
	 * @return array
	 */
	public function data_parity() {
		return array(
			'unknown key'           => array( 'githuber_modules', array( 'support_katex' => 'no' ), array( 'unknown_key' => 'yes' ) ),
			'removed key stored'    => array(
				'githuber_modules',
				array(
					'prism_src'     => 'cloudflare',
					'support_katex' => 'yes',
				),
				array( 'support_katex' => 'no' ),
			),
			'value outside choices' => array(
				'githuber_modules',
				array(),
				array(
					'prism_theme'        => 'neon',
					'emojify_emoji_size' => '9em',
				),
			),
			'toggle not yes/no'     => array( 'githuber_modules', array(), array( 'support_prism' => 'maybe' ) ),
			'both highlighters'     => array( 'githuber_modules', array( 'support_prism' => 'yes' ), array( 'support_highlight' => 'yes' ) ),
			'url field'             => array( 'githuber_modules', array(), array( 'chevereto_api_url' => 'javascript:alert(1)' ) ),
			'text field'            => array( 'githuber_modules', array(), array( 'imgur_client_id' => " <b>id</b>\n" ) ),
			'post types'            => array(
				'githuber_markdown',
				array( 'enable_markdown_for_post_types' => array( 'githuber_gone' => 'githuber_gone' ) ),
				array(
					'enable_markdown_for_post_types' => array(
						'post'          => 'post',
						'attachment'    => 'attachment',
						'githuber_gone' => 'githuber_gone',
						'script'        => 'script',
					),
				),
			),
		);
	}

	/**
	 * Parity with the sanitiser.
	 *
	 * @dataProvider data_parity
	 *
	 * @param string $group     Option group.
	 * @param array  $stored    Stored before.
	 * @param array  $submitted Submitted changes.
	 */
	public function test_parity_with_the_sanitiser( $group, array $stored, array $submitted ) {
		$this->store( array( $group => $stored ) );
		$expected = Settings::sanitize_group( $group, array_merge( $stored, $submitted ) );

		$this->log_in( 'administrator' );
		$response = $this->call( 'POST', array( $group => $submitted ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $expected, get_option( $group ) );
		$this->assertSame( ( new Settings() )->effective_values(), $response->get_data()['values'], 'The response is read back.' );
	}

	/**
	 * Diff-only save: a key that was never stored stays unset when another
	 * key of its group changes (the unset meaning of support_html_figure,
	 * on, survives), and groups not submitted are not touched.
	 */
	public function test_unset_keys_stay_unset() {
		$this->store( Golden_File::profiles()['fresh-install']['options'] );
		$markdown = get_option( 'githuber_markdown' );

		$this->log_in( 'administrator' );
		$this->call( 'POST', array( 'githuber_extensions' => array( 'support_task_list' => 'yes' ) ) );

		$this->assertSame( array( 'support_task_list' => 'yes' ), get_option( 'githuber_extensions' ) );
		$this->assertSame( 'yes', ( new Settings() )->effective( 'support_html_figure', 'githuber_extensions' ) );
		$this->assertFalse( get_option( 'githuber_modules' ) );
		$this->assertFalse( get_option( 'githuber_preferences' ) );
		$this->assertSame( $markdown, get_option( 'githuber_markdown' ) );
	}

	/**
	 * The 1.17.0 options load and stay byte for byte when nothing is
	 * submitted for their group; a save of one group touches only it.
	 */
	public function test_1_17_0_options_round_trip() {
		$legacy = require dirname( __DIR__ ) . '/fixtures/options-1-17-0.php';
		$this->store( $legacy );

		$this->log_in( 'administrator' );
		$this->assertSame( 200, $this->call( 'GET' )->get_status() );
		$this->assertSame( 200, $this->call( 'POST', array() )->get_status() );

		foreach ( $legacy as $group => $values ) {
			$this->assertSame( $values, get_option( $group ), $group );
		}

		$this->call( 'POST', array( 'githuber_preferences' => array( 'smart_quotes' => 'no' ) ) );

		foreach ( array( 'githuber_markdown', 'githuber_modules', 'githuber_extensions' ) as $group ) {
			$this->assertSame( $legacy[ $group ], get_option( $group ), $group );
		}
		$this->assertSame(
			Settings::sanitize_group( 'githuber_preferences', array_merge( $legacy['githuber_preferences'], array( 'smart_quotes' => 'no' ) ) ),
			get_option( 'githuber_preferences' )
		);
	}

	/**
	 * A body that is not an object of known groups is a 400.
	 */
	public function test_bad_body() {
		$this->log_in( 'administrator' );

		$this->assertSame( 400, $this->call( 'POST', array( 'githuber_other' => array( 'a' => 'b' ) ) )->get_status() );
		$this->assertSame( 400, $this->call( 'POST', array( 'githuber_modules' => 'yes' ) )->get_status() );
		$this->assertSame( 400, $this->call( 'POST', 'yes' )->get_status() );
	}
}
