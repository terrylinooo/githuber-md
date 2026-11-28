# Githuber MD：WordPress 的 Markdown 編輯器

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD 讓你用 Markdown 撰寫 WordPress 的文章和頁面。它把傳統編輯器的文字框換成 Markdown 編輯器（CodeMirror 6）加上即時預覽，並在你的網站上提供程式碼高亮、數學式、圖表、emoji 和目錄。

所有函式庫都隨外掛一起提供。不論是編輯器還是你的網站，都不會從其他伺服器載入任何東西。

## 運作方式

1. 你的 Markdown 儲存在 `wp_posts.post_content_filtered`。
2. 儲存時，Markdown 會轉換成 HTML，存進 `wp_posts.post_content`。訪客、RSS 訂閱和其他外掛看到的都是這份 HTML。
3. 在你的網站上，一支小小的指令碼會檢查每個頁面，只載入該頁需要的函式庫。在你啟用某項功能之前儲存的文章，不必重新儲存也能用上這項功能。

## 系統需求

* WordPress 6.7 以上（已測試至 7.1）
* PHP 7.4 以上

## 下載

| 來源 | 下載 |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub releases | https://github.com/terrylinooo/githuber-md/releases |

## 安裝

1. 在「外掛」頁面安裝外掛，或把 `wp-githuber-md` 資料夾上傳到 `/wp-content/plugins/`。
2. 在「外掛」頁面啟用外掛。
3. 到「Githuber MD」>「控制台」開啟功能，再到「Githuber MD」>「設定」調整細節。

## 功能

### 附即時預覽的 Markdown 編輯器

![分割模式下的編輯器](../../assets/images/readme/editor.png)

* 工具列和鍵盤快速鍵。
* 三種模式：只編輯、分割畫面、只預覽。
* 全螢幕、行號，以及淺色或深色主題。
* 預覽由伺服器產生，方式和產生已儲存文章完全相同，所以你看到的程式碼高亮、數學式和圖表，就是發佈後的樣子。
* 工具列提供「閱讀更多」（`<!--more-->`）和「分頁」（`<!--nextpage-->`）按鈕。

### 貼上或拖放圖片

![把圖片貼進編輯器](../../assets/images/readme/image-paste.png)

把圖片貼上或拖放到編輯器裡就會上傳。圖片可以存到：

* 媒體庫；
* uploads 資料夾；
* Imgur、sm.ms 或 Chevereto。

圖片的 Markdown 會插入在你貼上的位置。

### HTML 轉 Markdown

![把 HTML 文章轉換成 Markdown](../../assets/images/readme/html-to-markdown.png)

以 HTML 撰寫的文章會顯示「轉換成 Markdown」提示。編輯器旁的「HTML 轉 Markdown」方塊則會轉換編輯器裡目前的文字。

### 在你的網站上

每張圖都是整個瀏覽器視窗；點一下可以看原尺寸。

| 截圖 | 功能 |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="程式碼高亮"></a> | **程式碼高亮**<br>Prism 或 highlight.js，附複製按鈕。 |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="數學式"></a> | **數學式**<br>KaTeX 或 MathJax。 |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>用 Mermaid 語法撰寫的圖表。 |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="流程圖"></a> | **流程圖**<br>由 flowchart.js 繪製的流程圖。 |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="循序圖"></a> | **循序圖**<br>以文字撰寫的 UML 循序圖。 |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="目錄"></a> | **目錄**<br>放在文章內，或做成小工具。 |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="待辦清單和 emoji"></a> | **待辦清單和 emoji**<br>GitHub 風格的待辦清單，以及由 `:shortcode:` 轉成的 Unicode emoji。 |

### 控制台和設定

![控制台](../../assets/images/readme/dashboard.png)

「Githuber MD」選單裡有一個「控制台」，每項功能各有一張卡片：可以開啟或關閉、看它影響哪些地方，並打開它的設定。「設定」頁面則分成多個分頁。

![設定：編輯器分頁](../../assets/images/readme/settings-editor.png)

### 其他

* Markdown Extra、附說明文字的 HTML5 figure，以及行內程式碼的鍵盤按鍵樣式。
* 可以針對單篇文章開啟或關閉 Markdown。支援區塊編輯器和自訂文章類型。
* 可選擇在儲存時把遠端圖片下載到你的 uploads 資料夾。
* 對 Markdown 進行 Yoast SEO 可讀性分析。
* 所有編輯器工具都透過 REST API（`githuber-md/v1`）執行，並檢查使用者的權限。
* 翻譯：繁體中文（zh_TW）和簡體中文（zh_CN）。

## 從 1.x 升級

2.0.0 版把整個外掛重新寫過。升級不會變更你的文章。1.x 使用者會注意到的差異：

| 項目 | 變更內容 |
| --- | --- |
| 系統需求 | WordPress 6.7 和 PHP 7.4 以上。在較舊的版本上，外掛只會顯示一則提示，不做其他事；已發佈的文章照常顯示。 |
| 文章 | 升級不會變更已儲存的文章。Markdown 仍然存在 `post_content_filtered`，HTML 存在 `post_content`，和以前一樣。 |
| 編輯器 | 以 CodeMirror 6 取代 Editor.md，提供工具列、鍵盤快速鍵、編輯／分割／預覽模式、全螢幕、圖片貼上與拖放，以及媒體視窗。沒有可以切回舊版的設定（`editor_engine` 選項只在開發期間存在過）。以 HTML 撰寫的文章會顯示「轉換成 Markdown」提示。 |
| 移除的編輯器工具 | 拼字檢查字典（改用瀏覽器內建的拼字檢查）、關鍵字建議工具、Editor.md 主題（編輯器現在只有淺色或深色）、工具列主題、「HTML decode」選項，以及日期／時間、HTML 實體、參考連結和 emoji 選擇器按鈕。Ctrl/Cmd-K 現在是「連結」。 |
| 預覽 | 由伺服器以和儲存時相同的程式碼產生，所以和儲存後的文章一模一樣。`[toc]` 會照字面顯示，和網站上一樣。從未顯示過的嵌入內容，在文章被瀏覽過之前會顯示成連結。預覽不會寫入任何資料，也不會向其他網站發出請求。 |
| 不再使用 CDN | 所有函式庫都和外掛打包在一起。`cdnjs`／`jsDelivr` 選項已經移除，已儲存的值會被忽略。不論在編輯器還是前台，都不會從其他網站載入任何東西。 |
| 載入方式 | 前台只有一支小小的指令碼；函式庫只在需要的頁面載入。在模組啟用前儲存的文章，現在不必重新儲存就能用上它。彙整頁面會轉譯每篇文章的區塊。套件大小約為 1.x 的一半。 |
| 程式碼高亮 | Prism 1.30 和 highlight.js 11（class 名稱改變；部分 highlight.js 主題更名）。兩者都開啟時只會執行 Prism，設定頁面也會這樣儲存。複製按鈕放在 `<pre>` 外面，所以程式碼區塊左側會稍微窄一點。 |
| 數學式 | KaTeX 0.19；MathJax 3 由外掛提供（沒有右鍵選單）。 |
| 圖表 | Mermaid 12（新的預設外觀，節點較寬）。開啟 Prism 時 Mermaid 不會再壞掉。有錯誤的圖表會保留原始文字而不是顯示錯誤圖片，也不會影響其他圖表。flowchart.js 和循序圖已更新。 |
| Emoji | `:shortcode:` 會轉成放在 `span.githuber-md-emoji` 裡的 Unicode 字元（針對 `.post .emoji` 寫的自訂 CSS 必須修改），而且只在文章內容中轉換。沒有對應 Unicode emoji 的名稱（例如 `:octocat:`）會保留為文字。 |
| 目錄 | 支援區塊佈景主題，會列出文章的標題，id 從 `toc-0` 開始；傳統佈景主題上的 id 不變。目錄連結一律指向標題最終的 id。小工具仍然只在單篇文章顯示。 |
| 在新分頁開啟連結 | 支援區塊佈景主題，並加上 `rel="noopener"`。 |
| 設定 | 新增頂層的「Githuber MD」選單：一個「控制台」，每項功能各有一張卡片（開啟或關閉、看它影響哪些地方、打開它的設定），以及分成多個分頁的「設定」頁面。舊的「設定」>「WP Githuber MD」網址會開啟控制台。變更會在你按下「儲存」時，透過 REST 路由 githuber-md/v1/settings 存下；只會寫入你變更過的選項，所以從未儲存過的選項意義不變。已儲存的選項會原樣讀取；已移除的選項會在其所屬群組儲存時刪除。未設定的選項會顯示它實際的行為。文章類型清單只列出有管理畫面的類型。「關於」分頁變短了。 |
| 工具和權限 | 單篇文章開關、HTML 轉 Markdown 和圖片貼上都改用 REST API（`githuber-md/v1`），並依權限（`edit_post`、`publish_posts`、`upload_files`）判斷，而不是依角色名稱。HTML 轉 Markdown 不會再刪掉雙引號。圖片貼上接受 PNG、JPEG、GIF 和 WebP，會檢查檔案的實際內容和上傳大小限制，上傳到 Imgur、sm.ms 和 Chevereto 時改用 WordPress HTTP API 並驗證憑證。 |
| 把文章切換到視覺化編輯器 | 從視覺化編輯器儲存後，現在會取代 Markdown 原始內容（較早的修訂版本仍保有它）。開啟「預設使用視覺化編輯器」時，已經是 Markdown 的文章仍會以 Markdown 編輯器開啟，還不是 Markdown 的文章則以 HTML 儲存。 |
| 遠端圖片下載 | 使用 WordPress HTTP API，拒絕私人和本機位址（包括作為重新導向目標時），只接受 PNG、JPEG、GIF 和 WebP，下載失敗時不更動網址。 |
| 安全性 | 用 Markdown 語法寫的連結和圖片，只保留 WordPress 允許的 URL 協定（圖片另外允許圖片 data URI）；其他協定對所有使用者一律清空。不以 Markdown 編輯的文章，儲存結果和 WordPress 本身完全相同。行內數學式裡的 `<` 會存成 `&lt;`。MathJax 啟用 Safe 擴充，`\href` 只接受 http 和 https。流程圖節點只保留一般連結，不再執行 `:$function` 點擊回呼。只有能上傳檔案的使用者才會複製遠端圖片。Markdown 文章的 HTML 也會依作者的權限過濾：作者不能發佈未過濾 HTML 時，編輯或管理員存檔一樣會過濾（要在這種文章裡保留 iframe 或 script，請先把作者改成自己）。 |
| 已移除 | 留言 Markdown 的程式碼（從來沒有正常運作過）、除錯模式、XML-RPC 程式碼（從來沒有執行過），以及所有 admin-ajax 端點。 |
| 管理後台 | 外掛不再在每個管理畫面加入樣式表。修訂版本畫面會把 Markdown 欄位標示為「Markdown 內容」。 |
| 翻譯 | 繁體中文（zh_TW）和簡體中文（zh_CN）涵蓋所有字串，包括編輯器。 |
| 開發者 | 全域函式 `githuber_get_current_post_id()`、`githuber_get_current_post_type()`、`githuber_current_user_can()` 和 `githuber_load_view()` 已棄用：它們仍然存在，會記錄棄用通知，並將在之後的主要版本移除。`githuber_get_option()` 保留。新的 filter：`githuber_md_supported_post_types`、`githuber_md_content_selector`、`githuber_md_preview_max_bytes`、`githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`；拼錯的 `githuber_md_suppot_post_types` 仍然有效。 |
| 解除安裝 | 開啟「清除所有設定」時，解除安裝也會移除 MathJax 的文章 meta。在多站網路上只會清理執行解除安裝的那個網站。 |

## 常見問題

**解除安裝會移除什麼？** 只有在開啟「清除所有設定」（一般分頁）時，才會刪除外掛的選項和文章 meta。文章內容，包括 Markdown，永遠不會被刪除。在多站網路上，解除安裝只會清理執行它的那個網站；其他網站的選項和文章 meta 都會保留。

**我把一篇文章切換到視覺化編輯器了，它的 Markdown 會怎樣？** 當你從視覺化編輯器儲存文章時，它的 HTML 會取代 Markdown 原始內容。先前儲存的修訂版本仍保有 Markdown，可以還原。

## 作者

[Terry L.](https://terryl.in) · [部落格](https://terryl.in/zh-tw/blog)

## 開發

主機上只需要 Docker 和 Make；PHP、Composer 和 Node 都在容器裡執行。

```
make setup     # build images, start containers, install dependencies and WordPress
```

前往 `http://localhost:8000`，用 `admin` / `admin` 登入。設定 `WP_PORT=8080` 可以改用其他連接埠。執行 `make help` 可以看到所有 target。

| 指令 | 用途 |
|---|---|
| `make assets` | 用 Vite 把前端建置到 `build/`（`make assets.watch` 會在檔案變更時重新建置） |
| `make lint` | WordPress 程式碼標準（PHPCS 搭配 WPCS 和 PHPCompatibilityWP，針對 PHP 7.4+）和 ESLint（`@wordpress/eslint-plugin`） |
| `make lint.php74` | 在 `php:7.4-cli` 中對發行 zip 裡的每個 PHP 檔案執行 `php -l` |
| `make test.php` | PHPUnit：golden 快照和整合測試 |
| `make compat.install` / `make test.php.matrix` | 在 PHP 7.4 上執行 PHPUnit：分別對 WordPress 7.1 測試函式庫（不略過任何測試）和最低版本 WordPress 6.7（`tests/compat/`；`make test.php74 COMPAT_WP=wp67` 只跑其中一組） |
| `make test.js` | Vitest 單元測試（會先建置） |
| `make test.e2e` | Playwright 端對端測試：所有測試在區塊佈景主題上跑一次，再把前台測試在傳統測試佈景主題 `tests/e2e/fixtures/themes/githuber-classic` 上跑一次 |
| `make test.e2e.min` | 同一組測試在 WordPress 6.7 上執行，使用用完即丟的 Compose 專案 |
| `make i18n` / `make i18n.check` | 重新產生 POT 和編輯器的 JSON 翻譯檔／檢查它們是否為最新 |
| `make dist` | 建置 `dist/wp-githuber-md-<version>.zip`（發行流程使用同一支指令碼）並檢查內容 |
| `make test.dist` | 在用完即丟的 Compose 專案中，把該 zip 安裝到全新的 WordPress 上，並執行 `@dist` 冒煙測試 |
| `make test.multisite` | 在用完即丟的多站網路（`http://localhost`，連接埠 80）上全網路安裝該 zip，並執行 `@multisite` 冒煙測試 |
| `make wp.profile PROFILE=defaults` | 套用 `tests/golden/profiles.php` 中的設定組合 |
| `make readme.screenshots` | 從執行中的網站重新拍攝 `assets/images/readme/` 裡的 README 圖片（`tests/e2e/readme.spec.js`） |

**程式碼結構。** PHP 位於 `src/`，使用 `Githuber` 命名空間和 WordPress 風格的檔名（`Githuber\Post\Save_Handler` 對應 `src/post/class-save-handler.php`；見 `src/class-autoloader.php`）：`markdown/` 把 Markdown 轉成 HTML，`post/` 放儲存、編輯和修訂版本的 hook，`rest/` 是 REST API，`uploads/` 是圖片上傳後端，`admin/` 是 wp-admin 的串接、設定頁面和 meta box，`frontend/` 是前台輸出，`views/` 是範本。`admin/class-admin-page.php` 提供「控制台」和「設定」應用程式（`resources/js/admin`，使用 WordPress 內建的 React，Tailwind 範圍限定在 `#githuber-md-admin`），`rest/class-settings-controller.php` 負責儲存它的選項。`src/deprecated.php` 保留四個 1.x 全域函式作為已棄用的相容層。`docs/architecture.md` 是設計文件。

**前端。** `resources/js` 是原始碼：`frontend/index.js` 是外掛唯一放到頁面上的指令碼（只有幾 KB 的 script module）；它讀取設定，找出頁面需要什麼，再按需匯入功能區塊（`features/*.js`：Prism 或 highlight.js、複製按鈕、連結目標、KaTeX、MathJax 3、Mermaid、flowchart、循序圖、emoji、目錄）。`editor/` 是 CodeMirror 6 編輯器，`admin/` 是「控制台」和「設定」應用程式（元件移植自 Airygen SEO）。不使用 jQuery。所有函式庫都來自 `node_modules`，由 Vite 打包到 `build/`（不在 Git 中；由 `make dist` 和發行流程建置）。`build/entries.php` 告訴 PHP 帶雜湊值的入口檔案。不會從其他主機載入任何檔案。

**Golden 快照。** `tests/golden/fixtures/*.md` 會在 `tests/golden/profiles.php` 的每個設定組合下儲存；寫進資料庫的內容、編輯器拿回的內容和訪客看到的內容，都會和 `tests/golden/expected/` 比對。它們是既有文章的相容性契約。只有在刻意變更輸出時，才用 `make test.golden.update` 更新，並檢查 diff。

**更新快照。** 每種快照都有自己的重寫方式；只在刻意變更輸出時執行，並在保留之前檢查 diff。

| 快照 | 位置 | 重寫方式 |
|---|---|---|
| Golden 儲存、顯示和資源輸出 | `tests/golden/expected/` | `make test.golden.update`（刪除該資料夾，再以 `GOLDEN_UPDATE=1` 重新執行 `--group golden`） |
| 各設定組合的前台行內 CSS（`md-style`） | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style`（`make test.golden.update` 不會動到這些） |
| 錄製的 HTTP 回應（oEmbed） | `tests/php/fixtures/http/` | 手動重新抓取網址並取代檔案。PHPUnit 測試永遠不連網：任何沒有錄製回應的 HTTP 請求都會讓測試失敗。 |
| E2E 截圖（每個功能區塊和佈景主題各一張，加上整篇文章） | `tests/e2e/__screenshots__/` | `make test.e2e.update`（兩種佈景主題） |

**探測指令碼。** `tests/php/fixtures/probes/` 放的是測試會在新的 PHP 程序中執行的指令碼，處理在 PHPUnit 裡做不到的事：系統需求提示是在載入外掛主檔案時決定的（`admin-notices.php`，由 `test-requirements.php` 使用），而 `uninstall.php` 需要常數 `WP_UNINSTALL_PLUGIN`，這個常數一旦定義就會在整個執行期間保持定義（`uninstall.php`，由 `test-uninstall.php` 使用）。它們讀取 PHPUnit 的測試資料庫，寫入的任何東西都會復原，並把結果印成最後一行 `GITHUBER_PROBE <JSON>`。要除錯時，在測試資料庫存在期間手動執行，例如 `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`。

**翻譯。** `languages/` 放 POT、`zh_TW` 和 `zh_CN` 翻譯目錄，以及編輯器的 JSON 檔案。修改字串之後：執行 `make i18n`、翻譯新的條目、編譯 `.mo` 檔（`msgfmt`）、再執行一次 `make i18n`；`tests/js/translations.test.js` 會檢查每個條目都已翻譯。

## 授權

GPLv3 或更新版本
