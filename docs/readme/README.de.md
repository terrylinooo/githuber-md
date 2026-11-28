# Githuber MD: Markdown-Editor für WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Mit Githuber MD schreiben Sie WordPress-Beiträge und -Seiten in Markdown. Das Plugin ersetzt das Textfeld des klassischen Editors durch einen Markdown-Editor (CodeMirror 6) mit Live-Vorschau. Auf Ihrer Website ergänzt es Syntaxhervorhebung, mathematische Formeln, Diagramme, Emoji und ein Inhaltsverzeichnis.

Alle Bibliotheken werden mit dem Plugin ausgeliefert. Weder der Editor noch Ihre Website laden etwas von einem anderen Server.

## So funktioniert es

1. Ihr Markdown wird in `wp_posts.post_content_filtered` gespeichert.
2. Beim Speichern wird das Markdown in HTML umgewandelt und in `wp_posts.post_content` abgelegt. Dieses HTML sehen Besucher, Feeds und andere Plugins.
3. Auf Ihrer Website prüft ein kleines Skript jede Seite und lädt nur die Bibliotheken, die sie braucht. Auch ein Beitrag, der gespeichert wurde, bevor Sie eine Funktion eingeschaltet haben, erhält diese Funktion, ohne dass er erneut gespeichert werden muss.

## Voraussetzungen

* WordPress 6.7 oder neuer (getestet bis 7.1)
* PHP 7.4 oder neuer

## Download

| Quelle | Download |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| GitHub-Releases | https://github.com/terrylinooo/githuber-md/releases |

## Installation

1. Installieren Sie das Plugin über die Seite „Plugins“ oder laden Sie den Ordner `wp-githuber-md` nach `/wp-content/plugins/` hoch.
2. Aktivieren Sie es auf der Seite „Plugins“.
3. Unter „Githuber MD > Dashboard“ schalten Sie Funktionen ein, unter „Githuber MD > Settings“ passen Sie sie an.

## Funktionen

### Markdown-Editor mit Live-Vorschau

![Der Editor in der geteilten Ansicht](../../assets/images/readme/editor.png)

* Werkzeugleiste und Tastenkürzel.
* Drei Modi: nur Bearbeiten, geteilte Ansicht oder nur Vorschau.
* Vollbild, Zeilennummern sowie ein helles oder dunkles Theme.
* Der Server erzeugt die Vorschau genauso wie einen gespeicherten Beitrag. Hervorgehobener Code, Formeln und Diagramme erscheinen also genau so, wie sie später aussehen.
* Schaltflächen in der Werkzeugleiste für „Read more“ (`<!--more-->`) und „Page break“ (`<!--nextpage-->`).

### Bilder einfügen oder hineinziehen

![Ein Bild in den Editor einfügen](../../assets/images/readme/image-paste.png)

Fügen Sie ein Bild in den Editor ein oder ziehen Sie es hinein, um es hochzuladen. Ziel kann sein:

* die Mediathek;
* der Upload-Ordner;
* Imgur, sm.ms oder Chevereto.

Das Markdown für das Bild wird an der Stelle eingefügt, an der Sie es eingefügt haben.

### HTML zu Markdown

![Einen HTML-Beitrag in Markdown umwandeln](../../assets/images/readme/html-to-markdown.png)

Ein in HTML geschriebener Beitrag zeigt den Hinweis „Convert to Markdown“. Der Kasten „HTML to Markdown“ neben dem Editor wandelt den Text um, der gerade im Editor steht.

### Auf Ihrer Website

Jedes Bild zeigt das komplette Browserfenster; klicken Sie darauf, um es in voller Größe anzusehen.

| Screenshot | Funktion |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Syntaxhervorhebung"></a> | **Syntaxhervorhebung**<br>Prism oder highlight.js, mit Kopier-Schaltfläche. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Mathematik"></a> | **Mathematik**<br>KaTeX oder MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagramme und Charts in Mermaid-Syntax. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Flussdiagramme"></a> | **Flussdiagramme**<br>Flussdiagramme, gezeichnet von flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Sequenzdiagramme"></a> | **Sequenzdiagramme**<br>UML-Sequenzdiagramme, als Text geschrieben. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Inhaltsverzeichnis"></a> | **Inhaltsverzeichnis**<br>Im Beitrag oder als Widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Aufgabenlisten und Emoji"></a> | **Aufgabenlisten und Emoji**<br>Aufgabenlisten wie auf GitHub und Unicode-Emoji aus `:shortcode:`. |

### Dashboard und Einstellungen

![Das Dashboard](../../assets/images/readme/dashboard.png)

Das Menü Githuber MD enthält ein „Dashboard“ mit einer Karte pro Funktion: Schalten Sie sie ein oder aus, sehen Sie, worauf sie sich auswirkt, und öffnen Sie ihre Einstellungen. Die Seite „Settings“ ist in Tabs gegliedert.

![Einstellungen: Tab „Editor“](../../assets/images/readme/settings-editor.png)

### Weitere Funktionen

* Markdown Extra, HTML5-Abbildungen mit Bildunterschrift und Tastatur-Stil für Inline-Code.
* Markdown für einzelne Beiträge ein- oder ausschalten. Funktioniert mit dem Block-Editor und benutzerdefinierten Inhaltstypen.
* Optional werden externe Bilder beim Speichern in Ihren Upload-Ordner heruntergeladen.
* Lesbarkeitsanalyse von Yoast SEO für das Markdown.
* Jedes Editor-Werkzeug läuft über eine REST-API (`githuber-md/v1`), die die Berechtigungen des Benutzers prüft.
* Übersetzungen: traditionelles Chinesisch (zh_TW) und vereinfachtes Chinesisch (zh_CN).

## Upgrade von 1.x

Version 2.0.0 ist eine komplette Neuentwicklung des Plugins. Beiträge werden durch das Upgrade nicht verändert. Das bemerken Nutzer von 1.x:

| Bereich | Was sich geändert hat |
| --- | --- |
| Voraussetzungen | WordPress 6.7 und PHP 7.4 oder neuer. Bei älteren Versionen zeigt das Plugin einen Hinweis an und tut sonst nichts; veröffentlichte Beiträge werden weiterhin angezeigt. |
| Beiträge | Gespeicherte Beiträge werden durch das Upgrade nicht verändert. Markdown wird wie bisher in `post_content_filtered` gespeichert, HTML in `post_content`. |
| Editor | CodeMirror 6 ersetzt Editor.md, mit Werkzeugleiste, Tastenkürzeln, den Modi Bearbeiten / geteilt / Vorschau, Vollbild, Einfügen und Hineinziehen von Bildern sowie dem Medien-Dialog. Eine Einstellung zum Zurückwechseln gibt es nicht (die Option `editor_engine` existierte nur während der Entwicklung). Ein in HTML geschriebener Beitrag zeigt den Hinweis „Convert to Markdown“. |
| Entfernte Editor-Werkzeuge | Wörterbücher für die Rechtschreibprüfung (stattdessen wird die Rechtschreibprüfung des Browsers verwendet), das Werkzeug für Keyword-Vorschläge, die Editor.md-Themes (der Editor ist jetzt hell oder dunkel), das Werkzeugleisten-Theme, die Option „HTML decode“ sowie die Schaltflächen für Datum/Uhrzeit, HTML-Entities, Referenzlinks und Emoji-Auswahl. Strg/Cmd-K steht jetzt für „Link“. |
| Vorschau | Wird vom Server mit demselben Code erzeugt wie beim Speichern und entspricht daher dem gespeicherten Beitrag. `[toc]` wird wörtlich angezeigt, wie auf der Website. Eine Einbettung, die noch nie angezeigt wurde, erscheint als Link, bis der Beitrag einmal aufgerufen wurde. Die Vorschau schreibt nichts und sendet keine Anfrage an eine andere Website. |
| Kein CDN | Alle Bibliotheken sind im Plugin enthalten. Die Auswahl `cdnjs` / `jsDelivr` entfällt, gespeicherte Werte werden ignoriert. Weder im Editor noch im Frontend wird etwas von einer anderen Website geladen. |
| Laden | Ein einziges kleines Skript im Frontend; Bibliotheken werden nur auf Seiten geladen, die sie brauchen. Beiträge, die vor dem Aktivieren eines Moduls gespeichert wurden, erhalten es jetzt ohne erneutes Speichern. Archivseiten rendern die Blöcke jedes Beitrags. Das Paket ist etwa halb so groß wie in 1.x. |
| Syntaxhervorhebung | Prism 1.30 und highlight.js 11 (neue Klassennamen; einige highlight.js-Themes wurden umbenannt). Sind beide eingeschaltet, läuft nur Prism, und die Einstellungsseite speichert es auch so. Die Kopier-Schaltfläche sitzt außerhalb des `<pre>`, daher sind Codeblöcke links etwas schmaler. |
| Mathematik | KaTeX 0.19; MathJax 3 aus dem Plugin (ohne Rechtsklick-Menü). |
| Diagramme | Mermaid 12 (neues Standard-Aussehen, breitere Knoten). Mermaid funktioniert jetzt auch, wenn Prism eingeschaltet ist. Ein fehlerhaftes Diagramm behält seinen Quelltext statt eines Fehlerbilds und hält die übrigen Diagramme nicht auf. flowchart.js und Sequenzdiagramme wurden aktualisiert. |
| Emoji | `:shortcode:` wird zu einem Unicode-Zeichen in `span.githuber-md-emoji` (eigenes CSS für `.post .emoji` muss angepasst werden), und zwar nur im Beitragsinhalt. Namen ohne Unicode-Emoji (etwa `:octocat:`) bleiben als Text stehen. |
| Inhaltsverzeichnis | Funktioniert mit Block-Themes und listet dort die Überschriften des Artikels mit IDs ab `toc-0` auf; bei klassischen Themes bleiben die IDs unverändert. Links im Inhaltsverzeichnis zeigen immer auf die endgültige ID der Überschrift. Das Widget erscheint weiterhin nur bei einzelnen Beiträgen. |
| Links in neuem Tab | Funktioniert mit Block-Themes und ergänzt `rel="noopener"`. |
| Einstellungen | Ein neues Hauptmenü Githuber MD: ein „Dashboard“ mit einer Karte pro Funktion (ein- oder ausschalten, sehen, worauf sie sich auswirkt, ihre Einstellungen öffnen) und eine Seite „Settings“ mit Tabs. Die alte Adresse Einstellungen > WP Githuber MD öffnet das Dashboard. Änderungen werden beim Klick auf „Save“ über die REST-Route githuber-md/v1/settings gespeichert; nur die geänderten Optionen werden geschrieben, sodass nie gespeicherte Optionen ihre Bedeutung behalten. Gespeicherte Optionen werden unverändert gelesen; entfernte Optionen fallen weg, sobald ihre Gruppe gespeichert wird. Nicht gesetzte Optionen zeigen, was sie tatsächlich bewirken. Die Liste der Inhaltstypen zeigt nur Typen mit eigener Admin-Seite. Der Tab „About“ ist kürzer. |
| Werkzeuge und Berechtigungen | Der Schalter pro Beitrag, HTML zu Markdown und das Einfügen von Bildern nutzen die REST-API (`githuber-md/v1`) und richten sich nach Berechtigungen (`edit_post`, `publish_posts`, `upload_files`) statt nach Rollennamen. HTML zu Markdown entfernt keine doppelten Anführungszeichen mehr. Das Einfügen von Bildern akzeptiert PNG, JPEG, GIF und WebP, prüft den tatsächlichen Dateiinhalt und die maximale Upload-Größe und schickt Uploads zu Imgur, sm.ms und Chevereto über die HTTP-API von WordPress mit Zertifikatsprüfung. |
| Beitrag auf den visuellen Editor umstellen | Wird er aus dem visuellen Editor gespeichert, ersetzt das jetzt den Markdown-Quelltext (ältere Revisionen behalten ihn). Mit „rich editor by default“ öffnen sich Beiträge, die bereits Markdown sind, weiterhin im Markdown-Editor, und Beiträge, die noch kein Markdown sind, werden als HTML gespeichert. |
| Abruf externer Bilder | Verwendet die HTTP-API von WordPress, lehnt private und lokale Adressen ab (auch als Weiterleitungsziel), akzeptiert nur PNG, JPEG, GIF und WebP und lässt die URL unverändert, wenn ein Download fehlschlägt. |
| Sicherheit | Links und Bilder in Markdown-Syntax behalten nur die URL-Schemata, die WordPress erlaubt (bei Bildern zusätzlich Bild-Data-URIs); andere Schemata werden für alle Benutzer geleert. Ein Beitrag, der nicht in Markdown bearbeitet wird, wird genau so gespeichert, wie WordPress ihn speichert. Ein `<` in Inline-Formeln wird als `&lt;` gespeichert. MathJax läuft mit seiner Safe-Erweiterung, `\href` nimmt daher nur http und https an. Flussdiagramm-Knoten behalten nur gewöhnliche Links, und Klick-Callbacks mit `:$function` werden nicht mehr ausgeführt. Externe Bilder werden nur für Benutzer kopiert, die Dateien hochladen dürfen. Das HTML eines Markdown-Beitrags wird auch nach seinem Autor gefiltert: Darf der Autor kein ungefiltertes HTML veröffentlichen, wird auch das Speichern durch einen Redakteur oder Administrator gefiltert (um in einem solchen Beitrag ein iframe oder Skript zu behalten, machen Sie sich zuerst selbst zum Autor). |
| Entfernt | Der Markdown-Code für Kommentare (er hat nie funktioniert), der Debug-Modus, der XML-RPC-Code (er wurde nie ausgeführt) und alle admin-ajax-Endpunkte. |
| Verwaltung | Das Plugin fügt nicht mehr jeder Admin-Seite ein Stylesheet hinzu. Die Revisionsansicht beschriftet das Markdown-Feld mit „Markdown content“. |
| Übersetzungen | Traditionelles Chinesisch (zh_TW) und vereinfachtes Chinesisch (zh_CN) decken alle Zeichenketten ab, auch die des Editors. |
| Entwickler | Die globalen Funktionen `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` und `githuber_load_view()` sind veraltet: Sie existieren weiterhin, protokollieren einen Hinweis auf die Veraltung und entfallen in einer späteren Hauptversion. `githuber_get_option()` bleibt erhalten. Neue Filter: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; der falsch geschriebene `githuber_md_suppot_post_types` funktioniert weiterhin. |
| Deinstallation | Ist „Clear all Settings“ eingeschaltet, entfernt die Deinstallation auch die MathJax-Beitrags-Metadaten. In einer Multisite bereinigt sie nur die Website, auf der sie ausgeführt wird. |

## FAQ

**Was entfernt die Deinstallation?** Nur wenn „Clear all Settings“ eingeschaltet ist (Tab „General“), werden die Optionen und Beitrags-Metadaten des Plugins gelöscht. Beitragsinhalte, einschließlich des Markdowns, werden nie gelöscht. In einem Multisite-Netzwerk bereinigt die Deinstallation nur die Website, auf der sie ausgeführt wird; die anderen Websites behalten ihre Optionen und Beitrags-Metadaten.

**Ich habe einen Beitrag auf den visuellen Editor umgestellt. Was passiert mit seinem Markdown?** Wenn Sie den Beitrag aus dem visuellen Editor speichern, ersetzt sein HTML den Markdown-Quelltext. Die zuvor gespeicherten Revisionen enthalten das Markdown weiterhin und lassen sich wiederherstellen.

## Autor

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/de/blog)

## Entwicklung

Auf dem Host werden nur Docker und Make benötigt; PHP, Composer und Node laufen in Containern.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Öffnen Sie `http://localhost:8000` und melden Sie sich mit `admin` / `admin` an. Mit `WP_PORT=8080` verwenden Sie einen anderen Port. `make help` listet alle Targets auf.

| Befehl | Was er tut |
|---|---|
| `make assets` | Baut das Frontend mit Vite nach `build/` (`make assets.watch` baut bei Änderungen neu) |
| `make lint` | WordPress Coding Standards (PHPCS mit WPCS und PHPCompatibilityWP für PHP 7.4+) und ESLint (`@wordpress/eslint-plugin`) |
| `make lint.php74` | `php -l` auf jede PHP-Datei des Release-Zips in `php:7.4-cli` |
| `make test.php` | PHPUnit: Golden Snapshots und Integrationstests |
| `make compat.install` / `make test.php.matrix` | PHPUnit unter PHP 7.4: gegen die Testbibliotheken von WordPress 7.1 (ohne übersprungene Tests) und gegen WordPress 6.7, das Minimum (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` führt nur einen Durchlauf aus) |
| `make test.js` | Vitest-Unit-Tests (baut vorher) |
| `make test.e2e` | Playwright-End-to-End-Tests: alles mit dem Block-Theme, danach die Frontend-Specs mit dem klassischen Test-Theme `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | Dieselbe Suite unter WordPress 6.7, in einem Wegwerf-Compose-Projekt |
| `make i18n` / `make i18n.check` | Erzeugt die POT-Datei und die JSON-Übersetzungen des Editors neu / prüft, ob sie aktuell sind |
| `make dist` | Baut `dist/wp-githuber-md-<version>.zip` (der Release-Workflow nutzt dasselbe Skript) und prüft den Inhalt |
| `make test.dist` | Installiert dieses Zip auf einem frischen WordPress in einem Wegwerf-Compose-Projekt und führt den Smoke-Test `@dist` aus |
| `make test.multisite` | Installiert das Zip netzwerkweit auf einer Wegwerf-Multisite unter `http://localhost` (Port 80) und führt den Smoke-Test `@multisite` aus |
| `make wp.profile PROFILE=defaults` | Wendet ein Einstellungsprofil aus `tests/golden/profiles.php` an |
| `make readme.screenshots` | Nimmt die README-Bilder in `assets/images/readme/` von der laufenden Website neu auf (`tests/e2e/readme.spec.js`) |

**Code-Aufbau.** Der PHP-Code liegt in `src/` im Namespace `Githuber`, mit Dateinamen nach WordPress-Konvention (`Githuber\Post\Save_Handler` ist `src/post/class-save-handler.php`; siehe `src/class-autoloader.php`): `markdown/` wandelt Markdown in HTML um, `post/` enthält die Hooks für Speichern, Bearbeiten und Revisionen, `rest/` die REST-API, `uploads/` die Backends für Bild-Uploads, `admin/` die Anbindung an wp-admin, die Einstellungsseite und die Meta-Boxen, `frontend/` die Ausgabe im Frontend, `views/` die Templates. `admin/class-admin-page.php` liefert die Dashboard- und Settings-App aus (`resources/js/admin`, React aus WordPress, Tailwind beschränkt auf `#githuber-md-admin`), und `rest/class-settings-controller.php` speichert ihre Optionen. `src/deprecated.php` hält vier globale Funktionen aus 1.x als veraltete Shims vor. `docs/architecture.md` beschreibt das Design.

**Frontend.** `resources/js` ist der Quellcode: `frontend/index.js` ist das einzige Skript, das das Plugin in eine Seite einbindet (ein Skriptmodul von wenigen Kilobyte); es liest seine Konfiguration, ermittelt, was die Seite braucht, und importiert bei Bedarf die Funktions-Chunks (`features/*.js`: Prism oder highlight.js, Kopier-Schaltflächen, Linkziel, KaTeX, MathJax 3, Mermaid, flowchart, Sequenzdiagramme, Emoji, Inhaltsverzeichnis). `editor/` ist der CodeMirror-6-Editor und `admin/` die Dashboard- und Settings-App (ihre Komponenten wurden aus Airygen SEO übernommen). Kein jQuery. Jede Bibliothek stammt aus `node_modules` und wird von Vite nach `build/` gebündelt (nicht in Git; `make dist` und der Release-Workflow bauen es). `build/entries.php` teilt PHP die gehashten Einstiegsdateien mit. Keine Datei wird von einem anderen Host geladen.

**Golden Snapshots.** `tests/golden/fixtures/*.md` werden unter jedem Profil aus `tests/golden/profiles.php` gespeichert; was in der Datenbank landet, was der Editor zurückbekommt und was Besucher sehen, wird mit `tests/golden/expected/` verglichen. Sie sind der Kompatibilitätsvertrag für bestehende Beiträge. Aktualisieren Sie sie mit `make test.golden.update` nur, wenn eine Änderung der Ausgabe beabsichtigt ist, und prüfen Sie den Diff.

**Snapshots aktualisieren.** Jede Art von Snapshot wird auf eigene Weise neu geschrieben; tun Sie das nur bei einer beabsichtigten Änderung der Ausgabe und prüfen Sie den Diff, bevor Sie ihn übernehmen.

| Snapshot | Ort | So wird er neu geschrieben |
|---|---|---|
| Golden-Ausgabe für Speichern, Anzeige und Assets | `tests/golden/expected/` | `make test.golden.update` (löscht den Ordner und führt dann `--group golden` mit `GOLDEN_UPDATE=1` erneut aus) |
| Inline-Frontend-CSS (`md-style`) pro Profil | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` rührt diese nicht an) |
| Aufgezeichnete HTTP-Antworten (oEmbed) | `tests/php/fixtures/http/` | Die URL von Hand erneut abrufen und die Datei ersetzen. Die PHPUnit-Suite geht nie online: Jede HTTP-Anfrage ohne aufgezeichnete Antwort lässt den Test fehlschlagen. |
| E2E-Screenshots (einer pro Funktionsblock und Theme, dazu der gesamte Beitrag) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (beide Themes) |

**Probe-Skripte.** `tests/php/fixtures/probes/` enthält Skripte, die Tests in einem neuen PHP-Prozess ausführen, für Dinge, die innerhalb von PHPUnit nicht passieren können: Die Hinweise zu den Voraussetzungen werden entschieden, während die Hauptdatei des Plugins eingebunden wird (`admin-notices.php`, verwendet von `test-requirements.php`), und `uninstall.php` braucht die Konstante `WP_UNINSTALL_PLUGIN`, die für den Rest des Durchlaufs definiert bliebe (`uninstall.php`, verwendet von `test-uninstall.php`). Sie lesen die PHPUnit-Testdatenbank, machen alles, was sie schreiben, rückgängig und geben ihr Ergebnis als letzte Zeile `GITHUBER_PROBE <JSON>` aus. Zum Debuggen führen Sie eines von Hand aus, solange die Testdatenbank existiert, zum Beispiel `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Übersetzungen.** `languages/` enthält die POT-Datei, die Kataloge `zh_TW` und `zh_CN` sowie die JSON-Dateien des Editors. Nach dem Ändern von Zeichenketten: `make i18n`, die neuen Einträge übersetzen, die `.mo`-Dateien kompilieren (`msgfmt`), erneut `make i18n`; `tests/js/translations.test.js` prüft, dass jeder Eintrag übersetzt ist.

## Lizenz

GPLv3 oder neuer
