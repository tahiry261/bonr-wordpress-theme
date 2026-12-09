<?php
/**
 * Résultats de recherche publics : articles, pages/séries podcast et produits.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$q = get_search_query();
$groups = array(
    'post'    => array( 'label' => 'Articles', 'items' => array() ),
    'page'    => array( 'label' => 'Pages et séries podcast', 'items' => array() ),
    'product' => array( 'label' => 'Magazines et boutique', 'items' => array() ),
);
if ( have_posts() ) {
    while ( have_posts() ) {
        the_post();
        $type = get_post_type();
        if ( ! isset( $groups[ $type ] ) ) {
            $type = 'page';
        }
        $groups[ $type ]['items'][] = array(
            'title'   => get_the_title(),
            'link'    => get_permalink(),
            'excerpt' => wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 24, '…' ),
            'thumb'   => bonr_post_image( get_the_ID(), 'thumbnail' ),
        );
    }
}
$total = 0;
foreach ( $groups as $g ) {
    $total += count( $g['items'] );
}
?>
<section class="hero"><div>
  <h1>Recherche</h1>
  <p><?php echo $total ? esc_html( sprintf( '%d résultat(s) pour « %s »', $total, $q ) ) : esc_html( sprintf( 'Aucun résultat pour « %s »', $q ) ); ?></p>
</div></section>

<main class="wrap">
  <form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" class="jrn-filters">
    <label class="screen-reader-text" for="search-page-q">Votre recherche</label>
    <input id="search-page-q" type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="Art, enquête, magazine, podcast…" />
    <button class="btn" type="submit">Rechercher</button>
  </form>

<?php if ( ! $total ) : ?>
  <p>Essayez un autre mot-clé, ou parcourez <a href="<?php echo esc_url( bonr_url( 'journal' ) ); ?>">le Journal</a>, <a href="<?php echo esc_url( bonr_url( 'presse' ) ); ?>">les magazines</a> et <a href="<?php echo esc_url( bonr_url( 'podcasts' ) ); ?>">les podcasts</a>.</p>
<?php else : ?>
  <?php foreach ( $groups as $key => $g ) : ?>
    <?php if ( ! $g['items'] ) continue; ?>
    <h2><?php echo esc_html( $g['label'] ); ?> <small>(<?php echo count( $g['items'] ); ?>)</small></h2>
    <?php foreach ( $g['items'] as $item ) : ?>
      <div class="line">
        <img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" loading="lazy" />
        <div>
          <h3><a href="<?php echo esc_url( $item['link'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
          <?php if ( $item['excerpt'] ) : ?><p><?php echo esc_html( $item['excerpt'] ); ?></p><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
<?php endif; ?>
</main>
<?php get_footer();
