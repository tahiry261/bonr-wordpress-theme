<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>
<section class="hero"><div><h1>Page introuvable</h1></div></section>
<main class="wrap"><p>Cette page est introuvable. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l’accueil</a>.</p></main>
<?php get_footer();
