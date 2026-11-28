<?php
/**
 * Requirement notices.
 *
 * @package Githuber\Tests
 */

/**
 * Pins the admin notices the plugin prints about its environment.
 *
 * The checks run while githuber-md.php is included, so each case boots
 * WordPress and the plugin in a new PHP process as a wp-admin request
 * (tests/php/fixtures/probes/admin-notices.php) and reads what admin_notices
 * prints.
 *
 * The notices that cannot be triggered in this PHP build (no DOMDocument,
 * PHP or WordPress too old) are tested on Githuber\Requirements with the
 * facts passed in. The mbstring notice was removed in P1: WordPress defines
 * mb_strlen() itself, so it could never show (decisions round 4).
 */
class Test_Requirements extends Githuber_Test_Case {

	/**
	 * Markdown Extra on, which is the condition of the libxml check.
	 *
	 * @var array
	 */
	const MARKDOWN_EXTRA = array(
		'githuber_extensions' => array( 'support_mardown_extra' => 'yes' ),
	);

	/**
	 * The probe sees a notice when there is one.
	 */
	public function test_probe_reports_notices() {
		$this->assertSame( '<div class="notice">probe control</div>', $this->probe( array(), array(), true ) );
	}

	/**
	 * With every requirement met the plugin prints no notice, also with
	 * Markdown Extra on.
	 */
	public function test_no_notice_when_requirements_are_met() {
		$this->assertSame( '', $this->probe( array() ) );
		$this->assertSame( '', $this->probe( self::MARKDOWN_EXTRA ) );
	}

	/**
	 * PHP and WordPress versions: the plugin loads from PHP 7.4 and
	 * WordPress 6.7 on.
	 *
	 * @testWith ["7.4.0", "6.7", true]
	 *           ["8.3.1", "7.0.1", true]
	 *           ["7.3.33", "6.7", false]
	 *           ["7.4.0", "6.6.2", false]
	 *
	 * @param string $php Site PHP version.
	 * @param string $wp  Site WordPress version.
	 * @param bool   $met Expected.
	 */
	public function test_versions_decide_whether_the_plugin_loads( $php, $wp, $met ) {
		$this->assertSame( $met, ( new Githuber\Requirements( $php, $wp, true ) )->is_met() );
	}

	/**
	 * Too old a PHP or WordPress shows a notice naming both minimums and the
	 * site's versions.
	 */
	public function test_version_notice_when_too_old() {
		$notices = ( new Githuber\Requirements( '7.3.33', '6.6.2', true ) )->notices( new Githuber\Settings() );

		$this->assertCount( 1, $notices );
		$this->assertStringContainsString( 'requires PHP 7.4 and WordPress 6.7 or later', $notices[0] );
		$this->assertStringContainsString( 'This site runs PHP 7.3.33 and WordPress 6.6.2.', $notices[0] );
		$this->assertStringContainsString( 'notice-error', $notices[0] );
	}

	/**
	 * Markdown Extra without DOMDocument shows the libxml notice; without
	 * Markdown Extra, or with DOMDocument, nothing shows.
	 *
	 * @testWith ["yes", false, true]
	 *           ["no", false, false]
	 *           ["", false, false]
	 *           ["yes", true, false]
	 *
	 * @param string $markdown_extra support_mardown_extra, '' for not saved.
	 * @param bool   $has_dom        Whether DOMDocument exists.
	 * @param bool   $expected       Whether the libxml notice shows.
	 */
	public function test_libxml_notice( $markdown_extra, $has_dom, $expected ) {
		update_option( 'githuber_extensions', '' === $markdown_extra ? array() : array( 'support_mardown_extra' => $markdown_extra ) );

		$notices = ( new Githuber\Requirements( '8.3.0', '6.9', $has_dom ) )->notices( new Githuber\Settings() );

		$this->assertCount( $expected ? 1 : 0, $notices );

		if ( $expected ) {
			$this->assertStringContainsString( 'Markdown Extra parser requires PHP module <strong>libxml</strong>', $notices[0] );
		}
	}

	/**
	 * The notices are printed on admin_notices in admin requests only.
	 */
	public function test_notices_print_in_admin_only() {
		$requirements = new Githuber\Requirements( '7.3.33', '6.7', true );

		remove_all_actions( 'admin_notices' );
		$requirements->register_notices( new Githuber\Settings() );
		$this->assertFalse( has_action( 'admin_notices' ) );

		set_current_screen( 'dashboard' );
		$requirements->register_notices( new Githuber\Settings() );

		ob_start();
		do_action( 'admin_notices' );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'This site runs PHP 7.3.33', $output );
	}

	/**
	 * Run the admin-notices probe and return what admin_notices printed.
	 *
	 * @param array    $options Option groups the probe returns.
	 * @param string[] $ini     PHP settings for the new process.
	 * @param bool     $control Whether to add the probe's control notice.
	 * @return string
	 */
	private function probe( array $options, array $ini = array(), $control = false ) {
		$args = array( wp_json_encode( (object) $options ) );

		if ( $control ) {
			$args[] = 'control';
		}

		return $this->run_probe( 'admin-notices.php', $args, $ini )['notices'];
	}
}
