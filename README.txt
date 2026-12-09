=== WP Githuber MD - WordPress Markdown Editor ===
Contributors: terrylin
Tags: markdown, markdown editor, katex, mermaid, syntax highlighting
Requires at least: 6.7
Tested up to: 7.1
Stable tag: 2.0.2
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl.html

Write posts in Markdown with a live preview. Code highlighting, math, diagrams, emoji and a table of contents, all bundled with the plugin.

== Description ==

WP Githuber MD lets you write posts and pages in Markdown. It replaces the classic editor's text box with a CodeMirror 6 Markdown editor and a live preview; on the front end it adds code highlighting, math, diagrams, emoji and a table of contents.

Read the documentation on [GitHub](https://github.com/terrylinooo/githuber-md).

= How it works =

1. Your Markdown is saved in `wp_posts.post_content_filtered`.
2. The Markdown is converted to HTML on save, and the HTML is saved in `wp_posts.post_content`, which is what visitors, feeds and other plugins see.
3. On the front end one small script looks at the page and loads only the libraries it needs (Prism or highlight.js, KaTeX, MathJax, Mermaid, flowchart, sequence diagrams, emoji, table of contents). Posts saved before a module was turned on get it too, without saving them again.

Every library is bundled with the plugin. Neither the editor nor the front end loads anything from another site.

= Features =

* A Dashboard of feature cards and a Settings page with tabs, under the Githuber MD menu.
* Markdown editor (CodeMirror 6): toolbar, keyboard shortcuts, edit, split and preview modes, fullscreen, line numbers, light or dark look.
* Live preview rendered by the server, the same as the saved post, with highlighted code, math and diagrams.
* Paste or drop an image into the editor to upload it: to the media library or the uploads folder, or to Imgur, sm.ms or Chevereto.
* "HTML to Markdown" tool, and a "Convert to Markdown" notice for posts written in HTML.
* Turn Markdown on or off for a single post; works with the block editor and custom post types.
* Optional download of remote images into your uploads folder on save.
* Markdown Extra, GitHub-flavored task lists, HTML5 figure with caption, keyboard-key style for inline code.
* Syntax highlighting with Prism or highlight.js, with a copy button.
* KaTeX and MathJax math, Mermaid, flowchart and sequence diagrams.
* Unicode emoji from `:shortcode:`.
* Table of contents inside the post and as a widget.
* Yoast SEO readability analysis of the Markdown.
* A REST API (`githuber-md/v1`) behind every editor tool, checked against the user's capabilities.
* Translations: Traditional Chinese (zh_TW) and Simplified Chinese (zh_CN).

== Installation ==

1. Install the plugin from the Plugins screen, or upload the `wp-githuber-md` folder to `/wp-content/plugins/`.
2. Activate it on the Plugins screen.
3. Go to Githuber MD > Dashboard to switch features on, and Githuber MD > Settings for the details.

WordPress 6.7 and PHP 7.4 or later are required.

== Frequently Asked Questions ==

= Does the upgrade from 1.x change my posts? =

No. Posts are stored as before: Markdown in `post_content_filtered`, HTML in `post_content`. See the 2.0.0 changelog for what looks different.

= Does the plugin load anything from a CDN? =

No. Every library is bundled, in the editor and on the front end.

= Can I go back to the editor of 1.x? =

No. 2.0 has one editor, CodeMirror 6.

= I switched a post to the rich editor. What happens to its Markdown? =

When you save the post from the rich editor, its HTML replaces the Markdown source. The revisions saved before still hold the Markdown and can be restored from the revisions screen.

= What does uninstalling remove? =

Only with "Clear all settings" turned on (Preferences tab) are the plugin's options and post meta deleted. Post content, including the Markdown, is never deleted. On a multisite network, uninstalling cleans the site it runs on only; the other sites keep their options and post meta.

= Where do I report a problem? =

On [GitHub](https://github.com/terrylinooo/githuber-md/issues).

== Screenshots ==

1. The Markdown editor with the live preview.
2. Highlighted code on the site.
3. The Dashboard.
4. The Settings page.

== Copyright ==

WP Githuber MD, Copyright 2018-2026 [Terry Lin](https://terryl.in)
WP Githuber MD is distributed under the terms of the GNU GPL

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

== Changelog ==

= 2.0.2 =

* New: "Convert REST API Saves" (General → Writing, off by default). With it on, Markdown sent through the REST API, for example by an app or a script, is converted as it is in the editor. Only writes that send content are converted: trashing a post or updating only its title keeps the Markdown as it is.
* Fix: A post with a bare HTML block caused a PHP 8 TypeError on save (issue #413).
* Fix: A raw HTML block no longer raises the `mb_convert_encoding()` HTML-ENTITIES deprecation on PHP 8.2 and later.
* Fix: Attachment descriptions saved from the media modal are stored as sent. Fenced text in them was escaped, one level deeper on each save (issue #420).
* Fix: For a post that is not edited as Markdown, changes other plugins make to its content while it is saved are kept (issue #422).
* Parsedown 1.8.0 and ParsedownExtra 0.9.0. A longer code fence that shows a shorter one is now parsed correctly, and PHP 8.4 no longer reports deprecations when they load.

= 2.0.1 =

* Fix: Saving or previewing a post failed when another plugin, such as WP Rollback, loaded a different version of Parsedown. The libraries bundled with the plugin now carry names of their own, so other plugins' copies no longer affect it.

= 2.0.0 =

A rewrite of the whole plugin. What a 1.x user will notice:

* Requirements: WordPress 6.7 and PHP 7.4 or later. On older versions the plugin shows a notice and does nothing else; published posts still display.
* Posts: Stored posts are not changed by the upgrade. Markdown is still stored in `post_content_filtered` and HTML in `post_content`, as before.
* Editor: CodeMirror 6 replaces Editor.md, with toolbar, keyboard shortcuts, edit / split / preview modes, fullscreen, image paste and drop, and the media modal. There is no setting to go back (the `editor_engine` option existed only during development). A post written in HTML shows a "Convert to Markdown" notice.
* Editor tools removed: Spell-check dictionaries (the browser's own spell check is used), the keyword suggestion tool, the Editor.md themes (the editor is now light or dark), the toolbar theme, the "HTML decode" option, and the date/time, HTML entities, reference-link and emoji-picker buttons. Editor.md's `[========]` page break is replaced by a "Page break" button that inserts WordPress's own `<!--nextpage-->`. Ctrl/Cmd-K is now "link".
* Preview: Rendered by the server through the same code as a save, so it equals the saved post. `[toc]` is shown literally, as on the site. An embed that was never displayed shows as a link until the post has been viewed. The preview writes nothing and makes no request to another site.
* No CDN: Every library is bundled with the plugin. The `cdnjs` / `jsDelivr` choices are gone and stored values are ignored. Nothing is loaded from another site, in the editor or on the front end.
* Loading: One small script on the front end; libraries load only on pages that need them. Posts saved before a module was enabled now get it without a re-save. Archive pages render every post's blocks. The package is about half its 1.x size.
* Highlighting: Prism 1.30 and highlight.js 11 (new class names; a few highlight.js themes were renamed). When both are on only Prism runs, and the settings page stores it that way. The copy button sits outside the `<pre>`, so code blocks are slightly narrower on the left.
* Math: KaTeX 0.19; MathJax 3 from the plugin (no right-click menu).
* Diagrams: Mermaid 12 (new default look, wider nodes). Mermaid no longer breaks when Prism is on. A diagram with an error keeps its source text instead of an error image, and does not stop the other diagrams. flowchart.js and sequence diagrams updated.
* Emoji: `:shortcode:` becomes a Unicode character in `span.githuber-md-emoji` (custom CSS for `.post .emoji` must be changed), only in post content. Names without a Unicode emoji (such as `:octocat:`) stay as text.
* Table of contents: Works on block themes, where it lists the article's headings with ids from `toc-0`; ids on classic themes are unchanged. TOC links always point at the heading's final id. The widget still shows on single posts only.
* Links in new tab: Works on block themes and adds `rel="noopener"`.
* Settings: A new top-level Githuber MD menu: a Dashboard with one card per feature (switch it on or off, see what it affects, open its settings) and a Settings page with tabs. The old Settings > WP Githuber MD address opens the dashboard. Changes are stored when you click Save, through the REST route githuber-md/v1/settings; only the options you changed are written, so options you never saved keep their meaning. Stored options are read unchanged; removed options are dropped when their group is saved. Unset options show what they actually do. The post type list shows only types with an admin screen. The About tab is shorter.
* Tools and permissions: The per-post switch, HTML to Markdown and image paste use the REST API (`githuber-md/v1`) and follow capabilities (`edit_post`, `publish_posts`, `upload_files`) instead of role names. HTML to Markdown no longer deletes double quotes. Image paste accepts PNG, JPEG, GIF and WebP, checks the real file content and the upload size limit, and sends Imgur, sm.ms and Chevereto uploads through the WordPress HTTP API with certificate checks.
* Switching a post to the rich editor: Saving it from the rich editor now replaces the Markdown source (older revisions keep it). With "rich editor by default", posts that are already Markdown keep opening in the Markdown editor, and posts that are not Markdown yet are saved as HTML.
* Remote image fetch: Uses the WordPress HTTP API, refuses private and local addresses (also as redirect targets), accepts PNG, JPEG, GIF and WebP only, and leaves the URL alone when a download fails.
* Security: Links and images written in Markdown syntax keep only the URL schemes WordPress allows (plus image data URIs for images); other schemes are emptied for every user. A post that is not edited as Markdown is stored exactly as WordPress stores it. A `<` in inline math is stored as `&lt;`. MathJax runs with its Safe extension, so `\href` takes http and https only. Flowchart nodes keep ordinary links only, and `:$function` click callbacks are no longer run. Remote images are copied only for users who can upload files. The HTML of a Markdown post is also filtered for its author: when the author cannot post unfiltered HTML, an editor's or administrator's save is filtered too (to keep an iframe or script in such a post, make yourself its author first).
* Removed: Comment Markdown code (it never worked), debug mode, XML-RPC code (it never ran), and all admin-ajax endpoints.
* Admin: The plugin no longer adds a stylesheet to every admin screen. The revisions screen labels the Markdown field "Markdown content".
* Translations: Traditional Chinese (zh_TW) and Simplified Chinese (zh_CN) cover every string, the editor included.
* Developers: The global functions `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` and `githuber_load_view()` are deprecated: they still exist and log a deprecation notice, and go in a later major version. `githuber_get_option()` stays. New filters: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; the misspelt `githuber_md_suppot_post_types` still works.
* Uninstall: With "Clear all settings" on, uninstalling also removes the MathJax post meta. On multisite it cleans the site it runs on only.

= 1.17.0 =
- Fix XSS vulnerable issue.

= 1.16.2 =
- Test for compatibility with WordPress 6.2.2 and PHP 8.2.5 (No new updates for this version, just testing for compatibility)
- Fix coding style.
- Mermaid.js has been updated to 9.4.3

= 1.16.1 =
- Fix issue #253 - KaTax... by xxNull-lsk
- Fix issue #252 - Bulk action... by hmaragy
- Improve #252 Update composer.json to allow bedrock installs by jawngee
- Fix issue #230 - jsdeliver url by Bronya0
- Test up to WordPress 5.8.1
- Test up to PHP 8.0

= 1.16.0 =
- Fix issue #209 - HTML unescaped in code blocks.
- Fix issue #210 - Inline MathJax is not displayed.
- Upgrade Mermaid JavaScript library from 8.0.0 to 8.9.0
- Upgrade KaTax JavaScript library from 0.11.1 to 0.12.0
- Upgrade Flowchart.js JavaScript library from 1.11.3 to 1.14.1

= 1.15.2 =
- Fix errors in WP CLI.

= 1.15.1 =
- Fix issue #184 - The position of typing dialog should be under the focused line.
- Fix issue #187 - Task List - Compatible with PHP 7.4

= 1.15.0 =
- New feature - Keyword suggestion tool.

= 1.14.0 =
- Feature request #86, #135 - Emojify module.
- Fix issue #163 - Update KaTex version.
- Fix issue #127, #149 - Link opening method.
- Fix issue #156 - Highlight C code block.
- Fix issue #120 - FlowChart identification code - flow, which occurs a conflict to Prism.
- Fix issue #103 - Markdown editor UI - add support to zh_CN

= 1.13.1 =
- Bug fix - Missing property in Markdown class.

= 1.13.0 =
- New feature - MathJax.

= 1.12.2 =
- Fix issue #144 - Deregistering `autosave` script gives error. (Fixed by alpipego. Thanks for contributing.)
- Fix issue #143 - Unable to upload images to sm.ms. (The v1 API is deprecated.)
- Fix issue #147 - Update CodeMirror themes.

= 1.12.1 =
- Move settings to the option submenu.

= 1.12.0 =
- Feature request #75 - Save images to local folder.
- New feature - Syntax highlighter by highlight.js
- Hide `support comment` option because it doesn't work now.
- Update uninstall.php

= 1.11.9 =
- Fix issue #126 - Conflict with WordPress 5.3 ( `add_plugins_menu` function changes )
- PR #118 - Allow adding links to other file types rather than only inserting images.

= 1.11.8 =
- Fix issue #107 - Fix parsing inline KaTax syntax.
- Fix issue #104 - UL list does not display correctly in the preview panel.

= 1.11.7 =
- Fix issue #99 - a CSS conflict in menu page.
- Fix issue #91 - post_id check.
- Feature request #98 - Add a new option in Preferences.

= 1.11.6 =
- Fix issue #89 - Code block parsing problems.
- Fix issue #96 - KaTex not working when using only inline syntax.

= 1.11.5 =
- Jetpack compatibility #80, #81, thanks @jeherve
- Fix issue #92
- Remove donation information.

= 1.11.4 =
* Fix issue #72: Syntax highlight - use prism autoloader plugin instead.
* Feature request #74: Add an option for match highlighter.

= 1.11.3 =
* Fix issue #70: Bug occurs when adding featured image.
* Fix issue #71: Support Shortcodes Ultimate plugin.

= 1.11.2 =
* Fix issue #31 - This issue occurred again because of the modification of #57.

= 1.11.1 =
* Fix issue #68: Cannot display javascript template text correctly on code blocks.
* Fix issue: TOC should not be displayed on homepage and archive pages.
* Improve: Spellcheck compatibility check.
* Improve: Allow Markdown syntax in code blocks.

= 1.11.0 =
* Feature request #65: Spell check.
* Add new settings in the Preferences tab.

= 1.10.1 =
* Feature request #59: Move the front added .css and .js to the inline script section.
* Issue #62: Fix add media button that is invalid for other types of media files such as audio.
* Fix incorrect link coloring in marked.js
* Issue #49: Images are inserted at the end of the document.

= 1.10.0 =
* Feature request #53: Add `Copy-to-Clipboard` button on syntax highlighting code blocks.
* Fix issue #52 - Remove auto-match highlighter.
* Fix issue #57 - Preserve code blocks in a list.

= 1.9.1 =
* Fix issue #48: Because some systems don't have `php_fileinfo` installed, use `$_FILES['type']` instead.

= 1.9.0 =
* Add feature: TOC (Table of contents) module.
* Add feature: Transform `&amp;` to `&` in URLs.

= 1.8.6 =
* Fix issue #44: Unable to insert linked images.
* Fix issue #45: HTML-to-Markdown doesn't transform table as expected.

= 1.8.5 =
* Add feature: Githuber MD extensions - Inline code block with keyboard style. Example: `{ctrl}`
* Fix issue: inline code block doesn't work on just one character, for example `a`. This issue is associated with issue #42

= 1.8.2 =
* Fix issue #42: Markdown syntax takes effect between two inline code blocks.

= 1.8.1 =
* Fix issue: wp_get_attachment_url() doesn't distinguish whether a page request arrives via HTTP or HTTPS
* Fix issue #38 - preserve inline code block.
* Add Simplified Chinese language package.

= 1.8.0 =
* Fix issue #39: Live-preview doesn't react when Sync Scrolling is off.
* Feature request #36: Image-paste - add suport to sm.ms (another image hosting service)
* Fix bug: register_activation_hook does not implement when activating plugin at the first time.
* Fix issue: incorrect variable name in unstall.php.

= 1.7.4 =
* Fix Javascript syntax error (Link Opening Method).

= 1.7.3 =
* Fix issues: #29, issue #30 and issue #31.
* Fix issue: Makrdown extra not working.

= 1.7.2 =
* Fix issue: disable-revisions not working.
* Add donation information.

= 1.7.1 =
* Bug fix and a bit improvement.

= 1.7.0 =
* Improve setting page UI.
* Add examples in setting pages.
* Issue #22 - footnote.
* Feautue request #19 - Add support to shortcode.
* And other issues...

= 1.6.2 =
* Add a new setting option in ImagePaste module. (feature request #16)
* Add new option when using `Add media -> Insert to post` that allows user insert HTML into post. (feature request #17)
* Fix bug: Classic editor's visual mode is not showed after disabling post type option. (issue #15)
* Imporve: Beautify Markdown switcher.

= 1.6.0 =
* Support cusotm post types.
* Add `Enable Markdown` option beside editor.
* Support Gutenberg editor. Now you are able to disable Markdown for a post then back to use Gutenberg editor.

= 1.5.2 =
* Fix bug: Inserting image not working. (issue #6)
* Support KaTex inline. (feature request #7)
* Add custom Markdown syntax block for HTML 5 `figure` (feature request #8)

= 1.5.0 =
* Detect Jetpack Markdown module.

= 1.4.3 =
* Bug fix - issue #3 - Thank to wojciehm@github for reporting this issue.
* Display a notice if  user's PHP version does not meet the minimum requirement.

= 1.4.2 =
* Fix bug: HTML-to-Markdown helper.

= 1.4.1 =
* Add line-number setting for Markdown Editor.
* Adjust KaTeX module - Now it can only used in the Markdown code blocks that are defined with `katax`.
* Improve Markdown editor - Adjust the dialog button's look and fix the overflow issues.
* Yoast SEO's CSS has a global class name `path` uses animation, will break the Marmaid's SVG in the editor's preview panel, because they both uses the same common class name. We force to remove the animation attribute to make it work.

= 1.4.0 =
* Add Mermaid module.
* Add language pack: zh_CN.
* Fx bugs.

= 1.3.2 =
* Add language pack: zh_TW.
* Fix bugs.

= 1.3.1 =
* Backward compatible with PHP 5.3 and WordPress 4.0.x. (Tested in PHP 5.3.5 with WordPress 4.0.25 OKAY.)
* Modify HTML-to-Markdown helper and image-paste description.
* Add language packs template.
* Improve HTML-to-Markdown helper.

= 1.3.0 =
* Add a `HTML to Markdown` tool beside editor.
* Add an option that allows users to turn off `auto-save`.
* Add more information in About page.

= 1.2.5 =
* Add support to WordPress 5.0 - Thanks to [Classic Editor](https://wordpress.org/plugins/classic-editor/) plugin.

= 1.2.0 =
* Image paste - Provide an option that allows you directly upload to Imgur.com.
* Rename plugin name from "Githuber MD" to "WP Githuber MD".
* Add new settings.

= 1.1.0 =
* Add Image-Paste module.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 2.0.2 =

Fixes a PHP 8 error with bare HTML blocks and escaped attachment descriptions, and adds an option to convert Markdown sent through the REST API.

= 2.0.1 =

Fixes a fatal error on save or preview when another plugin bundles a different version of Parsedown.

= 2.0.0 =

Major rewrite. Needs WordPress 6.7 and PHP 7.4. Existing posts are not changed. The editor, preview, settings page and front-end libraries are new, and nothing loads from another site; see the changelog for everything that looks different.
