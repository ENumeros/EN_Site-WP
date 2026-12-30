<?php
/**
 * Telemóvel: conversas (cliente e equipa) e página da empresa/Lembretes da
 * equipa. Só até 860px; no computador continuam as vistas de sempre.
 *
 * Enviar, arquivar, apagar e marcar como lida passam pelos mesmos pedidos
 * REST (ac-mensagens.js) e os lembretes pelo mesmo admin-post.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Cálculos ───────────────────────────────────────────────────────────────

/** Pura (testada): "agora", "há 12 min", "há 2 h" ou "ontem"; '' se for mais antigo. Datas Y-m-d H:i:s no fuso do site. */
function cp_ac_calc_quando( $data, $agora ) {
	if ( ! $data ) return ''; // strtotime( ' UTC' ) seria a hora atual
	$t = strtotime( $data . ' UTC' );
	$a = strtotime( $agora . ' UTC' );
	if ( ! $t || ! $a ) return '';
	if ( gmdate( 'Y-m-d', $t ) === gmdate( 'Y-m-d', $a - 86400 ) ) return __( 'ontem', 'contabilidade-pro' );
	if ( gmdate( 'Y-m-d', $t ) < gmdate( 'Y-m-d', $a ) ) return '';
	$min = (int) floor( ( $a - $t ) / 60 );
	if ( $min < 1 ) return __( 'agora', 'contabilidade-pro' );
	return $min < 60 ? sprintf( __( 'há %d min', 'contabilidade-pro' ), $min ) : sprintf( __( 'há %d h', 'contabilidade-pro' ), floor( $min / 60 ) );
}

function cp_ac_movel_quando( $data ) {
	$q = cp_ac_calc_quando( $data, current_time( 'mysql' ) );
	return '' !== $q ? $q : cp_ac_movel_dia( $data );
}

/**
 * Pura (testada): conversas ativas em que a última palavra foi da equipa (ou
 * ainda sem mensagens), da mais recente para a mais antiga.
 * $por_empresa: [ id => [ 'nome', 'conversas' (raw), 'mensagens' ] ]; $espera:
 * ids das que estão à espera de resposta. → [ lista até $limite, total ]
 */
function cp_ac_calc_conversas_respondidas( array $por_empresa, array $espera, $limite = 30 ) {
	$lista = [];
	foreach ( $por_empresa as $empresa_id => $e ) {
		$ultima = [];
		foreach ( $e['mensagens'] as $m ) {
			$c = $m['conversa_id'] ?? '';
			if ( ! isset( $ultima[ $c ] ) || $m['enviado_em'] > $ultima[ $c ] ) $ultima[ $c ] = $m['enviado_em'];
		}
		foreach ( $e['conversas'] as $c ) {
			if ( ! empty( $c['arquivada'] ) || in_array( $c['id'], $espera, true ) ) continue;
			$lista[] = [ 'id' => $c['id'], 'assunto' => $c['assunto'], 'em' => $ultima[ $c['id'] ] ?? $c['criado_em'], 'empresa_id' => $empresa_id, 'empresa' => $e['nome'] ];
		}
	}
	usort( $lista, function ( $a, $b ) { return strcmp( $b['em'], $a['em'] ); } );
	return [ array_slice( $lista, 0, $limite ), count( $lista ) ];
}

/** Pura (testada): lembretes em aberto por empresa; primeiro a empresa com o mais recente. */
function cp_ac_calc_lembretes_por_empresa( array $por_empresa ) {
	$saida = [];
	foreach ( $por_empresa as $id => $tarefas ) {
		$abertos = array_values( array_filter( $tarefas, function ( $t ) { return empty( $t['concluido'] ); } ) );
		if ( ! $abertos ) continue;
		usort( $abertos, function ( $a, $b ) { return strcmp( $b['criado_em'], $a['criado_em'] ); } );
		$saida[ $id ] = $abertos;
	}
	uasort( $saida, function ( $a, $b ) { return strcmp( $b[0]['criado_em'], $a[0]['criado_em'] ); } );
	return $saida;
}

/** Pura (testada): separador com que a página da empresa abre, quando o endereço não traz âncora. */
function cp_ac_calc_aba_empresa( array $get ) {
	if ( ! empty( $get['conversa_id'] ) ) return 'mensagens';
	$aviso = (string) ( $get['cp_sucesso'] ?? $get['cp_erro'] ?? '' ); // depois de criar, concluir ou apagar um lembrete
	return isset( $get['cp_lembretes'] ) || 0 === strpos( $aviso, 'tarefa' ) || 'lembretes' === ( $get['de'] ?? '' ) ? 'lembretes' : 'mensagens';
}

// ─── Peças ──────────────────────────────────────────────────────────────────

/** Fuso do site em segundos, para ac-mensagens.js saber que dia é "hoje". */
function cp_ac_movel_fuso() {
	return (int) round( (float) get_option( 'gmt_offset' ) * 3600 );
}

/** Três pontos de uma conversa. Sem $conversa_id é ac-mensagens.js que o preenche ao abrir. */
function cp_ac_movel_conversa_menu( $conversa_id = '', $arquivada = false, $pode_apagar = false, $url_empresa = '' ) {
	?>
	<details class="acm-menu acm-so-movel" data-acm-menu>
		<summary aria-label="<?php esc_attr_e( 'Opções da conversa', 'contabilidade-pro' ); ?>"><?php echo cp_ac_svg( '<circle cx="12" cy="5" r="1.4"></circle><circle cx="12" cy="12" r="1.4"></circle><circle cx="12" cy="19" r="1.4"></circle>', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
		<div class="acm-menu-lista">
			<?php if ( $url_empresa ) : ?><a class="acm-menu-item" href="<?php echo esc_url( $url_empresa ); ?>"><?php esc_html_e( 'Ver a empresa', 'contabilidade-pro' ); ?></a><?php endif; ?>
			<button type="button" data-cp-conversa-arquivar data-conversa-id="<?php echo esc_attr( $conversa_id ); ?>" data-arquivar="<?php echo $arquivada ? '0' : '1'; ?>"><?php echo $arquivada ? esc_html__( 'Repor nas ativas', 'contabilidade-pro' ) : esc_html__( 'Arquivar conversa', 'contabilidade-pro' ); ?></button>
			<button type="button" class="is-perigo" data-cp-conversa-apagar data-conversa-id="<?php echo esc_attr( $conversa_id ); ?>"<?php echo $pode_apagar ? '' : ' hidden'; ?>><?php esc_html_e( 'Apagar conversa', 'contabilidade-pro' ); ?></button>
		</div>
	</details>
	<?php
}

/** Botão que abre um formulário logo por baixo (fecha-se em $html). */
function cp_ac_movel_novo_abre( $rotulo, $aberto = false ) {
	?>
	<details class="acm-novo-abre"<?php echo $aberto ? ' open' : ''; ?>>
		<summary class="ac-btn acm-botao"><span><?php echo esc_html( $rotulo ); ?></span><span><?php esc_html_e( 'Cancelar', 'contabilidade-pro' ); ?></span></summary>
	<?php
}

/** Opções de empresas; $url( id ) devolve o valor de cada uma. */
function cp_ac_movel_opcoes_empresas( $url ) {
	static $empresas = null;
	if ( null === $empresas ) $empresas = cp_ac_ordenar_empresas( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'post_status' => 'publish' ] ) );
	foreach ( $empresas as $e ) echo '<option value="' . esc_attr( $url( $e->ID ) ) . '">' . esc_html( cp_ac_empresa_label( $e->ID ) ) . '</option>';
}

// ─── Cliente: lista de conversas ────────────────────────────────────────────

/** Uma conversa na lista do cliente; igual a linhaConversaMovel() em ac-mensagens.js. */
function cp_ac_movel_linha_conversa( $c ) {
	?>
	<button type="button" class="acm-linha ac-conversa-row-click" data-conversa-id="<?php echo esc_attr( $c['id'] ); ?>" data-assunto="<?php echo esc_attr( $c['assunto'] ); ?>">
		<span class="acm-icone<?php echo $c['por_ler'] ? ' is-ambar' : ''; ?>"><?php echo cp_ac_svg( cp_ac_icone( 'mensagem' ), 21 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="acm-texto acm-conversa-texto"><b><?php echo esc_html( $c['assunto'] ); ?></b><span><?php echo esc_html( $c['ultima_mensagem'] ); ?></span></span>
		<span class="acm-fim acm-quando"><span><?php echo esc_html( cp_ac_movel_quando( $c['ultima_mensagem_em'] ) ); ?></span><?php if ( $c['por_ler'] ) : ?><span class="ac-conversa-badge"><?php echo (int) $c['por_ler']; ?></span><?php endif; ?></span>
	</button>
	<?php
}

function cp_ac_movel_conversas( array $conversas ) {
	?>
	<div class="acm-ecra acm-so-movel" data-acm-fuso="<?php echo esc_attr( cp_ac_movel_fuso() ); ?>">
		<div class="ac-bo-filtros">
			<button type="button" class="ac-bo-chip is-on" aria-pressed="true" data-cp-conversas-filtro="ativas"><?php esc_html_e( 'Ativas', 'contabilidade-pro' ); ?></button>
			<button type="button" class="ac-bo-chip" aria-pressed="false" data-cp-conversas-filtro="arquivadas"><?php esc_html_e( 'Arquivadas', 'contabilidade-pro' ); ?></button>
		</div>
		<div class="ac-card acm-cartao" id="acm-conversas-lista"<?php echo $conversas ? '' : ' hidden'; ?>><?php foreach ( $conversas as $c ) cp_ac_movel_linha_conversa( $c ); ?></div>
		<div data-acm-vazio="ativas"<?php echo $conversas ? ' hidden' : ''; ?>><?php cp_ac_vazio( __( 'Ainda não há conversas', 'contabilidade-pro' ), __( 'Escreva-nos quando precisar.', 'contabilidade-pro' ) ); ?></div>
		<div data-acm-vazio="arquivadas" hidden><?php cp_ac_vazio( __( 'Sem conversas arquivadas', 'contabilidade-pro' ) ); ?></div>
	</div>
	<?php
}

// ─── Equipa: Mensagens ──────────────────────────────────────────────────────

/** Com uma conversa aberta, o telemóvel mostra só a conversa (mesmas regras da Área de Cliente). */
function cp_ac_movel_body_class_conversa( $classes ) {
	if ( ! is_page( 'backoffice' ) || ! cp_backoffice_utilizador_tem_acesso() ) return $classes;
	$empresa  = isset( $_GET['empresa_id'] ) ? absint( $_GET['empresa_id'] ) : 0;
	$conversa = isset( $_GET['conversa_id'] ) ? sanitize_text_field( wp_unslash( $_GET['conversa_id'] ) ) : '';
	if ( cp_ac_movel_bo_conversa_aberta( $empresa, $conversa ) ) $classes[] = 'ac-conversa-aberta';
	return $classes;
}
add_filter( 'body_class', 'cp_ac_movel_body_class_conversa' );

function cp_ac_movel_bo_conversa_aberta( $empresa_id, $conversa_id ) {
	return $empresa_id && '' !== $conversa_id && 'cp_empresa' === get_post_type( $empresa_id ) && cp_ac_conversa_pertence( $conversa_id, $empresa_id );
}

/** Linha de uma conversa nas listas da equipa. $procura: texto que a procura vê. */
function cp_ac_movel_bo_linha_conversa( $c, $detalhe, $cor = '', $procura = '', $arquivada = false ) {
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<a class="acm-linha" href="<?php echo esc_url( cp_bo_url_empresa( $c['empresa_id'], 'cp-backoffice-mensagens', [ 'conversa_id' => $c['id'] ] ) ); ?>"<?php if ( '' !== $procura ) : ?> data-procura="<?php echo esc_attr( $procura ); ?>"<?php endif; ?>>
		<span class="acm-icone <?php echo esc_attr( $cor ); ?>"><?php echo cp_ac_svg( cp_ac_icone( 'mensagem' ), 21 ); ?></span>
		<span class="acm-texto acm-conversa-texto"><b><?php echo esc_html( $c['assunto'] ); ?></b><span><?php echo esc_html( $detalhe ); ?></span></span>
		<?php if ( $arquivada ) : ?><span class="ac-badge ac-badge-blue"><?php esc_html_e( 'Arquivada', 'contabilidade-pro' ); ?></span><?php endif; ?>
		<span class="acm-seta"><?php echo cp_ac_svg( '<path d="m9 6 6 6-6 6"></path>', 18 ); ?></span>
	</a>
	<?php
	// phpcs:enable
}

/** ?vista=mensagens. $r = cp_bo_resumo(); os dados das empresas já estão em cache. */
function cp_ac_movel_bo_mensagens( $r, array $empresas ) {
	$espera = $r['conversas'];
	$dados  = [];
	foreach ( $empresas as $e ) $dados[ $e->ID ] = [ 'nome' => $e->post_title, 'conversas' => cp_ac_conversas_raw( $e->ID ), 'mensagens' => cp_ac_mensagens( $e->ID ) ];
	list( $respondidas, $total ) = cp_ac_calc_conversas_respondidas( $dados, array_column( $espera, 'id' ) );
	$grupos = [
		[ __( 'À espera de resposta', 'contabilidade-pro' ), $espera, 'is-ambar' ],
		[ __( 'Respondidas', 'contabilidade-pro' ), $respondidas, '' ],
	];
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Mensagens', 'contabilidade-pro' ); ?></h1>
		<p class="acm-sub"><?php echo esc_html( $espera ? cp_bo_plural( count( $espera ), __( '%d conversa à espera de resposta', 'contabilidade-pro' ), __( '%d conversas à espera de resposta', 'contabilidade-pro' ) ) : __( 'Nenhum cliente à espera de resposta', 'contabilidade-pro' ) ); ?></p>
		<?php cp_ac_movel_novo_abre( __( 'Nova conversa', 'contabilidade-pro' ) ); ?>
			<div class="ac-card acm-novo-corpo">
				<label for="acm-nova-empresa"><?php esc_html_e( 'Com que empresa?', 'contabilidade-pro' ); ?></label>
				<select id="acm-nova-empresa" class="acm-meses" autocomplete="off" onchange="if(this.value){window.location=this.value;}">
					<option value=""><?php esc_html_e( 'Escolha uma empresa…', 'contabilidade-pro' ); ?></option>
					<?php cp_ac_movel_opcoes_empresas( function ( $id ) { return cp_bo_url_empresa( $id, 'cp-backoffice-mensagens', [ 'nova' => 1 ] ); } ); ?>
				</select>
			</div>
		</details>
		<?php if ( ! $espera && ! $respondidas ) : ?>
			<?php cp_ac_vazio( __( 'Ainda não há conversas', 'contabilidade-pro' ), __( 'As mensagens dos clientes aparecem aqui.', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
			<?php cp_ac_movel_procura( 'acm-procura-conversa', __( 'Procurar empresa ou assunto', 'contabilidade-pro' ), '#acm-conversas-equipa' ); ?>
			<div id="acm-conversas-equipa" class="acm-grupos">
				<?php foreach ( $grupos as list( $titulo, $lista, $cor ) ) :
					if ( ! $lista ) continue;
					?>
					<section data-acm-grupo>
						<h2 class="acm-titulo"><?php echo esc_html( $titulo ); ?></h2>
						<div class="ac-card acm-cartao"><?php foreach ( $lista as $c ) cp_ac_movel_bo_linha_conversa( $c, $c['empresa'] . ' · ' . str_replace( ' ', "\u{00A0}", cp_ac_movel_quando( $c['em'] ) ), $cor, $c['assunto'] . ' ' . cp_ac_empresa_label( $c['empresa_id'] ) ); ?></div>
					</section>
				<?php endforeach; ?>
				<div data-acm-nada hidden><?php cp_ac_vazio( __( 'Nenhuma conversa encontrada', 'contabilidade-pro' ) ); ?></div>
			</div>
			<?php if ( $total > count( $respondidas ) ) : ?>
				<p class="acm-nota-lista"><?php echo esc_html( sprintf( /* translators: 1: quantas aparecem, 2: total */ __( 'Aparecem as %1$d respondidas mais recentes, de %2$d. As outras estão na página de cada empresa.', 'contabilidade-pro' ), count( $respondidas ), $total ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

/** Topo da conversa aberta: voltar, assunto, empresa e três pontos. */
function cp_ac_movel_bo_conversa_cab( $empresa_id, $conversa, $pode_apagar ) {
	?>
	<div class="acm-conversa-cab acm-so-movel" data-acm-fuso="<?php echo esc_attr( cp_ac_movel_fuso() ); ?>">
		<a href="<?php echo esc_url( add_query_arg( 'vista', 'mensagens', get_permalink() ) ); ?>" class="acm-conversa-sair" data-acm-voltar-lista aria-label="<?php esc_attr_e( 'Voltar às conversas', 'contabilidade-pro' ); ?>"><?php echo cp_ac_svg( '<path d="M15 18l-6-6 6-6"></path>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<div><h1><?php echo esc_html( $conversa['assunto'] ); ?></h1><p><?php echo esc_html( get_the_title( $empresa_id ) ); ?></p></div>
		<?php cp_ac_movel_conversa_menu( $conversa['id'], ! empty( $conversa['arquivada'] ), $pode_apagar, cp_bo_url_empresa( $empresa_id, 'cp-backoffice-mensagens' ) ); ?>
	</div>
	<?php
}

/** Separador "Mensagens" da página da empresa: iniciar e abrir conversas. */
function cp_ac_movel_bo_conversas_empresa( $empresa_id, array $conversas, $mostrar_arquivadas ) {
	$espera = array_column( cp_bo_calc_conversas_por_responder( cp_ac_conversas_raw( $empresa_id ), cp_ac_mensagens( $empresa_id ) ), 'id' );
	$url    = add_query_arg( 'cp_mostrar_arquivadas', $mostrar_arquivadas ? false : '1', remove_query_arg( [ 'conversa_id', 'nova', 'cp_sucesso', 'cp_erro', 'cp_lembretes' ] ) ) . '#cp-backoffice-mensagens';
	?>
	<div class="acm-ecra acm-so-movel">
		<?php cp_ac_movel_novo_abre( __( 'Nova conversa', 'contabilidade-pro' ), ! empty( $_GET['nova'] ) ); ?>
			<div class="ac-card acm-novo-corpo"><?php cp_ac_render_conversa_form( $empresa_id, 'cp-conversa-form-movel' ); ?></div>
		</details>
		<?php if ( $conversas ) : ?>
			<div class="ac-card acm-cartao">
				<?php foreach ( $conversas as $c ) :
					$a_espera = in_array( $c['id'], $espera, true );
					cp_ac_movel_bo_linha_conversa( [ 'empresa_id' => $empresa_id ] + $c, ( $a_espera ? __( 'À espera de resposta', 'contabilidade-pro' ) . ' · ' : '' ) . cp_ac_movel_quando( $c['ultima_mensagem_em'] ), $a_espera ? 'is-ambar' : '', '', $c['arquivada'] );
				endforeach; ?>
			</div>
		<?php else : ?>
			<?php cp_ac_vazio( $mostrar_arquivadas ? __( 'Ainda não há conversas', 'contabilidade-pro' ) : __( 'Sem conversas ativas', 'contabilidade-pro' ) ); ?>
		<?php endif; ?>
		<a class="acm-ligacao" href="<?php echo esc_url( $url ); ?>"><?php echo $mostrar_arquivadas ? esc_html__( 'Ocultar arquivadas', 'contabilidade-pro' ) : esc_html__( 'Mostrar arquivadas', 'contabilidade-pro' ); ?></a>
	</div>
	<?php
}

// ─── Equipa: página da empresa ──────────────────────────────────────────────

/** Voltar, mudar de empresa, nome e separadores (mudam por âncora; ac-mensagens.js marca o atual). */
function cp_ac_movel_bo_empresa_topo( $empresa_id, $aba ) {
	$lembretes = isset( $_GET['de'] ) && 'lembretes' === $_GET['de'];
	$extra     = $lembretes ? [ 'de' => 'lembretes' ] : [];
	$n         = [
		'mensagens' => count( cp_bo_calc_conversas_por_responder( cp_ac_conversas_raw( $empresa_id ), cp_ac_mensagens( $empresa_id ) ) ),
		'lembretes' => count( array_filter( cp_ac_tarefas( $empresa_id ), function ( $t ) { return empty( $t['concluido'] ); } ) ),
	];
	?>
	<div class="acm-ecra acm-so-movel">
		<div class="acm-topo-empresa">
			<?php cp_ac_movel_voltar( add_query_arg( 'vista', $lembretes ? 'empresa' : 'mensagens', get_permalink() ), $lembretes ? __( 'Lembretes', 'contabilidade-pro' ) : __( 'Mensagens', 'contabilidade-pro' ) ); ?>
			<select aria-label="<?php esc_attr_e( 'Mudar de empresa', 'contabilidade-pro' ); ?>" autocomplete="off" data-acm-mudar-empresa>
				<option value=""><?php esc_html_e( 'Mudar de empresa', 'contabilidade-pro' ); ?></option>
				<?php cp_ac_movel_opcoes_empresas( function ( $id ) use ( $extra ) { return add_query_arg( [ 'empresa_id' => $id ] + $extra, get_permalink() ); } ); ?>
			</select>
		</div>
		<h1><?php echo esc_html( get_the_title( $empresa_id ) ); ?></h1>
		<nav class="acm-vistas acm-so-movel" aria-label="<?php esc_attr_e( 'Empresa', 'contabilidade-pro' ); ?>" data-acm-abas>
			<?php foreach ( [ 'mensagens' => [ '#cp-backoffice-mensagens', __( 'Mensagens', 'contabilidade-pro' ) ], 'lembretes' => [ '#cp-backoffice-tarefas', __( 'Lembretes', 'contabilidade-pro' ) ] ] as $chave => list( $ancora, $rotulo ) ) : ?>
				<a href="<?php echo esc_attr( $ancora ); ?>"<?php echo $chave === $aba ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $rotulo ); ?><?php if ( $n[ $chave ] ) : ?> <b><?php echo (int) $n[ $chave ]; ?></b><?php endif; ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
}

// ─── Equipa: Lembretes ──────────────────────────────────────────────────────

/** Início dos formulários de lembretes: os mesmos campos de cp_ac_render_tarefas(). */
function cp_ac_movel_bo_lembrete_campos( $acao, $empresa_id = 0, $tarefa_id = '' ) {
	?>
	<input type="hidden" name="cp_tarefa_nonce" value="<?php echo esc_attr( wp_create_nonce( $acao ) ); ?>">
	<?php wp_referer_field(); ?>
	<input type="hidden" name="action" value="<?php echo esc_attr( $acao ); ?>">
	<?php if ( $empresa_id ) : ?><input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>"><?php endif; ?>
	<?php if ( '' !== $tarefa_id ) : ?><input type="hidden" name="tarefa_id" value="<?php echo esc_attr( $tarefa_id ); ?>"><?php endif; ?>
	<?php
}

/** Um lembrete: tocar no círculo conclui; o cesto apaga (com confirmação). */
function cp_ac_movel_bo_lembrete( $empresa_id, $t ) {
	$feito = ! empty( $t['concluido'] );
	$quem  = 'equipa' === $t['criado_por'] ? __( 'Entre Números', 'contabilidade-pro' ) : __( 'Cliente', 'contabilidade-pro' );
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<div class="acm-linha acm-lembrete<?php echo $feito ? ' is-feito' : ''; ?>">
		<?php if ( $feito ) : ?>
			<span class="acm-icone is-verde" role="img" aria-label="<?php esc_attr_e( 'Concluído', 'contabilidade-pro' ); ?>"><?php echo cp_ac_svg( '<path d="m5 13 4 4L19 7"></path>', 21 ); ?></span>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php cp_ac_movel_bo_lembrete_campos( 'cp_tarefa_concluir', $empresa_id, $t['id'] ); ?>
				<input type="hidden" name="concluido" value="1">
				<button type="submit" class="acm-concluir" aria-label="<?php echo esc_attr( sprintf( __( 'Concluir: %s', 'contabilidade-pro' ), $t['titulo'] ) ); ?>"><i></i></button>
			</form>
		<?php endif; ?>
		<span class="acm-texto"><b><?php echo esc_html( $t['titulo'] ); ?></b><span><?php echo esc_html( $quem . ' · ' . cp_ac_movel_quando( $t['criado_em'] ) ); ?></span></span>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Apagar este lembrete?', 'contabilidade-pro' ) ); ?>');">
			<?php cp_ac_movel_bo_lembrete_campos( 'cp_tarefa_apagar', $empresa_id, $t['id'] ); ?>
			<button type="submit" class="acm-apagar" aria-label="<?php echo esc_attr( sprintf( __( 'Apagar: %s', 'contabilidade-pro' ), $t['titulo'] ) ); ?>"><?php echo cp_ac_svg( '<path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12M10.5 11v5M13.5 11v5"></path>', 20 ); ?></button>
		</form>
	</div>
	<?php
	// phpcs:enable
}

/** Formulário "Novo lembrete"; sem $empresa_id pede também a empresa. */
function cp_ac_movel_bo_lembrete_novo( $empresa_id = 0 ) {
	cp_ac_movel_novo_abre( __( 'Novo lembrete', 'contabilidade-pro' ) );
	?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ac-card acm-novo-corpo">
			<?php cp_ac_movel_bo_lembrete_campos( 'cp_tarefa_criar', $empresa_id ); ?>
			<?php if ( ! $empresa_id ) : ?>
				<label for="acm-lembrete-empresa"><?php esc_html_e( 'Empresa', 'contabilidade-pro' ); ?></label>
				<select name="empresa_id" id="acm-lembrete-empresa" class="acm-meses" required>
					<option value=""><?php esc_html_e( 'Escolha uma empresa…', 'contabilidade-pro' ); ?></option>
					<?php cp_ac_movel_opcoes_empresas( 'strval' ); ?>
				</select>
			<?php endif; ?>
			<label for="acm-lembrete-titulo"><?php esc_html_e( 'Lembrete', 'contabilidade-pro' ); ?></label>
			<input type="text" name="titulo" id="acm-lembrete-titulo" class="acm-campo" required placeholder="<?php esc_attr_e( 'Ex.: enviar contrato da renda', 'contabilidade-pro' ); ?>">
			<button class="ac-btn ac-btn-primary" type="submit"><?php esc_html_e( 'Adicionar', 'contabilidade-pro' ); ?></button>
		</form>
	</details>
	<?php
}

/** Separador "Lembretes" da página da empresa. */
function cp_ac_movel_bo_lembretes_empresa( $empresa_id ) {
	$todos   = isset( $_GET['cp_lembretes'] ) && 'todos' === $_GET['cp_lembretes'];
	$tarefas = cp_ac_tarefas( $empresa_id );
	usort( $tarefas, function ( $a, $b ) {
		if ( $a['concluido'] !== $b['concluido'] ) return $a['concluido'] ? 1 : -1;
		return strcmp( $b['criado_em'], $a['criado_em'] );
	} );
	$visiveis = $todos ? $tarefas : array_filter( $tarefas, function ( $t ) { return empty( $t['concluido'] ); } );
	$base     = remove_query_arg( [ 'cp_lembretes', 'cp_sucesso', 'cp_erro', 'nova' ] );
	?>
	<div class="acm-ecra acm-so-movel">
		<?php cp_ac_movel_bo_lembrete_novo( $empresa_id ); ?>
		<?php if ( $tarefas ) : ?>
			<div class="ac-bo-filtros">
				<a class="ac-bo-chip<?php echo $todos ? '' : ' is-on'; ?>"<?php echo $todos ? '' : ' aria-current="true"'; ?> href="<?php echo esc_url( $base . '#cp-backoffice-tarefas' ); ?>"><?php esc_html_e( 'Ativos', 'contabilidade-pro' ); ?></a>
				<a class="ac-bo-chip<?php echo $todos ? ' is-on' : ''; ?>"<?php echo $todos ? ' aria-current="true"' : ''; ?> href="<?php echo esc_url( add_query_arg( 'cp_lembretes', 'todos', $base ) . '#cp-backoffice-tarefas' ); ?>"><?php esc_html_e( 'Todos', 'contabilidade-pro' ); ?></a>
			</div>
		<?php endif; ?>
		<?php if ( $visiveis ) : ?>
			<div class="ac-card acm-cartao"><?php foreach ( $visiveis as $t ) cp_ac_movel_bo_lembrete( $empresa_id, $t ); ?></div>
		<?php else : ?>
			<?php cp_ac_vazio( $tarefas ? __( 'Sem lembretes ativos', 'contabilidade-pro' ) : __( 'Ainda não há lembretes', 'contabilidade-pro' ) ); ?>
		<?php endif; ?>
	</div>
	<?php
}

/** ?vista=empresa sem empresa escolhida: os lembretes em aberto de todas. */
function cp_ac_movel_bo_lembretes() {
	$dados = [];
	foreach ( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'post_status' => 'publish' ] ) as $e ) $dados[ $e->ID ] = cp_ac_tarefas( $e->ID );
	$grupos = cp_ac_calc_lembretes_por_empresa( $dados );
	$n      = array_sum( array_map( 'count', $grupos ) );
	$url    = function ( $id ) { return cp_bo_url_empresa( $id, 'cp-backoffice-tarefas', [ 'de' => 'lembretes' ] ); };
	?>
	<div class="acm-ecra acm-so-movel">
		<?php cp_ac_movel_voltar( add_query_arg( 'vista', 'mais', get_permalink() ), __( 'Mais', 'contabilidade-pro' ) ); ?>
		<h1><?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?></h1>
		<?php if ( $n ) : ?><p class="acm-sub"><?php echo esc_html( sprintf( /* translators: %d: quantos */ __( '%d em aberto', 'contabilidade-pro' ), $n ) ); ?></p><?php endif; ?>
		<?php cp_lembretes_equipa_render(); ?>
		<?php cp_ac_movel_bo_lembrete_novo(); ?>
		<?php foreach ( $grupos as $id => $lembretes ) : ?>
			<section>
				<div class="acm-titulo-linha"><h2 class="acm-titulo"><?php echo esc_html( get_the_title( $id ) ); ?></h2><a href="<?php echo esc_url( $url( $id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Ver a empresa %s', 'contabilidade-pro' ), get_the_title( $id ) ) ); ?>"><?php esc_html_e( 'Ver', 'contabilidade-pro' ); ?></a></div>
				<div class="ac-card acm-cartao"><?php foreach ( $lembretes as $t ) cp_ac_movel_bo_lembrete( $id, $t ); ?></div>
			</section>
		<?php endforeach; ?>
		<?php if ( ! $n ) cp_ac_vazio( __( 'Sem lembretes em aberto', 'contabilidade-pro' ), __( 'O cliente também vê os que criar.', 'contabilidade-pro' ) ); ?>
		<section>
			<h2 class="acm-titulo"><label for="acm-ver-empresa"><?php esc_html_e( 'Ver outra empresa', 'contabilidade-pro' ); ?></label></h2>
			<select id="acm-ver-empresa" class="acm-meses" autocomplete="off" onchange="if(this.value){window.location=this.value;}">
				<option value=""><?php esc_html_e( 'Escolha uma empresa…', 'contabilidade-pro' ); ?></option>
				<?php cp_ac_movel_opcoes_empresas( $url ); ?>
			</select>
		</section>
	</div>
	<?php
}
