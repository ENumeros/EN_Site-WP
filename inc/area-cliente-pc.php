<?php
/**
 * Área de Cliente — computador (v2.14.0).
 *
 * Menu, topo e os ecrãs onde o cliente tem alguma coisa para fazer: Início,
 * Documentos em falta, Movimentos, Extratos e SAF-T, Pagamentos e Recibos.
 * Só acima de 860px: o telemóvel tem os seus (area-cliente-movel*.php) e os
 * dados vêm das mesmas funções. CSS em area-cliente-pc.css (classes acp-),
 * comportamento em ac-pc.js.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Menu e topo ────────────────────────────────────────────────────────────

/**
 * Pura (testada): grupos do menu a partir das ferramentas ligadas, primeiro
 * o que pede uma ação. Extratos e SAF-T são uma só entrada quando estão os
 * dois ligados. Devolve [ [ grupo, [ [ vistas, n ], … ] ], … ].
 */
function cp_ac_calc_pc_menu( array $ativas, array $contagens = [] ) {
	$mapa = [
		'tratar'  => [ [ 'documentos_em_falta' ], [ 'movimentos_a_esclarecer' ], [ 'extratos', 'saft' ] ],
		'pagar'   => [ [ 'pagamentos' ], [ 'conta_corrente' ], [ 'calendario_fiscal' ] ],
		'empresa' => [ [ 'documentos' ], [ 'visao_financeira' ], [ 'pedir_faturas' ], [ 'mapas_gestao' ], [ 'colaboradores' ], [ 'recibos_vencimento' ] ],
	];
	$menu = [];
	foreach ( $mapa as $grupo => $entradas ) {
		$itens = [];
		foreach ( $entradas as $vistas ) {
			$vistas = array_values( array_intersect( $vistas, $ativas ) );
			if ( ! $vistas ) continue;
			$n = 0;
			foreach ( $vistas as $v ) $n += (int) ( $contagens[ $v ] ?? 0 );
			$itens[] = [ $vistas, $n ];
		}
		if ( $itens ) $menu[] = [ $grupo, $itens ];
	}
	return $menu;
}

function cp_ac_pc_rotulo( array $vistas ) {
	if ( 2 === count( $vistas ) ) return __( 'Extratos e SAF-T', 'contabilidade-pro' );
	$r = [
		'documentos_em_falta'     => __( 'Documentos em falta', 'contabilidade-pro' ),
		'movimentos_a_esclarecer' => __( 'Movimentos a esclarecer', 'contabilidade-pro' ),
		'conta_corrente'          => __( 'Conta corrente', 'contabilidade-pro' ),
		'documentos'              => __( 'Documentos enviados', 'contabilidade-pro' ),
		'mapas_gestao'            => __( 'Mapas de gestão', 'contabilidade-pro' ),
		'recibos_vencimento'      => __( 'Recibos de vencimento', 'contabilidade-pro' ),
	];
	return $r[ $vistas[0] ] ?? cp_ac_ferramentas()[ $vistas[0] ]['label'];
}

function cp_ac_pc_render_menu( $vista ) {
	$d      = cp_ac_movel_dados();
	$grupos = [
		'tratar'  => __( 'Para tratar', 'contabilidade-pro' ),
		'pagar'   => __( 'Pagar', 'contabilidade-pro' ),
		'empresa' => __( 'Empresa', 'contabilidade-pro' ),
	];
	$link = function ( $url, $icone, $rotulo, $ativo, $n = 0, $marca = '' ) {
		?>
		<a class="ac-nav-link<?php echo $ativo ? ' active' : ''; ?>"<?php echo $ativo ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url( $url ); ?>">
			<?php echo cp_ac_svg( $icone, 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $rotulo ); ?>
			<?php echo $marca; // phpcs:ignore WordPress.Security.EscapeOutput -- cp_bo_marca_ferramenta(), markup fixo ?>
			<?php if ( $n ) : ?><span class="ac-nav-conta" title="<?php esc_attr_e( 'Por tratar', 'contabilidade-pro' ); ?>"><?php echo (int) $n; ?></span><?php endif; ?>
		</a>
		<?php
	};
	echo '<div class="ac-nav-group">';
	$link( get_permalink(), cp_ac_icone( 'casa' ), __( 'Início', 'contabilidade-pro' ), '' === $vista );
	foreach ( cp_ac_calc_pc_menu( $d['ativas'], $d['contagens'] ) as list( $grupo, $itens ) ) {
		echo '<div class="ac-nav-section-label">' . esc_html( $grupos[ $grupo ] ) . '</div>';
		foreach ( $itens as list( $vistas, $n ) ) {
			$link( cp_ac_vista_url( $vistas[0] ), cp_ac_ferramenta_icone( $vistas[0] ), cp_ac_pc_rotulo( $vistas ), in_array( $vista, $vistas, true ), $n, cp_bo_marca_ferramenta( $vistas[0] ) );
		}
	}
	echo '</div>';
}

/** Trocar de empresa sem sair da página (o telemóvel continua a abrir o seletor). */
function cp_ac_pc_render_empresas( array $empresas, $ativa, $vista ) {
	?>
	<div class="acp-menu acm-so-computador">
		<div class="acp-menu-caixa">
			<button type="button" class="ac-empresa-chip" data-acp-menu aria-haspopup="true" aria-expanded="false" title="<?php esc_attr_e( 'Trocar de empresa', 'contabilidade-pro' ); ?>">
				<?php echo esc_html( get_the_title( $ativa ) ); ?> <?php echo cp_ac_svg( '<path d="m8 9 4-4 4 4M8 15l4 4 4-4"></path>', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
			<div class="acp-menu-lista is-esq" hidden>
				<?php foreach ( $empresas as $id ) : $aberta = (int) $id === (int) $ativa; ?>
					<a href="<?php echo esc_url( add_query_arg( array_filter( [ 'cp_empresa' => $id, 'vista' => $vista ] ), get_permalink() ) ); ?>"<?php echo $aberta ? ' aria-current="true"' : ''; ?>>
						<?php echo esc_html( get_the_title( $id ) ); ?>
						<?php if ( $aberta ) : ?><small><?php esc_html_e( 'Empresa aberta', 'contabilidade-pro' ); ?></small><?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}

/** "Enviar documentos" e "Mensagens", que no telemóvel estão na barra e no topo. */
function cp_ac_pc_render_topo( $vista ) {
	$acoes = cp_ac_movel_acoes();
	$n     = (int) ( cp_ac_movel_dados()['contagens']['mensagens'] ?? 0 );
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<div class="acm-so-computador">
		<?php if ( isset( $acoes['documento'] ) ) : ?>
			<button type="button" class="ac-btn ac-btn-primary" data-cp-fab-target="cp-doc-modal"><?php echo cp_ac_svg( $acoes['documento'][2], 16 ); ?> <?php echo esc_html( $acoes['documento'][0] ); ?></button>
		<?php endif; ?>
		<?php if ( isset( $acoes['mensagem'] ) ) : ?>
			<a class="ac-btn ac-btn-ghost acp-mensagens" href="<?php echo esc_url( cp_ac_vista_url( 'mensagens' ) ); ?>"<?php echo 'mensagens' === $vista ? ' aria-current="page"' : ''; ?>>
				<?php echo cp_ac_svg( cp_ac_icone( 'mensagem' ), 16 ); ?> <?php esc_html_e( 'Mensagens', 'contabilidade-pro' ); ?>
				<i data-acm-mensagens title="<?php esc_attr_e( 'Por ler', 'contabilidade-pro' ); ?>"<?php echo $n ? '' : ' hidden'; ?>><?php echo $n > 9 ? '9+' : $n; ?></i>
			</a>
		<?php endif; ?>
	</div>
	<?php
	// phpcs:enable
}

// ─── Peças ──────────────────────────────────────────────────────────────────

function cp_ac_pc_cabecalho( $titulo, $sub ) {
	echo '<div><h1>' . esc_html( $titulo ) . '</h1><p class="acp-sub">' . esc_html( $sub ) . '</p></div>';
}

/** Dia e mês de uma data ("15" / "dez"), para as linhas com prazo. */
function cp_ac_pc_dia( $data ) {
	$t = strtotime( (string) $data . ' 12:00' );
	if ( '' === (string) $data || ! $t ) {
		echo '<span class="acp-dia"><b>–</b></span>';
		return;
	}
	echo '<span class="acp-dia"><b>' . esc_html( wp_date( 'j', $t ) ) . '</b><small>' . esc_html( mb_strtolower( wp_date( 'M', $t ) ) ) . '</small></span>';
}

/** Escolha entre poucas opções (links): [ [ rótulo, url, ativo ], … ]. */
function cp_ac_pc_escolha( array $opcoes, $rotulo ) {
	echo '<div class="acp-escolha" role="group" aria-label="' . esc_attr( $rotulo ) . '">';
	foreach ( $opcoes as list( $texto, $url, $ativo ) ) {
		echo '<a href="' . esc_url( $url ) . '"' . ( $ativo ? ' aria-current="true"' : '' ) . '>' . esc_html( $texto ) . '</a>';
	}
	echo '</div>';
}

function cp_ac_pc_procura( $rotulo ) {
	?>
	<label class="acp-procura"><?php echo cp_ac_svg( '<circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path>', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><input type="search" data-acp-procura placeholder="<?php echo esc_attr( $rotulo ); ?>" aria-label="<?php echo esc_attr( $rotulo ); ?>"></label>
	<?php
}

/** Rodapé dos envios em conjunto: contagem, barra de progresso e um só "Enviar". */
function cp_ac_pc_rodape_envio() {
	?>
	<div class="acp-rodape" data-acp-rodape hidden>
		<div class="acp-rodape-texto" role="status"><b></b><small></small><div class="acp-progresso" hidden><i></i></div></div>
		<button type="button" class="ac-btn ac-btn-primary" data-acp-enviar></button>
	</div>
	<?php
}

/** O que o ac-pc.js precisa para enviar respostas (atributos do contentor). */
function cp_ac_pc_atributos_envio( $empresa_id, $tipo ) {
	return sprintf(
		'data-acp-envio="%s" data-url="%s" data-empresa-nome="%s" data-empresa="%d" data-nonce="%s" data-aceita="%s" data-tipos="%s" data-max="%d"',
		esc_attr( $tipo ),
		esc_url( admin_url( 'admin-ajax.php' ) ),
		esc_attr( get_the_title( $empresa_id ) ),
		(int) $empresa_id,
		esc_attr( wp_create_nonce( 'cp_pendente_resposta' ) ),
		esc_attr( cp_ac_pendente_accept( $tipo ) ),
		esc_attr( cp_ac_pendente_tipos_texto( $tipo ) ),
		(int) cp_ac_envio_limites()['ficheiro']
	);
}

// ─── Início ─────────────────────────────────────────────────────────────────

/** Uma linha que se abre: $inicio é o número ou o dia, já em HTML. */
function cp_ac_pc_linha( $url, callable $inicio, $titulo, $detalhe, $acao, $valor = '' ) {
	?>
	<a class="acp-linha" href="<?php echo esc_url( $url ); ?>">
		<?php $inicio(); ?>
		<span class="acp-texto"><b><?php echo esc_html( $titulo ); ?></b><span><?php echo esc_html( $detalhe ); ?></span></span>
		<?php if ( '' !== $valor ) : ?><span class="acp-valor"><?php echo esc_html( $valor ); ?></span><?php endif; ?>
		<span class="acp-ir"><?php echo esc_html( $acao ); ?> →</span>
	</a>
	<?php
}

function cp_ac_pc_inicio( $nome ) {
	$d     = cp_ac_movel_dados();
	$id    = $d['empresa_id'];
	$hoje  = $d['hoje'];
	$tem   = array_fill_keys( $d['ativas'], true );
	$user  = wp_get_current_user();
	$curto = '' !== trim( (string) $user->first_name ) ? $user->first_name : $nome;
	/* translators: %s: nome */
	cp_ac_pc_cabecalho( sprintf( __( 'Olá, %s', 'contabilidade-pro' ), $curto ), ucfirst( mb_strtolower( wp_date( 'l, j \d\e F' ) ) ) . '. ' . get_the_title( $id ) );

	if ( ! $d['ativas'] ) {
		cp_ac_vazio( __( 'Ainda não há ferramentas ativadas para esta empresa.', 'contabilidade-pro' ), __( 'Contacte a Entre Números se estiver à espera de acesso a alguma funcionalidade.', 'contabilidade-pro' ) );
		return;
	}
	cp_ac_render_dashboard_avisos( isset( $tem['tarefas'] ), isset( $tem['documentos'] ) );

	$pede      = array_intersect( array_keys( $tem ), [ 'documentos_em_falta', 'movimentos_a_esclarecer', 'extratos', 'saft' ] );
	$principal = $pede || isset( $tem['pagamentos'] ) || isset( $tem['calendario_fiscal'] );
	?>
	<div class="acp-colunas<?php echo $principal ? '' : ' is-uma'; ?>">
		<?php if ( $principal ) : ?>
		<div class="acp-coluna">
			<?php
			if ( $pede ) cp_ac_pc_inicio_tratar( $d['tratar'] );
			if ( isset( $tem['pagamentos'] ) ) cp_ac_pc_inicio_pagar( $d['guias'], $d['guias_tratadas'], $hoje );
			if ( isset( $tem['calendario_fiscal'] ) ) cp_ac_pc_inicio_prazo( $id, $d['guias'], $hoje );
			?>
		</div>
		<?php endif; ?>
		<div class="acp-coluna">
			<?php
			if ( isset( $tem['visao_financeira'] ) ) cp_ac_pc_inicio_vendas( $id );
			if ( isset( $tem['conta_corrente'] ) ) cp_ac_pc_inicio_conta( $id );
			if ( isset( $tem['mapas_gestao'] ) ) {
				$mapa = cp_ac_mapas_gestao( $id )[0] ?? null;
				if ( $mapa ) {
					echo '<section class="ac-card acp-caixa"><h2>' . esc_html__( 'Mapa de gestão', 'contabilidade-pro' ) . '</h2><p class="acp-nota">' . esc_html( $mapa['titulo'] ) . '</p><a class="acp-elo" href="' . esc_url( cp_ac_vista_url( 'mapas_gestao' ) ) . '">' . esc_html__( 'Ver mapas de gestão', 'contabilidade-pro' ) . '</a></section>';
				}
			}
			if ( isset( $tem['tarefas'] ) ) {
				echo '<h2 class="acp-solto">' . esc_html__( 'Lembretes', 'contabilidade-pro' ) . '</h2>';
				cp_ac_render_tarefas( $id );
			}
			?>
		</div>
	</div>
	<?php
}

function cp_ac_pc_inicio_tratar( array $tratar ) {
	echo '<section class="ac-card acp-caixa"><h2>' . esc_html__( 'Para tratar', 'contabilidade-pro' ) . '</h2>';
	foreach ( $tratar as list( $vista, $n, $titulo, $detalhe ) ) {
		cp_ac_pc_linha(
			cp_ac_vista_url( $vista ),
			function () use ( $n ) { echo '<span class="acp-n" aria-hidden="true">' . (int) $n . '</span>'; },
			$titulo,
			$detalhe,
			'movimentos_a_esclarecer' === $vista ? __( 'Responder', 'contabilidade-pro' ) : __( 'Enviar', 'contabilidade-pro' )
		);
	}
	if ( ! $tratar ) echo '<p class="acp-ok">' . esc_html__( 'Tudo em dia. Não precisamos de nada seu.', 'contabilidade-pro' ) . '</p>';
	echo '</section>';
}

function cp_ac_pc_inicio_pagar( array $guias, $tratadas, $hoje ) {
	echo '<section class="ac-card acp-caixa"><div class="acp-cab"><h2>' . esc_html__( 'A pagar ao Estado', 'contabilidade-pro' ) . '</h2>';
	if ( $guias ) echo '<span class="acp-valor">' . esc_html( cp_ac_movel_euros( cp_ac_movel_pag_soma( $guias ), 2 ) ) . '</span>';
	echo '</div>';
	foreach ( $guias as $g ) {
		$data = (string) ( $g['data_limite'] ?? '' );
		cp_ac_pc_linha(
			cp_ac_vista_url( 'pagamentos' ),
			function () use ( $data ) { cp_ac_pc_dia( $data ); },
			$g['nome'] ?: $g['imposto'],
			'' !== $data ? cp_ac_cal_texto_dias( cp_ac_cal_dias_ate( $data, $hoje ) ) : __( 'Sem prazo indicado', 'contabilidade-pro' ),
			__( 'Ver guia', 'contabilidade-pro' ),
			cp_ac_movel_euros( $g['montante'], 2 )
		);
	}
	if ( ! $guias ) echo '<p class="acp-ok">' . esc_html( $tratadas ? __( 'Pagamentos deste mês tratados.', 'contabilidade-pro' ) : __( 'Não há pagamentos com prazo por cumprir.', 'contabilidade-pro' ) ) . '</p>';
	echo '</section>';
}

function cp_ac_pc_inicio_prazo( $empresa_id, array $guias, $hoje ) {
	// Com guias por cima, os prazos dos mesmos dias seriam repetidos.
	$depois = $guias ? max( array_column( $guias, 'data_limite' ) ) : '';
	$prazo  = cp_ac_cal_proximo( array_values( array_filter( cp_ac_calendario( $empresa_id )['prazos'], function ( $p ) use ( $depois ) { return $p['data'] > $depois; } ) ), $hoje );
	if ( ! $prazo && $guias ) return;
	echo '<section class="ac-card acp-caixa"><h2>' . esc_html__( 'Próximo prazo', 'contabilidade-pro' ) . '</h2>';
	if ( $prazo ) {
		cp_ac_pc_linha(
			cp_ac_vista_url( 'calendario_fiscal' ),
			function () use ( $prazo ) { cp_ac_pc_dia( $prazo['data'] ); },
			$prazo['titulo'],
			implode( ' · ', array_filter( [ cp_ac_cal_texto_dias( cp_ac_cal_dias_ate( $prazo['data'], $hoje ) ), $prazo['referente'] ] ) ),
			__( 'Ver calendário', 'contabilidade-pro' )
		);
	} else {
		echo '<p class="acp-nota">' . esc_html__( 'Sem prazos agendados.', 'contabilidade-pro' ) . '</p>';
	}
	echo '</section>';
}

function cp_ac_pc_inicio_vendas( $empresa_id ) {
	$meses  = cp_ac_visao_financeira( $empresa_id )['meses'];
	$ultimo = $meses ? end( $meses ) : null;
	if ( ! $ultimo ) {
		echo '<section class="ac-card acp-caixa"><h2>' . esc_html__( 'Visão financeira', 'contabilidade-pro' ) . '</h2><p class="acp-nota">' . esc_html__( 'A preparar os seus números. Aparecem aqui quando o primeiro mês fechar.', 'contabilidade-pro' ) . '</p></section>';
		return;
	}
	$vendas = (float) ( $ultimo['destaques']['vendas'] ?? 0 );
	$antes  = $ultimo['destaques']['vendas_ano_anterior'] ?? null;
	$nota   = cp_ac_calc_comparacao( $vendas, null === $antes ? null : (float) $antes, cp_ac_mes_extenso( sprintf( '%04d%s', (int) substr( $ultimo['mes'], 0, 4 ) - 1, substr( $ultimo['mes'], 4 ) ) ) );
	?>
	<section class="ac-card acp-caixa">
		<h2><?php echo esc_html( sprintf( /* translators: %s: mês */ __( 'Vendas de %s', 'contabilidade-pro' ), cp_ac_mes_extenso( $ultimo['mes'] ) ) ); ?></h2>
		<p class="acp-grande"><?php echo esc_html( cp_ac_movel_euros( $vendas, 2 ) ); ?></p>
		<?php if ( '' !== $nota ) : ?><p class="acp-nota"><?php echo esc_html( $nota ); ?></p><?php endif; ?>
		<a class="acp-elo" href="<?php echo esc_url( cp_ac_vista_url( 'visao_financeira' ) ); ?>"><?php esc_html_e( 'Ver visão financeira', 'contabilidade-pro' ); ?></a>
	</section>
	<?php
}

function cp_ac_pc_inicio_conta( $empresa_id ) {
	$cc = cp_ac_conta_corrente( $empresa_id );
	$n  = cp_ac_calc_cc_por_liquidar( (array) ( $cc['linhas'] ?? [] ) );
	?>
	<section class="ac-card acp-caixa">
		<h2><?php esc_html_e( 'Conta com a Entre Números', 'contabilidade-pro' ); ?></h2>
		<p class="acp-grande"><?php echo esc_html( cp_ac_movel_euros( (float) ( $cc['resumo']['saldo_atual'] ?? 0 ), 2 ) ); ?></p>
		<p class="acp-nota"><?php echo esc_html( $n ? sprintf( /* translators: %d: número de documentos */ _n( '%d documento por liquidar', '%d documentos por liquidar', $n, 'contabilidade-pro' ), $n ) : __( 'Sem documentos por liquidar', 'contabilidade-pro' ) ); ?></p>
		<a class="acp-elo" href="<?php echo esc_url( cp_ac_vista_url( 'conta_corrente' ) ); ?>"><?php esc_html_e( 'Ver conta corrente', 'contabilidade-pro' ); ?></a>
	</section>
	<?php
}

// ─── Documentos em falta ────────────────────────────────────────────────────

/**
 * Pura (testada): documentos por mês ('AAAA-MM' => lista), mês mais recente
 * primeiro e os sem mês no fim; em cada um, por data (sem data no fim).
 */
function cp_ac_calc_por_mes( array $documentos ) {
	$grupos = [];
	foreach ( $documentos as $doc ) $grupos[ cp_ac_calc_mes_valido( $doc['mes'] ?? '' ) ][] = $doc;
	krsort( $grupos, SORT_STRING );
	foreach ( $grupos as &$grupo ) {
		usort( $grupo, function ( $a, $b ) { return strcmp( $a['data'] ?? '' ?: '9999', $b['data'] ?? '' ?: '9999' ); } );
	}
	unset( $grupo );
	return $grupos;
}

function cp_ac_pc_mes_titulo( $mes ) {
	return '' === $mes ? __( 'Sem mês', 'contabilidade-pro' ) : cp_ac_movel_mes_titulo( $mes );
}

/** Uma linha da tabela; os data-* são o que o ac-pc.js agrupa, procura e compara com os ficheiros. */
function cp_ac_pc_linha_documento( array $doc, $com_motivos ) {
	$nome     = ! empty( $doc['nome'] ) ? $doc['nome'] : ( $doc['titulo'] ?? '' );
	$valor    = isset( $doc['valor'] ) ? (float) $doc['valor'] : null;
	$valor_tx = null === $valor ? '' : cp_ac_movel_euros( $valor, 2 );
	$data     = ! empty( $doc['data'] ) ? date_i18n( 'd/m/Y', strtotime( $doc['data'] ) ) : '';
	$num      = trim( ( $doc['tipo'] ?? '' ) . ' ' . ( $doc['numero'] ?? '' ) );
	$nif      = ! empty( $doc['nif'] ) ? sprintf( 'NIF %s', $doc['nif'] ) : '';
	$motivo   = cp_ac_pendente_motivos()[ $doc['motivo'] ?? '' ] ?? '';
	?>
	<tr data-item="<?php echo esc_attr( $doc['id'] ); ?>" data-mes="<?php echo esc_attr( $doc['mes'] ?? '' ); ?>" data-mes-nome="<?php echo esc_attr( cp_ac_pc_mes_titulo( $doc['mes'] ?? '' ) ); ?>"
		data-nome="<?php echo esc_attr( $nome ); ?>" data-nif="<?php echo esc_attr( $doc['nif'] ?? '' ); ?>" data-numero="<?php echo esc_attr( $doc['numero'] ?? '' ); ?>" data-data="<?php echo esc_attr( $doc['data'] ?? '' ); ?>"
		data-valor="<?php echo null === $valor ? '' : esc_attr( number_format( $valor, 2, '.', '' ) ); ?>" data-valor-texto="<?php echo esc_attr( $valor_tx ); ?>">
		<td class="acp-nq"><?php echo esc_html( '' !== $data ? $data : '–' ); ?></td>
		<td><b><?php echo esc_html( $nome ); ?></b><?php if ( '' !== $num . $nif ) : ?><small><?php echo esc_html( implode( ' · ', array_filter( [ $num, $nif ] ) ) ); ?></small><?php endif; ?></td>
		<td class="acp-num"><?php echo esc_html( '' !== $valor_tx ? $valor_tx : '–' ); ?></td>
		<td class="acp-acao">
			<?php if ( 'pendente' === $doc['estado'] ) : ?>
				<div class="acp-acoes" data-acp-vazio>
					<button type="button" class="ac-btn ac-btn-ghost" data-acp-escolher><?php echo cp_ac_svg( '<path d="M8 12.5 15 6a3 3 0 0 1 4.2 4.2L11 18.5a4.2 4.2 0 0 1-6-6L13 5"></path>', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Escolher ficheiro', 'contabilidade-pro' ); ?></button>
					<div class="acp-menu-caixa">
						<button type="button" class="ac-btn ac-btn-ghost acp-mais" data-acp-menu aria-haspopup="true" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: fornecedor e número */ __( 'Mais opções de %s', 'contabilidade-pro' ), trim( $nome . ' ' . ( $doc['numero'] ?? '' ) ) ) ); ?>">⋯</button>
						<div class="acp-menu-lista" hidden>
							<?php if ( $com_motivos ) : ?>
								<button type="button" data-acp-motivo="sem_fatura"><?php esc_html_e( 'Não tenho esta fatura', 'contabilidade-pro' ); ?><small><?php esc_html_e( 'Fica registado e a nossa equipa vê o que fazer.', 'contabilidade-pro' ); ?></small></button>
								<button type="button" data-acp-motivo="nao_reconhece"><?php esc_html_e( 'Não reconheço esta fatura', 'contabilidade-pro' ); ?><small><?php esc_html_e( 'Alguém pode ter usado o NIF da empresa.', 'contabilidade-pro' ); ?></small></button>
								<button type="button" data-acp-motivo="pessoal"><?php esc_html_e( 'É uma despesa pessoal', 'contabilidade-pro' ); ?></button>
							<?php endif; ?>
							<button type="button" data-acp-segunda-via><?php esc_html_e( 'Copiar pedido de 2.ª via', 'contabilidade-pro' ); ?><small><?php esc_html_e( 'Texto pronto para enviar ao fornecedor.', 'contabilidade-pro' ); ?></small></button>
						</div>
					</div>
				</div>
				<div class="acp-acoes" data-acp-pronto hidden><span class="acp-ficheiro"></span><button type="button" class="acp-elo" data-acp-retirar><?php esc_html_e( 'Retirar', 'contabilidade-pro' ); ?></button></div>
				<p class="acp-erro" data-acp-erro role="alert" hidden></p>
			<?php else :
				$rotulos = [ 'enviado' => __( 'Enviado', 'contabilidade-pro' ), 'recebido' => __( 'Recebido', 'contabilidade-pro' ), 'tratado' => __( 'Tratado', 'contabilidade-pro' ) ];
				?>
				<div class="acp-acoes">
					<span class="ac-badge <?php echo 'enviado' === $doc['estado'] ? 'ac-badge-blue' : 'ac-badge-green'; ?>"><?php echo esc_html( 'enviado' === $doc['estado'] && '' !== $motivo ? $motivo : $rotulos[ $doc['estado'] ] ); ?></span>
					<?php if ( ! empty( $doc['anexo_url'] ) ) : ?><a class="acp-elo" href="<?php echo esc_url( $doc['anexo_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ver', 'contabilidade-pro' ); ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/** Por enviar (omissão) ou já enviados (?filtro=tratados). */
function cp_ac_vista_documentos_em_falta() {
	$empresa_id = cp_ac_empresa_ativa();
	$url        = cp_ac_vista_url( 'documentos_em_falta' );
	$enviados   = 'tratados' === cp_ac_calc_filtro_documentos( isset( $_GET['filtro'] ) ? sanitize_key( wp_unslash( $_GET['filtro'] ) ) : '' );
	$pendentes  = [];
	$tratados   = [];
	foreach ( cp_ac_pendentes_documentos( $empresa_id ) as $doc ) {
		$resposta = cp_ac_pendente_resposta_do_item( $empresa_id, $doc['id'] );
		if ( $resposta ) {
			// Enviado pelo cliente; a Work ainda não o tirou dos pedidos.
			$tratados[ $doc['id'] ] = [ 'estado' => 'enviado', 'anexo_url' => $resposta['anexo_url'] ?? '', 'motivo' => $resposta['motivo'] ?? '' ] + $doc;
		} else {
			$pendentes[] = [ 'estado' => 'pendente' ] + $doc;
		}
	}
	foreach ( cp_ac_pendentes_documentos_tratados( $empresa_id ) as $doc ) {
		if ( ! isset( $tratados[ $doc['id'] ] ) ) $tratados[ $doc['id'] ] = $doc;
	}
	$lista = $enviados ? array_values( $tratados ) : $pendentes;
	cp_ac_pc_cabecalho( __( 'Documentos em falta', 'contabilidade-pro' ), __( 'Faturas em nome da empresa que ainda não recebemos.', 'contabilidade-pro' ) );
	cp_ac_render_banner_resposta_pendente();
	?>
	<div class="acp-pilha" <?php echo cp_ac_pc_atributos_envio( $empresa_id, 'documento' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado na função ?>>
		<p class="acp-ok" data-acp-aviso role="status" hidden></p>
		<input type="file" data-acp-ficheiros multiple hidden accept="<?php echo esc_attr( cp_ac_pendente_accept( 'documento' ) ); ?>">
		<?php if ( ! $enviados && $pendentes ) : ?>
			<div class="acp-largar" data-acp-largar>
				<span class="acp-largar-icone"><?php echo cp_ac_svg( '<path d="M12 16V5M7.5 9.5 12 5l4.5 4.5M5 19h14"></path>', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<div><b><?php esc_html_e( 'Largue aqui as faturas, várias de uma vez', 'contabilidade-pro' ); ?></b><p><?php esc_html_e( 'A página procura a que linha pertence cada ficheiro, pelo nome. Confirma e envia tudo no fim. PDF, JPG ou PNG.', 'contabilidade-pro' ); ?></p></div>
				<button type="button" class="ac-btn ac-btn-primary" data-acp-escolher-varios><?php esc_html_e( 'Escolher ficheiros', 'contabilidade-pro' ); ?></button>
			</div>
			<div data-acp-sobras></div>
		<?php endif; ?>
		<div class="acp-barra">
			<?php
			cp_ac_pc_escolha( [
				/* translators: %d: quantos */
				[ sprintf( __( 'Por enviar (%d)', 'contabilidade-pro' ), count( $pendentes ) ), $url, ! $enviados ],
				/* translators: %d: quantos */
				[ sprintf( __( 'Já enviados (%d)', 'contabilidade-pro' ), count( $tratados ) ), add_query_arg( 'filtro', 'tratados', $url ), $enviados ],
			], __( 'Mostrar', 'contabilidade-pro' ) );
			?>
			<span class="acp-espaco"></span>
			<?php if ( $lista ) : cp_ac_pc_procura( __( 'Fornecedor, número ou valor', 'contabilidade-pro' ) ); ?>
				<div class="acp-escolha" role="group" aria-label="<?php esc_attr_e( 'Agrupar', 'contabilidade-pro' ); ?>">
					<button type="button" data-acp-agrupar="mes" aria-pressed="true"><?php esc_html_e( 'Por mês', 'contabilidade-pro' ); ?></button>
					<button type="button" data-acp-agrupar="nome" aria-pressed="false"><?php esc_html_e( 'Por fornecedor', 'contabilidade-pro' ); ?></button>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( ! $lista ) :
			cp_ac_vazio( $enviados ? __( 'Ainda não enviou nenhum documento', 'contabilidade-pro' ) : __( 'Tudo entregue', 'contabilidade-pro' ), $enviados ? '' : __( 'Não falta nenhum documento.', 'contabilidade-pro' ) );
		else : ?>
			<div class="ac-card acp-tabela-caixa">
				<table class="acp-tabela" data-acp-tabela>
					<thead><tr><th><?php esc_html_e( 'Data', 'contabilidade-pro' ); ?></th><th><?php esc_html_e( 'Fornecedor e documento', 'contabilidade-pro' ); ?></th><th class="acp-num"><?php esc_html_e( 'Valor', 'contabilidade-pro' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Ação', 'contabilidade-pro' ); ?></span></th></tr></thead>
					<?php foreach ( cp_ac_calc_por_mes( $lista ) as $mes => $docs ) : ?>
						<tbody>
							<tr class="acp-grupo"><td colspan="4"><?php echo esc_html( cp_ac_pc_mes_titulo( (string) $mes ) ); ?><span><?php
								$soma = array_sum( array_map( function ( $x ) { return (float) ( $x['valor'] ?? 0 ); }, $docs ) );
								/* translators: 1: quantos, 2: valor */
								echo esc_html( sprintf( _n( '%1$d documento · %2$s', '%1$d documentos · %2$s', count( $docs ), 'contabilidade-pro' ), count( $docs ), cp_ac_movel_euros( $soma, 2 ) ) );
							?></span></td></tr>
							<?php foreach ( $docs as $doc ) cp_ac_pc_linha_documento( $doc, cp_ac_pendentes_aceita_motivos( $empresa_id ) ); ?>
						</tbody>
					<?php endforeach; ?>
				</table>
				<p class="acp-nada" data-acp-nada hidden><?php esc_html_e( 'Nada encontrado com essa procura.', 'contabilidade-pro' ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( ! $enviados && $pendentes ) cp_ac_pc_rodape_envio(); ?>
	</div>
	<?php
}

// ─── Movimentos a esclarecer ────────────────────────────────────────────────

/** Pura (testada): respostas prontas, conforme o dinheiro saiu ou entrou. */
function cp_ac_calc_respostas_prontas( $valor ) {
	return $valor < 0
		? [ __( 'Compra da empresa', 'contabilidade-pro' ), __( 'Despesa pessoal', 'contabilidade-pro' ), __( 'Transferência entre contas', 'contabilidade-pro' ), __( 'Pagamento a colaborador', 'contabilidade-pro' ) ]
		: [ __( 'Depósito de vendas', 'contabilidade-pro' ), __( 'Entrada de sócio', 'contabilidade-pro' ), __( 'Transferência entre contas', 'contabilidade-pro' ), __( 'Reembolso', 'contabilidade-pro' ) ];
}

/** $pendentes e $respondidos já separados por cp_ac_vista_movimentos_a_esclarecer(). */
function cp_ac_pc_movimentos( $empresa_id, array $pendentes, array $respondidos, $ver_respondidos ) {
	$url   = cp_ac_vista_url( 'movimentos_a_esclarecer' );
	$lista = $ver_respondidos ? $respondidos : $pendentes;
	usort( $lista, function ( $a, $b ) { return strcmp( (string) $a['data'], (string) $b['data'] ); } );
	cp_ac_pc_cabecalho( __( 'Movimentos a esclarecer', 'contabilidade-pro' ), __( 'Movimentos do banco que não conseguimos identificar. Diga-nos o que são; se tiver a fatura, junte-a.', 'contabilidade-pro' ) );
	cp_ac_render_banner_resposta_pendente();
	?>
	<div class="acp-pilha" <?php echo cp_ac_pc_atributos_envio( $empresa_id, 'movimento' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado na função ?>>
		<p class="acp-ok" data-acp-aviso role="status" hidden></p>
		<input type="file" data-acp-ficheiros hidden accept="<?php echo esc_attr( cp_ac_pendente_accept( 'movimento' ) ); ?>">
		<div class="acp-barra">
			<?php
			cp_ac_pc_escolha( [
				/* translators: %d: quantos */
				[ sprintf( __( 'Por responder (%d)', 'contabilidade-pro' ), count( $pendentes ) ), $url, ! $ver_respondidos ],
				/* translators: %d: quantos */
				[ sprintf( __( 'Respondidos (%d)', 'contabilidade-pro' ), count( $respondidos ) ), add_query_arg( 'filtro', 'respondidos', $url ), $ver_respondidos ],
			], __( 'Mostrar', 'contabilidade-pro' ) );
			?>
			<span class="acp-espaco"></span>
			<?php if ( $lista ) cp_ac_pc_procura( __( 'Descrição, data ou valor', 'contabilidade-pro' ) ); ?>
		</div>
		<?php if ( ! $lista ) :
			cp_ac_vazio( $ver_respondidos ? __( 'Sem respostas à espera de tratamento', 'contabilidade-pro' ) : __( 'Não há movimentos por responder', 'contabilidade-pro' ), $ver_respondidos ? __( 'As respostas saem daqui quando a nossa equipa as recebe.', 'contabilidade-pro' ) : '' );
		else : ?>
			<div class="ac-card acp-tabela-caixa">
				<table class="acp-tabela" data-acp-tabela>
					<thead><tr><th><?php esc_html_e( 'Data', 'contabilidade-pro' ); ?></th><th><?php esc_html_e( 'Movimento no banco', 'contabilidade-pro' ); ?></th><th class="acp-num"><?php esc_html_e( 'Valor', 'contabilidade-pro' ); ?></th><th class="acp-larga"><?php esc_html_e( 'O que é', 'contabilidade-pro' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $lista as $mov ) cp_ac_pc_linha_movimento( $mov, cp_ac_pendente_resposta_do_item( $empresa_id, $mov['id'] ) ); ?>
					</tbody>
				</table>
				<p class="acp-nada" data-acp-nada hidden><?php esc_html_e( 'Nada encontrado com essa procura.', 'contabilidade-pro' ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( ! $ver_respondidos && $pendentes ) cp_ac_pc_rodape_envio(); ?>
	</div>
	<?php
}

function cp_ac_pc_linha_movimento( array $mov, $resposta ) {
	$valor = (float) $mov['valor'];
	$texto = ( $valor > 0 ? '+' : '' ) . cp_ac_movel_euros( $valor, 2 );
	$data  = preg_match( '/^\d{4}-\d{2}-\d{2}/', (string) $mov['data'] ) ? date_i18n( 'd/m/Y', strtotime( substr( $mov['data'], 0, 10 ) ) ) : $mov['data'];
	// A pergunta genérica da Work não se mostra; a que a equipa escreveu, sim.
	$pergunta = trim( (string) ( $mov['pergunta'] ?? '' ) );
	if ( 'Podes esclarecer este movimento?' === $pergunta ) $pergunta = '';
	?>
	<tr data-item="<?php echo esc_attr( $mov['id'] ); ?>" data-nome="<?php echo esc_attr( $mov['descricao'] ); ?>" data-data="<?php echo esc_attr( $data ); ?>" data-valor="<?php echo esc_attr( number_format( $valor, 2, '.', '' ) ); ?>" data-valor-texto="<?php echo esc_attr( $texto ); ?>">
		<td class="acp-nq"><?php echo esc_html( $data ); ?></td>
		<td><b><?php echo esc_html( $mov['descricao'] ); ?></b><?php if ( '' !== $pergunta ) : ?><small><?php echo esc_html( $pergunta ); ?></small><?php endif; ?></td>
		<td class="acp-num"><?php echo esc_html( $texto ); ?></td>
		<td>
			<?php if ( $resposta ) : ?>
				<?php echo esc_html( $resposta['texto'] ); ?>
				<?php if ( ! empty( $resposta['anexo_url'] ) ) : ?> <a class="acp-elo" href="<?php echo esc_url( $resposta['anexo_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $resposta['anexo_nome'] ? $resposta['anexo_nome'] : __( 'Anexo', 'contabilidade-pro' ) ); ?></a><?php endif; ?>
			<?php else : ?>
				<div class="acp-resposta">
					<input type="text" data-acp-texto maxlength="1000" placeholder="<?php esc_attr_e( 'Escreva ou escolha uma resposta', 'contabilidade-pro' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: descrição do movimento */ __( 'O que é %s', 'contabilidade-pro' ), $mov['descricao'] ) ); ?>">
					<button type="button" class="ac-btn ac-btn-ghost" data-acp-escolher data-acp-vazio><?php echo cp_ac_svg( '<path d="M8 12.5 15 6a3 3 0 0 1 4.2 4.2L11 18.5a4.2 4.2 0 0 1-6-6L13 5"></path>', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Juntar fatura', 'contabilidade-pro' ); ?></button>
				</div>
				<div class="acp-acoes is-esq" data-acp-pronto hidden><span class="acp-ficheiro"></span><button type="button" class="acp-elo" data-acp-retirar><?php esc_html_e( 'Retirar', 'contabilidade-pro' ); ?></button></div>
				<div class="acp-sugestoes" data-acp-sugestoes>
					<?php foreach ( cp_ac_calc_respostas_prontas( $valor ) as $s ) : ?><button type="button" data-acp-sugestao><?php echo esc_html( $s ); ?></button><?php endforeach; ?>
				</div>
				<div class="acp-sugestoes" data-acp-iguais hidden><button type="button"></button></div>
				<p class="acp-erro" data-acp-erro role="alert" hidden></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

// ─── Extratos e SAF-T ───────────────────────────────────────────────────────

/**
 * Pura (testada): grelha do ano. $itens = [ [ linha, mes, estado ], … ], com
 * 'linha' o nome da conta (ou "SAF-T"). Devolve [ linha => [ 1..12 => item|null ] ].
 */
function cp_ac_calc_grelha_ano( array $itens, $ano ) {
	$grelha = [];
	foreach ( $itens as $i ) {
		if ( ! isset( $grelha[ $i['linha'] ] ) ) $grelha[ $i['linha'] ] = array_fill( 1, 12, null );
		if ( 0 === strpos( (string) $i['mes'], $ano . '-' ) ) $grelha[ $i['linha'] ][ (int) substr( $i['mes'], 5, 2 ) ] = $i;
	}
	return $grelha;
}

function cp_ac_vista_extratos() { cp_ac_pc_extratos_saft( 'extratos' ); }
function cp_ac_vista_saft() { cp_ac_pc_extratos_saft( 'saft' ); }

/** Um ecrã para as duas ferramentas; mostra só as que estão ligadas. */
function cp_ac_pc_extratos_saft( $vista ) {
	$empresa_id = cp_ac_empresa_ativa();
	$ligadas    = array_values( array_filter( [ 'extratos', 'saft' ], 'cp_ac_tem_ferramenta' ) );
	$itens      = [];
	if ( in_array( 'extratos', $ligadas, true ) ) {
		foreach ( cp_ac_extratos( $empresa_id ) as $i ) $itens[] = [ 'tipo' => 'extrato', 'linha' => $i['conta_nome'] ?? '' ?: __( 'Extrato', 'contabilidade-pro' ) ] + $i;
	}
	if ( in_array( 'saft', $ligadas, true ) ) {
		foreach ( cp_ac_saft( $empresa_id ) as $i ) $itens[] = [ 'tipo' => 'saft', 'linha' => __( 'SAF-T de faturação', 'contabilidade-pro' ) ] + $i;
	}
	foreach ( $itens as &$i ) {
		$r              = cp_ac_pendente_resposta_do_item( $empresa_id, $i['id'] );
		$i['estado']    = $r && 'recebido' !== $i['estado'] ? $r['estado'] : $i['estado'];
		$i['anexo_url'] = $r['anexo_url'] ?? '';
	}
	unset( $i );
	$falta = array_values( array_filter( $itens, function ( $i ) { return 'pendente' === $i['estado']; } ) );
	usort( $falta, function ( $a, $b ) { return strcmp( $a['mes'], $b['mes'] ); } );

	$textos = [
		'extratos' => __( 'Um extrato por mês e por conta bancária.', 'contabilidade-pro' ),
		'saft'     => __( 'O ficheiro SAF-T do seu programa de faturação, mês a mês.', 'contabilidade-pro' ),
	];
	cp_ac_pc_cabecalho( cp_ac_pc_rotulo( $ligadas ), 2 === count( $ligadas ) ? __( 'Um extrato por mês e por conta, e o ficheiro SAF-T do seu programa de faturação.', 'contabilidade-pro' ) : $textos[ $vista ] );
	cp_ac_render_banner_resposta_pendente();
	if ( ! $itens ) {
		cp_ac_vazio( __( 'Nada pedido de momento', 'contabilidade-pro' ), __( 'O que a Entre Números precisar vai aparecer aqui, mês a mês.', 'contabilidade-pro' ) );
		return;
	}
	?>
	<section class="ac-card acp-caixa">
		<h2><?php esc_html_e( 'Falta enviar', 'contabilidade-pro' ); ?></h2>
		<?php foreach ( $falta as $i ) cp_ac_pc_linha_checklist( $i ); ?>
		<?php if ( ! $falta ) : ?><p class="acp-ok"><?php esc_html_e( 'Tudo entregue.', 'contabilidade-pro' ); ?></p><?php endif; ?>
	</section>
	<?php
	cp_ac_pc_grelha_ano( $itens, $vista );
}

function cp_ac_pc_linha_checklist( array $i ) {
	$t = strtotime( $i['mes'] . '-01 12:00' );
	?>
	<form class="acp-linha" id="acp-<?php echo esc_attr( sanitize_html_class( $i['id'] ) ); ?>" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-acp-checklist data-max="<?php echo (int) cp_ac_envio_limites()['ficheiro']; ?>">
		<?php wp_nonce_field( 'cp_pendente_resposta', 'cp_pendente_nonce', true ); ?>
		<input type="hidden" name="action" value="cp_pendente_responder">
		<input type="hidden" name="tipo" value="<?php echo esc_attr( $i['tipo'] ); ?>">
		<input type="hidden" name="item_id" value="<?php echo esc_attr( $i['id'] ); ?>">
		<span class="acp-dia"><b class="is-mes"><?php echo esc_html( ucfirst( wp_date( 'M', $t ) ) ); ?></b><small><?php echo esc_html( substr( $i['mes'], 0, 4 ) ); ?></small></span>
		<span class="acp-texto"><b><?php echo esc_html( $i['linha'] ); ?></b><span data-acp-nota><?php echo esc_html( cp_ac_pendente_tipos_texto( $i['tipo'] ) ); ?></span></span>
		<button type="submit" class="acp-elo" name="sem_dados" value="1"><?php echo 'extrato' === $i['tipo'] ? esc_html__( 'Não houve movimento', 'contabilidade-pro' ) : esc_html__( 'Sem SAF-T este mês', 'contabilidade-pro' ); ?></button>
		<label class="ac-btn ac-btn-primary"><?php echo cp_ac_svg( '<path d="M12 16V5M7.5 9.5 12 5l4.5 4.5M5 19h14"></path>', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Enviar ficheiro', 'contabilidade-pro' ); ?><input type="file" name="anexo" class="acp-ficheiro-campo" accept="<?php echo esc_attr( cp_ac_pendente_accept( $i['tipo'] ) ); ?>"></label>
	</form>
	<?php
}

function cp_ac_pc_grelha_ano( array $itens, $vista ) {
	$anos    = cp_ac_calc_tabs_anos( $itens, (int) current_time( 'Y' ), isset( $_GET['ano'] ) ? absint( $_GET['ano'] ) : null );
	$ano     = $anos['ativo'];
	$estados = [
		'recebido'  => [ 'is-ok', '✓', __( 'Recebido', 'contabilidade-pro' ) ],
		'enviado'   => [ 'is-env', '↑', __( 'Enviado', 'contabilidade-pro' ) ],
		'sem_dados' => [ 'is-sem', '0', __( 'Sem movimento', 'contabilidade-pro' ) ],
		'pendente'  => [ 'is-falta', '!', __( 'Falta enviar', 'contabilidade-pro' ) ],
	];
	?>
	<section class="ac-card acp-caixa">
		<div class="acp-cab">
			<h2><?php echo esc_html( sprintf( /* translators: %d: ano */ __( 'O ano de %d', 'contabilidade-pro' ), $ano ) ); ?></h2>
			<?php if ( count( $anos['anos'] ) > 1 ) cp_ac_pc_escolha( array_map( function ( $a ) use ( $ano, $vista ) { return [ $a, add_query_arg( 'ano', $a, cp_ac_vista_url( $vista ) ), $a === $ano ]; }, array_reverse( $anos['anos'] ) ), __( 'Ano', 'contabilidade-pro' ) ); ?>
		</div>
		<table class="acp-grelha">
			<thead><tr><th></th><?php for ( $m = 1; $m <= 12; $m++ ) echo '<th scope="col">' . esc_html( ucfirst( mb_substr( cp_ac_cal_nome_mes( $m ), 0, 3 ) ) ) . '</th>'; ?></tr></thead>
			<tbody>
				<?php foreach ( cp_ac_calc_grelha_ano( $itens, $ano ) as $linha => $meses ) : ?>
					<tr><th scope="row"><?php echo esc_html( $linha ); ?></th>
						<?php foreach ( $meses as $m => $i ) :
							if ( ! $i ) { echo '<td><span class="acp-mes"></span></td>'; continue; }
							list( $classe, $sinal, $nome ) = $estados[ $i['estado'] ] ?? $estados['pendente'];
							$dica = $linha . ', ' . cp_ac_cal_nome_mes( $m ) . ': ' . $nome;
							$url  = 'pendente' === $i['estado'] ? '#acp-' . sanitize_html_class( $i['id'] ) : $i['anexo_url'];
							?>
							<td><?php if ( $url ) : ?><a class="acp-mes <?php echo esc_attr( $classe ); ?>" href="<?php echo esc_url( $url ); ?>"<?php echo 'pendente' === $i['estado'] ? '' : ' target="_blank" rel="noopener"'; ?> title="<?php echo esc_attr( $dica ); ?>" aria-label="<?php echo esc_attr( $dica ); ?>"><?php echo esc_html( $sinal ); ?></a><?php else : ?><span class="acp-mes <?php echo esc_attr( $classe ); ?>" role="img" title="<?php echo esc_attr( $dica ); ?>" aria-label="<?php echo esc_attr( $dica ); ?>"><?php echo esc_html( $sinal ); ?></span><?php endif; ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div class="acp-legenda" aria-hidden="true"><?php foreach ( $estados as list( $classe, $sinal, $nome ) ) echo '<span><i class="acp-mes ' . esc_attr( $classe ) . '">' . esc_html( $sinal ) . '</i>' . esc_html( $nome ) . '</span>'; ?></div>
	</section>
	<?php
}

// ─── Pagamentos ao Estado ───────────────────────────────────────────────────

/** $pedida = "AAAA-MM|id" da guia a abrir (depois de "Já paguei"). */
function cp_ac_pc_pagamentos( $empresa_id, array $meses, $pedida ) {
	$hoje = current_time( 'Y-m-d' );
	cp_ac_pc_cabecalho( __( 'Pagamentos ao Estado', 'contabilidade-pro' ), __( 'Impostos e Segurança Social, por ordem de prazo.', 'contabilidade-pro' ) );
	if ( isset( $_GET['cp_erro'] ) && 'pagamento_invalido' === $_GET['cp_erro'] ) {
		echo '<p class="acp-erro" role="alert">' . esc_html__( 'Não foi possível registar. Atualize a página e tente outra vez.', 'contabilidade-pro' ) . '</p>';
	}
	if ( ! $meses ) {
		cp_ac_vazio( __( 'Sem pagamentos publicados', 'contabilidade-pro' ), __( 'Quando houver pagamentos ao Estado a fazer, aparecem aqui com a referência e a guia.', 'contabilidade-pro' ) );
		return;
	}
	$r       = cp_ac_calc_pag_ecra( $meses, $hoje );
	$atuais  = $r['datas'] ? array_merge( ...array_values( $r['datas'] ) ) : [];
	$a_pagar = cp_ac_calc_guias_a_pagar( $meses, $hoje );
	$todas   = array_merge( $atuais, $r['anteriores'] ? array_merge( ...array_values( $r['anteriores'] ) ) : [] );
	$chave_de = function ( $g ) { return $g['mes_chave'] . '|' . $g['id']; };
	$passadas = array_map( $chave_de, $r['atrasadas'] );
	$pagas    = array_values( array_filter( $atuais, function ( $g ) { return ! empty( $g['cliente_pago_em'] ); } ) );
	$faltam   = array_values( array_filter( $atuais, function ( $g ) use ( $passadas, $chave_de ) { return empty( $g['cliente_pago_em'] ) && ! in_array( $chave_de( $g ), $passadas, true ); } ) );
	// À direita: a guia pedida ou a primeira por pagar que tenha PDF.
	$aberta = null;
	foreach ( array_merge( $r['atrasadas'], $faltam, $todas ) as $g ) {
		if ( empty( $g['anexo_url'] ) ) continue;
		if ( $pedida === $chave_de( $g ) ) { $aberta = $g; break; }
		if ( ! $aberta ) $aberta = $g;
	}
	$seccao = function ( $titulo, array $guias, $total ) use ( $empresa_id, $hoje, $aberta ) {
		echo '<div class="acp-cab"><h2>' . esc_html( $titulo ) . '</h2>' . ( $total ? '<span class="acp-valor">' . esc_html( cp_ac_movel_euros( $total, 2 ) ) . '</span>' : '' ) . '</div>';
		foreach ( $guias as $g ) cp_ac_pc_guia( $g, $empresa_id, $hoje, $aberta );
	};
	?>
	<div class="acp-colunas is-guia" data-acp-guias>
		<div class="acp-coluna">
			<?php if ( $r['atrasadas'] ) : ?>
				<section class="ac-card acp-caixa"><?php $seccao( __( 'Com o prazo passado', 'contabilidade-pro' ), $r['atrasadas'], cp_ac_movel_pag_soma( $r['atrasadas'] ) ); ?></section>
			<?php endif; ?>
			<section class="ac-card acp-caixa">
				<?php
				$seccao( __( 'Por pagar', 'contabilidade-pro' ), $faltam, cp_ac_movel_pag_soma( $a_pagar ) );
				if ( ! $faltam ) echo '<p class="acp-ok">' . esc_html__( 'Não há pagamentos com prazo por cumprir.', 'contabilidade-pro' ) . '</p>';
				foreach ( $r['vazios'] as $chave ) {
					/* translators: %s: mês */
					echo '<p class="acp-nota">' . esc_html( sprintf( __( 'Não há pagamentos ao Estado em %s.', 'contabilidade-pro' ), cp_ac_mes_extenso( $chave ) ) ) . '</p>';
				}
				?>
			</section>
			<?php if ( $pagas ) : ?>
				<section class="ac-card acp-caixa"><?php $seccao( __( 'Indicou que já pagou', 'contabilidade-pro' ), $pagas, 0 ); ?></section>
			<?php endif; ?>
			<?php if ( $r['anteriores'] ) : ?>
				<section class="ac-card acp-caixa">
					<h2><?php esc_html_e( 'Meses anteriores', 'contabilidade-pro' ); ?></h2>
					<?php foreach ( $r['anteriores'] as $chave => $guias ) : ?>
						<details class="acp-abre"<?php echo $guias && 0 === strpos( $pedida, $chave . '|' ) ? ' open' : ''; ?>>
							<summary><?php echo esc_html( cp_ac_movel_mes_titulo( $chave ) ); ?><span class="acp-valor"><?php echo esc_html( $guias ? cp_ac_movel_euros( cp_ac_movel_pag_soma( $guias ), 2 ) : __( 'Sem pagamentos', 'contabilidade-pro' ) ); ?></span></summary>
							<?php foreach ( $guias as $g ) cp_ac_pc_guia( $g, $empresa_id, $hoje, $aberta, true ); ?>
						</details>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>
		</div>
		<?php cp_ac_pc_visor_guia( $aberta ); ?>
	</div>
	<?php
}

function cp_ac_pc_guia_titulo( array $g ) {
	return ( $g['nome'] ?: $g['imposto'] ) . ', ' . cp_ac_mes_extenso( $g['mes_chave'] );
}

function cp_ac_pc_guia( array $g, $empresa_id, $hoje, $aberta, $anterior = false ) {
	$data     = (string) ( $g['data_limite'] ?? '' );
	$indicada = ! empty( $g['cliente_pago_em'] );
	$copiar   = function ( $rotulo, $texto, $valor ) {
		echo '<button type="button" class="acp-copiar" data-acp-copiar="' . esc_attr( $valor ) . '" title="' . esc_attr__( 'Copiar', 'contabilidade-pro' ) . '"><small>' . esc_html( $rotulo ) . '</small>' . esc_html( $texto ) . '</button>';
	};
	if ( $indicada ) {
		$nota = cp_ac_mes_extenso( $g['mes_chave'] );
	} elseif ( '' === $data ) {
		$nota = __( 'Sem prazo indicado', 'contabilidade-pro' );
	} elseif ( $anterior || ! empty( $g['pago'] ) ) {
		// "pago" (CentralGest) não se diz ao cliente: só deixa de haver contagem.
		/* translators: %s: data */
		$nota = sprintf( __( 'Prazo: %s', 'contabilidade-pro' ), cp_ac_pag_data( $data ) );
	} else {
		$nota = cp_ac_movel_pag_prazo( cp_ac_cal_dias_ate( $data, $hoje ) );
	}
	$na_mostra = $aberta && $aberta['mes_chave'] === $g['mes_chave'] && $aberta['id'] === $g['id'];
	?>
	<div class="acp-guia<?php echo $na_mostra ? ' is-aberta' : ''; ?>">
		<div class="acp-guia-cab">
			<?php cp_ac_pc_dia( $data ); ?>
			<span class="acp-texto"><b><?php echo esc_html( $g['nome'] ?: $g['imposto'] ); ?></b><span><?php echo esc_html( $nota ); ?></span></span>
			<span class="acp-valor"><?php echo esc_html( cp_ac_movel_euros( $g['montante'], 2 ) ); ?></span>
		</div>
		<div class="acp-guia-acoes">
			<span class="acp-copias">
			<?php
			if ( ! $indicada ) {
				if ( ! empty( $g['entidade'] ) ) $copiar( __( 'Entidade', 'contabilidade-pro' ), $g['entidade'], $g['entidade'] );
				if ( ! empty( $g['referencia'] ) ) $copiar( __( 'Referência', 'contabilidade-pro' ), $g['referencia'], preg_replace( '/\s+/', '', $g['referencia'] ) );
				$copiar( __( 'Valor', 'contabilidade-pro' ), cp_ac_movel_euros( $g['montante'], 2 ), number_format( (float) $g['montante'], 2, ',', '' ) );
			}
			?>
			</span>
			<?php if ( ! empty( $g['anexo_url'] ) ) : ?><button type="button" class="acp-elo" data-acp-guia="<?php echo esc_url( $g['anexo_url'] ); ?>" data-titulo="<?php echo esc_attr( cp_ac_pc_guia_titulo( $g ) ); ?>"><?php esc_html_e( 'Ver guia', 'contabilidade-pro' ); ?></button><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'cp_pagamento_indicar', 'cp_pagamento_nonce' ); ?>
				<input type="hidden" name="action" value="cp_pagamento_indicar">
				<input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>">
				<input type="hidden" name="mes" value="<?php echo esc_attr( $g['mes_chave'] ); ?>">
				<input type="hidden" name="guia_id" value="<?php echo esc_attr( $g['id'] ); ?>">
				<?php if ( ! $indicada ) : ?>
					<input type="hidden" name="pago" value="1">
					<button type="submit" class="ac-btn <?php echo $anterior ? 'ac-btn-ghost' : 'ac-btn-primary'; ?>"><?php esc_html_e( 'Já paguei', 'contabilidade-pro' ); ?></button>
				<?php else : ?>
					<span class="ac-badge ac-badge-green"><?php echo esc_html( sprintf( /* translators: %s: data */ __( 'Pago em %s', 'contabilidade-pro' ), mysql2date( 'd/m', $g['cliente_pago_em'] ) ) ); ?></span>
					<button type="submit" class="acp-elo"><?php esc_html_e( 'Desfazer', 'contabilidade-pro' ); ?></button>
				<?php endif; ?>
			</form>
		</div>
	</div>
	<?php
}

function cp_ac_pc_visor_guia( $g ) {
	$url    = $g['anexo_url'] ?? '';
	$titulo = $g ? cp_ac_pc_guia_titulo( $g ) : __( 'Guia de pagamento', 'contabilidade-pro' );
	?>
	<section class="ac-card acp-caixa acp-visor" data-acp-visor>
		<div class="acp-cab"><h2><?php echo esc_html( $titulo ); ?></h2>
			<?php if ( $url ) : ?><span class="acp-acoes"><a class="acp-elo" data-acp-visor-url href="<?php echo esc_url( $url ); ?>" download><?php esc_html_e( 'Descarregar', 'contabilidade-pro' ); ?></a><a class="acp-elo" data-acp-visor-url href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Abrir noutro separador', 'contabilidade-pro' ); ?></a></span><?php endif; ?>
		</div>
		<?php if ( $url ) : ?>
			<div class="acp-visor-corpo" data-src="<?php echo esc_url( $url ); ?>"></div>
		<?php else : ?>
			<p class="acp-nota"><?php esc_html_e( 'As guias ainda não estão disponíveis.', 'contabilidade-pro' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}

// ─── Recibos de vencimento ──────────────────────────────────────────────────

/** Pura (testada): recibos por mês ('AAAA-MM' => lista por nome), mais recente primeiro. */
function cp_ac_calc_recibos_por_mes( array $recibos ) {
	$meses = [];
	foreach ( $recibos as $r ) $meses[ sprintf( '%04d-%02d', (int) $r['ano'], (int) $r['mes'] ) ][] = $r;
	krsort( $meses );
	foreach ( $meses as &$lista ) usort( $lista, function ( $a, $b ) { return strcasecmp( $a['nome_emp'], $b['nome_emp'] ); } );
	unset( $lista );
	return $meses;
}

/** $grupos = por colaborador, já ordenados (cp_ac_vista_recibos_vencimento()). */
function cp_ac_pc_recibos( array $recibos, array $grupos ) {
	$url      = cp_ac_vista_url( 'recibos_vencimento' );
	$por_nome = isset( $_GET['por'] ) && 'colaborador' === $_GET['por'];
	$blocos   = [];
	if ( $por_nome ) {
		foreach ( $grupos as $g ) $blocos[] = [ $g['nome_emp'], $g['itens'] ];
	} else {
		foreach ( cp_ac_calc_recibos_por_mes( $recibos ) as $mes => $lista ) $blocos[] = [ cp_ac_movel_mes_titulo( $mes ), $lista ];
	}
	?>
	<div class="acp-barra">
		<?php cp_ac_pc_escolha( [ [ __( 'Por mês', 'contabilidade-pro' ), $url, ! $por_nome ], [ __( 'Por colaborador', 'contabilidade-pro' ), add_query_arg( 'por', 'colaborador', $url ), $por_nome ] ], __( 'Agrupar', 'contabilidade-pro' ) ); ?>
	</div>
	<section class="ac-card acp-caixa">
		<?php foreach ( $blocos as $k => list( $titulo, $lista ) ) : ?>
			<details class="acp-abre"<?php echo 0 === $k ? ' open' : ''; ?>>
				<summary><?php echo esc_html( $titulo ); ?><span class="acp-valor"><?php echo esc_html( sprintf( /* translators: %d: quantos */ _n( '%d recibo', '%d recibos', count( $lista ), 'contabilidade-pro' ), count( $lista ) ) ); ?></span></summary>
				<?php foreach ( $lista as $r ) :
					$nome = $por_nome ? cp_ac_movel_mes_titulo( sprintf( '%04d-%02d', (int) $r['ano'], (int) $r['mes'] ) ) : $r['nome_emp'];
					?>
					<div class="acp-linha">
						<span class="acp-texto"><b><?php echo esc_html( $nome ); ?></b><span><?php echo esc_html( $r['tipo_processamento'] ); ?></span></span>
						<?php if ( ! empty( $r['anexo_url'] ) ) : ?>
							<a class="ac-btn ac-btn-ghost" href="<?php echo esc_url( $r['anexo_url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: nome, 2: mês ou colaborador */ __( 'Abrir recibo: %1$s, %2$s', 'contabilidade-pro' ), $nome, $titulo ) ); ?>"><?php esc_html_e( 'Abrir recibo', 'contabilidade-pro' ); ?></a>
						<?php elseif ( ! empty( $r['ficheiro_removido'] ) ) : ?>
							<span class="acp-nota" title="<?php esc_attr_e( 'O PDF deste recibo foi retirado do site. Peça-nos uma cópia se precisar.', 'contabilidade-pro' ); ?>"><?php esc_html_e( 'PDF retirado', 'contabilidade-pro' ); ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</details>
		<?php endforeach; ?>
	</section>
	<?php
}
