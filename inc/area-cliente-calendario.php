<?php
/**
 * Área de Cliente — Calendário de prazos fiscais (WORK-115).
 *
 * A Work envia, para cada empresa com a ferramenta "Calendário" ligada, os
 * prazos fiscais partilhados com o cliente (pagamentos e as obrigações que a
 * equipa marca como visíveis), já filtrados pelo regime de IVA da empresa,
 * do mês corrente e dos 5 seguintes. Aqui só se guarda e mostra (só
 * leitura, sem estado: se o cliente já pagou é em Pagamentos ao Estado).
 *
 *   POST /cp/v1/calendario  { desde, ate, empresas: [ { work_id, prazos:
 *                           [ { id, data, titulo, referente, natureza } ] } ] }
 *                           Substitui por inteiro o calendário de cada
 *                           empresa enviada; as que o site não conhece vêm
 *                           em "desconhecidas" na resposta.
 *
 * Postmeta `_cp_calendario` no post da empresa:
 *   [ 'prazos' => [ { id, data, titulo, referente, natureza } ], 'atualizado_em' ]
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Funções puras (testadas em tests/Unit/CalendarioTest.php) ──────────────

/** Valida e normaliza os prazos vindos da Work: id, data AAAA-MM-DD e título obrigatórios; por data. */
function cp_ac_cal_normalizar_prazos( $prazos ) {
	$lista = [];
	foreach ( (array) $prazos as $p ) {
		if ( ! is_array( $p ) || empty( $p['id'] ) || empty( $p['titulo'] ) ) continue;
		$data = isset( $p['data'] ) ? (string) $p['data'] : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) ) continue;
		$natureza = isset( $p['natureza'] ) ? (string) $p['natureza'] : '';
		$lista[]  = [
			'id'        => sanitize_text_field( (string) $p['id'] ),
			'data'      => $data,
			'titulo'    => sanitize_text_field( (string) $p['titulo'] ),
			'referente' => isset( $p['referente'] ) ? sanitize_text_field( (string) $p['referente'] ) : '',
			'natureza'  => in_array( $natureza, [ 'pagamento', 'ambos' ], true ) ? $natureza : 'pagamento',
		];
	}
	usort( $lista, function ( $a, $b ) {
		return strcmp( $a['data'], $b['data'] );
	} );
	return $lista;
}

/** Prazos agrupados por mês ('AAAA-MM' => [prazos]), pela ordem das datas. */
function cp_ac_cal_por_mes( $prazos ) {
	$meses = [];
	foreach ( (array) $prazos as $p ) {
		$meses[ substr( $p['data'], 0, 7 ) ][] = $p;
	}
	return $meses;
}

/** O primeiro prazo a partir de $hoje (AAAA-MM-DD), ou null. */
function cp_ac_cal_proximo( $prazos, $hoje ) {
	foreach ( (array) $prazos as $p ) {
		if ( $p['data'] >= $hoje ) return $p;
	}
	return null;
}

/** Dias de $hoje até $data (negativo = já passou). */
function cp_ac_cal_dias_ate( $data, $hoje ) {
	$d = date_create( $data );
	$h = date_create( $hoje );
	if ( ! $d || ! $h ) return null;
	return (int) $h->diff( $d )->format( '%r%a' );
}

/** "Hoje", "Amanhã", "Daqui a N dias" ou "Passou". */
function cp_ac_cal_texto_dias( $dias ) {
	if ( null === $dias ) return '';
	if ( $dias < 0 ) return __( 'Passou', 'contabilidade-pro' );
	if ( 0 === $dias ) return __( 'Hoje', 'contabilidade-pro' );
	if ( 1 === $dias ) return __( 'Amanhã', 'contabilidade-pro' );
	/* translators: %d: número de dias */
	return sprintf( __( 'Daqui a %d dias', 'contabilidade-pro' ), $dias );
}

function cp_ac_cal_nome_mes( $mes ) {
	$nomes = [ 1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' ];
	return isset( $nomes[ (int) $mes ] ) ? $nomes[ (int) $mes ] : (string) $mes;
}

/** "20/01 · terça" a partir de AAAA-MM-DD. */
function cp_ac_cal_dia( $data ) {
	$d = date_create( $data );
	if ( ! $d ) return $data;
	$dias = [ 'domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado' ];
	return $d->format( 'd/m' ) . ' · ' . $dias[ (int) $d->format( 'w' ) ];
}

// ─── Dados ──────────────────────────────────────────────────────────────────

function cp_ac_calendario( $empresa_id ) {
	$dados = get_post_meta( $empresa_id, '_cp_calendario', true );
	if ( ! is_array( $dados ) ) $dados = [];
	return [
		'prazos'        => isset( $dados['prazos'] ) && is_array( $dados['prazos'] ) ? $dados['prazos'] : [],
		'atualizado_em' => isset( $dados['atualizado_em'] ) ? $dados['atualizado_em'] : '',
	];
}

// ─── REST (Work → site) ─────────────────────────────────────────────────────

function cp_ac_rest_routes_calendario() {
	register_rest_route( 'cp/v1', '/calendario', [
		[
			'methods'             => 'POST',
			'callback'            => 'cp_ac_rest_sincronizar_calendario',
			'permission_callback' => 'cp_ac_rest_permissao',
			'args'                => [
				'empresas' => [ 'required' => true, 'type' => 'array' ],
			],
		],
	] );
}
add_action( 'rest_api_init', 'cp_ac_rest_routes_calendario' );

function cp_ac_rest_sincronizar_calendario( $request ) {
	$atualizadas   = 0;
	$desconhecidas = [];
	foreach ( (array) $request->get_param( 'empresas' ) as $e ) {
		if ( ! is_array( $e ) || empty( $e['work_id'] ) ) continue;
		$empresa_id = cp_ac_empresa_by_work_id( $e['work_id'] );
		if ( ! $empresa_id ) {
			$desconhecidas[] = (string) $e['work_id'];
			continue;
		}
		update_post_meta( $empresa_id, '_cp_calendario', [
			'prazos'        => cp_ac_cal_normalizar_prazos( isset( $e['prazos'] ) ? $e['prazos'] : [] ),
			'atualizado_em' => current_time( 'mysql' ),
		] );
		$atualizadas++;
	}
	return rest_ensure_response( [ 'ok' => true, 'atualizadas' => $atualizadas, 'desconhecidas' => $desconhecidas ] );
}

// ─── Vista ──────────────────────────────────────────────────────────────────

function cp_ac_vista_calendario_fiscal() {
	$empresa_id = cp_ac_empresa_ativa();
	$hoje       = current_time( 'Y-m-d' );
	$prazos     = cp_ac_calendario( $empresa_id )['prazos'];
	// Os do mês corrente que já passaram ficam à vista (esbatidos); os de
	// meses anteriores saem.
	$prazos = array_values( array_filter( $prazos, function ( $p ) use ( $hoje ) {
		return substr( $p['data'], 0, 7 ) >= substr( $hoje, 0, 7 );
	} ) );
	cp_ac_movel_calendario( $prazos, $hoje );
	?>
	<div class="acm-so-computador">
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Calendário', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Os próximos prazos fiscais da sua empresa. Os valores a pagar e as guias estão em Pagamentos ao Estado.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php if ( ! $prazos ) : ?>
		<?php cp_ac_vazio( __( 'Sem prazos registados', 'contabilidade-pro' ), __( 'Os próximos prazos e obrigações fiscais da sua empresa vão aparecer aqui.', 'contabilidade-pro' ) ); ?>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<?php foreach ( cp_ac_cal_por_mes( $prazos ) as $chave => $lista ) :
		list( $ano, $mes ) = array_map( 'intval', explode( '-', $chave ) );
		?>
		<div class="ac-card" style="padding:22px">
			<div class="ac-sec-head">
				<h3 style="font-size:16px"><?php echo esc_html( ucfirst( cp_ac_cal_nome_mes( $mes ) ) . ' ' . $ano ); ?></h3>
			</div>
			<div class="ac-table-wrap">
				<table class="ac-table ac-cal-tabela ac-table-cartoes">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Data', 'contabilidade-pro' ); ?></th>
							<th><?php esc_html_e( 'Prazo', 'contabilidade-pro' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $lista as $p ) :
							$dias = cp_ac_cal_dias_ate( $p['data'], $hoje );
							?>
							<tr<?php echo ( null !== $dias && $dias < 0 ) ? ' style="opacity:.55"' : ''; ?>>
								<td class="ac-c-meta" style="white-space:nowrap;font-variant-numeric:tabular-nums"><?php echo esc_html( cp_ac_cal_dia( $p['data'] ) ); ?></td>
								<td class="ac-c-titulo">
									<div><?php echo esc_html( $p['titulo'] ); ?></div>
									<?php if ( $p['referente'] ) : ?>
										<div style="color:var(--ac-muted);font-size:13px"><?php echo esc_html( sprintf( __( 'Referente a %s', 'contabilidade-pro' ), $p['referente'] ) ); ?></div>
									<?php endif; ?>
								</td>
								<td class="ac-c-valor" style="text-align:right;white-space:nowrap">
									<?php if ( null !== $dias && $dias >= 0 && $dias <= 7 ) : ?>
										<span class="ac-badge ac-badge-<?php echo $dias <= 2 ? 'red' : 'blue'; ?>"><?php echo esc_html( cp_ac_cal_texto_dias( $dias ) ); ?></span>
									<?php else : ?>
										<span style="color:var(--ac-muted);font-size:13px"><?php echo esc_html( cp_ac_cal_texto_dias( $dias ) ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endforeach; ?>
	</div>
	<?php
}
