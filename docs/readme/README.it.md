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

| Area | Cosa è cambiato |
| --- | --- |
| Requisiti | WordPress 6.7 e PHP 7.4 o successivi. Con versioni precedenti il plugin mostra un avviso e non fa nient'altro; gli articoli pubblicati restano visibili. |
| Articoli | Gli articoli salvati non vengono modificati dall'aggiornamento. Il Markdown resta in `post_content_filtered` e l'HTML in `post_content`, come prima. |
| Editor | CodeMirror 6 sostituisce Editor.md, con barra degli strumenti, scorciatoie da tastiera, modalità modifica / divisa / anteprima, schermo intero, immagini incollate o trascinate e la finestra dei media. Non esiste un'impostazione per tornare indietro (l'opzione `editor_engine` è esistita solo durante lo sviluppo). Un articolo scritto in HTML mostra l'avviso "Convert to Markdown". |
| Strumenti dell'editor rimossi | Dizionari per il controllo ortografico (si usa quello del browser), lo strumento di suggerimento delle parole chiave, i temi di Editor.md (ora l'editor è chiaro o scuro), il tema della barra degli strumenti, l'opzione "HTML decode" e i pulsanti per data/ora, entità HTML, link di riferimento e selettore di emoji. Ctrl/Cmd-K ora inserisce un link. |
| Anteprima | Generata dal server con lo stesso codice del salvataggio, quindi coincide con l'articolo salvato. `[toc]` viene mostrato così com'è, come sul sito. Un contenuto incorporato mai visualizzato appare come link finché l'articolo non è stato visto. L'anteprima non scrive nulla e non fa richieste ad altri siti. |
| Nessuna CDN | Tutte le librerie sono incluse nel plugin. Le opzioni `cdnjs` / `jsDelivr` non ci sono più e i valori salvati vengono ignorati. Nulla viene caricato da altri siti, né nell'editor né sul front end. |
| Caricamento | Un solo piccolo script sul front end; le librerie vengono caricate solo nelle pagine che ne hanno bisogno. Gli articoli salvati prima dell'attivazione di un modulo ora lo ricevono senza essere salvati di nuovo. Le pagine d'archivio generano i blocchi di ogni articolo. Il pacchetto pesa circa la metà della 1.x. |
| Evidenziazione | Prism 1.30 e highlight.js 11 (nuovi nomi di classe; alcuni temi di highlight.js sono stati rinominati). Se sono attivi entrambi viene eseguito solo Prism, e la pagina delle impostazioni salva la configurazione in questo modo. Il pulsante per copiare si trova fuori dal `<pre>`, quindi i blocchi di codice sono leggermente più stretti a sinistra. |
| Matematica | KaTeX 0.19; MathJax 3 fornito dal plugin (senza menu del tasto destro). |
| Diagrammi | Mermaid 12 (nuovo aspetto predefinito, nodi più larghi). Mermaid non si rompe più quando Prism è attivo. Un diagramma con un errore mantiene il testo sorgente invece di un'immagine d'errore e non blocca gli altri diagrammi. flowchart.js e i diagrammi di sequenza sono stati aggiornati. |
| Emoji | `:shortcode:` diventa un carattere Unicode in `span.githuber-md-emoji` (il CSS personalizzato per `.post .emoji` va modificato), solo nel contenuto degli articoli. I nomi senza un'emoji Unicode (come `:octocat:`) restano testo. |
| Indice dei contenuti | Funziona con i temi a blocchi, dove elenca i titoli dell'articolo con id a partire da `toc-0`; con i temi classici gli id non cambiano. I link dell'indice puntano sempre all'id finale del titolo. Il widget continua a comparire solo negli articoli singoli. |
| Link in una nuova scheda | Funziona con i temi a blocchi e aggiunge `rel="noopener"`. |
| Impostazioni | Un nuovo menu Githuber MD di primo livello: una "Dashboard" con una scheda per ogni funzione (attivarla o disattivarla, vedere su cosa agisce, aprirne le impostazioni) e una pagina "Settings" a schede. Il vecchio indirizzo Impostazioni > WP Githuber MD apre la dashboard. Le modifiche vengono salvate quando fai clic su Salva, tramite la rotta REST githuber-md/v1/settings; vengono scritte solo le opzioni che hai modificato, così quelle che non hai mai salvato mantengono il loro significato. Le opzioni salvate vengono lette senza modifiche; quelle rimosse vengono eliminate quando si salva il loro gruppo. Le opzioni non impostate mostrano ciò che fanno davvero. L'elenco dei tipi di contenuto mostra solo i tipi con una schermata di amministrazione. La scheda "About" è più breve. |
| Strumenti e permessi | L'interruttore per singolo articolo, la conversione da HTML a Markdown e l'incolla di immagini usano la REST API (`githuber-md/v1`) e seguono le capabilities (`edit_post`, `publish_posts`, `upload_files`) invece dei nomi dei ruoli. La conversione da HTML a Markdown non elimina più le virgolette doppie. L'incolla di immagini accetta PNG, JPEG, GIF e WebP, verifica il contenuto reale del file e il limite di dimensione del caricamento, e invia i caricamenti su Imgur, sm.ms e Chevereto tramite la HTTP API di WordPress con verifica dei certificati. |
| Passare un articolo all'editor visuale | Salvandolo dall'editor visuale ora si sostituisce il sorgente Markdown (le revisioni precedenti lo conservano). Con "rich editor by default", gli articoli che sono già in Markdown continuano ad aprirsi nell'editor Markdown, mentre quelli non ancora in Markdown vengono salvati come HTML. |
| Download delle immagini remote | Usa la HTTP API di WordPress, rifiuta indirizzi privati e locali (anche come destinazione di reindirizzamento), accetta solo PNG, JPEG, GIF e WebP e lascia invariato l'URL se il download non riesce. |
| Sicurezza | I link e le immagini scritti in sintassi Markdown mantengono solo gli schemi URL consentiti da WordPress (più gli URI data di immagini, per le immagini); gli altri schemi vengono svuotati per tutti gli utenti. Un articolo che non viene modificato in Markdown è salvato esattamente come lo salva WordPress. Un `<` in una formula in linea è salvato come `&lt;`. MathJax funziona con la sua estensione Safe, quindi `\href` accetta solo http e https. I nodi dei diagrammi di flusso mantengono solo i link ordinari e le funzioni di clic `:$function` non vengono più eseguite. Le immagini remote vengono copiate solo per gli utenti che possono caricare file. L’HTML di un articolo Markdown viene filtrato anche in base al suo autore: se l’autore non può pubblicare HTML non filtrato, anche il salvataggio di un editor o di un amministratore viene filtrato (per mantenere un iframe o uno script in un articolo del genere, diventane prima l’autore). |
| Rimosso | Il codice per il Markdown nei commenti (non ha mai funzionato), la modalità debug, il codice XML-RPC (non è mai stato eseguito) e tutti gli endpoint admin-ajax. |
| Amministrazione | Il plugin non aggiunge più un foglio di stile a ogni schermata di amministrazione. La schermata delle revisioni etichetta il campo Markdown come "Markdown content". |
| Traduzioni | Il cinese tradizionale (zh_TW) e il cinese semplificato (zh_CN) coprono tutte le stringhe, editor incluso. |
| Sviluppatori | Le funzioni globali `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` e `githuber_load_view()` sono deprecate: esistono ancora e registrano un avviso di deprecazione, e verranno rimosse in una futura versione major. `githuber_get_option()` resta. Nuovi filtri: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; il filtro con l'errore di battitura `githuber_md_suppot_post_types` funziona ancora. |
| Disinstallazione | Con "Clear all Settings" attivo, la disinstallazione rimuove anche i post meta di MathJax. Su un multisito pulisce solo il sito su cui viene eseguita. |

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
| `make lint.php74` | `php -l` su ogni file PHP dello zip di release in `php:7.4-cli` |
| `make test.php` | PHPUnit: snapshot golden e test di integrazione |
| `make compat.install` / `make test.php.matrix` | PHPUnit su PHP 7.4: con le librerie di test di WordPress 7.1 (nessun test saltato) e con WordPress 6.7, la versione minima (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` esegue un solo ramo) |
| `make test.js` | Test unitari con Vitest (prima esegue la build) |
| `make test.e2e` | Test end-to-end con Playwright: tutto sul tema a blocchi, poi le specifiche del front end sul tema classico di prova `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | La stessa suite su WordPress 6.7, in un progetto Compose usa e getta |
| `make i18n` / `make i18n.check` | Rigenera il POT e le traduzioni JSON dell'editor / verifica che siano aggiornati |
| `make dist` | Crea `dist/wp-githuber-md-<version>.zip` (il workflow di release usa lo stesso script) e ne verifica il contenuto |
| `make test.dist` | Installa quello zip su un WordPress pulito in un progetto Compose usa e getta ed esegue lo smoke test `@dist` |
| `make test.multisite` | Installa lo zip a livello di rete su un multisito usa e getta su `http://localhost` (porta 80) ed esegue lo smoke test `@multisite` |
| `make wp.profile PROFILE=defaults` | Applica un profilo di impostazioni da `tests/golden/profiles.php` |
| `make readme.screenshots` | Rifà le immagini del README in `assets/images/readme/` dal sito in esecuzione (`tests/e2e/readme.spec.js`) |

**Struttura del codice.** Il PHP si trova in `src/` sotto il namespace `Githuber`, con i nomi
di file in stile WordPress (`Githuber\Post\Save_Handler` è `src/post/class-save-handler.php`;
vedi `src/class-autoloader.php`): `markdown/` converte il Markdown in HTML, `post/` contiene gli
hook di salvataggio, modifica e revisione, `rest/` la REST API, `uploads/` i backend per il
caricamento delle immagini, `admin/` il collegamento con wp-admin, la pagina delle impostazioni e
i meta box, `frontend/` l'output del front end, `views/` i template. `admin/class-admin-page.php`
serve l'app di Dashboard e Settings (`resources/js/admin`, React fornito da WordPress, Tailwind
limitato a `#githuber-md-admin`) e `rest/class-settings-controller.php` ne salva le opzioni.
`src/deprecated.php` mantiene quattro funzioni globali della 1.x come shim deprecati.
`docs/architecture.md` descrive il progetto.

**Front end.** Il sorgente è `resources/js`: `frontend/index.js` è l'unico script che il plugin
inserisce in una pagina (un modulo script di pochi kilobyte); legge la propria configurazione,
individua ciò che serve alla pagina e importa su richiesta i chunk delle funzioni
(`features/*.js`: Prism o highlight.js, pulsanti per copiare, destinazione dei link, KaTeX,
MathJax 3, Mermaid, flowchart, diagrammi di sequenza, emoji, indice dei contenuti). `editor/` è
l'editor CodeMirror 6 e `admin/` l'app di Dashboard e Settings (con componenti portati da
Airygen SEO). Niente jQuery. Ogni libreria proviene da `node_modules` e viene impacchettata da
Vite in `build/` (non presente in Git; la generano `make dist` e il workflow di release).
`build/entries.php` indica a PHP i file di ingresso con hash. Nessun file viene caricato da un
altro host.

**Snapshot golden.** I file `tests/golden/fixtures/*.md` vengono salvati con ogni profilo di
`tests/golden/profiles.php`; ciò che finisce nel database, ciò che l'editor riceve indietro e ciò
che vedono i visitatori viene confrontato con `tests/golden/expected/`. Sono il contratto di
compatibilità per gli articoli esistenti. Aggiornali con `make test.golden.update` solo quando
una modifica dell'output è voluta, e controlla il diff.

**Aggiornare gli snapshot.** Ogni tipo di snapshot ha il suo modo di essere riscritto; eseguilo
solo per una modifica dell'output voluta e controlla il diff prima di conservarlo.

| Snapshot | Dove | Come riscriverlo |
|---|---|---|
| Output golden di salvataggio, visualizzazione e asset | `tests/golden/expected/` | `make test.golden.update` (elimina la cartella, poi riesegue `--group golden` con `GOLDEN_UPDATE=1`) |
| CSS inline del front end (`md-style`) per profilo | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` non li tocca) |
| Risposte HTTP registrate (oEmbed) | `tests/php/fixtures/http/` | Scarica di nuovo l'URL a mano e sostituisci il file. La suite PHPUnit non va mai online: qualsiasi richiesta HTTP senza una risposta registrata fa fallire il test. |
| Screenshot E2E (uno per blocco di funzione e tema, più l'articolo intero) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (entrambi i temi) |

**Script sonda.** `tests/php/fixtures/probes/` contiene script che i test eseguono in un nuovo
processo PHP, per ciò che non può avvenire dentro PHPUnit: gli avvisi sui requisiti vengono
decisi mentre viene incluso il file principale del plugin (`admin-notices.php`, usato da
`test-requirements.php`), e `uninstall.php` richiede la costante `WP_UNINSTALL_PLUGIN`, che
resterebbe definita per il resto dell'esecuzione (`uninstall.php`, usato da `test-uninstall.php`).
Leggono il database di test di PHPUnit, annullano tutto ciò che scrivono e stampano il risultato
come ultima riga `GITHUBER_PROBE <JSON>`. Per fare il debug di uno di essi, eseguilo a mano mentre
il database di test esiste, per esempio
`docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Traduzioni.** `languages/` contiene il POT, i cataloghi `zh_TW` e `zh_CN` e i file JSON
dell'editor. Dopo aver modificato delle stringhe: `make i18n`, traduci le nuove voci, compila i
file `.mo` (`msgfmt`), poi di nuovo `make i18n`; `tests/js/translations.test.js` verifica che
ogni voce sia tradotta.

## Licenza

GPLv3 o successiva
