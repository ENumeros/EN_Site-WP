<?php
/**
 * Contingência da ligação Work → site, DESLIGADA por omissão.
 *
 * O alojamento deixou de passar o cabeçalho Authorization ao WordPress
 * (2026-12-21) e a Work leva 401 em tudo. Só com o interruptor ligado em
 * wp-admin → Área de Cliente → Ligação à Work é que se lê a mesma credencial
 * do cabeçalho X-CP-Autorizacao (que a Work só envia com o interruptor dela
 * ligado, em Configurações → Site e OneDrive). Quem valida continua a ser o WordPress,
 * com a Application Password e as permissões do costume: aqui só se preenche
 * o que o servidor deixou de preencher, como faz o próprio WordPress em
 * wp_populate_basic_auth_from_authorization_header().
 *
 * Retirar quando o alojamento voltar a passar o Authorization.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// [ utilizador, password ] do cabeçalho de contingência, ou null se este
// pedido não o deve usar. O Authorization normal ganha sempre.
function cp_ac_contingencia_credencial( array $server ) {
	if ( isset( $server['PHP_AUTH_USER'] ) || isset( $server['PHP_AUTH_PW'] ) ) return null;

	// Só as duas APIs que a Work usa.
	$caminho = (string) strtok( (string) ( $server['REQUEST_URI'] ?? '' ), '?' );
	if ( ! preg_match( '%^/wp-json/(cp/v1|wp/v2)/%', $caminho ) ) return null;

	$cabecalho = (string) ( $server['HTTP_X_CP_AUTORIZACAO'] ?? '' );
	if ( ! preg_match( '%^Basic ([a-z\d/+]+={0,2})$%i', $cabecalho, $m ) ) return null;

	$par = base64_decode( $m[1], true );
	if ( false === $par || false === strpos( $par, ':' ) ) return null;
	return explode( ':', $par, 2 );
}

function cp_ac_contingencia_ligada() {
	return '1' === (string) get_option( 'cp_auth_contingencia', '0' );
}

function cp_ac_contingencia_aplicar() {
	if ( ! cp_ac_contingencia_ligada() ) return;
	$credencial = cp_ac_contingencia_credencial( $_SERVER );
	if ( null === $credencial ) return;
	$_SERVER['PHP_AUTH_USER'] = $credencial[0];
	$_SERVER['PHP_AUTH_PW']   = $credencial[1];
}
cp_ac_contingencia_aplicar();

// ─── Interruptor no wp-admin ──────────────────────────────────────────────

// Prioridade 20: o menu "Área de Cliente" (area-cliente.php) tem de já existir.
function cp_ac_contingencia_menu() {
	add_submenu_page(
		'cp_area_cliente',
		__( 'Ligação à Work', 'contabilidade-pro' ),
		__( 'Ligação à Work', 'contabilidade-pro' ),
		'manage_options',
		'cp_ligacao_work',
		'cp_ac_contingencia_pagina'
	);
}
add_action( 'admin_menu', 'cp_ac_contingencia_menu', 20 );

function cp_ac_contingencia_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$ligada = cp_ac_contingencia_ligada();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Ligação à Work', 'contabilidade-pro' ); ?></h1>
		<h2><?php esc_html_e( 'Contingência', 'contabilidade-pro' ); ?></h2>
		<p><strong><?php echo esc_html( $ligada ? __( 'Ligada', 'contabilidade-pro' ) : __( 'Desligada', 'contabilidade-pro' ) ); ?></strong></p>
		<p><?php esc_html_e( 'Só para quando o alojamento bloqueia a ligação da Work (erro 401). Liga primeiro aqui e depois na Work, em Configurações › Site e OneDrive.', 'contabilidade-pro' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cp_contingencia">
			<input type="hidden" name="ligar" value="<?php echo esc_attr( $ligada ? '0' : '1' ); ?>">
			<?php wp_nonce_field( 'cp_contingencia' ); ?>
			<button type="submit" class="button button-primary"><?php echo esc_html( $ligada ? __( 'Desligar', 'contabilidade-pro' ) : __( 'Ligar', 'contabilidade-pro' ) ); ?></button>
		</form>
	</div>
	<?php
}

function cp_ac_contingencia_gravar() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Não tem permissão para fazer isto.', 'contabilidade-pro' ), '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'cp_contingencia' );
	update_option( 'cp_auth_contingencia', isset( $_POST['ligar'] ) && '1' === $_POST['ligar'] ? '1' : '0' );
	wp_safe_redirect( admin_url( 'admin.php?page=cp_ligacao_work' ) );
	exit;
}
add_action( 'admin_post_cp_contingencia', 'cp_ac_contingencia_gravar' );
