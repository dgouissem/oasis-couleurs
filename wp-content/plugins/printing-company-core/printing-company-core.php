<?php
/**
 * Plugin Name:       Printing Company Core
 * Plugin URI:        https://oasiscouleurs.com
 * Description:       Fonctionnalités métier d'Oasis Couleurs : services, produits, réalisations, témoignages et demandes de devis.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            Oasis Couleurs
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       printing-company-core
 * Domain Path:       /languages
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

define( 'PCC_VERSION', '0.1.0' );
define( 'PCC_FILE', __FILE__ );
define( 'PCC_PATH', plugin_dir_path( __FILE__ ) );
define( 'PCC_URL', plugin_dir_url( __FILE__ ) );

/*
 * Étape 1 : squelette uniquement. Les modules ci-dessous seront ajoutés à l'étape 2
 * (voir docs/technical-brief.md, section « Architecture ») :
 *   - includes/post-types/  services, products, portfolio, testimonials, quote_requests
 *   - includes/fields/      champs personnalisés (meta boxes natives)
 *   - includes/forms/       formulaires devis + contact, anti-spam, pièces jointes sécurisées
 *   - includes/admin/       tableau de bord, statuts des devis, réglages entreprise
 *   - includes/demo/        contenus de démonstration activables / désactivables
 */

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'printing-company-core', false, dirname( plugin_basename( PCC_FILE ) ) . '/languages' );
	}
);
