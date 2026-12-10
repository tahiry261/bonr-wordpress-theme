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
