<?php
/**
 * Markdown text to HTML.
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

use Githuber\Post\Remote_Images;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Converts Markdown to the HTML stored in post_content, and escapes or
 * restores fenced code blocks around KSES.
 *
 * The steps and their order are the save contract pinned by the golden
 * files (docs/architecture.md 4.1.2).
 */
final class Converter {

	/**
	 * One parser per request. A second conversion in the same request
	 * continues ParsedownExtra's footnote numbering, as in 1.x.
	 *
	 * @var Parser|Parser_Extra|null
	 */
	private static $parser;

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Feature switches read once, when the converter is created.
	 *
	 * @var array<string, bool>
	 */
	private $features;

	/**
	 * Copies remote images when a save asks for it.
	 *
	 * @var Remote_Images
	 */
	private $remote_images;

	/**
	 * Remote URL => local URL of the images the last to_html() copied.
	 *
	 * @var array<string, string>
	 */
	private $last_image_replacements = array();

	/**
	 * Read the settings that change the output.
	 *
	 * @param Settings           $settings      Plugin settings.
	 * @param Remote_Images|null $remote_images Remote image copier; a new one when null.
	 */
	public function __construct( Settings $settings, ?Remote_Images $remote_images = null ) {
		$this->settings      = $settings;
		$this->remote_images = $remote_images ? $remote_images : new Remote_Images();
		$this->features      = array(
			'task_list' => $settings->is_yes( 'support_task_list', 'githuber_extensions' ),
			'katex'     => $settings->is_yes( 'support_katex', 'githuber_modules' ),
			'mathjax'   => $settings->is_yes( 'support_mathjax', 'githuber_modules' ),
		);
	}

	/**
	 * Forget the request's parser. For tests, which run many requests in one
	 * process.
	 */
	public static function reset() {
		self::$parser = null;
	}

	/**
	 * The request's parser: Parser_Extra when Markdown Extra is on.
	 *
	 * Parsedown's safe mode is deliberately off. It escapes the markup this
	 * plugin inserts before parsing (inline code, keyboard keys, inline math)
	 * and all raw HTML, which broke posts saved with 1.17.0. Script is
	 * removed by KSES for users without unfiltered_html; see
	 * tests/php/integration/test-security.php.
	 *
	 * @return Parser|Parser_Extra
	 */
	public function parser() {
		if ( ! self::$parser ) {
			if ( $this->settings->is_yes( 'support_mardown_extra', 'githuber_extensions' ) ) {
				self::$parser = new Parser_Extra( $this->settings );
			} else {
				self::$parser = new Parser( $this->settings );
			}
		}

		return self::$parser;
	}

	/**
	 * Convert Markdown to HTML.
	 *
	 * @param string $text Markdown content.
	 * @param array  $args {
	 *     Optional arguments.
	 *
	 *     @type bool $unslash             Expect and return slashed text. Default true.
	 *     @type bool $decode_code_blocks  Fenced code is already HTML-encoded and is decoded
	 *                                     before parsing. Default: the decode_code_blocks option.
	 *     @type bool $fetch_remote_images Download remote images and point the HTML at the copies.
	 *                                     Default false.
	 *     @type int  $post_id             Post the copies belong to (their file name). Default 0.
	 * }
	 * @return string HTML.
	 */
	public function to_html( $text, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'unslash'             => true,
				'decode_code_blocks'  => $this->settings->is_yes( 'decode_code_blocks', 'githuber_preferences' ),
				'fetch_remote_images' => false,
				'post_id'             => 0,
			)
		);

		$this->last_image_replacements = array();

		if ( $args['unslash'] ) {
			$text = wp_unslash( $text );
		}

		// Ensure paragraphs are separated.
		$text = str_replace( array( '</p><p>', "</p>\n<p>" ), "</p>\n\n<p>", $text );

		// The visual editor adds <p>s.
		$text = $this->parser()->remove_bare_p_tags( $text );

		// An encoded > at the start of a line breaks blockquotes.
		$text = preg_replace( '/^&gt;/m', '>', $text );

		if ( $args['decode_code_blocks'] ) {
			$text = $this->restore_code_blocks( $text );
		}

		$text = $this->parser()->transform( $text );

		if ( $args['fetch_remote_images'] ) {
			$localized = $this->remote_images->localize( $text, (int) $args['post_id'] );

			$text                          = $localized['html'];
			$this->last_image_replacements = $localized['replacements'];
		}

		if ( $this->features['task_list'] ) {
			$text = Task_List::parse( $text );
		}

		if ( $this->features['katex'] ) {
			$text = Inline_Math::katex( $text );
		}

		if ( $this->features['mathjax'] ) {
			$text = Inline_Math::mathjax( $text );
		}

		// Markdown adds trailing spaces to make itself work.
		$text = rtrim( $text );

		if ( $args['unslash'] ) {
			$text = wp_slash( $text );
		}

		return $text;
	}

	/**
	 * Remote URL => local URL of the images the last to_html() copied, for
	 * the caller to apply to the Markdown as well.
	 *
	 * @return array<string, string>
	 */
	public function last_image_replacements() {
		return $this->last_image_replacements;
	}

	/**
	 * HTML-encode the inside of fenced code blocks, so KSES leaves it alone.
	 *
	 * @param string $text Markdown content.
	 * @return string
	 */
	public function preserve_code_blocks( $text ) {
		return $this->parser()->codeblock_preserve( $text );
	}

	/**
	 * Undo preserve_code_blocks().
	 *
	 * @param string $text Markdown content with escaped code blocks.
	 * @return string
	 */
	public function restore_code_blocks( $text ) {
		return self::fix_issue_209( $this->parser()->codeblock_restore( $text ) );
	}

	/**
	 * Turn the `_!_!_` marker, which stands for `&#` inside code blocks, into
	 * `&amp;#` (issue #209).
	 *
	 * @param string $text Content.
	 * @return string
	 */
	public static function fix_issue_209( $text ) {
		return str_replace( '_!_!_', '&amp;#', $text );
	}
}
