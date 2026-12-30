<?php
/**
 * Área de Cliente — Notificações Push (Web Push / PWA)
 *
 * Implementação própria do protocolo Web Push (VAPID + aes128gcm, RFC
 * 8291/8292), só com `ext-openssl` — sem nenhuma dependência de
 * Composer em runtime. Motivo: o deploy para produção (`.cpanel.yml`)
 * é uma cópia de ficheiros (`cp -R *`), sem `composer install`; uma
 * dependência de runtime obrigaria a comitar `vendor/` ou a mudar o
 * deploy. Ver CLAUDE.md.
 *
 * Fluxo:
 *  1. O browser subscreve-se (push.js) → POST /wp-json/cp/v1/push/subscrever
 *     → guardado em usermeta 'cp_push_subscricoes'.
 *  2. Um evento do backend (ex.: novo pendente da Work) chama
 *     cp_push_notificar_empresa() → resolve utilizadores com acesso a
 *     essa empresa (reaproveita cp_ac_user_empresas()) → envia a cada
 *     subscrição.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Base64url ──────────────────────────────────────────────────────────────

function cp_push_base64url_encode( $dados ) {
	return rtrim( strtr( base64_encode( $dados ), '+/', '-_' ), '=' );
}

function cp_push_base64url_decode( $dados ) {
	$dados = strtr( $dados, '-_', '+/' );
	$resto = strlen( $dados ) % 4;
	if ( $resto ) {
		$dados .= str_repeat( '=', 4 - $resto );
	}
	return base64_decode( $dados );
}

// ─── Chaves VAPID ───────────────────────────────────────────────────────────
// Geradas uma única vez (lazy, na primeira notificação ou subscrição) e
// guardadas na opção 'cp_push_vapid_keys'. A chave privada nunca sai do
// servidor; a pública é enviada ao browser para a subscrição.

function cp_push_vapid_keys() {
	$guardadas = get_option( 'cp_push_vapid_keys' );
	if ( is_array( $guardadas ) && ! empty( $guardadas['public'] ) && ! empty( $guardadas['private_pem'] ) ) {
		return $guardadas;
	}

	$par = openssl_pkey_new( [
		'curve_name'       => 'prime256v1',
		'private_key_type' => OPENSSL_KEYTYPE_EC,
	] );
	if ( false === $par ) {
		return null; // ext-openssl indisponível ou sem suporte a EC.
	}

	openssl_pkey_export( $par, $private_pem );
	$detalhes = openssl_pkey_get_details( $par );
	$ponto    = cp_push_ponto_ec_nao_comprimido( $detalhes['ec']['x'], $detalhes['ec']['y'] );

	$chaves = [
		'public'      => cp_push_base64url_encode( $ponto ),
		'private_pem' => $private_pem,
	];
	update_option( 'cp_push_vapid_keys', $chaves, false );
	return $chaves;
}

// Ponto EC não comprimido (0x04 || X || Y), X e Y sempre com 32 bytes
// (openssl_pkey_get_details() devolve sem zeros à esquerda).
function cp_push_ponto_ec_nao_comprimido( $x, $y ) {
	return "\x04" . str_pad( $x, 32, "\x00", STR_PAD_LEFT ) . str_pad( $y, 32, "\x00", STR_PAD_LEFT );
}

// Converte um ponto EC P-256 não comprimido (65 bytes) numa chave
// pública OpenSSL utilizável, embrulhando-o no cabeçalho DER fixo de
// SubjectPublicKeyInfo para id-ecPublicKey/prime256v1 (RFC 5480).
function cp_push_ponto_para_chave_publica( $ponto ) {
	$prefixo_der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00";
	$pem = "-----BEGIN PUBLIC KEY-----\n"
		. chunk_split( base64_encode( $prefixo_der . $ponto ), 64, "\n" )
		. "-----END PUBLIC KEY-----\n";
	return openssl_pkey_get_public( $pem );
}

// ─── HKDF (RFC 5869) ────────────────────────────────────────────────────────

function cp_push_hkdf_extract( $salt, $ikm ) {
	return hash_hmac( 'sha256', $ikm, $salt, true );
}

function cp_push_hkdf_expand( $prk, $info, $length ) {
	// Só precisamos de comprimentos ≤ 32 (o tamanho do hash SHA-256),
	// por isso uma única ronda (T(1)) já dá os bytes todos.
	return substr( hash_hmac( 'sha256', $info . chr( 1 ), $prk, true ), 0, $length );
}

// ─── JWT de autorização VAPID (RFC 8292) ───────────────────────────────────

function cp_push_vapid_jwt( $endpoint ) {
	$chaves = cp_push_vapid_keys();
	if ( ! $chaves ) return null;

	$origem = wp_parse_url( $endpoint );
	$aud    = $origem['scheme'] . '://' . $origem['host'];

	$cabecalho = cp_push_base64url_encode( wp_json_encode( [ 'typ' => 'JWT', 'alg' => 'ES256' ] ) );
	$claims    = cp_push_base64url_encode( wp_json_encode( [
		'aud' => $aud,
		'exp' => time() + ( 12 * HOUR_IN_SECONDS ),
		'sub' => 'mailto:' . cp_opt( 'cp_email', get_option( 'admin_email' ) ),
	] ) );
	$por_assinar = $cabecalho . '.' . $claims;

	$chave_privada = openssl_pkey_get_private( $chaves['private_pem'] );
	if ( ! $chave_privada || ! openssl_sign( $por_assinar, $assinatura_der, $chave_privada, OPENSSL_ALGO_SHA256 ) ) {
		return null;
	}

	$assinatura = cp_push_der_para_raw_ecdsa( $assinatura_der, 32 );
	return $por_assinar . '.' . cp_push_base64url_encode( $assinatura );
}

// Converte uma assinatura ECDSA em DER (duas INTEGER — r e s) para o
// formato "raw" r||s de tamanho fixo exigido pelo JWS (RFC 7518 §3.4).
function cp_push_der_para_raw_ecdsa( $der, $tamanho_componente ) {
	$offset = 2; // salta SEQUENCE + tamanho total
	$extrair = function ( $der, &$offset ) use ( $tamanho_componente ) {
		$offset++; // tag INTEGER (0x02)
		$comprimento = ord( $der[ $offset ] );
		$offset++;
		$valor = substr( $der, $offset, $comprimento );
		$offset += $comprimento;
		$valor = ltrim( $valor, "\x00" ); // remove zero de padding de sinal
		return str_pad( $valor, $tamanho_componente, "\x00", STR_PAD_LEFT );
	};
	$r = $extrair( $der, $offset );
	$s = $extrair( $der, $offset );
	return $r . $s;
}

// ─── Cifra do payload (aes128gcm, RFC 8188 + RFC 8291) ─────────────────────

function cp_push_cifrar( $payload_json, array $subscricao ) {
	$chave_utilizador = cp_push_base64url_decode( $subscricao['keys']['p256dh'] );
	$segredo_auth     = cp_push_base64url_decode( $subscricao['keys']['auth'] );

	$efemero = openssl_pkey_new( [ 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC ] );
	if ( ! $efemero ) return null;
	$detalhes_efemero = openssl_pkey_get_details( $efemero );
	$ponto_servidor   = cp_push_ponto_ec_nao_comprimido( $detalhes_efemero['ec']['x'], $detalhes_efemero['ec']['y'] );

	$chave_publica_utilizador = cp_push_ponto_para_chave_publica( $chave_utilizador );
	if ( ! $chave_publica_utilizador ) return null;

	$segredo_partilhado = openssl_pkey_derive( $chave_publica_utilizador, $efemero, 32 );
	if ( ! $segredo_partilhado ) return null;

	// RFC 8291 §3.3 — deriva o IKM final a partir do segredo partilhado
	// e do segredo de autenticação da subscrição.
	$info_ikm = "WebPush: info\x00" . $chave_utilizador . $ponto_servidor;
	$prk_ikm  = cp_push_hkdf_extract( $segredo_auth, $segredo_partilhado );
	$ikm      = cp_push_hkdf_expand( $prk_ikm, $info_ikm, 32 );

	// RFC 8188 §2.1 — deriva chave de cifra (CEK) e nonce a partir de um
	// salt aleatório por mensagem.
	$salt = random_bytes( 16 );
	$prk  = cp_push_hkdf_extract( $salt, $ikm );
	$cek  = cp_push_hkdf_expand( $prk, "Content-Encoding: aes128gcm\x00", 16 );
	$nonce = cp_push_hkdf_expand( $prk, "Content-Encoding: nonce\x00", 12 );

	// Delimitador de registo único (0x02) sem padding adicional — a
	// mensagem cabe sempre num só "record" (record_size = 4096).
	$texto_cifrado = openssl_encrypt(
		$payload_json . "\x02",
		'aes-128-gcm',
		$cek,
		OPENSSL_RAW_DATA,
		$nonce,
		$tag,
		'',
		16
	);
	if ( false === $texto_cifrado ) return null;

	$cabecalho_rfc8188 = $salt . pack( 'N', 4096 ) . chr( strlen( $ponto_servidor ) ) . $ponto_servidor;
	return $cabecalho_rfc8188 . $texto_cifrado . $tag;
}

// ─── Envio ao serviço de push do browser ───────────────────────────────────

function cp_push_enviar_subscricao( $user_id, array $subscricao, $payload_json, $urgencia = 'normal' ) {
	$corpo = cp_push_cifrar( $payload_json, $subscricao );
	if ( null === $corpo ) return false;

	$chaves = cp_push_vapid_keys();
	$jwt    = cp_push_vapid_jwt( $subscricao['endpoint'] );
	if ( ! $chaves || ! $jwt ) return false;

	$resposta = wp_remote_post( $subscricao['endpoint'], [
		'headers' => [
			'Content-Type'     => 'application/octet-stream',
			'Content-Encoding' => 'aes128gcm',
			'TTL'              => (string) DAY_IN_SECONDS,
			'Urgency'          => $urgencia,
			'Authorization'    => 'vapid t=' . $jwt . ', k=' . $chaves['public'],
		],
		'body'    => $corpo,
		'timeout' => 15,
	] );

	if ( is_wp_error( $resposta ) ) {
		return false;
	}

	$codigo = wp_remote_retrieve_response_code( $resposta );
	if ( in_array( $codigo, [ 404, 410 ], true ) ) {
		// Subscrição morta (desinstalada, permissão revogada, etc.).
		cp_push_remover_subscricao( $user_id, $subscricao['endpoint'] );
	}
	return $codigo >= 200 && $codigo < 300;
}

// ─── Subscrições (usermeta 'cp_push_subscricoes') ──────────────────────────

function cp_push_subscricoes_utilizador( $user_id ) {
	$subscricoes = get_user_meta( $user_id, 'cp_push_subscricoes', true );
	return is_array( $subscricoes ) ? $subscricoes : [];
}

function cp_push_guardar_subscricao( $user_id, array $subscricao ) {
	if ( empty( $subscricao['endpoint'] ) || empty( $subscricao['keys']['p256dh'] ) || empty( $subscricao['keys']['auth'] ) ) {
		return false;
	}
	$subscricoes = array_values( array_filter( cp_push_subscricoes_utilizador( $user_id ), function ( $s ) use ( $subscricao ) {
		return $s['endpoint'] !== $subscricao['endpoint'];
	} ) );
	$subscricoes[] = [
		'endpoint' => $subscricao['endpoint'],
		'keys'     => [
			'p256dh' => $subscricao['keys']['p256dh'],
			'auth'   => $subscricao['keys']['auth'],
		],
		'criada_em' => current_time( 'mysql' ),
	];
	update_user_meta( $user_id, 'cp_push_subscricoes', $subscricoes );
	return true;
}

function cp_push_remover_subscricao( $user_id, $endpoint ) {
	$subscricoes = array_values( array_filter( cp_push_subscricoes_utilizador( $user_id ), function ( $s ) use ( $endpoint ) {
		return $s['endpoint'] !== $endpoint;
	} ) );
	update_user_meta( $user_id, 'cp_push_subscricoes', $subscricoes );
}

// ─── Rotas REST: subscrever / cancelar ──────────────────────────────────────

function cp_push_rest_routes() {
	register_rest_route( 'cp/v1', '/push/subscrever', [
		[
			'methods'             => 'POST',
			'callback'            => 'cp_push_rest_subscrever',
			'permission_callback' => 'cp_push_rest_permissao',
		],
	] );
	register_rest_route( 'cp/v1', '/push/estado', [
		[
			'methods'             => 'POST',
			'callback'            => 'cp_push_rest_estado',
			'permission_callback' => 'cp_push_rest_permissao',
		],
	] );
	register_rest_route( 'cp/v1', '/push/cancelar', [
		[
			'methods'             => 'POST',
			'callback'            => 'cp_push_rest_cancelar',
			'permission_callback' => 'cp_push_rest_permissao',
		],
	] );
}
add_action( 'rest_api_init', 'cp_push_rest_routes' );

function cp_push_rest_permissao() {
	return is_user_logged_in();
}

function cp_push_rest_subscrever( $request ) {
	$subscricao = $request->get_json_params();
	if ( ! is_array( $subscricao ) || ! cp_push_guardar_subscricao( get_current_user_id(), $subscricao ) ) {
		return new WP_Error( 'cp_push_subscricao_invalida', __( 'Subscrição inválida.', 'contabilidade-pro' ), [ 'status' => 400 ] );
	}
	cp_push_libertar_endpoint_de_outros( get_current_user_id(), $subscricao['endpoint'] );
	return rest_ensure_response( [ 'ok' => true ] );
}

// O browser tem notificações, mas são desta conta? (2026-12-03) Sem isto o
// botão dizia "Desativar" a quem entrava num browser subscrito por outra
// conta, e essa pessoa achava que as tinha ativas.
function cp_push_rest_estado( $request ) {
	return rest_ensure_response( [
		'minha' => cp_push_calc_endpoint_do_utilizador(
			cp_push_subscricoes_utilizador( get_current_user_id() ),
			(string) $request->get_param( 'endpoint' )
		),
	] );
}

// Um endpoint é um browser: pertence só a quem lá subscreveu por último
// (2026-11-27). Sem isto, quem da equipa entrou um dia com a conta de um
// cliente nesse browser continuava a receber os avisos desse cliente.
function cp_push_libertar_endpoint_de_outros( $user_id, $endpoint ) {
	$outros = get_users( [ 'meta_key' => 'cp_push_subscricoes', 'meta_compare' => 'EXISTS', 'exclude' => [ (int) $user_id ], 'fields' => 'ID' ] );
	foreach ( $outros as $outro_id ) {
		if ( in_array( $endpoint, wp_list_pluck( cp_push_subscricoes_utilizador( $outro_id ), 'endpoint' ), true ) ) {
			cp_push_remover_subscricao( $outro_id, $endpoint );
		}
	}
}

// Pura (testada): das subscrições de um cliente, as que não são de um
// browser também subscrito por alguém da equipa.
function cp_push_calc_subscricoes_sem_equipa( array $subscricoes, array $endpoints_equipa ) {
	return array_values( array_filter( $subscricoes, function ( $s ) use ( $endpoints_equipa ) {
		return ! in_array( isset( $s['endpoint'] ) ? $s['endpoint'] : '', $endpoints_equipa, true );
	} ) );
}

// Endpoints (browsers) em que alguém da equipa subscreveu as notificações.
function cp_push_endpoints_equipa() {
	$endpoints = [];
	foreach ( get_users( [ 'meta_key' => 'cp_push_subscricoes', 'meta_compare' => 'EXISTS' ] ) as $u ) {
		if ( ! cp_backoffice_utilizador_tem_acesso( $u->ID ) ) continue;
		foreach ( cp_push_subscricoes_utilizador( $u->ID ) as $s ) {
			if ( ! empty( $s['endpoint'] ) ) $endpoints[] = $s['endpoint'];
		}
	}
	return $endpoints;
}

function cp_push_rest_cancelar( $request ) {
	$endpoint = $request->get_param( 'endpoint' );
	if ( ! $endpoint ) {
		return new WP_Error( 'cp_push_endpoint_em_falta', __( 'endpoint é obrigatório.', 'contabilidade-pro' ), [ 'status' => 400 ] );
	}
	cp_push_remover_subscricao( get_current_user_id(), $endpoint );
	return rest_ensure_response( [ 'ok' => true ] );
}

// ─── Notificar todos os utilizadores de uma empresa ────────────────────────

// $ferramenta: chave de cp_ac_ferramentas() a que a notificação diz respeito.
// Só a recebe quem tem essa ferramenta nesta empresa (empresa ∩ acessos do
// utilizador, ver cp_ac_utilizador_tem_ferramenta). Vazio = todos.
// Nunca vai para a equipa (acesso ao Backoffice), mesmo que tenha empresas
// associadas: os avisos dela são os de cp_push_notificar_equipa().
// Devolve quem o recebeu (2026-12-03), para a Work saber se o aviso chegou
// a alguém: ver cp_push_calc_resumo_entrega().
function cp_push_notificar_empresa( $empresa_id, $titulo, $corpo, $url = '', $ferramenta = '' ) {
	$empresa_id = (int) $empresa_id;
	$entregas   = [];
	if ( ! $empresa_id ) return cp_push_calc_resumo_entrega( $entregas );

	// Quem tem mais do que uma empresa não saberia a qual se refere a
	// notificação sem isto — mesmo quem só tem uma, o nome não atrapalha.
	$payload = wp_json_encode( [
		'titulo' => $titulo,
		'corpo'  => sprintf(
			/* translators: 1: nome da empresa, 2: texto original da notificação */
			__( '%1$s — %2$s', 'contabilidade-pro' ),
			get_the_title( $empresa_id ),
			$corpo
		),
		'url'    => $url ? $url : home_url( '/area-de-cliente/' ),
	] );

	$endpoints_equipa = cp_push_endpoints_equipa();
	$utilizadores     = get_users( [ 'meta_key' => 'cp_empresas', 'meta_compare' => 'EXISTS' ] );
	foreach ( $utilizadores as $utilizador ) {
		if ( ! in_array( $empresa_id, cp_ac_user_empresas( $utilizador->ID ), true ) ) {
			continue;
		}
		if ( cp_backoffice_utilizador_tem_acesso( $utilizador->ID ) ) {
			continue;
		}
		if ( '' !== $ferramenta && ! cp_ac_utilizador_tem_ferramenta( $utilizador->ID, $empresa_id, $ferramenta ) ) {
			continue;
		}
		// Um browser onde a equipa também subscreveu é da equipa: não recebe
		// avisos de clientes, mesmo que lá se tenha entrado como cliente.
		$entregues = 0;
		foreach ( cp_push_calc_subscricoes_sem_equipa( cp_push_subscricoes_utilizador( $utilizador->ID ), $endpoints_equipa ) as $subscricao ) {
			if ( cp_push_enviar_subscricao( $utilizador->ID, $subscricao, $payload ) ) $entregues++;
		}
		$entregas[] = $entregues;
	}
	return cp_push_calc_resumo_entrega( $entregas );
}

// Pura (testada): $entregas tem, por cada utilizador que devia receber o
// aviso, quantos aparelhos o aceitaram (0 = sem notificações ativas ou
// todas falharam).
function cp_push_calc_resumo_entrega( array $entregas ) {
	$entregas = array_map( 'intval', $entregas );
	return [
		'utilizadores' => count( $entregas ),
		'recebido_por' => count( array_filter( $entregas ) ),
		'dispositivos' => array_sum( $entregas ),
	];
}

// Pura (testada): este endpoint está entre as subscrições do utilizador?
function cp_push_calc_endpoint_do_utilizador( array $subscricoes, $endpoint ) {
	return '' !== (string) $endpoint && in_array( (string) $endpoint, array_column( $subscricoes, 'endpoint' ), true );
}

// ─── Notificar a equipa (backoffice) ────────────────────────────────────────
// Ao contrário de cp_push_notificar_empresa(), "quem" aqui não depende de
// nenhuma empresa — é qualquer utilizador com acesso ao backoffice
// (administrador ou papel 'equipa_en', ver cp_backoffice_utilizador_tem_acesso()
// em inc/area-cliente-backoffice.php). Regista sempre o evento no feed do
// backoffice, mesmo que o envio do push falhe para todos os dispositivos.

// Desde 2026-12-03 a equipa não recebe um push por novidade: cada uma fica
// no feed (por tratar) e sai um aviso em bloco, no máximo um por hora, que
// abre a matriz do Resumo do Backoffice. A primeira novidade depois de uma
// hora calma avisa logo; as seguintes juntam-se no aviso da hora seguinte
// (evento agendado 'cp_push_equipa_resumo').
const CP_PUSH_EQUIPA_INTERVALO = 3600; // 1 hora

function cp_push_notificar_equipa( $titulo, $corpo, $url = '', $empresa_id = 0, $tipo = '' ) {
	if ( function_exists( 'cp_backoffice_registar_evento' ) ) {
		cp_backoffice_registar_evento( $titulo, $corpo, $url, $empresa_id, $tipo );
	}
	$agora  = time();
	$ultimo = (int) get_option( 'cp_push_equipa_ultimo', 0 );
	if ( $agora - $ultimo >= CP_PUSH_EQUIPA_INTERVALO ) {
		cp_push_equipa_enviar_resumo();
	} elseif ( ! wp_next_scheduled( 'cp_push_equipa_resumo' ) ) {
		wp_schedule_single_event( $ultimo + CP_PUSH_EQUIPA_INTERVALO, 'cp_push_equipa_resumo' );
	}
}

// Envia o aviso em bloco com as novidades por tratar que chegaram desde o
// último. Sem novidades (ex. já tratadas entretanto) não envia nada.
function cp_push_equipa_enviar_resumo() {
	$feed    = cp_backoffice_listar_eventos( 0 );
	$eventos = cp_push_calc_eventos_por_avisar( $feed, (array) get_option( 'cp_push_equipa_avisados', [] ) );
	$nomes = [ 0 => __( 'Sem cliente', 'contabilidade-pro' ) ];
	foreach ( $eventos as $e ) {
		$id = (int) ( $e['empresa_id'] ?? 0 );
		if ( $id && ! isset( $nomes[ $id ] ) ) $nomes[ $id ] = get_the_title( $id );
	}
	$aviso = cp_push_calc_resumo_equipa( $eventos, $nomes, cp_bo_colunas_matriz() );
	if ( null === $aviso ) return;

	update_option( 'cp_push_equipa_ultimo', time(), false );
	update_option( 'cp_push_equipa_avisados', cp_push_calc_ids_avisados( $feed, $eventos, (array) get_option( 'cp_push_equipa_avisados', [] ) ), false );

	$payload = wp_json_encode( [
		'titulo' => $aviso['titulo'],
		'corpo'  => $aviso['corpo'],
		'url'    => home_url( '/backoffice/' ) . '#cp-bo-matriz',
	] );
	foreach ( get_users() as $utilizador ) {
		if ( ! cp_backoffice_utilizador_tem_acesso( $utilizador->ID ) ) continue;
		foreach ( cp_push_subscricoes_utilizador( $utilizador->ID ) as $subscricao ) {
			cp_push_enviar_subscricao( $utilizador->ID, $subscricao, $payload );
		}
	}
}
add_action( 'cp_push_equipa_resumo', 'cp_push_equipa_enviar_resumo' );

// Pura (testada): novidades por tratar que ainda não saíram num aviso. Vai
// pelo id de cada evento, não pela hora: várias novidades chegam muitas vezes
// no mesmo segundo (ex. os recebimentos do dia, num só pedido da Work) e só
// a primeira saía no aviso imediato — as outras ficavam de fora para sempre.
function cp_push_calc_eventos_por_avisar( array $feed, array $avisados ) {
	$avisados = array_flip( array_map( 'strval', $avisados ) );
	return array_values( array_filter( $feed, function ( $e ) use ( $avisados ) {
		return cp_bo_calc_evento_por_tratar( $e ) && ! empty( $e['id'] ) && ! isset( $avisados[ (string) $e['id'] ] );
	} ) );
}

// Pura (testada): ids já avisados depois deste aviso, só os que ainda estão
// no feed (o feed é aparado, a lista não cresce sem fim).
function cp_push_calc_ids_avisados( array $feed, array $enviados, array $avisados ) {
	$no_feed = array_flip( array_map( 'strval', array_filter( array_column( $feed, 'id' ) ) ) );
	$ids     = array_merge( array_map( 'strval', $avisados ), array_map( 'strval', array_column( $enviados, 'id' ) ) );
	return array_values( array_unique( array_filter( $ids, function ( $id ) use ( $no_feed ) {
		return isset( $no_feed[ $id ] );
	} ) ) );
}

// Pura (testada): título e texto do aviso em bloco, ou null sem novidades.
// Ex.: "3 novidades em 2 clientes" / "Alfa, Lda: mensagens (2) · Beta: documentos (1)".
// Até 3 clientes no texto, os restantes em "e mais N".
function cp_push_calc_resumo_equipa( array $eventos, array $nomes, array $rotulos ) {
	if ( ! $eventos ) return null;
	$por_empresa = [];
	foreach ( $eventos as $e ) {
		$id   = (int) ( $e['empresa_id'] ?? 0 );
		$tipo = cp_bo_calc_tipo_evento( $e );
		$por_empresa[ $id ][ $tipo ] = ( $por_empresa[ $id ][ $tipo ] ?? 0 ) + 1;
	}
	uasort( $por_empresa, function ( $a, $b ) { return array_sum( $b ) <=> array_sum( $a ); } );

	$partes = [];
	foreach ( array_slice( $por_empresa, 0, 3, true ) as $id => $tipos ) {
		$o_que = [];
		foreach ( $tipos as $tipo => $n ) {
			$o_que[] = mb_strtolower( $rotulos[ $tipo ] ?? $tipo ) . ' (' . $n . ')';
		}
		$partes[] = ( $nomes[ $id ] ?? '' ) . ': ' . implode( ', ', $o_que );
	}
	$corpo = implode( ' · ', $partes );
	if ( count( $por_empresa ) > 3 ) {
		/* translators: %d: número de clientes não listados */
		$corpo .= ' · ' . sprintf( __( 'e mais %d', 'contabilidade-pro' ), count( $por_empresa ) - 3 );
	}
	$n = count( $eventos );
	$c = count( $por_empresa );
	return [
		/* translators: 1: novidades, 2: clientes */
		'titulo' => sprintf(
			__( '%1$s em %2$s', 'contabilidade-pro' ),
			sprintf( 1 === $n ? __( '%d novidade', 'contabilidade-pro' ) : __( '%d novidades', 'contabilidade-pro' ), $n ),
			sprintf( 1 === $c ? __( '%d cliente', 'contabilidade-pro' ) : __( '%d clientes', 'contabilidade-pro' ), $c )
		),
		'corpo'  => $corpo,
	];
}

// ─── Rotas estáticas: service worker e manifesto PWA ───────────────────────
// Hand-rolled, sem add_rewrite_rule/flush — mesmo padrão já usado por
// outras rotas em template_redirect (sem regras de reescrita).

function cp_push_rotas_estaticas() {
	$pedido = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';

	if ( '/sw-push.js' === $pedido ) {
		status_header( 200 );
		header( 'Content-Type: application/javascript; charset=utf-8' );
		readfile( get_template_directory() . '/assets/js/push-sw.js' );
		exit;
	}

	if ( '/manifest.webmanifest' === $pedido || '/manifest-backoffice.webmanifest' === $pedido ) {
		$backoffice = '/manifest-backoffice.webmanifest' === $pedido;
		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( cp_pwa_manifesto( $backoffice ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}
}

/**
 * Manifesto PWA da Área de Cliente (ou do Backoffice).
 *
 * `id` = o `start_url` de sempre: as apps já instaladas continuam a ser a
 * mesma app (sem `id`, o Chrome usava o `start_url` como identidade).
 * Ícones "maskable" à parte dos normais: o Android recorta-os em círculo ou
 * quadrado; os normais (cantos transparentes) ficavam encolhidos num
 * círculo branco.
 */
function cp_pwa_manifesto( $backoffice ) {
	$img     = get_template_directory_uri() . '/assets/img/';
	$caminho = $backoffice ? '/backoffice/' : '/area-de-cliente/';

	$manifesto = [
		'id'               => $caminho,
		'name'             => get_bloginfo( 'name' ) . ' — ' . ( $backoffice ? __( 'Backoffice', 'contabilidade-pro' ) : __( 'Área de Cliente', 'contabilidade-pro' ) ),
		'short_name'       => get_bloginfo( 'name' ),
		'description'      => $backoffice
			? __( 'Backoffice da equipa Entre Números.', 'contabilidade-pro' )
			: __( 'Documentos, pagamentos, conta corrente e mensagens com a Entre Números.', 'contabilidade-pro' ),
		'lang'             => 'pt-PT',
		'start_url'        => home_url( $caminho ),
		'scope'            => home_url( '/' ),
		'display'          => 'standalone',
		'orientation'      => 'any',
		'background_color' => '#101A27',
		'theme_color'      => '#1F3752',
		'categories'       => [ 'business', 'finance', 'productivity' ],
		'icons'            => [
			[ 'src' => $img . 'favicon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ],
			[ 'src' => $img . 'favicon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ],
			[ 'src' => $img . 'icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable' ],
			[ 'src' => $img . 'icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ],
		],
	];

	if ( $backoffice ) {
		// Equipa (v2.6.1): atalhos para os separadores da barra e capturas
		// próprias em assets/img/pwa/equipa/ (dados de demonstração).
		$manifesto['shortcuts'] = [];
		foreach ( [ 'recebimentos' => __( 'Recibos por emitir', 'contabilidade-pro' ), 'contas' => __( 'Contas correntes', 'contabilidade-pro' ), 'mensagens' => __( 'Mensagens', 'contabilidade-pro' ) ] as $vista => $nome ) {
			$manifesto['shortcuts'][] = [
				'name'  => $nome,
				'url'   => add_query_arg( 'vista', $vista, home_url( '/backoffice/' ) ),
				'icons' => [ [ 'src' => $img . 'icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png' ] ],
			];
		}
		$manifesto['screenshots'] = cp_pwa_calc_screenshots(
			glob( get_template_directory() . '/assets/img/pwa/equipa/*.png' ) ?: [],
			$img . 'pwa/equipa/',
			__( 'Backoffice Entre Números', 'contabilidade-pro' )
		);
		if ( empty( $manifesto['screenshots'] ) ) {
			unset( $manifesto['screenshots'] );
		}
		return $manifesto;
	}

	// Atalhos (tocar e manter o ícone no Android). Uma ferramenta desligada
	// na empresa não rebenta: page-area-de-cliente.php cai no dashboard.
	$atalhos = [
		'documentos'          => __( 'Documentos', 'contabilidade-pro' ),
		'documentos_em_falta' => __( 'Documentos em Falta', 'contabilidade-pro' ),
		'pagamentos'          => __( 'Pagamentos ao Estado', 'contabilidade-pro' ),
		'conta_corrente'      => __( 'Conta Corrente', 'contabilidade-pro' ),
	];
	$manifesto['shortcuts'] = [];
	foreach ( $atalhos as $vista => $nome ) {
		$manifesto['shortcuts'][] = [
			'name'  => $nome,
			'url'   => add_query_arg( 'vista', $vista, home_url( '/area-de-cliente/' ) ),
			'icons' => [ [ 'src' => $img . 'icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png' ] ],
		];
	}

	// Imagens da janela de instalação "rica" do Android. Só entram as que
	// existem em assets/img/pwa/ (telemovel-*.png = narrow, computador-*.png
	// = wide) — tiradas com dados de demonstração, nunca de um cliente real.
	$manifesto['screenshots'] = cp_pwa_calc_screenshots(
		glob( get_template_directory() . '/assets/img/pwa/*.png' ) ?: [],
		$img . 'pwa/'
	);
	if ( empty( $manifesto['screenshots'] ) ) {
		unset( $manifesto['screenshots'] );
	}

	return $manifesto;
}

/**
 * Pura: ficheiros de captura → entradas `screenshots` do manifesto.
 * O form_factor sai do nome (telemovel-* / computador-*); outros nomes
 * ficam de fora. As dimensões vêm do próprio ficheiro.
 */
function cp_pwa_calc_screenshots( array $ficheiros, $url_base, $rotulo = '' ) {
	sort( $ficheiros );
	$saida = [];
	foreach ( $ficheiros as $ficheiro ) {
		$nome = basename( $ficheiro );
		if ( 0 === strpos( $nome, 'telemovel-' ) ) {
			$formato = 'narrow';
		} elseif ( 0 === strpos( $nome, 'computador-' ) ) {
			$formato = 'wide';
		} else {
			continue;
		}
		$dim = @getimagesize( $ficheiro );
		if ( ! $dim ) {
			continue;
		}
		$saida[] = [
			'src'         => $url_base . rawurlencode( $nome ),
			'sizes'       => $dim[0] . 'x' . $dim[1],
			'type'        => 'image/png',
			'form_factor' => $formato,
			'label'       => '' !== $rotulo ? $rotulo : __( 'Área de Cliente Entre Números', 'contabilidade-pro' ),
		];
	}
	return $saida;
}
add_action( 'template_redirect', 'cp_push_rotas_estaticas', 0 );
