<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
while ( have_posts() ) : the_post();
?>
<section class="hero"><div><h1><?php the_title(); ?></h1></div></section>
<main class="wrap"><article><?php the_content(); ?></article></main>
<?php endwhile;
get_footer();
