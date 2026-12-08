<?php
/**
 * Template des pages V9. Le contenu de chaque page est éditable depuis l'admin WP.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();
while ( have_posts() ) : the_post();
    the_content();
endwhile;
get_footer();
