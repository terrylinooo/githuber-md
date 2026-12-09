<?php
/**
 * Markdown saves through the core REST API.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Post\Markdown_Hooks;
use Githuber\Post\Post_Meta;
use Githuber\Post\Save_Handler;
use Githuber\Settings;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * With `convert_rest_saves` on, a post saved through `wp/v2` is converted
 * as one saved from the editor (issue #415). Off by default: the plugin
 * converts in wp-admin only, and turning this on changes what a REST
 * client's content means.
 *
 * Three things make a REST save behave as an editor save:
 *
 * - The save hooks of the editor (Markdown_Hooks), with the same per-post
 *   decision: a post that is not edited as Markdown is stored as sent.
 * - Only the save that writes the request's `content` is converted, and
 *   only its code blocks are escaped for KSES. Every other save in the
 *   request (trashing a post, a title-only update or autosave, another
 *   plugin's wp_update_post(), a media description) keeps what it was
 *   given: for a post, core hands it the stored HTML, which is not
 *   Markdown.
 * - `content.raw` in the `edit` context, of a post or of its autosave, is
 *   the Markdown, as the editor gets it, so a client that reads a post and sends it back sends
 *   Markdown.
 */
final class Rest_Saves {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * The save, edit and revision hooks.
	 *
	 * @var Markdown_Hooks
	 */
	private $markdown;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * The hooks, built on first use.
	 *
	 * @return Markdown_Hooks
	 */
	public function markdown_hooks() {
		if ( ! $this->markdown ) {
			$this->markdown = new Markdown_Hooks( $this->settings );
		}

		return $this->markdown;
	}

	/**
	 * Add the hooks when the option is on, outside wp-admin (where the admin
	 * registers the save path). Called on rest_api_init, which may run
	 * before the request is known to be a REST request (another plugin can
	 * start the REST server during init). That is safe: only a save marked
	 * by mark_content_write() is converted, and the edit filters are not
	 * added, so nothing else in the request changes.
	 *
	 * @return bool Whether the hooks were added.
	 */
	public function register() {
		if ( is_admin() || ! $this->settings->is_yes( 'convert_rest_saves', 'githuber_markdown' ) ) {
			return false;
		}

		foreach ( Post_Meta::supported_post_types( $this->settings ) as $post_type ) {
			add_post_type_support( $post_type, Post_Meta::POST_TYPE_SUPPORT );

			if ( 'revision' !== $post_type ) {
				add_filter( "rest_pre_insert_{$post_type}", array( $this, 'mark_content_write' ), PHP_INT_MAX, 2 );
				add_filter( "rest_prepare_{$post_type}", array( $this, 'markdown_as_raw_content' ), 10, 3 );
			}
		}

		// An autosave is read back as its post is.
		add_filter( 'rest_prepare_autosave', array( $this, 'markdown_as_raw_content' ), 10, 3 );

		$this->markdown_hooks()->save_handler()->convert_marked_only();
		$this->markdown_hooks()->register_save_path();

		// A write that failed after rest_pre_insert leaves its mark; drop it
		// when its request ends.
		add_filter( 'rest_request_after_callbacks', array( $this, 'clear_marks' ), 10, 3 );

		return true;
	}

	/**
	 * `rest_pre_insert_{$post_type}`: the save of a post that core gives the
	 * request's content is converted. The prepared post carries the write's
	 * key to wp_insert_post_data (Save_Handler::mark_for_conversion()).
	 *
	 * Core sets post_content only for a string `content` or one with `raw`
	 * (an empty string too); `{"rendered": …}` alone leaves the stored
	 * content, so the request is not looked at.
	 *
	 * Registered last, so the content is what core saves after other
	 * filters changed it.
	 *
	 * @param \stdClass       $prepared_post Post about to be inserted.
	 * @param WP_REST_Request $request       Request.
	 * @return \stdClass
	 */
	public function mark_content_write( $prepared_post, $request ) {
		if ( isset( $prepared_post->post_content ) ) {
			$post_id = empty( $prepared_post->ID ) ? 0 : (int) $prepared_post->ID;

			$prepared_post->{Save_Handler::WRITE_KEY} = $this->markdown_hooks()->save_handler()->mark_for_conversion(
				$post_id,
				(string) $prepared_post->post_content,
				spl_object_hash( $request )
			);
		}

		return $prepared_post;
	}

	/**
	 * `rest_request_after_callbacks`: forget the marks of this request. A
	 * nested request (one a plugin dispatches while the outer write is
	 * under way) forgets only its own.
	 *
	 * @param mixed           $response Response.
	 * @param array           $handler  Route handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function clear_marks( $response, $handler, $request ) {
		$this->markdown_hooks()->save_handler()->clear_marks( spl_object_hash( $request ) );

		return $response;
	}

	/**
	 * `rest_prepare_{$post_type}`: in the `edit` context, `content.raw` of a
	 * Markdown post is its Markdown.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param WP_Post          $post     Post.
	 * @param WP_REST_Request  $request  Request.
	 * @return WP_REST_Response
	 */
	public function markdown_as_raw_content( $response, $post, $request ) {
		$data = $response->get_data();

		if ( 'edit' !== $request['context'] || ! isset( $data['content']['raw'] ) ) {
			return $response;
		}

		$data['content']['raw'] = $this->markdown_hooks()->edit_handler()->edit_post_content( $data['content']['raw'], $post->ID );
		$response->set_data( $data );

		return $response;
	}
}
