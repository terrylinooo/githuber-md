<?php
/**
 * Base test case for Githuber MD.
 *
 * @package Githuber\Tests
 */

use Githuber\Markdown\Converter;
use Githuber\Post\Markdown_Hooks;
use Githuber\Post\Post_Meta;
use Githuber\Settings;

/**
 * Shared helpers for applying setting profiles and saving posts through the
 * same code path the post editor uses.
 */
abstract class Githuber_Test_Case extends WP_UnitTestCase {

	/**
	 * Option groups the plugin stores its settings in.
	 *
	 * @var string[]
	 */
	const OPTION_GROUPS = array(
		'githuber_markdown',
		'githuber_modules',
		'githuber_extensions',
		'githuber_preferences',
	);

	/**
	 * Post meta keys written by the plugin.
	 *
	 * @var string[]
	 */
	const META_KEYS = array(
		'_is_githuber_markdown',
		'_is_githuber_markdown_enabled',
		'_githuber_prismjs',
		'_githuber_highlightjs',
		'_is_githuber_sequence',
		'_is_githuber_flow_chart',
		'_is_githuber_katex',
		'_is_githuber_mathjax',
		'_is_githuber_mermaid',
	);

	/**
	 * Markdown controller with the posting hooks loaded.
	 *
	 * @var Markdown_Hooks|null
	 */
	protected $markdown;

	/**
	 * Recorded HTTP responses, keyed by URL prefix.
	 *
	 * @var array<string, string> URL prefix => fixture file under tests/php/fixtures/http.
	 */
	private $http_fixtures = array();

	/**
	 * URLs of HTTP requests that had no recorded response.
	 *
	 * @var string[]
	 */
	private $unexpected_requests = array();

	/**
	 * Clear plugin state that survives between tests.
	 */
	public function set_up() {
		parent::set_up();

		$this->http_fixtures       = array();
		$this->unexpected_requests = array();
		add_filter( 'pre_http_request', array( $this, 'intercept_http_request' ), 10, 3 );

		foreach ( self::OPTION_GROUPS as $group ) {
			delete_option( $group );
		}

		$this->reset_static_caches();
		$this->markdown = null;
	}

	/**
	 * Fail the test if it tried to reach the network.
	 */
	public function tear_down() {
		$unexpected = $this->unexpected_requests;

		parent::tear_down();

		$this->assertSame( array(), $unexpected, 'The test made HTTP requests without a recorded response.' );
	}

	/**
	 * Answer a URL from a recorded response instead of the network.
	 *
	 * @param string $url_prefix Requests whose URL starts with this get the fixture.
	 * @param string $file       File name under tests/php/fixtures/http.
	 */
	protected function add_http_fixture( $url_prefix, $file ) {
		$this->http_fixtures[ $url_prefix ] = $file;
	}

	/**
	 * Send a request to the plugin's REST API through rest_do_request(), with
	 * a fresh server so the routes are registered by the plugin's own
	 * rest_api_init callback.
	 *
	 * @param string $route  Route below githuber-md/v1, starting with '/'.
	 * @param array  $params Body parameters.
	 * @param array  $file   Optional upload for the `file` field.
	 * @return WP_REST_Response
	 */
	protected function rest_post( $route, array $params, array $file = array() ) {
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		rest_get_server();

		$request = new WP_REST_Request( 'POST', '/githuber-md/v1' . $route );
		$request->set_body_params( $params );

		if ( $file ) {
			$request->set_file_params( array( 'file' => $file ) );
			// media_handle_upload() reads the upload from $_FILES, which is
			// where a real REST request's file params come from.
			$_FILES = array( 'file' => $file );
		}

		$response = rest_do_request( $request );

		$_FILES                    = array();
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		return $response;
	}

	/**
	 * An upload of a file from tests/php/fixtures/images, as PHP would hand
	 * it over: a temporary copy (the upload moves it away) and its name.
	 *
	 * @param string $fixture File name under fixtures/images.
	 * @param string $name    Name the browser sent; the fixture name if empty.
	 * @param string $type    MIME type the browser sent.
	 * @return array
	 */
	protected function upload_of( $fixture, $name = '', $type = 'image/png' ) {
		$tmp = wp_tempnam( $fixture );
		copy( dirname( __DIR__ ) . '/fixtures/images/' . $fixture, $tmp );

		return array(
			'name'     => '' === $name ? $fixture : $name,
			'type'     => $type,
			'tmp_name' => $tmp,
			'error'    => UPLOAD_ERR_OK,
			'size'     => filesize( $tmp ),
		);
	}

	/**
	 * Return the requests the guard refused so far and forget them, for a
	 * test that proves the guard sees a code path (the proof must not fail
	 * tear_down()).
	 *
	 * @return string[] URLs.
	 */
	protected function take_unexpected_requests() {
		$urls                      = $this->unexpected_requests;
		$this->unexpected_requests = array();

		return $urls;
	}

	/**
	 * Keep the suite off the network: serve recorded responses, refuse and
	 * record everything else.
	 *
	 * Limits: only requests through the WordPress HTTP API pass this filter;
	 * raw curl_* calls and file_get_contents() of a URL would bypass it (the
	 * plugin has none; test-uploaders and test-remote-images check that). The check runs in
	 * tear_down(), so a test class that overrides tear_down() must call
	 * parent::tear_down().
	 *
	 * @param false|array|WP_Error $response A response from an earlier filter, or false.
	 * @param array                $args     Request arguments.
	 * @param string               $url      Request URL.
	 * @return array|WP_Error
	 */
	public function intercept_http_request( $response, $args, $url ) {
		if ( false !== $response ) {
			return $response;
		}

		foreach ( $this->http_fixtures as $url_prefix => $file ) {
			if ( 0 === strpos( $url, $url_prefix ) ) {
				return array(
					'headers'  => array( 'content-type' => 'application/json' ),
					'body'     => file_get_contents( dirname( __DIR__ ) . '/fixtures/http/' . $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		}

		$this->unexpected_requests[] = $url;

		return new WP_Error( 'githuber_tests_offline', "No recorded response for {$url}." );
	}

	/**
	 * Reset static caches that would otherwise leak settings between tests.
	 */
	protected function reset_static_caches() {
		Converter::reset();
	}

	/**
	 * Apply a setting profile: store its options and log in as its role.
	 *
	 * @param array $profile Profile definition from tests/golden/profiles.php.
	 */
	protected function apply_profile( array $profile ) {
		foreach ( $profile['options'] as $group => $values ) {
			update_option( $group, $values );
		}

		$role    = isset( $profile['role'] ) ? $profile['role'] : 'administrator';
		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user_id );

		$this->reset_static_caches();
	}

	/**
	 * Load the Markdown controller's posting hooks, as the post editor screen does.
	 *
	 * @return Markdown_Hooks
	 */
	protected function load_markdown_hooks() {
		// The admin registers this support for the enabled post types
		// (post and page by default) and for revisions.
		foreach ( array( 'post', 'page', 'revision' ) as $post_type ) {
			add_post_type_support( $post_type, Post_Meta::POST_TYPE_SUPPORT );
		}

		$this->markdown = new Markdown_Hooks( new Settings() );
		$this->markdown->register();

		return $this->markdown;
	}

	/**
	 * Drop per-request state, as if the next save came in a new HTTP request.
	 *
	 * The parser is cached statically and keeps counters (footnotes, for
	 * example) that a real request never carries over.
	 */
	protected function simulate_new_request() {
		if ( $this->markdown ) {
			$this->markdown->unregister();
		}

		$this->reset_static_caches();
		$this->load_markdown_hooks();
	}

	/**
	 * Save a post the way the edit screen does.
	 *
	 * The post-new.php screen creates an empty auto-draft first, so the form
	 * always submits an update for an existing ID. The data arrives slashed.
	 *
	 * @param string $markdown Markdown source.
	 * @param int    $post_id  Existing post ID to update, or 0 for a new post.
	 * @return int Post ID.
	 */
	protected function save_markdown_post( $markdown, $post_id = 0 ) {
		if ( ! $post_id ) {
			$post_id = wp_insert_post(
				array(
					'post_title'  => 'Auto Draft',
					'post_status' => 'auto-draft',
					'post_type'   => 'post',
				),
				true
			);
			$this->assertNotWPError( $post_id );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => 'Golden',
					'post_content' => $markdown,
					'post_status'  => 'publish',
					'post_type'    => 'post',
				)
			),
			true
		);

		$this->assertNotWPError( $result );

		clean_post_cache( $result );

		return $result;
	}

	/**
	 * Read a post row straight from the database, bypassing every filter.
	 *
	 * @param int $post_id Post ID.
	 * @return object Row with post_content and post_content_filtered.
	 */
	protected function get_raw_post( $post_id ) {
		global $wpdb;

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT post_content, post_content_filtered FROM {$wpdb->posts} WHERE ID = %d",
				$post_id
			)
		);
	}

	/**
	 * Set the request fields the plugin reads, as a browser request would.
	 *
	 * The test framework empties the superglobals before every test.
	 *
	 * @param array $get  Query string fields.
	 * @param array $post Form fields.
	 */
	protected function set_request( array $get, array $post = array() ) {
		$_GET     = $get;
		$_POST    = $post;
		$_REQUEST = array_merge( $get, $post );
	}

	/**
	 * Boot a fresh copy of the plugin, as the next request would.
	 *
	 * Core's own callbacks on the hooks that tests fire are removed first, so
	 * only the plugin's run (core's admin_init checks for updates and sends
	 * headers, for example). The test framework restores every hook after
	 * the test.
	 *
	 * For a wp-admin request the plugin decides at wp_loaded, before admin.php
	 * sets the current screen, so the screen used here has no post type:
	 * is_admin() is true and the post type can only come from the request.
	 * The test then fires admin_init, as admin.php does.
	 *
	 * @param bool $admin Whether this is a wp-admin request.
	 */
	protected function boot_plugin( $admin ) {
		foreach ( array( 'admin_init', 'admin_enqueue_scripts', 'admin_notices', 'wp_enqueue_scripts', 'wp_print_scripts' ) as $hook_name ) {
			remove_all_actions( $hook_name );
		}

		if ( $admin ) {
			set_current_screen( 'dashboard' );
		}

		$githuber = new Githuber\Plugin();
		$githuber->boot();
		$githuber->init();

		if ( $admin ) {
			do_action( 'admin_init' );
		}
	}

	/**
	 * Callbacks on a hook that belong to the plugin.
	 *
	 * Found by the file the callback is defined in, so the result does not
	 * depend on class or method names.
	 *
	 * @param string $hook_name Hook name.
	 * @return string[] Callback descriptions, "name@priority".
	 */
	protected function plugin_callbacks( $hook_name ) {
		global $wp_filter;

		$found = array();

		if ( empty( $wp_filter[ $hook_name ] ) ) {
			return $found;
		}

		foreach ( $wp_filter[ $hook_name ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$reflection = $this->reflect_callback( $callback['function'] );

				if ( $reflection && $this->is_plugin_file( $reflection->getFileName() ) ) {
					$found[] = $reflection->getName() . '@' . $priority;
				}
			}
		}

		return $found;
	}

	/**
	 * Reflection of a hook callback.
	 *
	 * @param callable $callback Callback.
	 * @return ReflectionFunctionAbstract|null
	 */
	private function reflect_callback( $callback ) {
		try {
			if ( is_array( $callback ) ) {
				return new ReflectionMethod( $callback[0], $callback[1] );
			}

			if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				return new ReflectionMethod( $callback );
			}

			if ( is_object( $callback ) && ! $callback instanceof Closure ) {
				return new ReflectionMethod( $callback, '__invoke' );
			}

			return new ReflectionFunction( $callback );
		} catch ( ReflectionException $e ) {
			return null;
		}
	}

	/**
	 * Whether a file is part of the plugin's own code.
	 *
	 * @param string|false $file Absolute path.
	 * @return bool
	 */
	private function is_plugin_file( $file ) {
		return GITHUBER_PLUGIN_PATH === $file || ( is_string( $file ) && 0 === strpos( $file, GITHUBER_PLUGIN_DIR . 'src/' ) );
	}

	/**
	 * Run a probe script from tests/php/fixtures/probes in a new PHP process
	 * and return its result (see probes/bootstrap.php).
	 *
	 * @param string   $script File name in tests/php/fixtures/probes.
	 * @param string[] $args   Command-line arguments.
	 * @param string[] $ini    PHP settings for the new process, "name=value".
	 * @return array Decoded result.
	 */
	protected function run_probe( $script, array $args = array(), array $ini = array() ) {
		$command = escapeshellarg( PHP_BINARY );

		foreach ( $ini as $setting ) {
			$command .= ' -d ' . escapeshellarg( $setting );
		}

		$command .= ' ' . escapeshellarg( dirname( __DIR__ ) . '/fixtures/probes/' . $script );

		foreach ( $args as $arg ) {
			$command .= ' ' . escapeshellarg( $arg );
		}

		$output = array();
		$status = null;
		exec( $command . ' 2>&1', $output, $status ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec

		$this->assertSame( 0, $status, implode( "\n", $output ) );

		$line = (string) end( $output );
		$this->assertStringStartsWith( 'GITHUBER_PROBE ', $line, implode( "\n", $output ) );

		return json_decode( substr( $line, strlen( 'GITHUBER_PROBE ' ) ), true );
	}

	/**
	 * Collect the plugin's post meta, keyed by meta key.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	protected function get_plugin_meta( $post_id ) {
		$meta = array();

		foreach ( self::META_KEYS as $key ) {
			if ( metadata_exists( 'post', $post_id, $key ) ) {
				$meta[ $key ] = get_metadata( 'post', $post_id, $key, true );
			}
		}

		return $meta;
	}
}
