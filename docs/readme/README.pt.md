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

| Área | O que mudou |
| --- | --- |
| Requisitos | WordPress 6.7 e PHP 7.4 ou superiores. Em versões mais antigas, o plugin exibe um aviso e não faz mais nada; os posts publicados continuam sendo exibidos. |
| Posts | Os posts armazenados não são alterados pela atualização. O Markdown continua armazenado em `post_content_filtered` e o HTML em `post_content`, como antes. |
| Editor | O CodeMirror 6 substitui o Editor.md, com barra de ferramentas, atalhos de teclado, modos edição / dividido / pré-visualização, tela cheia, colar e arrastar imagens e a janela de mídia. Não há configuração para voltar atrás (a opção `editor_engine` existiu apenas durante o desenvolvimento). Um post escrito em HTML exibe o aviso "Convert to Markdown". |
| Ferramentas do editor removidas | Dicionários de verificação ortográfica (é usada a verificação do próprio navegador), a ferramenta de sugestão de palavras-chave, os temas do Editor.md (o editor agora é claro ou escuro), o tema da barra de ferramentas, a opção "HTML decode" e os botões de data/hora, entidades HTML, link de referência e seletor de emoji. Ctrl/Cmd-K agora insere um link. |
| Pré-visualização | Gerada pelo servidor com o mesmo código usado ao salvar, portanto é igual ao post salvo. `[toc]` aparece literalmente, como no site. Uma incorporação que nunca foi exibida aparece como link até o post ser visualizado. A pré-visualização não grava nada e não faz requisições a outro site. |
| Sem CDN | Todas as bibliotecas vêm empacotadas com o plugin. As opções `cdnjs` / `jsDelivr` foram removidas e os valores armazenados são ignorados. Nada é carregado de outro site, nem no editor nem no front-end. |
| Carregamento | Um único script pequeno no front-end; as bibliotecas carregam apenas nas páginas que precisam delas. Posts salvos antes de um módulo ser ativado agora passam a tê-lo sem precisar salvar de novo. As páginas de arquivo renderizam os blocos de todos os posts. O pacote tem cerca de metade do tamanho da 1.x. |
| Destaque de código | Prism 1.30 e highlight.js 11 (novos nomes de classe; alguns temas do highlight.js foram renomeados). Quando os dois estão ativos, só o Prism roda, e a página de configurações salva assim. O botão de copiar fica fora do `<pre>`, então os blocos de código ficam um pouco mais estreitos à esquerda. |
| Matemática | KaTeX 0.19; MathJax 3 servido pelo plugin (sem menu de clique direito). |
| Diagramas | Mermaid 12 (novo visual padrão, nós mais largos). O Mermaid não quebra mais quando o Prism está ativo. Um diagrama com erro mantém o texto-fonte em vez de uma imagem de erro e não impede os outros diagramas. flowchart.js e os diagramas de sequência foram atualizados. |
| Emoji | `:shortcode:` vira um caractere Unicode dentro de `span.githuber-md-emoji` (CSS personalizado para `.post .emoji` precisa ser alterado), apenas no conteúdo dos posts. Nomes sem emoji Unicode (como `:octocat:`) continuam como texto. |
| Sumário | Funciona em temas de blocos, onde lista os títulos do artigo com ids a partir de `toc-0`; os ids em temas clássicos não mudam. Os links do sumário sempre apontam para o id final do título. O widget continua aparecendo só em posts individuais. |
| Links em nova aba | Funciona em temas de blocos e adiciona `rel="noopener"`. |
| Configurações | Um novo menu de nível superior, Githuber MD: um painel ("Dashboard") com um card por recurso (ative ou desative, veja o que ele afeta, abra as configurações dele) e uma página "Settings" com abas. O endereço antigo Configurações > WP Githuber MD abre o painel. As alterações são salvas quando você clica em "Save", pela rota REST githuber-md/v1/settings; apenas as opções que você alterou são gravadas, então as opções que você nunca salvou mantêm o seu significado. As opções armazenadas são lidas sem alteração; as opções removidas são descartadas quando o grupo delas é salvo. Opções não definidas mostram o que realmente fazem. A lista de tipos de post mostra apenas os que têm tela de administração. A aba "About" está mais curta. |
| Ferramentas e permissões | O interruptor por post, a conversão de HTML para Markdown e o colar de imagens usam a API REST (`githuber-md/v1`) e seguem capacidades (`edit_post`, `publish_posts`, `upload_files`) em vez de nomes de função. A conversão de HTML para Markdown não apaga mais as aspas duplas. O colar de imagens aceita PNG, JPEG, GIF e WebP, verifica o conteúdo real do arquivo e o limite de tamanho de upload, e envia os uploads para Imgur, sm.ms e Chevereto pela API HTTP do WordPress com verificação de certificado. |
| Mudar um post para o editor visual | Salvá-lo pelo editor visual agora substitui o código-fonte Markdown (as revisões antigas o mantêm). Com "rich editor by default", posts que já são Markdown continuam abrindo no editor Markdown, e posts que ainda não são Markdown são salvos como HTML. |
| Busca de imagens remotas | Usa a API HTTP do WordPress, recusa endereços privados e locais (inclusive como destino de redirecionamento), aceita apenas PNG, JPEG, GIF e WebP e deixa a URL como está quando um download falha. |
| Segurança | Links e imagens escritos em sintaxe Markdown mantêm apenas os esquemas de URL que o WordPress permite (além de URIs data de imagem, no caso das imagens); os outros esquemas são esvaziados para todos os usuários. Um post que não é editado em Markdown é salvo exatamente como o WordPress o salva. Um `<` em uma fórmula em linha é salvo como `&lt;`. O MathJax roda com a extensão Safe, então `\href` aceita apenas http e https. Os nós dos fluxogramas mantêm apenas links comuns, e as funções de clique `:$function` não são mais executadas. Imagens remotas só são copiadas para usuários que podem enviar arquivos. O HTML de um post Markdown também é filtrado de acordo com o autor: se o autor não pode publicar HTML sem filtro, o salvamento feito por um editor ou administrador também é filtrado (para manter um iframe ou script em um post assim, torne-se o autor dele primeiro). |
| Removido | O código de Markdown em comentários (nunca funcionou), o modo de depuração, o código XML-RPC (nunca chegou a rodar) e todos os endpoints de admin-ajax. |
| Administração | O plugin não adiciona mais uma folha de estilos a todas as telas de administração. A tela de revisões rotula o campo de Markdown como "Markdown content". |
| Traduções | O chinês tradicional (zh_TW) e o chinês simplificado (zh_CN) cobrem todas as strings, inclusive as do editor. |
| Desenvolvedores | As funções globais `githuber_get_current_post_id()`, `githuber_get_current_post_type()`, `githuber_current_user_can()` e `githuber_load_view()` estão obsoletas: continuam existindo, registram um aviso de descontinuação e serão removidas em uma versão principal futura. `githuber_get_option()` permanece. Novos filtros: `githuber_md_supported_post_types`, `githuber_md_content_selector`, `githuber_md_preview_max_bytes`, `githuber_md_html_max_bytes`, `githuber_md_filter_html_for_author`; o `githuber_md_suppot_post_types`, com o erro de grafia, continua funcionando. |
| Desinstalação | Com "Clear all Settings" ativado, a desinstalação também remove os metadados de post do MathJax. Em uma instalação multisite, ela limpa apenas o site em que é executada. |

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
| `make lint.php74` | `php -l` em cada arquivo PHP do zip de release em `php:7.4-cli` |
| `make test.php` | PHPUnit: snapshots de referência (golden snapshots) e testes de integração |
| `make compat.install` / `make test.php.matrix` | PHPUnit no PHP 7.4: com as bibliotecas de teste do WordPress 7.1 (sem testes pulados) e com o WordPress 6.7, a versão mínima (`tests/compat/`; `make test.php74 COMPAT_WP=wp67` roda só uma das duas) |
| `make test.js` | Testes unitários do Vitest (compila antes) |
| `make test.e2e` | Testes de ponta a ponta com Playwright: tudo no tema de blocos e, depois, as specs de front-end no tema clássico de teste `tests/e2e/fixtures/themes/githuber-classic` |
| `make test.e2e.min` | A mesma suíte no WordPress 6.7, em um projeto Compose descartável |
| `make i18n` / `make i18n.check` | Regenera o POT e as traduções JSON do editor / verifica se estão atualizados |
| `make dist` | Gera `dist/wp-githuber-md-<version>.zip` (o workflow de release usa o mesmo script) e verifica o conteúdo |
| `make test.dist` | Instala esse zip em um WordPress limpo, em um projeto Compose descartável, e roda o smoke test `@dist` |
| `make test.multisite` | Instala o zip em toda a rede de um multisite descartável em `http://localhost` (porta 80) e roda o smoke test `@multisite` |
| `make wp.profile PROFILE=defaults` | Aplica um perfil de configurações de `tests/golden/profiles.php` |
| `make readme.screenshots` | Captura de novo as imagens do README em `assets/images/readme/` a partir do site em execução (`tests/e2e/readme.spec.js`) |

**Organização do código.** O PHP fica em `src/`, no namespace `Githuber`, com nomes de arquivo no padrão do WordPress (`Githuber\Post\Save_Handler` é `src/post/class-save-handler.php`; veja `src/class-autoloader.php`): `markdown/` converte Markdown em HTML, `post/` contém os hooks de salvamento, edição e revisões, `rest/` a API REST, `uploads/` os backends de upload de imagens, `admin/` a integração com o wp-admin, a página de configurações e as meta boxes, `frontend/` a saída do front-end, `views/` os templates. `admin/class-admin-page.php` serve o app Dashboard e Settings (`resources/js/admin`, React do WordPress, Tailwind restrito a `#githuber-md-admin`) e `rest/class-settings-controller.php` salva as opções dele. `src/deprecated.php` mantém quatro funções globais da 1.x como shims obsoletos. `docs/architecture.md` descreve o design.

**Front-end.** `resources/js` é o código-fonte: `frontend/index.js` é o único script que o plugin coloca em uma página (um módulo de script de poucos kilobytes); ele lê a configuração, descobre do que a página precisa e importa sob demanda os chunks de cada recurso (`features/*.js`: Prism ou highlight.js, botões de copiar, destino dos links, KaTeX, MathJax 3, Mermaid, flowchart, diagramas de sequência, emoji, sumário). `editor/` é o editor CodeMirror 6 e `admin/` o app Dashboard e Settings (com componentes portados do Airygen SEO). Sem jQuery. Todas as bibliotecas vêm de `node_modules` e são empacotadas pelo Vite em `build/` (fora do Git; `make dist` e o workflow de release o geram). `build/entries.php` informa ao PHP os arquivos de entrada com hash. Nenhum arquivo é carregado de outro host.

**Snapshots de referência.** Os arquivos `tests/golden/fixtures/*.md` são salvos com cada perfil de `tests/golden/profiles.php`; o que chega ao banco de dados, o que o editor recebe de volta e o que os visitantes veem são comparados com `tests/golden/expected/`. Eles são o contrato de compatibilidade para os posts existentes. Atualize-os com `make test.golden.update` apenas quando a mudança na saída for intencional, e revise o diff.

**Atualizando snapshots.** Cada tipo de snapshot tem a sua própria forma de ser regravado; faça isso só para uma mudança intencional na saída e revise o diff antes de mantê-la.

| Snapshot | Onde | Como regravar |
|---|---|---|
| Saída de referência de salvamento, exibição e assets | `tests/golden/expected/` | `make test.golden.update` (apaga a pasta e roda de novo `--group golden` com `GOLDEN_UPDATE=1`) |
| CSS inline do front-end (`md-style`) por perfil | `tests/php/fixtures/md-style/*.css` | `docker compose run --rm php env GOLDEN_UPDATE=1 vendor/bin/phpunit --filter Test_Frontend_Style` (`make test.golden.update` não mexe nesses) |
| Respostas HTTP gravadas (oEmbed) | `tests/php/fixtures/http/` | Busque a URL de novo manualmente e substitua o arquivo. A suíte do PHPUnit nunca acessa a internet: qualquer requisição HTTP sem resposta gravada faz o teste falhar. |
| Capturas de tela E2E (uma por bloco de recurso e tema, mais o post inteiro) | `tests/e2e/__screenshots__/` | `make test.e2e.update` (os dois temas) |

**Scripts de sondagem.** `tests/php/fixtures/probes/` contém scripts que os testes executam em um novo processo PHP, para o que não pode acontecer dentro do PHPUnit: os avisos de requisitos são decididos enquanto o arquivo principal do plugin é incluído (`admin-notices.php`, usado por `test-requirements.php`), e `uninstall.php` precisa da constante `WP_UNINSTALL_PLUGIN`, que continuaria definida pelo resto da execução (`uninstall.php`, usado por `test-uninstall.php`). Eles leem o banco de dados de teste do PHPUnit, desfazem tudo o que gravam e imprimem o resultado em uma última linha `GITHUBER_PROBE <JSON>`. Para depurar um deles, rode-o manualmente enquanto o banco de dados de teste existir, por exemplo `docker compose run --rm php php tests/php/fixtures/probes/admin-notices.php '{}' control`.

**Traduções.** `languages/` contém o POT, os catálogos `zh_TW` e `zh_CN` e os arquivos JSON do editor. Depois de alterar strings: `make i18n`, traduza as novas entradas, compile os arquivos `.mo` (`msgfmt`) e rode `make i18n` de novo; `tests/js/translations.test.js` verifica se todas as entradas estão traduzidas.

## Licença

GPLv3 ou superior
