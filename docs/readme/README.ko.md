# Githuber MD: WordPress용 Markdown 에디터

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD를 사용하면 WordPress 글과 페이지를 Markdown으로 작성할 수 있습니다. 클래식 편집기의 텍스트 상자를 Markdown 에디터(CodeMirror 6)와 실시간 미리보기로 바꾸고, 사이트에는 코드 하이라이팅, 수식, 다이어그램, 이모지, 목차를 추가합니다.

모든 라이브러리가 플러그인에 포함되어 있습니다. 에디터도 사이트도 다른 서버에서 아무것도 불러오지 않습니다.

## 작동 방식

1. Markdown은 `wp_posts.post_content_filtered`에 저장됩니다.
2. 저장할 때 Markdown이 HTML로 변환되어 `wp_posts.post_content`에 저장됩니다. 방문자, 피드, 다른 플러그인이 보는 것은 이 HTML입니다.
3. 사이트에서는 작은 스크립트 하나가 각 페이지를 확인하고 그 페이지에 필요한 라이브러리만 불러옵니다. 기능을 켜기 전에 저장한 글도 다시 저장하지 않고 그 기능을 쓸 수 있습니다.

## 요구 사항

* WordPress 6.7 이상(7.1까지 테스트됨)
* PHP 7.4 이상

## 다운로드

| 출처 | 다운로드 |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub releases | https://github.com/terrylinooo/githuber-md/releases |

## 설치

1. 플러그인 화면에서 플러그인을 설치하거나, `wp-githuber-md` 폴더를 `/wp-content/plugins/`에 업로드합니다.
2. 플러그인 화면에서 활성화합니다.
3. "Githuber MD > Dashboard"에서 기능을 켜고, "Githuber MD > Settings"에서 세부 설정을 조정합니다.

## 기능

### 실시간 미리보기가 있는 Markdown 에디터

![분할 모드의 에디터](../../assets/images/readme/editor.png)

* 툴바와 키보드 단축키.
* 세 가지 모드: 편집만, 분할, 미리보기만.
* 전체 화면, 줄 번호, 밝은 테마 또는 어두운 테마.
* 미리보기는 저장된 글과 똑같은 방식으로 서버가 렌더링하므로, 코드 하이라이팅, 수식, 다이어그램을 게시된 모습 그대로 확인할 수 있습니다.
* "Read more"(`<!--more-->`)와 "Page break"(`<!--nextpage-->`) 툴바 버튼.

### 이미지 붙여넣기와 끌어놓기

![에디터에 이미지 붙여넣기](../../assets/images/readme/image-paste.png)

에디터에 이미지를 붙여넣거나 끌어다 놓으면 업로드됩니다. 업로드 위치는 다음 중에서 고를 수 있습니다.

* 미디어 라이브러리
* uploads 폴더
* Imgur, sm.ms 또는 Chevereto

이미지의 Markdown은 붙여넣은 위치에 삽입됩니다.

### HTML을 Markdown으로

![HTML 글을 Markdown으로 변환](../../assets/images/readme/html-to-markdown.png)

HTML로 작성된 글에는 "Convert to Markdown" 알림이 표시됩니다. 에디터 옆의 "HTML to Markdown" 상자는 에디터에 있는 텍스트를 그대로 변환합니다.

### 사이트에서

각 이미지는 브라우저 창 전체를 찍은 것입니다. 클릭하면 원래 크기로 볼 수 있습니다.

| 스크린샷 | 기능 |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="코드 하이라이팅"></a> | **코드 하이라이팅**<br>Prism 또는 highlight.js, 복사 버튼 포함. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="수식"></a> | **수식**<br>KaTeX 또는 MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Mermaid 문법으로 작성한 다이어그램과 차트. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="순서도"></a> | **순서도**<br>flowchart.js로 그리는 순서도. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="시퀀스 다이어그램"></a> | **시퀀스 다이어그램**<br>텍스트로 작성하는 UML 시퀀스 다이어그램. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="목차"></a> | **목차**<br>글 안에 넣거나 위젯으로 표시. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="작업 목록과 이모지"></a> | **작업 목록과 이모지**<br>GitHub 스타일 작업 목록, 그리고 `:shortcode:`에서 변환되는 Unicode 이모지. |

### 대시보드와 설정

![대시보드](../../assets/images/readme/dashboard.png)

"Githuber MD" 메뉴에는 기능마다 카드가 하나씩 있는 "Dashboard"가 있습니다. 카드에서 기능을 켜고 끄고, 영향을 받는 부분을 확인하고, 설정을 열 수 있습니다. "Settings" 페이지는 탭으로 나뉘어 있습니다.

![설정: Editor 탭](../../assets/images/readme/settings-editor.png)

### 그 밖의 기능

* Markdown Extra, 캡션이 있는 HTML5 figure, 인라인 코드의 키보드 키 스타일.
* 글마다 Markdown을 켜거나 끌 수 있습니다. 블록 편집기와 사용자 정의 글 유형에서도 작동합니다.
* 원하면 저장할 때 외부 이미지를 uploads 폴더로 내려받을 수 있습니다.
* Markdown에 대한 Yoast SEO 가독성 분석.
* 모든 에디터 도구는 사용자의 권한을 확인하는 REST API(`githuber-md/v1`)로 작동합니다.
* 번역: 번체 중국어(zh_TW)와 간체 중국어(zh_CN).

## 1.x에서 업그레이드

2.0.0 버전은 플러그인 전체를 새로 작성한 것입니다. 업그레이드해도 글은 변경되지 않습니다. 1.x 사용자가 알아차릴 변경 사항은 다음과 같습니다.

| 영역 | 변경 내용 |
| --- | --- |
| 요구 사항 | WordPress 6.7 이상, PHP 7.4 이상. 이전 버전에서는 플러그인이 알림만 표시하고 다른 작업은 하지 않으며, 게시된 글은 그대로 표시됩니다. |
| 글 | 저장된 글은 업그레이드로 변경되지 않습니다. 이전과 마찬가지로 Markdown은 `post_content_filtered`에, HTML은 `post_content`에 저장됩니다. |
| 에디터 | Editor.md 대신 CodeMirror 6을 사용하며, 툴바, 키보드 단축키, 편집/분할/미리보기 모드, 전체 화면, 이미지 붙여넣기와 끌어놓기, 미디어 모달을 제공합니다. 이전 에디터로 돌아가는 설정은 없습니다(`editor_engine` 옵션은 개발 중에만 존재했습니다). HTML로 작성된 글에는 "Convert to Markdown" 알림이 표시됩니다. |
| 제거된 에디터 도구 | 맞춤법 검사 사전(브라우저 자체의 맞춤법 검사를 사용), 키워드 제안 도구, Editor.md 테마(이제 에디터는 밝은 테마 또는 어두운 테마만 있음), 툴바 테마, "HTML decode" 옵션, 그리고 날짜/시간, HTML 엔티티, 참조 링크, 이모지 선택기 버튼. Ctrl/Cmd-K는 이제 "link"입니다. |
| 미리보기 | 저장할 때와 같은 코드로 서버가 렌더링하므로 저장된 글과 똑같습니다. `[toc]`는 사이트에서와 마찬가지로 글자 그대로 표시됩니다. 한 번도 표시된 적 없는 임베드는 글이 조회되기 전까지 링크로 표시됩니다. 미리보기는 아무것도 기록하지 않고 다른 사이트에 요청도 보내지 않습니다. |
| CDN 없음 | 모든 라이브러리가 플러그인에 번들로 포함됩니다. `cdnjs` / `jsDelivr` 선택지는 없어졌고 저장된 값은 무시됩니다. 에디터에서도 프런트엔드에서도 다른 사이트에서 아무것도 불러오지 않습니다. |
| 로딩 | 프런트엔드에는 작은 스크립트 하나만 있고, 라이브러리는 필요한 페이지에서만 불러옵니다. 모듈을 켜기 전에 저장한 글도 이제 다시 저장하지 않고 그 모듈을 쓸 수 있습니다. 아카이브 페이지는 모든 글의 블록을 렌더링합니다. 패키지 크기는 1.x의 약 절반입니다. |
| 하이라이팅 | Prism 1.30과 highlight.js 11(클래스 이름이 바뀌었고, 일부 highlight.js 테마의 이름이 바뀌었습니다). 둘 다 켜져 있으면 Prism만 실행되며, 설정 페이지에도 그렇게 저장됩니다. 복사 버튼이 `<pre>` 바깥에 있으므로 코드 블록의 왼쪽이 약간 좁아집니다. |
| 수식 | KaTeX 0.19, 플러그인에서 제공하는 MathJax 3(오른쪽 클릭 메뉴 없음). |
| 다이어그램 | Mermaid 12(새로운 기본 모양, 더 넓은 노드). Prism이 켜져 있어도 더 이상 Mermaid가 깨지지 않습니다. 오류가 있는 다이어그램은 오류 이미지 대신 원본 텍스트를 유지하며, 다른 다이어그램을 멈추지 않습니다. flowchart.js와 시퀀스 다이어그램이 업데이트되었습니다. |
| 이모지 | `:shortcode:`는 `span.githuber-md-emoji` 안의 Unicode 문자가 되며(`.post .emoji`용 사용자 정의 CSS는 수정해야 합니다), 글 본문에서만 변환됩니다. Unicode 이모지가 없는 이름(예: `:octocat:`)은 텍스트로 남습니다. |
| 목차 | 블록 테마에서 작동하며, 글의 제목을 `toc-0`부터 시작하는 id로 나열합니다. 클래식 테마의 id는 바뀌지 않습니다. 목차 링크는 항상 제목의 최종 id를 가리킵니다. 위젯은 여전히 단일 글에서만 표시됩니다. |
| 새 탭에서 링크 열기 | 블록 테마에서 작동하며 `rel="noopener"`를 추가합니다. |
| 설정 | 새로운 최상위 "Githuber MD" 메뉴: 기능마다 카드가 하나씩 있는 "Dashboard"(켜기/끄기, 영향 범위 확인, 설정 열기)와 탭으로 나뉜 "Settings" 페이지가 있습니다. 예전의 설정 > WP Githuber MD 주소는 대시보드를 엽니다. 변경 사항은 "Save"를 클릭할 때 REST 경로 githuber-md/v1/settings를 통해 저장됩니다. 변경한 옵션만 기록되므로 한 번도 저장하지 않은 옵션의 의미는 그대로 유지됩니다. 저장된 옵션은 그대로 읽히며, 제거된 옵션은 해당 그룹을 저장할 때 삭제됩니다. 설정되지 않은 옵션에는 실제 동작이 표시됩니다. 글 유형 목록에는 관리 화면이 있는 유형만 표시됩니다. "About" 탭이 짧아졌습니다. |
| 도구와 권한 | 글별 스위치, HTML to Markdown, 이미지 붙여넣기는 REST API(`githuber-md/v1`)를 사용하며, 역할 이름 대신 권한(`edit_post`, `publish_posts`, `upload_files`)을 따릅니다. HTML to Markdown이 더 이상 큰따옴표를 삭제하지 않습니다. 이미지 붙여넣기는 PNG, JPEG, GIF, WebP를 받으며, 파일의 실제 내용과 업로드 크기 제한을 확인하고, Imgur, sm.ms, Chevereto 업로드는 인증서를 검사하는 WordPress HTTP API를 통해 보냅니다. |
| 글을 리치 에디터로 전환할 때 | 리치 에디터에서 저장하면 이제 Markdown 원본이 대체됩니다(이전 리비전에는 남아 있습니다). "rich editor by default"가 켜져 있어도 이미 Markdown인 글은 계속 Markdown 에디터로 열리고, 아직 Markdown이 아닌 글은 HTML로 저장됩니다. |
| 외부 이미지 가져오기 | WordPress HTTP API를 사용하고, 사설 주소와 로컬 주소를 거부하며(리디렉션 대상인 경우도 포함), PNG, JPEG, GIF, WebP만 받고, 다운로드에 실패하면 URL을 그대로 둡니다. |
| 보안 | Markdown 문법으로 쓴 링크와 이미지는 WordPress가 허용하는 URL 스킴만 유지합니다(이미지는 이미지 data URI도 허용). 그 밖의 스킴은 모든 사용자에 대해 비워집니다. Markdown으로 편집하지 않는 글은 WordPress가 저장하는 것과 똑같이 저장됩니다. 인라인 수식의 `<`는 `&lt;`로 저장됩니다. MathJax는 Safe 확장과 함께 실행되므로 `\href`는 http와 https만 받습니다. 순서도 노드는 일반 링크만 유지하며, `:$function` 클릭 콜백은 더 이상 실행되지 않습니다. 원격 이미지는 파일을 업로드할 수 있는 사용자에 한해서만 복사됩니다. Markdown 글의 HTML은 글쓴이의 권한에 맞춰서도 필터링됩니다. 글쓴이가 필터링되지 않은 HTML을 올릴 수 없으면 편집자나 관리자가 저장해도 필터링됩니다(그런 글에 iframe이나 script를 남기려면 먼저 자신을 글쓴이로 바꾸세요). |
| 제거됨 | 댓글 Markdown 코드(한 번도 작동한 적 없음), 디버그 모드, XML-RPC 코드(한 번도 실행된 적 없음), 모든 admin-ajax 엔드포인트. |
| 관리자 | 플러그인이 더 이상 모든 관리자 화면에 스타일시트를 추가하지 않습니다. 리비전 화면에서 Markdown 필드에 "Markdown content"라는 레이블이 붙습니다. |
| 번역 | 번체 중국어(zh_TW)와 간체 중국어(zh_CN)는 에디터를 포함한 모든 문자열을 번역했습니다. |
| 개발자 | 전역 함수 `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()`, `githuber_load_view()`는 더 이상 사용되지 않습니다(deprecated). 함수는 여전히 존재하며 사용 중단 알림을 로그에 남기고, 이후 메이저 버전에서 제거됩니다. `githuber_get_option()`은 유지됩니다. 새 필터: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`. 철자가 틀린 `githuber_md_suppot_post_types`도 계속 작동합니다. |
| 제거(삭제) | "Clear all Settings"가 켜져 있으면 플러그인을 삭제할 때 MathJax 글 메타도 제거됩니다. 멀티사이트에서는 실행한 사이트만 정리합니다. |

## 자주 묻는 질문

**플러그인을 삭제하면 무엇이 제거되나요?** "Clear all Settings"("General" 탭)를 켠 경우에만 플러그인의 옵션과 글 메타가 삭제됩니다. Markdown을 포함한 글 내용은 절대 삭제되지 않습니다. 멀티사이트 네트워크에서는 삭제 시 실행한 사이트만 정리하며, 다른 사이트의 옵션과 글 메타는 그대로 남습니다.

**글을 리치 에디터로 전환했습니다. Markdown은 어떻게 되나요?** 리치 에디터에서 글을 저장하면 그 HTML이 Markdown 원본을 대체합니다. 그 전에 저장된 리비전에는 Markdown이 남아 있으므로 복원할 수 있습니다.

## 만든 사람

[Terry L.](https://terryl.in) · [블로그](https://terryl.in/ko/blog)

## 개발

호스트에는 Docker와 Make만 있으면 됩니다. PHP, Composer, Node는 컨테이너에서 실행됩니다.

```
make setup     # build images, start containers, install dependencies and WordPress
```

`http://localhost:8000`에 접속해 `admin` / `admin`으로 로그인합니다. 다른 포트를 쓰려면 `WP_PORT=8080`을 설정합니다. 모든 타깃은 `make help`로 볼 수 있습니다.

| 명령 | 하는 일 |
|---|---|
| `make assets` | Vite로 프런트엔드를 `build/`에 빌드합니다(`make assets.watch`는 변경될 때마다 다시 빌드) |
| `make lint` | WordPress 코딩 표준(PHP 7.4+용 WPCS와 PHPCompatibilityWP를 사용하는 PHPCS)과 ESLint(`@wordpress/eslint-plugin`) |
| `make lint.php74` | `php:7.4-cli`에서 릴리스 zip의 모든 PHP 파일에 `php -l` 실행 |
| `make test.php` | PHPUnit: 골든 스냅숏과 통합 테스트 |
| `make compat.install` / `make test.php.matrix` | PHP 7.4에서 PHPUnit 실행: WordPress 7.1 테스트 라이브러리(건너뛰는 테스트 없음)와 최소 버전인 WordPress 6.7을 대상으로(`tests/compat/`; `make test.php74 COMPAT_WP=wp67`은 한쪽만 실행) |
| `make test.js` | Vitest 단위 테스트(먼저 빌드함) |
| `make test.e2e` | Playwright 엔드투엔드 테스트: 블록 테마에서 전부 실행한 다음, 클래식 픽스처 테마 `tests/e2e/fixtures/themes/githuber-classic`에서 프런트엔드 스펙 실행 |
| `make test.e2e.min` | 같은 테스트 모음을 일회용 Compose 프로젝트의 WordPress 6.7에서 실행 |
| `make i18n` / `make i18n.check` | POT와 에디터의 JSON 번역 다시 생성 / 최신 상태인지 확인 |
| `make dist` | `dist/wp-githuber-md-<version>.zip`을 빌드하고(릴리스 워크플로도 같은 스크립트 사용) 내용 확인 |
| `make test.dist` | 일회용 Compose 프로젝트에서 깨끗한 WordPress에 그 zip을 설치하고 `@dist` 스모크 테스트 실행 |
| `make test.multisite` | `http://localhost`(포트 80)의 일회용 멀티사이트에 그 zip을 네트워크 전체로 설치하고 `@multisite` 스모크 테스트 실행 |
| `make wp.profile PROFILE=defaults` | `tests/golden/profiles.php`의 설정 프로필 적용 |
| `make readme.screenshots` | 실행 중인 사이트에서 `assets/images/readme/`의 README 이미지 다시 촬영(`tests/e2e/readme.spec.js`) |

**코드 구조.** PHP는 `src/` 아래에 있으며 `Githuber` 네임스페이스와 WordPress 방식의 파일 이름을 씁니다(`Githuber\Post\Save_Handler`는 `src/post/class-save-handler.php`; `src/class-autoloader.php` 참고). `markdown/`은 Markdown을 HTML로 변환하고, `post/`는 저장·편집·리비전 훅, `rest/`는 REST API, `uploads/`는 이미지 업로드 백엔드, `admin/`은 wp-admin 연결·설정 페이지·메타 박스, `frontend/`는 프런트엔드 출력, `views/`는 템플릿을 담고 있습니다. `admin/class-admin-page.php`가 Dashboard와 Settings 앱(`resources/js/admin`, WordPress의 React 사용, Tailwind는 `#githuber-md-admin`으로 범위 제한)을 제공하고, `rest/class-settings-controller.php`가 그 옵션을 저장합니다. `src/deprecated.php`에는 1.x 전역 함수 네 개가 사용 중단된 심(shim)으로 남아 있습니다. 설계는 `docs/architecture.md`에 있습니다.

**프런트엔드.** 소스는 `resources/js`입니다. `frontend/index.js`는 플러그인이 페이지에 넣는 유일한 스크립트(몇 킬로바이트짜리 스크립트 모듈)로, 설정을 읽고 페이지에 무엇이 필요한지 찾은 뒤 기능 청크(`features/*.js`: Prism 또는 highlight.js, 복사 버튼, 링크 타깃, KaTeX, MathJax 3, Mermaid, flowchart, 시퀀스 다이어그램, 이모지, 목차)를 필요할 때 가져옵니다. `editor/`는 CodeMirror 6 에디터이고 `admin/`은 Dashboard와 Settings 앱입니다(컴포넌트는 Airygen SEO에서 이식). jQuery는 쓰지 않습니다. 모든 라이브러리는 `node_modules`에서 가져와 Vite가 `build/`에 번들링합니다(Git에는 없으며 `make dist`와 릴리스 워크플로가 빌드). `build/entries.php`가 해시가 붙은 엔트리 파일을 PHP에 알려 줍니다. 다른 호스트에서 불러오는 파일은 없습니다.

**골든 스냅숏.** `tests/golden/fixtures/*.md`를 `tests/golden/profiles.php`의 모든 프로필로 저장하고, 데이터베이스에 들어가는 내용, 에디터가 돌려받는 내용, 방문자가 보는 내용을 `tests/golden/expected/`와 비교합니다. 이것이 기존 글에 대한 호환성 계약입니다. 출력 변경이 의도된 경우에만 `make test.golden.update`로 업데이트하고, diff를 검토하세요.

**스냅숏 업데이트.** 스냅숏 종류마다 다시 쓰는 방법이 따로 있습니다. 의도된 출력 변경일 때만 실행하고, 유지하기 전에 diff를 검토하세요.

| 스냅숏 | 위치 | 다시 쓰는 방법 |
|---|---|---|
| 골든 저장, 표시, 애셋 출력 | `tests/golden/expected/` | `make test.golden.update`(폴더를 삭제한 다음 `GOLDEN_UPDATE=1`로 `--group golden` 다시 실행) |
| 프로필별 프런트엔드 인라인 CSS(`md-style`) | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style`(`make test.golden.update`는 이 파일들을 건드리지 않음) |
| 기록된 HTTP 응답(oEmbed) | `tests/php/fixtures/http/` | URL을 직접 다시 가져와 파일을 교체합니다. PHPUnit 테스트는 절대 온라인에 접속하지 않습니다. 기록된 응답이 없는 HTTP 요청은 테스트를 실패시킵니다. |
| E2E 스크린샷(기능 블록과 테마마다 한 장씩, 그리고 글 전체) | `tests/e2e/__screenshots__/` | `make test.e2e.update`(두 테마 모두) |

**프로브 스크립트.** `tests/php/fixtures/probes/`에는 테스트가 새 PHP 프로세스에서 실행하는 스크립트가 있습니다. PHPUnit 안에서는 할 수 없는 일을 위한 것입니다. 요구 사항 알림은 플러그인의 메인 파일이 포함될 때 결정되고(`admin-notices.php`, `test-requirements.php`에서 사용), `uninstall.php`에는 상수 `WP_UNINSTALL_PLUGIN`이 필요한데 이 상수는 한번 정의되면 실행이 끝날 때까지 정의된 채로 남습니다(`uninstall.php`, `test-uninstall.php`에서 사용). 스크립트는 PHPUnit 테스트 데이터베이스를 읽고, 기록한 내용은 모두 롤백하며, 결과를 마지막 줄 `GITHUBER_PROBE <JSON>`으로 출력합니다. 디버그하려면 테스트 데이터베이스가 있는 동안 직접 실행합니다. 예: `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**번역.** `languages/`에는 POT, `zh_TW`와 `zh_CN` 카탈로그, 에디터의 JSON 파일이 있습니다. 문자열을 바꾼 뒤에는 `make i18n`을 실행하고, 새 항목을 번역하고, `.mo` 파일을 컴파일한(`msgfmt`) 다음, `make i18n`을 다시 실행합니다. `tests/js/translations.test.js`가 모든 항목이 번역되었는지 확인합니다.

## 라이선스

GPLv3 이상
