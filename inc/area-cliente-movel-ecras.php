<?php
/**
 * Área de Cliente — ecrãs do telemóvel novo (v2.9.0).
 *
 * Só até 860px: "Pedidos" (Documentos em Falta,
 * Extratos e SAF-T numa lista só), recibos por colaborador e equipa. No
 * computador continuam as vistas de sempre, dentro de .acm-so-computador.
 * Os envios usam os mesmos formulários e o mesmo admin-post.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Pedidos ────────────────────────────────────────────────────────────────

/** Ferramentas que o telemóvel junta em "Pedidos". */
function cp_ac_pedidos_ferramentas() {
	return [ 'documentos_em_falta', 'extratos', 'saft' ];
}

/**
 * Pura (testada): fila de vistas de um separador. As ferramentas de "Pedidos"
 * ficam num item só, que abre a primeira com algo por enviar.
 * → [ [ 'vistas' => [], 'destino' => '', 'n' => 0 ], … ]
 */
function cp_ac_calc_fila_vistas( array $vistas, array $contagens = [] ) {
	$fila = [];
	$i    = null;
	foreach ( $vistas as $v ) {
		$n = isset( $contagens[ $v ] ) ? (int) $contagens[ $v ] : 0;
		if ( null !== $i && in_array( $v, cp_ac_pedidos_ferramentas(), true ) ) {
			if ( $n && ! $fila[ $i ]['n'] ) $fila[ $i ]['destino'] = $v;
			$fila[ $i ]['vistas'][] = $v;
			$fila[ $i ]['n']       += $n;
			continue;
		}
		$fila[] = [ 'vistas' => [ $v ], 'destino' => $v, 'n' => $n ];
		if ( in_array( $v, cp_ac_pedidos_ferramentas(), true ) ) $i = count( $fila ) - 1;
	}
	return $fila;
}

/**
 * Pura (testada): o que mostrar em "Pedidos". $filtro: enviar (omissão),
 * entregues ou todos; $mes 'AAAA-MM' ou '' (um mês que já não tem nada nesse
 * filtro conta como todos). Mais recente primeiro.
 */
function cp_ac_calc_pedidos( array $itens, $filtro, $mes ) {
	$filtro     = in_array( $filtro, [ 'entregues', 'todos' ], true ) ? $filtro : 'enviar';
	$por_enviar = array_filter( $itens, function ( $i ) { return 'pendente' === $i['estado']; } );
	$lista      = 'todos' === $filtro ? $itens : ( 'enviar' === $filtro ? $por_enviar : array_diff_key( $itens, $por_enviar ) );
	$meses      = array_values( array_unique( array_filter( array_column( $lista, 'mes' ) ) ) );
	rsort( $meses );
	$mes = in_array( $mes, $meses, true ) ? $mes : '';
	if ( '' !== $mes ) $lista = array_filter( $lista, function ( $i ) use ( $mes ) { return $i['mes'] === $mes; } );
	$lista = array_values( $lista );
	usort( $lista, function ( $a, $b ) { return strcmp( $b['mes'], $a['mes'] ); } );
	return [ 'filtro' => $filtro, 'mes' => $mes, 'meses' => $meses, 'itens' => $lista, 'por_enviar' => count( $por_enviar ) ];
}

/** Pedidos da empresa, das ferramentas ligadas, todos no mesmo formato. */
function cp_ac_pedidos_itens( $empresa_id, array $ligadas ) {
	$itens = [];
	if ( in_array( 'documentos_em_falta', $ligadas, true ) ) {
		$docs = [];
		foreach ( cp_ac_pendentes_documentos( $empresa_id ) as $doc ) {
			$r = cp_ac_pendente_resposta_do_item( $empresa_id, $doc['id'] );
			$docs[ $doc['id'] ] = [ 'estado' => $r ? 'enviado' : 'pendente', 'anexo_url' => $r['anexo_url'] ?? '', 'motivo' => $r['motivo'] ?? '' ] + $doc;
		}
		foreach ( cp_ac_pendentes_documentos_tratados( $empresa_id ) as $doc ) {
			if ( ! isset( $docs[ $doc['id'] ] ) ) $docs[ $doc['id'] ] = $doc;
		}
		foreach ( $docs as $doc ) {
			$nome      = ! empty( $doc['nome'] ) ? $doc['nome'] : ( $doc['titulo'] ?? '' );
			$documento = trim( ( $doc['tipo'] ?? '' ) . ' ' . ( $doc['numero'] ?? '' ) );
			$itens[]   = [
				'ferramenta' => 'documentos_em_falta',
				'tipo'       => 'documento',
				'id'         => $doc['id'],
				'mes'        => cp_ac_calc_mes_valido( $doc['mes'] ?? '' ),
				'titulo'     => $nome,
				'detalhe'    => implode( ' · ', array_filter( [ $documento, ! empty( $doc['data'] ) ? cp_ac_movel_dia( gmdate( 'Y-m-d', strtotime( $doc['data'] ) ) ) : '', ! empty( $doc['nif'] ) ? 'NIF ' . $doc['nif'] : '' ] ) ),
				'valor'      => isset( $doc['valor'] ) ? cp_ac_movel_euros( $doc['valor'], 2 ) : '',
				'estado'     => $doc['estado'],
				'anexo_url'  => $doc['anexo_url'] ?? '',
				'motivo'     => 'enviado' === $doc['estado'] ? cp_ac_pendente_motivos()[ $doc['motivo'] ?? '' ] ?? '' : '',
			];
		}
	}
	$contas = in_array( 'extratos', $ligadas, true ) ? cp_ac_contas_bancarias( $empresa_id ) : [];
	foreach ( [ 'extratos' => 'extrato', 'saft' => 'saft' ] as $ferramenta => $tipo ) {
		if ( ! in_array( $ferramenta, $ligadas, true ) ) continue;
		foreach ( 'saft' === $tipo ? cp_ac_saft( $empresa_id ) : cp_ac_extratos( $empresa_id ) as $item ) {
			$r       = cp_ac_pendente_resposta_do_item( $empresa_id, $item['id'] );
			$itens[] = [
				'ferramenta' => $ferramenta,
				'tipo'       => $tipo,
				'id'         => $item['id'],
				'mes'        => cp_ac_calc_mes_valido( $item['mes'] ),
				'titulo'     => cp_ac_movel_mes_titulo( $item['mes'] ),
				'detalhe'    => 'saft' === $tipo ? __( 'Ficheiro da faturação', 'contabilidade-pro' ) : (string) ( $contas[ $item['conta_id'] ] ?? '' ),
				'valor'      => '',
				'estado'     => $r && 'recebido' !== $item['estado'] ? $r['estado'] : $item['estado'],
				'anexo_url'  => $r['anexo_url'] ?? '',
			];
		}
	}
	return $itens;
}

/** "Novembro de 2026" */
function cp_ac_movel_mes_titulo( $mes ) {
	$t = cp_ac_mes_extenso( $mes );
	return '' === $t ? (string) $mes : mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
}

/** Lista única de pedidos; $vista (a ferramenta do endereço) vem primeiro. */
function cp_ac_movel_pedidos( $vista ) {
	$id         = cp_ac_empresa_ativa();
	$f          = cp_ac_ferramentas();
	$ligadas    = array_values( array_intersect( cp_ac_pedidos_ferramentas(), cp_ac_movel_dados()['ativas'] ) );
	$varias     = count( $ligadas ) > 1;
	$com_motivos = cp_ac_pendentes_aceita_motivos( $id );
	$itens      = cp_ac_pedidos_itens( $id, $ligadas );
	$p          = cp_ac_calc_pedidos(
		$itens,
		isset( $_GET['pedidos'] ) ? sanitize_key( wp_unslash( $_GET['pedidos'] ) ) : '',
		isset( $_GET['pmes'] ) ? sanitize_text_field( wp_unslash( $_GET['pmes'] ) ) : ''
	);
	$url        = function ( $filtro, $mes = '' ) use ( $vista ) {
		return add_query_arg( array_filter( [ 'pedidos' => 'enviar' === $filtro ? '' : $filtro, 'pmes' => $mes ] ), cp_ac_vista_url( $vista ) );
	};
	$filtros    = [ 'enviar' => __( 'Por enviar', 'contabilidade-pro' ), 'entregues' => __( 'Entregues', 'contabilidade-pro' ), 'todos' => __( 'Todos', 'contabilidade-pro' ) ];
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php echo esc_html( $varias ? __( 'Pedidos', 'contabilidade-pro' ) : $f[ $vista ]['label'] ); ?></h1>
		<p class="acm-sub"><?php esc_html_e( 'O que precisamos que nos envie.', 'contabilidade-pro' ); ?></p>
		<?php cp_ac_render_banner_resposta_pendente(); ?>
		<?php if ( ! $itens ) : ?>
			<?php cp_ac_vazio( __( 'Sem pedidos de momento', 'contabilidade-pro' ), __( 'O que a Entre Números precisar de si vai aparecer aqui, mês a mês.', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
			<div class="ac-bo-filtros">
				<?php foreach ( $filtros as $chave => $rotulo ) : ?>
					<a class="ac-bo-chip<?php echo $chave === $p['filtro'] ? ' is-on' : ''; ?>"<?php echo $chave === $p['filtro'] ? ' aria-current="true"' : ''; ?> href="<?php echo esc_url( $url( $chave ) ); ?>"><?php echo esc_html( $rotulo . ( 'enviar' === $chave && $p['por_enviar'] ? ' (' . $p['por_enviar'] . ')' : '' ) ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $p['meses'] ) > 1 ) : ?>
				<select class="acm-meses" aria-label="<?php esc_attr_e( 'Mês', 'contabilidade-pro' ); ?>" data-acm-ir>
					<option value="<?php echo esc_url( $url( $p['filtro'] ) ); ?>"><?php esc_html_e( 'Todos os meses', 'contabilidade-pro' ); ?></option>
					<?php foreach ( $p['meses'] as $m ) : ?>
						<option value="<?php echo esc_url( $url( $p['filtro'], $m ) ); ?>"<?php selected( $m, $p['mes'] ); ?>><?php echo esc_html( cp_ac_movel_mes_titulo( $m ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<?php if ( ! $p['itens'] ) : ?>
				<?php 'enviar' === $p['filtro']
					? cp_ac_vazio( __( 'Nada por enviar', 'contabilidade-pro' ), __( 'Avisamos quando precisarmos de um documento.', 'contabilidade-pro' ) )
					: cp_ac_vazio( __( 'Ainda não há pedidos entregues', 'contabilidade-pro' ) ); ?>
			<?php endif; ?>
			<?php foreach ( array_unique( array_merge( array_intersect( [ $vista ], $ligadas ), $ligadas ) ) as $ferramenta ) :
				$grupo = array_filter( $p['itens'], function ( $i ) use ( $ferramenta ) { return $i['ferramenta'] === $ferramenta; } );
				if ( ! $grupo ) continue;
				?>
				<section>
					<?php if ( $varias ) : ?><h2 class="acm-titulo"><?php echo esc_html( $f[ $ferramenta ]['label'] ); ?></h2><?php endif; ?>
					<div class="ac-card acm-cartao"><?php foreach ( $grupo as $item ) cp_ac_movel_pedido( $item, $com_motivos ); ?></div>
				</section>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
	<?php
}

/** Um pedido: por enviar abre o formulário ali mesmo; entregue mostra o estado. */
function cp_ac_movel_pedido( $item, $com_motivos = false ) {
	$motivo = $item['motivo'] ?? '';
	$texto  = '<span class="acm-texto"><b>' . esc_html( $item['titulo'] ) . '</b>' . ( '' !== $item['detalhe'] ? '<span>' . esc_html( $item['detalhe'] ) . '</span>' : '' ) . ( '' !== $item['valor'] ? '<span class="acm-pedido-valor">' . esc_html( $item['valor'] ) . '</span>' : '' ) . ( '' !== $motivo ? '<span class="acm-resposta">' . esc_html( $motivo ) . '</span>' : '' ) . '</span>';
	// phpcs:disable WordPress.Security.EscapeOutput -- $texto já vem escapado
	if ( 'pendente' !== $item['estado'] ) {
		list( $rotulo, $cor ) = [
			'enviado'   => [ '' !== $motivo ? __( 'Respondido', 'contabilidade-pro' ) : __( 'Enviado', 'contabilidade-pro' ), 'blue' ],
			'recebido'  => [ __( 'Recebido', 'contabilidade-pro' ), 'green' ],
			'tratado'   => [ __( 'Tratado', 'contabilidade-pro' ), 'green' ],
			'sem_dados' => [ __( 'Sem dados', 'contabilidade-pro' ), 'blue' ],
		][ $item['estado'] ] ?? [ $item['estado'], 'blue' ];
		$fim = '<span class="ac-badge ac-badge-' . $cor . '">' . esc_html( $rotulo ) . '</span>';
		if ( $item['anexo_url'] ) {
			echo '<a class="acm-linha" href="' . esc_url( $item['anexo_url'] ) . '" target="_blank" rel="noopener">' . $texto . $fim . '<span class="acm-seta">' . cp_ac_svg( '<path d="m9 6 6 6-6 6"></path>', 18 ) . '</span></a>';
		} else {
			echo '<div class="acm-linha">' . $texto . $fim . '</div>';
		}
		return;
	}
	?>
	<details class="acm-abre">
		<summary class="acm-linha"><?php echo $texto; ?><span class="acm-enviar"><?php esc_html_e( 'Enviar', 'contabilidade-pro' ); ?></span></summary>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acm-abre-corpo" data-cp-drop>
			<?php wp_nonce_field( 'cp_pendente_resposta', 'cp_pendente_nonce' ); ?>
			<input type="hidden" name="action" value="cp_pendente_responder">
			<input type="hidden" name="tipo" value="<?php echo esc_attr( $item['tipo'] ); ?>">
			<input type="hidden" name="item_id" value="<?php echo esc_attr( $item['id'] ); ?>">
			<?php cp_ac_render_anexo_pendente( $item['tipo'], true, __( 'Escolher ficheiro', 'contabilidade-pro' ) ); ?>
			<button class="ac-btn ac-btn-primary" type="submit"><?php esc_html_e( 'Enviar', 'contabilidade-pro' ); ?></button>
			<?php if ( 'documento' !== $item['tipo'] ) : ?>
				<button class="ac-btn ac-btn-ghost" type="submit" name="sem_dados" value="1"><?php echo 'extrato' === $item['tipo'] ? esc_html__( 'Não houve movimento', 'contabilidade-pro' ) : esc_html__( 'Sem SAF-T este mês', 'contabilidade-pro' ); ?></button>
			<?php elseif ( $com_motivos ) : ?>
				<details class="acm-motivos">
					<summary><?php esc_html_e( 'Não tem esta fatura?', 'contabilidade-pro' ); ?></summary>
					<p><?php esc_html_e( 'Escolha uma resposta. Segue logo para a nossa equipa.', 'contabilidade-pro' ); ?></p>
					<?php foreach ( cp_ac_pendente_motivos() as $chave => $rotulo ) : ?>
						<button class="ac-btn ac-btn-ghost" type="submit" name="motivo" value="<?php echo esc_attr( $chave ); ?>"><?php echo esc_html( $rotulo ); ?></button>
					<?php endforeach; ?>
				</details>
			<?php endif; ?>
		</form>
	</details>
	<?php
	// phpcs:enable
}

// ─── Pessoal ────────────────────────────────────────────────────────────────

/** Recibos: uma linha por colaborador, que abre os meses. $grupos já ordenados. */
function cp_ac_movel_recibos( array $grupos ) {
	?>
	<div class="ac-card acm-cartao acm-so-movel">
		<?php foreach ( $grupos as $grupo ) :
			$n      = count( $grupo['itens'] );
			$ultimo = cp_ac_mes_extenso( sprintf( '%04d-%02d', $grupo['itens'][0]['ano'], $grupo['itens'][0]['mes'] ) );
			?>
			<details class="acm-abre"<?php echo 1 === count( $grupos ) ? ' open' : ''; ?>>
				<summary class="acm-linha">
					<span class="acm-texto"><b><?php echo esc_html( $grupo['nome_emp'] ); ?></b><span><?php echo esc_html( sprintf( 1 === $n ? '%d recibo' : '%d recibos', $n ) . ' · ' . sprintf( /* translators: %s: mês */ __( 'último: %s', 'contabilidade-pro' ), $ultimo ) ); ?></span></span>
					<?php cp_ac_movel_chevron(); ?>
				</summary>
				<div class="acm-sublista">
					<?php foreach ( $grupo['itens'] as $r ) :
						$titulo = cp_ac_movel_mes_titulo( sprintf( '%04d-%02d', $r['ano'], $r['mes'] ) );
						$dentro = '<span class="acm-texto"><b>' . esc_html( $titulo ) . '</b><span>' . esc_html( $r['tipo_processamento'] ?? '' ) . '</span></span>';
						// phpcs:disable WordPress.Security.EscapeOutput -- $dentro já vem escapado
						if ( ! empty( $r['anexo_url'] ) ) : ?>
							<a class="acm-linha" href="<?php echo esc_url( $r['anexo_url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: mês */ __( 'Descarregar o recibo de %s', 'contabilidade-pro' ), $titulo ) ); ?>"><?php echo $dentro; ?><span class="acm-seta"><?php echo cp_ac_svg( '<path d="M12 4v10M8 10.5 12 14l4-3.5"></path><path d="M5 17v1.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V17"></path>', 19 ); ?></span></a>
						<?php else : ?>
							<div class="acm-linha"><?php echo $dentro; ?><?php if ( ! empty( $r['ficheiro_removido'] ) ) : ?><span class="acm-nota-fim"><?php esc_html_e( 'PDF retirado', 'contabilidade-pro' ); ?></span><?php endif; ?></div>
						<?php endif;
						// phpcs:enable
					endforeach; ?>
				</div>
			</details>
		<?php endforeach; ?>
	</div>
	<?php
}

/** Equipa: ativos à vista, inativos recolhidos; tocar mostra a ficha. */
function cp_ac_movel_equipa( array $lista ) {
	$ativos   = array_filter( $lista, function ( $c ) { return ! empty( $c['ativo'] ); } );
	$inativos = array_diff_key( $lista, $ativos );
	?>
	<section class="acm-so-movel">
		<h2 class="acm-titulo"><?php esc_html_e( 'Equipa', 'contabilidade-pro' ); ?></h2>
		<div class="ac-card acm-cartao">
			<?php foreach ( $ativos as $c ) cp_ac_movel_colaborador( $c ); ?>
			<?php if ( $inativos ) : ?>
				<details class="acm-abre">
					<summary class="acm-linha"><span class="acm-texto"><b><?php echo esc_html( sprintf( /* translators: %d: quantos */ __( 'Inativos (%d)', 'contabilidade-pro' ), count( $inativos ) ) ); ?></b></span><?php cp_ac_movel_chevron(); ?></summary>
					<div class="acm-sublista"><?php foreach ( $inativos as $c ) cp_ac_movel_colaborador( $c ); ?></div>
				</details>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

function cp_ac_movel_colaborador( $c ) {
	$ficha = array_filter( [
		__( 'Nº', 'contabilidade-pro' )         => $c['numero'] ?? '',
		__( 'NIF', 'contabilidade-pro' )        => $c['nif'] ?? '',
		__( 'Email', 'contabilidade-pro' )      => $c['email'] ?? '',
		__( 'Localidade', 'contabilidade-pro' ) => $c['localidade'] ?? '',
	] );
	?>
	<details class="acm-abre">
		<summary class="acm-linha"><span class="acm-texto"><b><?php echo esc_html( $c['nome'] ); ?></b><?php if ( ! empty( $c['categoria'] ) ) : ?><span><?php echo esc_html( $c['categoria'] ); ?></span><?php endif; ?></span><?php cp_ac_movel_chevron(); ?></summary>
		<dl class="acm-ficha">
			<?php foreach ( $ficha as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?>
			<?php if ( ! $ficha ) : ?><div><dt><?php esc_html_e( 'Sem mais dados registados.', 'contabilidade-pro' ); ?></dt></div><?php endif; ?>
		</dl>
	</details>
	<?php
}

function cp_ac_movel_chevron() {
	echo '<span class="acm-seta acm-chevron">' . cp_ac_svg( '<path d="m6 9 6 6 6-6"></path>', 18 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Botão (só telemóvel) que abre o formulário $alvo em ecrã inteiro (:target). */
function cp_ac_movel_botao_novo( $vista, $alvo, $rotulo ) {
	echo '<a class="ac-btn acm-botao acm-novo acm-so-movel" href="' . esc_url( cp_ac_vista_url( $vista ) . $alvo ) . '">' . esc_html( $rotulo ) . '</a>';
}
