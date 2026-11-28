# Githuber MD: WordPress için Markdown düzenleyici

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD, WordPress yazılarını ve sayfalarını Markdown ile yazmanızı sağlar. Klasik düzenleyicinin metin kutusunun yerine bir Markdown düzenleyici (CodeMirror 6) ve canlı önizleme koyar. Sitenize kod vurgulama, matematik, diyagramlar, emoji ve içindekiler tablosu ekler.

Tüm kütüphaneler eklentiyle birlikte gelir. Ne düzenleyici ne de siteniz başka bir sunucudan herhangi bir şey yükler.

## Nasıl çalışır

1. Markdown içeriğiniz `wp_posts.post_content_filtered` alanına kaydedilir.
2. Kaydettiğinizde Markdown, HTML'ye dönüştürülür ve `wp_posts.post_content` alanına kaydedilir. Ziyaretçilerin, beslemelerin ve diğer eklentilerin gördüğü HTML budur.
3. Sitenizde küçük bir betik her sayfayı inceler ve yalnızca o sayfanın ihtiyaç duyduğu kütüphaneleri yükler. Bir özelliği açmadan önce kaydedilmiş bir yazı da yeniden kaydedilmesine gerek kalmadan o özellikten yararlanır.

## Gereksinimler

* WordPress 6.7 veya üzeri (7.1'e kadar test edildi)
* PHP 7.4 veya üzeri

## İndirme

| Kaynak | İndirme |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub sürümleri | https://github.com/terrylinooo/githuber-md/releases |

## Kurulum

1. Eklentiyi Eklentiler ekranından kurun ya da `wp-githuber-md` klasörünü `/wp-content/plugins/` dizinine yükleyin.
2. Eklentiler ekranından etkinleştirin.
3. Özellikleri açmak için "Githuber MD > Dashboard" menüsüne, ayarlamak için "Githuber MD > Settings" menüsüne gidin.

## Özellikler

### Canlı önizlemeli Markdown düzenleyici

![Bölünmüş moddaki düzenleyici](../../assets/images/readme/editor.png)

* Araç çubuğu ve klavye kısayolları.
* Üç mod: yalnızca düzenleme, bölünmüş görünüm veya yalnızca önizleme.
* Tam ekran, satır numaraları ve açık ya da koyu tema.
* Sunucu önizlemeyi kaydedilmiş bir yazıyla aynı şekilde oluşturur; böylece vurgulanmış kodu, matematiği ve diyagramları tam olarak yayımlanacakları haliyle görürsünüz.
* "Read more" (`<!--more-->`) ve "Page break" (`<!--nextpage-->`) için araç çubuğu düğmeleri.

### Görselleri yapıştırın veya sürükleyip bırakın

![Düzenleyiciye görsel yapıştırma](../../assets/images/readme/image-paste.png)

Bir görseli yüklemek için düzenleyiciye yapıştırın veya sürükleyip bırakın. Görsel şuraya gidebilir:

* ortam kitaplığına;
* uploads klasörüne;
* Imgur, sm.ms veya Chevereto'ya.

Görselin Markdown kodu, yapıştırdığınız yere eklenir.

### HTML'den Markdown'a

![HTML yazıyı Markdown'a dönüştürme](../../assets/images/readme/html-to-markdown.png)

HTML ile yazılmış bir yazıda "Convert to Markdown" bildirimi görünür. Düzenleyicinin yanındaki "HTML to Markdown" kutusu, düzenleyicide bulunan metni ne olursa olsun dönüştürür.

### Sitenizde

Her görsel tarayıcı penceresinin tamamını gösterir; tam boyutta görmek için tıklayın.

| Ekran görüntüsü | Özellik |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Kod vurgulama"></a> | **Kod vurgulama**<br>Kopyalama düğmesiyle birlikte Prism veya highlight.js. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Matematik"></a> | **Matematik**<br>KaTeX veya MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Mermaid sözdizimiyle yazılmış diyagramlar ve grafikler. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Akış şemaları"></a> | **Akış şemaları**<br>flowchart.js ile çizilen akış şemaları. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Sıralama diyagramları"></a> | **Sıralama diyagramları**<br>Metin olarak yazılan UML sıralama diyagramları. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="İçindekiler tablosu"></a> | **İçindekiler tablosu**<br>Yazının içinde veya bileşen olarak. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Görev listeleri ve emoji"></a> | **Görev listeleri ve emoji**<br>GitHub tarzı görev listeleri ve `:shortcode:` ile Unicode emoji. |

### Pano ve ayarlar

![Dashboard](../../assets/images/readme/dashboard.png)

Githuber MD menüsünde her özellik için bir kart bulunan bir "Dashboard" vardır: özelliği açıp kapatabilir, neyi etkilediğini görebilir ve ayarlarını açabilirsiniz. "Settings" sayfası sekmelerden oluşur.

![Ayarlar: Editor sekmesi](../../assets/images/readme/settings-editor.png)

### Diğer

* Markdown Extra, açıklamalı HTML5 figure öğeleri ve satır içi kod için klavye tuşu stili.
* Markdown'ı tek bir yazı için açıp kapatın. Blok düzenleyici ve özel yazı türleriyle çalışır.
* İsteğe bağlı olarak, kaydederken uzak görselleri uploads klasörünüze indirin.
* Markdown için Yoast SEO okunabilirlik analizi.
* Tüm düzenleyici araçları, kullanıcının yetkilerini (capabilities) denetleyen bir REST API (`githuber-md/v1`) üzerinden çalışır.
* Çeviriler: Geleneksel Çince (zh_TW) ve Basitleştirilmiş Çince (zh_CN).

## 1.x sürümünden yükseltme

2.0.0 sürümü, eklentinin baştan sona yeniden yazılmış halidir. Yükseltme yazıları değiştirmez. 1.x kullanıcılarının fark edecekleri:

| Alan | Neler değişti |
| --- | --- |
| Gereksinimler | WordPress 6.7 ve PHP 7.4 veya üzeri. Daha eski sürümlerde eklenti bir bildirim gösterir ve başka hiçbir şey yapmaz; yayımlanmış yazılar görüntülenmeye devam eder. |
| Yazılar | Kayıtlı yazılar yükseltmeyle değişmez. Markdown eskisi gibi `post_content_filtered` alanında, HTML ise `post_content` alanında saklanır. |
| Düzenleyici | Editor.md'nin yerini CodeMirror 6 alır: araç çubuğu, klavye kısayolları, düzenleme / bölünmüş / önizleme modları, tam ekran, görsel yapıştırma ve sürükleyip bırakma ve ortam penceresi. Eski düzenleyiciye dönmek için bir ayar yoktur (`editor_engine` seçeneği yalnızca geliştirme sırasında vardı). HTML ile yazılmış bir yazıda "Convert to Markdown" bildirimi görünür. |
| Kaldırılan düzenleyici araçları | Yazım denetimi sözlükleri (tarayıcının kendi yazım denetimi kullanılır), anahtar kelime öneri aracı, Editor.md temaları (düzenleyici artık açık veya koyu), araç çubuğu teması, "HTML decode" seçeneği ve tarih/saat, HTML varlıkları, referans bağlantısı ve emoji seçici düğmeleri. Ctrl/Cmd-K artık bağlantı ekler. |
| Önizleme | Sunucuda, kaydetme ile aynı kodla oluşturulur; bu yüzden kaydedilmiş yazıyla birebir aynıdır. `[toc]`, sitede olduğu gibi düz metin olarak gösterilir. Hiç görüntülenmemiş bir gömülü içerik, yazı görüntülenene kadar bağlantı olarak gösterilir. Önizleme hiçbir şey yazmaz ve başka bir siteye istek göndermez. |
| CDN yok | Tüm kütüphaneler eklentiyle birlikte paketlenir. `cdnjs` / `jsDelivr` seçenekleri kaldırıldı ve kayıtlı değerler yok sayılır. Ne düzenleyicide ne de ön yüzde başka bir siteden herhangi bir şey yüklenir. |
| Yükleme | Ön yüzde tek bir küçük betik; kütüphaneler yalnızca onlara ihtiyaç duyan sayfalarda yüklenir. Bir modül etkinleştirilmeden önce kaydedilen yazılar artık yeniden kaydedilmeden o modülden yararlanır. Arşiv sayfaları her yazının bloklarını işler. Paket, 1.x boyutunun yaklaşık yarısıdır. |
| Vurgulama | Prism 1.30 ve highlight.js 11 (yeni sınıf adları; birkaç highlight.js temasının adı değişti). İkisi birden açıksa yalnızca Prism çalışır ve ayarlar sayfası da ayarı bu şekilde kaydeder. Kopyalama düğmesi `<pre>` öğesinin dışında durur; bu yüzden kod blokları solda biraz daha dardır. |
| Matematik | KaTeX 0.19; eklentiyle gelen MathJax 3 (sağ tık menüsü yok). |
| Diyagramlar | Mermaid 12 (yeni varsayılan görünüm, daha geniş düğümler). Mermaid, Prism açıkken artık bozulmaz. Hatalı bir diyagram, hata görseli yerine kaynak metnini korur ve diğer diyagramları durdurmaz. flowchart.js ve sıralama diyagramları güncellendi. |
| Emoji | `:shortcode:`, yalnızca yazı içeriğinde, `span.githuber-md-emoji` içinde bir Unicode karaktere dönüşür (`.post .emoji` için özel CSS'nin değiştirilmesi gerekir). Unicode karşılığı olmayan adlar (örneğin `:octocat:`) metin olarak kalır. |
| İçindekiler tablosu | Blok temalarda çalışır; orada makalenin başlıklarını `toc-0` ile başlayan id'lerle listeler. Klasik temalarda id'ler değişmedi. İçindekiler bağlantıları her zaman başlığın son id'sine işaret eder. Bileşen yine yalnızca tekil yazılarda görünür. |
| Bağlantıları yeni sekmede açma | Blok temalarda çalışır ve `rel="noopener"` ekler. |
| Ayarlar | Yeni bir üst düzey Githuber MD menüsü: her özellik için bir kart bulunan bir "Dashboard" (özelliği açıp kapatma, neyi etkilediğini görme, ayarlarını açma) ve sekmeli bir "Settings" sayfası. Eski Ayarlar > WP Githuber MD adresi panoyu açar. Değişiklikler Kaydet'e tıkladığınızda githuber-md/v1/settings REST rotası üzerinden kaydedilir; yalnızca değiştirdiğiniz seçenekler yazılır, böylece hiç kaydetmediğiniz seçenekler anlamlarını korur. Kayıtlı seçenekler değiştirilmeden okunur; kaldırılan seçenekler, ait oldukları grup kaydedildiğinde silinir. Ayarlanmamış seçenekler gerçekte ne yaptıklarını gösterir. Yazı türü listesi yalnızca yönetim ekranı olan türleri gösterir. "About" sekmesi kısaltıldı. |
| Araçlar ve izinler | Yazı başına anahtar, HTML'den Markdown'a dönüştürme ve görsel yapıştırma REST API'yi (`githuber-md/v1`) kullanır ve rol adları yerine yetkilere (`edit_post`, `publish_posts`, `upload_files`) uyar. HTML'den Markdown'a dönüştürme artık çift tırnakları silmez. Görsel yapıştırma PNG, JPEG, GIF ve WebP kabul eder, dosyanın gerçek içeriğini ve yükleme boyutu sınırını denetler; Imgur, sm.ms ve Chevereto yüklemelerini sertifika doğrulamasıyla WordPress HTTP API üzerinden gönderir. |
| Bir yazıyı görsel düzenleyiciye geçirme | Yazıyı görsel düzenleyiciden kaydetmek artık Markdown kaynağının yerini alır (eski revizyonlar onu saklar). "rich editor by default" açıkken, zaten Markdown olan yazılar Markdown düzenleyicide açılmaya devam eder; henüz Markdown olmayan yazılar ise HTML olarak kaydedilir. |
| Uzak görsel indirme | WordPress HTTP API'yi kullanır, özel ve yerel adresleri reddeder (yönlendirme hedefi olarak da), yalnızca PNG, JPEG, GIF ve WebP kabul eder ve indirme başarısız olursa URL'ye dokunmaz. |
| Güvenlik | Markdown söz dizimiyle yazılan bağlantılar ve görseller yalnızca WordPress’in izin verdiği URL şemalarını korur (görsellerde ayrıca görsel data URI’leri); diğer şemalar tüm kullanıcılar için boşaltılır. Markdown olarak düzenlenmeyen bir yazı, WordPress’in kaydettiği biçimde aynen kaydedilir. Satır içi matematikteki `<`, `&lt;` olarak kaydedilir. MathJax, Safe uzantısıyla çalışır; bu yüzden `\href` yalnızca http ve https kabul eder. Akış şeması düğümleri yalnızca sıradan bağlantıları korur ve `:$function` tıklama geri çağrıları artık çalıştırılmaz. Uzak görseller yalnızca dosya yükleyebilen kullanıcılar için kopyalanır. Bir Markdown yazısının HTML’i yazarına göre de süzülür: yazar süzülmemiş HTML yayımlayamıyorsa, bir editörün veya yöneticinin kaydı da süzülür (böyle bir yazıda iframe veya script tutmak için önce kendinizi yazar yapın). |
| Kaldırılanlar | Yorumlar için Markdown kodu (hiç çalışmadı), hata ayıklama modu, XML-RPC kodu (hiç çalıştırılmadı) ve tüm admin-ajax uç noktaları. |
| Yönetim paneli | Eklenti artık her yönetim ekranına bir stil dosyası eklemiyor. Revizyonlar ekranı Markdown alanını "Markdown content" olarak etiketler. |
| Çeviriler | Geleneksel Çince (zh_TW) ve Basitleştirilmiş Çince (zh_CN), düzenleyici dahil tüm metinleri kapsar. |
| Geliştiriciler | `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` ve `githuber_load_view()` global fonksiyonları kullanımdan kaldırıldı (deprecated): hâlâ mevcutlar ve bir kullanımdan kaldırma bildirimi kaydederler; ilerideki bir ana sürümde kaldırılacaklar. `githuber_get_option()` kalıyor. Yeni filtreler: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; yazım hatalı `githuber_md_suppot_post_types` hâlâ çalışır. |
| Kaldırma | "Clear all Settings" açıkken eklentiyi kaldırmak MathJax yazı meta verilerini de siler. Çoklu sitede yalnızca işlemin çalıştığı siteyi temizler. |

## SSS

**Eklentiyi kaldırmak neleri siler?** Eklentinin seçenekleri ve yazı meta verileri yalnızca "Clear all Settings" açıksa ("General" sekmesi) silinir. Markdown dahil yazı içeriği asla silinmez. Çoklu site ağında kaldırma işlemi yalnızca çalıştığı siteyi temizler; diğer siteler seçeneklerini ve yazı meta verilerini korur.

**Bir yazıyı görsel düzenleyiciye geçirdim. Markdown'ına ne olur?** Yazıyı görsel düzenleyiciden kaydettiğinizde, HTML'i Markdown kaynağının yerini alır. Daha önce kaydedilmiş revizyonlar Markdown'ı hâlâ içerir ve geri yüklenebilir.

## Yazar

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/tr/blog)

## Geliştirme

Ana makinede yalnızca Docker ve Make gerekir; PHP, Composer ve Node konteynerlerde çalışır.

```
make setup     # build images, start containers, install dependencies and WordPress
```

`http://localhost:8000` adresini açın ve `admin` / `admin` ile giriş yapın. Başka bir port kullanmak için `WP_PORT=8080` ayarlayın. Tüm hedefleri görmek için `make help` çalıştırın.

| Komut | Ne yapar |
|---|---|
| `make assets` | Ön yüzü Vite ile `build/` dizinine derler (`make assets.watch` değişikliklerde yeniden derler) |
| `make lint` | WordPress Coding Standards (PHP 7.4+ için WPCS ve PHPCompatibilityWP ile PHPCS) ve ESLint (`@wordpress/eslint-plugin`) |
| `make lint.php74` | Sürüm zip dosyasındaki her PHP dosyası için `php:7.4-cli` içinde `php -l` |
| `make test.php` | PHPUnit: golden anlık görüntüler ve entegrasyon testleri |
| `make compat.install` / `make test.php.matrix` | PHP 7.4 üzerinde PHPUnit: WordPress 7.1 test kütüphanelerine karşı (atlama yok) ve en düşük sürüm olan WordPress 6.7'ye karşı (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` tek bir kolu çalıştırır) |
| `make test.js` | Vitest birim testleri (önce derleme yapar) |
| `make test.e2e` | Playwright uçtan uca testleri: her şey blok temada, ardından ön yüz testleri klasik test teması `tests/e2e/fixtures/themes/githuber-classic` üzerinde |
| `make test.e2e.min` | Aynı test takımı, geçici bir Compose projesinde WordPress 6.7 üzerinde |
| `make i18n` / `make i18n.check` | POT dosyasını ve düzenleyicinin JSON çevirilerini yeniden oluşturur / güncel olduklarını denetler |
| `make dist` | `dist/wp-githuber-md-<version>.zip` dosyasını oluşturur (sürüm iş akışı da aynı betiği kullanır) ve içeriğini denetler |
| `make test.dist` | Bu zip'i geçici bir Compose projesinde temiz bir WordPress'e kurar ve `@dist` duman testini çalıştırır |
| `make test.multisite` | Zip'i `http://localhost` (port 80) adresindeki geçici bir çoklu siteye ağ genelinde kurar ve `@multisite` duman testini çalıştırır |
| `make wp.profile PROFILE=defaults` | `tests/golden/profiles.php` içinden bir ayar profili uygular |
| `make readme.screenshots` | `assets/images/readme/` içindeki README görsellerini çalışan siteden yeniden çeker (`tests/e2e/readme.spec.js`) |

**Kod düzeni.** PHP kodu `src/` altında, `Githuber` ad alanında ve WordPress tarzı dosya
adlarıyla bulunur (`Githuber\Post\Save_Handler`, `src/post/class-save-handler.php` dosyasıdır;
bkz. `src/class-autoloader.php`): `markdown/` Markdown'ı HTML'ye dönüştürür, `post/` kaydetme,
düzenleme ve revizyon kancalarını, `rest/` REST API'yi, `uploads/` görsel yükleme arka uçlarını,
`admin/` wp-admin bağlantılarını, ayarlar sayfasını ve meta kutularını, `frontend/` ön yüz
çıktısını, `views/` şablonları içerir. `admin/class-admin-page.php`, Dashboard ve Settings
uygulamasını sunar (`resources/js/admin`, WordPress'in React'i, `#githuber-md-admin` ile
sınırlandırılmış Tailwind) ve `rest/class-settings-controller.php` bu uygulamanın seçeneklerini
kaydeder. `src/deprecated.php`, 1.x'ten kalan dört global fonksiyonu kullanımdan kaldırılmış
ara katmanlar olarak tutar. `docs/architecture.md` tasarımı anlatır.

**Ön yüz.** Kaynak `resources/js` dizinindedir: `frontend/index.js`, eklentinin bir sayfaya
koyduğu tek betiktir (birkaç kilobaytlık bir betik modülü); yapılandırmasını okur, sayfanın neye
ihtiyacı olduğunu bulur ve özellik parçalarını (`features/*.js`: Prism veya highlight.js,
kopyalama düğmeleri, bağlantı hedefi, KaTeX, MathJax 3, Mermaid, flowchart, sıralama
diyagramları, emoji, içindekiler tablosu) gerektiğinde içe aktarır. `editor/` CodeMirror 6
düzenleyicisi, `admin/` ise Dashboard ve Settings uygulamasıdır (bileşenleri Airygen SEO'dan
aktarıldı). jQuery yok. Her kütüphane `node_modules` içinden gelir ve Vite tarafından `build/`
dizinine paketlenir (Git'te yoktur; `make dist` ve sürüm iş akışı onu derler).
`build/entries.php`, hash'li giriş dosyalarını PHP'ye bildirir. Hiçbir dosya başka bir
sunucudan yüklenmez.

**Golden anlık görüntüler.** `tests/golden/fixtures/*.md` dosyaları `tests/golden/profiles.php`
içindeki her profille kaydedilir; veritabanına yazılanlar, düzenleyiciye geri dönenler ve
ziyaretçilerin gördükleri `tests/golden/expected/` ile karşılaştırılır. Bunlar mevcut yazılar
için uyumluluk sözleşmesidir. Bunları yalnızca çıktıdaki bir değişiklik kasıtlıysa
`make test.golden.update` ile güncelleyin ve diff'i inceleyin.

**Anlık görüntüleri güncelleme.** Her anlık görüntü türünün kendi yeniden yazma yolu vardır;
bunu yalnızca kasıtlı bir çıktı değişikliği için çalıştırın ve saklamadan önce diff'i inceleyin.

| Anlık görüntü | Konum | Nasıl yeniden yazılır |
|---|---|---|
| Golden kaydetme, görüntüleme ve varlık çıktısı | `tests/golden/expected/` | `make test.golden.update` (klasörü siler, ardından `--group golden` grubunu `GOLDEN_UPDATE=1` ile yeniden çalıştırır) |
| Profil başına satır içi ön yüz CSS'i (`md-style`) | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` bunlara dokunmaz) |
| Kaydedilmiş HTTP yanıtları (oEmbed) | `tests/php/fixtures/http/` | URL'yi elle yeniden indirin ve dosyayı değiştirin. PHPUnit test takımı asla internete çıkmaz: kaydedilmiş yanıtı olmayan her HTTP isteği testi başarısız kılar. |
| E2E ekran görüntüleri (her özellik bloğu ve tema için bir tane, artı yazının tamamı) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (iki tema için de) |

**Sonda betikleri.** `tests/php/fixtures/probes/`, testlerin PHPUnit içinde gerçekleşemeyen
durumlar için yeni bir PHP sürecinde çalıştırdığı betikleri içerir: gereksinim bildirimlerine,
eklentinin ana dosyası dahil edilirken karar verilir (`admin-notices.php`,
`test-requirements.php` tarafından kullanılır) ve `uninstall.php`, çalıştırmanın geri kalanı
boyunca tanımlı kalacak olan `WP_UNINSTALL_PLUGIN` sabitine ihtiyaç duyar (`uninstall.php`,
`test-uninstall.php` tarafından kullanılır). Bu betikler PHPUnit test veritabanını okur,
yazdıkları her şeyi geri alır ve sonuçlarını son satırda `GITHUBER_PROBE <JSON>` olarak yazdırır.
Birinde hata ayıklamak için, test veritabanı mevcutken onu elle çalıştırın; örneğin
`docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Çeviriler.** `languages/` dizini POT dosyasını, `zh_TW` ve `zh_CN` kataloglarını ve
düzenleyicinin JSON dosyalarını içerir. Metinleri değiştirdikten sonra: `make i18n`, yeni
girdileri çevirin, `.mo` dosyalarını derleyin (`msgfmt`), ardından yeniden `make i18n`;
`tests/js/translations.test.js` her girdinin çevrildiğini denetler.

## Lisans

GPLv3 veya üzeri
