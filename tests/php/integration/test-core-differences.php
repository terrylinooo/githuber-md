<?php
/**
 * The guard of the minimum-version run.
 *
 * @package Githuber\Tests
 */

/**
 * Golden_File::core_difference() (docs/architecture.md P5 item 7, round 22)
 * skips only the listed cases, only before WordPress 7.0, and never on the
 * main matrix.
 */
class Test_Core_Differences extends Githuber_Test_Case {

	/**
	 * On the running WordPress (7.0 or later on the main matrix) no case is
	 * skipped; the minimum-version run is the only one where it may be.
	 */
	public function test_guard_is_inert_on_the_main_matrix() {
		if ( version_compare( get_bloginfo( 'version' ), '7.0', '<' ) ) {
			$this->markTestSkipped( 'The minimum-version run: the guard is meant to act here.' );
		}

		foreach ( array_keys( Golden_File::CORE_DIFFERENCES ) as $snapshot ) {
			$this->assertSame( '', Golden_File::core_difference( $snapshot ), $snapshot );
		}
	}

	/**
	 * Before 7.0 exactly the listed cases skip, each with its reason; other
	 * cases never do.
	 */
	public function test_guard_names_the_core_difference() {
		$this->assertCount( 3, Golden_File::CORE_DIFFERENCES );

		foreach ( Golden_File::CORE_DIFFERENCES as $snapshot => $entry ) {
			$reason = Golden_File::core_difference( $snapshot, '6.7.2' );

			$this->assertStringStartsWith( 'Core difference on WordPress 6.7.2: ', $reason );
			$this->assertStringContainsString( $entry[1], $reason );
			$this->assertSame( '', Golden_File::core_difference( $snapshot, '7.0' ) );
			$this->assertSame( '', Golden_File::core_difference( $snapshot, '7.1.3' ) );
		}

		$this->assertSame( '', Golden_File::core_difference( 'save/all-features/02-code-blocks', '6.7' ) );
		$this->assertSame( '', Golden_File::core_difference( 'display/all-features/01-basic', '6.7' ) );
	}
}
