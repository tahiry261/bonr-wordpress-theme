<?php
/**
 * Personnalisation de la page d'accueil.
 *
 * Tous les textes, boutons, liens et fonds des sections de l'accueil sont
 * éditables dans Apparence → Personnaliser → Page d'accueil B ON R.
 * Les visuels par défaut sont des photos libres de droit (Unsplash) déjà
 * présentes dans la médiathèque du site.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Valeurs par défaut, séparées pour être réutilisées à l'affichage. */
function bonr_home_defaults() {
    $uploads = trailingslashit( content_url( '/uploads/2026/12' ) );

    return array(
        // Hero.
        'hero_image'      => $uploads . 'bonr-home-hero-studio.jpg',
        'hero_kicker'     => 'Podcasts · Presse · Télévision',
        'hero_title_1'    => 'Des podcasts',
        'hero_title_2'    => 'et des magazines',
        'hero_accent'     => 'magazines',
        'hero_tagline'    => 'Enquêtes · Histoire · Arts · Voyages · Société · Sports',
        'hero_button'     => 'Écouter B On R',
        'hero_link'       => home_url( '/podcasts/' ),

        // Bandeau de chiffres.
        'metric_1_image'  => $uploads . 'bonr-opt-bonr-metric-podcast.png.webp',
        'metric_1_label'  => 'Podcasts',
        'metric_1_text'   => '+ de 200 épisodes (objectif)',
        'metric_1_link'   => home_url( '/podcasts/' ),
        'metric_2_image'  => $uploads . 'bonr-opt-bonr-metric-presse.png.webp',
        'metric_2_label'  => 'Presse écrite',
        'metric_2_text'   => '16 magazines en kiosque depuis 1998',
        'metric_2_link'   => home_url( '/presse/' ),
        'metric_3_image'  => $uploads . 'bonr-opt-bonr-metric-audience.png.webp',
        'metric_3_label'  => '+4 millions',
        'metric_3_text'   => 'Objectif de contacts / mois',
        'metric_3_link'   => home_url( '/audience/' ),
        'metric_4_image'  => $uploads . 'bonr-opt-bonr-metric-partners.png.webp',
        'metric_4_label'  => 'Partenariats →',
        'metric_4_text'   => 'Marques · Annonceurs · Médias',
        'metric_4_link'   => home_url( '/audience/' ),

        // Séries podcast.
        'pod_title'       => 'Nos grandes séries podcasts',
        'pod_link_label'  => 'Toutes nos séries →',
        'pod_link'        => home_url( '/podcasts/' ),

        // Magazines.
        'press_title'     => 'Tous nos magazines partout ...',
        'press_text'      => 'Culture, société, enquêtes, histoire, art, voyages, sports…',
        'press_button'    => 'Découvrir les magazines →',
        'press_link'      => home_url( '/boutique/' ),

        // B TV.
        'tv_image'        => $uploads . 'bonr-home-btv-ecrans.jpg',
        'tv_brand'        => 'B TV',
        'tv_lines'        => "Reportages · Enquêtes · Documentaires\nInterviews · Grands dossiers",
        'tv_button'       => 'Accéder à B TV →',
        'tv_link'         => home_url( '/tv/' ),

        // Club des Mécènes.
        'club_image'      => $uploads . 'bonr-home-club-regie.jpg',
        'club_portrait'   => $uploads . 'bonr-opt-frederic-benoit-portrait-officiel.png.webp',
        'club_portrait_h' => 210,
        'club_caption_1'  => 'Frédéric Benoît',
        'club_caption_2'  => 'Président fondateur, directeur général',
        'club_kicker'     => 'Le club des',
        'club_title'      => 'Mécènes',
        'club_intro'      => 'Financez nos prochaines productions et bénéficiez de privilèges exclusifs.',
        'club_perks'      => 'Invitations privées · Voyages · Avant-premières · Podcasts sans publicité',
        'club_button'     => 'Je deviens mécène →',
        'club_link'       => home_url( '/club/' ),

        // Pied de page — liens utiles.
        'footer_link_1_label' => 'Contact',
        'footer_link_1_url'   => home_url( '/contact/' ),
        'footer_link_2_label' => 'CGV',
        'footer_link_2_url'   => home_url( '/cgv/' ),
        'footer_link_3_label' => 'Mentions légales',
        'footer_link_3_url'   => home_url( '/mentions-legales/' ),
        'footer_link_4_label' => 'Confidentialité',
        'footer_link_4_url'   => home_url( '/confidentialite/' ),
        'footer_link_5_label' => 'Publicité',
        'footer_link_5_url'   => home_url( '/audience/' ),
        'footer_link_6_label' => 'La boutique',
        'footer_link_6_url'   => home_url( '/boutique/' ),
        'footer_copyright'    => 'Copyright 2027',

        // Pied de page — réseaux sociaux (repris des comptes historiques Axala).
        'social_facebook'  => 'https://www.facebook.com/vivadecomagazine/',
        'social_instagram' => 'https://www.instagram.com/artsmagazine.mag/',
        'social_linkedin'  => '',
        'social_youtube'   => '',

        // Partenaires (masqués tant que les accords ne sont pas confirmés).
        'partners_show'   => false,
        'partners_text'   => 'Partenaires sollicités — visuels de maquette, non contractuels',
        'partners_image'  => $uploads . 'bonr-opt-bonr-partners-reference.png.webp',
    );
}

/** Lecture d'une option d'accueil avec sa valeur par défaut. */
function bonr_home( $key ) {
    $defaults = bonr_home_defaults();
    $value    = get_theme_mod( 'bonr_' . $key, $defaults[ $key ] );
    if ( 'partners_show' === $key ) {
        return (bool) $value;
    }
    if ( 'club_portrait_h' === $key ) {
        return max( 100, min( 360, (int) $value ) );
    }
    return $value;
}

/** Nettoyage d'une zone de texte autorisant les retours à la ligne. */
function bonr_sanitize_lines( $value ) {
    return implode( "\n", array_map( 'sanitize_text_field', explode( "\n", (string) $value ) ) );
}

add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_panel( 'bonr_home', array(
        'title'       => __( 'Page d’accueil B ON R', 'bonr' ),
        'description' => __( 'Fonds, textes, boutons et liens de l’accueil.', 'bonr' ),
        'priority'    => 30,
    ) );

    $defaults = bonr_home_defaults();
    $sections = array(
        'bonr_home_hero'     => __( '1. Bandeau principal', 'bonr' ),
        'bonr_home_metrics'  => __( '2. Chiffres clés', 'bonr' ),
        'bonr_home_pod'      => __( '3. Séries podcasts', 'bonr' ),
        'bonr_home_press'    => __( '4. Magazines', 'bonr' ),
        'bonr_home_tv'       => __( '5. Bandeau B TV', 'bonr' ),
        'bonr_home_club'     => __( '6. Club des Mécènes', 'bonr' ),
        'bonr_footer_links'  => __( '7. Pied de page — liens utiles', 'bonr' ),
        'bonr_footer_social' => __( '8. Pied de page — réseaux sociaux', 'bonr' ),
        'bonr_home_partners' => __( '9. Partenaires', 'bonr' ),
    );
    $i = 0;
    foreach ( $sections as $id => $label ) {
        $wp_customize->add_section( $id, array(
            'title'    => $label,
            'panel'    => 'bonr_home',
            'priority' => ++$i,
        ) );
    }

    $text = function ( $key, $label, $section ) {
        global $wp_customize;
        $wp_customize->add_setting( 'bonr_' . $key, array(
            'default'           => bonr_home_defaults()[ $key ],
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( 'bonr_' . $key, array(
            'label'   => $label,
            'section' => $section,
            'type'    => 'text',
        ) );
    };

    $area = function ( $key, $label, $section ) {
        global $wp_customize;
        $wp_customize->add_setting( 'bonr_' . $key, array(
            'default'           => bonr_home_defaults()[ $key ],
            'sanitize_callback' => 'bonr_sanitize_lines',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( 'bonr_' . $key, array(
            'label'   => $label,
            'section' => $section,
            'type'    => 'textarea',
        ) );
    };

    $link = function ( $key, $label, $section ) {
        global $wp_customize;
        $wp_customize->add_setting( 'bonr_' . $key, array(
            'default'           => bonr_home_defaults()[ $key ],
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( 'bonr_' . $key, array(
            'label'   => $label,
            'section' => $section,
            'type'    => 'url',
        ) );
    };

    $image = function ( $key, $label, $section ) {
        global $wp_customize;
        $wp_customize->add_setting( 'bonr_' . $key, array(
            'default'           => bonr_home_defaults()[ $key ],
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( new WP_Customize_Image_Control(
            $wp_customize,
            'bonr_' . $key,
            array( 'label' => $label, 'section' => $section )
        ) );
    };

    // Hero.
    $image( 'hero_image', 'Image de fond (HD)', 'bonr_home_hero' );
    $text( 'hero_kicker', 'Petit titre', 'bonr_home_hero' );
    $text( 'hero_title_1', 'Titre — première ligne', 'bonr_home_hero' );
    $text( 'hero_title_2', 'Titre — deuxième ligne', 'bonr_home_hero' );
    $text( 'hero_accent', 'Mot en doré (dans la deuxième ligne)', 'bonr_home_hero' );
    $text( 'hero_tagline', 'Sous-titre', 'bonr_home_hero' );
    $text( 'hero_button', 'Libellé du bouton', 'bonr_home_hero' );
    $link( 'hero_link', 'Lien du bouton', 'bonr_home_hero' );

    // Chiffres clés.
    for ( $n = 1; $n <= 4; $n++ ) {
        $wp_customize->add_setting( 'bonr_metric_' . $n . '_label', array(
            'default' => $defaults[ 'metric_' . $n . '_label' ], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( 'bonr_metric_' . $n . '_label', array(
            'label' => 'Bloc ' . $n . ' — titre', 'section' => 'bonr_home_metrics', 'type' => 'text',
        ) );
        $wp_customize->add_setting( 'bonr_metric_' . $n . '_text', array(
            'default' => $defaults[ 'metric_' . $n . '_text' ], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( 'bonr_metric_' . $n . '_text', array(
            'label' => 'Bloc ' . $n . ' — description', 'section' => 'bonr_home_metrics', 'type' => 'text',
        ) );
        $link( 'metric_' . $n . '_link', 'Bloc ' . $n . ' — lien', 'bonr_home_metrics' );
    }

    // Podcasts et magazines.
    $text( 'pod_title', 'Titre de la section', 'bonr_home_pod' );
    $text( 'pod_link_label', 'Libellé du lien', 'bonr_home_pod' );
    $link( 'pod_link', 'Lien', 'bonr_home_pod' );
    $text( 'press_title', 'Titre de la section', 'bonr_home_press' );
    $text( 'press_text', 'Description', 'bonr_home_press' );
    $text( 'press_button', 'Libellé du bouton', 'bonr_home_press' );
    $link( 'press_link', 'Lien du bouton', 'bonr_home_press' );

    // B TV.
    $image( 'tv_image', 'Image de fond (HD)', 'bonr_home_tv' );
    $text( 'tv_brand', 'Nom du bandeau', 'bonr_home_tv' );
    $area( 'tv_lines', 'Sous-titres (un par ligne)', 'bonr_home_tv' );
    $text( 'tv_button', 'Libellé du bouton', 'bonr_home_tv' );
    $link( 'tv_link', 'Lien du bouton', 'bonr_home_tv' );

    // Club.
    $image( 'club_image', 'Image de fond (HD)', 'bonr_home_club' );
    $image( 'club_portrait', 'Portrait du président', 'bonr_home_club' );
    $wp_customize->add_setting( 'bonr_club_portrait_h', array(
        'default' => $defaults['club_portrait_h'], 'sanitize_callback' => 'absint',
    ) );
    $wp_customize->add_control( 'bonr_club_portrait_h', array(
        'label' => 'Hauteur max. du portrait (px)', 'section' => 'bonr_home_club',
        'type' => 'range', 'input_attrs' => array( 'min' => 100, 'max' => 360, 'step' => 10 ),
    ) );
    $text( 'club_caption_1', 'Portrait — nom', 'bonr_home_club' );
    $text( 'club_caption_2', 'Portrait — fonction', 'bonr_home_club' );
    $text( 'club_kicker', 'Petit titre', 'bonr_home_club' );
    $text( 'club_title', 'Titre', 'bonr_home_club' );
    $text( 'club_intro', 'Description', 'bonr_home_club' );
    $text( 'club_perks', 'Avantages', 'bonr_home_club' );
    $text( 'club_button', 'Libellé du bouton', 'bonr_home_club' );
    $link( 'club_link', 'Lien du bouton', 'bonr_home_club' );

    // Pied de page — liens utiles et réseaux sociaux.
    for ( $n = 1; $n <= 6; $n++ ) {
        $text( 'footer_link_' . $n . '_label', 'Lien ' . $n . ' — libellé', 'bonr_footer_links' );
        $link( 'footer_link_' . $n . '_url', 'Lien ' . $n . ' — URL', 'bonr_footer_links' );
    }
    $text( 'footer_copyright', 'Mention de copyright (tout en bas)', 'bonr_footer_links' );
    $link( 'social_facebook', 'Facebook', 'bonr_footer_social' );
    $link( 'social_instagram', 'Instagram', 'bonr_footer_social' );
    $link( 'social_linkedin', 'LinkedIn (facultatif)', 'bonr_footer_social' );
    $link( 'social_youtube', 'YouTube (facultatif)', 'bonr_footer_social' );

    // Partenaires.
    $wp_customize->add_setting( 'bonr_partners_show', array(
        'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean',
    ) );
    $wp_customize->add_control( 'bonr_partners_show', array(
        'label' => 'Afficher le bandeau partenaires', 'section' => 'bonr_home_partners', 'type' => 'checkbox',
    ) );
    $text( 'partners_text', 'Texte', 'bonr_home_partners' );
    $image( 'partners_image', 'Visuel', 'bonr_home_partners' );
} );
