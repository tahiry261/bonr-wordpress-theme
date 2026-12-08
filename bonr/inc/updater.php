<?php
/**
 * Mises à jour du thème depuis un dépôt GitHub public.
 *
 * WordPress lit `update.json` à la racine du dépôt, compare le numéro de
 * version avec celui de style.css, et propose la mise à jour dans
 * Apparence → Thèmes. Le ZIP téléchargé contient un dossier `bonr/`.
 *
 * Aucune clé API, aucune extension tierce : le dépôt est public et le
 * manifeste est servi par raw.githubusercontent.com.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BONR_UPDATE_URL', 'https://raw.githubusercontent.com/tahiry261/bonr-wordpress-theme/main/update.json' );
define( 'BONR_UPDATE_REPO', 'https://github.com/tahiry261/bonr-wordpress-theme' );

/** Lit le manifeste, avec un cache de 6 heures. */
function bonr_update_manifest() {
    $cached = get_site_transient( 'bonr_update_manifest' );
    if ( is_array( $cached ) && $cached ) return $cached;

    $response = wp_remote_get( BONR_UPDATE_URL, array(
        'timeout' => 10,
        'headers' => array( 'Accept' => 'application/json' ),
    ) );
    if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
        return false;
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $data ) || empty( $data['version'] ) || empty( $data['package'] ) ) {
        return false;
    }
    set_site_transient( 'bonr_update_manifest', $data, 6 * HOUR_IN_SECONDS );
    return $data;
}

/** Injecte la mise à jour disponible dans le transient WordPress. */
add_filter( 'site_transient_update_themes', function ( $transient ) {
    if ( ! is_object( $transient ) || 'bonr' !== get_stylesheet() ) return $transient;

    $data = bonr_update_manifest();
    if ( ! $data ) return $transient;

    $current = wp_get_theme( 'bonr' )->get( 'Version' );
    if ( version_compare( $data['version'], $current, '>' ) ) {
        $transient->response['bonr'] = array(
            'theme'        => 'bonr',
            'new_version'  => $data['version'],
            'url'          => BONR_UPDATE_REPO,
            'package'      => $data['package'],
            'requires'     => isset( $data['requires'] ) ? $data['requires'] : '',
            'requires_php' => isset( $data['requires_php'] ) ? $data['requires_php'] : '',
        );
    }
    return $transient;
} );

/** Affiche le journal des modifications dans la fenêtre de mise à jour. */
add_filter( 'themes_api', function ( $result, $action, $args ) {
    if ( 'theme_information' !== $action || empty( $args->slug ) || 'bonr' !== $args->slug ) {
        return $result;
    }
    $data = bonr_update_manifest();
    if ( ! $data ) return $result;

    return (object) array(
        'name'          => 'B ON R',
        'slug'          => 'bonr',
        'version'       => $data['version'],
        'homepage'      => BONR_UPDATE_REPO,
        'sections'      => array(
            'description' => 'Thème B ON R, design V9 validé.',
            'changelog'   => isset( $data['changelog'] ) ? $data['changelog'] : '',
        ),
        'download_link' => $data['package'],
    );
}, 10, 3 );

/** Rafraîchit le cache quand l'administrateur vérifie les mises à jour. */
add_action( 'load-themes.php', function () {
    if ( isset( $_GET['force-check'] ) ) delete_site_transient( 'bonr_update_manifest' );
} );
add_action( 'load-update-core.php', function () {
    if ( isset( $_GET['force-check'] ) ) delete_site_transient( 'bonr_update_manifest' );
} );
