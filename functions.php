<?php
/**
 * Entre Números — functions.php
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ─── Área de Cliente: empresas, ferramentas e matriz de acesso ────────────
require_once get_template_directory() . '/inc/area-cliente-contingencia.php';
require_once get_template_directory() . '/inc/area-cliente.php';
require_once get_template_directory() . '/inc/area-cliente-vistas.php';
require_once get_template_directory() . '/inc/area-cliente-push.php';
require_once get_template_directory() . '/inc/area-cliente-backoffice.php';
require_once get_template_directory() . '/inc/area-cliente-backoffice-resumo.php';
require_once get_template_directory() . '/inc/area-cliente-tarefas.php';
require_once get_template_directory() . '/inc/area-cliente-lembretes-equipa.php';
require_once get_template_directory() . '/inc/area-cliente-documentos.php';
require_once get_template_directory() . '/inc/area-cliente-limpeza.php';
require_once get_template_directory() . '/inc/area-cliente-mensagens.php';
require_once get_template_directory() . '/inc/area-cliente-visao-financeira.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/blog.php';
require_once get_template_directory() . '/inc/area-cliente-pagamentos.php';
require_once get_template_directory() . '/inc/area-cliente-calendario.php';
require_once get_template_directory() . '/inc/area-cliente-faturas.php';
require_once get_template_directory() . '/inc/area-cliente-colaboradores.php';
require_once get_template_directory() . '/inc/area-cliente-recebimentos.php';
require_once get_template_directory() . '/inc/area-cliente-backoffice-contas.php';
require_once get_template_directory() . '/inc/area-cliente-envios.php';
require_once get_template_directory() . '/inc/area-cliente-movel.php';
require_once get_template_directory() . '/inc/area-cliente-movel-ecras.php';
require_once get_template_directory() . '/inc/area-cliente-movel-pagar.php';
require_once get_template_directory() . '/inc/area-cliente-movel-docs.php';
require_once get_template_directory() . '/inc/area-cliente-movel-conversas.php';
require_once get_template_directory() . '/inc/area-cliente-movel-equipa.php';
require_once get_template_directory() . '/inc/area-cliente-pc.php';

// ─── Barra de admin do WP: desligada em todo o site público ──────────────
// A Área de Cliente/Backoffice têm a sua própria topbar (ac-topbar) e no
// site público a barra tapava o topo do cabeçalho/banner. O painel
// /wp-admin não é afetado por este filtro.

function cp_desligar_barra_admin( $mostrar ) {
    return false;
}
add_filter( 'show_admin_bar', 'cp_desligar_barra_admin' );

// ─── Configuração do tema ──────────────────────────────────────────────────

function cp_setup() {
    load_theme_textdomain( 'contabilidade-pro', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', [
        'search-form', 'comment-form', 'comment-list',
        'gallery', 'caption', 'style', 'script',
    ] );
    add_theme_support( 'custom-logo', [
        'height'      => 52,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ] );
    add_theme_support( 'customize-selective-refresh-widgets' );

    register_nav_menus( [
        'primary' => __( 'Menu Principal', 'contabilidade-pro' ),
        'footer'  => __( 'Menu Rodapé', 'contabilidade-pro' ),
    ] );
}
add_action( 'after_setup_theme', 'cp_setup' );

// ─── Enqueue styles & scripts ─────────────────────────────────────────────

function cp_enqueue_assets() {
    // Fraunces + Public Sans alojadas no tema (assets/fonts), sem pedidos
    // ao Google — assim nenhum dado do visitante sai para terceiros antes do
    // consentimento de cookies. Ver assets/css/fonts.css.
    wp_enqueue_style(
        'cp-fonts',
        get_template_directory_uri() . '/assets/css/fonts.css',
        [],
        '1.0.0-' . filemtime( get_template_directory() . '/assets/css/fonts.css' )
    );
    // Cores da marca no banner de cookies do Complianz (todas as superfícies).
    // Ficheiro pequeno e inócuo sem o plugin, por isso carrega sempre.
    wp_enqueue_style(
        'cp-cookie-banner',
        get_template_directory_uri() . '/assets/css/cookie-banner.css',
        [ 'cp-fonts' ],
        '1.0.0-' . filemtime( get_template_directory() . '/assets/css/cookie-banner.css' )
    );
    wp_enqueue_style(
        'cp-main',
        get_template_directory_uri() . '/assets/css/main.css',
        [ 'cp-fonts' ],
        '2.0.1-' . filemtime( get_template_directory() . '/assets/css/main.css' )
    );
    wp_enqueue_script(
        'cp-main',
        get_template_directory_uri() . '/assets/js/main.js',
        [],
        '2.0.1-' . filemtime( get_template_directory() . '/assets/js/main.js' ),
        true
    );
    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }

    // Área de Cliente e Backoffice partilham o mesmo "app shell" (CSS,
    // alternador de tema, notificações push) — nunca carregado no site
    // público.
    if ( is_page( 'area-de-cliente' ) || is_page( 'backoffice' ) ) {
        wp_enqueue_style(
            'cp-area-cliente',
            get_template_directory_uri() . '/assets/css/area-cliente.css',
            [ 'cp-fonts' ],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/css/area-cliente.css' )
        );
        if ( is_page( 'area-de-cliente' ) ) {
            wp_enqueue_script(
                'cp-pwa-install',
                get_template_directory_uri() . '/assets/js/pwa-install.js',
                [],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/js/pwa-install.js' ),
                true
            );

            wp_enqueue_script(
                'cp-ac-fab',
                get_template_directory_uri() . '/assets/js/ac-fab.js',
                [],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-fab.js' ),
                true
            );
        }

        // Comportamento de app no telemóvel (ecrã "Mais", folhas, número no
        // ícone, puxar para atualizar) — Área de Cliente e Backoffice.
        wp_enqueue_script(
            'cp-ac-app',
            get_template_directory_uri() . '/assets/js/ac-app.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-app.js' ),
            true
        );

        // Procura nas listas de telemóvel (cp_ac_movel_procura()).
        wp_enqueue_script(
            'cp-ac-movel-lista',
            get_template_directory_uri() . '/assets/js/ac-movel-lista.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-movel-lista.js' ),
            true
        );

        // Telemóvel (inc/area-cliente-movel.php).
        wp_enqueue_style(
            'cp-area-cliente-movel',
            get_template_directory_uri() . '/assets/css/area-cliente-movel.css',
            [ 'cp-area-cliente' ],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/css/area-cliente-movel.css' )
        );
        if ( is_page( 'area-de-cliente' ) && is_user_logged_in() ) {
            // Computador (inc/area-cliente-pc.php).
            wp_enqueue_style(
                'cp-area-cliente-pc',
                get_template_directory_uri() . '/assets/css/area-cliente-pc.css',
                [ 'cp-area-cliente-movel' ],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/css/area-cliente-pc.css' )
            );
            wp_enqueue_script(
                'cp-ac-pc',
                get_template_directory_uri() . '/assets/js/ac-pc.js',
                [ 'cp-ac-fab' ],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-pc.js' ),
                true
            );
            wp_enqueue_script(
                'cp-ac-movel',
                get_template_directory_uri() . '/assets/js/ac-movel.js',
                [ 'cp-ac-fab' ],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-movel.js' ),
                true
            );
        }

        wp_enqueue_script(
            'cp-ac-theme-toggle',
            get_template_directory_uri() . '/assets/js/ac-theme-toggle.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-theme-toggle.js' ),
            true
        );

        wp_enqueue_script(
            'cp-ac-user-menu',
            get_template_directory_uri() . '/assets/js/ac-user-menu.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-user-menu.js' ),
            true
        );

        wp_enqueue_script(
            'cp-ac-mobile-nav',
            get_template_directory_uri() . '/assets/js/ac-mobile-nav.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-mobile-nav.js' ),
            true
        );

        // Mensagens: a empresa a que se refere vem do lado certo — ativa da
        // sessão no cliente, escolhida pela equipa no Backoffice (mesmo
        // "empresa_id" que a secção Mensagens/Lembretes do Backoffice já lê).
        $mensagens_empresa_id = 0;
        if ( is_page( 'area-de-cliente' ) ) {
            $mensagens_empresa_id = cp_ac_empresa_ativa();
        } elseif ( is_page( 'backoffice' ) ) {
            $mensagens_empresa_id = isset( $_GET['empresa_id'] ) ? absint( $_GET['empresa_id'] ) : 0;
        }
        wp_enqueue_script(
            'cp-ac-mensagens',
            get_template_directory_uri() . '/assets/js/ac-mensagens.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-mensagens.js' ),
            true
        );
        wp_add_inline_script(
            'cp-ac-mensagens',
            'window.cpMensagens = ' . wp_json_encode( [
                'restUrl'   => esc_url_raw( rest_url( 'cp/v1' ) ),
                'restNonce' => wp_create_nonce( 'wp_rest' ),
                'empresaId' => $mensagens_empresa_id,
            ] ) . ';',
            'before'
        );

        // Visão financeira: só carrega na própria vista — o JSON completo
        // (todos os meses) vai inline, para trocar de mês sem pedir nada
        // ao servidor (ver inc/area-cliente-visao-financeira.php).
        if ( is_page( 'area-de-cliente' ) && isset( $_GET['vista'] ) && 'visao_financeira' === $_GET['vista'] ) {
            wp_enqueue_script(
                'cp-ac-visao-financeira',
                get_template_directory_uri() . '/assets/js/ac-visao-financeira.js',
                [],
                '1.0.0-' . filemtime( get_template_directory() . '/assets/js/ac-visao-financeira.js' ),
                true
            );
            wp_add_inline_script(
                'cp-ac-visao-financeira',
                'window.cpVisaoFinanceira = ' . wp_json_encode( cp_ac_visao_financeira( cp_ac_empresa_ativa() ) ) . ';',
                'before'
            );
        }

        $chaves_vapid = cp_push_vapid_keys();
        wp_enqueue_script(
            'cp-push',
            get_template_directory_uri() . '/assets/js/push.js',
            [],
            '1.0.0-' . filemtime( get_template_directory() . '/assets/js/push.js' ),
            true
        );
        wp_add_inline_script(
            'cp-push',
            'window.cpPush = ' . wp_json_encode( [
                'vapidPublicKey' => $chaves_vapid ? $chaves_vapid['public'] : '',
                'restUrl'        => esc_url_raw( rest_url( 'cp/v1' ) ),
                'restNonce'      => wp_create_nonce( 'wp_rest' ),
            ] ) . ';',
            'before'
        );
    }
}
add_action( 'wp_enqueue_scripts', 'cp_enqueue_assets' );

// ─── Widget areas ─────────────────────────────────────────────────────────

function cp_widgets_init() {
    $shared = [
        'before_widget' => '<div class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="widget__title">',
        'after_title'   => '</h4>',
    ];
    register_sidebar( array_merge( $shared, [
        'name'        => __( 'Rodapé', 'contabilidade-pro' ),
        'id'          => 'footer-1',
        'description' => __( 'Widgets visíveis no rodapé.', 'contabilidade-pro' ),
    ] ) );
    register_sidebar( array_merge( $shared, [
        'name'        => __( 'Barra Lateral', 'contabilidade-pro' ),
        'id'          => 'sidebar-1',
        'description' => __( 'Barra lateral para páginas e artigos.', 'contabilidade-pro' ),
    ] ) );
}
add_action( 'widgets_init', 'cp_widgets_init' );

// ─── Customizer ───────────────────────────────────────────────────────────

function cp_customizer( $wp_customize ) {

    // Painel: Informações do Gabinete
    $wp_customize->add_panel( 'cp_gabinete', [
        'title'    => __( 'Informações do Gabinete', 'contabilidade-pro' ),
        'priority' => 30,
    ] );

    // Secção: Contacto
    $wp_customize->add_section( 'cp_contact', [
        'title' => __( 'Contacto & Morada', 'contabilidade-pro' ),
        'panel' => 'cp_gabinete',
    ] );

    $contact_fields = [
        'cp_address'  => [ 'label' => __( 'Morada', 'contabilidade-pro' ),  'default' => 'Coimbra' ],
        'cp_phone'    => [ 'label' => __( 'Telefone', 'contabilidade-pro' ), 'default' => '+351 968 339 687' ],
        'cp_email'    => [ 'label' => __( 'E-mail', 'contabilidade-pro' ),   'default' => 'geral@enumeros.pt' ],
        'cp_linkedin'  => [ 'label' => __( 'LinkedIn URL', 'contabilidade-pro' ), 'default' => '' ],
        'cp_instagram' => [ 'label' => __( 'Instagram URL', 'contabilidade-pro' ), 'default' => 'https://www.instagram.com/e.numeros' ],
        'cp_facebook'  => [ 'label' => __( 'Facebook URL', 'contabilidade-pro' ), 'default' => 'https://www.facebook.com/profile.php?id=100070119392664&locale=pt_PT' ],
        'cp_client_area_url' => [ 'label' => __( 'Área de Cliente — URL', 'contabilidade-pro' ), 'default' => home_url( '/area-de-cliente' ) ],
        'cp_cal_link'  => [ 'label' => __( 'Cal.com — link do evento (ex: enumeros/reuniao)', 'contabilidade-pro' ), 'default' => 'enumeros/reuniao' ],
    ];

    foreach ( $contact_fields as $id => $args ) {
        $wp_customize->add_setting( $id, [
            'default'           => $args['default'],
            'sanitize_callback' => 'sanitize_text_field',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => $args['label'],
            'section' => 'cp_contact',
            'type'    => 'text',
        ] );
    }

    // Secção: Hero (apenas o botão — o texto do hero está fixo em front-page.php)
    $wp_customize->add_section( 'cp_hero', [
        'title' => __( 'Secção Hero (topo da página)', 'contabilidade-pro' ),
        'panel' => 'cp_gabinete',
    ] );
    $hero_fields = [
        'cp_hero_cta'      => [ 'label' => __( 'Texto do botão principal', 'contabilidade-pro' ), 'default' => 'Marcar reunião' ],
        'cp_hero_cta_url'  => [ 'label' => __( 'Link do botão (#contacto ou URL)', 'contabilidade-pro' ), 'default' => '#contacto' ],
    ];
    foreach ( $hero_fields as $id => $args ) {
        $wp_customize->add_setting( $id, [
            'default'           => $args['default'],
            'sanitize_callback' => 'wp_kses_post',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => $args['label'],
            'section' => 'cp_hero',
            'type'    => 'text',
        ] );
    }

    // Secção: Sobre Nós
    $wp_customize->add_section( 'cp_about', [
        'title' => __( 'Secção Sobre Nós', 'contabilidade-pro' ),
        'panel' => 'cp_gabinete',
    ] );
    $about_fields = [
        'cp_about_text_1' => [
            'label'   => __( 'Sobre — parágrafo 1', 'contabilidade-pro' ),
            'default' => 'Trabalhamos pelo gosto que temos pela contabilidade — não por obrigação. É essa diferença que trazemos para cada cliente.',
        ],
        'cp_about_text_2' => [
            'label'   => __( 'Sobre — parágrafo 2', 'contabilidade-pro' ),
            'default' => 'Não ficamos só pelos números: construímos consigo os mapas de acompanhamento que fazem sentido para o seu negócio, e ajudamos a implementar as ferramentas de gestão e faturação que tornam esse acompanhamento possível no dia a dia.',
        ],
    ];
    foreach ( $about_fields as $id => $args ) {
        $wp_customize->add_setting( $id, [
            'default'           => $args['default'],
            'sanitize_callback' => 'wp_kses_post',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => $args['label'],
            'section' => 'cp_about',
            'type'    => 'textarea',
        ] );
    }
}
add_action( 'customize_register', 'cp_customizer' );

// ─── Helper: obter opção do customizer ────────────────────────────────────

function cp_opt( $key, $fallback = '' ) {
    return get_theme_mod( $key, $fallback );
}

// URL de uma rede social do Personalizar, ignorando placeholders (o
// LinkedIn chegou a ter https://www.google.pt por omissão, e pode ter
// ficado gravado assim). Devolve '' se não for um URL real dessa rede.
function cp_url_rede_social( $key, $fallback = '' ) {
    $url = trim( (string) cp_opt( $key, $fallback ) );
    if ( ! $url ) return '';
    $host = (string) wp_parse_url( $url, PHP_URL_HOST );
    if ( '' === $host || preg_match( '/(^|\.)google\./i', $host ) ) return '';
    return $url;
}

// ─── Ícone do site (favicon) ────────────────────────────────────────────

function cp_favicon() {
    if ( has_site_icon() ) return; // não duplicar se já houver um Site Icon definido no Customizer
    $dir  = get_template_directory() . '/assets/img/';
    $base = get_template_directory_uri() . '/assets/img/';
    $v32  = file_exists( $dir . 'favicon-32.png' ) ? '?v=' . filemtime( $dir . 'favicon-32.png' ) : '';
    $v192 = file_exists( $dir . 'favicon-192.png' ) ? '?v=' . filemtime( $dir . 'favicon-192.png' ) : '';
    echo '<link rel="icon" href="' . esc_url( $base . 'favicon-32.png' . $v32 ) . '" sizes="32x32">' . "\n";
    echo '<link rel="icon" href="' . esc_url( $base . 'favicon-192.png' . $v192 ) . '" sizes="192x192">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url( $base . 'favicon-192.png' . $v192 ) . '">' . "\n";
}
add_action( 'wp_head', 'cp_favicon' );
add_action( 'admin_head', 'cp_favicon' );

// ─── Excerpt ──────────────────────────────────────────────────────────────

function cp_excerpt_length( $length ) { return 25; }
add_filter( 'excerpt_length', 'cp_excerpt_length' );

function cp_excerpt_more( $more ) { return '…'; }
add_filter( 'excerpt_more', 'cp_excerpt_more' );

// ─── Body classes ─────────────────────────────────────────────────────────

function cp_body_classes( $classes ) {
    if ( is_singular() ) $classes[] = 'singular';
    if ( ! is_active_sidebar( 'sidebar-1' ) ) $classes[] = 'no-sidebar';
    return $classes;
}
add_filter( 'body_class', 'cp_body_classes' );

// ─── Registo de utilizadores fechado ao público ────────────────────────────
// Só é criada conta por quem gere o site (wp-admin → Utilizadores →
// Adicionar). Isto garante que fica fechado mesmo que a opção em
// Definições → Geral → "Qualquer pessoa pode registar-se" seja ligada
// sem querer. A recuperação de password em wp-login.php continua disponível.

add_filter( 'option_users_can_register', '__return_zero' );

function cp_bloquear_registo_publico() {
    if ( isset( $_GET['action'] ) && 'register' === $_GET['action'] ) {
        wp_safe_redirect( wp_login_url() );
        exit;
    }
}
add_action( 'login_init', 'cp_bloquear_registo_publico' );

// ─── Página de início de sessão personalizada ──────────────────────────────
// Dá à página de login (wp-login.php: iniciar sessão, recuperar e definir a
// senha) a imagem da Área de Cliente: fundo azul-marinho e cartão branco. As
// cores estão aqui porque a página não carrega o CSS do tema; são as --ac-*
// de area-cliente.css.

function cp_login_estilos() {
    $logo = get_template_directory_uri() . '/assets/img/monogram.png';
    wp_enqueue_style( 'cp-fonts', get_template_directory_uri() . '/assets/css/fonts.css', [], '1.0.0' );
    ?>
    <meta name="theme-color" content="#1F3752">
    <style>
        body.login{background:#1F3752;color:#1F3752;font-family:'Public Sans',system-ui,sans-serif;min-height:100vh;height:auto}
        body.login *{box-sizing:border-box}
        body.login #login{width:100%;max-width:420px;padding:clamp(32px,8vh,88px) 16px 24px}
        body.login #login h1 a{width:auto;height:auto;margin:0 0 24px;padding:72px 0 0;background:url(<?php echo esc_url( $logo ); ?>) center top/auto 60px no-repeat;color:#fff;font:600 24px/1.2 'Fraunces',Georgia,serif;text-indent:0;overflow:visible}
        body.login #login form{margin:0;padding:24px 20px;border:none;border-radius:20px;background:#fff;box-shadow:0 10px 26px -10px rgba(0,0,0,.4);overflow:visible}
        body.login #login label{color:#1F3752;font-size:14px;font-weight:600}
        body.login #login .forgetmenot{float:none;display:flex;align-items:center;min-height:44px;margin:0}
        body.login #login .forgetmenot label{font-weight:400}
        body.login #login form .input,body.login #login input[type=text],body.login #login input[type=password]{width:100%;min-height:48px;margin:6px 0 16px;padding:10px 14px;border:1px solid #C4CCD7;border-radius:12px;background:#fff;color:#1F3752;font:400 16px 'Public Sans',system-ui,sans-serif;box-shadow:none}
        body.login #login .wp-pwd input[type=password],body.login #login .wp-pwd input[type=text]{padding-right:52px}
        body.login #login input:focus{border-color:#1F3752;box-shadow:0 0 0 2px rgba(126,144,181,.45);outline:none}
        body.login #login input[type=checkbox]{width:20px;height:20px;min-width:20px;margin:0 8px 0 0;border:1px solid #7E90B5;border-radius:5px}
        body.login #login input[type=checkbox]:checked::before{width:20px;height:20px;margin:-1px;filter:brightness(.5)}
        body.login #login .wp-hide-pw{top:6px;width:48px;height:48px;min-height:0;color:#45597A;border-radius:12px}
        body.login #login .wp-hide-pw:focus{border-color:#7E90B5;box-shadow:none}
        body.login #login .submit{margin:8px 0 0;padding:0}
        body.login #login .button-primary{float:none;width:100%;min-height:48px;border:none;border-radius:12px;background:#1F3752;color:#fff;font:600 15px 'Public Sans',system-ui,sans-serif;text-shadow:none;box-shadow:none}
        body.login #login .button-primary:hover,body.login #login .button-primary:focus{background:#16293B}
        body.login #login .button-primary:focus{outline:2px solid #C9A227;outline-offset:2px}
        body.login #login .reset-pass-submit{display:grid;gap:10px}
        body.login #login .reset-pass-submit .button{width:100%;min-height:48px;margin:0;border-radius:12px;font-size:15px}
        body.login #login .reset-pass-submit .button:not(.button-primary){border-color:#C4CCD7;background:#fff;color:#1F3752}
        body.login #login .description,body.login #login .indicator-hint{color:#5B6B7D;font-size:14px}
        body.login #login #pass-strength-result{border-radius:12px;color:#1F3752}
        body.login #login #login_error,body.login #login .message,body.login #login .notice{margin:0 0 16px;padding:14px 16px;border:none;border-radius:12px;background:#fff;color:#1F3752;font-size:14px;line-height:1.5;box-shadow:none}
        body.login #login #login_error,body.login #login .notice-error{background:#F6E2E2;color:#92372E}
        body.login #login #login_error a,body.login #login .message a{color:inherit;text-decoration:underline}
        body.login #login #nav,body.login #login #backtoblog{margin:8px 0 0;padding:0;text-align:center;color:#D5DEEA}
        body.login #login #nav a,body.login #login #backtoblog a,body.login .privacy-policy-page-link a{display:inline-flex;align-items:center;min-height:44px;color:#D5DEEA;font-size:14px;text-decoration:none}
        body.login #login #nav a:hover,body.login #login #backtoblog a:hover,body.login .privacy-policy-page-link a:hover{color:#fff;text-decoration:underline}
        body.login .privacy-policy-page-link{margin:0 0 24px}
    </style>
    <?php
}
add_action( 'login_enqueue_scripts', 'cp_login_estilos' );

function cp_login_logo_url() {
    return home_url( '/' );
}
add_filter( 'login_headerurl', 'cp_login_logo_url' );

function cp_login_logo_url_title() {
    return 'Entre Números';
}
add_filter( 'login_headertext', 'cp_login_logo_url_title' );

// O site só existe em português: sem a escolha de idioma por baixo do login.
add_filter( 'login_display_language_dropdown', '__return_false' );

// ─── Formulário de contacto (sem plugin) ───────────────────────────────────

function cp_handle_contact_form() {
    if ( ! isset( $_POST['cp_nonce'] ) || ! wp_verify_nonce( $_POST['cp_nonce'], 'cp_contact_form' ) ) {
        wp_die( esc_html__( 'Pedido inválido. Volta à página e tenta novamente.', 'contabilidade-pro' ) );
    }

    $name    = isset( $_POST['cf_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cf_name'] ) ) : '';
    $email   = isset( $_POST['cf_email'] ) ? sanitize_email( wp_unslash( $_POST['cf_email'] ) ) : '';
    $message = isset( $_POST['cf_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cf_message'] ) ) : '';

    if ( $name && is_email( $email ) ) {
        $to      = cp_opt( 'cp_email', get_option( 'admin_email' ) );
        $subject = sprintf( /* translators: %s: sender name */ __( 'Novo contacto do site — %s', 'contabilidade-pro' ), $name );
        $body    = "Nome: {$name}\nE-mail: {$email}\n\nMensagem:\n{$message}";
        $headers = [ 'Reply-To: ' . $name . ' <' . $email . '>' ];
        wp_mail( $to, $subject, $body, $headers );
    }

    wp_safe_redirect( home_url( '/#contacto' ) . '?contacto=enviado' );
    exit;
}
add_action( 'admin_post_cp_contact', 'cp_handle_contact_form' );
add_action( 'admin_post_nopriv_cp_contact', 'cp_handle_contact_form' );
