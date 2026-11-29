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

* **Gereksinimler:** WordPress 6.7 ve PHP 7.4 veya üstü.
* **Düzenleyici:** CodeMirror 6, Editor.md’nin yerini alır. Yazım denetimi sözlükleri, anahtar kelime öneri aracı ve Editor.md temaları kaldırıldı.
* **CDN yok:** Tüm kütüphaneler eklentiyle birlikte gelir. Başka bir siteden hiçbir şey yüklenmez.
* **Ayarlar:** "Dashboard" ve "Settings" sayfalarını içeren yeni bir Githuber MD menüsü. Kayıtlı seçenekleriniz korunur.
* **Güvenlik:** İçerik daha sıkı süzülür. Markdown ile yazılan bir bağlantı yalnızca WordPress’in izin verdiği URL şemalarını korur; yazarı süzülmemiş HTML yayımlayamayan bir yazı ise her zaman süzülür.

Değişikliklerin tam listesi [değişiklik günlüğünde](https://wordpress.org/plugins/wp-githuber-md/#developers).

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
| `make test.php` | PHPUnit: golden anlık görüntüler ve entegrasyon testleri |
| `make test.js` | Vitest birim testleri (önce derleme yapar) |
| `make test.e2e` | Playwright uçtan uca testleri: her şey blok temada, ardından ön yüz testleri klasik test teması `tests/e2e/fixtures/themes/githuber-classic` üzerinde |
| `make dist` | `dist/wp-githuber-md-<version>.zip` dosyasını oluşturur (sürüm iş akışı da aynı betiği kullanır) ve içeriğini denetler |

## Lisans

GPLv3 veya üzeri
