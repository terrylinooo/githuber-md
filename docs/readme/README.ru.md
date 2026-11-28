# Githuber MD: редактор Markdown для WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD позволяет писать записи и страницы WordPress в Markdown. Плагин заменяет текстовое поле классического редактора редактором Markdown (CodeMirror 6) с предпросмотром в реальном времени. На сайте он добавляет подсветку кода, математические формулы, диаграммы, эмодзи и оглавление.

Все библиотеки поставляются вместе с плагином. Ни редактор, ни ваш сайт ничего не загружают с других серверов.

## Как это работает

1. Ваш Markdown хранится в `wp_posts.post_content_filtered`.
2. При сохранении Markdown преобразуется в HTML и записывается в `wp_posts.post_content`. Именно этот HTML видят посетители, ленты и другие плагины.
3. На сайте один небольшой скрипт проверяет каждую страницу и загружает только нужные ей библиотеки. Запись, сохранённая до включения какой-либо функции, тоже её получает, без повторного сохранения.

## Требования

* WordPress 6.7 или новее (проверено до 7.1)
* PHP 7.4 или новее

## Загрузка

| Источник | Загрузка |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Релизы на GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Установка

1. Установите плагин на экране «Плагины» или загрузите папку `wp-githuber-md` в `/wp-content/plugins/`.
2. Активируйте его на экране «Плагины».
3. Откройте «Githuber MD > Dashboard», чтобы включить функции, и «Githuber MD > Settings», чтобы их настроить.

## Возможности

### Редактор Markdown с предпросмотром в реальном времени

![Редактор в режиме разделённого экрана](../../assets/images/readme/editor.png)

* Панель инструментов и сочетания клавиш.
* Три режима: только редактирование, разделённый экран или только предпросмотр.
* Полноэкранный режим, номера строк, светлая или тёмная тема.
* Сервер формирует предпросмотр так же, как сохранённую запись, поэтому подсвеченный код, формулы и диаграммы выглядят ровно так, как они будут опубликованы.
* Кнопки панели инструментов «Read more» (`<!--more-->`) и «Page break» (`<!--nextpage-->`).

### Вставка и перетаскивание изображений

![Вставка изображения в редактор](../../assets/images/readme/image-paste.png)

Вставьте или перетащите изображение в редактор, чтобы загрузить его. Оно может попасть:

* в библиотеку файлов;
* в папку uploads;
* на Imgur, sm.ms или Chevereto.

Разметка Markdown для изображения вставляется в то место, куда вы его вставили.

### Из HTML в Markdown

![Преобразование записи из HTML в Markdown](../../assets/images/readme/html-to-markdown.png)

Для записи, написанной в HTML, выводится уведомление «Convert to Markdown». Блок «HTML to Markdown» рядом с редактором преобразует любой текст, который находится в редакторе.

### На вашем сайте

Каждый снимок показывает всё окно браузера; нажмите на него, чтобы увидеть в полном размере.

| Снимок экрана | Функция |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Подсветка кода"></a> | **Подсветка кода**<br>Prism или highlight.js, с кнопкой копирования. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Математические формулы"></a> | **Математические формулы**<br>KaTeX или MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Диаграммы и графики, написанные в синтаксисе Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Блок-схемы"></a> | **Блок-схемы**<br>Блок-схемы, которые рисует flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Диаграммы последовательности"></a> | **Диаграммы последовательности**<br>Диаграммы последовательности UML, описанные текстом. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Оглавление"></a> | **Оглавление**<br>Внутри записи или в виде виджета. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Списки задач и эмодзи"></a> | **Списки задач и эмодзи**<br>Списки задач в стиле GitHub и эмодзи Unicode из `:shortcode:`. |

### Панель управления и настройки

![Панель «Dashboard»](../../assets/images/readme/dashboard.png)

В меню Githuber MD есть «Dashboard» с отдельной карточкой для каждой функции: её можно включить или выключить, посмотреть, на что она влияет, и открыть её настройки. Страница «Settings» разбита на вкладки.

![Настройки: вкладка Editor](../../assets/images/readme/settings-editor.png)

### Прочее

* Markdown Extra, фигуры HTML5 с подписями и оформление встроенного кода в виде клавиш клавиатуры.
* Включение и отключение Markdown для отдельной записи. Работает с редактором блоков и произвольными типами записей.
* По желанию — загрузка внешних изображений в папку uploads при сохранении.
* Анализ читабельности Markdown в Yoast SEO.
* Все инструменты редактора работают через REST API (`githuber-md/v1`), который проверяет права (capabilities) пользователя.
* Переводы: традиционный китайский (zh_TW) и упрощённый китайский (zh_CN).

## Обновление с 1.x

Версия 2.0.0 — это полностью переписанный плагин. Обновление не изменяет записи. Вот что заметят пользователи 1.x:

* **Требования:** WordPress 6.7 и PHP 7.4 или новее.
* **Редактор:** CodeMirror 6 заменяет Editor.md. Словарей проверки орфографии, инструмента подсказки ключевых слов и тем Editor.md больше нет.
* **Без CDN:** Все библиотеки поставляются вместе с плагином. С других сайтов ничего не загружается.
* **Настройки:** Новое меню Githuber MD со страницами «Dashboard» и «Settings». Сохранённые настройки остаются.
* **Безопасность:** Содержимое фильтруется строже. Ссылка, записанная в Markdown, сохраняет только те схемы URL, которые разрешает WordPress, а запись, автор которой не может публиковать нефильтрованный HTML, фильтруется всегда.

Полный список изменений — в [журнале изменений](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Частые вопросы

**Что удаляется при удалении плагина?** Опции плагина и метаданные записей удаляются, только если включена опция «Clear all Settings» (вкладка «General»). Содержимое записей, включая Markdown, не удаляется никогда. В мультисайтовой сети удаление очищает только тот сайт, на котором оно выполняется; остальные сайты сохраняют свои опции и метаданные записей.

**Я переключил запись на визуальный редактор. Что будет с её Markdown?** Когда вы сохраните запись из визуального редактора, её HTML заменит исходный Markdown. Сохранённые ранее редакции по-прежнему содержат Markdown, и их можно восстановить.

## Автор

[Terry L.](https://terryl.in) · [Блог](https://terryl.in/ru/blog)

## Разработка

На хосте нужны только Docker и Make; PHP, Composer и Node работают в контейнерах.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Откройте `http://localhost:8000` и войдите как `admin` / `admin`. Чтобы использовать другой порт, задайте `WP_PORT=8080`. Список всех целей выводит `make help`.

| Команда | Что делает |
|---|---|
| `make assets` | Собирает фронтенд в `build/` с помощью Vite (`make assets.watch` пересобирает при изменениях) |
| `make lint` | WordPress Coding Standards (PHPCS с WPCS и PHPCompatibilityWP для PHP 7.4+) и ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: эталонные снимки (golden) и интеграционные тесты |
| `make test.js` | Модульные тесты Vitest (сначала выполняется сборка) |
| `make test.e2e` | Сквозные тесты Playwright: всё на блочной теме, затем спецификации фронтенда на классической тестовой теме `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Собирает `dist/wp-githuber-md-<version>.zip` (релизный workflow использует тот же скрипт) и проверяет его содержимое |

## Лицензия

GPLv3 или более поздняя
