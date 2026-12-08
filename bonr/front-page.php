<?php
/**
 * Page d'accueil V9.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();
while ( have_posts() ) : the_post();
    the_content();
endwhile;
get_footer();
