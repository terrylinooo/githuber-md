# Githuber MD: محرر Markdown لـ WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

تتيح لك Githuber MD كتابة مقالات وصفحات WordPress بلغة Markdown. تستبدل الإضافة مربع النص في المحرر الكلاسيكي بمحرر Markdown (CodeMirror 6) مع معاينة مباشرة. وعلى موقعك تضيف تلوين الشيفرة البرمجية، والمعادلات الرياضية، والمخططات، والرموز التعبيرية (emoji)، وجدول المحتويات.

جميع المكتبات مضمّنة في الإضافة. لا المحرر ولا موقعك يحمّلان أي شيء من خادم آخر.

## آلية العمل

1. يُحفظ نص Markdown الخاص بك في `wp_posts.post_content_filtered`.
2. عند الحفظ، يُحوَّل Markdown إلى HTML ويُحفظ في `wp_posts.post_content`. وهذا الـ HTML هو ما يراه الزوار وخلاصات RSS والإضافات الأخرى.
3. على موقعك، يفحص سكربت صغير واحد كل صفحة ولا يحمّل إلا المكتبات التي تحتاجها. والمقالة المحفوظة قبل تفعيلك لميزة ما تحصل على تلك الميزة أيضًا، دون الحاجة إلى حفظها من جديد.

## المتطلبات

* WordPress 6.7 أو أحدث (مُختبَر حتى 7.1)
* PHP 7.4 أو أحدث

## التنزيل

| المصدر | التنزيل |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| إصدارات GitHub | https://github.com/terrylinooo/githuber-md/releases |

## التثبيت

1. ثبّت الإضافة من شاشة الإضافات، أو ارفع المجلد `wp-githuber-md` إلى `/wp-content/plugins/`.
2. فعّلها من شاشة الإضافات.
3. انتقل إلى "Githuber MD > Dashboard" لتفعيل الميزات، وإلى "Githuber MD > Settings" لضبطها.

## الميزات

### محرر Markdown مع معاينة مباشرة

![المحرر في وضع العرض المقسوم](../../assets/images/readme/editor.png)

* شريط أدوات واختصارات لوحة المفاتيح.
* ثلاثة أوضاع: التحرير فقط، أو العرض المقسوم، أو المعاينة فقط.
* ملء الشاشة، وأرقام الأسطر، وسمة فاتحة أو داكنة.
* يعرض الخادم المعاينة بالطريقة نفسها التي يعرض بها المقالة المحفوظة، فترى الشيفرة الملوّنة والمعادلات والمخططات تمامًا كما ستظهر.
* أزرار في شريط الأدوات لـ "Read more" (`<!--more-->`) و"Page break" (`<!--nextpage-->`).

### لصق الصور أو إفلاتها

![لصق صورة في المحرر](../../assets/images/readme/image-paste.png)

الصق صورة في المحرر أو أفلتها فيه لرفعها. ويمكن أن تُرفع إلى:

* مكتبة الوسائط؛
* مجلد uploads؛
* Imgur أو sm.ms أو Chevereto.

تُدرج شيفرة Markdown الخاصة بالصورة في الموضع الذي لصقتها فيه.

### من HTML إلى Markdown

![تحويل مقالة HTML إلى Markdown](../../assets/images/readme/html-to-markdown.png)

تعرض المقالة المكتوبة بـ HTML إشعار "Convert to Markdown". ويحوّل مربع "HTML to Markdown" المجاور للمحرر أي نص موجود في المحرر.

### على موقعك

كل صورة تُظهر نافذة المتصفح كاملة؛ انقر عليها لرؤيتها بحجمها الكامل.

| لقطة الشاشة | الميزة |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="تلوين الشيفرة"></a> | **تلوين الشيفرة**<br>Prism أو highlight.js، مع زر للنسخ. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="المعادلات الرياضية"></a> | **المعادلات الرياضية**<br>KaTeX أو MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>مخططات ورسوم بيانية مكتوبة بصيغة Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="المخططات الانسيابية"></a> | **المخططات الانسيابية**<br>مخططات انسيابية ترسمها flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="مخططات التسلسل"></a> | **مخططات التسلسل**<br>مخططات تسلسل UML مكتوبة كنص. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="جدول المحتويات"></a> | **جدول المحتويات**<br>داخل المقالة أو كودجة (widget). |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="قوائم المهام والرموز التعبيرية"></a> | **قوائم المهام والرموز التعبيرية**<br>قوائم مهام بأسلوب GitHub، ورموز تعبيرية Unicode من `:shortcode:`. |

### لوحة التحكم والإعدادات

![لوحة التحكم](../../assets/images/readme/dashboard.png)

تحتوي قائمة Githuber MD على صفحة "Dashboard" فيها بطاقة لكل ميزة: فعّلها أو عطّلها، واطّلع على ما تؤثر فيه، وافتح إعداداتها. أما صفحة "Settings" فمقسّمة إلى تبويبات.

![Settings: تبويب Editor](../../assets/images/readme/settings-editor.png)

### المزيد

* Markdown Extra، وعناصر figure في HTML5 مع تعليقات توضيحية، ونمط مفاتيح لوحة المفاتيح للشيفرة المضمّنة في السطر.
* تفعيل Markdown أو تعطيله لمقالة واحدة. يعمل مع محرر المكوّنات وأنواع المحتوى المخصصة.
* خيار لتنزيل الصور البعيدة إلى مجلد uploads عند الحفظ.
* تحليل قابلية القراءة في Yoast SEO لنص Markdown.
* تعمل كل أدوات المحرر عبر REST API (`githuber-md/v1`) تتحقق من صلاحيات المستخدم.
* الترجمات: الصينية التقليدية (zh_TW) والصينية المبسطة (zh_CN).

## الترقية من 1.x

الإصدار 2.0.0 إعادة كتابة للإضافة بأكملها. لا تُغيّر الترقية المقالات. ما سيلاحظه مستخدم 1.x:

* **المتطلبات:** WordPress 6.7 و PHP 7.4 أو أحدث.
* **المحرر:** يحل CodeMirror 6 محل Editor.md. أُزيلت قواميس التدقيق الإملائي وأداة اقتراح الكلمات المفتاحية وقوالب Editor.md.
* **بلا CDN:** كل المكتبات مضمّنة مع الإضافة. لا يُحمَّل أي شيء من موقع آخر.
* **الإعدادات:** قائمة Githuber MD جديدة تضم صفحتي "Dashboard" و "Settings". تبقى خياراتك المحفوظة كما هي.
* **الأمان:** يُرشَّح المحتوى بصرامة أكبر. الرابط المكتوب بصيغة Markdown يحتفظ فقط بمخططات URL التي يسمح بها WordPress، والمقالة التي لا يستطيع كاتبها نشر HTML غير مرشَّح تُرشَّح دائمًا.

القائمة الكاملة للتغييرات موجودة في [سجل التغييرات](https://wordpress.org/plugins/wp-githuber-md/#developers).

## الأسئلة الشائعة

**ما الذي يزيله إلغاء التثبيت؟** لا تُحذف خيارات الإضافة وبيانات post meta إلا عند تفعيل "Clear all Settings" (تبويب "General"). أما محتوى المقالات، بما فيه Markdown، فلا يُحذف أبدًا. وفي شبكة متعددة المواقع، لا ينظّف إلغاء التثبيت إلا الموقع الذي يعمل عليه؛ وتحتفظ المواقع الأخرى بخياراتها وبيانات post meta الخاصة بها.

**حوّلت مقالة إلى المحرر المرئي. ماذا يحدث لنص Markdown الخاص بها؟** عند حفظ المقالة من المحرر المرئي، يحل الـ HTML الخاص بها محل مصدر Markdown. وتظل المراجعات المحفوظة قبل ذلك تحتوي على Markdown ويمكن استعادتها.

## المؤلف

[Terry L.](https://terryl.in) · [المدونة](https://terryl.in/ar/blog)

## التطوير

لا يلزم على الجهاز المضيف سوى Docker وMake؛ أما PHP وComposer وNode فتعمل داخل حاويات.

```
make setup     # build images, start containers, install dependencies and WordPress
```

افتح `http://localhost:8000` وسجّل الدخول باستخدام `admin` / `admin`. اضبط `WP_PORT=8080` لاستخدام منفذ آخر. شغّل `make help` لعرض جميع الأهداف.

| الأمر | ما يفعله |
|---|---|
| `make assets` | يبني الواجهة الأمامية في `build/` باستخدام Vite (يعيد `make assets.watch` البناء عند كل تغيير) |
| `make lint` | WordPress Coding Standards (PHPCS مع WPCS وPHPCompatibilityWP لـ PHP 7.4+) وESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: لقطات golden واختبارات التكامل |
| `make test.js` | اختبارات الوحدة بـ Vitest (يبني أولًا) |
| `make test.e2e` | اختبارات شاملة (end-to-end) بـ Playwright: كل شيء على سمة المكوّنات، ثم مواصفات الواجهة الأمامية على السمة الكلاسيكية التجريبية `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | يبني `dist/wp-githuber-md-<version>.zip` (يستخدم مسار عمل الإصدار السكربت نفسه) ويتحقق من محتوياته |

## الترخيص

GPLv3 أو أحدث
