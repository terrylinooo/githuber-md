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
	 * The key of a marked write (mark_for_conversion()) in the data it
	 * hands wp_insert_post().
	 *
	 * @var string
	 */
	const WRITE_KEY = 'githuber_md_write';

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
	 * Writes to convert, by the key mark_for_conversion() gave them: the
	 * post (0 for one that has no ID yet), the content written, and who
	 * made the mark (clear_marks()).
	 *
	 * @var array<string, array{post: int, content: string, owner: string}>
	 */
	private $marked = array();

	/**
	 * Posts whose stale Markdown flag goes on wp_insert_post (decision A1).
	 *
	 * @var array<int, true>
	 */
	private $stale = array();

	/**
	 * What preserve_code_blocks() did, one entry per save it ran for, the
	 * latest last. A save takes its own entry (take_preserved()) where it is
	 * converted or stored. A save nested in another, such as an attachment
	 * a `wp_insert_post_data` filter saves, runs between the outer save's
	 * `content_save_pre` and its conversion, and the outer save's entry
	 * waits below it.
	 *
	 * A save finds its entry by the content `content_save_pre` handed back
	 * for it (record_filtered_content()), which wp_insert_post() passes on
	 * as the sanitized post data. A nested save that fails after
	 * `content_save_pre` leaves its entry above the outer one; it is not
	 * taken for the outer save, and goes when that save takes its own.
	 *
	 * Each entry: `preserved`, whether the step ran; `escaped`, whether it
	 * changed the content; `original`, the slashed content it received, or
	 * null when it did not run; `filtered`, what `content_save_pre` handed
	 * back, null until it is known.
	 *
	 * @var array<int, array{preserved: bool, escaped: bool, original: string|null, filtered: string|null}>
	 */
	private $preserved_saves = array();

	/**
	 * Whether `content_save_pre` is being run again by this class, not for
	 * a save (core_content_save_pre(), content_save_pre_after_preserve()).
	 *
	 * @var bool
	 */
	private $replaying = false;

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
			// Still an entry: the save takes one either way.
			$this->preserved_saves[] = self::not_preserved();
			return $text;
		}

		$preserved = $this->converter->preserve_code_blocks( $text );

		$this->preserved_saves[] = array(
			'preserved' => true,
			'escaped'   => $preserved !== $text,
			'original'  => $text,
			'filtered'  => null,
		);

		return $preserved;
	}

	/**
	 * `content_save_pre`, priority PHP_INT_MAX: record what the hook hands
	 * back for the save whose entry preserve_code_blocks() just made, so
	 * the save can find that entry again (take_preserved()).
	 *
	 * @param string $text Post content as filtered by the whole hook.
	 * @return string The same content.
	 */
	public function record_filtered_content( $text ) {
		if ( $this->replaying ) {
			return $text;
		}

		for ( $i = count( $this->preserved_saves ) - 1; $i >= 0; $i-- ) {
			if ( null === $this->preserved_saves[ $i ]['filtered'] ) {
				$this->preserved_saves[ $i ]['filtered'] = $text;
				break;
			}
		}

		return $text;
	}

	/**
	 * The entry of the save being converted or stored (see
	 * $preserved_saves).
	 *
	 * With the content `content_save_pre` handed back for the save, the
	 * latest entry that recorded it; entries above it belong to nested
	 * saves that failed and are dropped. Without it (a preview), or when no
	 * entry recorded it (a filter after record_filtered_content() changed
	 * it), the latest entry. A save that did not go through
	 * `content_save_pre` gets one that says nothing was preserved.
	 *
	 * @param string|null $filtered Slashed content from the sanitized post data.
	 * @return array{preserved: bool, escaped: bool, original: string|null, filtered: string|null}
	 */
	private function take_preserved( $filtered = null ) {
		if ( null !== $filtered ) {
			for ( $i = count( $this->preserved_saves ) - 1; $i >= 0; $i-- ) {
				if ( $filtered === $this->preserved_saves[ $i ]['filtered'] ) {
					$save = $this->preserved_saves[ $i ];
					array_splice( $this->preserved_saves, $i );

					return $save;
				}
			}
		}

		$save = array_pop( $this->preserved_saves );

		return null === $save ? self::not_preserved() : $save;
	}

	/**
	 * An entry for content preserve_code_blocks() left alone.
	 *
	 * @return array{preserved: bool, escaped: bool, original: string|null, filtered: string|null}
	 */
	private static function not_preserved() {
		return array(
			'preserved' => false,
			'escaped'   => false,
			'original'  => null,
			'filtered'  => null,
		);
	}

	/**
	 * The content wp_insert_post() filtered for a save, from its sanitized
	 * post data.
	 *
	 * @param array $postarr Sanitized data passed to wp_insert_post().
	 * @return string|null
	 */
	private static function filtered_content( $postarr ) {
		return is_array( $postarr ) && isset( $postarr['post_content'] ) ? (string) $postarr['post_content'] : null;
	}

	/**
	 * What core stores for content that is not Markdown.
	 *
	 * `content_save_pre` runs before the post is known, so
	 * preserve_code_blocks() has already escaped the fenced code of this
	 * content, and KSES never saw what was inside. Decoding it again would
	 * hand back text KSES did not filter. Instead the content goes through
	 * the rest of `content_save_pre` once more, as this plugin's step
	 * received it and without that step, which is exactly what core does
	 * without the plugin. The callbacks before the step are not run again:
	 * their output is already in what it received.
	 *
	 * Only when preserve_code_blocks() changed it: content without fenced
	 * code already is what core stores, and is handed back as it is, with
	 * any change an earlier `wp_insert_post_data` or
	 * `wp_insert_attachment_data` filter made (issue #422). Fenced content
	 * edited by such a filter before this one runs loses that edit: it is
	 * rebuilt from what `content_save_pre` received.
	 *
	 * @param string $content Slashed content as filtered so far.
	 * @param array  $save    The save's entry (take_preserved()).
	 * @return string Slashed content as core alone would have filtered it.
	 */
	private function content_as_core_filters_it( $content, $save ) {
		if ( ! $save['escaped'] ) {
			return $content;
		}

		return $this->content_save_pre_after_preserve( $save['original'] );
	}

	/**
	 * The `content_save_pre` callbacks that run after preserve_code_blocks(),
	 * applied to what that step received: the hook as core runs it, without
	 * the step and without running the callbacks before it twice.
	 *
	 * They run from a copy of the hook. A callback that adds or removes
	 * `content_save_pre` callbacks while it runs, or asks for the current
	 * priority, works on the registered hook, not on this run.
	 *
	 * @param string $content Slashed content, as preserve_code_blocks() received it.
	 * @return string Slashed content as core alone filters it.
	 */
	private function content_save_pre_after_preserve( $content ) {
		global $wp_filter, $wp_current_filter;

		$preserve = array( $this, 'preserve_code_blocks' );

		if ( ! isset( $wp_filter['content_save_pre'] ) || false === has_filter( 'content_save_pre', $preserve ) ) {
			return $this->core_content_save_pre( $content );
		}

		$later = new \WP_Hook();
		$found = false;

		foreach ( $wp_filter['content_save_pre']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( $found ) {
					$later->add_filter( 'content_save_pre', $callback['function'], $priority, $callback['accepted_args'] );
				} elseif ( $preserve === $callback['function'] ) {
					$found = true;
				}
			}
		}

		// Callbacks that ask current_filter() see the hook they are on.
		$wp_current_filter[] = 'content_save_pre'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$this->replaying     = true;

		try {
			return $later->apply_filters( $content, array( $content ) );
		} finally {
			$this->replaying = false;
			array_pop( $wp_current_filter );
		}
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

		$replaying       = $this->replaying;
		$this->replaying = true;

		try {
			return apply_filters( 'content_save_pre', $content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		} finally {
			$this->replaying = $replaying;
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
	 * A write to convert. Returns its key, which the write carries to
	 * wp_insert_post_data under WRITE_KEY: only the save with that key is
	 * converted. A post another plugin saves meanwhile does not carry it,
	 * even with the same ID (all new posts have 0) and the same content.
	 *
	 * Core drops the key on one path: an autosave stored as a revision
	 * keeps only the revision fields. That save matches its parent and its
	 * content instead (take_mark()).
	 *
	 * @param int    $post_id Post ID, 0 for a post that has no ID yet.
	 * @param string $content Unslashed content the save writes.
	 * @param string $owner   Who made the mark, for clear_marks().
	 * @return string The write's key.
	 */
	public function mark_for_conversion( int $post_id, string $content, string $owner ): string {
		$key = wp_generate_uuid4();

		$this->marked[ $key ] = array(
			'post'    => $post_id,
			'content' => $content,
			'owner'   => $owner,
		);

		return $key;
	}

	/**
	 * Forget the marks one owner made that no save used (a write that
	 * failed), so they cannot reach a later save. Marks of other owners,
	 * such as the request a nested one runs in, stay.
	 *
	 * @param string $owner Who made the marks.
	 */
	public function clear_marks( string $owner ) {
		foreach ( $this->marked as $key => $mark ) {
			if ( $owner === $mark['owner'] ) {
				unset( $this->marked[ $key ] );
			}
		}
	}

	/**
	 * With convert_marked_only(): whether this save is a marked write, and
	 * if so use up its mark. Its post type must be edited as Markdown, and
	 * it must carry the write's key; an autosave revision, which loses the
	 * key, must be of the marked post and write the marked content. Other
	 * revisions are not converted and are not restricted.
	 *
	 * @param array $post_data Slashed post data about to be stored.
	 * @param array $postarr   Slashed data passed to wp_insert_post(), not
	 *                         yet sanitized.
	 * @param bool  $supported Whether the post type is edited as Markdown.
	 * @return bool
	 */
	private function take_mark( $post_data, $postarr, $supported ) {
		if ( ! $supported ) {
			return false;
		}

		$key = null;

		if ( 'revision' !== $post_data['post_type'] ) {
			$key = isset( $postarr[ self::WRITE_KEY ] ) ? (string) $postarr[ self::WRITE_KEY ] : null;
		} elseif ( ! $this->is_autosave( $post_data ) ) {
			return true;
		} else {
			$content = isset( $postarr['post_content'] ) ? wp_unslash( (string) $postarr['post_content'] ) : null;

			foreach ( $this->marked as $candidate => $mark ) {
				if ( (int) $post_data['post_parent'] === $mark['post'] && $content === $mark['content'] ) {
					$key = $candidate;
					break;
				}
			}
		}

		if ( null === $key || ! isset( $this->marked[ $key ] ) ) {
			return false;
		}

		unset( $this->marked[ $key ] );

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
	 * `wp_insert_attachment_data`: an attachment's description is stored as
	 * sent (issue #420).
	 *
	 * Attachments are never Markdown, but their description goes through
	 * `content_save_pre` like post content, so preserve_code_blocks()
	 * escaped any fenced text in it. They skip `wp_insert_post_data`, where
	 * filter_post_data() undoes that for content that is not converted; this
	 * does the same for them. The media modal saves through admin-ajax, a
	 * request that loads the save hooks. On the REST path
	 * (convert_marked_only()) the description is escaped only while a REST
	 * write is marked, such as an attachment a plugin saves during one.
	 *
	 * Registered at priority PHP_INT_MIN, so filters of other plugins on
	 * this hook work on the restored description and their changes are
	 * kept. A description that had nothing escaped (no fence) is not
	 * touched.
	 *
	 * @param array $data    Slashed attachment data about to be stored.
	 * @param array $postarr Sanitized data passed to wp_insert_post().
	 * @return array
	 */
	public function filter_attachment_data( $data, $postarr = null ) {
		$save = $this->take_preserved( self::filtered_content( $postarr ) );

		$data['post_content'] = $this->content_as_core_filters_it( $data['post_content'], $save );

		return $data;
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

		// Saves nested in this one before priority 10 have taken theirs.
		$save = $this->take_preserved( self::filtered_content( $postarr ) );

		// No new content: the post is stored as it is, Markdown source and
		// flag included.
		if ( $this->marked_only && ! $this->take_mark( $post_data, null === $unsanitized_postarr ? $postarr : $unsanitized_postarr, $supported ) ) {
			$post_data['post_content'] = $this->content_as_core_filters_it( $post_data['post_content'], $save );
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
			$post_data['post_content'] = $this->content_as_core_filters_it( $post_data['post_content'], $save );
			return $post_data;
		}

		// Revisions are already in the right place, except when restoring
		// (see Revisions). Quick edit sends the HTML; it must not replace the
		// Markdown (https://github.com/Automattic/jetpack/issues/636). Quick
		// edit is a wp-admin request: on the REST path (convert_marked_only())
		// a marked save carries Markdown, whatever the request's fields.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verified the quick edit nonce.
		if ( 'revision' !== $post_data['post_type'] && ( $this->marked_only || ! isset( $_POST['_inline_edit'] ) ) ) {
			$post_data = $this->convert_save( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ), $save );
		} elseif ( $this->is_autosave( $post_data ) ) {
			// An autosave revision, used for previews.
			$post_data = $this->convert_save( $post_data, $this->fetch_remote_images(), $this->image_owner( $postarr ), $save );
		}

		// Before anything is recorded: a post that has no ID yet is found
		// again on wp_insert_post by the content stored.
		$post_data['post_content'] = Converter::fix_issue_209( $post_data['post_content'] );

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
	 * Takes the latest entry preserve_code_blocks() made on this same
	 * instance (take_preserved()), the one for the content of a preview.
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
		return $this->convert_save( $post_data, $fetch_remote_images, $post_id, $this->take_preserved() );
	}

	/**
	 * The work of convert(), with the save's entry (take_preserved()) already taken.
	 *
	 * @param array $post_data           Slashed post data; post_content holds the Markdown.
	 * @param bool  $fetch_remote_images Whether to download remote images.
	 * @param int   $post_id             The post being saved or previewed.
	 * @param array $save                The save's entry.
	 * @return array
	 */
	private function convert_save( array $post_data, bool $fetch_remote_images, int $post_id, array $save ): array {
		$args = $this->args_for_save( $fetch_remote_images, $save['preserved'] );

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
	 * @param bool $preserved           Whether preserve_code_blocks() ran on the content.
	 * @return array
	 */
	private function args_for_save( $fetch_remote_images, $preserved ) {
		$args = array( 'fetch_remote_images' => $fetch_remote_images );

		if ( $preserved ) {
			$args['decode_code_blocks'] = true;
		}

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
