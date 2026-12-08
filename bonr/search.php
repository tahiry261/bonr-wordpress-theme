<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>
<section class="hero"><div><h1>Recherche</h1><p><?php echo esc_html( get_search_query() ); ?></p></div></section>
<main class="wrap">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
  <article class="tile"><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php the_excerpt(); ?></article>
<?php else : ?><p>Aucun résultat.</p><?php endif; ?>
</main>
<?php get_footer();
