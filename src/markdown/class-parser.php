<?php
/**
 * Markdown parser (Parsedown).
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

use Githuber\Settings;
use Githuber_Parsedown;

defined( 'ABSPATH' ) || exit;

/**
 * Parsedown with the plugin's extensions. Used when Markdown Extra is off.
 */
class Parser extends Githuber_Parsedown {

	use Parser_Extensions;

	/**
	 * Stands in for "`" inside fenced code blocks while the text is parsed.
	 * Letters only, so Parsedown leaves it alone in code.
	 *
	 * @var string
	 */
	const FENCED_BACKTICK = 'GITHUBERFENCEDBACKTICKe1f0d4';

	/**
	 * A fenced code block as this plugin finds it around KSES: three or more
	 * backticks or tildes (never a mix, which Parsedown does not take for a
	 * fence either), an optional language, and a fence of the same length
	 * again. A longer fence can hold a shorter one, as in a Markdown
	 * example that shows a code block.
	 *
	 * @var string
	 */
	const FENCE_PATTERN = "/^(\t*(?:`{3,}|~{3,}))([^`~\n]+)?\n([\s\S]*?)\n(\\1)(?![`~])/m";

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
	 * Regex callback for inline code preservation.
	 *
	 * Keyboard style: text that ends with "}" and does not start with "{"
	 * becomes a key and keeps its braces (Parser_Extra differs, F4).
	 *
	 * @param array $matches Regex matches.
	 * @return string Inline code with escaped interior.
	 */
	public function do_single_line_code_preserve( $matches ) {
		if ( $this->settings->is_yes( 'support_inline_code_keyboard_style', 'githuber_extensions' ) ) {
			if ( '}' === substr( $matches[1], -1 ) && '{' !== substr( $matches[1], 0, 1 ) ) {
				return '<code class="kb-btn">' . $this->hash_block( esc_html( $matches[1] ) ) . '</code>';
			}
		}
		return '<code>' . $this->hash_block( esc_html( $matches[1] ) ) . '</code>';
	}
}
