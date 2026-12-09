<?php
/**
 * Content tweaks for the printing-company-core content types (archives shown as card grids).
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types displayed as card grids on their archive pages.
 */
function oasis_couleurs_grid_types(): array {
	return array( 'services', 'products', 'portfolio' );
}

/**
 * Whether the current page is an archive shown as a grid.
 */
function oasis_couleurs_is_grid_archive(): bool {
	return is_post_type_archive( oasis_couleurs_grid_types() ) || is_tax( array( 'pcc_product_cat', 'pcc_portfolio_cat' ) );
}

add_filter(
	'body_class',
	static function ( array $classes ) {
		if ( oasis_couleurs_is_grid_archive() ) {
			$classes[] = 'oc-grid-archive';
		}
		return $classes;
	}
);

/**
 * "Services" rather than "Archives: Services".
 */
add_filter(
	'get_the_archive_title_prefix',
	static function ( $prefix ) {
		return oasis_couleurs_is_grid_archive() ? '' : $prefix;
	}
);

/**
 * Under each archive card title: demo label (portfolio) or price label (products).
 */
add_action(
	'generate_after_entry_title',
	static function () {
		if ( is_singular() || ! function_exists( 'pcc_is_demo' ) ) {
			return;
		}
		$post = get_post();
		if ( ! $post ) {
			return;
		}
		if ( 'portfolio' === $post->post_type && pcc_is_demo( $post ) ) {
			echo PrintingCompanyCore\Frontend::demo_project_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the plugin.
		}
		if ( 'products' === $post->post_type ) {
			echo '<p class="pcc-card__price">' . esc_html( pcc_price_label( $post ) ) . '</p>';
		}
	}
);

/**
 * No author / date line on services, products and projects.
 */
add_filter(
	'generate_show_entry_meta',
	static function ( $show ) {
		return in_array( get_post_type(), oasis_couleurs_grid_types(), true ) ? false : $show;
	}
);
add_filter(
	'generate_footer_entry_meta_items',
	static function ( $items ) {
		return in_array( get_post_type(), oasis_couleurs_grid_types(), true ) ? array() : $items;
	}
);
