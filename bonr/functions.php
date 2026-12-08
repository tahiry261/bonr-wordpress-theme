<?php
/**
 * B ON R — thème WordPress reconstruit depuis le design V9.
 * Le visuel est conservé à l'identique ; le contenu est éditable depuis l'admin WP.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BONR_VERSION', '1.6.1' );
define( 'BONR_URI', get_template_directory_uri() );
define( 'BONR_PATH', get_template_directory() );

require_once BONR_PATH . '/inc/catalog.php';
require_once BONR_PATH . '/inc/performance.php';
require_once BONR_PATH . '/inc/updater.php';

add_action( 'after_setup_theme', function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
    load_theme_textdomain( 'bonr', BONR_PATH . '/languages' );

    register_nav_menus( array(
        'primary' => __( 'Navigation principale', 'bonr' ),
    ) );
} );

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'bonr-v9', BONR_URI . '/assets/style.css', array(), BONR_VERSION );
    wp_enqueue_script( 'bonr-catalog', BONR_URI . '/assets/catalog.js', array(), BONR_VERSION, true );
    wp_enqueue_script( 'bonr-app', BONR_URI . '/assets/app.js', array( 'bonr-catalog' ), BONR_VERSION, true );

    // Fournit les permaliens WordPress au script V9 sans modifier son comportement.
    $map = bonr_page_map();
    wp_localize_script( 'bonr-app', 'BONR', array(
        'home'  => home_url( '/' ),
        'pages' => $map,
    ) );
} );

/**
 * Slug V9 => permalien WordPress réel.
 * Les 33 pages sont créées avec ces exacts slugs, donc la correspondance est directe.
 */
function bonr_page_map() {
    $slugs = array(
        'index','podcasts','presse','archives','tv','audience','club','boutique','galerie',
        'dossiers-caches','mysteres-art','mysteres-histoire','icones','incroyable-mais-vrai',
        'histoires-fantastiques','secrets-legendes-monde','destins-extraordinaires',
        'mag-artistes','mag-arts-magazine','mag-carnets-de-voyage','mag-enquetes-criminelles',
        'mag-food','mag-histoires-criminelles','mag-histoires-fantastiques',
        'mag-histoires-terrifiantes','mag-incroyable-mais-vrai','mag-les-mysteres-de-lhistoire',
        'mag-panorama-des-sports','mag-panorama','mag-retro','mag-rockstar','mag-vices',
        'mag-vivadeco',
    );
    $map = array();
    foreach ( $slugs as $slug ) {
        $map[ $slug ] = home_url( '/' . $slug . '/' );
    }
    // La page d'accueil est servie sur /, pas sur /index/.
    $map['index'] = home_url( '/' );
    return $map;
}

/**
 * Classe de corps d'origine de chaque page V9, conservée pour que le CSS V9
 * s'applique exactement comme dans la maquette.
 */
function bonr_body_class( $classes ) {
    $slug = bonr_current_slug();
    $v9 = array(
        'index'      => 'homepage',
        'archives'   => 'mag-catalog',
        'boutique'   => 'mag-catalog',
        'presse'     => 'mag-catalog',
        'audience'   => 'sales',
        'club'       => 'sales club-page',
        'galerie'    => 'gallery-page',
    );
    if ( strpos( $slug, 'mag-' ) === 0 ) {
        $classes[] = 'mag-detail';
    } elseif ( isset( $v9[ $slug ] ) ) {
        foreach ( explode( ' ', $v9[ $slug ] ) as $c ) $classes[] = $c;
    }
    return $classes;
}
add_filter( 'body_class', 'bonr_body_class' );

function bonr_current_slug() {
    if ( is_front_page() ) return 'index';
    $id = get_queried_object_id();
    if ( $id ) {
        $post = get_post( $id );
        if ( $post && isset( $post->post_name ) ) return $post->post_name;
    }
    return '';
}


/**
 * Visuels fournis par le client le 30 novembre 2026.
 * Le portrait officiel remplace l'illustration de la maquette.
 */
define( 'BONR_CLIENT_PORTRAIT', content_url( '/uploads/2026/12/frederic-benoit-portrait-officiel.png' ) );
define( 'BONR_CLIENT_HOME_REFERENCE', content_url( '/uploads/2026/12/bonr-reference-accueil-client.png' ) );
define( 'BONR_CLIENT_COVERS', content_url( '/uploads/2026/12/bonr-couvertures-vraies.jpg' ) );

/** Retourne l'URL V9 convertie en permalien WordPress. */
function bonr_url( $slug, $anchor = '' ) {
    $map = bonr_page_map();
    $url = isset( $map[ $slug ] ) ? $map[ $slug ] : home_url( '/' . $slug . '/' );
    return $url . ( $anchor ? '#' . ltrim( $anchor, '#' ) : '' );
}

/** Rend la navigation V9 avec les vrais liens WordPress. */
function bonr_nav() {
    $items = array(
        array( 'Podcasts', '', array(
            array( 'Toutes les séries', 'podcasts', '' ),
        ) ),
        array( 'Presse', '', array(
            array( 'Nos magazines', 'presse', '' ),
            array( 'Nos anciens numéros', 'archives', '' ),
        ) ),
        array( 'B TV', 'tv', array() ),
        array( 'Audience & Partenariats', 'sales-menu', array(
            array( 'Audio', 'audience', 'audio' ),
            array( 'Podcast de marque', 'audience', 'marque' ),
            array( 'Presse', 'audience', 'presse' ),
            array( 'Pack multicanal', 'audience', 'multicanal' ),
        ) ),
        array( 'Le Club', 'club', array() ),
        array( 'La boutique', 'boutique', array() ),
        array( 'La galerie d’art', 'galerie', array() ),
    );
    echo '<nav>';
    $current = '';
    if ( is_page() ) {
        $current = (string) get_post_field( 'post_name', get_the_ID() );
        // Les pages magazine (mag-arts-magazine…) appartiennent à la rubrique Presse.
        if ( strpos( $current, 'mag-' ) === 0 ) {
            $current = 'presse';
        }
    } elseif ( function_exists( 'is_shop' ) && ( is_shop() || is_product() || is_product_category() || is_product_tag() ) ) {
        $current = 'boutique';
    } elseif ( is_home() ) {
        $current = 'journal';
    }
    foreach ( $items as $item ) {
        list( $label, $slug, $children ) = $item;
        // Une entree est « courante » si la page affichee est son slug ou celui d'un enfant.
        $slugs = array( $slug );
        foreach ( $children as $child ) {
            $slugs[] = $child[1];
        }
        $is_current = in_array( $current, $slugs, true ) ? ' nav-current' : '';
        if ( $children ) {
            $class = ( $slug === 'sales-menu' ) ? 'sales-menu' : '';
            $class = trim( $class . $is_current );
            echo '<details' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '><summary>' . esc_html( $label ) . '</summary>';
            foreach ( $children as $child ) {
                echo '<a href="' . esc_url( bonr_url( $child[1], $child[2] ) ) . '">' . esc_html( $child[0] ) . '</a>';
            }
            echo '</details>';
        } else {
            $cls = trim( $is_current );
            echo '<a' . ( $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . ' href="' . esc_url( bonr_url( $slug ) ) . '">' . esc_html( $label ) . '</a>';
        }
    }
    echo '</nav>';
}

/**
 * Garder les ancres V9 (#audio, #marque, etc.) fonctionnelles dans le contenu.
 * Les pages sont enregistrées avec ces ID dans leurs blocs HTML.
 */

// Pas de Google Fonts : le design V9 utilise Arial, déjà présent partout.

/**
 * Version du thème visible dans la barre d'administration,
 * pour savoir d'un coup d'œil quelle version est en ligne.
 */
add_action( 'admin_bar_menu', function ( $bar ) {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $bar->add_node( array(
        'id'    => 'bonr-version',
        'title' => 'B ON R ' . BONR_VERSION,
        'href'  => admin_url( 'themes.php' ),
        'meta'  => array( 'title' => 'Version du thème B ON R' ),
    ) );
}, 100 );
