# Githuber MD：WordPress 的 Markdown 编辑器

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD 让你用 Markdown 撰写 WordPress 的文章和页面。它把经典编辑器的文本框换成 Markdown 编辑器（CodeMirror 6）和实时预览，并在你的网站上提供代码高亮、数学公式、图表、emoji 和目录。

所有库都随插件一起提供。无论是编辑器还是你的网站，都不会从其他服务器加载任何内容。

## 工作原理

1. 你的 Markdown 保存在 `wp_posts.post_content_filtered` 中。
2. 保存时，Markdown 会被转换为 HTML，存入 `wp_posts.post_content`。访客、Feed 和其他插件看到的都是这份 HTML。
3. 在你的网站上，一个很小的脚本会检查每个页面，只加载该页面需要的库。在你启用某项功能之前保存的文章，无需重新保存也能用上这项功能。

## 环境要求

* WordPress 6.7 或更高版本（已测试至 7.1）
* PHP 7.4 或更高版本

## 下载

| 来源 | 下载 |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub releases | https://github.com/terrylinooo/githuber-md/releases |

## 安装

1. 在“插件”页面安装插件，或将 `wp-githuber-md` 文件夹上传到 `/wp-content/plugins/`。
2. 在“插件”页面启用插件。
3. 前往“Githuber MD”>“仪表盘”开启功能，再到“Githuber MD”>“设置”调整细节。

## 功能

### 带实时预览的 Markdown 编辑器

![分屏模式下的编辑器](../../assets/images/readme/editor.png)

* 工具栏和键盘快捷键。
* 三种模式：仅编辑、分屏、仅预览。
* 全屏、行号，以及浅色或深色主题。
* 预览由服务器渲染，方式与渲染已保存文章完全相同，所以你看到的代码高亮、数学公式和图表，就是发布后的样子。
* 工具栏提供“阅读更多”（`<!--more-->`）和“分页”（`<!--nextpage-->`）按钮。

### 粘贴或拖放图片

![将图片粘贴到编辑器中](../../assets/images/readme/image-paste.png)

将图片粘贴或拖放到编辑器中即可上传。图片可以保存到：

* 媒体库；
* uploads 文件夹；
* Imgur、sm.ms 或 Chevereto。

图片的 Markdown 会插入到你粘贴的位置。

### HTML 转 Markdown

![将 HTML 文章转换为 Markdown](../../assets/images/readme/html-to-markdown.png)

用 HTML 撰写的文章会显示“转换为 Markdown”提示。编辑器旁边的“HTML 转 Markdown”框则会转换编辑器中当前的文本。

### 在你的网站上

每张图都是整个浏览器窗口；点击可查看原尺寸。

| 截图 | 功能 |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="代码高亮"></a> | **代码高亮**<br>Prism 或 highlight.js，带复制按钮。 |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="数学公式"></a> | **数学公式**<br>KaTeX 或 MathJax。 |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>用 Mermaid 语法编写的图表。 |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="流程图"></a> | **流程图**<br>由 flowchart.js 绘制的流程图。 |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="时序图"></a> | **时序图**<br>以文本编写的 UML 时序图。 |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="目录"></a> | **目录**<br>放在文章中，或作为小工具。 |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="任务列表和 emoji"></a> | **任务列表和 emoji**<br>GitHub 风格的任务列表，以及由 `:shortcode:` 转换而来的 Unicode emoji。 |

### 仪表盘和设置

![仪表盘](../../assets/images/readme/dashboard.png)

“Githuber MD”菜单中有一个“仪表盘”，每项功能各有一张卡片：可以开启或关闭、查看它影响哪些地方，并打开它的设置。“设置”页面分为多个选项卡。

![设置：编辑器选项卡](../../assets/images/readme/settings-editor.png)

### 更多

* Markdown Extra、带说明文字的 HTML5 figure，以及行内代码的键盘按键样式。
* 可以针对单篇文章开启或关闭 Markdown。支持区块编辑器和自定义文章类型。
* 可选择在保存时将远程图片下载到你的 uploads 文件夹。
* 对 Markdown 进行 Yoast SEO 可读性分析。
* 所有编辑器工具都通过 REST API（`githuber-md/v1`）运行，并检查用户的权限。
* 翻译：繁体中文（zh_TW）和简体中文（zh_CN）。

## 从 1.x 升级

2.0.0 版重写了整个插件。升级不会改动你的文章。1.x 用户会注意到的变化：

| 方面 | 变化内容 |
| --- | --- |
| 环境要求 | WordPress 6.7 和 PHP 7.4 或更高版本。在较旧的版本上，插件只会显示一条提示，不做其他事情；已发布的文章照常显示。 |
| 文章 | 升级不会改动已保存的文章。Markdown 仍然存储在 `post_content_filtered` 中，HTML 存储在 `post_content` 中，与以前一样。 |
| 编辑器 | 用 CodeMirror 6 取代 Editor.md，提供工具栏、键盘快捷键、编辑／分屏／预览模式、全屏、图片粘贴与拖放，以及媒体弹窗。没有可以切换回旧版的设置（`editor_engine` 选项只在开发期间存在过）。用 HTML 撰写的文章会显示“转换为 Markdown”提示。 |
| 移除的编辑器工具 | 拼写检查词典（改用浏览器自带的拼写检查）、关键词建议工具、Editor.md 主题（编辑器现在只有浅色或深色）、工具栏主题、“HTML decode”选项，以及日期／时间、HTML 实体、引用链接和 emoji 选择器按钮。Ctrl/Cmd-K 现在是“链接”。 |
| 预览 | 由服务器通过与保存时相同的代码渲染，因此与保存后的文章完全一致。`[toc]` 会按字面显示，与网站上一样。从未显示过的嵌入内容，在文章被浏览过之前会显示为链接。预览不会写入任何数据，也不会向其他网站发出请求。 |
| 不再使用 CDN | 所有库都与插件打包在一起。`cdnjs`／`jsDelivr` 选项已移除，已保存的值会被忽略。无论在编辑器还是前台，都不会从其他网站加载任何内容。 |
| 加载方式 | 前台只有一个很小的脚本；库只在需要的页面加载。在模块启用前保存的文章，现在无需重新保存就能用上它。归档页面会渲染每篇文章的区块。插件包大小约为 1.x 的一半。 |
| 代码高亮 | Prism 1.30 和 highlight.js 11（class 名称改变；部分 highlight.js 主题已更名）。两者都开启时只运行 Prism，设置页面也会这样保存。复制按钮位于 `<pre>` 之外，因此代码块左侧会稍窄一些。 |
| 数学公式 | KaTeX 0.19；MathJax 3 由插件提供（没有右键菜单）。 |
| 图表 | Mermaid 12（新的默认外观，节点更宽）。开启 Prism 时 Mermaid 不再出错。有错误的图表会保留源文本而不是显示错误图片，也不会影响其他图表。flowchart.js 和时序图已更新。 |
| Emoji | `:shortcode:` 会转换为放在 `span.githuber-md-emoji` 中的 Unicode 字符（针对 `.post .emoji` 编写的自定义 CSS 必须修改），且只在文章内容中转换。没有对应 Unicode emoji 的名称（例如 `:octocat:`）会保留为文本。 |
| 目录 | 支持区块主题，会列出文章的标题，id 从 `toc-0` 开始；经典主题上的 id 不变。目录链接始终指向标题最终的 id。小工具仍然只在单篇文章中显示。 |
| 在新标签页中打开链接 | 支持区块主题，并添加 `rel="noopener"`。 |
| 设置 | 新增顶级“Githuber MD”菜单：一个“仪表盘”，每项功能各有一张卡片（开启或关闭、查看它影响哪些地方、打开它的设置），以及分为多个选项卡的“设置”页面。旧的“设置”>“WP Githuber MD”地址会打开仪表盘。更改会在你点击“保存”时，通过 REST 路由 githuber-md/v1/settings 保存；只写入你更改过的选项，因此从未保存过的选项含义不变。已保存的选项会原样读取；已移除的选项会在其所属分组保存时删除。未设置的选项会显示其实际行为。文章类型列表只显示有管理页面的类型。“关于”选项卡变短了。 |
| 工具和权限 | 单篇文章开关、HTML 转 Markdown 和图片粘贴都改用 REST API（`githuber-md/v1`），并依据权限（`edit_post`、`publish_posts`、`upload_files`）而不是角色名称来判断。HTML 转 Markdown 不再删除双引号。图片粘贴接受 PNG、JPEG、GIF 和 WebP，会检查文件的真实内容和上传大小限制，上传到 Imgur、sm.ms 和 Chevereto 时改用 WordPress HTTP API 并验证证书。 |
| 将文章切换到可视化编辑器 | 从可视化编辑器保存后，现在会替换 Markdown 源内容（较早的修订版本仍保留它）。开启“默认使用可视化编辑器”时，已经是 Markdown 的文章仍会在 Markdown 编辑器中打开，尚未使用 Markdown 的文章则以 HTML 保存。 |
| 远程图片下载 | 使用 WordPress HTTP API，拒绝私有和本地地址（包括作为重定向目标时），只接受 PNG、JPEG、GIF 和 WebP，下载失败时不改动网址。 |
| 安全性 | 用 Markdown 语法写的链接和图片，只保留 WordPress 允许的 URL 协议（图片另外允许图片 data URI）；其他协议对所有用户一律清空。不以 Markdown 编辑的文章，保存结果与 WordPress 本身完全相同。行内数学公式里的 `<` 会存为 `&lt;`。MathJax 启用 Safe 扩展，`\href` 只接受 http 和 https。流程图节点只保留普通链接，不再执行 `:$function` 点击回调。只有能上传文件的用户才会复制远程图片。Markdown 文章的 HTML 也会按作者的权限过滤：作者不能发布未过滤 HTML 时，编辑或管理员保存同样会过滤（要在这种文章里保留 iframe 或 script，请先把作者改成自己）。 |
| 已移除 | 评论 Markdown 的代码（从未正常工作过）、调试模式、XML-RPC 代码（从未运行过），以及所有 admin-ajax 端点。 |
| 管理后台 | 插件不再在每个管理页面添加样式表。修订版本页面会将 Markdown 字段标记为“Markdown 内容”。 |
| 翻译 | 繁体中文（zh_TW）和简体中文（zh_CN）覆盖所有字符串，包括编辑器。 |
| 开发者 | 全局函数 `githuber_get_current_post_id()`、`githuber_get_current_post_type()`、`githuber_current_user_can()` 和 `githuber_load_view()` 已弃用：它们仍然存在，会记录弃用通知，并将在之后的主要版本中移除。`githuber_get_option()` 保留。新的 filter：`githuber_md_supported_post_types`、`githuber_md_content_selector`、`githuber_md_preview_max_bytes`、`githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`；拼错的 `githuber_md_suppot_post_types` 仍然有效。 |
| 卸载 | 开启“清除所有设置”时，卸载也会移除 MathJax 的文章 meta。在多站点网络中只清理执行卸载的那个站点。 |

## 常见问题

**卸载会移除什么？** 只有在开启“清除所有设置”（常规选项卡）时，才会删除插件的选项和文章 meta。文章内容，包括 Markdown，永远不会被删除。在多站点网络中，卸载只清理执行它的那个站点；其他站点的选项和文章 meta 都会保留。

**我把一篇文章切换到了可视化编辑器，它的 Markdown 会怎样？** 当你从可视化编辑器保存文章时，它的 HTML 会替换 Markdown 源内容。之前保存的修订版本仍保留 Markdown，可以恢复。

## 作者

[Terry L.](https://terryl.in) · [博客](https://terryl.in/zh-cn/blog)

## 开发

主机上只需要 Docker 和 Make；PHP、Composer 和 Node 都在容器中运行。

```
make setup     # build images, start containers, install dependencies and WordPress
```

访问 `http://localhost:8000`，用 `admin` / `admin` 登录。设置 `WP_PORT=8080` 可改用其他端口。运行 `make help` 查看所有 target。

| 命令 | 作用 |
|---|---|
| `make assets` | 用 Vite 将前端构建到 `build/`（`make assets.watch` 会在文件变化时重新构建） |
| `make lint` | WordPress 编码规范（PHPCS 搭配 WPCS 和 PHPCompatibilityWP，面向 PHP 7.4+）和 ESLint（`@wordpress/eslint-plugin`） |
| `make lint.php74` | 在 `php:7.4-cli` 中对发布 zip 里的每个 PHP 文件执行 `php -l` |
| `make test.php` | PHPUnit：golden 快照和集成测试 |
| `make compat.install` / `make test.php.matrix` | 在 PHP 7.4 上运行 PHPUnit：分别针对 WordPress 7.1 测试库（不跳过任何测试）和最低版本 WordPress 6.7（`tests/compat/`；`make test.php74 COMPAT_WP=wp67` 只运行其中一组） |
| `make test.js` | Vitest 单元测试（会先构建） |
| `make test.e2e` | Playwright 端到端测试：所有测试在区块主题上运行一遍，再将前台测试在经典测试主题 `tests/e2e/fixtures/themes/githuber-classic` 上运行一遍 |
| `make test.e2e.min` | 同一套测试在 WordPress 6.7 上运行，使用一次性的 Compose 项目 |
| `make i18n` / `make i18n.check` | 重新生成 POT 和编辑器的 JSON 翻译文件／检查它们是否为最新 |
| `make dist` | 构建 `dist/wp-githuber-md-<version>.zip`（发布流程使用同一个脚本）并检查其内容 |
| `make test.dist` | 在一次性的 Compose 项目中，将该 zip 安装到全新的 WordPress 上，并运行 `@dist` 冒烟测试 |
| `make test.multisite` | 在一次性的多站点网络（`http://localhost`，端口 80）上全网络安装该 zip，并运行 `@multisite` 冒烟测试 |
| `make wp.profile PROFILE=defaults` | 应用 `tests/golden/profiles.php` 中的设置配置 |
| `make readme.screenshots` | 从运行中的网站重新截取 `assets/images/readme/` 中的 README 图片（`tests/e2e/readme.spec.js`） |

**代码结构。** PHP 位于 `src/`，使用 `Githuber` 命名空间和 WordPress 风格的文件名（`Githuber\Post\Save_Handler` 对应 `src/post/class-save-handler.php`；见 `src/class-autoloader.php`）：`markdown/` 将 Markdown 转换为 HTML，`post/` 包含保存、编辑和修订版本的 hook，`rest/` 是 REST API，`uploads/` 是图片上传后端，`admin/` 是 wp-admin 的接入、设置页面和 meta box，`frontend/` 是前台输出，`views/` 是模板。`admin/class-admin-page.php` 提供“仪表盘”和“设置”应用（`resources/js/admin`，使用 WordPress 自带的 React，Tailwind 作用域限定在 `#githuber-md-admin`），`rest/class-settings-controller.php` 负责保存它的选项。`src/deprecated.php` 保留四个 1.x 全局函数作为已弃用的兼容层。`docs/architecture.md` 是设计文档。

**前端。** `resources/js` 是源代码：`frontend/index.js` 是插件唯一放到页面上的脚本（只有几 KB 的 script module）；它读取配置，找出页面需要什么，再按需导入功能代码块（`features/*.js`：Prism 或 highlight.js、复制按钮、链接目标、KaTeX、MathJax 3、Mermaid、flowchart、时序图、emoji、目录）。`editor/` 是 CodeMirror 6 编辑器，`admin/` 是“仪表盘”和“设置”应用（组件移植自 Airygen SEO）。不使用 jQuery。所有库都来自 `node_modules`，由 Vite 打包到 `build/`（不在 Git 中；由 `make dist` 和发布流程构建）。`build/entries.php` 告诉 PHP 带哈希值的入口文件。不会从其他主机加载任何文件。

**Golden 快照。** `tests/golden/fixtures/*.md` 会在 `tests/golden/profiles.php` 的每个配置下保存；写入数据库的内容、编辑器取回的内容和访客看到的内容，都会与 `tests/golden/expected/` 进行比对。它们是现有文章的兼容性契约。只有在有意更改输出时，才用 `make test.golden.update` 更新，并检查 diff。

**更新快照。** 每种快照都有各自的重写方式；只在有意更改输出时运行，并在保留之前检查 diff。

| 快照 | 位置 | 重写方式 |
|---|---|---|
| Golden 保存、显示和资源输出 | `tests/golden/expected/` | `make test.golden.update`（删除该文件夹，再以 `GOLDEN_UPDATE=1` 重新运行 `--group golden`） |
| 各配置的前台内联 CSS（`md-style`） | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style`（`make test.golden.update` 不会改动这些） |
| 录制的 HTTP 响应（oEmbed） | `tests/php/fixtures/http/` | 手动重新获取网址并替换文件。PHPUnit 测试从不联网：任何没有录制响应的 HTTP 请求都会导致测试失败。 |
| E2E 截图（每个功能区块和主题各一张，外加整篇文章） | `tests/e2e/__screenshots__/` | `make test.e2e.update`（两种主题） |

**探测脚本。** `tests/php/fixtures/probes/` 存放测试会在新的 PHP 进程中运行的脚本，用于处理在 PHPUnit 内部无法完成的事情：环境要求提示是在载入插件主文件时决定的（`admin-notices.php`，由 `test-requirements.php` 使用），而 `uninstall.php` 需要常量 `WP_UNINSTALL_PLUGIN`，该常量一旦定义就会在整个运行期间保持定义（`uninstall.php`，由 `test-uninstall.php` 使用）。它们读取 PHPUnit 测试数据库，回滚写入的任何内容，并将结果输出为最后一行 `GITHUBER_PROBE <JSON>`。如需调试，可在测试数据库存在期间手动运行，例如 `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`。

**翻译。** `languages/` 存放 POT、`zh_TW` 和 `zh_CN` 翻译目录，以及编辑器的 JSON 文件。修改字符串之后：运行 `make i18n`、翻译新条目、编译 `.mo` 文件（`msgfmt`）、再运行一次 `make i18n`；`tests/js/translations.test.js` 会检查每个条目都已翻译。

## 许可证

GPLv3 或更高版本
