<?php
/**
 * B ON R — thème WordPress reconstruit depuis le design V9.
 * Le visuel est conservé à l'identique ; le contenu est éditable depuis l'admin WP.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BONR_VERSION', '2.1.4' );
define( 'BONR_URI', get_template_directory_uri() );
define( 'BONR_PATH', get_template_directory() );

require_once BONR_PATH . '/inc/catalog.php';
require_once BONR_PATH . '/inc/depot-pdf.php';
require_once BONR_PATH . '/inc/performance.php';
require_once BONR_PATH . '/inc/updater.php';
require_once BONR_PATH . '/inc/customizer.php';
require_once BONR_PATH . '/inc/home-sections.php';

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
        array( 'Le Journal', 'journal', array() ),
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

/**
 * Image d'illustration d'un article : image à la une, sinon la première image
 * du contenu, sinon un visuel du thème pour que les cartes restent homogènes.
 */
function bonr_post_image( $post_id = 0, $size = 'large' ) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if ( $post_id && has_post_thumbnail( $post_id ) ) {
        $url = get_the_post_thumbnail_url( $post_id, $size );
        if ( $url ) return $url;
    }
    $content = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
    if ( $content && preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
        return $m[1];
    }
    return BONR_URI . '/assets/img/studio.png';
}

/** Temps de lecture arrondi, sur la base de 200 mots par minute. */
function bonr_reading_time( $post_id = 0 ) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    $text    = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
    $words   = max( 1, str_word_count( $text ) );
    return max( 1, (int) round( $words / 200 ) );
}

/** Nom de la première catégorie d'un article, ou « Le Journal » à défaut. */
function bonr_first_category( $post_id = 0 ) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    $cats    = get_the_category( $post_id );
    if ( $cats ) {
        foreach ( $cats as $cat ) {
            if ( 'non-classe' !== $cat->slug && 'uncategorized' !== $cat->slug ) {
                return $cat->name;
            }
        }
        return $cats[0]->name;
    }
    return 'Le Journal';
}

/**
 * Lien panier permanent dans l'en-tête, avec le nombre d'articles.
 */
function bonr_cart_link() {
    $url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/panier/' );
    $count = ( function_exists( 'WC' ) && WC() && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
    echo '<a class="cart-link" href="' . esc_url( $url ) . '" aria-label="Voir le panier, ' . $count . ' article(s)" title="Voir le panier">';
    echo '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>';
    echo '<span class="cart-label">Panier</span><span class="cart-count">' . $count . '</span>';
    echo '</a>';
}

/**
 * La recherche publique couvre aussi les produits (magazines et boutique).
 * Les pages portent les séries podcast : elles sont déjà incluses via « page ».
 */
add_action( 'pre_get_posts', function ( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
        return;
    }
    $query->set( 'post_type', array( 'post', 'page', 'product' ) );
    $query->set( 'posts_per_page', 30 );
} );

/* -------------------------------------------------------------------------
 * Écrans de connexion WordPress : habillage aux couleurs du thème, sans plugin.
 * Le formulaire natif et ses contrôles de sécurité ne sont pas modifiés.
 * ---------------------------------------------------------------------- */

add_action( 'login_enqueue_scripts', function () {
    wp_enqueue_style( 'bonr-login', BONR_URI . '/assets/login.css', array(), BONR_VERSION );
} );

add_filter( 'login_headerurl', function () {
    return home_url( '/' );
} );

add_filter( 'login_headertext', function () {
    return 'B ON R — Retour au site';
} );

add_filter( 'login_headertitle', function () {
    return 'B ON R — Retour au site';
} );

add_filter( 'login_message', function ( $message ) {
    if ( is_user_logged_in() ) {
        return $message;
    }
    return '<p class="bonr-login-kicker">Espace de rédaction B ON R</p>' . $message;
} );


/* -------------------------------------------------------------------------
 * Durcissement : réduire les signatures visibles et les surfaces inutiles.
 * L'obfuscation n'est pas une protection : elle réduit seulement le bruit des
 * scans automatisés. Les vraies barrières restent MAJ, 2FA, WAF, sauvegardes.
 * ---------------------------------------------------------------------- */

// Métadonnées "generator" (WordPress, WooCommerce...) et RSD.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
add_filter( 'wp_headers', function ( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
} );

// XML-RPC désactivé : aucune appli mobile ni Jetpack sur ce site.
add_filter( 'xmlrpc_enabled', '__return_false' );

// Pas d'énumération des auteurs par archives ou REST public.
add_action( 'template_redirect', function () {
    if ( is_author() ) {
        wp_redirect( home_url( '/' ), 301 );
        exit;
    }
} );

// En-têtes complémentaires (X-Frame-Options et Referrer-Policy déjà posés par
// l'hébergeur ; HSTS doit être réglé côté serveur, pas dans le thème).
add_action( 'send_headers', function () {
    if ( is_admin() ) {
        return;
    }
    header( 'X-Content-Type-Options: nosniff' );
    header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self)' );
} );

/**
 * Remplace les numéros de version WordPress/WooCommerce dans les URL d'assets
 * par un jeton neutre, tout en gardant un cache-busting efficace.
 */
add_filter( 'style_loader_src', 'bonr_neutral_asset_version' );
add_filter( 'script_loader_src', 'bonr_neutral_asset_version' );
function bonr_neutral_asset_version( $src ) {
    if ( ! is_string( $src ) || strpos( $src, 'ver=' ) === false ) {
        return $src;
    }
    $versions = array( (string) get_bloginfo( 'version' ) );
    if ( class_exists( 'WooCommerce' ) ) {
        $versions[] = (string) WC()->version;
    }
    $parts = wp_parse_url( $src );
    if ( empty( $parts['query'] ) ) {
        return $src;
    }
    parse_str( $parts['query'], $args );
    if ( empty( $args['ver'] ) || ! in_array( (string) $args['ver'], $versions, true ) ) {
        return $src;
    }
    return add_query_arg( 'bv', BONR_VERSION, remove_query_arg( 'ver', $src ) );
}

add_filter( 'rest_authentication_errors', function ( $result ) {
    if ( ! empty( $result ) ) {
        return $result;
    }
    $route = '';
    if ( isset( $_GET['rest_route'] ) ) {
        $route = sanitize_text_field( wp_unslash( $_GET['rest_route'] ) );
    } elseif ( isset( $_SERVER['REQUEST_URI'] ) ) {
        $path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
        if ( is_string( $path ) && strpos( $path, '/wp-json/wp/v2/users' ) !== false ) {
            $route = '/wp/v2/users';
        }
    }
    if ( $route === '/wp/v2/users' || $route === '/wp/v2/users/' ) {
        return new WP_Error( 'rest_forbidden', 'Accès refusé.', array( 'status' => 401 ) );
    }
    return $result;
} );


/* -------------------------------------------------------------------------
 * URL de connexion personnalisée, sans plugin.
 * L'adresse publique devient /acces-redaction/. L'ancienne /wp-login.php
 * redirige vers elle ; le formulaire natif continue d'être traité par WordPress.
 * ---------------------------------------------------------------------- */

define( 'BONR_LOGIN_SLUG', 'acces-redaction' );

add_action( 'init', function () {
    add_rewrite_rule( '^' . BONR_LOGIN_SLUG . '/?$', 'index.php?bonr_login=1', 'top' );

    // Une seule réécriture après activation du thème.
    if ( get_option( 'bonr_login_rewrite_pending' ) ) {
        flush_rewrite_rules( false );
        delete_option( 'bonr_login_rewrite_pending' );
    }
} );

add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'bonr_login';
    return $vars;
} );

add_action( 'template_redirect', function () {
    if ( get_query_var( 'bonr_login' ) !== '1' ) {
        return;
    }
    require ABSPATH . 'wp-login.php';
    exit;
} );

add_filter( 'login_url', function ( $url, $redirect, $force_reauth ) {
    $custom = get_home_url( null, '/' . BONR_LOGIN_SLUG . '/', 'https' );
    if ( $redirect ) {
        $custom = add_query_arg( 'redirect_to', $redirect, $custom );
    }
    if ( $force_reauth ) {
        $custom = add_query_arg( 'force_reauth', '1', $custom );
    }
    return $custom;
}, 10, 3 );

add_filter( 'site_url', function ( $url, $path, $scheme, $blog_id ) {
    if ( ! is_string( $path ) || strpos( $path, 'wp-login.php' ) === false ) {
        return $url;
    }
    $custom = get_home_url( $blog_id, '/' . BONR_LOGIN_SLUG . '/', 'https' );
    $parts  = wp_parse_url( $path );
    if ( ! empty( $parts['query'] ) ) {
        parse_str( $parts['query'], $args );
        $custom = add_query_arg( $args, $custom );
    }
    return $custom;
}, 10, 4 );

add_action( 'login_init', function () {
    if ( empty( $_SERVER['REQUEST_URI'] ) || strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) === false ) {
        return;
    }
    $target = get_home_url( null, '/' . BONR_LOGIN_SLUG . '/', 'https' );
    if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
        parse_str( wp_unslash( $_SERVER['QUERY_STRING'] ), $args );
        $target = add_query_arg( $args, $target );
    }
    wp_safe_redirect( $target, 302 );
    exit;
} );
