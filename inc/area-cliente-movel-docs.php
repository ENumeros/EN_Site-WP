<?php
/**
 * Área de Cliente — ecrãs de telemóvel: movimentos, documentos enviados,
 * mapas, faturas, lembretes e conta (v2.12).
 *
 * Só até 860px. Os formulários são os mesmos das vistas de computador (mesma
 * ação, nonce e campos); aqui só muda a disposição.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Contas puras (testadas em tests/Unit/MovelTest.php) ────────────────────

/**
 * Meses que há em $itens ['mes' => 'AAAA-MM' ou ''], do mais recente para o
 * mais antigo, e os itens do mês pedido (um mês que não existe conta como todos).
 */
function cp_ac_calc_filtro_mes( array $itens, $mes ) {
	$meses = array_values( array_unique( array_filter( array_column( $itens, 'mes' ) ) ) );
	rsort( $meses );
	$mes = in_array( $mes, $meses, true ) ? $mes : '';
	if ( '' !== $mes ) $itens = array_filter( $itens, function ( $i ) use ( $mes ) { return $i['mes'] === $mes; } );
	return [ 'meses' => $meses, 'mes' => $mes, 'itens' => array_values( $itens ) ];
}

/** Lembretes a mostrar: por concluir primeiro, o mais recente à frente. */
function cp_ac_calc_lembretes( array $tarefas, $todos ) {
	if ( ! $todos ) $tarefas = array_filter( $tarefas, function ( $t ) { return empty( $t['concluido'] ); } );
	usort( $tarefas, function ( $a, $b ) {
		return ( (int) ! empty( $a['concluido'] ) <=> (int) ! empty( $b['concluido'] ) ) ?: strcmp( $b['criado_em'], $a['criado_em'] );
	} );
	return $tarefas;
}

/** "Ana Silva" → "AS"; um só nome dá as duas primeiras letras. */
function cp_ac_calc_iniciais( $nome ) {
	$p = preg_split( '/\s+/', trim( (string) $nome ) );
	return mb_strtoupper( mb_substr( $p[0], 0, 1 ) . ( isset( $p[1] ) ? mb_substr( $p[1], 0, 1 ) : mb_substr( $p[0], 1, 1 ) ) );
}

// ─── Peças ──────────────────────────────────────────────────────────────────

/** Seletor de mês (ac-movel.js abre o endereço escolhido). Só com mais de um. */
function cp_ac_movel_meses( array $meses, $atual, $base, $param ) {
	if ( count( $meses ) < 2 ) return;
	?>
	<select class="acm-meses" aria-label="<?php esc_attr_e( 'Mês', 'contabilidade-pro' ); ?>" data-acm-ir>
		<option value="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Todos os meses', 'contabilidade-pro' ); ?></option>
		<?php foreach ( $meses as $m ) : ?>
			<option value="<?php echo esc_url( add_query_arg( $param, $m, $base ) ); ?>"<?php selected( $m, $atual ); ?>><?php echo esc_html( cp_ac_movel_mes_titulo( $m ) ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/** Pastilhas de filtro numa linha só. $filtros: chave => [ rótulo, url, n ]. */
function cp_ac_movel_filtros( array $filtros, $atual ) {
	?>
	<div class="ac-bo-filtros acm-filtros">
		<?php foreach ( $filtros as $chave => list( $rotulo, $url, $n ) ) : ?>
			<a class="ac-bo-chip<?php echo $chave === $atual ? ' is-on' : ''; ?>"<?php echo $chave === $atual ? ' aria-current="true"' : ''; ?> href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $rotulo . ( $n ? ' (' . $n . ')' : '' ) ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php
}

/** Quadrado com ícone, como em cp_ac_movel_linha(). */
function cp_ac_movel_icone( $icone, $cor = '' ) {
	echo '<span class="acm-icone ' . esc_attr( $cor ) . '">' . cp_ac_svg( $icone, 21 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- ícones fixos do tema
}

// ─── Movimentos a esclarecer ────────────────────────────────────────────────

/** $grupos: filtro => movimentos (cada um com 'mes'); $filtro: o escolhido. */
function cp_ac_movel_movimentos( $empresa_id, array $grupos, $filtro ) {
	$url    = cp_ac_vista_url( 'movimentos_a_esclarecer' );
	$base   = 'pendentes' === $filtro ? $url : add_query_arg( 'filtro', $filtro, $url );
	$m      = cp_ac_calc_filtro_mes( $grupos[ $filtro ], isset( $_GET['mmes'] ) ? sanitize_text_field( wp_unslash( $_GET['mmes'] ) ) : '' );
	$lista  = $m['itens'];
	usort( $lista, function ( $a, $b ) { return strcmp( (string) $a['data'], (string) $b['data'] ); } );
	$abrir  = 1 === count( $grupos['pendentes'] );
	$vazios = [
		'pendentes'   => __( 'Nada por responder', 'contabilidade-pro' ),
		'respondidos' => __( 'Ainda não respondeu a nenhum movimento', 'contabilidade-pro' ),
		'todos'       => __( 'Sem movimentos a esclarecer', 'contabilidade-pro' ),
	];
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Movimentos a esclarecer', 'contabilidade-pro' ); ?></h1>
		<?php
		cp_ac_render_banner_resposta_pendente();
		cp_ac_movel_filtros( [
			'pendentes'   => [ __( 'Pendentes', 'contabilidade-pro' ), $url, count( $grupos['pendentes'] ) ],
			'respondidos' => [ __( 'Respondidos', 'contabilidade-pro' ), add_query_arg( 'filtro', 'respondidos', $url ), count( $grupos['respondidos'] ) ],
			'todos'       => [ __( 'Todos', 'contabilidade-pro' ), add_query_arg( 'filtro', 'todos', $url ), count( $grupos['todos'] ) ],
		], $filtro );
		cp_ac_movel_meses( $m['meses'], $m['mes'], $base, 'mmes' );
		if ( ! $lista ) : ?>
			<?php cp_ac_vazio( $vazios[ $filtro ] ); ?>
		<?php else : ?>
			<div class="ac-card acm-cartao"><?php foreach ( $lista as $mov ) cp_ac_movel_movimento( $mov, cp_ac_pendente_resposta_do_item( $empresa_id, $mov['id'] ), $abrir ); ?></div>
		<?php endif; ?>
	</div>
	<?php
}

function cp_ac_movel_movimento( array $mov, $resposta, $abrir ) {
	$icone = cp_ac_ferramenta_icone( 'movimentos_a_esclarecer' );
	$data  = cp_ac_movel_dia( $mov['data'] ) ?: (string) $mov['data'];
	$valor = ( $mov['valor'] < 0 ? '' : '+' ) . cp_ac_movel_euros( $mov['valor'], 2 );
	if ( $resposta ) : ?>
		<div class="acm-linha acm-topo">
			<?php cp_ac_movel_icone( $icone, 'is-verde' ); ?>
			<span class="acm-texto">
				<b><?php echo esc_html( $mov['descricao'] ); ?></b>
				<span><?php echo esc_html( $data ); ?></span>
				<?php if ( '' !== (string) $resposta['texto'] ) : ?><span class="acm-resposta"><?php echo esc_html( $resposta['texto'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $resposta['anexo_url'] ) ) : ?>
					<a class="acm-anexo" href="<?php echo esc_url( $resposta['anexo_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $resposta['anexo_nome'] ? $resposta['anexo_nome'] : __( 'Anexo', 'contabilidade-pro' ) ); ?></a>
				<?php endif; ?>
			</span>
			<span class="acm-fim"><span class="acm-valor"><?php echo esc_html( $valor ); ?></span><span class="ac-badge ac-badge-green"><?php esc_html_e( 'Respondido', 'contabilidade-pro' ); ?></span></span>
		</div>
		<?php
		return;
	endif;
	// A pergunta genérica da Work não se mostra (como na vista de computador).
	$pergunta = trim( (string) ( $mov['pergunta'] ?? '' ) );
	if ( 'Podes esclarecer este movimento?' === $pergunta ) $pergunta = '';
	?>
	<details class="acm-abre"<?php echo $abrir ? ' open' : ''; ?>>
		<summary class="acm-linha">
			<?php cp_ac_movel_icone( $icone, 'is-ambar' ); ?>
			<span class="acm-texto"><b><?php echo esc_html( $mov['descricao'] ); ?></b><span><?php echo esc_html( $data ); ?></span></span>
			<span class="acm-valor"><?php echo esc_html( $valor ); ?></span>
			<?php cp_ac_movel_chevron(); ?>
		</summary>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acm-abre-corpo" data-cp-drop>
			<?php wp_nonce_field( 'cp_pendente_resposta', 'cp_pendente_nonce' ); ?>
			<input type="hidden" name="action" value="cp_pendente_responder">
			<input type="hidden" name="tipo" value="movimento">
			<input type="hidden" name="item_id" value="<?php echo esc_attr( $mov['id'] ); ?>">
			<?php if ( '' !== $pergunta ) : ?><p class="acm-pergunta"><?php echo esc_html( $pergunta ); ?></p><?php endif; ?>
			<textarea name="texto" rows="3" aria-label="<?php esc_attr_e( 'Justificação', 'contabilidade-pro' ); ?>" placeholder="<?php esc_attr_e( 'Escreva a justificação deste movimento…', 'contabilidade-pro' ); ?>"></textarea>
			<?php cp_ac_render_anexo_pendente( 'movimento', false, __( 'Fotografar ou escolher ficheiro', 'contabilidade-pro' ) ); ?>
			<button class="ac-btn ac-btn-primary" type="submit"><?php esc_html_e( 'Enviar', 'contabilidade-pro' ); ?></button>
		</form>
	</details>
	<?php
}

// ─── Documentos enviados ────────────────────────────────────────────────────

/** $itens: [ 'mes', 'doc' ] de cp_ac_documentos(); $aviso desenha o resultado do envio. */
function cp_ac_movel_documentos( $empresa_id, array $itens, callable $aviso ) {
	$m       = cp_ac_calc_filtro_mes( $itens, isset( $_GET['dmes'] ) ? sanitize_text_field( wp_unslash( $_GET['dmes'] ) ) : '' );
	$pode    = cp_ac_documento_upload_disponivel( $empresa_id );
	$user_id = get_current_user_id();
	$enviar  = function () use ( $pode ) {
		if ( ! $pode ) return;
		echo '<button type="button" class="ac-btn acm-botao" data-cp-fab-target="cp-doc-modal">' . esc_html__( 'Enviar documentos', 'contabilidade-pro' ) . '</button>';
	};
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Documentos enviados', 'contabilidade-pro' ); ?></h1>
		<?php $aviso(); ?>
		<?php if ( ! $itens ) : ?>
			<?php cp_ac_vazio( __( 'Ainda não enviou nenhum documento', 'contabilidade-pro' ), $pode ? __( 'Faturas, despesas e outros documentos.', 'contabilidade-pro' ) : '' ); ?>
			<?php $enviar(); ?>
		<?php else :
			$enviar();
			cp_ac_movel_meses( $m['meses'], $m['mes'], cp_ac_documentos_tabs_url( $empresa_id ), 'dmes' );
			foreach ( cp_ac_documentos_por_pasta( $empresa_id, array_column( $m['itens'], 'doc' ) ) as $grupo ) : ?>
				<section>
					<h2 class="acm-titulo"><?php echo esc_html( $grupo['nome'] . ' (' . count( $grupo['docs'] ) . ')' ); ?></h2>
					<div class="ac-card acm-cartao"><?php foreach ( $grupo['docs'] as $doc ) cp_ac_movel_documento( $doc, $user_id ); ?></div>
				</section>
			<?php endforeach;
		endif; ?>
	</div>
	<?php
}

/** Uma linha: tocar vê o documento (mesmo visualizador); o caixote apaga. */
function cp_ac_movel_documento( $doc, $user_id ) {
	$nome     = cp_ac_documento_nome_ficheiro( $doc );
	$removido = cp_ac_documento_ficheiro_removido( $doc->ID );
	$e_pdf    = 'application/pdf' === get_post_mime_type( $doc );
	$mes      = cp_ac_documento_mes( $doc->ID );
	$detalhe  = implode( ' · ', array_filter( [ cp_ac_movel_dia( get_post_time( 'Y-m-d', false, $doc ) ), $mes ? cp_ac_mes_extenso( $mes ) : '' ] ) );
	$recusa   = cp_ac_documento_apagar_recusado( $doc->ID );
	$notas    = [];
	if ( $removido ) $notas[] = __( 'Ficheiro retirado do site. Peça-nos uma cópia se precisar.', 'contabilidade-pro' );
	if ( cp_ac_documento_apagar_pedido( $doc->ID ) ) $notas[] = __( 'A apagar. Fica feito dentro de minutos, se ainda não tiver sido lançado.', 'contabilidade-pro' );
	elseif ( '' !== $recusa ) $notas[] = $recusa;
	$icone = $e_pdf
		? '<path d="M7 3h7l4 4v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"></path><path d="M14 3v4h4"></path><path d="M9 13h6M9 17h4"></path>'
		: '<rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="9" cy="10" r="1.6"></circle><path d="m21 16-5-5-9 9"></path>';
	?>
	<div class="acm-linha acm-doc">
		<?php if ( $removido ) : ?>
			<span class="acm-doc-ver">
		<?php else : ?>
			<button type="button" class="acm-doc-ver ac-doc-ver" data-cp-fab-target="cp-doc-viewer" data-cp-doc-url="<?php echo esc_url( wp_get_attachment_url( $doc->ID ) ); ?>" data-cp-doc-tipo="<?php echo $e_pdf ? 'pdf' : 'imagem'; ?>" data-cp-doc-nome="<?php echo esc_attr( $nome ); ?>">
		<?php endif; ?>
			<?php cp_ac_movel_icone( $icone ); ?>
			<span class="acm-texto"><b><?php echo esc_html( $nome ); ?></b><span><?php echo esc_html( $detalhe ); ?></span><?php foreach ( $notas as $n ) : ?><span><?php echo esc_html( $n ); ?></span><?php endforeach; ?></span>
		<?php echo $removido ? '</span>' : '</button>'; ?>
		<?php if ( cp_ac_documento_pode_apagar( $doc, $user_id ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Apagar este documento?', 'contabilidade-pro' ) ); ?>');">
				<?php wp_nonce_field( 'cp_documento_apagar', 'cp_documento_nonce' ); ?>
				<input type="hidden" name="action" value="cp_documento_apagar">
				<input type="hidden" name="anexo_id" value="<?php echo esc_attr( $doc->ID ); ?>">
				<button type="submit" class="acm-apagar" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nome do ficheiro */ __( 'Apagar %s', 'contabilidade-pro' ), $nome ) ); ?>"><?php echo cp_ac_svg( '<path d="M3 6h18"></path><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"></path><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Mapas de gestão ────────────────────────────────────────────────────────

function cp_ac_movel_mapas( array $mapas ) {
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Mapas de gestão', 'contabilidade-pro' ); ?></h1>
		<?php if ( ! $mapas ) : ?>
			<?php cp_ac_vazio( __( 'Ainda não há mapas publicados', 'contabilidade-pro' ), __( 'Os mapas de gestão preparados pela Entre Números vão aparecer aqui.', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
			<div class="ac-card acm-cartao">
				<?php foreach ( $mapas as $mapa ) :
					$titulo = cp_ac_movel_mes_titulo( $mapa['mes'] );
					// Um título escrito pela equipa mantém-se; o automático ("… — AAAA-MM") não.
					$proprio = preg_match( '/—\s*\d{4}-\d{2}$/u', (string) $mapa['titulo'] ) ? '' : (string) $mapa['titulo'];
					$dia     = cp_ac_movel_dia( $mapa['publicado_em'] ?? '' );
					/* translators: %s: data */
					$detalhe = implode( ' · ', array_filter( [ $proprio, $dia ? sprintf( __( 'Publicado a %s', 'contabilidade-pro' ), $dia ) : '' ] ) );
					$url     = (string) ( $mapa['anexo_url'] ?? '' );
					$tag     = $url ? 'a' : 'div';
					?>
					<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="acm-linha"<?php if ( $url ) : ?> href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
						<?php cp_ac_movel_icone( cp_ac_ferramenta_icone( 'mapas_gestao' ) ); ?>
						<span class="acm-texto"><b><?php echo esc_html( $titulo ); ?></b><?php if ( $detalhe ) : ?><span><?php echo esc_html( $detalhe ); ?></span><?php endif; ?></span>
						<?php if ( $url ) : ?><span class="acm-seta"><?php echo cp_ac_svg( '<path d="M12 4v10M8 10.5 12 14l4-3.5"></path><path d="M5 17v1.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V17"></path>', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
					</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Pedidos de fatura ──────────────────────────────────────────────────────

function cp_ac_movel_faturas( $empresa_id, array $pedidos ) {
	?>
	<section class="acm-so-movel">
		<h2 class="acm-titulo"><?php esc_html_e( 'Os seus pedidos', 'contabilidade-pro' ); ?></h2>
		<?php if ( ! $pedidos ) : ?>
			<?php cp_ac_vazio( __( 'Ainda não pediu nenhuma fatura', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
			<div class="ac-card acm-cartao">
				<?php foreach ( $pedidos as $p ) :
					list( $rotulo, $cor ) = cp_ac_fat_estado_info( $p['estado'] );
					$numero  = 'emitida' === $p['estado'] ? (string) ( $p['fatura']['numero'] ?? '' ) : '';
					$detalhe = implode( ' · ', array_filter( [ cp_ac_movel_dia( $p['criado_em'] ), $numero ] ) );
					?>
					<details class="acm-abre">
						<summary class="acm-linha">
							<span class="acm-texto"><b><?php echo esc_html( $p['destinatario']['nome'] ); ?></b><span><?php echo esc_html( $detalhe ); ?></span></span>
							<span class="acm-fim"><span class="acm-valor"><?php echo esc_html( cp_ac_movel_euros( $p['totais']['total'], 2 ) ); ?></span><span class="ac-badge ac-badge-<?php echo esc_attr( $cor ); ?>"><?php echo esc_html( $rotulo ); ?></span></span>
							<?php cp_ac_movel_chevron(); ?>
						</summary>
						<div class="acm-abre-corpo">
							<?php if ( 'recusada' === $p['estado'] && '' !== (string) $p['motivo'] ) : ?><p class="acm-motivo"><?php echo esc_html( $p['motivo'] ); ?></p><?php endif; ?>
							<dl class="acm-fatura">
								<?php foreach ( (array) $p['linhas'] as $l ) :
									$q = (float) ( $l['quantidade'] ?? 1 );
									$v = (float) ( $l['preco'] ?? 0 );
									?>
									<div>
										<dt><?php echo esc_html( $l['descricao'] ); ?><span><?php echo esc_html( rtrim( rtrim( number_format( $q, 3, ',', '.' ), '0' ), ',' ) . ' × ' . cp_ac_movel_euros( $v, 2 ) ); ?></span></dt>
										<dd><?php echo esc_html( cp_ac_movel_euros( round( $q * $v, 2 ), 2 ) ); ?></dd>
									</div>
								<?php endforeach; ?>
							</dl>
							<?php if ( '' !== (string) ( $p['observacoes'] ?? '' ) ) : ?><p class="acm-obs"><?php echo nl2br( esc_html( $p['observacoes'] ) ); ?></p><?php endif; ?>
							<?php if ( ! empty( $p['fatura']['anexo_url'] ) ) : ?>
								<a class="ac-btn acm-botao2" href="<?php echo esc_url( $p['fatura']['anexo_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ver fatura', 'contabilidade-pro' ); ?></a>
							<?php elseif ( 'enviado' === $p['estado'] ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Cancelar este pedido?', 'contabilidade-pro' ) ); ?>')">
									<?php wp_nonce_field( 'cp_fatura_cancelar', 'cp_fatura_nonce' ); ?>
									<input type="hidden" name="action" value="cp_fatura_cancelar">
									<input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>">
									<input type="hidden" name="pedido_id" value="<?php echo esc_attr( $p['id'] ); ?>">
									<button type="submit" class="ac-btn acm-botao2 acm-perigo"><?php esc_html_e( 'Cancelar pedido', 'contabilidade-pro' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

// ─── Lembretes (só o que o cliente vê) ──────────────────────────────────────

function cp_ac_movel_tarefas( $empresa_id ) {
	$user_id = get_current_user_id();
	$todas   = cp_ac_tarefas( $empresa_id );
	$todos   = isset( $_GET['cp_lembretes'] ) && 'todos' === $_GET['cp_lembretes'];
	$lista   = cp_ac_calc_lembretes( $todas, $todos );
	$url     = cp_ac_vista_url( 'tarefas' );
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?></h1>
		<?php cp_ac_render_dashboard_avisos( true, false ); ?>
		<details class="acm-novo-lembrete" data-acm-lembrete>
			<summary class="ac-btn acm-botao"><?php esc_html_e( 'Novo lembrete', 'contabilidade-pro' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ac-card">
				<?php wp_nonce_field( 'cp_tarefa_criar', 'cp_tarefa_nonce' ); ?>
				<input type="hidden" name="action" value="cp_tarefa_criar">
				<input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>">
				<input type="text" name="titulo" required placeholder="<?php esc_attr_e( 'Ex.: enviar contrato da renda', 'contabilidade-pro' ); ?>" aria-label="<?php esc_attr_e( 'Novo lembrete', 'contabilidade-pro' ); ?>">
				<button class="ac-btn ac-btn-primary" type="submit"><?php esc_html_e( 'Adicionar', 'contabilidade-pro' ); ?></button>
			</form>
		</details>
		<?php if ( $todas ) cp_ac_movel_filtros( [
			'ativos' => [ __( 'Ativos', 'contabilidade-pro' ), $url, 0 ],
			'todos'  => [ __( 'Todos', 'contabilidade-pro' ), add_query_arg( 'cp_lembretes', 'todos', $url ), 0 ],
		], $todos ? 'todos' : 'ativos' ); ?>
		<?php if ( ! $lista ) : ?>
			<?php cp_ac_vazio( $todas ? __( 'Sem lembretes ativos', 'contabilidade-pro' ) : __( 'Sem lembretes de momento', 'contabilidade-pro' ), $todas ? '' : __( 'As suas notas e as da nossa equipa aparecem aqui.', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
			<div class="ac-card acm-cartao"><?php foreach ( $lista as $t ) cp_ac_movel_tarefa( $empresa_id, $t, cp_ac_tarefa_pode_concluir( $t, $user_id ) ); ?></div>
		<?php endif; ?>
	</div>
	<?php
}

/** Círculo conclui; o resto da linha abre e só lá dentro está "Apagar". */
function cp_ac_movel_tarefa( $empresa_id, array $t, $pode ) {
	$feita = ! empty( $t['concluido'] );
	$texto = '<span class="acm-texto"><b>' . esc_html( $t['titulo'] ) . '</b><span>' . esc_html( ( 'equipa' === $t['criado_por'] ? __( 'Da Entre Números', 'contabilidade-pro' ) : __( 'Criado por si', 'contabilidade-pro' ) ) . ' · ' . sprintf( __( 'há %s', 'contabilidade-pro' ), human_time_diff( strtotime( $t['criado_em'] ), current_time( 'timestamp' ) ) ) ) . '</span></span>';
	$campos = function ( $acao ) use ( $empresa_id, $t ) {
		wp_nonce_field( $acao, 'cp_tarefa_nonce' );
		echo '<input type="hidden" name="action" value="' . esc_attr( $acao ) . '"><input type="hidden" name="empresa_id" value="' . esc_attr( $empresa_id ) . '"><input type="hidden" name="tarefa_id" value="' . esc_attr( $t['id'] ) . '">';
	};
	?>
	<div class="acm-lembrete<?php echo $feita ? ' is-feito' : ''; ?>">
		<?php if ( $pode && ! $feita ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php $campos( 'cp_tarefa_concluir' ); ?>
				<input type="hidden" name="concluido" value="1">
				<button type="submit" class="acm-concluir" aria-label="<?php echo esc_attr( sprintf( __( 'Concluir: %s', 'contabilidade-pro' ), $t['titulo'] ) ); ?>"><i></i></button>
			</form>
		<?php else : ?>
			<?php cp_ac_movel_icone( $feita ? '<path d="m5 13 4 4L19 7"></path>' : cp_ac_icone( 'lembrete' ), $feita ? 'is-verde' : '' ); ?>
		<?php endif; ?>
		<?php if ( $pode ) : ?>
			<details class="acm-abre">
				<summary class="acm-linha"><?php echo $texto; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado acima ?><?php cp_ac_movel_chevron(); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acm-abre-corpo" onsubmit="return confirm('<?php echo esc_js( __( 'Apagar este lembrete?', 'contabilidade-pro' ) ); ?>');">
					<?php $campos( 'cp_tarefa_apagar' ); ?>
					<button type="submit" class="ac-btn acm-botao2 acm-perigo"><?php esc_html_e( 'Apagar lembrete', 'contabilidade-pro' ); ?></button>
				</form>
			</details>
		<?php else : ?>
			<div class="acm-linha"><?php echo $texto; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado acima ?></div>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Conta ──────────────────────────────────────────────────────────────────

/** Cabeçalho de ?vista=mais: iniciais, nome, email e empresa ativa. */
function cp_ac_movel_conta_cabecalho( $nome, $email, $empresa ) {
	?>
	<div class="ac-card acm-conta acm-so-movel">
		<span class="ac-avatar" aria-hidden="true"><?php echo esc_html( cp_ac_calc_iniciais( $nome ) ); ?></span>
		<div class="acm-texto"><h1><?php echo esc_html( $nome ); ?></h1><span><?php echo esc_html( $email ); ?></span><?php if ( $empresa ) : ?><span><?php echo esc_html( $empresa ); ?></span><?php endif; ?></div>
	</div>
	<?php
}
