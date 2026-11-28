# Githuber MD : éditeur Markdown pour WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD vous permet de rédiger vos articles et pages WordPress en Markdown. L’extension remplace la zone de texte de l’éditeur classique par un éditeur Markdown (CodeMirror 6) doté d’un aperçu en direct. Sur votre site, elle ajoute la coloration syntaxique du code, les formules mathématiques, les diagrammes, les emoji et une table des matières.

Toutes les bibliothèques sont fournies avec l’extension. Ni l’éditeur ni votre site ne chargent quoi que ce soit depuis un autre serveur.

## Fonctionnement

1. Votre Markdown est enregistré dans `wp_posts.post_content_filtered`.
2. À l’enregistrement, le Markdown est converti en HTML et stocké dans `wp_posts.post_content`. C’est ce HTML que voient les visiteurs, les flux et les autres extensions.
3. Sur votre site, un petit script examine chaque page et ne charge que les bibliothèques dont elle a besoin. Un article enregistré avant l’activation d’une fonctionnalité en bénéficie aussi, sans avoir à être réenregistré.

## Prérequis

* WordPress 6.7 ou version ultérieure (testé jusqu’à la 7.1)
* PHP 7.4 ou version ultérieure

## Téléchargement

| Source | Téléchargement |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Versions GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Installation

1. Installez l’extension depuis l’écran Extensions, ou téléversez le dossier `wp-githuber-md` dans `/wp-content/plugins/`.
2. Activez-la sur l’écran Extensions.
3. Rendez-vous dans « Githuber MD > Dashboard » pour activer les fonctionnalités, puis dans « Githuber MD > Settings » pour les régler.

## Fonctionnalités

### Éditeur Markdown avec aperçu en direct

![L’éditeur en mode partagé](../../assets/images/readme/editor.png)

* Barre d’outils et raccourcis clavier.
* Trois modes : édition seule, écran partagé ou aperçu seul.
* Plein écran, numéros de ligne et thème clair ou sombre.
* Le serveur génère l’aperçu exactement comme il génère un article enregistré : le code coloré, les formules et les diagrammes s’affichent tels qu’ils apparaîtront.
* Boutons de barre d’outils « Read more » (`<!--more-->`) et « Page break » (`<!--nextpage-->`).

### Coller ou déposer des images

![Coller une image dans l’éditeur](../../assets/images/readme/image-paste.png)

Collez ou déposez une image dans l’éditeur pour la téléverser. Elle peut être envoyée vers :

* la médiathèque ;
* le dossier des téléversements ;
* Imgur, sm.ms ou Chevereto.

Le Markdown de l’image est inséré à l’endroit où vous l’avez collée.

### Du HTML au Markdown

![Convertir un article HTML en Markdown](../../assets/images/readme/html-to-markdown.png)

Un article rédigé en HTML affiche une notification « Convert to Markdown ». Le panneau « HTML to Markdown », à côté de l’éditeur, convertit le texte présent dans l’éditeur, quel qu’il soit.

### Sur votre site

Chaque image montre la fenêtre complète du navigateur ; cliquez dessus pour l’afficher en taille réelle.

| Capture d’écran | Fonctionnalité |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Coloration syntaxique"></a> | **Coloration syntaxique**<br>Prism ou highlight.js, avec un bouton de copie. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Mathématiques"></a> | **Mathématiques**<br>KaTeX ou MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagrammes et graphiques écrits en syntaxe Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Organigrammes"></a> | **Organigrammes**<br>Organigrammes dessinés par flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Diagrammes de séquence"></a> | **Diagrammes de séquence**<br>Diagrammes de séquence UML écrits sous forme de texte. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Table des matières"></a> | **Table des matières**<br>Dans l’article ou sous forme de widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Listes de tâches et emoji"></a> | **Listes de tâches et emoji**<br>Listes de tâches à la GitHub, et emoji Unicode à partir de `:shortcode:`. |

### Tableau de bord et réglages

![Le tableau de bord](../../assets/images/readme/dashboard.png)

Le menu Githuber MD comporte un tableau de bord (« Dashboard ») avec une carte par fonctionnalité : activez-la ou désactivez-la, voyez ce qu’elle affecte et ouvrez ses réglages. La page « Settings » est organisée en onglets.

![Réglages : onglet « Editor »](../../assets/images/readme/settings-editor.png)

### Et aussi

* Markdown Extra, figures HTML5 avec légende et style « touche de clavier » pour le code en ligne.
* Activation ou désactivation du Markdown article par article. Compatible avec l’éditeur de blocs et les types de contenu personnalisés.
* En option, téléchargement des images distantes dans votre dossier de téléversements lors de l’enregistrement.
* Analyse de lisibilité Yoast SEO appliquée au Markdown.
* Chaque outil de l’éditeur repose sur une API REST (`githuber-md/v1`) qui vérifie les capacités de l’utilisateur.
* Traductions : chinois traditionnel (zh_TW) et chinois simplifié (zh_CN).

## Mise à niveau depuis la 1.x

La version 2.0.0 est une réécriture complète de l’extension. La mise à niveau ne modifie pas les articles. Voici ce que remarquera un utilisateur de la 1.x :

| Domaine | Ce qui a changé |
| --- | --- |
| Prérequis | WordPress 6.7 et PHP 7.4 ou versions ultérieures. Sur des versions plus anciennes, l’extension affiche une notification et ne fait rien d’autre ; les articles publiés restent affichés. |
| Articles | Les articles stockés ne sont pas modifiés par la mise à niveau. Le Markdown est toujours stocké dans `post_content_filtered` et le HTML dans `post_content`, comme auparavant. |
| Éditeur | CodeMirror 6 remplace Editor.md, avec barre d’outils, raccourcis clavier, modes édition / partagé / aperçu, plein écran, collage et dépôt d’images, et la fenêtre de la médiathèque. Aucun réglage ne permet de revenir en arrière (l’option `editor_engine` n’a existé que pendant le développement). Un article rédigé en HTML affiche une notification « Convert to Markdown ». |
| Outils de l’éditeur supprimés | Les dictionnaires de vérification orthographique (c’est la vérification du navigateur qui est utilisée), l’outil de suggestion de mots-clés, les thèmes d’Editor.md (l’éditeur est désormais clair ou sombre), le thème de la barre d’outils, l’option « HTML decode », ainsi que les boutons date/heure, entités HTML, lien de référence et sélecteur d’emoji. Ctrl/Cmd-K insère désormais un lien. |
| Aperçu | Généré par le serveur avec le même code qu’un enregistrement, il est donc identique à l’article enregistré. `[toc]` s’affiche tel quel, comme sur le site. Un contenu embarqué qui n’a jamais été affiché apparaît sous forme de lien tant que l’article n’a pas été consulté. L’aperçu n’écrit rien et n’envoie aucune requête vers un autre site. |
| Plus de CDN | Toutes les bibliothèques sont intégrées à l’extension. Les choix `cdnjs` / `jsDelivr` ont disparu et les valeurs stockées sont ignorées. Rien n’est chargé depuis un autre site, ni dans l’éditeur ni sur le site public. |
| Chargement | Un seul petit script sur le site public ; les bibliothèques ne sont chargées que sur les pages qui en ont besoin. Les articles enregistrés avant l’activation d’un module en bénéficient désormais sans réenregistrement. Les pages d’archives génèrent les blocs de chaque article. Le paquet fait environ la moitié de sa taille en 1.x. |
| Coloration syntaxique | Prism 1.30 et highlight.js 11 (nouveaux noms de classes ; quelques thèmes highlight.js ont été renommés). Quand les deux sont activés, seul Prism s’exécute, et la page de réglages l’enregistre ainsi. Le bouton de copie est placé en dehors du `<pre>`, si bien que les blocs de code sont légèrement plus étroits à gauche. |
| Mathématiques | KaTeX 0.19 ; MathJax 3 fourni par l’extension (sans menu contextuel). |
| Diagrammes | Mermaid 12 (nouvel aspect par défaut, nœuds plus larges). Mermaid ne casse plus lorsque Prism est activé. Un diagramme comportant une erreur conserve son texte source au lieu d’une image d’erreur et n’empêche pas les autres diagrammes de s’afficher. flowchart.js et les diagrammes de séquence ont été mis à jour. |
| Emoji | `:shortcode:` devient un caractère Unicode dans `span.githuber-md-emoji` (le CSS personnalisé ciblant `.post .emoji` doit être modifié), uniquement dans le contenu des articles. Les noms sans emoji Unicode (comme `:octocat:`) restent du texte. |
| Table des matières | Fonctionne avec les thèmes de blocs, où elle liste les titres de l’article avec des id à partir de `toc-0` ; les id sur les thèmes classiques sont inchangés. Les liens de la table des matières pointent toujours vers l’id final du titre. Le widget ne s’affiche toujours que sur les articles seuls. |
| Liens dans un nouvel onglet | Fonctionne avec les thèmes de blocs et ajoute `rel="noopener"`. |
| Réglages | Un nouveau menu Githuber MD de premier niveau : un tableau de bord (« Dashboard ») avec une carte par fonctionnalité (activez-la ou désactivez-la, voyez ce qu’elle affecte, ouvrez ses réglages) et une page « Settings » à onglets. L’ancienne adresse Réglages > WP Githuber MD ouvre le tableau de bord. Les modifications sont enregistrées quand vous cliquez sur « Save », via la route REST githuber-md/v1/settings ; seules les options modifiées sont écrites, si bien que les options jamais enregistrées gardent leur signification. Les options stockées sont lues telles quelles ; les options supprimées disparaissent lorsque leur groupe est enregistré. Les options non définies indiquent ce qu’elles font réellement. La liste des types de contenu n’affiche que ceux qui disposent d’un écran d’administration. L’onglet « About » est plus court. |
| Outils et permissions | Le commutateur par article, la conversion HTML vers Markdown et le collage d’images utilisent l’API REST (`githuber-md/v1`) et s’appuient sur les capacités (`edit_post`, `publish_posts`, `upload_files`) plutôt que sur les noms de rôles. La conversion HTML vers Markdown ne supprime plus les guillemets doubles. Le collage d’images accepte PNG, JPEG, GIF et WebP, vérifie le contenu réel du fichier et la taille maximale de téléversement, et envoie les téléversements vers Imgur, sm.ms et Chevereto via l’API HTTP de WordPress avec vérification des certificats. |
| Passage d’un article à l’éditeur visuel | L’enregistrer depuis l’éditeur visuel remplace désormais la source Markdown (les anciennes révisions la conservent). Avec « rich editor by default », les articles déjà en Markdown continuent de s’ouvrir dans l’éditeur Markdown, et ceux qui ne le sont pas encore sont enregistrés en HTML. |
| Récupération des images distantes | Utilise l’API HTTP de WordPress, refuse les adresses privées et locales (y compris comme cibles de redirection), n’accepte que PNG, JPEG, GIF et WebP, et laisse l’URL intacte en cas d’échec du téléchargement. |
| Sécurité | Les liens et les images écrits en syntaxe Markdown ne conservent que les schémas d’URL autorisés par WordPress (plus les URI data d’images pour les images) ; les autres schémas sont vidés pour tous les comptes. Un article qui n’est pas édité en Markdown est enregistré exactement comme WordPress l’enregistre. Un `<` dans une formule en ligne est enregistré sous la forme `&lt;`. MathJax fonctionne avec son extension Safe : `\href` n’accepte que http et https. Les nœuds des organigrammes ne conservent que les liens ordinaires, et les fonctions de clic `:$function` ne sont plus exécutées. Les images distantes ne sont copiées que pour les comptes qui peuvent téléverser des fichiers. Le HTML d’un article Markdown est aussi filtré en fonction de son auteur : si l’auteur ne peut pas publier de HTML non filtré, l’enregistrement par un éditeur ou un administrateur est filtré lui aussi (pour conserver une iframe ou un script dans un tel article, devenez-en d’abord l’auteur). |
| Supprimé | Le code Markdown des commentaires (il n’a jamais fonctionné), le mode débogage, le code XML-RPC (il ne s’est jamais exécuté) et tous les points d’accès admin-ajax. |
| Administration | L’extension n’ajoute plus de feuille de style à chaque écran d’administration. L’écran des révisions intitule le champ Markdown « Markdown content ». |
| Traductions | Le chinois traditionnel (zh_TW) et le chinois simplifié (zh_CN) couvrent toutes les chaînes, éditeur compris. |
| Développeurs | Les fonctions globales `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` et `githuber_load_view()` sont obsolètes : elles existent toujours et consignent un avertissement d’obsolescence, et disparaîtront dans une future version majeure. `githuber_get_option()` est conservée. Nouveaux filtres : `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author` ; l’ancien `githuber_md_suppot_post_types`, mal orthographié, fonctionne toujours. |
| Désinstallation | Lorsque « Clear all Settings » est activé, la désinstallation supprime aussi les métadonnées d’article de MathJax. Sur un multisite, elle ne nettoie que le site sur lequel elle s’exécute. |

## FAQ

**Que supprime la désinstallation ?** Les options et les métadonnées d’article de l’extension ne sont supprimées que si « Clear all Settings » est activé (onglet « General »). Le contenu des articles, Markdown compris, n’est jamais supprimé. Sur un réseau multisite, la désinstallation ne nettoie que le site sur lequel elle s’exécute ; les autres sites conservent leurs options et leurs métadonnées d’article.

**J’ai basculé un article vers l’éditeur visuel. Qu’advient-il de son Markdown ?** Lorsque vous enregistrez l’article depuis l’éditeur visuel, son HTML remplace la source Markdown. Les révisions enregistrées auparavant contiennent toujours le Markdown et peuvent être restaurées.

## Auteur

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/fr/blog)

## Développement

Seuls Docker et Make sont nécessaires sur la machine hôte ; PHP, Composer et Node s’exécutent dans des conteneurs.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Rendez-vous sur `http://localhost:8000` et connectez-vous avec `admin` / `admin`. Définissez `WP_PORT=8080` pour utiliser un autre port. Lancez `make help` pour voir toutes les cibles.

| Commande | Ce qu’elle fait |
|---|---|
| `make assets` | Compile le front-end dans `build/` avec Vite (`make assets.watch` recompile à chaque modification) |
| `make lint` | WordPress Coding Standards (PHPCS avec WPCS et PHPCompatibilityWP pour PHP 7.4+) et ESLint (`@wordpress/eslint-plugin`) |
| `make lint.php74` | `php -l` sur chaque fichier PHP du zip de publication dans `php:7.4-cli` |
| `make test.php` | PHPUnit : instantanés de référence (golden snapshots) et tests d’intégration |
| `make compat.install` / `make test.php.matrix` | PHPUnit sous PHP 7.4 : avec les bibliothèques de test de WordPress 7.1 (aucun test ignoré) et avec WordPress 6.7, la version minimale (`tests/compat/` ; `make test.php74 COMPAT_WP=wp67` n’exécute qu’une des deux) |
| `make test.js` | Tests unitaires Vitest (compile d’abord) |
| `make test.e2e` | Tests de bout en bout Playwright : tout sur le thème de blocs, puis les specs front-end sur le thème classique de test `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | La même suite sur WordPress 6.7, dans un projet Compose jetable |
| `make i18n` / `make i18n.check` | Régénère le POT et les traductions JSON de l’éditeur / vérifie qu’ils sont à jour |
| `make dist` | Construit `dist/wp-githuber-md-<version>.zip` (le workflow de publication utilise le même script) et vérifie son contenu |
| `make test.dist` | Installe ce zip sur un WordPress vierge dans un projet Compose jetable et lance le test de fumée `@dist` |
| `make test.multisite` | Installe le zip sur tout le réseau d’un multisite jetable à `http://localhost` (port 80) et lance le test de fumée `@multisite` |
| `make wp.profile PROFILE=defaults` | Applique un profil de réglages issu de `tests/golden/profiles.php` |
| `make readme.screenshots` | Reprend les images du README dans `assets/images/readme/` à partir du site en cours d’exécution (`tests/e2e/readme.spec.js`) |

**Organisation du code.** Le PHP se trouve dans `src/`, sous l’espace de noms `Githuber`, avec les noms de fichiers à la manière de WordPress (`Githuber\Post\Save_Handler` correspond à `src/post/class-save-handler.php` ; voir `src/class-autoloader.php`) : `markdown/` convertit le Markdown en HTML, `post/` contient les hooks d’enregistrement, d’édition et de révision, `rest/` l’API REST, `uploads/` les moteurs de téléversement d’images, `admin/` le câblage de wp-admin, la page de réglages et les meta boxes, `frontend/` la sortie côté site, `views/` les gabarits. `admin/class-admin-page.php` sert l’application Dashboard et Settings (`resources/js/admin`, React fourni par WordPress, Tailwind limité à `#githuber-md-admin`) et `rest/class-settings-controller.php` enregistre ses options. `src/deprecated.php` conserve quatre fonctions globales de la 1.x sous forme de shims obsolètes. `docs/architecture.md` décrit la conception.

**Front-end.** `resources/js` contient les sources : `frontend/index.js` est le seul script que l’extension place sur une page (un module de script de quelques kilo-octets) ; il lit sa configuration, détermine ce dont la page a besoin et importe à la demande les morceaux de fonctionnalités (`features/*.js` : Prism ou highlight.js, boutons de copie, cible des liens, KaTeX, MathJax 3, Mermaid, flowchart, diagrammes de séquence, emoji, table des matières). `editor/` est l’éditeur CodeMirror 6 et `admin/` l’application Dashboard et Settings (ses composants sont repris d’Airygen SEO). Pas de jQuery. Chaque bibliothèque provient de `node_modules` et est empaquetée par Vite dans `build/` (absent de Git ; `make dist` et le workflow de publication le construisent). `build/entries.php` indique à PHP les fichiers d’entrée hachés. Aucun fichier n’est chargé depuis un autre hôte.

**Instantanés de référence.** Les fichiers `tests/golden/fixtures/*.md` sont enregistrés sous chaque profil de `tests/golden/profiles.php` ; ce qui arrive en base de données, ce que l’éditeur reçoit en retour et ce que voient les visiteurs sont comparés avec `tests/golden/expected/`. Ils constituent le contrat de compatibilité pour les articles existants. Ne les mettez à jour avec `make test.golden.update` que lorsqu’un changement de sortie est voulu, et relisez le diff.

**Mise à jour des instantanés.** Chaque type d’instantané se régénère à sa manière ; ne le faites que pour un changement de sortie voulu, et relisez le diff avant de le conserver.

| Instantané | Emplacement | Comment le régénérer |
|---|---|---|
| Sortie de référence de l’enregistrement, de l’affichage et des ressources | `tests/golden/expected/` | `make test.golden.update` (supprime le dossier, puis relance `--group golden` avec `GOLDEN_UPDATE=1`) |
| CSS front-end en ligne (`md-style`) par profil | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` n’y touche pas) |
| Réponses HTTP enregistrées (oEmbed) | `tests/php/fixtures/http/` | Récupérez de nouveau l’URL à la main et remplacez le fichier. La suite PHPUnit ne se connecte jamais à Internet : toute requête HTTP sans réponse enregistrée fait échouer le test. |
| Captures d’écran E2E (une par bloc de fonctionnalité et par thème, plus l’article entier) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (les deux thèmes) |

**Scripts de sonde.** `tests/php/fixtures/probes/` contient des scripts que les tests exécutent dans un nouveau processus PHP, pour ce qui ne peut pas se produire dans PHPUnit : les notifications de prérequis sont déterminées au moment où le fichier principal de l’extension est inclus (`admin-notices.php`, utilisé par `test-requirements.php`), et `uninstall.php` nécessite la constante `WP_UNINSTALL_PLUGIN`, qui resterait définie pour le reste de l’exécution (`uninstall.php`, utilisé par `test-uninstall.php`). Ils lisent la base de données de test de PHPUnit, annulent tout ce qu’ils écrivent et affichent leur résultat sur une dernière ligne `GITHUBER_PROBE <JSON>`. Pour en déboguer un, lancez-le à la main tant que la base de test existe, par exemple `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Traductions.** `languages/` contient le POT, les catalogues `zh_TW` et `zh_CN` et les fichiers JSON de l’éditeur. Après avoir modifié des chaînes : `make i18n`, traduisez les nouvelles entrées, compilez les fichiers `.mo` (`msgfmt`), puis `make i18n` à nouveau ; `tests/js/translations.test.js` vérifie que chaque entrée est traduite.

## Licence

GPLv3 ou version ultérieure
