<?php
/**
 * Pied de page V9 avec le guide « Sophie » — identique sur les 33 pages.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
</div><!-- /.central-column -->
<?php get_template_part( 'template-parts/rail' ); ?>
</div><!-- /.page-layout -->

<a class="tv-footer" href="<?php echo esc_url( bonr_url( 'tv' ) ); ?>" aria-label="Accéder à B TV">
  <img src="<?php echo esc_url( BONR_URI . '/assets/img/tv-bandeau.webp' ); ?>"
       alt="B TV — Reportages, enquêtes, documentaires, interviews" loading="lazy" />
</a>

<footer>
  <details class="sophie">
    <summary><img alt="Illustration du catalogue B ON R" src="<?php echo esc_url( BONR_URI . '/assets/img/sophie.webp' ); ?>" loading="lazy" /> Sophie · Votre guide</summary>
    <p>Comment puis-je vous aider sur cette page ?</p>
    <a href="<?php echo esc_url( bonr_url( 'podcasts' ) ); ?>">Trouver et écouter un épisode</a>
    <a href="<?php echo esc_url( bonr_url( 'boutique' ) ); ?>">Lire un magazine</a>
    <a href="<?php echo esc_url( bonr_url( 'club' ) . '#ulule' ); ?>">Soutenir nos productions</a>
    <a href="<?php echo esc_url( bonr_url( 'audience' ) ); ?>">Faire connaître ma marque</a>
    <small>Guide du catalogue public B ON R.</small>
    <form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
      <label for="sophie-q">Votre recherche</label>
      <input id="sophie-q" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Art, enquête, publicité…" required="" />
      <button>Rechercher</button>
    </form>
    <div aria-live="polite" id="answers"></div>
  </details>
  <b>B ON R</b> · Podcasts · Presse · TV <span>Maquette de préproduction — partenaires et audiences à confirmer.</span>
  <a href="mailto:contact@axala.fr">Contact</a>
</footer>

<?php
$bonr_magazines_offres = array(
    'arts-magazine'            => 'Arts Magazine',
    'artistes'                 => 'Artistes',
    'carnets-de-voyage'        => 'Carnets de voyage',
    'enquetes-criminelles'     => 'Enquêtes Criminelles',
    'food'                     => 'Food',
    'histoires-criminelles'    => 'Histoires Criminelles',
    'les-mysteres-de-lhistoire'=> 'Les Mystères de l’Histoire',
    'retro'                    => 'Rétro',
    'vivadeco'                 => 'VivaDéco',
);
$bonr_offres = array();
foreach ( $bonr_magazines_offres as $cat => $label ) {
    $pid = function_exists( 'bonr_dernier_numero_id' ) ? bonr_dernier_numero_id( $cat ) : 0;
    if ( ! $pid ) continue;
    $title = get_the_title( $pid );
    $num   = function_exists( 'bonr_numero_du_produit' ) ? bonr_numero_du_produit( $title ) : 0;
    $image = has_post_thumbnail( $pid )
        ? get_the_post_thumbnail_url( $pid, 'medium' )
        : bonr_cover_fallback( $cat );
    $price = '';
    if ( function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $pid );
        if ( $product ) $price = wp_strip_all_tags( html_entity_decode( $product->get_price_html(), ENT_QUOTES, 'UTF-8' ) );
    }
    $bonr_offres[] = array(
        'À lire',
        $label . ( $num ? ' n° ' . (int) $num : '' ),
        'Découvrez le dernier numéro de ' . $label . ' dans votre édition numérique.' . ( $price ? ' — ' . $price : '' ),
        $image,
        get_permalink( $pid ),
        'Découvrir le numéro',
    );
}
if ( ! $bonr_offres ) {
    $bonr_offres[] = array( 'À lire', 'Arts Magazine', 'Découvrez le dernier numéro d’Arts Magazine dans votre édition numérique.', BONR_URI . '/assets/img/arts-166.png', bonr_url( 'mag-arts-magazine' ), 'Découvrir le numéro' );
}
?>
<dialog id="offer-dialog" class="offer-dialog" closedby="any" aria-label="Suggestion B ON R"></dialog>
<script>
(function(){
  var offres = <?php echo wp_json_encode( $bonr_offers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
  var dialog = document.getElementById('offer-dialog');
  var dernier = -1;
  var timer;
  function stopped(){ try { return sessionStorage.getItem('bonrOffersOff') === '1'; } catch(e){ return false; } }
  function stop(){ try { sessionStorage.setItem('bonrOffersOff','1'); } catch(e){} }
  function tirer(){
    var i;
    do { i = Math.floor(Math.random() * offres.length); } while (offres.length > 1 && i === dernier);
    dernier = i;
    return offres[i];
  }
  function show(){
    if (stopped() || dialog.open || document.hidden || document.querySelector('.sophie[open]')) return;
    var o = tirer();
    dialog.replaceChildren();
    var close = document.createElement('button');
    close.type = 'button'; close.className = 'offer-close'; close.setAttribute('aria-label','Fermer la suggestion');
    close.textContent = '×';
    var visual = document.createElement('div'); visual.className = 'offer-visual';
    var mock = document.createElement('div'); mock.className = o[0] === 'À lire' ? 'offer-book' : 'offer-product';
    var img = document.createElement('img'); img.src = o[3]; img.alt = o[1];
    mock.appendChild(img); visual.appendChild(mock);
    var body = document.createElement('div'); body.className = 'offer-body';
    var small = document.createElement('small'); small.textContent = o[0];
    var h2 = document.createElement('h2'); h2.id = 'offer-title'; h2.textContent = o[1];
    var p = document.createElement('p'); p.textContent = o[2];
    var cta = document.createElement('a'); cta.className = 'btn'; cta.href = o[4]; cta.textContent = o[5] + ' →';
    var stopBtn = document.createElement('button'); stopBtn.type = 'button'; stopBtn.className = 'offer-stop'; stopBtn.textContent = 'Ne plus afficher';
    body.append(small, h2, p, cta, stopBtn);
    dialog.append(close, visual, body);
    close.onclick = function(){ dialog.close(); };
    stopBtn.onclick = function(){ stop(); dialog.close(); };
    dialog.showModal();
    close.focus();
  }
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    var dehors = function(e){ var r = dialog.getBoundingClientRect(); return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom; };
    var appuiDehors = false;
    dialog.addEventListener('pointerdown', function(e){ appuiDehors = dehors(e); });
    dialog.addEventListener('pointerup', function(e){ if (appuiDehors && dehors(e)) dialog.close(); });
  }
  timer = setTimeout(show, 60000);
  document.addEventListener('mouseout', function(e){ if (!e.relatedTarget && e.clientY <= 0) show(); });
})();
</script>
<script>
(function(){
  function wire(){
    document.querySelectorAll('.rail-controls [data-scroll]').forEach(function(b){
      if(b.dataset.railWired) return;
      var rail=b.parentElement.nextElementSibling;
      if(!rail||!rail.scrollBy) return;
      b.dataset.railWired='1';
      if(!b.getAttribute('aria-label')){
        b.setAttribute('aria-label', Number(b.dataset.scroll)<0 ? 'Séries précédentes' : 'Séries suivantes');
      }
      b.addEventListener('click',function(){
        rail.scrollBy({left:Number(b.dataset.scroll)*rail.clientWidth*0.8,
          behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
      });
    });
  }
  wire();
  document.addEventListener('DOMContentLoaded',wire);
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
