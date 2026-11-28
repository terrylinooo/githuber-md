<?php
/**
 * The public option reader.
 *
 * @package Githuber\Tests
 */

/**
 * Pins githuber_get_option( $option, $section, $default = '' ), which themes
 * and snippets call and which keeps its three parameters (docs 4.1). It never
 * applies a settings-page default (F3): an unset key returns $default.
 */
class Test_Get_Option extends Githuber_Test_Case {

	/**
	 * A key that was never saved returns the caller's default.
	 */
	public function test_missing_key_returns_given_default() {
		update_option( 'githuber_modules', array( 'support_prism' => 'yes' ) );

		$this->assertSame( 'x', githuber_get_option( 'missing', 'githuber_modules', 'x' ) );
	}

	/**
	 * Without a default, a missing key returns an empty string.
	 */
	public function test_missing_key_without_default_returns_empty_string() {
		update_option( 'githuber_modules', array( 'support_prism' => 'yes' ) );

		$this->assertSame( '', githuber_get_option( 'missing', 'githuber_modules' ) );
	}

	/**
	 * A group that was never saved behaves like a missing key.
	 */
	public function test_missing_group_returns_given_default() {
		$this->assertSame( 'x', githuber_get_option( 'support_prism', 'githuber_modules', 'x' ) );
		$this->assertSame( '', githuber_get_option( 'support_prism', 'githuber_modules' ) );
	}

	/**
	 * A stored value wins over the default and is returned as stored.
	 */
	public function test_stored_value_wins() {
		update_option(
			'githuber_markdown',
			array(
				'disable_autosave'               => 'no',
				'enable_markdown_for_post_types' => array( 'post' ),
			)
		);

		$this->assertSame( 'no', githuber_get_option( 'disable_autosave', 'githuber_markdown', 'yes' ) );
		$this->assertSame( array( 'post' ), githuber_get_option( 'enable_markdown_for_post_types', 'githuber_markdown' ) );
	}

	/**
	 * A stored empty string is a value, not a missing key.
	 */
	public function test_stored_empty_string_is_returned() {
		update_option( 'githuber_preferences', array( 'smart_quotes' => '' ) );

		$this->assertSame( '', githuber_get_option( 'smart_quotes', 'githuber_preferences', 'yes' ) );
	}
}
