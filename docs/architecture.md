# WP Githuber MD 2.0 — architecture and phase plan

**As released (2.0.0).** The rewrite described here is finished: phases P1 to P5 are implemented and each passed its review gate. The plugin is version 2.0.0, needs WordPress 6.7 and PHP 7.4, has one editor (CodeMirror 6), loads nothing from other hosts, and keeps the storage format of 1.x; the golden `save/` and `display/` snapshots never changed.

How to read this document now: it is the design **history**, kept as written. Sections 1 to 9 are the design; where the implementation differs, a paragraph marked "as implemented" or "as built" in the same section says so, and those paragraphs win. Section 10 has the brief of each phase followed by what was built. Section 12 records every ruling of the orchestrator (rounds 1 to 22). For the current code, start with 4.1 (PHP layout, without `src/legacy/`, which no longer exists), 5.7 (REST API), 6.2 to 6.6 (front-end loader), 7 (editor), 8.1 (settings) and "P5 as built" in section 10. User-facing changes from 1.x are in `README.md` ("Upgrading from 1.x") and the 2.0.0 changelog of `README.txt`.

**After 2.0.0:** section 10 ends with the brief of phase P6, a new admin UI (dashboard with feature cards and a settings page) in the style of the Airygen SEO plugin. It is a plan, not yet built.

Original status line: design for the rewrite on branch `refactor-2`, for the implementer and the reviewer; every decision was taken from the code at checkpoint `p0-final`.

---

## 1. Invariants

These hold in every phase.

1. `tests/golden/expected/save/**` and `tests/golden/expected/display/**` do not change. This design needs **no** change to either. Section 12 records the orchestrator's decisions.
2. Parsedown 1.7.4 and ParsedownExtra 0.8.1 stay pinned. Parsedown safe mode stays off. KSES is the protection.
3. The storage model stays: HTML in `post_content`, Markdown in `post_content_filtered`, flag `_is_githuber_markdown`, feature meta written on save exactly as today.
4. No browser request to another host. From P2a on this holds for every front-end page; from P3b on for the new editor; from P4b on for every admin screen of the plugin. Until P4b removes Editor.md, the **legacy** editor keeps the external requests it makes today, and only these (accepted by the orchestrator, round 2): emoji images from `https://markdown-editor.github.io/emoji/` and `http://twemoji.maxcdn.com/36x36/` in the Editor.md preview when `support_emojify = yes` (`assets/vendor/editor.md/editormd.js`, `editormd.emoji.path`, `editormd.twemoji.path`), and Hunspell dictionaries from `https://spellcheck-dictionaries.github.io/` when `editor_spell_check = yes` (`assets/js/githuber-md.js`). The "no request leaves the site" E2E checks therefore run on the front end and on `E2E_EDITOR=cm6`, never on `E2E_EDITOR=legacy`. Author-triggered server-side requests (image hosts, remote image fetch) are outside this rule (decision C3).
5. `make lint`, `make test.php`, `make test.js`, `make test.e2e` pass at the end of every phase.

## 2. What the current code does (facts that drive the design)

| # | Fact | Where | Consequence |
|---|---|---|---|
| F1 | The Markdown controller is created only when `is_admin()` is true. | `src/Githuber.php` `init()` | Posts saved through REST, XML-RPC, WP-CLI or cron are **not** converted. The XML-RPC methods (`xmlrpc_actions`, `check_for_early_methods`, `prime_post_cache`, `make_filterable`, `the_posts`, `uncache_munged_posts`) and the `REST_API_REQUEST` branch can never run. |
| F2 | Whether the save hooks load is decided once per request from `$_REQUEST['post']` / `post_ID`, not from the post being saved. | `Markdown::init()` | A heartbeat autosave carries no post ID in those fields, so the hooks load for every post, also for posts switched to the rich editor. With `richeditor_by_default = yes` the hooks load even when the first branch chose the rich editor (the second `if/else` falls through to `jetpack_code_snippets()`). Pinned in P1, fixed in P4b (decision A2, design in 5.6). |
| F3 | `githuber_get_option()` returns `''` for an option that was never saved, and the code compares with `'yes' ===` in some places and `'no' !==` in others. | `src/helpers.php`, many callers | The meaning of "unset" differs per option (figure and shortcodes are on, smart quotes are off). The `fresh-install` golden profile pins this. A settings class must not apply UI defaults when reading. |
| F4 | `MarkdownParser` and `MarkdownExtraParser` are copies. They differ in one method: the keyboard style. Plain: text ending in `}` and not starting with `{` keeps its braces. Extra: text wrapped in `{…}` loses them. | `src/Modules/Markdown*Parser.php` | Both behaviours are pinned (`all-features` vs `markdown-extra`). They stay different. |
| F5 | Front-end modules load when the post meta flag of the first queried post is set. Posts saved before a module was switched on have an empty flag and never get that module. | `ModuleAbstract::is_module_should_be_loaded()` | The new loader decides from the page's DOM, so old posts render without a re-save. |
| F6 | Every module prints an inline `(function($){…})(jQuery)` script. Only the TOC script (`githuber-toc`) declares `jquery` as a dependency, and it is enqueued only on `is_single()` pages when `support_toc = yes`. Prism, highlight.js, KaTeX, MathJax, Mermaid, flowchart, sequence, clipboard, emojify and the link-target script declare nothing. | `src/Modules/*.php`, `Views/assets/js.php` | Unless the theme, or the TOC module on a single post, loads jQuery, those scripts fail. The new loader has no jQuery. |
| F7 | Prism runs on every `code[class*=language-]`, including `language-mermaid`, `language-flow`, `language-mathjax`. | defect 1 | One classifier decides which blocks are rendered and which are highlighted. |
| F8 | TOC and link target look inside `.post`. `post_class()` only prints `post` for the `post` type on classic themes. | `Toc.php`, `Views/assets/js.php` | Content root is found without relying on `.post` (5.6). |
| F9 | The handles `clipboard` and `underscore` are WordPress core handles; the plugin's own copies are never used. | `tests/golden/expected/assets/all-features/15-kitchen-sink.json` | No clipboard library is needed. |
| F10 | `githuber_markdown_this_post` checks neither a nonce nor a capability; any logged-in user can set the per-post switch of any post. `githuber_html2markdown` is only registered for users with the role editor, administrator or author (or super admins), but checks no nonce and no `edit_post` capability. | `Markdown::admin_githuber_markdown_this_post()`, `HtmlToMarkdown::admin_init()` | Fixed in P1c for the legacy endpoints and by design in the REST endpoints. |
| F11 | `HtmlToMarkdown::remove_autosave()` dequeues the `autosave` script on `admin_enqueue_scripts` (priority 100, no screen test) for editors, administrators, authors and super admins, in every admin request in which `Markdown::init()` reaches its last `else` branch and `html_to_markdown = yes`. The exact condition is in 5.4. | `HtmlToMarkdown.php`, `Markdown::init()` | Kept exactly (decision C6, rejected change). Pinned by a test from P1a on. |
| F12 | `enable_markdown_for_comment` has no settings field and is read only behind the `'commeting'` typo. | `Markdown::is_md_enabled()` | No site can have it stored through the UI. See 9.2. |
| F13 | The legacy Editor.md preview loads KaTeX, Mermaid, MathJax, Raphael, underscore, flowchart and sequence from `assets/vendor/*` (`loadPath + "../../katex/…"`). | `assets/vendor/editor.md/editormd.js` | Those vendor folders stay on disk until Editor.md is deleted in P4b. The legacy editor's requests to other hosts are listed in invariant 4. Known and not fixed: while typing an incomplete `flow` block, the legacy preview logs `Cannot read properties of null (reading 'key')` from its own flowchart.js. The implementer recorded it at `p2a-done`, so it predates the new loader (the reviewer did not reproduce it independently); it goes away with Editor.md in P4b and E2E for the legacy editor does not treat it as a failure. |
| F14 | The kb-btn CSS is printed when `post_link_target_attribute = _blank` (copy-paste error). | `src/Views/assets/css.php` | Fixed in P2a: printed when `support_inline_code_keyboard_style = yes`. Not part of any golden file. |
| F15 | `Register::admin_init()` writes the `rich_editing` user option on every admin request; `RichEditing` writes it back. | `Register.php`, `RichEditing.php` | Kept as it is (moved, not changed). Out of scope. |
| F16 | Image paste accepts only `image/png`; remote uploads use cURL with TLS verification off. | `ImagePaste.php` | Rewritten on the WordPress HTTP API in P3. |
| F17 | `FetchRemoteImage` has the typo `image/jepg`, uses `$new_url` when the download failed, and cURL with TLS verification off. | `FetchRemoteImage.php` | Rewritten in P4b. Not covered by golden files (needs the request checkbox). |

## 3. Decisions at a glance

| Topic | Decision |
|---|---|
| Minimum versions | WordPress 6.7, PHP 7.4 |
| PHP layout | `src/` with WPCS file names (`class-*.php`), namespace `Githuber\…`, own 30-line autoloader |
| Legacy code during the rewrite | `src/legacy/` (not linted), emptied phase by phase, gone at the end of P4b |
| Parser | Two thin classes sharing one trait; no behaviour change |
| Front-end loading | One tiny ES module enqueued with `wp_enqueue_script_module()`; features are dynamic imports chosen from the DOM |
| Editor loading | Classic script handle printed with `type="module"` (needs `wp-i18n`, `wp-api-fetch`, `media-editor`) |
| Build | Vite 8, hashed files in `build/`, a generated `build/entries.php` tells PHP the entry files |
| JS language | JavaScript ES modules with JSDoc types; no TypeScript |
| Highlighters | Keep Prism and highlight.js; one runs per page, Prism wins when both are on |
| MathJax | 3.2.2 (`mathjax-full`, direct imports, SVG output) |
| Mermaid | 12.3.0 |
| Emoji | Own module, `:shortcode:` → Unicode character (`gemoji` data); emojify.js and its images are dropped |
| Clipboard | Browser Clipboard API with `execCommand` fallback; no library |
| TOC | Own module, same list structure and `toc-N` ids as jQuery-TOC |
| Preview | `POST githuber-md/v1/preview`, same code path as save, no writes |
| Image paste backends | Media library, Imgur, sm.ms, Chevereto all stay (server side, opt-in) |
| Comment Markdown | Removed (never worked, no settings field) |
| Keyword suggestion tool | Removed |
| Spell check | Browser spell check; dictionary language option removed |
| Monolog debug mode | Removed |
| HTML → Markdown | Kept, moved to REST |
| Remote image fetch | Kept, rewritten on the WordPress HTTP API |
| Settings storage | Same four options, same keys; removed keys are ignored and dropped on the next settings save; no database migration |

---

## 4. Target structure

### 4.1 PHP

Namespace root `Githuber` (already the allowed prefix in `phpcs.xml`). Class names `Words_With_Underscores`, files `class-words-with-underscores.php`, traits `trait-*.php`, lower-case directories. The autoloader maps `Githuber\Markdown\Save_Handler` to `src/markdown/class-save-handler.php` and tries `trait-` when `class-` is missing.

```
githuber-md.php            Header, constants, autoloader, Requirements check, ( new Plugin() )->boot(); register_activation_hook( __FILE__, … ) and
                           register_deactivation_hook( __FILE__, … ) stay registered here (round 4), calling Lifecycle::activate() / deactivate()
uninstall.php
src/
  class-autoloader.php     Githuber\Autoloader
  class-plugin.php         Githuber\Plugin — wiring only (replaces the global class Githuber): boot() is the old constructor, init() the old init()
                           on wp_loaded; boot() also registers load_plugin_textdomain on init
  class-requirements.php   PHP 7.4 / WordPress 6.7 check and its notice; the libxml notice (Markdown Extra on, no DOMDocument). The environment
                           facts (PHP version, WordPress version, whether DOMDocument exists) are constructor arguments with the real values
                           as defaults, so a test can inject them. The mbstring notice is deleted (dead code, round 4)
  class-view.php           Githuber\View::render( $template, $args ) — loads a file from src/views and returns its output (replaces
                           githuber_load_view() for the new classes)
  class-lifecycle.php      activate(): default githuber_markdown option on first activation, same values as today;
                           deactivate(): rich_editing back to 'true' and dismissed_wp_pointers deleted for the current user, as today
  class-settings.php       Githuber\Settings — read access + schema (4.1.1)
  functions.php            githuber_get_option( $option, $section, $default = '' ) with its three parameters (kept for themes/snippets); nothing else global
  markdown/
    trait-parser-extensions.php   shared methods of both parsers
    class-parser.php              extends \Parsedown       (was Modules\MarkdownParser)
    class-parser-extra.php        extends \ParsedownExtra  (was Modules\MarkdownExtraParser)
    class-converter.php           Markdown text → HTML     (was Markdown::transform + code block helpers)
    class-task-list.php           (was Modules\TaskList)
    class-inline-math.php         (was KaTeX::katex_inline_markup, MathJax::mathjax_inline_markup)
    class-feature-detector.php    HTML → feature flags, pure (was the first half of detect_code_languages)
    data/prism-languages.php      returns the two arrays from Modules\Prism
    data/highlight-languages.php  returns the array from Modules\Highlight
                                  (both tables exist twice until P2a: these files feed Feature_Detector; the static arrays in
                                  legacy/Modules/Prism.php and Highlight.php stay untouched for the legacy modules and go with them)
  post/
    class-post-meta.php           meta key constants, has_markdown(), mark_as_markdown(), store_features()
    class-save-handler.php        content_save_pre, wp_insert_post_data, wp_insert_post
    class-edit-handler.php        edit_post_content; edit_post_content_filtered stays registered as a pass-through filter (its 1.x body could
                                  only act with Markdown switched off for posts, which cannot happen while the hooks are loaded), so the
                                  set of hooks the plugin adds is unchanged (pinned by test-editor-decision.php)
    class-revisions.php           _wp_post_revision_fields, wp_restore_post_revision
    class-markdown-hooks.php      owns Save_Handler, Edit_Handler, Revisions; register() / unregister() (was load_markdown / unload_markdown)
    class-remote-images.php       P4b: rewrite of the remote image download. Until then Save_Handler and Converter call the static
                                  downloader FetchRemoteImage::covert() / ::$image_list in legacy/Controllers/FetchRemoteImage.php
    class-preview-renderer.php    P3a: save pipeline without writes
  admin/
    class-admin.php               admin wiring (was the is_admin block of Githuber::init); the two autosave rules (5.4);
                                  the option_jetpack_active_modules filter (Jetpack's Markdown module off) and wpseo_is_markdown_enabled
    class-editor-switch.php       which editor a request gets (was Markdown::init decision tree, RichEditing, Register)
    class-editor-screen.php       P3b: enqueue the CM6 editor
    class-meta-boxes.php          per-post switch, HTML to Markdown, fetch remote image
    class-media-insert-field.php  (was Controllers\CustomMediaLibrary)
    class-settings-page.php       P4a: schema-driven settings page
  rest/                           P3a
    class-preview-controller.php
    class-image-controller.php
    class-html-to-markdown-controller.php
    class-post-markdown-controller.php
  uploads/                        P3a
    interface-image-uploader.php
    class-media-library-uploader.php, class-imgur-uploader.php,
    class-smms-uploader.php, class-chevereto-uploader.php, class-uploader-factory.php
  frontend/
    class-frontend.php            inline style; the_content filters (TOC block from P1, smart quotes, ampersands); the WordPress-emoji
                                  switch-off when support_emojify = yes (was disable_emojis() and its two helpers in githuber-md.php)
    class-assets.php              P2a: build entries, loader enqueue, loader config
    class-toc-widget.php          Githuber\Frontend\Toc_Widget (id_base stays 'githuber-toc')
  views/                          templates, escaped output (assets/css.php, metabox/*, message/* for the two notices)
  legacy/                         see 4.1.3
```

Rules:

- Classes receive their collaborators through the constructor (`Settings`, `Converter`, …). No static caches except the one parser instance per request, which is behaviour (4.1.2).
- Hooks are registered in `register()` methods called from `Plugin` / `Admin`, never in constructors.
- No `$_POST` / `$_REQUEST` reads below the handler that owns the hook. `Converter` and `Feature_Detector` take everything as arguments.

#### 4.1.1 Settings

```php
final class Settings {
	public function get( string $key, string $group, $default = '' ) // exactly githuber_get_option(): stored value, else $default.
	public function is_yes( string $key, string $group ): bool     // 'yes' === get()
	public function is_not_no( string $key, string $group ): bool  // 'no' !== get()
	public static function schema(): array                         // P4a: field definitions for the settings page
}
```

`get()` never applies the schema default (F3); `$default` is only what the caller passes, `''` when omitted, as today. Each caller keeps the comparison it has today. The table in 8.2 lists the unset meaning of the options where it matters. `githuber_get_option()` stays as a global function that calls `Settings::get()`.

#### 4.1.2 Moving the Parsedown pipeline without changing output

1. `Parser_Extensions` (trait) receives, unchanged, every method that is byte-identical in both parser files: `remove_bare_p_tags`, `transform`, `inlineFigure`, `get_shortcode_regex`, `shortcode_preserve`, `do_remove_text`, `hash_block`, `single_line_code_preserve`, `fenced_backticks_protect`, `codeblock_preserve`, `do_codeblock_preserve`, `codeblock_restore`, `do_codeblock_restore`, `do_restore`, `hash_maker`, and the properties `$preserve_text_hash`, `$preserve_shortcodes`, `$preserve_inline_code_blocks`.
2. Each class keeps its own constructor (Extra calls `parent::__construct()`), its own `FENCED_BACKTICK` constant (traits cannot hold constants on PHP 7.4; the trait uses `self::FENCED_BACKTICK`) and its own `do_single_line_code_preserve()` (F4).
3. `Converter::to_html( $text, $args )` is `Markdown::transform()` line for line: unslash → paragraph separation → `remove_bare_p_tags` → `^&gt;` → optional `restore_code_blocks` → parser → optional remote images → task list → inline KaTeX → inline MathJax → `rtrim` → slash. The `$_POST['fetch_remote_image']` test moves to `Save_Handler`, which passes `fetch_remote_images => bool`.
4. `Converter` keeps one parser per request (today a static in `Markdown`), because a second save in the same request continues ParsedownExtra's footnote numbering. `Converter::reset()` exists for tests only (replaces the reflection in `Githuber_Test_Case::reset_static_caches()`).
5. `Save_Handler` owns the `code_blocks_preserved` flag (the `Converter` has no such state). It is set by `preserve_code_blocks()` (the `content_save_pre` filter at priority 1). It is **read** by the private `args_for_save()`, which adds `decode_code_blocks => true` when it is set. It is **cleared** in three places: in the bail-out branch of `filter_post_data()` (disabled or unsupported post type), in the private `convert()` right after `content_save_pre` has run on the generated HTML (that run sets the flag again, and it says nothing about the next save), and at the end of `filter_post_data()` (revisions are not converted and must not leak their flag). `args_for_save()` itself no longer clears it, as 1.x's `transform_args_for_save()` did: that reset was redundant, and the golden files are unchanged. The argument, which must stay true:
   1. Between `args_for_save()` reading the flag and `convert()`'s own `content_save_pre` call, only two things run: `Converter::to_html()` and, when requested, the legacy remote-image downloader (`FetchRemoteImage::covert()`).
   2. Neither fires an action or a filter, and neither saves a post, so no other code can run in that window and nothing can read a stale flag.
   3. A nested save started from anywhere else goes through `sanitize_post()` first, so it sets the flag through its own `content_save_pre` run and does not depend on the outer value.

   Consequence for later phases: adding any hook (`do_action`, `apply_filters`) or any post write inside `Converter::to_html()` or the P4b `Remote_Images` breaks point 2, and the clear in `args_for_save()` must then be restored. The two duplicated branches of 1.x (normal save, `-autosave` revision) both call `convert()`.
6. `Feature_Detector::detect( $html )` returns the values; `Post_Meta::store_features( $post_id, $flags )` issues the same `delete_metadata` and `update_metadata` calls in the same order with the same values (`''`, `true`, `false`, comma lists including Prism parents and the diagram languages). The golden `.json` files pin this.
7. Parsedown's API forces camelCase names (`inlineFigure`, `$this->InlineTypes`). `phpcs.xml` excludes `WordPress.NamingConventions.ValidFunctionName` and `ValidVariableName` for `src/markdown/class-parser*.php` and `src/markdown/trait-parser-extensions.php` only, with a comment saying why.

Do-not-fix list for P1 (each is pinned by a golden file or a storage test): the unset meaning of options (F3); the kb-btn difference (F4); the TOC block string in the `the_content` filter including its tabs and line breaks; the `the_content` filters for smart quotes and ampersands; `fix_issue_209()` and `_!_!_`; the task-list regular expressions; meta write order; admin-only loading (F1); the per-request decision (F2); the user-option writes (F15); the whitespace-collapsed inline `md-style`.

#### 4.1.3 `src/legacy/`

Code that a later phase deletes or replaces is moved here unchanged in P1, keeps its old namespace and autoload rule, and is excluded from PHPCS. Each file starts with a one-line comment naming the phase that removes it.

| Legacy file | Removed in | Replaced by |
|---|---|---|
| `Modules/{Prism,Highlight,Clipboard}.php`, `Views/assets/js.php` (the link-target script, printed by `Modules/LinkTarget.php`) | P2a | `frontend/class-assets.php` + JS features |
| `Modules/{KaTeX,MathJax,Mermaid,FlowChart,SequenceDiagram,Emojify,Toc,ModuleAbstract}.php` | P2b | same |
| `legacy/autoload.php` (old `Githuber\Controller\…` / `Githuber\Module\…` class map), `legacy/helpers.php` (`githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()`, `githuber_load_view()`, used by legacy code only) | P4b | — |
| `Modules/LinkTarget.php` (the link-target footer script, moved out of the `Githuber` class) | P2a | `features/link-target.js` |
| `Controllers/FetchRemoteImage.php` (static downloader only; its meta box is in `Admin\Meta_Boxes`) | P4b | `post/class-remote-images.php` |
| `Controllers/EditorMd.php` (Editor.md enqueue and the `githuber_markdown_this_post` AJAX handler, split out of the old `Markdown` controller) and the rest: Editor.md enqueue (`Markdown::admin_enqueue_*`), `Controllers/SpellCheck.php`, `Controllers/ImagePaste.php`, AJAX handlers for HTML→Markdown and the per-post switch, `Controllers/KeywordSuggestion.php` | P4b | `admin/class-editor-screen.php`, `rest/*` |
| `Controllers/Setting.php`, `wp_utilities/class-settings-api.php`, `Views/setting/*`, `Views/example/*` | P4a | `admin/class-settings-page.php` |

TOC ownership: the `the_content` filter that prepends the TOC block moves in **P1** from `Modules\Toc::init()` into `Frontend\Frontend`, with the same string (tabs and line breaks included), the same `is_single()` and `display_toc_in_post` conditions and the same position in the registration order (after the other modules' `init()`, before the ampersand filter; all at priority 10). What stays in `legacy/Modules/Toc.php` until P2b is only the script part (`githuber-toc` enqueue and the inline `initTOC` script). The legacy copies of the inline math helpers (`KaTeX::katex_inline_markup`, `MathJax::mathjax_inline_markup`) are deleted in P1; `Markdown\Inline_Math` is the only one.

Accepted output changes of P1 (none is in a golden file; all come from WPCS escaping or the text-domain rule):

- `views/assets/css.php`: the emoji size is printed through `esc_attr()`. Same output for every value the settings field offers (`1em` … `1.75em`); a hand-edited value with quotes or angle brackets is now escaped.
- Meta box titles go through `esc_html()` before the icon `<div>` is appended. Same output for the shipped strings and translations.
- The revisions screen label "Markdown content" moved from the `jetpack` text domain to `wp-githuber-md`. Sites with Jetpack's translations lose that one translated label until the string is in the plugin's catalogues; it is added to the POT in P5 (and to `zh_TW` / `zh_CN` with the other strings in P4b).
- The TOC widget's "Title:" label deliberately uses core's default text domain (`esc_html_e( 'Title:' )` with a `phpcs:ignore` saying so), as 1.x did, so it is translated by core in every language.

Deleted in P1 without replacement: the mbstring notice (`githuber_md_warning_mbstring()`, `Views/message/php-mbstring-warning.php`), which can never show because WordPress core defines `mb_strlen()` in `wp-includes/compat.php` before plugins load; and `Controllers/Monolog.php`, `githuber_logger()` and its calls, `GITHUBER_DEBUG_MODE`, `Models/*` (the one query moves unchanged into a private `Revisions::latest_revision_row()`: the same `$wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_parent = %d ORDER BY ID DESC", $post_id ) )`, with one `phpcs:ignore` comment naming the three sniffs it triggers and the reason: `WordPress.DB.DirectDatabaseQuery.DirectQuery`, `WordPress.DB.DirectDatabaseQuery.NoCaching` and `WordPress.DB.PreparedSQL.InterpolatedNotPrepared` (the table name `{$wpdb->posts}` is interpolated). `get_posts()` is not used: it defaults to `post_status = publish` while revisions are `inherit`, orders differently unless told, and returns a `WP_Post` whose array form carries extra keys into `wp_insert_post()`. The raw row is cast to an array, `post_content_filtered` replaced, and passed to `wp_insert_post()`, exactly as `fix_latest_revision_on_restore()` does today), `assets/js/githuber-md-frontend.js` (defect 4), `Prism::is_component_already_loaded()`, `Markdown::sanitize_setting()`, `Markdown::admin_init_meta_box()`, `ImagePaste::upload_to_smms_v1()`, the PHP 5.3 check, the `wp_version > '5.0'` and `< '4.5'` checks.

#### 4.1.4 Test call sites after P1 (decision A6, widened in round 2)

Existing tests may change **only** the call sites in this table. Assertion values, expected strings, data providers and golden files do not change. The reviewer diffs `tests/` to confirm it. No delegating methods are kept on the new classes for the tests' sake.

| Today (file) | After P1 |
|---|---|
| `use Githuber\Controller\Markdown;` (`class-githuber-test-case.php`) | `use Githuber\Post\Markdown_Hooks;`, `use Githuber\Post\Post_Meta;`, `use Githuber\Markdown\Converter;`, `use Githuber\Settings;` |
| no import (`test-storage.php`, `test-autosave.php`) | `use Githuber\Post\Post_Meta;` |
| `Markdown::MD_POST_TYPE` | `Post_Meta::POST_TYPE_SUPPORT` (same value `githuber_markdown`) |
| `$this->markdown = new Markdown();` | `$this->markdown = new Markdown_Hooks( new Settings() );` (property type changes; name stays) |
| `$this->markdown->load_markdown( 'posting' )` | `$this->markdown->register()` |
| `$this->markdown->unload_markdown( 'posting' )` | `$this->markdown->unregister()` |
| reflection on `Markdown::$parser_instance` set to `null` (`reset_static_caches()`) | `Converter::reset()` |
| `ModuleAbstract::$front_post_id = 0` | unchanged in P1 (class is in `src/legacy`); the line is removed in P2b with the class |
| `$this->markdown->has_markdown( $id )` (`test-storage.php`; `test-autosave.php`, written in P1a) | `Post_Meta::has_markdown( $id )` |
| `$this->markdown->wp_insert_post_data( $data, $postarr )` | `$this->markdown->save_handler()->filter_post_data( $data, $postarr )` |
| `$this->markdown->maybe_unload_for_bulk_edit()` | `$this->markdown->maybe_unregister_for_bulk_edit()` |
| `$this->markdown->is_md_enabled( 'commenting' )`, `has_filter( 'pre_comment_content', array( $this->markdown, 'pre_comment_content' ) )` | the test is rewritten under decision A4 (section 10, P1) |
| `$githuber = new Githuber(); $githuber->init();` (`test-golden-frontend.php`, and `boot_plugin()` in `class-githuber-test-case.php`, added in P1a) | `$githuber = new Githuber\Plugin(); $githuber->boot(); $githuber->init();` |
| `unregister_widget( 'Githuber_Widget_Toc' )` (`test-admin-wiring.php`, written in P1a) | `use Githuber\Frontend\Toc_Widget;`, `unregister_widget( Toc_Widget::class )` |
| `require …/githuber-md.php` (`tests/bootstrap.php`), `bin/apply-profile.php` | unchanged |

`Markdown_Hooks::register()` adds exactly the hooks `load_markdown( 'posting' )` adds today minus `xmlrpc_call` (A3); `unregister()` removes them. `simulate_new_request()` keeps its three steps with the new calls.

### 4.2 JavaScript and CSS source

```
resources/
  js/
    frontend/index.js           entry: read config, run features on the document
    features/                   shared by the front end and the editor preview
      index.js                  run( root, config ) → Promise
      classify.js               pure: which element goes to which feature
      languages.js              RENDERED_LANGUAGES, languageOf( codeElement )
      content-root.js           find the element that holds the post content
      load-style.js             add a stylesheet once, resolve when loaded
      prism.js, prism-themes.js
      highlight.js, highlight-themes.js
      katex.js, mathjax.js
      mermaid.js, flowchart.js, sequence.js, sequence-globals.js
      clipboard.js, emoji.js, toc.js, link-target.js
    editor/
      index.js                  entry
      create-editor.js          EditorView + extensions, returns the editor API
      textarea-bridge.js
      commands.js, keymap.js, toolbar.js, theme.js, layout.js
      preview.js, scroll-sync.js
      image-upload.js, media-insert.js
      html-to-markdown.js, markdown-switch.js
      api.js                    wp.apiFetch wrappers
      i18n.js                   re-exports __, _x, sprintf from window.wp.i18n
    admin/settings.js           settings page behaviour (replaces githuber-md-setting-api.js)
  css/
    editor.css, preview.css, settings.css (P4a)
```

ESLint (`@wordpress/eslint-plugin`, already configured) lints `resources/js/**` with browser globals. `build/**` is ignored. The `assets/**` ignore is removed in P4b when the legacy scripts are gone.

### 4.3 Build output

`vite.config.js`:

- `base: './'` so chunks, CSS and fonts resolve relative to the importing file; the plugin works in any directory and behind any CDN rewrite.
- `build.outDir: 'build'`, `emptyOutDir: true`, `manifest: false`, `modulePreload: { polyfill: false }`, `cssCodeSplit: true`, target `es2022`.
- Inputs, as built (round 13): each entry is its own Vite build, selected by the environment variable `GITHUBER_BUILD` (`frontend`, the default, or `editor`); `npm run build` runs them one after the other (`vite build && GITHUBER_BUILD=editor vite build`), and `build:watch` runs both watchers. One build per entry keeps the front-end loader a single file: in a shared build, modules used by both entries (the `features/*` loader code) would become a chunk the loader has to download too. The price is that feature chunks exist twice in `build/` (once per build), which only costs disk space. `frontend` → `resources/js/frontend/index.js`, `editor` → `resources/js/editor/index.js`; Since P4a there is a third build, `settings` → `resources/js/admin/settings.js` (with `resources/css/settings.css`): `npm run build` is `vite build && GITHUBER_BUILD=editor vite build && GITHUBER_BUILD=settings vite build`.
- Output names: `js/[name]-[hash].js`, `js/chunks/[name]-[hash].js`, `assets/[name]-[hash][extname]`.
- A small plugin in the config writes `build/entries.php` in `closeBundle`:

```php
<?php // Generated by vite.config.js. Do not edit.
return array(
	'frontend' => array( 'file' => 'js/frontend-3f9a1c2b.js', 'css' => array() ),
	'editor'   => array( 'file' => 'js/editor-91bd77e0.js', 'css' => array( 'assets/editor-5c0e1a44.css' ) ),
	'settings' => array( 'file' => 'js/settings-0a6d2f19.js', 'css' => array( 'assets/settings-77c1b0de.css' ) ),
);
```

Size budget for the loader: `build/js/frontend-*.js` (the entry file alone, uncompressed) is at most 8 KiB. `tests/js/build-budget.test.js` reads `build/entries.php`'s frontend file name from the directory listing and asserts the size, and also that the entry holds no library code. Library names cannot be used as markers because the entry legitimately contains chunk file names such as `chunks/katex-<hash>.js`; the test therefore looks, case-sensitively, for code markers that cannot be file names: `Prism.languages`, `hljs.registerLanguage`, `katex.renderToString`, `mermaid.initialize`, `MathJax.startup`, `EditorView`, and asserts that no static `import` of a bare package specifier (a specifier not starting with `.` or `/`) is left in the file. It runs in `make test.js`, which builds first.

`entries.php` is merged from the builds: each build writes its own part to `build/.entries-<name>.json`, and every build then rewrites `entries.php` from all parts present, in a fixed order. So a single-entry rebuild (watch mode) keeps the other entries. The file lists `frontend` from P2a, `editor` from P3b and `settings` from P4a; `Frontend\Assets::entry_file()` and `entry_css()` return an empty value for a missing entry, which callers treat like a missing build. The budget test also asserts that the loader has no static import at all (a shared chunk would show up as one).

Why not Vite's manifest: with one chunk per Prism and highlight.js language it has several hundred entries, and PHP would parse it on every request. `entries.php` holds three entries and is cached by OPcache.

Why hashed entry names instead of `?ver=`: a chunk may import from its entry; `entry.js?ver=x` and `entry.js` would be two module instances.

`Frontend\Assets` reads `build/entries.php` once per request. The entries array passes through the filter `githuber_md_asset_entries` (tests inject a fixed map; nothing else uses it). When the file is missing the plugin enqueues nothing and shows an admin notice to users with `manage_options` ("the front-end build is missing. Run `make assets` (or `npm run build`) in the plugin folder"). Saved posts still display, because the HTML is in `post_content`.

`build/` is ignored by Git and shipped in the release. New Make targets: `make assets` runs `vite build`, `make assets.watch` runs `vite build --watch`. The existing `make build` keeps its meaning (it builds the Docker tools image) and is not touched. `make setup` becomes `build up install assets wp.install`; `make test.js` and `make test.e2e` depend on `assets`; CI runs `make assets` after `make install`. The release workflow adds `npm ci && npm run build` and copies `build/`. `.distignore` gains `resources`, `docs`, `vite.config.js`.

### 4.4 What gets deleted

| Path | Phase |
|---|---|
| `assets/js/githuber-md-frontend.js` | P1 |
| `assets/vendor/{prism,highlight.js,clipboard}` | P2a |
| `assets/vendor/{emojify,bootstrap-toc}`, `assets/js/jquery.toc.min.js` | P2b |
| `assets/vendor/**` (rest: `editor.md`, `inline-attachment`, `katex`, `mathjax`, `mermaid`, `flowchart`, `raphael`, `underscore`, `js-sequence-diagrams`; see F13), `assets/js/githuber-md*.js`, `assets/scss/**`, `assets/css/**`, `src/legacy/**` | P4b |

After P4b `assets/` holds only `images/`.

---

## 5. Data flow

### 5.1 Save (classic edit form, `post.php`)

Unchanged. Order of events, with the new owners:

1. Browser submits `content` (the hidden textarea, CRLF line endings).
2. Core `wp_insert_post()` → `sanitize_post()` → `content_save_pre`:
   priority 1 `Save_Handler::preserve_code_blocks()` (escapes fenced code, sets the flag), then core KSES at 10 for users without `unfiltered_html`.
3. `wp_insert_post_data` → `Save_Handler::filter_post_data()`:
   - not a revision and not quick edit, or an `-autosave` revision: `post_content_filtered = post_content`; `post_content = Converter::to_html()` with `decode_code_blocks` when the flag is set; `content_save_pre` again on the HTML; flag reset.
   - remember the post for `wp_insert_post`; `Feature_Detector` + `Post_Meta::store_features()`; `fix_issue_209()`.
4. `wp_insert_post` → `Save_Handler::mark_saved_post()` sets `_is_githuber_markdown` on the post and on its revision.

### 5.2 Edit

`edit_post_content` → `Edit_Handler`: when the post has the flag (ours or Jetpack's `_wpcom_is_markdown`) and `post_content_filtered` is not empty, return it with code blocks restored and `^&gt; ` turned back into `> `. Unchanged. The CM6 editor reads the text from the `#content` textarea that core prints.

### 5.3 Preview (P3a)

`POST /wp-json/githuber-md/v1/preview` with JSON `{ "post_id": 123, "markdown": "…" }`.

- Permission callback: `current_user_can( 'edit_post', $post_id )`. Cookie authentication needs the `X-WP-Nonce` header; `wp.apiFetch` sends it, and without it core treats the request as logged out, so the permission check fails.
- Nonce scope: every REST endpoint of the plugin (5.3, 5.5, 7.7) is protected by core's REST nonce (action `wp_rest`, one per user session, sent by `wp.apiFetch`) **plus** a capability check on the specific post (`edit_post` for `post_id`) in its permission callback; the nonce proves the request comes from the user's own admin session, the capability decides per post. The P1c admin-ajax nonces are different: one nonce action per endpoint (`githuber_markdown_this_post`, `githuber_html2markdown`), not per post, again combined with `edit_post` on the post. That is accepted for the legacy endpoints only, which are deleted in P4b; no new endpoint uses admin-ajax.
- `markdown` is validated as a string and not sanitised (sanitising is the pipeline's job). Its length is limited to 1 MiB (`strlen`), changeable with the filter `githuber_md_preview_max_bytes`; a longer body gets `413` with code `githuber_md_preview_too_large` before any conversion runs. Load is bounded on the client (one request at a time, 400 ms debounce, 7.6); the server adds no rate limit because the caller must already be able to edit the post and a save costs the same work.
- `Preview_Renderer::render( $markdown, $post_id )`:
  1. `wp_slash()` the text (the save path works on slashed data).
  2. Attach `preserve_code_blocks` at priority 1 for the duration of the call (REST requests are not admin requests, so the save hooks are not loaded), run `apply_filters( 'content_save_pre', … )`. Core's KSES filters are attached for the current user exactly as on save.
  3. Call the conversion method the save path uses, `Save_Handler::convert()`, on a `Save_Handler` built for the call (`new Save_Handler( $settings, new Converter( $settings ), new Feature_Detector( $settings ) )`, never registered), with remote images off. At `p2b-done` that method is `private function convert( $post_data )` and decides about remote images itself from `$_POST` (`fetch_remote_images()`); P3a changes it to `public function convert( array $post_data, bool $fetch_remote_images ): array`, and `filter_post_data()` passes `$this->fetch_remote_images()`. Nothing else in the save path changes. `convert()` reads and clears the `code_blocks_preserved` flag of that instance, so the temporary `content_save_pre` filter of step 2 must be the `preserve_code_blocks()` of the **same** instance. The parser is one static instance per request (`Converter::$parser`); the renderer calls `Converter::reset()` before converting, so a preview always equals the first save of a request (footnote numbering), and a REST request converts nothing else.
  4. `Converter::fix_issue_209()` (static), `wp_unslash()` → **stored HTML** (what `post_content` would be).
  5. `setup_postdata()` on a clone of the post with that content, `apply_filters( 'the_content', … )`, `wp_reset_postdata()` → **display HTML**.
  6. Remove the temporary filter in a `finally` block.
- oEmbed during preview (round 11). `the_content` runs core's embed handling, which would fetch from the provider and cache the result in post meta (`_oembed_*`) or in an `oembed_cache` post. For the duration of `render()` only, two filters prevent that and are removed in the `finally` block: `pre_oembed_result` at priority 11 returns `false` when nobody has answered yet (core's own filter at priority 10 still serves embeds of the site's own posts), and `update_post_metadata` short-circuits writes of keys starting with `_oembed_`. Result: an embed whose HTML is already cached renders in the preview; one that was never displayed appears as a plain link until the post has been viewed once. This is user-visible and goes into the final report and the readme. Tests prove that no HTTP request is made, no `oembed_cache` post is inserted, and the row dump is identical for the `10-shortcodes` fixture with the guard active.
- Response: `{ "html": "<display HTML>" }`, `Cache-Control: no-store`.
- No writes: `Feature_Detector` is not called, no meta, no revision, no remote image download. `is_single()` is false in a REST request, so the TOC block is not added; the preview shows the post without it.

The proof is a PHPUnit test (10, P3a): for every golden profile and fixture, the stored HTML of step 4 equals `save/<profile>/<fixture>.html`, and the rows of `wp_posts` and `wp_postmeta` are identical before and after.

### 5.4 Revisions, autosave, quick edit, bulk edit, XML-RPC

| Path | Behaviour (unchanged) | Owner |
|---|---|---|
| Revision created on save | Core copies both columns; the handler does not convert a `revision`; `wp_insert_post` flags it through the parent. | `Save_Handler` |
| Revision screen | `post_content_filtered` is added to the compared fields. The label's text domain changes from `jetpack` to `wp-githuber-md` (admin label only). | `Revisions` |
| Restore | Copy the revision's Markdown into `post_content`, update the post without creating a revision, then write the Markdown back into the latest revision. | `Revisions` |
| Autosave of a published post | Revision named `<parent>-autosave-v1` → converted like a normal save. | `Save_Handler` |
| Autosave of a draft by its author | Core updates the post itself → normal save. | `Save_Handler` |
| Quick edit (`$_POST['_inline_edit']`) | Not converted; Markdown kept. | `Save_Handler` |
| Bulk edit (`$_REQUEST['bulk_edit']`) | Save hooks unloaded for the request. | `Admin` |
| XML-RPC, REST, WP-CLI, cron | Not converted (F1). | — |

The XML-RPC methods are unreachable. P1 deletes them (decision A3). A P1 test pins that a post saved outside an admin request (the REST posts controller and a direct `wp_insert_post()` with the plugin booted for a non-admin request, which is also what XML-RPC does) is stored as it was sent: `post_content` unchanged, `post_content_filtered` empty, no `_is_githuber_markdown`.

**When autosave runs (decision C6: unchanged, in every phase).** The `autosave` script is off when either rule applies; otherwise core's autosave runs.

Rule 1, `disable_autosave`: in every admin request (`is_admin()`), if `disable_autosave = yes`, `wp_deregister_script( 'autosave' )` runs on `wp_print_scripts`, priority 10 (`Register::init()`, `remove_autosave()`).

Rule 2, `html_to_markdown`: `wp_dequeue_script( 'autosave' )` runs on `admin_enqueue_scripts`, priority 100, on **every admin screen** (there is no screen test), when all of the following hold at `wp_loaded` / `admin_init`:

1. `html_to_markdown = yes` (the activation default);
2. the request's post type is empty **or** supports Markdown. The post type is what `githuber_get_current_post_type()` finds at `wp_loaded`: the global `$post` (not set yet on normal admin screens), `$typenow` and `$current_screen` (not set yet either), then `$_REQUEST['post_type']`, then the type of `$_REQUEST['post']`. So `post-new.php` without `post_type`, the dashboard, and every `admin-ajax.php` request without these fields count as "empty". `$_REQUEST['post_ID']` is **never** used to find the post type (only `githuber_get_current_post_id()` reads it, for condition 3), so a request that names a post of an unsupported type by `post_ID` alone, which is what the edit form's own submit to `post.php` sends, also counts as "empty";
3. the per-post value `_is_githuber_markdown_enabled` of the post named by `$_REQUEST['post']` or `$_REQUEST['post_ID']` is not `no` (no post ID → not `no`);
4. the current user has the role `editor`, `administrator` or `author`, or is a super admin.

`richeditor_by_default` plays **no** part: with `richeditor_by_default = yes` and a post without a per-post value, `Markdown::init()` enables the rich editor in its first `if` and still reaches the last `else` branch, so rule 2 applies and the rich editor has no autosave either. This is today's behaviour and it stays.

| Example request | Rule 2 |
|---|---|
| `post.php?post=<Markdown post>&action=edit`, author | autosave dequeued |
| same, contributor | autosave stays |
| same, per-post switch `no` | autosave stays |
| same, `richeditor_by_default = yes`, per-post value empty (rich editor shown) | autosave dequeued |
| `post-new.php` (no `post_type` in the request) | autosave dequeued |
| `post-new.php?post_type=<unsupported type>` | autosave stays |
| dashboard or any other admin screen | dequeued (the script is not enqueued there anyway) |
| any request with `post_ID=<post of an unsupported type>` and neither `post` nor `post_type` | treated as empty post type: autosave dequeued (found in P1a, round 4) |
| `admin-ajax.php` | condition true, no effect (no scripts are printed) |

Both rules move in P1 into `Admin\Admin` as two methods with the same hooks and priorities. Rule 2's conditions 2 and 3 are not re-derived: `Editor_Switch::decide()` returns, besides the editor choice, the flag `reached_markdown_branch` (true exactly when today's code reaches the last `else`), and rule 2 reads that flag. The A2 change in P4b (5.6) alters which posts are converted on save; it does not touch this flag or either rule. The save path still handles autosaves (table above), because the script can be on.

### 5.5 Per-post switch and changing editors

- Meta `_is_githuber_markdown_enabled`: `''` (follow the settings), `yes`, `no`. `Editor_Switch::decide()` is the current decision tree, moved as it is in P1: post type support, `richeditor_by_default`, the per-post value → Markdown editor, or the rich editor with or without the block editor.
- The switch in the "Enable Markdown" box calls `POST githuber-md/v1/posts/<post_id>/markdown` with `{ "enabled": true|false }` (permission: `edit_post`; response `{ "post_id": <int>, "enabled": <bool> }`), then reloads. When the editor has unsaved changes it asks first. On `post-new.php` a reload would create another auto-draft and lose the choice just stored, so there the script goes to `post.php?post=<postId>&action=edit` instead (round 13).
- Rich → Markdown: after the reload the Markdown editor shows the post's HTML (no flag yet, so `edit_post_content` returns `post_content`). The "HTML to Markdown" box converts it: `POST githuber-md/v1/html-to-markdown` with `{ post_id, html, strip_tags, hard_break }` (permission: `edit_post` for `post_id` **and** `publish_posts`; the second keeps contributors out, as the role list editor/administrator/author does today) → league/html-to-markdown with `header_style = atx` → response `{ "markdown": "…" }` → the editor content is replaced. `strip_tags` and `hard_break` default to `false` on the server, while both radio groups of the meta box default to "Yes", so the script always sends the two values it reads from the radios at click time. Double quotes survive: REST parameters arrive unslashed, so the legacy `filter_wordpress_html()` step is not used. The legacy AJAX endpoint deletes every `"` from the result (it strips `\"` from slashed input); that is a known bug, pinned by a test, and it ends with the endpoint in P4b (user-visible fix, final report). Backslashes round-trip with equal counts on the REST path; nothing is stored until the user saves. In P4b the editor shows a notice with a "Convert to Markdown" button when it opens a post that has content, no Markdown flag, and starts with an HTML tag.
- Markdown → rich: after the reload the rich editor receives `post_content` (HTML). From P4b (decision A1) a save from the rich editor clears `post_content_filtered` and `_is_githuber_markdown`, so switching back starts from the HTML; until P4b the old behaviour (stale Markdown kept) stays.

### 5.6 Per-post save decision (decision A2, implemented in P4b)

Until P4b the hooks are registered per request, as today (F2). From P4b:

**One predicate.** `Post_Meta::is_markdown_active( int $post_id, string $post_type ): bool` is true when the post type supports Markdown, the per-post value is not `no`, and not (`richeditor_by_default = yes` and the per-post value is empty and the post has no Markdown flag). In words: an explicit `yes` or `no` always wins; without one, a post that already is Markdown (`_is_githuber_markdown` or Jetpack's `_wpcom_is_markdown` set) stays Markdown-active even under `richeditor_by_default = yes`; only a post that is not Markdown yet follows `richeditor_by_default` (round 3 ruling). For a revision, the parent's ID and type are used. For `$post_id = 0` (a post created in one call) only the post type and `richeditor_by_default` count. `Editor_Switch::decide()` uses the same predicate for the editor choice, so the editor shown and the conversion on save can no longer disagree.

**No silent loss of Markdown (round 3).** Under `richeditor_by_default = yes` an old Markdown post with an empty per-post value opens in the **Markdown** editor from P4b and is saved as Markdown. (Today it opens in the rich editor and is converted again as Markdown on save.) The A1 clearing of `post_content_filtered` and the flag happens on one path only: the per-post value is an explicit `no`, that is, the user chose the rich editor for that post. Even then the source is not destroyed: the revision stored by the last Markdown save is left untouched and still holds that Markdown in `post_content_filtered` with its flag, so it can be restored from the revisions screen (the A1 save adds a new revision of the HTML state; it never edits older ones). If revisions are disabled by `disable_revision` or by the site, there is no such copy; the switch's confirmation text says that saving from the rich editor replaces the Markdown source.

**The autosave flag keeps today's derivation.** `reached_markdown_branch` (5.4) is computed inside `Editor_Switch::decide()` by its own lines, from the same inputs as today: post type from the request as `githuber_get_current_post_type()` finds it, the per-post value of the post named by `$_REQUEST['post']` / `$_REQUEST['post_ID']` only. It uses neither the predicate nor the new `wp_autosave` post-ID source, so the autosave rules behave after P4b exactly as before.

**Hook placement.**

- `Admin` still decides per request first, because `content_save_pre` (priority 1, `preserve_code_blocks`) has no post context: when the request names a post and the predicate is false for it, `Markdown_Hooks::register()` is not called at all, exactly as today for a post switched to `no`. The request's post ID is now also read from `$_POST['data']['wp_autosave']['post_id']`, so heartbeat autosaves are covered by this fast path.
- In every other admin request the hooks are registered, and `Save_Handler::filter_post_data()` asks the predicate for the post being saved (`$postarr['ID']`, or `post_parent` for a revision) as its first step. When it is false it takes the existing bail-out branch (today used for unsupported post types): `restore_code_blocks()` on `post_content` to undo `preserve_code_blocks()`, reset the `code_blocks_preserved` flag, return the data unconverted; the post is not remembered for `wp_insert_post`, so no flag is set. A1 hooks in here: if the post had the Markdown flag, `post_content_filtered` is emptied and the flag deleted after the insert.
- `Edit_Handler` returns the Markdown only when the predicate is true for the post.
- Quick edit (`$_POST['_inline_edit']`): unchanged for active posts (no conversion, Markdown kept); inactive posts take the bail-out. Bulk edit: `maybe_unregister_for_bulk_edit()` stays per request. Autosave revisions: decided by the parent post.

**Issue #89 still holds.** `code_blocks_preserved` stays a per-request flag on `Save_Handler`, set only by `preserve_code_blocks()`, read by `args_for_save()` and cleared by `convert()` after `content_save_pre` has run on the HTML and at the end of `filter_post_data()` (4.1.2, item 5); the predicate is evaluated before the flag is read and the bail-out clears it, so "decode only when preserved" is untouched. The known limit of the bail-out is the one unsupported post types have today: `restore_code_blocks()` is not an exact inverse inside fenced blocks (entities are decoded). It now only applies to requests the fast path cannot classify, and those posts are converted to Markdown today, which is worse.

### 5.7 REST API as implemented (checkpoint `p3a-done`)

Namespace `githuber-md/v1`. All routes are `POST`, are **always registered** (round 11), take `post_id` as a required integer, and share one permission check (`Rest\Post_Permission` trait): `current_user_can( 'edit_post', $post_id )` and, where listed, one more capability. A failed check returns `rest_forbidden` with 401 (logged out) or 403. Only **after** the permission check does a route look at its option; a switched-off feature returns 403 `githuber_md_feature_disabled`, so a user who may not edit the post cannot learn the setting.

| Route | Request | Extra capability | Option that must be on | Success | Errors of its own |
|---|---|---|---|---|---|
| `/preview` | JSON `post_id`, `markdown` (string, required) | — | none, always on | `{ "html" }`, `Cache-Control: no-store` | 413 `githuber_md_preview_too_large` (over 1 MiB, filter `githuber_md_preview_max_bytes`) |
| `/images` | `multipart/form-data`: `post_id`, file field `file` | `upload_files` | `support_image_paste = yes` (`githuber_modules`) | `{ "url" }` | 400 `githuber_md_no_file`; 415 `githuber_md_invalid_image` (not PNG, JPEG, GIF or WebP by content); 413 `githuber_md_image_too_large` (over `wp_max_upload_size()`); backend failures as returned by the uploader |
| `/html-to-markdown` | JSON `post_id`, `html` (string, required), `strip_tags` (boolean, default `false`), `hard_break` (boolean, default `false`) | `publish_posts` | `html_to_markdown = yes` (`githuber_markdown`) | `{ "markdown" }` | 413 from P3b (item 0) |
| `/posts/<post_id>/markdown` | JSON `enabled` (boolean, required); `post_id` is in the path | — | `markdown_editor_switcher` is not `no` (`githuber_markdown`) | `{ "post_id", "enabled" }` | — |

Capabilities replace roles (round 11, deliberate). 1.x offered the tools to the roles editor, administrator and author; the REST API asks for `edit_post` on the post plus `publish_posts` (HTML → Markdown) or `upload_files` (images). For WordPress's default roles the result is the same; a site with custom roles now follows the capabilities, which is what its administrator configured. The legacy AJAX endpoints keep their role gate until P4b.

The editor (P3b) calls these with `wp.apiFetch( { path: '/githuber-md/v1/…', method: 'POST', data } )`, or `body: FormData` for `/images`. It shows a tool only when the page configuration says its option is on (7.1), and treats `githuber_md_feature_disabled` like any other error message (the option may have changed since the page loaded).

---

## 6. Front end without CDNs

### 6.1 What PHP prints

`Frontend\Assets` on `wp_enqueue_scripts`, front end only:

- If no front-end feature is enabled: nothing.
- Otherwise `wp_enqueue_script_module( '@githuber-md/frontend', <build url>/<entries.frontend.file>, array(), null )` and the configuration through the `script_module_data_@githuber-md/frontend` filter (WordPress 6.7). The loader is a few kilobytes and is the only script the plugin puts on a page.

```json
{
  "features": {
    "prism": { "theme": "okaidia", "lineNumbers": false },
    "highlight": { "theme": "github" },
    "katex": true, "mathjax": true,
    "mermaid": true, "flowchart": true, "sequence": true,
    "clipboard": true,
    "emoji": true,
    "toc": { "post": true, "widget": true },
    "linkTarget": "_blank"
  },
  "contentSelector": "",
  "text": { "copy": "Copy", "copied": "Copied" }
}
```

Only enabled features are present. `toc` is present only when `is_single()` is true, with `post` and `widget` following `display_toc_in_post` and `is_toc_widget`; on pages, archives and the home page neither TOC is filled, as today (round 2 decision). The data goes through core's JSON encoding of `script_module_data_*` and contains no markup. `text` is translated in PHP, so the front end needs no JavaScript translation files. `contentSelector` comes from the filter `githuber_md_content_selector` (default empty).

- `md-style` (inline CSS from `views/assets/css.php`) stays. No selector loses its scope: the loader adds the class `githuber-md-content` to each content root (6.6), and every rule that starts with `.post ` gets the same rule for that class next to it. A bare `h2` selector is never printed. The edits are split over two phases (round 8). **P2a** (done): the kb-btn rule is gated by its own option (F14), and the TOC rule is `.post h2, .githuber-md-content h2 { overflow: hidden; }`. **P2b**, together with the features that own them: the MathJax rule becomes `.post pre code script, .githuber-md-content pre code script, .language-mathjax ~ .copy-button { display: none !important; }`, and the emoji rule `.post .emoji { width; height }` is replaced: the size rule becomes `.githuber-md-emoji { font-size: <size>; }`, printed when the size is not `1.5em` as today, plus a fixed `.githuber-md-emoji { font-size: 1.5em; line-height: 1; vertical-align: middle; }` default.
- The `the_content` TOC block and the TOC widget markup do not change.
- Removed from the page: all `prism-js-*`, `highlight-js-*`, `katex`, `mathjax`, `mermaid`, `raphael`, `flowchart`, `underscore`, `sequence-diagrams`, `clipboard`, `emojify`, `githuber-toc` handles, their styles, and every inline footer script. This is the expected `assets/` golden diff of P2.

### 6.2 The loader

`frontend/index.js` reads the JSON, waits for `DOMContentLoaded`, calls `run( document, config )` and stores the returned promise as `window.githuberMd.ready`. When it settles it sets `document.documentElement.dataset.githuberMd = 'done'` (tests wait on this instead of sleeping).

`features/index.js` `run( root, config )`:

1. `classify( root, config )` — pure, synchronous, one pass, returns element lists.
2. For every non-empty list whose feature is enabled: `import( './<feature>.js' )` and call its `render( elements, options )`. A feature that fails logs one console error and does not stop the others (`Promise.allSettled`).

A page without code, math, diagrams or emoji downloads the loader and nothing else.

### 6.3 Classification (defect 1)

`languages.js`:

```js
export const RENDERED_LANGUAGES = {
	mermaid: 'mermaid',
	flow: 'flowchart', flowchart: 'flowchart',
	seq: 'sequence', sequence: 'sequence',
	katex: 'katex',
	mathjax: 'mathjax',
};
```

Rules in `classify.js`:

- A code block is `pre > code` whose class list has `language-<name>`; `<name>` is the first such class.
- If `<name>` is in `RENDERED_LANGUAGES` **and** that feature is enabled, the block belongs to that renderer and to nothing else: not highlighted, no copy button.
- Every other code block goes to the highlighter (Prism if enabled, else highlight.js if enabled) and, if enabled, gets a copy button. A `mermaid` block on a site with Mermaid off is ordinary code, as today.
- Inline math: `code.katex-inline` → KaTeX, `code.mathjax-inline` → MathJax. Inline code is never highlighted (today Prism also hit `code.mathjax-inline.language-mathjax`).
- Elements already processed carry `data-githuber-md="done"` and are skipped, so `run()` can be called again on the same root (the editor preview does).

As implemented in P2a (`languages.js`, `classify.js`, `index.js`), which P2b must keep:

- `languageOf( code )` is the first `language-*` class. `renderedFeatureOf( code, features )` looks at **every** `language-*` class: the first one that names a rendered language whose feature is enabled claims the block, whatever other language classes the element has. So `class="language-php language-mermaid"` with Mermaid on is a Mermaid block. With the feature off the class does not count, and the block is ordinary code highlighted by its first language class (round 8).
- One copy button per `pre`, however many `code` children it has.
- Every lookup in a map with a key that comes from the page or from settings (language names, theme names, highlight.js aliases) goes through `Object.hasOwn()`, so a class such as `language-constructor` or `language-__proto__` cannot reach `Object.prototype`.
- `run()` marks each classified element as done **before** it starts rendering, so a second `run()` never queues an element twice. In P2a, elements of features without a chunk yet (math, diagrams) are marked too and drawn by the legacy modules. When P2b adds those chunks, the marking stays next to the render call of the same feature: an element is never marked by a feature that does not draw it, and never left unmarked by one that does.

Per-block error isolation (P2b, `features/diagram-block.js`). Every renderer of math and diagrams (Mermaid, flowchart, sequence, KaTeX, MathJax) draws through `drawEach( blocks, draw )`: one `try`/`catch` per block. A block that fails gets the class `githuber-md-error` (exported as `ERROR_CLASS`), one `console.error` with the prefix `WP Githuber MD:`, and keeps its source text; the other blocks on the page are still drawn. Mermaid is therefore called once per block (`mermaid.run( { nodes: [ code ] } )`), not once for all. `prepareDiagram()` in the same file does the shared class and `pre` style changes of 6.3's table. A failed block keeps its **source text**, on the front end and in the preview (round 13, a user-visible change for all visitors: 1.x showed Mermaid's "Syntax error" bomb image or an emptied block). To make that true the renderers must not destroy the block before they know it can be drawn: Mermaid is initialised with `suppressErrorRendering: true`, so it throws instead of drawing its error graphic; `flowchart.js` and `sequence.js` call the library's `parse()` on the source first and empty the element only when parsing succeeded. On the front end `githuber-md-error` has **no CSS**: the failed block simply stays as code. In the editor it must be visible: P3b's `preview.css` styles `.githuber-md-preview .githuber-md-error` (carry-over N2; acceptance in P3b).

Highlighters are called per element (`Prism.highlightElement`, `hljs.highlightElement`); `highlightAll` is never used. Renderers select by the lists they are given, never by a document-wide class query. These two rules together remove the double processing behind the Mermaid "Syntax error".

Resulting DOM, kept compatible with today's selectors (`tests/e2e/frontend.spec.js`, user CSS):

| Block | After rendering |
|---|---|
| `code.language-mermaid` | class `mermaid` replaces `language-mermaid`; `<pre style="text-align:center;background:none">` |
| `code.language-flow`, `code.language-flowchart` | class `flowchart` (today only `flow` was rendered) |
| `code.language-seq`, `code.language-sequence` | class `sequence-diagram` |
| `code.language-katex` | class `katex-container` |
| `code.language-mathjax`, `code.mathjax-inline` | classes kept; content replaced by the SVG |
| highlighted `pre` | Prism adds `language-x` to the `pre`; highlight.js path adds `hljs` to the `pre` |
| copy button | `pre` wrapped in `div[style="position:relative"]`, followed by `button.copy-button` |

### 6.4 Libraries

Rendering libraries are pinned to exact versions in `package.json` so screenshots only change when a version is changed on purpose.

| Feature | npm package (version) | How it is loaded | Difference from today |
|---|---|---|---|
| Prism | `prismjs` 1.30.0 (was 1.29.0) | `window.Prism = { manual: true }`, then `prismjs/components/prism-core`. Languages: `import.meta.glob( '/node_modules/prismjs/components/prism-*.js' )` without `*.min.js` and `prism-core`, one chunk each. Dependencies and aliases are resolved with Prism's own `prismjs/dependencies` (`getLoader( components, [ lang ] ).load( … )` with the promise `series`/`parallel` chainer) and `prismjs/components`. Line numbers: `plugins/line-numbers` JS + CSS when `prism_line_number = yes` (class `line-numbers` on the `pre` before highlighting). Theme: stylesheet URL from `import.meta.glob( …/themes/prism*.css, { query: '?url', import: 'default', eager: true } )`, added with `load-style.js`. | Same markup. Unknown language: left plain, no network request (the autoloader used to request a missing file). |
| highlight.js | `highlight.js` 11.12.0 (was 9.15.10) | `highlight.js/lib/core` + one chunk per file in `highlight.js/lib/languages/*.js`, `hljs.registerLanguage`, `hljs.highlightElement`. Unknown language: class `hljs` on the `pre`, no highlighting, no auto-detection. | Token class names changed in v10/v11 (for example `hljs-title function_`); colours differ slightly per theme. Some v9 themes were renamed or moved to `base16/`, a few were removed: see 8.3. `language-c` uses the real `c` grammar instead of `cpp`. |
| KaTeX | `katex` 0.19.1 (was 0.12.0) | `import katex from 'katex'` + `katex/dist/katex.css` (Vite emits the fonts and loads the CSS with the chunk). `katex.render( text, el, { throwOnError: false } )`; no display mode, as today. | Newer TeX coverage and spacing fixes. Errors show KaTeX's own red source text instead of `<span class="err">`. |
| MathJax | `mathjax-full` 3.2.2 (was 2.7.7 from cdnjs) | Direct imports: `mathjax.js`, `input/tex.js` with `input/tex/AllPackages.js`, `output/svg.js` (`fontCache: 'local'`), `adaptors/browserAdaptor.js`, `handlers/html.js`. For each element: `html.convert( element.textContent, { display: <block?> } )`, replace the element's children. No `window.MathJax`, no page scan, no `$…$` wrapping. | Fixes defect 5 (nothing global to race with). Same fonts and SVG output type. `mediawiki-texvc` does not exist in v3: its common macros (`\R`, `\N`, `\Z`, `\Q`, `\C`, `\H`, `\empty`, `\O`, `\alef`, `\sgn`, `\part`, `\infin`, `\lang`, `\rang`, `\hArr`, `\rArr`, `\lArr`, `\harr`, `\rarr`, `\larr`, `\exist`, `\isin`, `\ne`, `\bull`, `\sdot`, `\Reals`, `\reals`, `\cnums`, `\Complex`, `\natnums`) are defined in the `macros` option. No right-click menu. Look kept from 1.x: `mathjax.js` clears background and border on the `code` of inline math and on the `code` and `pre` of blocks, so inline math sits in the text without a code box (the parent of inline math is not styled). |
| Mermaid | `mermaid` 12.3.0 (was 9.4.3) | `mermaid.initialize( { startOnLoad: false } )` (default security level), `await mermaid.run( { nodes } )`. Mermaid splits its diagram types into its own lazy chunks. | Diagrams are redrawn by a newer layout engine: same structure, different spacing, fonts and default colours. Old syntax is accepted. Accepted in P2b: Mermaid 12's default look (wider nodes, 152 px for a one-letter node, white fill with a shadow) is the library's own default and not an effect of the `pre > code` container; the reviewer measured the same node width in a plain `div`. The plugin does not restyle it. |
| flowchart.js | `flowchart.js` 1.18.1 (was 1.14.1) + `raphael` 2.3.0 | `flowchart.parse( text ).drawSVG( element )` after emptying the element. | Minor drawing fixes. |
| Sequence diagrams | `@rokt33r/js-sequence-diagrams` 2.0.6-2 (bramp's library published for npm; the `js-sequence-diagrams` name on npm is an empty placeholder) + `raphael` 2.3.0 + `underscore` 1.13.8 | `package.json` carries `"overrides": { "@rokt33r/js-sequence-diagrams": { "raphael": "2.3.0", "underscore": "1.13.8" } }`, because the package declares `raphael ~2.1.x`, whose `eve` dependency is a dead `git://` URL that cannot be installed in the `node` service (no git, protocol switched off). With the override the tree is six packages, all from the registry (proof in section 13). The library's `main` is `dist/sequence-diagram-min.js`, a UMD file that exports `Diagram` and reads the globals `_` and `Raphael`. `sequence-globals.js` sets `window.Raphael` and, only if absent, `window._`; it is imported before the library file. `Diagram.parse( text ).drawSVG( element, { theme: 'simple' } )`. | v2 of the same library (was 1.0.6): same syntax, small drawing differences. |
| Emoji | `gemoji` 8.1.0 (data only) | `emoji.js` walks text nodes of the content roots only (6.6), skipping `script`, `style`, `textarea`, `pre`, `code`, `.no-emojify`. The data chunk is imported only when a text node matches `/:[a-z0-9_+-]+:/`. Known names become `<span class="githuber-md-emoji" role="img" aria-label="smile">😄</span>`. | Unicode characters instead of PNG images (5.7 MB of images removed). Names that are not Unicode emoji (`:octocat:`, `:shipit:`, `:trollface:`, `:bowtie:` …) stay as text. Scope is narrower: emojify.js ran on the whole `<body>` (comments, widgets, titles); the new module converts post content only (accepted, round 2). `emojify_emoji_size` becomes a font size. WordPress still converts its own smilies before this runs (`:smile:` is already 🙂 in the `display/` golden files). The `.post .emoji` size rule is gone with the `<img class="emoji">` elements; custom CSS that targeted `.emoji` must target `.githuber-md-emoji` (round 10). |
| Clipboard | none | `navigator.clipboard.writeText( code.textContent )`; fallback for pages without a secure context: select the code and `document.execCommand( 'copy' )`. Button text from `config.text`, reset after 2 s. | Button text is now translatable. |
| TOC | none | `toc.js`, see 6.6. | Same list and ids; smooth scrolling without jQuery. |
| Link target | none | `link-target.js`, see 6.6. | Adds `rel="noopener"`. |

Theme stylesheets and unstyled code. A highlighter theme is loaded by the feature chunk, not enqueued by PHP, so a page without code never downloads it. The cost: code is first painted with the theme's own `pre`/`code` style and gets its colours when the chunk, the grammar and the stylesheet have arrived. To keep that to one visual step, `prism.js` and `highlight.js` start the stylesheet (`load-style.js`) and the grammar imports together and call `highlightElement` only after the stylesheet's `load` event, so tokens never appear uncoloured and then change. The wait uses `loadStyleOrWarn()`: a stylesheet that fails to load is logged once and highlighting goes on without the theme, instead of leaving the code plain. The block can change size once (theme padding and font); that shift is accepted. KaTeX's stylesheet is tied to its chunk by Vite and is awaited the same way before `katex.render`. Preload hints were considered and not built (P5, item 6).

Prism and highlight.js both stay: a site's code blocks would otherwise change colours and class names on upgrade, and unused highlighter chunks are never downloaded. When both options are `yes`, Prism runs and highlight.js does not (today both ran on the same element).

### 6.5 Old posts and the meta flags (F5)

- Rendering never reads post meta. A post saved in 2019, before Prism was switched on, with no `_githuber_prismjs` value, is highlighted because its HTML contains `pre > code.language-php` and Prism is enabled now.
- Posts stored by Jetpack Markdown or with hand-written `<pre><code class="language-…">` work the same way.
- The meta flags are still written on every save, with the same values (save contract). Nothing on the front end reads them. Preload hints from them were considered and not built (P5, item 6): PHP does not know the hashed chunk names, and the flags are stale for the old posts that matter most. It remains a possible later improvement.
- Archive pages: code, math, diagrams, copy buttons and emoji are rendered for every post on the page, because the loader looks at the document and not at the first post's meta. The TOC is not part of this: it stays limited to single posts (6.6).

### 6.6 Content root, TOC and link target (defect 2)

`content-root.js` has two functions.

`findContentRoots( document, selector )` finds where the post content is:

1. If `#md-post-toc` exists: the parent element of its `.post-toc-block`. The `the_content` filter puts that block at the start of the content, so its parent is the content container of whatever theme is active.
2. Else, if `config.contentSelector` is set: `querySelectorAll` of it.
3. Else the first of these selectors that matches anything: `.wp-block-post-content`, `.entry-content`, `.post-content`, `.post`, `article`, `main`.

Each root gets the class `githuber-md-content` (used by `md-style`, 6.1). No marker is added by PHP, so `display/` does not change. Emoji use these roots.

`legacyScope( roots )` decides where TOC and link target look, so that pages which work today behave **identically**:

- if a root lies inside (or is) an element with the class `post`, the scope is every `.post` element of the document, exactly what `$( ".post" ).find( … )` covers today. This is the case on classic themes for the `post` post type;
- otherwise (block themes, pages on classic themes) the scope is the roots themselves.

User-visible change on block themes (round 9). When the content root is not inside `.post`, the legacy script still found `.post` elements elsewhere on a single post: the items of query loops such as "More posts" (`li.wp-block-post.post`). It gave `toc-N` ids to **their** headings and listed them, and gave no id to the article's own headings. Those ids were never stable (they depend on which other posts are shown) and never pointed into the article. The new TOC lists only the headings of the article (the content roots) and numbers them from `toc-0`; headings in query loops get no id from the plugin. So on such themes the ids differ from 1.x on purpose. Byte-identical ids and hrefs remain the rule wherever the content is inside `.post` (classic themes), and that is what the `p2a-done` fixture proves.

`toc.js` is a port of jQuery-TOC 0.0.6 (`assets/js/jquery.toc.min.js`) as called today (`selector: "h2, h3, h4, h5, h6"`, `overwrite: false`, `prefix: "toc"`). It runs only when `config.features.toc` is present, that is on `is_single()` pages (6.1). Heading ids must be byte-identical to today's, because links to them exist on the web (round 2 decision):

- matched headings: `h2`–`h6` inside the scope, in document order, **all** of them (also headings of the theme inside `.post`, such as an entry title or a comments heading, as today);
- for the heading with zero-based index `i`: `id = encodeURIComponent( heading.id || 'toc-' + i )`; the result is **written back** to `heading.id` (so an id set by the theme or another plugin is kept, but percent-encoded if it has characters `encodeURIComponent` changes, exactly as today); link `href = '#' + id`, link text = the heading's `textContent`;
- list structure: start with one `<ol>`; base level 2 (the lowest digit in the selector); for a heading `d` levels deeper than the previous one, append `d` nested `<ol>` to the previous `<li>`, with an `<li>` between consecutive new `<ol>`s; for a heading `d` levels higher, go up `2 × d` parents, then append `<li><a>`. Whenever the computed parent does not exist, the outer `<ol>` is used instead. That covers going up past the top and also a list that starts deeper than the base level: the first heading has no previous `<li>` to nest under, so it is appended to the outer `<ol>` (it is **not** dropped), and a following shallower heading lands beside it;
- the list is appended to `#md-post-toc` when `toc.post` is set and to `#md-widget-toc` when `toc.widget` is set. Each target runs the algorithm on its own, post TOC first, as the two `initTOC` calls do today (the second run finds the ids of the first and reuses them);
- after building, if `location.hash` is set, the element with that id is scrolled into view on the next task (as the library does);
- click on a TOC link: default prevented, the page scrolls to the heading with an 80 px offset from the top, no change to the URL (as today). The scroll is `window.scrollTo( { top, behavior: 'smooth' } )`, or instant with `prefers-reduced-motion`; this replaces the jQuery animation and is the only intended difference.

Proof of identical ids: `tests/js/features/toc.test.js` has a table of heading sets (no ids, existing ASCII ids, existing non-ASCII ids, ids with spaces, mixed levels h2→h4→h2→h6→h3, a first heading deeper than the base level (h3→h2→h3 and h4→h4→h2), headings outside the content but inside `.post`) and compares the ids, hrefs and the list's `outerHTML` produced by `toc.js` with those produced by the **current library**: the test loads `tests/js/fixtures/jquery.toc-0.0.6.min.js` (a copy of today's file, kept as a test fixture after P2b deletes it from `assets/`) with core's jQuery in jsdom, as `legacy-media-insert.test.js` already does for the editor script. Checked by running the current file with core's jQuery in jsdom (section 13): `h3 A, h2 B, h3 C` gives `<ol><li><a href="#toc-0">A</a></li><li><a href="#toc-1">B</a><ol><li><a href="#toc-2">C</a></li></ol></li></ol>`; `h4, h4, h2` gives three flat items; `h2, h4` gives `<ol><li>…<ol><li><ol><li>…`; an existing id `é x` becomes `%C3%A9%20x` on the heading and in the link. The port must produce these strings, and they are rows of the test table.

Final-id links (round 10), the one deliberate difference from the library besides the scroll. With both the post TOC and the widget on, the second run re-encodes an id the first run already encoded: a heading with `id="with space"` ends as `with%2520space`. The heading ids stay exactly that (byte-identical to 1.x, so deep links from outside keep working), but in 1.x the post TOC's link still said `#with%20space` and was dead. After both lists are built, `toc.js` points every link of every TOC at its heading's **final** id. Pinned: ids equal the legacy table; every `#md-post-toc a` and `#md-widget-toc a` href resolves to an element (Vitest and E2E).

Two E2E fixtures were recorded at `p2a-done` with the legacy library on the classic fixture theme with the widget: `tests/e2e/fixtures/toc-p2a-done-classic.json` (kitchen-sink post) and `tests/e2e/fixtures/toc-p2a-done-classic-levels.json` (post `e2e-toc-levels`: h2, h3, h3 with an existing id, h2 with an id containing a space, h4, h2). The new loader must reproduce both exactly; the only allowed difference is the final-id link above (`#with%20space` → `#with%2520space` in the post TOC), spelled out in the test.

An E2E test records the heading ids and TOC `href`s of the kitchen-sink post on the classic fixture theme at checkpoint `p2a-done` (legacy TOC still active) into a JSON fixture, and P2b asserts the new loader yields the same list.

`link-target.js`: inside the scope, every `a[href]` whose `href` attribute does not contain `#` gets `target="_blank"` and `rel="noopener"`. Same rule as the old script, which runs on every page (not only single posts); so does this one. Two differences: `rel` is added, and an `<a>` without `href` no longer stops the loop (the old script threw on it).

`[toc]` in post content (decision C4). Today the front end does nothing with it: Parsedown stores `<p>[toc]</p>`, no PHP filter and no front-end script looks for it (only Editor.md's own preview expanded it), and the `display/` golden files show the literal paragraph. That stays exactly so: the saved HTML is untouched, `toc.js` never searches for or replaces `[toc]`, and the TOC appears only in `#md-post-toc` and `#md-widget-toc`, on single posts. The new preview shows the literal `[toc]` too, which now matches the published page.

---

## 7. Editor

### 7.1 Screen setup (PHP)

`Admin\Editor_Screen` acts on `post.php` and `post-new.php` when `Editor_Switch` chose Markdown for the request and `editor_engine` is `cm6` (P3b) or always (P4b):

- `wp_editor_settings` filter for editor id `content`: `tinymce => false`, `quicktags => false`. `wp_editor_expand` filter → `false` (core's auto-resize script fights with a hidden textarea).
- Script handle `githuber-md-editor`: source from `entries.php`, dependencies `wp-i18n`, `wp-api-fetch`, `wp-a11y`, `media-editor`, in the footer. A `wp_script_attributes` filter adds `type="module"` to the tag whose id is `githuber-md-editor-js`. A classic handle is used because script modules cannot depend on classic handles or carry translations before WordPress 7.0.
- `wp_set_script_translations( 'githuber-md-editor', 'wp-githuber-md', <plugin>/languages )`.
- Styles from the entry's `css` list.
- Configuration with `wp_add_inline_script( …, 'before' )` as `window.githuberMdEditorConfig = <json>;`, where `<json>` is `wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES )`. No value is concatenated into the script by hand, and the configuration holds no secret (API keys of image hosts never leave the server):

```json
{
  "postId": 123,
  "restNamespace": "githuber-md/v1",
  "editor": { "livePreview": true, "syncScrolling": true, "lineNumbers": true, "spellCheck": false, "matchHighlight": false, "theme": "light" },
  "imageUpload": true,
  "htmlToMarkdown": true,
  "markdownSwitch": true,
  "features": { "…": "same object as the front-end loader config" }
}
```

As implemented, the object also carries `editorActive` and `text` (the front-end loader's strings, for copy buttons in the preview). `editorActive` is `true` when the request chose the Markdown editor. The script is also enqueued when it is `false` but `markdownSwitch` is `true`: on a post whose per-post switch is off, the rich editor is shown and the script runs in switch-only mode, wiring the "Enable Markdown" box to the REST route and nothing else (no CodeMirror, no textarea changes). Without that the box would be dead once the legacy `githuber-md-mpp.js` is not loaded. `Editor_Screen` also dequeues the legacy editor scripts at priority 1000 while both editors exist.

The three tool flags mirror the server's own checks in 5.7, capability included, so the editor never offers a tool the API would refuse: `imageUpload` = `support_image_paste = yes` (`githuber_modules`) and `current_user_can( 'upload_files' )`; `htmlToMarkdown` = `html_to_markdown = yes` (`githuber_markdown`) and `current_user_can( 'publish_posts' )`; `markdownSwitch` = `markdown_editor_switcher` is not `no`. `restNamespace` is `githuber-md/v1`. The engine choice is `githuber_markdown[editor_engine]` (`legacy` when unset, `cm6`), new in P3b.

### 7.2 DOM

```
#wp-content-editor-container
  div.githuber-md-editor[data-mode="split|edit|preview"][data-theme="light|dark"]
    div.githuber-md-toolbar[role="toolbar"]
    div.githuber-md-panes
      div.githuber-md-pane-editor        ← CodeMirror (.cm-editor)
      div.githuber-md-pane-preview.githuber-md-preview[aria-live="polite"]
    div.githuber-md-status               ← upload and preview messages
  textarea#content                        ← core's textarea, visually hidden, still submitted
```

Height 640 px (as Editor.md), vertically resizable. No framework; plain DOM.

### 7.3 CodeMirror 6

Packages: `@codemirror/state`, `@codemirror/view`, `@codemirror/commands`, `@codemirror/language`, `@codemirror/lang-markdown`, `@codemirror/language-data`, `@codemirror/search`, `@codemirror/autocomplete`, `@lezer/highlight`, `@codemirror/theme-one-dark`. The `codemirror` meta package (`basicSetup`) is not used.

Accepted (round 14): the editor entry contains the HTML, CSS and JavaScript grammars statically, because `@codemirror/lang-markdown` imports `@codemirror/lang-html` itself (which brings CSS and JavaScript). All other fenced-code grammars stay lazy through `@codemirror/language-data`. The 8 KiB budget applies to the front-end loader only.

Extensions in `create-editor.js`:

| Extension | Purpose | Setting |
|---|---|---|
| `history()`, `drawSelection()`, `dropCursor()`, `indentOnInput()`, `bracketMatching()`, `closeBrackets()`, `EditorView.lineWrapping`, `EditorState.tabSize.of( 4 )`, `placeholder( __( 'Happy Markdowning!' ) )` | basics | — |
| `markdown( { base: markdownLanguage, codeLanguages: languages } )` | GFM grammar (tables, strikethrough, task lists); fenced code highlighted with grammars loaded on demand from `@codemirror/language-data` | — |
| `syntaxHighlighting( … )` + `EditorView.theme( … )` in a `Compartment` | `light`: own theme using wp-admin colours with `defaultHighlightStyle`; `dark`: `oneDark` | `editor_editor_theme` (8.3) |
| `lineNumbers()`, `highlightActiveLineGutter()` in a `Compartment` | gutter | `editor_line_number` |
| `highlightSelectionMatches()` | match highlighter | `editor_match_highlighter` |
| `EditorView.contentAttributes.of( { spellcheck: 'true' or 'false', autocapitalize: 'sentences' } )` | browser spell check | `editor_spell_check` |
| `keymap.of( [ ...ownKeymap, ...closeBracketsKeymap, ...defaultKeymap, ...historyKeymap, ...searchKeymap, indentWithTab ] )` | 7.4 | — |
| `EditorView.updateListener` | textarea bridge, preview scheduling | — |
| `EditorView.domEventHandlers( { paste, drop } )` | image upload | `support_image_paste` |

Editor API, returned by `create-editor.js` and published as `window.githuberMd.editor`:

```js
{ view, getValue(), setValue( text ), replaceSelection( text ), focus(), setMode( 'edit' | 'split' | 'preview' ), toggleFullscreen() }
```

### 7.4 Toolbar and shortcuts

Toolbar buttons are `<button type="button">` with a Dashicon, `aria-label` and `title` (label plus shortcut). Arrow keys move between buttons (roving `tabindex`).

| Button | Action (`commands.js`) | Shortcut |
|---|---|---|
| Undo / Redo | `undo`, `redo` | Mod-z / Mod-Shift-z, Mod-y |
| Bold | wrap or unwrap `**` | Mod-b |
| Italic | wrap or unwrap `*` | Mod-i |
| Strikethrough | wrap or unwrap `~~` | Mod-Shift-s |
| Quote | toggle `> ` on selected lines | Mod-Shift-q |
| Heading (menu H1–H6) | set the `#` prefix of the line | Mod-Alt-1 … Mod-Alt-6 |
| Bulleted / numbered list | toggle `- ` / `1. ` on selected lines | Mod-Shift-u / Mod-Shift-o |
| Horizontal rule | insert `\n---\n` | — |
| Link | `[selection](url)`, cursor in the URL | Mod-k |
| Image | opens the media modal (`wp.media.editor.open( 'content' )`) | Mod-Shift-i |
| Inline code | wrap or unwrap `` ` `` | Mod-e |
| Code block | fenced block around the selection, cursor after the opening fence | Mod-Alt-c |
| Table | insert a 2×2 GFM table | — |
| Read more | insert `\n<!--more-->\n` | — |
| Edit / Split / Preview | `setMode()` | F9 toggles split, F10 preview only |
| Fullscreen | `toggleFullscreen()` | F11, Esc leaves |
| Help | popover listing the shortcuts | — |
| — | save: clicks `#save-post` if present, else `#publish` | Mod-s |
| — | search panel | Mod-f |

Not carried over from Editor.md: date/time, HTML entities dialog, reference-link dialog, emoji picker, `[========]` page break (replaced by a "Page break" button that inserts WordPress's `<!--nextpage-->`, added after release review) and `[toc]` button (the toolbar button was already absent from the configured toolbar; for `[toc]` in existing posts see 6.6), text case commands, `@` links. Mod-k was "inline code" in Editor.md and is "link" now, the WordPress convention.

Fullscreen: class `is-fullscreen` on the wrapper (`position: fixed; inset: 0; z-index: 100000`) and `githuber-md-fullscreen` on `<body>` (no page scroll). No reload when leaving.

### 7.5 Textarea bridge

`textarea-bridge.js`:

- Start: editor text = `textarea.value`.
- Every update with `docChanged`: `textarea.value = view.state.doc.toString()` in the same task, then one `input` event on the textarea per animation frame (core's word count and "unsaved changes" check listen there).
- Nothing else is needed for core to keep working, because core reads `$( '#content' ).val()` in all of these: form submit, `wp.autosave.getPostData()` (heartbeat autosave and the session-storage backup), the `beforeunload` comparison.
- The browser turns `\n` into `\r\n` when it submits a textarea; that is what the `*-crlf` golden profiles expect.
- `window.send_to_editor = ( html ) => editor.replaceSelection( html )` while the Markdown editor is active, so "insert into post" buttons of other plugins reach the editor.

### 7.6 Preview pane and scroll sync

`preview.js`:

- Runs when the mode shows the preview. 400 ms after the last change it posts the text to 5.3; an `AbortController` cancels the previous request; a late response for older text is dropped.
- The response replaces the pane's HTML, then `run( pane, config.features )` from `features/index.js` renders code, math and diagrams with the same chunks the front end uses.
- Render cache (P4b): before replacing, keep rendered math and diagram nodes keyed by language + source text; after replacing, a block with the same key gets the kept node instead of being rendered again. Typing in a paragraph does not redraw a Mermaid diagram.
- While a request is running the pane has `aria-busy="true"`; a failed request shows a message in the status line and keeps the last good preview.
- The HTML is inserted with `innerHTML`. `<script>` elements do not run. For users without `unfiltered_html` the server already ran KSES. For users with it, the preview can run inline event handlers they or another trusted user wrote, exactly as viewing the post would.

`scroll-sync.js` (when `editor_sync_scrolling = yes`, split mode):

- Anchors: the n-th heading node in the CodeMirror syntax tree (`ATXHeading*`, `SetextHeading*`) pairs with the n-th `h1`–`h6` in the preview that is not inside `.post-toc-block`. Positions: `view.lineBlockAt( pos ).top` and `element.offsetTop`. Document start and end are always anchors.
- Scrolling one pane sets the other by linear interpolation between the two surrounding anchors. When the heading counts differ (raw HTML headings, shortcodes that print headings) it falls back to the plain scroll ratio.
- The pane under the pointer or with focus is the driver; the scroll event caused by the sync is ignored (flag cleared on the next animation frame). Anchors are rebuilt after each preview render and on resize.
- The interpolation is a pure function, unit tested.

### 7.7 Images

Paste and drop (`image-upload.js`), when `support_image_paste = yes`:

1. Files of type PNG, JPEG, GIF or WebP are taken from the event; other content is left to CodeMirror.
2. For each file insert `![Uploading <name>…]()` at the cursor or drop position.
3. `POST githuber-md/v1/images` (`multipart/form-data`: `file`, `post_id`) through `wp.apiFetch`.
4. Success (`{ "url" }`; the response has no alt text or attachment ID): find the placeholder text in the document and replace it with `![<name without extension>](<url>)`, the name taken from the file the browser gave. Failure: remove the placeholder, show the server's message in the status line, announce it with `wp.a11y.speak`.

Server: `Rest\Image_Controller`. Permission: `edit_post` for `post_id` **and** `upload_files` (replaces the role-name check). The file is checked with `wp_check_filetype_and_ext()` and `wp_getimagesize()` before any backend sees it: wrong type → 415 `githuber_md_invalid_image`, larger than `wp_max_upload_size()` → 413 `githuber_md_image_too_large`. A valid image with extra bytes appended after the image data (for example a PNG followed by PHP text) is **accepted**, exactly as core's media library accepts it (review item D5, rejected in round 12): the file keeps an image extension and an image MIME type, so the server does not execute it, and the plugin does not re-encode uploads, because re-saving through an image editor would change the author's image (metadata, quality, animation). `Uploads\Uploader_Factory` picks the backend from `image_paste_src`, with today's fallbacks:

| `image_paste_src` | Condition | Backend |
|---|---|---|
| `imgur` | `imgur_client_id` set | `Imgur_Uploader` — `wp_remote_post( 'https://api.imgur.com/3/image' )` |
| `smms` | always | `Smms_Uploader` — `https://sm.ms/api/v2/upload` with `smms_api_key` |
| `chevereto` | URL and key set | `Chevereto_Uploader` — the configured URL |
| anything else, or the condition fails | — | `Media_Library_Uploader` — `media_handle_upload()` attached to the post; with `is_image_paste_media_library = no`, `wp_handle_upload()` only (file in uploads, no attachment) |

All four stay: each remote backend is about forty lines behind one interface, runs only on the server when an author pastes an image, and was configured on purpose by the site owner with an API key. Removing one would break that site's writing workflow for no gain. They use the WordPress HTTP API with certificate verification on and a 30 s timeout; tests stub them with `pre_http_request`. These calls, like the remote image fetch (9.6), are author-triggered server requests, not page assets, so invariant 4 does not cover them (decision C3).

Media modal (`media-insert.js`): `mediaHtmlToMarkdown( html, mode )` is a pure function (uses `DOMParser`) implementing the contract in `tests/js/fixtures/media-insert-cases.js`:

| Input | `mode = 'markdown'` | `mode = 'html'` |
|---|---|---|
| starts with `<img` | `![alt](src)` | the HTML |
| starts with `<a href` and contains `<img` | `[![alt](src)](href)` | the HTML |
| starts with `[` and ends with `]` | unchanged | unchanged |
| starts with `<a href` | `[text](href "text")` | the HTML |
| anything else | `null` (nothing inserted) | `null` |

`installMediaBridge( editor )` replaces `wp.media.editor.insert`, keeps the mode from the `.githuber_image_insert` select (delegated `change` listener) and resets it to `markdown` after an image or linked-image insert, as the legacy script does. The "Code type" field in the media modal is always present (it used to depend on `editor_html_decode`).

### 7.8 Translations

- Editor strings use `__()` from `editor/i18n.js` with the text domain `wp-githuber-md`.
- `make i18n`: (1) `wp i18n make-pot` over PHP and `resources/js` → `languages/wp-githuber-md.pot`; (2) `bin/build-js-translations.mjs` (dev dependency `gettext-parser`) reads each `languages/*.po`, keeps the entries whose reference is under `resources/js/`, and writes `languages/wp-githuber-md-<locale>-githuber-md-editor.json` in Jed format.
- WordPress looks for `<domain>-<locale>-<handle>.json` first, so one file per locale serves the whole editor bundle whatever the hashed file names are.
- Existing `zh_TW` and `zh_CN` catalogues get the new strings in P4b.

### 7.9 E2E adapter

`tests/e2e/utils/editor.js` gains:

```js
const cm6 = {
	async waitUntilReady( page ) {
		await page.locator( '.githuber-md-editor .cm-content' ).waitFor();
		await page.waitForFunction( () => window.githuberMd?.editor );
	},
	async setContent( page, markdown ) {
		await page.evaluate( ( v ) => window.githuberMd.editor.setValue( v ), markdown );
	},
	async getContent( page ) {
		return page.evaluate( () => window.githuberMd.editor.getValue() );
	},
};
```

`E2E_EDITOR=legacy|cm6` selects it. `make test.e2e` runs the suite once per editor (`EDITOR=legacy`, then `cm6`). For `cm6` it applies the profile and then runs `wp option patch insert githuber_markdown editor_engine cm6` (`insert`, because the profile has no such key) and `wp option patch update githuber_modules support_image_paste yes` (the paste test needs it; the golden profile has it off); afterwards it re-applies the profile. WP-CLI writes the option directly, so this does not depend on the settings page or its sanitiser (round 13). The existing specs run unchanged for both. Typing, paste, toolbar and preview have their own spec that uses real keyboard and mouse events (10, P3).

---

## 8. Settings

### 8.1 Storage

The four options (`githuber_markdown`, `githuber_modules`, `githuber_extensions`, `githuber_preferences`) and all kept keys stay as they are, including the misspelt `support_mardown_extra`. Nothing is renamed and no migration runs: a renamed key would have to keep the unset meaning of F3 and gains nothing.

Removed keys are never read. The P4a settings page saves through a sanitiser built from `Settings::schema()`: unknown keys are dropped, toggles accept `yes`/`no`, selects accept listed values (others fall back to the field default), text fields go through `sanitize_text_field`, `chevereto_api_url` through `esc_url_raw`. So stale values disappear the first time an administrator saves a tab, and do no harm before that.

As implemented in P4a (`Settings::schema()`, `Settings::sanitize_group()`, `Admin\Settings_Page`; rounds 15–17):

- `Settings::GROUPS` names the four option groups. `schema()` returns, per group, each kept key with its type (`toggle`, `select`, `radio`, `text`, `url`, `post_types`), UI default, allowed values and the toggle it depends on. `Settings_Page` holds the layout and texts and registers one setting per group on `admin_init` with `sanitize_group()` as its callback. Slug `githuber-md`, capability `manage_options`, script handle `githuber-md-settings` (the `settings` build).
- **Only submitted keys are kept; nothing is filled in** (round 15). `sanitize_group()` walks the schema and copies a key only when the submitted array has it. Unknown and removed keys are dropped. A key the form did not send is not written with its default, so it keeps its "unset" meaning (F3). The page renders every field of a tab, with a hidden `no` before each toggle, so a normal save of a tab does store that tab's keys; this supersedes the earlier sentence that a first save writes every default.
- Field rules: toggle → `yes`/`no`, else the UI default; select and radio → a listed value, else the UI default; `url` → `esc_url_raw()`; text → `sanitize_text_field()`.
- **Prism wins** (round 16, decision C8). The front end runs Prism when both highlighters are on. The page therefore shows highlight.js as off while Prism is on, and the sanitiser stores `support_highlight = no` when a submission has both as `yes`, so the stored state is the effective one.
- **Post types** (round 16). `enable_markdown_for_post_types` accepts a name when it is a post type with an admin screen (`get_post_types( array( 'show_ui' => true ) )`) or is already stored (a type whose plugin is switched off for now keeps its setting); names go through `sanitize_key()`; the stored shape is the keyed array. Still open: `attachment` has `show_ui` and is accepted although the page never offers it (P4b item 0).
- `editor_editor_theme` accepts every 1.x theme name (`Settings::editor_themes()`), `highlight_theme` every legacy name (`Settings::highlight_themes()`).
- The "About" tab was trimmed (round 15): the WP Shieldon recommendation, theme screenshots, demo GIFs and a missing logo are gone. This is the author's own content and easy to restore; it is flagged in the final report. Field descriptions were rewritten in places (among them a note on the HTML-to-Markdown field that it also turns autosave off, 5.4); their zh_TW and zh_CN translations are P4b work.

### 8.2 Every option

`githuber_markdown`

| Key | Status | Notes |
|---|---|---|
| `enable_markdown_for_post_types` | kept | empty → `post`, `page` |
| `disable_revision` | kept | |
| `disable_autosave` | kept | one of the two autosave rules (5.4) |
| `editor_spell_check` | kept | now the browser's spell check |
| `editor_spell_check_lang` | removed | the browser picks the dictionary |
| `editor_match_highlighter` | kept | |
| `html_to_markdown` | kept | `yes` also turns autosave off for authors and above on Markdown edit screens (5.4), as today |
| `markdown_editor_switcher` | kept | unset → on (`'no' !==`) |
| `fetch_remote_image` | kept | |
| `keyword_suggestion_tool` | removed | 9.3 |
| `editor_live_preview` | kept | `yes` → split mode, else edit mode |
| `editor_sync_scrolling` | kept | |
| `editor_html_decode` | removed | meant "render HTML in the Editor.md preview"; the server preview always does |
| `editor_line_number` | kept | |
| `editor_toolbar_theme` | removed | the toolbar follows the editor theme |
| `editor_editor_theme` | kept, values mapped | 8.3 |
| `editor_engine` | new in P3b, removed in P4b | `legacy` (default) or `cm6` |
| `enable_markdown_for_comment` | removed | never had a field (F12) |

`githuber_modules`

| Key | Status | Notes |
|---|---|---|
| `support_prism`, `prism_theme`, `prism_line_number` | kept | all eight theme values exist in prismjs 1.30 |
| `prism_src` | removed | |
| `support_highlight`, `highlight_theme` | kept, theme mapped | 8.3 |
| `highlight_src` | removed | |
| `support_clipboard` | kept | |
| `clipboard_src` | removed | |
| `support_image_paste`, `image_paste_src`, `imgur_client_id`, `smms_api_key`, `chevereto_api_url`, `chevereto_api_key`, `is_image_paste_media_library` | kept | |
| `support_toc`, `is_toc_widget`, `display_toc_in_post`, `post_toc_float`, `post_toc_border` | kept | |
| `support_katex` | kept | |
| `katex_src` | removed | including the value `custom` |
| `support_mermaid` | kept | |
| `mermaid_src` | removed | |
| `support_flowchart` | kept | |
| `flowchart_src` | removed | was also read by the sequence module |
| `support_sequence_diagram` | kept | |
| `sequence_diagram_src` | removed | was never read |
| `support_mathjax` | kept | |
| `mathjax_src` | removed | default was `cloudflare` |
| `support_emojify`, `emojify_emoji_size` | kept | size is now a font size |
| `emojify_src` | removed | |

`githuber_extensions`: `support_mardown_extra`, `support_task_list`, `support_html_figure` (unset → on), `support_inline_code_keyboard_style` — all kept.

`githuber_preferences`: `post_link_target_attribute`, `allow_shortcode` (unset → on), `smart_quotes` (unset → off), `restore_ampersands`, `support_wpseo_analysis`, `clear_all_settings`, `decode_code_blocks`, `richeditor_by_default` — all kept.

`githuber_about` holds no values.

### 8.3 Value mapping at read time (no database writes)

`editor_editor_theme` → `light` or `dark`. Dark: `3024-night`, `abcdef`, `ambiance`, `base16-dark`, `bespin`, `blackboard`, `cobalt`, `colorforth`, `dracula`, `duotone-dark`, `erlang-dark`, `gruvbox-dark`, `hopscotch`, `icecoder`, `isotope`, `lesser-dark`, `liquibyte`, `lucario`, `material`, `mbo`, `midnight`, `monokai`, `night`, `oceanic-next`, `panda-syntax`, `paraiso-dark`, `pastel-on-dark`, `railscasts`, `rubyblue`, `seti`, `shadowfox`, `the-matrix`, `tomorrow-night-bright`, `tomorrow-night-eighties`, `twilight`, `vibrant-ink`, `xq-dark`, `zenburn`, and the new value `dark`. Everything else, including `default` and unset: light. The P4a field offers `default` (light) and `dark`.

`highlight_theme` → a file in `highlight.js/styles/` (`highlight-themes.js`), resolved in this order:

1. `<value>.css` exists;
2. `base16/<value>.css` exists;
3. the rename table below;
4. `default`.

Checked against the files of highlight.js 11.12.0 (section 13): of the 89 legacy values (`default` included; `tests/js/fixtures/legacy-highlight-themes.json`), rule 1 resolves 50 and leaves 39; rule 2 resolves 20 of those (`atelier-*-light`, `darcula`, `dracula`, `hopscotch`, `ocean`, `railscasts`, `solarized-dark`, `solarized-light`, `tomorrow-night`, `tomorrow`, `zenburn`); the remaining 19 need the table, and none falls through to `default`.

| Legacy value | File in 11.12.0 |
|---|---|
| `atelier-cave-dark`, `atelier-dune-dark`, `atelier-estuary-dark`, `atelier-forest-dark`, `atelier-heath-dark`, `atelier-lakeside-dark`, `atelier-plateau-dark`, `atelier-savanna-dark`, `atelier-seaside-dark`, `atelier-sulphurpool-dark` | `base16/atelier-<name>` (for example `base16/atelier-cave`) |
| `darkula` | `base16/darcula` |
| `github-gist` | `github` |
| `gruvbox-dark` | `base16/gruvbox-dark-medium` |
| `gruvbox-light` | `base16/gruvbox-light-medium` |
| `kimbie.dark` | `kimbie-dark` |
| `kimbie.light` | `kimbie-light` |
| `qtcreator_dark` | `qtcreator-dark` |
| `qtcreator_light` | `qtcreator-light` |
| `tomorrow-night-eighties` | `base16/eighties` |

A Vitest test loads every legacy value (the options of the current `highlight_theme` field) from `tests/js/fixtures/legacy-highlight-themes.json` and asserts that each resolves to an existing file and that none but `default` itself resolves to `default`. The P4a field keeps all legacy values.

### 8.4 Uninstall

`uninstall.php` keeps its condition (`clear_all_settings = yes`) and deletes the four options, `githuber_version`, `githuber_migration_v162` and the post meta keys. Changes: `_is_githuber_mathjax` is added to the list (missing today); the `add_filter( 'user_can_richedit', … )` line, which has no effect in an uninstall request, is removed. `post_content_filtered` is not touched: the Markdown source stays for a later reinstall or for Jetpack.

---

## 9. Open questions, decided

### 9.1 Minimum versions

**WordPress 6.7, PHP 7.4.** 6.7 is the first version with `script_module_data_*`, which the loader's configuration uses; `wp_enqueue_script_module()` itself needs 6.5. WordPress 6.7 was two years old when this was written. PHP 7.4 is the minimum of current WordPress and allows typed properties and arrow functions. The bootstrap checks both and, when one is not met, shows an admin notice and loads nothing; published posts keep displaying because their HTML is stored. `phpcs.xml`: `minimum_wp_version` 6.7, `testVersion` 7.4-. Alternative: 6.5 with a hand-printed JSON script element; not worth a second code path.

### 9.2 Comment Markdown (defect 3)

**Remove it.** The option has no settings field and the check is misspelt, so the feature has never run on any site. Fixing the typo would switch nothing on (no stored value exists) and adding a field is a new feature nobody asked for, with its own KSES and display questions. P1 deletes `is_md_enabled()`, `load_markdown( 'commenting' )`, `pre_comment_content()`, `comment_hash()`. `test_known_bug_comment_markdown_never_enabled` becomes `test_comments_are_not_converted` (posts a comment containing Markdown, asserts it is stored unchanged). Approved (A4): the renamed test keeps the intent, comments are stored unconverted.

### 9.3 Keyword suggestion tool

**Remove it.** It sends what an author types to an unofficial Google endpoint over plain HTTP from the server, is off by default, and has nothing to do with Markdown. From P3b it is not loaded when `editor_engine = cm6` (it is an Editor.md add-on: its script calls `githuber_md_editor.appendMarkdown`). The controller, view, script and option go in P4b. Alternative: keep it on `wp_remote_get()` over HTTPS.

### 9.4 Spell check

**Use the browser's.** `spellcheck="true"` on the CodeMirror content element when `editor_spell_check = yes`. The remote Hunspell dictionaries (`spellcheck-dictionaries.github.io`), `typo.js`, the controller and the language option are removed in P4b. From P3b the legacy `SpellCheck` controller is not loaded when `editor_engine = cm6`, so the new editor never requests a dictionary.

### 9.5 Monolog debug mode

**Remove it** in P1. `GITHUBER_DEBUG_MODE` is hard-coded to `false`, Monolog is not a dependency, and the calls log nothing. `WP_DEBUG_LOG` covers real debugging.

### 9.6 HTML → Markdown and remote image fetch

**Keep both.** HTML → Markdown is the migration path for existing HTML posts; it runs locally with league/html-to-markdown 5.1.1 and moves to REST (5.5). Remote image fetch stays as the per-save checkbox; `Post\Remote_Images` is rewritten in P4b: `wp_safe_remote_get()` (blocks private addresses), size limit `wp_max_upload_size()`, type from `wp_check_filetype_and_ext()` on the downloaded file (fixes the JPEG typo), saved under the same `post-<id>-<uniqid>.<ext>` name pattern in the uploads folder, the URL replaced in both HTML and Markdown only when the download succeeded.

### 9.7 Prism and highlight.js

**Keep both** (6.4). One runs per page; Prism wins when both are enabled.

---

## 10. Phase plan

Each phase starts from the previous checkpoint, ends with its own checkpoint and is scored against the gate on its own. "Golden" means `tests/golden/expected`.

Order: **P1** (with the internal checkpoint `p1a-done`) → **P2a** → **P2b** → **P3a** → **P3b** → **P4a** → **P4b** → **P5**. Where an earlier section says P2, P3 or P4 without a letter, the tables in 4.1.3 and 4.4 and this section give the sub-phase.

### P1 — PHP restructure, no output change

Scope

1. **P1a, tests first, on the old code.** Add characterization tests (11.1) and get them green before any file moves. The orchestrator checkpoints here (`p1a-done`).
2. **P1b, restructure** as in 4.1: bootstrap, autoloader, `Plugin`, `Settings`, `markdown/*`, `post/*`, `admin/class-admin.php`, `admin/class-editor-switch.php`, `admin/class-meta-boxes.php`, `admin/class-media-insert-field.php`, `frontend/class-frontend.php` (including the TOC `the_content` filter and the WordPress-emoji switch-off), `frontend/class-toc-widget.php`, `class-requirements.php`, `class-lifecycle.php`, `post/class-markdown-hooks.php`, `views/*`; everything else to `src/legacy/`. Deletions listed in 4.1.3. The XML-RPC methods (A3) and the comment code (A4) are deleted. The two autosave rules move into `Admin\Admin` (5.4). Requirement check, plugin header and `README.txt` (`Requires at least: 6.7`, `Requires PHP: 7.4`; the only mention of PHP 5.3 and WordPress 4.0 in `README.txt` is the 1.3.1 changelog entry, which is history and stays). The filter `githuber_md_suppot_post_types` (sic) stays; `githuber_md_supported_post_types` is added and applied first.
3. **P1c, close the open AJAX endpoints (F10).** Convention (round 4): one nonce per endpoint, the nonce action equal to the AJAX action name, `githuber_markdown_this_post` and `githuber_html2markdown`; created with `wp_create_nonce()` and passed to the script in its existing `wp_localize_script()` data; sent in the request field `_ajax_nonce`, which is what `check_ajax_referer( <action> )` reads by default. Both handlers then require `current_user_can( 'edit_post', $post_id )`. `githuber_html2markdown` did not read a post ID before; it now reads `post_id` from the request (the script already sends it) for that check. The role gate on its registration stays. A request that fails either check ends before anything is read or written.
4. `phpcs.xml`: add `src` (excluding `src/legacy`), `githuber-md.php`, `uninstall.php`; parser naming exclusions (4.1.2).

Files touched: `githuber-md.php`, `uninstall.php` (lint only), all of `src/`, `phpcs.xml`, `composer.json` (`php >=7.4`), `README.txt` (requirements), `tests/php/**` (new tests; existing tests change only the call sites listed in 4.1.4), `assets/js/githuber-md-h2m.js`, `assets/js/githuber-md-mpp.js` (nonce), delete `assets/js/githuber-md-frontend.js`, `README.md` (development section).

Acceptance

- `git diff p1-start p1-done -- tests/golden/expected` is empty: `save/`, `display/` **and** `assets/` are byte-identical. `make test.golden.update` is not run in this phase.
- All P1a tests pass after P1b with no edit other than the call sites of 4.1.4.
- `git diff p1-start p1-done -- tests/php tests/js tests/e2e` shows, in files that existed at `p1-start`, only lines covered by the table in 4.1.4 and the A4 rewrite below. No assertion value, expected string, data provider or golden file changes (A6 as widened in round 2).
- A3: `grep -rn "xmlrpc\|XMLRPC\|IXR_\|REST_API_REQUEST\|posts_to_uncache" src` finds nothing. New `test_non_admin_saves_are_not_converted` in `test-storage.php` (written in P1a against the old code, green before and after): with the plugin booted for a non-admin request, (1) a `POST /wp/v2/posts` request through `rest_do_request()` and (2) a direct `wp_insert_post()` each store Markdown text as sent, leave `post_content_filtered` empty and set no `_is_githuber_markdown`; no `wp_insert_post_data` callback of the plugin is registered.
- A4: `test_known_bug_comment_markdown_never_enabled` is renamed `test_comments_are_not_converted`. It asserts that no plugin callback is on `pre_comment_content` (the surviving half of the old assertion; `is_md_enabled()` no longer exists) and, new, that `wp_new_comment()` with the content `**bold** and `code`` stores exactly that text. `grep -rn "commeting\|pre_comment_content\|comment_hash" src` finds nothing.
- C6: new `test-autosave-switch.php` (P1a, green before and after). Each case sets the options, the user and the request fields, boots the plugin as an admin request (`wp_loaded`, `admin_init`), enqueues `autosave`, fires `admin_enqueue_scripts` and `wp_print_scripts`, and asserts whether `autosave` is still registered and still enqueued. Matrix: {`disable_autosave` yes/no} × {`html_to_markdown` yes/no} × {administrator, editor, author, contributor} × {`richeditor_by_default` yes/no} × request shape {`post=<supported post>`, `post=<post with per-post no>`, `post=<post with per-post yes>`, `post_type=<unsupported type>`, no post and no post type (the `post-new.php` and admin-ajax shape), a non-edit screen hook suffix such as `index.php`}. Expected values follow 5.4; in particular `richeditor_by_default` changes no outcome and the screen changes no outcome.
- Defaults and lifecycle: `test-lifecycle.php` asserts the option written by activation equals today's eleven values, is not overwritten on a second activation, and that deactivation sets `rich_editing` to `true` for the current user. `test-requirements.php`: in P1a it boots the old plugin in a separate PHP process through `tests/php/fixtures/probes/admin-notices.php` (the old checks run while the main file is included, so they cannot be re-run in the PHPUnit process) and pins what can be observed there: no requirement notice on the test environment, and that the mbstring notice cannot be produced. In P1b the mbstring part is removed with the notice, and the "notice shown" tests are added in-process against `Requirements` with injected facts: PHP 7.3 → version notice and the plugin does not boot; WordPress 6.6 → the same; Markdown Extra on and no DOMDocument → libxml notice; all met → no notice. These prove the PHP-version and libxml notices appear when their condition holds, which P1a could not show.
- Meta boxes: `Admin\Meta_Boxes` adds every box through one private method that first checks `current_user_can( 'edit_posts' )`, so the check that was unreachable in 1.x (it sat behind the role gate and read the global `$post`) is now reached and tested. The role gate (editor, administrator, author, or super admin) applies to the "HTML to Markdown" and "Fetch Remote Image" boxes only. The "Enable Markdown" switch box has **no** role gate in 1.x, so contributors get it; that stays (pinned in `test-admin-wiring.php`). `test-meta-boxes.php` (`test_meta_boxes_by_user`): an author gets all boxes; a contributor gets only `markdown_this_post_meta_box`; a user whose `edit_posts` capability is denied gets none, whatever the role. `githuber_get_option( 'missing', 'githuber_modules', 'x' )` returns `x`.
- `make lint` passes with `src` included. `make test.e2e` (legacy editor) passes three times; the screenshot baseline is untouched.
- AJAX tests: `test-ajax-security.php` exists from P1a with three passing behaviour tests (`test_author_can_switch_own_post`, `test_author_can_convert_html`, `test_contributor_cannot_convert_html`) and four tests that pin the holes (`test_known_bug_switch_accepts_missing_nonce`, `test_known_bug_switch_accepts_user_who_cannot_edit_post`, `test_known_bug_convert_accepts_missing_nonce`, `test_known_bug_convert_accepts_user_who_cannot_edit_post`). P1c converts those four into `test_switch_rejects_missing_nonce`, `test_switch_rejects_user_who_cannot_edit_post`, `test_convert_rejects_missing_nonce`, `test_convert_rejects_user_who_cannot_edit_post`: the request is rejected (core's `-1` / 403 from `check_ajax_referer()`, or the handler's failure response for the capability), the per-post meta is unchanged, and no converted text is returned. This conversion is approved (round 4) as a planned change outside the table in 4.1.4. The three behaviour tests change only by sending `_ajax_nonce` (and `post_id` for the conversion).

Risks

- A silent behaviour change while moving `Markdown::init()`. Mitigation: the decision matrix test of P1a.
- WPCS escaping in views changing front-end output. Mitigation: `views/assets/css.php` output is compared by a P1a test; the admin views are not contract.
- The parser trait changing method resolution. Mitigation: the golden save suite covers both parsers.

### P2a — Build, loader, classifier, highlighting, copy button, link target

Scope

1. Install check and spikes first (results in the phase report): `npm ci` in a fresh `node` service container with the full dependency list of P2a **and** P2b, including the override of 6.4; then each of Prism (`import.meta.glob` + `getLoader`), MathJax (`mathjax-full` direct imports), sequence diagrams (UMD with globals), Mermaid 12 builds with Vite 8 and renders in Chromium with other hosts blocked. Fallback for MathJax only: `mathjax` 3.2.2 `es5/tex-svg-full.js` imported for its side effect with `window.MathJax = { startup: { typeset: false } }`. Any other failure goes back to the architect before P2a continues.
2. `vite.config.js`, `entries.php` generation, `make assets`, `make assets.watch` (`make build` untouched), CI and release workflow steps, `.gitignore`, `.distignore`, ESLint scope.
3. `resources/js/frontend`, `resources/js/features/{index,classify,languages,content-root,load-style,prism,prism-themes,highlight,highlight-themes,clipboard,link-target}.js`.
4. `frontend/class-assets.php`. The loader configuration lists **every** enabled feature, so the classifier already reserves math and diagram blocks; features without a chunk yet are skipped by the loader and still rendered by their legacy module. Delete `legacy/Modules/{Prism,Highlight,Clipboard}.php` and `views/assets/js.php`; delete `assets/vendor/{prism,highlight.js,clipboard}`.
5. Remaining legacy modules (KaTeX, MathJax, Mermaid, flowchart, sequence, emojify, TOC) ignore their `*_src` option and always use the local `assets/vendor` path. This is the whole CDN removal on the front end; MathJax therefore runs locally from this phase.
6. `md-style` edits of 6.1 (kb-btn gate F14, scoped selectors).
7. `Test_Golden_Frontend`: the assets snapshot adds a `modules` list (`wp_script_modules()->get_queue()` with each module's source) and a `<fixture>.config.json` (the loader configuration); entries come from a fixture map through `githuber_md_asset_entries`. `ASSET_PROFILES` gains `defaults`. The test also reads each module's source with `wp_script_modules()->get_registered()`. `get_queue()` exists from WordPress 6.9 and `get_registered()` from 7.0, so this suite (and `test-frontend-assets.php`, which uses both) runs on WordPress 7.0 or later only; 6.7 is covered by E2E (P5).
8. Fixture classic theme `tests/e2e/fixtures/themes/githuber-classic` (`index.php` with `post_class()` and `the_content()`, `style.css`, no jQuery), mounted into the `wordpress` and `cli` containers. `make test.e2e` runs the front-end spec once per theme (block default theme and the fixture theme).

Files touched: `package.json`, `package-lock.json`, `vite.config.js`, `resources/**`, `src/frontend/**`, `src/class-plugin.php`, `src/views/assets/css.php`, `src/legacy/Modules/**`, `assets/vendor/{prism,highlight.js,clipboard}` (deleted), `tests/**`, `Makefile`, `docker-compose.yml`, `.github/workflows/*`, `eslint.config.mjs`, `vitest.config.js`, `README.md` (development section).

Acceptance

- Golden `save/` and `display/` unchanged. Golden `assets/` rewritten once; the phase report explains the diff: Prism, highlight.js and clipboard handles and their footer scripts gone, the link-target footer script gone, CDN sources replaced by plugin URLs for the remaining legacy handles, one script module and its configuration added, `defaults` profile shows no module.
- A clean `npm ci` in a new `node` container succeeds from the committed lock file (the command and its last lines are in the phase report).
- `build/js/frontend-*.js` meets the 8 KiB budget (`tests/js/build-budget.test.js`).
- E2E, both themes, three runs each. The two `test.fail()` cases become ordinary passing tests: Mermaid renders without a syntax error (Prism no longer touches the block), and links open in a new tab on the block theme.
- New E2E "no request leaves the site", run as a visitor (logged out): collects every request of the kitchen-sink page and of an archive page and asserts all start with the base URL, with one exception (round 8): a URL the author wrote into the post, that is the `src` of an `img` or `iframe` element inside a content root, may point elsewhere. Everything the plugin, the theme or core adds must stay on the site (replaces relying on `route.abort()` alone). It also fails on a 404 from the plugin's URL space.
- New E2E "plain page": a post without code, math, diagrams or emoji downloads exactly one plugin script.
- New E2E "old post", code part: a post inserted with WP-CLI (`post_content` = the golden kitchen-sink HTML, no plugin meta) has highlighted PHP and Python blocks and copy buttons.
- New E2E on the classic fixture theme (no jQuery from the theme): code is highlighted and the copy button works; the page loads no jQuery unless the TOC module does (legacy until P2b).
- F14: `test-frontend-style.php` asserts the kb-btn rule is printed when `support_inline_code_keyboard_style = yes` and not for `post_link_target_attribute = _blank` alone, and that no rule in the output starts with a bare `h2` selector (the P1a snapshot of that file changes in these places only).
- Vitest: `classify`, `content-root` (roots and `legacyScope`), `link-target`, `highlight-themes` (table of 8.3), Prism theme map.
- Screenshot baselines: allowed to change for code blocks (highlight.js 11, Prism 1.30) and for MathJax blocks (now rendered, by the local legacy 2.7.7); policy in 11.4.
- `grep -rE "cdnjs|jsdelivr|cloudflare" src resources` finds nothing outside the settings field definitions in `src/legacy/Controllers/Setting.php`.

Risks

- Library bundling and installation (the spikes).
- A mixed page: new loader plus legacy modules. Mitigation: the classifier is the only code that assigns blocks, legacy modules keep selecting by the classes they always used, and the kitchen-sink E2E runs with all features on.
- The legacy editor preview still uses `assets/vendor` (F13); nothing in P2a or P2b may delete the folders listed for P4b.

### P2b — Math, diagrams, emoji, TOC on the loader

Scope

1. `resources/js/features/{katex,mathjax,mermaid,flowchart,sequence,sequence-globals,emoji,toc}.js`.
2. Delete the rest of `legacy/Modules/`, `assets/js/jquery.toc.min.js` (a copy stays as the test fixture `tests/js/fixtures/jquery.toc-0.0.6.min.js`), `assets/vendor/{emojify,bootstrap-toc}`. `Frontend\Assets` now prints nothing but the script module and `md-style`.
3. Per-feature screenshots (11.4).

Files touched: `resources/js/features/**`, `src/frontend/**`, `src/legacy/Modules/**` (deleted), `src/views/assets/css.php` (emoji rule), `assets/**` (partial delete), `tests/**`.

Acceptance

- Golden `save/` and `display/` unchanged. Golden `assets/` rewritten once more: all remaining plugin script and style handles and all footer inline scripts gone.
- E2E, both themes, three runs each: KaTeX block and inline, MathJax block and inline, Mermaid, flowchart, sequence render; task list and TOC tests pass on both themes; "old post" test extended to both math engines and all three diagram types; the page loads no jQuery on the fixture classic theme (F6).
- TOC on the block theme (round 9): `#md-post-toc` lists exactly the article's `h2`–`h6` headings with ids `toc-0`, `toc-1`, … in order; a heading inside a query loop on the same page ("More posts") has no `toc-` id and is not in the list. No comparison with the legacy output is made on this theme.
- TOC ids on the classic fixture theme (content inside `.post`), byte-identical: `toc.test.js` compares with the legacy library (6.6); the E2E fixture recorded at `p2a-done` on the classic theme (heading ids and TOC `href`s of the kitchen-sink post) equals what the new loader produces. A second E2E post with a non-ASCII heading id set in raw HTML and a deep link `#toc-1` asserts the id and the scroll target.
- TOC scope (round 2): on a page (`is_page()`) and on an archive, `#md-widget-toc` stays empty and the configuration has no `toc` key; on a single post both TOCs are filled.
- `[toc]` (decision C4): the kitchen-sink E2E asserts, on both themes and after the loader has finished, that the content still has exactly one `p` whose text is `[toc]`, that this paragraph has no child elements, and that `#md-post-toc` holds the generated list. A Vitest case asserts that a root containing `<p>[toc]</p>` is identical before and after `toc.js` runs, apart from heading ids. `grep -rn "\[toc\]" resources/js` finds nothing.
- Emoji: E2E asserts a shortcode in post content becomes `.githuber-md-emoji`, one inside `code` does not, and one in a comment does not (scope, round 2).
- Vitest: `toc`, `emoji`, `classify` unchanged and green.
- "No request leaves the site" and "plain page" tests of P2a still pass. The plain-page test now runs under the full `all-features` profile (in P2a it ran with `support_emojify` off because the legacy emojify script was still enqueued; round 8).
- `md-style` (round 8): the `test-frontend-style.php` fixtures change in this phase only for the MathJax and emoji rules described in 6.1; after the change no rule in the output starts with `.post ` without its `.githuber-md-content` counterpart, which the test asserts.
- Screenshot baselines: allowed to change for KaTeX, MathJax (2 → 3), Mermaid, flowchart, sequence, emoji, TOC; policy in 11.4. The phase report states the size and file count of `build/`.
- `grep -rE "cdnjs|jsdelivr|cloudflare|jQuery" src/frontend resources/js` finds nothing.

Risks

- Visual differences from the version jumps (MathJax 2→3, Mermaid 9→12, KaTeX 0.12→0.19, sequence 1→2). Mitigation: per-feature screenshots, review by eye (C1).
- Build size and file count (language chunks, Mermaid chunks, KaTeX fonts). Expected well under the 37 MB it replaces.

### P3a — Preview renderer, REST API, uploaders (PHP only)

Scope

1. `Post\Preview_Renderer` (5.3).
2. `rest/*`: preview, images, HTML → Markdown, per-post switch. `uploads/*` (7.7).
3. No JavaScript and no screen change. The legacy AJAX endpoints stay for the legacy editor.

Files touched: `src/post/class-preview-renderer.php`, `src/post/class-save-handler.php` (`convert()` becomes public and takes `$fetch_remote_images`, 5.3), `src/rest/**`, `src/uploads/**`, `src/class-plugin.php`, `tests/php/**`.

Acceptance

- Golden unchanged (all three folders). E2E (legacy editor) passes three times, screenshots untouched.
- Preview parity: for every profile × fixture, the stored HTML from `Preview_Renderer` equals `save/<profile>/<fixture>.html`; a row-by-row dump of `wp_posts` and `wp_postmeta` is identical before and after the call; no HTTP request is attempted (`pre_http_request` fails the test if called) even with `fetch_remote_image = yes`.
- Nonce and capability (5.3): every route's permission callback checks `edit_post` for the `post_id` of the request, never a role and never a capability without the post; a test iterates over the registered `githuber-md/v1` routes and fails if one has `__return_true` or no `post_id` argument. The nonce is core's `wp_rest`; no route defines a nonce of its own.
- As implemented (5.7): routes always registered; one off-case test per route proves 403 `githuber_md_feature_disabled` after a passed permission check; the matrix below runs with the options on.
- Permission matrix, each route, through `rest_do_request()`: logged out → 401; no nonce is covered by core and by one E2E in P3b; subscriber → 403; contributor on someone else's post → 403; contributor on their own post → preview 200, per-post switch 200, HTML → Markdown **403** (needs `publish_posts`), images **403** (needs `upload_files`); author on someone else's post → 403 on all; author on their own post → 200 on all; editor on any post → 200.
- Preview limit: a body over 1 MiB → 413 and the converter is not called; the filter changes the limit.
- HTTP guard: `uploads/*` makes every outbound call through `wp_remote_post()` / `wp_remote_get()` and never `curl_*` or `file_get_contents()` on a URL (`grep -rn "curl_\|file_get_contents( *\$url" src/uploads src/rest` finds nothing), so the suite-wide guard (11.1) sees it. A test proves the guard is effective for this code: an upload to a remote backend with no response registered makes the guard record an unexpected request (the test asserts the recorded entry and clears it, so the proof itself does not fail `tear_down`).
- Images: a text file named `.png`, a PHP file named `.png`, an SVG and a file over the upload limit are rejected before any backend is called; PNG, JPEG, GIF, WebP accepted; each remote backend through `pre_http_request` (success, HTTP error, malformed body, and that `sslverify` is not disabled); the fallback table of 7.7; API keys never appear in a response.
- Security suite: `test-security.php` gains a data-provider pass that sends each vector through `Preview_Renderer` as an author and asserts the same "no script" conditions on the returned HTML.

Risks: preview drifting from save. Mitigation: one shared conversion method and the parity test.

### P3b — CodeMirror 6 editor behind a setting

Scope

0. Fixes carried over from the P3a review (round 12), verified in the P3b review:
   - D1: `/html-to-markdown` limits `html` to 1 MiB (`strlen`), filter `githuber_md_html_max_bytes`, 413 `githuber_md_html_too_large` before the converter runs; test for the limit and the filter.
   - D2: tests for two untested paths: the `proper_filename` rename on the no-attachment path (`is_image_paste_media_library = no`, a file whose extension does not match its content), and the sm.ms file-name sanitiser (a name with quotes and CR/LF).
   - D3: `wp_handle_upload()` failures are client errors: 400 (for example a name WordPress cannot move), 413 for size; 500 stays for real server errors. Test with a 400-character name.
   - D4: `Media_Library_Uploader` uses `wp_handle_mock_upload` only when `DIR_TESTDATA` **and** `WP_TESTS_DOMAIN` are defined (or through a test-only filter), so a production define of one constant cannot skip `is_uploaded_file()`.
1. `admin/class-editor-screen.php`; option `editor_engine` with a select on the legacy settings page ("Editor.md" / "CodeMirror 6 (beta)"); when `cm6`, the legacy editor assets are not enqueued.
2. `resources/js/editor/*` except the P4b items (render cache, conversion notice); `resources/css/editor.css`, `preview.css`.
3. Translation pipeline (`make i18n`, 7.8) with the English POT; catalogues are filled in P4b.
4. E2E adapter `cm6`; `make test.e2e` runs the suite for `legacy` and for `cm6`.

Files touched: `src/admin/class-editor-screen.php`, `src/class-plugin.php`, `src/legacy/Controllers/Setting.php` (one field), `resources/js/editor/**`, `resources/css/**`, `bin/build-js-translations.mjs`, `languages/*.pot`, `tests/**`, `Makefile`, `package.json`.

Acceptance

- Golden unchanged (all three folders).
- Vitest: `mediaHtmlToMarkdown` passes every case in `media-insert-cases.js` plus the mode-reset and ignore cases of the legacy test; textarea bridge; commands (toggle on and off, multi-line, empty selection); scroll interpolation; upload placeholder replace and failure.
- E2E with `E2E_EDITOR=cm6`: `editor-save.spec.js` and `frontend.spec.js` pass unchanged, three runs. New `editor-cm6.spec.js`: typing with the keyboard reaches `#content`; a broken diagram in the preview is visibly marked (`.githuber-md-preview .githuber-md-error` has a computed outline or border and a non-empty `::before`/`::after` label or `title`, defined in `preview.css`) while a valid diagram next to it is drawn (carry-over N2 of P2b); toolbar bold and Mod-b; split preview shows server-rendered HTML with a rendered diagram; pasting a PNG inserts an uploaded image; media modal insert in Markdown and HTML mode; per-post switch; HTML → Markdown; fullscreen on and off; a REST call without the nonce header is refused; with autosave on (`disable_autosave = no` and `html_to_markdown = no`, set for that test and restored after) the heartbeat autosave stores Markdown and HTML correctly; with the default profile the `autosave` script is absent from the edit screen; no request leaves the site while editing (cm6 only, invariant 4).
- The inline configuration is valid JSON and a post title or option value containing `</script>` does not break the page (PHPUnit on the printed tag).
- E2E with `E2E_EDITOR=legacy` still passes (without the external-request check).

Risks

- Autosave and "unsaved changes" depending on textarea events. Mitigation: the E2E autosave test.
- Other plugins that expect TinyMCE or Quicktags on `#content`. Mitigation: `send_to_editor` bridge; documented in the readme.

### P4a — Settings page

Scope

0. Fixes carried over from the P3b review (round 14), verified in the P4a review:
   - D1: preview safety for a user without `unfiltered_html`. An author-role user is created in `bin/e2e-fixtures.php`; an E2E test logs in as that author, types Markdown with script-bearing HTML (`<img src=x onerror=…>`, `<script>`, a `javascript:` link) into the CM6 editor and asserts that no handler runs in the preview and no such attribute is in the pane. A Vitest for `createPreview` documents the contract: the pane's content is exactly the `html` of the response, set through `innerHTML`, with no client-side sanitising (the server is the sanitiser).
   - D2: headings are not underlined in the editor. The light theme uses its own `HighlightStyle`: `defaultHighlightStyle`'s rules, with `tags.heading` bold and without `textDecoration`.
   - D3: `.githuber-md-preview .githuber-md-error` in `preview.css`: `text-align: left`, `white-space: pre-wrap`, and the warning label placed in the block's top padding (no empty strip above the source).
   - D4: unit tests for the `api.js` wrappers: each calls `apiFetch` with the namespaced path (`/githuber-md/v1/preview`, `/images`, `/html-to-markdown`, `/posts/<id>/markdown`), `method: 'POST'`, the post ID, and, for the preview, the abort signal.
   - `make i18n` is deterministic: running it on a clean tree leaves `languages/*.pot` and the JSON files identical to the committed ones, ignoring the `POT-Creation-Date` line. A check for that is part of the acceptance.
1. `Settings::schema()` (does not exist yet at `p3b-done`; `Settings` has only `get()`, `is_yes()`, `is_not_no()`); `admin/class-settings-page.php` on the WordPress Settings API: `add_options_page()` with capability `manage_options` and the **same page slug `githuber-md`** (`options-general.php?page=githuber-md`), one `register_setting()` per option group with the sanitiser of 8.1, forms posting to `options.php` with `settings_fields()` (core's nonce and capability check), fields rendered with escaped output. Four tabs plus "About". The class also takes over what the legacy controller does besides the form: the "Settings" link in the plugin's action links and the two links in the plugin row meta. The `wsa_form_top_*` / `wsa_form_bottom_*` actions of the bundled Settings API class disappear with it (they were never documented). `Admin::register_legacy_controllers()` is the only caller of `Controller\Setting` at `p3b-done`; that line becomes the registration of `Settings_Page`.
   - Schema content: every **kept** key of 8.2 with its group, type, UI default and allowed values, taken from the field list in `legacy/Controllers/Setting.php`. `editor_engine` (`githuber_markdown`, `legacy` or `cm6`, UI default `legacy`) is in the schema and on the page until P4b; at `p3b-done` it lives as a select in the legacy controller and is read by `Editor_Screen::is_selected()` and `Admin::cm6()`.
   - Removed keys (8.2) are not in the schema, so the sanitiser drops them from P4a on. The legacy editor, still present until P4b, then falls back to its own defaults for `editor_spell_check_lang`, `editor_toolbar_theme`, `editor_html_decode` and `keyword_suggestion_tool` after an administrator saves the Markdown tab. That is accepted: nothing is released between P4a and P4b. `editor_editor_theme` keeps accepting the legacy theme names (8.3) so a stored value is not rewritten by a save of an untouched field.
   - `register_setting()`'s sanitiser runs on every `update_option()` of the group once the setting is registered (`sanitize_option_<name>`), not only on a form post. It is registered on `admin_init` only. Activation defaults, `bin/apply-profile.php` and the `wp option patch` calls of `make test.e2e` run in WP-CLI or before `admin_init` and are not sanitised; PHPUnit tests that want the sanitiser call the registration themselves.
   - `enable_markdown_for_post_types` exists in two stored shapes and both must keep working: a list `array( 'post', 'page' )` (activation defaults, golden profiles) and a keyed array `array( 'post' => 'post', 'page' => 'page' )` (what the multi-check field has always saved). `Admin::supported_post_types()` reads the values of either. The new page checks the boxes from the values and saves the keyed shape, as today; keys and values go through `sanitize_key()`.
   - As built, the sanitiser keeps only the keys a submission contains and fills in no defaults (round 15; 8.1), so keys the form does not send keep their "unset" meaning of F3.
2. `resources/js/admin/settings.js` (child rows show and hide; no jQuery, no prettify) importing `resources/css/settings.css`; built as the third Vite build `settings` and enqueued only on the settings page. The site-wide `assets/css/admin-style.css` (7 KB, enqueued on every admin screen by `Admin::enqueue_admin_style()`; it also styles the meta-box switch `.wpmd`) is **not** touched in P4a: its settings-page rules are copied into `settings.css`, and the file itself is deleted in P4b, when the meta-box rules move into `editor.css`. There is no separate `admin` entry.
3. Delete `legacy/Controllers/Setting.php`, `legacy/wp_utilities/class-settings-api.php` and its line in `legacy/autoload.php`, `legacy/Views/setting/*`, `legacy/Views/example/*`, `assets/js/githuber-md-setting-api.js`. Checked at `p3b-done`: nothing outside these files references them except `Admin::register_legacy_controllers()` (item 1) and the autoload map. `Editor_Screen`, the REST controllers, the E2E helpers and the Makefile do not; the E2E run sets options with WP-CLI (7.9). The Settings API class enqueues `assets/vendor/editor.md/lib/prettify.min.js`; that request ends here, the vendor file itself goes in P4b. `legacy/Views/metabox/*` and `legacy/helpers.php` stay (the keyword tool uses them) until P4b.

Files touched: `src/class-settings.php`, `src/admin/class-settings-page.php`, `src/admin/class-admin.php`, `src/views/settings/**`, `src/legacy/**` (partial delete), `resources/js/admin/**`, `resources/css/settings.css`, `resources/js/editor/**` and `resources/css/preview.css` (item 0), `vite.config.js`, `package.json` (third build), `bin/e2e-fixtures.php`, `assets/js/githuber-md-setting-api.js` (deleted), `tests/**`.

Acceptance

- Golden unchanged.
- Item 0: the five carried-over fixes each have the test named there; the i18n check passes.
- The settings page is still at `options-general.php?page=githuber-md`; the plugin's "Settings" action link and row-meta links are present (PHPUnit).
- `build/entries.php` lists `frontend`, `editor`, `settings`; the loader budget test is unchanged and green.
- PHPUnit settings: saving each tab keeps kept keys, drops removed and unknown keys, rejects values outside a select's list; `chevereto_api_url` is stored through `esc_url_raw`; a user without `manage_options` cannot open the page and cannot save through `options.php`; a database with every 1.17.0 key (including all `*_src`, `editor_spell_check_lang`, `keyword_suggestion_tool`) boots without notices and the front-end configuration contains no URL from another host; the unset meanings of F3 still hold (the `fresh-install` golden profile); `enable_markdown_for_post_types` round-trips in both stored shapes (list from activation, keyed array from the old page).
- E2E settings spec, both editor engines untouched: toggle a module, save, reload, value kept; child rows show and hide; no request leaves the site on the settings page.
- `test-autosave-switch.php` unchanged and green.

Risks: the rewrite changing stored shapes. Mitigation: round-trip test with a 1.17.0 options fixture.

### P4b — Switch to CodeMirror 6 only, delete the legacy editor, storage fixes

Written against the code at checkpoint `p4a-done`. The items are in implementation order; each is small enough to verify before the next. Golden `save/`, `display/` and `assets/` must be byte-identical at the end; `make test.golden.update` is not run.

**What "switching the default" means, and why old posts are safe.** There is no default to migrate: `editor_engine` is removed, not changed. After P4b every install uses the CodeMirror 6 editor, including installs that never stored `editor_engine` and installs that stored `legacy`. Nothing is written to the database on upgrade; a stored `editor_engine` is simply never read again and disappears the next time an administrator saves the Markdown tab (it is no longer in the schema). No setting brings Editor.md back, because the files are gone.

The editor is only the thing that fills `textarea#content`. What is stored comes from the PHP save path, which P4b does not touch except for items 5 and 6, and those apply only to posts the user has explicitly switched to the rich editor or that are not Markdown yet. The guarantees are tests that already exist and must stay green without edits: the golden `save/` suite (every fixture × profile through the real save hooks), the golden `display/` suite, and `editor-save.spec.js`, which types each fixture into the editor in a browser, saves, and compares the stored HTML, the Markdown the editor gets back and an unchanged re-save with the `all-features-crlf` snapshots. That spec has passed with `E2E_EDITOR=cm6` since P3b. An old post opened in the new editor shows its stored Markdown (`Edit_Handler`, unchanged) and an unchanged Update stores what the golden `.resave.html` says.

Scope, in order

0. **Carry-over (round 17).** `Settings::sanitize_field()`, type `post_types`: `attachment` is not accepted, although it has `show_ui`, because the page never offers it; a stored `attachment` is dropped on the next save too (it is the one exception to "already stored names are kept"). Test: a submission with `attachment` stores without it; a stored value containing it loses it on save; other stored-but-unregistered types are still kept.

1. **CM6 is the only editor.**
   - `Settings::schema()`: remove `editor_engine`. `Settings_Page`: remove its field.
   - `Admin`: delete `cm6()` and every branch on it; delete `register_legacy_controllers()`'s `ImagePaste` line and `register_legacy_editor_tools()`. `Settings_Page` is registered directly in `register()`. `Media_Insert_Field` is always registered (the "Code type" field, 7.7; the `editor_html_decode` condition goes).
   - `Admin::register_editor_screen()`: always register `Editor_Screen`; remove the `EditorMd` instance and the `wp_ajax_githuber_markdown_this_post` action; the meta-box registration for the switch stays as it is.
   - `Editor_Screen`: delete `is_selected()`, `dequeue_legacy()` and its hook; the class comment no longer mentions the engine.
   - `Admin::register_html_to_markdown()` becomes two independent parts, because it carries the autosave rule: (a) the meta box is added when `current_user_can( 'publish_posts' )` (the cm6 rule of today); (b) **autosave rule 2 stays exactly**: `add_action( 'admin_enqueue_scripts', array( $this, 'dequeue_autosave' ), 100 )` under the same conditions as today, that is `html_to_markdown = yes` (checked by the caller as now), `reached_markdown_branch`, and `user_has_tool_role()`. `TOOL_ROLES` and `user_has_tool_role()` therefore stay, for rule 2 and for the remote-image meta box. `test-autosave-switch.php` must pass unchanged.
   - Keyword suggestion and spell-check dictionary: nothing replaces them (9.3, 9.4).

2. **Rewrite the remote image fetch** (9.6) before deleting the legacy tree, since `Converter` and `Save_Handler` call the legacy class.
   - New `src/post/class-remote-images.php`, `Githuber\Post\Remote_Images`, an instance (no static state): `localize( string $html, int $post_id ): array` returns `array( 'html' => …, 'replacements' => array( $remote_url => $local_url ) )`.
   - For each `<img src>` whose host is not the site's: `wp_safe_remote_get()` (30 s timeout, redirects limited, `reject_unsafe_urls`), body size at most `wp_max_upload_size()`, written to a temporary file, type from `wp_check_filetype_and_ext()` and `wp_getimagesize()` restricted to PNG, JPEG, GIF, WebP (this fixes `image/jepg`), then moved into the uploads directory of the current month as `post-<id>-<uniqid>.<ext>`, the 1.x name pattern, without creating an attachment, as 1.x. A URL is replaced **only** when its download succeeded (1.x reused the previous image's URL after a failure). No `curl_*`, no `getimagesize()` on a URL.
   - `Converter::to_html()` receives the `Remote_Images` collaborator through the constructor and returns the replacements to `Save_Handler::convert()` through a getter on the converter for the last conversion (`last_image_replacements()`), which `convert()` applies to `post_content_filtered` as today. No hook or post write is added inside `to_html()` or `Remote_Images`, so the three-point argument of 4.1.2, item 5 still holds; `Remote_Images` calls only the HTTP API and the filesystem. State this in the class comment.
   - The post ID comes from `Save_Handler` (`$postarr['ID']`), not from `githuber_get_current_post_id()`.
   - `Preview_Renderer` keeps passing `fetch_remote_images => false`.

3. **Delete the legacy code and assets.** See the deletion list below. In the same step: `githuber-md.php` drops the two `require_once` lines for `src/legacy/`; `phpcs.xml` drops the `src/legacy` exclusion, its comment, and `make lint.legacy` goes from the `Makefile`; `eslint.config.mjs` drops the `assets/**` ignore and its comment; `src/class-autoloader.php` drops the sentence about the legacy loader.

4. **Admin stylesheet.** `assets/css/admin-style.css` is still used at `p4a-done`: `Admin::enqueue_admin_style()` loads it on every admin screen, and it styles the meta-box title icon (`.bg-icon-md`, a `data:` image), the meta-box switch (`.wpmd`), `.p-r`, and things that no longer exist (`.CodeMirror`, `.githuber-md-keyword`, `.githuber-md-info-bar`, `.example-tag`, `.g-tab-title`, `.plugins_page_githuber-md`, `.nav-tab-active`, `.wrap`, `.metabox-prefs`; the settings page has had its own copy in `settings.css` since P4a). Move the three live rule groups into `resources/css/editor.css`, scoped to the edit screen's meta boxes (`#markdown_this_post_meta_box`, `#html2markdown_meta_box`, `#remote_image_meta_box`), then delete the file and `enqueue_admin_style()`. This is safe because the editor entry is enqueued on exactly the screens where those boxes exist: when the Markdown editor is active, and in switch-only mode when only the switch box is shown (7.1). Visible change: the plugin no longer adds a stylesheet to every admin screen.

5. **A2, per-post save decision** (5.6, as ruled in round 3). `Post_Meta::is_markdown_active()`; `Editor_Switch::decide()` uses it for the editor choice while `reached_markdown_branch` keeps its own derivation (the class comment already says so); the request post ID for the fast path is also read from `$_POST['data']['wp_autosave']['post_id']`; `Save_Handler::filter_post_data()` asks the predicate first and takes the bail-out branch when it is false; `Edit_Handler` returns Markdown only when the predicate is true.

6. **A1, stale Markdown** (5.5, 5.6). On the bail-out of item 5, when the post has the Markdown flag **and** its per-post value is an explicit `no`: `post_content_filtered` is emptied in the returned data and `_is_githuber_markdown` is deleted after the insert. Older revisions are not touched. The switch's confirmation text says that saving from the rich editor replaces the Markdown source.

7. **Uninstall** (8.4). Add `_is_githuber_mathjax` to the meta keys; remove the `user_can_richedit` filter line. `test_known_bug_uninstall_keeps_mathjax_meta` becomes `test_uninstall_removes_mathjax_meta`.

8. **Editor additions deferred from P3b.** Preview render cache (7.6). "Convert to Markdown" notice (5.5): shown when the editor opens a post that has content, no Markdown flag, and whose content starts with an HTML tag; the button calls the same REST route as the meta box and needs `htmlToMarkdown` in the configuration.

9. **Translations.** At `p4a-done` the POT has 206 entries and each of `zh_TW` and `zh_CN` has 188, with about 20 untranslated; strings removed with the legacy code and strings added in this phase change those numbers. After items 1–8: `make i18n`; translate **every** entry of the POT in `languages/wp-githuber-md-zh_TW.po` and `-zh_CN.po` (Taiwan and mainland usage respectively, not a script conversion of one into the other); compile the `.mo` files; regenerate `wp-githuber-md-<locale>-githuber-md-editor.json`. The settings script has no strings of its own unless this phase adds some; if it does, `bin/build-js-translations.mjs` gains a second handle (`githuber-md-settings`) and `Settings_Page` calls `wp_set_script_translations()`. The revisions-screen label "Markdown content" (4.1.3) is in the POT through `make i18n` here; nothing is left for P5 on that.

10. **Tests and tooling that only existed for the legacy editor** (decision A5). Delete `tests/js/legacy-media-insert.test.js`; `tests/e2e/utils/editor.js` keeps only the cm6 adapter and no longer reads `E2E_EDITOR`; `Makefile`: `test.e2e` runs once per theme, without the `EDITOR` loop and without `wp option patch insert … editor_engine`; the `support_image_paste` switch for the paste test stays, followed by re-applying the profile. The request collector (11.3) is on for every spec. `.github/workflows/tests.yml` follows the Makefile.

Planned test conversions (the only edits allowed to existing tests besides call sites)

| Test | Change |
|---|---|
| `test-editor-decision.php`: `test_known_bug_heartbeat_autosave_converts_rich_post`, `test_known_bug_richeditor_by_default_post_is_converted_on_save` | become `test_heartbeat_autosave_keeps_rich_post`, `test_richeditor_by_default_post_is_not_converted` (A2) |
| `test-uninstall.php`: `test_known_bug_uninstall_keeps_mathjax_meta` | becomes `test_uninstall_removes_mathjax_meta` |
| `test-ajax-security.php` | deleted with the two AJAX endpoints; its cases are covered by the REST permission matrix of P3a. The phase report maps each deleted test to the REST test that replaces it |
| `test-rest-routes.php`: `test_html_to_markdown_backslashes_match_legacy_and_quotes_survive` | the comparison with the legacy endpoint is removed with that endpoint; the test keeps the REST half with fixed expected strings (equal backslash counts, quotes kept) and is renamed `test_html_to_markdown_keeps_backslashes_and_quotes` |
| `test-editor-screen.php`: `test_legacy_engine_keeps_the_legacy_editor`, `test_cm6_loads_the_editor_and_nothing_of_the_legacy_editor` | the first is deleted; the second becomes `test_edit_screen_loads_the_editor` and also runs with a stored `editor_engine = legacy` and with none, asserting the same result |
| `test-settings-page.php` | cases about the `editor_engine` field are removed; `test_legacy_database_boots_without_notices` gains `editor_engine` among the stored 1.x-era keys that are ignored and dropped on save |
| `class-githuber-test-case.php` | only the comment of the HTTP guard that mentions the legacy `curl_*` code is updated |
| `tests/js/editor/media-insert.test.js` and the shared cases file | unchanged |

Deletion list (everything must be gone at the end; nothing else under these paths survives)

| Path | Note |
|---|---|
| `src/legacy/` whole directory: `autoload.php`, `helpers.php`, `Controllers/{ControllerAbstract,EditorMd,FetchRemoteImage,HtmlToMarkdown,ImagePaste,KeywordSuggestion,SpellCheck}.php`, `Views/metabox/keyword-suggestion-tool.php` | with it the AJAX actions `githuber_markdown_this_post`, `githuber_html2markdown` (and its quote-deleting `filter_wordpress_html()`), `githuber_image_paste`, `githuber_keyword_suggestion`, and the global functions `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()`, `githuber_load_view()` |
| `assets/vendor/` whole directory: `editor.md`, `inline-attachment`, `katex`, `mathjax`, `mermaid`, `flowchart`, `raphael`, `underscore`, `js-sequence-diagrams`, `index.html` | 26 MB |
| `assets/js/` whole directory: `githuber-md.js`, `githuber-md-h2m.js`, `githuber-md-mpp.js`, `githuber-md-ks.js` | |
| `assets/css/` whole directory: `admin-style.css` (after item 4), `githuber-md.css`, `markdown-theme-github.css`, `index.html` | the last two stylesheets are referenced nowhere |
| `assets/scss/` whole directory | sources of the above |
| `tests/js/legacy-media-insert.test.js` | A5 |
| `tests/php/integration/test-ajax-security.php` | see conversions |

`githuber_get_option()` (in `src/functions.php`) stays. The four removed helper functions were global and undocumented; a theme or snippet calling them would break. That is accepted for a major version and is named in the P5 upgrade notice.

Goldens

| Folder | Expected change |
|---|---|
| `save/` | none. Items 5 and 6 act only on posts with a per-post `no`, on posts that are not Markdown under `richeditor_by_default = yes`, and on requests the profiles do not produce; item 2 runs only with the request checkbox |
| `display/` | none |
| `assets/` | none: the front end was finished in P2b and P4b removes only admin code |
| E2E screenshots | front-end baselines: none. Editor and settings baselines may change only for the "Convert to Markdown" notice, the meta-box styling move of item 4 and the removed `editor_engine` field; each changed image is listed in the phase report |
| `tests/php/fixtures/md-style/*` | none |

Acceptance gates

- `make lint` with no exclusion left except the parser naming rule; `grep -c legacy phpcs.xml eslint.config.mjs` is 0.
- `make test.php`, `make test.js`, `make test.e2e` green; E2E five consecutive runs (round 16 rule), both themes.
- `git diff p4a-done p4b-done -- tests/golden` is empty.
- Files: `src/legacy`, `assets/vendor`, `assets/js`, `assets/css`, `assets/scss` do not exist; `ls assets` prints `images` only.
- `grep -rniE "editormd|editor\.md|inline-attachment|spellcheck-dictionaries|maxcdn|suggestqueries|curl_|editor_engine|Githuber\\\\Controller|githuber_load_view|githuber_get_current_post|admin-style" src resources githuber-md.php uninstall.php` finds nothing.
- `grep -rn "wp_ajax_" src` finds nothing: the plugin has no admin-ajax endpoint left.
- Item 0: the three post-type cases.
- Item 1: `test-editor-screen.php` as converted; `test-autosave-switch.php` and `test-meta-boxes.php` **unchanged** and green; a PHPUnit test that the "Code type" field is present with `editor_html_decode` unset.
- Item 2, `test-remote-images.php`, all through `pre_http_request` (the suite-wide guard, 11.1): PNG, JPEG, GIF and WebP are saved with the right extension and the URL is replaced in HTML and in Markdown; a failed download, a non-image body, an oversized body and a URL resolving to a private address each leave **that** URL unchanged while a later image in the same post is still replaced; an image on the site's own host is not requested; a URL with no registered response is recorded by the guard as an unexpected request (asserted and cleared) and left unchanged; without the request checkbox no request is made; the preview never requests.
- Items 5 and 6: cases (a)–(j) of the earlier list, kept here: (a) heartbeat autosave of a rich post stores it unconverted; (b) the same for a normal save under `richeditor_by_default = yes` with an empty per-post value and no flag; (c) quick edit of a Markdown post keeps the Markdown, of a rich post stores the HTML as sent; (d) bulk edit keeps the Markdown; (e) an autosave revision of a Markdown post is converted, of a rich post is not; (f) a rich post with a fenced block containing `&lt;` saved through the fast path is stored byte-identical; (g) the issue #89 tests unchanged and green; (h) the truth table of `Post_Meta::is_markdown_active()` over flag × per-post value × `richeditor_by_default`; (i) `test_flagged_post_stays_markdown_under_richeditor_by_default`, also for the Jetpack flag; (j) `test_a1_save_keeps_markdown_in_revision`; plus `test_rich_editor_save_clears_stale_markdown`. `test-autosave-switch.php` gains the admin-ajax shape with `wp_autosave.post_id`, same outcomes.
- Item 7: uninstall with and without `clear_all_settings`; MathJax meta removed.
- Item 8: Vitest for the render cache (an unchanged diagram node is reused, a changed one is redrawn) and E2E for the notice (shown for an HTML post, converts, not shown for a Markdown post or an empty post).
- Item 9: `bin/check-i18n.mjs` passes (regenerated POT and JSON equal the committed files, ignoring `POT-Creation-Date`); a Node or PHPUnit check that both `.po` files have a non-empty `msgstr` for every `msgid` of the POT, no fuzzy entries, and the same placeholders (`%s`, `%1$s`) as the source; E2E with the site language `zh_TW` shows a translated toolbar label and a translated settings field.
- E2E: the whole suite on the single engine; "no request leaves the site" on the edit screen (gravatar exception only) and on the settings page; no 404 from the plugin's URL space; no page error while typing an incomplete `flow` block (F13).
- Size: the phase report gives `du -sh` of the plugin without `node_modules`, `vendor` dev packages and `tests`, before and after.

Risks

- Autosave rule 2 lost while untangling it from the legacy HTML → Markdown controller. Mitigation: `test-autosave-switch.php` unchanged.
- A vendor or asset file still referenced. Mitigation: the greps and the 404 assertion of the request collector.
- Item 2 changing saves that do not ask for remote images. Mitigation: golden `save/` unchanged; the collaborator is only called when `fetch_remote_images` is true.
- Item 5 changing what golden profiles save. Mitigation: golden `save/` unchanged, and the truth table test.

For P5, not P4b

- `README.md` / `README.txt`: features, upgrade notice (now including the removed global helper functions, the keyword tool, the trimmed About tab, and the site-wide admin stylesheet being gone), changelog, new screenshots; `.distignore` and release workflow dry run; version 2.0.0.
- Deciding which files in `assets/images/` are still needed (demo GIFs, theme screenshot, `donate_qr.png`, logos) now that the About tab is trimmed: an author-content decision that goes with the readme screenshots. *Done after release review:* the unreferenced files were deleted; `assets/images/` keeps `icon.svg` (the plugin mark, the only image the plugin uses) and the README images, which `.distignore` keeps out of the zip.
- `modulepreload` hints from post meta, accessibility pass, PHP 7.4 / WordPress 6.7 matrix, multisite smoke test.
- Translations of anything P5 itself adds or rewords; P4b leaves the catalogues complete for the strings that exist at `p4b-done`.

### P4b as built (checkpoint `p4b-done`)

The brief above was implemented in its order; rounds 18–20 record the rulings. What exists now, where it differs from or adds to the brief:

- **One editor.** `editor_engine` is gone from the schema, the page and the code; `Editor_Screen` is registered for every Markdown edit screen. Nothing is written on upgrade.
- **`Post\Remote_Images`** (`localize( string $html, int $post_id ): array`). Each remote `<img src>` is checked with `wp_http_validate_url()` before any request, then fetched with `wp_safe_remote_get()` (`timeout` 30, `redirection` 3, `limit_response_size` = upload limit + 1), accepted only with status 200 and a body within `wp_max_upload_size()`, type-checked, and stored as `post-<id>-<hex>.<ext>` in the uploads folder. A URL is replaced only when its own download succeeded.
- **Fast path for rich posts** (5.6). `Editor_Switch::saved_post_id()` names the post a request saves (including the heartbeat's `wp_autosave.post_id`). When that post is not Markdown-active, `Admin::register_markdown()` does not register the Markdown hooks at all and calls `Markdown_Hooks::register_rich_save( $post_id )` instead. That method does nothing unless the post's per-post value is an explicit `no` **and** it still has the Markdown flag; then it adds only `Save_Handler::clear_stale_markdown()` on `wp_insert_post_data` and `mark_saved_post()` on `wp_insert_post` (decision A1). So a rich post's content never passes `preserve_code_blocks()`.
- **Deprecated shims** (round 18). The four old global helpers were not dropped: `src/deprecated.php` keeps `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` and `githuber_load_view()`, each calling `_deprecated_function( __FUNCTION__, '2.0.0', … )`; the first three delegate to core, `githuber_load_view()` returns an empty string. `test-deprecated.php` pins them. They are removed in a later major version.
- **No admin-ajax.** The plugin registers no `wp_ajax_*` action; everything goes through `githuber-md/v1` (5.7).
- **Deleted:** `src/legacy/`, `assets/vendor/`, `assets/js/`, `assets/css/`, `assets/scss/`, the legacy tests. `assets/` holds `images/` only. The package went from 52 MB to 28 MB.
- **Translations.** POT, `zh_TW` and `zh_CN` each have 199 entries, with `.mo` files and the editor's JSON files; `tests/js/translations.test.js` checks completeness and placeholders, `tests/e2e/i18n.spec.js` checks a translated screen.
- **E2E request check.** `tests/e2e/utils/test.js` exports the `test` every spec imports: it collects all requests and fails on one to another host or a 404 from the plugin. Accepted trade-off (round 20): a request for an `img` or `iframe` is allowed when its URL appears as a `src=` attribute in a response the site served (plain, HTML-escaped or inside JSON), which is how author-written embeds are told apart from anything the plugin adds.
- A word count of 0 in an editor screenshot is core's debounce, not a defect (round 20).

### P5 — Hardening, documentation, release 2.0.0

Written against the code at checkpoint `p4b-done`. Items are in order. Golden `save/`, `display/`, `assets/` and the front-end screenshots do not change in this phase.

Facts at `p4b-done` that this brief relies on: `githuber-md.php` and `README.txt` already say `Requires at least: 6.7` and `Requires PHP: 7.4`; the version is `1.17.0` in four places (plugin header, `GITHUBER_PLUGIN_VERSION`, `README.txt` "Stable tag", the POT's `Project-Id-Version`); `README.txt` says `Tested up to: 6.2.2` and has an empty-ish "Upgrade Notice"; `.distignore` exists; there is no `make dist`; the release workflow copies `assets build languages src vendor` by hand; the tools image is `php:8.3-cli`, the site image `wordpress:php8.3-apache`; `composer.json` pins the WordPress test libraries at 7.1.3; no `modulepreload` code and no axe dependency exist.

0. **Carry-over (round 20): prove the private-address protection of `Remote_Images` by behaviour.**
   - Delete `test_no_raw_network_calls` (it reads the source file).
   - Why a naive test is not enough: core's `wp_safe_remote_get()` only forces the request argument `reject_unsafe_urls => true`; that argument makes `WP_Http` validate the URL and register `WP_Http::validate_redirects()` on every redirect. `Remote_Images::copy()` also passes `'reject_unsafe_urls' => true` itself, so today swapping the function for `wp_remote_get()` changes nothing and no test could notice. Therefore: **remove that explicit argument** (one line), so the protection rests on `wp_safe_remote_get()` alone, as its class comment says.
   - `test_request_rejects_unsafe_urls`: a `pre_http_request` filter captures the arguments of the image request; assert `reject_unsafe_urls` is `true` and `redirection` is at most 3. With `wp_remote_get()` the value is `false` and the test fails.
   - `test_redirect_to_private_address_is_refused`: for `http://127.0.0.1/a.png`, `http://10.0.0.5/a.png`, `http://192.168.1.1/a.png`, `http://localhost/a.png`: (a) as the image URL itself, no request is attempted and the URL is left unchanged (exists; keep); (b) as a redirect target: the test answers the first request through `pre_http_request` with a 302 to the private URL and asserts that the image is not stored and the URL is unchanged, and it asserts directly that `WP_Http::validate_redirects( <private URL> )` throws, which is the mechanism `reject_unsafe_urls` switches on. (A filter-answered response is not followed by the transport, so (b) pins the two halves separately: our request asks for the protection, and the protection refuses these targets. A real redirect needs a second HTTP server; if the implementer can serve one from the `wordpress` container reachable by the `php` service, a third, end-to-end case is welcome but not required.)

1. **Version 2.0.0, everywhere it lives.** Plugin header `Version`, `GITHUBER_PLUGIN_VERSION`, `README.txt` `Stable tag`, the POT's `Project-Id-Version` (through `make i18n`, not by hand), `package.json` gains `"version": "2.0.0"` (it has none; informational). `composer.json` has no version field and gets none. A PHPUnit test asserts header, constant and `Stable tag` agree, so the release workflow's own check cannot fail first on a tag. The comment in `class-converter.php` that mentions 1.17.0 is history and stays.

2. **`README.txt` and `README.md`.**
   - Header: `Requires at least: 6.7`, `Requires PHP: 7.4`, `Tested up to:` the WordPress version of the dev site (7.1 at the time of writing; the major.minor only), `Stable tag: 2.0.0`.
   - Description, features, FAQ, installation rewritten for 2.0: CodeMirror 6 editor, server-rendered preview, no external requests, settings page, REST API. Remove claims that are no longer true (Editor.md, CDN choice, keyword tool, spell-check dictionaries, emojify images).
   - "Screenshots" section and captions must match the files that exist; item 6 decides about new images.
   - Changelog entry `= 2.0.0 =`.
   - `== Upgrade Notice ==` `= 2.0.0 =`: one short paragraph (WordPress.org shows about 300 characters) that says: major rewrite, needs WordPress 6.7 and PHP 7.4, existing posts are unchanged, see the changelog for what looks different. The full list goes into the changelog entry and into `README.md` under "Upgrading from 1.x", and must contain **every** line below.

   | Area | What a 1.x user will notice |
   |---|---|
   | Requirements | WordPress 6.7 and PHP 7.4 or later; on older versions the plugin shows a notice and does nothing (published posts still display) |
   | Posts | Stored posts are not changed by the upgrade; Markdown and HTML are stored as before |
   | Editor | CodeMirror 6 replaces Editor.md; there is no setting to go back (`editor_engine` existed only during development) |
   | Editor tools removed | Spell-check dictionaries (the browser's spell check is used), keyword suggestion tool, Editor.md themes (now light or dark), toolbar theme, "HTML decode" option, date/time, HTML entities, reference-link and emoji-picker buttons; Ctrl/Cmd-K is now "link" |
   | Preview | Rendered by the server, equal to the saved post; `[toc]` is shown literally, as on the site; an embed that was never displayed shows as a link until the post has been viewed |
   | No CDN | Every library is bundled; the `cdnjs` / `jsDelivr` choices are gone and stored values are ignored; nothing is loaded from another site, in the editor or on the front end |
   | Loading | One small script on the front end; libraries load only on pages that need them; posts saved before a module was enabled now get it without a re-save; archive pages render every post's blocks |
   | Highlighting | Prism 1.30 and highlight.js 11 (new class names; a few highlight.js themes renamed); when both are on only Prism runs, and the settings page stores it that way; copy button sits outside the `<pre>` |
   | Math | KaTeX 0.19; MathJax 3 from the plugin (no right-click menu) |
   | Diagrams | Mermaid 12 (new default look, wider nodes); Mermaid no longer breaks when Prism is on; a diagram with an error keeps its source text instead of an error image; flowchart.js and sequence diagrams updated |
   | Emoji | `:shortcode:` becomes a Unicode character in `span.githuber-md-emoji` (custom CSS for `.post .emoji` must be changed); only in post content; names without a Unicode emoji (`:octocat:`) stay as text |
   | Table of contents | Works on block themes, where it lists the article's headings with ids from `toc-0`; ids on classic themes are unchanged; TOC links always point at the heading's final id; the widget still shows on single posts only |
   | Links in new tab | Works on block themes; adds `rel="noopener"` |
   | Settings | New page (Settings → Githuber MD); stored options are read unchanged; removed options are dropped on the next save; post types limited to those with an admin screen; About tab shortened |
   | Tools and permissions | Per-post switch, HTML → Markdown and image paste use the REST API and follow capabilities (`edit_post`, `publish_posts`, `upload_files`) instead of role names; HTML → Markdown no longer deletes double quotes; image paste accepts PNG, JPEG, GIF and WebP |
   | Switching a post to the rich editor | Saving it from the rich editor now replaces the Markdown source (older revisions keep it); with "rich editor by default", posts that are already Markdown keep opening in the Markdown editor |
   | Remote image fetch | Uses the WordPress HTTP API; refuses private addresses; a failed download leaves the URL alone |
   | Removed | Comment Markdown code (never worked), debug mode, XML-RPC code (never ran), all admin-ajax endpoints |
   | Admin | The plugin no longer adds a stylesheet to every admin screen |
   | Developers | `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()`, `githuber_load_view()` are deprecated (they still exist and log a deprecation; removal in a later major); `githuber_get_option()` stays; new filters `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes` (all four exist at `p4b-done`; the misspelt `githuber_md_suppot_post_types` still works) |
   | Uninstall | Also removes the MathJax post meta |

   Before writing, the implementer compares this table with `scratchpad/orchestration/progress.md` ("User-visible changes so far") and adds anything missing there; nothing in that list may be absent from the readme.
   - `README.md`: the same content for GitHub, plus the development section (`make setup`, `make assets`, test targets, `make dist`), which already exists and is brought up to date.

3. **`make dist` and the release workflow.**
   - `make dist`: runs in the tools containers; builds assets (`make assets`), installs PHP dependencies without dev packages into a staging copy (`composer install --no-dev --optimize-autoloader` inside `dist/wp-githuber-md/`, never in the working tree, so the dev `vendor/` is untouched), copies the plugin there with `rsync --exclude-from=.distignore`, and writes `dist/wp-githuber-md-2.0.0.zip` whose single top-level directory is `wp-githuber-md/`. `dist/` is in `.gitignore` and `.distignore`.
   - `.distignore`: add `dist`, `build/.entries-*.json`, `.claude`, `*.map` if any are emitted; keep `build/` and `languages/` shipped. `README.md` stays excluded, `README.txt` and `LICENSE` ship.
   - The zip must contain: `githuber-md.php`, `uninstall.php`, `README.txt`, `LICENSE`, `src/`, `build/` (with `entries.php`), `languages/`, `assets/images/`, `vendor/` with only `erusev/parsedown`, `erusev/parsedown-extra`, `league/html-to-markdown` and Composer's autoloader (after release review: of each package only its PHP code and licence; tests, docs, `bin/` and tool configuration are pruned before the autoloader is dumped, and `bin/check-dist.php` rejects them). It must not contain `tests`, `resources`, `node_modules`, `docs`, `bin`, `docker`, dev Composer packages, or dotfiles. A script (`bin/check-dist.mjs` or a Make recipe) asserts both lists and prints the size.
   - `.github/workflows/build-release.yml` calls the same packaging (`make dist` or the same script) instead of its own copy loop, so CI and local builds cannot differ. `tests.yml` gains a job that runs `make dist` and the content check.

4. **Dry-run install of the zip.** New target `make test.dist`: a throwaway Compose project (own project name, own database volume, removed afterwards; it does not touch the dev site or the test database) with a clean `wordpress` container and **no** bind mount of the repository. It installs WordPress with WP-CLI, runs `wp plugin install /dist/wp-githuber-md-2.0.0.zip --activate`, sets `WP_DEBUG` and `WP_DEBUG_LOG` on, and runs a Playwright spec tagged `@dist` against it: activation succeeded; the settings page opens; a new post opens with the editor; typing Markdown with a code block and a diagram, publishing, and viewing the post shows highlighted code and a drawn diagram; the request collector of `tests/e2e/utils/test.js` reports no external request and no 404; `wp-content/debug.log` has no line mentioning the plugin's directory (no notices, warnings or deprecations from the plugin); `wp plugin uninstall` succeeds.

5. **Accessibility.** Dev dependency `@axe-core/playwright` (pin the version; check `npm view` for the current one). New `tests/e2e/a11y.spec.js`: axe runs on (a) the edit screen scoped to `.githuber-md-editor` in split mode, and again in fullscreen, (b) the three plugin meta boxes, (c) the settings page scoped to `.githuber-md-settings`, each tab, (d) a front-end post scoped to what the plugin adds (`.copy-button`, `.post-toc-block`, `.githuber-md-emoji`). Gate: no violation of impact `serious` or `critical`; `moderate` and `minor` are listed in the phase report. Rule exclusions are allowed only for markup the plugin does not own (core's admin chrome, CodeMirror's internal `cm-*` nodes) and each is named with its reason in the spec. Besides axe, keyboard tests: every toolbar button reachable with Tab and arrow keys and operable with Enter/Space; visible focus; Esc leaves fullscreen and returns focus to the button; the preview pane has `aria-live="polite"`; the copy button announces "Copied" (`wp.a11y.speak` in the editor, text change on the front end); smooth scrolling is off under `prefers-reduced-motion`. Fixes found here are in scope; a fix that changes a front-end screenshot baseline needs the orchestrator's approval first.

6. **`modulepreload`: decided, do not build it.** The design in 6.5 proposed preload hints from post meta. Reasons against, at `p4b-done`: the feature chunks have hashed names that PHP does not know (`entries.php` lists entry files only, and adding every chunk would bring back the large manifest that 4.3 avoided); the meta flags are stale for exactly the posts that matter (old posts, C7); and the loader already starts every needed import in parallel in one tick. The gain would be one round trip on a first visit to a singular post with a diagram or math. Recorded as a possible later improvement in 6.5; P5 only measures and reports: number and transfer size of plugin requests on a plain post, a code-only post and the kitchen-sink post (from the request collector), and the size of `build/` and of the zip.

7. **Minimum-version matrix.** Stated minimums: `Requires PHP: 7.4`, `Requires at least: 6.7` (unchanged). How they are verified in Docker:
   - PHP syntax and compatibility: PHPCS already runs `PHPCompatibilityWP` with `testVersion 7.4-`; add `make lint.php74`, which runs `php -l` on every file of the **dist** tree (plugin code and the three runtime Composer packages) in `php:7.4-cli`.
   - PHPUnit on PHP 7.4: the tools image takes a build argument `PHP_VERSION` (default 8.3); `make test.php PHP_VERSION=7.4` builds a second tag and runs the suite. The WordPress test libraries pinned in `composer.json` (7.1.3) decide whether that is possible: first check `composer show` / the packages' `require.php`. If WordPress 7.1 no longer supports PHP 7.4, the 7.4 run uses a second, tests-only Composer manifest (`tests/compat/composer.json`, WordPress and wp-phpunit `6.7.*`, own vendor directory selected by an environment variable in `tests/bootstrap.php`). On WordPress 6.7 the two suites that need `WP_Script_Modules::get_queue()` / `get_registered()` (`Test_Golden_Frontend` assets cases, `test-frontend-assets.php`) are skipped by a `method_exists()` guard with a message naming the reason; every other test, including all of golden `save/` and `display/`, must pass. Those two guards are the only edits to existing tests and need the orchestrator's sign-off as a planned change.
   - E2E on the minimum WordPress: `WP_IMAGE` and `WP_CLI_IMAGE` become Compose variables (defaults unchanged). `make test.e2e.min` runs the suite once, block theme and classic fixture theme, on `wordpress:6.7-apache` (check with `docker manifest inspect` which PHP tags exist for 6.7; use the lowest available and state it; an official 6.7 image with PHP 7.4 probably does not exist, which is why PHPUnit covers 7.4) in a separate Compose project and database, like item 4. What this run must show: the script module and its `script_module_data` configuration are printed on 6.7, the editor loads, the kitchen-sink post renders. Screenshot comparisons are skipped on this run (different core styles); every other assertion runs.
   - CI: `tests.yml` gets the PHP 7.4 job and the WordPress 6.7 E2E job.
   - If a test fails only on the minimum versions, the fix is in scope; raising a minimum instead needs the orchestrator.

8. **Multisite smoke.** In a throwaway Compose project (as item 4): `wp core multisite-install` (subdirectory), `wp site create --slug=two`, `wp plugin install <zip>` and `wp plugin activate wp-githuber-md --network`. A Playwright spec tagged `@multisite`: on the main site and on `/two/`, save the plugin's settings with one different value each and confirm the other site's value did not change (options are per site); publish a Markdown post on `/two/` and view it (rendered, no external request); uploads from image paste on `/two/` land in that site's uploads folder; the network admin shows no notice from the plugin; `debug.log` clean. Then `wp plugin deactivate --network` and `wp plugin uninstall` with `clear_all_settings = yes` on the main site only: record what happens to the sub-site's options and meta. `uninstall.php` cleans the current site only (`delete_site_option()` there removes network options, not other sites' options); looping over sites is **not** added in P5, the observed behaviour is documented in the readme FAQ and the final report.

9. **Images in `assets/images/` are not deleted** (round 20: author content). P5 only produces, for the final report, the list of files no code or readme references after item 2 (`grep` each file name in `src`, `resources`, `README.txt`, `README.md`), with sizes. New screenshots for the readme (editor, preview, settings page) are added under new names; replacing or removing the old ones is the user's decision.

10. **Strings and translations.** Any string added or reworded in items 2–8 (notices, readme is not part of the catalogue): `make i18n`, translate in `zh_TW` and `zh_CN`, rebuild `.mo` and JSON. `tests/js/translations.test.js` and `bin/check-i18n.mjs` must stay green; the POT's version line now says 2.0.0.

11. **Final sweep.** `README.md` development section and `make help` match the targets that exist; `docs/architecture.md` gets a short "as released" note at the top (design history stays); `CLAUDE`-style or scratch files are not in the tree; `git status` shows nothing generated outside ignored paths after a full `make setup && make test.all && make dist`.

Planned edits to existing tests: deletion of `test_no_raw_network_calls` (item 0, ruled); the two `method_exists()` skips of item 7. Nothing else.

Acceptance gates

- As P4b: `make lint` (no exclusions but the parser naming rule), `make test.php`, `make test.js`, `make test.e2e` green; E2E five consecutive runs on both themes; `git diff p4b-done p5-done -- tests/golden` empty; front-end screenshot baselines unchanged.
- Item 0: both new tests pass; mutation check recorded in the phase report: with `wp_safe_remote_get` replaced by `wp_remote_get` `test_request_rejects_unsafe_urls` fails.
- Item 1: `grep -rn "1\.17\.0" githuber-md.php README.txt languages/*.pot package.json` finds only the 1.17.0 changelog heading; the version-agreement test passes.
- Item 2: every row of the table above appears in `README.txt`'s 2.0.0 changelog and in `README.md`; the "Upgrade Notice" entry is at most 300 characters; `README.txt` passes the WordPress.org readme validator rules that can be checked offline (required headers present, `Stable tag` equals the plugin version, `Tested up to` is major.minor); no mention of Editor.md, cdnjs or jsDelivr outside the changelog history.
- Items 3 and 4: `make dist` produces the zip; the content check passes; `make test.dist` green: install, activate, edit, save, view, uninstall, no external request, no 404, clean `debug.log`.
- Item 5: `a11y.spec.js` green: no `serious` or `critical` axe violation on the four scopes; keyboard tests green; every exclusion justified in the spec.
- Item 6: the request and size table is in the phase report; no preload code was added.
- Item 7: `make lint.php74` green; PHPUnit on PHP 7.4 green with the skips named above and no others; `make test.e2e.min` green on WordPress 6.7; the images and versions actually used are stated.
- Item 8: `@multisite` spec green; the uninstall observation is written down.
- Item 9: `git diff --stat p4b-done p5-done -- assets/images` shows additions only.
- Item 10: translations test and i18n check green.
- No request to an external host in any E2E run, including `@dist`, `@multisite` and the 6.7 run.

Risks

- The pinned WordPress test libraries not running on PHP 7.4, or no usable 6.7 image: item 7 names the fallback; if neither works the orchestrator decides whether the stated minimums stay.
- Accessibility fixes changing the editor's look: editor and settings screenshots may change and are listed; front-end baselines may not.
- `make dist` and the workflow drifting apart: one script, used by both.

### P5 as built (checkpoint `p5-impl`)

- **Item 0.** `Remote_Images::copy()` no longer passes `reject_unsafe_urls` itself; the protection rests on `wp_safe_remote_get()`. `test_request_rejects_unsafe_urls` asserts the argument the HTTP layer receives (it fails when the call is swapped for `wp_remote_get()`); `test_redirect_to_private_address_is_refused` covers loopback, private ranges and `localhost` as redirect targets. The source-reading test is gone.
- **Version.** 2.0.0 in the plugin header, `GITHUBER_PLUGIN_VERSION` and `README.txt` (`Stable tag: 2.0.0`, `Tested up to: 7.1`, `Requires at least: 6.7`, `Requires PHP: 7.4`), with a consistency test.
- **Readme.** `README.txt` and `README.md` rewritten for 2.0 with the full table of user-visible changes.
- **Release zip.** `make dist` runs `bin/build-dist.php` and `bin/check-dist.php` and writes `dist/wp-githuber-md-2.0.0.zip` (13.2 MB, 1279 files; runtime Composer packages only). `make dist.check` re-checks an existing zip.
- **Throwaway sites.** `docker/throwaway/compose.yml` is a separate Compose project with its own database and no bind mount of the repository; images come from `WP_IMAGE` / `WP_CLI_IMAGE`. `make test.dist` installs the zip on a clean WordPress and runs `tests/e2e/dist.spec.js` (`@dist`); `make test.multisite` installs it network-wide (`docker/throwaway/multisite.sh`) and runs `multisite.spec.js` (`@multisite`).
- **Accessibility.** `tests/e2e/a11y.spec.js` with axe: no serious or critical violation. Exclusions: CodeMirror's own elements in the editor scans, and one accepted colour-contrast finding, the `.keyword` colour of Prism's default theme (`#07a` on `#f5f2f0`, 4.38:1). It is a third-party theme colour, the theme is the site owner's choice, and changing it would alter front-end baselines (round 22b); it is reported to the user as a known item.
- **`modulepreload`.** Not built. Measured plugin requests: plain post 1 request, 3.1 KB; a page with code 39 requests, 688 KB; kitchen sink 50 requests, 1.48 MB (figures from the implementer's report).
- **Minimum versions.**
  - `make lint.php74` (`bin/lint-php74.sh`): `php -l` over the release tree on PHP 7.4; PHPCS keeps `PHPCompatibilityWP` with `testVersion 7.4-`.
  - Tools image `docker/php74/Dockerfile` (`php:7.4-cli`, custom because the Debian 11 security archive is gone), tag `githuber-md-php:7.4`.
  - `make test.php74` runs PHPUnit on PHP 7.4 with tests-only Composer sets under `tests/compat/`: `wp71` (WordPress 7.1 test library, full suite, **no skips**) and `wp67` (WordPress 6.7, the minimum); `make test.php.matrix` runs both.
  - On WordPress below 7.0 only: the two asset tests that need `WP_Script_Modules::get_queue()` / `get_registered()` are skipped by a `method_exists()` guard (`test-golden-frontend.php`, `test-frontend-assets.php`), and `Golden_File::CORE_DIFFERENCES` skips three snapshot cases whose expected text depends on core, not on the plugin: `save/author-kses/02-code-blocks` (KSES normalises a literal `&amp;#039;` in code before 7.0) and the `10-shortcodes` display cases of `all-features` and `plain-display` (the `[caption]` shortcode gets its unique id suffix only from 7.0). `test-core-differences.php` asserts the guards are inert on WordPress 7.0 and later. Golden files are unchanged.
  - `make test.e2e.min` runs the E2E suite, both themes, on WordPress 6.7 (`wordpress:6.7-php8.1-apache`, the image actually used; no official 6.7 image carries PHP 7.4) in the throwaway project.
- **Multisite.** Options are per site. Uninstalling clears the current site only, as in 1.x; documented in the readme FAQ.
- **CI** (`.github/workflows/tests.yml`): jobs `lint-and-unit`, `php74`, `e2e-min`, `dist` (zip, `@dist`, `@multisite`) and `e2e`.
- `assets/images/` was not pruned (round 20).

### P6 — Admin UI in the style of Airygen SEO (dashboard with feature cards, settings page)

User request: rebuild the plugin's admin settings with the admin UI of the sibling plugin `../airygen-seo` (same author, GPL 3.0, like this plugin). Written against Githuber MD at commit `1df23bb` (2.0.0) and airygen-seo at `49b7c77`. Nothing here was executed; the two spikes in item 1 come first.

**What airygen-seo's admin is (read from its code).** A React single-page app (`packages/admin/app.tsx`, 6,987 lines, TypeScript) built with `@wordpress/scripts`, React taken from `@wordpress/element`, data through `@wordpress/api-fetch`, strings through `@wordpress/i18n`. It does **not** use `@wordpress/components`: every control is its own small Tailwind component (`Toggle` 74 lines, `Button` 103, `Input` 150, `Select` 116, `ModuleCard` 122, `ModuleTraitIcons` 74, `Notice` 78, `Toast` 173, `Modal` 109, `Popover` 168, `InfoPopover` 31, `Spinner` 36, `Checkbox` 72; `AdminShell` 466 for header, page navigation, tab bar and Save). Tailwind 3.4.13 with the default configuration; `styles/tailwind.css` (378 lines) holds `@tailwind base/components/utilities` plus rules scoped to `#airygen-root` / `.airygen-admin-root`. PHP side: `src/Admin/Menu.php` registers a top-level menu (`add_menu_page`, capability `manage_options`, position 58, SVG data-URI icon) with one submenu per page from `AdminPageRegistry`, every page rendering the same root element; assets are enqueued only on those screens; third-party admin notices are hidden there; settings travel over one REST route (`/airygen/v1/settings`).

Two things in it are **not** copied: its stylesheet includes Tailwind's global `@tailwind base` (preflight), which restyles elements of wp-admin outside the app; and `Toggle` renders its description with `dangerouslySetInnerHTML`. Both are handled below.

#### Decisions

**D1. Stack: port the components; build with our Vite; React from WordPress.**

- React comes from `window.wp.element` (script dependency `wp-element`; WordPress 6.7 ships React 18). Nothing of React is bundled.
- Imports of `@wordpress/element`, `@wordpress/i18n`, `@wordpress/api-fetch`, `@wordpress/a11y` are resolved by Vite aliases to four small shim files in `resources/js/admin/wp/` that re-export from the globals (`export const { createElement, Fragment, useState, useEffect, useMemo, useRef, useCallback, useId, createRoot } = window.wp.element;` and so on). This keeps the output an ES module, like the other entries, and needs no UMD globals mapping.
- JSX is compiled with the classic transform: factory `createElement`, fragment `Fragment`, both imported from the element shim. This avoids the `react/jsx-runtime` shim airygen-seo has to print (`Menu::bootstrap_js_runtime()`).
- Language: JavaScript (`.jsx`) with JSDoc types, as decided for this project in section 3. The airygen components are ported from TSX by removing the type annotations; their logic and class names stay.
- `@wordpress/components` is not used (airygen-seo does not use it either; it would bring its own large stylesheet and a second look).
- Tailwind 3.4.13 (the version airygen-seo pins), `postcss`, `autoprefixer` as dev dependencies; processed by Vite's CSS pipeline (`postcss.config.cjs` at the repo root; it only affects files that contain `@tailwind`, that is the admin entry's CSS).
- Build: the existing third build `settings` is **replaced** by `admin` (`GITHUBER_BUILD=admin`, entry `resources/js/admin/index.jsx`, handle `githuber-md-admin`). `entries.php` then lists `frontend`, `editor`, `admin`. Still three builds.
- Why not `@wordpress/scripts`: a second bundler and a second set of output conventions (`*.asset.php`, unhashed names) next to Vite, for one page.

Ported files (each new file starts with a one-line note: "Ported from Airygen SEO `packages/admin/components/<Name>.tsx`, same author, GPL-3.0"):

| Airygen SEO | Githuber MD `resources/js/admin/components/` | Changes |
|---|---|---|
| `AdminShell.tsx` | `AdminShell.jsx` | Keep header, page navigation, tab bar, Save button, toast area, load-error block. Remove: overflow ("hamburger") tab menu (we have six tabs), wizard, session check, debug and migration hooks |
| `ModuleCard.tsx`, `ModuleTraitIcons.tsx` | same names | Remove drag-and-drop props and the tier prop. Traits become ours (D2) |
| `Toggle.tsx` | `Toggle.jsx` | `role="switch"`; id from `useId()` instead of `Math.random()`; the description is plain text (no `dangerouslySetInnerHTML`) |
| `Button.tsx`, `Input.tsx`, `Select.tsx`, `Checkbox.tsx`, `Notice.tsx`, `Toast.tsx`, `Spinner.tsx`, `Popover.tsx`, `InfoPopover.tsx`, `Modal.tsx` | same names | Naming only. `Modal` is used for the "unsaved changes" and "clear all settings" confirmations |
| `Icons.tsx` (909 lines) | `Icons.jsx` | Only the icons used: the four trait icons, save, external link, info, warning, close, and one icon per card (inline SVG, drawn in the same 24 px stroke style) |
| `utils/classNames.ts` | `utils/class-names.js` | — |
| `styles/tailwind.css` | `resources/css/admin.css` | See D6. Component-layer classes (`airygen_h1_title`, `airygen-field`, `airygen-field-select`, checkbox and radio rules) are kept with the new prefix |

Naming: `airygen-…` / `airygen_…` class names become `githuber-md-…`; `data-airygen-e2e` becomes `data-githuber-md-e2e`; text domain `wp-githuber-md`; root element `#githuber-md-admin` with class `githuber-md-admin-root`. Not ported: `DashboardTour`, `InstallWizard`, `ContentBlocksOrder`, the preview and style-card components, `Textarea`, `TemplateTokenEditor`, colour pickers, all `pages/settings/tabs/*` (they are SEO features; ours are written new with the same wrapper patterns from `skills/airygen-admin-ui/SKILL.md`: `…-setting-card__toggle--normal`, `__toggle--column`, `__input--normal`, `__select--normal`).

**D2. Information architecture.**

Menu (follows `Menu::create_options_page()`): a top-level menu **"Githuber MD"**, capability `manage_options`, position 59 (directly after Airygen SEO's 58 when both are installed), SVG data-URI icon (the Markdown mark). Submenus: **Dashboard** (slug `githuber-md`, the parent slug, so the first item is the dashboard) and **Settings** (slug `githuber-md-settings`). Both render the same root element; the app shows the page named by the slug and switches between the two without a reload (`history.pushState`, and it moves the `current` class in `#adminmenu`). The old address `options-general.php?page=githuber-md` redirects to `admin.php?page=githuber-md` on `admin_init` (bookmarks, and the plugin row's "Settings" link, which now points to the settings page).

Dashboard: a short header (logo from `assets/images/logo.png`, version; replaced by the plugin mark `assets/images/icon.svg` after release review), then feature cards in groups, then Save. Each card: icon, title, one-line description, trait icons, the enable toggle, and a "Settings" button when the feature has settings of its own (it opens the settings page on the right tab and scrolls to the feature's section). Traits replace airygen's four with ours: **Front end** (adds output or scripts on the site), **Editor** (changes the edit screen), **Saved HTML** (changes what is stored when a post is saved), **Tool** (a meta box or action).

| Group | Card | Option (group) | Traits | Own settings |
|---|---|---|---|---|
| Code | Prism | `support_prism` (modules) | Front end, Editor | theme, line numbers |
| Code | highlight.js | `support_highlight` (modules) | Front end, Editor | theme |
| Code | Copy button | `support_clipboard` (modules) | Front end | — |
| Math | KaTeX | `support_katex` (modules) | Front end, Editor, Saved HTML | — |
| Math | MathJax | `support_mathjax` (modules) | Front end, Editor, Saved HTML | — |
| Diagrams | Mermaid | `support_mermaid` (modules) | Front end, Editor | — |
| Diagrams | Flowchart | `support_flowchart` (modules) | Front end, Editor | — |
| Diagrams | Sequence diagram | `support_sequence_diagram` (modules) | Front end, Editor | — |
| Content | Table of contents | `support_toc` (modules) | Front end | widget, in post, float, border |
| Content | Emoji | `support_emojify` (modules) | Front end | size |
| Markdown | Markdown Extra | `support_mardown_extra` (extensions) | Saved HTML | — |
| Markdown | Task lists | `support_task_list` (extensions) | Saved HTML, Front end | — |
| Markdown | HTML5 figure | `support_html_figure` (extensions) | Saved HTML | — |
| Markdown | Keyboard keys | `support_inline_code_keyboard_style` (extensions) | Saved HTML, Front end | — |
| Editor tools | Image paste and upload | `support_image_paste` (modules) | Editor, Tool | storage, service keys |
| Editor tools | HTML to Markdown | `html_to_markdown` (markdown) | Tool | — (the card's description says it also turns autosave off, 5.4) |
| Editor tools | Per-post Markdown switch | `markdown_editor_switcher` (markdown) | Tool | — |
| Editor tools | Fetch remote images | `fetch_remote_image` (markdown) | Tool, Saved HTML | — |

Eighteen cards cover every on/off feature. Options that are preferences rather than features are not cards and live on the settings page only.

Settings page, tabs (replacing the four tabs plus About):

| Tab | Content |
|---|---|
| General | Post types; disable revisions; disable autosave; rich editor by default; delete all settings on uninstall |
| Editor | Live preview, sync scrolling, line numbers, theme, spell check, match highlighter; then the four editor tools, image paste with its storage choice and service fields |
| Code | Prism (theme, line numbers), highlight.js (theme), copy button |
| Math & diagrams | KaTeX, MathJax, Mermaid, flowchart, sequence |
| Content | Table of contents and its options, emoji and size, Markdown Extra, task lists, figure, keyboard keys; link target, shortcodes, smart quotes, restore ampersands, decode code blocks, Yoast SEO analysis |
| About | Version, links (repository, issues), as the current About view |

Every schema key appears exactly once on the settings page; a Vitest test compares the tab definitions with the schema to prove it. The feature toggles appear on both pages and share one state.

**D3. Data: options unchanged; one REST route; the sanitiser stays the only validator.**

- The four options, their keys and values do not change. `Settings::schema()` and `Settings::sanitize_group()` (Prism wins, post-type filter without `attachment`, select and toggle rules) are not weakened; every write goes through them.
- New `Rest\Settings_Controller`, route `githuber-md/v1/settings`, permission `current_user_can( 'manage_options' )`, nonce: core's `wp_rest` through `wp.apiFetch` (5.3). On multisite the options are per site, as today.
  - `GET` returns `{ values, stored, schema, choices }`: `stored` is what the database has per group (only schema keys); `values` is what the UI shows per key, see below; `schema` is type, default, allowed values and parent per key; `choices` carries the post types the page offers (as today: `show_ui`, without `attachment`) and the translated option labels.
  - `POST` body `{ "values": { "<group>": { "<key>": <value>, … }, … } }` with **only the keys the user changed**. For each group present: `new = Settings::sanitize_group( group, array_merge( stored, submitted ) )`, then `update_option()`. So unknown and removed keys are dropped, stored keys pass through the sanitiser again, and a key that was never stored and was not changed stays **unset**. The response is the same shape as `GET`, read back from the database, and the client replaces its state with it (so a value the sanitiser changed, such as highlight.js switched off by Prism, shows at once).
  - Errors: 403 `rest_forbidden`; 400 for a body that is not an object of known groups; a single invalid value is not an error, it falls back as the sanitiser defines.
- Why REST and not `options.php`: the dashboard must save toggles from four option groups in one action, and `options.php` saves one group per form post with a full page reload. The route is thin: all rules stay in `Settings`.
- **Unset values must be shown as they behave** (F3). Today `Settings_Page::value()` shows the UI default for an unset key, which is wrong for some keys (unset `support_html_figure` is on in the parser, the UI default is `no`; unset `smart_quotes` is off, the UI default is `yes`). With cards this matters more, and with the diff-only save a card must not show "off" for something that is on. New `Settings::effective( $key, $group )`: the stored value when there is one; otherwise the value the code acts on. The implementer derives the table from the code and pins it with a test that reads each consumer: at `1df23bb` the keys compared with `'no' !==` are `support_html_figure` and `markdown_editor_switcher` (→ `yes` when unset), `allow_shortcode` (the parser turns it off only for `'no'` → `yes`), every other toggle is on only for `'yes'` (→ `no`, including `smart_quotes` and `disable_autosave`), selects and radios fall back to their schema default, post types to `post` and `page`. `values` in the response is `effective()` for every key, with the Prism rule applied (`support_highlight` shows `no` while `support_prism` is `yes`).
- `register_setting()` for the four groups stays (the sanitiser also guards other code that updates the options in admin); the `options.php` forms go.
- Field labels, descriptions and option labels stay in **PHP**: the layout array of today's `Settings_Page::layout()` moves to `Admin\Settings_Texts` and is sent in the page's inline configuration, keyed by option key. Reasons: about 150 strings are already translated in the PHP catalogues for `zh_TW` and `zh_CN`, and the tests of 8.1 pin them. Descriptions that contain links are passed through `wp_kses()` with `Settings_Page::allowed_html()` on the server and rendered by one component, `Description.jsx`, the only place that uses `dangerouslySetInnerHTML`, with a comment saying where the HTML comes from. Only the app's own chrome (page names, tab names, Save, toasts, trait labels, card group titles, confirmations) is in JavaScript.

**D4. Exclusions and dependencies shown in the UI** (server rules are unchanged; the UI mirrors them and never relies on itself):

| Relation | In the code | In the UI |
|---|---|---|
| Prism and highlight.js | Only Prism runs when both are on (C8); the sanitiser stores `support_highlight = no` | Turning one on turns the other off in the state at once (the inline note on both cards was removed after release review; the switch itself shows it) |
| KaTeX and MathJax | Independent: `$$ … $$` and ` ```katex ` go to KaTeX, `$ … $` and ` ```mathjax ` to MathJax; both may be on | No exclusion (the syntax notes on the cards were removed after release review) |
| Child options (`parent` in the schema: Prism theme and line numbers, highlight.js theme, TOC options, emoji size, image paste fields) | Read only when the parent is on | Disabled and dimmed while the parent is off; values are kept |
| Image paste storage | `imgur` without a client ID, or `chevereto` without URL and key, falls back to the media library (7.7) | Only the selected service's fields are shown; a warning notice when the selected service is incomplete, saying uploads go to the media library |
| Copy button | Buttons only on highlighted code blocks' `pre` with a language | None (the info text was removed after release review) |
| HTML to Markdown and autosave | `html_to_markdown = yes` turns autosave off for authors and above (5.4) | None (the notes on the card and next to "Disable autosave" were removed after release review) |
| Rich editor by default and the per-post switch | Without the switch a post cannot be moved to Markdown by its author | Warning next to "Rich editor by default" when the switch is off |
| Delete all settings on uninstall | Destructive on uninstall | Confirmation modal when switched on |

**D5. Translations.** The script handle `githuber-md-admin` gets `wp_set_script_translations()`. `bin/build-js-translations.mjs` handles a list of handles (editor: references under `resources/js/editor` and `features`; admin: under `resources/js/admin`) and writes `wp-githuber-md-<locale>-githuber-md-admin.json`. `zh_TW` and `zh_CN` complete for every new string; `tests/js/translations.test.js` and `make i18n.check` cover the new files. The root element carries `data-locale` and the CJK font stacks of airygen's stylesheet are kept.

**D6. Isolation, accessibility, size.**

- Tailwind cannot leak: `corePlugins: { preflight: false }` (no global reset); `important: '#githuber-md-admin'` (Tailwind's selector strategy: every utility is emitted as `#githuber-md-admin .flex`, so nothing matches outside the root and wp-admin's own rules lose inside it); `content: [ './resources/js/admin/**/*.{js,jsx}' ]` only. A small reset scoped to `#githuber-md-admin` (box sizing, margins of headings and paragraphs, form control fonts, `border-style: solid; border-width: 0` so border utilities work) replaces preflight. No class prefix: the airygen class strings stay as they are, which keeps the port reviewable against the source.
- The stylesheet and script load only on the two plugin screens (`toplevel_page_githuber-md`, `githuber-md_page_githuber-md-settings`). The edit screen never loads them, so the CodeMirror editor cannot be affected; a PHPUnit test asserts that on `post.php`, and an E2E test compares computed styles of three wp-admin elements outside the root (admin menu item, admin bar, a core button in the footer area) with and without the stylesheet.
- Third-party admin notices are hidden on the two screens, as airygen does (`#wpbody-content > .notice …{display:none}`), and the screen gets the body class `githuber-md-admin-screen` for the full-width layout.
- Accessibility: axe, no serious or critical violation on the dashboard and on every settings tab (replaces the settings scopes of `a11y.spec.js`). Keyboard: every card toggle, Settings button, tab and field reachable in order; tabs follow the tabs pattern (arrow keys, `aria-selected`); toggles are `role="switch"` with the feature's name as accessible name; toasts are announced with `wp.a11y.speak`; modals trap focus and return it; `prefers-reduced-motion` respected.
- No request to another host (request collector of `tests/e2e/utils/test.js`); icons are inline SVG; fonts are system fonts.
- Budgets, asserted in `tests/js/build-budget.test.js`: admin entry JavaScript at most 150 KiB uncompressed (React is external), admin stylesheet at most 50 KiB. The 8 KiB loader budget is untouched.

#### Scope, in order

0. **Reference capture.** In a copy of `../airygen-seo` under the scratchpad (the sibling repository is not modified; its `build/` is ignored by Git and absent): `pnpm install` and `pnpm build` in a `node:22` container; mount the copy as a second plugin into the throwaway Compose project (`docker/throwaway/compose.yml`), activate it, and capture with Playwright at 1440×900 and at 390×844: the dashboard, one settings tab with mixed controls (Table of Contents), a toggle in focus, a toast after saving. airygen-seo's own `scripts/admin-screenshots/record.mjs` can be used if it runs against that site. The images go to `scratchpad/orchestration/p6-reference/` (not committed: they show another product). The reviewer compares look and feel against them; pixel equality is not a gate.
1. **Spikes** (results in the phase report): (a) Vite 8 compiles JSX with the classic factory from the element shim and the entry runs in wp-admin with `wp-element` as a dependency; (b) Tailwind 3.4.13 through Vite's PostCSS with `important: '#githuber-md-admin'` and preflight off produces the scoped output described in D6. If (a) fails, the fallback is the automatic runtime with an alias of `react/jsx-runtime` to a shim built on `createElement`.
2. **PHP data layer.** `Settings::effective()` with its test; `Rest\Settings_Controller` (D3); `Admin\Settings_Texts` (the layout texts moved out of `Settings_Page`, no string changed).
3. **PHP page.** `Admin\Admin_Page` replaces `Admin\Settings_Page`: menu and submenus (D2), redirect from the old address, root element, enqueue of the `admin` entry on the two screens with `wp-element`, `wp-i18n`, `wp-api-fetch`, `wp-a11y` as dependencies and `type="module"`, inline configuration (`wp_json_encode` with the `JSON_HEX_*` flags: REST path, initial page and tab, texts, version, logo URL, locale), notice suppression, body class, action links and row meta.
4. **Build.** Dependencies, `postcss.config.cjs`, `tailwind.config.cjs`, the `admin` build replacing `settings`, shims, budgets.
5. **Components** (the port of D1) with Vitest tests per component (render through `wp.element` from WordPress's own `react` build in `vendor/roots/wordpress-no-content/wp-includes/js/dist/vendor/`, loaded into jsdom as the legacy test loaded jQuery).
6. **Dashboard page**, cards of D2, relations of D4.
7. **Settings page**, tabs of D2, relations of D4, dirty state, Save, unsaved-changes guard (`beforeunload` and on page switch).
8. **Translations** (D5).
9. **Delete:** `src/admin/class-settings-page.php`, `src/views/settings/{page,field,toggle,about}.php`, `resources/js/admin/settings.js`, `resources/css/settings.css`, `tests/js/admin/settings.test.js`. `Settings_Page::allowed_html()` and `action_links()` / `row_meta()` move to the new classes.
10. **Tests and docs** (below); `README.txt` / `README.md` (menu location, screenshots of the new pages, changelog); version: see the questions for the user.

#### Tests

- PHPUnit, new `test-rest-settings.php`: permission matrix (logged out 401; subscriber, author, editor 403; administrator 200; on multisite a site administrator can save their site's options); `GET` shape; **sanitiser parity**: for a table of submissions (every case of `test-settings-page.php`'s sanitiser tests: unknown key, removed key, value outside a select, both highlighters, post types including `attachment` and a stored unregistered type, URL field) the option stored through the route equals `Settings::sanitize_group()` applied to the merged array; diff-only save leaves never-stored keys unset (the `fresh-install` meaning of `support_html_figure` survives toggling another key of the same group); a 1.17.0 options fixture round-trips with no change when nothing is submitted for a group; `effective()` table.
- PHPUnit, `test-admin-page.php` (replaces the page parts of `test-settings-page.php`; the sanitiser and schema tests there stay): menu and submenu slugs and capability; redirect of the old address; assets on the two screens only; inline configuration valid JSON with a `</script>` payload; action link target.
- Vitest: components; tab definitions cover the schema exactly once; card list equals the table of D2; the relations of D4 as state transitions; diff computation (only changed keys are sent).
- E2E: `settings.spec.js` rewritten (toggle a card, save, reload, state kept and stored option as expected through WP-CLI or REST; Prism/highlight.js exclusion; child fields disabled; unsaved-changes guard; old address redirects); `a11y.spec.js` scopes; the seven specs that open `options-general.php?page=githuber-md` use a shared helper for the new address; `multisite.spec.js` and `dist.spec.js` save through the new UI; `i18n.spec.js` checks a translated card and a translated field.
- Goldens: `save/`, `display/`, `assets/` and the front-end screenshots **must not change** (the phase touches no front-end or save code). Admin screenshots (settings page) are replaced by new baselines of the dashboard and each settings tab; old ones are deleted and listed.
- Gates as P5: lint, PHPUnit (main, and the PHP 7.4 matrix), Vitest, E2E five consecutive green runs on both themes, `make dist` and `@dist`, `@multisite`, axe, no external request, budgets.

#### Risks

- wp-admin's own form styles (`.wp-core-ui`, `input[type=checkbox]` rules in `forms.css`) fighting the ported controls. airygen-seo solves this with rules scoped to its root (its checkbox and radio blocks); those are ported with the stylesheet. Mitigation: per-component screenshots.
- Unset meanings shown wrongly, or changed by a save. Mitigation: `effective()` and the diff-only save, both tested against the `fresh-install` profile.
- Scope creep from a 7,000-line `app.tsx`. Only the listed components are ported; the app file is written new and small.
- React version differences across WordPress 6.7 to current: only hooks present in React 18 are used; the 6.7 E2E run covers it.

#### Questions for the user (the brief proceeds with the recommendation unless told otherwise)

1. **Menu location.** Recommended: a top-level "Githuber MD" menu with Dashboard and Settings, as Airygen SEO does. Alternative: stay under Settings with one entry. A top-level menu is more visible but adds an item to every administrator's sidebar for a plugin that is mostly set up once.
2. **Saving on the dashboard.** Recommended: toggles change the state and a Save button stores it, as in Airygen SEO, with an unsaved-changes guard. Alternative: each toggle saves at once.
3. **Version.** Recommended: 2.1.0 (new admin UI, no storage change). 2.0.0 is committed but, as far as this repository shows, not yet released; if it has not shipped, P6 could still go out as part of 2.0.0.
4. **Visual identity.** The port keeps Airygen SEO's sky-blue accent and layout so the two plugins look like one family. Say so if Githuber MD should have its own accent colour.
5. **Reference images** of Airygen SEO are kept in the scratchpad, not in this repository. Say so if they should be committed under `docs/`.

---

## 11. Test strategy additions

### 11.1 PHPUnit

| Phase | New tests | What they prove |
|---|---|---|
| P1a | `test-editor-decision.php` | For the matrix {post type supported or not} × {`richeditor_by_default`} × {per-post `''`, `yes`, `no`} × {request has a post ID or not}: whether the save hooks are loaded, the value of `user_can_richedit`, the value of `use_block_editor_for_post`. Includes `test_known_bug_*` cases for F2. Written against observable hooks and filters, not class names. |
| P1a | `test-autosave-switch.php` | The two autosave rules of 5.4 (decision C6), full matrix, including the `post_ID`-only request shape. Stays green in every later phase, including after the legacy controller is deleted in P4. |
| P1a | `test_non_admin_saves_are_not_converted` (in `test-storage.php`) | REST and direct inserts outside admin are stored as sent (decision A3). |
| P1a | `test-autosave.php` | Autosave revision of a published post and autosave of a draft store Markdown and HTML as a normal save does. The tests call what `wp_autosave()` calls (`edit_post()` for a draft by its author, `wp_create_post_autosave()` for the revision case) instead of `wp_autosave()` itself, because that function defines the constant `DOING_AUTOSAVE`, which would stay set for every later test in the same PHPUnit process. |
| P1a | `test-frontend-style.php` with `tests/php/fixtures/md-style/*.css` | The inline `md-style` text per profile and per single option (all-features, defaults, fresh-install, markdown-extra, clipboard-only, emojify-only, emojify-size-2em, katex-only, keyboard-style-only, link-target-blank, …); pins `views/assets/css.php` through the move. P2a changes the fixtures named in its acceptance. |
| P1a | `test-uninstall.php` with `tests/php/fixtures/probes/uninstall.php` | Options and meta removed only with `clear_all_settings = yes`; `uninstall.php` runs in its own PHP process. |
| P1a | test infrastructure: `tests/php/fixtures/probes/bootstrap.php`, `Githuber_Test_Case::run_probe()` | Shared start-up for scripts that must run in a fresh PHP process (code that executes while a file is included); `run_probe( $script, $args, $ini )` runs one and returns its output. |
| P1a | test infrastructure: suite-wide HTTP guard, `tests/php/fixtures/http/*` | The base test case hooks `pre_http_request`: a request with a recorded response in `fixtures/http/` gets it, any other request is noted and fails the test in `tear_down`. Tests that expect a request register their own response first. The guard only sees the WordPress HTTP API; raw `curl_*` calls in legacy code are invisible to it until that code is deleted (P4b). |
| P1a, P1c | `test-ajax-security.php` | P1a: the endpoints work for the author, contributors cannot convert, and four `test_known_bug_*` cases pin the missing checks. P1c: those four become "rejected, nothing stored" tests (10, P1). |
| P1a | `test-lifecycle.php` | Activation defaults (eleven values, not overwritten), deactivation. |
| P1a | `test-get-option.php` | `githuber_get_option()`: stored value, `''` when unset, the third parameter. |
| P1b | `test-save-path.php` | Steps of `Save_Handler` and `Converter` the golden fixtures do not reach: the trailing-whitespace trim, the `_!_!_` marker of issue #209 when `content_save_pre` preserves a fenced block inside the generated HTML, restoring a revision without an extra revision. |
| P1b | `test-frontend-wiring.php` | Front-end and bootstrap hooks: the TOC block only on single posts, the WordPress emoji switch-off, loading the translations on `init`. |
| P1b | `test-autoloader.php` with `tests/php/fixtures/autoload/class-escape.php` | How `Githuber\Autoloader` maps class names to files, and that a class name cannot point it outside `src/`. |
| P1b | `test-meta-boxes.php` | The capability check of the three meta boxes is reachable and enforced (10, P1). |
| P1a, P1b | `test-requirements.php` with `tests/php/fixtures/probes/admin-notices.php` | P1a: out-of-process probe of the old bootstrap. P1b: in-process tests of `Requirements` with injected facts; mbstring case removed (10, P1). |
| P2a | assets golden extended; `test-frontend-assets.php` | Module enqueued only when a feature is on; configuration matches the options; missing `entries.php` → nothing enqueued, admin notice. |
| P3a | `test-preview.php`, `test-rest-*.php`, `test-uploaders.php` | 10, P3a. |
| P4a | `test-settings-page.php`, `test-settings-upgrade.php` | 10, P4a. |
| P4b | `test-remote-images.php`, tests for A1 and A2, `test-uninstall.php` extended | 10, P4b. |

`tests/php/integration/test-security.php` runs unchanged in every phase. From P3a it gains a second data-provider pass that sends each vector through `Preview_Renderer` as an author and asserts the same "no script" conditions on the response.

### 11.2 Vitest

`tests/js/features/classify.test.js` is the unit proof of defect 1: with all features on, a `language-mermaid` block is in the Mermaid list and in neither the highlight nor the copy list; with Mermaid off it is in the highlight list; `code.mathjax-inline.language-mathjax` is never in the highlight list; processed elements are skipped on a second pass. Further files: `toc.test.js` (comparison with the legacy library, 6.6), `content-root.test.js` (block theme markup, classic markup, custom selector, TOC marker), `link-target.test.js`, `emoji.test.js` (skips `code`/`pre`/`.no-emojify`, unknown names untouched), `highlight-themes.test.js`, `editor-theme.test.js`, and the editor tests of P3. Library chunks are mocked in these tests; real rendering is tested in the browser.

### 11.3 Playwright

- Specs talk to the editor only through the adapter, except `editor-cm6.spec.js`, which tests the editor itself.
- Rendering waits use `html[data-githuber-md="done"]`, never timeouts.
- A shared fixture collects every request and response of each test and fails on a request to another host or a 404 from the plugin's own URL space. One host is excluded, and only in the admin (edit screen) check: `https://secure.gravatar.com/avatar/…`, which core's admin bar requests for the user's avatar; the exclusion is an anchored pattern for that host and path and nothing else (round 13). The front-end check runs logged out and has no such exclusion. It is active for front-end specs from P2a, for editor specs when `E2E_EDITOR=cm6`, and for all specs from P4b; it is switched off for editor specs with `E2E_EDITOR=legacy` (invariant 4).
- Logging in (P4a, round 16). A login stalled for up to 30 s now and then. Cause: the first admin request after WordPress's twelve-hour update checks expire runs `wp_version_check()`, `wp_update_plugins()` and `wp_update_themes()`, each a blocking request to `api.wordpress.org`. `bin/e2e-fixtures.php`, run before every E2E run, performs those checks once behind a `pre_http_request` filter that refuses the request, which stores `last_checked` so the browser's requests skip them. `tests/e2e/utils/login.js` (`logIn()`) warms the login screen up, logs in, and lands on the posts list, which asks no other site (the dashboard does). No Playwright retries are used. Gate rule from round 16: five consecutive green E2E runs, started when the host's load is low; longer waits (`expect.timeout` 15 s, `test.slow()` on seven multi-page tests) are accepted because waits are not assertions.
- The front-end spec runs on a block theme and on the fixture classic theme.

### 11.4 Screenshot baselines

- A baseline may change only in a phase whose plan says so, and only for the blocks that plan names: P2a (code blocks, MathJax now visible), P2b (KaTeX, MathJax, diagrams, emoji, TOC). P3b and P4a add new screenshots (editor, settings page) and do not touch existing ones.
- P2a replaces the single `kitchen-sink.png` by one screenshot per feature block (code, KaTeX, MathJax, Mermaid, flowchart, sequence, TOC) per theme, so a later diff points at one library. The full-page screenshot stays as well.
- Updating: `make test.e2e.update`, then the implementer puts old, new and diff images on one page in the phase report. The reviewer checks by eye that every changed image belongs to a library whose version changed in the phase and attaches the before/after images under the orchestration scratchpad (decision C1).
- `maxDiffPixelRatio` stays 0.01. Animations are disabled; Mermaid and MathJax output is deterministic for a pinned version and the pinned Playwright image.

---

## 12. Decided by the orchestrator

Record of the decisions taken on this document. They are binding for every phase; the sections named in the last column already reflect them.

### 12.1 Golden `save/` and `display/`

No change is planned in any phase. Any change still needs an explicit approval from the orchestrator; an implementer who cannot finish a phase without touching them stops and asks.

Two ideas were dropped because they would change `display/`: a marker element around the content (not needed, 6.6), and rendering `[toc]` on the server.

### 12.2 Storage behaviour and pinned tests

| # | Item | Outcome | Phase | Where |
|---|---|---|---|---|
| A1 | A Markdown post saved from the rich editor keeps stale Markdown in `post_content_filtered` and its flag; switching back resurrects it. | **Approved.** Such a save clears `post_content_filtered` and `_is_githuber_markdown`, only when the per-post value is an explicit `no` (round 3). A storage test proves the switch no longer brings back stale Markdown. | P4b | 5.5, 5.6, P4b acceptance |
| A2 | Save hooks are chosen per request, not per post (F2). | **Approved.** P1 pins today's behaviour with `test_known_bug_*`; P4b moves the decision into `wp_insert_post_data` per post and turns those into normal tests. | P1, P4b | 5.6, 11.1, P4b acceptance |
| A3 | XML-RPC code is unreachable (F1). | **Approved.** Deleted in P1; no behaviour change. A test pins that XML-RPC/REST-style saves are stored as sent, so this stays intentional. | P1 | 5.4, P1 acceptance |
| A4 | Comment Markdown code and its known-bug test. | **Approved.** Code removed; test renamed `test_comments_are_not_converted` with the same intent. | P1 | 9.2, P1 acceptance |
| A5 | Delete `tests/js/legacy-media-insert.test.js` and the `legacy` E2E adapter. | **Approved, P4b only**, after the new editor passes the same shared cases (it does from P3b). | P4b | P4b scope |
| A6 | Edits to existing tests. | **Approved, widened in round 2:** call sites may change mechanically (class, method and constant renames, constructing the new service instead of the old controller) as listed in 4.1.4. Assertion values, expected strings, data providers and golden files must not change; the reviewer diffs `tests/` per phase. The assets snapshot gains script modules and the loader configuration. | P1, P2a | 4.1.4, P1 and P2a acceptance |

Allowed by the brief from the start: golden `assets/` rewritten in P2a and P2b with an explained diff; the two E2E `test.fail()` cases become normal tests in P2a.

### 12.3 User-visible changes

| # | Change | Outcome |
|---|---|---|
| C1 | Looks change with the library versions (highlight.js 9→11, MathJax 2→3, Mermaid 9→12, KaTeX 0.12→0.19, sequence 1→2). | **Accepted.** Baselines are rebuilt in P2; every rebuilt baseline is reviewed by eye, with before/after images attached by the reviewer (11.4). |
| C2 | Emoji become Unicode characters. | **Accepted.** |
| C3 | Imgur, sm.ms, Chevereto uploads and the remote image fetch stay as author-triggered server requests. | **Accepted.** The "no external host" rule is about assets and runtime loading in browsers. |
| C4 | Removed: keyword suggestion tool, spell-check dictionary language, Editor.md themes, toolbar theme, Editor.md-only toolbar items, the `[========]` preview syntax, the "HTML decode" option. | **Accepted, with one change:** `[toc]` in existing posts keeps exactly the front-end behaviour it has today. Checked in the code: there is none (literal `<p>[toc]</p>`, pinned by `display/`); 6.6 and the P2 acceptance criteria keep it that way. |
| C5 | Minimum WordPress 6.7, PHP 7.4. | **Accepted.** |
| C6 | Autosave governed by `disable_autosave` alone. | **Rejected.** Today's behaviour stays exactly: autosave is off when `disable_autosave = yes` or `html_to_markdown = yes` (conditions in 5.4), pinned by `test-autosave-switch.php` from P1a on. |
| C7 | Old posts get a module without a re-save; archive pages render every post's blocks. | **Accepted** (this is the compatibility goal). |
| C8 | Prism wins when both highlighters are enabled. | **Accepted.** |

### 12.4 Round 2 rulings (after architecture review R1)

| Topic | Ruling | Where |
|---|---|---|
| Autosave | The exact current condition is documented and pinned, including `richeditor_by_default`, admin-ajax and non-edit screens. | 5.4, P1 acceptance |
| TOC widget | Stays limited to `is_single()`. Filling it on pages and archives is rejected. | 6.1, 6.6, P2b acceptance |
| `h2 { overflow: hidden }` | Stays scoped (`.post h2, .githuber-md-content h2`); never a bare `h2`. | 6.1, P2a acceptance |
| Emoji scope | Narrowing to the post content is accepted. | 6.4 |
| Heading ids | Byte-identical to jQuery-TOC's, including the rewrite of existing ids; pinned by a Vitest comparison with the current library and an E2E fixture. | 6.6, P2b acceptance |
| Phases | Split into P2a/P2b, P3a/P3b, P4a/P4b, each with its own checkpoint and gate. | 10 |
| Legacy editor external requests | Accepted until P4b removes Editor.md; listed. The new editor and the front end make none. | Invariant 4 |
| Sequence diagram package | npm `overrides`, proven by a clean `npm ci`. | 6.4, 13 |

### 12.5 Round 3 ruling (after architecture review R2, passed at 9.5)

| Topic | Ruling | Where |
|---|---|---|
| N2: `richeditor_by_default = yes` and old Markdown posts | No silent loss of Markdown source. A post with the Markdown flag (ours or Jetpack's) and an empty per-post value is Markdown-active and opens in the Markdown editor. Only an explicit per-post `no` leads to the A1 clearing. Two acceptance tests in P4b: this path, and that the revision made by an A1 save still holds the previous Markdown. | 5.6, P4b acceptance (i), (j) |
| N1, N3, N4 | Applied as the reviewer required. | 4.3, 5.6, 6.6, 8.3, 4.1.3 |

### 12.6 Round 4 rulings (findings of P1a)

| Topic | Ruling | Where |
|---|---|---|
| mbstring notice | Dead code (core defines `mb_strlen()`); deleted in P1b. `Requirements` takes its environment facts by injection so the "notice shown" tests are written in P1b. | 4.1, 4.1.3, P1 acceptance, 11.1 |
| P1c nonce convention | Field `_ajax_nonce`; nonce actions `githuber_markdown_this_post` and `githuber_html2markdown`; the conversion endpoint starts reading `post_id` for the `edit_post` check. | 10, P1 scope |
| AJAX known-bug tests | The four `test_known_bug_*` cases become "rejected, nothing stored" tests in P1c; approved outside the table of 4.1.4. | P1 acceptance |
| Post type resolution | Only `post_type` or `post` are used, never `post_ID`; pinned as it is. | 5.4 |
| Autosave tests | Call `edit_post()` / `wp_create_post_autosave()`, not `wp_autosave()` (`DOING_AUTOSAVE` would leak). | 11.1 |
| Activation hooks | Stay registered in `githuber-md.php` with `__FILE__`. | 4.1 |

### 12.7 Round 9 ruling (P2b, TOC on block themes)

| Topic | Ruling | Where |
|---|---|---|
| TOC ids when the content root is not inside `.post` | The legacy TOC numbered other posts' headings in query loops and none of the article's, so those ids were never stable or meaningful. Approved: on such themes the TOC lists only the article's headings, numbered from `toc-0`. Where the content is inside `.post` (classic themes), ids and hrefs stay byte-identical to jQuery-TOC. Recorded as a user-visible change. | 6.6, P2b acceptance |

### 12.8 Round 10 and P2b outcomes

| Topic | Outcome | Where |
|---|---|---|
| TOC links with post TOC and widget together | Heading ids stay byte-identical to jQuery-TOC; every TOC link points at the heading's final id, so the post TOC has no dead link when the widget re-encodes an id. | 6.6 |
| Emoji CSS | `.post .emoji` replaced by `.githuber-md-emoji`. | 6.1, 6.4 |
| Per-block errors | `drawEach()` and the class `githuber-md-error`; no CSS on the front end; P3b's `preview.css` styles it (N2). | 6.3, P3b acceptance |
| Mermaid 12 look | Accepted as the library's default. | 6.4 |
| Inline MathJax | Keeps the transparent 1.x look. | 6.4 |
| Legacy preview console error (flowchart.js, `null 'key'`) | Predates P2 according to the implementer's recording at `p2a-done`; ends in P4b. | F13, P4b acceptance |
| Readme upgrade notice | Must list the user-visible changes (N3). | P5 scope |
| E2E login wait 30 s in `auth.setup.js` | Accepted (cold PHP after a theme switch); not a retry. | — |

### 12.9 Rounds 11 and 12 (P3a)

| Topic | Ruling | Where |
|---|---|---|
| Route registration | Always registered; a switched-off feature answers 403 `githuber_md_feature_disabled` after the permission check. Preview is always on. | 5.7 |
| Gating | Per-post capabilities (`edit_post` plus `publish_posts` / `upload_files`) replace the legacy role list; deliberate. | 5.7 |
| Image errors | 413 `githuber_md_image_too_large` over `wp_max_upload_size()`, 415 `githuber_md_invalid_image`. | 5.7, 7.7 |
| Preview and oEmbed | No remote oEmbed and no `_oembed_` cache writes during `render()`; cached embeds render, uncached ones show as links. User-visible. | 5.3 |
| HTML → Markdown quotes | REST keeps `"`; the legacy endpoint deletes them (known-bug pin until P4b). User-visible fix. | 5.5 |
| P3a review D1–D4 | Carried into P3b as item 0. | P3b scope |
| P3a review D5 (image with appended bytes) | Rejected: accepted like core's media library; no re-encoding. | 7.7 |
| Review conduct | The reviewer does not run probes against the test database while a gate is running. | — |

### 12.10 Rounds 13 and 14 (P3b)

| Topic | Ruling | Where |
|---|---|---|
| Build | Two sequential Vite builds (front end, editor), `entries.php` merged from per-build parts; the loader must have no static import. | 4.3 |
| `editorActive` | Accepted: the editor script runs in switch-only mode when Markdown is off for the post. | 7.1 |
| E2E options | `wp option patch insert … editor_engine cm6`; the cm6 run turns `support_image_paste` on and re-applies the profile afterwards. | 7.9 |
| SpellCheck, KeywordSuggestion | Not loaded when `editor_engine = cm6`. | 9.3, 9.4 |
| Broken diagrams on the front end | Keep their source text (Mermaid `suppressErrorRendering`, parse-first for flowchart and sequence). User-visible for all visitors. | 6.3 |
| Per-post switch on `post-new.php` | Redirects to `post.php?post=<id>&action=edit`. | 5.5 |
| `secure.gravatar.com` | Excluded from the no-external-request check in the admin only, that host only. | 11.3 |
| Static `lang-html`, `lang-css`, `lang-javascript` in the editor entry | Accepted (`lang-markdown` imports them). | 7.3 |
| P3b review D1–D4 and deterministic `make i18n` | Carried into P4a as item 0. | P4a scope |

### 12.11 Rounds 15 to 17 (P4a)

| Topic | Ruling | Where |
|---|---|---|
| Sanitiser | Keeps only submitted keys; no default fill. | 8.1 |
| About tab | Trimmed; reversible author-content choice, flagged in the final report. | 8.1 |
| Field descriptions | Rewritten in places; translations in P4b. | 8.1, P4b item 9 |
| Prism wins | The page shows highlight.js off while Prism is on; the sanitiser stores `support_highlight = no` when both are submitted as `yes`. | 8.1 |
| Post types | Accepted when `show_ui` or already stored. `attachment` to be excluded: P4b item 0. | 8.1, P4b |
| E2E login | Update checks pre-seeded, login helper; five consecutive green runs; waits may be longer, no retries. | 11.3 |
| Host load | Gates are rerun when the host is not overloaded; the user's own processes are never touched. | — |

### 12.12 Rounds 18 to 20 (P4b)

| Topic | Ruling | Where |
|---|---|---|
| `editor_engine` | Removed, not re-defaulted; CM6 is the only editor; no database write on upgrade. | P4b |
| P4b order | Accepted as briefed; autosave rule 2 split from the legacy controller with `test-autosave-switch.php` unmodified. | P4b |
| Old global helpers | Not dropped: deprecated shims in `src/deprecated.php` with `_deprecated_function( …, '2.0.0' )`; removal in a later major; listed in the upgrade notice. | P4b as built, P5 item 2 |
| P4b deviations 1–14 | Accepted. E2E failure artefacts are kept per run. | — |
| `Remote_Images` | Carry-over: a behaviour test that fails when `wp_safe_remote_get` is swapped for `wp_remote_get`; the source-grep test is deleted. | P5 item 0 |
| Request check | External `img`/`iframe` allowed when its URL is a `src=` in a served response. | P4b as built |
| `assets/images` | Author content: not deleted in P5; candidates listed for the user. | P5 item 9 |
| `modulepreload` | Architect's decision in P5: not built. | 6.5, P5 item 6 |

### 12.13 Rounds 21 and 22 (P5)

| Topic | Ruling | Where |
|---|---|---|
| `Remote_Images` | The explicit `reject_unsafe_urls` argument is dropped so the protection relies on `wp_safe_remote_get()` alone; one test asserts the HTTP layer receives it, one pins that core refuses private redirect targets. A real second-server redirect test is optional. | P5 item 0, as built |
| `modulepreload` | Not done; request count and size measured and reported. | 6.5, P5 as built |
| Version matrix | Accepted, including `method_exists()` skips in the two asset tests on the old-WordPress run only; `PHPCompatibilityWP` and `php -l` on PHP 7.4. PHP 7.4 with the WordPress 7.1 library runs the full suite without skips; with 6.7, centralised core-difference guards apply only below 7.0 and a test proves they are inert from 7.0. Goldens unchanged. | P5 as built |
| Multisite uninstall | Clears the current site only, as 1.x; documented in the readme FAQ. | P5 as built |
| Accessibility | Fixes that would change front-end baselines need approval first. The Prism default `.keyword` contrast (4.38:1) is an accepted exclusion, reported to the user. | P5 as built |
| Deviations | Custom `docker/php74` image, `make test.php74` / `test.php.matrix` names, multisite on port 80, E2E minimum run on `wordpress:6.7-php8.1-apache`, welcome guide disabled in fixtures: accepted. | P5 as built |
| Item 11 | This note and the "as released" paragraph at the top. | — |

### 12.14 Extra findings

| Finding | Fix | Test |
|---|---|---|
| F10: AJAX endpoints without nonce or capability check | P1c | `test-ajax-security.php` |
| F14: kb-btn CSS bound to the wrong option | P2a | `test-frontend-style.php` |
| F6: undeclared jQuery dependency | P2a, P2b (loader has no jQuery) | front-end E2E on the fixture classic theme without jQuery |
| Uninstall misses `_is_githuber_mathjax` | P4b | `test-uninstall.php` |
| F17: `image/jepg` | P4b | `test-remote-images.php` (JPEG saved with `.jpg`) |

---

## 13. Verified against the bundled WordPress (7.1.3) while writing

- `load_script_textdomain()` tries `<domain>-<locale>-<handle>.json` before the path hash (`wp-includes/l10n.php`).
- `WP_Script_Modules` has `script_module_data_<id>` (6.7), `get_queue()` (6.9), `get_registered()` (7.0) and translations for modules only from 7.0, hence the classic handle for the editor.
- `wp_get_script_tag()` passes attributes through `wp_script_attributes`.
- `wp-includes/js/autosave.js` reads `$( '#content' ).val()` for server autosave, local backup and the change check.
- `wp-admin/edit-form-advanced.php` asks `wp_editor_expand` before enabling editor expansion.

Verified for the round 2 revision, in a throwaway directory under the scratchpad with `node:22-bookworm-slim` (the image of the `node` service), nothing in the repository touched:

- A `package.json` with `@rokt33r/js-sequence-diagrams` 2.0.6-2, `raphael` 2.3.0, `underscore` 1.13.8, `flowchart.js` 1.18.1, `highlight.js` 11.12.0 and the `overrides` block of 6.4: `npm i` and then `npm ci` both succeed without git ("added 6 packages"). `npm ls --all` shows the sequence package using `raphael@2.3.0` and `underscore@1.13.8` (both "overridden"/"deduped") and `raphael` depending on `eve-raphael@0.5.0` from the registry.
- The package's `main` is `dist/sequence-diagram-min.js` (js-sequence-diagrams 2.0.1, BSD-2-Clause, `LICENCE` file included); its last statement exports `Diagram` through `module.exports` when `exports` exists, else as `root.Diagram`; it uses `_` and `Raphael` as globals.
- The 89 `highlight_theme` values (88 themes and `default`) of `src/Controllers/Setting.php` against `node_modules/highlight.js/styles`: the counts and the table in 8.3.
- `assets/js/jquery.toc.min.js` run with core's jQuery in jsdom on four heading sets: the outputs quoted in 6.6 (a first heading deeper than `h2` is kept, at the top level).
- In the code: the autosave condition of 5.4 (`Markdown::init()`, `HtmlToMarkdown::admin_init()`, `Register::init()`, `githuber_get_current_post_type()`); `Toc::front_enqueue_scripts()` declares `jquery` and is limited to `is_single()`; the role gate of `githuber_html2markdown`; the id and list algorithm of `assets/js/jquery.toc.min.js`; `Ctrl-K` is `code` in `editormd.keyMaps`; the two emoji hosts in `editormd.js` and the dictionary host in `assets/js/githuber-md.js`; the method calls in `tests/php/**` listed in 4.1.4; `make build` builds the Docker image.

Not verified, to be proven by the P2a spikes: that each rendering library bundles and runs under Vite 8 as described in 6.4, and that the sequence library draws correctly with `raphael` 2.3.0 and `underscore` 1.13.8 (its declared ranges are 2.1.x and 1.4.x; the site already runs it with core's underscore 1.13). Behaviour on WordPress 6.7 itself is taken from the `@since` tags of 7.1.3 and is checked by the P5 E2E matrix.
