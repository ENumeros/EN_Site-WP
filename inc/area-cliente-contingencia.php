<?php
/**
 * Contingência da ligação Work → site, DESLIGADA por omissão.
 *
 * O alojamento deixou de passar o cabeçalho Authorization ao WordPress
 * (2026-12-21) e a Work leva 401 em tudo. Só com esta linha no wp-config.php
 *
 *     define( 'CP_AUTH_CONTINGENCIA', true );
 *
 * é que se lê a mesma credencial do cabeçalho X-CP-Autorizacao (que a Work só
 * envia com WORK_WP_CONTINGENCIA=1). Quem valida continua a ser o WordPress,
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

function cp_ac_contingencia_aplicar() {
	if ( ! defined( 'CP_AUTH_CONTINGENCIA' ) || true !== CP_AUTH_CONTINGENCIA ) return;
	$credencial = cp_ac_contingencia_credencial( $_SERVER );
	if ( null === $credencial ) return;
	$_SERVER['PHP_AUTH_USER'] = $credencial[0];
	$_SERVER['PHP_AUTH_PW']   = $credencial[1];
}
cp_ac_contingencia_aplicar();
