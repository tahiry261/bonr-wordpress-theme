<?php
/**
 * Boutique WooCommerce dans l'habillage V9.
 *
 * La page boutique (archive produit) contient le catalogue V9 restauré
 * (titres + prix Axala) : on affiche son contenu éditable en priorité.
 * Les pages produit, panier et compte utilisent le moteur WooCommerce.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

if ( is_shop() ) :
    $shop_id = (int) wc_get_page_id( 'shop' );
    $shop    = $shop_id > 0 ? get_post( $shop_id ) : null;
    if ( $shop && '' !== trim( (string) $shop->post_content ) ) {
        echo apply_filters( 'the_content', $shop->post_content );
    } else {
        ?>
        <section class="hero"><div><h1>La boutique numérique</h1></div></section>
        <main class="wrap"><?php woocommerce_content(); ?></main>
        <?php
    }
else :
    ?>
    <section class="hero"><div><h1><?php the_title(); ?></h1></div></section>
    <main class="wrap"><?php woocommerce_content(); ?></main>
    <?php
endif;

get_footer();
