<?php
/**
 * Front-end output that is not a script.
 *
 * @package Githuber
 */

namespace Githuber\Frontend;

use Githuber\Settings;
use Githuber\View;

defined( 'ABSPATH' ) || exit;

/**
 * The inline `md-style` stylesheet, the `the_content` filters (TOC block,
 * smart quotes, ampersands) and switching off WordPress's emoji when the
 * plugin's own emoji module is on.
 */
final class Frontend {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Hooks added when the plugin boots, before wp_loaded.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );

		if ( $this->settings->is_yes( 'support_emojify', 'githuber_modules' ) ) {
			add_action( 'init', array( $this, 'disable_wp_emoji' ) );
		}
	}

	/**
	 * The `the_content` filters, added on wp_loaded after the front-end
	 * modules, in the order of 1.x.
	 */
	public function register_content_filters() {
		if ( $this->settings->is_yes( 'support_toc', 'githuber_modules' ) && $this->settings->is_yes( 'display_toc_in_post', 'githuber_modules' ) ) {
			add_filter( 'the_content', array( $this, 'prepend_toc_block' ) );
		}

		if ( ! $this->settings->is_yes( 'smart_quotes', 'githuber_preferences' ) ) {
			remove_filter( 'the_content', 'wptexturize' );
		}

		if ( $this->settings->is_yes( 'restore_ampersands', 'githuber_preferences' ) ) {
			add_filter( 'the_content', array( $this, 'restore_ampersands' ) );
		}
	}

	/**
	 * `wp_enqueue_scripts`: the inline stylesheet, whitespace collapsed.
	 */
	public function enqueue_style() {
		wp_register_style( 'md-style', false, array(), GITHUBER_PLUGIN_VERSION );
		wp_enqueue_style( 'md-style' );
		wp_add_inline_style( 'md-style', $this->style() );
	}

	/**
	 * The inline CSS (views/assets/css.php).
	 *
	 * @return string
	 */
	public function style() {
		return preg_replace( '/\s+/', ' ', View::render( 'assets/css', array( 'settings' => $this->settings ) ) );
	}

	/**
	 * `the_content`: the TOC container before the content of a single post.
	 * The string, including its tabs and line breaks, is pinned by the golden
	 * display files.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function prepend_toc_block( $content ) {
		if ( ! is_single() ) {
			return $content;
		}

		$css = $this->settings->get( 'post_toc_float', 'githuber_modules' );

		if ( $this->settings->is_yes( 'post_toc_border', 'githuber_modules' ) ) {
			$css .= ' with-border';
		}

		// The tabs are those of the 1.x source line the string came from.
		$indent = "\n\t\t\t\t\t\t";

		return '<div class="post-toc-block float-' . esc_attr( $css ) . '"> '
			. $indent . '<div class="post-toc-header">' . __( 'Table of Contents', 'wp-githuber-md' ) . '</div>'
			. $indent . '<nav id="md-post-toc" class="md-post-toc"></nav>'
			. $indent . '</div>' . $content;
	}

	/**
	 * `the_content`: `&amp;` back to `&` in link attributes.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function restore_ampersands( $content ) {
		return preg_replace_callback(
			'|<a\b([^>]*)>(.*?)</a>|',
			function ( $matches ) {
				// An "&" that separates URL parameters, or a doubly encoded
				// one (`&amp;amp;`). One that would begin another character
				// reference after the change (`&amp;#58;`, `&amp;colon;`)
				// stays encoded: the browser would decode the reference and
				// see another URL than the one stored.
				return '<a' . preg_replace( '/&amp;(?!#|(?!amp;)[a-z][a-z0-9]*;)/i', '&', $matches[1] ) . '>' . $matches[2] . '</a>';
			},
			$content
		);
	}

	/**
	 * `init`: switch WordPress's emoji off; the emoji module replaces it.
	 * From the Disable Emojis plugin (https://wordpress.org/plugins/disable-emojis/).
	 */
	public function disable_wp_emoji() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		add_filter( 'tiny_mce_plugins', array( $this, 'remove_tinymce_emoji' ) );
		add_filter( 'wp_resource_hints', array( $this, 'remove_emoji_dns_prefetch' ), 10, 2 );
	}

	/**
	 * `tiny_mce_plugins`: drop the TinyMCE emoji plugin.
	 *
	 * @param array $plugins TinyMCE plugins.
	 * @return array
	 */
	public function remove_tinymce_emoji( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpemoji' ) );
		}
		return array();
	}

	/**
	 * `wp_resource_hints`: drop the emoji CDN from the DNS prefetch hints.
	 *
	 * @param array  $urls          URLs to print for resource hints.
	 * @param string $relation_type The relation type the URLs are printed for.
	 * @return array
	 */
	public function remove_emoji_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' === $relation_type ) {
			foreach ( $urls as $key => $url ) {
				if ( false !== strpos( $url, 'https://s.w.org/images/core/emoji/' ) ) {
					unset( $urls[ $key ] );
				}
			}
		}
		return $urls;
	}
}
