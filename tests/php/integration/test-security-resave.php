<?php
/**
 * Markdown written by a user without unfiltered_html stays filtered when a
 * user with that capability saves the post again.
 *
 * @package Githuber\Tests
 */

/**
 * A contributor's post is published by an editor or administrator: they
 * open it in the Markdown editor and save. That save converts the stored
 * Markdown again, this time without KSES. Nothing the contributor wrote may
 * turn into markup KSES removed for the contributor.
 *
 * The samples are harmless: `<marquee>`, the attribute `contenteditable`
 * and the URL scheme `probe:` only stand for "something KSES removes".
 */
class Test_Security_Resave extends Githuber_Test_Case {

	/**
	 * Markdown whose HTML holds something KSES removes.
	 *
	 * @return array<string, string[]>
	 */
	public function data_markdown() {
		$samples = array(
			'link scheme'             => '[text](probe:value)',
			'reference link scheme'   => "[text][ref]\n\n[ref]: probe:value",
			'image scheme'            => '![alt](probe:value)',
			'autolink scheme'         => '<probe://value>',
			'figure scheme'           => '%[alt](probe:value "Caption")',
			'figure attribute'        => '%[alt](https://example.com/a.png" contenteditable="true)',
			'figure alt'              => '%[alt" contenteditable="true](https://example.com/a.png)',
			'figure caption'          => '%[alt](https://example.com/a.png "<marquee>caption</marquee>")',
			'inline katex'            => 'Math `$$ <marquee>x</marquee> $$` here.',
			'inline mathjax'          => 'Math `$ <marquee>x</marquee> $` here.',
			'inline katex, encoded'   => 'Math `$$ &lt;marquee&gt;x&lt;/marquee&gt; $$` here.',
			'inline mathjax, encoded' => 'Math `$ &lt;marquee&gt;x&lt;/marquee&gt; $` here.',
			'inline katex, numeric'   => 'Math `$$ &#60;marquee&#62;x $$` here.',
			'link scheme, encoded'    => '[text](&#112;robe&#58;value)',
			'link scheme, spaced'     => "[text](pro\tbe:value)",
			'figure scheme, encoded'  => '%[alt](&#112;robe&#58;value)',
			'image data uri'          => '![alt](data:text/html;base64,cHJvYmU6dmFsdWU=)',
			'tilde and backtick mix'  => "~`~\n<marquee>x</marquee>\n~`~",
			'markdown in html'        => '<div markdown="1">&lt;marquee&gt;x&lt;/marquee&gt;</div>',
			'encoded tag in a fence'  => "```\n&lt;marquee&gt;x&lt;/marquee&gt;\n```",
			'fence in a shortcode'    => "[caption]\n```\n<marquee>x</marquee>\n```\n[/caption]",
			'inline code'             => 'Code `<marquee>x</marquee>` here.',
			'keyboard key'            => 'Key `<marquee>x</marquee>}` here.',
			'mixed fence markers'     => "`~`\n<marquee>x</marquee>\n`~`",
			'fence in an html block'  => "<div>\n```\n<marquee>x</marquee>\n```\n</div>",
			'tab fence'               => "\t```\n\t<marquee>x</marquee>\n\t```",
			'fence with odd language' => "```a<marquee>b\ncode\n```",
			'task list'               => '- [ ] <marquee>x</marquee>',
			'raw html'                => '<marquee contenteditable="true">x</marquee>',
			'heading'                 => '# Title <marquee>x</marquee>',
			'table'                   => "| a |\n|---|\n| <marquee>x</marquee> |",
			'footnote'                => "Text[^1]\n\n[^1]: <marquee>x</marquee>",
			'abbreviation'            => "HTML text\n\n*[HTML]: a\" contenteditable=\"true",
			'special attributes'      => '# Title {#id .class contenteditable=true}',
			'shortcode'               => '[caption]<marquee>x</marquee>[/caption]',
		);

		$data = array();

		foreach ( array( 'contributor', 'author' ) as $role ) {
			foreach ( array( 'defaults', 'all-features' ) as $profile ) {
				foreach ( $samples as $name => $markdown ) {
					$data[ "{$role}, {$profile}: {$name}" ] = array( $role, $profile, $markdown );
				}
			}
		}

		return $data;
	}

	/**
	 * The administrator's save of the same Markdown stores no markup that
	 * KSES removed for its author.
	 *
	 * @dataProvider data_markdown
	 *
	 * @param string $role     Role of the author.
	 * @param string $profile  Settings profile.
	 * @param string $markdown Markdown.
	 */
	public function test_resave_by_administrator_adds_nothing( $role, $profile, $markdown ) {
		$settings         = Golden_File::profiles()[ $profile ];
		$settings['role'] = $role;
		$this->apply_profile( $settings );
		$this->load_markdown_hooks();

		$post_id = $this->save_markdown_post( $markdown );
		$first   = $this->get_raw_post( $post_id )->post_content;

		// The administrator opens the post and saves it unchanged.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->simulate_new_request();

		$source = apply_filters( 'edit_post_content', $first, $post_id );
		$this->simulate_new_request();
		$this->save_markdown_post( $source, $post_id );

		$second = $this->get_raw_post( $post_id )->post_content;

		foreach ( array( '<marquee', 'contenteditable=', 'probe:' ) as $probe ) {
			if ( false === strpos( $first, $probe ) ) {
				$this->assertStringNotContainsString( $probe, $second, "First save:\n{$first}\nSecond save:\n{$second}" );
			}
		}
	}
}
