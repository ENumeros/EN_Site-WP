<?php get_header(); ?>

<main id="main" class="site-main blog-main">
    <div class="container blog-container">

        <header class="blog-header">
            <?php if ( is_home() && ! is_front_page() ) : ?>
                <h1 class="blog-header__title"><?php single_post_title(); ?></h1>
            <?php elseif ( is_search() ) : ?>
                <h1 class="blog-header__title">
                    <?php printf( esc_html__( 'Resultados para: %s', 'contabilidade-pro' ), '<span>' . get_search_query() . '</span>' ); ?>
                </h1>
            <?php elseif ( is_archive() ) : ?>
                <?php the_archive_title( '<h1 class="blog-header__title">', '</h1>' ); ?>
                <?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
            <?php endif; ?>
        </header>

        <div class="blog-grid">
            <?php if ( have_posts() ) : ?>
                <?php while ( have_posts() ) : the_post(); ?>
                <?php get_template_part( 'template-parts/blog-card' ); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p class="no-posts"><?php esc_html_e( 'Ainda não há artigos publicados.', 'contabilidade-pro' ); ?></p>
            <?php endif; ?>
        </div>

        <?php the_posts_navigation(); ?>

    </div>
</main>

<?php get_footer(); ?>
