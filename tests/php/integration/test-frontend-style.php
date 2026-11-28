<?php
/**
 * The inline front-end stylesheet.
 *
 * @package Githuber\Tests
 */

/**
 * Pins the inline `md-style` CSS that views/assets/css.php prints on the
 * front end, per settings profile, so moving the view cannot change it.
 *
 * Snapshots live in tests/php/fixtures/md-style/<case>.css. P2a changes them
 * in the places its plan names (F14 kb-btn gate, scoped selectors, emoji
 * rule). Run with GOLDEN_UPDATE=1 to rewrite them, only for such a change.
 */
class Test_Frontend_Style extends Githuber_Test_Case {

	/**
	 * Option changes on top of the defaults profile that switch single
	 * blocks of css.php on, so each block is pinned on its own.
	 *
	 * @var array
	 */
	const SINGLE_OPTION_CASES = array(
		// Prints the kb-btn rule today (F14: bound to the wrong option).
		'link-target-blank'   => array( 'githuber_preferences', 'post_link_target_attribute', '_blank' ),
		// Prints nothing today (F14).
		'keyboard-style-only' => array( 'githuber_extensions', 'support_inline_code_keyboard_style', 'yes' ),
		'task-list-only'      => array( 'githuber_extensions', 'support_task_list', 'yes' ),
		'katex-only'          => array( 'githuber_modules', 'support_katex', 'yes' ),
		'clipboard-only'      => array( 'githuber_modules', 'support_clipboard', 'yes' ),
		'toc-only'            => array( 'githuber_modules', 'support_toc', 'yes' ),
		'mathjax-only'        => array( 'githuber_modules', 'support_mathjax', 'yes' ),
		'emojify-only'        => array( 'githuber_modules', 'support_emojify', 'yes' ),
	);

	/**
	 * Reset the style queue.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_styles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Reset the style queue.
	 */
	public function tear_down() {
		$GLOBALS['wp_styles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Cases: every golden profile with distinct options, then one block at a
	 * time, then the emoji size rule.
	 *
	 * @return array
	 */
	public function data_cases() {
		$profiles = Golden_File::profiles();
		$cases    = array();

		foreach ( array( 'fresh-install', 'defaults', 'all-features', 'markdown-extra', 'no-shortcode-decode', 'plain-display' ) as $name ) {
			$cases[ $name ] = array( $name, $profiles[ $name ]['options'] );
		}

		foreach ( self::SINGLE_OPTION_CASES as $name => $change ) {
			list( $group, $key, $value ) = $change;

			$options                   = $profiles['defaults']['options'];
			$options[ $group ][ $key ] = $value;
			$cases[ $name ]            = array( $name, $options );
		}

		$options = $profiles['defaults']['options'];

		$options['githuber_modules']['support_emojify']    = 'yes';
		$options['githuber_modules']['emojify_emoji_size'] = '2em';
		$cases['emojify-size-2em']                         = array( 'emojify-size-2em', $options );

		return $cases;
	}

	/**
	 * The inline CSS matches the snapshot.
	 *
	 * @dataProvider data_cases
	 *
	 * @param string $name    Case name, the snapshot's file name.
	 * @param array  $options Option groups to store.
	 */
	public function test_inline_style_matches_snapshot( $name, array $options ) {
		foreach ( $options as $group => $values ) {
			update_option( $group, $values );
		}

		$this->boot_plugin( false );
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_style_is( 'md-style', 'enqueued' ) );

		$css = implode( "\n", (array) wp_styles()->get_data( 'md-style', 'after' ) );

		$this->assert_snapshot( "{$name}.css", $css );
	}

	/**
	 * F14: the keyboard-key style is printed for the keyboard style option,
	 * not for the link target option (fixed in P2a).
	 *
	 * @testWith ["githuber_extensions", "support_inline_code_keyboard_style", "yes", true]
	 *           ["githuber_preferences", "post_link_target_attribute", "_blank", false]
	 *
	 * @param string $group    Option group.
	 * @param string $key      Option key.
	 * @param string $value    Option value.
	 * @param bool   $expected Whether code.kb-btn is styled.
	 */
	public function test_keyboard_style_follows_its_own_option( $group, $key, $value, $expected ) {
		update_option( $group, array( $key => $value ) );

		$this->assertSame( $expected, is_int( strpos( $this->inline_style(), 'code.kb-btn {' ) ) );
	}

	/**
	 * No rule starts with a bare `h2`: the overflow rule stays scoped to
	 * post content (round 2 ruling).
	 */
	public function test_no_bare_h2_selector() {
		foreach ( Golden_File::profiles()['all-features']['options'] as $group => $values ) {
			update_option( $group, $values );
		}

		$css = $this->inline_style();

		$this->assertStringContainsString( '.post h2, .githuber-md-content h2 {', $css );
		$this->assertDoesNotMatchRegularExpression( '/(^|[}{,])\s*h2\b/', $css );
	}

	/**
	 * Boot the front end and return the inline style.
	 *
	 * @return string
	 */
	private function inline_style() {
		$this->boot_plugin( false );
		do_action( 'wp_enqueue_scripts' );

		return implode( "\n", (array) wp_styles()->get_data( 'md-style', 'after' ) );
	}

	/**
	 * Compare with the snapshot file, or write it with GOLDEN_UPDATE=1.
	 *
	 * @param string $file   File name under tests/php/fixtures/md-style.
	 * @param string $actual Actual CSS.
	 */
	private function assert_snapshot( $file, $actual ) {
		$path = dirname( __DIR__ ) . '/fixtures/md-style/' . $file;

		if ( Golden_File::is_update_mode() ) {
			file_put_contents( $path, $actual ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$this->addToAssertionCount( 1 );
			return;
		}

		$this->assertFileExists( $path );
		$this->assertSame( file_get_contents( $path ), $actual, "Inline style differs from {$file}." ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
}
