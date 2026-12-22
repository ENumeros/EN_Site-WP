<?php
/**
 * Área de Cliente — telemóvel novo (v2.9.0).
 *
 * Barra Início · Pagar · "+" · Documentos · Empresa, mensagens e conta no
 * topo, e um início que mostra o que há para tratar. Está atrás de um
 * interruptor (opção 'cp_layout_movel', wp-admin → Área de Cliente → Novo
 * telemóvel): desligado, só a equipa, empresas-piloto ou todos. Acima de
 * 860px nada muda, com ou sem o layout novo.
 *
 * As vistas de cada ferramenta são as mesmas de sempre e os endereços
 * (?vista=…) também: aqui só muda como se chega a elas.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Interruptor ────────────────────────────────────────────────────────────

/** Pura (testada): este utilizador, nesta empresa, vê o telemóvel novo? */
function cp_ac_calc_layout_novo( $modo, $e_equipa, $empresa_id, array $pilotos = [] ) {
	if ( 'todos' === $modo ) return true;
	if ( ! in_array( $modo, [ 'equipa', 'pilotos' ], true ) ) return false;
	if ( $e_equipa ) return true;
	return 'pilotos' === $modo && (int) $empresa_id > 0 && in_array( (int) $empresa_id, array_map( 'intval', $pilotos ), true );
}

function cp_ac_layout_movel_opcao() {
	$o = get_option( 'cp_layout_movel', [] );
	if ( ! is_array( $o ) ) $o = [];
	return [
		'modo'    => isset( $o['modo'] ) ? (string) $o['modo'] : 'desligado',
		'pilotos' => isset( $o['pilotos'] ) && is_array( $o['pilotos'] ) ? array_map( 'intval', $o['pilotos'] ) : [],
	];
}

function cp_ac_layout_novo() {
	if ( ! is_user_logged_in() ) return false;
	$o = cp_ac_layout_movel_opcao();
	return cp_ac_calc_layout_novo( $o['modo'], cp_backoffice_utilizador_tem_acesso( get_current_user_id() ), cp_ac_empresa_ativa(), $o['pilotos'] );
}

function cp_ac_layout_novo_body_class( $classes ) {
	if ( is_page( 'area-de-cliente' ) && cp_ac_layout_novo() ) $classes[] = 'ac-movel-novo';
	return $classes;
}
add_filter( 'body_class', 'cp_ac_layout_novo_body_class' );

function cp_ac_layout_movel_menu() {
	add_submenu_page(
		'cp_area_cliente',
		__( 'Novo telemóvel', 'contabilidade-pro' ),
		__( 'Novo telemóvel', 'contabilidade-pro' ),
		'manage_options',
		'cp_layout_movel',
		'cp_ac_render_layout_movel_page'
	);
}
add_action( 'admin_menu', 'cp_ac_layout_movel_menu', 20 );

function cp_ac_layout_movel_modos() {
	return [
		'desligado' => [ __( 'Desligado', 'contabilidade-pro' ), __( 'Todos veem a versão atual.', 'contabilidade-pro' ) ],
		'equipa'    => [ __( 'Só a equipa', 'contabilidade-pro' ), __( 'A equipa vê a versão nova em Backoffice › Vista cliente. Os clientes continuam na atual.', 'contabilidade-pro' ) ],
		'pilotos'   => [ __( 'Equipa e empresas-piloto', 'contabilidade-pro' ), __( 'Também os utilizadores das empresas assinaladas em baixo.', 'contabilidade-pro' ) ],
		'todos'     => [ __( 'Todos', 'contabilidade-pro' ), __( 'Todos os clientes.', 'contabilidade-pro' ) ],
	];
}

function cp_ac_render_layout_movel_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$opcao    = cp_ac_layout_movel_opcao();
	$empresas = cp_ac_ordenar_empresas( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'post_status' => 'publish' ] ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Novo telemóvel', 'contabilidade-pro' ); ?></h1>
		<p><?php esc_html_e( 'Quem vê a nova versão da Área de Cliente no telemóvel. No computador nada muda. Os dados são os mesmos nas duas versões, por isso pode voltar atrás a qualquer momento.', 'contabilidade-pro' ); ?></p>
		<?php if ( isset( $_GET['gravado'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Guardado.', 'contabilidade-pro' ); ?></p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'cp_layout_movel', 'cp_layout_movel_nonce' ); ?>
			<input type="hidden" name="action" value="cp_layout_movel">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Quem vê', 'contabilidade-pro' ); ?></th>
					<td><fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Quem vê', 'contabilidade-pro' ); ?></legend>
						<?php foreach ( cp_ac_layout_movel_modos() as $modo => list( $rotulo, $nota ) ) : ?>
							<p><label><input type="radio" name="modo" value="<?php echo esc_attr( $modo ); ?>" <?php checked( $opcao['modo'], $modo ); ?>> <strong><?php echo esc_html( $rotulo ); ?></strong> — <?php echo esc_html( $nota ); ?></label></p>
						<?php endforeach; ?>
					</fieldset></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Empresas-piloto', 'contabilidade-pro' ); ?></th>
					<td><fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Empresas-piloto', 'contabilidade-pro' ); ?></legend>
						<?php if ( ! $empresas ) : ?><em><?php esc_html_e( 'Ainda não existem empresas.', 'contabilidade-pro' ); ?></em><?php endif; ?>
						<div style="max-height:320px;overflow:auto">
							<?php foreach ( $empresas as $e ) : ?>
								<label style="display:block;margin:4px 0"><input type="checkbox" name="pilotos[]" value="<?php echo (int) $e->ID; ?>" <?php checked( in_array( $e->ID, $opcao['pilotos'], true ) ); ?>> <?php echo esc_html( cp_ac_empresa_label( $e->ID ) ); ?></label>
							<?php endforeach; ?>
						</div>
						<p class="description"><?php esc_html_e( 'Só contam com a opção "Equipa e empresas-piloto".', 'contabilidade-pro' ); ?></p>
					</fieldset></td>
				</tr>
			</table>
			<?php submit_button( __( 'Guardar', 'contabilidade-pro' ) ); ?>
		</form>
	</div>
	<?php
}

function cp_ac_handle_layout_movel() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Sem permissão.', 'contabilidade-pro' ), '', [ 'response' => 403 ] );
	check_admin_referer( 'cp_layout_movel', 'cp_layout_movel_nonce' );
	$modo = isset( $_POST['modo'] ) ? sanitize_key( wp_unslash( $_POST['modo'] ) ) : '';
	update_option( 'cp_layout_movel', [
		'modo'    => array_key_exists( $modo, cp_ac_layout_movel_modos() ) ? $modo : 'desligado',
		'pilotos' => array_values( array_filter( array_map( 'absint', isset( $_POST['pilotos'] ) ? (array) wp_unslash( $_POST['pilotos'] ) : [] ) ) ),
	] );
	wp_safe_redirect( add_query_arg( [ 'page' => 'cp_layout_movel', 'gravado' => 1 ], admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_cp_layout_movel', 'cp_ac_handle_layout_movel' );

// ─── Navegação: separadores ─────────────────────────────────────────────────

/** Ferramentas de cada separador, pela ordem em que aparecem. */
function cp_ac_hubs_mapa() {
	return [
		'pagar'   => [ 'pagamentos', 'conta_corrente', 'calendario_fiscal' ],
		'docs'    => [ 'documentos_em_falta', 'extratos', 'saft', 'movimentos_a_esclarecer', 'documentos' ],
		'empresa' => [ 'visao_financeira', 'mapas_gestao', 'pedir_faturas', 'colaboradores', 'recibos_vencimento' ],
	];
}

/**
 * Pura (testada): separadores da barra a partir das ferramentas ligadas.
 * Sem ferramentas o separador não existe; com uma só, abre-a logo ('unica').
 * Com várias, "Empresa" abre a sua lista e os outros abrem a primeira vista
 * com algo por tratar (ou a primeira de todas).
 */
function cp_ac_calc_hubs( array $ativas, array $contagens = [] ) {
	$hubs = [];
	foreach ( cp_ac_hubs_mapa() as $id => $vistas ) {
		$vistas = array_values( array_intersect( $vistas, $ativas ) );
		if ( ! $vistas ) continue;
		$unica   = 1 === count( $vistas );
		$destino = $vistas[0];
		$n       = 0;
		$achou   = false;
		foreach ( $vistas as $v ) {
			$c  = isset( $contagens[ $v ] ) ? (int) $contagens[ $v ] : 0;
			$n += $c;
			if ( $c > 0 && ! $achou ) { $destino = $v; $achou = true; }
		}
		if ( 'empresa' === $id && ! $unica ) $destino = 'empresa';
		$hubs[] = [ 'id' => $id, 'vistas' => $vistas, 'unica' => $unica, 'destino' => $destino, 'n' => $n ];
	}
	return $hubs;
}

/** Pura (testada): separador a que uma vista pertence (null = nenhum). */
function cp_ac_calc_hub_da_vista( array $hubs, $vista ) {
	foreach ( $hubs as $h ) {
		if ( $vista === $h['id'] || in_array( $vista, $h['vistas'], true ) ) return $h;
	}
	return null;
}

/**
 * Pura (testada): lugar do "+" na barra. $n = separadores com texto (Início
 * incluído). Devolve [ índice, centro em % da largura ].
 */
function cp_ac_calc_lugar_mais( $n ) {
	$i = (int) ceil( $n / 2 );
	return [ $i, round( ( $i + 0.5 ) / ( $n + 1 ) * 100, 3 ) ];
}

function cp_ac_hub_rotulo( $id ) {
	$r = [
		'pagar'   => __( 'Pagar', 'contabilidade-pro' ),
		'docs'    => __( 'Documentos', 'contabilidade-pro' ),
		'empresa' => __( 'Empresa', 'contabilidade-pro' ),
	];
	return isset( $r[ $id ] ) ? $r[ $id ] : $id;
}

/** Nome curto de uma ferramenta (separador único e filas de vistas). */
function cp_ac_vista_curta( $chave ) {
	$r = [
		'pagamentos'              => __( 'Estado', 'contabilidade-pro' ),
		'conta_corrente'          => __( 'Entre Números', 'contabilidade-pro' ),
		'calendario_fiscal'       => __( 'Calendário', 'contabilidade-pro' ),
		'documentos_em_falta'     => __( 'Em falta', 'contabilidade-pro' ),
		'extratos'                => __( 'Extratos', 'contabilidade-pro' ),
		'saft'                    => __( 'SAF-T', 'contabilidade-pro' ),
		'movimentos_a_esclarecer' => __( 'Movimentos', 'contabilidade-pro' ),
		'documentos'              => __( 'Enviados', 'contabilidade-pro' ),
	];
	if ( isset( $r[ $chave ] ) ) return $r[ $chave ];
	$f = cp_ac_ferramentas();
	return isset( $f[ $chave ] ) ? $f[ $chave ]['label'] : $chave;
}

function cp_ac_barra_curta( $chave ) {
	$r = [
		'pagamentos'         => __( 'Pagar', 'contabilidade-pro' ),
		'conta_corrente'     => __( 'Conta', 'contabilidade-pro' ),
		'calendario_fiscal'  => __( 'Prazos', 'contabilidade-pro' ),
		'documentos'         => __( 'Documentos', 'contabilidade-pro' ),
		'visao_financeira'   => __( 'Números', 'contabilidade-pro' ),
		'mapas_gestao'       => __( 'Mapas', 'contabilidade-pro' ),
		'pedir_faturas'      => __( 'Faturas', 'contabilidade-pro' ),
		'colaboradores'      => __( 'Equipa', 'contabilidade-pro' ),
		'recibos_vencimento' => __( 'Recibos', 'contabilidade-pro' ),
	];
	return isset( $r[ $chave ] ) ? $r[ $chave ] : cp_ac_vista_curta( $chave );
}

// ─── O que espera pelo cliente ──────────────────────────────────────────────

/**
 * Pura (testada): guias ainda dentro do prazo, por data. Uma guia com o prazo
 * passado não entra: o site não sabe se foi paga (isso fica na Work) e não
 * pode pedir ao cliente algo que ele talvez já pagou. As sem prazo só contam
 * no próprio mês ou depois.
 */
function cp_ac_calc_guias_a_pagar( array $meses, $hoje ) {
	$lista = [];
	foreach ( $meses as $chave => $m ) {
		foreach ( (array) ( $m['guias'] ?? [] ) as $g ) {
			if ( ! empty( $g['pago'] ) || ! empty( $g['cliente_pago_em'] ) ) continue;
			$data = (string) ( $g['data_limite'] ?? '' );
			if ( '' !== $data ? $data < $hoje : (string) $chave < substr( $hoje, 0, 7 ) ) continue;
			$lista[] = $g;
		}
	}
	usort( $lista, function ( $a, $b ) {
		return strcmp( $a['data_limite'] ?: '9999', $b['data_limite'] ?: '9999' );
	} );
	return $lista;
}

/** Pura (testada): há guias com prazo neste mês ou depois e estão todas pagas? */
function cp_ac_calc_guias_tratadas( array $meses, $hoje ) {
	$ha = false;
	foreach ( $meses as $m ) {
		foreach ( (array) ( $m['guias'] ?? [] ) as $g ) {
			if ( substr( (string) ( $g['data_limite'] ?? '' ), 0, 7 ) < substr( $hoje, 0, 7 ) ) continue;
			if ( empty( $g['pago'] ) && empty( $g['cliente_pago_em'] ) ) return false;
			$ha = true;
		}
	}
	return $ha;
}

/** Pura (testada): documentos da conta corrente por liquidar (sem recibos, créditos nem saldos). */
function cp_ac_calc_cc_por_liquidar( array $linhas ) {
	return count( array_filter( $linhas, function ( $l ) {
		if ( ! empty( $l['por_pagar'] ) ) return $l['por_pagar'] > 0;
		$estado = mb_strtolower( trim( (string) ( $l['estado'] ?? '' ) ) );
		return in_array( $estado, [ 'por pagar', 'por liquidar', 'pendente', 'em dívida', 'em atraso' ], true );
	} ) );
}

/** Pura (testada): "A, B e mais 2" a partir de uma lista de nomes. */
function cp_ac_calc_resumo_nomes( array $nomes, $max = 2 ) {
	$nomes = array_values( array_unique( array_filter( array_map( 'trim', $nomes ) ) ) );
	$texto = implode( ', ', array_slice( $nomes, 0, $max ) );
	$resto = count( $nomes ) - $max;
	/* translators: 1: nomes, 2: quantos mais */
	return $resto > 0 ? sprintf( __( '%1$s e mais %2$d', 'contabilidade-pro' ), $texto, $resto ) : $texto;
}

function cp_ac_mes_extenso( $mes ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})/', (string) $mes, $m ) ) return '';
	return cp_ac_cal_nome_mes( (int) $m[2] ) . ' de ' . $m[1];
}

/**
 * Pura (testada): linhas de "Para tratar" → [ vista, n, título, detalhe ].
 * Recebe só o que está por responder, por ferramenta (as desligadas vêm
 * vazias).
 */
function cp_ac_calc_para_tratar( array $documentos, array $movimentos, array $extratos, array $saft ) {
	$linhas = [];
	$n      = count( $documentos );
	if ( $n ) {
		$linhas[] = [
			'documentos_em_falta', $n,
			sprintf( 1 === $n ? '%d documento em falta' : '%d documentos em falta', $n ),
			cp_ac_calc_resumo_nomes( array_map( function ( $d ) { return (string) ( ! empty( $d['nome'] ) ? $d['nome'] : ( $d['titulo'] ?? '' ) ); }, $documentos ) ),
		];
	}
	$n = count( $movimentos );
	if ( $n ) {
		$linhas[] = [
			'movimentos_a_esclarecer', $n,
			sprintf( 1 === $n ? '%d movimento por esclarecer' : '%d movimentos por esclarecer', $n ),
			cp_ac_calc_resumo_nomes( array_map( function ( $m ) { return (string) ( $m['descricao'] ?? '' ); }, $movimentos ), 1 ),
		];
	}
	$meses = function ( $itens ) {
		$m = array_values( array_unique( array_column( $itens, 'mes' ) ) );
		sort( $m );
		return cp_ac_calc_resumo_nomes( array_map( 'cp_ac_mes_extenso', $m ) );
	};
	$n = count( $extratos );
	if ( $n ) $linhas[] = [ 'extratos', $n, sprintf( 1 === $n ? '%d extrato bancário' : '%d extratos bancários', $n ), $meses( $extratos ) ];
	$n = count( $saft );
	if ( $n ) $linhas[] = [ 'saft', $n, sprintf( 1 === $n ? '%d ficheiro SAF-T' : '%d ficheiros SAF-T', $n ), $meses( $saft ) ];
	return $linhas;
}

/** Tudo o que a barra e o início precisam, uma vez por pedido. */
function cp_ac_movel_dados() {
	static $d = null;
	if ( null !== $d ) return $d;
	$id     = cp_ac_empresa_ativa();
	$hoje   = current_time( 'Y-m-d' );
	$ativas = cp_ac_ferramentas_visiveis( cp_ac_ferramentas() );
	$tem    = array_fill_keys( $ativas, true );
	$sem_resposta = function ( $itens ) use ( $id ) {
		return array_values( array_filter( $itens, function ( $i ) use ( $id ) { return ! cp_ac_pendente_resposta_do_item( $id, $i['id'] ); } ) );
	};
	$checklist = function ( $itens ) use ( $id ) {
		return array_values( array_filter( $itens, function ( $i ) use ( $id ) { return cp_ac_item_checklist_por_tratar( $id, $i ); } ) );
	};
	$meses  = isset( $tem['pagamentos'] ) ? cp_ac_pagamentos( $id )['meses'] : [];
	$guias  = cp_ac_calc_guias_a_pagar( $meses, $hoje );
	$tratar = cp_ac_calc_para_tratar(
		isset( $tem['documentos_em_falta'] ) ? $sem_resposta( cp_ac_pendentes_documentos( $id ) ) : [],
		isset( $tem['movimentos_a_esclarecer'] ) ? $sem_resposta( cp_ac_pendentes_movimentos( $id ) ) : [],
		isset( $tem['extratos'] ) ? $checklist( cp_ac_extratos( $id ) ) : [],
		isset( $tem['saft'] ) ? $checklist( cp_ac_saft( $id ) ) : []
	);
	$contagens = [ 'pagamentos' => count( $guias ) ] + array_column( $tratar, 1, 0 );
	if ( isset( $tem['mensagens'] ) ) $contagens['mensagens'] = array_sum( wp_list_pluck( cp_ac_conversas( $id ), 'por_ler' ) );
	return $d = [
		'empresa_id'      => $id,
		'hoje'            => $hoje,
		'ativas'          => $ativas,
		'guias'           => $guias,
		'guias_tratadas'  => ! $guias && cp_ac_calc_guias_tratadas( $meses, $hoje ),
		'tratar'          => $tratar,
		'contagens'       => array_filter( $contagens ),
		'hubs'            => cp_ac_calc_hubs( $ativas, $contagens ),
	];
}

// ─── Barra, topo e "+" ──────────────────────────────────────────────────────

function cp_ac_svg( $interior, $tam = 22 ) {
	return '<svg viewBox="0 0 24 24" width="' . (int) $tam . '" height="' . (int) $tam . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $interior . '</svg>';
}

function cp_ac_ferramenta_icone( $chave ) {
	$f = cp_ac_ferramentas();
	return isset( $f[ $chave ]['icon'] ) ? $f[ $chave ]['icon'] : '';
}

/** Ações do "+": [ chave => [ título, nota, ícone, alvo da janela | url ] ]. */
function cp_ac_movel_acoes() {
	$ativas = cp_ac_movel_dados()['ativas'];
	$acoes  = [];
	if ( in_array( 'documentos', $ativas, true ) && cp_ac_documento_upload_disponivel( cp_ac_empresa_ativa() ) ) {
		$acoes['documento'] = [ __( 'Enviar documentos', 'contabilidade-pro' ), __( 'Fotografia, PDF ou imagem', 'contabilidade-pro' ), '<path d="M12 16V5M7.5 9.5 12 5l4.5 4.5M5 19h14"></path>', 'cp-doc-modal', '' ];
	}
	if ( in_array( 'pedir_faturas', $ativas, true ) ) {
		$acoes['fatura'] = [ __( 'Pedir fatura', 'contabilidade-pro' ), __( 'Nós emitimos por si', 'contabilidade-pro' ), cp_ac_ferramenta_icone( 'pedir_faturas' ), '', cp_ac_vista_url( 'pedir_faturas' ) . '#cp-fat-form' ];
	}
	if ( in_array( 'mensagens', $ativas, true ) ) {
		$acoes['mensagem'] = [ __( 'Nova conversa', 'contabilidade-pro' ), __( 'Falar com a Entre Números', 'contabilidade-pro' ), cp_ac_icone( 'mensagem' ), 'cp-nova-conversa-modal', '' ];
	}
	if ( in_array( 'colaboradores', $ativas, true ) ) {
		$acoes['colaborador'] = [ __( 'Registar colaborador', 'contabilidade-pro' ), __( 'Enviar os dados para registo', 'contabilidade-pro' ), cp_ac_ferramenta_icone( 'colaboradores' ), '', cp_ac_vista_url( 'colaboradores' ) . '#cp-colab-novo' ];
	}
	if ( in_array( 'tarefas', $ativas, true ) ) {
		$acoes['lembrete'] = [ __( 'Novo lembrete', 'contabilidade-pro' ), __( 'Uma nota rápida', 'contabilidade-pro' ), cp_ac_icone( 'lembrete' ), '', cp_ac_vista_url( 'tarefas' ) . '#cp-lembrete-novo' ];
	}
	return $acoes;
}

/**
 * Botão "+": no telemóvel fica ao centro da barra; no computador é o de
 * sempre, com as ações de sempre (documento e conversa). Mesmos ids do
 * cp_ac_render_fab_acoes_rapidas(), por isso ac-fab.js e ac-app.js não mudam.
 */
function cp_ac_movel_render_mais() {
	$acoes = cp_ac_movel_acoes();
	if ( ! $acoes ) return;
	$no_computador = array_intersect_key( $acoes, [ 'documento' => 1, 'mensagem' => 1 ] );
	list( , $centro ) = cp_ac_calc_lugar_mais( 1 + count( cp_ac_movel_dados()['hubs'] ) );
	$primeira = reset( $acoes );
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<div class="ac-fab-wrap<?php echo $no_computador ? '' : ' acm-so-movel'; ?>" style="--acm-mais:<?php echo esc_attr( $centro ); ?>%"<?php echo 1 === count( $acoes ) ? ' data-acm-direto' : ''; ?>>
		<div id="cp-fab-menu" class="ac-fab-menu" hidden role="menu">
			<div class="acm-mais-titulo acm-so-movel"><?php esc_html_e( 'O que quer fazer?', 'contabilidade-pro' ); ?></div>
			<?php foreach ( $acoes as $chave => list( $titulo, $nota, $icone, $janela, $url ) ) :
				$classe = 'ac-fab-menu-item' . ( isset( $no_computador[ $chave ] ) ? '' : ' acm-so-movel' );
				$dentro = cp_ac_svg( $icone, 19 ) . '<span class="acm-mais-texto"><b>' . esc_html( $titulo ) . '</b><small>' . esc_html( $nota ) . '</small></span>';
				if ( $janela ) : ?>
					<button type="button" class="<?php echo esc_attr( $classe ); ?>" data-cp-fab-target="<?php echo esc_attr( $janela ); ?>" role="menuitem"><?php echo $dentro; ?></button>
				<?php else : ?>
					<a class="<?php echo esc_attr( $classe ); ?>" href="<?php echo esc_url( $url ); ?>" role="menuitem"><?php echo $dentro; ?></a>
				<?php endif;
			endforeach; ?>
		</div>
		<button type="button" id="cp-fab-btn" class="ac-fab" aria-haspopup="menu" aria-controls="cp-fab-menu" aria-expanded="false" aria-label="<?php echo esc_attr( 1 === count( $acoes ) ? $primeira[0] : __( 'Ações rápidas', 'contabilidade-pro' ) ); ?>">
			<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
		</button>
	</div>
	<?php
	// phpcs:enable
}

function cp_ac_movel_render_barra( $vista ) {
	$d     = cp_ac_movel_dados();
	$acoes = cp_ac_movel_acoes();
	if ( ! $d['hubs'] && ! $acoes ) return;
	$icones = [ 'pagar' => cp_ac_icone( 'conta' ), 'docs' => cp_ac_ferramenta_icone( 'documentos_em_falta' ), 'empresa' => cp_ac_icone( 'empresa' ) ];
	$itens  = [ [ '', __( 'Início', 'contabilidade-pro' ), cp_ac_icone( 'casa' ), get_permalink() ] ];
	$badges = [];
	foreach ( $d['hubs'] as $h ) {
		$itens[] = [
			$h['id'],
			$h['unica'] ? cp_ac_barra_curta( $h['vistas'][0] ) : cp_ac_hub_rotulo( $h['id'] ),
			$h['unica'] ? cp_ac_ferramenta_icone( $h['vistas'][0] ) : $icones[ $h['id'] ],
			cp_ac_vista_url( $h['destino'] ),
		];
		$badges[ $h['id'] ] = $h['n'];
	}
	if ( $acoes ) array_splice( $itens, cp_ac_calc_lugar_mais( count( $itens ) )[0], 0, [ null ] );
	$hub = cp_ac_calc_hub_da_vista( $d['hubs'], $vista );
	// Lembretes vivem no início; Mensagens e conta não acendem nada na barra.
	$ativa = $hub ? $hub['id'] : ( in_array( $vista, [ '', 'tarefas' ], true ) ? '' : null );
	cp_ac_render_tabbar_itens( $itens, $ativa, $badges );
}

/** Mensagens e conta no topo (o menu do avatar fica para o computador). */
function cp_ac_movel_render_topo( $iniciais, $vista ) {
	$d = cp_ac_movel_dados();
	if ( in_array( 'mensagens', $d['ativas'], true ) ) :
		$n = isset( $d['contagens']['mensagens'] ) ? (int) $d['contagens']['mensagens'] : 0;
		?>
		<a class="acm-topo-btn acm-so-movel" href="<?php echo esc_url( cp_ac_vista_url( 'mensagens' ) ); ?>" aria-label="<?php esc_attr_e( 'Mensagens', 'contabilidade-pro' ); ?>"<?php echo 'mensagens' === $vista ? ' aria-current="page"' : ''; ?>>
			<?php echo cp_ac_svg( cp_ac_icone( 'mensagem' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="ac-tabbar-badge" data-acm-mensagens<?php echo $n ? '' : ' hidden'; ?>><?php echo $n > 9 ? '9+' : (int) $n; ?></span>
		</a>
	<?php endif; ?>
	<a class="acm-topo-btn acm-so-movel" href="<?php echo esc_url( cp_ac_vista_url( 'mais' ) ); ?>" aria-label="<?php esc_attr_e( 'A minha conta', 'contabilidade-pro' ); ?>"<?php echo 'mais' === $vista ? ' aria-current="page"' : ''; ?>>
		<span class="ac-avatar"><?php echo esc_html( $iniciais ); ?></span>
	</a>
	<?php
}

/** Por cima de cada vista: as outras do mesmo separador, ou voltar a "Empresa". */
function cp_ac_movel_render_vistas_do_hub( $vista ) {
	$d   = cp_ac_movel_dados();
	$hub = cp_ac_calc_hub_da_vista( $d['hubs'], $vista );
	if ( 'mais' === $vista || 'tarefas' === $vista || ( ! $hub && 'mensagens' === $vista ) ) {
		cp_ac_movel_voltar( get_permalink(), __( 'Início', 'contabilidade-pro' ) );
		return;
	}
	if ( ! $hub || $hub['unica'] || $vista === $hub['id'] ) return;
	if ( 'empresa' === $hub['id'] ) {
		cp_ac_movel_voltar( cp_ac_vista_url( 'empresa' ), cp_ac_hub_rotulo( 'empresa' ) );
		return;
	}
	$fila = cp_ac_calc_fila_vistas( $hub['vistas'], $d['contagens'] );
	if ( count( $fila ) < 2 ) return;
	?>
	<nav class="acm-vistas acm-so-movel" aria-label="<?php echo esc_attr( cp_ac_hub_rotulo( $hub['id'] ) ); ?>">
		<?php foreach ( $fila as $v ) : ?>
			<a href="<?php echo esc_url( cp_ac_vista_url( $v['destino'] ) ); ?>"<?php echo in_array( $vista, $v['vistas'], true ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( count( $v['vistas'] ) > 1 ? __( 'Pedidos', 'contabilidade-pro' ) : cp_ac_vista_curta( $v['destino'] ) ); ?><?php if ( $v['n'] ) : ?> <b><?php echo (int) $v['n']; ?></b><?php endif; ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
}

function cp_ac_movel_voltar( $url, $rotulo ) {
	?>
	<a class="acm-voltar acm-so-movel" href="<?php echo esc_url( $url ); ?>"><?php echo cp_ac_svg( '<path d="m15 6-6 6 6 6"></path>', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $rotulo ); ?></a>
	<?php
}

// ─── Linhas e cartões ───────────────────────────────────────────────────────

/** Linha de um cartão. $valor (opcional) à direita, em vez da seta. */
function cp_ac_movel_linha( $url, $icone, $titulo, $detalhe = '', $cor = '', $valor = '' ) {
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<a class="acm-linha" href="<?php echo esc_url( $url ); ?>">
		<span class="acm-icone <?php echo esc_attr( $cor ); ?>"><?php echo cp_ac_svg( $icone, 21 ); ?></span>
		<span class="acm-texto"><b><?php echo esc_html( $titulo ); ?></b><?php if ( '' !== (string) $detalhe ) : ?><span><?php echo esc_html( $detalhe ); ?></span><?php endif; ?></span>
		<?php if ( '' !== (string) $valor ) : ?><span class="acm-valor"><?php echo esc_html( $valor ); ?></span><?php endif; ?>
		<span class="acm-seta"><?php echo cp_ac_svg( '<path d="m9 6 6 6-6 6"></path>', 18 ); ?></span>
	</a>
	<?php
	// phpcs:enable
}

/** Frase curta com o estado de uma ferramenta (separador Empresa e atalhos). */
function cp_ac_movel_resumo_ferramenta( $chave ) {
	$d  = cp_ac_movel_dados();
	$id = $d['empresa_id'];
	$n  = isset( $d['contagens'][ $chave ] ) ? (int) $d['contagens'][ $chave ] : 0;
	switch ( $chave ) {
		case 'visao_financeira':
			$meses  = cp_ac_visao_financeira( $id )['meses'];
			$ultimo = $meses ? end( $meses ) : null;
			return $ultimo
				/* translators: 1: mês, 2: valor */
				? sprintf( __( 'Vendas de %1$s: %2$s', 'contabilidade-pro' ), cp_ac_mes_extenso( $ultimo['mes'] ), cp_ac_movel_euros( $ultimo['destaques']['vendas'] ?? 0 ) )
				: __( 'A preparar os seus números', 'contabilidade-pro' );
		case 'mapas_gestao':
			$mapas = cp_ac_mapas_gestao( $id );
			/* translators: %s: mês */
			return $mapas ? sprintf( __( 'Último: %s', 'contabilidade-pro' ), cp_ac_mes_extenso( $mapas[0]['mes'] ) ) : __( 'Ainda sem mapas publicados', 'contabilidade-pro' );
		case 'pedir_faturas':
			$p = count( cp_ac_fat_pedidos( $id ) );
			return $p ? sprintf( 1 === $p ? '%d pedido' : '%d pedidos', $p ) : __( 'Nós emitimos por si', 'contabilidade-pro' );
		case 'colaboradores':
			$a = count( array_filter( cp_ac_colab_lista( $id )['lista'], function ( $c ) { return ! empty( $c['ativo'] ); } ) );
			return $a ? sprintf( 1 === $a ? '%d ativo' : '%d ativos', $a ) : __( 'Ainda sem colaboradores', 'contabilidade-pro' );
		case 'recibos_vencimento':
			$m = array_map( function ( $r ) { return sprintf( '%04d-%02d', $r['ano'], $r['mes'] ); }, cp_ac_recibos_vencimento( $id ) );
			return $m ? sprintf( __( 'Último: %s', 'contabilidade-pro' ), cp_ac_mes_extenso( max( $m ) ) ) : __( 'Ainda sem recibos', 'contabilidade-pro' );
		case 'documentos':
			return __( 'Os documentos que nos enviou', 'contabilidade-pro' );
		case 'mensagens':
			return $n ? sprintf( 1 === $n ? '%d mensagem nova' : '%d mensagens novas', $n ) : __( 'Fale connosco', 'contabilidade-pro' );
		case 'pagamentos':
			return $n ? sprintf( 1 === $n ? '%d pagamento por fazer' : '%d pagamentos por fazer', $n ) : __( 'Impostos e Segurança Social', 'contabilidade-pro' );
		case 'conta_corrente':
			return __( 'Faturas e recibos da Entre Números', 'contabilidade-pro' );
		case 'calendario_fiscal':
			return __( 'Prazos e obrigações fiscais', 'contabilidade-pro' );
	}
	return $n ? sprintf( __( '%d por responder', 'contabilidade-pro' ), $n ) : __( 'Nada por responder', 'contabilidade-pro' );
}

function cp_ac_movel_euros( $valor, $casas = 0 ) {
	return ( $valor < 0 ? '−' : '' ) . number_format( abs( (float) $valor ), $casas, ',', '.' ) . ' €';
}

function cp_ac_movel_dia( $data ) {
	return mb_strtolower( wp_date( 'j M', strtotime( $data . ' 12:00' ) ) );
}

// ─── Vistas próprias do telemóvel ───────────────────────────────────────────

/** Separador "Empresa" (?vista=empresa), quando tem mais do que uma ferramenta. */
function cp_ac_vista_hub_empresa() {
	$hub = cp_ac_calc_hub_da_vista( cp_ac_movel_dados()['hubs'], 'empresa' );
	?>
	<div><h1 style="font-size:23px"><?php echo esc_html( cp_ac_hub_rotulo( 'empresa' ) ); ?></h1></div>
	<div class="ac-card acm-cartao">
		<?php $f = cp_ac_ferramentas();
		foreach ( $hub ? $hub['vistas'] : [] as $v ) cp_ac_movel_linha( cp_ac_vista_url( $v ), $f[ $v ]['icon'], $f[ $v ]['label'], cp_ac_movel_resumo_ferramenta( $v ) ); ?>
	</div>
	<?php
}

/** Conta (avatar): ocupa o endereço do antigo "Mais" (?vista=mais). */
function cp_ac_vista_conta( $nome, $empresas_user ) {
	$antes = count( $empresas_user ) > 1 ? [ [ add_query_arg( 'cp_trocar', '1', get_permalink() ), __( 'Trocar de empresa', 'contabilidade-pro' ), 'empresa' ] ] : [];
	?>
	<div>
		<h1 style="font-size:23px"><?php echo esc_html( $nome ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px;overflow-wrap:anywhere"><?php echo esc_html( wp_get_current_user()->user_email ); ?></div>
	</div>
	<?php
	cp_ac_render_mais_definicoes( $antes );
}

/** Todos os lembretes (?vista=tarefas). */
function cp_ac_vista_tarefas() {
	?>
	<div id="cp-lembrete-novo">
		<h1 style="font-size:23px"><?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Notas suas e da nossa equipa sobre a empresa.', 'contabilidade-pro' ); ?></div>
	</div>
	<?php
	cp_ac_render_dashboard_avisos( true, false );
	cp_ac_render_tarefas( cp_ac_empresa_ativa() );
}

// ─── Início ─────────────────────────────────────────────────────────────────

/** Pura (testada): até 6 meses de vendas, até $ate, por ordem → [ mes, valor, homólogo|null ]. */
function cp_ac_calc_vendas_6_meses( array $serie, $ate ) {
	$por_mes = [];
	foreach ( $serie as $p ) {
		if ( isset( $p['mes'], $p['valor'] ) ) $por_mes[ (string) $p['mes'] ] = (float) $p['valor'];
	}
	ksort( $por_mes );
	$saida = [];
	foreach ( $por_mes as $mes => $valor ) {
		if ( (string) $mes > $ate ) continue;
		$antes   = sprintf( '%04d%s', (int) substr( $mes, 0, 4 ) - 1, substr( $mes, 4 ) );
		$saida[] = [ (string) $mes, $valor, isset( $por_mes[ $antes ] ) ? $por_mes[ $antes ] : null ];
	}
	return array_slice( $saida, -6 );
}

/** Pura (testada): "8,1% acima de outubro de 2025"; '' sem termo de comparação. */
function cp_ac_calc_comparacao( $valor, $antes, $nome_antes ) {
	if ( null === $antes || $antes <= 0 ) return '';
	$pct = round( ( $valor - $antes ) / $antes * 100, 1 );
	/* translators: %s: mês */
	if ( 0.0 === (float) $pct ) return sprintf( __( 'Igual a %s', 'contabilidade-pro' ), $nome_antes );
	return sprintf(
		/* translators: 1: percentagem, 2: mês */
		$pct > 0 ? __( '%1$s%% acima de %2$s', 'contabilidade-pro' ) : __( '%1$s%% abaixo de %2$s', 'contabilidade-pro' ),
		number_format( abs( $pct ), 1, ',', '.' ),
		$nome_antes
	);
}

/** Pura (testada): a frase por baixo do "Olá". $pergunta = alguma ferramenta pede coisas ao cliente. */
function cp_ac_calc_frase_inicio( $n_guias, $n_pedidos, $pergunta ) {
	$g = sprintf( 1 === $n_guias ? '%d pagamento' : '%d pagamentos', $n_guias );
	$p = sprintf( 1 === $n_pedidos ? '%d pedido nosso' : '%d pedidos nossos', $n_pedidos );
	if ( $n_guias && $n_pedidos ) return sprintf( __( 'Tem %1$s e %2$s por tratar.', 'contabilidade-pro' ), $g, $p );
	if ( $n_guias ) return sprintf( __( 'Tem %s por fazer.', 'contabilidade-pro' ), $g );
	if ( $n_pedidos ) return sprintf( __( 'Tem %s por tratar.', 'contabilidade-pro' ), $p );
	return $pergunta ? __( 'Nada por tratar de momento.', 'contabilidade-pro' ) : __( 'Esta é a sua Área de Cliente.', 'contabilidade-pro' );
}

/**
 * Pura (testada): com poucas ferramentas (até 4, sem contar os lembretes), as
 * que ainda não têm ligação no início ganham um atalho.
 */
function cp_ac_calc_atalhos( array $ativas, array $ligadas ) {
	$ativas = array_values( array_diff( $ativas, [ 'tarefas' ] ) );
	return count( $ativas ) <= 4 ? array_values( array_diff( $ativas, $ligadas ) ) : [];
}

/** Pura (testada): uma data está nos últimos $dias (novidades)? */
function cp_ac_calc_recente( $data, $hoje, $dias = 45 ) {
	$data = substr( (string) $data, 0, 10 );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) || $data > $hoje ) return false;
	return $data >= gmdate( 'Y-m-d', strtotime( $hoje . ' 12:00 UTC' ) - $dias * 86400 );
}

/** Início do telemóvel novo. Só mostra blocos de ferramentas ligadas. */
function cp_ac_movel_inicio( $nome ) {
	$d      = cp_ac_movel_dados();
	$id     = $d['empresa_id'];
	$hoje   = $d['hoje'];
	$ativas = $d['ativas'];
	$tem    = array_fill_keys( $ativas, true );
	$user   = wp_get_current_user();
	$curto  = '' !== trim( (string) $user->first_name ) ? $user->first_name : $nome;

	if ( ! $ativas ) {
		?>
		<div class="acm-inicio acm-so-movel">
			<div class="acm-topo-inicio is-curto"><h1><?php printf( /* translators: %s: nome */ esc_html__( 'Olá, %s', 'contabilidade-pro' ), esc_html( $curto ) ); ?></h1></div>
			<div class="acm-blocos"><?php cp_ac_vazio( __( 'Ainda não há ferramentas ativadas para esta empresa.', 'contabilidade-pro' ), __( 'Contacte a Entre Números se estiver à espera de acesso a alguma funcionalidade.', 'contabilidade-pro' ) ); ?></div>
		</div>
		<?php
		return;
	}

	$ligadas = array_column( $d['tratar'], 0 ); // vistas que já têm ligação no início
	$n_ped   = array_sum( array_column( $d['tratar'], 1 ) );
	$n_guias = count( $d['guias'] );

	// Prazo e conta corrente: destaque se forem o mais importante, senão linha.
	$depois = $n_guias ? max( array_column( $d['guias'], 'data_limite' ) ) : '';
	$prazos = isset( $tem['calendario_fiscal'] ) ? cp_ac_calendario( $id )['prazos'] : [];
	// Com guias no destaque, os prazos dos mesmos dias seriam repetidos.
	$prazo  = $prazos ? cp_ac_cal_proximo( array_values( array_filter( $prazos, function ( $p ) use ( $depois ) { return $p['data'] > $depois; } ) ), $hoje ) : null;
	$cc     = null;
	if ( isset( $tem['conta_corrente'] ) ) {
		$c = cp_ac_conta_corrente( $id );
		if ( ! empty( $c['linhas'] ) || isset( $c['resumo']['saldo_atual'] ) ) {
			$n  = cp_ac_calc_cc_por_liquidar( (array) $c['linhas'] );
			$cc = [ (float) ( $c['resumo']['saldo_atual'] ?? 0 ), $n ? sprintf( 1 === $n ? '%d documento por liquidar' : '%d documentos por liquidar', $n ) : __( 'Sem documentos por liquidar', 'contabilidade-pro' ) ];
		}
	}
	$destaque = $n_guias || $d['guias_tratadas'] ? 'pagamentos' : ( $prazo ? 'calendario_fiscal' : ( $cc ? 'conta_corrente' : '' ) );
	if ( $destaque ) $ligadas[] = $destaque;
	if ( $prazo ) $ligadas[] = 'calendario_fiscal';
	if ( $cc ) $ligadas[] = 'conta_corrente';
	if ( isset( $tem['visao_financeira'] ) ) $ligadas[] = 'visao_financeira';

	// Novidades: só o que tem data de publicação e é recente.
	$novidades = [];
	if ( isset( $tem['mapas_gestao'] ) ) {
		$mapa = cp_ac_mapas_gestao( $id )[0] ?? null;
		if ( $mapa && cp_ac_calc_recente( $mapa['publicado_em'] ?? '', $hoje ) ) {
			$novidades[] = [ 'mapas_gestao', $mapa['publicado_em'], sprintf( __( 'Mapa de Gestão de %s', 'contabilidade-pro' ), cp_ac_mes_extenso( $mapa['mes'] ) ), sprintf( __( 'Publicado a %s', 'contabilidade-pro' ), cp_ac_movel_dia( substr( $mapa['publicado_em'], 0, 10 ) ) ) ];
		}
	}
	if ( isset( $tem['pedir_faturas'] ) ) {
		foreach ( cp_ac_fat_pedidos( $id ) as $p ) {
			if ( 'emitida' !== $p['estado'] || empty( $p['fatura']['numero'] ) || ! cp_ac_calc_recente( $p['tratado_em'] ?? '', $hoje ) ) continue;
			$novidades[] = [ 'pedir_faturas', $p['tratado_em'], sprintf( __( 'Fatura %s emitida', 'contabilidade-pro' ), $p['fatura']['numero'] ), sprintf( __( 'A %s', 'contabilidade-pro' ), cp_ac_movel_dia( substr( $p['tratado_em'], 0, 10 ) ) ) ];
			break;
		}
	}
	usort( $novidades, function ( $a, $b ) { return strcmp( $b[1], $a[1] ); } );
	$ligadas  = array_merge( $ligadas, array_column( $novidades, 0 ) );
	$atalhos  = cp_ac_calc_atalhos( $ativas, $ligadas );
	$pergunta = (bool) array_intersect( $ativas, [ 'pagamentos', 'documentos_em_falta', 'movimentos_a_esclarecer', 'extratos', 'saft' ] );
	$f        = cp_ac_ferramentas();
	?>
	<div class="acm-inicio acm-so-movel">
		<div class="acm-topo-inicio<?php echo $destaque ? '' : ' is-curto'; ?>">
			<h1><?php printf( /* translators: %s: nome */ esc_html__( 'Olá, %s', 'contabilidade-pro' ), esc_html( $curto ) ); ?></h1>
			<p><?php echo esc_html( cp_ac_calc_frase_inicio( $n_guias, $n_ped, $pergunta ) ); ?></p>
		</div>
		<div class="acm-blocos<?php echo $destaque ? ' is-sobreposto' : ''; ?>">
			<?php
			if ( 'pagamentos' === $destaque ) cp_ac_movel_destaque_pagamentos( $d );
			elseif ( 'calendario_fiscal' === $destaque ) cp_ac_movel_cartao_prazo( $prazo, $hoje );
			elseif ( 'conta_corrente' === $destaque ) cp_ac_movel_cartao_cc( $cc );

			cp_ac_render_dashboard_avisos( isset( $tem['tarefas'] ), isset( $tem['documentos'] ) );

			if ( $atalhos ) : ?>
				<section>
					<h2 class="acm-titulo"><?php echo array_diff( $ligadas, [ 'visao_financeira' ] ) ? esc_html__( 'Também tem aqui', 'contabilidade-pro' ) : esc_html__( 'O que tem disponível', 'contabilidade-pro' ); ?></h2>
					<div class="ac-card acm-cartao"><?php foreach ( $atalhos as $v ) cp_ac_movel_linha( cp_ac_vista_url( $v ), $f[ $v ]['icon'], $f[ $v ]['label'], cp_ac_movel_resumo_ferramenta( $v ) ); ?></div>
				</section>
			<?php endif;

			if ( $d['tratar'] ) : ?>
				<section>
					<h2 class="acm-titulo"><?php esc_html_e( 'Para tratar', 'contabilidade-pro' ); ?></h2>
					<div class="ac-card acm-cartao"><?php foreach ( $d['tratar'] as list( $v, , $titulo, $detalhe ) ) cp_ac_movel_linha( cp_ac_vista_url( $v ), $f[ $v ]['icon'], $titulo, $detalhe, 'is-ambar' ); ?></div>
				</section>
			<?php endif;

			if ( ( $prazo && 'calendario_fiscal' !== $destaque ) || ( $cc && 'conta_corrente' !== $destaque ) ) : ?>
				<div class="ac-card acm-cartao">
					<?php
					if ( $prazo && 'calendario_fiscal' !== $destaque ) {
						cp_ac_movel_linha( cp_ac_vista_url( 'calendario_fiscal' ), $f['calendario_fiscal']['icon'], $prazo['titulo'], __( 'Próximo prazo', 'contabilidade-pro' ) . ' · ' . cp_ac_movel_dia( $prazo['data'] ) );
					}
					if ( $cc && 'conta_corrente' !== $destaque ) {
						cp_ac_movel_linha( cp_ac_vista_url( 'conta_corrente' ), $f['conta_corrente']['icon'], __( 'Conta corrente', 'contabilidade-pro' ), $cc[1], '', cp_ac_movel_euros( $cc[0], 2 ) );
					}
					?>
				</div>
			<?php endif;

			if ( isset( $tem['visao_financeira'] ) ) cp_ac_movel_numeros( $id );

			if ( $novidades ) : ?>
				<section>
					<h2 class="acm-titulo"><?php esc_html_e( 'Novidades', 'contabilidade-pro' ); ?></h2>
					<div class="ac-card acm-cartao"><?php foreach ( $novidades as list( $v, , $titulo, $detalhe ) ) cp_ac_movel_linha( cp_ac_vista_url( $v ), $f[ $v ]['icon'], $titulo, $detalhe ); ?></div>
				</section>
			<?php endif;

			if ( isset( $tem['tarefas'] ) ) cp_ac_movel_lembretes( $id );
			?>
		</div>
	</div>
	<?php
}

function cp_ac_movel_destaque_pagamentos( $d ) {
	$url = cp_ac_vista_url( 'pagamentos' );
	if ( ! $d['guias'] ) : ?>
		<div class="ac-card acm-cartao"><?php cp_ac_movel_linha( $url, '<path d="m5 13 4 4L19 7"></path>', __( 'Pagamentos do mês tratados', 'contabilidade-pro' ), __( 'Avisamos quando houver novas guias', 'contabilidade-pro' ), 'is-verde' ); ?></div>
		<?php
		return;
	endif;
	$total = array_sum( array_column( $d['guias'], 'montante' ) );
	$datas = array_values( array_unique( array_filter( array_column( $d['guias'], 'data_limite' ) ) ) );
	$n     = count( $d['guias'] );
	$legenda = __( 'A pagar ao Estado', 'contabilidade-pro' );
	if ( $datas ) {
		$dias     = mb_strtolower( cp_ac_cal_texto_dias( cp_ac_cal_dias_ate( $datas[0], $d['hoje'] ) ) );
		$legenda .= 1 === count( $datas )
			/* translators: 1: dia, 2: "daqui a 4 dias" */
			? sprintf( __( ' até %1$s, %2$s', 'contabilidade-pro' ), cp_ac_movel_dia( $datas[0] ), $dias )
			: sprintf( __( ' · primeiro prazo a %s', 'contabilidade-pro' ), cp_ac_movel_dia( $datas[0] ) );
	}
	?>
	<div class="ac-card acm-destaque">
		<p><?php echo esc_html( $legenda ); ?></p>
		<p class="acm-montante"><?php echo esc_html( cp_ac_movel_euros( $total, 2 ) ); ?></p>
		<?php if ( $n > 1 && $n <= 8 ) : ?><div class="acm-partes" aria-hidden="true"><?php foreach ( $d['guias'] as $g ) : ?><i style="flex:<?php echo esc_attr( max( 1, round( (float) $g['montante'] ) ) ); ?>"></i><?php endforeach; ?></div><?php endif; ?>
		<a class="ac-btn acm-botao" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( sprintf( 1 === $n ? 'Ver %d pagamento' : 'Ver %d pagamentos', $n ) ); ?></a>
	</div>
	<?php
}

function cp_ac_movel_cartao_prazo( $prazo, $hoje ) {
	?>
	<div class="ac-card acm-cartao"><?php cp_ac_movel_linha(
		cp_ac_vista_url( 'calendario_fiscal' ), cp_ac_ferramenta_icone( 'calendario_fiscal' ), $prazo['titulo'],
		__( 'Próximo prazo', 'contabilidade-pro' ) . ' · ' . cp_ac_movel_dia( $prazo['data'] ) . ', ' . mb_strtolower( cp_ac_cal_texto_dias( cp_ac_cal_dias_ate( $prazo['data'], $hoje ) ) ), 'is-ambar'
	); ?></div>
	<?php
}

function cp_ac_movel_cartao_cc( $cc ) {
	?>
	<div class="ac-card acm-destaque">
		<p><?php esc_html_e( 'Conta corrente com a Entre Números', 'contabilidade-pro' ); ?></p>
		<p class="acm-montante"><?php echo esc_html( cp_ac_movel_euros( $cc[0], 2 ) ); ?></p>
		<p><?php echo esc_html( $cc[1] ); ?></p>
		<a class="ac-btn acm-botao" href="<?php echo esc_url( cp_ac_vista_url( 'conta_corrente' ) ); ?>"><?php esc_html_e( 'Ver conta corrente', 'contabilidade-pro' ); ?></a>
	</div>
	<?php
}

/** Vendas do último mês fechado, com os meses anteriores (tocar numa barra muda o mês: ac-movel.js). */
function cp_ac_movel_numeros( $empresa_id ) {
	$vf     = cp_ac_visao_financeira( $empresa_id );
	$ultimo = $vf['meses'] ? end( $vf['meses'] ) : null;
	?>
	<section>
		<div class="acm-titulo-linha">
			<h2 class="acm-titulo"><?php esc_html_e( 'Os seus números', 'contabilidade-pro' ); ?></h2>
			<?php if ( $ultimo ) : ?><a href="<?php echo esc_url( cp_ac_vista_url( 'visao_financeira' ) ); ?>"><?php esc_html_e( 'Ver tudo', 'contabilidade-pro' ); ?></a><?php endif; ?>
		</div>
		<?php if ( ! $ultimo ) : ?>
			<div class="ac-card acm-cartao"><?php cp_ac_movel_linha( cp_ac_vista_url( 'visao_financeira' ), cp_ac_ferramenta_icone( 'visao_financeira' ), __( 'A preparar os seus números', 'contabilidade-pro' ), __( 'Aparecem aqui quando o primeiro mês fechar', 'contabilidade-pro' ) ); ?></div>
			</section>
			<?php
			return;
		endif;
		$dest  = $ultimo['destaques'] ?? [];
		$serie = cp_ac_calc_vendas_6_meses( (array) ( $vf['series']['vendas'] ?? [] ), $ultimo['mes'] );
		// O último mês vem sempre dos destaques (o valor que o cliente vê na Visão financeira).
		if ( $serie && end( $serie )[0] === $ultimo['mes'] ) array_pop( $serie );
		$serie[] = [ $ultimo['mes'], (float) ( $dest['vendas'] ?? 0 ), isset( $dest['vendas_ano_anterior'] ) ? (float) $dest['vendas_ano_anterior'] : null ];
		$serie   = array_slice( $serie, -6 );
		$max     = max( array_merge( [ 1 ], array_column( $serie, 1 ) ) );
		$dados   = array_map( function ( $p ) {
			$antes = sprintf( '%04d%s', (int) substr( $p[0], 0, 4 ) - 1, substr( $p[0], 4 ) );
			return [
				'titulo' => sprintf( __( 'Vendas de %s', 'contabilidade-pro' ), cp_ac_mes_extenso( $p[0] ) ),
				'valor'  => cp_ac_movel_euros( $p[1] ),
				'nota'   => cp_ac_calc_comparacao( $p[1], $p[2], cp_ac_mes_extenso( $antes ) ),
			];
		}, $serie );
		$atual = end( $dados );
		?>
		<div class="ac-card acm-destaque" data-acm-numeros>
			<div aria-live="polite">
				<p data-acm-t><?php echo esc_html( $atual['titulo'] ); ?></p>
				<p class="acm-montante" data-acm-v><?php echo esc_html( $atual['valor'] ); ?></p>
				<p class="acm-nota" data-acm-n><?php echo esc_html( $atual['nota'] ); ?></p>
			</div>
			<?php if ( count( $serie ) > 1 ) : ?>
				<div class="acm-barras">
					<?php foreach ( $serie as $i => $p ) : ?>
						<button type="button" aria-pressed="<?php echo count( $serie ) - 1 === $i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $dados[ $i ]['titulo'] . ': ' . $dados[ $i ]['valor'] ); ?>" data-t="<?php echo esc_attr( $dados[ $i ]['titulo'] ); ?>" data-v="<?php echo esc_attr( $dados[ $i ]['valor'] ); ?>" data-n="<?php echo esc_attr( $dados[ $i ]['nota'] ); ?>">
							<i style="height:<?php echo esc_attr( max( 3, round( max( 0, $p[1] ) / $max * 100 ) ) ); ?>%"></i><span><?php echo esc_html( mb_substr( cp_ac_cal_nome_mes( (int) substr( $p[0], 5 ) ), 0, 3 ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/** Até 3 lembretes por concluir; os do próprio cliente concluem-se aqui. */
function cp_ac_movel_lembretes( $empresa_id ) {
	$abertos = array_values( array_filter( cp_ac_tarefas( $empresa_id ), function ( $t ) { return empty( $t['concluido'] ); } ) );
	usort( $abertos, function ( $a, $b ) { return strcmp( $b['criado_em'], $a['criado_em'] ); } );
	$url = cp_ac_vista_url( 'tarefas' );
	?>
	<section>
		<div class="acm-titulo-linha">
			<h2 class="acm-titulo"><?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?></h2>
			<?php if ( $abertos ) : ?><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( count( $abertos ) > 3 ? sprintf( __( 'Ver todos (%d)', 'contabilidade-pro' ), count( $abertos ) ) : __( 'Ver todos', 'contabilidade-pro' ) ); ?></a><?php endif; ?>
		</div>
		<div class="ac-card acm-cartao">
			<?php if ( ! $abertos ) cp_ac_movel_linha( $url . '#cp-lembrete-novo', cp_ac_icone( 'lembrete' ), __( 'Adicionar um lembrete', 'contabilidade-pro' ), __( 'Uma nota rápida, sua ou nossa', 'contabilidade-pro' ) ); ?>
			<?php foreach ( array_slice( $abertos, 0, 3 ) as $t ) : ?>
				<div class="acm-linha">
					<?php if ( cp_ac_tarefa_pode_concluir( $t, get_current_user_id() ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'cp_tarefa_concluir', 'cp_tarefa_nonce', true, true ); ?>
							<input type="hidden" name="action" value="cp_tarefa_concluir">
							<input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>">
							<input type="hidden" name="tarefa_id" value="<?php echo esc_attr( $t['id'] ); ?>">
							<input type="hidden" name="concluido" value="1">
							<button type="submit" class="acm-concluir" aria-label="<?php echo esc_attr( sprintf( __( 'Concluir: %s', 'contabilidade-pro' ), $t['titulo'] ) ); ?>"><i></i></button>
						</form>
					<?php else : ?>
						<span class="acm-icone"><?php echo cp_ac_svg( cp_ac_icone( 'lembrete' ), 21 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="acm-texto"><b><?php echo esc_html( $t['titulo'] ); ?></b><span><?php echo esc_html( ( 'equipa' === $t['criado_por'] ? __( 'Da Entre Números', 'contabilidade-pro' ) : __( 'Criado por si', 'contabilidade-pro' ) ) . ' · ' . sprintf( __( 'há %s', 'contabilidade-pro' ), human_time_diff( strtotime( $t['criado_em'] ), current_time( 'timestamp' ) ) ) ); ?></span></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}
