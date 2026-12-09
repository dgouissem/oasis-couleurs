<?php
/**
 * Title: Accueil – bannière principale
 * Slug: oasis-couleurs/hero
 * Categories: oasis-couleurs, banner
 * Keywords: accueil, hero, bannière
 * Description: Titre, sous-titre et deux boutons (services, devis). Textes du cahier des charges, modifiables.
 *
 * @package OasisCouleurs
 */

$oc_services_url = get_post_type_archive_link( 'services' ) ? get_post_type_archive_link( 'services' ) : home_url( '/services/' );
$oc_quote_url    = function_exists( 'pcc_quote_url' ) ? pcc_quote_url() : home_url( '/demander-un-devis/' );
?>
<!-- wp:group {"className":"oc-section oc-hero","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group oc-section oc-hero"><!-- wp:group {"className":"oc-hero__content","layout":{"type":"default"}} -->
<div class="wp-block-group oc-hero__content"><!-- wp:paragraph {"className":"oc-eyebrow"} -->
<p class="oc-eyebrow">Oasis Couleurs · Design &amp; Print</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Vos idées prennent des couleurs.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>De la création graphique à l'impression, Oasis Couleurs donne vie à vos projets de communication avec des solutions créatives, personnalisées et adaptées à vos besoins.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $oc_services_url ); ?>">Découvrir nos services</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $oc_quote_url ); ?>">Demander un devis</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
