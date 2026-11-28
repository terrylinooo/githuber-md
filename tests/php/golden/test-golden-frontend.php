<?php
/**
 * Golden tests for the front end.
 *
 * @package Githuber\Tests
 */

/**
 * Compares what visitors get for a saved post: the filtered content, and the
 * scripts, styles and inline footer code the modules add to the page.
 *
 * @group golden
 */
class Test_Golden_Frontend extends Githuber_Test_Case {

	/**
	 * Profiles used for display snapshots.
	 *
	 * @var string[]
	 */
	const DISPLAY_PROFILES = array( 'fresh-install', 'all-features', 'plain-display' );

	/**
	 * Profiles used for asset snapshots.
	 *
	 * @var string[]
	 */
	const ASSET_PROFILES = array( 'all-features', 'defaults' );

	/**
	 * Build entries used instead of build/entries.php, so snapshots do not
	 * depend on the hashes of a build.
	 *
	 * @var array
	 */
	const ENTRIES = array(
		'frontend' => array(
			'file' => 'js/frontend-HASH.js',
			'css'  => array(),
		),
	);

	/**
	 * Restore front-end globals the plugin and WordPress cache between requests.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_scripts']        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_styles']         = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_script_modules'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core global, reset between tests.

		add_filter(
			'githuber_md_asset_entries',
			static function () {
				return self::ENTRIES;
			}
		);

		// The [embed] in 10-shortcodes.md asks YouTube's oEmbed endpoint.
		// Serve the response recorded from it, so the suite never goes online.
		$this->add_http_fixture(
			'https://www.youtube.com/oembed?maxwidth=500&maxheight=750&url=https%3A%2F%2Fwww.youtube.com%2Fwatch%3Fv%3DdQw4w9WgXcQ&',
			'youtube-oembed-dQw4w9WgXcQ.json'
		);
	}

	/**
	 * Build (profile, fixture) pairs for the given profiles.
	 *
	 * @param string[] $profile_names Profile names.
	 * @return array
	 */
	private function cases_for( array $profile_names ) {
		$cases = array();

		foreach ( $profile_names as $profile_name ) {
			foreach ( Golden_File::fixtures() as $fixture_name => $markdown ) {
				$cases[ "{$profile_name}/{$fixture_name}" ] = array( $profile_name, $fixture_name, $markdown );
			}
		}

		return $cases;
	}

	/**
	 * Display cases.
	 *
	 * @return array
	 */
	public function data_display() {
		return $this->cases_for( self::DISPLAY_PROFILES );
	}

	/**
	 * Asset cases.
	 *
	 * @return array
	 */
	public function data_assets() {
		return $this->cases_for( self::ASSET_PROFILES );
	}

	/**
	 * Save the fixture, boot the plugin's front end with the profile's
	 * settings and visit the post.
	 *
	 * @param string $profile_name Profile name.
	 * @param string $markdown     Fixture Markdown.
	 */
	private function visit_post( $profile_name, $markdown ) {
		$this->apply_profile( Golden_File::profiles()[ $profile_name ] );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( $markdown );

		// The plugin bootstrapped before any option existed; that run removed
		// wptexturize. Put the core default back, then boot again with the
		// profile's options, as a real page load would.
		add_filter( 'the_content', 'wptexturize' );
		$githuber = new Githuber\Plugin();
		$githuber->boot();
		$githuber->init();

		$this->go_to( get_permalink( $post_id ) );
		$this->assertTrue( have_posts() );
		the_post();
	}

	/**
	 * Replace environment-specific URLs.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function normalize( $text ) {
		return str_replace(
			array( GITHUBER_PLUGIN_URL, home_url() ),
			array( '{plugin_url}/', '{home_url}' ),
			$text
		);
	}

	/**
	 * Rendered content matches the snapshot.
	 *
	 * @dataProvider data_display
	 *
	 * @param string $profile_name Profile name.
	 * @param string $fixture_name Fixture name.
	 * @param string $markdown     Fixture Markdown.
	 */
	public function test_display_matches_snapshot( $profile_name, $fixture_name, $markdown ) {
		$this->visit_post( $profile_name, $markdown );

		$html = apply_filters( 'the_content', get_the_content() );

		// After the post exists, so post IDs (`more-<id>`) of later cases are
		// the same whether this one is skipped or not.
		Golden_File::skip_core_difference( $this, "display/{$profile_name}/{$fixture_name}" );

		Golden_File::assert_matches( $this, "display/{$profile_name}/{$fixture_name}.html", $this->normalize( $html ) );
	}

	/**
	 * Enqueued assets and footer scripts match the snapshot.
	 *
	 * @dataProvider data_assets
	 *
	 * @param string $profile_name Profile name.
	 * @param string $fixture_name Fixture name.
	 * @param string $markdown     Fixture Markdown.
	 */
	public function test_assets_match_snapshot( $profile_name, $fixture_name, $markdown ) {
		$this->visit_post( $profile_name, $markdown );

		// After the post exists, so post IDs of later cases do not shift.
		if ( ! method_exists( 'WP_Script_Modules', 'get_queue' ) ) {
			$this->markTestSkipped( 'WP_Script_Modules::get_queue() and get_registered() arrive after WordPress 6.7; the minimum-version run (P5 item 7) cannot read the module queue.' );
		}

		do_action( 'wp_enqueue_scripts' );

		$assets = array(
			'scripts' => $this->describe_queue( wp_scripts() ),
			'styles'  => $this->describe_queue( wp_styles() ),
			'modules' => $this->describe_modules(),
		);

		ob_start();
		do_action( 'wp_print_footer_scripts' );
		$footer = ob_get_clean();

		$base = "assets/{$profile_name}/{$fixture_name}";

		Golden_File::assert_matches( $this, "{$base}.json", $this->normalize( Golden_File::json( $assets ) ) );
		Golden_File::assert_matches( $this, "{$base}.footer.html", $this->normalize( $footer ) );

		// The loader configuration WordPress prints for the module.
		if ( $assets['modules'] ) {
			$config = apply_filters( 'script_module_data_' . Githuber\Frontend\Assets::MODULE_ID, array() );

			Golden_File::assert_matches( $this, "{$base}.config.json", $this->normalize( Golden_File::json( $config ) ) );
		}
	}

	/**
	 * Script modules queued, in queue order, with their sources.
	 *
	 * @return array
	 */
	private function describe_modules() {
		$modules = array();

		foreach ( wp_script_modules()->get_queue() as $id ) {
			$registered     = wp_script_modules()->get_registered( $id );
			$modules[ $id ] = $registered ? $registered['src'] : null;
		}

		return $modules;
	}

	/**
	 * Handles and sources of everything queued, in queue order.
	 *
	 * @param WP_Dependencies $deps Scripts or styles.
	 * @return array
	 */
	private function describe_queue( WP_Dependencies $deps ) {
		$queue = array();

		foreach ( $deps->queue as $handle ) {
			$queue[ $handle ] = isset( $deps->registered[ $handle ] ) ? $deps->registered[ $handle ]->src : null;
		}

		return $queue;
	}
}
