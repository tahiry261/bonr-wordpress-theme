<?php
/**
 * Sections de l'accueil rendues par le thème.
 *
 * Les fonds, textes et boutons viennent du Customizer (inc/customizer.php).
 * Aucun texte n'est plus figé dans une image : tout est sélectionnable,
 * traduisible et modifiable sans passer par un logiciel de retouche.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Numéro d'un magazine, lu dans le titre réel du produit.
 *
 * Gère « n°34 », « N° 161 », « #125 », « 163 - Ebook complet » et les titres
 * où le numéro est collé à autre chose. Ne jamais inventer de numéro :
 * sans numéro exploitable, on renvoie 0 et l'étiquette reste sobre.
 */
function bonr_numero_produit_affiche( $product_id, $title = '' ) {
    $product_id = (int) $product_id;
    if ( ! $title ) {
        $title = (string) get_the_title( $product_id );
    }
    // WooCommerce renvoie parfois le tiret cadratin encodé (&#8211;) : sans
    // décodage, le « # » de l'entité est pris pour un numéro de magazine.
    $title = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
    if ( preg_match( '/abonnement|int[eé]gral|offre\s+digital|\b1\s*an\b|\b2\s*ans\b|6\s*num[eé]ros/ui', $title ) ) {
        return 0;
    }
    if ( preg_match( '/n\s*[\x{00B0}\x{00BA}o]?\s*(\d{1,3})/ui', $title, $m ) ) {
        return (int) $m[1];
    }
    if ( preg_match( '/(?<!&)#\s*(\d{1,3})\b/u', $title, $m ) ) {
        return (int) $m[1];
    }
    if ( preg_match( '/\b(\d{1,3})\b/u', $title, $m ) ) {
        return (int) $m[1];
    }
    return 0;
}

/** Dernier produit publié d'une catégorie magazine, numéro fiable à l'appui. */
function bonr_dernier_produit_magazine( $cat_slug ) {
    $term = get_term_by( 'slug', $cat_slug, 'product_cat' );
    if ( ! $term ) {
        return 0;
    }
    $ids = get_posts( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'tax_query'      => array( array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $term->term_id,
        ) ),
    ) );
    $best_id = 0;
    $best_num = -1;
    $best_date = 0;
    foreach ( $ids as $pid ) {
        $num = bonr_numero_produit_affiche( $pid );
        $date = (int) get_post_time( 'U', true, $pid );
        if ( $num > $best_num || ( $num === $best_num && $date > $best_date ) ) {
            $best_num  = $num;
            $best_date = $date;
            $best_id   = (int) $pid;
        }
    }
    return $best_id;
}

/** Fond avec dégradé sombre : le texte reste lisible sur toutes les photos. */
function bonr_fond( $url, $position = 'center' ) {
    $url = esc_url( $url );
    return 'background-image:linear-gradient(90deg,rgba(3,18,34,.94) 0%,rgba(3,18,34,.78) 42%,rgba(3,18,34,.24) 100%),url(\'' . $url . '\');background-position:' . esc_attr( $position ) . ';';
}

/** Petit composant bouton, style cohérent sur toutes les sections. */
function bonr_bouton( $label, $url, $class = 'btn' ) {
    if ( ! $label ) {
        return '';
    }
    return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

/** Bandeau B TV, rendu une seule fois dans le pied de page. */
function bonr_bandeau_tv() {
    ob_start();
    echo '<section class="bonr-tv" style="' . bonr_fond( bonr_home( 'tv_image' ), 'center 45%' ) . '">';
    echo '<div class="bonr-tv-inner">';
    echo '<p class="bonr-tv-brand">' . esc_html( bonr_home( 'tv_brand' ) ) . '</p>';
    $lignes = explode( "\n", (string) bonr_home( 'tv_lines' ) );
    foreach ( $lignes as $ligne ) {
        if ( trim( $ligne ) !== '' ) {
            echo '<p class="bonr-tv-line">' . esc_html( $ligne ) . '</p>';
        }
    }
    echo bonr_bouton( bonr_home( 'tv_button' ), bonr_home( 'tv_link' ), 'btn btn-outline' );
    echo '</div></section>';
    return ob_get_clean();
}

/** Liens utiles du pied de page, modifiables dans le Customizer. */
function bonr_footer_links() {
    $out = '<nav class="bonr-footer-nav" aria-label="Liens utiles">';
    for ( $n = 1; $n <= 6; $n++ ) {
        $label = trim( bonr_home( 'footer_link_' . $n . '_label' ) );
        $url   = trim( bonr_home( 'footer_link_' . $n . '_url' ) );
        if ( $label && $url ) {
            $out .= '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
        }
    }
    return $out . '</nav>';
}

/** Réseaux sociaux du pied de page. */
function bonr_footer_socials() {
    $comptes = array(
        'facebook'  => array( 'f',  'Facebook' ),
        'instagram' => array( 'IG', 'Instagram' ),
        'linkedin'  => array( 'in', 'LinkedIn' ),
        'youtube'   => array( '▶', 'YouTube' ),
    );
    $out = '<div class="bonr-socials">';
    foreach ( $comptes as $cle => $infos ) {
        $url = trim( bonr_home( 'social_' . $cle ) );
        if ( ! $url ) {
            continue;
        }
        $out .= '<a class="bonr-social-' . esc_attr( $cle ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $infos[1] ) . '">' . esc_html( $infos[0] ) . '</a>';
    }
    return $out . '</div>';
}

/** Titre du Hero avec le mot accentué en doré. */
function bonr_titre_hero() {
    $ligne2 = esc_html( bonr_home( 'hero_title_2' ) );
    $accent = trim( bonr_home( 'hero_accent' ) );
    if ( $accent !== '' && false !== stripos( $ligne2, $accent ) ) {
        $ligne2 = str_ireplace( esc_html( $accent ), '<em>' . esc_html( $accent ) . '</em>', $ligne2 );
    }
    return '<h1>' . esc_html( bonr_home( 'hero_title_1' ) ) . '<br />' . $ligne2 . '</h1>';
}

/** Séries podcast : les visuels des séries et les titres viennent du Customizer. */
function bonr_series_podcast() {
    $series = array(
        array( 'dossiers-caches', 'Illustration de la série Les dossiers cachés' ),
        array( 'mysteres-art', 'Illustration de la série Les mystères de l’art' ),
        array( 'incroyable-mais-vrai', 'Illustration de la série Incroyable mais vrai' ),
        array( 'histoires-fantastiques', 'Illustration de la série Histoires fantastiques' ),
        array( 'mysteres-histoire', 'Illustration de la série Les mystères de l’histoire' ),
        array( 'secrets-legendes-monde', 'Illustration de la série Secrets et légendes du monde' ),
        array( 'icones', 'Illustration de la série Destins iconiques' ),
    );
    $out = '<section class="home-pod"><div class="section-head"><h2>' . esc_html( bonr_home( 'pod_title' ) ) . '</h2>';
    $out .= '<a href="' . esc_url( bonr_home( 'pod_link' ) ) . '">' . esc_html( bonr_home( 'pod_link_label' ) ) . '</a></div>';
    $out .= '<div class="rail-controls"><button type="button" data-scroll="-1" aria-label="Précédent">←</button><button type="button" data-scroll="1" aria-label="Suivant">→</button></div>';
    $out .= '<div class="rail home-series">';
    foreach ( $series as $item ) {
        $slug = $item[0];
        $href = home_url( '/' . $slug . '/' );
        $src  = content_url( '/uploads/2026/12/bonr-opt-bonr-vignettes-' . $slug . '.png.webp' );
        $out .= '<article class="tile"><a href="' . esc_url( $href ) . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $item[1] ) . '" loading="lazy" /></a></article>';
    }
    return $out . '</div></section>';
}

/** Rendu complet de l'accueil, branché sur le shortcode [bonr_home_sections]. */
function bonr_home_sections_shortcode() {
    ob_start();

    echo '<section class="bonr-hero" style="' . bonr_fond( bonr_home( 'hero_image' ), 'center' ) . '">';
    echo '<div class="bonr-hero-inner">';
    echo '<p class="bonr-kicker">' . esc_html( bonr_home( 'hero_kicker' ) ) . '</p>';
    echo bonr_titre_hero();
    echo '<p class="bonr-tagline">' . esc_html( bonr_home( 'hero_tagline' ) ) . '</p>';
    echo bonr_bouton( bonr_home( 'hero_button' ), bonr_home( 'hero_link' ) );
    echo '</div></section>';

    echo '<section class="bonr-metrics">';
    for ( $n = 1; $n <= 4; $n++ ) {
        $img  = bonr_home( 'metric_' . $n . '_image' );
        $href = bonr_home( 'metric_' . $n . '_link' );
        echo '<a href="' . esc_url( $href ) . '">';
        if ( $img ) {
            echo '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" />';
        }
        echo '<strong>' . esc_html( bonr_home( 'metric_' . $n . '_label' ) ) . '</strong>';
        echo '<small>' . esc_html( bonr_home( 'metric_' . $n . '_text' ) ) . '</small></a>';
    }
    echo '</section>';

    echo '<main class="home-content">';
    echo bonr_series_podcast();
    echo '<section class="home-press"><div>';
    echo '<h2>' . esc_html( bonr_home( 'press_title' ) ) . '</h2>';
    echo '<p>' . esc_html( bonr_home( 'press_text' ) ) . '</p>';
    echo bonr_bouton( bonr_home( 'press_button' ), bonr_home( 'press_link' ), 'btn secondary' );
    echo '</div>' . do_shortcode( '[bonr_magasins]' ) . '</section>';
    echo '</main>';

    // Le bandeau B TV est rendu une seule fois, dans le pied de page,
    // juste après le Club : voir bonr_bandeau_tv() appelée par footer.php.

    echo '<section class="bonr-club" style="' . bonr_fond( bonr_home( 'club_image' ), 'center 60%' ) . '--bonr-portrait-h:' . (int) bonr_home( 'club_portrait_h' ) . 'px;">';
    echo '<figure class="bonr-club-portrait">';
    echo '<img src="' . esc_url( bonr_home( 'club_portrait' ) ) . '" alt="' . esc_attr( bonr_home( 'club_caption_1' ) ) . '" loading="lazy" />';
    echo '<figcaption>' . esc_html( bonr_home( 'club_caption_1' ) ) . '<br />' . esc_html( bonr_home( 'club_caption_2' ) ) . '</figcaption></figure>';
    echo '<div class="bonr-club-text">';
    echo '<p class="bonr-kicker">' . esc_html( bonr_home( 'club_kicker' ) ) . '</p>';
    echo '<h2>' . esc_html( bonr_home( 'club_title' ) ) . '</h2>';
    echo '<p>' . esc_html( bonr_home( 'club_intro' ) ) . '</p>';
    echo '<p>' . esc_html( bonr_home( 'club_perks' ) ) . '</p>';
    echo bonr_bouton( bonr_home( 'club_button' ), bonr_home( 'club_link' ) );
    echo '</div></section>';

    if ( bonr_home( 'partners_show' ) ) {
        echo '<section class="bonr-partners"><p>' . esc_html( bonr_home( 'partners_text' ) ) . '</p>';
        echo '<img src="' . esc_url( bonr_home( 'partners_image' ) ) . '" alt="' . esc_attr( bonr_home( 'partners_text' ) ) . '" loading="lazy" /></section>';
    }

    return ob_get_clean();
}
add_shortcode( 'bonr_home_sections', 'bonr_home_sections_shortcode' );
