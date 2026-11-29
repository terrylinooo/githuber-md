# Githuber MD: editor Markdown para WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Githuber MD le permite escribir entradas y páginas de WordPress en Markdown. Sustituye el cuadro de texto del editor clásico por un editor Markdown (CodeMirror 6) con vista previa en directo. En su sitio añade resaltado de código, fórmulas matemáticas, diagramas, emoji y una tabla de contenidos.

Todas las bibliotecas vienen incluidas en el plugin. Ni el editor ni su sitio cargan nada desde otro servidor.

## Cómo funciona

1. Su Markdown se guarda en `wp_posts.post_content_filtered`.
2. Al guardar, el Markdown se convierte en HTML y se guarda en `wp_posts.post_content`. Ese HTML es lo que ven los visitantes, los feeds y los demás plugins.
3. En su sitio, un pequeño script revisa cada página y carga solo las bibliotecas que necesita. Una entrada guardada antes de activar una función también la recibe, sin necesidad de volver a guardarla.

## Requisitos

* WordPress 6.7 o posterior (probado hasta la 7.1)
* PHP 7.4 o posterior

## Descarga

| Origen | Descarga |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Versiones en GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Instalación

1. Instale el plugin desde la pantalla Plugins, o suba la carpeta `wp-githuber-md` a `/wp-content/plugins/`.
2. Actívelo en la pantalla Plugins.
3. Vaya a "Githuber MD > Dashboard" para activar las funciones y a "Githuber MD > Settings" para ajustarlas.

## Funciones

### Editor Markdown con vista previa en directo

![El editor en modo dividido](../../assets/images/readme/editor.png)

* Barra de herramientas y atajos de teclado.
* Tres modos: solo edición, dividido o solo vista previa.
* Pantalla completa, números de línea y tema claro u oscuro.
* El servidor genera la vista previa igual que genera una entrada guardada, así que verá el código resaltado, las fórmulas y los diagramas exactamente como van a aparecer.
* Botones de la barra de herramientas para "Read more" (`<!--more-->`) y "Page break" (`<!--nextpage-->`).

### Pegar o arrastrar imágenes

![Pegar una imagen en el editor](../../assets/images/readme/image-paste.png)

Pegue o arrastre una imagen al editor para subirla. Puede ir a:

* la biblioteca de medios;
* la carpeta de subidas;
* Imgur, sm.ms o Chevereto.

El Markdown de la imagen se inserta donde la pegó.

### De HTML a Markdown

![Convertir una entrada HTML a Markdown](../../assets/images/readme/html-to-markdown.png)

Una entrada escrita en HTML muestra un aviso "Convert to Markdown". El cuadro "HTML to Markdown", junto al editor, convierte el texto que haya en el editor.

### En su sitio

Cada imagen muestra la ventana completa del navegador; haga clic en ella para verla a tamaño completo.

| Captura de pantalla | Función |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Resaltado de código"></a> | **Resaltado de código**<br>Prism o highlight.js, con botón de copiar. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Matemáticas"></a> | **Matemáticas**<br>KaTeX o MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagramas y gráficos escritos con la sintaxis de Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Diagramas de flujo"></a> | **Diagramas de flujo**<br>Diagramas de flujo dibujados con flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Diagramas de secuencia"></a> | **Diagramas de secuencia**<br>Diagramas de secuencia UML escritos como texto. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Tabla de contenidos"></a> | **Tabla de contenidos**<br>Dentro de la entrada o como widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Listas de tareas y emoji"></a> | **Listas de tareas y emoji**<br>Listas de tareas al estilo de GitHub y emoji Unicode a partir de `:shortcode:`. |

### Panel y ajustes

![El panel "Dashboard"](../../assets/images/readme/dashboard.png)

El menú Githuber MD tiene un panel ("Dashboard") con una tarjeta por función: actívela o desactívela, vea a qué afecta y abra sus ajustes. La página "Settings" está organizada en pestañas.

![Ajustes: pestaña "Editor"](../../assets/images/readme/settings-editor.png)

### Más

* Markdown Extra, figuras HTML5 con pie de foto y estilo de tecla para el código en línea.
* Active o desactive Markdown en una entrada concreta. Funciona con el editor de bloques y con tipos de contenido personalizados.
* Opcionalmente, descarga las imágenes remotas en su carpeta de subidas al guardar.
* Análisis de legibilidad de Yoast SEO sobre el Markdown.
* Todas las herramientas del editor funcionan sobre una API REST (`githuber-md/v1`) que comprueba las capacidades del usuario.
* Traducciones: chino tradicional (zh_TW) y chino simplificado (zh_CN).

## Actualizar desde la 1.x

La versión 2.0.0 es una reescritura completa del plugin. La actualización no modifica las entradas. Esto es lo que notará quien venga de la 1.x:

* **Requisitos:** WordPress 6.7 y PHP 7.4 o posteriores.
* **Editor:** CodeMirror 6 sustituye a Editor.md. Desaparecen los diccionarios del corrector ortográfico, la herramienta de sugerencia de palabras clave y los temas de Editor.md.
* **Sin CDN:** Todas las bibliotecas vienen incluidas en el plugin. No se carga nada desde otro sitio.
* **Ajustes:** Un nuevo menú Githuber MD con una página "Dashboard" y una página "Settings". Sus opciones guardadas se conservan.
* **Seguridad:** El contenido se filtra de forma más estricta. Un enlace escrito en Markdown solo conserva los esquemas de URL que permite WordPress, y una entrada cuyo autor no puede publicar HTML sin filtrar se filtra siempre.

La lista completa de cambios está en el [registro de cambios](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Preguntas frecuentes

**¿Qué elimina la desinstalación?** Las opciones y los metadatos de entrada del plugin solo se borran si "Clear all Settings" está activado (pestaña "General"). El contenido de las entradas, incluido el Markdown, nunca se borra. En una red multisitio, la desinstalación solo limpia el sitio en el que se ejecuta; los demás sitios conservan sus opciones y metadatos de entrada.

**He pasado una entrada al editor visual. ¿Qué pasa con su Markdown?** Cuando guarde la entrada desde el editor visual, su HTML sustituirá a la fuente Markdown. Las revisiones guardadas antes siguen conteniendo el Markdown y se pueden restaurar.

## Autor

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/es/blog)

## Desarrollo

En el equipo anfitrión solo hacen falta Docker y Make; PHP, Composer y Node se ejecutan en contenedores.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Visite `http://localhost:8000` e inicie sesión con `admin` / `admin`. Defina `WP_PORT=8080` para usar otro puerto. Ejecute `make help` para ver todos los objetivos.

| Comando | Qué hace |
|---|---|
| `make assets` | Compila la parte pública en `build/` con Vite (`make assets.watch` recompila con cada cambio) |
| `make lint` | WordPress Coding Standards (PHPCS con WPCS y PHPCompatibilityWP para PHP 7.4+) y ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: instantáneas de referencia (golden snapshots) y pruebas de integración |
| `make test.js` | Pruebas unitarias de Vitest (compila antes) |
| `make test.e2e` | Pruebas de extremo a extremo con Playwright: todo con el tema de bloques y, después, las specs de la parte pública con el tema clásico de pruebas `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Genera `dist/wp-githuber-md-<version>.zip` (el workflow de publicación usa el mismo script) y comprueba su contenido |

## Licencia

GPLv3 o posterior
