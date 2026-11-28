# Githuber MD: Markdown editor for WordPress

[English](./README.md) · [繁體中文](./docs/readme/README.zh-tw.md) · [简体中文](./docs/readme/README.zh-cn.md) · [日本語](./docs/readme/README.ja.md) · [한국어](./docs/readme/README.ko.md) · [Français](./docs/readme/README.fr.md) · [Deutsch](./docs/readme/README.de.md) · [Español](./docs/readme/README.es.md) · [Português](./docs/readme/README.pt.md) · [Italiano](./docs/readme/README.it.md) · [Русский](./docs/readme/README.ru.md) · [Türkçe](./docs/readme/README.tr.md) · [Tiếng Việt](./docs/readme/README.vi.md) · [Bahasa Indonesia](./docs/readme/README.id.md) · [العربية](./docs/readme/README.ar.md)

![Githuber MD](./assets/images/readme/cover.png)

Githuber MD lets you write WordPress posts and pages in Markdown. It replaces the classic editor's text box with a Markdown editor (CodeMirror 6) and a live preview. On your site it adds code highlighting, math, diagrams, emoji and a table of contents.

Every library ships with the plugin. Neither the editor nor your site loads anything from another server.

## How it works

1. Your Markdown is saved in `wp_posts.post_content_filtered`.
2. When you save, the Markdown is converted to HTML and saved in `wp_posts.post_content`. That HTML is what visitors, feeds and other plugins see.
3. On your site, one small script checks each page and loads only the libraries it needs. A post saved before you turned a feature on gets that feature too, without being saved again.

## Requirements

* WordPress 6.7 or later (tested up to 7.1)
* PHP 7.4 or later

## Download

| Source | Download |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub releases | https://github.com/terrylinooo/githuber-md/releases |

## Installation

1. Install the plugin from the Plugins screen, or upload the `wp-githuber-md` folder to `/wp-content/plugins/`.
2. Activate it on the Plugins screen.
3. Go to Githuber MD > Dashboard to turn features on, and to Githuber MD > Settings to adjust them.

## Features

### Markdown editor with live preview

![The editor in split mode](./assets/images/readme/editor.png)

* Toolbar and keyboard shortcuts.
* Three modes: edit only, split, or preview only.
* Fullscreen, line numbers, and a light or dark theme.
* The server renders the preview the same way it renders a saved post, so you see highlighted code, math and diagrams exactly as they will appear.
* Toolbar buttons for "Read more" (`<!--more-->`) and "Page break" (`<!--nextpage-->`).

### Paste or drop images

![Paste an image into the editor](./assets/images/readme/image-paste.png)

Paste or drop an image into the editor to upload it. It can go to:

* the media library;
* the uploads folder;
* Imgur, sm.ms or Chevereto.

The Markdown for the image is inserted where you pasted.

### HTML to Markdown

![Convert an HTML post to Markdown](./assets/images/readme/html-to-markdown.png)

A post written in HTML shows a "Convert to Markdown" notice. The "HTML to Markdown" box beside the editor converts whatever text is in the editor.

### On your site

Each picture is the whole browser window; click it to see it full size.

| Screenshot | Feature |
| --- | --- |
| <a href="./assets/images/readme/frontend-code.png"><img src="./assets/images/readme/frontend-code.png" width="480" alt="Code highlighting"></a> | **Code highlighting**<br>Prism or highlight.js, with a copy button. |
| <a href="./assets/images/readme/frontend-katex.png"><img src="./assets/images/readme/frontend-katex.png" width="480" alt="Math"></a> | **Math**<br>KaTeX or MathJax. |
| <a href="./assets/images/readme/frontend-mermaid.png"><img src="./assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagrams and charts written in Mermaid syntax. |
| <a href="./assets/images/readme/frontend-flowchart.png"><img src="./assets/images/readme/frontend-flowchart.png" width="480" alt="Flowcharts"></a> | **Flowcharts**<br>Flow charts drawn by flowchart.js. |
| <a href="./assets/images/readme/frontend-sequence.png"><img src="./assets/images/readme/frontend-sequence.png" width="480" alt="Sequence diagrams"></a> | **Sequence diagrams**<br>UML sequence diagrams written as text. |
| <a href="./assets/images/readme/frontend-toc.png"><img src="./assets/images/readme/frontend-toc.png" width="480" alt="Table of contents"></a> | **Table of contents**<br>In the post or as a widget. |
| <a href="./assets/images/readme/frontend-lists.png"><img src="./assets/images/readme/frontend-lists.png" width="480" alt="Task lists and emoji"></a> | **Task lists and emoji**<br>GitHub-style task lists, and Unicode emoji from `:shortcode:`. |

### Dashboard and settings

![The Dashboard](./assets/images/readme/dashboard.png)

The Githuber MD menu has a Dashboard with one card per feature: turn it on or off, see what it affects, and open its settings. The Settings page has tabs.

![Settings: Editor tab](./assets/images/readme/settings-editor.png)

### More

* Markdown Extra, HTML5 figures with captions, and keyboard-key style for inline code.
* Turn Markdown on or off for a single post. Works with the block editor and custom post types.
* Optionally download remote images into your uploads folder when you save.
* Yoast SEO readability analysis of the Markdown.
* Every editor tool runs on a REST API (`githuber-md/v1`) that checks the user's capabilities.
* Translations: Traditional Chinese (zh_TW) and Simplified Chinese (zh_CN).

## Upgrading from 1.x

Version 2.0.0 is a rewrite of the whole plugin. Posts are not changed by the upgrade. What a 1.x user will notice:

| Area | What changed |
| --- | --- |
| Requirements | WordPress 6.7 and PHP 7.4 or later. On older versions the plugin shows a notice and does nothing else; published posts still display. |
| Posts | Stored posts are not changed by the upgrade. Markdown is still stored in `post_content_filtered` and HTML in `post_content`, as before. |
| Editor | CodeMirror 6 replaces Editor.md, with toolbar, keyboard shortcuts, edit / split / preview modes, fullscreen, image paste and drop, and the media modal. There is no setting to go back (the `editor_engine` option existed only during development). A post written in HTML shows a "Convert to Markdown" notice. |
| Editor tools removed | Spell-check dictionaries (the browser's own spell check is used), the keyword suggestion tool, the Editor.md themes (the editor is now light or dark), the toolbar theme, the "HTML decode" option, and the date/time, HTML entities, reference-link and emoji-picker buttons. Ctrl/Cmd-K is now "link". |
| Preview | Rendered by the server through the same code as a save, so it equals the saved post. `[toc]` is shown literally, as on the site. An embed that was never displayed shows as a link until the post has been viewed. The preview writes nothing and makes no request to another site. |
| No CDN | Every library is bundled with the plugin. The `cdnjs` / `jsDelivr` choices are gone and stored values are ignored. Nothing is loaded from another site, in the editor or on the front end. |
| Loading | One small script on the front end; libraries load only on pages that need them. Posts saved before a module was enabled now get it without a re-save. Archive pages render every post's blocks. The package is about half its 1.x size. |
| Highlighting | Prism 1.30 and highlight.js 11 (new class names; a few highlight.js themes were renamed). When both are on only Prism runs, and the settings page stores it that way. The copy button sits outside the `<pre>`, so code blocks are slightly narrower on the left. |
| Math | KaTeX 0.19; MathJax 3 from the plugin (no right-click menu). |
| Diagrams | Mermaid 12 (new default look, wider nodes). Mermaid no longer breaks when Prism is on. A diagram with an error keeps its source text instead of an error image, and does not stop the other diagrams. flowchart.js and sequence diagrams updated. |
| Emoji | `:shortcode:` becomes a Unicode character in `span.githuber-md-emoji` (custom CSS for `.post .emoji` must be changed), only in post content. Names without a Unicode emoji (such as `:octocat:`) stay as text. |
| Table of contents | Works on block themes, where it lists the article's headings with ids from `toc-0`; ids on classic themes are unchanged. TOC links always point at the heading's final id. The widget still shows on single posts only. |
| Links in new tab | Works on block themes and adds `rel="noopener"`. |
| Settings | A new top-level Githuber MD menu: a Dashboard with one card per feature (switch it on or off, see what it affects, open its settings) and a Settings page with tabs. The old Settings > WP Githuber MD address opens the dashboard. Changes are stored when you click Save, through the REST route githuber-md/v1/settings; only the options you changed are written, so options you never saved keep their meaning. Stored options are read unchanged; removed options are dropped when their group is saved. Unset options show what they actually do. The post type list shows only types with an admin screen. The About tab is shorter. |
| Tools and permissions | The per-post switch, HTML to Markdown and image paste use the REST API (`githuber-md/v1`) and follow capabilities (`edit_post`, `publish_posts`, `upload_files`) instead of role names. HTML to Markdown no longer deletes double quotes. Image paste accepts PNG, JPEG, GIF and WebP, checks the real file content and the upload size limit, and sends Imgur, sm.ms and Chevereto uploads through the WordPress HTTP API with certificate checks. |
| Switching a post to the rich editor | Saving it from the rich editor now replaces the Markdown source (older revisions keep it). With "rich editor by default", posts that are already Markdown keep opening in the Markdown editor, and posts that are not Markdown yet are saved as HTML. |
| Remote image fetch | Uses the WordPress HTTP API, refuses private and local addresses (also as redirect targets), accepts PNG, JPEG, GIF and WebP only, and leaves the URL alone when a download fails. |
| Security | Links and images written in Markdown syntax keep only the URL schemes WordPress allows (plus image data URIs for images); other schemes are emptied for every user. A post that is not edited as Markdown is stored exactly as WordPress stores it. A `<` in inline math is stored as `&lt;`. MathJax runs with its Safe extension, so `\href` takes http and https only. Flowchart nodes keep ordinary links only, and `:$function` click callbacks are no longer run. Remote images are copied only for users who can upload files. The HTML of a Markdown post is also filtered for its author: when the author cannot post unfiltered HTML, an editor's or administrator's save is filtered too (to keep an iframe or script in such a post, make yourself its author first). |
| Removed | Comment Markdown code (it never worked), debug mode, XML-RPC code (it never ran), and all admin-ajax endpoints. |
| Admin | The plugin no longer adds a stylesheet to every admin screen. The revisions screen labels the Markdown field "Markdown content". |
| Translations | Traditional Chinese (zh_TW) and Simplified Chinese (zh_CN) cover every string, the editor included. |
| Developers | The global functions `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` and `githuber_load_view()` are deprecated: they still exist and log a deprecation notice, and go in a later major version. `githuber_get_option()` stays. New filters: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; the misspelt `githuber_md_suppot_post_types` still works. |
| Uninstall | With "Clear all Settings" on, uninstalling also removes the MathJax post meta. On multisite it cleans the site it runs on only. |

## FAQ

**What does uninstalling remove?** Only with "Clear all Settings" turned on (General tab) are the plugin's options and post meta deleted. Post content, including the Markdown, is never deleted. On a multisite network, uninstalling cleans the site it runs on only; the other sites keep their options and post meta.

**I switched a post to the rich editor. What happens to its Markdown?** When you save the post from the rich editor, its HTML replaces the Markdown source. The revisions saved before still hold the Markdown and can be restored.

## Author

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/en/blog)

## Development

Only Docker and Make are needed on the host; PHP, Composer and Node run in containers.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Visit `http://localhost:8000` and log in with `admin` / `admin`. Set `WP_PORT=8080` to use another port. Run `make help` for every target.

| Command | What it does |
|---|---|
| `make assets` | Build the front end into `build/` with Vite (`make assets.watch` rebuilds on change) |
| `make lint` | WordPress Coding Standards (PHPCS with WPCS and PHPCompatibilityWP for PHP 7.4+) and ESLint (`@wordpress/eslint-plugin`) |
| `make lint.php74` | `php -l` on every PHP file of the release zip in `php:7.4-cli` |
| `make test.php` | PHPUnit: golden snapshots and integration tests |
| `make compat.install` / `make test.php.matrix` | PHPUnit on PHP 7.4: against the WordPress 7.1 test libraries (no skips) and against WordPress 6.7, the minimum (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` runs one leg) |
| `make test.js` | Vitest unit tests (builds first) |
| `make test.e2e` | Playwright end-to-end tests: everything on the block theme, then the front-end specs on the classic fixture theme `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | The same suite on WordPress 6.7, in a throwaway Compose project |
| `make i18n` / `make i18n.check` | Rebuild the POT and the editor's JSON translations / check that they are up to date |
| `make dist` | Build `dist/wp-githuber-md-<version>.zip` (the release workflow uses the same script) and check its contents |
| `make test.dist` | Install that zip on a clean WordPress in a throwaway Compose project and run the `@dist` smoke test |
| `make test.multisite` | Install the zip network-wide on a throwaway multisite at `http://localhost` (port 80) and run the `@multisite` smoke test |
| `make wp.profile PROFILE=defaults` | Apply a settings profile from `tests/golden/profiles.php` |
| `make readme.screenshots` | Retake the README images in `assets/images/readme/` from the running site (`tests/e2e/readme.spec.js`) |

**Code layout.** PHP lives in `src/` under the `Githuber` namespace with WordPress file
names (`Githuber\Post\Save_Handler` is `src/post/class-save-handler.php`; see
`src/class-autoloader.php`): `markdown/` converts Markdown to HTML, `post/` holds the save,
edit and revision hooks, `rest/` the REST API, `uploads/` the image upload backends,
`admin/` the wp-admin wiring, settings page and meta boxes, `frontend/` the front-end output,
`views/` the templates. `admin/class-admin-page.php` serves the Dashboard and Settings app
(`resources/js/admin`, React from WordPress, Tailwind scoped to `#githuber-md-admin`) and
`rest/class-settings-controller.php` saves its options. `src/deprecated.php` keeps four 1.x global functions as deprecated
shims. `docs/architecture.md` is the design.

**Front end.** `resources/js` is the source: `frontend/index.js` is the only script the
plugin puts on a page (a script module of a few kilobytes); it reads its configuration,
finds what the page needs and imports the feature chunks (`features/*.js`: Prism or
highlight.js, copy buttons, link target, KaTeX, MathJax 3, Mermaid, flowchart, sequence
diagrams, emoji, table of contents) on demand. `editor/` is the CodeMirror 6 editor and
`admin/` the Dashboard and Settings app (its components ported from Airygen SEO). No jQuery.
Every library comes from `node_modules` and is bundled by Vite into `build/` (not in Git;
`make dist` and the release workflow build it). `build/entries.php` tells PHP the hashed
entry files. No file is loaded from another host.

**Golden snapshots.** `tests/golden/fixtures/*.md` are saved under every profile in
`tests/golden/profiles.php`; what lands in the database, what the editor gets back and
what visitors see are compared with `tests/golden/expected/`. They are the compatibility
contract for existing posts. Update them with `make test.golden.update` only when an output
change is intended, and review the diff.

**Updating snapshots.** Each kind of snapshot has its own way to be rewritten; run it only
for an intended output change and review the diff before keeping it.

| Snapshot | Where | How to rewrite |
|---|---|---|
| Golden save, display and assets output | `tests/golden/expected/` | `make test.golden.update` (deletes the folder, then reruns `--group golden` with `GOLDEN_UPDATE=1`) |
| Inline front-end CSS (`md-style`) per profile | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` does not touch these) |
| Recorded HTTP responses (oEmbed) | `tests/php/fixtures/http/` | Fetch the URL again by hand and replace the file. The PHPUnit suite never goes online: any HTTP request without a recorded response fails the test. |
| E2E screenshots (one per feature block and theme, plus the whole post) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (both themes) |

**Probe scripts.** `tests/php/fixtures/probes/` holds scripts that tests run in a new PHP
process, for what cannot happen inside PHPUnit: the requirement notices are decided while
the plugin's main file is included (`admin-notices.php`, used by `test-requirements.php`), and
`uninstall.php` needs the constant `WP_UNINSTALL_PLUGIN`, which would stay defined for the rest
of the run (`uninstall.php`, used by `test-uninstall.php`). They read the PHPUnit test
database, roll back anything they write and print their result as a last line
`GITHUBER_PROBE <JSON>`. To debug one, run it by hand while the test database exists, for
example `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Translations.** `languages/` holds the POT, the `zh_TW` and `zh_CN` catalogues and the
editor's JSON files. After changing strings: `make i18n`, translate the new entries,
compile the `.mo` files (`msgfmt`), `make i18n` again; `tests/js/translations.test.js`
checks that every entry is translated.

## License

GPLv3 or later
