<?php
/**
 * Le Journal — liste des articles (design validé le 8 décembre 2026).
 * La première actualité de la page 1 occupe la « une », les suivantes
 * s'affichent en grille de trois colonnes.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$paged    = max( 1, (int) get_query_var( 'paged' ) );
$is_first = ( 1 === $paged );
$index    = 0;
$grid     = false;

$cats = get_categories( array( 'hide_empty' => true ) );
?>
<section class="jrn-head">
    <small>Le Journal</small>
    <h1><?php echo is_category() ? esc_html( single_cat_title( '', false ) ) : 'Enquêtes, coulisses et grands entretiens'; ?></h1>
    <p><?php echo is_category() ? 'Les articles du Journal classés dans cette rubrique.' : 'Les articles de fond signés par les rédactions de B ON R, à lire librement.'; ?></p>
</section>

<div class="wrap">
    <?php if ( $cats ) : ?>
    <div class="jrn-filters">
        <a class="<?php echo is_category() ? '' : 'on'; ?>" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>">Tout</a>
        <?php foreach ( $cats as $cat ) : ?>
            <a class="<?php echo is_category( $cat->term_id ) ? 'on' : ''; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ( have_posts() ) : ?>
        <?php while ( have_posts() ) : the_post(); $index++; ?>
            <?php if ( $is_first && 1 === $index ) : ?>
                <a class="jrn-une" href="<?php the_permalink(); ?>">
                    <img src="<?php echo esc_url( bonr_post_image() ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="eager" />
                    <div>
                        <small><?php echo esc_html( bonr_first_category() ); ?> · à la une</small>
                        <h2><?php the_title(); ?></h2>
                        <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 32 ) ); ?></p>
                        <span class="jrn-meta"><?php echo esc_html( get_the_date() ); ?> · <?php echo (int) bonr_reading_time(); ?> min de lecture</span>
                    </div>
                </a>
            <?php else : ?>
                <?php if ( ! $grid ) { echo '<div class="jrn-grid">'; $grid = true; } ?>
                <a class="jrn-card" href="<?php the_permalink(); ?>">
                    <img src="<?php echo esc_url( bonr_post_image() ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy" />
                    <div>
                        <small><?php echo esc_html( bonr_first_category() ); ?></small>
                        <h3><?php the_title(); ?></h3>
                        <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
                        <span class="jrn-meta"><?php echo esc_html( get_the_date() ); ?> · <?php echo (int) bonr_reading_time(); ?> min</span>
                    </div>
                </a>
            <?php endif; ?>
        <?php endwhile; ?>
        <?php if ( $grid ) echo '</div>'; ?>

        <div class="jrn-pager">
            <?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => '←', 'next_text' => '→' ) ); ?>
        </div>
    <?php else : ?>
        <p>Aucun article pour le moment.</p>
    <?php endif; ?>
</div>
<?php
get_footer();
