<?php
/**
 * /blog — lista dos artigos (ver inc/blog.php).
 * Precisa de uma página WordPress com slug "blog"; o título dela é o título
 * da lista, e o conteúdo (se houver) aparece como introdução.
 */
get_header();

$cp_pagina = max( 1, (int) get_query_var( 'paged' ) );
$cp_artigos = new WP_Query( [
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'paged'               => $cp_pagina,
    'posts_per_page'      => 12,
    'ignore_sticky_posts' => false,
] );
?>

<main id="main" class="site-main blog-main">
    <div class="container blog-container">

        <header class="blog-header">
            <span class="blog-header__eyebrow"><?php esc_html_e( 'Blog', 'contabilidade-pro' ); ?></span>
            <h1 class="blog-header__title"><?php echo esc_html( get_the_title() ?: __( 'Artigos', 'contabilidade-pro' ) ); ?></h1>
            <?php
            $cp_intro = trim( (string) get_post_field( 'post_content', get_queried_object_id() ) );
            if ( '' !== $cp_intro ) :
                ?>
                <div class="blog-header__intro"><?php echo wp_kses_post( wpautop( $cp_intro ) ); ?></div>
            <?php else : ?>
                <p class="blog-header__intro"><?php esc_html_e( 'Contabilidade, impostos e gestão explicados de forma simples, para empresas e empresários.', 'contabilidade-pro' ); ?></p>
            <?php endif; ?>
        </header>

        <?php if ( $cp_artigos->have_posts() ) : ?>
            <div class="blog-grid">
                <?php
                while ( $cp_artigos->have_posts() ) :
                    $cp_artigos->the_post();
                    get_template_part( 'template-parts/blog-card' );
                endwhile;
                wp_reset_postdata();
                ?>
            </div>

            <?php
            $cp_paginas = paginate_links( [
                'total'     => $cp_artigos->max_num_pages,
                'current'   => $cp_pagina,
                'type'      => 'list',
                'prev_text' => __( '← Anteriores', 'contabilidade-pro' ),
                'next_text' => __( 'Seguintes →', 'contabilidade-pro' ),
            ] );
            if ( $cp_paginas ) :
                ?>
                <nav class="blog-paginacao" aria-label="<?php esc_attr_e( 'Páginas de artigos', 'contabilidade-pro' ); ?>">
                    <?php echo wp_kses_post( $cp_paginas ); ?>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <p class="blog-vazio"><?php esc_html_e( 'Os primeiros artigos estão a chegar. Volte em breve.', 'contabilidade-pro' ); ?></p>
        <?php endif; ?>

    </div>
</main>

<?php get_footer(); ?>
