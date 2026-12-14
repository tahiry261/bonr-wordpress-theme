<?php
/**
 * B ON R — dépôt des PDF de magazines.
 *
 * Deux portes d'entrée, un seul cœur de traitement :
 *   - POST /wp-json/bonr/v1/depot-pdf   → automatisation (clé dédiée)
 *   - Produits → Dépôt PDF              → dépôt manuel dans l'admin
 *
 * Les fichiers sont écrits dans wp-content/uploads/woocommerce_uploads/bonr/,
 * donc hors de la médiathèque publique : un PDF payant n'apparaît jamais dans
 * /wp-json/wp/v2/media et n'est pas téléchargeable par URL directe.
 * WooCommerce sert le fichier via le mode « force » (contrôle de commande).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BONR_DEPOT_OPTION_CLE', 'bonr_depot_cle' );
define( 'BONR_DEPOT_OPTION_JOURNAL', 'bonr_depot_journal' );
define( 'BONR_DEPOT_SOUS_DOSSIER', 'bonr' );
define( 'BONR_DEPOT_TAILLE_MAX', 300 * 1024 * 1024 ); // 300 Mo.

/* -------------------------------------------------------------------------
 * 1. Clé d'automatisation
 * ---------------------------------------------------------------------- */

/** Clé de dépôt, créée à la première utilisation. */
function bonr_depot_cle( $regenerer = false ) {
    $cle = (string) get_option( BONR_DEPOT_OPTION_CLE, '' );
    if ( $regenerer || '' === $cle ) {
        $cle = wp_generate_password( 48, false, false );
        update_option( BONR_DEPOT_OPTION_CLE, $cle, false );
    }
    return $cle;
}

/* -------------------------------------------------------------------------
 * 2. Dossier de stockage protégé
 * ---------------------------------------------------------------------- */

/** Dossier et URL de dépôt, créés au besoin avec leurs protections. */
function bonr_depot_dossier() {
    $up  = wp_upload_dir();
    $dir = trailingslashit( $up['basedir'] ) . 'woocommerce_uploads/' . BONR_DEPOT_SOUS_DOSSIER;
    $url = trailingslashit( $up['baseurl'] ) . 'woocommerce_uploads/' . BONR_DEPOT_SOUS_DOSSIER;

    // Derrière le proxy O2Switch, is_ssl() peut être faux alors que le site est
    // en HTTPS : on aligne l'URL stockée sur le schéma public du site, sinon
    // WooCommerce ne retrouve plus le fichier au moment du téléchargement.
    $scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
    $url    = set_url_scheme( $url, $scheme ? $scheme : 'https' );

    if ( ! is_dir( $dir ) ) {
        wp_mkdir_p( $dir );
        @file_put_contents(
            $dir . '/.htaccess',
            "deny from all\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
        );
        @file_put_contents( $dir . '/index.html', '' );
    }

    return array( 'dir' => $dir, 'url' => $url );
}

/** Chemin disque d'une URL de téléchargement, ou '' si hors du site. */
function bonr_depot_chemin_local( $url ) {
    $up = wp_upload_dir();
    // Comparaison sur le chemin seul : le schéma peut différer selon le proxy.
    $chemin = wp_parse_url( $url, PHP_URL_PATH );
    $base   = wp_parse_url( $up['baseurl'], PHP_URL_PATH );
    if ( $chemin && $base && 0 === strpos( $chemin, $base ) ) {
        return $up['basedir'] . substr( $chemin, strlen( $base ) );
    }
    return '';
}

/* -------------------------------------------------------------------------
 * 3. Résolution du produit
 * ---------------------------------------------------------------------- */

/**
 * Produit à partir d'un identifiant, d'un SKU ou d'un slug.
 *
 * @return WC_Product|WP_Error
 */
function bonr_depot_produit( $reference ) {
    if ( ! function_exists( 'wc_get_product' ) ) {
        return new WP_Error( 'bonr_depot_woo', 'WooCommerce est inactif.', array( 'status' => 500 ) );
    }

    $reference = trim( (string) $reference );
    if ( '' === $reference ) {
        return new WP_Error( 'bonr_depot_produit', 'Paramètre « produit » manquant (ID, SKU ou slug).', array( 'status' => 400 ) );
    }

    $id = 0;
    if ( ctype_digit( $reference ) ) {
        $id = (int) $reference;
    }
    if ( ! $id && function_exists( 'wc_get_product_id_by_sku' ) ) {
        $id = (int) wc_get_product_id_by_sku( $reference );
    }
    if ( ! $id ) {
        $page = get_page_by_path( $reference, OBJECT, 'product' );
        if ( $page ) {
            $id = (int) $page->ID;
        }
    }

    $produit = $id ? wc_get_product( $id ) : false;
    if ( ! $produit ) {
        return new WP_Error(
            'bonr_depot_produit',
            'Produit introuvable pour « ' . $reference . ' ».',
            array( 'status' => 404 )
        );
    }

    return $produit;
}

/* -------------------------------------------------------------------------
 * 4. Cœur : enregistrement du PDF
 * ---------------------------------------------------------------------- */

/**
 * Enregistre un PDF et le rattache à un produit téléchargeable.
 *
 * @param array  $fichier   Entrée de $_FILES.
 * @param string $reference ID, SKU ou slug du produit.
 * @param string $titre     Libellé du téléchargement (vide = nom du produit).
 * @param bool   $remplacer False pour ajouter le PDF aux précédents.
 * @param string $source    « api » ou « admin », pour le journal.
 *
 * @return array|WP_Error
 */
function bonr_depot_enregistrer( $fichier, $reference, $titre = '', $remplacer = true, $source = 'api' ) {
    if ( empty( $fichier['tmp_name'] ) || ( empty( $fichier['temporaire'] ) && ! is_uploaded_file( $fichier['tmp_name'] ) ) ) {
        return new WP_Error( 'bonr_depot_fichier', 'Aucun fichier reçu (champ « fichier »).', array( 'status' => 400 ) );
    }
    if ( ! empty( $fichier['error'] ) ) {
        return new WP_Error( 'bonr_depot_fichier', 'Échec de l’envoi (code ' . (int) $fichier['error'] . ').', array( 'status' => 400 ) );
    }
    if ( ! empty( $fichier['temporaire'] ) ) {
        $chemin_temporaire = $fichier['tmp_name'];
        register_shutdown_function( function () use ( $chemin_temporaire ) {
            if ( $chemin_temporaire && file_exists( $chemin_temporaire ) ) {
                @unlink( $chemin_temporaire );
            }
        } );
    }

    $taille = (int) filesize( $fichier['tmp_name'] );
    if ( $taille <= 0 ) {
        return new WP_Error( 'bonr_depot_fichier', 'Fichier vide.', array( 'status' => 400 ) );
    }
    if ( $taille > BONR_DEPOT_TAILLE_MAX ) {
        return new WP_Error( 'bonr_depot_fichier', 'Fichier trop lourd (maximum 300 Mo).', array( 'status' => 413 ) );
    }

    // Le type est vérifié sur le contenu, pas sur l'extension.
    $mime = '';
    if ( class_exists( 'finfo' ) ) {
        $infos = new finfo( FILEINFO_MIME_TYPE );
        $mime  = (string) $infos->file( $fichier['tmp_name'] );
    }
    $entete = '';
    $pointeur = @fopen( $fichier['tmp_name'], 'rb' );
    if ( $pointeur ) {
        $entete = (string) fread( $pointeur, 5 );
        fclose( $pointeur );
    }
    if ( '%PDF-' !== $entete || ( '' !== $mime && 'application/pdf' !== $mime ) ) {
        return new WP_Error( 'bonr_depot_type', 'Le fichier n’est pas un PDF valide.', array( 'status' => 415 ) );
    }

    $produit = bonr_depot_produit( $reference );
    if ( is_wp_error( $produit ) ) {
        return $produit;
    }

    $dossier = bonr_depot_dossier();
    if ( ! is_dir( $dossier['dir'] ) || ! is_writable( $dossier['dir'] ) ) {
        return new WP_Error( 'bonr_depot_dossier', 'Dossier de dépôt inaccessible en écriture.', array( 'status' => 500 ) );
    }

    $slug = sanitize_title( $produit->get_slug() ? $produit->get_slug() : $produit->get_name() );
    if ( '' === $slug ) {
        $slug = 'magazine-' . $produit->get_id();
    }
    $nom  = 'bonr-' . $slug . '-' . substr( md5( uniqid( '', true ) ), 0, 6 ) . '.pdf';
    $dest = trailingslashit( $dossier['dir'] ) . $nom;

    $deplace = @move_uploaded_file( $fichier['tmp_name'], $dest );
    if ( ! $deplace ) {
        $deplace = @rename( $fichier['tmp_name'], $dest );
    }
    if ( ! $deplace ) {
        $deplace = @copy( $fichier['tmp_name'], $dest );
        if ( $deplace ) {
            @unlink( $fichier['tmp_name'] );
        }
    }
    if ( ! $deplace || ! is_file( $dest ) ) {
        return new WP_Error( 'bonr_depot_ecriture', 'Impossible d’écrire le PDF sur le disque.', array( 'status' => 500 ) );
    }
    @chmod( $dest, 0644 );

    $url_fichier = trailingslashit( $dossier['url'] ) . $nom;
    $cle_fichier = md5( $url_fichier );

    $telechargements = array();
    if ( ! $remplacer ) {
        foreach ( $produit->get_downloads() as $identifiant => $existant ) {
            $telechargements[ $identifiant ] = array(
                'id'   => $identifiant,
                'name' => $existant->get_name(),
                'file' => $existant->get_file(),
            );
        }
    }
    $telechargements[ $cle_fichier ] = array(
        'id'   => $cle_fichier,
        'name' => '' !== trim( (string) $titre ) ? sanitize_text_field( $titre ) : $produit->get_name(),
        'file' => $url_fichier,
    );

    // Anciens PDF du module : on nettoie le disque, jamais les fichiers externes.
    $conservees = wp_list_pluck( $telechargements, 'file' );
    foreach ( $produit->get_downloads() as $existant ) {
        if ( in_array( $existant->get_file(), $conservees, true ) ) {
            continue;
        }
        $chemin = bonr_depot_chemin_local( $existant->get_file() );
        if ( $chemin && 0 === strpos( $chemin, trailingslashit( $dossier['dir'] ) ) ) {
            @unlink( $chemin );
        }
    }

    $produit->set_downloads( $telechargements );
    $produit->set_downloadable( true );
    $produit->set_virtual( true );
    $produit->save();

    $autorisations = bonr_depot_autorisations( $produit );

    $journal = get_option( BONR_DEPOT_OPTION_JOURNAL, array() );
    if ( ! is_array( $journal ) ) {
        $journal = array();
    }
    array_unshift( $journal, array(
        'date'     => current_time( 'mysql' ),
        'produit'  => $produit->get_id(),
        'nom'      => $produit->get_name(),
        'fichier'  => $nom,
        'octets'   => $taille,
        'source'   => $source,
        'commande' => $autorisations,
    ) );
    update_option( BONR_DEPOT_OPTION_JOURNAL, array_slice( $journal, 0, 50 ), false );

    return array(
        'ok'             => true,
        'produit'        => array( 'id' => $produit->get_id(), 'nom' => $produit->get_name() ),
        'fichier'        => array( 'nom' => $nom, 'url' => $url_fichier, 'octets' => $taille ),
        'autorisations'  => $autorisations,
    );
}

/**
 * Crée les autorisations de téléchargement manquantes pour les commandes
 * déjà payées (numéro vendu avant que son PDF soit déposé).
 */
function bonr_depot_autorisations( $produit ) {
    global $wpdb;

    if ( ! function_exists( 'wc_downloadable_file_permission' ) ) {
        return 0;
    }

    $produit_id = (int) $produit->get_id();
    $telechargements = $produit->get_downloads();
    if ( ! $telechargements ) {
        return 0;
    }

    $commande_ids = $wpdb->get_col( $wpdb->prepare(
        "SELECT DISTINCT oi.order_id
           FROM {$wpdb->prefix}woocommerce_order_items oi
     INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim
             ON oim.order_item_id = oi.order_item_id
          WHERE oi.order_item_type = 'line_item'
            AND oim.meta_key = '_product_id'
            AND oim.meta_value = %d",
        $produit_id
    ) );

    $creees = 0;
    foreach ( $commande_ids as $commande_id ) {
        $commande = wc_get_order( (int) $commande_id );
        if ( ! $commande || ! $commande->has_status( wc_get_is_paid_statuses() ) ) {
            continue;
        }

        foreach ( $commande->get_items() as $article ) {
            if ( (int) $article->get_product_id() !== $produit_id ) {
                continue;
            }
            foreach ( $telechargements as $identifiant => $telechargement ) {
                $deja = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*)
                       FROM {$wpdb->prefix}woocommerce_downloadable_product_permissions
                      WHERE order_id = %d AND product_id = %d AND download_id = %s",
                    $commande->get_id(),
                    $produit_id,
                    $identifiant
                ) );
                if ( $deja > 0 ) {
                    continue;
                }
                wc_downloadable_file_permission( $identifiant, $produit, $commande, $article->get_quantity(), $article );
                $creees++;
            }
        }
    }

    return $creees;
}

/* -------------------------------------------------------------------------
 * 5. Point d'entrée REST pour l'automatisation
 * ---------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
    register_rest_route( 'bonr/v1', '/depot-pdf', array(
        'methods'             => 'POST',
        'callback'            => 'bonr_depot_rest',
        'permission_callback' => 'bonr_depot_rest_autorisation',
    ) );
} );

/** Clé dédiée en en-tête, ou compte administrateur connecté. */
function bonr_depot_rest_autorisation( WP_REST_Request $request ) {
    if ( current_user_can( 'manage_woocommerce' ) ) {
        return true;
    }

    $fournie = (string) $request->get_header( 'x-bonr-cle' );
    if ( '' === $fournie && isset( $_SERVER['HTTP_X_BONR_CLE'] ) ) {
        $fournie = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_BONR_CLE'] ) );
    }
    $reference = (string) get_option( BONR_DEPOT_OPTION_CLE, '' );

    if ( '' !== $reference && '' !== $fournie && hash_equals( $reference, $fournie ) ) {
        return true;
    }

    return new WP_Error(
        'bonr_depot_refuse',
        'Clé de dépôt absente ou invalide (en-tête X-BONR-Cle).',
        array( 'status' => 401 )
    );
}

/**
 * Fichier entrant, quel que soit le mode d'envoi.
 *
 * Le pare-feu O2Switch (TigerProtect) supprime les pièces jointes multipart
 * destinées aux routes REST personnalisées : la requête arrive alors sans
 * $_FILES. On accepte donc trois formes, dans cet ordre :
 *   1. multipart, champ « fichier » ;
 *   2. corps brut (Content-Type: application/pdf) ;
 *   3. champ texte « fichier_base64 ».
 *
 * @return array|WP_Error Entrée de type $_FILES.
 */
function bonr_depot_fichier_entrant( WP_REST_Request $request ) {
    $fichiers = $request->get_file_params();
    if ( ! empty( $fichiers['fichier']['tmp_name'] ) ) {
        return $fichiers['fichier'];
    }

    $base64 = (string) $request->get_param( 'fichier_base64' );
    if ( '' !== $base64 ) {
        $donnees = base64_decode( preg_replace( '/\s+/', '', $base64 ), true );
        if ( false === $donnees ) {
            return new WP_Error( 'bonr_depot_fichier', 'Contenu base64 invalide.', array( 'status' => 400 ) );
        }
    } else {
        $donnees = (string) $request->get_body();
    }

    if ( '' === $donnees ) {
        return new WP_Error(
            'bonr_depot_fichier',
            'Aucun fichier reçu : envoyez le PDF en corps brut (Content-Type: application/pdf), en multipart (champ « fichier ») ou en base64 (champ « fichier_base64 »).',
            array( 'status' => 400 )
        );
    }

    $temporaire = wp_tempnam( 'bonr-depot.pdf' );
    if ( ! $temporaire ) {
        return new WP_Error( 'bonr_depot_ecriture', 'Impossible de créer un fichier temporaire.', array( 'status' => 500 ) );
    }
    if ( false === file_put_contents( $temporaire, $donnees ) ) {
        @unlink( $temporaire );
        return new WP_Error( 'bonr_depot_ecriture', 'Impossible d’écrire le fichier temporaire.', array( 'status' => 500 ) );
    }

    return array(
        'tmp_name'   => $temporaire,
        'error'      => 0,
        'size'       => strlen( $donnees ),
        'name'       => 'depot.pdf',
        'temporaire' => true,
    );
}

/** Réception d'un PDF envoyé par l'automatisation. */
function bonr_depot_rest( WP_REST_Request $request ) {
    try {
        $fichier = bonr_depot_fichier_entrant( $request );
        if ( is_wp_error( $fichier ) ) {
            return $fichier;
        }

        $remplacer = strtolower( (string) $request->get_param( 'remplacer' ) );
        $remplacer = ! in_array( $remplacer, array( '0', 'false', 'no', 'non' ), true );

        $resultat = bonr_depot_enregistrer(
            $fichier,
            (string) $request->get_param( 'produit' ),
            (string) $request->get_param( 'titre' ),
            $remplacer,
            'api'
        );

        if ( is_wp_error( $resultat ) ) {
            return $resultat;
        }

        return new WP_REST_Response( $resultat, 201 );
    } catch ( Throwable $e ) {
        return new WP_Error(
            'bonr_depot_exception',
            $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine(),
            array( 'status' => 500 )
        );
    }
}

/* -------------------------------------------------------------------------
 * 6. Écran d'administration « Produits → Dépôt PDF »
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=product',
        'Dépôt PDF',
        'Dépôt PDF',
        'manage_woocommerce',
        'bonr-depot-pdf',
        'bonr_depot_page_admin'
    );
} );

/** Nombre de produits publiés, et combien ont déjà un PDF. */
function bonr_depot_etat() {
    global $wpdb;
    $total = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
    );
    $avec = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
           INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
          WHERE p.post_type = 'product' AND p.post_status = 'publish'
            AND pm.meta_key = '_downloadable_files'
            AND pm.meta_value NOT IN ( '', 'a:0:{}' )"
    );
    return array( 'total' => $total, 'avec' => $avec );
}

/** Traitement du dépôt manuel. */
add_action( 'admin_post_bonr_depot_manuel', function () {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( 'Accès refusé.' );
    }
    check_admin_referer( 'bonr_depot_manuel' );

    $resultat = bonr_depot_enregistrer(
        isset( $_FILES['fichier'] ) ? $_FILES['fichier'] : null,
        isset( $_POST['produit'] ) ? wp_unslash( $_POST['produit'] ) : '',
        isset( $_POST['titre'] ) ? wp_unslash( $_POST['titre'] ) : '',
        ! empty( $_POST['remplacer'] ),
        'admin'
    );

    $args = array( 'page' => 'bonr-depot-pdf' );
    if ( is_wp_error( $resultat ) ) {
        $args['bonr_depot'] = 'erreur';
        $args['bonr_msg']   = rawurlencode( $resultat->get_error_message() );
    } else {
        $args['bonr_depot'] = 'ok';
        $args['bonr_msg']   = rawurlencode( $resultat['produit']['nom'] . ' — ' . $resultat['fichier']['nom'] );
    }

    wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php?post_type=product' ) ) );
    exit;
} );

/** Régénération de la clé. */
add_action( 'admin_post_bonr_depot_cle', function () {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( 'Accès refusé.' );
    }
    check_admin_referer( 'bonr_depot_cle' );
    bonr_depot_cle( true );
    wp_safe_redirect( add_query_arg( array( 'page' => 'bonr-depot-pdf' ), admin_url( 'edit.php?post_type=product' ) ) );
    exit;
} );

/** Écran de dépôt. */
function bonr_depot_page_admin() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( 'Accès refusé.' );
    }

    $cle     = bonr_depot_cle();
    $route   = rest_url( 'bonr/v1/depot-pdf' );
    $journal = get_option( BONR_DEPOT_OPTION_JOURNAL, array() );
    $etat    = bonr_depot_etat();

    echo '<div class="wrap">';
    echo '<h1>Dépôt des PDF de magazines</h1>';

    if ( isset( $_GET['bonr_depot'] ) && is_string( $_GET['bonr_depot'] ) ) {
        $etat_avis = 'ok' === sanitize_key( $_GET['bonr_depot'] ) ? 'success' : 'error';
        $message   = isset( $_GET['bonr_msg'] ) && is_string( $_GET['bonr_msg'] )
            ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['bonr_msg'] ) ) )
            : '';
        if ( 'success' === $etat_avis ) {
            $message = 'PDF déposé et rattaché au produit : ' . $message;
        }
        printf(
            '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
            esc_attr( $etat_avis ),
            esc_html( $message )
        );
    }

    printf(
        '<p style="font-size:14px">%d produit(s) publié(s), <strong>%d</strong> avec un PDF téléchargeable.</p>',
        (int) $etat['total'],
        (int) $etat['avec']
    );

    // --- Dépôt manuel -----------------------------------------------------
    echo '<h2>Déposer un PDF</h2>';
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data" style="max-width:720px">';
    wp_nonce_field( 'bonr_depot_manuel' );
    echo '<input type="hidden" name="action" value="bonr_depot_manuel">';
    echo '<table class="form-table" role="presentation"><tbody>';

    echo '<tr><th scope="row"><label for="bonr-produit">Produit</label></th><td>';
    echo '<select name="produit" id="bonr-produit" class="regular-text" required>';
    echo '<option value="">— Choisir un magazine —</option>';
    $produits = get_posts( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 500,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
    foreach ( $produits as $produit ) {
        printf(
            '<option value="%1$d">%2$s (%1$d)</option>',
            (int) $produit->ID,
            esc_html( get_the_title( $produit ) )
        );
    }
    echo '</select></td></tr>';

    echo '<tr><th scope="row"><label for="bonr-fichier">Fichier PDF</label></th><td>';
    echo '<input type="file" name="fichier" id="bonr-fichier" accept="application/pdf,.pdf" required>';
    echo '<p class="description">300 Mo maximum. Le fichier est stocké hors de la médiathèque publique.</p></td></tr>';

    echo '<tr><th scope="row"><label for="bonr-titre">Libellé</label></th><td>';
    echo '<input type="text" name="titre" id="bonr-titre" class="regular-text" placeholder="Vide = nom du produit">';
    echo '<p class="description">Nom affiché dans « Mon compte → Téléchargements ».</p></td></tr>';

    echo '<tr><th scope="row">Remplacement</th><td>';
    echo '<label><input type="checkbox" name="remplacer" value="1" checked> Remplacer les PDF déjà rattachés à ce produit</label>';
    echo '</td></tr>';

    echo '</tbody></table>';
    submit_button( 'Déposer le PDF' );
    echo '</form>';

    // --- Automatisation ---------------------------------------------------
    echo '<hr style="margin:32px 0">';
    echo '<h2>Automatisation</h2>';
    echo '<p>Point d’entrée à transmettre au prestataire qui publie les PDF :</p>';
    echo '<table class="form-table" role="presentation"><tbody>';
    echo '<tr><th scope="row">URL</th><td><code>' . esc_html( $route ) . '</code></td></tr>';
    echo '<tr><th scope="row">Méthode</th><td><code>POST</code> — <code>multipart/form-data</code></td></tr>';
    echo '<tr><th scope="row">En-tête</th><td><code>X-BONR-Cle: ' . esc_html( $cle ) . '</code></td></tr>';
    echo '<tr><th scope="row">Champs</th><td><code>fichier</code> (PDF, obligatoire) · <code>produit</code> (ID, SKU ou slug, obligatoire) · <code>titre</code> (facultatif) · <code>remplacer</code> (<code>1</code> par défaut)</td></tr>';
    echo '</tbody></table>';
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Générer une nouvelle clé ? L’automatisation actuelle cessera de fonctionner.\');">';
    wp_nonce_field( 'bonr_depot_cle' );
    echo '<input type="hidden" name="action" value="bonr_depot_cle">';
    submit_button( 'Générer une nouvelle clé', 'secondary', 'submit', false );
    echo '</form>';

    // --- Journal ----------------------------------------------------------
    echo '<hr style="margin:32px 0">';
    echo '<h2>Derniers dépôts</h2>';
    if ( ! is_array( $journal ) || ! $journal ) {
        echo '<p>Aucun dépôt enregistré pour le moment.</p>';
    } else {
        echo '<table class="widefat striped" style="max-width:960px"><thead><tr>';
        echo '<th>Date</th><th>Produit</th><th>Fichier</th><th>Taille</th><th>Source</th><th>Autorisations</th>';
        echo '</tr></thead><tbody>';
        foreach ( $journal as $ligne ) {
            printf(
                '<tr><td>%s</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%s</td><td>%d</td></tr>',
                esc_html( isset( $ligne['date'] ) ? $ligne['date'] : '' ),
                esc_html( isset( $ligne['nom'] ) ? $ligne['nom'] : '' ),
                esc_html( isset( $ligne['fichier'] ) ? $ligne['fichier'] : '' ),
                esc_html( size_format( isset( $ligne['octets'] ) ? (int) $ligne['octets'] : 0 ) ),
                esc_html( isset( $ligne['source'] ) ? $ligne['source'] : '' ),
                (int) ( isset( $ligne['commande'] ) ? $ligne['commande'] : 0 )
            );
        }
        echo '</tbody></table>';
    }

    echo '</div>';
}
