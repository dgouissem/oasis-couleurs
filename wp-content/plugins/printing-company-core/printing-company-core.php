<?php
/**
 * Plugin Name:       Printing Company Core
 * Plugin URI:        https://oasiscouleurs.com
 * Description:       Fonctionnalités métier d'Oasis Couleurs : services, produits, réalisations, témoignages, demandes de devis et de contact, pièces jointes sécurisées, tableau de bord, contenus de démonstration et styles du site (apparence modifiable et commutable depuis l'administration).
 * Version:           0.4.1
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

define( 'PCC_VERSION', '0.4.1' );
define( 'PCC_FILE', __FILE__ );
define( 'PCC_PATH', plugin_dir_path( __FILE__ ) );
define( 'PCC_URL', plugin_dir_url( __FILE__ ) );

require_once PCC_PATH . 'includes/helpers.php';
require_once PCC_PATH . 'includes/class-post-types.php';
require_once PCC_PATH . 'includes/class-fields.php';
require_once PCC_PATH . 'includes/class-settings.php';
require_once PCC_PATH . 'includes/class-uploads.php';
require_once PCC_PATH . 'includes/class-forms.php';
require_once PCC_PATH . 'includes/class-quotes-admin.php';
require_once PCC_PATH . 'includes/class-dashboard.php';
require_once PCC_PATH . 'includes/class-blocks.php';
require_once PCC_PATH . 'includes/class-multilingual.php';
require_once PCC_PATH . 'includes/class-content.php';
require_once PCC_PATH . 'includes/class-seo.php';
require_once PCC_PATH . 'includes/class-placeholders.php';
require_once PCC_PATH . 'includes/class-demo.php';
require_once PCC_PATH . 'includes/class-frontend.php';
require_once PCC_PATH . 'includes/class-privacy.php';
require_once PCC_PATH . 'includes/class-theme-styles.php';

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'printing-company-core', false, dirname( plugin_basename( PCC_FILE ) ) . '/languages' );
	},
	1
);

PrintingCompanyCore\Post_Types::init();
PrintingCompanyCore\Fields::init();
PrintingCompanyCore\Settings::init();
PrintingCompanyCore\Uploads::init();
PrintingCompanyCore\Forms::init();
PrintingCompanyCore\Quotes_Admin::init();
PrintingCompanyCore\Dashboard::init();
PrintingCompanyCore\Demo::init();
PrintingCompanyCore\Frontend::init();
PrintingCompanyCore\Privacy::init();
PrintingCompanyCore\Multilingual::init();
PrintingCompanyCore\SEO::init();
PrintingCompanyCore\Placeholders::init();
PrintingCompanyCore\Theme_Styles::init();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once PCC_PATH . 'includes/class-cli.php';
	WP_CLI::add_command( 'pcc', 'PrintingCompanyCore\CLI' );
}

// Upgrade routine: also runs when the plugin was already active before an update (capabilities, folders, rewrite rules).
add_action(
	'init',
	static function () {
		if ( get_option( 'pcc_version' ) !== PCC_VERSION ) {
			PrintingCompanyCore\Post_Types::activate();
			update_option( 'pcc_version', PCC_VERSION );
		}
	},
	99
);

register_activation_hook( PCC_FILE, array( 'PrintingCompanyCore\Post_Types', 'activate' ) );
register_deactivation_hook( PCC_FILE, array( 'PrintingCompanyCore\Post_Types', 'deactivate' ) );
