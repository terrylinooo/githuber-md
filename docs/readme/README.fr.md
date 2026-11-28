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

* **Prérequis:** WordPress 6.7 et PHP 7.4 ou plus récents.
* **Éditeur:** CodeMirror 6 remplace Editor.md. Les dictionnaires de vérification orthographique, l’outil de suggestion de mots-clés et les thèmes d’Editor.md ont disparu.
* **Plus de CDN:** Toutes les bibliothèques sont fournies avec l’extension. Rien n’est chargé depuis un autre site.
* **Réglages:** Un nouveau menu Githuber MD, avec une page « Dashboard » et une page « Settings ». Vos options enregistrées sont conservées.
* **Sécurité:** Le contenu est filtré plus strictement. Un lien écrit en Markdown ne conserve que les schémas d’URL autorisés par WordPress, et un article dont l’auteur ne peut pas publier de HTML non filtré est toujours filtré.

La liste complète des changements se trouve dans le [journal des modifications](https://wordpress.org/plugins/wp-githuber-md/#developers).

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
| `make test.php` | PHPUnit : instantanés de référence (golden snapshots) et tests d’intégration |
| `make test.js` | Tests unitaires Vitest (compile d’abord) |
| `make test.e2e` | Tests de bout en bout Playwright : tout sur le thème de blocs, puis les specs front-end sur le thème classique de test `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Construit `dist/wp-githuber-md-<version>.zip` (le workflow de publication utilise le même script) et vérifie son contenu |

## Licence

GPLv3 ou version ultérieure
