<?php
/**
 * Performance : ne charger WooCommerce que là où il sert.
 *
 * Sur les pages éditoriales (accueil, magazines, club, galerie, podcasts…),
 * aucune règle CSS WooCommerce ne s'applique : les seules classes présentes
 * viennent de wc_price() et ne sont pas stylées par la feuille WooCommerce.
 * On garde jQuery, jquery-migrate, sourcebuster et l'attribution de commande,
 * afin de ne modifier aucun comportement métier.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function bonr_contexte_woo() {
    if ( ! class_exists( 'WooCommerce' ) ) return false;
    return is_woocommerce()
        || is_shop()
        || is_product()
        || is_product_taxonomy()
        || is_cart()
        || is_checkout()
        || is_account_page();
}

add_action( 'wp_enqueue_scripts', function () {
    if ( bonr_contexte_woo() ) return;

    $styles = array(
        'woocommerce-layout',
        'woocommerce-smallscreen',
        'woocommerce-general',
        'woocommerce-inline',
        'wc-blocks-style',
        'wc-blocks-editor-style',
    );
    foreach ( $styles as $handle ) {
        wp_dequeue_style( $handle );
    }

    $scripts = array(
        'woocommerce',
        'wc-add-to-cart',
        'wc-cart-fragments',
        'wc-add-to-cart-variation',
        'wc-single-product',
        'jquery-blockui',
        'js-cookie',
    );
    foreach ( $scripts as $handle ) {
        wp_dequeue_script( $handle );
    }
}, 99 );
