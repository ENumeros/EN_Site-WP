<?php
/**
 * Lembretes da equipa com data e hora (v2.13.1).
 *
 * Diferentes dos Lembretes por empresa (inc/area-cliente-tarefas.php): são só
 * da equipa, o cliente nunca os vê, e à hora marcada sai um push para o
 * telemóvel de quem tem acesso ao Backoffice, fora do aviso em bloco de hora
 * a hora (cp_push_notificar_equipa).
 *
 * Quem os cria é a Work: POST /cp/v1/lembretes-equipa manda, por origem (ex.:
 * "redes"), a lista completa dos que estão por tratar. O que já não vem na
 * lista sai; na resposta vai o que a equipa marcou como feito aqui.
 *
 * O WP-Cron só corre com visitas; o pedido da Work (de 5 em 5 minutos) também
 * manda os que já chegaram à hora.
 *
 * Opção `cp_lembretes_equipa`: [ "origem|chave" => [ origem, chave, titulo,
 * texto, link, quando, avisado, feito_em, feito_por ] ], com horas em Unix.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Mais velho do que isto já não toca no telemóvel (fica só na lista).
const CP_LEMBRETE_EQUIPA_ATRASO = 43200; // 12 horas

function cp_lembretes_equipa() {
	$todos = get_option( 'cp_lembretes_equipa', [] );
	return is_array( $todos ) ? $todos : [];
}

// ─── Lógica pura (testada) ──────────────────────────────────────────────────

/**
 * Lista depois de a Work mandar a sua. Mantém o que já foi avisado e feito;
 * uma hora nova volta a avisar. As outras origens não mudam.
 */
function cp_lembretes_equipa_calc_juntar( array $atuais, $origem, array $novos ) {
	$saida = array_filter( $atuais, function ( $l ) use ( $origem ) { return $l['origem'] !== $origem; } );
	foreach ( $novos as $n ) {
		$id    = $origem . '|' . $n['chave'];
		$antes = $atuais[ $id ] ?? null;
		$saida[ $id ] = array_merge( $n, [
			'origem'    => $origem,
			'avisado'   => $antes && $antes['quando'] === $n['quando'] ? $antes['avisado'] : 0,
			'feito_em'  => $antes['feito_em'] ?? 0,
			'feito_por' => $antes['feito_por'] ?? 0,
		] );
	}
	return $saida;
}

/** Ids dos que chegaram à hora e ainda não foram avisados. */
function cp_lembretes_equipa_calc_a_avisar( array $todos, $agora ) {
	return array_keys( array_filter( $todos, function ( $l ) use ( $agora ) {
		return ! $l['avisado'] && ! $l['feito_em'] && $l['quando'] <= $agora && $agora - $l['quando'] <= CP_LEMBRETE_EQUIPA_ATRASO;
	} ) );
}

/** Hora do próximo aviso, ou 0. */
function cp_lembretes_equipa_calc_proximo( array $todos, $agora ) {
	$horas = [];
	foreach ( $todos as $l ) {
		if ( ! $l['avisado'] && ! $l['feito_em'] && $l['quando'] > $agora ) $horas[] = $l['quando'];
	}
	return $horas ? min( $horas ) : 0;
}

/** Por fazer, o mais próximo primeiro. */
function cp_lembretes_equipa_calc_abertos( array $todos ) {
	$abertos = array_filter( $todos, function ( $l ) { return ! $l['feito_em']; } );
	uasort( $abertos, function ( $a, $b ) { return $a['quando'] <=> $b['quando']; } );
	return $abertos;
}

// ─── Aviso no telemóvel ─────────────────────────────────────────────────────

function cp_lembretes_equipa_guardar( array $todos ) {
	update_option( 'cp_lembretes_equipa', $todos, false );
	wp_clear_scheduled_hook( 'cp_lembretes_equipa_avisar' );
	$proximo = cp_lembretes_equipa_calc_proximo( $todos, time() );
	if ( $proximo ) wp_schedule_single_event( $proximo, 'cp_lembretes_equipa_avisar' );
}

/** Subscrições de toda a equipa: [ [ user_id, subscrição ], ... ]. */
function cp_lembretes_equipa_dispositivos() {
	$saida = [];
	foreach ( get_users( [ 'meta_key' => 'cp_push_subscricoes', 'meta_compare' => 'EXISTS' ] ) as $u ) {
		if ( ! cp_backoffice_utilizador_tem_acesso( $u->ID ) ) continue;
		foreach ( cp_push_subscricoes_utilizador( $u->ID ) as $s ) $saida[] = [ $u->ID, $s ];
	}
	return $saida;
}

function cp_lembretes_equipa_avisar() {
	$todos = cp_lembretes_equipa();
	$ids   = cp_lembretes_equipa_calc_a_avisar( $todos, time() );
	if ( ! $ids ) return;
	// Marca antes de enviar, para um segundo pedido ao mesmo tempo não repetir.
	foreach ( $ids as $id ) $todos[ $id ]['avisado'] = time();
	cp_lembretes_equipa_guardar( $todos );

	$dispositivos = cp_lembretes_equipa_dispositivos();
	foreach ( $ids as $id ) {
		$payload = wp_json_encode( [
			'titulo' => $todos[ $id ]['titulo'],
			'corpo'  => $todos[ $id ]['texto'],
			'url'    => cp_lembretes_equipa_url(),
		] );
		foreach ( $dispositivos as $d ) cp_push_enviar_subscricao( $d[0], $d[1], $payload, 'high' );
	}
}
add_action( 'cp_lembretes_equipa_avisar', 'cp_lembretes_equipa_avisar' );

function cp_lembretes_equipa_url() {
	return add_query_arg( 'vista', 'empresa', home_url( '/backoffice/' ) );
}

// ─── REST (Work → site) ─────────────────────────────────────────────────────

function cp_lembretes_equipa_rest_routes() {
	register_rest_route( 'cp/v1', '/lembretes-equipa', [
		'methods'             => 'POST',
		'callback'            => 'cp_lembretes_equipa_rest_sincronizar',
		'permission_callback' => 'cp_ac_rest_permissao',
		'args'                => [
			'origem'     => [ 'required' => true, 'type' => 'string' ],
			'lembretes'  => [ 'required' => true, 'type' => 'array' ],
		],
	] );
}
add_action( 'rest_api_init', 'cp_lembretes_equipa_rest_routes' );

function cp_lembretes_equipa_rest_sincronizar( $request ) {
	$origem = sanitize_key( (string) $request->get_param( 'origem' ) );
	$novos  = [];
	foreach ( (array) $request->get_param( 'lembretes' ) as $l ) {
		$n = [
			'chave'  => sanitize_key( (string) ( $l['chave'] ?? '' ) ),
			'titulo' => sanitize_text_field( (string) ( $l['titulo'] ?? '' ) ),
			'texto'  => sanitize_text_field( (string) ( $l['texto'] ?? '' ) ),
			'link'   => esc_url_raw( (string) ( $l['link'] ?? '' ) ),
			'quando' => (int) ( $l['quando'] ?? 0 ),
		];
		if ( '' === $n['chave'] || '' === $n['titulo'] || $n['quando'] <= 0 ) {
			return new WP_Error( 'cp_lembrete_invalido', __( 'Cada lembrete precisa de chave, título e hora.', 'contabilidade-pro' ), [ 'status' => 400 ] );
		}
		$novos[] = $n;
	}
	if ( '' === $origem ) return new WP_Error( 'cp_lembrete_invalido', __( 'Falta a origem.', 'contabilidade-pro' ), [ 'status' => 400 ] );

	cp_lembretes_equipa_guardar( cp_lembretes_equipa_calc_juntar( cp_lembretes_equipa(), $origem, $novos ) );
	cp_lembretes_equipa_avisar();

	$saida = [];
	foreach ( cp_lembretes_equipa() as $l ) {
		if ( $l['origem'] === $origem ) $saida[] = [ 'chave' => $l['chave'], 'avisado' => (int) $l['avisado'], 'feito_em' => (int) $l['feito_em'] ];
	}
	return rest_ensure_response( [ 'ok' => true, 'lembretes' => $saida, 'dispositivos' => count( cp_lembretes_equipa_dispositivos() ) ] );
}

// ─── Marcar como feito (Backoffice) ─────────────────────────────────────────

function cp_lembretes_equipa_handle_feito() {
	if ( ! cp_backoffice_utilizador_tem_acesso( get_current_user_id() ) ) wp_die( esc_html__( 'Sem acesso.', 'contabilidade-pro' ) );
	check_admin_referer( 'cp_lembrete_equipa_feito', 'cp_lembrete_nonce' );
	$id    = isset( $_POST['lembrete'] ) ? sanitize_text_field( wp_unslash( $_POST['lembrete'] ) ) : '';
	$todos = cp_lembretes_equipa();
	if ( isset( $todos[ $id ] ) && ! $todos[ $id ]['feito_em'] ) {
		$todos[ $id ]['feito_em']  = time();
		$todos[ $id ]['feito_por'] = get_current_user_id();
		cp_lembretes_equipa_guardar( $todos );
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : cp_lembretes_equipa_url() );
	exit;
}
add_action( 'admin_post_cp_lembrete_equipa_feito', 'cp_lembretes_equipa_handle_feito' );

// ─── Ecrã ───────────────────────────────────────────────────────────────────

function cp_lembretes_equipa_quando( $quando ) {
	return wp_date( 'd/m, H:i', $quando, new DateTimeZone( 'Europe/Lisbon' ) );
}

/** Cartão "Da equipa" na página Lembretes (computador e telemóvel). Sem nenhum, não aparece. */
function cp_lembretes_equipa_render() {
	$abertos = cp_lembretes_equipa_calc_abertos( cp_lembretes_equipa() );
	if ( ! $abertos ) return;
	?>
	<section style="margin-top:18px">
		<h2 class="acm-titulo" style="font-size:17px;margin-bottom:10px"><?php esc_html_e( 'Da equipa', 'contabilidade-pro' ); ?></h2>
		<div class="ac-card" style="padding:6px 18px 14px">
			<?php foreach ( $abertos as $id => $l ) : ?>
				<div class="ac-req-row" style="gap:12px">
					<div style="min-width:0">
						<div style="font-size:14px;font-weight:600"><?php echo esc_html( $l['titulo'] ); ?></div>
						<div class="ac-sec-sub"><?php echo esc_html( cp_lembretes_equipa_quando( $l['quando'] ) . ( '' !== $l['texto'] ? ' · ' . $l['texto'] : '' ) ); ?></div>
						<?php if ( '' !== $l['link'] ) : ?><a href="<?php echo esc_url( $l['link'] ); ?>" target="_blank" rel="noopener" style="display:inline-block;padding:8px 0;font-size:13.5px;font-weight:600"><?php esc_html_e( 'Abrir ↗', 'contabilidade-pro' ); ?></a><?php endif; ?>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;flex:none">
						<?php wp_nonce_field( 'cp_lembrete_equipa_feito', 'cp_lembrete_nonce', true ); ?>
						<input type="hidden" name="action" value="cp_lembrete_equipa_feito">
						<input type="hidden" name="lembrete" value="<?php echo esc_attr( $id ); ?>">
						<button type="submit" class="ac-btn ac-btn-primary"><?php esc_html_e( 'Feito', 'contabilidade-pro' ); ?></button>
					</form>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}
