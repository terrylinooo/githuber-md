<?php
/**
 * REST route: the plugin's settings.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Admin\Settings_Texts;
use Githuber\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `githuber-md/v1/settings` (docs/architecture.md P6, D3): read and save the
 * four option groups for the admin app.
 *
 * The route is thin: every write goes through Settings::sanitize_group()
 * with the submitted keys merged over what is stored, so a key that was
 * never stored and was not submitted stays unset, and every rule of the
 * sanitiser (Prism wins, post types without attachments, choices) applies.
 */
final class Settings_Controller {

	/**
	 * Route namespace, shared with the other routes (5.7).
	 *
	 * @var string
	 */
	const ROUTE_NAMESPACE = 'githuber-md/v1';

	/**
	 * Capability to read and save the settings.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_options';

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
			self::ROUTE_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'read' ),
					'permission_callback' => array( $this, 'permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update' ),
					'permission_callback' => array( $this, 'permission' ),
					'args'                => array(
						'values' => array(
							'description' => __( 'Changed settings, by option group and key.', 'wp-githuber-md' ),
							'type'        => 'object',
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Permission: `manage_options` on this site.
	 *
	 * @return true|WP_Error
	 */
	public function permission() {
		if ( current_user_can( self::CAPABILITY ) ) {
			return true;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'wp-githuber-md' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * `GET`: the settings as the app needs them.
	 *
	 * @return WP_REST_Response
	 */
	public function read() {
		return new WP_REST_Response( $this->state(), 200 );
	}

	/**
	 * `POST`: save the changed keys, group by group.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$submitted = $request->get_param( 'values' );

		if ( ! is_array( $submitted ) || array_diff( array_keys( $submitted ), Settings::GROUPS ) ) {
			return new WP_Error(
				'rest_invalid_param',
				__( 'The settings must be an object of known option groups.', 'wp-githuber-md' ),
				array( 'status' => 400 )
			);
		}

		foreach ( $submitted as $group => $changes ) {
			if ( ! is_array( $changes ) ) {
				return new WP_Error(
					'rest_invalid_param',
					__( 'The settings must be an object of known option groups.', 'wp-githuber-md' ),
					array( 'status' => 400 )
				);
			}
		}

		foreach ( $submitted as $group => $changes ) {
			$stored = get_option( $group );
			$stored = is_array( $stored ) ? $stored : array();

			update_option( $group, Settings::sanitize_group( $group, array_merge( $stored, $changes ) ) );
		}

		return new WP_REST_Response( $this->state(), 200 );
	}

	/**
	 * The response of both methods: what the database has, what each key
	 * acts with, and the schema.
	 *
	 * @return array
	 */
	public function state() {
		$stored = array();
		$schema = Settings::schema();

		foreach ( Settings::GROUPS as $group ) {
			$option = get_option( $group );

			$stored[ $group ] = (object) ( is_array( $option ) ? array_intersect_key( $option, $schema[ $group ] ) : array() );
		}

		$texts = new Settings_Texts();
		$all   = $texts->fields();

		return array(
			'values'  => $this->settings->effective_values(),
			'stored'  => $stored,
			'schema'  => $schema,
			'choices' => array(
				'postTypes' => (object) $all['githuber_markdown']['enable_markdown_for_post_types']['options'],
			),
		);
	}
}
