<?php
/**
 * WP-CLI commands: wp pcc <command>.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Manage Oasis Couleurs initial and demonstration content.
 */
final class CLI {

	/**
	 * Create the French, English and Arabic languages in Polylang and apply the recommended settings.
	 * Run it before "wp pcc seed", in a separate command.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pcc languages
	 */
	public function languages(): void {
		foreach ( Multilingual::setup( Content::structure()['languages'] ) as $line ) {
			\WP_CLI::log( $line );
		}
		\WP_CLI::success( sprintf( 'Languages: %s.', implode( ', ', Multilingual::languages() ) ) );
	}

	/**
	 * Import the initial content in every configured language (pages, services, categories, menus,
	 * tagline, SEO titles and descriptions) and the demonstration content.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pcc seed
	 */
	public function seed(): void {
		$created = Demo::import();
		\WP_CLI::success( sprintf( '%d item(s) created in: %s.', $created, implode( ', ', Content::target_languages() ) ) );
	}

	/**
	 * Show, hide or delete demonstration content.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : show, hide, delete or status.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pcc demo hide
	 *     wp pcc demo delete
	 *
	 * @param array $args Arguments.
	 */
	public function demo( array $args ): void {
		switch ( $args[0] ?? 'status' ) {
			case 'show':
				Settings::set( 'show_demo', 1 );
				\WP_CLI::success( 'Demonstration content is visible.' );
				break;
			case 'hide':
				Settings::set( 'show_demo', 0 );
				\WP_CLI::success( 'Demonstration content is hidden from the public site.' );
				break;
			case 'delete':
				\WP_CLI::confirm( 'Delete all demonstration content permanently?' );
				\WP_CLI::success( sprintf( '%d item(s) deleted.', Demo::delete() ) );
				break;
			default:
				\WP_CLI::log( sprintf( '%d demonstration item(s), %s.', Demo::count(), pcc_show_demo() ? 'visible' : 'hidden' ) );
		}
	}
}
