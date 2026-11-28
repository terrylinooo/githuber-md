<?php
/**
 * Golden tests for the save path.
 *
 * @package Githuber\Tests
 */

/**
 * Saves every fixture under every setting profile and compares what lands in
 * the database (post_content, post_content_filtered, post meta) and what the
 * editor is given back, with the snapshots.
 *
 * @group golden
 */
class Test_Golden_Save extends Githuber_Test_Case {

	/**
	 * Profiles that only affect display are skipped here.
	 *
	 * @var string[]
	 */
	const DISPLAY_ONLY_PROFILES = array( 'plain-display' );

	/**
	 * Every (profile, fixture) pair.
	 *
	 * @return array
	 */
	public function data_profile_fixture() {
		$cases = array();

		foreach ( Golden_File::profiles() as $profile_name => $profile ) {
			if ( in_array( $profile_name, self::DISPLAY_ONLY_PROFILES, true ) ) {
				continue;
			}
			foreach ( Golden_File::fixtures() as $fixture_name => $markdown ) {
				$cases[ "{$profile_name}/{$fixture_name}" ] = array( $profile_name, $fixture_name, $markdown );
			}
		}

		return $cases;
	}

	/**
	 * Save output matches the snapshot.
	 *
	 * @dataProvider data_profile_fixture
	 *
	 * @param string $profile_name Profile name.
	 * @param string $fixture_name Fixture name.
	 * @param string $markdown     Fixture Markdown.
	 */
	public function test_save_matches_snapshot( $profile_name, $fixture_name, $markdown ) {
		$profile = Golden_File::profiles()[ $profile_name ];

		if ( ! empty( $profile['crlf'] ) ) {
			$markdown = str_replace( "\n", "\r\n", $markdown );
		}

		$this->apply_profile( $profile );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( $markdown );
		$saved   = $this->get_raw_post( $post_id );

		// What the edit screen's textarea receives.
		$edit_markdown = apply_filters( 'edit_post_content', $saved->post_content, $post_id );

		// Open the edit screen again and press "Update" without touching anything.
		$this->simulate_new_request();
		$this->save_markdown_post( $edit_markdown, $post_id );
		$resaved = $this->get_raw_post( $post_id );

		$report = array(
			'filtered_equals_source' => $saved->post_content_filtered === $markdown,
			'edit_equals_source'     => $edit_markdown === $markdown,
			'resave_content_same'    => $resaved->post_content === $saved->post_content,
			'resave_filtered_same'   => $resaved->post_content_filtered === $saved->post_content_filtered,
			'meta'                   => $this->get_plugin_meta( $post_id ),
		);

		$base = "save/{$profile_name}/{$fixture_name}";

		// After the posts exist, so post IDs of later cases do not shift.
		Golden_File::skip_core_difference( $this, $base );

		Golden_File::assert_matches( $this, "{$base}.html", $saved->post_content );
		Golden_File::assert_matches( $this, "{$base}.json", Golden_File::json( $report ) );

		// Only snapshot the side texts when they differ from the source, to
		// keep the diff readable.
		if ( ! $report['filtered_equals_source'] ) {
			Golden_File::assert_matches( $this, "{$base}.filtered.md", $saved->post_content_filtered );
		}
		if ( ! $report['edit_equals_source'] ) {
			Golden_File::assert_matches( $this, "{$base}.edit.md", $edit_markdown );
		}
		if ( ! $report['resave_content_same'] ) {
			Golden_File::assert_matches( $this, "{$base}.resave.html", $resaved->post_content );
		}
	}
}
