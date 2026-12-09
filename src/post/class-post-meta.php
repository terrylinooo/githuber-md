<?php
/**
 * The plugin's post meta.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Meta keys and the reads and writes of the Markdown flag and the feature
 * values.
 */
final class Post_Meta {

	/**
	 * Post type feature that marks types edited in Markdown.
	 *
	 * @var string
	 */
	const POST_TYPE_SUPPORT = 'githuber_markdown';

	/**
	 * Set on a post (and its revisions) saved as Markdown.
	 *
	 * @var string
	 */
	const MARKDOWN = '_is_githuber_markdown';

	/**
	 * Jetpack Markdown's flag; posts with it open as Markdown too.
	 *
	 * @var string
	 */
	const JETPACK_MARKDOWN = '_wpcom_is_markdown';

	/**
	 * Per-post switch: '' (follow the settings), 'yes' or 'no'.
	 *
	 * @var string
	 */
	const ENABLED = '_is_githuber_markdown_enabled';

	/**
	 * Prism languages used, comma-separated.
	 *
	 * @var string
	 */
	const PRISM = '_githuber_prismjs';

	/**
	 * Languages of highlight.js used, comma-separated.
	 *
	 * @var string
	 */
	const HIGHLIGHT = '_githuber_highlightjs';

	/**
	 * Sequence diagram used.
	 *
	 * @var string
	 */
	const SEQUENCE = '_is_githuber_sequence';

	/**
	 * Flowchart used.
	 *
	 * @var string
	 */
	const FLOWCHART = '_is_githuber_flow_chart';

	/**
	 * KaTeX used.
	 *
	 * @var string
	 */
	const KATEX = '_is_githuber_katex';

	/**
	 * MathJax used.
	 *
	 * @var string
	 */
	const MATHJAX = '_is_githuber_mathjax';

	/**
	 * Mermaid used.
	 *
	 * @var string
	 */
	const MERMAID = '_is_githuber_mermaid';

	/**
	 * Whether a post is stored as Markdown (by this plugin or by Jetpack).
	 *
	 * @param int|false $post_id Post ID.
	 * @return bool
	 */
	public static function has_markdown( $post_id ) {
		return get_metadata( 'post', $post_id, self::MARKDOWN, true ) || get_metadata( 'post', $post_id, self::JETPACK_MARKDOWN, true );
	}

	/**
	 * Remove this plugin's Markdown flag from a post, not from its revisions
	 * (decision A1). delete_metadata() is used for the same reason as in
	 * mark_as_markdown().
	 *
	 * @param int $post_id Post ID.
	 */
	public static function unmark_as_markdown( $post_id ) {
		delete_metadata( 'post', $post_id, self::MARKDOWN );
	}

	/**
	 * Flag a post or revision as Markdown. update_metadata() is used instead
	 * of update_post_meta(), which would write to a revision's parent.
	 *
	 * @param int $post_id Post or revision ID.
	 * @return bool Whether the value was written.
	 */
	public static function mark_as_markdown( $post_id ) {
		return (bool) update_metadata( 'post', $post_id, self::MARKDOWN, true );
	}

	/**
	 * Store the feature values of a save. The calls, their order and the
	 * values are part of the save contract (golden `.json` files).
	 *
	 * @param int|false $post_id Post ID.
	 * @param array     $values  Meta values from Feature_Detector::detect().
	 */
	public static function store_features( $post_id, array $values ) {
		foreach ( array( self::PRISM, self::HIGHLIGHT, self::SEQUENCE, self::FLOWCHART ) as $key ) {
			delete_metadata( 'post', $post_id, $key );
		}

		foreach ( $values as $key => $value ) {
			update_metadata( 'post', $post_id, $key, $value );
		}
	}

	/**
	 * Post types edited in Markdown: the enabled list (empty means post and
	 * page) through the two filters, plus revisions.
	 *
	 * @param Settings $settings Plugin settings.
	 * @return string[]
	 */
	public static function supported_post_types( Settings $settings ) {
		$post_types = $settings->get( 'enable_markdown_for_post_types', 'githuber_markdown' );

		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		$post_types = array_values( (array) $post_types );

		/**
		 * Filters the post types edited in Markdown.
		 *
		 * @since 2.0.0
		 *
		 * @param string[] $post_types Post type names.
		 */
		$post_types = apply_filters( 'githuber_md_supported_post_types', $post_types );

		/**
		 * Filters the post types edited in Markdown. The misspelt name is
		 * kept for existing code; githuber_md_supported_post_types runs first.
		 *
		 * @since 1.6.0
		 *
		 * @param string[] $post_types Post type names.
		 */
		$post_types = apply_filters( 'githuber_md_suppot_post_types', $post_types );

		$post_types[] = 'revision';

		return $post_types;
	}

	/**
	 * Per-post switch value of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string|false '' when unset; false for an invalid ID.
	 */
	public static function enabled( $post_id ) {
		return get_metadata( 'post', $post_id, self::ENABLED, true );
	}

	/**
	 * Whether a post is edited and saved as Markdown: the post type supports Markdown and the post does
	 * not prefer the rich editor. For a revision, its parent decides. For
	 * $post_id = 0 (a post created in one call) only the post type and
	 * richeditor_by_default count.
	 *
	 * @param int    $post_id   Post ID, 0 for a post that has none yet.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function is_markdown_active( int $post_id, string $post_type ): bool {
		if ( 'revision' === $post_type && $post_id ) {
			$post_id   = (int) wp_get_post_parent_id( $post_id );
			$post_type = (string) get_post_type( $post_id );
		}

		if ( '' === $post_type || ! post_type_supports( $post_type, self::POST_TYPE_SUPPORT ) ) {
			return false;
		}

		return ! self::prefers_rich_editor( $post_id, new Settings() );
	}

	/**
	 * Whether a post goes to the rich editor whatever its type: an explicit
	 * per-post value always wins; without one, a post that already is
	 * Markdown (either flag) stays Markdown, and only a post that is not
	 * Markdown yet follows richeditor_by_default (round 3 ruling).
	 *
	 * @param int      $post_id  Post ID, 0 for none.
	 * @param Settings $settings Plugin settings.
	 * @return bool
	 */
	public static function prefers_rich_editor( int $post_id, Settings $settings ): bool {
		$per_post = $post_id ? (string) self::enabled( $post_id ) : '';

		if ( 'no' === $per_post ) {
			return true;
		}

		if ( 'yes' === $per_post ) {
			return false;
		}

		return $settings->is_yes( 'richeditor_by_default', 'githuber_preferences' ) && ! self::has_markdown( $post_id );
	}
}
