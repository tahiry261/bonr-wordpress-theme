<?php
/**
 * Colonne latérale — éditable depuis Apparence → Widgets.
 *
 * Deux zones :
 *  - « média à la une » : cartes empilables, autant que voulu ;
 *  - « compléments » : activités, galerie, promotion.
 * Tant qu'aucun widget n'est enregistré, la maquette V9 reste affichée.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$bonr_has_highlight = is_active_sidebar( 'bonr-rail-highlight' );
$bonr_has_extra     = is_active_sidebar( 'bonr-rail-extra' );
?>
<aside class="right-rail">
<?php if ( $bonr_has_highlight ) : ?>
  <?php dynamic_sidebar( 'bonr-rail-highlight' ); ?>
<?php else : ?>
  <section class="featured">
    <span class="eyebrow">LE MÉDIA À LA UNE</span>
    <a href="<?php echo esc_url( bonr_url( 'mag-arts-magazine' ) ); ?>">
      <div class="book-mockup"><img alt="Arts Magazine" src="<?php echo esc_url( BONR_URI . '/assets/img/arts-166.webp' ); ?>" loading="lazy" /></div>
      <strong>Arts Magazine</strong>
      <span>Découvrez le numéro →</span>
    </a>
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
