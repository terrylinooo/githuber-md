<?php
/**
 * Shared permission check of the plugin's REST routes.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Every route works on one post: the caller must be able to edit that post
 * (docs/architecture.md 5.3). Core's `wp_rest` nonce authenticates the
 * cookie; no route has a nonce of its own.
 */
trait Post_Permission {

	/**
	 * Namespace of the plugin's routes.
	 *
	 * @return string
	 */
	public static function route_namespace() {
		return 'githuber-md/v1';
	}

	/**
	 * The `post_id` argument every route declares.
	 *
	 * @return array
	 */
	private function post_id_arg() {
		return array(
			'description' => __( 'ID of the post being edited.', 'wp-githuber-md' ),
			'type'        => 'integer',
			'minimum'     => 1,
			'required'    => true,
		);
	}

	/**
	 * `edit_post` for the request's post, plus an optional capability.
	 *
	 * @param WP_REST_Request $request    Request.
	 * @param string          $capability Extra capability, or '' for none.
	 * @return true|WP_Error
	 */
	private function can_edit_post( WP_REST_Request $request, $capability = '' ) {
		$post_id = (int) $request['post_id'];

		if ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) && ( '' === $capability || current_user_can( $capability ) ) ) {
			return true;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'wp-githuber-md' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * The error for a feature switched off in the settings (Round 11).
	 *
	 * @return WP_Error
	 */
	private function feature_disabled() {
		return new WP_Error(
			'githuber_md_feature_disabled',
			__( 'This feature is turned off in the plugin settings.', 'wp-githuber-md' ),
			array( 'status' => 403 )
		);
	}
}
