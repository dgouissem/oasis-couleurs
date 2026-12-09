<?php
/**
 * Title: Page d'accueil complète
 * Slug: oasis-couleurs/home
 * Categories: oasis-couleurs, featured
 * Keywords: accueil, page d'accueil
 * Block Types: core/post-content
 * Post Types: page
 * Description: Toutes les sections de l'accueil du cahier des charges, dans l'ordre : bannière, présentation, expertises, méthode, réalisations, appel à l'action.
 *
 * @package OasisCouleurs
 */

foreach ( array( 'hero', 'intro', 'expertise', 'process', 'portfolio', 'cta' ) as $oc_section ) {
	include __DIR__ . '/' . $oc_section . '.php';
	echo "\n\n";
}
