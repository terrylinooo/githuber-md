# Githuber MD：WordPress 用 Markdown エディター

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD を使うと、WordPress の投稿や固定ページを Markdown で書けます。クラシックエディターのテキスト欄を Markdown エディター（CodeMirror 6）とライブプレビューに置き換え、サイト側ではコードハイライト、数式、図、絵文字、目次を表示します。

ライブラリはすべてプラグインに同梱されています。エディターもサイトも、外部のサーバーから何も読み込みません。

## 仕組み

1. Markdown は `wp_posts.post_content_filtered` に保存されます。
2. 保存時に Markdown が HTML に変換され、`wp_posts.post_content` に保存されます。訪問者、フィード、ほかのプラグインが目にするのはこの HTML です。
3. サイト側では小さなスクリプトが 1 つだけ各ページを調べ、そのページに必要なライブラリだけを読み込みます。機能を有効にする前に保存した投稿でも、保存し直さずにその機能が使えます。

## 動作要件

* WordPress 6.7 以降（7.1 までテスト済み）
* PHP 7.4 以降

## ダウンロード

| 入手先 | ダウンロード |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub releases | https://github.com/terrylinooo/githuber-md/releases |

## インストール

1. 「プラグイン」画面からプラグインをインストールするか、`wp-githuber-md` フォルダーを `/wp-content/plugins/` にアップロードします。
2. 「プラグイン」画面で有効化します。
3. 「Githuber MD > Dashboard」で機能をオンにし、「Githuber MD > Settings」で細かく調整します。

## 機能

### ライブプレビュー付き Markdown エディター

![分割モードのエディター](../../assets/images/readme/editor.png)

* ツールバーとキーボードショートカット。
* 3 つのモード：編集のみ、分割、プレビューのみ。
* 全画面表示、行番号、ライトテーマとダークテーマ。
* プレビューは保存済みの投稿と同じ方法でサーバーが描画するので、コードハイライト、数式、図は公開時とまったく同じ見た目で確認できます。
* 「Read more」（`<!--more-->`）と「Page break」（`<!--nextpage-->`）のツールバーボタン。

### 画像の貼り付けとドロップ

![エディターに画像を貼り付ける](../../assets/images/readme/image-paste.png)

エディターに画像を貼り付けるかドロップすると、アップロードされます。保存先は次から選べます。

* メディアライブラリ
* uploads フォルダー
* Imgur、sm.ms、Chevereto

画像の Markdown は貼り付けた位置に挿入されます。

### HTML から Markdown へ

![HTML の投稿を Markdown に変換する](../../assets/images/readme/html-to-markdown.png)

HTML で書かれた投稿には「Convert to Markdown」の通知が表示されます。エディターの横にある「HTML to Markdown」ボックスは、エディター内のテキストをそのまま変換します。

### サイト側の表示

どの画像もブラウザーウィンドウ全体を写したものです。クリックすると原寸で表示されます。

| スクリーンショット | 機能 |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="コードハイライト"></a> | **コードハイライト**<br>Prism または highlight.js。コピーボタン付き。 |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="数式"></a> | **数式**<br>KaTeX または MathJax。 |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Mermaid 記法で書いた図やグラフ。 |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="フローチャート"></a> | **フローチャート**<br>flowchart.js で描くフローチャート。 |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="シーケンス図"></a> | **シーケンス図**<br>テキストで書く UML シーケンス図。 |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="目次"></a> | **目次**<br>投稿内、またはウィジェットとして表示。 |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="タスクリストと絵文字"></a> | **タスクリストと絵文字**<br>GitHub 風のタスクリストと、`:shortcode:` から変換される Unicode 絵文字。 |

### ダッシュボードと設定

![ダッシュボード](../../assets/images/readme/dashboard.png)

「Githuber MD」メニューには「Dashboard」があり、機能ごとにカードが並んでいます。カードから機能のオン／オフを切り替え、影響する範囲を確認し、その設定を開けます。「Settings」ページはタブで分かれています。

![設定：Editor タブ](../../assets/images/readme/settings-editor.png)

### その他

* Markdown Extra、キャプション付きの HTML5 figure、インラインコードのキーボードキー風スタイル。
* 投稿ごとに Markdown のオン／オフを切り替え可能。ブロックエディターとカスタム投稿タイプにも対応します。
* 保存時に外部の画像を uploads フォルダーにダウンロードすることもできます（任意）。
* Markdown に対する Yoast SEO の読みやすさ分析。
* エディターのツールはすべて REST API（`githuber-md/v1`）で動作し、ユーザーの権限をチェックします。
* 翻訳：繁体字中国語（zh_TW）と簡体字中国語（zh_CN）。

## 1.x からのアップグレード

バージョン 2.0.0 はプラグイン全体を書き直したものです。アップグレードしても投稿は変更されません。1.x のユーザーが気づく変更点は次のとおりです。

| 項目 | 変更内容 |
| --- | --- |
| 動作要件 | WordPress 6.7 以降、PHP 7.4 以降。古いバージョンではプラグインは通知を表示するだけで、ほかには何もしません。公開済みの投稿はそのまま表示されます。 |
| 投稿 | 保存済みの投稿はアップグレードで変更されません。これまでどおり Markdown は `post_content_filtered`、HTML は `post_content` に保存されます。 |
| エディター | Editor.md に代わって CodeMirror 6 を採用しました。ツールバー、キーボードショートカット、編集／分割／プレビューのモード、全画面表示、画像の貼り付けとドロップ、メディアモーダルを備えています。元に戻す設定はありません（`editor_engine` オプションは開発中にだけ存在していました）。HTML で書かれた投稿には「Convert to Markdown」の通知が表示されます。 |
| 削除されたエディターツール | スペルチェック辞書（ブラウザー自身のスペルチェックを使います）、キーワード提案ツール、Editor.md のテーマ（エディターはライトかダークのみになりました）、ツールバーのテーマ、「HTML decode」オプション、そして日付／時刻、HTML エンティティ、参照リンク、絵文字ピッカーの各ボタン。Ctrl/Cmd-K は「link」になりました。 |
| プレビュー | 保存時と同じコードでサーバーが描画するため、保存後の投稿と同じになります。`[toc]` はサイトと同じく文字どおりに表示されます。一度も表示されたことのない埋め込みは、投稿が閲覧されるまでリンクとして表示されます。プレビューは何も書き込まず、外部サイトへのリクエストも行いません。 |
| CDN の廃止 | ライブラリはすべてプラグインに同梱されています。`cdnjs`／`jsDelivr` の選択肢はなくなり、保存済みの値は無視されます。エディターでもフロントエンドでも、外部サイトから何も読み込みません。 |
| 読み込み | フロントエンドには小さなスクリプトが 1 つだけで、ライブラリは必要なページでのみ読み込まれます。モジュールを有効にする前に保存した投稿も、保存し直さずにそのモジュールが使えるようになりました。アーカイブページではすべての投稿のブロックが描画されます。パッケージのサイズは 1.x の約半分です。 |
| ハイライト | Prism 1.30 と highlight.js 11（クラス名が変わり、highlight.js のテーマの一部は名前が変わりました）。両方がオンの場合は Prism だけが動作し、設定ページにもそのように保存されます。コピーボタンは `<pre>` の外側に置かれるため、コードブロックの左側が少し狭くなります。 |
| 数式 | KaTeX 0.19。MathJax 3 はプラグインから提供されます（右クリックメニューなし）。 |
| 図 | Mermaid 12（新しいデフォルトの外観で、ノードが広くなりました）。Prism がオンでも Mermaid が壊れなくなりました。エラーのある図はエラー画像ではなく元のテキストを残し、ほかの図の表示を止めません。flowchart.js とシーケンス図も更新されました。 |
| 絵文字 | `:shortcode:` は `span.githuber-md-emoji` 内の Unicode 文字になります（`.post .emoji` 向けのカスタム CSS は書き換えが必要です）。変換されるのは投稿本文の中だけです。対応する Unicode 絵文字のない名前（`:octocat:` など）はテキストのまま残ります。 |
| 目次 | ブロックテーマで動作し、記事の見出しを `toc-0` から始まる id で一覧にします。クラシックテーマでの id は変わりません。目次のリンクは常に見出しの最終的な id を指します。ウィジェットは引き続き個別投稿でのみ表示されます。 |
| リンクを新しいタブで開く | ブロックテーマで動作し、`rel="noopener"` を付けます。 |
| 設定 | 新しくトップレベルの「Githuber MD」メニューができました。機能ごとにカードが並ぶ「Dashboard」（オン／オフの切り替え、影響範囲の確認、設定を開く）と、タブで分かれた「Settings」ページがあります。以前の「設定 > WP Githuber MD」のアドレスはダッシュボードを開きます。変更は「Save」をクリックしたときに REST ルート githuber-md/v1/settings を通じて保存されます。書き込まれるのは変更したオプションだけなので、一度も保存していないオプションの意味は変わりません。保存済みのオプションはそのまま読み込まれ、削除されたオプションはそのグループを保存したときに破棄されます。未設定のオプションには実際の動作が表示されます。投稿タイプの一覧には管理画面のあるタイプだけが表示されます。「About」タブは短くなりました。 |
| ツールと権限 | 投稿ごとの切り替え、HTML to Markdown、画像の貼り付けは REST API（`githuber-md/v1`）を使い、ロール名ではなく権限（`edit_post`、`publish_posts`、`upload_files`）に従います。HTML to Markdown がダブルクォートを削除しなくなりました。画像の貼り付けは PNG、JPEG、GIF、WebP を受け付け、ファイルの実際の内容とアップロードサイズの上限をチェックします。Imgur、sm.ms、Chevereto へのアップロードは、証明書を検証する WordPress HTTP API を通して送信します。 |
| 投稿をリッチエディターに切り替えた場合 | リッチエディターから保存すると、Markdown のソースが置き換えられるようになりました（それ以前のリビジョンには残ります）。「rich editor by default」がオンのときも、すでに Markdown の投稿は引き続き Markdown エディターで開き、まだ Markdown でない投稿は HTML として保存されます。 |
| 外部画像の取得 | WordPress HTTP API を使い、プライベートアドレスとローカルアドレスを拒否し（リダイレクト先の場合も同様）、PNG、JPEG、GIF、WebP だけを受け付けます。ダウンロードに失敗した場合は URL をそのまま残します。 |
| セキュリティ | Markdown 記法で書いたリンクと画像は、WordPress が許可する URL スキームだけを残します（画像は画像の data URI も可）。それ以外のスキームは、どのユーザーでも空になります。Markdown で編集しない投稿は、WordPress 本体とまったく同じ内容で保存されます。インライン数式中の `<` は `&lt;` として保存されます。MathJax は Safe 拡張を有効にして動作し、`\href` は http と https のみ受け付けます。フローチャートのノードは通常のリンクだけを残し、`:$function` のクリックコールバックは実行されなくなりました。リモート画像のコピーは、ファイルをアップロードできるユーザーに限られます。Markdown 投稿の HTML は投稿者の権限にも合わせてフィルタリングされます。投稿者がフィルターなしの HTML を投稿できない場合は、編集者や管理者が保存してもフィルタリングされます（そうした投稿に iframe や script を残すには、先に自分を投稿者にしてください）。 |
| 削除 | コメントの Markdown のコード（一度も動作していませんでした）、デバッグモード、XML-RPC のコード（一度も実行されていませんでした）、admin-ajax のエンドポイントすべて。 |
| 管理画面 | プラグインがすべての管理画面にスタイルシートを追加することはなくなりました。リビジョン画面では Markdown のフィールドに「Markdown content」というラベルが付きます。 |
| 翻訳 | 繁体字中国語（zh_TW）と簡体字中国語（zh_CN）は、エディターを含むすべての文字列を翻訳済みです。 |
| 開発者向け | グローバル関数 `githuber_get_current_post_id()`、`githuber_get_current_post_type()`、`githuber_current_user_can()`、`githuber_load_view()` は非推奨になりました。関数は残っていて非推奨の通知をログに記録し、今後のメジャーバージョンで削除されます。`githuber_get_option()` は残ります。新しいフィルター：`githuber_md_supported_post_types`、`githuber_md_content_selector`、`githuber_md_preview_max_bytes`、`githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`。綴りを誤った `githuber_md_suppot_post_types` も引き続き動作します。 |
| アンインストール | 「Clear all Settings」がオンの場合、アンインストール時に MathJax の投稿メタも削除されます。マルチサイトでは、実行したサイトだけをクリーンアップします。 |

## よくある質問

**アンインストールで何が削除されますか？** プラグインのオプションと投稿メタが削除されるのは、「Clear all Settings」（「General」タブ）がオンの場合だけです。Markdown を含む投稿の本文が削除されることはありません。マルチサイトネットワークでは、アンインストールは実行したサイトだけをクリーンアップし、ほかのサイトのオプションと投稿メタはそのまま残ります。

**投稿をリッチエディターに切り替えました。Markdown はどうなりますか？** リッチエディターから投稿を保存すると、その HTML が Markdown のソースを置き換えます。それまでに保存されたリビジョンには Markdown が残っているので、復元できます。

## 作者

[Terry L.](https://terryl.in) · [ブログ](https://terryl.in/ja/blog)

## 開発

ホストに必要なのは Docker と Make だけです。PHP、Composer、Node はコンテナー内で動きます。

```
make setup     # build images, start containers, install dependencies and WordPress
```

`http://localhost:8000` を開き、`admin` / `admin` でログインします。別のポートを使うには `WP_PORT=8080` を設定します。すべてのターゲットは `make help` で確認できます。

| コマンド | 内容 |
|---|---|
| `make assets` | Vite でフロントエンドを `build/` にビルドします（`make assets.watch` は変更があるたびに再ビルド） |
| `make lint` | WordPress コーディング規約（PHP 7.4+ 向けに WPCS と PHPCompatibilityWP を使う PHPCS）と ESLint（`@wordpress/eslint-plugin`） |
| `make lint.php74` | `php:7.4-cli` でリリース zip 内のすべての PHP ファイルに `php -l` を実行 |
| `make test.php` | PHPUnit：ゴールデンスナップショットと結合テスト |
| `make compat.install` / `make test.php.matrix` | PHP 7.4 で PHPUnit を実行：WordPress 7.1 のテストライブラリ（スキップなし）と、最低要件の WordPress 6.7 に対して（`tests/compat/`。`make test.php74 COMPAT_WP=wp67` で片方だけ実行） |
| `make test.js` | Vitest のユニットテスト（先にビルドします） |
| `make test.e2e` | Playwright の E2E テスト：ブロックテーマですべてを実行し、続いてクラシックのフィクスチャテーマ `tests/e2e/fixtures/themes/githuber-classic` でフロントエンドのスペックを実行 |
| `make test.e2e.min` | 同じテスト一式を、使い捨ての Compose プロジェクトの WordPress 6.7 で実行 |
| `make i18n` / `make i18n.check` | POT とエディターの JSON 翻訳を再生成／それらが最新かどうかをチェック |
| `make dist` | `dist/wp-githuber-md-<version>.zip` をビルドし（リリースワークフローも同じスクリプトを使います）、中身をチェック |
| `make test.dist` | 使い捨ての Compose プロジェクトでクリーンな WordPress にその zip をインストールし、`@dist` スモークテストを実行 |
| `make test.multisite` | `http://localhost`（ポート 80）の使い捨てマルチサイトにその zip をネットワーク全体でインストールし、`@multisite` スモークテストを実行 |
| `make wp.profile PROFILE=defaults` | `tests/golden/profiles.php` の設定プロファイルを適用 |
| `make readme.screenshots` | 起動中のサイトから `assets/images/readme/` の README 画像を撮り直す（`tests/e2e/readme.spec.js`） |

**コードの構成。** PHP は `src/` 以下にあり、`Githuber` 名前空間と WordPress 流のファイル名を使います（`Githuber\Post\Save_Handler` は `src/post/class-save-handler.php`。`src/class-autoloader.php` を参照）。`markdown/` は Markdown を HTML に変換し、`post/` は保存・編集・リビジョンのフック、`rest/` は REST API、`uploads/` は画像アップロードのバックエンド、`admin/` は wp-admin への組み込み・設定ページ・メタボックス、`frontend/` はフロントエンドの出力、`views/` はテンプレートです。`admin/class-admin-page.php` が Dashboard と Settings のアプリ（`resources/js/admin`。WordPress の React を使い、Tailwind は `#githuber-md-admin` にスコープ）を提供し、`rest/class-settings-controller.php` がそのオプションを保存します。`src/deprecated.php` には 1.x のグローバル関数 4 つが非推奨のシムとして残っています。設計は `docs/architecture.md` にあります。

**フロントエンド。** ソースは `resources/js` です。`frontend/index.js` はプラグインがページに置く唯一のスクリプト（数 KB のスクリプトモジュール）で、設定を読み込み、ページに必要なものを見つけて、機能ごとのチャンク（`features/*.js`：Prism または highlight.js、コピーボタン、リンクのターゲット、KaTeX、MathJax 3、Mermaid、flowchart、シーケンス図、絵文字、目次）を必要に応じてインポートします。`editor/` は CodeMirror 6 エディター、`admin/` は Dashboard と Settings のアプリです（コンポーネントは Airygen SEO から移植）。jQuery は使いません。ライブラリはすべて `node_modules` から取り込み、Vite が `build/` にバンドルします（Git には含まれず、`make dist` とリリースワークフローがビルドします）。`build/entries.php` がハッシュ付きのエントリーファイルを PHP に伝えます。ほかのホストからファイルを読み込むことはありません。

**ゴールデンスナップショット。** `tests/golden/fixtures/*.md` を `tests/golden/profiles.php` のすべてのプロファイルで保存し、データベースに入る内容、エディターに返る内容、訪問者に表示される内容を `tests/golden/expected/` と比較します。これが既存の投稿に対する互換性の約束です。出力の変更が意図したものである場合にだけ `make test.golden.update` で更新し、差分をレビューしてください。

**スナップショットの更新。** スナップショットの種類ごとに書き換え方法が異なります。意図した出力の変更の場合にだけ実行し、残す前に差分をレビューしてください。

| スナップショット | 場所 | 書き換え方法 |
|---|---|---|
| ゴールデンの保存・表示・アセット出力 | `tests/golden/expected/` | `make test.golden.update`（フォルダーを削除してから、`GOLDEN_UPDATE=1` で `--group golden` を再実行） |
| プロファイルごとのフロントエンドのインライン CSS（`md-style`） | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style`（`make test.golden.update` はこれらに触れません） |
| 記録した HTTP レスポンス（oEmbed） | `tests/php/fixtures/http/` | URL を手動で取得し直し、ファイルを置き換えます。PHPUnit のテストは決してネットワークに接続しません。記録済みのレスポンスがない HTTP リクエストはテストを失敗させます。 |
| E2E スクリーンショット（機能ブロックとテーマごとに 1 枚、加えて投稿全体） | `tests/e2e/__screenshots__/` | `make test.e2e.update`（両方のテーマ） |

**プローブスクリプト。** `tests/php/fixtures/probes/` には、テストが新しい PHP プロセスで実行するスクリプトが入っています。PHPUnit の中ではできないことのためのものです。動作要件の通知はプラグインのメインファイルが読み込まれる時点で決まります（`admin-notices.php`、`test-requirements.php` が使用）。また `uninstall.php` には定数 `WP_UNINSTALL_PLUGIN` が必要ですが、これを定義すると実行の残りの間ずっと定義されたままになります（`uninstall.php`、`test-uninstall.php` が使用）。スクリプトは PHPUnit のテストデータベースを読み、書き込んだものはすべてロールバックし、結果を最終行 `GITHUBER_PROBE <JSON>` として出力します。デバッグするには、テストデータベースが存在する間に手動で実行します。例：`docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`。

**翻訳。** `languages/` には POT、`zh_TW` と `zh_CN` のカタログ、エディターの JSON ファイルがあります。文字列を変更したら、`make i18n` を実行し、新しいエントリーを翻訳し、`.mo` ファイルをコンパイルして（`msgfmt`）、もう一度 `make i18n` を実行します。`tests/js/translations.test.js` がすべてのエントリーが翻訳済みかどうかをチェックします。

## ライセンス

GPLv3 以降
