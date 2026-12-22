<?php
/**
 * Área de Cliente — página autónoma, sem o cabeçalho/rodapé do site público.
 * (login → seleção de empresa → dashboard, com a navegação lateral filtrada
 * pela matriz de ferramentas em wp-admin → Área de Cliente)
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF" id="ac-theme-color">
<?php // Transição suave entre ecrãs: tem de estar no próprio <head> — o Chrome decide
// antes de ler o area-cliente.css (aí ficam só as animações). ?>
<style>@view-transition{navigation:auto}</style>
<title><?php esc_html_e( 'Área de Cliente', 'contabilidade-pro' ); ?> — <?php bloginfo( 'name' ); ?></title>
<link rel="manifest" href="<?php echo esc_url( home_url( '/manifest.webmanifest' ) ); ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?php esc_attr_e( 'Área de Cliente', 'contabilidade-pro' ); ?>">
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
<body <?php body_class( [ 'ac-page', 'ac-app' ] ); ?>>
<?php wp_body_open(); ?>

<?php

// ─── 1. Sem sessão iniciada ─────────────────────────────────────────────────
if ( ! is_user_logged_in() ) :
	$login_url = wp_login_url( get_permalink() );
	?>
	<div class="ac-center">
		<div class="ac-card ac-center-card">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/monogram.png' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="ac-center-logo">
			<h1 style="font-size:21px"><?php esc_html_e( 'Área de Cliente', 'contabilidade-pro' ); ?></h1>
			<p style="color:var(--ac-muted);font-size:13px;margin:10px 0 26px"><?php esc_html_e( 'Entre Números — Contabilidade & Consultoria', 'contabilidade-pro' ); ?></p>
			<a href="<?php echo esc_url( $login_url ); ?>" class="ac-btn ac-btn-primary" style="width:100%"><?php esc_html_e( 'Iniciar sessão', 'contabilidade-pro' ); ?></a>
		</div>
	</div>
	<?php

// ─── 2. Sem empresas associadas ─────────────────────────────────────────────
elseif ( empty( cp_ac_user_empresas() ) ) :
	?>
	<div class="ac-center">
		<div class="ac-card ac-center-card">
			<h1 style="font-size:19px"><?php esc_html_e( 'Sem empresas associadas', 'contabilidade-pro' ); ?></h1>
			<p style="color:var(--ac-muted);font-size:13.5px;margin:12px 0 24px"><?php esc_html_e( 'A sua conta ainda não tem nenhuma empresa associada. Contacte-nos para resolvermos.', 'contabilidade-pro' ); ?></p>
			<a href="mailto:<?php echo esc_attr( cp_opt( 'cp_email', get_option( 'admin_email' ) ) ); ?>" class="ac-btn ac-btn-primary"><?php esc_html_e( 'Falar connosco', 'contabilidade-pro' ); ?></a>
		</div>
	</div>
	<?php

else :
	$empresas_user = cp_ac_user_empresas();
	$empresa_ativa = cp_ac_empresa_ativa();

	// ─── 3. Várias empresas, nenhuma escolhida ainda → Seletor ─────────────
	if ( ! $empresa_ativa && count( $empresas_user ) > 1 ) :
		?>
		<div class="ac-center">
			<div class="ac-card" style="width:100%;max-width:440px;padding:36px 32px">
				<h1 style="font-size:19px"><?php esc_html_e( 'Escolha a empresa', 'contabilidade-pro' ); ?></h1>
				<p style="color:var(--ac-muted);font-size:13px;margin:8px 0 20px"><?php esc_html_e( 'Tem acesso a mais do que uma empresa. Selecione com qual quer trabalhar.', 'contabilidade-pro' ); ?></p>
				<?php foreach ( $empresas_user as $empresa_id ) : ?>
					<a class="ac-empresa-row" href="<?php echo esc_url( add_query_arg( 'cp_empresa', $empresa_id, get_permalink() ) ); ?>">
						<?php echo esc_html( get_the_title( $empresa_id ) ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php

	// ─── 4. Dashboard — app shell com nav filtrada pela matriz ─────────────
	else :
		$ferramentas       = cp_ac_ferramentas();
		$houve_ferramenta  = false;
		$vista_pedida      = isset( $_GET['vista'] ) ? sanitize_key( wp_unslash( $_GET['vista'] ) ) : '';
		$vista             = ( '' !== $vista_pedida && isset( $ferramentas[ $vista_pedida ] ) && cp_ac_tem_ferramenta( $vista_pedida ) ) ? $vista_pedida : '';
		// "Mais" não é uma ferramenta: é o menu do telemóvel (cp_ac_vista_mais()).
		if ( 'mais' === $vista_pedida ) $vista = 'mais';
		// Telemóvel novo (inc/area-cliente-movel.php): "Empresa" junta várias
		// ferramentas; com uma só, abre-a logo.
		$movel_novo = cp_ac_layout_novo();
		if ( $movel_novo && 'empresa' === $vista_pedida ) {
			$ac_hub = cp_ac_calc_hub_da_vista( cp_ac_movel_dados()['hubs'], 'empresa' );
			if ( $ac_hub ) $vista = $ac_hub['destino'];
		}
		// Atalhos de página inteira (botão "+" e dropdown do utilizador) —
		// válidos em qualquer vista, por isso calculados aqui e não dentro
		// de cp_ac_vista_dashboard().
		$tem_documentos    = cp_ac_tem_ferramenta( 'documentos' );
		$tem_mensagens     = cp_ac_tem_ferramenta( 'mensagens' );
		// Contagens para a barra de baixo e para o número no ícone da app
		// (Badging API, assets/js/ac-app.js): o que espera pelo cliente.
		$ac_badges = [];
		if ( $tem_mensagens ) {
			$ac_badges['mensagens'] = array_sum( wp_list_pluck( cp_ac_conversas( $empresa_ativa ), 'por_ler' ) );
		}
		if ( cp_ac_tem_ferramenta( 'documentos_em_falta' ) ) {
			$ac_badges['documentos_em_falta'] = count( array_filter( cp_ac_pendentes_documentos( $empresa_ativa ), function ( $item ) use ( $empresa_ativa ) {
				return ! cp_ac_pendente_resposta_do_item( $empresa_ativa, $item['id'] );
			} ) );
		}
		if ( cp_ac_tem_ferramenta( 'movimentos_a_esclarecer' ) ) {
			$ac_badges['movimentos_a_esclarecer'] = count( array_filter( cp_ac_pendentes_movimentos( $empresa_ativa ), function ( $item ) use ( $empresa_ativa ) {
				return ! cp_ac_pendente_resposta_do_item( $empresa_ativa, $item['id'] );
			} ) );
		}
		if ( $movel_novo ) $ac_badges = cp_ac_movel_dados()['contagens'];
		?>
		<div class="ac-shell" data-ac-badge="<?php echo (int) array_sum( $ac_badges ); ?>">
			<div class="ac-sidebar-backdrop" id="ac-sidebar-backdrop"></div>
			<nav class="ac-sidebar" id="ac-sidebar" aria-label="<?php esc_attr_e( 'Navegação da Área de Cliente', 'contabilidade-pro' ); ?>">
				<div class="ac-sidebar-logo">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/monogram.png' ); ?>" alt="" class="ac-sidebar-mark-img">
					<div class="ac-sidebar-word"><?php bloginfo( 'name' ); ?><small><?php esc_html_e( 'Área de Cliente', 'contabilidade-pro' ); ?></small></div>
				</div>

				<div class="ac-nav-group">
					<a class="ac-nav-link<?php echo '' === $vista ? ' active' : ''; ?>" href="<?php echo esc_url( get_permalink() ); ?>">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"></path><path d="M5.5 10v9a1 1 0 0 0 1 1H9.5v-6h5v6H17.5a1 1 0 0 0 1-1v-9"></path></svg>
						<?php esc_html_e( 'Dashboard', 'contabilidade-pro' ); ?>
					</a>
					<?php
					$ac_grupo_atual = null;
					foreach ( $ferramentas as $chave => $info ) :
						if ( ! cp_ac_tem_ferramenta( $chave ) ) continue;
						$houve_ferramenta = true;
						// Lembretes e Mensagens não têm entrada própria no menu nem
						// página só sua — geridos diretamente no Dashboard
						// (cp_ac_vista_dashboard()).
						if ( in_array( $chave, [ 'tarefas', 'mensagens' ], true ) ) continue;
						$ac_grupo = isset( $info['grupo'] ) ? $info['grupo'] : '';
						if ( '' !== $ac_grupo && $ac_grupo !== $ac_grupo_atual ) :
							?>
							<div class="ac-nav-section-label"><?php echo esc_html( $ac_grupo ); ?></div>
							<?php
						endif;
						$ac_grupo_atual = $ac_grupo;
						?>
						<a class="ac-nav-link<?php echo $vista === $chave ? ' active' : ''; ?>" href="<?php echo esc_url( cp_ac_vista_url( $chave ) ); ?>">
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo isset( $info['icon'] ) ? $info['icon'] : ''; ?></svg>
							<?php echo esc_html( $info['label'] ); ?>
							<?php echo cp_bo_marca_ferramenta( $chave ); // phpcs:ignore WordPress.Security.EscapeOutput -- markup fixo ?>
						</a>
					<?php endforeach; ?>
				</div>

				<div class="ac-sidebar-foot">
					<a class="ac-nav-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H6a1.5 1.5 0 0 0-1.5 1.5v11A1.5 1.5 0 0 0 6 19h3"></path><path d="M15 15.5 19.5 11 15 6.5"></path><path d="M19 11H9.5"></path></svg>
						<?php esc_html_e( 'Sair', 'contabilidade-pro' ); ?>
					</a>
				</div>
			</nav>

			<main class="ac-main">
				<?php cp_bo_render_faixa_pre_visualizacao(); ?>
				<header class="ac-topbar">
					<div class="ac-topbar-esq">
						<button type="button" class="ac-sidebar-toggle" id="ac-sidebar-toggle" aria-expanded="false" aria-controls="ac-sidebar" aria-label="<?php esc_attr_e( 'Abrir menu', 'contabilidade-pro' ); ?>">
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
						</button>
						<?php if ( count( $empresas_user ) > 1 ) : ?>
							<a class="ac-empresa-chip" href="<?php echo esc_url( add_query_arg( 'cp_trocar', '1', get_permalink() ) ); ?>" title="<?php esc_attr_e( 'Trocar de empresa', 'contabilidade-pro' ); ?>">
								<?php echo esc_html( get_the_title( $empresa_ativa ) ); ?> <?php echo $movel_novo ? cp_ac_svg( '<path d="m8 9 4-4 4 4M8 15l4 4 4-4"></path>', 16 ) : '↕'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						<?php else : ?>
							<span class="ac-empresa-chip"><?php echo esc_html( get_the_title( $empresa_ativa ) ); ?></span>
						<?php endif; ?>
					</div>

					<?php
					$ac_user       = wp_get_current_user();
					$ac_user_name  = $ac_user->display_name ? $ac_user->display_name : $ac_user->user_login;
					$ac_user_parts = preg_split( '/\s+/', trim( $ac_user_name ) );
					$ac_initials   = mb_strtoupper( mb_substr( $ac_user_parts[0], 0, 1 ) . ( isset( $ac_user_parts[1] ) ? mb_substr( $ac_user_parts[1], 0, 1 ) : mb_substr( $ac_user_parts[0], 1, 1 ) ) );
					?>
					<div class="ac-user">
						<button type="button" class="ac-theme-toggle ac-push-toggle" id="cp-push-btn" aria-pressed="false" aria-label="<?php esc_attr_e( 'Ativar notificações', 'contabilidade-pro' ); ?>" title="<?php esc_attr_e( 'Ativar notificações', 'contabilidade-pro' ); ?>" hidden>
								<svg class="ac-push-toggle__on" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
								<svg class="ac-push-toggle__off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.7 3A6 6 0 0 1 18 8a21.3 21.3 0 0 0 .6 5"/><path d="M17 17H3s3-2 3-9a4.67 4.67 0 0 1 .3-1.7"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="m2 2 20 20"/></svg>
							</button>
							<button type="button" class="ac-theme-toggle" id="ac-theme-toggle" aria-pressed="false" aria-label="<?php esc_attr_e( 'Alternar modo escuro', 'contabilidade-pro' ); ?>">
							<svg class="ac-theme-toggle__sun" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
							<svg class="ac-theme-toggle__moon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
						</button>
						<div class="ac-user-menu">
							<button type="button" class="ac-user-trigger" id="cp-user-menu-btn" aria-haspopup="true" aria-expanded="false">
								<div class="ac-avatar">
									<?php echo esc_html( $ac_initials ); ?>
									<?php if ( $tem_mensagens ) : ?><span id="cp-mensagens-badge" class="ac-avatar-badge" hidden></span><?php endif; ?>
								</div>
								<span class="ac-user-name"><?php echo esc_html( $ac_user_name ); ?></span>
							</button>
							<div class="ac-user-dropdown" id="cp-user-dropdown" hidden>
								<?php if ( $tem_mensagens ) : ?>
									<?php cp_ac_render_mensagens_dropdown_link( $empresa_ativa ); ?>
									<div class="ac-dropdown-sep"></div>
								<?php endif; ?>
								<button type="button" class="ac-dropdown-item" id="cp-pwa-install-btn" hidden><?php esc_html_e( 'Instalar app', 'contabilidade-pro' ); ?></button>
							</div>
						</div>
						<?php if ( $movel_novo ) cp_ac_movel_render_topo( $ac_initials, $vista ); ?>
					</div>
				</header>

				<div id="cp-push-msg" class="ac-pwa-instrucoes" role="status" hidden></div>
				<div id="cp-pwa-ios-instrucoes" class="ac-pwa-instrucoes" hidden>
					<?php esc_html_e( 'No iPhone/iPad: toque no ícone Partilhar na barra do Safari e escolha "Adicionar ao Ecrã Principal".', 'contabilidade-pro' ); ?>
				</div>

				<?php // Aviso de instalação no telemóvel — mostrado por assets/js/pwa-install.js. ?>
				<div id="cp-pwa-aviso" class="ac-pwa-aviso" role="region" aria-label="<?php esc_attr_e( 'Instalar a app', 'contabilidade-pro' ); ?>" hidden>
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/icon-maskable-192.png' ); ?>" alt="" class="ac-pwa-aviso-icone" width="44" height="44">
					<div class="ac-pwa-aviso-texto">
						<strong><?php esc_html_e( 'Instale a Área de Cliente', 'contabilidade-pro' ); ?></strong>
						<span><?php esc_html_e( 'Abre com um toque a partir do ecrã principal e recebe avisos de novos documentos e pagamentos.', 'contabilidade-pro' ); ?></span>
						<ol id="cp-pwa-aviso-ios" class="ac-pwa-aviso-passos" hidden>
							<li><?php esc_html_e( 'Toque no ícone Partilhar (quadrado com seta para cima) na barra do Safari.', 'contabilidade-pro' ); ?></li>
							<li><?php esc_html_e( 'Escolha "Adicionar ao Ecrã Principal".', 'contabilidade-pro' ); ?></li>
							<li><?php esc_html_e( 'Abra a app a partir do novo ícone e ative as notificações.', 'contabilidade-pro' ); ?></li>
						</ol>
					</div>
					<div class="ac-pwa-aviso-acoes">
						<button type="button" class="ac-btn ac-btn-primary" id="cp-pwa-aviso-instalar"><?php esc_html_e( 'Instalar', 'contabilidade-pro' ); ?></button>
						<button type="button" class="ac-btn ac-btn-ghost" id="cp-pwa-aviso-fechar"><?php esc_html_e( 'Agora não', 'contabilidade-pro' ); ?></button>
					</div>
				</div>

				<div class="ac-content">
					<?php
					if ( $movel_novo && '' !== $vista ) cp_ac_movel_render_vistas_do_hub( $vista );
					if ( '' === $vista && $movel_novo ) {
						cp_ac_movel_inicio( $ac_user_name );
						echo '<div class="acm-so-computador">';
						cp_ac_vista_dashboard( $ac_user_name, $ferramentas );
						echo '</div>';
					} elseif ( '' === $vista ) {
						cp_ac_vista_dashboard( $ac_user_name, $ferramentas );
					} elseif ( $movel_novo && 'mais' === $vista ) {
						cp_ac_vista_conta( $ac_user_name, $empresas_user );
					} elseif ( $movel_novo && 'empresa' === $vista ) {
						cp_ac_vista_hub_empresa();
					} elseif ( $movel_novo && in_array( $vista, cp_ac_pedidos_ferramentas(), true ) ) {
						cp_ac_movel_pedidos( $vista );
						echo '<div class="acm-so-computador">';
						call_user_func( 'cp_ac_vista_' . $vista );
						echo '</div>';
					} elseif ( 'mais' === $vista ) {
						cp_ac_vista_mais( $ferramentas, $empresas_user );
					} else {
						$ac_fn = 'cp_ac_vista_' . $vista;
						if ( function_exists( $ac_fn ) ) {
							call_user_func( $ac_fn );
						}
					}
					?>
				</div>

				<?php if ( $movel_novo ) cp_ac_movel_render_mais(); else cp_ac_render_fab_acoes_rapidas( [ 'documento' => $tem_documentos && cp_ac_documento_upload_disponivel( $empresa_ativa ), 'mensagem' => $tem_mensagens ] ); ?>
				<?php if ( $tem_documentos ) : ?>
					<?php cp_ac_render_documento_modal(); ?>
				<?php endif; ?>
				<?php if ( $tem_mensagens ) : ?>
					<?php cp_ac_render_mensagem_modal( $empresa_ativa ); ?>
				<?php endif; ?>
			</main>
			<?php
			if ( $movel_novo ) {
				cp_ac_movel_render_barra( $vista );
			} else {
			// "Mais" acende quando a vista atual não tem separador próprio.
			$ac_tab_badges = $ac_badges;
			$ac_tab_badges['mais'] = 0;
			foreach ( $ac_badges as $chave => $n ) {
				if ( ! in_array( $chave, cp_ac_calc_tabs( cp_ac_ferramentas_visiveis( $ferramentas ) ), true ) ) $ac_tab_badges['mais'] += $n;
			}
			cp_ac_render_tabbar( $ferramentas, $vista, $ac_tab_badges );
			}
			?>
		</div>
		<?php
	endif;
endif;
?>

<?php wp_footer(); ?>
</body>
</html>
