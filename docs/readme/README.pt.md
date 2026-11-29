# Githuber MD: editor Markdown para WordPress

[English](../../README.md) · [繁體中文](README.zh-tw.md) · [简体中文](README.zh-cn.md) · [日本語](README.ja.md) · [한국어](README.ko.md) · [Français](README.fr.md) · [Deutsch](README.de.md) · [Español](README.es.md) · [Português](README.pt.md) · [Italiano](README.it.md) · [Русский](README.ru.md) · [Türkçe](README.tr.md) · [Tiếng Việt](README.vi.md) · [Bahasa Indonesia](README.id.md) · [العربية](README.ar.md)

![Githuber MD](../../assets/images/readme/cover.png)

Com o Githuber MD, você escreve posts e páginas do WordPress em Markdown. Ele substitui a caixa de texto do editor clássico por um editor Markdown (CodeMirror 6) com pré-visualização ao vivo. No seu site, ele adiciona destaque de código, fórmulas matemáticas, diagramas, emoji e um sumário.

Todas as bibliotecas vêm junto com o plugin. Nem o editor nem o seu site carregam nada de outro servidor.

## Como funciona

1. O seu Markdown é salvo em `wp_posts.post_content_filtered`.
2. Ao salvar, o Markdown é convertido em HTML e salvo em `wp_posts.post_content`. Esse HTML é o que os visitantes, os feeds e os outros plugins veem.
3. No seu site, um pequeno script verifica cada página e carrega somente as bibliotecas de que ela precisa. Um post salvo antes de você ativar um recurso também passa a ter esse recurso, sem precisar ser salvo de novo.

## Requisitos

* WordPress 6.7 ou superior (testado até a 7.1)
* PHP 7.4 ou superior

## Download

| Origem | Download |
| --- | --- |
| WordPress.org | https://wordpress.org/plugins/wp-githuber-md |
| Releases no GitHub | https://github.com/terrylinooo/githuber-md/releases |

## Instalação

1. Instale o plugin pela tela Plugins ou envie a pasta `wp-githuber-md` para `/wp-content/plugins/`.
2. Ative-o na tela Plugins.
3. Acesse "Githuber MD > Dashboard" para ativar os recursos e "Githuber MD > Settings" para ajustá-los.

## Recursos

### Editor Markdown com pré-visualização ao vivo

![O editor no modo dividido](../../assets/images/readme/editor.png)

* Barra de ferramentas e atalhos de teclado.
* Três modos: só edição, dividido ou só pré-visualização.
* Tela cheia, números de linha e tema claro ou escuro.
* O servidor gera a pré-visualização do mesmo jeito que gera um post salvo, então você vê o código destacado, as fórmulas e os diagramas exatamente como vão aparecer.
* Botões na barra de ferramentas para "Read more" (`<!--more-->`) e "Page break" (`<!--nextpage-->`).

### Colar ou arrastar imagens

![Colar uma imagem no editor](../../assets/images/readme/image-paste.png)

Cole ou arraste uma imagem para o editor para enviá-la. Ela pode ir para:

* a biblioteca de mídia;
* a pasta de uploads;
* Imgur, sm.ms ou Chevereto.

O Markdown da imagem é inserido onde você colou.

### De HTML para Markdown

![Converter um post em HTML para Markdown](../../assets/images/readme/html-to-markdown.png)

Um post escrito em HTML exibe o aviso "Convert to Markdown". A caixa "HTML to Markdown", ao lado do editor, converte qualquer texto que esteja no editor.

### No seu site

Cada imagem mostra a janela inteira do navegador; clique nela para ver em tamanho real.

| Captura de tela | Recurso |
| --- | --- |
| <a href="../../assets/images/readme/frontend-code.png"><img src="../../assets/images/readme/frontend-code.png" width="480" alt="Destaque de código"></a> | **Destaque de código**<br>Prism ou highlight.js, com botão de copiar. |
| <a href="../../assets/images/readme/frontend-katex.png"><img src="../../assets/images/readme/frontend-katex.png" width="480" alt="Matemática"></a> | **Matemática**<br>KaTeX ou MathJax. |
| <a href="../../assets/images/readme/frontend-mermaid.png"><img src="../../assets/images/readme/frontend-mermaid.png" width="480" alt="Mermaid"></a> | **Mermaid**<br>Diagramas e gráficos escritos na sintaxe do Mermaid. |
| <a href="../../assets/images/readme/frontend-flowchart.png"><img src="../../assets/images/readme/frontend-flowchart.png" width="480" alt="Fluxogramas"></a> | **Fluxogramas**<br>Fluxogramas desenhados pelo flowchart.js. |
| <a href="../../assets/images/readme/frontend-sequence.png"><img src="../../assets/images/readme/frontend-sequence.png" width="480" alt="Diagramas de sequência"></a> | **Diagramas de sequência**<br>Diagramas de sequência UML escritos como texto. |
| <a href="../../assets/images/readme/frontend-toc.png"><img src="../../assets/images/readme/frontend-toc.png" width="480" alt="Sumário"></a> | **Sumário**<br>No post ou como widget. |
| <a href="../../assets/images/readme/frontend-lists.png"><img src="../../assets/images/readme/frontend-lists.png" width="480" alt="Listas de tarefas e emoji"></a> | **Listas de tarefas e emoji**<br>Listas de tarefas no estilo do GitHub e emoji Unicode a partir de `:shortcode:`. |

### Painel e configurações

![O painel "Dashboard"](../../assets/images/readme/dashboard.png)

O menu Githuber MD tem um painel ("Dashboard") com um card por recurso: ative ou desative, veja o que ele afeta e abra as configurações dele. A página "Settings" é organizada em abas.

![Configurações: aba "Editor"](../../assets/images/readme/settings-editor.png)

### Mais

* Markdown Extra, figuras HTML5 com legenda e estilo de tecla para código inline.
* Ative ou desative o Markdown em um post específico. Funciona com o editor de blocos e com tipos de post personalizados.
* Opcionalmente, baixa as imagens remotas para a sua pasta de uploads ao salvar.
* Análise de legibilidade do Yoast SEO aplicada ao Markdown.
* Todas as ferramentas do editor rodam sobre uma API REST (`githuber-md/v1`) que verifica as capacidades do usuário.
* Traduções: chinês tradicional (zh_TW) e chinês simplificado (zh_CN).

## Atualizando a partir da 1.x

A versão 2.0.0 é uma reescrita completa do plugin. A atualização não altera os posts. O que quem usa a 1.x vai notar:

* **Requisitos:** WordPress 6.7 e PHP 7.4 ou mais recentes.
* **Editor:** O CodeMirror 6 substitui o Editor.md. Os dicionários de verificação ortográfica, a ferramenta de sugestão de palavras-chave e os temas do Editor.md deixaram de existir.
* **Sem CDN:** Todas as bibliotecas vêm junto com o plugin. Nada é carregado de outro site.
* **Configurações:** Um novo menu Githuber MD, com as páginas "Dashboard" e "Settings". Suas opções salvas são mantidas.
* **Segurança:** O conteúdo é filtrado com mais rigor. Um link escrito em Markdown mantém apenas os esquemas de URL que o WordPress permite, e um post cujo autor não pode publicar HTML sem filtro é sempre filtrado.

A lista completa de mudanças está no [registro de alterações](https://wordpress.org/plugins/wp-githuber-md/#developers).

## Perguntas frequentes

**O que a desinstalação remove?** As opções e os metadados de post do plugin só são apagados se "Clear all Settings" estiver ativado (aba "General"). O conteúdo dos posts, incluindo o Markdown, nunca é apagado. Em uma rede multisite, a desinstalação limpa apenas o site em que é executada; os outros sites mantêm as suas opções e metadados de post.

**Mudei um post para o editor visual. O que acontece com o Markdown dele?** Quando você salva o post pelo editor visual, o HTML dele substitui o código-fonte Markdown. As revisões salvas antes ainda guardam o Markdown e podem ser restauradas.

## Autor

[Terry L.](https://terryl.in) · [Blog](https://terryl.in/pt/blog)

## Desenvolvimento

No host, você só precisa de Docker e Make; PHP, Composer e Node rodam em contêineres.

```
make setup     # build images, start containers, install dependencies and WordPress
```

Acesse `http://localhost:8000` e entre com `admin` / `admin`. Defina `WP_PORT=8080` para usar outra porta. Rode `make help` para ver todos os alvos.

| Comando | O que faz |
|---|---|
| `make assets` | Compila o front-end em `build/` com o Vite (`make assets.watch` recompila a cada alteração) |
| `make lint` | WordPress Coding Standards (PHPCS com WPCS e PHPCompatibilityWP para PHP 7.4+) e ESLint (`@wordpress/eslint-plugin`) |
| `make test.php` | PHPUnit: snapshots de referência (golden snapshots) e testes de integração |
| `make test.js` | Testes unitários do Vitest (compila antes) |
| `make test.e2e` | Testes de ponta a ponta com Playwright: tudo no tema de blocos e, depois, as specs de front-end no tema clássico de teste `tests/e2e/fixtures/themes/githuber-classic` |
| `make dist` | Gera `dist/wp-githuber-md-<version>.zip` (o workflow de release usa o mesmo script) e verifica o conteúdo |

## Licença

GPLv3 ou superior
