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

| المجال | ما الذي تغيّر |
| --- | --- |
| المتطلبات | WordPress 6.7 وPHP 7.4 أو أحدث. على الإصدارات الأقدم تعرض الإضافة إشعارًا ولا تفعل شيئًا آخر؛ وتظل المقالات المنشورة معروضة. |
| المقالات | لا تُغيّر الترقية المقالات المخزّنة. لا يزال Markdown يُخزَّن في `post_content_filtered` وHTML في `post_content`، كما كان من قبل. |
| المحرر | يحل CodeMirror 6 محل Editor.md، مع شريط أدوات، واختصارات لوحة المفاتيح، وأوضاع التحرير / العرض المقسوم / المعاينة، وملء الشاشة، ولصق الصور وإفلاتها، ونافذة الوسائط. لا يوجد إعداد للعودة إلى المحرر القديم (الخيار `editor_engine` كان موجودًا أثناء التطوير فقط). تعرض المقالة المكتوبة بـ HTML إشعار "Convert to Markdown". |
| أدوات المحرر المُزالة | قواميس التدقيق الإملائي (يُستخدم التدقيق الإملائي المدمج في المتصفح)، وأداة اقتراح الكلمات المفتاحية، وسمات Editor.md (المحرر الآن فاتح أو داكن)، وسمة شريط الأدوات، وخيار "HTML decode"، وأزرار التاريخ/الوقت وكيانات HTML والروابط المرجعية ومنتقي الرموز التعبيرية. أصبح Ctrl/Cmd-K الآن لإدراج "رابط". |
| المعاينة | يعرضها الخادم عبر الشيفرة نفسها المستخدمة في الحفظ، فتطابق المقالة المحفوظة. يُعرض `[toc]` حرفيًا، كما على الموقع. والمحتوى المُضمَّن (embed) الذي لم يُعرض من قبل يظهر كرابط إلى أن تُشاهَد المقالة. لا تكتب المعاينة أي شيء ولا ترسل أي طلب إلى موقع آخر. |
| بلا CDN | جميع المكتبات مجمّعة مع الإضافة. أُزيل خيارا `cdnjs` / `jsDelivr` وتُتجاهل القيم المخزّنة لهما. لا يُحمَّل أي شيء من موقع آخر، لا في المحرر ولا في الواجهة الأمامية. |
| التحميل | سكربت صغير واحد في الواجهة الأمامية؛ ولا تُحمَّل المكتبات إلا في الصفحات التي تحتاجها. والمقالات المحفوظة قبل تفعيل وحدة ما تحصل عليها الآن دون إعادة حفظ. تعرض صفحات الأرشيف مكوّنات كل مقالة. وحجم الحزمة الآن نحو نصف حجمها في 1.x. |
| التلوين | Prism 1.30 وhighlight.js 11 (أسماء class جديدة؛ وأُعيدت تسمية بعض سمات highlight.js). عند تفعيل الاثنين معًا لا يعمل إلا Prism، وتخزّن صفحة الإعدادات ذلك على هذا النحو. يقع زر النسخ خارج `<pre>`، لذا أصبحت كتل الشيفرة أضيق قليلًا من جهة اليسار. |
| المعادلات | KaTeX 0.19؛ وMathJax 3 من الإضافة نفسها (بدون قائمة النقر بالزر الأيمن). |
| المخططات | Mermaid 12 (مظهر افتراضي جديد، وعُقد أعرض). لم يعد Mermaid يتعطل عند تفعيل Prism. المخطط الذي يحتوي على خطأ يحتفظ بنصه المصدري بدلًا من صورة الخطأ، ولا يوقف المخططات الأخرى. حُدّثت flowchart.js ومخططات التسلسل. |
| الرموز التعبيرية | يتحول `:shortcode:` إلى محرف Unicode داخل `span.githuber-md-emoji` (يجب تعديل أي CSS مخصص لـ `.post .emoji`)، وذلك في محتوى المقالة فقط. الأسماء التي لا يقابلها رمز Unicode (مثل `:octocat:`) تبقى نصًا. |
| جدول المحتويات | يعمل في سمات المكوّنات، حيث يسرد عناوين المقالة بمعرّفات (id) تبدأ من `toc-0`؛ ولم تتغير المعرّفات في السمات الكلاسيكية. تشير روابط جدول المحتويات دائمًا إلى المعرّف النهائي للعنوان. ولا تزال الودجة تظهر في صفحات المقالات المفردة فقط. |
| فتح الروابط في تبويب جديد | يعمل في سمات المكوّنات ويضيف `rel="noopener"`. |
| الإعدادات | قائمة Githuber MD جديدة في المستوى الأعلى: صفحة "Dashboard" فيها بطاقة لكل ميزة (فعّلها أو عطّلها، واطّلع على ما تؤثر فيه، وافتح إعداداتها) وصفحة "Settings" مقسّمة إلى تبويبات. العنوان القديم الإعدادات > WP Githuber MD يفتح لوحة التحكم. تُخزَّن التغييرات عند النقر على حفظ، عبر مسار REST githuber-md/v1/settings؛ ولا يُكتب إلا الخيارات التي غيّرتها، فتحتفظ الخيارات التي لم تحفظها قط بمعناها. تُقرأ الخيارات المخزّنة دون تغيير؛ وتُحذف الخيارات المُزالة عند حفظ مجموعتها. الخيارات غير المضبوطة تُظهر ما تفعله فعليًا. لا تعرض قائمة أنواع المحتوى إلا الأنواع التي لها شاشة إدارة. وتبويب "About" أصبح أقصر. |
| الأدوات والصلاحيات | يستخدم مفتاح التبديل الخاص بكل مقالة، وأداة HTML إلى Markdown، ولصق الصور REST API (`githuber-md/v1`)، وتعتمد على الصلاحيات (`edit_post` و`publish_posts` و`upload_files`) بدلًا من أسماء الأدوار. لم تعد أداة HTML إلى Markdown تحذف علامات الاقتباس المزدوجة. يقبل لصق الصور صيغ PNG وJPEG وGIF وWebP، ويتحقق من المحتوى الفعلي للملف ومن حد حجم الرفع، ويرسل عمليات الرفع إلى Imgur وsm.ms وChevereto عبر WordPress HTTP API مع التحقق من الشهادات. |
| تحويل مقالة إلى المحرر المرئي | حفظ المقالة من المحرر المرئي يستبدل الآن مصدر Markdown (وتحتفظ به المراجعات الأقدم). ومع خيار "rich editor by default"، تظل المقالات المكتوبة بـ Markdown أصلًا تُفتح في محرر Markdown، أما المقالات التي لم تُكتب بـ Markdown بعد فتُحفظ بصيغة HTML. |
| جلب الصور البعيدة | يستخدم WordPress HTTP API، ويرفض العناوين الخاصة والمحلية (حتى بوصفها وجهات لإعادة التوجيه)، ولا يقبل إلا PNG وJPEG وGIF وWebP، ويترك عنوان URL كما هو عند فشل التنزيل. |
| الأمان | الروابط والصور المكتوبة بصيغة Markdown تحتفظ فقط بمخططات URL التي يسمح بها WordPress (إضافةً إلى data URI للصور في حالة الصور)؛ أما المخططات الأخرى فتُفرَّغ لجميع المستخدمين. المقالة التي لا تُحرَّر بصيغة Markdown تُحفظ تمامًا كما يحفظها WordPress. الرمز `<` في المعادلات السطرية يُحفظ على شكل `&lt;`. يعمل MathJax مع امتداد Safe، لذلك لا يقبل `\href` سوى http و https. عُقد المخططات الانسيابية تحتفظ بالروابط العادية فقط، ولم تعد دوال النقر `:$function` تُنفَّذ. لا تُنسخ الصور البعيدة إلا للمستخدمين الذين يستطيعون رفع الملفات. يُرشَّح HTML الخاص بمقالة Markdown بحسب كاتبها أيضًا: إذا كان الكاتب لا يستطيع نشر HTML غير مرشَّح، فإن الحفظ الذي يجريه محرر أو مدير يُرشَّح كذلك (للإبقاء على iframe أو script في مقالة كهذه، اجعل نفسك كاتبها أولًا). |
| ما أُزيل | شيفرة Markdown للتعليقات (لم تعمل قط)، ووضع التصحيح (debug)، وشيفرة XML-RPC (لم تُنفَّذ قط)، وجميع نقاط admin-ajax. |
| لوحة الإدارة | لم تعد الإضافة تضيف ورقة أنماط إلى كل شاشة إدارة. تُسمّي شاشة المراجعات حقل Markdown باسم "Markdown content". |
| الترجمات | تغطي الصينية التقليدية (zh_TW) والصينية المبسطة (zh_CN) كل النصوص، بما فيها المحرر. |
| المطوّرون | الدوال العامة `githuber_get_current_post_id()` و`githuber_get_current_post_type()` و`githuber_current_user_can()` و`githuber_load_view()` أصبحت مُهمَلة (deprecated): لا تزال موجودة وتسجّل إشعار إهمال، وستُزال في إصدار رئيسي لاحق. تبقى `githuber_get_option()`. مرشّحات (filters) جديدة: `githuber_md_supported_post_types` و`githuber_md_content_selector` و`githuber_md_preview_max_bytes` و`githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`؛ ولا يزال المرشّح ذو الاسم المكتوب خطأً `githuber_md_suppot_post_types` يعمل. |
| إلغاء التثبيت | عند تفعيل "Clear all Settings"، يزيل إلغاء التثبيت أيضًا بيانات post meta الخاصة بـ MathJax. وفي الشبكات المتعددة المواقع (multisite) لا ينظّف إلا الموقع الذي يعمل عليه. |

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
| `make lint.php74` | يشغّل `php -l` على كل ملف PHP في ملف zip الخاص بالإصدار داخل `php:7.4-cli` |
| `make test.php` | PHPUnit: لقطات golden واختبارات التكامل |
| `make compat.install` / `make test.php.matrix` | PHPUnit على PHP 7.4: مقابل مكتبات اختبار WordPress 7.1 (دون تخطي أي اختبار) ومقابل WordPress 6.7، الحد الأدنى (`tests/compat/`؛ ويشغّل `make test.php74 COMPAT_WP=wp67` مسارًا واحدًا) |
| `make test.js` | اختبارات الوحدة بـ Vitest (يبني أولًا) |
| `make test.e2e` | اختبارات شاملة (end-to-end) بـ Playwright: كل شيء على سمة المكوّنات، ثم مواصفات الواجهة الأمامية على السمة الكلاسيكية التجريبية `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | مجموعة الاختبارات نفسها على WordPress 6.7، في مشروع Compose مؤقت |
| `make i18n` / `make i18n.check` | يعيد بناء ملف POT وترجمات JSON الخاصة بالمحرر / يتحقق من أنها محدّثة |
| `make dist` | يبني `dist/wp-githuber-md-<version>.zip` (يستخدم مسار عمل الإصدار السكربت نفسه) ويتحقق من محتوياته |
| `make test.dist` | يثبّت ملف zip هذا على WordPress نظيف في مشروع Compose مؤقت ويشغّل اختبار الدخان `@dist` |
| `make test.multisite` | يثبّت ملف zip على مستوى الشبكة في موقع multisite مؤقت على `http://localhost` (المنفذ 80) ويشغّل اختبار الدخان `@multisite` |
| `make wp.profile PROFILE=defaults` | يطبّق ملف تعريف إعدادات من `tests/golden/profiles.php` |
| `make readme.screenshots` | يعيد التقاط صور README في `assets/images/readme/` من الموقع قيد التشغيل (`tests/e2e/readme.spec.js`) |

**بنية الشيفرة.** توجد شيفرة PHP في `src/` ضمن مساحة الأسماء `Githuber` بأسماء ملفات على طريقة WordPress (`Githuber\Post\Save_Handler` هو `src/post/class-save-handler.php`؛ راجع `src/class-autoloader.php`): يحوّل `markdown/` نص Markdown إلى HTML، ويضم `post/` خطافات الحفظ والتحرير والمراجعات، و`rest/` واجهة REST API، و`uploads/` واجهات رفع الصور الخلفية، و`admin/` ربط wp-admin وصفحة الإعدادات والصناديق الوصفية (meta boxes)، و`frontend/` مخرجات الواجهة الأمامية، و`views/` القوالب. يقدّم `admin/class-admin-page.php` تطبيق Dashboard وSettings (`resources/js/admin`، باستخدام React من WordPress، وTailwind محصور في `#githuber-md-admin`) ويحفظ `rest/class-settings-controller.php` خياراته. ويحتفظ `src/deprecated.php` بأربع دوال عامة من 1.x كدوال وسيطة (shims) مُهمَلة. أما `docs/architecture.md` فهو وثيقة التصميم.

**الواجهة الأمامية.** `resources/js` هو المصدر: `frontend/index.js` هو السكربت الوحيد الذي تضعه الإضافة في الصفحة (وحدة سكربت بحجم بضعة كيلوبايتات)؛ يقرأ إعداداته، ويحدد ما تحتاجه الصفحة، ويستورد أجزاء الميزات (`features/*.js`: Prism أو highlight.js، وأزرار النسخ، وهدف الروابط، وKaTeX، وMathJax 3، وMermaid، وflowchart، ومخططات التسلسل، والرموز التعبيرية، وجدول المحتويات) عند الحاجة. `editor/` هو محرر CodeMirror 6 و`admin/` هو تطبيق Dashboard وSettings (مكوّناته منقولة من Airygen SEO). لا jQuery. تأتي كل مكتبة من `node_modules` ويجمّعها Vite في `build/` (غير موجود في Git؛ يبنيه `make dist` ومسار عمل الإصدار). يُعلِم `build/entries.php` شيفرة PHP بملفات الدخول ذات الأسماء المُجزّأة (hashed). لا يُحمَّل أي ملف من مضيف آخر.

**لقطات golden.** تُحفظ الملفات `tests/golden/fixtures/*.md` تحت كل ملف تعريف في `tests/golden/profiles.php`؛ ثم يُقارَن ما يصل إلى قاعدة البيانات، وما يتلقاه المحرر، وما يراه الزوار مع `tests/golden/expected/`. وهي عقد التوافق للمقالات الموجودة. حدّثها باستخدام `make test.golden.update` فقط عندما يكون تغيّر المخرجات مقصودًا، وراجع الفروقات (diff).

**تحديث اللقطات.** لكل نوع من اللقطات طريقته الخاصة في إعادة الكتابة؛ لا تشغّلها إلا لتغيير مقصود في المخرجات، وراجع الفروقات قبل الاحتفاظ بها.

| اللقطة | الموقع | طريقة إعادة الكتابة |
|---|---|---|
| مخرجات golden للحفظ والعرض والأصول | `tests/golden/expected/` | `make test.golden.update` (يحذف المجلد، ثم يعيد تشغيل `--group golden` مع `GOLDEN_UPDATE=1`) |
| CSS المضمّن في الواجهة الأمامية (`md-style`) لكل ملف تعريف | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (لا يمسّ `make test.golden.update` هذه الملفات) |
| استجابات HTTP مسجّلة (oEmbed) | `tests/php/fixtures/http/` | اجلب عنوان URL مجددًا يدويًا واستبدل الملف. لا تتصل مجموعة PHPUnit بالإنترنت أبدًا: أي طلب HTTP بلا استجابة مسجّلة يُفشل الاختبار. |
| لقطات شاشة E2E (واحدة لكل كتلة ميزة وسمة، بالإضافة إلى المقالة كاملة) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (كلتا السمتين) |

**سكربتات الفحص (probe).** يحتوي `tests/php/fixtures/probes/` على سكربتات تشغّلها الاختبارات في عملية PHP جديدة، لما لا يمكن حدوثه داخل PHPUnit: إشعارات المتطلبات تُحسم أثناء تضمين الملف الرئيسي للإضافة (`admin-notices.php`، ويستخدمه `test-requirements.php`)، و`uninstall.php` يحتاج إلى الثابت `WP_UNINSTALL_PLUGIN`، الذي سيبقى معرّفًا لبقية التشغيل (`uninstall.php`، ويستخدمه `test-uninstall.php`). تقرأ هذه السكربتات قاعدة بيانات اختبار PHPUnit، وتتراجع عن أي شيء تكتبه، وتطبع نتيجتها في سطر أخير بالشكل `GITHUBER_PROBE <JSON>`. لتصحيح أحدها، شغّله يدويًا ما دامت قاعدة بيانات الاختبار موجودة، مثلًا `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**الترجمات.** يحتوي `languages/` على ملف POT، وكتالوجَي `zh_TW` و`zh_CN`، وملفات JSON الخاصة بالمحرر. بعد تغيير النصوص: شغّل `make i18n`، وترجم الإدخالات الجديدة، وصرّف ملفات `.mo` (`msgfmt`)، ثم شغّل `make i18n` مرة أخرى؛ ويتحقق `tests/js/translations.test.js` من أن كل إدخال مترجَم.

## الترخيص

GPLv3 أو أحدث
