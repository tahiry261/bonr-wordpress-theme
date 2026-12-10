<?php
/**
 * Catalogue éditorial — liens entre les pages magazines et WooCommerce.
 *
 * Principe : une catégorie de produits par magazine. Les pages magazine ne
 * contiennent plus de listes figées : elles appellent un shortcode qui lit la
 * catégorie correspondante. Ajouter un numéro = créer un produit, la page se
 * met à jour seule.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* -------------------------------------------------------------------------
 * 1. Colonne latérale éditable (widgets)
 * ---------------------------------------------------------------------- */

add_action( 'widgets_init', function () {
    register_sidebar( array(
        'name'          => __( 'Colonne latérale — média à la une', 'bonr' ),
        'id'            => 'bonr-rail-highlight',
        'description'   => __( 'Cartes « média à la une ». Ajoutez-en autant que vous voulez : elles s’empilent dans la colonne de droite.', 'bonr' ),
        'before_widget' => '<section id="%1$s" class="featured rail-widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<span class="eyebrow">',
        'after_title'   => '</span>',
    ) );

    register_sidebar( array(
        'name'          => __( 'Colonne latérale — compléments', 'bonr' ),
        'id'            => 'bonr-rail-extra',
        'description'   => __( 'Cartes secondaires sous le média à la une : activités, galerie, promotion…', 'bonr' ),
        'before_widget' => '<section id="%1$s" class="sidead rail-widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3>',
        'after_title'   => '</h3>',
    ) );
} );

/* -------------------------------------------------------------------------
 * 2. Couverture d'une catégorie magazine
 * ---------------------------------------------------------------------- */

/** Nom de fichier de secours (images de la maquette) par slug de catégorie. */
function bonr_cover_fallback( $slug ) {
    $map = array(
        'arts-magazine'            => 'Arts_Magazine.png',
        'artistes'                 => 'Artistes.png',
        'carnets-de-voyage'        => 'Carnets_de_voyage.png',
        'enquetes-criminelles'     => 'Enquetes_criminelles.png',
        'food'                     => 'Food.png',
        'histoires-criminelles'    => 'Histoires_criminelles.png',
        'histoires-fantastiques'   => 'Histoires_fantastiques.png',
        'histoires-terrifiantes'   => 'Histoires_terrifiantes.png',
        'incroyable-mais-vrai'     => 'Incroyable_mais_vrai.png',
        'les-mysteres-de-lhistoire'=> 'Mysteres_de_l_Histoire.png',
        'panorama'                 => 'Panorama.png',
        'panorama-des-sports'      => 'Panorama_des_sports.png',
        'retro'                    => 'Retro.png',
        'rockstar'                 => 'Rockstar.png',
        'vices'                    => 'Vices.png',
        'vivadeco'                 => 'VivaDeco.png',
    );
    if ( ! isset( $map[ $slug ] ) ) return '';
    return BONR_URI . '/assets/img/presse/' . $map[ $slug ];
}

/**
 * Image d'une catégorie : dernier produit publié, sinon image de la maquette.
 */
function bonr_cat_cover( $term ) {
    $q = new WP_Query( array(
        'post_type'      => 'product',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array( array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $term->term_id,
        ) ),
    ) );
    if ( $q->posts ) {
        $url = get_the_post_thumbnail_url( $q->posts[0], 'medium' );
        if ( $url ) return $url;
    }
    return bonr_cover_fallback( $term->slug );
}

/* -------------------------------------------------------------------------
 * 3. Shortcodes
 * ---------------------------------------------------------------------- */

/**
 * [bonr_magasins] — grille des magazines, alimentée par les catégories produits.
 */
function bonr_magasins_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'lien' => 'page' ), $atts );
    $terms = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => 0,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ) );
    if ( is_wp_error( $terms ) || ! $terms ) return '';

    $out = '<div class="home-mag-grid">';
    foreach ( $terms as $term ) {
        if ( 'uncategorized' === $term->slug ) continue;
        // La grille d'accueil suit le design V9 : seuls les magazines qui ont une
        // page éditoriale (mag-<slug>) y figurent. Une catégorie créée pour
        // préserver d'anciens produits reste consultable en boutique sans
        // s'inviter sur la page d'accueil.
        $page = get_page_by_path( 'mag-' . $term->slug );
        if ( ! $page ) continue;
        $img = bonr_cat_cover( $term );
        // Par défaut on renvoie vers la page éditoriale du magazine, qui liste
        // les numéros et abonnements de la catégorie.
        $url  = get_permalink( $page );
        if ( 'categorie' === $atts['lien'] ) {
            $url = get_term_link( $term );
        }
        $out .= '<a href="' . esc_url( $url ) . '">';
        if ( $img ) {
            $out .= '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $term->name ) . '" loading="lazy" />';
        }
        $out .= '<h3>' . esc_html( $term->name ) . '</h3></a>';
    }
    return $out . '</div>';
}
add_shortcode( 'bonr_magasins', 'bonr_magasins_shortcode' );

/**
 * [bonr_magazine_produits slug="carnets-de-voyage"] — numéros et abonnements.
 * Sans attribut, le slug est déduit de la page courante (mag-carnets-de-voyage).
 */
function bonr_magazine_produits_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'slug' => '', 'limite' => -1 ), $atts );
    $slug = $atts['slug'];
    if ( ! $slug ) {
        $current = get_post_field( 'post_name', get_the_ID() );
        $slug = preg_replace( '/^mag-/', '', (string) $current );
    }
    $term = get_term_by( 'slug', $slug, 'product_cat' );
    if ( ! $term ) return '';

    $q = new WP_Query( array(
        'post_type'      => 'product',
        'posts_per_page' => (int) $atts['limite'],
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array( array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $term->term_id,
        ) ),
    ) );

    if ( ! $q->have_posts() ) {
        return '<p class="note">Les numéros de ce magazine seront disponibles prochainement.</p>';
    }

    $out  = '<div class="mag-products-grid" id="numeros">';
    while ( $q->have_posts() ) {
        $q->the_post();
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
        $price   = $product ? $product->get_price_html() : '';
        $out .= '<a class="mag-product" href="' . esc_url( get_permalink() ) . '">';
        if ( has_post_thumbnail() ) {
            $out .= get_the_post_thumbnail( null, 'medium', array( 'loading' => 'lazy' ) );
        }
        $out .= '<h3>' . esc_html( get_the_title() ) . '</h3>';
        if ( $price ) $out .= '<span class="price">' . wp_kses_post( $price ) . '</span>';
        $out .= '<span class="mag-cta">' . esc_html( bonr_cta_catalogue( get_the_ID() ) ) . '</span>';
        $out .= '</a>';
    }
    wp_reset_postdata();
    return $out . '</div>';
}
add_shortcode( 'bonr_magazine_produits', 'bonr_magazine_produits_shortcode' );

/**
 * [bonr_produits limite="24" cat=""] — tous les numéros, avec pagination.
 * Sert la page « La boutique » : l'ensemble du catalogue, tous magazines confondus.
 */
function bonr_produits_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'limite' => 24, 'cat' => '' ), $atts );
    $paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => (int) $atts['limite'],
        'paged'          => $paged,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    if ( $atts['cat'] ) {
        $args['tax_query'] = array( array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => sanitize_title( $atts['cat'] ),
        ) );
    }
    $q = new WP_Query( $args );
    if ( ! $q->have_posts() ) return '<p class="note">Le catalogue sera disponible prochainement.</p>';

    $out = '<div class="mag-products-grid">';
    while ( $q->have_posts() ) {
        $q->the_post();
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
        $out .= '<a class="mag-product" href="' . esc_url( get_permalink() ) . '">';
        if ( has_post_thumbnail() ) $out .= get_the_post_thumbnail( null, 'medium', array( 'loading' => 'lazy' ) );
        $out .= '<h3>' . esc_html( get_the_title() ) . '</h3>';
        if ( $product ) $out .= '<span class="price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
        $out .= '<span class="mag-cta">' . esc_html( bonr_cta_catalogue( get_the_ID() ) ) . '</span>';
        $out .= '</a>';
    }
    $out .= '</div>';

    $total = (int) $q->max_num_pages;
    if ( $total > 1 ) {
        $out .= '<div class="mag-pagination">';
        $out .= paginate_links( array(
            'total'   => $total,
            'current' => $paged,
            'format'  => '?paged=%#%',
            'prev_text' => '← Précédent',
            'next_text' => 'Suivant →',
        ) );
        $out .= '</div>';
    }
    wp_reset_postdata();
    return $out;
}
add_shortcode( 'bonr_produits', 'bonr_produits_shortcode' );

/**
 * [bonr_archives magazine="carnets-de-voyage"] — anciens numéros.
 * Sans attribut, le paramètre d'URL ?magazine=… est utilisé.
 * Sur /archives/?magazine=carnets-de-voyage on n'affiche que ce magazine.
 */
function bonr_archives_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'magazine' => '' ), $atts );
    $slug = $atts['magazine'];
    if ( ! $slug && isset( $_GET['magazine'] ) ) {
        $slug = sanitize_title( wp_unslash( $_GET['magazine'] ) );
    }

    if ( $slug ) {
        $one = get_term_by( 'slug', $slug, 'product_cat' );
        $terms = $one ? array( $one ) : array();
    } else {
        $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'orderby' => 'name' ) );
    }
    if ( is_wp_error( $terms ) || ! $terms ) return '<p class="note">Aucun ancien numéro disponible pour le moment.</p>';

    $out = '';
    if ( $slug ) {
        $out .= '<p class="note"><a href="' . esc_url( get_permalink() ) . '">← Voir tous les magazines</a></p>';
    }
    foreach ( $terms as $term ) {
        $q = new WP_Query( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'tax_query'      => array(
                'relation' => 'AND',
                array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term->term_id ),
                array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => 'ancien-numero' ),
            ),
        ) );
        if ( ! $q->have_posts() ) continue;
        $out .= '<h2>' . esc_html( $term->name ) . '</h2><div class="mag-products-grid">';
        while ( $q->have_posts() ) {
            $q->the_post();
            $product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
            $out .= '<a class="mag-product" href="' . esc_url( get_permalink() ) . '">';
            if ( has_post_thumbnail() ) $out .= get_the_post_thumbnail( null, 'medium', array( 'loading' => 'lazy' ) );
            $out .= '<h3>' . esc_html( get_the_title() ) . '</h3>';
            if ( $product ) $out .= '<span class="price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
            $out .= '<span class="mag-cta">' . esc_html( bonr_cta_catalogue( get_the_ID() ) ) . '</span>';
            $out .= '</a>';
        }
        wp_reset_postdata();
        $out .= '</div>';
    }
    return $out ? $out : '<p class="note">Aucun ancien numéro disponible pour le moment.</p>';
}
add_shortcode( 'bonr_archives', 'bonr_archives_shortcode' );

/* -------------------------------------------------------------------------
 * 4. Filtre « anciens numéros » sur une catégorie
 *    /categorie-produit/arts-magazine/?anciens=1
 * ---------------------------------------------------------------------- */

add_action( 'pre_get_posts', function ( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) return;
    if ( ! isset( $_GET['anciens'] ) ) return;
    if ( ! $query->is_tax( 'product_cat' ) && ! $query->is_post_type_archive( 'product' ) ) return;

    $tax_query   = (array) $query->get( 'tax_query' );
    $tax_query[] = array(
        'taxonomy' => 'product_tag',
        'field'    => 'slug',
        'terms'    => 'ancien-numero',
    );
    $query->set( 'tax_query', $tax_query );
} );

/* -------------------------------------------------------------------------
 * 5. Motifs Gutenberg fournis au client
 * ---------------------------------------------------------------------- */

add_action( 'init', function () {
    if ( ! function_exists( 'register_block_pattern_category' ) ) return;
    register_block_pattern_category( 'bonr', array( 'label' => 'B ON R' ) );

    register_block_pattern( 'bonr/carte-media', array(
        'title'      => 'Carte « média à la une »',
        'categories' => array( 'bonr' ),
        'content'    => '<!-- wp:image {"sizeSlug":"medium","className":"book-mockup"} --><figure class="wp-block-image size-medium book-mockup"><img alt=""/></figure><!-- /wp:image -->'
                      . '<!-- wp:paragraph --><p><strong>Titre du média</strong></p><!-- /wp:paragraph -->'
                      . '<!-- wp:paragraph --><p>Découvrez le numéro →</p><!-- /wp:paragraph -->',
    ) );

    register_block_pattern( 'bonr/tuiles-accueil', array(
        'title'      => 'Quatre tuiles d’accueil',
        'categories' => array( 'bonr' ),
        'content'    => '<!-- wp:columns --><div class="wp-block-columns">'
                      . '<!-- wp:column --><div class="wp-block-column"><!-- wp:image --><figure class="wp-block-image"><img alt=""/></figure><!-- /wp:image --><!-- wp:heading {"level":3} --><h3>Podcasts</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Plus de 200 épisodes</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
                      . '<!-- wp:column --><div class="wp-block-column"><!-- wp:image --><figure class="wp-block-image"><img alt=""/></figure><!-- /wp:image --><!-- wp:heading {"level":3} --><h3>Presse écrite</h3><!-- /wp:heading --><!-- wp:paragraph --><p>16 magazines en kiosque</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
                      . '<!-- wp:column --><div class="wp-block-column"><!-- wp:image --><figure class="wp-block-image"><img alt=""/></figure><!-- /wp:image --><!-- wp:heading {"level":3} --><h3>Audience</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Contacts par mois</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
                      . '<!-- wp:column --><div class="wp-block-column"><!-- wp:image --><figure class="wp-block-image"><img alt=""/></figure><!-- /wp:image --><!-- wp:heading {"level":3} --><h3>Partenariats</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Marques et annonceurs</p><!-- /wp:paragraph --></div><!-- /wp:column -->'
                      . '</div><!-- /wp:columns -->',
    ) );
} );

/* -------------------------------------------------------------------------
 * 6. Bouton « Acheter le numéro numérique » : vers le dernier numéro
 *
 * Le numéro le plus récent est déduit du numéro le plus élevé dans le titre
 * des produits de la catégorie. Dès qu'un nouveau numéro est créé dans
 * WooCommerce, le bouton pointe dessus sans toucher à la page.
 * ---------------------------------------------------------------------- */

/** Numéro d'un produit, ou 0 s'il n'est pas identifiable. */
function bonr_numero_du_produit( $title ) {
    if ( preg_match( '/abonnement|int[eé]gral|offre\s+digital|\b1\s*an\b|\b2\s*ans\b|6\s*num[eé]ros/ui', $title ) ) {
        return 0;
    }
    $nums = array();
    if ( preg_match_all( '/(?:n\s*[\x{00B0}\x{00BA}o]|#)\s*(\d{1,3})/ui', $title, $m ) ) {
        $nums = array_map( 'intval', $m[1] );
    }
    if ( ! $nums && preg_match_all( '/\b(\d{2,3})\b/u', $title, $m2 ) ) {
        $nums = array_map( 'intval', $m2[1] );
    }
    return $nums ? max( $nums ) : 0;
}

/** ID du produit correspondant au dernier numéro d'une catégorie. */
function bonr_dernier_numero_id( $cat_slug ) {
    $term = get_term_by( 'slug', $cat_slug, 'product_cat' );
    if ( ! $term ) return 0;

    $q = new WP_Query( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'tax_query'      => array( array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $term->term_id,
        ) ),
    ) );
    if ( ! $q->posts ) return 0;

    $best_id = 0;
    $best_num = -1;
    $best_date = 0;
    foreach ( $q->posts as $pid ) {
        $num = bonr_numero_du_produit( get_the_title( $pid ) );
        if ( $num <= 0 ) continue;
        $date = (int) get_post_time( 'U', true, $pid );
        if ( $num > $best_num || ( $num === $best_num && $date > $best_date ) ) {
            $best_num  = $num;
            $best_date = $date;
            $best_id   = $pid;
        }
    }
    return $best_id ? $best_id : (int) $q->posts[0];
}

/** URL du dernier numéro, ou de la boutique si la catégorie est vide. */
function bonr_dernier_numero_url( $cat_slug ) {
    $id = bonr_dernier_numero_id( $cat_slug );
    return $id ? get_permalink( $id ) : bonr_url( 'boutique' );
}

/** Libellé du bouton d'achat utilisé dans les cartes du catalogue. */
function bonr_cta_catalogue( $product_id ) {
    $num = function_exists( 'bonr_numero_du_produit' ) ? bonr_numero_du_produit( get_the_title( $product_id ) ) : 0;
    return $num ? 'Acheter le n° ' . $num . ' →' : 'Acheter le numéro →';
}

/** Libellé du bouton : numéro et prix réels du produit ciblé. */
function bonr_libelle_achat( $product_id ) {
    $num = bonr_numero_du_produit( get_the_title( $product_id ) );
    $price = '';
    if ( function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $product_id );
        if ( $product && function_exists( 'wc_price' ) ) {
            $price = html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
        }
    }
    $label = $num ? 'Acheter le n° ' . $num : 'Acheter le numéro numérique';
    if ( $price ) {
        $label .= ' — ' . $price;
    }
    return $label . ' →';
}

/**
 * Remplace l'ancre #numeros du bouton par l'URL calculée.
 * Le libellé du bouton reste éditable dans Gutenberg : seul le href change.
 */
add_filter( 'the_content', function ( $content ) {
    if ( ! is_singular( 'page' ) || ! in_the_loop() ) return $content;
    $slug = (string) get_post_field( 'post_name', get_the_ID() );
    if ( strpos( $slug, 'mag-' ) !== 0 ) return $content;

    $cat = preg_replace( '/^mag-/', '', $slug );
    $id = bonr_dernier_numero_id( $cat );
    $url = $id ? get_permalink( $id ) : bonr_url( 'boutique' );
    $label = $id ? bonr_libelle_achat( $id ) : 'Voir les numéros disponibles →';
    return preg_replace_callback(
        '/<a([^>]*)href=(["\'])#numeros\2([^>]*)>(.*?)<\/a>/is',
        function ( $m ) use ( $url, $label ) {
            return '<a' . $m[1] . 'href="' . esc_url( $url ) . '"' . $m[3] . '>' . esc_html( $label ) . '</a>';
        },
        $content
    );
}, 20 );

/** Shortcode optionnel, pour placer le lien ailleurs si besoin. */
add_shortcode( 'bonr_dernier_numero', function ( $atts ) {
    $atts = shortcode_atts( array( 'magazine' => '', 'texte' => 'Acheter le numéro numérique →' ), $atts );
    $cat = $atts['magazine'];
    if ( ! $cat ) {
        $cat = preg_replace( '/^mag-/', '', (string) get_post_field( 'post_name', get_the_ID() ) );
    }
    $id = bonr_dernier_numero_id( $cat );
    $url = $id ? get_permalink( $id ) : bonr_url( 'boutique' );
    $label = $id ? bonr_libelle_achat( $id ) : $atts['texte'];
    return '<a class="btn" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
} );
