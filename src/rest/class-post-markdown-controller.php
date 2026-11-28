<?php
/**
 * REST route: per-post Markdown switch.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Post\Post_Meta;
use Githuber\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `POST githuber-md/v1/posts/<post_id>/markdown` (docs/architecture.md 5.5):
 * stores the per-post value `yes` or `no`.
 */
final class Post_Markdown_Controller {

	use Post_Permission;

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the controller.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * `rest_api_init`: add the route.
	 */
	public function register_routes() {
		register_rest_route(
			self::route_namespace(),
			'/posts/(?P<post_id>\d+)/markdown',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'post_id' => $this->post_id_arg(),
					'enabled' => array(
						'description' => __( 'Whether the post uses Markdown.', 'wp-githuber-md' ),
						'type'        => 'boolean',
						'required'    => true,
					),
				),
			)
		);
	}

	/**
	 * Permission: `edit_post` for the post.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function permission( WP_REST_Request $request ) {
		return $this->can_edit_post( $request );
	}

	/**
	 * Store the switch.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		if ( ! $this->settings->is_not_no( 'markdown_editor_switcher', 'githuber_markdown' ) ) {
			return $this->feature_disabled();
		}

		$post_id = (int) $request['post_id'];
		$enabled = (bool) $request['enabled'];

		update_metadata( 'post', $post_id, Post_Meta::ENABLED, $enabled ? 'yes' : 'no' );

		return new WP_REST_Response(
			array(
				'post_id' => $post_id,
				'enabled' => $enabled,
			)
		);
	}
}
