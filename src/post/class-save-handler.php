<?php
/**
 * Converts Markdown on save.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use Githuber\Markdown\Converter;
use Githuber\Markdown\Feature_Detector;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The save path (docs/architecture.md 5.1): Markdown goes to
 * post_content_filtered, its HTML to post_content, and the post is flagged
 * as Markdown.
 *
 * Partly from Jetpack's Markdown module (GPL):
 * https://github.com/Automattic/jetpack/blob/master/modules/markdown/easy-markdown.php
 */
final class Save_Handler {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Markdown converter.
	 *
	 * @var Converter
	 */
	private $converter;

	/**
	 * Feature detector.
	 *
	 * @var Feature_Detector
	 */
	private $detector;

	/**
	 * Saves waiting for wp_insert_post to flag them: post IDs, parent IDs of
	 * revisions, and the HTML of a post that had no ID yet.
	 *
	 * @var array
	 */
	private $monitoring = array(
		'post'   => array(),
		'parent' => array(),
	);

	/**
	 * Posts whose stale Markdown flag goes on wp_insert_post (decision A1).
	 *
	 * @var array<int, true>
	 */
	private $stale = array();

	/**
	 * Whether preserve_code_blocks() escaped the content now being saved.
	 *
	 * @var bool
	 */
	private $code_blocks_preserved = false;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings         $settings  Plugin settings.
	 * @param Converter        $converter Markdown converter.
	 * @param Feature_Detector $detector  Feature detector.
	 */
	public function __construct( Settings $settings, Converter $converter, Feature_Detector $detector ) {
		$this->settings  = $settings;
		$this->converter = $converter;
		$this->detector  = $detector;
	}

	/**
	 * `content_save_pre`, priority 1: escape code blocks before KSES sees
	 * them.
	 *
	 * @param string $text Post content.
	 * @return string Post content with code blocks escaped.
	 */
	public function preserve_code_blocks( $text ) {
		$this->code_blocks_preserved = true;
		return $this->converter->preserve_code_blocks( $text );
	}

	/**
	 * `wp_insert_post_data`: convert the Markdown and store both versions.
	 *
	 * A post that is not edited as Markdown (Post_Meta::is_markdown_active(),
	 * decision A2) is stored as sent.
	 *
	 * @param array $post_data Slashed post data about to be stored.
	 * @param array $postarr   Slashed data passed to wp_insert_post().
	 * @return array
	 */
	public function filter_post_data( $post_data, $postarr ) {
		$post_id   = isset( $postarr['ID'] ) ? $postarr['ID'] : false;
		$supported = post_type_supports( $post_data['post_type'], Post_Meta::POST_TYPE_SUPPORT );

		if ( ! $supported || ! $this->is_markdown_active( $post_data, $postarr ) ) {
			// It may have been a Markdown post before.
			if ( ! $supported && Post_Meta::has_markdown( $post_id ) && ! empty( $post_data['post_content_filtered'] ) ) {
				$post_data['post_content_filtered'] = '';
			}

			$post_data = $this->clear_stale_markdown( $post_data, $postarr );

			// content_save_pre has no post type to go by and already escaped
			// the code blocks. Undo that.
			$post_data['post_content']   = $this->converter->restore_code_blocks( $post_data['post_content'] );
			$this->code_blocks_preserved = false;
			return $post_data;
		}

		// Revisions are already in the right place, except when restoring
		// (see Revisions). Quick edit sends the HTML; it must not replace the
		// Markdown (https://github.com/Automattic/jetpack/issues/636).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verified the quick edit nonce.
		if ( 'revision' !== $post_data['post_type'] && ! isset( $_POST['_inline_edit'] ) ) {
			$post_data = $this->convert( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ) );
		} elseif ( 0 === strpos( $post_data['post_name'], $post_data['post_parent'] . '-autosave' ) ) {
			// An autosave revision, used for previews.
			$post_data = $this->convert( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ) );
		}

		// Flag the post on wp_insert_post.
		if ( $post_id ) {
			$this->monitoring['post'][ $post_id ] = true;
		} else {
			$this->monitoring['content'] = wp_unslash( $post_data['post_content'] );
		}

		if ( 'revision' === $postarr['post_type'] && Post_Meta::has_markdown( $postarr['post_parent'] ) ) {
			$this->monitoring['parent'][ $postarr['post_parent'] ] = true;
		}

		Post_Meta::store_features( $post_id, $this->detector->detect( wp_unslash( $post_data['post_content'] ) ) );

		$post_data['post_content'] = Converter::fix_issue_209( $post_data['post_content'] );

		// Revisions are not converted; do not let their flag leak into the next save.
		$this->code_blocks_preserved = false;

		return $post_data;
	}

	/**
	 * `wp_insert_post_data`, also on its own for a request whose post is not
	 * edited as Markdown (decision A1, 5.6): a Markdown post the user
	 * switched to the rich editor (per-post value `no`) is saved from it, so
	 * its Markdown source is stale. It is emptied, and the flag goes on
	 * wp_insert_post. Revisions, older ones included, are left alone.
	 *
	 * @param array $post_data Slashed post data about to be stored.
	 * @param array $postarr   Slashed data passed to wp_insert_post().
	 * @return array
	 */
	public function clear_stale_markdown( $post_data, $postarr ) {
		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;

		if ( $post_id && 'revision' !== $post_data['post_type'] && 'no' === Post_Meta::enabled( $post_id ) && Post_Meta::has_markdown( $post_id ) ) {
			$post_data['post_content_filtered'] = '';
			$this->stale[ $post_id ]            = true;
		}

		return $post_data;
	}

	/**
	 * `wp_insert_post`: flag the saved post, or the revision of a Markdown
	 * post, as Markdown; drop the flag of a post with stale Markdown.
	 *
	 * @param int $post_id ID of the post just stored.
	 */
	public function mark_saved_post( $post_id ) {
		if ( isset( $this->stale[ $post_id ] ) ) {
			unset( $this->stale[ $post_id ] );
			Post_Meta::unmark_as_markdown( $post_id );
			return;
		}

		$post_parent = get_post_field( 'post_parent', $post_id );

		// A post that had no ID yet: compare the content that was just saved.
		if ( isset( $this->monitoring['content'] ) && get_post_field( 'post_content', $post_id ) === $this->monitoring['content'] ) {
			unset( $this->monitoring['content'] );
			Post_Meta::mark_as_markdown( $post_id );
		}

		if ( isset( $this->monitoring['post'][ $post_id ] ) ) {
			unset( $this->monitoring['post'][ $post_id ] );
			Post_Meta::mark_as_markdown( $post_id );
		} elseif ( isset( $this->monitoring['parent'][ $post_parent ] ) ) {
			unset( $this->monitoring['parent'][ $post_parent ] );
			Post_Meta::mark_as_markdown( $post_id );
		}
	}

	/**
	 * Move the Markdown to post_content_filtered and store its HTML in
	 * post_content. Shared by a normal save, an autosave revision and the
	 * preview (Preview_Renderer), so the preview cannot drift from the save.
	 *
	 * Reads and clears the flag set by preserve_code_blocks() on this same
	 * instance.
	 *
	 * @param array $post_data           Slashed post data; post_content holds the Markdown.
	 * @param bool  $fetch_remote_images Whether to download remote images.
	 * @param int   $post_id             The post being saved (the copies' file name).
	 * @return array
	 */
	public function convert( array $post_data, bool $fetch_remote_images, int $post_id = 0 ): array {
		$args = $this->args_for_save( $fetch_remote_images );

		$args['post_id'] = $post_id;

		$post_data['post_content_filtered'] = $post_data['post_content'];
		$post_data['post_content']          = $this->converter->to_html( $post_data['post_content'], $args );

		// The Markdown points at the copies too.
		foreach ( $this->converter->last_image_replacements() as $remote => $local ) {
			$post_data['post_content_filtered'] = str_replace( $remote, $local, $post_data['post_content_filtered'] );
		}

		// Core's filter, run again on the HTML so KSES checks what is stored.
		$post_data['post_content'] = apply_filters( 'content_save_pre', $post_data['post_content'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		// That filter ran preserve_code_blocks() on HTML; it says nothing about the next save.
		$this->code_blocks_preserved = false;

		return $post_data;
	}

	/**
	 * Whether the post being saved is edited as Markdown: the post itself,
	 * or the parent of a revision.
	 *
	 * @param array $post_data Post data about to be stored.
	 * @param array $postarr   Data passed to wp_insert_post().
	 * @return bool
	 */
	private function is_markdown_active( $post_data, $postarr ) {
		if ( 'revision' === $post_data['post_type'] ) {
			$parent = isset( $postarr['post_parent'] ) ? (int) $postarr['post_parent'] : 0;

			return $parent && Post_Meta::is_markdown_active( $parent, (string) get_post_type( $parent ) );
		}

		return Post_Meta::is_markdown_active( isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0, (string) $post_data['post_type'] );
	}

	/**
	 * The post copied remote images are named after: the post itself, or the
	 * parent of an autosave revision.
	 *
	 * @param array $postarr Data passed to wp_insert_post().
	 * @return int
	 */
	private function image_owner( $postarr ) {
		if ( isset( $postarr['post_type'], $postarr['post_parent'] ) && 'revision' === $postarr['post_type'] && $postarr['post_parent'] ) {
			return (int) $postarr['post_parent'];
		}

		return isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	}

	/**
	 * Conversion arguments for content that comes from sanitize_post().
	 *
	 * Code blocks escaped by preserve_code_blocks() must be decoded before
	 * parsing, or Parsedown escapes them a second time (issue #89: `<` became
	 * `&amp;lt;`). Decode only when that escaping really happened.
	 *
	 * @param bool $fetch_remote_images Whether to download remote images.
	 * @return array
	 */
	private function args_for_save( $fetch_remote_images ) {
		$args = array( 'fetch_remote_images' => $fetch_remote_images );

		if ( $this->code_blocks_preserved ) {
			$args['decode_code_blocks'] = true;
		}

		// The flag is cleared by convert() once content_save_pre has run on
		// the HTML; nothing reads it before that.
		return $args;
	}

	/**
	 * Whether this save downloads remote images: the option is on and the
	 * author ticked the box in the meta box.
	 *
	 * @return bool
	 */
	private function fetch_remote_images() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the edit form, which core verified.
		return $this->settings->is_yes( 'fetch_remote_image', 'githuber_markdown' ) && isset( $_POST['fetch_remote_image'] ) && 'yes' === $_POST['fetch_remote_image'];
	}
}
