# Changelog — tema contabilidade-pro

Cada commit sobe a versão do `style.css` (ver "Versão" no `CLAUDE.md`).
Mais recente primeiro.

## 2026-12-30 — v2.14.1 · Respostas sem fatura também no telemóvel

- v2.14.1 · Em Pedidos, um documento em falta aberto no telemóvel tem agora "Não tem esta fatura?", com "Não tenho esta fatura", "Não reconheço esta fatura" e "É uma despesa pessoal". Segue ao primeiro toque, sem ficheiro. Em "Entregues" aparece como "Respondido", com o motivo. Tal como no computador, só depois de a Work dizer que aceita (v5.22.43).

## 2026-12-30 — v2.14.0 · Área de Cliente mais simples no computador

Só acima de 860px; o telemóvel e o Backoffice não mudam.

- **Menu e topo:** o menu fica sempre à vista, começa pelo que pede uma ação e mostra quantos itens faltam. "Enviar documentos" e "Mensagens" passam para o topo, e trocar de empresa mantém a página aberta. O botão "+" fica só no telemóvel.
- **Início:** à esquerda o que falta tratar e o que há a pagar ao Estado; à direita os números.
- **Documentos em falta:** largam-se várias faturas de uma vez e a página procura a linha de cada uma pelo nome do ficheiro (número, NIF, valor e fornecedor; regras no browser, sem serviços externos). Nada segue antes de "Enviar". Há procura, lista por mês ou por fornecedor e um texto pronto para pedir a 2.ª via.
- **"Não tenho esta fatura", "Não reconheço" e "É uma despesa pessoal":** respostas sem ficheiro. Só aparecem depois de a Work dizer que as aceita (v5.22.43).
- **Movimentos:** respostas prontas, a mesma resposta para movimentos iguais e um só envio.
- **Extratos e SAF-T** num só ecrã, com o que falta e a grelha do ano.
- **Pagamentos:** por ordem de prazo, com os que já passaram à parte, e botões para copiar entidade, referência e valor.
- **Recibos de vencimento** por mês ou por colaborador.
- Um envio com várias respostas dá um só aviso à equipa.

## 2026-12-30 — v2.13.1 · Lembretes da equipa com data e hora

- v2.13.1 · Lembretes só da equipa, com data e hora, que a Work cria (`POST /cp/v1/lembretes-equipa`). À hora marcada sai uma notificação própria no telemóvel, fora do aviso em bloco de hora a hora. Aparecem em Backoffice › Lembretes, em "Da equipa", com o botão "Feito"; o cliente nunca os vê. Primeiro uso: partilhar o post na story.

## 2026-12-29 — v2.12.5 · Interruptor da contingência no wp-admin

- v2.12.5 · wp-admin → Área de Cliente → Ligação à Work liga e desliga a contingência, só para administradores. Substitui a constante `CP_AUTH_CONTINGENCIA` do `wp-config.php`, que deixa de ser lida. Desligada por omissão.

## 2026-12-28 — v2.12.4 · Contingência da ligação da Work (desligada)

- v2.12.4 · Só com `define( 'CP_AUTH_CONTINGENCIA', true );` no `wp-config.php`, o site aceita a credencial da Work no cabeçalho `X-CP-Autorizacao`, porque o alojamento deixou de passar o `Authorization`. Vale só para `cp/v1` e `wp/v2`; quem valida continua a ser o WordPress. A retirar quando o alojamento resolver.

## 2026-12-24 — v2.12.3 · Descarregar em todos os visualizadores de PDF

- v2.12.3 · Botão "Descarregar" no visualizador dos Documentos (no telemóvel não havia nenhum) e na guia dos Pagamentos ao Estado; no telemóvel, "Descarregar guia" na folha do pagamento.

## 2026-12-22 — v2.12.2 · Navegação mais fluida

- v2.12.2 · O browser passa a guardar os CSS, JS, letras e imagens do tema (`assets/.htaccess`), em vez de perguntar por cada um em cada página. Os endereços já mudam quando o ficheiro muda.
- Telemóvel: ao tocar numa opção aparece logo uma linha dourada no topo e o separador fica marcado, enquanto a página seguinte não chega.

## 2026-12-22 — v2.12.1 · Resumo da equipa no telemóvel: uma só lista de clientes

- v2.12.1 · "Documentos e extratos pedidos" junta todos os clientes, por ordem do código, em vez de os separar por estado. Mantém a frase com o que falta e ganha uma etiqueta: Sem resposta, Incompleto ou Completo. O computador não muda.

## 2026-12-22 — v2.12.0 · Telemóvel: todos os ecrãs redesenhados, cliente e equipa

- v2.12.0 · Todos os ecrãs do cliente e da equipa até 860px com o mesmo desenho: valor principal em destaque, listas em vez de tabelas, datas curtas, estados em pastilha. O computador não muda.
- Cliente: Pagamentos por data limite, com os anteriores recolhidos; Conta corrente por mês; Calendário em lista; Visão financeira com barras dos últimos 6 meses, escolha direta do mês e "Ver valores" por baixo dos gráficos; Movimentos, Documentos, Mapas, Faturas, Lembretes, Conta e troca de empresa.
- Mensagens (cliente e equipa) em ecrã inteiro, com dias e horas; quem subiu para reler já não é puxado para o fim. Arquivar e apagar passam para os três pontos da conversa.
- Equipa: Resumo por cliente, com o que falta em palavras; Recebimentos separados em "Para rever" e "Prontos a emitir"; Contas correntes e Vista cliente com procura; Mensagens com as que esperam resposta primeiro; Lembretes de todas as empresas numa só lista. O formulário de emitir recibos é o mesmo.
- Correções: "+" para uma ação da página em que já se está não abria o formulário no telemóvel; a janela de enviar documento do "+" não verificava os campos na página Documentos (também no computador).

## 2026-12-22 — v2.11.0 · Telemóvel: base gráfica comum e página de iniciar sessão

- v2.11.0 · Área de Cliente e Backoffice passam a partilhar as mesmas regras até 860px: seis tamanhos de letra, três cantos, botões com 44px, estados em pastilha com fundo, valores na cor do texto em vez de dourado. O computador não muda.
- Backoffice no telemóvel com o topo azul-marinho do cliente (`ac-movel-novo` também no body da equipa).
- Iniciar sessão, recuperar e definir a senha (`cp_login_estilos()`): fundo azul-marinho, monograma e cartão branco que cabe no ecrã; sai a escolha de idioma. Esta página muda também no computador.
- Peças novas: `cp_ac_movel_dia()` com o ano quando não é o atual, `cp_ac_movel_linha()` com estado, `cp_ac_movel_procura()` + `ac-movel-lista.js`, botão em `cp_ac_vazio()`.

## 2026-12-22 — v2.10.0 · Área de Cliente no telemóvel: só a nova disposição

- v2.10.0 · A disposição nova passa a ser a única no telemóvel, para todos. Saem a barra e o "Mais" antigos, o dashboard em mosaicos e o interruptor (wp-admin → Área de Cliente → Novo telemóvel; a opção `cp_layout_movel` deixa de ser lida). Para voltar atrás é preciso publicar a v2.9.0. Computador e Backoffice sem alterações.
- Barra de baixo: "Documentos" já não aparece cortado em ecrãs de 360px.
- Imagens da janela de instalação da app (`assets/img/pwa/telemovel-*.png`) com a disposição nova.

## 2026-12-22 — v2.9.0 · Área de Cliente no telemóvel: nova disposição (desligada)

- v2.9.0 · Nova disposição da Área de Cliente até 860px, atrás de um interruptor (wp-admin → Área de Cliente → Novo telemóvel: Desligado, Equipa, Pilotos, Todos). Vem **desligada**: publicar não muda nada para os clientes. No computador fica tudo igual.
- Barra de baixo por assunto (Pagar, Documentos, Empresa), que se adapta às ferramentas de cada cliente; Mensagens e conta no topo; o "Mais" passa a ser só a conta. Separadores no topo de cada assunto. Os endereços `?vista=` são os mesmos.
- Botão "+" com as ações do cliente; se só houver uma, abre-a logo.
- Novo início: o que há a pagar ao Estado (só guias ainda dentro do prazo), o que falta tratar, conta corrente, vendas dos últimos 6 meses, novidades e lembretes. Cada parte só aparece a quem a tem.
- "Pedidos": Documentos em Falta, Extratos e SAF-T numa lista só, com filtro (por enviar, entregues, todos) e mês; o envio faz-se na própria linha.
- Recibos por colaborador e equipa em lista que abre, em vez de tabela larga; pedidos de fatura e de colaborador em ecrã inteiro; Visão financeira por secções que abrem e fecham; botão "Nova conversa" nas Mensagens.
- Vista cliente: botão "Só o que o cliente vê", para a equipa ver a área com as ferramentas desse cliente.
- Correções: `?vista=tarefas` abria em branco; a janela de enviar documento estava repetida no dashboard.

## 2026-12-22 — v2.8.6 · Envio de ficheiros: limites e avisos certos

- v2.8.6 · Respostas a pendentes (Documentos em Falta, Movimentos, Extratos, SAF-T): se o anexo for recusado, a resposta já não é gravada nem aparece "Resposta enviada" sem o ficheiro; o aviso diz o motivo e o tamanho máximo.
- O tamanho máximo mostrado passa a ser o menor entre o do tema (10 MB nos Documentos) e o do alojamento (`upload_max_filesize`/`post_max_size`), com verificação no browser antes de enviar, por ficheiro e no total.
- Um envio acima do `post_max_size` volta ao formulário com aviso, em vez de uma página em branco.
- Um erro logo a seguir a um envio com sucesso já não aparece como sucesso, e no Dashboard um erro de documentos já não mostra também o aviso dos Lembretes.
- PDFs da Work grandes demais: 413 `cp_ficheiro_grande` com o máximo, em vez de 400 "Ficheiro em falta" ou "Parâmetros em falta".
- Tema verificado em PHP 8.3 (continua a funcionar em 8.1).

## 2026-12-22 — v2.8.5 · Banner de cookies: categorias no modo escuro

- v2.8.5 · Em "Ver preferências", no modo escuro, as categorias passam a ter fundo escuro e setas claras (`cookie-banner.css`). O plugin fixa um fundo cinzento-claro, sobre o qual o "Sempre ativo" dourado mal se lia. Modo claro e botões sem alterações.

## 2026-12-22 — v2.8.4 · Política de Privacidade: aviso de instalação da app

- v2.8.4 · A tabela de cookies passa a incluir `cp-pwa-aviso-fechado` (armazenamento local: lembra que o cliente fechou o aviso para instalar a app).

## 2026-12-22 — v2.8.3 · Política de Privacidade e banner de cookies

- v2.8.3 · Política de Privacidade (`page-politica-de-privacidade.php` e a cópia `page-politica-privacidade.php`): textos de "Que dados recolhemos" e "Estatísticas de utilização do site" revistos (Google Analytics só com consentimento, dados da Área de Cliente) e secção nova "Cookies e tecnologias semelhantes" (`#cookies`), com tabela de nome, finalidade e duração. Data: dezembro de 2026.
- Estilos de tabela em `.legal-content` (`main.css`), claro e escuro; até 760px cada linha vira um bloco com o nome da coluna por cima do valor.
- Banner de cookies: "Negar" passa a ter o mesmo fundo, borda e texto que "Aceitar", nos dois modos (antes era só contorno). "Ver preferências" continua secundário.
- Rodapé do site público: "Gerir o consentimento" (`footer.php`), que volta a abrir o banner. O botão do Complianz está escondido até 768px, por isso no telemóvel não havia como mudar a escolha. Só aparece com o plugin ativo.

## 2026-12-21 — v2.8.2 · Teste do email de pagamentos

- v2.8.2 · `PagamentosTest::test_email_so_com_guias_por_pagar_por_prazo` esperava os valores com espaço nos milhares (`1 208,50 €`), o formato de antes da v2.2.5 ("Ponto nos milhares, como na Work"). O código estava certo; o teste passa a esperar `1.208,50 €`. A suite volta a passar toda.

## 2026-12-21 — v2.8.1 · Blog no site público

- v2.8.1 · Lista de artigos em `/blog` (`page-blog.php`, 12 por página, com paginação; precisa de uma página WordPress com slug `blog`, cujo título é o título da lista e o conteúdo, se houver, a introdução). "Blog" no menu principal (lista de reserva do tema, `cp_fallback_menu()`), marcado na lista e nos artigos.
- Cartão de artigo partilhado (`template-parts/blog-card.php`, também nos arquivos de categoria): imagem de destaque ou monograma "EN", categoria, título, a meta descrição do artigo, data e tempo de leitura. O cartão inteiro é clicável. Grelha `auto-fill` com no máximo 3 colunas.
- Artigo (`single.php`): trilho Início › Blog › categoria, data (e "Atualizado a" quando muda de dia), tempo de leitura, tipografia de leitura (títulos, listas, ligações, tabelas), caixa "Falar com a Entre Números" (leva a `/#contacto`) e "Continue a ler" com 3 relacionados (mesma categoria, completados com os mais recentes).
- SEO: descrição de `/blog`, JSON-LD `BreadcrumbList` nos artigos e `/blog/page/N/` canónica de si própria.
- Funções em `inc/blog.php`; `cp_blog_calc_minutos_leitura()` e `cp_blog_calc_mostrar_atualizado()` testadas em `tests/Unit/BlogTest.php`.

## 2026-12-21 — v2.7.1 · SEO dos artigos do blog

- v2.7.1 · Os artigos (`post`) passam a ter SEO completo com os campos que a Work (Redes) envia em cada rascunho: post meta `cp_seo_titulo`, `cp_seo_descricao` e `cp_seo_palavra_chave` registados com `register_post_meta()` (sem isso a REST API ignorava-os).
- `<title>` = `cp_seo_titulo` com a marca, como nas outras páginas (sem a repetir se o título já a tiver); meta description = `cp_seo_descricao`, senão o excerto, senão o início do texto.
- Open Graph de artigo (`og:type` `article`, imagem de destaque ou a og-image do tema, `article:published_time`/`modified_time`).
- JSON-LD `Article` (autor e editor = a organização `#empresa`, `pt-PT`, `keywords`) e `FAQPage` quando o texto tem uma secção `<h2>Perguntas frequentes</h2>` com pelo menos 2 perguntas no formato `<p><strong>Pergunta?</strong><br>Resposta</p>` (`cp_seo_calc_faq()`, testada em `tests/Unit/SeoTest.php`).
- Página inicial e páginas fixas sem alterações.

## 2026-12-17 — v2.6.1 · Backoffice com comportamento de app no telemóvel

- v2.6.1 · Abaixo de 860px o Backoffice deixa o menu lateral: barra em baixo com Resumo, Recibos (por emitir), Contas, Mensagens (por responder) e Mais. No computador fica igual.
- Ecrã "Mais" da equipa (`?vista=mais`): Envios ao cliente, Lembretes, Vista cliente, Abrir wp-admin, notificações, modo escuro, instalar app, Sair e a versão. O avatar abre este ecrã. A barra e o "Mais" passam a ser partilhados com a Área de Cliente (`cp_ac_render_tabbar_itens()`, `cp_ac_render_mais_definicoes()`, ícones em `cp_ac_icone()`).
- Novo ecrã "Mensagens" (`?vista=mensagens`): conversas à espera de resposta de todas as empresas e um atalho para as mensagens de qualquer empresa.
- Topo no telemóvel: só "Equipa" e o avatar; o aviso "A Work recolheu documentos…" passa para o Resumo.
- Resumo: a grelha de pendentes vira um cartão por cliente com os 12 meses em 6×2; os números em mosaicos tocáveis.
- Contas correntes e Recebimentos: a lista é o ecrã e o detalhe abre em ecrã inteiro com o nome em cima e "voltar" (também o do telemóvel). Tabelas da conta corrente, das faturas do recebimento e dos envios em cartões; "Emitir recibo" em largura total.
- Conversas: bolhas com as mensagens da equipa à direita (o contrário da Área de Cliente), também no computador; a caixa de escrever fica presa em baixo.
- Transições entre ecrãs, cor da barra do sistema, número no ícone da app (mensagens por responder + recibos por emitir) e "puxar para atualizar", como na Área de Cliente (`assets/js/ac-app.js` passa a carregar também no Backoffice).
- Manifesto da equipa com atalhos (Recibos por emitir, Contas correntes, Mensagens) e capturas próprias em `assets/img/pwa/equipa/` (dados de demonstração).

## 2026-12-17 — v2.5.2 · Capturas da PWA com o layout novo

- v2.5.2 · `assets/img/pwa/` (`telemovel-1` dashboard, `telemovel-2` Pagamentos ao Estado, `computador-1` dashboard) tiradas de novo com o layout de app (barra em baixo, próximo prazo em destaque, cartões). Mesmos tamanhos e nomes, por isso o manifesto não muda. Dados de demonstração ("Exemplo Demonstração, Lda"), apagados a seguir.
- Dashboard no computador: o cartão "Próximo prazo" deixa de ter largura máxima e alinha com as colunas de baixo.

## 2026-12-17 — v2.5.1 · Área de Cliente no telemóvel, fase 2: cada ecrã

- v2.5.1 · Tabelas em cartões no telemóvel (classe `.ac-table-cartoes` + papéis por célula `.ac-c-titulo/-valor/-meta/-acao/-fim`): Calendário, Conta Corrente, Documentos em Falta e Movimentos a Esclarecer deixam de ficar cortadas à direita. Formulários de resposta em largura total, com botões de toque.
- Janelas (`.ac-modal`) sobem de baixo no telemóvel (bottom sheet), com pega, fecham a arrastar para baixo e com o "voltar" do Android/iPhone (`assets/js/ac-app.js`). O menu do "+" também é uma folha. O visualizador de documentos ocupa o ecrã todo. No computador as janelas entram com um pequeno zoom.
- Pagamentos ao Estado: no telemóvel sai o visor de PDF; tocar num pagamento abre uma folha com o valor, o prazo, a entidade e a referência com botão "Copiar" (para colar no homebanking), "Ver guia" e "Já paguei".
- Mensagens: no telemóvel a lista de conversas é o ecrã e a conversa abre em ecrã inteiro (caixa de escrever presa em baixo, "voltar" para a lista); "Nova conversa" fica no "+". Bolhas de conversa (as do cliente à direita) também no computador, onde a conversa ganha altura e o "Enviar" fica em destaque.
- Conta Corrente: no telemóvel o saldo fica em destaque e "Faturado"/"Pago" lado a lado.
- Filtros (Pendentes/Tratados/Todos) deslizam na horizontal em vez de partir a linha.

## 2026-12-17 — v2.4.1 · Área de Cliente com comportamento de app no telemóvel (fase 1)

- v2.4.1 · Abaixo de 860px a Área de Cliente deixa o menu lateral e o hambúrguer: barra de separadores fixa em baixo (`cp_ac_render_tabbar()`) com Início + 3 ferramentas ligadas na empresa (prioridade em `cp_ac_calc_tabs()`: Pagamentos, Documentos em Falta, Mensagens, Documentos, Conta Corrente…) + "Mais", com contagem do que está por tratar.
- Ecrã "Mais" (`?vista=mais`, `cp_ac_vista_mais()`): as restantes ferramentas, trocar de empresa, notificações, modo escuro, instalar app e Sair. Os botões reencaminham o toque para os do topo (`assets/js/ac-app.js`), por isso push.js, o tema e a instalação não mudaram.
- Topo no telemóvel: só o nome da empresa numa linha e o avatar, preso ao rolar; respeita o recorte do ecrã (`viewport-fit=cover`) e a barra do sistema acompanha o tema (`theme-color`).
- Transição suave entre ecrãs (View Transitions entre páginas; a regra `@view-transition` está inline no `<head>` porque o Chrome decide antes de ler o CSS). Sem animação para quem pede movimento reduzido.
- Toque: sem realce azul, sem zoom do iPhone ao tocar em campos, resposta ao carregar; número no ícone da app instalada (Badging API) e "puxar para atualizar" só na app instalada.
- Dashboard: o próximo prazo passa a cartão em destaque (dia/mês, quanto falta, em âmbar a 3 dias ou menos), também no computador; no telemóvel o resumo fica em mosaicos com os números grandes e o botão "+" fica dourado acima da barra.
- O Backoffice não muda (tudo fica sob `body.ac-app`, só na Área de Cliente).

## 2026-12-17 — v2.3.2 · Capturas da PWA e "Próximo prazo" no telemóvel

- v2.3.2 · Três capturas da Área de Cliente em `assets/img/pwa/` (`telemovel-1` dashboard, `telemovel-2` Pagamentos ao Estado, `computador-1` dashboard), que o manifesto já lê sozinho para a janela de instalação "rica" do Android. Tiradas no site local com um cliente e uma empresa de demonstração ("Exemplo Demonstração, Lda"), apagados a seguir. Nenhum dado de cliente real.
- Dashboard › "A sua empresa": no telemóvel, um valor comprido (ex. "Retenções na fonte (IRS/IRC) · Daqui a 4 dias") passava por cima do rótulo "Próximo prazo". O rótulo mantém a largura e o valor quebra a linha, alinhado à direita.

## 2026-12-17 — v2.3.1 · PWA: ícone maskable, manifesto mais rico, página sem ligação e aviso de instalação

- v2.3.1 · Manifesto (`cp_pwa_manifesto()` em `inc/area-cliente-push.php`): `id` igual ao `start_url` de sempre (as apps já instaladas continuam a ser a mesma), `description`, `lang`, `categories` e ícones "maskable" à parte (`assets/img/icon-maskable-192/512.png`, o "EN" com fundo azul a ocupar o quadrado todo). Antes, o Android mostrava o ícone de cantos transparentes encolhido num círculo branco.
- Atalhos ao manter o dedo no ícone (Android): Documentos, Documentos em Falta, Pagamentos ao Estado e Conta Corrente. Uma ferramenta desligada na empresa abre o dashboard, como qualquer `?vista=` inválida.
- `screenshots` para a janela de instalação "rica" do Android: entram só os PNG que existirem em `assets/img/pwa/` (`telemovel-*` = narrow, `computador-*` = wide; `cp_pwa_calc_screenshots()`, testada em `PushTest`). Ainda não há nenhum: tirar com dados de demonstração, nunca de um cliente real.
- Service worker (`assets/js/push-sw.js`): página "Sem ligação à internet" gerada no próprio SW, sem cache, só em navegações GET de `/area-de-cliente` e `/backoffice` quando a rede falha. Volta a abrir sozinha quando a ligação regressa. Site público, wp-admin, REST, formulários e ficheiros não passam por ele. `skipWaiting` + `clients.claim` para a versão nova entrar logo.
- `pwa-install.js` também regista o SW, para a página sem ligação funcionar no Safari, onde `push.js` não o regista por falta de PushManager.
- Aviso "Instale a Área de Cliente" no telemóvel (`#cp-pwa-aviso`): no Android só aparece quando o Chrome dispara `beforeinstallprompt` e o botão abre o pedido nativo; no iPhone/iPad mostra os passos do Safari. "Agora não" esconde-o 30 dias (`localStorage['cp-pwa-aviso-fechado']`). Não aparece com a app já instalada nem no computador.

## 2026-12-16 — v2.3.0 · Envios ao cliente também para contactos da ficha (Work v5.17.52)

- v2.3.0 · `POST /cp/v1/envios` aceita `contactos` (lista de emails): contactos da ficha do cliente na Work que ainda não têm conta no site. A equipa ainda não quer convidar os utilizadores. Vão no mesmo email que os utilizadores da empresa. Só emails válidos, sem repetidos, até 10 (`cp_ac_env_calc_contactos()`).
- Só a Work os manda, autenticada com a palavra-passe de aplicação. A regra "só utilizadores da empresa" continua para os `emails`.

## 2026-12-16 — v2.2.9 · Imagem de assinatura chama-se "Entre Números.png"

- v2.2.9 · A imagem de assinatura embebida nos envios ao cliente passa a chamar-se "Entre Números.png" (ou .jpg) em vez de "assinatura.png". O Gmail mostra as imagens embebidas na lista da caixa de entrada como se fossem anexos, com este nome. No email aberto, a imagem continua no fim do texto.

## 2026-12-16 — v2.2.8 · Corrigir o erro 500 nos envios com assinatura

- v2.2.8 · A v2.2.7 usava `wp_tempnam()` para gravar a imagem de assinatura num ficheiro temporário. Essa função só é carregada no wp-admin, por isso o `POST /cp/v1/envios` da Work dava erro fatal (500) e não enviava nada. Passa a usar `tempnam( get_temp_dir() )` do PHP. Se não conseguir gravar a imagem, devolve um erro legível em vez de rebentar.

## 2026-12-16 — v2.2.7 · Envios ao cliente: nome do anexo e assinatura (Work v5.17.50)

- v2.2.7 · O anexo chega ao cliente com o nome que a Work escolheu (chave do array de anexos do `wp_mail`), não com o nome do ficheiro em disco, que tem um prefixo aleatório. `cp_ac_env_calc_nome_anexo()` mantém acentos, vírgulas, parênteses e &. O nome em disco continua aleatório e passa por `sanitize_file_name()`.
- Imagem de assinatura embebida pelo `$embeds` do `wp_mail` (WP 6.9+), com Content-ID `assinatura@enumeros.pt` em vez de `cp-assinatura`, que não tinha a forma pedida pela norma. Objetivo: o Outlook mostrar a imagem no texto e não como anexo (por confirmar num envio real).

## 2026-12-16 — v2.2.6 · Imagem de assinatura nos envios ao cliente (Work v5.17.48)

- v2.2.6 · `POST /cp/v1/envios` aceita `assinatura` {nome, conteudo base64}: a imagem de assinatura de quem envia, guardada na Work (Configurações › Utilizadores). Só PNG ou JPEG até 600 KB (`cp_ac_env_calc_assinatura()`).
- Com assinatura, o email vai em HTML: o texto da Work escapado com as quebras de linha (`cp_ac_env_calc_html()`) e a imagem embebida por `cid` no fim, mais o texto simples como alternativa. A imagem segue dentro da mensagem; o FluentSMTP de produção envia o MIME do PHPMailer tal como está. Sem assinatura, tudo como antes (texto simples).
- O registo do Backoffice › Envios ao cliente não muda (guarda o texto).

## 2026-12-16 — v2.2.5 · Ponto nos milhares, como na Work

- v2.2.5 · Os valores passam a ter ponto nos milhares (1.234,56 €), como na Work, em vez do espaço do formato do browser. Na Visão financeira há uma função única (`fmtNum`) para euros, percentagens, rótulos e eixos dos gráficos e para o fôlego. A conta corrente, as faturas, os pagamentos, os recebimentos e o Backoffice › Contas passam a usar `number_format( …, ',', '.' )`.
- Resumo da Área de Cliente: as vendas do último mês publicado passam a aparecer ao cêntimo.

## 2026-12-16 — v2.2.4 · Visão financeira: cascata ao cêntimo

- v2.2.4 · Os rótulos das barras da cascata ("As contas do mês") passam a mostrar os euros ao cêntimo, como o resto da página. As marcas do eixo continuam em euros redondos.
- As colunas da cascata (mínimo 780px no total) e da ponte do dinheiro (88px cada) ficam mais largas para que valores como "−123 456,78 €" não se sobreponham. No telemóvel deslizam só dentro do cartão.

## 2026-12-16 — v2.2.3 · Visão financeira: blocos novos (Work v5.17.39)

- v2.2.3 · Desenha os campos novos do pacote da Work (WORK-198 a 201, contrato na secção 6 do BRIEF-WP.md da Work). Tudo é opcional: um pacote antigo desenha-se como antes.
- Selo "Revisto por … a …" por baixo do navegador de meses. Nos destaques, pílula ▲/▼ com a variação e mini-linha dos últimos 12 meses.
- Componente único "régua de zonas" no fôlego, no prazo de recebimento e na autonomia (esta esconde a barra antiga).
- Vendas: barras do ano com o ano anterior numa linha tracejada e legenda (as compras ficam como estavam).
- Empréstimos: barras a descer e "fica paga em …". Cartão novo "Onde está o dinheiro?", com a frase e a cascata da ponte (scroll só dentro do cartão no telemóvel).
- Estado: próximos pagamentos com data. As estimativas têm contorno tracejado, "estimativa" e "Cerca de".
- Secção nova "Como se compara com empresas como a sua": barras para cada lado da média do setor e PME Líder com ✓/✗ e "N de 8".

## 2026-12-14 — v2.2.1 · Envios ao cliente

- v2.2.1 · Novo `POST /cp/v1/envios`: a Work (Balancetes › mês › Enviar ao cliente) pede um email com assunto, texto e PDFs (balancete, DR provisória). O site envia um só email aos utilizadores da empresa escolhidos (nunca equipa nem outros endereços) com `wp_mail` — em produção pelo FluentSMTP ligado a geral@enumeros.pt, por isso fica nos Itens enviados do Outlook. Só PDF, até 6 anexos de 15 MB; um pedido repetido já enviado não volta a sair.
- Backoffice › Envios ao cliente (só leitura): todos os envios, por data, com filtro por empresa, texto, destinatários, anexos, quem aprovou e estado. Registo em `_cp_envios` na empresa (até 300), anexos em uploads com nome aleatório.

## 2026-12-10 — v2.1.0 · Versão do tema numerada

- v2.1.0 · A versão do tema passa a subir a cada commit, como na Work; aparece no fundo do menu do Backoffice.
- Backoffice › Resumo: recibos por emitir numa linha própria antes da matriz; os recebimentos saíram da matriz (site e Work).
