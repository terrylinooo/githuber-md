<?php
/**
 * The bundled libraries cannot be replaced by another plugin's copies.
 *
 * @package Githuber\Tests
 */

use Githuber\Markdown\Parser;
use Githuber\Markdown\Parser_Extra;

/**
 * Issue #409: another plugin loaded Parsedown 1.8 before Githuber MD, and
 * the plugin's ParsedownExtra 0.8.1 extended it; saving a post with a block
 * of HTML failed. Strauss now gives the bundled libraries names of the
 * plugin's own (vendor-prefixed/), so whatever another plugin loads under
 * the original names is never used.
 *
 * Each test runs in its own process, so the stand-ins of
 * tests/php/fixtures/other-plugin/ are the only classes with those names.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Test_Vendor_Isolation extends Githuber_Test_Case {

	/**
	 * Load another plugin's libraries before anything of the plugin's own.
	 */
	public function set_up() {
		require_once GITHUBER_PLUGIN_DIR . 'tests/php/fixtures/other-plugin/libraries.php';

		parent::set_up();
	}

	/**
	 * The parsers extend the prefixed Parsedown 1.7.4 and ParsedownExtra
	 * 0.8.1, not the classes of the same original names.
	 */
	public function test_parsers_extend_the_bundled_parsedown() {
		$this->assertSame( 'Githuber_Parsedown', get_parent_class( Parser::class ) );
		$this->assertSame( 'Githuber_ParsedownExtra', get_parent_class( Parser_Extra::class ) );
		$this->assertSame( 'Githuber_Parsedown', get_parent_class( 'Githuber_ParsedownExtra' ) );
		$this->assertSame( '1.7.4', Githuber_Parsedown::version );
		$this->assertSame( '0.8.1', Githuber_ParsedownExtra::version );
		$this->assertSame( '1.8.0', Parsedown::version );
	}

	/**
	 * Data: the two parsers.
	 *
	 * @return array<string, string[]>
	 */
	public function data_profiles() {
		return array(
			'Parsedown'      => array( 'defaults' ),
			'ParsedownExtra' => array( 'markdown-extra' ),
		);
	}

	/**
	 * A post with a block of HTML saves, as in the report.
	 *
	 * @dataProvider data_profiles
	 *
	 * @param string $profile Settings profile.
	 */
	public function test_saves_a_post_with_an_html_block( $profile ) {
		$this->apply_profile( Golden_File::profiles()[ $profile ] );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( "Some text.\n\n<div>Hello</div>\n" );

		$this->assertSame( "<p>Some text.</p>\n<div>Hello</div>", $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * HTML to Markdown uses the prefixed html-to-markdown.
	 */
	public function test_html_to_markdown_uses_the_bundled_converter() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$post_id = self::factory()->post->create( array( 'post_author' => $admin ) );

		$request = new WP_REST_Request( 'POST', '/githuber-md/v1/html-to-markdown' );
		$request->set_body_params(
			array(
				'post_id' => $post_id,
				'html'    => '<h2>Title <strong>bold</strong></h2>',
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertSame( '## Title **bold**', $response->get_data()['markdown'] );
	}
}
