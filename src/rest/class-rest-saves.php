<?php
/**
 * Markdown saves through the core REST API.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Post\Markdown_Hooks;
use Githuber\Post\Post_Meta;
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
 * - An update that sends no `content` keeps the stored post. Core fills
 *   the content in from the stored HTML, which is not Markdown.
 * - `content.raw` in the `edit` context is the Markdown, as the editor
 *   gets it, so a client that reads a post and sends it back sends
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
	 * Add the hooks when the option is on. Called for a REST request
	 * outside wp-admin; in wp-admin the admin registers the save path.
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
				add_filter( "rest_pre_insert_{$post_type}", array( $this, 'keep_stored_without_content' ), 10, 2 );
				add_filter( "rest_prepare_{$post_type}", array( $this, 'markdown_as_raw_content' ), 10, 3 );
			}
		}

		$this->markdown_hooks()->register();

		return true;
	}

	/**
	 * `rest_pre_insert_{$post_type}`: an update without `content` keeps the
	 * stored post.
	 *
	 * @param \stdClass       $prepared_post Post about to be inserted.
	 * @param WP_REST_Request $request       Request.
	 * @return \stdClass
	 */
	public function keep_stored_without_content( $prepared_post, $request ) {
		if ( ! empty( $prepared_post->ID ) && ! isset( $request['content'] ) ) {
			$this->markdown_hooks()->save_handler()->keep_stored( (int) $prepared_post->ID );
		}

		return $prepared_post;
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
