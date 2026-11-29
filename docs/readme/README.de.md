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

* **Voraussetzungen:** WordPress 6.7 und PHP 7.4 oder neuer.
* **Editor:** CodeMirror 6 ersetzt Editor.md. Die Wörterbücher der Rechtschreibprüfung, das Keyword-Vorschlagswerkzeug und die Editor.md-Themes gibt es nicht mehr.
* **Kein CDN:** Alle Bibliotheken werden mit dem Plugin ausgeliefert. Von anderen Websites wird nichts geladen.
* **Einstellungen:** Ein neues Menü Githuber MD mit den Seiten „Dashboard“ und „Settings“. Ihre gespeicherten Optionen bleiben erhalten.
* **Sicherheit:** Inhalte werden strenger gefiltert. Ein in Markdown geschriebener Link behält nur die URL-Schemata, die WordPress erlaubt, und ein Beitrag, dessen Autor kein ungefiltertes HTML veröffentlichen darf, wird immer gefiltert.

Die vollständige Liste der Änderungen steht im [Änderungsprotokoll](https://wordpress.org/plugins/wp-githuber-md/#developers).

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
| `make test.php` | PHPUnit: Golden Snapshots und Integrationstests |
| `make test.js` | Vitest-Unit-Tests (baut vorher) |
| `make test.e2e` | Playwright-End-to-End-Tests: alles mit dem Block-Theme, danach die Frontend-Specs mit dem klassischen Test-Theme `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Baut `dist/wp-githuber-md-<version>.zip` (der Release-Workflow nutzt dasselbe Skript) und prüft den Inhalt |

## Lizenz

GPLv3 oder neuer
