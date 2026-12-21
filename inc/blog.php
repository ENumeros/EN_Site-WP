<?php
/**
 * Blog do site público.
 *
 * Os artigos (post) são escritos na Work (Redes) e chegam como rascunho
 * pela REST wp/v2/posts; o SEO de cada artigo vive em inc/seo.php.
 *
 * - Lista em /blog: página WordPress com slug "blog" + page-blog.php (a
 *   página inicial do site não é uma página estática, por isso não se usa
 *   "Página de artigos" em Definições › Leitura).
 * - Artigo: single.php — leitura, caixa de contacto e 3 relacionados.
 * - Cartão partilhado pela lista e pelos relacionados:
 *   template-parts/blog-card.php.
 */

// Palavras por minuto para o tempo de leitura (texto técnico em português).
function cp_blog_palavras_por_minuto() {
    return 200;
}

// Minutos de leitura de um texto HTML (mínimo 1).
function cp_blog_calc_minutos_leitura( $html ) {
    // Cada tag vira espaço ("frase<br>curta" são duas palavras); &nbsp; também separa.
    $texto    = html_entity_decode( preg_replace( '/<[^>]*>/', ' ', (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $palavras = preg_split( '/[\s\x{00A0}]+/u', trim( $texto ), -1, PREG_SPLIT_NO_EMPTY );
    return max( 1, (int) ceil( count( $palavras ) / cp_blog_palavras_por_minuto() ) );
}

function cp_blog_minutos_leitura( $post_id = 0 ) {
    $post_id = $post_id ?: get_the_ID();
    return cp_blog_calc_minutos_leitura( get_post_field( 'post_content', $post_id ) );
}

// "4 min de leitura".
function cp_blog_texto_leitura( $post_id = 0 ) {
    /* translators: %d: minutos */
    return sprintf( __( '%d min de leitura', 'contabilidade-pro' ), cp_blog_minutos_leitura( $post_id ) );
}

// Data por extenso: "28 de dezembro de 2026".
function cp_blog_data( $post_id = 0, $modificada = false ) {
    $formato = __( 'j \d\e F \d\e Y', 'contabilidade-pro' );
    $data    = $modificada ? get_the_modified_date( $formato, $post_id ) : get_the_date( $formato, $post_id );
    return mb_strtolower( (string) $data ); // a tradução pt_PT escreve "Dezembro"; em pt-PT os meses são em minúscula
}

// Só se mostra "Atualizado a" quando a alteração é de outro dia que não o da publicação.
function cp_blog_calc_mostrar_atualizado( $publicado, $modificado ) {
    return substr( (string) $modificado, 0, 10 ) > substr( (string) $publicado, 0, 10 );
}

function cp_blog_mostrar_atualizado( $post_id = 0 ) {
    return cp_blog_calc_mostrar_atualizado( get_the_date( 'Y-m-d', $post_id ), get_the_modified_date( 'Y-m-d', $post_id ) );
}

// Resumo do cartão: a meta descrição do artigo (cp_seo_descricao, excerto ou início do texto).
function cp_blog_resumo( $post_id = 0 ) {
    $post_id = $post_id ?: get_the_ID();
    return function_exists( 'cp_seo_artigo_descricao' )
        ? cp_seo_artigo_descricao( $post_id )
        : wp_trim_words( get_the_excerpt( $post_id ), 28 );
}

// Primeira categoria que não seja "Sem categoria"; null se não houver.
function cp_blog_categoria( $post_id = 0 ) {
    $padrao = (int) get_option( 'default_category' );
    foreach ( (array) get_the_category( $post_id ) as $categoria ) {
        if ( (int) $categoria->term_id !== $padrao ) return $categoria;
    }
    return null;
}

function cp_blog_url() {
    return home_url( '/blog/' );
}

// Até 3 artigos relacionados: primeiro da mesma categoria, completados com os mais recentes.
function cp_blog_relacionados( $post_id, $quantos = 3 ) {
    $base = [
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $quantos,
        'post__not_in'        => [ $post_id ],
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ];
    $artigos   = [];
    $categoria = cp_blog_categoria( $post_id );
    if ( $categoria ) {
        $artigos = get_posts( $base + [ 'cat' => $categoria->term_id ] );
    }
    if ( count( $artigos ) < $quantos ) {
        $excluir = array_merge( [ $post_id ], wp_list_pluck( $artigos, 'ID' ) );
        $artigos = array_merge( $artigos, get_posts( array_merge( $base, [
            'posts_per_page' => $quantos - count( $artigos ),
            'post__not_in'   => $excluir,
        ] ) ) );
    }
    return $artigos;
}

// /blog/page/2/ é canónica de si própria (o WordPress apontava para /blog/).
function cp_blog_canonico_paginado( $url, $post ) {
    if ( is_page( 'blog' ) && (int) get_query_var( 'paged' ) > 1 ) {
        return get_pagenum_link( (int) get_query_var( 'paged' ) );
    }
    return $url;
}
add_filter( 'get_canonical_url', 'cp_blog_canonico_paginado', 10, 2 );
