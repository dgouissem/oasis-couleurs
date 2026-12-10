<?php
/**
 * Theme setup: translations, menus, assets, self-hosted fonts, editor, GeneratePress defaults.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_child_theme_textdomain( 'oasis-couleurs', OASIS_COULEURS_DIR . '/languages' );

		register_nav_menus(
			array(
				'footer' => __( 'Footer – links', 'oasis-couleurs' ),
				'legal'  => __( 'Footer – legal information', 'oasis-couleurs' ),
			)
		);

		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/css/fonts.css', 'assets/css/theme.css', 'assets/css/editor.css' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 360,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'editor-color-palette', oasis_couleurs_editor_palette() );
	},
	20
);

/**
 * Front-end styles. Order: GeneratePress > fonts > theme > (Arabic) RTL.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$version = OASIS_COULEURS_THEME_VERSION;
		wp_enqueue_style( 'oasis-couleurs-fonts', OASIS_COULEURS_URI . '/assets/css/fonts.css', array(), $version );
		wp_enqueue_style( 'oasis-couleurs', OASIS_COULEURS_URI . '/assets/css/theme.css', array( 'generate-style', 'oasis-couleurs-fonts' ), $version );
		wp_add_inline_style( 'oasis-couleurs', oasis_couleurs_color_css() );
		if ( is_rtl() ) {
			wp_enqueue_style( 'oasis-couleurs-rtl', OASIS_COULEURS_URI . '/assets/css/rtl.css', array( 'oasis-couleurs' ), $version );
		}
		// The plugin styles are themed by theme.css: load them after the plugin registered them.
		if ( wp_style_is( 'pcc-frontend', 'registered' ) ) {
			wp_enqueue_style( 'pcc-frontend' );
		}
	},
	20
);

/**
 * The block editor shows the fonts, sizes and shapes of the active style too.
 */
add_filter(
	'block_editor_settings_all',
	static function ( $settings ) {
		if ( is_array( $settings ) ) {
			$settings['styles']   = $settings['styles'] ?? array();
			$settings['styles'][] = array( 'css' => oasis_couleurs_color_css() );
		}
		return $settings;
	}
);

/**
 * Preload the main font for the current script (Latin or Arabic) to avoid a flash of fallback text.
 */
add_action(
	'wp_head',
	static function () {
		$files = array(
			'inter'            => 'inter-latin-wght-normal.woff2',
			'montserrat'       => 'montserrat-latin-wght-normal.woff2',
			'nunito'           => 'nunito-latin-wght-normal.woff2',
			'playfair'         => 'playfair-display-latin-wght-normal.woff2',
			'noto-sans-arabic' => 'noto-sans-arabic-arabic-wght-normal.woff2',
			'cairo'            => 'cairo-arabic-wght-normal.woff2',
			'noto-kufi-arabic' => 'noto-kufi-arabic-arabic-wght-normal.woff2',
		);
		$key   = (string) oasis_couleurs_setting( is_rtl() ? 'font_arabic' : 'font_body', is_rtl() ? 'noto-sans-arabic' : 'inter' );
		if ( ! isset( $files[ $key ] ) ) {
			return; // System font: nothing to download.
		}
		$font = $files[ $key ];
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin />' . "\n", esc_url( OASIS_COULEURS_URI . '/assets/fonts/' . $font ) );
	},
	2
);

/**
 * Favicon fallback (CMYK palm mark) while no Site Icon is set in Customize > Site Identity.
 */
add_action(
	'wp_head',
	static function () {
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" href="%s" type="image/svg+xml" />' . "\n", esc_url( OASIS_COULEURS_URI . '/assets/images/favicon.svg' ) );
		}
	}
);

/**
 * Block pattern category for the theme sections.
 */
add_action(
	'init',
	static function () {
		register_block_pattern_category( 'oasis-couleurs', array( 'label' => __( 'Oasis Couleurs', 'oasis-couleurs' ) ) );
	}
);

/**
 * GeneratePress defaults matching the brand (still editable in Customize).
 * Only keys that exist in GeneratePress are changed.
 *
 * @param array $defaults GeneratePress defaults.
 */
function oasis_couleurs_generate_defaults( $defaults ) {
	if ( ! is_array( $defaults ) ) {
		return $defaults;
	}
	if ( isset( $defaults['global_colors'] ) && is_array( $defaults['global_colors'] ) ) {
		$palette = array(
			'contrast'   => '#111111',
			'contrast-2' => '#3d3d3d',
			'contrast-3' => '#8c8f94',
			'base'       => '#ecece8',
			'base-2'     => '#f6f6f4',
			'base-3'     => '#ffffff',
			'accent'     => '#0477b3',
		);
		foreach ( $defaults['global_colors'] as $index => $color ) {
			if ( isset( $color['slug'], $palette[ $color['slug'] ] ) ) {
				$defaults['global_colors'][ $index ]['color'] = $palette[ $color['slug'] ];
			}
		}
	}
	foreach ( array(
		'hide_tagline'          => true,
		'container_width'       => 1200,
		'nav_alignment_setting' => 'right',
	) as $key => $value ) {
		if ( array_key_exists( $key, $defaults ) ) {
			$defaults[ $key ] = $value;
		}
	}
	return $defaults;
}
add_filter( 'generate_option_defaults', 'oasis_couleurs_generate_defaults' );

/**
 * Brand palette offered in the block editor (follows the Customizer colours).
 */
function oasis_couleurs_editor_palette(): array {
	$colors = oasis_couleurs_colors();
	return array(
		array(
			'name'  => __( 'Cyan', 'oasis-couleurs' ),
			'slug'  => 'oc-cyan',
			'color' => $colors['cyan'],
		),
		array(
			'name'  => __( 'Magenta', 'oasis-couleurs' ),
			'slug'  => 'oc-magenta',
			'color' => $colors['magenta'],
		),
		array(
			'name'  => __( 'Yellow', 'oasis-couleurs' ),
			'slug'  => 'oc-yellow',
			'color' => $colors['yellow'],
		),
		array(
			'name'  => __( 'Black', 'oasis-couleurs' ),
			'slug'  => 'oc-black',
			'color' => $colors['black'],
		),
		array(
			'name'  => __( 'Buttons', 'oasis-couleurs' ),
			'slug'  => 'oc-button',
			'color' => $colors['button'],
		),
		array(
			'name'  => __( 'Links', 'oasis-couleurs' ),
			'slug'  => 'oc-link',
			'color' => $colors['link'],
		),
		array(
			'name'  => __( 'Light grey', 'oasis-couleurs' ),
			'slug'  => 'oc-light',
			'color' => '#f6f6f4',
		),
		array(
			'name'  => __( 'White', 'oasis-couleurs' ),
			'slug'  => 'oc-white',
			'color' => '#ffffff',
		),
	);
}
