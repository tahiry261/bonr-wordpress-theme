<?php
/**
 * Article — design validé le 8 décembre 2026.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

while ( have_posts() ) : the_post();

$cat   = bonr_first_category();
$has_h = has_post_thumbnail();
$url   = get_permalink();
$title = get_the_title();
$stand = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 34 );
?>
<div class="art-head">
    <div class="jrn-crumbs">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Accueil</a> ·
        <a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>">Le Journal</a> ·
        <?php echo esc_html( $cat ); ?>
    </div>
    <div class="jrn-kicker"><?php echo esc_html( $cat ); ?></div>
    <h1 class="jrn-title"><?php the_title(); ?></h1>
    <?php if ( $stand ) : ?>
        <p class="jrn-standfirst"><?php echo esc_html( $stand ); ?></p>
    <?php endif; ?>
    <div class="jrn-byline">
        <b><?php the_author(); ?></b><span>·</span><?php echo esc_html( get_the_date() ); ?><span>·</span><?php echo (int) bonr_reading_time(); ?> min de lecture
    </div>
</div>

<?php if ( $has_h ) : ?>
<figure class="jrn-hero">
    <?php echo get_the_post_thumbnail( get_the_ID(), 'large', array( 'loading' => 'eager' ) ); ?>
</figure>
<?php endif; ?>

<div class="wrap">
    <article class="jrn-body">
        <?php the_content(); ?>
    </article>

    <div class="jrn-share">
        <span>Partager</span>
        <a href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ) ); ?>" target="_blank" rel="noopener">X</a>
        <a href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ) ); ?>" target="_blank" rel="noopener">LinkedIn</a>
        <a href="<?php echo esc_url( 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ) ); ?>" target="_blank" rel="noopener">WhatsApp</a>
        <a href="<?php echo esc_url( 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $url ) ); ?>">Email</a>
    </div>

    <?php
    $cats_id = wp_get_post_categories( get_the_ID() );
    $rel     = new WP_Query( array(
        'post_type'           => 'post',
        'posts_per_page'      => 3,
        'post__not_in'        => array( get_the_ID() ),
        'ignore_sticky_posts' => true,
        'category__in'        => $cats_id,
    ) );
    if ( $rel->have_posts() ) :
    ?>
    <section class="jrn-related">
        <h2>À lire aussi</h2>
        <div class="jrn-related-grid">
            <?php while ( $rel->have_posts() ) : $rel->the_post(); ?>
                <a href="<?php the_permalink(); ?>">
                    <img src="<?php echo esc_url( bonr_post_image() ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy" />
                    <div>
                        <small><?php echo esc_html( bonr_first_category() ); ?></small>
                        <h3><?php the_title(); ?></h3>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>
    </section>
    <?php wp_reset_postdata(); endif; ?>
</div>
<?php
endwhile;
get_footer();
