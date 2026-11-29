# Githuber MD: editor Markdown per WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD ti permette di scrivere articoli e pagine di WordPress in Markdown. Sostituisce la casella di testo dell'editor classico con un editor Markdown (CodeMirror 6) e un'anteprima in tempo reale. Sul sito aggiunge evidenziazione del codice, formule matematiche, diagrammi, emoji e un indice dei contenuti.

Tutte le librerie sono incluse nel plugin. Né l'editor né il tuo sito caricano nulla da altri server.

## Come funziona

1. Il tuo Markdown viene salvato in `wp_posts.post_content_filtered`.
2. Al salvataggio, il Markdown viene convertito in HTML e salvato in `wp_posts.post_content`. È questo l'HTML che vedono i visitatori, i feed e gli altri plugin.
3. Sul sito, un piccolo script esamina ogni pagina e carica solo le librerie di cui ha bisogno. Anche un articolo salvato prima di attivare una funzione ne beneficia, senza doverlo salvare di nuovo.

## Requisiti

* WordPress 6.7 o successivo (testato fino alla 7.1)
* PHP 7.4 o successivo

## Download

| Origine | Download |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Release su GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Installazione

1. Installa il plugin dalla schermata Plugin, oppure carica la cartella `wp-githuber-md` in `/wp-content/plugins/`.
2. Attivalo dalla schermata Plugin.
3. Vai su "Githuber MD > Dashboard" per attivare le funzioni e su "Githuber MD > Settings" per configurarle.

## Funzionalità

### Editor Markdown con anteprima in tempo reale

![L'editor in modalità divisa](../../assets/images/readme/editor.png)

* Barra degli strumenti e scorciatoie da tastiera.
* Tre modalità: solo modifica, divisa o solo anteprima.
* Schermo intero, numeri di riga e tema chiaro o scuro.
* Il server genera l'anteprima nello stesso modo in cui genera un articolo salvato, quindi codice evidenziato, formule e diagrammi appaiono esattamente come saranno pubblicati.
* Pulsanti della barra degli strumenti per "Read more" (`<!--more-->`) e "Page break" (`<!--nextpage-->`).

### Incolla o trascina le immagini

![Incollare un'immagine nell'editor](../../assets/images/readme/image-paste.png)

Incolla o trascina un'immagine nell'editor per caricarla. Può finire:

* nella Libreria media;
* nella cartella uploads;
* su Imgur, sm.ms o Chevereto.

Il Markdown dell'immagine viene inserito nel punto in cui l'hai incollata.

### Da HTML a Markdown

![Convertire un articolo HTML in Markdown](../../assets/images/readme/html-to-markdown.png)

Un articolo scritto in HTML mostra l'avviso "Convert to Markdown". Il riquadro "HTML to Markdown" accanto all'editor converte qualsiasi testo presente nell'editor.

### Sul tuo sito

Ogni immagine mostra l'intera finestra del browser; fai clic per vederla a dimensione piena.

| Schermata | Funzione |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Evidenziazione del codice"></a> | **Evidenziazione del codice**<br>Prism o highlight.js, con un pulsante per copiare. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Formule matematiche"></a> | **Formule matematiche**<br>KaTeX o MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagrammi e grafici scritti con la sintassi Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Diagrammi di flusso"></a> | **Diagrammi di flusso**<br>Diagrammi di flusso disegnati da flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Diagrammi di sequenza"></a> | **Diagrammi di sequenza**<br>Diagrammi di sequenza UML scritti come testo. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Indice dei contenuti"></a> | **Indice dei contenuti**<br>Nell'articolo o come widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Elenchi di attività ed emoji"></a> | **Elenchi di attività ed emoji**<br>Elenchi di attività in stile GitHub ed emoji Unicode da `:shortcode:`. |

### Dashboard e impostazioni

![La Dashboard](../../assets/images/readme/dashboard.png)

Il menu Githuber MD contiene una "Dashboard" con una scheda per ogni funzione: puoi attivarla o disattivarla, vedere su cosa agisce e aprirne le impostazioni. La pagina "Settings" è organizzata in schede.

![Impostazioni: scheda Editor](../../assets/images/readme/settings-editor.png)

### Altro

* Markdown Extra, figure HTML5 con didascalia e stile "tasto della tastiera" per il codice in linea.
* Attiva o disattiva il Markdown per un singolo articolo. Funziona con l'editor a blocchi e con i tipi di contenuto personalizzati.
* Opzionalmente, al salvataggio scarica le immagini remote nella cartella uploads.
* Analisi di leggibilità di Yoast SEO sul Markdown.
* Tutti gli strumenti dell'editor passano da una REST API (`githuber-md/v1`) che verifica i permessi (capabilities) dell'utente.
* Traduzioni: cinese tradizionale (zh_TW) e cinese semplificato (zh_CN).

## Aggiornare dalla 1.x

La versione 2.0.0 è una riscrittura completa del plugin. L'aggiornamento non modifica gli articoli. Ecco cosa noterà chi usava la 1.x:

* **Requisiti:** WordPress 6.7 e PHP 7.4 o successivi.
* **Editor:** CodeMirror 6 sostituisce Editor.md. I dizionari del controllo ortografico, lo strumento di suggerimento delle parole chiave e i temi di Editor.md non ci sono più.
* **Nessuna CDN:** Tutte le librerie sono incluse nel plugin. Nulla viene caricato da un altro sito.
* **Impostazioni:** Un nuovo menu Githuber MD con le pagine "Dashboard" e "Settings". Le opzioni salvate vengono mantenute.
* **Sicurezza:** Il contenuto viene filtrato in modo più rigoroso. Un link scritto in Markdown mantiene solo gli schemi URL consentiti da WordPress, e un articolo il cui autore non può pubblicare HTML non filtrato viene sempre filtrato.

L’elenco completo delle modifiche è nel [registro delle modifiche](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Domande frequenti

**Cosa rimuove la disinstallazione?** Le opzioni del plugin e i post meta vengono eliminati solo se "Clear all Settings" è attivo (scheda "General"). Il contenuto degli articoli, Markdown compreso, non viene mai eliminato. In una rete multisito, la disinstallazione pulisce solo il sito su cui viene eseguita; gli altri siti conservano le loro opzioni e i loro post meta.

**Ho passato un articolo all'editor visuale. Che fine fa il suo Markdown?** Quando salvi l'articolo dall'editor visuale, il suo HTML sostituisce il sorgente Markdown. Le revisioni salvate in precedenza contengono ancora il Markdown e possono essere ripristinate.

## Autore

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/it/blog)

## Sviluppo

Sull'host servono solo Docker e Make; PHP, Composer e Node girano nei container.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Apri `http://localhost:8000` e accedi con `admin` / `admin`. Imposta `WP_PORT=8080` per usare un'altra porta. Esegui `make help` per vedere tutti i target.

| Comando | Cosa fa |
|---|---|
| `make assets` | Compila il front end in `build/` con Vite (`make assets.watch` ricompila a ogni modifica) |
| `make lint` | WordPress Coding Standards (PHPCS con WPCS e PHPCompatibilityWP per PHP 7.4+) ed ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: snapshot golden e test di integrazione |
| `make test.js` | Test unitari con Vitest (prima esegue la build) |
| `make test.e2e` | Test end-to-end con Playwright: tutto sul tema a blocchi, poi le specifiche del front end sul tema classico di prova `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Crea `dist/wp-githuber-md-<version>.zip` (il workflow di release usa lo stesso script) e ne verifica il contenuto |

## Licenza

GPLv3 o successiva
