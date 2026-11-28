<?php
/**
 * Methods shared by both Markdown parsers.
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

defined( 'ABSPATH' ) || exit;

/**
 * Everything Parser and Parser_Extra have in common: shortcode, inline code
 * and code block preservation around Parsedown, and the HTML5 figure syntax.
 *
 * Moved unchanged from Modules\MarkdownParser and Modules\MarkdownExtraParser
 * (docs/architecture.md 4.1.2). Parsedown's API dictates the camelCase names
 * (`inlineFigure`, `$this->InlineTypes`). The using class defines
 * FENCED_BACKTICK, because a trait cannot hold constants on PHP 7.4, and its
 * own do_single_line_code_preserve(), which differs between the two (F4).
 */
trait Parser_Extensions {

	/**
	 * Stores shortcodes we remove and then replace
	 *
	 * @var array
	 */
	protected $preserve_text_hash = array();

	/**
	 * Preserve shortcodes, untouched by Markdown.
	 * This requires use within a WordPress installation.
	 *
	 * @var boolean
	 */
	public $preserve_shortcodes = true;

	/**
	 * Preserve single-line <code> blocks.
	 *
	 * @var boolean
	 */
	public $preserve_inline_code_blocks = true;

	/**
	 * Whether the link being parsed is an image source (inlineImage and
	 * inlineFigure go through inlineLink).
	 *
	 * @var bool
	 */
	private $parsing_image = false;

	/**
	 * A link, with a destination whose scheme WordPress allows.
	 *
	 * Parsedown's safe mode is off (see Converter::parser()), so Parsedown
	 * itself lets any scheme through. KSES removes the others for users
	 * without unfiltered_html, but the Markdown source keeps them, and a
	 * later save by a user with that capability would bring them back.
	 *
	 * @param array $excerpt The excerpt.
	 * @return array|null
	 */
	protected function inlineLink( $excerpt ) {
		$link = parent::inlineLink( $excerpt );

		if ( isset( $link['element']['attributes']['href'] ) ) {
			$link['element']['attributes']['href'] = self::safe_url( $link['element']['attributes']['href'], $this->parsing_image );
		}

		return $link;
	}

	/**
	 * An image; its source may also be an image data URI.
	 *
	 * @param array $excerpt The excerpt.
	 * @return array|null
	 */
	protected function inlineImage( $excerpt ) {
		$this->parsing_image = true;

		try {
			return parent::inlineImage( $excerpt );
		} finally {
			$this->parsing_image = false;
		}
	}

	/**
	 * `<scheme://…>`: a link only for a scheme WordPress allows.
	 *
	 * @param array $excerpt The excerpt.
	 * @return array|null
	 */
	protected function inlineUrlTag( $excerpt ) {
		$inline = parent::inlineUrlTag( $excerpt );

		if ( isset( $inline['element']['attributes']['href'] ) && '' === self::safe_url( $inline['element']['attributes']['href'], false ) ) {
			return null;
		}

		return $inline;
	}

	/**
	 * A URL written in Markdown syntax, or '' when its scheme is not one of
	 * wp_allowed_protocols(). Relative URLs pass. An image may also be a
	 * `data:image/…` URI, which cannot run script in an `img`.
	 *
	 * Browsers decode character references in attributes and ignore control
	 * characters and whitespace in a scheme, so the check does the same.
	 *
	 * @param string $url   URL as written.
	 * @param bool   $image Whether it is an image source.
	 * @return string
	 */
	public static function safe_url( $url, $image ) {
		$plain = preg_replace( '/[\x00-\x20]+/', '', html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

		// No scheme: nothing before the first ":" but letters, digits, "+", "-" and ".".
		if ( ! preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $plain, $matches ) ) {
			// A ":" before any "/", "?" or "#" that the pattern did not
			// accept as a scheme is not a relative URL either.
			return preg_match( '/^[^\/?#]*:/', $plain ) ? '' : $url;
		}

		$scheme = strtolower( $matches[1] );

		if ( in_array( $scheme, wp_allowed_protocols(), true ) ) {
			return $url;
		}

		if ( $image && 'data' === $scheme && preg_match( '/^data:image\/(?:png|jpeg|gif|webp|avif|bmp|x-icon|vnd\.microsoft\.icon|svg\+xml)[;,]/i', $plain ) ) {
			return $url;
		}

		return '';
	}

	/**
	 * Remove bare <p> elements. <p>s with attributes will be preserved.
	 *
	 * @param  string $text HTML content.
	 * @return string <p>-less content.
	 */
	public function remove_bare_p_tags( $text ) {
		return preg_replace( "#<p>(.*?)</p>(\n|$)#ums", '$1$2', $text );
	}

	/**
	 * Teansform Markdown to HTML.
	 *
	 * @param string $text Markdown content.
	 */
	public function transform( $text ) {

		// Backticks inside fenced code blocks are code, not inline-code markers.
		$text = $this->fenced_backticks_protect( $text );

		// Preserve anything inside a single-line <code> element.
		if ( $this->preserve_inline_code_blocks ) {
			$text = $this->single_line_code_preserve( $text );
		}
		// Remove all shortcodes so their interiors are left intact.
		if ( $this->preserve_shortcodes ) {
			$text = $this->shortcode_preserve( $text );
		}

		$parsed_content = $this->text( $text );

		$parsed_content = $this->do_restore( $parsed_content );

		return $parsed_content;
	}

	/**
	 * Extend ParseDown for HTML 5 figure tag.
	 *
	 * @param array $excerpt The excerpt.
	 * @return array
	 */
	protected function inlineFigure( $excerpt ) {

		if ( ! isset( $excerpt['text'][1] ) || '[' !== $excerpt['text'][1] ) {
			return;
		}

		$excerpt['text'] = substr( $excerpt['text'], 1 );

		$this->parsing_image = true;

		try {
			$link = $this->inlineLink( $excerpt );
		} finally {
			$this->parsing_image = false;
		}

		if ( null === $link ) {
			return;
		}

		// The source and the alternative text are attribute values: a quote
		// in them must not end the attribute. The caption is HTML, as raw
		// HTML in Markdown is.
		$attr_href  = esc_attr( $link['element']['attributes']['href'] );
		$attr_text  = esc_attr( $link['element']['text'] );
		$attr_title = $link['element']['attributes']['title'];

		$markup = '<figure>';

		$markup .= '<img src="' . $attr_href . '" alt="' . $attr_text . '">';

		if ( ! empty( $attr_title ) ) {
			$markup .= '<figcaption>' . $attr_title . '</figcaption>';
		}

		$markup .= '</figure>';

		$inline = array(
			'extent'  => $link['extent'] + 1,
			'markup'  => $markup,
			'element' => array(
				'name'       => 'img',
				'attributes' => array(
					'src' => $attr_href,
					'alt' => $attr_text,
				),
			),
		);

		return $inline;
	}

	/**
	 * Retrieve the shortcode regular expression for searching.
	 *
	 * @return string A regex for grabbing shortcodes.
	 */
	protected function get_shortcode_regex() {
		$pattern = get_shortcode_regex();

		// don't match markdown link anchors that could be mistaken for shortcodes.
		$pattern .= '(?!\()';

		return "/$pattern/s";
	}

	/**
	 * Called to preserve WP shortcodes from being formatted by Markdown in any way.
	 *
	 * @param  string $text Text in which to preserve shortcodes.
	 * @return string Text with shortcodes replaced by a hash that will be restored later
	 */
	protected function shortcode_preserve( $text ) {
		$text = preg_replace_callback( $this->get_shortcode_regex(), array( $this, 'do_remove_text' ), $text );
		return $text;
	}

	/**
	 * Regex callback for text preservation
	 *
	 * @param  array $m Regex $matches array.
	 * @return string    A placeholder that will later be replaced by the original text
	 */
	protected function do_remove_text( $m ) {
		return $this->hash_block( $m[0] );
	}

	/**
	 * Call this to store a text block for later restoration.
	 *
	 * @param  string $text Text to preserve for later.
	 * @return string  Placeholder that will be swapped out later for the original text
	 */
	protected function hash_block( $text ) {
		$hash                              = md5( $text );
		$this->preserve_text_hash[ $hash ] = $text;
		$placeholder                       = $this->hash_maker( $hash );

		return $placeholder;
	}

	/**
	 * Preserve inline code block contents by HTML encoding them. Useful before getting to KSES stripping.
	 *
	 * @param  string $text Text that may need preserving.
	 * @return string Text that was preserved if needed
	 */
	public function single_line_code_preserve( $text ) {
		return preg_replace_callback( "/[`]{1}([^\n`]*?[^\n`])[`]{1}/", array( $this, 'do_single_line_code_preserve' ), $text );
	}

	/**
	 * Hide backticks inside fenced code blocks from single_line_code_preserve().
	 *
	 * Code blocks reach the parser decoded when they were escaped on save
	 * (issue #89); without this, "`a`" inside a block turned into <code>.
	 *
	 * @param  string $text Markdown content.
	 * @return string Markdown content with fenced backticks replaced.
	 */
	public function fenced_backticks_protect( $text ) {
		return preg_replace_callback(
			self::FENCE_PATTERN,
			function ( $matches ) {
				return $matches[1] . $matches[2] . "\n" . str_replace( '`', self::FENCED_BACKTICK, $matches[3] ) . "\n" . $matches[4];
			},
			$text
		);
	}

	/**
	 * Preserve code block contents by HTML encoding them. Useful before getting to KSES stripping.
	 *
	 * @param  string $text Markdown/HTML content.
	 * @return string       Markdown/HTML content with escaped code blocks
	 */
	public function codeblock_preserve( $text ) {
		return preg_replace_callback( self::FENCE_PATTERN, array( $this, 'do_codeblock_preserve' ), $text );
	}

	/**
	 * Regex callback for code block preservation.
	 *
	 * @param  array $matches Regex matches.
	 * @return string Codeblock with escaped interior
	 */
	public function do_codeblock_preserve( $matches ) {
		$block = stripslashes( $matches[3] );

		// Issue #209.
		$block = str_replace( '&#', '_!_!_', $block );

		// Escape backticks too.
		$block = str_replace( '`', '&#x60;', $block );
		$block = esc_html( $block );
		$block = str_replace( '\\', '\\\\', $block );
		$open  = $matches[1] . $matches[2] . "\n";
		$end   = "\n" . $matches[4];

		return $open . $block . $end;
	}

	/**
	 * Restore previously preserved (i.e. escaped) code block contents.
	 *
	 * @param  string $text Markdown/HTML content with escaped code blocks.
	 * @return string Markdown/HTML content
	 */
	public function codeblock_restore( $text ) {
		return preg_replace_callback( self::FENCE_PATTERN, array( $this, 'do_codeblock_restore' ), $text );
	}

	/**
	 * Regex callback for code block restoration (unescaping).
	 *
	 * @param  array $matches Regex matches.
	 * @return string Codeblock with unescaped interior
	 */
	public function do_codeblock_restore( $matches ) {
		$block = html_entity_decode( $matches[3], ENT_QUOTES );

		// Issue #209.
		$block = str_replace( '_!_!_', '&#', $block );

		$block = str_replace( '&#x60;', '`', $block );
		$open  = $matches[1] . $matches[2] . "\n";
		$end   = "\n" . $matches[4];

		return $open . $block . $end;
	}

	/**
	 * Restores any text preserved by $this->hash_block()
	 *
	 * @param  string $text Text that may have hashed preservation placeholders.
	 * @return string Text with hashed preseravtion placeholders replaced by original text
	 */
	protected function do_restore( $text ) {
		// Reverse hashes to ensure nested blocks are restored.
		$hashes = array_reverse( $this->preserve_text_hash, true );
		foreach ( $hashes as $hash => $value ) {
			$placeholder = $this->hash_maker( $hash );
			$text        = str_replace( $placeholder, $value, $text );
		}
		// Reset the hash.
		$this->preserve_text_hash = array();

		// Restore "`".
		$text = str_replace( '&#x60;', '`', $text );
		$text = str_replace( self::FENCED_BACKTICK, '`', $text );

		return $text;
	}

	/**
	 * Less glamorous than the Keymaker
	 *
	 * @param  string $hash An md5 hash.
	 * @return string A placeholder hash
	 */
	protected function hash_maker( $hash ) {
		return 'MARKDOWN_HASH' . $hash . 'MARKDOWN_HASH';
	}
}
