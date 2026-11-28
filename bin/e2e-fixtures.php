<?php
/**
 * Create the posts the front-end E2E specs visit that cannot be made through
 * the editor. Idempotent: posts are found by slug and rewritten.
 *
 * - e2e-old-post: the golden kitchen-sink HTML stored directly, without any
 *   plugin meta, like a post saved before a module was switched on, or by
 *   Jetpack Markdown.
 * - e2e-plain-page: a page with no code, math, diagrams, emoji or links.
 * - e2e-code-page: a page (not a single post, so no TOC module) with code,
 *   and a diagram block that also carries a highlighter language class.
 *
 * - e2e-toc-deep-link: headings, one with a non-ASCII id set in raw HTML.
 * - e2e-emoji: a shortcode in text and in code, and one in an approved
 *   comment.
 * - e2e-toc-levels: h2/h3/h2 levels and headings with existing ids, for the
 *   jQuery-TOC comparison (tests/e2e/fixtures/toc-p2a-done-classic.json).
 * - e2e-broken-diagrams: one broken and one good block per diagram type.
 * - The user `e2e-author` (password `e2e-author`, role author, so no
 *   unfiltered_html), for the preview safety test of the CM6 editor.
 * - The admin's block editor welcome guide is off (it loads s.w.org images).
 * - zh_TW is made an installed site language (an empty core catalogue).
 * - WordPress's update checks are marked as done, so no admin request of
 *   the run makes their blocking calls to api.wordpress.org (see
 *   tests/e2e/utils/login.js).
 *
 * Usage: wp eval-file bin/e2e-fixtures.php [widgets]
 *
 * With `widgets` (run while the classic fixture theme is active) the TOC
 * widget is put in its widget area instead.
 *
 * @package Githuber\Tests
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$githuber_root = dirname( __DIR__ );

$githuber_fixtures = array(
	'e2e-old-post'        => array(
		'post_type'    => 'post',
		'post_title'   => 'E2E old post',
		'post_content' => file_get_contents( $githuber_root . '/tests/golden/expected/save/all-features/15-kitchen-sink.html' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	),
	'e2e-plain-page'      => array(
		'post_type'    => 'page',
		'post_title'   => 'E2E plain page',
		'post_content' => "<p>Just words.</p>\n<p>Nothing to render here.</p>",
	),
	'e2e-toc-deep-link'   => array(
		'post_type'    => 'post',
		'post_title'   => 'E2E TOC deep link',
		'post_content' => "<h2 id=\"é x\">Accent</h2>\n<p>One.</p>\n<h2>Second</h2>\n" . str_repeat( "<p>Filler paragraph to make the page scroll.</p>\n", 60 ) . "<h3>Third</h3>\n<p>End.</p>",
	),
	'e2e-emoji'           => array(
		'post_type'    => 'post',
		'post_title'   => 'E2E emoji',
		'post_content' => "<p>Launch :rocket: today.</p>\n<p>In code: <code>:rocket:</code></p>",
	),
	'e2e-toc-levels'      => array(
		'post_type'    => 'post',
		'post_title'   => 'E2E TOC levels',
		'post_content' => "<h2>One</h2>\n<p>a</p>\n<h3>One point one</h3>\n<p>b</p>\n<h3 id=\"kept-id\">Kept id</h3>\n<p>c</p>\n<h2 id=\"with space\">Two</h2>\n<p>d</p>\n<h4>Deep</h4>\n<h2>Three</h2>",
	),
	'e2e-broken-diagrams' => array(
		'post_type'    => 'post',
		'post_title'   => 'E2E broken diagrams',
		'post_content' => implode(
			"\n",
			array(
				'<pre><code class="language-mermaid">graph LR; A--&gt;;; --&gt;--&gt;</code></pre>',
				'<pre><code class="language-mermaid">graph LR; C--&gt;D;</code></pre>',
				'<pre><code class="language-flow">this is not a flowchart</code></pre>',
				"<pre><code class=\"language-flow\">st=&gt;start: Start\ne=&gt;end\nst-&gt;e</code></pre>",
				'<pre><code class="language-seq">A-&gt;: hi</code></pre>',
				'<pre><code class="language-seq">C-&gt;D: ok</code></pre>',
			)
		),
	),
	'e2e-code-page'       => array(
		'post_type'    => 'page',
		'post_title'   => 'E2E code page',
		'post_content' => "<p>Code on a page.</p>\n<pre><code class=\"language-php\">&lt;?php\necho 'Hello';</code></pre>\n<p>A diagram block with a second language class.</p>\n<pre><code class=\"language-php language-mermaid\">graph LR; A--&gt;B;</code></pre>",
	),
);

// Run the three update checks now, with every request refused at once:
// each stores its "last checked" time before it asks the server, so admin
// requests of the next twelve hours skip them instead of blocking on
// api.wordpress.org. Done in both modes: a change of the site language
// (tests/e2e/i18n.spec.js) clears these caches (core's
// update_option_WPLANG => wp_clean_update_cache), and the classic-theme run
// logs in again afterwards.
require_once ABSPATH . 'wp-includes/update.php';
add_filter(
	'pre_http_request',
	static function () {
		return new WP_Error( 'githuber_e2e_offline', 'Update checks are skipped in E2E runs.' );
	}
);
wp_version_check( array(), true );
wp_update_plugins();
wp_update_themes();

if ( isset( $args[0] ) && 'widgets' === $args[0] ) {
	update_option(
		'widget_githuber-toc',
		array(
			2              => array( 'title' => 'Contents' ),
			'_multiwidget' => 1,
		)
	);
	$githuber_sidebars                     = get_option( 'sidebars_widgets', array() );
	$githuber_sidebars['githuber-sidebar'] = array( 'githuber-toc-2' );
	update_option( 'sidebars_widgets', $githuber_sidebars );
	WP_CLI::success( 'TOC widget placed.' );
	return;
}

// Store the HTML exactly as given, as the old plugin or Jetpack did.
kses_remove_filters();

foreach ( $githuber_fixtures as $githuber_slug => $githuber_post ) {
	$githuber_existing = get_page_by_path( $githuber_slug, OBJECT, $githuber_post['post_type'] );

	$githuber_id = wp_insert_post(
		wp_slash(
			array_merge(
				$githuber_post,
				array(
					'ID'                    => $githuber_existing ? $githuber_existing->ID : 0,
					'post_name'             => $githuber_slug,
					'post_status'           => 'publish',
					'post_content_filtered' => '',
				)
			)
		),
		true
	);

	if ( is_wp_error( $githuber_id ) ) {
		WP_CLI::error( $githuber_id->get_error_message() );
	}

	foreach ( array_keys( get_post_meta( $githuber_id ) ) as $githuber_key ) {
		if ( 0 === strpos( $githuber_key, '_is_githuber' ) || 0 === strpos( $githuber_key, '_githuber' ) ) {
			delete_post_meta( $githuber_id, $githuber_key );
		}
	}

	if ( 'e2e-emoji' === $githuber_slug && ! get_comments( array( 'post_id' => $githuber_id ) ) ) {
		wp_insert_comment(
			array(
				'comment_post_ID'  => $githuber_id,
				'comment_author'   => 'Reader',
				'comment_content'  => 'A comment :rocket: here.',
				'comment_approved' => 1,
			)
		);
	}

	WP_CLI::log( "{$githuber_slug}: " . get_permalink( $githuber_id ) );
}

// An author: KSES applies to what they save and preview.
$githuber_author = get_user_by( 'login', 'e2e-author' );

if ( $githuber_author ) {
	wp_update_user(
		array(
			'ID'        => $githuber_author->ID,
			'role'      => 'author',
			'user_pass' => 'e2e-author',
		)
	);
} else {
	$githuber_author = wp_insert_user(
		array(
			'user_login' => 'e2e-author',
			'user_pass'  => 'e2e-author',
			'user_email' => 'e2e-author@example.org',
			'role'       => 'author',
		)
	);

	if ( is_wp_error( $githuber_author ) ) {
		WP_CLI::error( $githuber_author->get_error_message() );
	}
}

// The block editor's welcome guide is off for the admin: it loads its
// pictures from s.w.org, a request to another host made by core, not the
// plugin (the per-post switch test opens the block editor).
$githuber_admin = get_user_by( 'login', 'admin' );
if ( $githuber_admin ) {
	global $wpdb;
	$githuber_key         = $wpdb->get_blog_prefix() . 'persisted_preferences';
	$githuber_preferences = get_user_meta( $githuber_admin->ID, $githuber_key, true );
	$githuber_preferences = is_array( $githuber_preferences ) ? $githuber_preferences : array();

	$githuber_preferences['core/edit-post'] = array_merge(
		isset( $githuber_preferences['core/edit-post'] ) ? (array) $githuber_preferences['core/edit-post'] : array(),
		array( 'welcomeGuide' => false )
	);
	$githuber_preferences['_modified']      = gmdate( 'c' );
	update_user_meta( $githuber_admin->ID, $githuber_key, $githuber_preferences );
}

// zh_TW as an installed site language, for the translation spec
// (tests/e2e/i18n.spec.js): WordPress offers and accepts only languages
// with a core catalogue in WP_LANG_DIR, and the site cannot download one.
// An empty catalogue is enough; core text stays English, the plugin's own
// catalogue (languages/) is the one under test.
if ( ! in_array( 'zh_TW', get_available_languages(), true ) ) {
	wp_mkdir_p( WP_LANG_DIR );
	// An MO file without messages: magic, revision 0, 0 strings, both
	// tables at byte 28, no hash table.
	file_put_contents( WP_LANG_DIR . '/zh_TW.mo', pack( 'V7', 0x950412de, 0, 0, 28, 28, 0, 28 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP-CLI fixture.
}

WP_CLI::success( 'E2E fixtures ready.' );
