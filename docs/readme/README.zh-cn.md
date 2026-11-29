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

* **环境要求：**WordPress 6.7 和 PHP 7.4 以上。
* **编辑器：**CodeMirror 6 取代 Editor.md。拼写检查词典、关键词建议工具和 Editor.md 主题已移除。
* **不再使用 CDN：**所有库都随插件提供，不会从其他网站加载任何东西。
* **设置：**新的 Githuber MD 菜单，有“仪表盘”和“设置”两个页面。你已保存的选项会保留。
* **安全性：**内容过滤更严格。用 Markdown 写的链接只保留 WordPress 允许的 URL 协议；作者不能发布未过滤 HTML 的文章，一律会过滤。

完整的变更列表请看[更新日志](https://wordpress.org/plugins/wp-githuber-md/#developers)。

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
| `make test.php` | PHPUnit：golden 快照和集成测试 |
| `make test.js` | Vitest 单元测试（会先构建） |
| `make test.e2e` | Playwright 端到端测试：所有测试在区块主题上运行一遍，再将前台测试在经典测试主题 `tests/e2e/fixtures/themes/githuber-classic` 上运行一遍 |
| `make dist` | 构建 `dist/wp-githuber-md-<version>.zip`（发布流程使用同一个脚本）并检查其内容 |

## 许可证

GPLv3 或更高版本
