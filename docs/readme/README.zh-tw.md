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

* **系統需求：**WordPress 6.7 和 PHP 7.4 以上。
* **編輯器：**CodeMirror 6 取代 Editor.md。拼字檢查字典、關鍵字建議工具和 Editor.md 佈景主題已移除。
* **不再使用 CDN：**所有函式庫都隨外掛提供，不會從其他網站載入任何東西。
* **設定：**新的 Githuber MD 選單，有「控制台」和「設定」兩個頁面。你已儲存的選項會保留。
* **安全性：**內容過濾更嚴格。用 Markdown 寫的連結只保留 WordPress 允許的 URL 協定；作者不能發佈未過濾 HTML 的文章，一律會過濾。

完整的變更清單請看[變更記錄](https://wordpress.org/plugins/wp-githuber-md/#developers)。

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
| `make test.php` | PHPUnit：golden 快照和整合測試 |
| `make test.js` | Vitest 單元測試（會先建置） |
| `make test.e2e` | Playwright 端對端測試：所有測試在區塊佈景主題上跑一次，再把前台測試在傳統測試佈景主題 `tests/e2e/fixtures/themes/githuber-classic` 上跑一次 |
| `make dist` | 建置 `dist/wp-githuber-md-<version>.zip`（發行流程使用同一支指令碼）並檢查內容 |

## 授權

GPLv3 或更新版本
