<?php
/**
 * Theme settings: reads the style chosen in Oasis Couleurs > Site appearance
 * (printing-company-core plugin) and turns it into CSS. Without the plugin, a small
 * Customizer section (Appearance > Customize > Oasis Couleurs) edits the colours
 * and header options.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default colours. CMYK values picked from the logo; "button" and "link" are darker
 * shades of magenta and cyan that keep a WCAG AA contrast ratio (≥ 4.5:1) with white.
 */
function oasis_couleurs_default_colors(): array {
	return array(
		'cyan'    => '#08a2ed',
		'magenta' => '#f50683',
		'yellow'  => '#fad20f',
		'black'   => '#111111',
		'button'  => '#c8056b',
		'link'    => '#0477b3',
	);
}

/**
 * One theme setting. With the printing-company-core plugin, settings come from the style
 * shown to the visitor (Oasis Couleurs > Site appearance: styles that can be created,
 * previewed and switched). Without it, the few settings of the Customizer section
 * below are used and everything else keeps its default.
 *
 * @param string $key     Setting key (cyan, font_body, header_cta…).
 * @param mixed  $default Default value.
 * @return mixed
 */
function oasis_couleurs_setting( string $key, $default = null ) {
	if ( function_exists( 'pcc_style_value' ) ) {
		return pcc_style_value( $key, $default );
	}
	$theme_mods = array(
		'header_cta'       => 'oc_header_cta',
		'header_languages' => 'oc_header_languages',
		'logo_subtitle'    => 'oc_logo_subtitle',
	);
	if ( array_key_exists( $key, oasis_couleurs_default_colors() ) ) {
		return get_theme_mod( 'oc_color_' . $key, $default );
	}
	return isset( $theme_mods[ $key ] ) ? get_theme_mod( $theme_mods[ $key ], $default ) : $default;
}

/**
 * Free text of the current style (translated by Polylang), or the fallback when empty.
 *
 * @param string $key      Setting key.
 * @param string $fallback Translated default text.
 */
function oasis_couleurs_text( string $key, string $fallback ): string {
	$value = function_exists( 'pcc_style_text' ) ? pcc_style_text( $key ) : '';
	return '' !== trim( $value ) ? $value : $fallback;
}

/**
 * Current colours (sanitised, with defaults).
 */
function oasis_couleurs_colors(): array {
	$colors = array();
	foreach ( oasis_couleurs_default_colors() as $key => $default ) {
		$value          = sanitize_hex_color( (string) oasis_couleurs_setting( $key, $default ) );
		$colors[ $key ] = $value ? $value : $default;
	}
	return $colors;
}

/**
 * Self-hosted fonts that a style can pick (declared in assets/css/fonts.css; a browser
 * only downloads the files of the fonts actually used).
 */
function oasis_couleurs_font_stacks(): array {
	$sans = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
	$arab = '"Segoe UI", Tahoma, "Geeza Pro", sans-serif';
	return array(
		'inter'            => '"Inter Variable", "Inter", ' . $sans,
		'montserrat'       => '"Montserrat Variable", "Montserrat", ' . $sans,
		'nunito'           => '"Nunito Variable", "Nunito", ' . $sans,
		'playfair'         => '"Playfair Display Variable", "Playfair Display", Georgia, "Times New Roman", serif',
		'system'           => $sans,
		'noto-sans-arabic' => '"Noto Sans Arabic Variable", "Noto Sans Arabic", ' . $arab,
		'cairo'            => '"Cairo Variable", "Cairo", ' . $arab,
		'noto-kufi-arabic' => '"Noto Kufi Arabic Variable", "Noto Kufi Arabic", ' . $arab,
		'system-arabic'    => $arab,
	);
}

/**
 * Font stack for a setting value.
 *
 * @param string $font     Font key.
 * @param string $fallback Key used when unknown.
 */
function oasis_couleurs_font_stack( string $font, string $fallback ): string {
	$stacks = oasis_couleurs_font_stacks();
	return $stacks[ $font ] ?? $stacks[ $fallback ];
}

/**
 * Integer setting clamped to a range.
 *
 * @param string $key     Key.
 * @param int    $default Default.
 * @param int    $min     Minimum.
 * @param int    $max     Maximum.
 */
function oasis_couleurs_int( string $key, int $default, int $min, int $max ): int {
	$value = oasis_couleurs_setting( $key, $default );
	return is_numeric( $value ) ? max( $min, min( $max, (int) $value ) ) : $default;
}

/**
 * Relative luminance (WCAG) of a hex colour.
 *
 * @param string $hex Colour.
 */
function oasis_couleurs_luminance( string $hex ): float {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$channels = array();
	foreach ( array( 0, 2, 4 ) as $offset ) {
		$c          = hexdec( substr( $hex, $offset, 2 ) ) / 255;
		$channels[] = $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
	}
	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * Black or white text, whichever reads best on a background.
 *
 * @param string $background Background colour.
 */
function oasis_couleurs_text_on( string $background ): string {
	$l          = oasis_couleurs_luminance( $background );
	$with_white = 1.05 / ( $l + 0.05 );
	$with_black = ( $l + 0.05 ) / 0.05;
	return $with_white >= $with_black ? '#ffffff' : '#111111';
}

/**
 * CSS custom properties and rules of the current style (colours, fonts, sizes, shapes,
 * sticky header…), printed right after theme.css.
 */
function oasis_couleurs_color_css(): string {
	$c       = oasis_couleurs_colors();
	$body    = (string) oasis_couleurs_setting( 'font_body', 'inter' );
	$heading = (string) oasis_couleurs_setting( 'font_headings', 'same' );
	$arabic  = (string) oasis_couleurs_setting( 'font_arabic', 'noto-sans-arabic' );
	$radius  = oasis_couleurs_int( 'radius', 14, 0, 32 );
	$shapes  = array(
		'pill'    => '999px',
		'rounded' => '10px',
		'square'  => '2px',
	);
	$shape   = (string) oasis_couleurs_setting( 'button_shape', 'pill' );

	$css  = sprintf(
		':root{--oc-cyan:%1$s;--oc-magenta:%2$s;--oc-yellow:%3$s;--oc-black:%4$s;--oc-button:%5$s;--oc-button-text:%6$s;--oc-link:%7$s;--oc-black-text:%8$s;',
		$c['cyan'],
		$c['magenta'],
		$c['yellow'],
		$c['black'],
		$c['button'],
		oasis_couleurs_text_on( $c['button'] ),
		$c['link'],
		oasis_couleurs_text_on( $c['black'] )
	);
	$css .= '--oc-font:' . oasis_couleurs_font_stack( $body, 'inter' ) . ';';
	$css .= '--oc-font-headings:' . ( 'same' === $heading ? 'var(--oc-font)' : oasis_couleurs_font_stack( $heading, 'inter' ) ) . ';';
	$css .= '--oc-font-ar:' . oasis_couleurs_font_stack( 'system' === $arabic ? 'system-arabic' : $arabic, 'noto-sans-arabic' ) . ';';
	$css .= '--oc-font-size:' . oasis_couleurs_int( 'font_size', 17, 15, 21 ) . 'px;';
	$css .= '--oc-heading-weight:' . oasis_couleurs_int( 'heading_weight', 750, 400, 900 ) . ';';
	$css .= '--oc-radius:' . $radius . 'px;--oc-radius-lg:' . ( $radius * 2 ) . 'px;';
	$css .= '--oc-button-radius:' . ( $shapes[ $shape ] ?? '999px' ) . ';';
	$css .= '}';

	$width = oasis_couleurs_int( 'container_width', 0, 0, 1600 );
	if ( $width >= 960 ) {
		$css .= 'body .grid-container,.site.grid-container{max-width:' . $width . 'px;}';
	}
	if ( ! oasis_couleurs_setting( 'cmyk_stripe', true ) ) {
		$css .= '.site-header::after,.site-footer::before{display:none;}';
	}
	if ( oasis_couleurs_setting( 'header_sticky', false ) ) {
		$css .= '.site-header{position:sticky;top:var(--wp-admin--admin-bar--height,0px);z-index:100;}';
	}
	$bar = sanitize_hex_color( (string) oasis_couleurs_setting( 'announcement_color', '#fad20f' ) );
	if ( $bar ) {
		$css .= '.oc-announcement{background:' . $bar . ';color:' . oasis_couleurs_text_on( $bar ) . ';}';
	}
	return $css;
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'oasis_couleurs',
			array(
				'title'       => __( 'Oasis Couleurs', 'oasis-couleurs' ),
				'description' => __( 'Brand colours and header button. Logo and favicon: "Site Identity" section. Without a logo, a provisional logo (CMYK palm + site title) is displayed.', 'oasis-couleurs' ),
				'priority'    => 25,
			)
		);

		$labels = array(
			'cyan'    => __( 'Cyan (decorations)', 'oasis-couleurs' ),
			'magenta' => __( 'Magenta (decorations)', 'oasis-couleurs' ),
			'yellow'  => __( 'Yellow (decorations)', 'oasis-couleurs' ),
			'black'   => __( 'Black (text, footer)', 'oasis-couleurs' ),
			'button'  => __( 'Buttons', 'oasis-couleurs' ),
			'link'    => __( 'Links', 'oasis-couleurs' ),
		);
		foreach ( oasis_couleurs_default_colors() as $key => $default ) {
			$wp_customize->add_setting(
				'oc_color_' . $key,
				array(
					'default'           => $default,
					'sanitize_callback' => 'sanitize_hex_color',
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					'oc_color_' . $key,
					array(
						'label'       => $labels[ $key ],
						'section'     => 'oasis_couleurs',
						'description' => in_array( $key, array( 'button', 'link' ), true ) ? __( 'Keep a dark enough colour so that text stays readable (contrast 4.5:1).', 'oasis-couleurs' ) : '',
					)
				)
			);
		}

		$wp_customize->add_setting(
			'oc_header_cta',
			array(
				'default'           => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		$wp_customize->add_control(
			'oc_header_cta',
			array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the "Get a Quote" button in the header', 'oasis-couleurs' ),
				'section' => 'oasis_couleurs',
			)
		);

		$wp_customize->add_setting(
			'oc_header_languages',
			array(
				'default'           => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		$wp_customize->add_control(
			'oc_header_languages',
			array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the language switcher in the header (requires Polylang)', 'oasis-couleurs' ),
				'section' => 'oasis_couleurs',
			)
		);
	}
);
