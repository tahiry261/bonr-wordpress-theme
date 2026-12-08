<?php
/**
 * Fallback : même habillage V9 pour les archives, recherches et 404.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();
?>
<section class="hero"><div><h1><?php echo esc_html( is_search() ? 'Recherche' : ( is_404() ? 'Page introuvable' : ( is_home() ? 'Actualités' : 'B ON R' ) ) ); ?></h1></div></section>
<main class="wrap">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
  <article class="tile"><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php the_excerpt(); ?></article>
<?php endwhile; else : ?>
  <p>Cette page est introuvable. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l’accueil</a>.</p>
<?php endif; ?>
</main>
<?php
get_footer();
