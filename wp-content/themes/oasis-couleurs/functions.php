<?php
/**
 * Thème enfant Oasis Couleurs.
 *
 * Étape 1 : squelette uniquement (chargement des styles et traductions).
 * La mise en page, les réglages de couleurs et l'adaptation RTL complète
 * arrivent à l'étape 2.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

define( 'OASIS_COULEURS_THEME_VERSION', '0.1.0' );

add_action(
	'after_setup_theme',
	static function () {
		load_child_theme_textdomain( 'oasis-couleurs', get_stylesheet_directory() . '/languages' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'oasis-couleurs',
			get_stylesheet_uri(),
			array( 'generate-style' ),
			OASIS_COULEURS_THEME_VERSION
		);
	},
	20
);
