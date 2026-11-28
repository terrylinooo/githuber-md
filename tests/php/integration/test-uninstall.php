<?php
/**
 * What uninstall.php removes.
 *
 * @package Githuber\Tests
 */

/**
 * Pins uninstall.php: options and post meta are removed only when
 * `clear_all_settings = yes`; post content, including the Markdown in
 * post_content_filtered, is never touched.
 *
 * The file uninstall.php needs the constant WP_UNINSTALL_PLUGIN, which would stay
 * defined for the rest of the PHPUnit process, so it runs in a new process
 * (tests/php/fixtures/probes/uninstall.php). The probe stores the options, a
 * post and every plugin meta key, runs uninstall.php in a transaction it
 * rolls back, and reports what is left.
 */
class Test_Uninstall extends Githuber_Test_Case {

	/**
	 * Options uninstall.php deletes.
	 *
	 * @var string[]
	 */
	const OPTIONS = array(
		'githuber_markdown',
		'githuber_modules',
		'githuber_extensions',
		'githuber_preferences',
		'githuber_version',
		'githuber_migration_v162',
	);

	/**
	 * With clear_all_settings = yes the options and the listed meta go.
	 */
	public function test_clear_all_settings_removes_options_and_meta() {
		$result = $this->uninstall( 'yes' );

		$this->assertSame( array_fill_keys( self::OPTIONS, false ), $result['options'] );

		$this->assertSame( array(), $result['meta'] );

		$this->assert_content_kept( $result );
	}

	/**
	 * Without clear_all_settings = yes nothing is removed.
	 *
	 * @testWith ["no"]
	 *           ["-"]
	 *
	 * @param string $value Value of clear_all_settings, "-" for not saved.
	 */
	public function test_without_clear_all_settings_everything_stays( $value ) {
		$result = $this->uninstall( $value );

		$this->assertSame( array_fill_keys( self::OPTIONS, true ), $result['options'] );
		$this->assertSame( self::META_KEYS, $result['meta'] );

		$this->assert_content_kept( $result );
	}

	/**
	 * `_is_githuber_mathjax` is removed too (it was missing from the list
	 * until P4b, docs 8.4).
	 */
	public function test_uninstall_removes_mathjax_meta() {
		$this->assertNotContains( '_is_githuber_mathjax', $this->uninstall( 'yes' )['meta'] );
	}

	/**
	 * Uninstall adds no filter: the `user_can_richedit` line of 1.x had no
	 * effect after the request and is gone (P4b item 7).
	 */
	public function test_uninstall_adds_no_filter() {
		$code = file_get_contents( GITHUBER_PLUGIN_DIR . 'uninstall.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertDoesNotMatchRegularExpression( '/add_filter|add_action/', $code );
	}

	/**
	 * Uninstall leaves no WP_UNINSTALL_PLUGIN behind in this process.
	 */
	public function test_uninstall_runs_outside_this_process() {
		$this->uninstall( 'yes' );

		$this->assertFalse( defined( 'WP_UNINSTALL_PLUGIN' ) );
	}

	/**
	 * Run uninstall.php in the probe.
	 *
	 * @param string $clear_all_settings Value of clear_all_settings, "-" for not saved.
	 * @return array Probe result.
	 */
	private function uninstall( $clear_all_settings ) {
		return $this->run_probe( 'uninstall.php', array( $clear_all_settings ) );
	}

	/**
	 * Post content and the Markdown source are never removed.
	 *
	 * @param array $result Probe result.
	 */
	private function assert_content_kept( array $result ) {
		$this->assertSame( '<p>HTML</p>', $result['post_content'] );
		$this->assertSame( 'Markdown', $result['post_content_filtered'] );
	}
}
