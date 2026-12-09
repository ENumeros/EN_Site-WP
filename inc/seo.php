<?php
/**
 * SEO técnico do site público.
 *
 * Não há plugin de SEO instalado (Yoast, Rank Math, AIOSEO…), por isso
 * tudo vive aqui. Se um dia se instalar um plugin desses, este ficheiro
 * deve deixar de ser carregado (functions.php) para não duplicar tags.
 *
 * O que faz:
 * - meta description por página (cp_seo_descricoes());
 * - <link rel="canonical"> na página inicial (nas páginas o WordPress
 *   já o emite sozinho, via rel_canonical());
 * - Open Graph + Twitter Cards;
 * - JSON-LD schema.org "AccountingService" na página inicial;
 * - Área de Cliente e Backoffice com noindex e fora do sitemap;
 * - sitemap sem a lista de utilizadores (expunha o nome de login).
 */

// Nome da marca com acento, independente do "Título do site" do wp-admin.
function cp_seo_marca() {
    return 'Entre Números';
}

// Descrições (150–160 caracteres). Chave = slug da página; '__inicio' é a
// página inicial. "Sobre" e "Contactos" são secções da página inicial
// (âncoras #sobre e #contacto), não páginas próprias — usam a descrição
// da página inicial.
function cp_seo_descricoes() {
    return [
        '__inicio'                => 'Gabinete de contabilidade e consultoria em Coimbra: contabilidade, fiscalidade e recursos humanos para empresas de todo o país, de forma simples e digital.',
        'servicos'                => 'Serviços de contabilidade, fiscalidade, recursos humanos e consultoria da Entre Números em Coimbra: abrir empresa, mudar de contabilista e apoio administrativo.',
        'politica-de-privacidade' => 'Política de privacidade da Entre Números, contabilidade e consultoria em Coimbra: que dados recolhemos neste site, para que servem e quais são os seus direitos.',
    ];
}

// Páginas da app autenticada: nunca devem ser indexadas.
function cp_seo_slugs_privados() {
    return [ 'area-de-cliente', 'backoffice' ];
}

function cp_seo_pagina_privada() {
    return is_page( cp_seo_slugs_privados() );
}

function cp_seo_descricao_atual() {
    $descricoes = cp_seo_descricoes();
    if ( is_front_page() ) return $descricoes['__inicio'];
    if ( is_page() ) {
        $slug = get_post_field( 'post_name', get_queried_object_id() );
        if ( isset( $descricoes[ $slug ] ) ) return $descricoes[ $slug ];
    }
    return '';
}

function cp_seo_url_canonico() {
    if ( is_front_page() ) return home_url( '/' );
    if ( is_singular() ) return (string) wp_get_canonical_url();
    return '';
}

function cp_seo_imagem() {
    return [
        'url'    => get_template_directory_uri() . '/assets/img/og-image.png',
        'width'  => 1200,
        'height' => 630,
        'alt'    => cp_seo_marca() . ' — contabilidade e consultoria em Coimbra',
    ];
}

// ─── Meta tags no <head> ────────────────────────────────────────────────

function cp_seo_meta_tags() {
    if ( is_admin() || cp_seo_pagina_privada() ) return;

    $descricao = cp_seo_descricao_atual();
    $url       = cp_seo_url_canonico();
    $titulo    = wp_get_document_title();
    $imagem    = cp_seo_imagem();

    if ( $descricao ) {
        printf( '<meta name="description" content="%s">' . "\n", esc_attr( $descricao ) );
    }

    // O WordPress só emite canonical em páginas singulares; a página
    // inicial deste tema não é uma página estática, por isso trata-se aqui.
    if ( is_front_page() && ! is_singular() && ! is_paged() ) {
        printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
    }

    if ( ! $url ) return; // OG só nas páginas com URL canónico (inicial e páginas)

    $og = [
        'og:locale'       => 'pt_PT',
        'og:type'         => 'website',
        'og:site_name'    => cp_seo_marca(),
        'og:title'        => $titulo,
        'og:description'  => $descricao,
        'og:url'          => $url,
        'og:image'        => $imagem['url'],
        'og:image:width'  => $imagem['width'],
        'og:image:height' => $imagem['height'],
        'og:image:alt'    => $imagem['alt'],
    ];
    foreach ( $og as $propriedade => $valor ) {
        if ( '' === (string) $valor ) continue;
        printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $propriedade ), esc_attr( $valor ) );
    }

    $twitter = [
        'twitter:card'        => 'summary_large_image',
        'twitter:title'       => $titulo,
        'twitter:description' => $descricao,
        'twitter:image'       => $imagem['url'],
        'twitter:image:alt'   => $imagem['alt'],
    ];
    foreach ( $twitter as $nome => $valor ) {
        if ( '' === (string) $valor ) continue;
        printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $nome ), esc_attr( $valor ) );
    }
}
add_action( 'wp_head', 'cp_seo_meta_tags', 1 );

// ─── Verificação do Google Search Console ───────────────────────────────
// Propriedade "Prefixo do URL" https://enumeros.pt/. Não remover: o Google
// volta a verificar periodicamente e a propriedade perde-se sem a tag.

function cp_seo_verificacao_google() {
    if ( ! is_front_page() ) return;
    echo '<meta name="google-site-verification" content="TrV0u4dpgm0OsRyLWup4S-BfKyw5AMYn255wa2KXZos">' . "\n";
}
add_action( 'wp_head', 'cp_seo_verificacao_google', 1 );

// ─── Dados estruturados (JSON-LD) na página inicial ─────────────────────

function cp_seo_json_ld() {
    if ( ! is_front_page() ) return;

    $morada = [
        '@type'           => 'PostalAddress',
        'addressLocality' => 'Coimbra',
        'addressCountry'  => 'PT',
    ];
    $rua = trim( (string) cp_opt( 'cp_address' ) );
    if ( $rua && 0 !== strcasecmp( $rua, 'Coimbra' ) ) {
        $morada['streetAddress'] = $rua;
    }

    $dados = [
        '@context'    => 'https://schema.org',
        '@type'       => 'AccountingService',
        '@id'         => home_url( '/#empresa' ),
        'name'          => cp_seo_marca(),
        'alternateName' => cp_seo_nomes_alternativos(),
        'description'   => cp_seo_descricoes()['__inicio'],
        'url'         => home_url( '/' ),
        'logo'        => get_template_directory_uri() . '/assets/img/logo.png',
        'image'       => cp_seo_imagem()['url'],
        'telephone'   => preg_replace( '/\s+/', '', cp_opt( 'cp_phone', '+351 968 339 687' ) ),
        'email'       => cp_opt( 'cp_email', 'geral@enumeros.pt' ),
        'address'     => $morada,
        'areaServed'  => [ '@type' => 'Country', 'name' => 'Portugal' ],
    ];

    // Horário no formato schema.org (ex.: "Mo-Fr 09:00-18:00"); vários
    // intervalos separados por ";". Vazio = não é emitido.
    $horario = trim( (string) cp_opt( 'cp_hours' ) );
    if ( $horario ) {
        $dados['openingHours'] = array_values( array_filter( array_map( 'trim', explode( ';', $horario ) ) ) );
    }

    $redes = array_values( array_filter( [
        cp_url_rede_social( 'cp_linkedin', '' ),
        cp_url_rede_social( 'cp_instagram', 'https://www.instagram.com/e.numeros' ),
        cp_url_rede_social( 'cp_facebook', 'https://www.facebook.com/profile.php?id=100070119392664&locale=pt_PT' ),
    ] ) );
    // Perfil da Empresa no Google (Maps). Fica fora de cp_url_rede_social(),
    // que recusa endereços google.* para os ícones das redes sociais.
    $perfil_google = esc_url_raw( trim( (string) cp_opt( 'cp_google_perfil' ) ), [ 'https' ] );
    if ( $perfil_google ) $redes[] = $perfil_google;
    if ( $redes ) $dados['sameAs'] = $redes;

    // WebSite: diz ao Google o nome do site (e as grafias sem acento),
    // para pesquisas só pela marca, como "entre numeros".
    $site = [
        '@context'      => 'https://schema.org',
        '@type'         => 'WebSite',
        '@id'           => home_url( '/#website' ),
        'name'          => cp_seo_marca(),
        'alternateName' => cp_seo_nomes_alternativos(),
        'url'           => home_url( '/' ),
        'inLanguage'    => 'pt-PT',
        'publisher'     => [ '@id' => home_url( '/#empresa' ) ],
    ];

    foreach ( [ $site, $dados ] as $bloco ) {
        echo '<script type="application/ld+json">' . wp_json_encode( $bloco, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
    }
}

// Outras formas como a marca é escrita/pesquisada.
function cp_seo_nomes_alternativos() {
    return [ 'Entre Numeros', 'Entre Números Contabilidade e Consultoria', 'enumeros' ];
}
add_action( 'wp_head', 'cp_seo_json_ld', 2 );

// ─── Campo do horário no Personalizar ───────────────────────────────────

function cp_seo_customizer( $wp_customize ) {
    $wp_customize->add_setting( 'cp_hours', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'cp_hours', [
        'label'       => __( 'Horário (para o Google)', 'contabilidade-pro' ),
        'description' => __( 'Formato: Mo-Fr 09:00-18:00. Vários intervalos separados por ";" (ex.: Mo-Fr 09:00-13:00; Mo-Fr 14:00-18:00).', 'contabilidade-pro' ),
        'section'     => 'cp_contact',
        'type'        => 'text',
    ] );

    $wp_customize->add_setting( 'cp_google_perfil', [
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
    ] );
    $wp_customize->add_control( 'cp_google_perfil', [
        'label'       => __( 'Perfil da Empresa no Google — URL', 'contabilidade-pro' ),
        'description' => __( 'Link de partilha da ficha no Google Maps (ex.: https://maps.app.goo.gl/...). Só é usado nos dados para o Google.', 'contabilidade-pro' ),
        'section'     => 'cp_contact',
        'type'        => 'url',
    ] );
}
add_action( 'customize_register', 'cp_seo_customizer', 20 );

// ─── Indexação ──────────────────────────────────────────────────────────

// Área de Cliente e Backoffice: noindex (são ecrãs de login/app).
function cp_seo_robots( $robots ) {
    if ( cp_seo_pagina_privada() ) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
        unset( $robots['max-image-preview'] );
    }
    return $robots;
}
add_filter( 'wp_robots', 'cp_seo_robots' );

// Sitemap: sem a lista de autores (mostrava o nome de login do admin).
function cp_seo_sitemap_sem_utilizadores( $provider, $nome ) {
    return 'users' === $nome ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'cp_seo_sitemap_sem_utilizadores', 10, 2 );

// Sitemap: sem as páginas da app autenticada.
function cp_seo_sitemap_sem_privadas( $args, $post_type ) {
    if ( 'page' !== $post_type ) return $args;
    $ids = [];
    foreach ( cp_seo_slugs_privados() as $slug ) {
        $pagina = get_page_by_path( $slug );
        if ( $pagina ) $ids[] = $pagina->ID;
    }
    if ( $ids ) {
        $args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : [], $ids );
    }
    return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'cp_seo_sitemap_sem_privadas', 10, 2 );
