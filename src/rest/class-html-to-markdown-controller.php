<?php
/**
 * REST route: HTML to Markdown.
 *
 * @package Githuber
 */

namespace Githuber\Rest;

use Githuber\Settings;
use League\HTMLToMarkdown\HtmlConverter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `POST githuber-md/v1/html-to-markdown` (docs/architecture.md 5.5):
 * converts HTML and returns the Markdown; nothing is stored.
 */
final class Html_To_Markdown_Controller {

	use Post_Permission;

	/**
	 * Default size limit of the HTML, in bytes.
	 *
	 * @var int
	 */
	const MAX_BYTES = 1048576;

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Makes the converter; tests pass their own to see whether it runs.
	 *
	 * @var callable
	 */
	private $converter_factory;

	/**
	 * Set up the controller.
	 *
	 * @param Settings      $settings          Plugin settings.
	 * @param callable|null $converter_factory Returns an HtmlConverter; the default makes one.
	 */
	public function __construct( Settings $settings, $converter_factory = null ) {
		$this->settings          = $settings;
		$this->converter_factory = is_callable( $converter_factory ) ? $converter_factory : static function () {
			return new HtmlConverter();
		};
	}

	/**
	 * `rest_api_init`: add the route.
	 */
	public function register_routes() {
		register_rest_route(
			self::route_namespace(),
			'/html-to-markdown',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'convert' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'post_id'    => $this->post_id_arg(),
					'html'       => array(
						'description' => __( 'HTML to convert.', 'wp-githuber-md' ),
						'type'        => 'string',
						'required'    => true,
					),
					'strip_tags' => array(
						'description' => __( 'Remove tags that have no Markdown equivalent.', 'wp-githuber-md' ),
						'type'        => 'boolean',
						'default'     => false,
					),
					'hard_break' => array(
						'description' => __( 'Turn line breaks into hard breaks.', 'wp-githuber-md' ),
						'type'        => 'boolean',
						'default'     => false,
					),
				),
			)
		);
	}

	/**
	 * Permission: `edit_post` for the post and `publish_posts`, which keeps
	 * contributors out as the legacy role list did.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function permission( WP_REST_Request $request ) {
		return $this->can_edit_post( $request, 'publish_posts' );
	}

	/**
	 * Convert the HTML.
	 *
	 * REST parameters are not slashed, so the legacy handler's unslashing
	 * (filter_wordpress_html) is not needed (Round 11).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function convert( WP_REST_Request $request ) {
		if ( ! $this->settings->is_yes( 'html_to_markdown', 'githuber_markdown' ) ) {
			return $this->feature_disabled();
		}

		$html = (string) $request['html'];

		/**
		 * Size limit of the HTML sent to the converter, in bytes.
		 *
		 * @param int $max_bytes Default 1 MiB.
		 */
		$max_bytes = (int) apply_filters( 'githuber_md_html_max_bytes', self::MAX_BYTES );

		if ( strlen( $html ) > $max_bytes ) {
			return new WP_Error(
				'githuber_md_html_too_large',
				__( 'The HTML is too long to convert.', 'wp-githuber-md' ),
				array( 'status' => 413 )
			);
		}

		$converter = call_user_func( $this->converter_factory );
		$converter->getConfig()->setOption( 'strip_tags', (bool) $request['strip_tags'] );
		$converter->getConfig()->setOption( 'hard_break', (bool) $request['hard_break'] );
		$converter->getConfig()->setOption( 'header_style', 'atx' );

		return new WP_REST_Response( array( 'markdown' => $converter->convert( $html ) ) );
	}
}
