<?php
/**
 * REST route: preview.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Post\Preview_Renderer;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `POST githuber-md/v1/preview` (docs/architecture.md 5.3).
 */
final class Preview_Controller {

	use Post_Permission;

	/**
	 * Default size limit of the Markdown, in bytes.
	 *
	 * @var int
	 */
	const MAX_BYTES = 1048576;

	/**
	 * Preview renderer.
	 *
	 * @var Preview_Renderer
	 */
	private $renderer;

	/**
	 * Set up the controller.
	 *
	 * @param Preview_Renderer $renderer Preview renderer.
	 */
	public function __construct( Preview_Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * `rest_api_init`: add the route.
	 */
	public function register_routes() {
		register_rest_route(
			self::route_namespace(),
			'/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'preview' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'post_id'  => $this->post_id_arg(),
					'markdown' => array(
						'description' => __( 'Markdown to preview.', 'wp-githuber-md' ),
						'type'        => 'string',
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
	 * Render the preview.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function preview( WP_REST_Request $request ) {
		$markdown = (string) $request['markdown'];

		/**
		 * Size limit of the Markdown sent to the preview, in bytes.
		 *
		 * @param int $max_bytes Default 1 MiB.
		 */
		$max_bytes = (int) apply_filters( 'githuber_md_preview_max_bytes', self::MAX_BYTES );

		if ( strlen( $markdown ) > $max_bytes ) {
			return new WP_Error(
				'githuber_md_preview_too_large',
				__( 'The text is too long to preview.', 'wp-githuber-md' ),
				array( 'status' => 413 )
			);
		}

		$result = $this->renderer->render( $markdown, (int) $request['post_id'] );

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 404 ) );
			return $result;
		}

		$response = new WP_REST_Response( array( 'html' => $result['display'] ) );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}
