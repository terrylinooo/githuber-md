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

| Hạng mục | Thay đổi |
| --- | --- |
| Yêu cầu | WordPress 6.7 và PHP 7.4 trở lên. Trên các phiên bản cũ hơn, plugin chỉ hiện một thông báo và không làm gì khác; các bài viết đã xuất bản vẫn hiển thị. |
| Bài viết | Việc nâng cấp không thay đổi các bài viết đã lưu. Markdown vẫn được lưu trong `post_content_filtered` và HTML trong `post_content`, như trước. |
| Trình soạn thảo | CodeMirror 6 thay cho Editor.md, với thanh công cụ, phím tắt, các chế độ soạn thảo / chia đôi / xem trước, toàn màn hình, dán và kéo thả hình ảnh, và hộp thoại media. Không có cài đặt nào để quay lại (tùy chọn `editor_engine` chỉ tồn tại trong quá trình phát triển). Bài viết soạn bằng HTML sẽ hiện thông báo "Convert to Markdown". |
| Công cụ soạn thảo bị loại bỏ | Từ điển kiểm tra chính tả (dùng tính năng kiểm tra chính tả của trình duyệt), công cụ gợi ý từ khóa, các giao diện của Editor.md (trình soạn thảo giờ chỉ có sáng hoặc tối), giao diện thanh công cụ, tùy chọn "HTML decode", và các nút ngày/giờ, thực thể HTML, liên kết tham chiếu và bộ chọn emoji. Ctrl/Cmd-K giờ là "liên kết". |
| Xem trước | Do máy chủ dựng bằng cùng đoạn mã dùng khi lưu, nên giống hệt bài viết đã lưu. `[toc]` được hiển thị nguyên văn, như trên website. Một nội dung nhúng (embed) chưa từng được hiển thị sẽ xuất hiện dưới dạng liên kết cho đến khi bài viết được xem. Bản xem trước không ghi gì và không gửi yêu cầu nào đến website khác. |
| Không dùng CDN | Mọi thư viện đều được đóng gói kèm plugin. Các lựa chọn `cdnjs` / `jsDelivr` đã bị bỏ và giá trị đã lưu bị bỏ qua. Không có gì được tải từ website khác, cả trong trình soạn thảo lẫn ở giao diện người xem. |
| Tải tài nguyên | Chỉ một script nhỏ ở giao diện người xem; thư viện chỉ được tải trên những trang cần đến. Bài viết được lưu trước khi một mô-đun được bật giờ cũng có mô-đun đó mà không cần lưu lại. Các trang lưu trữ (archive) dựng khối của mọi bài viết. Gói cài đặt chỉ còn khoảng một nửa kích thước so với 1.x. |
| Tô sáng mã | Prism 1.30 và highlight.js 11 (tên class mới; một vài giao diện của highlight.js đã được đổi tên). Khi cả hai cùng bật, chỉ Prism chạy, và trang cài đặt cũng lưu theo cách đó. Nút sao chép nằm bên ngoài thẻ `<pre>`, nên khối mã hẹp hơn một chút ở bên trái. |
| Công thức toán | KaTeX 0.19; MathJax 3 đi kèm plugin (không có menu chuột phải). |
| Sơ đồ | Mermaid 12 (giao diện mặc định mới, nút rộng hơn). Mermaid không còn bị lỗi khi bật Prism. Sơ đồ có lỗi giữ nguyên văn bản nguồn thay vì hiện ảnh báo lỗi, và không làm dừng các sơ đồ khác. flowchart.js và sơ đồ tuần tự đã được cập nhật. |
| Emoji | `:shortcode:` trở thành ký tự Unicode trong `span.githuber-md-emoji` (CSS tùy chỉnh cho `.post .emoji` phải được sửa lại), chỉ trong nội dung bài viết. Những tên không có emoji Unicode tương ứng (như `:octocat:`) vẫn giữ nguyên dạng văn bản. |
| Mục lục | Hoạt động trên block theme, nơi nó liệt kê các tiêu đề của bài viết với id bắt đầu từ `toc-0`; id trên theme cổ điển không thay đổi. Liên kết trong mục lục luôn trỏ đến id cuối cùng của tiêu đề. Widget vẫn chỉ hiển thị trên trang bài viết đơn. |
| Mở liên kết trong tab mới | Hoạt động trên block theme và thêm `rel="noopener"`. |
| Cài đặt | Một menu Githuber MD cấp cao nhất mới: trang "Dashboard" với mỗi tính năng một thẻ (bật hoặc tắt, xem nó ảnh hưởng đến đâu, mở phần cài đặt của nó) và trang "Settings" chia thành các tab. Địa chỉ cũ Cài đặt > WP Githuber MD sẽ mở dashboard. Thay đổi được lưu khi bạn nhấn Lưu, thông qua REST route githuber-md/v1/settings; chỉ những tùy chọn bạn đã thay đổi mới được ghi, nên các tùy chọn bạn chưa từng lưu vẫn giữ nguyên ý nghĩa. Các tùy chọn đã lưu được đọc nguyên trạng; tùy chọn đã bị loại bỏ sẽ bị xóa khi nhóm của chúng được lưu. Tùy chọn chưa được đặt hiển thị đúng hành vi thực tế của nó. Danh sách loại bài viết chỉ hiện những loại có màn hình quản trị. Tab "About" ngắn gọn hơn. |
| Công cụ và quyền hạn | Công tắc theo từng bài viết, HTML sang Markdown và dán hình ảnh dùng REST API (`githuber-md/v1`) và dựa trên quyền hạn (`edit_post`, `publish_posts`, `upload_files`) thay vì tên vai trò. HTML sang Markdown không còn xóa dấu ngoặc kép. Dán hình ảnh chấp nhận PNG, JPEG, GIF và WebP, kiểm tra nội dung thật của tệp và giới hạn dung lượng tải lên, và gửi các lượt tải lên Imgur, sm.ms và Chevereto qua WordPress HTTP API có kiểm tra chứng chỉ. |
| Chuyển bài viết sang trình soạn thảo trực quan | Lưu bài viết từ trình soạn thảo trực quan giờ sẽ thay thế mã nguồn Markdown (các bản sửa đổi cũ vẫn giữ nó). Khi bật "rich editor by default", những bài viết đã là Markdown vẫn mở trong trình soạn thảo Markdown, còn những bài viết chưa phải Markdown được lưu dưới dạng HTML. |
| Tải hình ảnh từ xa | Dùng WordPress HTTP API, từ chối địa chỉ riêng tư và cục bộ (kể cả khi là đích chuyển hướng), chỉ chấp nhận PNG, JPEG, GIF và WebP, và giữ nguyên URL khi tải về thất bại. |
| Bảo mật | Liên kết và hình ảnh viết bằng cú pháp Markdown chỉ giữ các giao thức URL mà WordPress cho phép (với hình ảnh thì thêm data URI của ảnh); các giao thức khác bị xóa trống đối với mọi người dùng. Bài viết không được soạn bằng Markdown được lưu đúng như cách WordPress lưu. Ký tự `<` trong công thức nội dòng được lưu thành `&lt;`. MathJax chạy cùng phần mở rộng Safe, nên `\href` chỉ nhận http và https. Các nút của lưu đồ chỉ giữ liên kết thông thường, và các hàm gọi lại khi nhấp `:$function` không còn được chạy. Ảnh từ xa chỉ được sao chép cho người dùng có quyền tải tệp lên. HTML của bài viết Markdown cũng được lọc theo tác giả: khi tác giả không được đăng HTML chưa lọc, lần lưu của biên tập viên hoặc quản trị viên cũng bị lọc (để giữ iframe hoặc script trong bài viết như vậy, trước hết hãy đặt mình làm tác giả). |
| Bị loại bỏ | Mã Markdown cho bình luận (chưa bao giờ hoạt động), chế độ debug, mã XML-RPC (chưa bao giờ chạy), và tất cả endpoint admin-ajax. |
| Quản trị | Plugin không còn thêm stylesheet vào mọi màn hình quản trị. Màn hình bản sửa đổi gắn nhãn trường Markdown là "Markdown content". |
| Bản dịch | Tiếng Trung phồn thể (zh_TW) và tiếng Trung giản thể (zh_CN) bao phủ mọi chuỗi, kể cả trình soạn thảo. |
| Nhà phát triển | Các hàm toàn cục `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` và `githuber_load_view()` đã bị đánh dấu lỗi thời: chúng vẫn tồn tại và ghi một thông báo deprecation, và sẽ bị gỡ bỏ ở một phiên bản chính sau này. `githuber_get_option()` được giữ lại. Filter mới: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; filter viết sai chính tả `githuber_md_suppot_post_types` vẫn hoạt động. |
| Gỡ cài đặt | Khi bật "Clear all Settings", việc gỡ cài đặt cũng xóa post meta của MathJax. Trên multisite, nó chỉ dọn dẹp website mà nó chạy trên đó. |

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
| `make lint.php74` | Chạy `php -l` trên mọi tệp PHP của file zip phát hành trong `php:7.4-cli` |
| `make test.php` | PHPUnit: golden snapshot và kiểm thử tích hợp |
| `make compat.install` / `make test.php.matrix` | PHPUnit trên PHP 7.4: với thư viện kiểm thử của WordPress 7.1 (không bỏ qua bài nào) và với WordPress 6.7, phiên bản tối thiểu (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` chạy một nhánh) |
| `make test.js` | Kiểm thử đơn vị Vitest (build trước) |
| `make test.e2e` | Kiểm thử end-to-end bằng Playwright: chạy toàn bộ trên block theme, sau đó chạy các spec giao diện người xem trên theme cổ điển mẫu `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | Cùng bộ kiểm thử đó trên WordPress 6.7, trong một Compose project dùng một lần |
| `make i18n` / `make i18n.check` | Tạo lại tệp POT và bản dịch JSON của trình soạn thảo / kiểm tra chúng đã cập nhật chưa |
| `make dist` | Build `dist/wp-githuber-md-<version>.zip` (workflow phát hành dùng cùng script này) và kiểm tra nội dung của nó |
| `make test.dist` | Cài file zip đó lên một WordPress sạch trong một Compose project dùng một lần và chạy smoke test `@dist` |
| `make test.multisite` | Cài file zip cho toàn mạng trên một multisite dùng một lần tại `http://localhost` (cổng 80) và chạy smoke test `@multisite` |
| `make wp.profile PROFILE=defaults` | Áp dụng một hồ sơ cài đặt từ `tests/golden/profiles.php` |
| `make readme.screenshots` | Chụp lại các hình của README trong `assets/images/readme/` từ website đang chạy (`tests/e2e/readme.spec.js`) |

**Cấu trúc mã nguồn.** Mã PHP nằm trong `src/` dưới namespace `Githuber`, với tên tệp theo quy ước của WordPress (`Githuber\Post\Save_Handler` là `src/post/class-save-handler.php`; xem `src/class-autoloader.php`): `markdown/` chuyển Markdown thành HTML, `post/` chứa các hook lưu, chỉnh sửa và bản sửa đổi, `rest/` là REST API, `uploads/` là các backend tải hình ảnh lên, `admin/` là phần kết nối với wp-admin, trang cài đặt và meta box, `frontend/` là đầu ra ở giao diện người xem, `views/` là các template. `admin/class-admin-page.php` phục vụ ứng dụng Dashboard và Settings (`resources/js/admin`, React của WordPress, Tailwind giới hạn trong `#githuber-md-admin`) và `rest/class-settings-controller.php` lưu các tùy chọn của nó. `src/deprecated.php` giữ bốn hàm toàn cục của 1.x dưới dạng shim lỗi thời. `docs/architecture.md` là tài liệu thiết kế.

**Giao diện người xem.** `resources/js` là mã nguồn: `frontend/index.js` là script duy nhất plugin đưa vào trang (một script module chỉ vài kilobyte); nó đọc cấu hình, xác định trang cần gì và import các chunk tính năng (`features/*.js`: Prism hoặc highlight.js, nút sao chép, đích liên kết, KaTeX, MathJax 3, Mermaid, flowchart, sơ đồ tuần tự, emoji, mục lục) khi cần. `editor/` là trình soạn thảo CodeMirror 6 và `admin/` là ứng dụng Dashboard và Settings (các component của nó được chuyển từ Airygen SEO sang). Không dùng jQuery. Mọi thư viện đều lấy từ `node_modules` và được Vite đóng gói vào `build/` (không có trong Git; `make dist` và workflow phát hành sẽ build nó). `build/entries.php` cho PHP biết các tệp entry đã được gắn hash. Không có tệp nào được tải từ host khác.

**Golden snapshot.** Các tệp `tests/golden/fixtures/*.md` được lưu dưới mọi hồ sơ trong `tests/golden/profiles.php`; những gì được ghi vào cơ sở dữ liệu, những gì trình soạn thảo nhận lại và những gì khách truy cập thấy được so sánh với `tests/golden/expected/`. Chúng là hợp đồng tương thích cho các bài viết hiện có. Chỉ cập nhật chúng bằng `make test.golden.update` khi thay đổi đầu ra là có chủ ý, và hãy xem lại diff.

**Cập nhật snapshot.** Mỗi loại snapshot có cách ghi lại riêng; chỉ chạy khi thay đổi đầu ra là có chủ ý và xem lại diff trước khi giữ.

| Snapshot | Vị trí | Cách ghi lại |
|---|---|---|
| Đầu ra golden khi lưu, khi hiển thị và tài nguyên | `tests/golden/expected/` | `make test.golden.update` (xóa thư mục, rồi chạy lại `--group golden` với `GOLDEN_UPDATE=1`) |
| CSS nội tuyến ở giao diện người xem (`md-style`) theo từng hồ sơ | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` không đụng đến các tệp này) |
| Phản hồi HTTP đã ghi lại (oEmbed) | `tests/php/fixtures/http/` | Tự tải lại URL và thay tệp. Bộ PHPUnit không bao giờ truy cập mạng: mọi yêu cầu HTTP không có phản hồi đã ghi lại đều làm kiểm thử thất bại. |
| Ảnh chụp màn hình E2E (mỗi khối tính năng và theme một ảnh, cộng thêm toàn bộ bài viết) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (cả hai theme) |

**Script thăm dò (probe).** `tests/php/fixtures/probes/` chứa các script mà kiểm thử chạy trong một tiến trình PHP mới, dành cho những việc không thể xảy ra bên trong PHPUnit: các thông báo về yêu cầu hệ thống được quyết định ngay khi tệp chính của plugin được include (`admin-notices.php`, dùng bởi `test-requirements.php`), và `uninstall.php` cần hằng số `WP_UNINSTALL_PLUGIN`, hằng số này sẽ vẫn được định nghĩa trong suốt phần còn lại của lượt chạy (`uninstall.php`, dùng bởi `test-uninstall.php`). Chúng đọc cơ sở dữ liệu kiểm thử của PHPUnit, hoàn tác mọi thứ chúng ghi và in kết quả ở dòng cuối cùng dưới dạng `GITHUBER_PROBE <JSON>`. Để debug một script, hãy chạy thủ công khi cơ sở dữ liệu kiểm thử còn tồn tại, ví dụ `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Bản dịch.** `languages/` chứa tệp POT, các catalogue `zh_TW` và `zh_CN` cùng các tệp JSON của trình soạn thảo. Sau khi thay đổi chuỗi: chạy `make i18n`, dịch các mục mới, biên dịch các tệp `.mo` (`msgfmt`), rồi chạy `make i18n` lần nữa; `tests/js/translations.test.js` kiểm tra rằng mọi mục đều đã được dịch.

## Giấy phép

GPLv3 trở lên
