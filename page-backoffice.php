<?php
/**
 * Backoffice — página autónoma para a equipa, sem o cabeçalho/rodapé do
 * site público. Fase 1: central de notificações + atalhos para o
 * wp-admin (ver "Backoffice" em CLAUDE.md) — não substitui nenhum ecrã
 * de gestão existente.
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF" id="ac-theme-color">
<?php // Transição suave entre ecrãs (ver page-area-de-cliente.php). ?>
<style>@view-transition{navigation:auto}</style>
<title><?php esc_html_e( 'Backoffice', 'contabilidade-pro' ); ?> — <?php bloginfo( 'name' ); ?></title>
<link rel="manifest" href="<?php echo esc_url( home_url( '/manifest-backoffice.webmanifest' ) ); ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?php esc_attr_e( 'Backoffice', 'contabilidade-pro' ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/img/favicon-192.png' ); ?>">
<script>
(function () {
	try {
		var stored = localStorage.getItem( 'cp-theme' );
		var theme = stored || ( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light' );
		document.documentElement.setAttribute( 'data-theme', theme );
	} catch ( e ) {}
})();
</script>
<?php wp_head(); ?>
</head>
<body <?php body_class( [ 'ac-page', 'ac-app', 'ac-equipa' ] ); ?>>
<?php wp_body_open(); ?>

<?php

// ─── 1. Sem sessão iniciada ─────────────────────────────────────────────────
if ( ! is_user_logged_in() ) :
	$login_url = wp_login_url( get_permalink() );
	?>
	<div class="ac-center">
		<div class="ac-card ac-center-card">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/monogram.png' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="ac-center-logo">
			<h1 style="font-size:21px"><?php esc_html_e( 'Backoffice', 'contabilidade-pro' ); ?></h1>
			<p style="color:var(--ac-muted);font-size:13px;margin:10px 0 26px"><?php esc_html_e( 'Entre Números — Contabilidade & Consultoria', 'contabilidade-pro' ); ?></p>
			<a href="<?php echo esc_url( $login_url ); ?>" class="ac-btn ac-btn-primary" style="width:100%"><?php esc_html_e( 'Iniciar sessão', 'contabilidade-pro' ); ?></a>
		</div>
	</div>
	<?php

// ─── 2. Autenticado mas sem acesso ao backoffice ───────────────────────────
elseif ( ! cp_backoffice_utilizador_tem_acesso() ) :
	?>
	<div class="ac-center">
		<div class="ac-card ac-center-card">
			<h1 style="font-size:19px"><?php esc_html_e( 'Sem acesso ao backoffice', 'contabilidade-pro' ); ?></h1>
			<p style="color:var(--ac-muted);font-size:13.5px;margin:12px 0 0"><?php esc_html_e( 'A sua conta não tem acesso a esta área. Contacte um administrador se achar que isto é um engano.', 'contabilidade-pro' ); ?></p>
		</div>
	</div>
	<?php

// ─── 3. Backoffice — central de notificações + atalhos ─────────────────────
else :
	$bo_empresa_id  = isset( $_GET['empresa_id'] ) ? absint( $_GET['empresa_id'] ) : 0;
	$bo_conversa_id = isset( $_GET['conversa_id'] ) ? sanitize_text_field( wp_unslash( $_GET['conversa_id'] ) ) : '';
	$bo_vista       = isset( $_GET['vista'] ) ? sanitize_key( wp_unslash( $_GET['vista'] ) ) : '';
	if ( $bo_empresa_id ) {
		$bo_vista = 'empresa';
	} elseif ( ! in_array( $bo_vista, [ 'empresa', 'recebimentos', 'contas', 'envios', 'cliente', 'mensagens', 'mais' ], true ) ) {
		$bo_vista = 'resumo';
	}
	$bo_resumo    = cp_bo_resumo();
	$bo_url_base  = get_permalink();
	$bo_url_gerir = $bo_empresa_id ? add_query_arg( 'empresa_id', $bo_empresa_id, $bo_url_base ) : add_query_arg( 'vista', 'empresa', $bo_url_base );
	?>
	<div class="ac-shell" data-ac-badge="<?php echo (int) $bo_resumo['mensagens'] + (int) cp_rec_contagem_por_tratar(); ?>">
		<div class="ac-sidebar-backdrop" id="ac-sidebar-backdrop"></div>
		<nav class="ac-sidebar" id="ac-sidebar" aria-label="<?php esc_attr_e( 'Navegação do Backoffice', 'contabilidade-pro' ); ?>">
			<div class="ac-sidebar-logo">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/monogram.png' ); ?>" alt="" class="ac-sidebar-mark-img">
				<div class="ac-sidebar-word"><?php bloginfo( 'name' ); ?><small><?php esc_html_e( 'Backoffice', 'contabilidade-pro' ); ?></small></div>
			</div>

			<div class="ac-nav-group">
				<a class="ac-nav-link<?php echo 'resumo' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( $bo_url_base ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="8" rx="1.5"></rect><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"></rect><rect x="13.5" y="11.5" width="7" height="9" rx="1.5"></rect><rect x="3.5" y="14.5" width="7" height="6" rx="1.5"></rect></svg>
					<?php esc_html_e( 'Resumo', 'contabilidade-pro' ); ?>
				</a>
				<?php $bo_rec_n = cp_rec_contagem_por_tratar(); ?>
				<a class="ac-nav-link<?php echo 'recebimentos' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'vista', 'recebimentos', $bo_url_base ) ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"></path><path d="M9 8h6"></path><path d="M9 12h6"></path></svg>
					<?php esc_html_e( 'Recebimentos', 'contabilidade-pro' ); ?>
					<?php if ( $bo_rec_n ) : ?><span class="ac-nav-conta"><?php echo esc_html( $bo_rec_n ); ?></span><?php endif; ?>
				</a>
				<a class="ac-nav-link<?php echo 'contas' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'vista', 'contas', $bo_url_base ) ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v14H4z"></path><path d="M4 10h16"></path><path d="M9 10v9"></path></svg>
					<?php esc_html_e( 'Contas correntes', 'contabilidade-pro' ); ?>
				</a>
				<a class="ac-nav-link<?php echo 'envios' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'vista', 'envios', $bo_url_base ) ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 3 10 14"></path><path d="M21 3l-7 18-4-7-7-4z"></path></svg>
					<?php esc_html_e( 'Envios ao cliente', 'contabilidade-pro' ); ?>
				</a>
				<a class="ac-nav-link<?php echo 'empresa' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( $bo_url_gerir . '#cp-backoffice-tarefas' ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="4" width="17" height="16" rx="2"></rect><path d="M7.5 9.5 9 11l2.5-3"></path><path d="M14 9h4"></path><path d="M7.5 15.5 9 17l2.5-3"></path><path d="M14 15h4"></path></svg>
					<?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?>
					<?php if ( $bo_resumo['lembretes'] ) : ?><span class="ac-nav-conta"><?php echo esc_html( $bo_resumo['lembretes'] ); ?></span><?php endif; ?>
				</a>
				<a class="ac-nav-link" href="<?php echo esc_url( $bo_url_gerir . '#cp-backoffice-mensagens' ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5h16v11H8l-4 3.5z"></path></svg>
					<?php esc_html_e( 'Mensagens', 'contabilidade-pro' ); ?>
					<?php if ( $bo_resumo['mensagens'] ) : ?><span class="ac-nav-conta"><?php echo esc_html( $bo_resumo['mensagens'] ); ?></span><?php endif; ?>
				</a>
				<a class="ac-nav-link<?php echo 'cliente' === $bo_vista ? ' active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'vista', 'cliente', $bo_url_base ) ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>
					<?php esc_html_e( 'Vista cliente', 'contabilidade-pro' ); ?>
				</a>
				<a class="ac-nav-link" href="<?php echo esc_url( admin_url() ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"></path></svg>
					<?php esc_html_e( 'Abrir wp-admin', 'contabilidade-pro' ); ?>
				</a>
			</div>

			<div class="ac-sidebar-foot">
				<a class="ac-nav-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H6a1.5 1.5 0 0 0-1.5 1.5v11A1.5 1.5 0 0 0 6 19h3"></path><path d="M15 15.5 19.5 11 15 6.5"></path><path d="M19 11H9.5"></path></svg>
					<?php esc_html_e( 'Sair', 'contabilidade-pro' ); ?>
				</a>
				<div class="ac-sidebar-versao" title="<?php esc_attr_e( 'Versão do tema do site (style.css)', 'contabilidade-pro' ); ?>">v<?php echo esc_html( wp_get_theme( get_template() )->get( 'Version' ) ); ?></div>
			</div>
		</nav>

		<main class="ac-main">
			<header class="ac-topbar">
				<div class="ac-topbar-esq">
					<button type="button" class="ac-sidebar-toggle" id="ac-sidebar-toggle" aria-expanded="false" aria-controls="ac-sidebar" aria-label="<?php esc_attr_e( 'Abrir menu', 'contabilidade-pro' ); ?>">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
					</button>
					<span class="ac-empresa-chip"><span class="acm-so-computador"><?php esc_html_e( 'Equipa', 'contabilidade-pro' ); ?></span><span class="acm-so-movel"><?php esc_html_e( 'Backoffice', 'contabilidade-pro' ); ?></span></span>
					<?php if ( $bo_resumo['work_recolha'] ) : ?>
						<span class="ac-badge ac-badge-green ac-topbar-sinc"><?php echo esc_html( sprintf( __( 'A Work recolheu documentos %s', 'contabilidade-pro' ), cp_bo_ha( $bo_resumo['work_recolha'] ) ) ); ?></span>
					<?php endif; ?>
				</div>

				<?php
				$bo_user      = wp_get_current_user();
				$bo_user_name = $bo_user->display_name ? $bo_user->display_name : $bo_user->user_login;
				$bo_parts     = preg_split( '/\s+/', trim( $bo_user_name ) );
				$bo_initials  = mb_strtoupper( mb_substr( $bo_parts[0], 0, 1 ) . ( isset( $bo_parts[1] ) ? mb_substr( $bo_parts[1], 0, 1 ) : mb_substr( $bo_parts[0], 1, 1 ) ) );
				?>
				<div class="ac-user">
					<button type="button" class="ac-theme-toggle" id="ac-theme-toggle" aria-pressed="false" aria-label="<?php esc_attr_e( 'Alternar modo escuro', 'contabilidade-pro' ); ?>">
						<svg class="ac-theme-toggle__sun" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
						<svg class="ac-theme-toggle__moon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
					</button>
					<div class="ac-user-menu">
						<button type="button" class="ac-user-trigger" id="cp-user-menu-btn" aria-haspopup="true" aria-expanded="false">
							<div class="ac-avatar"><?php echo esc_html( $bo_initials ); ?></div>
							<span class="ac-user-name"><?php echo esc_html( $bo_user_name ); ?></span>
						</button>
						<div class="ac-user-dropdown" id="cp-user-dropdown" hidden>
							<span id="cp-push-msg" class="ac-dropdown-msg" hidden></span>
							<button type="button" class="ac-dropdown-item" id="cp-push-btn" aria-pressed="false" hidden><?php esc_html_e( 'Ativar notificações', 'contabilidade-pro' ); ?></button>
						</div>
					</div>
				</div>
			</header>

			<div class="ac-content">
				<?php if ( 'resumo' === $bo_vista ) : ?>
					<?php cp_bo_render_resumo( $bo_resumo ); ?>
				<?php elseif ( 'recebimentos' === $bo_vista ) : ?>
					<?php cp_rec_render_vista(); ?>
				<?php elseif ( 'contas' === $bo_vista ) : ?>
					<?php cp_bocc_render_vista(); ?>
				<?php elseif ( 'envios' === $bo_vista ) : ?>
					<?php cp_bo_env_render_vista(); ?>
				<?php elseif ( 'cliente' === $bo_vista ) : ?>
					<?php cp_bo_render_vista_cliente(); ?>
				<?php elseif ( 'mensagens' === $bo_vista ) : ?>
					<?php cp_bo_render_vista_mensagens( $bo_resumo ); ?>
				<?php elseif ( 'mais' === $bo_vista ) : ?>
					<?php cp_bo_render_vista_mais( $bo_resumo, $bo_url_gerir ); ?>
				<?php else :
					// Telemóvel (area-cliente-movel-conversas.php): sem empresa, os
					// lembretes de todas; com empresa, um separador de cada vez; com
					// uma conversa aberta, só ela, em ecrã inteiro.
					$bo_empresa_ok = $bo_empresa_id && 'cp_empresa' === get_post_type( $bo_empresa_id );
					$bo_conversa   = cp_ac_movel_bo_conversa_aberta( $bo_empresa_id, $bo_conversa_id );
					$bo_aba        = cp_ac_calc_aba_empresa( $bo_conversa ? [ 'conversa_id' => 1 ] : array_diff_key( $_GET, [ 'conversa_id' => 1 ] ) );
					$bo_abas       = $bo_empresa_ok && ! $bo_conversa;
					if ( ! $bo_empresa_ok ) cp_ac_movel_bo_lembretes();
					elseif ( $bo_abas ) cp_ac_movel_bo_empresa_topo( $bo_empresa_id, $bo_aba );
					?>

				<div id="cp-backoffice-tarefas" class="<?php echo $bo_abas ? 'acm-aba' . ( 'lembretes' === $bo_aba ? ' is-aba' : '' ) : 'acm-nao-movel'; ?>">
					<?php if ( $bo_abas ) cp_ac_movel_bo_lembretes_empresa( $bo_empresa_id ); ?>
					<div class="acm-nao-movel">
						<h1 style="font-size:23px"><?php esc_html_e( 'Lembretes', 'contabilidade-pro' ); ?></h1>
						<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Deixe uma nota rápida para um cliente, ou conclua um lembrete dele.', 'contabilidade-pro' ); ?></div>
						<?php if ( ! $bo_empresa_ok ) cp_lembretes_equipa_render(); ?>
					</div>

					<div class="ac-card acm-nao-movel" style="padding:22px;margin-top:18px">
						<form method="get" action="<?php echo esc_url( get_permalink() ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
							<label for="cp-bo-empresa" style="font-size:12.5px;font-weight:600"><?php esc_html_e( 'Empresa', 'contabilidade-pro' ); ?></label>
							<select name="empresa_id" id="cp-bo-empresa" onchange="this.form.submit()" style="max-width:100%;padding:9px 12px;border-radius:8px;border:1px solid var(--ac-line);background:var(--ac-bg);color:var(--ac-text);font-size:13.5px">
								<option value=""><?php esc_html_e( 'Escolha uma empresa…', 'contabilidade-pro' ); ?></option>
								<?php foreach ( cp_ac_ordenar_empresas( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] ) ) as $bo_empresa ) : ?>
									<option value="<?php echo esc_attr( $bo_empresa->ID ); ?>" <?php selected( $bo_empresa_id, $bo_empresa->ID ); ?>><?php echo esc_html( cp_ac_empresa_label( $bo_empresa->ID ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</form>
					</div>

					<?php if ( $bo_empresa_id && get_post_type( $bo_empresa_id ) === 'cp_empresa' ) : ?>
						<div class="acm-nao-movel"><?php cp_ac_render_tarefas( $bo_empresa_id, true ); ?></div>
					<?php endif; ?>
				</div>

				<div id="cp-backoffice-mensagens" class="<?php echo ! $bo_empresa_ok ? 'acm-nao-movel' : 'acm-aba' . ( 'mensagens' === $bo_aba ? ' is-aba' : '' ); ?>" style="margin-top:36px">
					<div class="acm-nao-movel">
						<h1 style="font-size:23px"><?php esc_html_e( 'Mensagens', 'contabilidade-pro' ); ?></h1>
						<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'Converse com um cliente — escolha a empresa acima, em Lembretes.', 'contabilidade-pro' ); ?></div>
					</div>

					<?php if ( $bo_empresa_id && get_post_type( $bo_empresa_id ) === 'cp_empresa' ) : ?>
						<?php cp_ac_render_mensagens( $bo_empresa_id, $bo_conversa_id ); ?>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</main>
		<?php
		// Telemóvel: barra em baixo (cp_ac_render_tabbar_itens). A página de uma
		// empresa conta como "Mensagens"; os Lembretes (e a empresa aberta a
		// partir deles, ?de=lembretes) contam como "Mais".
		$bo_tab = [ 'resumo' => 'resumo', 'recebimentos' => 'recebimentos', 'contas' => 'contas', 'mensagens' => 'mensagens' ];
		if ( 'cp_empresa' === get_post_type( $bo_empresa_id ?: -1 ) && ! ( isset( $_GET['de'] ) && 'lembretes' === $_GET['de'] ) ) $bo_tab['empresa'] = 'mensagens';
		cp_ac_render_tabbar_itens(
			[
				[ 'resumo', __( 'Resumo', 'contabilidade-pro' ), cp_ac_icone( 'casa' ), $bo_url_base ],
				[ 'recebimentos', __( 'Recibos', 'contabilidade-pro' ), cp_ac_icone( 'recibo' ), add_query_arg( 'vista', 'recebimentos', $bo_url_base ) ],
				[ 'contas', __( 'Contas', 'contabilidade-pro' ), cp_ac_icone( 'conta' ), add_query_arg( 'vista', 'contas', $bo_url_base ) ],
				[ 'mensagens', __( 'Mensagens', 'contabilidade-pro' ), cp_ac_icone( 'mensagem' ), add_query_arg( 'vista', 'mensagens', $bo_url_base ) ],
				[ 'mais', __( 'Mais', 'contabilidade-pro' ), cp_ac_icone( 'mais' ), add_query_arg( 'vista', 'mais', $bo_url_base ) ],
			],
			isset( $bo_tab[ $bo_vista ] ) ? $bo_tab[ $bo_vista ] : 'mais',
			[ 'recebimentos' => $bo_rec_n, 'mensagens' => $bo_resumo['mensagens'], 'mais' => $bo_resumo['lembretes'] ]
		);
		?>
	</div>
	<?php
endif;
?>

<?php wp_footer(); ?>
</body>
</html>
