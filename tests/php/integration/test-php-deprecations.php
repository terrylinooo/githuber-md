<?php
/**
 * Deprecations the bundled parsers raised on newer PHP.
 *
 * - PHP 8.2 deprecated mb_convert_encoding( …, 'HTML-ENTITIES', … ), which
 *   Parser_Extra::processTag() (copied from ParsedownExtra 0.8.1) ran on
 *   every raw HTML block with Markdown Extra on (#416).
 * - PHP 8.4 deprecated the implicitly nullable `array $Block = null` of
 *   Parsedown 1.7.4 and ParsedownExtra 0.8.1, reported each time the files
 *   load; bin/patch-vendor.php makes it `?array` after Strauss.
 *
 * @package Githuber\Tests
 */

use Githuber\Markdown\Parser_Extra;
use Githuber\Settings;

/**
 * Covers both deprecations.
 */
class Test_Php_Deprecations extends Githuber_Test_Case {

	/**
	 * Deprecations raised by the plugin's parser, "message in file".
	 *
	 * @var string[]
	 */
	private $deprecations = array();

	/**
	 * Markdown Extra on.
	 */
	public function set_up() {
		parent::set_up();
		$this->apply_profile( Golden_File::profiles()['markdown-extra'] );
	}

	/**
	 * A Markdown Extra parser with the profile's settings.
	 *
	 * @return Parser_Extra
	 */
	private function parser() {
		return new Parser_Extra( new Settings() );
	}

	/**
	 * Parse, recording the deprecations raised from class-parser-extra.php.
	 *
	 * @param string $markdown Markdown.
	 * @return string HTML.
	 */
	private function parse( $markdown ) {
		$this->deprecations = array();

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Records the deprecations under test.
		set_error_handler(
			function ( $errno, $errstr, $errfile ) {
				if ( false !== strpos( $errfile, 'class-parser-extra.php' ) ) {
					$this->deprecations[] = $errstr . ' in ' . $errfile;
					return true;
				}
				return false;
			},
			E_DEPRECATED
		);

		try {
			return $this->parser()->text( $markdown );
		} finally {
			restore_error_handler();
		}
	}

	/**
	 * Non-ASCII text in a raw HTML block comes back as it went in, with no
	 * deprecation, and the request's substitute character is left as it was.
	 */
	public function test_html_block_keeps_non_ascii_text() {
		$substitute = mb_substitute_character();

		$html = $this->parse( "<div title=\"標題 é\">\n中文，Café ß Ω € 😀👍🏽 &amp; &copy;\n</div>" );

		$this->assertSame( array(), $this->deprecations );
		// DOMDocument writes named entities other than the XML five as characters.
		$this->assertSame( "<div title=\"標題 é\">\n中文，Café ß Ω € 😀👍🏽 &amp; ©\n</div>", $html );
		$this->assertSame( $substitute, mb_substitute_character() );
	}

	/**
	 * Markdown inside a markdown="1" block still sees the same characters.
	 */
	public function test_markdown_block_keeps_non_ascii_text() {
		$html = $this->parse( "<div markdown=\"1\">\n**粗體** é 😀\n</div>" );

		$this->assertSame( array(), $this->deprecations );
		$this->assertSame( "<div>\n<p><strong>粗體</strong> é 😀</p>\n</div>", $html );
	}

	/**
	 * Bytes that are not valid UTF-8 are dropped, as before, not turned
	 * into "?".
	 */
	public function test_invalid_utf8_is_dropped() {
		$html = $this->parse( "<div>a\xC3\x28b\xFFc</div>" );

		$this->assertSame( '<div>a(bc</div>', $html );
	}

	/**
	 * The bundled parsers declare no implicitly nullable parameter.
	 *
	 * @dataProvider data_bundled_parsers
	 *
	 * @param string $file Path under vendor-prefixed/.
	 */
	public function test_bundled_parser_has_no_implicit_nullable( $file ) {
		$code = file_get_contents( GITHUBER_PLUGIN_DIR . 'vendor-prefixed/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertNotFalse( $code );
		$this->assertDoesNotMatchRegularExpression( '/[(,]\s*[A-Za-z_\\\\]+\s+\$\w+\s*=\s*null\b/i', $code, 'Run bin/patch-vendor.php after Strauss (make install).' );
	}

	/**
	 * Data: the bundled parser files.
	 *
	 * @return array<string, string[]>
	 */
	public function data_bundled_parsers() {
		return array(
			'Parsedown'      => array( 'erusev/parsedown/Parsedown.php' ),
			'ParsedownExtra' => array( 'erusev/parsedown-extra/ParsedownExtra.php' ),
		);
	}
}
