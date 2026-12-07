<?php
/**
 * Markdown Extra parser (ParsedownExtra).
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

use Githuber\Settings;
use Githuber_ParsedownExtra;

defined( 'ABSPATH' ) || exit;

/**
 * ParsedownExtra with the plugin's extensions. Used when Markdown Extra is
 * on.
 */
class Parser_Extra extends Githuber_ParsedownExtra {

	use Parser_Extensions;

	/**
	 * Stands in for "`" inside fenced code blocks while the text is parsed.
	 * Letters only, so Parsedown leaves it alone in code.
	 *
	 * @var string
	 */
	const FENCED_BACKTICK = 'GITHUBERFENCEDBACKTICKe1f0d4';

	/**
	 * A fenced code block as this plugin finds it around KSES: three
	 * backticks or three tildes (never a mix, which Parsedown does not take
	 * for a fence either), an optional language, and the same fence again.
	 *
	 * @var string
	 */
	const FENCE_PATTERN = "/^(\t*(?:`{3}|~{3}))([^`\n]+)?\n([\s\S]*?)\n(\\1)/m";

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the figure syntax and shortcode preservation from the settings.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		parent::__construct();

		$this->settings = $settings;

		// An unsaved option means on: only 'no' turns the figure syntax off.
		if ( $settings->is_not_no( 'support_html_figure', 'githuber_extensions' ) ) {
			$this->InlineTypes['%']  = array( 'Figure' );
			$this->inlineMarkerList .= '%';
		}

		if ( 'no' === $settings->get( 'allow_shortcode', 'githuber_preferences' ) ) {
			$this->preserve_shortcodes = false;
		}
	}

	/**
	 * Guard the DOM reshuffle ParsedownExtra does on a raw HTML block.
	 *
	 * ParsedownExtra (0.8.1 and 0.9.0) assumes loadHTML() produced <html><body>… and
	 * dereferences firstChild->firstChild->firstChild without checking. A
	 * block whose markup is a bare <head>, a stray closing tag or a
	 * self-closing element leaves that chain null, and PHP 8 turns the
	 * replaceChild() call into a TypeError: saving or previewing such a post
	 * returns a 500. The block is handed back untouched when the structure
	 * is not there; the rest of the parse is unchanged.
	 *
	 * @param string $element_markup Raw HTML block.
	 * @return string
	 */
	protected function processTag( $element_markup ) {
		$original = $element_markup;

		libxml_use_internal_errors( true );

		$document = new \DOMDocument();

		// loadHTML() reads bytes as ISO-8859-1: hand it every non-ASCII
		// character as a numeric entity. This is what ParsedownExtra's
		// mb_convert_encoding( …, 'HTML-ENTITIES', … ) did, without its PHP 8.2
		// deprecation; ASCII, and with it every tag and entity, is left alone.
		// Bytes that are not valid UTF-8 are dropped, as they were there,
		// rather than turned into "?".
		$substitute = mb_substitute_character();
		mb_substitute_character( 'none' );
		$element_markup = mb_scrub( $element_markup, 'UTF-8' );
		mb_substitute_character( $substitute );

		$element_markup = mb_encode_numericentity( $element_markup, array( 0x80, 0x10FFFF, 0, 0x1FFFFF ), 'UTF-8' );

		$document->loadHTML( $element_markup );

		if ( $document->doctype ) {
			$document->removeChild( $document->doctype );
		}

		$root  = $document->firstChild;
		$inner = ( $root && $root->firstChild ) ? $root->firstChild->firstChild : null;

		// The chain ParsedownExtra relies on is incomplete: leave the block as it came in.
		if ( ! $root || ! $inner ) {
			libxml_clear_errors();
			return $original;
		}

		$document->replaceChild( $inner, $root );

		if ( ! $document->documentElement ) {
			libxml_clear_errors();
			return $original;
		}

		$element_text = '';

		if ( '1' === $document->documentElement->getAttribute( 'markdown' ) ) {
			foreach ( $document->documentElement->childNodes as $node ) {
				$element_text .= $document->saveHTML( $node );
			}

			$document->documentElement->removeAttribute( 'markdown' );

			$element_text = "\n" . $this->text( $element_text ) . "\n";
		} else {
			foreach ( $document->documentElement->childNodes as $node ) {
				$node_markup = $document->saveHTML( $node );

				if ( $node instanceof \DOMElement && ! in_array( $node->nodeName, $this->textLevelElements, true ) ) {
					$element_text .= $this->processTag( $node_markup );
				} else {
					$element_text .= $node_markup;
				}
			}
		}

		// Because we don't want markup to get encoded.
		$document->documentElement->nodeValue = 'placeholder\x1A';

		$markup = $document->saveHTML( $document->documentElement );
		$markup = str_replace( 'placeholder\x1A', $element_text, $markup );

		libxml_clear_errors();

		return $markup;
	}

	/**
	 * Regex callback for inline code preservation.
	 *
	 * Keyboard style: text wrapped in "{" and "}" becomes a key and loses its
	 * braces (Parser differs, F4).
	 *
	 * @param array $matches Regex matches.
	 * @return string Inline code with escaped interior.
	 */
	public function do_single_line_code_preserve( $matches ) {
		if ( $this->settings->is_yes( 'support_inline_code_keyboard_style', 'githuber_extensions' ) ) {
			$first_char = substr( $matches[1], 0, 1 );
			$last_char  = substr( $matches[1], -1 );

			if ( '{' === $first_char && '}' === $last_char ) {
				return '<code class="kb-btn">' . $this->hash_block( esc_html( substr( $matches[1], 1, -1 ) ) ) . '</code>';
			}
		}
		return '<code>' . $this->hash_block( esc_html( $matches[1] ) ) . '</code>';
	}
}
