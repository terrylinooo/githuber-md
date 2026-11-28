<?php
/**
 * Stored XSS through Markdown.
 *
 * @package Githuber\Tests
 */

/**
 * Users without the unfiltered_html capability must not be able to store
 * script in a post through any Markdown construct, including the markup the
 * plugin builds itself (figures, keyboard keys, task lists, inline math).
 *
 * Administrators and editors have unfiltered_html on single sites and may
 * store any HTML by WordPress design, so they are not tested here.
 */
class Test_Security extends Githuber_Test_Case {

	/**
	 * Attribute values that can carry script.
	 *
	 * @var string[]
	 */
	const URL_ATTRIBUTES = array( 'href', 'src', 'action', 'formaction', 'xlink:href', 'data' );

	/**
	 * Elements that must never be stored.
	 *
	 * @var string[]
	 */
	const FORBIDDEN_TAGS = array( 'SCRIPT', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH', 'FORM', 'BASE', 'META', 'LINK', 'STYLE' );

	/**
	 * XSS vectors written in Markdown.
	 *
	 * @return array<string, string[]>
	 */
	public function data_vectors() {
		$vectors = array(
			'script tag'                => '<script>alert(1)</script>',
			'img onerror'               => '<img src=x onerror=alert(1)>',
			'svg onload'                => '<svg onload=alert(1)></svg>',
			'raw javascript link'       => '<a href="javascript:alert(1)">x</a>',
			'entity-obfuscated link'    => '<a href="jav&#x09;ascript:alert(1)">x</a>',
			'markdown javascript link'  => '[x](javascript:alert(1))',
			'markdown javascript image' => '![x](javascript:alert(1))',
			'reference javascript link' => "[x][1]\n\n[1]: javascript:alert(1)",
			'autolink javascript'       => '<javascript:alert(1)>',
			'data uri link'             => '[x](data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==)',
			'figure alt breakout'       => '%[x" onerror="alert(1)](https://example.com/a.png)',
			'figure javascript src'     => '%[x](javascript:alert(1))',
			'figure caption script'     => '%[x](https://example.com/a.png "<script>alert(1)</script>")',
			'keyboard style'            => '`<img src=x onerror=alert(1)>}`',
			'inline katex breakout'     => '`$$ </code><script>alert(1)</script> $$`',
			'inline mathjax breakout'   => '`$ </code><img src=x onerror=alert(1)> $`',
			'task list item'            => '- [ ] <img src=x onerror=alert(1)>',
			'code block info string'    => "```\"><script>alert(1)</script>\ncode\n```",
			'shortcode wrapper'         => '[caption]<script>alert(1)</script>[/caption]',
			'html block with markdown'  => "<div onclick=\"alert(1)\">\n\n**x**\n\n</div>",
			'extra attribute block'     => '## Heading {onclick=alert(1)}',
		);

		$cases = array();

		foreach ( array( 'contributor', 'author' ) as $role ) {
			foreach ( array( 'all-features', 'markdown-extra' ) as $profile ) {
				foreach ( $vectors as $name => $markdown ) {
					$cases[ "{$role}/{$profile}/{$name}" ] = array( $role, $profile, $markdown );
				}
			}
		}

		return $cases;
	}

	/**
	 * Saved HTML contains no executable markup.
	 *
	 * @dataProvider data_vectors
	 *
	 * @param string $role     User role.
	 * @param string $profile  Settings profile.
	 * @param string $markdown Markdown with an XSS vector.
	 */
	public function test_saved_html_has_no_script( $role, $profile, $markdown ) {
		$settings         = Golden_File::profiles()[ $profile ];
		$settings['role'] = $role;

		$this->apply_profile( $settings );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( $markdown );
		$html    = $this->get_raw_post( $post_id )->post_content;

		$this->assert_no_script( $html );

		// Opening the post and saving it again must not unlock anything.
		$edit_markdown = apply_filters( 'edit_post_content', $html, $post_id );
		$this->simulate_new_request();
		$this->save_markdown_post( $edit_markdown, $post_id );

		$this->assert_no_script( $this->get_raw_post( $post_id )->post_content );
	}

	/**
	 * The author rows of data_vectors(), for the preview pass.
	 *
	 * @return array
	 */
	public function data_preview_vectors() {
		return array_filter(
			$this->data_vectors(),
			static function ( $item ) {
				return 'author' === $item[0];
			}
		);
	}

	/**
	 * The preview (P3a) obeys the same rules: neither the stored HTML nor
	 * the display HTML it answers with carries script.
	 *
	 * @dataProvider data_preview_vectors
	 *
	 * @param string $role     User role.
	 * @param string $profile  Settings profile.
	 * @param string $markdown Markdown with an XSS vector.
	 */
	public function test_preview_html_has_no_script( $role, $profile, $markdown ) {
		$settings         = Golden_File::profiles()[ $profile ];
		$settings['role'] = $role;

		$this->apply_profile( $settings );

		$post_id = self::factory()->post->create( array( 'post_author' => get_current_user_id() ) );
		$result  = ( new Githuber\Post\Preview_Renderer( new Githuber\Settings() ) )->render( $markdown, $post_id );

		$this->assertIsArray( $result );
		$this->assert_no_script( $result['stored'] );
		$this->assert_no_script( $result['display'] );
	}

	/**
	 * Assert that HTML has no script-bearing tags, attributes or URLs.
	 *
	 * @param string $html HTML.
	 */
	private function assert_no_script( $html ) {
		$tags = new WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag() ) {
			$name = $tags->get_tag();

			$this->assertNotContains( $name, self::FORBIDDEN_TAGS, "Forbidden <{$name}> in:\n{$html}" );

			$handlers = $tags->get_attribute_names_with_prefix( 'on' );
			$this->assertEmpty( $handlers, "Event handler on <{$name}> in:\n{$html}" );

			foreach ( self::URL_ATTRIBUTES as $attribute ) {
				$value = $tags->get_attribute( $attribute );

				if ( ! is_string( $value ) ) {
					continue;
				}

				// Browsers ignore control characters and whitespace in schemes.
				$scheme = preg_replace( '/[\x00-\x20]+/', '', $value );

				$this->assertDoesNotMatchRegularExpression(
					'/^(javascript|vbscript|data):/i',
					$scheme,
					"Dangerous {$attribute} on <{$name}> in:\n{$html}"
				);
			}
		}
	}
}
