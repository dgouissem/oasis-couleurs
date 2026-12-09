<?php
/**
 * Oasis Couleurs child theme (parent: GeneratePress, free).
 *
 * Never edit GeneratePress itself: every change lives here or in the
 * printing-company-core plugin.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

define( 'OASIS_COULEURS_THEME_VERSION', '0.3.0' );
define( 'OASIS_COULEURS_DIR', get_stylesheet_directory() );
define( 'OASIS_COULEURS_URI', get_stylesheet_directory_uri() );

require_once OASIS_COULEURS_DIR . '/inc/setup.php';
require_once OASIS_COULEURS_DIR . '/inc/customizer.php';
require_once OASIS_COULEURS_DIR . '/inc/header.php';
require_once OASIS_COULEURS_DIR . '/inc/footer.php';
require_once OASIS_COULEURS_DIR . '/inc/content.php';
