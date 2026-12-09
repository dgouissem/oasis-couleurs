<?php
/**
 * Title: Accueil – présentation
 * Slug: oasis-couleurs/intro
 * Categories: oasis-couleurs, text
 * Keywords: présentation, à propos
 * Description: « La créativité au service de votre communication », texte et bouton « En savoir plus ».
 *
 * @package OasisCouleurs
 */

$oc_about_url = function_exists( 'pcc_page_url' ) ? pcc_page_url( 'about' ) : home_url( '/a-propos/' );
?>
<!-- wp:group {"className":"oc-section","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group oc-section"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%"><!-- wp:paragraph {"className":"oc-eyebrow"} -->
<p class="oc-eyebrow">Notre approche</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">La créativité au service de votre communication</h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:paragraph -->
<p>Chez Oasis Couleurs, nous croyons qu'une communication réussie commence par une idée bien conçue et prend toute sa dimension grâce à une réalisation de qualité.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Nous vous accompagnons dans la création de votre identité visuelle, la conception de vos supports graphiques et la réalisation de vos projets d'impression.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Notre objectif est de transformer vos idées en supports visuels qui valorisent votre image et transmettent efficacement votre message.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $oc_about_url ); ?>">En savoir plus</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
