<?php
/**
 * Backoffice — ecrãs da equipa no telemóvel (até 860px): Resumo,
 * Recebimentos, Contas correntes, Envios e Vista cliente.
 *
 * Só apresentação: os dados, os formulários e as permissões são os das vistas
 * de sempre, que chamam estas funções e continuam a servir o computador. O
 * detalhe de um recebimento ou de uma conta é o painel dessas vistas, aberto
 * em ecrã inteiro por ac-app.js ([data-acm-abrir] = id do painel).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

const CP_BO_MOVEL_MUITOS = 8; // acima disto há procura e o resto fica recolhido

// ─── Cálculos puros (testados em MovelTest) ─────────────────────────────────

/** "Bom dia", "Boa tarde" ou "Boa noite", pela hora (0 a 23). */
function cp_ac_calc_equipa_saudacao( $hora ) {
	if ( $hora < 6 || $hora >= 20 ) return __( 'Boa noite', 'contabilidade-pro' );
	return $hora < 12 ? __( 'Bom dia', 'contabilidade-pro' ) : __( 'Boa tarde', 'contabilidade-pro' );
}

/** "7 assuntos por tratar, 3 recibos por emitir." */
function cp_ac_calc_equipa_frase( $assuntos, $recibos ) {
	$partes = [];
	if ( $assuntos ) $partes[] = sprintf( 1 === (int) $assuntos ? '%d assunto por tratar' : '%d assuntos por tratar', $assuntos );
	if ( $recibos ) $partes[] = sprintf( 1 === (int) $recibos ? '%d recibo por emitir' : '%d recibos por emitir', $recibos );
	return $partes ? implode( ', ', $partes ) . '.' : __( 'Nada por tratar de momento.', 'contabilidade-pro' );
}

/** "a", "a e b", "a, b e c"; com mais de três, "a, b e mais 4 meses". */
function cp_ac_calc_equipa_lista_meses( array $nomes ) {
	$n = count( $nomes );
	if ( $n > 3 ) return $nomes[0] . ', ' . $nomes[1] . ' e mais ' . ( $n - 2 ) . ' meses';
	$ultimo = array_pop( $nomes );
	return $nomes ? implode( ', ', $nomes ) . ' e ' . $ultimo : (string) $ultimo;
}

/**
 * O que falta receber de um cliente, em palavras: "Novembro sem resposta,
 * outubro e setembro incompletos"; '' = tudo recebido. $meses e $sem_mes são
 * os da matriz da Work ([total, respondidos]). Um mês com documentos ou
 * extratos sem nenhuma resposta conta como "sem resposta".
 */
function cp_ac_calc_equipa_em_falta( array $meses, array $sem_mes = [ 0, 0 ] ) {
	$sem = [];
	$inc = [];
	krsort( $meses );
	foreach ( $meses as $m => $cel ) {
		$estados = [
			cp_bo_calc_estado_pendente( $cel['doc'][0] ?? 0, $cel['doc'][1] ?? 0 ),
			cp_bo_calc_estado_pendente( $cel['banco'][0] ?? 0, $cel['banco'][1] ?? 0 ),
		];
		if ( in_array( 'vermelho', $estados, true ) ) $sem[] = cp_ac_cal_nome_mes( $m );
		elseif ( in_array( 'amarelo', $estados, true ) ) $inc[] = cp_ac_cal_nome_mes( $m );
	}
	$partes = [];
	if ( $sem ) $partes[] = cp_ac_calc_equipa_lista_meses( $sem ) . ' sem resposta';
	if ( $inc ) $partes[] = cp_ac_calc_equipa_lista_meses( $inc ) . ( 1 === count( $inc ) ? ' incompleto' : ' incompletos' );
	$falta = (int) ( $sem_mes[0] ?? 0 ) - (int) ( $sem_mes[1] ?? 0 );
	if ( ! $partes && $falta > 0 ) $partes[] = sprintf( 1 === $falta ? '%d pedido sem mês por responder' : '%d pedidos sem mês por responder', $falta );
	$t = implode( ', ', $partes );
	return mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
}

/**
 * Etiqueta de um cliente em "Documentos e extratos pedidos": [ texto, cor da
 * pastilha, cor do ícone ]. Segue a frase de cp_ac_calc_equipa_em_falta(): os
 * pedidos sem mês só contam quando os meses estão completos.
 */
function cp_ac_calc_equipa_etiqueta( array $meses, array $sem_mes = [ 0, 0 ] ) {
	$estados = [];
	foreach ( $meses as $cel ) {
		$estados[] = cp_bo_calc_estado_pendente( $cel['doc'][0] ?? 0, $cel['doc'][1] ?? 0 );
		$estados[] = cp_bo_calc_estado_pendente( $cel['banco'][0] ?? 0, $cel['banco'][1] ?? 0 );
	}
	if ( ! array_intersect( [ 'vermelho', 'amarelo' ], $estados ) ) $estados[] = cp_bo_calc_estado_pendente( $sem_mes[0] ?? 0, $sem_mes[1] ?? 0 );
	if ( in_array( 'vermelho', $estados, true ) ) return [ __( 'Sem resposta', 'contabilidade-pro' ), 'red', 'is-vermelho' ];
	if ( in_array( 'amarelo', $estados, true ) ) return [ __( 'Incompleto', 'contabilidade-pro' ), 'amber', 'is-ambar' ];
	return [ __( 'Completo', 'contabilidade-pro' ), 'green', 'is-verde' ];
}

/**
 * Porque é que um recebimento precisa de ser revisto antes de emitir; '' =
 * pronto. $abertas: as faturas que se podem escolher (cp_rec_calc_abertas()).
 * Só serve para arrumar a lista: quem valida o pedido é cp_rec_handle_acao().
 */
function cp_ac_calc_equipa_rever( array $item, $tem_cliente, array $abertas ) {
	if ( 'erro' === $item['estado'] ) {
		$m = rtrim( trim( (string) ( $item['resultado']['mensagem'] ?? '' ) ), '.' );
		return '' !== $m ? $m : __( 'Não foi emitido', 'contabilidade-pro' );
	}
	if ( ! $tem_cliente ) {
		/* translators: %s: quem pagou */
		return $item['pagador'] ? sprintf( __( 'Pagador: %s', 'contabilidade-pro' ), $item['pagador'] ) : __( 'Escolha o cliente', 'contabilidade-pro' );
	}
	if ( ! empty( $item['aviso'] ) ) return rtrim( trim( (string) $item['aviso'] ), '.' );
	$erros = cp_rec_calc_validar( $item['valor'], $item['alocacao'], $abertas );
	if ( $erros ) return rtrim( (string) $erros[0], '.' );
	return in_array( $item['sugestao'], [ 'amarelo', 'vermelho' ], true ) ? __( 'Confirme o cliente e as faturas', 'contabilidade-pro' ) : '';
}

/** Linhas da conta corrente por mês, o mais recente primeiro ('' = sem data, no fim). */
function cp_ac_calc_equipa_por_mes( array $linhas ) {
	$meses = [];
	foreach ( $linhas as $l ) {
		$mes = preg_match( '/^\d{4}-\d{2}/', (string) ( $l['data'] ?? '' ), $m ) ? $m[0] : '';
		$meses[ $mes ][] = $l;
	}
	krsort( $meses );
	return $meses;
}

// ─── Peças ──────────────────────────────────────────────────────────────────

/** [ nome, código ] de uma empresa; o código é o número de cliente da Work. */
function cp_bo_movel_empresa( $empresa_id ) {
	return [ get_the_title( $empresa_id ), (string) get_post_meta( $empresa_id, '_cp_codigo', true ) ];
}

/** Miolo de uma linha (.acm-linha), já escapado. $fim: seta, chevron ou ''. */
function cp_bo_movel_miolo( $icone, $cor, $titulo, $detalhe, $valor = '', $estado = [], $fim = 'seta' ) {
	$h = '<span class="acm-icone ' . esc_attr( $cor ) . '">' . cp_ac_svg( $icone, 21 ) . '</span><span class="acm-texto"><b>' . esc_html( $titulo ) . '</b>' . ( '' !== (string) $detalhe ? '<span>' . esc_html( str_replace( ' €', "\u{a0}€", $detalhe ) ) . '</span>' : '' ) . '</span>';
	$v = '' !== (string) $valor ? '<span class="acm-valor">' . esc_html( $valor ) . '</span>' : '';
	$h .= $estado ? '<span class="acm-fim">' . $v . '<span class="ac-badge ac-badge-' . esc_attr( $estado[1] ) . '">' . esc_html( $estado[0] ) . '</span></span>' : $v;
	if ( $fim ) $h .= '<span class="acm-seta' . ( 'chevron' === $fim ? ' acm-chevron' : '' ) . '">' . cp_ac_svg( 'chevron' === $fim ? '<path d="m6 9 6 6 6-6"></path>' : '<path d="m9 6 6 6-6 6"></path>', 18 ) . '</span>';
	return $h;
}

/** Os primeiros à vista e o resto num <details>. $um/$varios: rótulo com %d. */
function cp_bo_movel_lista( array $itens, $max, callable $mostrar, $um, $varios ) {
	$itens = array_values( $itens );
	if ( count( $itens ) <= $max + 2 ) $max = count( $itens );
	foreach ( array_slice( $itens, 0, $max ) as $i ) $mostrar( $i );
	$resto = array_slice( $itens, $max );
	if ( ! $resto ) return;
	?>
	<details class="acm-abre" data-acm-grupo>
		<summary class="acm-linha"><span class="acm-texto"><b><?php echo esc_html( cp_bo_plural( count( $resto ), $um, $varios ) ); ?></b></span><?php cp_ac_movel_chevron(); ?></summary>
		<div class="acm-resto"><?php foreach ( $resto as $i ) $mostrar( $i ); ?></div>
	</details>
	<?php
}

/** wp_nonce_field() sem id (o mesmo formulário repete-se na página). */
function cp_bo_movel_nonce( $acao, $campo = '_wpnonce' ) {
	echo '<input type="hidden" name="' . esc_attr( $campo ) . '" value="' . esc_attr( wp_create_nonce( $acao ) ) . '">';
	wp_referer_field();
}

// ─── Resumo ─────────────────────────────────────────────────────────────────

function cp_bo_movel_resumo( array $r ) {
	$rec     = $r['recibos'];
	$tratar  = array_values( array_filter( $r['matriz'], function ( $l ) { return $l['n']; } ) );
	$pedidos = array_values( array_filter( $r['matriz'], function ( $l ) { return $l['tem_pedidos']; } ) );
	usort( $pedidos, function ( $a, $b ) { return strnatcasecmp( $a['nome'], $b['nome'] ); } ); // pelo código, como na Work
	$ano     = $r['matriz_ano'] ?: (int) current_time( 'Y' );
	?>
	<div class="acm-inicio acm-so-movel">
		<div class="acm-topo-inicio<?php echo $rec['total'] ? '' : ' is-curto'; ?>">
			<h1><?php echo esc_html( cp_ac_calc_equipa_saudacao( (int) current_time( 'G' ) ) ); ?></h1>
			<p><?php echo esc_html( cp_ac_calc_equipa_frase( $r['por_tratar'], $rec['total'] ) ); ?></p>
		</div>
		<div class="acm-blocos<?php echo $rec['total'] ? ' is-sobreposto' : ''; ?>" id="cp-bo-movel">
			<?php if ( $rec['total'] ) : ?>
				<div class="ac-card acm-destaque">
					<p><?php echo esc_html( __( 'Recibos por emitir', 'contabilidade-pro' ) . ( $rec['desde'] ? ' · ' . sprintf( /* translators: %s: "há 2 dias" */ __( 'o mais antigo %s', 'contabilidade-pro' ), cp_bo_ha( $rec['desde'] ) ) : '' ) ); ?></p>
					<p class="acm-montante"><?php echo esc_html( cp_ac_movel_euros( $rec['valor'], 2 ) ); ?></p>
					<?php if ( $rec['erros'] ) : ?><p class="acm-erro"><?php echo esc_html( cp_bo_plural( $rec['erros'], __( '%d não foi emitido e precisa de revisão', 'contabilidade-pro' ), __( '%d não foram emitidos e precisam de revisão', 'contabilidade-pro' ) ) ); ?></p><?php endif; ?>
					<?php if ( $rec['pedidos'] ) : ?><p><?php echo esc_html( cp_bo_plural( $rec['pedidos'], __( '%d já pedido à Work', 'contabilidade-pro' ), __( '%d já pedidos à Work', 'contabilidade-pro' ) ) ); ?></p><?php endif; ?>
					<a class="ac-btn acm-botao" href="<?php echo esc_url( cp_rec_url() ); ?>"><?php echo esc_html( cp_bo_plural( $rec['total'], __( 'Rever %d recibo', 'contabilidade-pro' ), __( 'Rever %d recibos', 'contabilidade-pro' ) ) ); ?></a>
				</div>
			<?php endif; ?>

			<?php if ( count( $tratar ) + count( $pedidos ) > CP_BO_MOVEL_MUITOS ) cp_ac_movel_procura( 'cp-bo-movel-procura', __( 'Procurar cliente', 'contabilidade-pro' ), '#cp-bo-movel' ); ?>

			<section data-acm-grupo>
				<h2 class="acm-titulo"><?php esc_html_e( 'Por tratar', 'contabilidade-pro' ); ?></h2>
				<div class="ac-card acm-cartao">
					<?php if ( ! $tratar ) cp_ac_movel_linha( '', '<path d="m5 13 4 4L19 7"></path>', __( 'Nada por tratar', 'contabilidade-pro' ), __( 'O que os clientes fizerem no site aparece aqui', 'contabilidade-pro' ), 'is-verde' ); ?>
					<?php cp_bo_movel_lista( $tratar, CP_BO_MOVEL_MUITOS, 'cp_bo_movel_por_tratar', __( 'Mais %d cliente', 'contabilidade-pro' ), __( 'Mais %d clientes', 'contabilidade-pro' ) ); ?>
				</div>
			</section>

			<section data-acm-grupo>
				<h2 class="acm-titulo"><?php esc_html_e( 'Documentos e extratos pedidos', 'contabilidade-pro' ); ?></h2>
				<div class="ac-card acm-cartao">
					<?php if ( ! $pedidos ) cp_ac_movel_linha( '', '<path d="m5 13 4 4L19 7"></path>', sprintf( /* translators: %d: ano */ __( 'Sem pedidos em %d', 'contabilidade-pro' ), $ano ), '', 'is-verde' ); ?>
					<?php foreach ( $pedidos as $l ) cp_bo_movel_quadro( $l, $ano ); ?>
				</div>
				<?php if ( $r['matriz_em'] ) : ?><p class="acm-rodape"><?php echo esc_html( sprintf( /* translators: %s: "há 6 horas" */ __( 'Atualizado pela Work %s', 'contabilidade-pro' ), cp_bo_ha( $r['matriz_em'] ) ) ); ?></p><?php endif; ?>
			</section>
			<p class="acm-rodape" data-acm-nada hidden><?php esc_html_e( 'Nenhum cliente com esse nome.', 'contabilidade-pro' ); ?></p>

			<?php cp_bo_movel_outros( $r ); ?>
		</div>
	</div>
	<?php
}

/** Um cliente com assuntos por tratar. */
function cp_bo_movel_por_tratar( array $l ) {
	$id = $l['empresa_id'];
	list( $nome, $codigo ) = $id ? cp_bo_movel_empresa( $id ) : [ $l['nome'], '' ];
	$assuntos = [];
	foreach ( $l['por_tratar'] as $tipo => $p ) {
		$url = $p['url'];
		if ( $id && 'mensagens' === $tipo ) $url = cp_bo_url_empresa( $id, 'cp-backoffice-mensagens' );
		elseif ( $id && 'lembretes' === $tipo ) $url = cp_bo_url_empresa( $id );
		elseif ( $id && ! $url ) $url = (string) get_edit_post_link( $id, 'raw' ) ?: cp_bo_url_empresa( $id );
		$assuntos[ $tipo ] = [ 'pendentes' === $tipo ? __( 'Respostas', 'contabilidade-pro' ) : ( cp_bo_colunas_matriz()[ $tipo ] ?? $tipo ), $p['n'], $url ];
	}
	$icone = function ( $tipo ) {
		$i = [ 'mensagens' => cp_ac_icone( 'mensagem' ), 'lembretes' => cp_ac_icone( 'lembrete' ), 'pendentes' => cp_ac_ferramenta_icone( 'documentos_em_falta' ) ];
		return cp_ac_svg( $i[ $tipo ] ?? ( cp_ac_ferramenta_icone( $tipo ) ?: cp_ac_icone( 'sino' ) ), 18 );
	};
	// phpcs:disable WordPress.Security.EscapeOutput -- ícones fixos do tema
	?>
	<div class="acm-cliente" data-procura="<?php echo esc_attr( $codigo . ' ' . $nome ); ?>">
		<<?php echo $id ? 'a href="' . esc_url( cp_bo_url_empresa( $id ) ) . '"' : 'div'; ?> class="acm-cliente-nome acm-texto"><b><?php echo esc_html( $nome ); ?></b><span><?php echo esc_html( ( '' !== $codigo ? $codigo . ' · ' : '' ) . sprintf( __( 'desde %s', 'contabilidade-pro' ), cp_bo_ha( $l['desde'] ) ) ); ?></span></<?php echo $id ? 'a' : 'div'; ?>>
		<div class="acm-assuntos">
			<?php foreach ( $assuntos as $tipo => list( $rotulo, $n, $url ) ) : ?>
				<<?php echo $url ? 'a href="' . esc_url( $url ) . '"' : 'span'; ?> class="acm-assunto"><?php echo $icone( $tipo ), esc_html( $rotulo ); ?> <i><?php echo (int) $n; ?></i></<?php echo $url ? 'a' : 'span'; ?>>
			<?php endforeach; ?>
		</div>
		<details class="acm-abre acm-marcar">
			<summary><?php esc_html_e( 'Marcar como tratado', 'contabilidade-pro' ); ?><?php cp_ac_movel_chevron(); ?></summary>
			<div class="acm-assuntos">
				<?php if ( count( $assuntos ) > 1 ) $assuntos[''] = [ __( 'Tudo', 'contabilidade-pro' ) ];
				foreach ( $assuntos as $tipo => $a ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cp_bo_tratar">
						<input type="hidden" name="empresa_id" value="<?php echo (int) $id; ?>">
						<input type="hidden" name="tipo" value="<?php echo esc_attr( $tipo ); ?>">
						<?php cp_bo_movel_nonce( 'cp_bo_tratar' ); ?>
						<button type="submit" class="acm-assunto" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: assunto, 2: cliente */ __( 'Marcar como tratado: %1$s, %2$s', 'contabilidade-pro' ), $a[0], $nome ) ); ?>"><?php echo cp_ac_svg( '<path d="m5 13 4 4L19 7"></path>', 18 ), esc_html( $a[0] ); ?></button>
					</form>
				<?php endforeach; ?>
			</div>
		</details>
	</div>
	<?php
	// phpcs:enable
}

/** Os 12 meses de pedidos de um cliente (matriz da Work): sinal, contagem e legenda. */
function cp_bo_movel_quadro( array $l, $ano ) {
	$id = $l['empresa_id'];
	list( $nome, $codigo ) = cp_bo_movel_empresa( $id );
	$falta    = cp_ac_calc_equipa_em_falta( $l['meses'], $l['sem_mes'] );
	$etiqueta = cp_ac_calc_equipa_etiqueta( $l['meses'], $l['sem_mes'] );
	$sinais  = [ 'vermelho' => '!', 'amarelo' => '½', 'verde' => '✓', 'cinzento' => '–' ];
	$celula  = function ( $curto, $longo, $cel ) use ( $sinais ) {
		$t = (int) ( $cel[0] ?? 0 );
		$n = (int) ( $cel[1] ?? 0 );
		$e = cp_bo_calc_estado_pendente( $t, $n );
		$d = $longo . ': ' . ( $t ? sprintf( /* translators: 1: respondidos, 2: pedidos */ __( '%1$d de %2$d recebidos', 'contabilidade-pro' ), $n, $t ) : __( 'sem pedidos', 'contabilidade-pro' ) );
		echo '<span role="img" aria-label="' . esc_attr( $d ) . '"><i class="ac-pm-q ac-pm-' . esc_attr( $e ) . '">' . esc_html( $sinais[ $e ] ) . '</i>' . esc_html( $curto . ( $t ? ' ' . $n . '/' . $t : '' ) ) . '</span>';
	};
	?>
	<details class="acm-abre" data-procura="<?php echo esc_attr( $codigo . ' ' . $nome ); ?>">
		<summary class="acm-linha">
			<span class="acm-icone <?php echo esc_attr( $etiqueta[2] ); ?>"><?php echo cp_ac_svg( cp_ac_ferramenta_icone( 'documentos_em_falta' ), 21 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="acm-texto">
				<span class="acm-nome-etiqueta"><b><?php echo esc_html( $nome ); ?></b><i class="ac-badge ac-badge-<?php echo esc_attr( $etiqueta[1] ); ?>"><?php echo esc_html( $etiqueta[0] ); ?></i></span>
				<span><?php echo esc_html( '' === $falta ? __( 'Tudo recebido', 'contabilidade-pro' ) : $falta ); ?></span>
			</span>
			<?php cp_ac_movel_chevron(); ?>
		</summary>
		<div class="acm-abre-corpo">
			<div class="acm-quadro">
				<?php for ( $m = 1; $m <= 12; $m++ ) : $cel = $l['meses'][ $m ] ?? []; ?>
					<div><b><?php echo esc_html( cp_ac_cal_nome_mes( $m ) ); ?></b><?php $celula( __( 'Doc.', 'contabilidade-pro' ), __( 'Documentos', 'contabilidade-pro' ), $cel['doc'] ?? [] ); $celula( __( 'Ext.', 'contabilidade-pro' ), __( 'Extratos', 'contabilidade-pro' ), $cel['banco'] ?? [] ); ?></div>
				<?php endfor; ?>
			</div>
			<?php if ( ! empty( $l['sem_mes'][0] ) ) : ?><p class="acm-quadro-nota"><?php echo esc_html( sprintf( /* translators: 1: recebidos, 2: pedidos */ __( 'Pedidos sem mês: %1$d de %2$d recebidos', 'contabilidade-pro' ), $l['sem_mes'][1] ?? 0, $l['sem_mes'][0] ) ); ?></p><?php endif; ?>
			<div class="acm-legenda">
				<span><i class="ac-pm-q ac-pm-vermelho">!</i><?php esc_html_e( 'sem resposta', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-amarelo">½</i><?php esc_html_e( 'parcial', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-verde">✓</i><?php esc_html_e( 'tudo recebido', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-cinzento">–</i><?php esc_html_e( 'sem pedidos', 'contabilidade-pro' ); ?></span>
				<span><?php esc_html_e( 'Doc.: documentos', 'contabilidade-pro' ); ?></span>
				<span><?php esc_html_e( 'Ext.: extratos', 'contabilidade-pro' ); ?></span>
				<span><?php echo esc_html( sprintf( /* translators: %d: ano */ __( 'Recebidos/pedidos em %d', 'contabilidade-pro' ), $ano ) ); ?></span>
			</div>
			<a class="ac-btn acm-botao2" href="<?php echo esc_url( cp_bo_url_empresa( $id ) ); ?>"><?php esc_html_e( 'Abrir cliente', 'contabilidade-pro' ); ?></a>
		</div>
	</details>
	<?php
}

/** Indicadores, conversas, lembretes, pedidos e contas do site, em linhas que abrem. */
function cp_bo_movel_outros( array $r ) {
	$numero = function ( $n ) { return $n ? number_format_i18n( $n ) : __( 'Nenhum', 'contabilidade-pro' ); };
	$grupo  = function ( $icone, $titulo, $nota, $n, array $linhas ) {
		$linhas = array_filter( $linhas );
		if ( ! $linhas ) {
			echo '<div class="acm-linha">' . cp_bo_movel_miolo( $icone, $n ? 'is-ambar' : 'is-verde', $titulo, $nota, $n ? number_format_i18n( $n ) : '', [], '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			return;
		}
		echo '<details class="acm-abre"><summary class="acm-linha">' . cp_bo_movel_miolo( $icone, 'is-ambar', $titulo, $nota, number_format_i18n( $n ), [], 'chevron' ) . '</summary><div class="acm-sublista">' . implode( '', $linhas ) . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$linha  = function ( $url, $titulo, $detalhe ) {
		$dentro = '<span class="acm-texto"><b>' . esc_html( $titulo ) . '</b><span>' . esc_html( $detalhe ) . '</span></span>';
		return $url ? '<a class="acm-linha" href="' . esc_url( $url ) . '">' . $dentro . '<span class="acm-seta">' . cp_ac_svg( '<path d="m9 6 6 6-6 6"></path>', 18 ) . '</span></a>' : '<div class="acm-linha">' . $dentro . '</div>';
	};
	$n_pedidos = array_sum( array_column( $r['pedidos'], 'documentos' ) ) + array_sum( array_column( $r['pedidos'], 'movimentos' ) );
	?>
	<section>
		<h2 class="acm-titulo"><?php esc_html_e( 'Em aberto no site', 'contabilidade-pro' ); ?></h2>
		<div class="ac-card acm-cartao">
			<?php
			$grupo( cp_ac_icone( 'mensagem' ), __( 'Mensagens por responder', 'contabilidade-pro' ),
				$r['mensagens'] ? sprintf( __( 'a mais antiga %s', 'contabilidade-pro' ), cp_bo_ha( $r['mensagens_desde'] ) ) : __( 'Tudo respondido', 'contabilidade-pro' ), $r['mensagens'],
				array_map( function ( $c ) use ( $linha ) { return $linha( cp_bo_url_empresa( $c['empresa_id'], 'cp-backoffice-mensagens', [ 'conversa_id' => $c['id'] ] ), $c['assunto'], $c['empresa'] . ' · ' . cp_bo_ha( $c['em'] ) ); }, $r['conversas'] ) );
			$grupo( cp_ac_icone( 'lembrete' ), __( 'Lembretes em aberto', 'contabilidade-pro' ),
				$r['lembretes'] ? __( 'Entre todas as empresas', 'contabilidade-pro' ) : __( 'Nenhum lembrete em aberto', 'contabilidade-pro' ), $r['lembretes'],
				array_map( function ( $l ) use ( $linha ) { return $linha( cp_bo_url_empresa( $l['empresa_id'] ), $l['titulo'], $l['empresa'] . ' · ' . ( 'cliente' === $l['por'] ? __( 'criado pelo cliente', 'contabilidade-pro' ) : __( 'criado por nós', 'contabilidade-pro' ) ) ); }, $r['lembretes_lista'] ) );
			$grupo( cp_ac_ferramenta_icone( 'documentos_em_falta' ), __( 'Pedidos sem resposta no site', 'contabilidade-pro' ),
				$n_pedidos ? __( 'Documentos em falta e movimentos por esclarecer', 'contabilidade-pro' ) : __( 'Os clientes responderam a tudo o que pedimos', 'contabilidade-pro' ), $n_pedidos,
				array_map( function ( $p ) use ( $linha ) {
					$partes = [];
					if ( $p['documentos'] ) $partes[] = cp_bo_plural( $p['documentos'], __( '%d documento em falta', 'contabilidade-pro' ), __( '%d documentos em falta', 'contabilidade-pro' ) );
					if ( $p['movimentos'] ) $partes[] = cp_bo_plural( $p['movimentos'], __( '%d movimento por esclarecer', 'contabilidade-pro' ), __( '%d movimentos por esclarecer', 'contabilidade-pro' ) );
					if ( $p['desde'] ) $partes[] = sprintf( __( 'pedido %s', 'contabilidade-pro' ), cp_bo_ha( $p['desde'] ) );
					return $linha( '', $p['empresa'], implode( ' · ', $partes ) );
				}, $r['pedidos'] ) );
			$grupo( cp_ac_ferramenta_icone( 'documentos' ), __( 'Documentos por recolher', 'contabilidade-pro' ),
				$r['documentos'] ? sprintf( __( '%1$s · o mais antigo %2$s', 'contabilidade-pro' ), cp_bo_plural( $r['documentos_empresas'], __( '%d empresa', 'contabilidade-pro' ), __( '%d empresas', 'contabilidade-pro' ) ), cp_bo_ha( $r['documentos_desde'] ) ) : __( 'Nada à espera da Work', 'contabilidade-pro' ), $r['documentos'], [] );
			$grupo( '<path d="m5 13 4 4L19 7"></path>', __( 'Pendentes respondidos', 'contabilidade-pro' ),
				$r['respostas'] ? sprintf( __( '%s · por confirmar na Work', 'contabilidade-pro' ), cp_bo_plural( $r['respostas_empresas'], __( '%d empresa', 'contabilidade-pro' ), __( '%d empresas', 'contabilidade-pro' ) ) ) : __( 'Nenhuma resposta por tratar', 'contabilidade-pro' ), $r['respostas'], [] );
			if ( ! $r['recibos']['total'] && $r['recibos']['pedidos'] ) cp_ac_movel_linha( cp_rec_url(), cp_ac_icone( 'recibo' ), __( 'Recibos pedidos à Work', 'contabilidade-pro' ), __( 'À espera de serem emitidos', 'contabilidade-pro' ), '', number_format_i18n( $r['recibos']['pedidos'] ) );
			?>
			<details class="acm-abre">
				<summary class="acm-linha"><?php echo cp_bo_movel_miolo( cp_ac_ferramenta_icone( 'colaboradores' ), '', __( 'Clientes com acesso ao site', 'contabilidade-pro' ), '', $numero( $r['contas']['total'] ), [], 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
				<dl class="acm-ficha">
					<div><dt><?php esc_html_e( 'Sem entrada registada (desde 16 nov 2026)', 'contabilidade-pro' ); ?></dt><dd><?php echo esc_html( $numero( $r['contas']['sem_registo'] ) ); ?></dd></div>
					<div><dt><?php echo esc_html( sprintf( __( 'Sem entrar há mais de %d dias', 'contabilidade-pro' ), CP_BO_DIAS_INATIVO ) ); ?></dt><dd><?php echo esc_html( $numero( $r['contas']['inativas'] ) ); ?></dd></div>
				</dl>
			</details>
		</div>
		<?php if ( $r['work_recolha'] ) : ?><p class="acm-rodape"><?php echo esc_html( sprintf( __( 'A Work recolheu documentos %s', 'contabilidade-pro' ), cp_bo_ha( $r['work_recolha'] ) ) ); ?></p><?php endif; ?>
	</section>
	<?php
}

// ─── Recebimentos ───────────────────────────────────────────────────────────

/** $itens já por data; $ids: work_id → empresa; $motivos: id do item → porque é para rever ('' = pronto). */
function cp_bo_movel_recebimentos( array $itens, array $ids, array $motivos ) {
	$por    = function ( array $estados ) use ( $itens ) { return array_filter( $itens, function ( $i ) use ( $estados ) { return in_array( $i['estado'], $estados, true ); } ); };
	$tratar = $por( [ 'novo', 'erro' ] );
	$ver    = isset( $_GET['ver'] ) && 'emitidos' === $_GET['ver'] ? 'emitidos' : '';
	$nome   = function ( $wid, $senao ) use ( $ids ) { return isset( $ids[ $wid ] ) ? cp_bo_movel_empresa( $ids[ $wid ] ) : [ $senao, '' ]; };
	$junta  = function ( array $partes ) { return implode( ' · ', array_filter( $partes ) ); };
	$linha  = function ( $i ) use ( $nome, $motivos, $junta ) {
		$motivo = $motivos[ $i['id'] ] ?? '';
		list( $quem, $codigo ) = $nome( $i['work_id'], __( 'Sem cliente', 'contabilidade-pro' ) );
		echo '<button type="button" class="acm-linha" data-acm-abrir="rec-' . esc_attr( $i['id'] ) . '">' . cp_bo_movel_miolo( cp_ac_icone( 'recibo' ), '' === $motivo ? 'is-verde' : 'is-ambar', $quem, $junta( [ $codigo, '' === $motivo ? implode( ', ', array_column( $i['alocacao'], 'documento' ) ) : $motivo, cp_ac_movel_dia( $i['data'] ) ] ), cp_rec_euros( $i['valor'] ) ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$rever  = array_filter( $tratar, function ( $i ) use ( $motivos ) { return '' !== ( $motivos[ $i['id'] ] ?? '' ); } );
	$acao   = function ( $i, $acao, $rotulo ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cp_recebimento"><input type="hidden" name="acao" value="<?php echo esc_attr( $acao ); ?>">
			<input type="hidden" name="rec_id" value="<?php echo esc_attr( $i['id'] ); ?>">
			<?php cp_bo_movel_nonce( 'cp_recebimento', 'cp_rec_nonce' ); ?>
			<button type="submit" class="ac-btn acm-botao2"><?php echo esc_html( $rotulo ); ?></button>
		</form>
		<?php
	};
	?>
	<div class="acm-ecra acm-so-movel">
		<nav class="acm-vistas acm-so-movel" aria-label="<?php esc_attr_e( 'Recebimentos', 'contabilidade-pro' ); ?>">
			<a href="<?php echo esc_url( cp_rec_url() ); ?>"<?php echo $ver ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Por emitir', 'contabilidade-pro' ); ?><?php if ( $tratar ) : ?> <b><?php echo count( $tratar ); ?></b><?php endif; ?></a>
			<a href="<?php echo esc_url( cp_rec_url( [ 'ver' => 'emitidos' ] ) ); ?>"<?php echo $ver ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Emitidos', 'contabilidade-pro' ); ?></a>
		</nav>
		<h1><?php esc_html_e( 'Recebimentos', 'contabilidade-pro' ); ?></h1>
		<?php if ( $ver ) :
			$emitidos = $por( [ 'emitido' ] ); ?>
			<p class="acm-sub"><?php esc_html_e( 'Nos últimos 30 dias', 'contabilidade-pro' ); ?></p>
			<?php if ( ! $emitidos ) cp_ac_vazio( __( 'Sem recibos emitidos', 'contabilidade-pro' ), __( 'Os recibos que a Work emitir aparecem aqui.', 'contabilidade-pro' ) ); ?>
			<?php if ( $emitidos ) : ?>
				<div class="ac-card acm-cartao">
					<?php foreach ( $emitidos as $i ) :
						list( $quem, $codigo ) = $nome( ! empty( $i['pedido']['work_id'] ) ? $i['pedido']['work_id'] : $i['work_id'], $i['pagador'] );
						$em = cp_ac_movel_dia( $i['resultado']['em'] ?? '' );
						cp_ac_movel_linha( '', cp_ac_icone( 'recibo' ), $quem, $junta( [ $codigo, $i['resultado']['mensagem'] ?? '', $em ? sprintf( /* translators: %s: dia */ __( 'emitido a %s', 'contabilidade-pro' ), $em ) : '' ] ), 'is-verde', cp_rec_euros( $i['valor'] ) );
					endforeach; ?>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<?php if ( $tratar ) : ?>
				<p class="acm-sub"><?php echo esc_html( sprintf( /* translators: 1: quantos, 2: total */ __( '%1$d por emitir, no total de %2$s', 'contabilidade-pro' ), count( $tratar ), cp_rec_euros( array_sum( array_column( $tratar, 'valor' ) ) ) ) ); ?></p>
			<?php else :
				cp_ac_vazio( __( 'Nada por emitir', 'contabilidade-pro' ), __( 'A Work envia as entradas no banco uma vez por dia.', 'contabilidade-pro' ) );
			endif; ?>
			<?php foreach ( [ [ __( 'Para rever', 'contabilidade-pro' ), $rever ], [ __( 'Prontos a emitir', 'contabilidade-pro' ), array_diff_key( $tratar, $rever ) ] ] as list( $titulo, $grupo ) ) :
				if ( ! $grupo ) continue; ?>
				<section>
					<h2 class="acm-titulo"><?php echo esc_html( $titulo ); ?></h2>
					<div class="ac-card acm-cartao"><?php array_map( $linha, $grupo ); ?></div>
				</section>
			<?php endforeach; ?>
			<?php $pedidos = $por( [ 'pedido' ] );
			if ( $pedidos ) : ?>
				<section>
					<h2 class="acm-titulo"><?php esc_html_e( 'À espera da Work', 'contabilidade-pro' ); ?></h2>
					<div class="ac-card acm-cartao">
						<?php foreach ( $pedidos as $i ) :
							list( $quem, $codigo ) = $nome( $i['pedido']['work_id'], $i['pedido']['work_id'] ); ?>
							<details class="acm-abre">
								<summary class="acm-linha"><?php echo cp_bo_movel_miolo( cp_ac_icone( 'recibo' ), '', $quem, $junta( [ $codigo, implode( ', ', array_column( $i['pedido']['alocacao'], 'documento' ) ) ] ), cp_rec_euros( $i['valor'] ), [], 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
								<div class="acm-abre-corpo">
									<p class="acm-quadro-nota"><?php echo esc_html( sprintf( /* translators: 1: quem, 2: dia, 3: hora */ __( 'Pedido por %1$s a %2$s, às %3$s', 'contabilidade-pro' ), $i['pedido']['por'], cp_ac_movel_dia( $i['pedido']['em'] ), substr( $i['pedido']['em'], 11, 5 ) ) ); ?></p>
									<?php $acao( $i, 'cancelar', __( 'Cancelar pedido', 'contabilidade-pro' ) ); ?>
								</div>
							</details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
			<?php $ignorados = $por( [ 'ignorado' ] );
			if ( $ignorados ) : ?>
				<details class="ac-card acm-cartao acm-abre">
					<summary class="acm-linha"><span class="acm-texto"><b><?php echo esc_html( sprintf( /* translators: %d: quantos */ __( 'Ignorados (%d)', 'contabilidade-pro' ), count( $ignorados ) ) ); ?></b></span><?php cp_ac_movel_chevron(); ?></summary>
					<div class="acm-sublista">
						<?php foreach ( $ignorados as $i ) : ?>
							<div class="acm-linha">
								<span class="acm-texto"><b><?php echo esc_html( $i['pagador'] ? $i['pagador'] : $i['descricao'] ); ?></b><span><?php echo esc_html( $junta( [ cp_rec_euros( $i['valor'] ), cp_ac_movel_dia( $i['data'] ), $i['motivo'] ?? '' ] ) ); ?></span></span>
								<?php $acao( $i, 'repor', __( 'Repor', 'contabilidade-pro' ) ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

/** Topo do detalhe de um recebimento: valor, estado e dados do movimento. */
function cp_bo_movel_recebimento_topo( array $item, array $estado, array $erros ) {
	if ( 'erro' === $item['estado'] && ! empty( $item['resultado']['mensagem'] ) ) array_unshift( $erros, $item['resultado']['mensagem'] );
	$ficha = array_filter( [
		__( 'Data', 'contabilidade-pro' )      => cp_ac_movel_dia( $item['data'] ),
		__( 'Conta', 'contabilidade-pro' )     => $item['conta'],
		__( 'Pagador', 'contabilidade-pro' )   => $item['pagador'],
		__( 'Descrição', 'contabilidade-pro' ) => $item['descricao'],
	] );
	?>
	<div class="acm-so-movel">
		<div class="ac-card acm-destaque">
			<p><?php esc_html_e( 'Valor recebido', 'contabilidade-pro' ); ?></p>
			<p class="acm-montante"><?php echo esc_html( cp_rec_euros( $item['valor'] ) ); ?></p>
			<?php if ( $estado ) : ?><span class="ac-badge <?php echo esc_attr( $estado[1] ); ?>"><?php echo esc_html( $estado[0] ); ?></span><?php endif; ?>
			<?php foreach ( $erros as $e ) : ?><p class="acm-erro"><?php echo esc_html( $e ); ?></p><?php endforeach; ?>
		</div>
		<h2 class="acm-titulo"><?php esc_html_e( 'Movimento no banco', 'contabilidade-pro' ); ?></h2>
		<div class="ac-card"><dl class="acm-ficha"><?php foreach ( $ficha as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl></div>
	</div>
	<?php
}

// ─── Contas correntes ───────────────────────────────────────────────────────

/** Lista de clientes; $itens de cp_bocc_calc_item(). */
function cp_bo_movel_contas( array $itens, $com_divida, $total ) {
	?>
	<div class="acm-ecra acm-so-movel">
		<h1><?php esc_html_e( 'Contas correntes', 'contabilidade-pro' ); ?></h1>
		<p class="acm-sub"><?php echo esc_html( $com_divida ? sprintf( 1 === $com_divida ? '%1$d cliente com faturas em dívida, %2$s' : '%1$d clientes com faturas em dívida, %2$s', $com_divida, cp_bocc_euros( $total ) ) : __( 'Nenhum cliente com faturas em dívida', 'contabilidade-pro' ) ); ?></p>
		<?php cp_ac_movel_procura( 'cp-bocc-movel-procura', __( 'Procurar por número ou nome', 'contabilidade-pro' ), '#cp-bocc-movel' ); ?>
		<?php if ( $com_divida ) : ?><div class="ac-bo-filtros"><button type="button" class="ac-bo-chip" aria-pressed="false" data-acm-divida="#cp-bocc-movel"><?php esc_html_e( 'Só com dívida', 'contabilidade-pro' ); ?></button></div><?php endif; ?>
		<div id="cp-bocc-movel">
			<div class="ac-card acm-cartao" data-acm-grupo>
				<?php foreach ( $itens as $i ) :
					list( $nome, $codigo ) = cp_bo_movel_empresa( $i['id'] );
					$divida = $i['em_divida'] > 0.004;
					$nota   = ! $i['tem_dados'] ? __( 'Sem conta corrente', 'contabilidade-pro' ) : ( $divida ? cp_bo_plural( $i['n_abertas'], __( '%d fatura', 'contabilidade-pro' ), __( '%d faturas', 'contabilidade-pro' ) ) : '' );
					$estado = ! $i['tem_dados'] ? [] : ( $divida ? [ __( 'Em dívida', 'contabilidade-pro' ), 'amber' ] : [ __( 'Em dia', 'contabilidade-pro' ), 'green' ] );
					?>
					<button type="button" class="acm-linha" data-acm-abrir="cc-<?php echo esc_attr( $i['id'] ); ?>" data-divida="<?php echo $divida ? '1' : '0'; ?>" data-procura="<?php echo esc_attr( $i['rotulo'] ); ?>"><?php echo cp_bo_movel_miolo( cp_ac_icone( 'conta' ), $divida ? 'is-ambar' : ( $i['tem_dados'] ? 'is-verde' : '' ), $nome, implode( ' · ', array_filter( [ $codigo, $nota ] ) ), null !== $i['saldo'] ? cp_bocc_euros( $i['saldo'] ) : '', $estado ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<?php endforeach; ?>
			</div>
			<p class="acm-rodape" data-acm-nada hidden><?php esc_html_e( 'Nenhum cliente com este filtro.', 'contabilidade-pro' ); ?></p>
		</div>
	</div>
	<?php
}

/** Detalhe de uma conta (dentro do painel .cp-bocc-cc). O nome já está no topo do ecrã. */
function cp_bo_movel_conta( array $i ) {
	?>
	<div class="acm-so-movel">
		<?php if ( ! $i['tem_dados'] ) :
			cp_ac_vazio( __( 'Ainda sem conta corrente', 'contabilidade-pro' ), __( 'Na Work, confirme que o cliente tem a conta na CentralGest (Ligações e acessos) e atualize a conta corrente na ficha.', 'contabilidade-pro' ) );
		else : ?>
			<div class="ac-card acm-destaque">
				<p><?php esc_html_e( 'Saldo', 'contabilidade-pro' ); ?></p>
				<p class="acm-montante"><?php echo esc_html( null !== $i['saldo'] ? cp_bocc_euros( $i['saldo'] ) : __( 'Sem saldo', 'contabilidade-pro' ) ); ?></p>
				<p><?php echo esc_html( $i['n_abertas'] ? sprintf( 1 === $i['n_abertas'] ? '%1$d fatura em dívida, %2$s' : '%1$d faturas em dívida, %2$s', $i['n_abertas'], cp_bocc_euros( $i['em_divida'] ) ) : __( 'Sem faturas em dívida', 'contabilidade-pro' ) ); ?></p>
				<?php if ( null !== $i['faturado'] || null !== $i['pago'] ) : ?>
					<div class="acm-par">
						<div><span><?php esc_html_e( 'Faturado no ano', 'contabilidade-pro' ); ?></span><b><?php echo esc_html( null !== $i['faturado'] ? cp_bocc_euros( $i['faturado'] ) : __( 'Sem dados', 'contabilidade-pro' ) ); ?></b></div>
						<div><span><?php esc_html_e( 'Pago no ano', 'contabilidade-pro' ); ?></span><b><?php echo esc_html( null !== $i['pago'] ? cp_bocc_euros( $i['pago'] ) : __( 'Sem dados', 'contabilidade-pro' ) ); ?></b></div>
					</div>
				<?php endif; ?>
			</div>
			<?php foreach ( cp_ac_calc_equipa_por_mes( $i['linhas'] ) as $mes => $linhas ) : ?>
				<h2 class="acm-titulo"><?php echo esc_html( '' !== $mes ? cp_ac_movel_mes_titulo( $mes ) : __( 'Sem data', 'contabilidade-pro' ) ); ?></h2>
				<div class="ac-card acm-cartao">
					<?php foreach ( $linhas as $l ) :
						$pago   = in_array( strtolower( (string) $l['estado'] ), [ 'pago', 'paga' ], true );
						$falta  = ! empty( $l['por_pagar'] ) && (float) $l['por_pagar'] > 0.004 && (float) $l['por_pagar'] < (float) $l['valor'] - 0.004;
						$titulo = trim( $l['tipo'] . ' ' . $l['documento'] );
						$pdf    = ! empty( $l['anexo_url'] );
						$dentro = cp_bo_movel_miolo(
							__( 'Recibo', 'contabilidade-pro' ) === $l['tipo'] ? cp_ac_icone( 'recibo' ) : cp_ac_ferramenta_icone( 'conta_corrente' ),
							$pago ? 'is-verde' : ( '' !== (string) $l['estado'] ? 'is-ambar' : '' ),
							$titulo,
							/* translators: %s: valor */
							implode( ' · ', array_filter( [ cp_ac_movel_dia( $l['data'] ) ?: $l['data'], $falta ? sprintf( __( 'falta %s', 'contabilidade-pro' ), cp_bocc_euros( $l['por_pagar'] ) ) : '', $pdf ? __( 'abrir PDF', 'contabilidade-pro' ) : '' ] ) ),
							cp_bocc_euros( $l['valor'] ),
							'' !== (string) $l['estado'] ? [ $l['estado'], $pago ? 'green' : 'amber' ] : [],
							$pdf ? 'seta' : ''
						);
						echo $pdf ? '<a class="acm-linha" href="' . esc_url( $l['anexo_url'] ) . '" target="_blank" rel="noopener">' . $dentro . '</a>' : '<div class="acm-linha">' . $dentro . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
					endforeach; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php if ( $i['em'] ) : ?><p class="acm-rodape"><?php echo esc_html( sprintf( /* translators: 1: dia, 2: hora */ __( 'Atualizada a %1$s, às %2$s', 'contabilidade-pro' ), cp_ac_movel_dia( $i['em'] ), substr( $i['em'], 11, 5 ) ) ); ?></p><?php endif; ?>
	</div>
	<?php
}

// ─── Envios ao cliente ──────────────────────────────────────────────────────

/** Título; o filtro por empresa vem a seguir, na própria vista. */
function cp_bo_movel_envios_topo() {
	?>
	<div class="acm-ecra acm-so-movel">
		<?php cp_ac_movel_voltar( add_query_arg( 'vista', 'mais', get_permalink() ), __( 'Mais', 'contabilidade-pro' ) ); ?>
		<h1><?php esc_html_e( 'Envios ao cliente', 'contabilidade-pro' ); ?></h1>
	</div>
	<?php
}

/** $lista de cp_bo_env_calc_lista(). */
function cp_bo_movel_envios( array $lista ) {
	?>
	<div class="ac-card acm-cartao acm-so-movel">
		<?php foreach ( $lista as $e ) :
			$ok    = ! empty( $e['enviados'] );
			$em    = (string) ( $e['enviado_em'] ?? '' );
			$prep  = (string) ( $e['preparado_por'] ?? '' );
			$ficha = array_filter( [
				__( 'Enviado', 'contabilidade-pro' )       => $em ? cp_ac_movel_dia( $em ) . ', ' . substr( $em, 11, 5 ) : '',
				__( 'Período', 'contabilidade-pro' )       => ! empty( $e['mes'] ) ? sprintf( /* translators: %s: mês */ __( 'até %s', 'contabilidade-pro' ), cp_ac_cal_nome_mes( (int) $e['mes'] ) . ' de ' . (int) $e['ano'] ) : '',
				__( 'Para', 'contabilidade-pro' )          => implode( ', ', array_merge( (array) ( $e['enviados'] ?? [] ), (array) ( $e['falhados'] ?? [] ) ) ),
				__( 'Aprovado por', 'contabilidade-pro' )  => (string) ( $e['aprovado_por'] ?? '' ),
				__( 'Preparado por', 'contabilidade-pro' ) => $prep !== (string) ( $e['aprovado_por'] ?? '' ) ? $prep : '',
			] );
			?>
			<details class="acm-abre">
				<summary class="acm-linha"><?php echo cp_bo_movel_miolo( cp_ac_icone( 'envio' ), $ok ? 'is-verde' : 'is-ambar', $e['empresa_id'] ? cp_bo_movel_empresa( $e['empresa_id'] )[0] : $e['empresa'], implode( ' · ', array_filter( [ $e['assunto'] ?? '', cp_ac_movel_dia( $em ) ] ) ), '', $ok ? [ __( 'Enviado', 'contabilidade-pro' ), 'green' ] : [ __( 'Falhou', 'contabilidade-pro' ), 'red' ], 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
				<div class="acm-abre-corpo">
					<?php if ( ! $ok && ! empty( $e['erro'] ) ) : ?><p class="acm-erro"><?php echo esc_html( $e['erro'] ); ?></p><?php endif; ?>
					<dl class="acm-ficha"><?php foreach ( $ficha as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl>
					<?php foreach ( (array) ( $e['anexos'] ?? [] ) as $a ) : ?>
						<a class="ac-btn acm-botao2" href="<?php echo esc_url( $a['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $a['nome'] ); ?></a>
					<?php endforeach; ?>
					<?php if ( ! empty( $e['corpo'] ) ) : ?><div class="acm-email"><b><?php esc_html_e( 'Texto do email', 'contabilidade-pro' ); ?></b><pre><?php echo esc_html( $e['corpo'] ); ?></pre></div><?php endif; ?>
				</div>
			</details>
		<?php endforeach; ?>
	</div>
	<?php
}

// ─── Vista cliente ──────────────────────────────────────────────────────────

/** Cada linha abre logo a pré-visualização dessa empresa (ligação assinada, a mesma do computador). */
function cp_bo_movel_vista_cliente( array $empresas ) {
	?>
	<div class="acm-ecra acm-so-movel">
		<?php cp_ac_movel_voltar( add_query_arg( 'vista', 'mais', get_permalink() ), __( 'Mais', 'contabilidade-pro' ) ); ?>
		<h1><?php esc_html_e( 'Vista cliente', 'contabilidade-pro' ); ?></h1>
		<p class="acm-sub"><?php esc_html_e( 'Abre a Área de Cliente da empresa, só para ver.', 'contabilidade-pro' ); ?></p>
		<?php if ( ! $empresas ) :
			cp_ac_vazio( __( 'Ainda não há empresas', 'contabilidade-pro' ), __( 'As empresas chegam da Work quando o cliente tem conta na Área de Cliente.', 'contabilidade-pro' ) );
		else :
			cp_ac_movel_procura( 'cp-bo-ver-procura', __( 'Procurar por número ou nome', 'contabilidade-pro' ), '#cp-bo-ver-lista' ); ?>
			<div id="cp-bo-ver-lista">
				<div class="ac-card acm-cartao" data-acm-grupo>
					<?php foreach ( $empresas as $e ) :
						list( $nome, $codigo ) = cp_bo_movel_empresa( $e->ID ); ?>
						<a class="acm-linha" href="<?php echo esc_url( cp_bo_url_ver_como_cliente( $e->ID ) ); ?>" data-procura="<?php echo esc_attr( $codigo . ' ' . $nome ); ?>"><?php echo cp_bo_movel_miolo( cp_ac_icone( 'empresa' ), '', $nome, $codigo ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endforeach; ?>
				</div>
				<p class="acm-rodape" data-acm-nada hidden><?php esc_html_e( 'Nenhuma empresa com esse nome.', 'contabilidade-pro' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
