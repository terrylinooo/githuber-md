<?php
/**
 * The version number agrees everywhere it is written.
 *
 * @package Githuber\Tests
 */

/**
 * The plugin header, GITHUBER_PLUGIN_VERSION and README.txt's "Stable tag"
 * carry the same version, so the release workflow's own check cannot be the
 * first to notice a mismatch (docs/architecture.md P5 item 1).
 */
class Test_Version extends Githuber_Test_Case {

	/**
	 * All three agree.
	 */
	public function test_header_constant_and_stable_tag_agree() {
		$header = get_file_data( GITHUBER_PLUGIN_DIR . 'githuber-md.php', array( 'version' => 'Version' ) )['version'];
		$readme = get_file_data( GITHUBER_PLUGIN_DIR . 'README.txt', array( 'stable' => 'Stable tag' ) )['stable'];

		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $header );
		$this->assertSame( $header, GITHUBER_PLUGIN_VERSION );
		$this->assertSame( $header, $readme );
	}

	/**
	 * README.txt passes the WordPress.org readme rules that can be checked
	 * offline: required headers, "Tested up to" as major.minor, an Upgrade
	 * Notice for this version of at most 300 characters, and the same
	 * minimums as the plugin header (docs/architecture.md P5 item 2).
	 */
	public function test_readme_headers_and_upgrade_notice() {
		$readme  = file_get_contents( GITHUBER_PLUGIN_DIR . 'README.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$headers = get_file_data(
			GITHUBER_PLUGIN_DIR . 'README.txt',
			array(
				'requires'     => 'Requires at least',
				'tested'       => 'Tested up to',
				'stable'       => 'Stable tag',
				'requires_php' => 'Requires PHP',
				'license'      => 'License',
			)
		);
		$plugin  = get_file_data(
			GITHUBER_PLUGIN_DIR . 'githuber-md.php',
			array(
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
			)
		);

		$this->assertStringStartsWith( '=== ', $readme );
		foreach ( $headers as $name => $value ) {
			$this->assertNotSame( '', $value, $name );
		}
		$this->assertMatchesRegularExpression( '/^\d+\.\d+$/', $headers['tested'] );
		$this->assertSame( $plugin['requires'], $headers['requires'] );
		$this->assertSame( $plugin['requires_php'], $headers['requires_php'] );

		$this->assertSame( 1, preg_match( '/== Upgrade Notice ==\s*= ' . preg_quote( GITHUBER_PLUGIN_VERSION, '/' ) . ' =\s*(.+?)\s*(?:\n= |\z)/s', $readme, $match ) );
		$this->assertLessThanOrEqual( 300, strlen( $match[1] ) );
		$this->assertStringContainsString( '= ' . GITHUBER_PLUGIN_VERSION . ' =', explode( '== Upgrade Notice ==', $readme )[0] );

		// WordPress.org cuts the short description after 150 characters.
		$this->assertSame( 1, preg_match( '/\n\n([^\n=][^\n]*)\n\n== Description ==/', $readme, $short ) );
		$this->assertLessThanOrEqual( 150, strlen( $short[1] ) );
	}
}
