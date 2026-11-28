# Githuber MD: Trình soạn thảo Markdown cho WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD cho phép bạn viết bài viết và trang WordPress bằng Markdown. Plugin thay ô văn bản của trình soạn thảo cổ điển bằng một trình soạn thảo Markdown (CodeMirror 6) kèm bản xem trước trực tiếp. Trên website của bạn, plugin bổ sung tô sáng mã nguồn, công thức toán, sơ đồ, emoji và mục lục.

Mọi thư viện đều đi kèm sẵn trong plugin. Cả trình soạn thảo lẫn website của bạn đều không tải bất cứ thứ gì từ máy chủ khác.

## Cách hoạt động

1. Nội dung Markdown của bạn được lưu trong `wp_posts.post_content_filtered`.
2. Khi bạn lưu, Markdown được chuyển thành HTML và lưu trong `wp_posts.post_content`. Khách truy cập, feed và các plugin khác đều thấy HTML này.
3. Trên website, một script nhỏ kiểm tra từng trang và chỉ tải những thư viện trang đó cần. Bài viết được lưu trước khi bạn bật một tính năng vẫn có tính năng đó mà không cần lưu lại.

## Yêu cầu

* WordPress 6.7 trở lên (đã kiểm thử đến 7.1)
* PHP 7.4 trở lên

## Tải về

| Nguồn | Tải về |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Bản phát hành trên GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Cài đặt

1. Cài plugin từ màn hình Plugin, hoặc tải thư mục `wp-githuber-md` lên `/wp-content/plugins/`.
2. Kích hoạt plugin trên màn hình Plugin.
3. Vào "Githuber MD > Dashboard" để bật các tính năng, và vào "Githuber MD > Settings" để điều chỉnh chúng.

## Tính năng

### Trình soạn thảo Markdown với xem trước trực tiếp

![Trình soạn thảo ở chế độ chia đôi](../../assets/images/readme/editor.png)

* Thanh công cụ và phím tắt.
* Ba chế độ: chỉ soạn thảo, chia đôi, hoặc chỉ xem trước.
* Toàn màn hình, số dòng, giao diện sáng hoặc tối.
* Máy chủ dựng bản xem trước giống hệt cách dựng một bài viết đã lưu, nên bạn thấy mã được tô sáng, công thức toán và sơ đồ đúng như khi chúng hiển thị.
* Nút trên thanh công cụ cho "Read more" (`<!--more-->`) và "Page break" (`<!--nextpage-->`).

### Dán hoặc kéo thả hình ảnh

![Dán hình ảnh vào trình soạn thảo](../../assets/images/readme/image-paste.png)

Dán hoặc kéo thả một hình ảnh vào trình soạn thảo để tải nó lên. Hình ảnh có thể được lưu vào:

* thư viện Media;
* thư mục uploads;
* Imgur, sm.ms hoặc Chevereto.

Mã Markdown của hình ảnh được chèn vào đúng vị trí bạn dán.

### HTML sang Markdown

![Chuyển bài viết HTML sang Markdown](../../assets/images/readme/html-to-markdown.png)

Bài viết soạn bằng HTML sẽ hiện thông báo "Convert to Markdown". Hộp "HTML to Markdown" bên cạnh trình soạn thảo chuyển đổi bất kỳ văn bản nào đang có trong trình soạn thảo.

### Trên website của bạn

Mỗi hình là toàn bộ cửa sổ trình duyệt; nhấp vào để xem kích thước đầy đủ.

| Ảnh chụp màn hình | Tính năng |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Tô sáng mã nguồn"></a> | **Tô sáng mã nguồn**<br>Prism hoặc highlight.js, kèm nút sao chép. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Công thức toán"></a> | **Công thức toán**<br>KaTeX hoặc MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Sơ đồ và biểu đồ viết bằng cú pháp Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Lưu đồ"></a> | **Lưu đồ**<br>Lưu đồ do flowchart.js vẽ. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Sơ đồ tuần tự"></a> | **Sơ đồ tuần tự**<br>Sơ đồ tuần tự UML viết dưới dạng văn bản. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Mục lục"></a> | **Mục lục**<br>Ngay trong bài viết hoặc dưới dạng widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Danh sách công việc và emoji"></a> | **Danh sách công việc và emoji**<br>Danh sách công việc kiểu GitHub, và emoji Unicode từ `:shortcode:`. |

### Dashboard và cài đặt

![Dashboard](../../assets/images/readme/dashboard.png)

Menu Githuber MD có một trang "Dashboard" với mỗi tính năng một thẻ: bật hoặc tắt tính năng, xem nó ảnh hưởng đến đâu, và mở phần cài đặt của nó. Trang "Settings" được chia thành các tab.

![Settings: tab Editor](../../assets/images/readme/settings-editor.png)

### Thêm nữa

* Markdown Extra, thẻ figure HTML5 có chú thích, và kiểu phím bấm cho mã nội dòng.
* Bật hoặc tắt Markdown cho từng bài viết riêng lẻ. Hoạt động với trình soạn thảo khối và các loại bài viết tùy chỉnh.
* Tùy chọn tải hình ảnh từ xa về thư mục uploads khi bạn lưu.
* Phân tích khả năng đọc của Yoast SEO trên nội dung Markdown.
* Mọi công cụ của trình soạn thảo đều chạy trên REST API (`githuber-md/v1`), có kiểm tra quyền hạn (capabilities) của người dùng.
* Bản dịch: tiếng Trung phồn thể (zh_TW) và tiếng Trung giản thể (zh_CN).

## Nâng cấp từ 1.x

Phiên bản 2.0.0 là bản viết lại toàn bộ plugin. Việc nâng cấp không thay đổi bài viết. Những điều người dùng 1.x sẽ nhận thấy:

* **Yêu cầu:** WordPress 6.7 và PHP 7.4 trở lên.
* **Trình soạn thảo:** CodeMirror 6 thay thế Editor.md. Từ điển kiểm tra chính tả, công cụ gợi ý từ khóa và các giao diện của Editor.md không còn nữa.
* **Không dùng CDN:** Mọi thư viện đều đi kèm plugin. Không có gì được tải từ trang web khác.
* **Cài đặt:** Menu Githuber MD mới với trang "Dashboard" và trang "Settings". Các tùy chọn bạn đã lưu được giữ nguyên.
* **Bảo mật:** Nội dung được lọc chặt chẽ hơn. Liên kết viết bằng Markdown chỉ giữ các giao thức URL mà WordPress cho phép, và bài viết có tác giả không được đăng HTML chưa lọc thì luôn được lọc.

Danh sách thay đổi đầy đủ nằm trong [nhật ký thay đổi](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Câu hỏi thường gặp

**Gỡ cài đặt sẽ xóa những gì?** Chỉ khi bật "Clear all Settings" (tab "General") thì các tùy chọn và post meta của plugin mới bị xóa. Nội dung bài viết, bao gồm cả Markdown, không bao giờ bị xóa. Trên mạng multisite, việc gỡ cài đặt chỉ dọn dẹp website mà nó chạy trên đó; các website khác vẫn giữ tùy chọn và post meta của mình.

**Tôi đã chuyển một bài viết sang trình soạn thảo trực quan. Markdown của nó sẽ ra sao?** Khi bạn lưu bài viết từ trình soạn thảo trực quan, HTML của nó sẽ thay thế mã nguồn Markdown. Các bản sửa đổi đã lưu trước đó vẫn chứa Markdown và có thể khôi phục.

## Tác giả

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/vi/blog)

## Phát triển

Máy chủ chỉ cần Docker và Make; PHP, Composer và Node chạy trong container.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Truy cập `http://localhost:8000` và đăng nhập bằng `admin` / `admin`. Đặt `WP_PORT=8080` để dùng cổng khác. Chạy `make help` để xem mọi target.

| Lệnh | Chức năng |
|---|---|
| `make assets` | Build giao diện người xem vào `build/` bằng Vite (`make assets.watch` build lại khi có thay đổi) |
| `make lint` | WordPress Coding Standards (PHPCS với WPCS và PHPCompatibilityWP cho PHP 7.4+) và ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: golden snapshot và kiểm thử tích hợp |
| `make test.js` | Kiểm thử đơn vị Vitest (build trước) |
| `make test.e2e` | Kiểm thử end-to-end bằng Playwright: chạy toàn bộ trên block theme, sau đó chạy các spec giao diện người xem trên theme cổ điển mẫu `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Build `dist/wp-githuber-md-<version>.zip` (workflow phát hành dùng cùng script này) và kiểm tra nội dung của nó |

## Giấy phép

GPLv3 trở lên
