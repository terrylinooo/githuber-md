<?php
/**
 * What an unset option means.
 *
 * @package Githuber\Tests
 */

use Githuber\Settings;

/**
 * Settings::effective() (docs/architecture.md P6, D3): the stored value, or
 * the value the code acts on for an unset key, which the admin app shows.
 * The table is derived from the readers of each key and pinned here, also
 * by reading the plugin's source for the `'no' !==` readers.
 */
class Test_Settings_Effective extends Githuber_Test_Case {

	/**
	 * Unset keys: toggles read with `'no' !==` are on, every other toggle
	 * off; choices show their schema default; text is empty; post types are
	 * post and page.
	 */
	public function test_unset_values() {
		foreach ( Settings::GROUPS as $group ) {
			delete_option( $group );
		}

		$settings = new Settings();

		foreach ( Settings::schema() as $group => $fields ) {
			foreach ( $fields as $key => $field ) {
				$value = $settings->effective( $key, $group );

				switch ( $field['type'] ) {
					case 'toggle':
						$expected = in_array( $key, array( 'support_html_figure', 'markdown_editor_switcher', 'allow_shortcode', 'is_image_paste_media_library' ), true ) ? 'yes' : 'no';
						break;
					case 'select':
					case 'radio':
						$expected = $field['default'];
						break;
					case 'post_types':
						$expected = array(
							'post' => 'post',
							'page' => 'page',
						);
						break;
					default:
						$expected = '';
				}

				$this->assertSame( $expected, $value, "{$group}[{$key}]" );
			}
		}

		// Where the UI default differs from the behaviour (F3).
		$this->assertSame( 'no', $settings->effective( 'smart_quotes', 'githuber_preferences' ) );
		$this->assertSame( 'yes', Settings::schema()['githuber_preferences']['smart_quotes']['default'] );
		$this->assertSame( 'yes', $settings->effective( 'support_html_figure', 'githuber_extensions' ) );
		$this->assertSame( 'no', Settings::schema()['githuber_extensions']['support_html_figure']['default'] );
		$this->assertSame( 'no', $settings->effective( 'disable_autosave', 'githuber_markdown' ) );
	}

	/**
	 * The keys that are on unless `no` are exactly those the code reads
	 * with is_not_no() or `'no' !==`, or turns off only for `'no' ===`.
	 */
	public function test_on_unless_no_matches_the_readers() {
		$found = array();

		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( GITHUBER_PLUGIN_DIR . 'src' ) );

		foreach ( $files as $file ) {
			if ( '.php' !== substr( $file->getFilename(), -4 ) || false !== strpos( $file->getPathname(), 'class-settings.php' ) ) {
				continue;
			}

			$code = file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

			preg_match_all( "/is_not_no\\(\\s*'([a-z_]+)'/", $code, $matches );
			$found = array_merge( $found, $matches[1] );
			preg_match_all( "/'no' (?:!==|===) \\\$[a-z_>\\-]*->get\\(\\s*'([a-z_]+)'/", $code, $matches );
			$found = array_merge( $found, $matches[1] );
			preg_match_all( "/'no' (?:!==|===) \\\$settings->get\\(\\s*'([a-z_]+)'/", $code, $matches );
			$found = array_merge( $found, $matches[1] );
		}

		$found = array_values( array_unique( $found ) );
		sort( $found );

		$expected = Settings::ON_UNLESS_NO;
		sort( $expected );

		$this->assertSame( $expected, $found );
	}

	/**
	 * Stored values win; a toggle's odd stored value reads as the code does.
	 */
	public function test_stored_values() {
		update_option(
			'githuber_extensions',
			array(
				'support_html_figure' => 'no',
				'support_task_list'   => 'on',
			)
		);
		update_option(
			'githuber_preferences',
			array(
				'smart_quotes'    => 'yes',
				'allow_shortcode' => 'maybe',
			)
		);
		update_option( 'githuber_modules', array( 'prism_theme' => 'okaidia' ) );
		update_option( 'githuber_markdown', array( 'enable_markdown_for_post_types' => array() ) );

		$settings = new Settings();

		$this->assertSame( 'no', $settings->effective( 'support_html_figure', 'githuber_extensions' ) );
		$this->assertSame( 'no', $settings->effective( 'support_task_list', 'githuber_extensions' ) );
		$this->assertSame( 'yes', $settings->effective( 'smart_quotes', 'githuber_preferences' ) );
		$this->assertSame( 'yes', $settings->effective( 'allow_shortcode', 'githuber_preferences' ) );
		$this->assertSame( 'okaidia', $settings->effective( 'prism_theme', 'githuber_modules' ) );
		$this->assertSame(
			array(
				'post' => 'post',
				'page' => 'page',
			),
			$settings->effective( 'enable_markdown_for_post_types', 'githuber_markdown' ),
			'An empty list means post and page.'
		);
	}

	/**
	 * Every key in effective_values(), and highlight.js off while Prism is on.
	 */
	public function test_effective_values_apply_the_highlighter_rule() {
		update_option(
			'githuber_modules',
			array(
				'support_prism'     => 'yes',
				'support_highlight' => 'yes',
			)
		);

		$values = ( new Settings() )->effective_values();

		foreach ( Settings::schema() as $group => $fields ) {
			$this->assertSame( array_keys( $fields ), array_keys( $values[ $group ] ), $group );
		}

		$this->assertSame( 'yes', $values['githuber_modules']['support_prism'] );
		$this->assertSame( 'no', $values['githuber_modules']['support_highlight'] );
	}
}
