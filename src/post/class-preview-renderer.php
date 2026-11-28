<?php
/**
 * Renders a preview through the save pipeline, without writing anything.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use Githuber\Markdown\Converter;
use Githuber\Markdown\Feature_Detector;
use Githuber\Settings;
use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * The preview of docs/architecture.md 5.3: the Markdown goes through the same
 * conversion as a save (Save_Handler::convert()), then through `the_content`
 * as the post would on display. Nothing is stored: no post, no meta, no
 * revision, no remote image.
 */
final class Preview_Renderer {

	/**
	 * Prefix of the post meta keys WP_Embed caches oEmbed results under.
	 *
	 * @var string
	 */
	const OEMBED_META_PREFIX = '_oembed_';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * ID of the post being previewed while render() runs, 0 otherwise.
	 *
	 * @var int
	 */
	private $post_id = 0;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Render Markdown as the post would be stored and displayed.
	 *
	 * @param string $markdown Markdown source, unslashed.
	 * @param int    $post_id  ID of the post being edited.
	 * @return array|WP_Error {
	 *     @type string $stored  What post_content would hold after a save.
	 *     @type string $display The stored HTML after `the_content`.
	 * }
	 */
	public function render( $markdown, $post_id ) {
		$post = get_post( (int) $post_id );

		// Without a post there is nothing to preview, and WP_Embed would
		// cache embeds in an oembed_cache post instead of the post's meta.
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'githuber_md_preview_no_post', __( 'The post to preview does not exist.', 'wp-githuber-md' ) );
		}

		// A handler of its own, never registered: convert() reads and clears
		// the code block flag that preserve_code_blocks() of this instance sets.
		$save_handler = new Save_Handler( $this->settings, new Converter( $this->settings ), new Feature_Detector( $this->settings ) );
		$preserve     = array( $save_handler, 'preserve_code_blocks' );

		$this->post_id = $post->ID;

		add_filter( 'content_save_pre', $preserve, 1 );
		add_filter( 'pre_oembed_result', array( $this, 'skip_remote_oembed' ), 11 );
		add_filter( 'update_post_metadata', array( $this, 'skip_oembed_cache' ), 10, 3 );

		try {
			// One parser per request; start from a fresh one so the preview
			// equals the first save of a request (footnote numbering).
			Converter::reset();

			// The save path works on slashed data.
			$content = apply_filters( 'content_save_pre', wp_slash( $markdown ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

			$post_data = $save_handler->convert(
				array(
					'post_content'          => $content,
					'post_content_filtered' => '',
				),
				false,
				// No image is copied; the ID names the author to filter for.
				$post->ID
			);

			$stored = wp_unslash( Converter::fix_issue_209( $post_data['post_content'] ) );

			return array(
				'stored'  => $stored,
				'display' => $this->display( $post, $stored ),
			);
		} finally {
			remove_filter( 'content_save_pre', $preserve, 1 );
			remove_filter( 'pre_oembed_result', array( $this, 'skip_remote_oembed' ), 11 );
			remove_filter( 'update_post_metadata', array( $this, 'skip_oembed_cache' ), 10 );

			$this->post_id = 0;
		}
	}

	/**
	 * `pre_oembed_result` during render(): no oEmbed request.
	 *
	 * Approved deviation from docs/architecture.md 5.3 step 5: `the_content`
	 * would fetch embeds over HTTP and cache them in the post's meta, and the
	 * preview must neither request nor write. Core's own filter at priority 10
	 * still answers embeds of this site's posts; anything else that is not
	 * cached yet is shown as a link.
	 *
	 * @param null|string|false $result A result from an earlier filter, or null.
	 * @return string|false
	 */
	public function skip_remote_oembed( $result ) {
		return null === $result ? false : $result;
	}

	/**
	 * `update_post_metadata` during render(): do not store oEmbed results
	 * (or the failure marker) for the previewed post; WP_Embed writes its
	 * cache only through update_post_meta() (docs/architecture.md 5.3,
	 * approved deviation).
	 *
	 * @param null|bool $check     A result from an earlier filter, or null.
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 * @return null|bool True to skip the write.
	 */
	public function skip_oembed_cache( $check, $object_id, $meta_key ) {
		if ( (int) $object_id === $this->post_id && 0 === strpos( (string) $meta_key, self::OEMBED_META_PREFIX ) ) {
			return true;
		}

		return $check;
	}

	/**
	 * Run the stored HTML through `the_content` as a clone of the post.
	 *
	 * @param WP_Post $source Post being previewed.
	 * @param string  $stored Stored HTML.
	 * @return string
	 */
	private function display( WP_Post $source, $stored ) {
		global $post;

		$previous = $post;

		$clone               = clone $source;
		$clone->post_content = $stored;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$post = $clone;
		setup_postdata( $clone );

		try {
			return apply_filters( 'the_content', $stored ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		} finally {
			wp_reset_postdata();
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back what was there.
			$post = $previous;
		}
	}
}
