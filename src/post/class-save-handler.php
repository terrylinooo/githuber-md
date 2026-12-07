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
 * The save path: Markdown goes to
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
	 * Whether only the saves marked with mark_for_conversion() are
	 * converted (convert_marked_only()).
	 *
	 * @var bool
	 */
	private $marked_only = false;

	/**
	 * Posts whose next save carries content to convert, by ID (0 for a post
	 * that has no ID yet): the content that save writes.
	 *
	 * @var array<int, string>
	 */
	private $marked = array();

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
	 * The slashed content preserve_code_blocks() last received, before it
	 * escaped anything; null once a save has used it.
	 *
	 * @var string|null
	 */
	private $content_before_preserve;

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
		// With convert_marked_only(), only a marked save is converted, and
		// with no mark waiting this save is not it: its content (a media
		// description, the stored HTML of a trashed post) is left alone.
		if ( $this->marked_only && ! $this->marked ) {
			return $text;
		}

		$this->code_blocks_preserved   = true;
		$this->content_before_preserve = $text;

		return $this->converter->preserve_code_blocks( $text );
	}

	/**
	 * What core stores for content that is not Markdown.
	 *
	 * `content_save_pre` runs before the post is known, so
	 * preserve_code_blocks() has already escaped the fenced code of this
	 * content, and KSES never saw what was inside. Decoding it again would
	 * hand back text KSES did not filter. Instead the content goes through
	 * `content_save_pre` once more, as it arrived and without this plugin's
	 * step, which is exactly what core does without the plugin.
	 *
	 * @param string $content Slashed content as filtered so far.
	 * @return string Slashed content as core alone would have filtered it.
	 */
	private function content_as_core_filters_it( $content ) {
		$original = $this->content_before_preserve;

		$this->content_before_preserve = null;
		$this->code_blocks_preserved   = false;

		if ( null === $original ) {
			return $content;
		}

		return $this->core_content_save_pre( $original );
	}

	/**
	 * `content_save_pre` without this plugin's preserve_code_blocks().
	 *
	 * That step escapes the inside of Markdown fences. On HTML it has no
	 * fences to find, only lines that happen to start with three backticks,
	 * such as the end of a code block that shows a fence: it escaped the
	 * markup between two of them, and the post showed it as text.
	 *
	 * @param string $content Slashed content.
	 * @return string Slashed content as core alone filters it.
	 */
	private function core_content_save_pre( $content ) {
		$preserve = array( $this, 'preserve_code_blocks' );
		$hooked   = has_filter( 'content_save_pre', $preserve );

		if ( false !== $hooked ) {
			remove_filter( 'content_save_pre', $preserve, $hooked );
		}

		try {
			return apply_filters( 'content_save_pre', $content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		} finally {
			if ( false !== $hooked ) {
				add_filter( 'content_save_pre', $preserve, $hooked );
			}
		}
	}

	/**
	 * From now on, convert only the saves marked with mark_for_conversion();
	 * every other save of a post stores it as it is.
	 *
	 * In wp-admin every save of the request is the editor's. In a REST
	 * request most are not: trashing a post, a title-only update, or another
	 * plugin's wp_update_post(). They hand wp_insert_post() the stored HTML,
	 * and converting that as Markdown replaces the Markdown source.
	 * Revisions are not restricted: they are not converted, except
	 * autosaves, which carry content.
	 */
	public function convert_marked_only() {
		$this->marked_only = true;
	}

	/**
	 * The next save of a post with this content is converted.
	 *
	 * The content binds the mark to that save: another save of the same ID
	 * in between, or of another new post (all new posts share ID 0), such as
	 * one a plugin makes from the same filter, writes other content and
	 * leaves the mark alone.
	 *
	 * @param int    $post_id Post ID, 0 for a post that has no ID yet.
	 * @param string $content Unslashed content the save writes.
	 */
	public function mark_for_conversion( int $post_id, string $content ) {
		$this->marked[ $post_id ] = $content;
	}

	/**
	 * Forget the marks no save used, so they cannot reach a later save.
	 */
	public function clear_marks() {
		$this->marked = array();
	}

	/**
	 * With convert_marked_only(): whether this save is the marked one, and
	 * if so use up its mark. It is when its post type is edited as Markdown
	 * and it writes the marked content. An autosave revision carries the
	 * content sent for its parent, so the parent's mark counts for it.
	 * Other revisions are not converted and are not restricted.
	 *
	 * @param array     $post_data Slashed post data about to be stored.
	 * @param array     $postarr   Slashed data passed to wp_insert_post(), not
	 *                             yet sanitized: the content as sent.
	 * @param int|false $post_id   ID of the post saved, false for a new one.
	 * @param bool      $supported Whether the post type is edited as Markdown.
	 * @return bool
	 */
	private function take_mark( $post_data, $postarr, $post_id, $supported ) {
		$mark = (int) $post_id;

		if ( 'revision' === $post_data['post_type'] ) {
			if ( ! $this->is_autosave( $post_data ) ) {
				return true;
			}

			$mark = (int) $post_data['post_parent'];
		}

		$content = isset( $postarr['post_content'] ) ? wp_unslash( (string) $postarr['post_content'] ) : null;

		if ( ! $supported || ! isset( $this->marked[ $mark ] ) || $this->marked[ $mark ] !== $content ) {
			return false;
		}

		unset( $this->marked[ $mark ] );

		return true;
	}

	/**
	 * Whether post data is an autosave revision, by its name.
	 *
	 * @param array $post_data Post data.
	 * @return bool
	 */
	private function is_autosave( $post_data ) {
		return 0 === strpos( $post_data['post_name'], $post_data['post_parent'] . '-autosave' );
	}

	/**
	 * `wp_insert_post_data`: convert the Markdown and store both versions.
	 *
	 * A post that is not edited as Markdown (Post_Meta::is_markdown_active(),
	 * decision A2) is stored as sent.
	 *
	 * @param array      $post_data           Slashed post data about to be stored.
	 * @param array      $postarr             Slashed data passed to wp_insert_post(), sanitized.
	 * @param array|null $unsanitized_postarr The same before sanitize_post(); compared with
	 *                                        a REST mark (registered with three arguments
	 *                                        by Markdown_Hooks::register_save_path() only).
	 * @return array
	 */
	public function filter_post_data( $post_data, $postarr, $unsanitized_postarr = null ) {
		$post_id   = isset( $postarr['ID'] ) ? $postarr['ID'] : false;
		$supported = post_type_supports( $post_data['post_type'], Post_Meta::POST_TYPE_SUPPORT );

		// No new content: the post is stored as it is, Markdown source and
		// flag included.
		if ( $this->marked_only && ! $this->take_mark( $post_data, null === $unsanitized_postarr ? $postarr : $unsanitized_postarr, $post_id, $supported ) ) {
			$post_data['post_content'] = $this->content_as_core_filters_it( $post_data['post_content'] );
			return $post_data;
		}

		if ( ! $supported || ! $this->is_markdown_active( $post_data, $postarr ) ) {
			// It may have been a Markdown post before.
			if ( ! $supported && Post_Meta::has_markdown( $post_id ) && ! empty( $post_data['post_content_filtered'] ) ) {
				$post_data['post_content_filtered'] = '';
			}

			$post_data = $this->clear_stale_markdown( $post_data, $postarr );

			// content_save_pre has no post type to go by and already escaped
			// the code blocks. Store what core stores without that step.
			$post_data['post_content'] = $this->content_as_core_filters_it( $post_data['post_content'] );
			return $post_data;
		}

		// Revisions are already in the right place, except when restoring
		// (see Revisions). Quick edit sends the HTML; it must not replace the
		// Markdown (https://github.com/Automattic/jetpack/issues/636).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verified the quick edit nonce.
		if ( 'revision' !== $post_data['post_type'] && ! isset( $_POST['_inline_edit'] ) ) {
			$post_data = $this->convert( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ) );
		} elseif ( $this->is_autosave( $post_data ) ) {
			// An autosave revision, used for previews.
			$post_data = $this->convert( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ) );
		}

		$features = $this->detector->detect( wp_unslash( $post_data['post_content'] ) );

		// Flag the post on wp_insert_post. A post that has no ID yet gets
		// its feature meta there too.
		if ( $post_id ) {
			$this->monitoring['post'][ $post_id ] = true;
			Post_Meta::store_features( $post_id, $features );
		} else {
			$this->monitoring['content']  = wp_unslash( $post_data['post_content'] );
			$this->monitoring['features'] = $features;
		}

		if ( 'revision' === $postarr['post_type'] && Post_Meta::has_markdown( $postarr['post_parent'] ) ) {
			$this->monitoring['parent'][ $postarr['post_parent'] ] = true;
		}

		$post_data['post_content'] = Converter::fix_issue_209( $post_data['post_content'] );

		// Revisions are not converted; do not let their flag leak into the next save.
		$this->code_blocks_preserved   = false;
		$this->content_before_preserve = null;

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
			Post_Meta::mark_as_markdown( $post_id );
			Post_Meta::store_features( $post_id, $this->monitoring['features'] );
			unset( $this->monitoring['content'], $this->monitoring['features'] );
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
	 * The HTML is filtered for the weaker of two users: the one who saves
	 * (core's KSES on `content_save_pre`) and the post's author
	 * (author_needs_kses()).
	 *
	 * @param array $post_data           Slashed post data; post_content holds the Markdown.
	 * @param bool  $fetch_remote_images Whether to download remote images.
	 * @param int   $post_id             The post being saved or previewed: the copies' file
	 *                                   name, and the author the HTML is filtered for.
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
		$post_data['post_content'] = $this->core_content_save_pre( $post_data['post_content'] );

		// The Markdown of a post is what its author wrote, and the author may
		// not be the one who saves now. When core did not filter (the user
		// who saves has unfiltered_html) but the author could not have
		// stored this HTML, filter it as for the author.
		if ( false === has_filter( 'content_save_pre', 'wp_filter_post_kses' ) && $this->author_needs_kses( $post_id ) ) {
			$post_data['post_content'] = wp_filter_post_kses( $post_data['post_content'] );
		}

		// This save is done with the flags; they say nothing about the next one.
		$this->code_blocks_preserved   = false;
		$this->content_before_preserve = null;

		return $post_data;
	}

	/**
	 * Whether the HTML of a post is filtered because of its author: the
	 * author exists and does not have `unfiltered_html`.
	 *
	 * A contributor's post is published by an editor, who opens it and
	 * saves. That save converts the contributor's Markdown again. Without
	 * this rule it would do so with the editor's rights, and anything in the
	 * Markdown that KSES removed from the contributor's HTML would be back.
	 * It also means an administrator cannot add an iframe or a script to a
	 * post whose author may not: make the administrator the author first.
	 *
	 * A post without an author, or whose author no longer exists, is not
	 * filtered: a user without the capability cannot create one.
	 *
	 * @param int $post_id Post ID; 0 for a post that has none yet.
	 * @return bool
	 */
	private function author_needs_kses( int $post_id ): bool {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post ) {
			return false;
		}

		$author_id = (int) $post->post_author;
		$filter    = $author_id > 0 && get_userdata( $author_id ) && ! user_can( $author_id, 'unfiltered_html' );

		/**
		 * Filters whether the HTML of a Markdown post is run through KSES
		 * because its author does not have the unfiltered_html capability,
		 * even when the user who saves or previews it does.
		 *
		 * @since 2.0.0
		 *
		 * @param bool $filter    Whether to filter.
		 * @param int  $post_id   Post ID.
		 * @param int  $author_id ID of the post's author.
		 */
		return (bool) apply_filters( 'githuber_md_filter_html_for_author', $filter, $post_id, $author_id );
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
	 * Whether this save downloads remote images: the option is on, the
	 * author ticked the box in the meta box, and the author may upload
	 * files. The copies land in the uploads folder, so a user who cannot
	 * upload (a contributor) cannot have the server store files this way.
	 *
	 * @return bool
	 */
	private function fetch_remote_images() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the edit form, which core verified.
		return $this->settings->is_yes( 'fetch_remote_image', 'githuber_markdown' ) && isset( $_POST['fetch_remote_image'] ) && 'yes' === $_POST['fetch_remote_image'] && current_user_can( 'upload_files' );
	}
}
