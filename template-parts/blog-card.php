<?php
/**
 * Cartão de artigo (lista do blog, arquivos e relacionados). Usar dentro do Loop.
 * $args['titulo_tag'] = 'h2' (omissão) ou 'h3'.
 */
$cp_titulo_tag = ( isset( $args['titulo_tag'] ) && 'h3' === $args['titulo_tag'] ) ? 'h3' : 'h2';
$cp_categoria  = cp_blog_categoria();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card' ); ?>>
    <a class="post-card__thumb<?php echo has_post_thumbnail() ? '' : ' post-card__thumb--vazio'; ?>" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
        <?php if ( has_post_thumbnail() ) : ?>
            <?php the_post_thumbnail( 'medium_large', [ 'loading' => 'lazy', 'alt' => '' ] ); ?>
        <?php else : ?>
            <span class="post-card__monograma">EN</span>
        <?php endif; ?>
    </a>
    <div class="post-card__body">
        <?php if ( $cp_categoria ) : ?>
            <span class="post-card__eyebrow"><?php echo esc_html( $cp_categoria->name ); ?></span>
        <?php endif; ?>
        <<?php echo $cp_titulo_tag; ?> class="post-card__title">
            <a class="post-card__link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </<?php echo $cp_titulo_tag; ?>>
        <p class="post-card__excerpt"><?php echo esc_html( cp_blog_resumo() ); ?></p>
        <div class="post-card__meta">
            <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( cp_blog_data() ); ?></time>
            <span aria-hidden="true">·</span>
            <span><?php echo esc_html( cp_blog_texto_leitura() ); ?></span>
        </div>
    </div>
</article>
