# contabilidade-pro — guidelines

Tema WordPress da Entre Números. **Está em produção** (enumeros.pt) desde
novembro de 2026 — o site público está aberto a visitantes anónimos.
Alterações à estrutura passam a ter tráfego real a proteger.

Este tema tem **três superfícies distintas dentro do mesmo
repositório**, e as diferenças entre elas são propositadas, não
inconsistência:

| | Site público | Área de Cliente | Backoffice |
|---|---|---|---|
| Ficheiros | `front-page.php`, `page.php`, `page-servicos.php`, `page-blog.php`, `single.php`, `header.php`, `footer.php` | `page-area-de-cliente.php` + `inc/area-cliente.php` + `inc/area-cliente-vistas.php` | `page-backoffice.php` + `inc/area-cliente-backoffice.php` |
| Público | Visitantes anónimos | Clientes autenticados (`subscriber`) | Equipa (`administrator` ou papel `equipa_en`) |
| Layout | Usa `header.php`/`footer.php`, `wp_head()`/`wp_footer()` normais | Documento HTML autónomo, sem `get_header()`/`get_footer()` | Igual à Área de Cliente |
| CSS | `assets/css/main.css`, prefixo de classes `c-` / sem prefixo | `assets/css/area-cliente.css`, prefixo `ac-` | **Partilha** `area-cliente.css` com a Área de Cliente (mesma família "app autenticada") |
| Variáveis de cor | `--c-*` (`--c-accent`, `--c-bg`, `--c-ink`, …) | `--ac-*` (`--ac-navy`, `--ac-gold`, `--ac-muted`, …) — **paleta própria**, não reutiliza as `--c-*` | Mesmas `--ac-*` da Área de Cliente |
| Tema claro/escuro | `localStorage['cp-theme']`, botão `.theme-toggle` | mesma chave `localStorage['cp-theme']`, botão `.ac-theme-toggle`, lógica em `assets/js/ac-theme-toggle.js` | Mesmo botão/ficheiro partilhado |
| Estilo de marcação | Classes CSS em `main.css` | Maioritariamente `style="..."` inline por elemento, só os padrões repetidos (`.ac-card`, `.ac-badge`, `.ac-table`, …) têm classe | Igual à Área de Cliente |

Ao editar o site público, **não "unificar" com as outras duas** sem
decisão explícita — é uma superfície com público, hierarquia visual e
ciclo de vida diferente. Área de Cliente e Backoffice já partilham CSS/JS
de propósito (ambas são "apps" autenticadas da mesma família); a ponte
deliberada entre as três é a chave de tema (`cp-theme`) e o prefixo comum
`cp_`/`cp-` nas funções e classes.

---

## Versão (desde 2026-12-10)

Cada commit sobe a linha `Version:` do `style.css` (é a que o WordPress
mostra em Aparência › Temas e a que aparece no fundo do menu do
Backoffice) e acrescenta uma entrada ao `CHANGELOG.md`, na secção do dia.
A mensagem do commit começa pela versão: `v2.1.1 · Backoffice: …`.

- **Trabalho novo** (funcionalidade que não existia): sobe o do meio e o
  último recomeça em 1 — 2.1.7 → 2.2.1.
- **Mexer no que já existe** (correção, ajuste, melhoria): sobe o último —
  2.1.7 → 2.1.8.

Na dúvida, perguntar. É a mesma regra da app Work (ficheiro `VERSAO`).

---

## Site público

- Toda a configuração editável vive no Customizer (`cp_customizer()` em
  `functions.php`) — contacto, hero, "Sobre nós". Não hardcodes textos que
  já têm campo lá; usa `cp_opt( 'chave', 'valor_por_omissão' )`.
- Cores só em `assets/css/main.css`, variáveis `--c-*` no `:root` /
  `:root[data-theme="dark"]`. Nunca cor literal fora dali.
- `page-servicos.php` gera o conteúdo a partir do array `$all_services` —
  o título/conteúdo da página no wp-admin é ignorado de propósito.
- SEO técnico vive em `inc/seo.php`, sem plugin (meta description por
  slug em `cp_seo_descricoes()`, Open Graph, canonical da página inicial,
  JSON-LD `AccountingService`, `noindex` + fora do sitemap para Área de
  Cliente/Backoffice). Página pública nova → acrescentar a descrição lá.
  Artigos do blog (`post`, escritos na Work › Redes e enviados como
  rascunho pela REST `wp/v2/posts`): post meta `cp_seo_titulo`,
  `cp_seo_descricao`, `cp_seo_palavra_chave` (registados aqui, senão a
  REST ignora-os) → `<title>`, description, OG `article`, JSON-LD
  `Article` e `FAQPage` (secção `<h2>Perguntas frequentes</h2>` com
  `<p><strong>P?</strong><br>R</p>`, mínimo 2; `cp_seo_calc_faq()`,
  testada em `SeoTest`). Mudar o formato na Work obriga a mudar o parser.
  Se algum dia se instalar Yoast/Rank Math, deixar de carregar este
  ficheiro para não duplicar tags.
- **Blog** (`inc/blog.php`, v2.8.1): lista em `/blog` = página com slug
  `blog` + `page-blog.php` (a página inicial não é estática, por isso não
  se usa "Página de artigos" em Definições › Leitura); artigo em
  `single.php` (trilho, tempo de leitura, caixa de contacto, 3
  relacionados). O cartão é um só, `template-parts/blog-card.php`, usado na
  lista, nos arquivos (`index.php`) e nos relacionados — não duplicar.
  "Blog" está no menu de reserva (`cp_fallback_menu()` em `header.php`); se
  um dia se criar um menu no wp-admin, acrescentá-lo lá.
- Tipos de letra (Fraunces, Public Sans) são alojados no tema
  (`assets/fonts/` + `assets/css/fonts.css`, handle `cp-fonts`), nunca via
  `fonts.googleapis.com` — evita pedidos ao Google antes do consentimento
  de cookies. Peso/estilo novo → acrescentar o `@font-face` lá.
- Banner de cookies = plugin Complianz (configurado no wp-admin). As cores
  da marca vêm de `assets/css/cookie-banner.css` (redefine as variáveis
  `--cmplz_*` no próprio banner, claro/escuro), não das definições de cor
  do plugin. É a única exceção à regra "cores só em main.css", porque
  também carrega na Área de Cliente/Backoffice, onde `--c-*` não existe.
- Formulário de contacto é nativo (`admin_post_cp_contact`), sem plugin.
  Mantém esse padrão (nonce + sanitização + `wp_mail`) se adicionares
  outro formulário no site público.

## Área de Cliente

- **Fonte de verdade é a app interna "Work"**, não o WordPress. O
  WordPress é uma caixa de correio de ida e volta: a Work escreve dados
  (empresas, pendentes, conta corrente, mapas de gestão, recibos) via REST
  (`/wp-json/cp/v1/...`, ver `inc/area-cliente.php`), o cliente responde
  no site, e a Work vai buscar as respostas e confirma-as — depois disso
  o WordPress apaga a sua cópia. Nunca tratar postmeta da Área de Cliente
  como dado definitivo de longo prazo.
- Autenticação dos endpoints REST é por **Application Passwords** do
  WordPress, permissão mínima por endpoint (`edit_posts`, `create_users`).
  Qualquer endpoint novo precisa de um `permission_callback` explícito —
  nunca `__return_true`.
- **Matriz de ferramentas por empresa** (`cp_ac_ferramentas()` +
  `_cp_ferramentas_ativas` no post da empresa) é o mecanismo de feature
  flag: uma ferramenta nova fica OFF em todas as empresas até ser ligada na
  Work (Portal do cliente › Ferramentas); no wp-admin é só consulta. Ao adicionar uma ferramenta
  nova, implementa sempre:
  1. entrada em `cp_ac_ferramentas()` (label, grupo, ícone);
  2. `cp_ac_vista_<chave>()` em `area-cliente-vistas.php`;
  3. gate com `cp_ac_tem_ferramenta( 'chave' )` antes de mostrar dados —
     nunca assumir que está ativa;
  4. nas ações do cliente (admin-post/REST), `cp_ac_exigir_ferramenta()` ou
     `cp_ac_pode_usar_ferramenta()`, e a chave como 5.º argumento de
     `cp_push_notificar_empresa()`.
- **Acessos por utilizador** (usermeta `cp_ferramentas_por_empresa` =
  `[ empresa_id => [chaves] ]`): a matriz da empresa é o teto e cada
  utilizador pode ficar restrito a parte dela. Empresa ausente do mapa =
  herda tudo. O que um utilizador vê é sempre empresa ∩ utilizador
  (`cp_ac_utilizador_ferramentas_ativas()`); `cp_ac_tem_ferramenta()`, os
  pushes e os emails de pagamentos já o respeitam. Quem manda é a Work
  (campo `acessos` em `POST /cp/v1/utilizadores`); o perfil no wp-admin só
  mostra. As **empresas** de uma conta da Work (`_cp_work_id`,
  `cp_ac_user_gerido_na_work()`) também só se veem no perfil; só contas
  criadas à mão no wp-admin as editam aí.
- **Convite** (`cp_ac_email_convite`, filtro `wp_new_user_notification_email`):
  os clientes criados pela Work recebem o email nativo "definir a senha" com
  o texto da Entre Números (`cp_ac_calc_texto_convite()`, testada em
  `AreaClienteTest`) — nomeia as empresas e dá o link novo (24 h). Equipa e
  administradores ficam com o email nativo. `POST /cp/v1/utilizadores/convite`
  `{work_id}` volta a enviá-lo (409 para equipa, 502 se o `wp_mail` falha).
  Guarda `_cp_convite_enviado_em` (user meta), devolvido também no
  `POST`/`GET /cp/v1/utilizadores`.
- Enquanto não há dados reais de uma ferramenta, a vista mostra **estado
  vazio honesto** (`cp_ac_vazio()`), nunca números/documentos inventados.
  Mantém esse princípio ao ligar fontes de dados reais: um erro de sync
  deve resultar em vazio, não em dado fantasma.
- `cp_empresa_ativa` (usermeta) guarda a empresa selecionada, mas é sempre
  revalidada contra `cp_ac_user_empresas()` — nunca confiar nela sem
  confirmar que o utilizador ainda tem acesso a essa empresa.
- Cores e layout em `assets/css/area-cliente.css` (partilhado com o
  Backoffice — ver secção própria abaixo), variáveis `--ac-*`. Nunca
  importar `main.css` aqui nem o contrário.
- **Notificações push** (`inc/area-cliente-push.php`): Web Push (VAPID +
  `aes128gcm`) implementado só com `ext-openssl`, **sem** nenhuma
  dependência de Composer em runtime — o deploy (`.cpanel.yml`) é uma
  cópia de ficheiros, sem `composer install`, e `vendor/` está no
  `.gitignore`. Se alguma vez for preciso trocar isto por uma biblioteca
  (ex. `minishlink/web-push`), o deploy tem de mudar primeiro (comitar
  `vendor/` ou acrescentar `composer install --no-dev` ao `.cpanel.yml`).
  Chaves VAPID vivem na opção `cp_push_vapid_keys` (geradas uma única vez,
  lazy). `/sw-push.js` e `/manifest.webmanifest` (`cp_pwa_manifesto()`) são servidos à mão em
  `template_redirect`, tratados à mão nesse hook —
  não usam `add_rewrite_rule`. O SW também mostra a página "sem ligação"
  (só navegações GET de `/area-de-cliente` e `/backoffice`, sem cache —
  nunca alargar a outras rotas nem pôr cache de páginas autenticadas). O
  `id` do manifesto é o `start_url` de sempre: mudá-lo cria outra app nos
  telemóveis de quem já a instalou. Antes de disparar uma notificação nova,
  confirma sempre `cp_ac_empresa_tem_ferramenta( $empresa_id, 'chave' )`
  primeiro — nunca notificar sobre uma ferramenta que a empresa não tem
  ligada na matriz. `cp_push_notificar_empresa()` notifica os clientes de
  uma empresa (nunca quem tem acesso ao Backoffice, mesmo com empresas
  associadas). Desde 2026-11-27 também nunca para um *browser* da equipa:
  um endpoint pertence só a quem lá subscreveu por último
  (`cp_push_libertar_endpoint_de_outros()` ao subscrever) e os endpoints
  subscritos por alguém do Backoffice são retirados dos avisos de clientes
  (`cp_push_calc_subscricoes_sem_equipa()`, testada) — antes, quem da
  equipa entrava com a conta de um cliente e aceitava as notificações
  continuava a receber os avisos desse cliente. Extratos e SAF-T não avisam quando chega um mês novo: os
  lembretes (dia 02 SAF-T, dia 05 extratos) são decididos pela Work e
  pedidos por `POST /cp/v1/lembrete` (`cp_ac_rest_lembrete()`).
  Desde 2026-12-03 `cp_push_notificar_empresa()` devolve quem recebeu
  (`cp_push_calc_resumo_entrega()`: utilizadores / recebido_por /
  dispositivos, testada) e o lembrete devolve-o à Work em `entrega`. O
  botão "Ativar/Desativar notificações" (`assets/js/push.js`) pergunta a
  `POST /cp/v1/push/estado` se o browser está subscrito *nesta conta*;
  "Ativar" num browser já subscrito por outra conta passa-o para esta.
  `cp_push_notificar_equipa()` (mesmo ficheiro) notifica a
  equipa — ver secção "Backoffice". Desde 2026-12-03 **não** manda um push
  por novidade: regista o evento (por tratar) e sai um aviso em bloco no
  máximo de hora a hora (`cp_push_equipa_enviar_resumo()`, evento agendado
  `cp_push_equipa_resumo`, texto em `cp_push_calc_resumo_equipa()`,
  testada), que abre a matriz do Resumo (`#cp-bo-matriz`). O que já saiu
  num aviso fica pelo id em `cp_push_equipa_avisados`
  (`cp_push_calc_eventos_por_avisar()`/`cp_push_calc_ids_avisados()`) — não
  pela hora, porque várias novidades chegam no mesmo segundo. Uma novidade
  fica por tratar até alguém da equipa carregar em ✓ na matriz
  (`admin_post_cp_bo_tratar`) ou, nas mensagens, responder ao cliente. É
  partilhado por toda a equipa. Os eventos anteriores a esta data contam
  como tratados; os por tratar nunca são cortados do feed
  (`cp_bo_calc_aparar_eventos()`).
- **Lembretes da equipa** (`inc/area-cliente-lembretes-equipa.php`, v2.13.1):
  só da equipa, com data e hora, criados pela Work
  (`POST /cp/v1/lembretes-equipa`, a lista completa por origem). À hora sai
  um push próprio, fora do aviso em bloco; a hora garante-se pelo WP-Cron e
  pelo pedido da Work de 5 em 5 minutos. O "Feito" volta à Work na resposta.
- **Lembretes** (`inc/area-cliente-tarefas.php`): ao contrário das outras
  ferramentas, não é "Work escreve, cliente responde" — é uma lista
  partilhada que tanto o cliente como a equipa podem escrever
  diretamente (postmeta `_cp_tarefas` no post da empresa). Escrita por
  formulário `admin-post.php` (mesmo padrão de
  `cp_ac_handle_pendente_resposta()`), nunca REST+fetch — não precisa de
  evitar reload de página. Quem pode concluir um lembrete:
  `cp_ac_tarefa_pode_concluir()` — o próprio criador, ou qualquer
  utilizador com `cp_backoffice_utilizador_tem_acesso()`. A UI
  (`cp_ac_render_tarefas()`) é partilhada entre a Área de Cliente e o
  Backoffice — ao estender esta funcionalidade, mantém os dois lados a
  chamar a mesma função em vez de duplicar markup. Na Área de Cliente não
  tem página/vista própria — gerido diretamente dentro do Dashboard
  (`cp_ac_vista_dashboard()`), de propósito: é um "to-do rápido" para
  deixar notas, não uma gestão de tarefas a sério (daí o nome na UI ser
  "Lembretes", não "Tarefas" — os nomes internos no código continuam
  `tarefa`/`tarefas` por não serem visíveis ao utilizador; só renomear
  também o código se isto um dia crescer para uma gestão de tarefas real).
- **Mensagens** (`inc/area-cliente-mensagens.php`): a única ferramenta que
  foge ao padrão "admin-post.php + reload" — a lista tem de atualizar
  sozinha, sem refresh. Por isso lê e escreve por REST (`GET`/`POST
  cp/v1/conversas` e `cp/v1/mensagens`), com `assets/js/ac-mensagens.js`
  a fazer polling (a cada 12s, pausado com `document.hidden`) e o envio
  por `fetch`, em vez do formulário clássico — nenhuma outra ferramenta
  deve copiar este padrão só porque está ali ao lado; é a exceção, não
  o novo normal. Mesma lógica de resolução de empresa anti-adulteração
  das outras ferramentas partilhadas (`cp_ac_mensagem_resolver_empresa()`,
  cópia de `cp_ac_tarefa_resolver_empresa()`).
  **Várias conversas por empresa**, cada uma com assunto — não é um fio
  único. `_cp_conversas` guarda as conversas, `_cp_mensagens` guarda
  todas as mensagens de todas as conversas da empresa (cada uma com
  `conversa_id`); nunca ler/escrever mensagens sem validar primeiro
  `cp_ac_conversa_pertence( $conversa_id, $empresa_id )` — um
  `conversa_id` vindo de um pedido nunca é de confiar sozinho. Mensagens
  anteriores a esta mudança (sem `conversa_id`) são agrupadas, lazy e
  uma única vez, numa conversa "Geral" por `cp_ac_conversas_migrar_legado()`
  — nunca escrever outra migração à parte, isto já trata disso na
  primeira leitura.
  Sem página própria na Área de Cliente (mesma razão que Lembretes) —
  vive no dropdown do utilizador (lista de conversas) e numa modal
  partilhada só, preenchida por JS a cada conversa aberta
  (`#cp-conversa-modal` — não tentar pré-renderizar todas as conversas
  em PHP). O Backoffice, por já ter o seu próprio espaço de ecrã, usa
  antes um `<select name="conversa_id">` com navegação por query-string,
  igual ao seletor de empresa ao lado — não precisa da modal.
  Lidas/por ler são por conversa (usermeta `cp_mensagens_lidas`), não por
  empresa: abrir uma conversa marca só essa como lida; o badge do avatar
  soma as não lidas de todas as conversas da empresa ativa.
- **Área de Cliente no computador (v2.14.0):** `inc/area-cliente-pc.php`,
  `area-cliente-pc.css` (classes `acp-*`, tudo em `min-width:861px`) e
  `ac-pc.js`, só carregados na Área de Cliente. Menu, topo, Início,
  Documentos em falta, Movimentos, Extratos e SAF-T, Pagamentos e Recibos
  desenham-se aqui, com os mesmos dados do telemóvel (`cp_ac_movel_dados()`).
  Ferramenta nova: entra também em `cp_ac_calc_pc_menu()`, senão não aparece
  no menu do computador.
  Respostas a pendentes: `ac-pc.js` envia uma de cada vez para
  `wp_ajax_cp_pendente_responder`, com progresso, e pede um só aviso à equipa
  no fim; o telemóvel usa o formulário de sempre. Os dois gravam por
  `cp_ac_pendente_gravar_resposta()` — não escrever `_cp_pendentes_respostas`
  por outro lado. A correspondência ficheiro ↔ linha é por regras no
  browser (nunca IA) e testa-se com `node tests/js/ac-pc.test.js`.
  Motivos sem ficheiro (`cp_ac_pendente_motivos()`: `sem_fatura`,
  `nao_reconhece`, `pessoal`), no computador e no telemóvel
  (`cp_ac_movel_pedido()`), só se mostram com `_cp_pendentes_aceita_motivos`,
  que a Work liga com `aceita_motivos` em `POST cp/v1/pendentes`. As chaves
  têm de ser iguais às de `MOTIVOS_SEM_FATURA` na Work.
- **Área de Cliente no telemóvel (v2.4.1):** abaixo de 860px tudo o que é
  "de app" vive sob `body.ac-app`. Desde a v2.6.1 o Backoffice também a
  tem, mais `ac-equipa` (bolhas invertidas, tabelas próprias em cartões por
  `nth-child`, detalhe de Contas/Recebimentos em ecrã inteiro); a barra da
  equipa é montada em `page-backoffice.php` com `cp_ac_render_tabbar_itens()`
  e os ícones vêm de `cp_ac_icone()`.
  Barra de baixo: classes `.ac-tabbar-*` (`.ac-tab` já é dos separadores por
  mês). `?vista=mais` não é ferramenta: no cliente é a Conta, na equipa o
  "Mais".
  Tabela nova na Área de Cliente: põe `ac-table-cartoes` e um papel em
  cada `<td>` (`ac-c-titulo`, `ac-c-valor`, `ac-c-meta` com `data-label`
  opcional, `ac-c-acao`, `ac-c-fim`) para ficar em cartões no telemóvel.
  Janelas novas: `.ac-modal` (+ `id-backdrop`) já ficam folha com arrastar
  e "voltar" sem código extra.
  **Peças do telemóvel (v2.11.0):** `inc/area-cliente-movel.php` e
  `area-cliente-movel.css` (classes `acm-*`), só até 860px, no cliente e no
  Backoffice (ambos com `ac-movel-novo` no body; a equipa também com
  `ac-equipa`); `ac-movel.js` é só do cliente. A escala está no topo do CSS:
  letra 12/14/15/18/24/34, cantos 12/20/999, alvos de 44px. Datas com
  `cp_ac_movel_dia()`, linhas com `cp_ac_movel_linha()`, procura com
  `cp_ac_movel_procura()`, vazio com `cp_ac_vazio()`. Não criar tamanhos novos.
  `.acm-so-movel`/`.acm-so-computador` separam o que cada largura mostra.
  Mudar o telemóvel não pode mudar o computador.
  Ferramenta nova: além do que está acima, entra em `cp_ac_hubs_mapa()`
  (Pagar, Documentos ou Empresa), senão o cliente não a encontra no
  telemóvel; se tiver contagem, em `cp_ac_movel_dados()`.
  Ecrãs próprios em `inc/area-cliente-movel-ecras.php`: "Pedidos" junta
  `documentos_em_falta`, `extratos` e `saft` (cada `?vista=` abre a mesma
  lista, com a sua ferramenta primeiro; `?pedidos=` e `?pmes=` filtram), com
  a vista de sempre ao lado em `.acm-so-computador`. Mudar um formulário de
  resposta implica mudar os dois sítios. `#cp-fat-form` e `#cp-colab-novo`
  abrem em ecrã inteiro por `:target`. Secção nova na Visão financeira:
  bloco `.acm-sec` com `<h2 data-acm-icone="…" data-acm-nota="…">` para abrir
  e fechar no telemóvel.
  **Vistas com versão própria no telemóvel (v2.12.0)**, chamadas pela vista
  de sempre, que fica só para o computador: `area-cliente-movel-pagar.php`
  (Pagamentos, Conta corrente, Calendário), `-docs.php` (Movimentos,
  Documentos, Mapas, Faturas, Lembretes, Conta), `-conversas.php` (Mensagens
  de cliente e equipa, página da empresa, Lembretes da equipa) e
  `-equipa.php` (Resumo, Recebimentos, Contas correntes, Envios, Vista
  cliente). Um campo, ação ou estado novo nestas vistas entra nos dois
  sítios. O detalhe de recebimentos e de contas é o painel do computador,
  aberto por `data-acm-abrir` (`ac-app.js`); o formulário de emitir recibos é
  só um. Na lista de conversas do cliente, `cp_ac_movel_linha_conversa()`
  (PHP) e `linhaConversaMovel()` (JS) têm de ficar iguais.
  Início e contagens: só guias dentro do prazo (o site não sabe se as
  antigas foram pagas; nunca diz "em atraso"). Funções puras em `MovelTest`.
  Capturas da PWA: `assets/img/pwa/` (cliente) e `assets/img/pwa/equipa/`
  (Backoffice), sempre com dados de demonstração.

- **Documentos** (`inc/area-cliente-documentos.php`): o upload do cliente
  segue para o ERP (Contabilidade Digital da CentralGest) **pela Work**. O
  WordPress nunca fala com a CentralGest. A Work faz polling a
  `GET cp/v1/documentos/novos` e confirma em `POST cp/v1/documentos/confirmar`.
  **Exceção ao "o WordPress apaga a sua cópia"** descrito acima: aqui a
  confirmação só grava `_cp_doc_work_recebido` no anexo e **não apaga
  nada** até haver indicação em contrário (decisão de 2026-11-12). Depois
  de recebido, apagar no site (cliente ou equipa) só cria um pedido (meta
  `_cp_doc_apagar_pedido`), que a Work lê em `/documentos/novos`
  (`apagar_pedidos`) e decide com a regra da CentralGest: só se apaga o
  que ainda está em "Documentos não classificados" na Client Connect. Se
  apagar, chama `POST cp/v1/documentos/apagar` (`work_id`, `ids`, faz
  `wp_delete_attachment`; id que já não existe conta como apagado; anexo
  de outra empresa dá erro 400) — o mesmo que usa quando a equipa apaga na
  Work. Se recusar, chama `POST cp/v1/documentos/apagar-recusado`
  (`work_id`, `itens: [{id, motivo}]`): meta `_cp_doc_apagar_recusado`, e
  no lugar do botão aparece um cadeado com o motivo. Ao
  cliente só se mostra "enviado"; o estado na CentralGest é controlado na
  Work. Só PDF/JPG/PNG (`cp_ac_documento_mimes_permitidos()`), até 10 MB
  (filtro `cp_ac_documento_max_mb`, valor ainda por avaliar) ou o limite do
  alojamento, se for menor (`cp_ac_envio_limites()`, também usado nas
  respostas a pendentes). Um anexo recusado nunca deixa a resposta gravada;
  um pedido acima do `post_max_size` (o PHP esvazia-o) volta ao formulário
  com aviso, e à Work responde 413 `cp_ficheiro_grande`.
  **Destino escolhido pelo cliente** (decisão de 2026-11-13): a Work envia
  as pastas da empresa na CentralGest (`POST cp/v1/documentos/pastas`,
  lista completa, meta `_cp_doc_pastas` = `[{id, nome, anos}]`). No upload o
  cliente escolhe a pasta, o ano e o mês. Os anos têm de existir na pasta e
  o mês não pode ser futuro (`cp_ac_documento_destino_valido()`). A escolha
  fica nas metas `_cp_doc_pasta`, `_cp_doc_ano` e `_cp_doc_mes`, e vai para
  a Work em `/documentos/novos`. **Sem pastas, o upload fica escondido**
  (formulário, modal e item do botão "+"; ver
  `cp_ac_documento_upload_disponivel()`).

- **Extratos e SAF-T** (`POST cp/v1/extratos` e `/saft`, a Work substitui
  a lista toda): estados `pendente` (formulário), `sem_dados` e, desde
  2026-11-23, `recebido` — o que a Work já tem, a partir de 2026, para o
  cliente ver o que já entregou; não aceita resposta. As vistas mostram uma
  tab por ano (`?ano=`, sem JS; `cp_ac_calc_tabs_anos()`, testada): o ano
  corrente existe sempre e abre por omissão, e cada tab conta os meses por
  enviar (`cp_ac_item_checklist_por_tratar()`).

- **Avisos de pendentes** (2026-11-25): `POST cp/v1/pendentes` só manda push
  do que vier em `notificar` (`documentos`, `movimentos`), que a Work só
  envia em ações da equipa. A importação do e-fatura corre todos os dias e
  nunca avisa o cliente; sem o campo não há push.

- **Documentos em Falta — tabs por mês** (2026-11-25): dentro de Pendentes e
  de Tratados há uma tab por mês (`?mes=AAAA-MM`, `sem` para os sem mês; sem
  JS, `cp_ac_calc_tabs_meses()`, testada). O mês vem da Work em
  `documentos[].mes`; abre o mais recente com algo por enviar. Enquanto a
  Work não mandar meses não há tabs. A lista de **Documentos** usa as mesmas
  tabs (`cp_ac_render_tabs_meses()`), pelo mês escolhido no envio, com os
  grupos por pasta dentro de cada mês; depois de enviar abre esse mês.

- **Documentos em Falta — Pendentes / Tratados** (2026-11-24): além de
  `documentos` (os por responder), `POST cp/v1/pendentes` pode trazer
  `documentos_tratados` [{id, titulo, pedido_em, mes, estado
  `enviado`|`recebido`|`tratado`}] — meta `_cp_pendentes_documentos_tratados`,
  limpa por `cp_ac_calc_documentos_tratados()` (testada). Lista à parte de
  propósito: nunca aceita resposta (o envio só valida contra
  `cp_ac_pendentes_documentos`) e uma Work antiga que não a mande deixa o
  que estava. A vista tem três filtros (`?filtro=`, sem JS,
  `cp_ac_calc_filtro_documentos()`), como Movimentos a Esclarecer
  (2026-11-27): Pendentes por omissão (só os ainda sem resposta, com o
  formulário), Tratados (os já enviados pelo cliente que a Work ainda não
  tirou dos pedidos, como "Enviado", mais `documentos_tratados`) e Todos;
  as tabs por mês só mostram os meses do filtro escolhido.
  Desde 2026-11-27 as duas listas são uma tabela
  (`cp_ac_render_tabela_documentos_falta()`): Data | NIF | Nome | Tipo
  documento | Nº documento | Valor + estado/ação. A Work manda esses campos
  (`data`, `nif`, `nome`, `tipo`, `numero`, `valor`) em cada documento,
  limpos por `cp_ac_calc_campos_documento()` (testada); sem eles (Work
  antiga ou pedido manual) a coluna Nome mostra o `titulo`.
- **Movimentos a Esclarecer** (2026-11-27): tabs por mês como Documentos em
  Falta (`cp_ac_render_tabs_meses`, o mês sai de `data`; o número da tab é
  o que falta responder) e tabela Data | Descrição | Valor | Justificação.
  Cada linha por responder tem o próprio formulário na célula Justificação
  (caixa de uma linha que cresce com o texto, cores do tema claro/escuro,
  + anexo + Enviar), sem botão "Responder" nem
  linha extra; a respondida mostra o texto, o anexo e "Respondido". A
  pergunta genérica da Work ("Podes esclarecer este movimento?") não se
  mostra; uma pergunta escrita pela equipa fica como placeholder da caixa.
  Filtro Pendentes (omissão) / Respondidos / Todos em `?filtro=`
  (`cp_ac_calc_filtro_movimentos`), com contagem em cada um; as tabs por
  mês só mostram os meses com movimentos do filtro escolhido.
  A Work não muda: continua a mandar `data` "AAAA-MM-DD".

- **Limpeza por mês pedida pela Work** (`inc/area-cliente-limpeza.php`,
  2026-11-24): `POST cp/v1/limpeza` {work_id, simular?, documentos: [ids],
  respostas: [{tipo, item_id}]} apaga ficheiros que o cliente enviou e a
  Work já recolheu, para libertar espaço. A Work decide o mês e manda a
  lista; o site só confirma que é desta empresa e que já foi recolhido
  (`cp_ac_calc_limpeza()`, testada em `LimpezaTest`): documentos com
  `_cp_doc_work_recebido`, e anexos de resposta marcados no envio
  (`_cp_resposta_tipo` + `_cp_resposta_item`, `post_parent` = empresa —
  as respostas anteriores a esta marca não são encontradas). Uma resposta
  ainda em `_cp_pendentes_respostas` nunca é apagada. Com `mes` +
  `persistentes` (`conta_corrente`, `recibos_vencimento`) também os PDFs
  que a Work publicou nesse mês, que o site encontra sozinho
  (`cp_ac_calc_limpeza_persistentes()`, testada). **Nada sai sozinho**
  (decisão de 2026-11-24): é sempre a equipa que pede na Work. **A linha
  fica, sem o ficheiro**: nos documentos só se apagam os ficheiros do disco
  e o anexo fica com `_cp_ficheiro_removido` ("ficheiro retirado" na
  lista); na conta corrente e nos recibos a entrada fica com
  `ficheiro_removido` ("PDF retirado"), que o `POST cp/v1/conta-corrente`
  mantém. Guias de pagamento ficam sempre fora. Com `simular` só conta
  (ficheiros e bytes).

- **Ficheiros sem dono** (mesmo ficheiro, 2026-11-24): `POST
  cp/v1/limpeza/orfaos` {simular?} apaga os anexos da Área de Cliente que
  já nenhuma ferramenta usa: nenhum `anexo_id` em metas `_cp_*` de uma
  `cp_empresa` (procura recursiva, `cp_ac_calc_anexos_referidos()`) nem
  `_thumbnail_id`. Só são candidatos (`cp_ac_calc_orfaos()`, testada em
  `LimpezaTest`): os marcados com `_cp_ac_ficheiro` (que
  `cp_ac_rest_guardar_ficheiro()` põe desde 2026-11-24); documentos e
  respostas cuja empresa já não existe; e, sem marca, os sem
  `post_parent` que não sejam imagem nem estejam citados num
  `post_content` (media do site ficam de fora). Um PDF da conta corrente
  substituído (`POST conta-corrente/documento`) é apagado logo, se nenhuma
  outra linha o usar.

- **Conta corrente** (`cp_ac_rest_sincronizar_conta_corrente`): as linhas
  passam por `cp_ac_cc_normalizar_linhas()`, que aceita o formato antigo
  (`id`, `documento`, `valor`, `estado`) e o que a Work envia de facto
  (`numero_documento`, `tipo` fatura/recibo/resumo, `debito`, `credito`,
  `pendente`, `por_pagar`, `ext_poc_cab_id`, `ano`). Até 2026-11-19 as linhas
  da Work eram todas descartadas por não trazerem `id`; o `id` passa a ser o
  `ext_poc_cab_id` (`#2`, `#3`… se o mesmo documento der várias linhas). O
  PDF (`/conta-corrente/documento`) aceita `linha_id` ou `ext_poc_cab_id`
  (este anexa a todas as linhas do documento).

- **Pagamentos ao Estado** (`inc/area-cliente-pagamentos.php`, WORK-022):
  a Work lê o Mapa de pagamentos da CentralGest, a equipa revê e publica
  um mês por empresa: `POST cp/v1/pagamentos` (substitui o mês, mantém o
  PDF das guias que ficam com o mesmo `id`), `POST cp/v1/pagamentos/documento`
  (PDF de cada guia, multipart) e `POST cp/v1/pagamentos/notificar`.
  **O email e o push saem daqui, não da Work** (decisão de 2026-11-17: um só
  canal; sem conta na Área de Cliente não há aviso). O email é texto simples,
  só com as guias por pagar, um por cliente (nunca com os endereços uns dos
  outros), para os utilizadores com acesso à empresa que não são equipa
  (`cp_ac_pag_destinatarios()`); sem nada por pagar não se envia. Sem a
  ferramenta `pagamentos` ligada na empresa, `/notificar` devolve 409
  `cp_ferramenta_desligada`. O primeiro cliente a abrir a vista marca o mês
  como visto (`visto_em`); a Work lê isso em `GET cp/v1/pagamentos/estado`.
  **Vista do cliente sem estado de pagamento** (pago/por pagar fica só do
  nosso lado, na Work): lista à esquerda, visor de PDF à direita (por baixo
  no telemóvel, onde cada linha vira cartão); tocar numa linha carrega a guia
  no visor (no Android abre noutro separador, como os Documentos). Botão
  **"Já paguei"** por guia (admin-post `cp_pagamento_indicar`, desfazível):
  grava `cliente_pago_em`/`cliente_pago_por`, avisa a equipa
  (`cp_push_notificar_equipa`, tipo `pagamentos`), mantém-se ao republicar,
  tira a guia do email de aviso e vai para a Work em `/estado`
  (`cliente_pagou`: `{guia_id: data}`). Cada guia pode trazer `entidade`
  (ex: a guia da Segurança Social Direta, que a Work põe no lugar da da CG,
  ou um pagamento manual): aparece com a referência na vista e no email.
  Postmeta `_cp_pagamentos` = `['meses' => ['AAAA-MM' => [...]]]`. Funções
  puras `cp_ac_pag_*` testadas em `tests/Unit/PagamentosTest.php`.

## Backoffice

- **Âmbito desta fase, de propósito limitado**: central de notificações
  + atalhos para o `wp-admin`. Não tem (ainda) nenhum ecrã de gestão
  próprio — confirmar/editar continua só em `wp-admin`. Não acrescentar
  ações novas aqui sem decisão explícita de alargar o âmbito.
- **Acesso**: capacidade `cp_backoffice`, concedida ao papel `equipa_en`
  (criado uma vez em `cp_backoffice_registar_papel_equipa()`, hooks
  `after_switch_theme` e `init` — idempotente). Administradores têm acesso
  automático via `manage_options`. As contas da equipa são criadas na Work
  (Utilizadores, tipo "Equipa"), que envia `tipo: "equipa"` em
  `POST /cp/v1/utilizadores` → papel `equipa_en`, sem `cp_empresas`.
  `tipo` omitido mantém o comportamento antigo; o papel, o nome e o email
  de um administrador nunca são alterados por esse endpoint. Com
  `tipo: "equipa"` e um email que já tem conta (sem `_cp_work_id`), a
  conta é aproveitada e ligada ao `work_id` (`conta_existente: true`,
  sem email de senha); para clientes isso continua a ser 409. Também se pode
  escolher o papel à mão em wp-admin → Utilizadores → Editar.
  `cp_backoffice_utilizador_tem_acesso( $user_id )` é o gate único; usa-o
  em qualquer sítio novo que precise de distinguir equipa de clientes.
- **Resumo (página inicial, SITE-009)**: `inc/area-cliente-backoffice-resumo.php`.
  Só leitura do que já vive no WP — documentos por recolher, conversas cuja
  última mensagem é do cliente, respostas a pendentes por confirmar,
  lembretes em aberto, recibos por emitir (recebimentos novos/não emitidos
  de `cp_recebimentos`, com valor, o mais antigo e quantos já estão pedidos
  à Work — `cp_rec_calc_por_emitir()`; não é cartão: é uma linha própria
  antes da matriz, `cp_bo_render_recibos_linha()`, vermelha/âmbar/verde,
  sempre visível, que abre `?vista=recebimentos`; por isso os eventos
  `recebimentos` ficam fora da matriz e de `GET /cp/v1/por-tratar` —
  `cp_bo_calc_fora_da_matriz()`; o aviso push continua a incluí-los),
  pedidos sem resposta (documentos em falta e
  movimentos, só nas empresas com essa ferramenta ligada) e contas no site.
  Abre com a **matriz partilhada com a Work** (`#cp-bo-matriz`, a mesma de
  Portal do cliente › Pendentes na Work): por cliente, "Por tratar" (o feed
  de eventos por tratar, por área) e os 12 meses de pendentes D/B que a
  Work envia em `POST /cp/v1/matriz` (opção `cp_matriz_pendentes`,
  `cp_bo_calc_normalizar_matriz()`). A Work lê o por tratar em
  `GET /cp/v1/por-tratar` e o ✓ dela chega por `POST /cp/v1/por-tratar/tratar`.
  O "por tratar" vive aqui; os pendentes vivem na Work. Cores dos
  quadrados: `cp_bo_calc_estado_pendente()`, a mesma regra da Work. Ver
  também "Notificações push"; desde 2026-12-03 não há feed à parte (saíram a
  vista `notificacoes` e a "Atividade recente": a matriz substitui-as). As tarefas internas ficam na Work e nunca entram aqui. Os
  cálculos são as funções `cp_bo_calc_*` (puras, testadas em
  `tests/Unit/BackofficeResumoTest.php`). Vistas (`?vista=`): Resumo (omissão),
  `empresa` (Lembretes + Mensagens; também quando há `empresa_id`),
  `recebimentos`, `contas` e `cliente`.
  Dados novos que isto guarda: `_cp_ultimo_acesso` (user meta, hook
  `wp_login`) e a opção `cp_work_ultima_recolha` (gravada em
  `GET /documentos/novos`). Os eventos ganharam `tipo` (último argumento de
  `cp_push_notificar_equipa()`); nos antigos é deduzido do título. Regras:
  estados vazios com texto, nunca zeros; cinco cards numa linha no
  computador e em 2 colunas no telemóvel, visíveis sem scroll.
- **Equipa sem empresas vai direta ao Backoffice**: quem tem acesso ao
  Backoffice e não tem `cp_empresas` é levado para `/backoffice` ao
  iniciar sessão (`login_redirect`) e ao abrir `/area-de-cliente`
  (`template_redirect`) — `cp_backoffice_e_destino_do_utilizador()`. Um
  administrador que pediu o `wp-admin` continua a ir para lá; quem da
  equipa também é cliente (tem empresas) segue o fluxo normal.
- **Vista cliente** (pré-visualização só de leitura): entrada "Vista cliente"
  no menu do Backoffice (`?vista=cliente`, `cp_bo_render_vista_cliente()`):
  escolhe-se a empresa e abre `/area-de-cliente/?cp_ver_empresa=ID` (nonce
  `cp_ver_empresa_<ID>`, só equipa). Grava o cookie de sessão
  `cp_bo_ver_empresa` (não usermeta — nunca afeta REST da Work nem outros
  browsers) e, só ao desenhar `/area-de-cliente` (`template_redirect`
  prioridade 1, `cp_bo_tratar_pre_visualizacao()`), `cp_ac_user_empresas()`
  e `cp_ac_empresa_ativa()` do próprio utilizador devolvem essa empresa e
  `cp_ac_tem_ferramenta()` devolve true para **todas** as ferramentas que
  existem (a equipa vê tudo, mesmo o que o cliente não vê), exceto com "Só
  o que o cliente vê" ligado na faixa (`?cp_ver_so=1|0`, cookie
  `cp_bo_ver_so`, `cp_bo_ferramentas_do_cliente()`). No menu, as que
  estão ativas para pelo menos um utilizador-cliente ativo da empresa
  (empresa ∩ acessos, sem equipa nem contas `_cp_inativo`) levam um ✓
  (`cp_bo_marca_ferramenta()`); Lembretes e Mensagens, sem entrada no menu,
  vêm na faixa dourada do topo, com "Trocar de cliente" e "Voltar ao
  Backoffice" (`?cp_sair_ver=1|resumo`, apaga o cookie); o login também o
  apaga. Só leitura garantido no browser (submits bloqueados,
  `ac-mensagens.js` não faz POST — nem marca lidas, botões de
  push/instalar escondidos); não é fronteira de segurança, a equipa já pode
  agir em qualquer empresa. Funções puras `cp_bo_calc_empresa_pre_visualizacao()`
  e `cp_bo_calc_ferramentas_ativas_clientes()` testadas em `BackofficeTest`.
- **Matriz de ferramentas só de leitura no wp-admin** (SITE-002): a Work é
  a única dona (cada `POST /cp/v1/empresas` com `ferramentas` substitui a
  lista). `cp_ac_render_matriz_page()` só mostra ✓/— com uma nota a dizer
  que se gere na Work; não há formulário nem tratamento de POST. Não voltar a
  pôr edição aqui.
- **Conta desativada pela Work** (SITE-001): `POST /cp/v1/utilizadores`
  aceita `ativo` (bool, opcional). `false` grava `_cp_inativo`, termina as
  sessões e bloqueia o login (`wp_authenticate_user`) e a reposição de senha
  (`allow_password_reset`); `true` apaga a marca. Nunca em administradores;
  nada é apagado. Decisão pura em `cp_ac_calc_conta_bloqueada()` (testada).
- **Email de pendentes pedido pela Work** (WORK-032/033): `POST
  /cp/v1/pendentes/email` {work_id, assunto, corpo, emails?} — o site envia
  o texto (já revisto na Work) com `wp_mail` e manda um push à empresa.
  Destinatários: `cp_ac_pend_destinatarios()` (utilizadores da empresa com
  Documentos em Falta ou Movimentos a Esclarecer, nunca equipa); com
  `emails`, só a interseção (`cp_ac_calc_filtrar_destinatarios()`,
  testada). Nunca automático: só quando alguém carrega na Work.
- **Envios ao cliente** (`inc/area-cliente-envios.php`, 2026-12-14, terceira
  exceção deliberada — pedida pelo utilizador: o registo dos envios tem de
  estar no Backoffice): a Work prepara nos Balancetes e a equipa aprova lá;
  `POST /cp/v1/envios` {work_id, work_envio_id, ano, mes, assunto, corpo,
  emails, anexos: [{nome, conteudo base64}], preparado_por, aprovado_por}.
  Um só `wp_mail` para todos os escolhidos (o FluentSMTP de produção envia
  pela caixa Microsoft 365 geral@enumeros.pt, e o Graph guarda a cópia nos
  Itens enviados — é esse o "registo no Outlook"; não trocar o envio por
  outro canal sem manter isto). Destinatários só da empresa e nunca equipa
  (`cp_ac_env_destinatarios()` + `cp_ac_calc_filtrar_destinatarios()`).
  Anexos só PDF (`cp_ac_env_calc_anexos()`), gravados com `wp_upload_bits`
  e nome aleatório (não são anexos da media library: a limpeza de órfãos
  não lhes toca). Registo em `_cp_envios` (`cp_ac_env_calc_juntar()`, até
  300); o mesmo `work_envio_id` já enviado devolve o registo sem reenviar
  (`cp_ac_env_calc_ja_enviado()`). Vista `?vista=envios`
  (`cp_bo_env_render_vista()`), só leitura, filtro por empresa. Funções
  puras em `tests/Unit/EnviosTest.php`. v2.2.6: `assinatura` opcional
  (imagem PNG/JPEG de quem envia) → email em HTML com a imagem embebida
  por `cid` (`phpmailer_init` só durante esse `wp_mail`) e AltBody em texto;
  o corpo vem sempre escapado (`cp_ac_env_calc_html()`), nunca HTML da Work.
  v2.3.0: `contactos` opcional — emails da ficha do cliente na Work, sem
  conta no site, juntos aos `emails` (`cp_ac_env_calc_contactos()`, até 10).
- **Clientes nunca vão parar ao `wp-admin`**: quem não é da equipa (sem
  `cp_backoffice` nem `manage_options`) é levado para `/area-de-cliente`
  ao iniciar sessão (`cp_ac_login_redirect`, `login_redirect` prioridade
  30 — também depois de definir a senha pelo convite) e se abrir qualquer
  página do `wp-admin` (`cp_ac_fechar_wp_admin_a_clientes`, `admin_init`).
  `admin-post.php`, AJAX, cron e REST ficam livres. Decisão pura em
  `cp_ac_calc_destino_login()` (testada): um pedido para outra página do
  site é respeitado.
- **Feed de eventos**: `cp_backoffice_registar_evento()`/
  `cp_backoffice_listar_eventos()` (`inc/area-cliente-backoffice.php`)
  guardam na opção `cp_eventos_staff` (array, mais recente primeiro,
  cortado a 100 — mesma escala/padrão das listas da Área de Cliente,
  não precisa de tabela nova). Nunca escrever diretamente nessa opção —
  passa sempre por `cp_push_notificar_equipa()`, que regista o evento
  **e** envia o push num só sítio, para os dois nunca ficarem
  dessincronizados.
- Precisa de uma página WordPress com slug `backoffice` (mesmo padrão
  de `/servicos`/`/area-de-cliente` descrito no `README.md` do tema) —
  não existe por omissão, tem de ser criada em wp-admin.
- Antes de ligar um gatilho novo (ex.: quando o ecrã Documentos tiver
  upload real), repete exatamente o padrão já usado em
  `cp_ac_handle_pendente_resposta()`: só chamar
  `cp_push_notificar_equipa()` depois de o dado estar mesmo gravado.
- **Excecão deliberada ao "não tem ecrã de gestão próprio"**: as secções
  "Lembretes" e "Mensagens" do Backoffice são gestão a sério (criar/
  concluir lembretes, trocar mensagens, de qualquer empresa), decidido
  explicitamente porque é o mesmo mecanismo partilhado com a Área de
  Cliente (`cp_ac_render_tarefas()`/`cp_ac_render_mensagens()`, ver
  secção "Área de Cliente" acima), não um ecrã novo construído do zero.
  Partilham o mesmo seletor de empresa (`$bo_empresa_id`) — uma escolha
  só, não uma por secção (no telemóvel são dois separadores da página da
  empresa, e sem empresa escolhida vêem-se os lembretes de todas). Não tratar isto como precedente para
  adicionar outra gestão aqui sem decisão igualmente explícita.
- **Recebimentos (segunda exceção deliberada, decidida a 2026-11-19 — WORK-175
  fase 2)**: `inc/area-cliente-recebimentos.php`, vista `?vista=recebimentos`.
  A Work envia uma vez por dia as entradas no banco da EN ainda sem recibo, com
  o cliente e as faturas sugeridos (`POST cp/v1/recebimentos`: `recebimentos`,
  `emitidos`, `ignorados`; fundido por `cp_rec_calc_fundir()`, opção
  `cp_recebimentos`). Novos → `cp_push_notificar_equipa()` (tipo
  `recebimentos`; mais de 3 de uma vez → um só aviso). A equipa pode mudar o
  cliente e as faturas (as faturas vêm da conta corrente da empresa já
  sincronizada, linhas com `por_pagar`, mais a sugestão da Work quando é a
  mesma empresa) e pede "Emitir recibo" (admin-post `cp_recebimento`, nonce
  `cp_recebimento`, ações pedir/cancelar/ignorar/repor; só equipa). O WP só
  guarda o pedido: a Work lê `GET cp/v1/recebimentos/pedidos` em cada ronda
  (15 min), volta a confirmar tudo na CentralGest, emite e responde em
  `POST cp/v1/recebimentos/resultado` (emitido/erro; erro avisa a equipa). O
  cliente não é avisado — o recibo aparece na conta corrente. Ecrã: os por
  tratar em lista à esquerda e o painel do escolhido à direita (como Mais ›
  Recibos na Work); o escolhido fica em `#rec-<id>`, que é também para onde o
  servidor volta quando um pedido tem erros. Listas de empresas para a
  equipa: rótulo `cp_ac_empresa_label()` = número de cliente da Work
  (`_cp_codigo`, ex. "002") + nome, nunca o `_cp_work_id`; ordem por esse
  número com `cp_ac_ordenar_empresas()`. Funções puras
  `cp_rec_calc_*` em `tests/Unit/RecebimentosTest.php`.
- **Contas correntes (`?vista=contas`, `inc/area-cliente-backoffice-contas.php`)**:
  só leitura. Lista das empresas (por número de cliente) com saldo e faturas
  em dívida à esquerda; a conta corrente da escolhida à direita (os mesmos
  dados que o cliente vê: `_cp_conta_corrente`, mais `_cp_conta_corrente_em`
  gravado pelo `POST cp/v1/conta-corrente`). Procura e filtro "só em dívida"
  no browser. Atualizar é sempre na Work. `cp_bocc_calc_item()` testada em
  `tests/Unit/ContasCorrentesTest.php`.

- **Pedir faturas** (`inc/area-cliente-faturas.php`, ferramenta
  `pedir_faturas`, 2026-11-23): o cliente pede à Entre Números que emita uma
  fatura (a quem, o quê, por quanto). Só recolha de dados; a equipa emite na
  CentralGest e a Work devolve o estado. A Work envia o catálogo
  (`POST cp/v1/faturas/catalogo`: artigos e clientes da empresa na CG,
  substitui tudo, meta `_cp_fat_catalogo`); o cliente escolhe da lista ou
  escreve (cliente novo, artigo "Outro"). Um cliente ou artigo escolhido da
  lista vem sempre do catálogo, nunca do que o browser manda
  (`cp_ac_fat_validar_pedido()`). Pedido por admin-post `cp_fatura_pedir`
  (com erros, o formulário volta preenchido via transient de 2 min) e push à
  equipa. A Work vai buscar em `GET cp/v1/faturas/pedidos/novos` e confirma em
  `/confirmar` (passa a "Em preparação"); depois `POST /faturas/pedidos/estado`
  (`emitida` com número e data, `recusada` com motivo, `recebido` para
  reabrir; push ao cliente) e `/documento` (PDF, multipart). **Outra exceção
  ao "o WordPress apaga a sua cópia"**: os pedidos ficam em `_cp_fat_pedidos`
  (até 200, só se cortam tratados) porque o cliente acompanha o estado. O
  cliente só cancela antes de a Work receber. O cliente não indica o IVA
  (decisão de 2026-11-23): as linhas são {artigo, descricao, quantidade,
  preco} e os totais só `total`; a taxa decide-se ao emitir. No seletor de
  cliente, vazio = por escolher (erro) e `CP_AC_FAT_NOVO` = cliente novo.
  Funções puras `cp_ac_fat_*` em `tests/Unit/FaturasTest.php`.
- **Colaboradores** (`inc/area-cliente-colaboradores.php`, ferramenta
  `colaboradores`, 2026-11-28): o cliente consulta os colaboradores da
  empresa e pode pedir um novo. A Work envia a lista lida da CentralGest
  (`POST cp/v1/colaboradores`, substitui tudo, meta `_cp_colaboradores`:
  número, nome, categoria, NIF, email, localidade, ativo). O pedido de novo
  colaborador (nome obrigatório; NIF e email validados se preenchidos;
  categoria, localidade, observações) vai por admin-post
  `cp_colaborador_novo`, com push à equipa. Mesmo circuito de Pedir faturas:
  `GET cp/v1/colaboradores/pedidos/novos`, `/confirmar` ("Em análise") e
  `/estado` (`registado`, `recusado` com motivo, `recebido` para reabrir;
  push ao cliente). Os pedidos ficam em `_cp_colaboradores_pedidos` (até
  200, só se cortam tratados); o cliente só cancela antes de a Work receber.
  Funções puras `cp_ac_colab_*` em `tests/Unit/ColaboradoresTest.php`.

## Convenções gerais (nas três superfícies)

- Prefixo de função: `cp_` no geral, `cp_ac_` para tudo da Área de
  Cliente. Segue isto em código novo.
- Todo o texto visível passa por `__()`/`_e()`/`esc_html__()` com o
  domínio `contabilidade-pro` — o site é só em português, mas o domínio
  fica pronto para i18n.
- Nunca imprimir `$_GET`/`$_POST` sem `sanitize_*`/`absint`/`esc_*`
  primeiro. Todas as mutações (formulários, REST POST) exigem nonce ou
  Application Password — sem excepção, mesmo em endpoints "internos".
- `esc_url()` em todos os `href`/`action`, `esc_attr()` em todos os
  atributos, `esc_html()` em todo o texto escapado — o código existente é
  consistente nisto; não introduzir excepções.
- **Mobile (Área de Cliente/Backoffice)**: abaixo de 860px (ver media
  query em `assets/css/area-cliente.css`) o menu lateral (`#ac-sidebar`)
  vira painel deslizante, aberto pelo botão `#ac-sidebar-toggle`
  (`assets/js/ac-mobile-nav.js`) — qualquer página nova com este app
  shell precisa dos três elementos (`#ac-sidebar`, `#ac-sidebar-toggle`,
  `#ac-sidebar-backdrop`) para o menu funcionar em telemóvel. Grelhas de
  cartões usam sempre `repeat(auto-fit,minmax(...))`, nunca
  `repeat(<número fixo>,...)` — um número fixo de colunas não cabe num
  ecrã estreito e causa scroll horizontal (era o bug do Dashboard antes
  desta correção). O botão "+" (`.ac-fab-wrap`, só no telemóvel e
  fixo) obriga a espaço no fundo: `body:has(.ac-fab-wrap) .ac-content`
  tem `padding-bottom` próprio — não o tirar ao mexer no padding do
  `.ac-content`. Alturas de ecrã inteiro usam `100dvh` (com `100vh` antes,
  como recurso), para não ficarem atrás da barra do browser no telemóvel.

## Testes automáticos

Ver [tests/README.md](tests/README.md) para como correr. Resumo: PHPUnit
+ Brain Monkey para lógica pura (sem base de dados), com o caminho
preparado para adicionar testes de integração (`wp-env` + base de dados
real) mais tarde, quando o site se aproximar de produção — nessa altura
vale sobretudo testar os endpoints REST de ponta a ponta (autenticação,
upsert de empresa/utilizador, matriz de ferramentas) e o fluxo de
pendentes (resposta do cliente → confirmação da Work).
