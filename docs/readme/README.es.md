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

| Área | Qué ha cambiado |
| --- | --- |
| Requisitos | WordPress 6.7 y PHP 7.4 o posteriores. En versiones anteriores, el plugin muestra un aviso y no hace nada más; las entradas publicadas se siguen mostrando. |
| Entradas | La actualización no modifica las entradas guardadas. El Markdown se sigue guardando en `post_content_filtered` y el HTML en `post_content`, como antes. |
| Editor | CodeMirror 6 sustituye a Editor.md, con barra de herramientas, atajos de teclado, modos edición / dividido / vista previa, pantalla completa, pegar y arrastrar imágenes, y la ventana de medios. No hay ningún ajuste para volver atrás (la opción `editor_engine` solo existió durante el desarrollo). Una entrada escrita en HTML muestra un aviso "Convert to Markdown". |
| Herramientas del editor eliminadas | Los diccionarios de corrección ortográfica (se usa el corrector del propio navegador), la herramienta de sugerencia de palabras clave, los temas de Editor.md (el editor ahora es claro u oscuro), el tema de la barra de herramientas, la opción "HTML decode" y los botones de fecha/hora, entidades HTML, enlace de referencia y selector de emoji. Ctrl/Cmd-K ahora inserta un enlace. |
| Vista previa | La genera el servidor con el mismo código que al guardar, así que coincide con la entrada guardada. `[toc]` se muestra literalmente, igual que en el sitio. Un contenido incrustado que nunca se ha mostrado aparece como enlace hasta que alguien visite la entrada. La vista previa no escribe nada ni hace peticiones a otro sitio. |
| Sin CDN | Todas las bibliotecas vienen incluidas en el plugin. Las opciones `cdnjs` / `jsDelivr` han desaparecido y los valores guardados se ignoran. No se carga nada desde otro sitio, ni en el editor ni en la parte pública. |
| Carga | Un único script pequeño en la parte pública; las bibliotecas se cargan solo en las páginas que las necesitan. Las entradas guardadas antes de activar un módulo ahora lo reciben sin volver a guardarlas. Las páginas de archivo generan los bloques de cada entrada. El paquete ocupa aproximadamente la mitad que en la 1.x. |
| Resaltado | Prism 1.30 y highlight.js 11 (nuevos nombres de clase; algunos temas de highlight.js se han renombrado). Si ambos están activados, solo se ejecuta Prism, y la página de ajustes lo guarda así. El botón de copiar queda fuera del `<pre>`, por lo que los bloques de código son un poco más estrechos por la izquierda. |
| Matemáticas | KaTeX 0.19; MathJax 3 servido desde el plugin (sin menú contextual). |
| Diagramas | Mermaid 12 (nuevo aspecto por defecto, nodos más anchos). Mermaid ya no falla cuando Prism está activado. Un diagrama con errores conserva su texto fuente en lugar de mostrar una imagen de error y no impide que se muestren los demás diagramas. flowchart.js y los diagramas de secuencia se han actualizado. |
| Emoji | `:shortcode:` se convierte en un carácter Unicode dentro de `span.githuber-md-emoji` (hay que cambiar el CSS personalizado para `.post .emoji`), solo en el contenido de las entradas. Los nombres sin emoji Unicode (como `:octocat:`) se quedan como texto. |
| Tabla de contenidos | Funciona con temas de bloques, donde lista los encabezados del artículo con ids a partir de `toc-0`; los ids en los temas clásicos no cambian. Los enlaces de la tabla de contenidos siempre apuntan al id final del encabezado. El widget sigue mostrándose solo en entradas individuales. |
| Enlaces en una pestaña nueva | Funciona con temas de bloques y añade `rel="noopener"`. |
| Ajustes | Un nuevo menú de primer nivel, Githuber MD: un panel ("Dashboard") con una tarjeta por función (actívela o desactívela, vea a qué afecta, abra sus ajustes) y una página "Settings" con pestañas. La antigua dirección Ajustes > WP Githuber MD abre el panel. Los cambios se guardan al hacer clic en "Save", mediante la ruta REST githuber-md/v1/settings; solo se escriben las opciones que ha cambiado, así que las opciones que nunca guardó conservan su significado. Las opciones guardadas se leen sin cambios; las opciones eliminadas desaparecen cuando se guarda su grupo. Las opciones sin definir muestran lo que realmente hacen. La lista de tipos de contenido muestra solo los que tienen pantalla de administración. La pestaña "About" es más corta. |
| Herramientas y permisos | El interruptor por entrada, la conversión de HTML a Markdown y el pegado de imágenes usan la API REST (`githuber-md/v1`) y se rigen por capacidades (`edit_post`, `publish_posts`, `upload_files`) en lugar de nombres de rol. La conversión de HTML a Markdown ya no elimina las comillas dobles. El pegado de imágenes acepta PNG, JPEG, GIF y WebP, comprueba el contenido real del archivo y el límite de tamaño de subida, y envía las subidas a Imgur, sm.ms y Chevereto a través de la API HTTP de WordPress con verificación de certificados. |
| Pasar una entrada al editor visual | Guardarla desde el editor visual ahora sustituye la fuente Markdown (las revisiones anteriores la conservan). Con "rich editor by default", las entradas que ya son Markdown siguen abriéndose en el editor Markdown, y las que aún no lo son se guardan como HTML. |
| Descarga de imágenes remotas | Usa la API HTTP de WordPress, rechaza direcciones privadas y locales (también como destino de redirecciones), acepta solo PNG, JPEG, GIF y WebP, y deja la URL tal cual si falla la descarga. |
| Seguridad | Los enlaces y las imágenes escritos con sintaxis Markdown solo conservan los esquemas de URL que permite WordPress (además de los URI data de imagen en las imágenes); los demás esquemas se vacían para todos los usuarios. Una entrada que no se edita en Markdown se guarda exactamente como la guarda WordPress. Un `<` en una fórmula en línea se guarda como `&lt;`. MathJax funciona con su extensión Safe, así que `\href` solo admite http y https. Los nodos de los diagramas de flujo solo conservan enlaces normales, y ya no se ejecutan las funciones de clic `:$function`. Las imágenes remotas solo se copian para los usuarios que pueden subir archivos. El HTML de una entrada Markdown también se filtra según su autor: si el autor no puede publicar HTML sin filtrar, el guardado de un editor o administrador se filtra igualmente (para conservar un iframe o un script en una entrada así, conviértase antes en su autor). |
| Eliminado | El código de Markdown para comentarios (nunca funcionó), el modo de depuración, el código XML-RPC (nunca llegó a ejecutarse) y todos los endpoints de admin-ajax. |
| Administración | El plugin ya no añade una hoja de estilos a todas las pantallas de administración. La pantalla de revisiones etiqueta el campo de Markdown como "Markdown content". |
| Traducciones | El chino tradicional (zh_TW) y el chino simplificado (zh_CN) cubren todas las cadenas, incluidas las del editor. |
| Desarrolladores | Las funciones globales `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` y `githuber_load_view()` están obsoletas: siguen existiendo y registran un aviso de obsolescencia, y desaparecerán en una versión mayor futura. `githuber_get_option()` se mantiene. Nuevos filtros: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; el antiguo `githuber_md_suppot_post_types`, mal escrito, sigue funcionando. |
| Desinstalación | Con "Clear all Settings" activado, la desinstalación también elimina los metadatos de entrada de MathJax. En una instalación multisitio solo limpia el sitio en el que se ejecuta. |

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
| `make lint.php74` | `php -l` sobre cada archivo PHP del zip de la versión en `php:7.4-cli` |
| `make test.php` | PHPUnit: instantáneas de referencia (golden snapshots) y pruebas de integración |
| `make compat.install` / `make test.php.matrix` | PHPUnit en PHP 7.4: contra las bibliotecas de pruebas de WordPress 7.1 (sin pruebas omitidas) y contra WordPress 6.7, la versión mínima (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` ejecuta solo una de las dos) |
| `make test.js` | Pruebas unitarias de Vitest (compila antes) |
| `make test.e2e` | Pruebas de extremo a extremo con Playwright: todo con el tema de bloques y, después, las specs de la parte pública con el tema clásico de pruebas `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | La misma batería en WordPress 6.7, en un proyecto de Compose desechable |
| `make i18n` / `make i18n.check` | Regenera el POT y las traducciones JSON del editor / comprueba que estén al día |
| `make dist` | Genera `dist/wp-githuber-md-<version>.zip` (el workflow de publicación usa el mismo script) y comprueba su contenido |
| `make test.dist` | Instala ese zip en un WordPress limpio dentro de un proyecto de Compose desechable y ejecuta la prueba de humo `@dist` |
| `make test.multisite` | Instala el zip en toda la red de un multisitio desechable en `http://localhost` (puerto 80) y ejecuta la prueba de humo `@multisite` |
| `make wp.profile PROFILE=defaults` | Aplica un perfil de ajustes de `tests/golden/profiles.php` |
| `make readme.screenshots` | Vuelve a capturar las imágenes del README en `assets/images/readme/` desde el sitio en ejecución (`tests/e2e/readme.spec.js`) |

**Estructura del código.** El PHP está en `src/`, bajo el espacio de nombres `Githuber`, con nombres de archivo al estilo de WordPress (`Githuber\Post\Save_Handler` es `src/post/class-save-handler.php`; consulte `src/class-autoloader.php`): `markdown/` convierte Markdown en HTML, `post/` contiene los hooks de guardado, edición y revisiones, `rest/` la API REST, `uploads/` los backends de subida de imágenes, `admin/` la integración con wp-admin, la página de ajustes y las cajas meta, `frontend/` la salida de la parte pública, `views/` las plantillas. `admin/class-admin-page.php` sirve la aplicación Dashboard y Settings (`resources/js/admin`, React de WordPress, Tailwind limitado a `#githuber-md-admin`) y `rest/class-settings-controller.php` guarda sus opciones. `src/deprecated.php` mantiene cuatro funciones globales de la 1.x como shims obsoletos. `docs/architecture.md` describe el diseño.

**Parte pública.** `resources/js` es el código fuente: `frontend/index.js` es el único script que el plugin añade a una página (un módulo de script de pocos kilobytes); lee su configuración, averigua qué necesita la página e importa bajo demanda los fragmentos de cada función (`features/*.js`: Prism o highlight.js, botones de copiar, destino de los enlaces, KaTeX, MathJax 3, Mermaid, flowchart, diagramas de secuencia, emoji, tabla de contenidos). `editor/` es el editor CodeMirror 6 y `admin/` la aplicación Dashboard y Settings (sus componentes se han adaptado de Airygen SEO). Sin jQuery. Todas las bibliotecas salen de `node_modules` y Vite las empaqueta en `build/` (no está en Git; lo generan `make dist` y el workflow de publicación). `build/entries.php` indica a PHP los archivos de entrada con hash. No se carga ningún archivo desde otro servidor.

**Instantáneas de referencia.** Los archivos `tests/golden/fixtures/*.md` se guardan con cada perfil de `tests/golden/profiles.php`; lo que llega a la base de datos, lo que recibe el editor y lo que ven los visitantes se compara con `tests/golden/expected/`. Son el contrato de compatibilidad para las entradas existentes. Actualícelas con `make test.golden.update` solo cuando el cambio en la salida sea intencionado, y revise el diff.

**Actualizar las instantáneas.** Cada tipo de instantánea se regenera a su manera; hágalo solo ante un cambio intencionado en la salida y revise el diff antes de conservarlo.

| Instantánea | Ubicación | Cómo regenerarla |
|---|---|---|
| Salida de referencia de guardado, visualización y recursos | `tests/golden/expected/` | `make test.golden.update` (borra la carpeta y vuelve a ejecutar `--group golden` con `GOLDEN_UPDATE=1`) |
| CSS en línea de la parte pública (`md-style`) por perfil | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` no las toca) |
| Respuestas HTTP grabadas (oEmbed) | `tests/php/fixtures/http/` | Vuelva a descargar la URL a mano y sustituya el archivo. La batería de PHPUnit nunca se conecta a internet: cualquier petición HTTP sin respuesta grabada hace fallar la prueba. |
| Capturas E2E (una por bloque de función y tema, más la entrada completa) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (ambos temas) |

**Scripts de sondeo.** `tests/php/fixtures/probes/` contiene scripts que las pruebas ejecutan en un proceso PHP nuevo, para lo que no puede ocurrir dentro de PHPUnit: los avisos de requisitos se deciden mientras se incluye el archivo principal del plugin (`admin-notices.php`, usado por `test-requirements.php`), y `uninstall.php` necesita la constante `WP_UNINSTALL_PLUGIN`, que quedaría definida durante el resto de la ejecución (`uninstall.php`, usado por `test-uninstall.php`). Leen la base de datos de pruebas de PHPUnit, deshacen todo lo que escriben e imprimen su resultado en una última línea `GITHUBER_PROBE <JSON>`. Para depurar uno, ejecútelo a mano mientras exista la base de datos de pruebas, por ejemplo `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Traducciones.** `languages/` contiene el POT, los catálogos `zh_TW` y `zh_CN` y los archivos JSON del editor. Después de cambiar cadenas: `make i18n`, traduzca las entradas nuevas, compile los archivos `.mo` (`msgfmt`) y vuelva a ejecutar `make i18n`; `tests/js/translations.test.js` comprueba que todas las entradas estén traducidas.

## Licencia

GPLv3 o posterior
