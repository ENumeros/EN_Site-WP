<?php
/**
 * Área de Cliente — conteúdo de cada "vista" (ferramenta) do dashboard.
 *
 * Importante: estas ferramentas ainda não têm uma fonte de dados real por
 * trás (isso liga-se quando a empresa estiver sincronizada com a app
 * interna). Por isso cada vista mostra apenas a estrutura/UI e um estado
 * vazio honesto — nunca números, documentos ou movimentos inventados.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Util: cartão de estado vazio ──────────────────────────────────────────

/** Ecrã vazio. $acao = [ url, rótulo ]: botão só no telemóvel. */
function cp_ac_vazio( $titulo, $texto = '', $acao = [] ) {
	?>
	<div class="ac-card" style="padding:32px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px">
		<div style="width:40px;height:40px;border-radius:50%;background:var(--ac-bg);display:flex;align-items:center;justify-content:center;color:var(--ac-muted)">
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9 12h6"></path></svg>
		</div>
		<div style="font-size:14.5px;font-weight:600"><?php echo esc_html( $titulo ); ?></div>
		<?php if ( $texto ) : ?>
			<div style="font-size:13px;color:var(--ac-muted);max-width:380px"><?php echo esc_html( $texto ); ?></div>
		<?php endif; ?>
		<?php if ( $acao ) : ?>
			<div class="acm-vazio-acao acm-so-movel"><a class="ac-btn acm-botao" href="<?php echo esc_url( $acao[0] ); ?>"><?php echo esc_html( $acao[1] ); ?></a></div>
		<?php endif; ?>
	</div>
	<?php
}

// ─── Dashboard ──────────────────────────────────────────────────────────────

// Avisos depois de um envio (lembretes e documentos): Dashboard, Lembretes e
// início do telemóvel novo.
function cp_ac_render_dashboard_avisos( $tem_tarefas, $tem_documentos ) {
	?>
	<?php
	$lembretes_sucesso  = isset( $_GET['cp_sucesso'] ) ? sanitize_key( wp_unslash( $_GET['cp_sucesso'] ) ) : '';
	$lembretes_erro     = isset( $_GET['cp_erro'] ) ? sanitize_key( wp_unslash( $_GET['cp_erro'] ) ) : '';
	$lembretes_titulos  = [
		'tarefa_criada'     => __( 'Lembrete adicionado', 'contabilidade-pro' ),
		'tarefa_atualizada' => __( 'Lembrete atualizado', 'contabilidade-pro' ),
		'tarefa_apagada'    => __( 'Lembrete apagado', 'contabilidade-pro' ),
	];
	$documentos_sucesso = isset( $_GET['cp_sucesso'] ) ? sanitize_key( wp_unslash( $_GET['cp_sucesso'] ) ) : '';
	$documentos_erro    = isset( $_GET['cp_erro'] ) ? sanitize_key( wp_unslash( $_GET['cp_erro'] ) ) : '';
	$documentos_titulo  = cp_ac_documento_sucesso_titulo(
		$documentos_sucesso,
		isset( $_GET['cp_n'] ) ? absint( $_GET['cp_n'] ) : 1,
		isset( $_GET['cp_recusados'] ) ? absint( $_GET['cp_recusados'] ) : 0
	);
	?>

	<?php if ( $tem_tarefas && isset( $lembretes_titulos[ $lembretes_sucesso ] ) ) : ?>
		<div class="ac-status-banner green">
			<div class="ac-status-icon green"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"></path></svg></div>
			<div><div class="ac-status-title"><?php echo esc_html( $lembretes_titulos[ $lembretes_sucesso ] ); ?></div></div>
		</div>
	<?php elseif ( $tem_tarefas && $lembretes_erro && '' === cp_ac_documento_erro_texto( $lembretes_erro ) ) : ?>
		<div class="ac-status-banner amber">
			<div class="ac-status-icon amber"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path></svg></div>
			<div><div class="ac-status-title"><?php esc_html_e( 'Não foi possível concluir o pedido', 'contabilidade-pro' ); ?></div><div class="ac-status-sub amber"><?php esc_html_e( 'Escreva um texto para o lembrete e tente novamente.', 'contabilidade-pro' ); ?></div></div>
		</div>
	<?php endif; ?>

	<?php if ( $tem_documentos && '' !== $documentos_titulo ) : ?>
		<div class="ac-status-banner green">
			<div class="ac-status-icon green"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"></path></svg></div>
			<div><div class="ac-status-title"><?php echo esc_html( $documentos_titulo ); ?></div></div>
		</div>
	<?php elseif ( $tem_documentos && '' !== cp_ac_documento_erro_texto( $documentos_erro ) ) : ?>
		<div class="ac-status-banner amber">
			<div class="ac-status-icon amber"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path></svg></div>
			<div><div class="ac-status-title"><?php esc_html_e( 'Não foi possível concluir o pedido', 'contabilidade-pro' ); ?></div><div class="ac-status-sub amber"><?php echo esc_html( cp_ac_documento_erro_texto( $documentos_erro ) ); ?></div></div>
		</div>
	<?php endif; ?>
	<?php
}

// ─── Conta Corrente ─────────────────────────────────────────────────────────

function cp_ac_vista_conta_corrente() {
	$empresa_id = cp_ac_empresa_ativa();
	$dados      = cp_ac_conta_corrente( $empresa_id );
	$resumo     = $dados['resumo'];
	$linhas     = $dados['linhas'];
	cp_ac_movel_conta_corrente( $resumo, $linhas );
	?>
	<div class="acm-so-computador">
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Conta Corrente', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Consulte as faturas e recibos emitidos pela Entre Números.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php if ( ! empty( $resumo ) ) : ?>
	<div class="ac-cc-resumo" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px">
		<?php if ( isset( $resumo['saldo_atual'] ) ) : ?>
		<div class="ac-card" style="padding:22px;display:flex;flex-direction:column;gap:6px">
			<div class="ac-stat-label"><?php esc_html_e( 'Saldo atual', 'contabilidade-pro' ); ?></div>
			<div style="font-family:'Fraunces',serif;font-size:37px;color:var(--ac-gold)"><?php echo esc_html( number_format_i18n( $resumo['saldo_atual'], 2 ) ); ?>&nbsp;€</div>
			<?php if ( ! empty( $resumo['saldo_nota'] ) ) : ?><div style="font-size:12.5px;color:var(--ac-muted)"><?php echo esc_html( $resumo['saldo_nota'] ); ?></div><?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( isset( $resumo['faturado_ano'] ) ) : ?>
		<div class="ac-card" style="padding:22px;display:flex;flex-direction:column;gap:6px">
			<div class="ac-stat-label"><?php esc_html_e( 'Faturado este ano', 'contabilidade-pro' ); ?></div>
			<div style="font-family:'Fraunces',serif;font-size:37px"><?php echo esc_html( number_format_i18n( $resumo['faturado_ano'], 2 ) ); ?>&nbsp;€</div>
			<?php if ( ! empty( $resumo['faturado_nota'] ) ) : ?><div style="font-size:12.5px;color:var(--ac-muted)"><?php echo esc_html( $resumo['faturado_nota'] ); ?></div><?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( isset( $resumo['pago_ano'] ) ) : ?>
		<div class="ac-card" style="padding:22px;display:flex;flex-direction:column;gap:6px">
			<div class="ac-stat-label"><?php esc_html_e( 'Pago este ano', 'contabilidade-pro' ); ?></div>
			<div style="font-family:'Fraunces',serif;font-size:37px"><?php echo esc_html( number_format_i18n( $resumo['pago_ano'], 2 ) ); ?>&nbsp;€</div>
			<?php if ( ! empty( $resumo['pago_nota'] ) ) : ?><div style="font-size:12.5px;color:var(--ac-muted)"><?php echo esc_html( $resumo['pago_nota'] ); ?></div><?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<?php if ( empty( $linhas ) ) : ?>
		<?php cp_ac_vazio( __( 'Sem documentos a mostrar', 'contabilidade-pro' ), __( 'As faturas e recibos emitidos pela Entre Números vão aparecer aqui.', 'contabilidade-pro' ) ); ?>
	<?php else : ?>
	<div class="ac-table-wrap">
		<table class="ac-table ac-table-cartoes">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Data', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Documento', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Tipo', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Valor', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Estado', 'contabilidade-pro' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $linhas as $linha ) :
					$estado      = strtolower( $linha['estado'] );
					$badge_class = in_array( $estado, [ 'pago', 'paga' ], true ) ? 'ac-badge-green' : 'ac-badge-amber';
					?>
					<tr>
						<td class="ac-c-meta"><?php echo esc_html( $linha['data'] ); ?></td>
						<td class="ac-c-titulo"><?php echo esc_html( $linha['documento'] ); ?></td>
						<td class="ac-c-meta"><?php echo esc_html( $linha['tipo'] ); ?></td>
						<td class="ac-c-valor"><?php echo esc_html( number_format_i18n( $linha['valor'], 2 ) ); ?>&nbsp;€</td>
						<td class="ac-c-meta"><span class="ac-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $linha['estado'] ); ?></span></td>
						<td class="ac-c-fim">
							<?php if ( ! empty( $linha['anexo_url'] ) ) : ?>
								<a class="ac-icon-btn-sm" href="<?php echo esc_url( $linha['anexo_url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Descarregar', 'contabilidade-pro' ); ?>">
									<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v10M8 10.5 12 14l4-3.5"></path><path d="M5 17v1.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V17"></path></svg>
								</a>
							<?php elseif ( ! empty( $linha['ficheiro_removido'] ) ) : ?>
								<span style="font-size:12px;color:var(--ac-muted)" title="<?php esc_attr_e( 'O PDF deste documento foi retirado do site. Peça-nos uma cópia se precisar.', 'contabilidade-pro' ); ?>"><?php esc_html_e( 'PDF retirado', 'contabilidade-pro' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
	</div>
	<?php
}

// ─── Recibos de Vencimento ──────────────────────────────────────────────────

function cp_ac_vista_recibos_vencimento() {
	$empresa_id = cp_ac_empresa_ativa();
	$recibos    = cp_ac_recibos_vencimento( $empresa_id );

	// Agrupa por colaborador (cod_emp); dentro de cada grupo, mais recente primeiro.
	$grupos = [];
	foreach ( $recibos as $recibo ) {
		$chave = $recibo['cod_emp'];
		if ( ! isset( $grupos[ $chave ] ) ) {
			$grupos[ $chave ] = [ 'nome_emp' => $recibo['nome_emp'], 'itens' => [] ];
		}
		$grupos[ $chave ]['itens'][] = $recibo;
	}
	foreach ( $grupos as &$grupo ) {
		usort( $grupo['itens'], function ( $a, $b ) {
			return ( (int) $b['ano'] <=> (int) $a['ano'] ) ?: ( (int) $b['mes'] <=> (int) $a['mes'] );
		} );
	}
	unset( $grupo );
	uasort( $grupos, function ( $a, $b ) { return strcasecmp( $a['nome_emp'], $b['nome_emp'] ); } );

	?>
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Recibos de Vencimento', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Consulte e descarregue os recibos de vencimento mensais dos colaboradores.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php if ( empty( $grupos ) ) : ?>
		<?php cp_ac_vazio( __( 'Sem recibos disponíveis', 'contabilidade-pro' ), __( 'Os recibos de vencimento processados aparecem aqui, mês a mês.', 'contabilidade-pro' ) ); ?>
	<?php else : ?>
		<?php cp_ac_movel_recibos( $grupos ); ?>
		<div class="acm-so-computador"><?php cp_ac_pc_recibos( $recibos, $grupos ); ?></div>
	<?php endif; ?>
	<?php
}

// ─── Documentos ─────────────────────────────────────────────────────────────

function cp_ac_vista_documentos() {
	$empresa_id = cp_ac_empresa_ativa();
	$sucesso    = isset( $_GET['cp_sucesso'] ) ? sanitize_key( wp_unslash( $_GET['cp_sucesso'] ) ) : '';
	$erro       = isset( $_GET['cp_erro'] ) ? sanitize_key( wp_unslash( $_GET['cp_erro'] ) ) : '';
	$titulo_sucesso = cp_ac_documento_sucesso_titulo(
		$sucesso,
		isset( $_GET['cp_n'] ) ? absint( $_GET['cp_n'] ) : 1,
		isset( $_GET['cp_recusados'] ) ? absint( $_GET['cp_recusados'] ) : 0
	);
	$aviso = function () use ( $titulo_sucesso, $erro ) {
	if ( '' !== $titulo_sucesso ) :
		?>
		<div class="ac-status-banner green">
			<div class="ac-status-icon green"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"></path></svg></div>
			<div><div class="ac-status-title"><?php echo esc_html( $titulo_sucesso ); ?></div></div>
		</div>
	<?php elseif ( '' !== cp_ac_documento_erro_texto( $erro ) ) : ?>
		<div class="ac-status-banner amber">
			<div class="ac-status-icon amber"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path></svg></div>
			<div><div class="ac-status-title"><?php esc_html_e( 'Não foi possível concluir o pedido', 'contabilidade-pro' ); ?></div><div class="ac-status-sub amber"><?php echo esc_html( cp_ac_documento_erro_texto( $erro ) ); ?></div></div>
		</div>
	<?php endif;
	};
	$itens = array_map( function ( $doc ) {
		return [ 'mes' => cp_ac_documento_mes( $doc->ID ), 'doc' => $doc ];
	}, cp_ac_documentos( $empresa_id ) );
	cp_ac_movel_documentos( $empresa_id, $itens, $aviso );
	?>
	<div class="acm-so-computador">
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Documentos', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Envie e acompanhe os documentos correntes da sua contabilidade.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php $aviso(); ?>

	<?php cp_ac_render_documentos( $empresa_id ); ?>
	</div>
	<?php
	// Fora do que se esconde no telemóvel: os dois desenhos usam o mesmo.
	if ( $itens ) cp_ac_render_documento_viewer();
	// Extratos bancários e SAF-T têm vista própria — ver cp_ac_vista_extratos()
	// e cp_ac_vista_saft() mais abaixo.
}

// ─── Util: banner de sucesso/erro partilhado pelas vistas de resposta ──────
// (Documentos em Falta, Movimentos a Esclarecer, Extratos, SAF-T — todas
// submetem pelo mesmo admin-post `cp_pendente_responder`.)

function cp_ac_render_banner_resposta_pendente() {
	$sucesso = isset( $_GET['cp_sucesso'] ) ? sanitize_key( wp_unslash( $_GET['cp_sucesso'] ) ) : '';
	$erro    = isset( $_GET['cp_erro'] ) ? sanitize_key( wp_unslash( $_GET['cp_erro'] ) ) : '';
	if ( 'resposta_enviada' === $sucesso ) :
		?>
		<div class="ac-status-banner green">
			<div class="ac-status-icon green"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"></path></svg></div>
			<div><div class="ac-status-title"><?php esc_html_e( 'Resposta enviada', 'contabilidade-pro' ); ?></div><div class="ac-status-sub green"><?php esc_html_e( 'A nossa equipa foi notificada.', 'contabilidade-pro' ); ?></div></div>
		</div>
		<?php
	elseif ( $erro ) :
		?>
		<div class="ac-status-banner amber">
			<div class="ac-status-icon amber"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path></svg></div>
			<div><div class="ac-status-title"><?php esc_html_e( 'Não foi possível enviar', 'contabilidade-pro' ); ?></div><div class="ac-status-sub amber">
				<?php echo esc_html( cp_ac_pendente_erro_texto( $erro ) ); ?>
			</div></div>
		</div>
		<?php
	endif;
}

// ─── Util: tabs por mês ─────────────────────────────────────────────────────

// Links ?mes= a partir de $base, sem JS (Documentos). $por_tratar diz que documentos contam no número da
// tab (null = todos); $badge é a classe da cor desse número; $ancora ("#id")
// é onde a página fica ao trocar de mês. Devolve só os
// documentos do mês aberto. Sem meses (Work antiga) não há tabs.
function cp_ac_render_tabs_meses( array $documentos, $base, $badge, $por_tratar = null, $ancora = '' ) {
	$pedido = isset( $_GET['mes'] ) ? sanitize_text_field( wp_unslash( $_GET['mes'] ) ) : null;
	$tabs   = cp_ac_calc_tabs_meses( $documentos, $pedido, $por_tratar );
	if ( ! array_filter( $tabs['meses'] ) ) return $documentos;

	$nomes     = cp_ac_documento_nomes_meses();
	$ano_atual = current_time( 'Y' );
	?>
	<div class="ac-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Mês', 'contabilidade-pro' ); ?>" data-cp-tabs>
		<?php foreach ( $tabs['meses'] as $mes ) :
			$ativo  = $mes === $tabs['ativo'];
			$n      = $tabs['contagem'][ $mes ];
			$ano    = substr( $mes, 0, 4 );
			$nome   = '' === $mes ? __( 'Sem mês', 'contabilidade-pro' ) : $nomes[ (int) substr( $mes, 5 ) ] . ' ' . $ano;
			// Nome curto, para o ano inteiro caber na barra ("Out", "Dez 2025").
			$rotulo = '' === $mes ? $nome : mb_substr( $nome, 0, 3 ) . ( $ano === (string) $ano_atual ? '' : ' ' . $ano );
			?>
			<a class="ac-tab<?php echo $ativo ? ' is-on' : ''; ?>" role="tab" title="<?php echo esc_attr( $nome ); ?>" aria-selected="<?php echo $ativo ? 'true' : 'false'; ?>" href="<?php echo esc_url( add_query_arg( 'mes', '' === $mes ? 'sem' : $mes, $base ) . $ancora ); ?>">
				<?php echo esc_html( $rotulo ); ?>
				<?php if ( $n ) : ?><span class="ac-badge <?php echo esc_attr( $badge ); ?>" style="margin-left:6px;padding:0"><?php echo esc_html( $n ); ?></span><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>
	<script>
	(function () {
		// Em ecrãs estreitos a barra desliza: a tab aberta fica sempre à vista.
		var barra = document.querySelector('[data-cp-tabs]'), tab = barra && barra.querySelector('.is-on');
		if (tab) barra.scrollLeft = tab.offsetLeft - barra.offsetLeft - 16;
	})();
	</script>
	<?php
	return array_values( array_filter( $documentos, function ( $doc ) use ( $tabs ) {
		return cp_ac_calc_mes_valido( isset( $doc['mes'] ) ? $doc['mes'] : '' ) === $tabs['ativo'];
	} ) );
}

// ─── Movimentos a Esclarecer ────────────────────────────────────────────────

function cp_ac_vista_movimentos_a_esclarecer() {
	$empresa_id = cp_ac_empresa_ativa();
	// Tabs por mês (2026-11-27): o mês sai da data do movimento.
	$movimentos = array_map( function ( $mov ) {
		$mov['mes'] = substr( (string) $mov['data'], 0, 7 );
		return $mov;
	}, cp_ac_pendentes_movimentos( $empresa_id ) );
	$e_por_tratar = function ( $item ) use ( $empresa_id ) {
		return ! cp_ac_pendente_resposta_do_item( $empresa_id, $item['id'] );
	};
	// Filtro Pendentes (omissão) / Respondidos / Todos (2026-11-27); as tabs
	// por mês só mostram os meses com movimentos do filtro escolhido.
	$filtro       = cp_ac_calc_filtro_movimentos( isset( $_GET['filtro'] ) ? sanitize_key( wp_unslash( $_GET['filtro'] ) ) : '' );
	$pendentes    = array_values( array_filter( $movimentos, $e_por_tratar ) );
	$respondidos  = array_values( array_filter( $movimentos, function ( $m ) use ( $e_por_tratar ) { return ! $e_por_tratar( $m ); } ) );
	cp_ac_movel_movimentos( $empresa_id, [ 'pendentes' => $pendentes, 'respondidos' => $respondidos, 'todos' => $movimentos ], $filtro );
	echo '<div class="acm-so-computador">';
	cp_ac_pc_movimentos( $empresa_id, $pendentes, $respondidos, 'respondidos' === $filtro );
	echo '</div>';
}

// ─── Extratos e SAF-T ───────────────────────────────────────────────────────
// Os ecrãs do computador estão em area-cliente-pc.php; cada pedido por tratar
// está pendente na Work e ainda não teve resposta do cliente.

function cp_ac_item_checklist_por_tratar( $empresa_id, $item ) {
	return 'pendente' === $item['estado'] && ! cp_ac_pendente_resposta_do_item( $empresa_id, $item['id'] );
}

// ─── Util: anexo de um pendente com arrastar e largar (2026-11-27) ────────
// Botão "Escolher ou arrastar" com o input nativo escondido lá dentro e o
// nome do ficheiro escolhido ao lado. O formulário inteiro (data-cp-drop)
// aceita um ficheiro largado; o que não cabe no `accept` fica de fora com
// aviso. Usado nos Documentos em falta, nos Movimentos a esclarecer e na
// grelha de Extratos/SAF-T. O script imprime-se uma vez por página.

function cp_ac_render_anexo_pendente( $tipo, $obrigatorio = false, $rotulo = '' ) {
	$rotulo = '' !== $rotulo ? $rotulo : __( 'Escolher ou arrastar', 'contabilidade-pro' );
	?>
	<label class="ac-btn ac-btn-ghost ac-anexo-btn" title="<?php esc_attr_e( 'Também pode arrastar o ficheiro para aqui', 'contabilidade-pro' ); ?>">
		<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 12.5 15 6a3 3 0 0 1 4.2 4.2L11 18.5a4.2 4.2 0 0 1-6-6L13 5"></path></svg>
		<span data-cp-drop-rotulo><?php echo esc_html( $rotulo ); ?></span>
		<input type="file" name="anexo" class="ac-anexo-input" accept="<?php echo esc_attr( cp_ac_pendente_accept( $tipo ) ); ?>" <?php echo $obrigatorio ? 'data-cp-drop-obrigatorio' : ''; ?>>
	</label>
	<span class="ac-anexo-nome" data-cp-drop-nome hidden></span>
	<?php
	cp_ac_render_anexo_pendente_script();
}

function cp_ac_render_anexo_pendente_script() {
	static $impresso = false;
	if ( $impresso ) return;
	$impresso = true;
	$txt = [
		'trocar'   => __( 'Trocar', 'contabilidade-pro' ),
		'formato'  => __( 'Este tipo de ficheiro não é aceite aqui.', 'contabilidade-pro' ),
		'grande'   => sprintf( /* translators: %s: tamanho máximo, ex. "16 MB" */ __( 'O ficheiro é demasiado grande. O máximo é %s.', 'contabilidade-pro' ), size_format( cp_ac_envio_limites()['ficheiro'] ) ),
		'um'       => __( 'Um ficheiro de cada vez — ficou o primeiro.', 'contabilidade-pro' ),
		'nenhum'   => __( 'Escolha ou arraste o ficheiro primeiro.', 'contabilidade-pro' ),
	];
	?>
	<script>
	(function () {
		var TXT = <?php echo wp_json_encode( $txt ); ?>;
		var MAX_FICHEIRO = <?php echo (int) cp_ac_envio_limites()['ficheiro']; ?>;
		function aceite(input, f) {
			var lista = (input.getAttribute('accept') || '').toLowerCase().split(',').map(function (s) { return s.trim(); }).filter(Boolean);
			if (!lista.length) return true;
			var nome = f.name.toLowerCase();
			return lista.some(function (e) { return e.charAt(0) === '.' ? nome.slice(-e.length) === e : f.type === e; });
		}
		// O script é impresso dentro do primeiro formulário: só liga quando a página inteira já existe.
		function iniciar() { document.querySelectorAll('form[data-cp-drop]').forEach(ligar); }
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();
		function ligar(form) {
			var input = form.querySelector('.ac-anexo-input');
			var nome = form.querySelector('[data-cp-drop-nome]');
			var rotulo = form.querySelector('[data-cp-drop-rotulo]');
			if (!input || !nome) return;
			var ROTULO = rotulo.textContent;
			function mostrar(aviso) {
				var f = input.files[0];
				nome.hidden = !f && !aviso;
				nome.classList.toggle('is-aviso', !!aviso);
				nome.textContent = aviso || (f ? f.name : '');
				rotulo.textContent = f ? TXT.trocar : ROTULO;
				nome.title = nome.textContent;
			}
			input.addEventListener('change', function () {
				if (input.files[0] && !aceite(input, input.files[0])) { input.value = ''; mostrar(TXT.formato); return; }
				if (input.files[0] && input.files[0].size > MAX_FICHEIRO) { input.value = ''; mostrar(TXT.grande); return; }
				mostrar();
			});
			['dragenter', 'dragover'].forEach(function (ev) {
				form.addEventListener(ev, function (e) { e.preventDefault(); form.classList.add('is-arrastar'); });
			});
			form.addEventListener('dragleave', function (e) { if (!form.contains(e.relatedTarget)) form.classList.remove('is-arrastar'); });
			form.addEventListener('drop', function (e) {
				e.preventDefault();
				form.classList.remove('is-arrastar');
				var fs = e.dataTransfer && e.dataTransfer.files;
				if (!fs || !fs.length) return;
				if (!aceite(input, fs[0])) { mostrar(TXT.formato); return; }
				if (fs[0].size > MAX_FICHEIRO) { mostrar(TXT.grande); return; }
				var dt = new DataTransfer();
				dt.items.add(fs[0]);
				input.files = dt.files;
				mostrar();
				if (fs.length > 1) nome.textContent = nome.title = fs[0].name + ' · ' + TXT.um;
			});
			form.addEventListener('submit', function (e) {
				// "Não houve movimento" e "Não tenho esta fatura" não precisam de ficheiro.
				if (e.submitter && (e.submitter.name === 'sem_dados' || e.submitter.name === 'motivo')) return;
				if (input.hasAttribute('data-cp-drop-obrigatorio') && !input.files.length) { e.preventDefault(); mostrar(TXT.nenhum); }
			});
		}
		// Largar um ficheiro fora de uma zona não o abre no navegador.
		window.addEventListener('dragover', function (e) { e.preventDefault(); });
		window.addEventListener('drop', function (e) { if (!e.target.closest || !e.target.closest('form[data-cp-drop], [data-cp-doc-drop]')) e.preventDefault(); });
	})();
	</script>
	<?php
}

// ─── Mapas de Gestão ────────────────────────────────────────────────────────

function cp_ac_vista_mapas_gestao() {
	$empresa_id = cp_ac_empresa_ativa();
	$mapas      = cp_ac_mapas_gestao( $empresa_id );
	cp_ac_movel_mapas( $mapas );
	?>
	<div class="acm-so-computador">
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Mapas de Gestão', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Acompanhamento financeiro construído à medida do seu negócio.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php if ( empty( $mapas ) ) : ?>
		<?php cp_ac_vazio( __( 'Ainda não há mapas publicados', 'contabilidade-pro' ), __( 'Os mapas de gestão preparados pela Entre Números vão aparecer aqui.', 'contabilidade-pro' ) ); ?>
	<?php else : ?>
	<div class="ac-card" style="padding:22px">
		<?php foreach ( $mapas as $mapa ) :
			$publicado = $mapa['publicado_em'] ? mysql2date( get_option( 'date_format' ), $mapa['publicado_em'] ) : '';
			?>
			<div class="ac-report-row">
				<div>
					<div style="font-size:14px;font-weight:600"><?php echo esc_html( $mapa['titulo'] ); ?></div>
					<?php if ( $publicado ) : ?><div style="font-size:12px;color:var(--ac-muted);margin-top:2px"><?php printf( /* translators: %s: data */ esc_html__( 'Publicado a %s', 'contabilidade-pro' ), esc_html( $publicado ) ); ?></div><?php endif; ?>
				</div>
				<?php if ( ! empty( $mapa['anexo_url'] ) ) : ?>
					<a class="ac-btn ac-btn-ghost" href="<?php echo esc_url( $mapa['anexo_url'] ); ?>" target="_blank" rel="noopener">
						<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v10M8 10.5 12 14l4-3.5"></path><path d="M5 17v1.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V17"></path></svg>
						<?php esc_html_e( 'Descarregar', 'contabilidade-pro' ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	</div>
	<?php
}

// ─── Calendário Fiscal ──────────────────────────────────────────────────────
// cp_ac_vista_calendario_fiscal() está em inc/area-cliente-calendario.php (WORK-115).

// ─── Mensagens ──────────────────────────────────────────────────────────────
// Sem entrada no menu lateral, de propósito (como Lembretes) — só
// acessível pelo link no dropdown do utilizador ou pelo atalho "Nova
// conversa" do "+" no Dashboard. Ver cp_ac_render_mensagens_pagina() em
// inc/area-cliente-mensagens.php.

function cp_ac_vista_mensagens() {
	$empresa_id = cp_ac_empresa_ativa();
	?>
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Mensagens', 'contabilidade-pro' ); ?></h1>
		<div class="acm-nao-movel" style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Converse com a Entre Números — uma conversa por assunto.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php cp_ac_render_mensagens_pagina( $empresa_id ); ?>
	<?php
}

// ─── Util: URL de uma vista ─────────────────────────────────────────────────

function cp_ac_vista_url( $chave ) {
	return add_query_arg( 'vista', $chave, get_permalink() );
}

// ─── Telemóvel: peças partilhadas com o Backoffice ─────────────────────────
// Barra de baixo, ícones e listas do ecrã "Mais" (equipa) / Conta (cliente).
// A navegação do cliente está em inc/area-cliente-movel.php.

/** Ferramentas ligadas para o utilizador atual (chaves, ordem da matriz). */
function cp_ac_ferramentas_visiveis( $ferramentas ) {
	$ativas = [];
	foreach ( $ferramentas as $chave => $info ) {
		if ( cp_ac_tem_ferramenta( $chave ) ) $ativas[] = $chave;
	}
	return $ativas;
}

/** Ícones (interior do <svg> 24×24) partilhados pela barra e pelo "Mais". */
function cp_ac_icone( $nome ) {
	$icones = [
		'casa'     => '<path d="M3 11.5 12 4l9 7.5"></path><path d="M5.5 10v9a1 1 0 0 0 1 1H9.5v-6h5v6H17.5a1 1 0 0 0 1-1v-9"></path>',
		'mais'     => '<circle cx="5" cy="12" r="1.6"></circle><circle cx="12" cy="12" r="1.6"></circle><circle cx="19" cy="12" r="1.6"></circle>',
		'empresa'  => '<path d="M4 20V8l6-4v16"></path><path d="M10 9h9v11"></path><path d="M3 20h18"></path><path d="M14 13h2M14 16h2"></path>',
		'sino'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>',
		'lua'      => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>',
		'instalar' => '<rect x="7" y="3" width="10" height="18" rx="2"></rect><path d="M12 8v6M9.5 11.5 12 14l2.5-2.5"></path>',
		'sair'     => '<path d="M9 5H6a1.5 1.5 0 0 0-1.5 1.5v11A1.5 1.5 0 0 0 6 19h3"></path><path d="M15 15.5 19.5 11 15 6.5"></path><path d="M19 11H9.5"></path>',
		'mensagem' => '<path d="M4 5.5h16v11H8l-4 3.5z"></path>',
		'recibo'   => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"></path><path d="M9 8h6M9 12h6"></path>',
		'conta'    => '<rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18"></path><path d="M7 15h3"></path>',
		'envio'    => '<path d="M21 3 10 14"></path><path d="M21 3l-7 18-4-7-7-4z"></path>',
		'lembrete' => '<rect x="3.5" y="4" width="17" height="16" rx="2"></rect><path d="M7.5 9.5 9 11l2.5-3"></path><path d="M14 9h4"></path><path d="M7.5 15.5 9 17l2.5-3"></path><path d="M14 15h4"></path>',
		'olho'     => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle>',
		'admin'    => '<circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68 1.65 1.65 0 0 0 10 3.17V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>',
	];
	return isset( $icones[ $nome ] ) ? $icones[ $nome ] : '';
}

/**
 * Barra de separadores (telemóvel), partilhada pela Área de Cliente e pelo
 * Backoffice. $itens: [ chave, rótulo, ícone (interior do svg), url ]; null
 * deixa um lugar vazio.
 */
function cp_ac_render_tabbar_itens( array $itens, $ativa, $badges = [] ) {
	?>
	<nav class="ac-tabbar" aria-label="<?php esc_attr_e( 'Navegação principal', 'contabilidade-pro' ); ?>">
		<?php foreach ( $itens as $item ) :
			if ( null === $item ) : // lugar do "+" (telemóvel novo, area-cliente-movel.php) ?>
				<span class="ac-tabbar-vaga" aria-hidden="true"></span>
				<?php
				continue;
			endif;
			list( $chave, $rotulo, $icone, $url ) = $item;
			$n = isset( $badges[ $chave ] ) ? (int) $badges[ $chave ] : 0;
			?>
			<a class="ac-tabbar-item<?php echo $ativa === $chave ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $ativa === $chave ? ' aria-current="page"' : ''; ?>>
				<span class="ac-tabbar-icone">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $icone; // phpcs:ignore WordPress.Security.EscapeOutput -- markup fixo do tema ?></svg>
					<?php if ( $n > 0 ) : ?><span class="ac-tabbar-badge"><?php echo $n > 9 ? '9+' : (int) $n; ?></span><?php endif; ?>
				</span>
				<span class="ac-tabbar-rotulo"><?php echo esc_html( $rotulo ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/** Cartão de links do ecrã "Mais". $links: [ url, rótulo, ícone, n (opcional) ]. */
function cp_ac_render_mais_lista( array $links ) {
	if ( ! $links ) return;
	?>
	<div class="ac-card ac-mais-lista">
		<?php foreach ( $links as $l ) : ?>
			<a class="ac-mais-item" href="<?php echo esc_url( $l[0] ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $l[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- markup fixo do tema ?></svg>
				<span><?php echo esc_html( $l[1] ); ?></span>
				<?php if ( ! empty( $l[3] ) ) : ?><span class="ac-badge ac-badge-amber"><?php echo (int) $l[3]; ?></span><?php endif; ?>
				<svg class="ac-mais-chev" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Definições do ecrã "Mais": $antes (links, ex. trocar de empresa),
 * notificações, modo escuro, instalar app e Sair. Os botões reencaminham o
 * toque para os do topo (escondidos no telemóvel) — assim push.js,
 * ac-theme-toggle.js e pwa-install.js não mudam (assets/js/ac-app.js). Os
 * que não existem na página ficam escondidos.
 */
function cp_ac_render_mais_definicoes( array $antes = [], $rodape = '' ) {
	$svg = function ( $nome ) {
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . cp_ac_icone( $nome ) . '</svg>';
	};
	$chev = '<svg class="ac-mais-chev" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>';
	// phpcs:disable WordPress.Security.EscapeOutput -- markup fixo do tema
	?>
	<div class="ac-card ac-mais-lista">
		<?php foreach ( $antes as $l ) : ?>
			<a class="ac-mais-item" href="<?php echo esc_url( $l[0] ); ?>"><?php echo $svg( $l[2] ); ?><span><?php echo esc_html( $l[1] ); ?></span><?php echo $chev; ?></a>
		<?php endforeach; ?>
		<button type="button" class="ac-mais-item" data-ac-proxy="cp-push-btn" hidden>
			<?php echo $svg( 'sino' ); ?>
			<span><?php esc_html_e( 'Notificações', 'contabilidade-pro' ); ?></span>
			<span class="ac-mais-estado" data-ac-estado="push"></span>
		</button>
		<button type="button" class="ac-mais-item" data-ac-proxy="ac-theme-toggle">
			<?php echo $svg( 'lua' ); ?>
			<span><?php esc_html_e( 'Modo escuro', 'contabilidade-pro' ); ?></span>
			<span class="ac-mais-estado" data-ac-estado="tema"></span>
		</button>
		<button type="button" class="ac-mais-item" data-ac-proxy="cp-pwa-install-btn" hidden>
			<?php echo $svg( 'instalar' ); ?>
			<span><?php esc_html_e( 'Instalar app', 'contabilidade-pro' ); ?></span>
			<?php echo $chev; ?>
		</button>
		<a class="ac-mais-item ac-mais-sair" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
			<?php echo $svg( 'sair' ); ?>
			<span><?php esc_html_e( 'Sair', 'contabilidade-pro' ); ?></span>
		</a>
	</div>
	<?php if ( '' !== $rodape ) : ?><div class="ac-mais-rodape"><?php echo esc_html( $rodape ); ?></div><?php endif; ?>
	<?php
	// phpcs:enable
}
