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

| Area | Apa yang berubah |
| --- | --- |
| Persyaratan | WordPress 6.7 dan PHP 7.4 atau lebih baru. Pada versi yang lebih lama, plugin hanya menampilkan pemberitahuan dan tidak melakukan apa pun lagi; pos yang sudah diterbitkan tetap tampil. |
| Pos | Pos yang tersimpan tidak diubah oleh pembaruan ini. Markdown tetap disimpan di `post_content_filtered` dan HTML di `post_content`, seperti sebelumnya. |
| Editor | CodeMirror 6 menggantikan Editor.md, dengan bilah alat, pintasan keyboard, mode edit / terbagi / pratinjau, layar penuh, tempel dan seret gambar, serta modal media. Tidak ada pengaturan untuk kembali ke editor lama (opsi `editor_engine` hanya ada selama pengembangan). Pos yang ditulis dalam HTML menampilkan pemberitahuan "Convert to Markdown". |
| Alat editor yang dihapus | Kamus pemeriksa ejaan (kini memakai pemeriksa ejaan bawaan peramban), alat saran kata kunci, tema Editor.md (editor kini hanya terang atau gelap), tema bilah alat, opsi "HTML decode", serta tombol tanggal/waktu, entitas HTML, tautan referensi, dan pemilih emoji. Ctrl/Cmd-K kini berarti "tautan". |
| Pratinjau | Dirender oleh server melalui kode yang sama dengan saat menyimpan, sehingga hasilnya sama dengan pos yang tersimpan. `[toc]` ditampilkan apa adanya, seperti di situs. Embed yang belum pernah ditampilkan muncul sebagai tautan hingga pos tersebut dilihat. Pratinjau tidak menulis apa pun dan tidak mengirim permintaan ke situs lain. |
| Tanpa CDN | Semua pustaka dibundel bersama plugin. Pilihan `cdnjs` / `jsDelivr` sudah dihapus dan nilai yang tersimpan diabaikan. Tidak ada yang dimuat dari situs lain, baik di editor maupun di front end. |
| Pemuatan | Satu skrip kecil di front end; pustaka hanya dimuat di halaman yang membutuhkannya. Pos yang disimpan sebelum suatu modul diaktifkan kini mendapatkannya tanpa perlu disimpan ulang. Halaman arsip merender blok setiap pos. Ukuran paket kini sekitar setengah dari versi 1.x. |
| Penyorotan | Prism 1.30 dan highlight.js 11 (nama class baru; beberapa tema highlight.js berganti nama). Jika keduanya aktif, hanya Prism yang berjalan, dan halaman pengaturan menyimpannya seperti itu. Tombol salin berada di luar `<pre>`, sehingga blok kode sedikit lebih sempit di sisi kiri. |
| Matematika | KaTeX 0.19; MathJax 3 dari plugin (tanpa menu klik kanan). |
| Diagram | Mermaid 12 (tampilan bawaan baru, node lebih lebar). Mermaid tidak lagi rusak saat Prism aktif. Diagram yang mengandung galat mempertahankan teks sumbernya alih-alih menampilkan gambar galat, dan tidak menghentikan diagram lainnya. flowchart.js dan diagram urutan diperbarui. |
| Emoji | `:shortcode:` menjadi karakter Unicode di dalam `span.githuber-md-emoji` (CSS kustom untuk `.post .emoji` harus diubah), hanya di konten pos. Nama yang tidak memiliki emoji Unicode (seperti `:octocat:`) tetap berupa teks. |
| Daftar isi | Berfungsi di tema blok, tempat daftar isi mencantumkan judul-judul artikel dengan id mulai dari `toc-0`; id di tema klasik tidak berubah. Tautan daftar isi selalu mengarah ke id akhir judul. Widget tetap hanya tampil di pos tunggal. |
| Tautan di tab baru | Berfungsi di tema blok dan menambahkan `rel="noopener"`. |
| Pengaturan | Menu Githuber MD tingkat atas yang baru: halaman "Dashboard" dengan satu kartu untuk setiap fitur (aktifkan atau nonaktifkan, lihat apa yang dipengaruhinya, buka pengaturannya) dan halaman "Settings" dengan beberapa tab. Alamat lama Pengaturan > WP Githuber MD membuka dashboard. Perubahan disimpan saat Anda mengklik Simpan, melalui REST route githuber-md/v1/settings; hanya opsi yang Anda ubah yang ditulis, sehingga opsi yang belum pernah Anda simpan tetap mempertahankan maknanya. Opsi yang tersimpan dibaca tanpa diubah; opsi yang sudah dihapus dibuang saat grupnya disimpan. Opsi yang belum diatur menampilkan apa yang sebenarnya dilakukannya. Daftar tipe pos hanya menampilkan tipe yang memiliki layar admin. Tab "About" lebih ringkas. |
| Alat dan izin | Sakelar per pos, HTML ke Markdown, dan tempel gambar menggunakan REST API (`githuber-md/v1`) dan mengikuti kapabilitas (`edit_post`, `publish_posts`, `upload_files`), bukan nama peran. HTML ke Markdown tidak lagi menghapus tanda kutip ganda. Tempel gambar menerima PNG, JPEG, GIF, dan WebP, memeriksa isi file yang sebenarnya dan batas ukuran unggahan, serta mengirim unggahan ke Imgur, sm.ms, dan Chevereto melalui WordPress HTTP API dengan pemeriksaan sertifikat. |
| Mengalihkan pos ke editor kaya | Menyimpan pos dari editor kaya kini menggantikan sumber Markdown-nya (revisi lama tetap menyimpannya). Dengan opsi "rich editor by default", pos yang sudah berupa Markdown tetap terbuka di editor Markdown, sedangkan pos yang belum berupa Markdown disimpan sebagai HTML. |
| Pengambilan gambar jarak jauh | Menggunakan WordPress HTTP API, menolak alamat privat dan lokal (termasuk sebagai target pengalihan), hanya menerima PNG, JPEG, GIF, dan WebP, dan membiarkan URL apa adanya jika unduhan gagal. |
| Keamanan | Tautan dan gambar yang ditulis dengan sintaks Markdown hanya mempertahankan skema URL yang diizinkan WordPress (ditambah data URI gambar untuk gambar); skema lain dikosongkan untuk semua pengguna. Pos yang tidak disunting sebagai Markdown disimpan persis seperti WordPress menyimpannya. Karakter `<` dalam rumus sebaris disimpan sebagai `&lt;`. MathJax berjalan dengan ekstensi Safe, sehingga `\href` hanya menerima http dan https. Simpul diagram alir hanya mempertahankan tautan biasa, dan callback klik `:$function` tidak lagi dijalankan. Gambar jarak jauh hanya disalin untuk pengguna yang dapat mengunggah berkas. HTML pos Markdown juga disaring menurut penulisnya: jika penulis tidak boleh menerbitkan HTML tanpa saringan, penyimpanan oleh editor atau administrator ikut disaring (untuk mempertahankan iframe atau script di pos seperti itu, jadikan diri Anda penulisnya terlebih dahulu). |
| Dihapus | Kode Markdown untuk komentar (tidak pernah berfungsi), mode debug, kode XML-RPC (tidak pernah berjalan), dan semua endpoint admin-ajax. |
| Admin | Plugin tidak lagi menambahkan stylesheet ke setiap layar admin. Layar revisi memberi label "Markdown content" pada kolom Markdown. |
| Terjemahan | Tionghoa Tradisional (zh_TW) dan Tionghoa Sederhana (zh_CN) mencakup setiap string, termasuk editor. |
| Pengembang | Fungsi global `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()`, dan `githuber_load_view()` sudah usang (deprecated): fungsi-fungsi ini masih ada dan mencatat pemberitahuan deprecation, dan akan dihapus di versi mayor berikutnya. `githuber_get_option()` tetap dipertahankan. Filter baru: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; filter dengan salah eja `githuber_md_suppot_post_types` masih berfungsi. |
| Pencopotan | Jika "Clear all Settings" aktif, mencopot plugin juga menghapus post meta MathJax. Di multisite, pembersihan hanya dilakukan pada situs tempat proses itu berjalan. |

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
| `make lint.php74` | Menjalankan `php -l` pada setiap file PHP di zip rilis dalam `php:7.4-cli` |
| `make test.php` | PHPUnit: golden snapshot dan pengujian integrasi |
| `make compat.install` / `make test.php.matrix` | PHPUnit di PHP 7.4: terhadap pustaka pengujian WordPress 7.1 (tanpa ada yang dilewati) dan terhadap WordPress 6.7, versi minimum (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` menjalankan satu bagian) |
| `make test.js` | Pengujian unit Vitest (membangun terlebih dahulu) |
| `make test.e2e` | Pengujian end-to-end Playwright: semuanya di tema blok, lalu spec front end di tema fixture klasik `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | Rangkaian pengujian yang sama di WordPress 6.7, dalam Compose project sekali pakai |
| `make i18n` / `make i18n.check` | Membangun ulang POT dan terjemahan JSON editor / memeriksa apakah semuanya sudah mutakhir |
| `make dist` | Membangun `dist/wp-githuber-md-<version>.zip` (workflow rilis memakai skrip yang sama) dan memeriksa isinya |
| `make test.dist` | Memasang zip tersebut di WordPress bersih dalam Compose project sekali pakai dan menjalankan smoke test `@dist` |
| `make test.multisite` | Memasang zip untuk seluruh jaringan di multisite sekali pakai pada `http://localhost` (port 80) dan menjalankan smoke test `@multisite` |
| `make wp.profile PROFILE=defaults` | Menerapkan profil pengaturan dari `tests/golden/profiles.php` |
| `make readme.screenshots` | Mengambil ulang gambar README di `assets/images/readme/` dari situs yang sedang berjalan (`tests/e2e/readme.spec.js`) |

**Struktur kode.** Kode PHP berada di `src/` di bawah namespace `Githuber` dengan nama file gaya WordPress (`Githuber\Post\Save_Handler` adalah `src/post/class-save-handler.php`; lihat `src/class-autoloader.php`): `markdown/` mengonversi Markdown ke HTML, `post/` berisi hook penyimpanan, penyuntingan, dan revisi, `rest/` berisi REST API, `uploads/` berisi backend unggah gambar, `admin/` berisi penghubung wp-admin, halaman pengaturan, dan meta box, `frontend/` berisi output front end, `views/` berisi template. `admin/class-admin-page.php` menyajikan aplikasi Dashboard dan Settings (`resources/js/admin`, React dari WordPress, Tailwind yang dibatasi pada `#githuber-md-admin`) dan `rest/class-settings-controller.php` menyimpan opsinya. `src/deprecated.php` mempertahankan empat fungsi global 1.x sebagai shim yang sudah usang. `docs/architecture.md` adalah dokumen desainnya.

**Front end.** `resources/js` adalah kode sumbernya: `frontend/index.js` adalah satu-satunya skrip yang dipasang plugin di sebuah halaman (script module berukuran beberapa kilobyte); skrip ini membaca konfigurasinya, menentukan apa yang dibutuhkan halaman, dan mengimpor chunk fitur (`features/*.js`: Prism atau highlight.js, tombol salin, target tautan, KaTeX, MathJax 3, Mermaid, flowchart, diagram urutan, emoji, daftar isi) sesuai kebutuhan. `editor/` adalah editor CodeMirror 6 dan `admin/` adalah aplikasi Dashboard dan Settings (komponennya diporting dari Airygen SEO). Tanpa jQuery. Setiap pustaka berasal dari `node_modules` dan dibundel oleh Vite ke `build/` (tidak ada di Git; `make dist` dan workflow rilis yang membangunnya). `build/entries.php` memberi tahu PHP file entry yang sudah diberi hash. Tidak ada file yang dimuat dari host lain.

**Golden snapshot.** File `tests/golden/fixtures/*.md` disimpan di bawah setiap profil dalam `tests/golden/profiles.php`; apa yang masuk ke basis data, apa yang diterima kembali oleh editor, dan apa yang dilihat pengunjung dibandingkan dengan `tests/golden/expected/`. Semua ini adalah kontrak kompatibilitas untuk pos yang sudah ada. Perbarui dengan `make test.golden.update` hanya jika perubahan output memang disengaja, dan tinjau diff-nya.

**Memperbarui snapshot.** Setiap jenis snapshot punya cara tersendiri untuk ditulis ulang; jalankan hanya untuk perubahan output yang disengaja dan tinjau diff-nya sebelum menyimpannya.

| Snapshot | Lokasi | Cara menulis ulang |
|---|---|---|
| Output golden untuk penyimpanan, tampilan, dan aset | `tests/golden/expected/` | `make test.golden.update` (menghapus folder tersebut, lalu menjalankan ulang `--group golden` dengan `GOLDEN_UPDATE=1`) |
| CSS front end sebaris (`md-style`) per profil | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` tidak menyentuh file ini) |
| Respons HTTP yang direkam (oEmbed) | `tests/php/fixtures/http/` | Ambil ulang URL secara manual dan ganti file-nya. Rangkaian PHPUnit tidak pernah mengakses internet: setiap permintaan HTTP tanpa respons yang direkam akan membuat pengujian gagal. |
| Tangkapan layar E2E (satu per blok fitur dan tema, ditambah seluruh pos) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (kedua tema) |

**Skrip probe.** `tests/php/fixtures/probes/` berisi skrip yang dijalankan pengujian dalam proses PHP baru, untuk hal-hal yang tidak bisa terjadi di dalam PHPUnit: pemberitahuan persyaratan ditentukan saat file utama plugin di-include (`admin-notices.php`, digunakan oleh `test-requirements.php`), dan `uninstall.php` membutuhkan konstanta `WP_UNINSTALL_PLUGIN`, yang akan tetap terdefinisi selama sisa proses pengujian (`uninstall.php`, digunakan oleh `test-uninstall.php`). Skrip-skrip ini membaca basis data pengujian PHPUnit, membatalkan (rollback) apa pun yang ditulisnya, dan mencetak hasilnya sebagai baris terakhir `GITHUBER_PROBE <JSON>`. Untuk men-debug salah satunya, jalankan secara manual selama basis data pengujian masih ada, misalnya `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Terjemahan.** `languages/` berisi POT, katalog `zh_TW` dan `zh_CN`, serta file JSON editor. Setelah mengubah string: jalankan `make i18n`, terjemahkan entri baru, kompilasi file `.mo` (`msgfmt`), lalu jalankan `make i18n` lagi; `tests/js/translations.test.js` memeriksa bahwa setiap entri sudah diterjemahkan.

## Lisensi

GPLv3 atau lebih baru
