<?php
/**
 * Artigo do blog: leitura, caixa de contacto e 3 relacionados (ver inc/blog.php).
 * SEO (title, description, Open Graph, JSON-LD) em inc/seo.php.
 */
get_header(); ?>

<main id="main" class="site-main single-main">

    <?php while ( have_posts() ) : the_post(); ?>
    <?php $cp_categoria = cp_blog_categoria(); ?>

    <div class="container single-container">
        <article id="post-<?php the_ID(); ?>" <?php post_class( 'single-article' ); ?>>
            <header class="single-header">
                <nav class="single-trilho" aria-label="<?php esc_attr_e( 'Está em', 'contabilidade-pro' ); ?>">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'contabilidade-pro' ); ?></a>
                    <span aria-hidden="true">›</span>
                    <a href="<?php echo esc_url( cp_blog_url() ); ?>"><?php esc_html_e( 'Blog', 'contabilidade-pro' ); ?></a>
                    <?php if ( $cp_categoria ) : ?>
                        <span aria-hidden="true">›</span>
                        <a href="<?php echo esc_url( get_category_link( $cp_categoria ) ); ?>"><?php echo esc_html( $cp_categoria->name ); ?></a>
                    <?php endif; ?>
                </nav>
                <h1 class="single-header__title"><?php the_title(); ?></h1>
                <div class="single-header__meta">
                    <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( cp_blog_data() ); ?></time>
                    <?php if ( cp_blog_mostrar_atualizado() ) : ?>
                        <span aria-hidden="true">·</span>
                        <span>
                            <?php esc_html_e( 'Atualizado a', 'contabilidade-pro' ); ?>
                            <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( cp_blog_data( 0, true ) ); ?></time>
                        </span>
                    <?php endif; ?>
                    <span aria-hidden="true">·</span>
                    <span><?php echo esc_html( cp_blog_texto_leitura() ); ?></span>
                </div>
            </header>

            <?php if ( has_post_thumbnail() ) : ?>
            <figure class="single-thumbnail">
                <?php the_post_thumbnail( 'large', [ 'fetchpriority' => 'high' ] ); ?>
            </figure>
            <?php endif; ?>

            <div class="single-content entry-content">
                <?php the_content(); ?>
            </div>

            <aside class="single-cta" aria-labelledby="single-cta-titulo">
                <h2 id="single-cta-titulo" class="single-cta__title"><?php esc_html_e( 'Quer saber como isto se aplica à sua empresa?', 'contabilidade-pro' ); ?></h2>
                <p class="single-cta__text"><?php esc_html_e( 'Cada caso é um caso. Fale connosco e ajudamos a perceber o que muda para si, sem compromisso.', 'contabilidade-pro' ); ?></p>
                <a class="btn btn--accent" href="<?php echo esc_url( home_url( '/#contacto' ) ); ?>"><?php esc_html_e( 'Falar com a Entre Números', 'contabilidade-pro' ); ?></a>
            </aside>

            <?php the_tags( '<footer class="single-footer"><div class="single-tags">', ' ', '</div></footer>' ); ?>
        </article>
    </div>

    <?php $cp_relacionados = cp_blog_relacionados( get_the_ID() ); ?>
    <?php if ( $cp_relacionados ) : ?>
    <section class="single-relacionados" aria-labelledby="relacionados-titulo">
        <div class="container blog-container">
            <div class="single-relacionados__header">
                <h2 id="relacionados-titulo" class="section__title"><?php esc_html_e( 'Continue a ler', 'contabilidade-pro' ); ?></h2>
                <a class="single-relacionados__todos" href="<?php echo esc_url( cp_blog_url() ); ?>"><?php esc_html_e( 'Todos os artigos →', 'contabilidade-pro' ); ?></a>
            </div>
            <div class="blog-grid">
                <?php
                global $post;
                foreach ( $cp_relacionados as $post ) :
                    setup_postdata( $post );
                    get_template_part( 'template-parts/blog-card', null, [ 'titulo_tag' => 'h3' ] );
                endforeach;
                wp_reset_postdata();
                ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>
