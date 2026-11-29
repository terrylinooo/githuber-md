<?php
/**
 * URLs written in Markdown syntax.
 *
 * @package Githuber\Tests
 */

use Githuber\Markdown\Parser;

/**
 * Parser::safe_url() lets through relative URLs and the schemes of
 * wp_allowed_protocols(), plus image data URIs for images. Everything else
 * becomes '' whoever saves the post, because the Markdown source outlives
 * the save that KSES filtered. The scheme `probe:` stands for any scheme
 * WordPress does not allow.
 */
class Test_Safe_Url extends Githuber_Test_Case {

	/**
	 * URLs that stay as written.
	 *
	 * @testWith ["https://example.com/a?b=1&c=2#d", false]
	 *           ["HTTP://example.com/", false]
	 *           ["mailto:someone@example.com", false]
	 *           ["tel:+123", false]
	 *           ["/path/to", false]
	 *           ["path?time=12:30", false]
	 *           ["#section:1", false]
	 *           ["", false]
	 *           ["data:image/png;base64,AAAA", true]
	 *           ["data:image/svg+xml,%3Csvg%3E", true]
	 *
	 * @param string $url   URL.
	 * @param bool   $image Whether it is an image source.
	 */
	public function test_kept( $url, $image ) {
		$this->assertSame( $url, Parser::safe_url( $url, $image ) );
	}

	/**
	 * URLs that are emptied.
	 *
	 * @testWith ["probe:value", false]
	 *           ["PROBE:value", false]
	 *           [" probe:value", false]
	 *           ["pro\tbe:value", false]
	 *           ["&#112;robe&#58;value", false]
	 *           ["probe&colon;value", false]
	 *           ["pro&Tab;be:value", false]
	 *           ["data:image/png;base64,AAAA", false]
	 *           ["data:text/html;base64,AAAA", true]
	 *           ["data:image/png.html,AAAA", true]
	 *           ["not a scheme:value", false]
	 *
	 * @param string $url   URL.
	 * @param bool   $image Whether it is an image source.
	 */
	public function test_emptied( $url, $image ) {
		$this->assertSame( '', Parser::safe_url( $url, $image ) );
	}

	/**
	 * Through a save by an administrator: links, images, figures and
	 * `<scheme://…>` autolinks.
	 */
	public function test_markdown_syntax_keeps_only_allowed_schemes() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$this->load_markdown_hooks();

		$markdown = implode(
			"\n\n",
			array(
				'[a](probe:one) [b](https://example.com/b)',
				'![c](probe:two) ![d](data:image/png;base64,AAAA)',
				'%[e](probe:three "Caption") %[f](https://example.com/f.png)',
				'<probe://four> <https://example.com/g>',
				"[h][ref]\n\n[ref]: probe:five",
			)
		);

		$html = $this->get_raw_post( $this->save_markdown_post( $markdown ) )->post_content;
		$tags = new WP_HTML_Tag_Processor( $html );
		$urls = array();

		while ( $tags->next_tag() ) {
			foreach ( array( 'href', 'src' ) as $attribute ) {
				if ( is_string( $tags->get_attribute( $attribute ) ) ) {
					$urls[] = $tags->get_attribute( $attribute );
				}
			}
		}

		$this->assertSame(
			array( '', 'https://example.com/b', '', 'data:image/png;base64,AAAA', '', 'https://example.com/f.png', 'https://example.com/g', '' ),
			$urls
		);
		$this->assertStringContainsString( '&lt;probe://four&gt;', $html );
	}

	/**
	 * A quote in a figure's alternative text or source stays inside the
	 * attribute.
	 */
	public function test_figure_attributes_are_escaped() {
		$this->apply_profile( Golden_File::profiles()['all-features'] );
		$this->load_markdown_hooks();

		$html = $this->get_raw_post( $this->save_markdown_post( '%[say "hi" <now>](https://example.com/a.png?x=1&y=2)' ) )->post_content;
		$tags = new WP_HTML_Tag_Processor( $html );

		$this->assertTrue( $tags->next_tag( 'IMG' ) );
		$this->assertSame( array( 'src', 'alt' ), $tags->get_attribute_names_with_prefix( '' ) );
		$this->assertSame( 'say "hi" <now>', $tags->get_attribute( 'alt' ) );
		$this->assertSame( 'https://example.com/a.png?x=1&y=2', $tags->get_attribute( 'src' ) );
	}
}
