<?php
/**
 * Golden file helper.
 *
 * @package Githuber\Tests
 */

/**
 * Compares output with the snapshots under tests/golden/expected.
 *
 * Run with GOLDEN_UPDATE=1 to (re)write the snapshots instead of comparing.
 * Snapshots are the compatibility contract: regenerate them only from code
 * whose output is known to be correct (the 1.17.0 release for the baseline).
 */
class Golden_File {

	/**
	 * Cases whose expected output is WordPress core's, not the plugin's, and
	 * differs on WordPress before 7.0 (docs/architecture.md P5 item 7, round
	 * 22). The snapshots are made with WordPress 7.1; the minimum-version
	 * run on WordPress 6.7 skips exactly these cases and nothing else.
	 *
	 * Case => array( first WordPress version with the snapshot's output,
	 * what core does differently before it ).
	 *
	 * @var array<string, array{0: string, 1: string}>
	 */
	const CORE_DIFFERENCES = array(
		'save/author-kses/02-code-blocks'     => array( '7.0', 'KSES (no unfiltered_html) normalizes the literal "&amp;#039;" in code to "&#039;" before WordPress 7.0.' ),
		'display/all-features/10-shortcodes'  => array( '7.0', 'The [caption] shortcode gets no unique id suffix ("attachment_1-2") before WordPress 7.0.' ),
		'display/plain-display/10-shortcodes' => array( '7.0', 'The [caption] shortcode gets no unique id suffix ("attachment_1-3") before WordPress 7.0.' ),
	);

	/**
	 * The core difference that makes a snapshot case not apply to the
	 * running WordPress, or '' when it applies.
	 *
	 * @param string $snapshot Case, as "save/<profile>/<fixture>" or "display/<profile>/<fixture>".
	 * @param string $wp_version WordPress version; the running one by default.
	 * @return string
	 */
	public static function core_difference( $snapshot, $wp_version = '' ) {
		if ( ! isset( self::CORE_DIFFERENCES[ $snapshot ] ) ) {
			return '';
		}

		$wp_version = '' === $wp_version ? get_bloginfo( 'version' ) : $wp_version;

		list( $since, $reason ) = self::CORE_DIFFERENCES[ $snapshot ];

		return version_compare( $wp_version, $since, '<' ) ? "Core difference on WordPress {$wp_version}: {$reason}" : '';
	}

	/**
	 * Skip a test whose snapshot case does not apply to the running
	 * WordPress (see CORE_DIFFERENCES).
	 *
	 * @param PHPUnit\Framework\TestCase $test     Test.
	 * @param string                     $snapshot Case.
	 */
	public static function skip_core_difference( $test, $snapshot ) {
		$reason = self::core_difference( $snapshot );

		if ( '' !== $reason ) {
			$test->markTestSkipped( $reason );
		}
	}

	/**
	 * Absolute path of tests/golden.
	 *
	 * @return string
	 */
	public static function root() {
		return dirname( __DIR__, 2 ) . '/golden';
	}

	/**
	 * Whether this run writes snapshots instead of comparing them.
	 *
	 * @return bool
	 */
	public static function is_update_mode() {
		return '1' === getenv( 'GOLDEN_UPDATE' );
	}

	/**
	 * Setting profiles, keyed by name.
	 *
	 * @return array
	 */
	public static function profiles() {
		return require self::root() . '/profiles.php';
	}

	/**
	 * Markdown fixtures, keyed by file name without extension.
	 *
	 * @return array<string, string>
	 */
	public static function fixtures() {
		$fixtures = array();

		foreach ( glob( self::root() . '/fixtures/*.md' ) as $file ) {
			$fixtures[ basename( $file, '.md' ) ] = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}

		ksort( $fixtures );

		return $fixtures;
	}

	/**
	 * Assert that $actual matches the snapshot, or write it in update mode.
	 *
	 * @param PHPUnit\Framework\TestCase $test     Running test.
	 * @param string                     $relative Path relative to tests/golden/expected.
	 * @param string                     $actual   Actual output.
	 */
	public static function assert_matches( $test, $relative, $actual ) {
		$path = self::root() . '/expected/' . $relative;

		if ( self::is_update_mode() ) {
			if ( ! is_dir( dirname( $path ) ) ) {
				mkdir( dirname( $path ), 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
			}
			file_put_contents( $path, $actual ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$test->addToAssertionCount( 1 );
			return;
		}

		$test->assertFileExists( $path, "Missing snapshot {$relative}. Run `make test.golden.update` on the baseline code." );
		$test->assertSame(
			file_get_contents( $path ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$actual,
			"Output differs from snapshot {$relative}."
		);
	}

	/**
	 * Encode data as stable, readable JSON for snapshots.
	 *
	 * @param mixed $data Data.
	 * @return string
	 */
	public static function json( $data ) {
		return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
	}
}
