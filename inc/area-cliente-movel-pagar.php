<?php
/**
 * Área de Cliente — separador "Pagar" no telemóvel: Pagamentos ao Estado,
 * Conta corrente e Calendário.
 *
 * Só até 860px (.acm-so-movel). No computador continuam as vistas de sempre,
 * dentro de .acm-so-computador. O "Já paguei" usa o mesmo formulário e o
 * mesmo admin-post; a folha de um pagamento está em ac-app.js.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Pagamentos ao Estado ───────────────────────────────────────────────────

/**
 * Pura (testada): o que o telemóvel mostra em cada sítio.
 * 'datas'      prazo => guias (meses atuais e prazos deste mês ou depois; sem prazo no fim)
 * 'anteriores' 'AAAA-MM' => guias dos outros meses, mais recente primeiro
 * 'vazios'     meses atuais publicados sem pagamentos
 * 'totais'     'AAAA-MM' => total do mês, dos meses que aparecem em 'datas'
 * 'atrasadas'  guias de 'datas' com o prazo passado e por tratar
 */
function cp_ac_calc_pag_ecra( array $meses, $hoje ) {
	$atual = substr( $hoje, 0, 7 );
	$r     = [ 'datas' => [], 'anteriores' => [], 'vazios' => [], 'totais' => [], 'atrasadas' => [] ];
	foreach ( $meses as $chave => $m ) {
		$guias = (array) ( $m['guias'] ?? [] );
		if ( ! $guias ) {
			if ( (string) $chave >= $atual ) $r['vazios'][] = (string) $chave;
			else $r['anteriores'][ $chave ] = [];
			continue;
		}
		foreach ( $guias as $g ) {
			$data           = (string) ( $g['data_limite'] ?? '' );
			$g['mes_chave'] = (string) $chave;
			if ( (string) $chave < $atual && substr( $data, 0, 7 ) < $atual ) {
				$r['anteriores'][ $chave ][] = $g;
				continue;
			}
			$r['datas'][ '' === $data ? '9999' : $data ][] = $g;
			$r['totais'][ $chave ] = array_sum( array_map( function ( $x ) { return (float) ( $x['montante'] ?? 0 ); }, $guias ) );
			if ( '' !== $data && $data < $hoje && empty( $g['pago'] ) && empty( $g['cliente_pago_em'] ) ) $r['atrasadas'][] = $g;
		}
	}
	ksort( $r['datas'], SORT_STRING );
	krsort( $r['anteriores'] );
	return $r;
}

function cp_ac_movel_pag_soma( array $guias ) {
	return array_sum( array_map( function ( $g ) { return (float) ( $g['montante'] ?? 0 ); }, $guias ) );
}

/** "Hoje", "Amanhã", "Daqui a 4 dias" ou "O prazo passou há 3 dias". */
function cp_ac_movel_pag_prazo( $dias ) {
	if ( null === $dias || $dias >= 0 ) return cp_ac_cal_texto_dias( $dias );
	/* translators: %d: número de dias */
	return -1 === $dias ? __( 'O prazo passou há 1 dia', 'contabilidade-pro' ) : sprintf( __( 'O prazo passou há %d dias', 'contabilidade-pro' ), -$dias );
}

/** Linha de uma guia; os data-* e o <template> são o que a folha (ac-app.js) mostra. */
function cp_ac_movel_pag_linha( array $g, $empresa_id, $hoje, $anterior = false ) {
	$data     = (string) ( $g['data_limite'] ?? '' );
	$indicada = ! empty( $g['cliente_pago_em'] );
	$dias     = '' !== $data ? cp_ac_cal_dias_ate( $data, $hoje ) : null;
	$nome     = $g['nome'] ?: $g['imposto'];
	$cor      = '';
	/* translators: %s: data */
	$detalhe  = '' !== $data ? sprintf( __( 'Prazo: %s', 'contabilidade-pro' ), cp_ac_movel_dia( $data ) ) : __( 'Sem prazo indicado', 'contabilidade-pro' );
	if ( $indicada ) {
		$cor     = 'is-verde';
		$detalhe = __( 'Indicou que já pagou', 'contabilidade-pro' );
	} elseif ( ! $anterior && empty( $g['pago'] ) && null !== $dias ) {
		// "pago" (CentralGest) não se diz ao cliente: só deixa de haver contagem.
		$cor     = $dias <= 7 ? 'is-ambar' : '';
		$detalhe = cp_ac_movel_pag_prazo( $dias );
	}
	$valor = cp_ac_movel_euros( $g['montante'], 2 );
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<button type="button" class="acm-linha ac-pag-linha" aria-haspopup="dialog"
		data-titulo="<?php echo esc_attr( $nome ); ?>"
		data-valor="<?php echo esc_attr( $valor ); ?>"
		data-prazo="<?php echo esc_attr( cp_ac_movel_dia( $data ) ); ?>"
		data-entidade="<?php echo esc_attr( $g['entidade'] ?? '' ); ?>"
		data-referencia="<?php echo esc_attr( $g['referencia'] ?? '' ); ?>"
		data-pdf="<?php echo esc_url( $g['anexo_url'] ?? '' ); ?>">
		<span class="acm-icone <?php echo esc_attr( $cor ); ?>"><?php echo cp_ac_svg( $indicada ? '<path d="m5 12.5 4.5 4.5L19 7.5"></path>' : cp_ac_ferramenta_icone( 'pagamentos' ), 21 ); ?></span>
		<span class="acm-texto"><b><?php echo esc_html( $nome ); ?></b><span><?php echo esc_html( $detalhe ); ?></span></span>
		<span class="acm-valor"><?php echo esc_html( $valor ); ?></span>
		<span class="acm-seta"><?php echo cp_ac_svg( '<path d="m9 6 6 6-6 6"></path>', 18 ); ?></span>
		<template>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'cp_pagamento_indicar', 'cp_pagamento_nonce' ); ?>
				<input type="hidden" name="action" value="cp_pagamento_indicar">
				<input type="hidden" name="empresa_id" value="<?php echo esc_attr( $empresa_id ); ?>">
				<input type="hidden" name="mes" value="<?php echo esc_attr( $g['mes_chave'] ); ?>">
				<input type="hidden" name="guia_id" value="<?php echo esc_attr( $g['id'] ); ?>">
				<?php if ( ! $indicada ) : ?>
					<input type="hidden" name="pago" value="1">
					<button type="submit" class="ac-btn acm-botao ac-pag-btn"><?php esc_html_e( 'Já paguei', 'contabilidade-pro' ); ?></button>
				<?php else : ?>
					<span class="ac-pag-indicado"><?php echo esc_html( sprintf( __( 'Indicou que já pagou a %s', 'contabilidade-pro' ), cp_ac_movel_dia( $g['cliente_pago_em'] ) ) ); ?></span>
					<button type="submit" class="ac-btn acm-botao2"><?php esc_html_e( 'Desfazer', 'contabilidade-pro' ); ?></button>
				<?php endif; ?>
			</form>
		</template>
	</button>
	<?php
	// phpcs:enable
}

function cp_ac_movel_pag_destaque( array $meses, array $r, $hoje ) {
	$a_pagar   = cp_ac_calc_guias_a_pagar( $meses, $hoje );
	$atrasadas = $r['atrasadas'];
	$n         = count( $atrasadas );
	if ( ! $a_pagar && ! $n ) {
		$tratadas = cp_ac_calc_guias_tratadas( $meses, $hoje );
		?>
		<div class="ac-card acm-cartao">
			<?php cp_ac_movel_linha( '', '<path d="m5 12.5 4.5 4.5L19 7.5"></path>', $tratadas ? __( 'Está tudo tratado', 'contabilidade-pro' ) : __( 'Nada por pagar', 'contabilidade-pro' ), __( 'Não há pagamentos com prazo por cumprir.', 'contabilidade-pro' ), 'is-verde' ); ?>
		</div>
		<?php
		return;
	}
	echo '<div class="ac-card acm-destaque">';
	if ( $a_pagar ) {
		$prazos = array_values( array_unique( array_map( function ( $g ) { return substr( (string) $g['data_limite'], 0, 7 ); }, $a_pagar ) ) );
		$rotulo = 1 === count( $prazos ) && '' !== $prazos[0]
			/* translators: %s: mês */
			? sprintf( __( 'Por pagar em %s', 'contabilidade-pro' ), cp_ac_cal_nome_mes( (int) substr( $prazos[0], 5 ) ) )
			: __( 'Por pagar', 'contabilidade-pro' );
		echo '<p>' . esc_html( $rotulo ) . '</p><p class="acm-montante">' . esc_html( cp_ac_movel_euros( cp_ac_movel_pag_soma( $a_pagar ), 2 ) ) . '</p>';
		$primeiro = (string) $a_pagar[0]['data_limite'];
		if ( '' !== $primeiro ) {
			$semana = [ 'domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado' ];
			/* translators: 1: dia da semana, 2: data, 3: "daqui a 4 dias" */
			echo '<p>' . esc_html( sprintf( __( 'Primeiro prazo: %1$s, %2$s, %3$s', 'contabilidade-pro' ), $semana[ (int) gmdate( 'w', strtotime( $primeiro . ' 12:00 UTC' ) ) ], cp_ac_movel_dia( $primeiro ), mb_strtolower( cp_ac_cal_texto_dias( cp_ac_cal_dias_ate( $primeiro, $hoje ) ) ) ) ) . '</p>';
		}
		if ( $n ) {
			echo '<p class="acm-atraso">' . esc_html( sprintf(
				/* translators: 1: quantos, 2: valor */
				1 === $n ? __( 'Há %1$d pagamento com o prazo passado (%2$s), fora deste total.', 'contabilidade-pro' ) : __( 'Há %1$d pagamentos com o prazo passado (%2$s), fora deste total.', 'contabilidade-pro' ),
				$n,
				cp_ac_movel_euros( cp_ac_movel_pag_soma( $atrasadas ), 2 )
			) ) . '</p>';
		}
	} else {
		echo '<p>' . esc_html__( 'Com o prazo passado', 'contabilidade-pro' ) . '</p><p class="acm-montante">' . esc_html( cp_ac_movel_euros( cp_ac_movel_pag_soma( $atrasadas ), 2 ) ) . '</p>';
		echo '<p class="acm-atraso">' . esc_html__( 'Se já pagou, toque no pagamento e indique "Já paguei".', 'contabilidade-pro' ) . '</p>';
	}
	echo '</div>';
}

function cp_ac_movel_pagamentos( $empresa_id, array $meses, $pedida = '' ) {
	$hoje = current_time( 'Y-m-d' );
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Pagamentos ao Estado', 'contabilidade-pro' ); ?></h1>
		<?php if ( isset( $_GET['cp_erro'] ) && 'pagamento_invalido' === $_GET['cp_erro'] ) : ?>
			<div class="ac-card acm-destaque" role="alert"><p class="acm-atraso"><?php esc_html_e( 'Não foi possível registar. Atualize a página e tente outra vez.', 'contabilidade-pro' ); ?></p></div>
		<?php endif;
		if ( ! $meses ) {
			cp_ac_vazio( __( 'Sem pagamentos publicados', 'contabilidade-pro' ), __( 'Quando houver pagamentos ao Estado a fazer, aparecem aqui com a referência e a guia.', 'contabilidade-pro' ) );
			echo '</div>';
			return;
		}
		$r = cp_ac_calc_pag_ecra( $meses, $hoje );
		cp_ac_movel_pag_destaque( $meses, $r, $hoje );

		foreach ( $r['datas'] as $data => $guias ) :
			$data = (string) $data;
			?>
			<section>
				<h2 class="acm-titulo"><?php
					if ( '9999' === $data ) esc_html_e( 'Sem prazo indicado', 'contabilidade-pro' );
					/* translators: %s: data */
					else echo esc_html( sprintf( $data < $hoje ? __( 'Prazo: %s', 'contabilidade-pro' ) : __( 'Até %s', 'contabilidade-pro' ), cp_ac_movel_dia( $data ) ) );
				?></h2>
				<div class="ac-card acm-cartao"><?php foreach ( $guias as $g ) cp_ac_movel_pag_linha( $g, $empresa_id, $hoje ); ?></div>
			</section>
		<?php endforeach;

		// Total de cada mês à vista, quando não é o que já está no destaque.
		$por_pagar = cp_ac_movel_pag_soma( cp_ac_calc_guias_a_pagar( $meses, $hoje ) ) ?: cp_ac_movel_pag_soma( $r['atrasadas'] );
		if ( count( $r['totais'] ) > 1 || ( $r['totais'] && abs( reset( $r['totais'] ) - $por_pagar ) > 0.005 ) ) {
			foreach ( $r['totais'] as $chave => $total ) {
				/* translators: 1: mês, 2: valor */
				echo '<p class="acm-sub">' . esc_html( sprintf( __( 'Total de %1$s: %2$s', 'contabilidade-pro' ), cp_ac_mes_extenso( $chave ), cp_ac_movel_euros( $total, 2 ) ) ) . '</p>';
			}
		}
		foreach ( $r['vazios'] as $chave ) {
			/* translators: %s: mês */
			echo '<p class="acm-sub">' . esc_html( sprintf( __( 'Não há pagamentos ao Estado em %s.', 'contabilidade-pro' ), cp_ac_mes_extenso( $chave ) ) ) . '</p>';
		}

		if ( $r['anteriores'] ) : ?>
			<section>
				<h2 class="acm-titulo"><?php esc_html_e( 'Meses anteriores', 'contabilidade-pro' ); ?></h2>
				<div class="ac-card acm-cartao">
					<?php foreach ( $r['anteriores'] as $chave => $guias ) :
						$n      = count( $guias );
						$aberto = in_array( $pedida, array_map( function ( $g ) { return $g['mes_chave'] . '|' . $g['id']; }, $guias ), true );
						$titulo = cp_ac_movel_mes_titulo( $chave );
						if ( ! $n ) {
							cp_ac_movel_linha( '', cp_ac_ferramenta_icone( 'pagamentos' ), $titulo, __( 'Não há pagamentos ao Estado neste mês.', 'contabilidade-pro' ) );
							continue;
						}
						?>
						<details class="acm-abre"<?php echo $aberto ? ' open' : ''; ?>>
							<summary class="acm-linha">
								<span class="acm-icone"><?php echo cp_ac_svg( cp_ac_ferramenta_icone( 'pagamentos' ), 21 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span class="acm-texto"><b><?php echo esc_html( $titulo ); ?></b><span><?php echo esc_html( sprintf( 1 === $n ? __( '%d pagamento', 'contabilidade-pro' ) : __( '%d pagamentos', 'contabilidade-pro' ), $n ) ); ?></span></span>
								<span class="acm-valor"><?php echo esc_html( cp_ac_movel_euros( cp_ac_movel_pag_soma( $guias ), 2 ) ); ?></span>
								<span class="acm-seta acm-chevron"><?php echo cp_ac_svg( '<path d="m6 9 6 6 6-6"></path>', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							</summary>
							<div class="acm-sublista"><?php foreach ( $guias as $g ) cp_ac_movel_pag_linha( $g, $empresa_id, $hoje, true ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Conta corrente ─────────────────────────────────────────────────────────

/** Pura (testada): documentos por mês ('AAAA-MM', '' sem data), mais recente primeiro. */
function cp_ac_calc_cc_por_mes( array $linhas ) {
	$meses = [];
	foreach ( $linhas as $l ) {
		$meses[ preg_match( '/^\d{4}-\d{2}/', (string) ( $l['data'] ?? '' ), $m ) ? $m[0] : '' ][] = $l;
	}
	krsort( $meses, SORT_STRING );
	foreach ( $meses as &$lista ) {
		usort( $lista, function ( $a, $b ) { return strcmp( (string) ( $b['data'] ?? '' ), (string) ( $a['data'] ?? '' ) ); } );
	}
	unset( $lista );
	return $meses;
}

/** Pura (testada): "Fatura FT 2026/1312", sem repetir o tipo e legível com tipos desconhecidos. */
function cp_ac_calc_cc_titulo( array $linha ) {
	$tipo = trim( str_replace( '_', ' ', (string) ( $linha['tipo'] ?? '' ) ) );
	$doc  = trim( (string) ( $linha['documento'] ?? '' ) );
	if ( '' !== $tipo ) $tipo = mb_strtoupper( mb_substr( $tipo, 0, 1 ) ) . mb_substr( $tipo, 1 );
	if ( '' !== $tipo && 0 === mb_stripos( $doc, $tipo ) ) $tipo = '';
	$titulo = trim( $tipo . ' ' . $doc );
	return '' !== $titulo ? $titulo : __( 'Documento', 'contabilidade-pro' );
}

function cp_ac_movel_cc_destaque( array $resumo, array $linhas ) {
	$campos = [ 'faturado' => __( 'Faturado em %s', 'contabilidade-pro' ), 'pago' => __( 'Pago em %s', 'contabilidade-pro' ) ];
	$campos = array_filter( $campos, function ( $c ) use ( $resumo ) { return isset( $resumo[ $c . '_ano' ] ); }, ARRAY_FILTER_USE_KEY );
	if ( ! isset( $resumo['saldo_atual'] ) && ! $campos ) return;
	echo '<div class="ac-card acm-destaque">';
	if ( isset( $resumo['saldo_atual'] ) ) {
		$saldo  = round( (float) $resumo['saldo_atual'], 2 );
		$abertas = array_values( array_filter( $linhas, function ( $l ) { return cp_ac_calc_cc_por_liquidar( [ $l ] ) > 0; } ) );
		$n      = count( $abertas );
		$nota   = '';
		if ( $n && $saldo >= 0 ) {
			$so_faturas = ! array_filter( $abertas, function ( $l ) { return __( 'Fatura', 'contabilidade-pro' ) !== ( $l['tipo'] ?? '' ); } );
			if ( $so_faturas ) $nota = sprintf( 1 === $n ? __( '%d fatura em aberto', 'contabilidade-pro' ) : __( '%d faturas em aberto', 'contabilidade-pro' ), $n );
			else $nota = sprintf( 1 === $n ? __( '%d documento por liquidar', 'contabilidade-pro' ) : __( '%d documentos por liquidar', 'contabilidade-pro' ), $n );
		} elseif ( 0.0 === (float) $saldo ) {
			$nota = __( 'Está tudo pago', 'contabilidade-pro' );
		}
		echo '<p>' . esc_html( $saldo < 0 ? __( 'Saldo a seu favor', 'contabilidade-pro' ) : __( 'Saldo por liquidar', 'contabilidade-pro' ) ) . '</p>';
		echo '<p class="acm-montante">' . esc_html( cp_ac_movel_euros( abs( $saldo ), 2 ) ) . '</p>';
		if ( '' !== $nota ) echo '<p>' . esc_html( $nota ) . '</p>';
		if ( ! empty( $resumo['saldo_nota'] ) ) echo '<p>' . esc_html( $resumo['saldo_nota'] ) . '</p>';
	}
	if ( $campos ) {
		echo '<div class="acm-par' . ( isset( $resumo['saldo_atual'] ) ? '' : ' is-so' ) . '">';
		foreach ( $campos as $c => $rotulo ) {
			$valor = cp_ac_movel_euros( $resumo[ $c . '_ano' ], 2 );
			// Valores muito grandes descem um degrau para não partirem a meio.
			echo '<div><span>' . esc_html( sprintf( $rotulo, current_time( 'Y' ) ) ) . '</span><b' . ( mb_strlen( $valor ) > 12 ? ' class="is-longo"' : '' ) . '>' . esc_html( $valor ) . '</b>';
			if ( ! empty( $resumo[ $c . '_nota' ] ) ) echo '<span>' . esc_html( $resumo[ $c . '_nota' ] ) . '</span>';
			echo '</div>';
		}
		echo '</div>';
	}
	echo '</div>';
}

function cp_ac_movel_cc_linha( array $l ) {
	$url    = (string) ( $l['anexo_url'] ?? '' );
	$estado = trim( (string) ( $l['estado'] ?? '' ) );
	$e      = mb_strtolower( $estado );
	$pago   = in_array( $e, [ 'pago', 'paga' ], true );
	$cor    = $pago ? 'is-verde' : ( cp_ac_calc_cc_por_liquidar( [ $l ] ) ? 'is-ambar' : '' );
	$badge  = $pago ? 'green' : ( 'crédito' === $e ? 'blue' : 'amber' );
	$data   = cp_ac_movel_dia( $l['data'] ?? '' ) ?: (string) ( $l['data'] ?? '' );
	$extra  = ! $url && ! empty( $l['ficheiro_removido'] ) ? __( 'PDF retirado', 'contabilidade-pro' ) : '';
	$icone  = __( 'Recibo', 'contabilidade-pro' ) === ( $l['tipo'] ?? '' ) ? cp_ac_icone( 'recibo' ) : '<path d="M7 3h7l4 4v14H7z"></path><path d="M14 3v4h4M10 13h5M10 17h5"></path>';
	$tag    = $url ? 'a' : 'div';
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<<?php echo $tag; ?> class="acm-linha"<?php if ( $url ) : ?> href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
		<span class="acm-icone <?php echo esc_attr( $cor ); ?>"><?php echo cp_ac_svg( $icone, 21 ); ?></span>
		<span class="acm-texto"><b><?php echo esc_html( cp_ac_calc_cc_titulo( $l ) ); ?></b><span><?php echo esc_html( implode( ' · ', array_filter( [ $data, $extra ] ) ) ); ?></span></span>
		<span class="acm-fim"><span class="acm-valor"><?php echo esc_html( cp_ac_movel_euros( $l['valor'] ?? 0, 2 ) ); ?></span><?php if ( '' !== $estado ) : ?><span class="ac-badge ac-badge-<?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $estado ); ?></span><?php endif; ?></span>
		<?php if ( $url ) : ?><span class="acm-seta"><?php echo cp_ac_svg( '<path d="M12 4v10M8 10.5 12 14l4-3.5"></path><path d="M5 19h14"></path>', 18 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Descarregar', 'contabilidade-pro' ); ?></span></span><?php endif; ?>
	</<?php echo $tag; ?>>
	<?php
	// phpcs:enable
}

function cp_ac_movel_conta_corrente( array $resumo, array $linhas ) {
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Conta corrente', 'contabilidade-pro' ); ?></h1>
		<?php
		cp_ac_movel_cc_destaque( $resumo, $linhas );
		if ( ! $linhas ) cp_ac_vazio( __( 'Sem documentos a mostrar', 'contabilidade-pro' ), __( 'As faturas e recibos emitidos pela Entre Números vão aparecer aqui.', 'contabilidade-pro' ) );
		foreach ( cp_ac_calc_cc_por_mes( $linhas ) as $mes => $lista ) : ?>
			<section>
				<h2 class="acm-titulo"><?php echo esc_html( '' === (string) $mes ? __( 'Sem data', 'contabilidade-pro' ) : cp_ac_movel_mes_titulo( $mes ) ); ?></h2>
				<div class="ac-card acm-cartao"><?php foreach ( $lista as $l ) cp_ac_movel_cc_linha( $l ); ?></div>
			</section>
		<?php endforeach;
		if ( array_filter( $linhas, function ( $l ) { return empty( $l['anexo_url'] ) && ! empty( $l['ficheiro_removido'] ); } ) ) : ?>
			<p class="acm-sub"><?php esc_html_e( 'O PDF retirado pode ser pedido à nossa equipa.', 'contabilidade-pro' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Calendário ─────────────────────────────────────────────────────────────

function cp_ac_movel_calendario( array $prazos, $hoje ) {
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Calendário', 'contabilidade-pro' ); ?></h1>
		<?php if ( ! $prazos ) : ?>
			<?php cp_ac_vazio( __( 'Sem prazos registados', 'contabilidade-pro' ), __( 'Os próximos prazos e obrigações fiscais da sua empresa vão aparecer aqui.', 'contabilidade-pro' ) ); ?>
		<?php else : ?>
		<div class="ac-card acm-cartao">
			<?php foreach ( cp_ac_cal_por_mes( $prazos ) as $chave => $lista ) : ?>
				<h2 class="acm-titulo acm-cal-mes"><?php echo esc_html( cp_ac_movel_mes_titulo( $chave ) ); ?></h2>
				<?php foreach ( $lista as $p ) :
					$dias = cp_ac_cal_dias_ate( $p['data'], $hoje );
					$cor  = null !== $dias && $dias >= 0 && $dias <= 7 ? 'is-ambar' : '';
					?>
					<div class="acm-linha<?php echo null !== $dias && $dias < 0 ? ' acm-passado' : ''; ?>">
						<span class="acm-icone acm-data <?php echo esc_attr( $cor ); ?>"><b><?php echo (int) substr( $p['data'], 8, 2 ); ?></b><small><?php echo esc_html( mb_substr( cp_ac_cal_nome_mes( (int) substr( $p['data'], 5, 2 ) ), 0, 3 ) ); ?></small></span>
						<span class="acm-texto"><b><?php echo esc_html( $p['titulo'] ); ?></b><?php if ( $p['referente'] ) : ?><span><?php echo esc_html( sprintf( __( 'Referente a %s', 'contabilidade-pro' ), $p['referente'] ) ); ?></span><?php endif; ?></span>
						<span class="acm-quando <?php echo esc_attr( $cor ); ?>"><?php echo esc_html( cp_ac_cal_texto_dias( $dias ) ); ?></span>
					</div>
				<?php endforeach;
			endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
	<?php
}
