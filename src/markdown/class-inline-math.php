<?php
/**
 * Inline math markup.
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

defined( 'ABSPATH' ) || exit;

/**
 * Turns inline code written as `$$…$$` (KaTeX) or `$…$` (MathJax) into the
 * code elements the front-end renderers look for.
 */
final class Inline_Math {

	/**
	 * Entities that Parsedown wrote into the code, and what they stand for.
	 *
	 * `&lt;` is not among them: a decoded "<" would let the formula open an
	 * HTML tag. The renderers read the element's text, where `&lt;` is "<"
	 * anyway.
	 *
	 * @var string[]
	 */
	const ENTITIES = array( '&gt;', '&quot;', '&#039;', '&#038;', '&amp;', "\n", "\r" );

	/**
	 * Replacements for ENTITIES.
	 *
	 * @var string[]
	 */
	const CHARACTERS = array( '>', '"', "'", '&', '&', ' ', ' ' );

	/**
	 * `<code>$$…$$</code>` → `<code class="katex-inline">…</code>`.
	 *
	 * @param string $content HTML content.
	 * @return string
	 */
	public static function katex( $content ) {
		$regex  = '%<code>\$\$((?:[^$]+ |(?<=(?<!\\\\)\\\\)\$ )+)(?<!\\\\)\$\$<\/code>%ix';
		$result = preg_replace_callback(
			$regex,
			function ( $matches ) {
				if ( ! empty( $matches[1] ) ) {
					return '<code class="katex-inline">' . trim( str_replace( self::ENTITIES, self::CHARACTERS, $matches[1] ) ) . '</code>';
				}
			},
			$content
		);

		if ( ! empty( $result ) ) {
			return $result;
		}

		return $content;
	}

	/**
	 * `<code>$…$</code>` → `<code class="mathjax-inline language-mathjax">…</code>`.
	 *
	 * @param string $content HTML content.
	 * @return string
	 */
	public static function mathjax( $content ) {
		$regex  = '%<code>\$((?:[^$]+ |(?<=(?<!\\\\)\\\\)\$ )+)(?<!\\\\)\$<\/code>%ix';
		$result = preg_replace_callback(
			$regex,
			function ( $matches ) {
				if ( ! empty( $matches[1] ) ) {
					return '<code class="mathjax-inline language-mathjax">' . trim( str_replace( self::ENTITIES, self::CHARACTERS, $matches[1] ) ) . '</code>';
				}
			},
			$content
		);

		if ( ! empty( $result ) ) {
			return $result;
		}

		return $content;
	}
}
