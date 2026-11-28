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

* **動作要件：**WordPress 6.7 以上、PHP 7.4 以上。
* **エディター：**Editor.md に代わって CodeMirror 6 を採用しました。スペルチェック辞書、キーワード提案ツール、Editor.md のテーマはなくなりました。
* **CDN の廃止：**すべてのライブラリをプラグインに同梱しています。他のサイトからは何も読み込みません。
* **設定：**新しい Githuber MD メニューに「Dashboard」と「Settings」のページがあります。保存済みのオプションはそのまま引き継がれます。
* **セキュリティ：**コンテンツのフィルタリングが厳しくなりました。Markdown で書いたリンクは WordPress が許可する URL スキームだけを残し、フィルターなしの HTML を投稿できない投稿者の投稿は常にフィルタリングされます。

変更点の一覧は[変更履歴](https://wordpress.org/plugins/wp-githuber-md/#developers)をご覧ください。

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
| `make test.php` | PHPUnit：ゴールデンスナップショットと結合テスト |
| `make test.js` | Vitest のユニットテスト（先にビルドします） |
| `make test.e2e` | Playwright の E2E テスト：ブロックテーマですべてを実行し、続いてクラシックのフィクスチャテーマ `tests/e2e/fixtures/themes/githuber-classic` でフロントエンドのスペックを実行 |
| `make dist` | `dist/wp-githuber-md-<version>.zip` をビルドし（リリースワークフローも同じスクリプトを使います）、中身をチェック |

## ライセンス

GPLv3 以降
