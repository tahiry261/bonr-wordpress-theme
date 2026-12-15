<?php
/**
 * Colonne latérale.
 *
 * Accueil : une seule carte, le dernier numéro d'Arts Magazine, avec contenu
 * pleine largeur. Autres pages : carrousel dynamique conservé + les deux blocs
 * éditoriaux de la maquette (activités médias et galerie d'art).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$bonr_has_highlight = is_active_sidebar( 'bonr-rail-highlight' );
$bonr_has_extra     = is_active_sidebar( 'bonr-rail-extra' );

$bonr_magazines = array(
    'arts-magazine'        => 'Arts Magazine',
    'enquetes-criminelles' => 'Enquêtes Criminelles',
    'vivadeco'             => 'VivaDéco',
);

/** Construit une carte numéro à partir d'une catégorie magazine. */
function bonr_rail_card_pour_magazine( $slug, $label ) {
    $pid = function_exists( 'bonr_dernier_produit_magazine' ) ? bonr_dernier_produit_magazine( $slug ) : 0;
    if ( ! $pid ) {
        return null;
    }
    $title = get_the_title( $pid );
    $num   = function_exists( 'bonr_numero_produit_affiche' ) ? bonr_numero_produit_affiche( $pid, $title ) : 0;
    $thumb = has_post_thumbnail( $pid )
        ? get_the_post_thumbnail( $pid, 'medium', array( 'loading' => 'lazy', 'alt' => esc_attr( $title ) ) )
        : '<img src="' . esc_url( bonr_cover_fallback( $slug ) ) . '" alt="' . esc_attr( $title ) . '" loading="lazy" />';
    $price = '';
    if ( function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $pid );
        if ( $product ) {
            $price = wp_strip_all_tags( html_entity_decode( $product->get_price_html(), ENT_QUOTES, 'UTF-8' ) );
        }
    }
    return array(
        'eyebrow' => 'DERNIER NUMÉRO',
        'heading' => $label . ( $num ? ' n° ' . (int) $num : '' ),
        'image'   => $thumb,
        'detail'  => $price ? esc_html( $price ) : 'Voir le numéro',
        'link'    => get_permalink( $pid ),
        'cta'     => $num ? 'Acheter le n° ' . (int) $num . ' →' : 'Découvrir le magazine →',
    );
}

/* -------------------------------------------------------------------------
 * ACCUEIL : une seule carte en haut à droite, le reste en pleine largeur.
 * ---------------------------------------------------------------------- */
if ( is_front_page() ) :
    $bonr_home_card = bonr_rail_card_pour_magazine( 'arts-magazine', 'Arts Magazine' );
    if ( $bonr_home_card ) : ?>
        <aside class="right-rail homepage-rail">
            <article class="featured rail-card">
                <span class="eyebrow"><?php echo esc_html( $bonr_home_card['eyebrow'] ); ?></span>
                <a href="<?php echo esc_url( $bonr_home_card['link'] ); ?>">
                    <div class="book-mockup"><?php echo $bonr_home_card['image']; ?></div>
                    <strong><?php echo esc_html( $bonr_home_card['heading'] ); ?></strong>
                    <span><?php echo esc_html( $bonr_home_card['detail'] ); ?></span>
                    <span class="rail-cta"><?php echo esc_html( $bonr_home_card['cta'] ); ?></span>
                </a>
            </article>
        </aside>
    <?php endif;
    return;
endif;

/* -------------------------------------------------------------------------
 * AUTRES PAGES : carrousel existant + deux blocs de la maquette.
 * ---------------------------------------------------------------------- */
$bonr_cards = array();
foreach ( $bonr_magazines as $slug => $label ) {
    $card = bonr_rail_card_pour_magazine( $slug, $label );
    if ( $card ) {
        $bonr_cards[] = $card;
    }
}

$bonr_post = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 1 ) );
if ( $bonr_post ) {
    $p = $bonr_post[0];
    $thumb = has_post_thumbnail( $p )
        ? get_the_post_thumbnail( $p, 'medium', array( 'loading' => 'lazy', 'alt' => esc_attr( get_the_title( $p ) ) ) )
        : '<img src="' . esc_url( BONR_URI . '/assets/img/studio.png' ) . '" alt="" loading="lazy" />';
    $bonr_cards[] = array(
        'eyebrow' => 'À LIRE DANS LE JOURNAL',
        'heading' => get_the_title( $p ),
        'image'   => $thumb,
        'detail'  => 'Enquêtes, coulisses et grands entretiens',
        'link'    => get_permalink( $p ),
        'cta'     => 'Lire l’article →',
    );
}
$bonr_total = count( $bonr_cards );
?>
<aside class="right-rail">
<?php if ( $bonr_has_highlight ) : ?>
  <?php dynamic_sidebar( 'bonr-rail-highlight' ); ?>
<?php endif; ?>

<?php if ( $bonr_cards ) : ?>
  <section class="rail-carousel" aria-roledescription="carousel" aria-label="À la une de B ON R">
    <div class="rail-carousel-controls">
      <button type="button" class="rail-prev" aria-label="Carte précédente">←</button>
      <button type="button" class="rail-next" aria-label="Carte suivante">→</button>
    </div>
    <div class="rail-carousel-track" role="group" aria-label="Cartes à la une" tabindex="0">
      <?php foreach ( $bonr_cards as $i => $card ) : ?>
        <article class="featured rail-card" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( '%d sur %d', $i + 1, $bonr_total ) ); ?>">
          <span class="eyebrow"><?php echo esc_html( $card['eyebrow'] ); ?></span>
          <a href="<?php echo esc_url( $card['link'] ); ?>">
            <div class="book-mockup"><?php echo $card['image']; ?></div>
            <strong><?php echo esc_html( $card['heading'] ); ?></strong>
            <span><?php echo esc_html( $card['detail'] ); ?></span>
            <span class="rail-cta"><?php echo esc_html( $card['cta'] ); ?></span>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="rail-status visually-hidden" role="status" aria-live="polite"></p>
    <nav class="rail-carousel-markers" aria-label="Choisir une carte">
      <?php for ( $i = 1; $i <= $bonr_total; $i++ ) : ?>
        <button type="button" data-marker="<?php echo (int) $i; ?>" data-marker-name="Aller à la carte <?php echo (int) $i; ?>" aria-label="Aller à la carte <?php echo (int) $i; ?>"<?php echo 1 === $i ? ' aria-current="true"' : ''; ?>><?php echo (int) $i; ?></button>
      <?php endfor; ?>
    </nav>
  </section>
<?php endif; ?>

<?php if ( $bonr_has_extra ) : ?>
  <?php dynamic_sidebar( 'bonr-rail-extra' ); ?>
<?php else : ?>
  <div class="sidead">
    <img alt="B ON R" src="<?php echo esc_url( BONR_URI . '/assets/img/nav-logo.webp' ); ?>" loading="lazy" />
    <h3>Nos activités médias</h3>
    <ul>
      <li>Podcasts natifs</li>
      <li>Podcasts de marque</li>
      <li>Magazines</li>
      <li>B TV</li>
      <li>Éditions spéciales</li>
      <li>Productions audiovisuelles</li>
    </ul>
    <a class="btn" href="<?php echo esc_url( bonr_url( 'audience' ) ); ?>">Nos solutions →</a>
    <a class="btn orange" href="<?php echo esc_url( bonr_url( 'boutique' ) ); ?>">La boutique →</a>
    <a class="btn secondary" href="<?php echo esc_url( bonr_url( 'galerie' ) ); ?>">La galerie d’art →</a>
    <a class="btn secondary" href="<?php echo esc_url( bonr_url( 'presse' ) ); ?>">Voir tous nos magazines →</a>
  </div>

  <section class="sidead art-advert">
    <img alt="Œuvre de la collection" src="<?php echo esc_url( BONR_URI . '/assets/img/galerie/oeuvre-03.webp' ); ?>" loading="lazy" />
    <small>GALERIE D’ART</small>
    <h3>L’art au cœur de votre entreprise</h3>
    <p>Découvrez notre collection et nos solutions de leasing artistique.</p>
    <a class="btn" href="<?php echo esc_url( bonr_url( 'galerie' ) ); ?>">Découvrir les œuvres →</a>
    <a class="btn secondary" href="mailto:contact@axala.fr?subject=Leasing%20artistique">Être contacté →</a>
  </section>
<?php endif; ?>
</aside>
