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

* **요구 사항:** WordPress 6.7 이상, PHP 7.4 이상.
* **에디터:** Editor.md 대신 CodeMirror 6을 사용합니다. 맞춤법 검사 사전, 키워드 제안 도구, Editor.md 테마는 없어졌습니다.
* **CDN 없음:** 모든 라이브러리가 플러그인에 포함되어 있습니다. 다른 사이트에서는 아무것도 불러오지 않습니다.
* **설정:** 새 Githuber MD 메뉴에 "Dashboard"와 "Settings" 페이지가 있습니다. 저장해 둔 옵션은 그대로 유지됩니다.
* **보안:** 콘텐츠를 더 엄격하게 필터링합니다. Markdown으로 쓴 링크는 WordPress가 허용하는 URL 스킴만 유지하며, 필터링되지 않은 HTML을 올릴 수 없는 글쓴이의 글은 항상 필터링됩니다.

전체 변경 사항은 [변경 기록](https://wordpress.org/plugins/wp-githuber-md/#developers)에서 볼 수 있습니다.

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
| `make test.php` | PHPUnit: 골든 스냅숏과 통합 테스트 |
| `make test.js` | Vitest 단위 테스트(먼저 빌드함) |
| `make test.e2e` | Playwright 엔드투엔드 테스트: 블록 테마에서 전부 실행한 다음, 클래식 픽스처 테마 `tests/e2e/fixtures/themes/githuber-classic`에서 프런트엔드 스펙 실행 |
| `make dist` | `dist/wp-githuber-md-<version>.zip`을 빌드하고(릴리스 워크플로도 같은 스크립트 사용) 내용 확인 |

## 라이선스

GPLv3 이상
