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

* **Requirements:** WordPress 6.7 and PHP 7.4 or later.
* **Editor:** CodeMirror 6 replaces Editor.md. The spell-check dictionaries, the keyword suggestion tool and the Editor.md themes are gone.
* **No CDN:** Every library ships with the plugin. Nothing is loaded from another site.
* **Settings:** A new Githuber MD menu with a Dashboard and a Settings page. Your saved options are kept.
* **Security:** Content is filtered more strictly. A link written in Markdown keeps only the URL schemes WordPress allows, and a post whose author cannot post unfiltered HTML is always filtered.

The full list of changes is in the [changelog](https://wordpress.org/plugins/wp-githuber-md/#developers).

## FAQ

**What does uninstalling remove?** Only with "Clear all Settings" turned on (General tab) are the plugin's options and post meta deleted. Post content, including the Markdown, is never deleted. On a multisite network, uninstalling cleans the site it runs on only; the other sites keep their options and post meta.

**I switched a post to the rich editor. What happens to its Markdown?** When you save the post from the rich editor, its HTML replaces the Markdown source. The revisions saved before still hold the Markdown and can be restored.

**Are posts saved through the REST API converted?** Only with "Convert REST API Saves" turned on (General tab). Then a post sent to `wp/v2` with Markdown content is stored as if saved from the editor, an update that sends no `content` (only the title or status, for example) leaves the post as it is, and reading a post with `context=edit` returns its Markdown in `content.raw`. It is off by default: anything that sends HTML to the REST API would have it read as Markdown. Posts saved through XML-RPC, WP-CLI or `wp_insert_post()` in code are stored as sent.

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
| `make test.php` | PHPUnit: golden snapshots and integration tests |
| `make test.js` | Vitest unit tests (builds first) |
| `make test.e2e` | Playwright end-to-end tests: everything on the block theme, then the front-end specs on the classic fixture theme `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Build `dist/wp-githuber-md-<version>.zip` (the release workflow uses the same script) and check its contents |

## License

GPLv3 or later
