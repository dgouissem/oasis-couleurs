<?php
/**
 * Title: Appel à l'action – devis
 * Slug: oasis-couleurs/cta
 * Categories: oasis-couleurs, call-to-action
 * Keywords: devis, contact, appel à l'action
 * Description: « Vous avez un projet en tête ? » et bouton « Obtenir un devis ».
 *
 * @package OasisCouleurs
 */

$oc_quote_url = function_exists( 'pcc_quote_url' ) ? pcc_quote_url() : home_url( '/demander-un-devis/' );
?>
<!-- wp:group {"className":"oc-section oc-cta","layout":{"type":"constrained","contentSize":"760px"}} -->
<div class="wp-block-group oc-section oc-cta"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Vous avez un projet en tête ?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Parlez-nous de vos idées. Nous vous aiderons à identifier les solutions graphiques et imprimées adaptées à votre projet.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $oc_quote_url ); ?>">Obtenir un devis</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
