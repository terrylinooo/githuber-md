<?php
/**
 * Which front-end features a post's HTML needs.
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

use Githuber\Post\Post_Meta;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the stored HTML and returns the feature meta values to store with
 * the post: the Prism and highlight.js languages used, and whether diagrams
 * and math appear. A value is only set when its module is switched on.
 */
final class Feature_Detector {

	/**
	 * Module switches read once, when the detector is created.
	 *
	 * @var array<string, bool>
	 */
	private $enabled;

	/**
	 * Language tables, loaded on first use.
	 *
	 * @var array|null
	 */
	private static $languages;

	/**
	 * Read the module switches.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->enabled = array();

		foreach ( array( 'prism', 'highlight', 'sequence_diagram', 'flowchart', 'mermaid', 'katex', 'mathjax' ) as $module ) {
			$this->enabled[ $module ] = $settings->is_yes( "support_{$module}", 'githuber_modules' );
		}
	}

	/**
	 * Feature meta values for the HTML, keyed by meta key, in the order the
	 * values are written.
	 *
	 * @param string $html Unslashed post HTML.
	 * @return array
	 */
	public function detect( $html ) {
		$languages = self::languages();
		$prism     = array();
		$highlight = array();
		$found     = array_fill_keys( array( 'sequence', 'flowchart', 'mermaid', 'katex', 'mathjax' ), false );

		if ( preg_match_all( '/<code class="language-([a-z\-0-9]+)"/', $html, $matches ) > 0 && ! empty( $matches[1] ) ) {
			foreach ( $matches[1] as $match ) {
				if ( ! empty( $languages['prism']['codes'][ $match ] ) ) {
					$prism[ $match ] = $match;
				}

				// Components that need a parent component loaded first.
				if ( ! empty( $languages['prism']['parents'][ $match ] ) ) {
					foreach ( $languages['prism']['parents'][ $match ] as $parent ) {
						if ( empty( $prism[ $parent ] ) ) {
							$prism[ $parent ] = $parent;
						}
					}
				}

				if ( ! empty( $languages['highlight'][ $match ] ) ) {
					$highlight[ $match ] = $match;
				}

				if ( 'seq' === $match || 'sequence' === $match ) {
					$found['sequence'] = true;
				}

				if ( 'flow' === $match || 'flowchart' === $match ) {
					$found['flowchart'] = true;
				}

				if ( 'mermaid' === $match || 'katex' === $match || 'mathjax' === $match ) {
					$found[ $match ] = true;
				}
			}
		}

		if ( false !== strpos( $html, '<code class="katex-inline">' ) ) {
			$found['katex'] = true;
		}

		if ( false !== strpos( $html, '<code class="mathjax-inline language-mathjax">' ) ) {
			$found['mathjax'] = true;
		}

		return array(
			Post_Meta::PRISM     => $this->enabled['prism'] && $prism ? implode( ',', $prism ) : '',
			Post_Meta::HIGHLIGHT => $this->enabled['highlight'] && $highlight ? implode( ',', $highlight ) : '',
			Post_Meta::SEQUENCE  => $this->enabled['sequence_diagram'] && $found['sequence'],
			Post_Meta::FLOWCHART => $this->enabled['flowchart'] && $found['flowchart'],
			Post_Meta::MERMAID   => $this->enabled['mermaid'] && $found['mermaid'],
			Post_Meta::KATEX     => $this->enabled['katex'] && $found['katex'],
			Post_Meta::MATHJAX   => $this->enabled['mathjax'] && $found['mathjax'],
		);
	}

	/**
	 * The Prism and highlight.js language tables.
	 *
	 * @return array
	 */
	private static function languages() {
		if ( null === self::$languages ) {
			self::$languages = array(
				'prism'     => require __DIR__ . '/data/prism-languages.php',
				'highlight' => require __DIR__ . '/data/highlight-languages.php',
			);
		}

		return self::$languages;
	}
}
