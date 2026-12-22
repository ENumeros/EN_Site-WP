<?php
/**
 * Envios ao cliente (2026-12-14) — a Work prepara nos Balancetes (cada mês:
 * documentos em falta, balancete, DR provisória, resultado, prejuízos
 * fiscais), a equipa dá o ok na Work e pede aqui o envio:
 * `POST cp/v1/envios` {work_id, work_envio_id, ano, mes, assunto, corpo,
 * emails, anexos: [{nome, conteudo (base64)}], preparado_por, aprovado_por}.
 *
 * O site manda UM email a todos os escolhidos com `wp_mail` — que em produção
 * sai pelo FluentSMTP ligado à caixa Microsoft 365 geral@enumeros.pt (Graph
 * sendMail), por isso a cópia fica nos Itens enviados do Outlook, como nos
 * envios da CentralGest. Destinatários: só utilizadores da empresa que não
 * são equipa (`cp_ac_env_destinatarios()`), nunca outro endereço.
 *
 * Registo permanente: postmeta `_cp_envios` da empresa (mais recente
 * primeiro, até CP_AC_ENV_MAX), com os anexos guardados em uploads. É a
 * vista Backoffice › Envios ao cliente (só leitura). Um pedido repetido com o
 * mesmo `work_envio_id` já enviado não volta a enviar.
 *
 * v2.2.6: `assinatura` {nome, conteudo (base64)} opcional — a imagem de
 * assinatura de quem envia (Work › Configurações › Utilizadores). Com ela o
 * email vai em HTML (texto escapado + imagem embebida por cid) com o texto
 * simples como alternativa; sem ela, texto simples como antes.
 *
 * v2.3.0: `contactos` (lista de emails) opcional — contactos da ficha do
 * cliente na Work, que ainda não têm conta no site (a equipa não quer
 * convidar já os utilizadores). Vão juntos no mesmo email.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

const CP_AC_ENV_MAX      = 300;
const CP_AC_ENV_MAX_MB   = 15;
const CP_AC_ENV_MAX_ANEX = 6;
const CP_AC_ENV_MAX_ASSINATURA = 600 * 1024;
const CP_AC_ENV_MAX_CONTACTOS  = 10;
const CP_AC_ENV_CID      = 'assinatura@enumeros.pt';   // v2.2.7: com @, como pede a norma (RFC 2392)

function cp_ac_envios( $empresa_id ) {
	$r = get_post_meta( $empresa_id, '_cp_envios', true );
	return is_array( $r ) ? $r : [];
}

// Utilizadores da empresa que podem receber (clientes, nunca equipa).
function cp_ac_env_destinatarios( $empresa_id ) {
	$emails = [];
	foreach ( get_users( [ 'meta_key' => 'cp_empresas', 'meta_compare' => 'EXISTS' ] ) as $u ) {
		if ( ! in_array( (int) $empresa_id, cp_ac_user_empresas( $u->ID ), true ) ) continue;
		if ( cp_backoffice_utilizador_tem_acesso( $u->ID ) ) continue;
		if ( get_user_meta( $u->ID, '_cp_inativo', true ) ) continue;
		if ( ! is_email( $u->user_email ) ) continue;
		$emails[] = $u->user_email;
	}
	return $emails;
}

// Pura (testada): nome do anexo como o cliente o vê no email, com a
// extensão dada ('pdf' ou 'xlsx'; por omissão pdf). v2.2.7: mantém acentos,
// vírgulas e parênteses ("Pagamentos dezembro 2026 - Beta, Lda.pdf"); tira
// barras e outros caracteres que não servem num nome de ficheiro.
function cp_ac_env_calc_nome_anexo( $nome, $ext = 'pdf' ) {
	$ext  = 'xlsx' === $ext ? 'xlsx' : 'pdf';
	$nome = preg_replace( '/\.(pdf|xlsx)$/i', '', trim( (string) $nome ) );
	$nome = preg_replace( '/[^\p{L}\p{N} ._,()&-]+/u', '', $nome );
	$nome = trim( preg_replace( '/\s+/u', ' ', (string) $nome ), ' .-_,' );
	return ( '' === $nome ? 'documento' : mb_substr( $nome, 0, 100 ) ) . '.' . $ext;
}

// Pura (testada): 'pdf' ou 'xlsx' pelo conteúdo (e, no Excel, pelo nome:
// um .xlsx é um zip, e só se aceita zip com nome .xlsx); '' se não for.
function cp_ac_env_calc_tipo_anexo( $nome, $conteudo ) {
	if ( 0 === strpos( $conteudo, '%PDF' ) ) return 'pdf';
	if ( 0 === strpos( $conteudo, "PK\x03\x04" ) && preg_match( '/\.xlsx$/i', (string) $nome ) ) return 'xlsx';
	return '';
}

// Pura (testada): valida os anexos vindos da Work. Devolve
// [ 'anexos' => [ [nome, bytes] ], 'erro' => '' ]. Só PDF ou Excel (.xlsx,
// v2.2.2: pendentes e a pagar e a receber), até CP_AC_ENV_MAX_ANEX
// ficheiros de até CP_AC_ENV_MAX_MB cada.
function cp_ac_env_calc_anexos( $lista ) {
	$saida = [];
	$lista = is_array( $lista ) ? array_values( $lista ) : [];
	if ( count( $lista ) > CP_AC_ENV_MAX_ANEX ) {
		return [ 'anexos' => [], 'erro' => sprintf( 'No máximo %d anexos.', CP_AC_ENV_MAX_ANEX ) ];
	}
	foreach ( $lista as $a ) {
		$conteudo = is_array( $a ) && isset( $a['conteudo'] ) ? base64_decode( (string) $a['conteudo'], true ) : false;
		if ( false === $conteudo || '' === $conteudo ) return [ 'anexos' => [], 'erro' => 'Anexo vazio ou mal codificado.' ];
		$nome = isset( $a['nome'] ) ? (string) $a['nome'] : '';
		$tipo = cp_ac_env_calc_tipo_anexo( $nome, $conteudo );
		if ( '' === $tipo ) return [ 'anexos' => [], 'erro' => 'Só se enviam anexos em PDF ou Excel (.xlsx).' ];
		if ( strlen( $conteudo ) > CP_AC_ENV_MAX_MB * 1024 * 1024 ) {
			return [ 'anexos' => [], 'erro' => sprintf( 'Anexo maior do que %d MB.', CP_AC_ENV_MAX_MB ) ];
		}
		$saida[] = [ cp_ac_env_calc_nome_anexo( $nome, $tipo ), $conteudo ];
	}
	return [ 'anexos' => $saida, 'erro' => '' ];
}

// Pura (testada, v2.2.6): imagem de assinatura de quem envia, vinda da Work
// como {nome, conteudo (base64)}. Devolve null sem assinatura, ou
// [ 'bytes', 'tipo', 'nome', 'erro' ]. Só PNG ou JPEG até CP_AC_ENV_MAX_ASSINATURA.
function cp_ac_env_calc_assinatura( $a ) {
	if ( ! is_array( $a ) || empty( $a['conteudo'] ) ) return null;
	$bytes = base64_decode( (string) $a['conteudo'], true );
	if ( false === $bytes || '' === $bytes ) return [ 'bytes' => '', 'tipo' => '', 'nome' => '', 'erro' => 'Imagem de assinatura mal codificada.' ];
	if ( 0 === strpos( $bytes, "\x89PNG\r\n\x1a\n" ) ) {
		$tipo = 'image/png';
		$ext  = 'png';
	} elseif ( 0 === strpos( $bytes, "\xff\xd8\xff" ) ) {
		$tipo = 'image/jpeg';
		$ext  = 'jpg';
	} else {
		return [ 'bytes' => '', 'tipo' => '', 'nome' => '', 'erro' => 'A assinatura tem de ser PNG ou JPEG.' ];
	}
	if ( strlen( $bytes ) > CP_AC_ENV_MAX_ASSINATURA ) {
		return [ 'bytes' => '', 'tipo' => '', 'nome' => '', 'erro' => 'Imagem de assinatura demasiado grande.' ];
	}
	// v2.2.9: "Entre Números" é o nome que o Gmail mostra na lista da caixa de entrada.
	return [ 'bytes' => $bytes, 'tipo' => $tipo, 'nome' => 'Entre Números.' . $ext, 'erro' => '' ];
}

// Pura (testada, v2.2.6): o texto da Work em HTML simples (sem marcação
// vinda de fora: tudo escapado, quebras de linha mantidas) com a imagem de
// assinatura embebida (cid) a seguir.
function cp_ac_env_calc_html( $corpo ) {
	$texto = nl2br( htmlspecialchars( (string) $corpo, ENT_QUOTES, 'UTF-8' ), false );
	return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'
		. '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#222">' . $texto . '</div>'
		. '<p style="margin:14px 0 0"><img src="cid:' . CP_AC_ENV_CID . '" alt="Entre Números" style="display:block;max-width:420px;height:auto;border:0"></p>'
		. '</body></html>';
}

// Pura (testada, v2.3.0): contactos da ficha do cliente na Work (sem
// conta no site) a juntar aos destinatários. Só emails válidos, sem
// repetir os que já vão, no máximo CP_AC_ENV_MAX_CONTACTOS.
function cp_ac_env_calc_contactos( $lista, array $ja ) {
	$ja_min = array_map( 'strtolower', $ja );
	$saida  = [];
	foreach ( (array) $lista as $email ) {
		$email = trim( (string) $email );
		if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) continue;
		if ( in_array( strtolower( $email ), $ja_min, true ) ) continue;
		$ja_min[] = strtolower( $email );
		$saida[]  = $email;
		if ( count( $saida ) >= CP_AC_ENV_MAX_CONTACTOS ) break;
	}
	return $saida;
}

// Pura (testada): o registo já enviado com este id da Work, se existir.
function cp_ac_env_calc_ja_enviado( array $envios, $work_envio_id ) {
	if ( '' === (string) $work_envio_id ) return null;
	foreach ( $envios as $e ) {
		if ( (string) ( $e['work_envio_id'] ?? '' ) === (string) $work_envio_id && ! empty( $e['enviados'] ) ) return $e;
	}
	return null;
}

// Pura (testada): junta um registo no topo e corta os mais antigos.
function cp_ac_env_calc_juntar( array $envios, array $novo, $max = CP_AC_ENV_MAX ) {
	array_unshift( $envios, $novo );
	return array_slice( $envios, 0, $max );
}

// Pura (testada): registos de várias empresas numa só lista para o
// Backoffice, mais recentes primeiro. $por_empresa = [ id => [ rotulo, envios ] ].
function cp_bo_env_calc_lista( array $por_empresa ) {
	$lista = [];
	foreach ( $por_empresa as $empresa_id => $dados ) {
		foreach ( (array) $dados[1] as $e ) {
			if ( ! is_array( $e ) ) continue;
			$lista[] = $e + [ 'empresa_id' => (int) $empresa_id, 'empresa' => (string) $dados[0] ];
		}
	}
	usort( $lista, function ( $a, $b ) { return strcmp( (string) ( $b['enviado_em'] ?? '' ), (string) ( $a['enviado_em'] ?? '' ) ); } );
	return $lista;
}

function cp_ac_rest_routes_envios() {
	register_rest_route( 'cp/v1', '/envios', [
		'methods'             => 'POST',
		'callback'            => 'cp_ac_rest_envio',
		'permission_callback' => 'cp_ac_rest_permissao',
		'args'                => [
			'work_id' => [ 'required' => true, 'type' => 'string' ],
			'assunto' => [ 'required' => true, 'type' => 'string' ],
			'corpo'   => [ 'required' => true, 'type' => 'string' ],
			'emails'  => [ 'required' => true, 'type' => 'array' ],
			'anexos'  => [ 'required' => false, 'type' => 'array' ],
		],
	] );
}
add_action( 'rest_api_init', 'cp_ac_rest_routes_envios' );

// Grava os anexos em uploads/cp-envios/AAAA/MM com um nome que não se
// adivinha; devolve [ [nome, caminho, url] ] ou WP_Error.
function cp_ac_env_guardar_anexos( array $anexos ) {
	$saida = [];
	foreach ( $anexos as $a ) {
		$ficheiro = wp_generate_password( 12, false ) . '-' . sanitize_file_name( remove_accents( $a[0] ) );
		$r        = wp_upload_bits( $ficheiro, null, $a[1] );
		if ( ! empty( $r['error'] ) ) return new WP_Error( 'cp_envio_anexo', $r['error'], [ 'status' => 500 ] );
		$saida[] = [ $a[0], $r['file'], $r['url'] ];
	}
	return $saida;
}

function cp_ac_rest_envio( $request ) {
	$empresa_id = cp_ac_empresa_by_work_id( $request->get_param( 'work_id' ) );
	if ( ! $empresa_id ) return cp_ac_rest_erro_empresa_nao_encontrada();
	$assunto = trim( wp_strip_all_tags( (string) $request->get_param( 'assunto' ) ) );
	$corpo   = trim( (string) $request->get_param( 'corpo' ) );
	if ( '' === $assunto || '' === $corpo ) {
		return new WP_Error( 'cp_email_vazio', __( 'Falta o assunto ou o texto do email.', 'contabilidade-pro' ), [ 'status' => 400 ] );
	}
	$work_envio_id = sanitize_text_field( (string) $request->get_param( 'work_envio_id' ) );
	$envios        = cp_ac_envios( $empresa_id );
	$repetido      = cp_ac_env_calc_ja_enviado( $envios, $work_envio_id );
	if ( $repetido ) {
		return rest_ensure_response( [ 'ok' => true, 'repetido' => true, 'envio_id' => $repetido['id'],
			'enviados' => $repetido['enviados'], 'falhados' => $repetido['falhados'] ?? [], 'ignorados' => [] ] );
	}

	$escolha = cp_ac_calc_filtrar_destinatarios( cp_ac_env_destinatarios( $empresa_id ), (array) $request->get_param( 'emails' ) );
	// v2.3.0: contactos da ficha do cliente na Work (ainda sem conta no
	// site). Só vêm da Work, que entra com a palavra-passe de aplicação.
	$escolha['enviar'] = array_merge( $escolha['enviar'], cp_ac_env_calc_contactos( $request->get_param( 'contactos' ), $escolha['enviar'] ) );
	if ( empty( $escolha['enviar'] ) ) {
		return new WP_Error( 'cp_sem_destinatarios', __( 'Nenhum dos destinatários é utilizador desta empresa no site nem contacto da ficha.', 'contabilidade-pro' ), [ 'status' => 409, 'ignorados' => $escolha['ignorados'] ] );
	}
	$anexos = cp_ac_env_calc_anexos( $request->get_param( 'anexos' ) );
	if ( $anexos['erro'] ) return new WP_Error( 'cp_envio_anexo', $anexos['erro'], [ 'status' => 400 ] );
	$assinatura = cp_ac_env_calc_assinatura( $request->get_param( 'assinatura' ) );
	if ( $assinatura && $assinatura['erro'] ) return new WP_Error( 'cp_envio_assinatura', $assinatura['erro'], [ 'status' => 400 ] );
	$guardados = cp_ac_env_guardar_anexos( $anexos['anexos'] );
	if ( is_wp_error( $guardados ) ) return $guardados;

	$erro    = '';
	$apanhar = function ( $e ) use ( &$erro ) { $erro = $e instanceof WP_Error ? $e->get_error_message() : 'falha no envio'; };
	add_action( 'wp_mail_failed', $apanhar );
	// v2.2.7: o anexo chega com o nome pensado para o cliente (chave do
	// array, WP 6.2+), não com o nome aleatório do disco.
	$anexos_mail = array_combine( array_column( $guardados, 0 ), array_column( $guardados, 1 ) );
	if ( $assinatura ) {
		// v2.2.6: HTML com a imagem embebida e o texto simples como
		// alternativa. v2.2.7: pelo `$embeds` do wp_mail (WP 6.9+; o
		// FluentSMTP também o trata), com Content-ID "assinatura@enumeros.pt".
		// v2.2.8: tempnam() do PHP — o wp_tempnam() só existe no wp-admin e
		// num pedido REST dava erro fatal (500).
		$tmp = tempnam( get_temp_dir(), 'cpas' );
		if ( ! $tmp || false === file_put_contents( $tmp, $assinatura['bytes'] ) ) {
			remove_action( 'wp_mail_failed', $apanhar );
			return new WP_Error( 'cp_envio_assinatura', __( 'O site não conseguiu preparar a imagem de assinatura.', 'contabilidade-pro' ), [ 'status' => 500 ] );
		}
		$args_imagem = function ( $args ) use ( $assinatura ) {
			if ( CP_AC_ENV_CID !== $args['cid'] ) return $args;
			return array_merge( $args, [ 'name' => $assinatura['nome'], 'type' => $assinatura['tipo'], 'disposition' => 'inline' ] );
		};
		$alternativa = function ( $phpmailer ) use ( $corpo ) { $phpmailer->AltBody = $corpo; };
		add_filter( 'wp_mail_embed_args', $args_imagem );
		add_action( 'phpmailer_init', $alternativa );
		$ok = wp_mail( $escolha['enviar'], $assunto, cp_ac_env_calc_html( $corpo ), [ 'Content-Type: text/html; charset=UTF-8' ],
			$anexos_mail, [ CP_AC_ENV_CID => $tmp ] );
		remove_action( 'phpmailer_init', $alternativa );
		remove_filter( 'wp_mail_embed_args', $args_imagem );
		wp_delete_file( $tmp );
	} else {
		$ok = wp_mail( $escolha['enviar'], $assunto, $corpo, [ 'Content-Type: text/plain; charset=UTF-8' ], $anexos_mail );
	}
	remove_action( 'wp_mail_failed', $apanhar );

	$id       = 'env_' . wp_generate_password( 10, false );
	$registo  = [
		'id'            => $id,
		'work_envio_id' => $work_envio_id,
		'ano'           => absint( $request->get_param( 'ano' ) ),
		'mes'           => absint( $request->get_param( 'mes' ) ),
		'assunto'       => $assunto,
		'corpo'         => $corpo,
		'enviados'      => $ok ? $escolha['enviar'] : [],
		'falhados'      => $ok ? [] : $escolha['enviar'],
		'anexos'        => array_map( function ( $g ) { return [ 'nome' => $g[0], 'url' => $g[2] ]; }, $guardados ),
		'preparado_por' => sanitize_text_field( (string) $request->get_param( 'preparado_por' ) ),
		'aprovado_por'  => sanitize_text_field( (string) $request->get_param( 'aprovado_por' ) ),
		'enviado_em'    => current_time( 'mysql' ),
		'erro'          => $ok ? '' : ( $erro ? $erro : __( 'O site não conseguiu enviar o email.', 'contabilidade-pro' ) ),
	];
	update_post_meta( $empresa_id, '_cp_envios', cp_ac_env_calc_juntar( $envios, $registo ) );

	return rest_ensure_response( [
		'ok'        => (bool) $ok,
		'envio_id'  => $id,
		'enviados'  => $registo['enviados'],
		'falhados'  => $registo['falhados'],
		'ignorados' => $escolha['ignorados'],
		'erro'      => $registo['erro'],
	] );
}

// ─── Backoffice › Envios ao cliente (só leitura) ────────────────────────────

function cp_bo_env_render_vista() {
	$empresas    = cp_ac_ordenar_empresas( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'post_status' => 'any' ] ) );
	$filtro      = isset( $_GET['env_empresa'] ) ? absint( $_GET['env_empresa'] ) : 0;
	$por_empresa = [];
	foreach ( $empresas as $e ) {
		if ( $filtro && $filtro !== $e->ID ) continue;
		$envios = cp_ac_envios( $e->ID );
		if ( $envios ) $por_empresa[ $e->ID ] = [ cp_ac_empresa_label( $e->ID ), $envios ];
	}
	$lista = cp_bo_env_calc_lista( $por_empresa );
	$meses = [ '', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' ];
	cp_bo_movel_envios_topo();
	?>
	<div class="acm-nao-movel">
		<h1 style="font-size:23px"><?php esc_html_e( 'Envios ao cliente', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Emails preparados na Work (Balancetes) e aprovados pela equipa, enviados pelo site a partir de geral@enumeros.pt — a cópia fica também nos Itens enviados do Outlook.', 'contabilidade-pro' ); ?></div>
	</div>

	<div class="ac-card cp-bo-env-filtro" style="padding:16px 22px;margin-top:18px">
		<form method="get" action="<?php echo esc_url( get_permalink() ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
			<input type="hidden" name="vista" value="envios">
			<label for="cp-bo-env-empresa" style="font-size:12.5px;font-weight:600"><?php esc_html_e( 'Empresa', 'contabilidade-pro' ); ?></label>
			<select name="env_empresa" id="cp-bo-env-empresa" onchange="this.form.submit()" style="max-width:100%;padding:9px 12px;border-radius:8px;border:1px solid var(--ac-line);background:var(--ac-bg);color:var(--ac-text);font-size:13.5px">
				<option value=""><?php esc_html_e( 'Todas', 'contabilidade-pro' ); ?></option>
				<?php foreach ( $empresas as $e ) : ?>
					<option value="<?php echo esc_attr( $e->ID ); ?>" <?php selected( $filtro, $e->ID ); ?>><?php echo esc_html( cp_ac_empresa_label( $e->ID ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</form>
	</div>

	<?php if ( ! $lista ) : ?>
		<?php cp_ac_vazio( __( 'Sem envios', 'contabilidade-pro' ), __( 'Os envios aparecem aqui quando a equipa aprova um na Work (Balancetes › mês › Enviar ao cliente).', 'contabilidade-pro' ) ); ?>
		<?php return; ?>
	<?php endif; ?>

	<?php cp_bo_movel_envios( $lista ); ?>
	<div class="ac-card acm-nao-movel" style="padding:8px 0;margin-top:14px">
		<div class="ac-table-wrap">
			<table class="ac-table cp-bo-env">
				<thead><tr>
					<th><?php esc_html_e( 'Data', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Cliente', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Assunto', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Para', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Anexos', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Aprovado por', 'contabilidade-pro' ); ?></th>
					<th><?php esc_html_e( 'Estado', 'contabilidade-pro' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $lista as $e ) : ?>
					<tr>
						<td style="white-space:nowrap"><?php echo esc_html( mysql2date( 'd/m/Y H:i', $e['enviado_em'] ?? '' ) ); ?>
							<?php if ( ! empty( $e['mes'] ) ) : ?><div class="ac-sec-sub"><?php echo esc_html( sprintf( __( 'até %1$s %2$d', 'contabilidade-pro' ), $meses[ (int) $e['mes'] ] ?? '', (int) $e['ano'] ) ); ?></div><?php endif; ?></td>
						<td><?php echo esc_html( $e['empresa'] ); ?></td>
						<td><details><summary style="cursor:pointer"><?php echo esc_html( $e['assunto'] ?? '' ); ?></summary>
							<pre style="white-space:pre-wrap;font-family:inherit;font-size:13px;margin:8px 0 0;tab-size:4"><?php echo esc_html( $e['corpo'] ?? '' ); ?></pre></details></td>
						<td style="font-size:12.5px"><?php echo esc_html( implode( ', ', array_merge( (array) ( $e['enviados'] ?? [] ), (array) ( $e['falhados'] ?? [] ) ) ) ); ?></td>
						<td style="font-size:12.5px">
							<?php foreach ( (array) ( $e['anexos'] ?? [] ) as $a ) : ?>
								<div><a href="<?php echo esc_url( $a['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $a['nome'] ); ?></a></div>
							<?php endforeach; ?>
						</td>
						<td style="font-size:12.5px"><?php echo esc_html( $e['aprovado_por'] ?? '' ); ?><?php if ( ! empty( $e['preparado_por'] ) && ( $e['preparado_por'] ?? '' ) !== ( $e['aprovado_por'] ?? '' ) ) : ?><div class="ac-sec-sub"><?php echo esc_html( sprintf( __( 'preparado por %s', 'contabilidade-pro' ), $e['preparado_por'] ) ); ?></div><?php endif; ?></td>
						<td><?php if ( ! empty( $e['enviados'] ) ) : ?><span class="ac-badge ac-badge-green"><?php esc_html_e( 'Enviado', 'contabilidade-pro' ); ?></span>
							<?php else : ?><span class="ac-badge ac-badge-amber" title="<?php echo esc_attr( $e['erro'] ?? '' ); ?>"><?php esc_html_e( 'Falhou', 'contabilidade-pro' ); ?></span><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<style>.cp-bo-env td{vertical-align:top;font-size:13px}.cp-bo-env summary{font-weight:600}</style>
	<?php
}
