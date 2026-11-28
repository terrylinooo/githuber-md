# Githuber MD: Editor Markdown untuk WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD memungkinkan Anda menulis pos dan halaman WordPress dalam Markdown. Plugin ini mengganti kotak teks editor klasik dengan editor Markdown (CodeMirror 6) beserta pratinjau langsung. Di situs Anda, plugin ini menambahkan penyorotan kode, rumus matematika, diagram, emoji, dan daftar isi.

Semua pustaka sudah disertakan dalam plugin. Baik editor maupun situs Anda tidak memuat apa pun dari server lain.

## Cara kerja

1. Markdown Anda disimpan di `wp_posts.post_content_filtered`.
2. Saat Anda menyimpan, Markdown dikonversi menjadi HTML dan disimpan di `wp_posts.post_content`. HTML inilah yang dilihat oleh pengunjung, feed, dan plugin lain.
3. Di situs Anda, satu skrip kecil memeriksa setiap halaman dan hanya memuat pustaka yang dibutuhkan halaman itu. Pos yang disimpan sebelum Anda mengaktifkan suatu fitur juga mendapatkan fitur tersebut, tanpa perlu disimpan ulang.

## Persyaratan

* WordPress 6.7 atau lebih baru (diuji hingga 7.1)
* PHP 7.4 atau lebih baru

## Unduh

| Sumber | Unduh |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Rilis di GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Instalasi

1. Pasang plugin dari layar Plugin, atau unggah folder `wp-githuber-md` ke `/wp-content/plugins/`.
2. Aktifkan plugin di layar Plugin.
3. Buka "Githuber MD > Dashboard" untuk mengaktifkan fitur, dan "Githuber MD > Settings" untuk menyesuaikannya.

## Fitur

### Editor Markdown dengan pratinjau langsung

![Editor dalam mode terbagi](../../assets/images/readme/editor.png)

* Bilah alat dan pintasan keyboard.
* Tiga mode: hanya edit, terbagi, atau hanya pratinjau.
* Layar penuh, nomor baris, dan tema terang atau gelap.
* Server merender pratinjau dengan cara yang sama seperti merender pos yang tersimpan, sehingga Anda melihat kode yang disorot, rumus matematika, dan diagram persis seperti tampilannya nanti.
* Tombol bilah alat untuk "Read more" (`<!--more-->`) dan "Page break" (`<!--nextpage-->`).

### Tempel atau seret gambar

![Menempelkan gambar ke editor](../../assets/images/readme/image-paste.png)

Tempel atau seret gambar ke editor untuk mengunggahnya. Gambar dapat disimpan ke:

* Pustaka Media;
* folder uploads;
* Imgur, sm.ms, atau Chevereto.

Markdown untuk gambar tersebut disisipkan di tempat Anda menempelkannya.

### HTML ke Markdown

![Mengonversi pos HTML ke Markdown](../../assets/images/readme/html-to-markdown.png)

Pos yang ditulis dalam HTML menampilkan pemberitahuan "Convert to Markdown". Kotak "HTML to Markdown" di samping editor mengonversi teks apa pun yang ada di editor.

### Di situs Anda

Setiap gambar menampilkan seluruh jendela peramban; klik untuk melihatnya dalam ukuran penuh.

| Tangkapan layar | Fitur |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Penyorotan kode"></a> | **Penyorotan kode**<br>Prism atau highlight.js, dengan tombol salin. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Matematika"></a> | **Matematika**<br>KaTeX atau MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagram dan grafik yang ditulis dengan sintaks Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Diagram alir"></a> | **Diagram alir**<br>Diagram alir yang digambar oleh flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Diagram urutan"></a> | **Diagram urutan**<br>Diagram urutan UML yang ditulis sebagai teks. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Daftar isi"></a> | **Daftar isi**<br>Di dalam pos atau sebagai widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Daftar tugas dan emoji"></a> | **Daftar tugas dan emoji**<br>Daftar tugas gaya GitHub, dan emoji Unicode dari `:shortcode:`. |

### Dashboard dan pengaturan

![Dashboard](../../assets/images/readme/dashboard.png)

Menu Githuber MD memiliki halaman "Dashboard" dengan satu kartu untuk setiap fitur: aktifkan atau nonaktifkan fitur, lihat apa yang dipengaruhinya, dan buka pengaturannya. Halaman "Settings" dibagi menjadi beberapa tab.

![Settings: tab Editor](../../assets/images/readme/settings-editor.png)

### Lainnya

* Markdown Extra, figure HTML5 dengan keterangan, dan gaya tombol keyboard untuk kode sebaris.
* Aktifkan atau nonaktifkan Markdown untuk satu pos saja. Berfungsi dengan editor blok dan tipe pos kustom.
* Opsional: unduh gambar jarak jauh ke folder uploads Anda saat menyimpan.
* Analisis keterbacaan Yoast SEO terhadap Markdown.
* Setiap alat editor berjalan di atas REST API (`githuber-md/v1`) yang memeriksa kapabilitas pengguna.
* Terjemahan: Tionghoa Tradisional (zh_TW) dan Tionghoa Sederhana (zh_CN).

## Meningkatkan dari 1.x

Versi 2.0.0 adalah penulisan ulang seluruh plugin. Pos tidak diubah oleh pembaruan ini. Hal-hal yang akan diperhatikan pengguna 1.x:

* **Persyaratan:** WordPress 6.7 dan PHP 7.4 atau yang lebih baru.
* **Editor:** CodeMirror 6 menggantikan Editor.md. Kamus pemeriksa ejaan, alat saran kata kunci, dan tema Editor.md sudah tidak ada.
* **Tanpa CDN:** Semua pustaka disertakan bersama plugin. Tidak ada yang dimuat dari situs lain.
* **Pengaturan:** Menu Githuber MD baru dengan halaman "Dashboard" dan "Settings". Opsi yang sudah Anda simpan tetap dipertahankan.
* **Keamanan:** Konten disaring lebih ketat. Tautan yang ditulis dalam Markdown hanya mempertahankan skema URL yang diizinkan WordPress, dan pos yang penulisnya tidak boleh menerbitkan HTML tanpa saringan selalu disaring.

Daftar lengkap perubahan ada di [log perubahan](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Tanya jawab

**Apa saja yang dihapus saat plugin dicopot?** Opsi dan post meta plugin hanya dihapus jika "Clear all Settings" diaktifkan (tab "General"). Konten pos, termasuk Markdown, tidak pernah dihapus. Di jaringan multisite, pencopotan hanya membersihkan situs tempat proses itu berjalan; situs lain tetap menyimpan opsi dan post meta mereka.

**Saya mengalihkan sebuah pos ke editor kaya. Apa yang terjadi pada Markdown-nya?** Saat Anda menyimpan pos dari editor kaya, HTML-nya menggantikan sumber Markdown. Revisi yang disimpan sebelumnya masih berisi Markdown tersebut dan dapat dipulihkan.

## Penulis

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/id/blog)

## Pengembangan

Di mesin host hanya dibutuhkan Docker dan Make; PHP, Composer, dan Node berjalan di dalam container.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Buka `http://localhost:8000` dan masuk dengan `admin` / `admin`. Atur `WP_PORT=8080` untuk memakai port lain. Jalankan `make help` untuk melihat semua target.

| Perintah | Fungsinya |
|---|---|
| `make assets` | Membangun front end ke `build/` dengan Vite (`make assets.watch` membangun ulang setiap ada perubahan) |
| `make lint` | WordPress Coding Standards (PHPCS dengan WPCS dan PHPCompatibilityWP untuk PHP 7.4+) dan ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: golden snapshot dan pengujian integrasi |
| `make test.js` | Pengujian unit Vitest (membangun terlebih dahulu) |
| `make test.e2e` | Pengujian end-to-end Playwright: semuanya di tema blok, lalu spec front end di tema fixture klasik `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Membangun `dist/wp-githuber-md-<version>.zip` (workflow rilis memakai skrip yang sama) dan memeriksa isinya |

## Lisensi

GPLv3 atau lebih baru
