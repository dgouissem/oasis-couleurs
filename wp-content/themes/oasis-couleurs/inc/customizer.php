<?php
/**
 * Customizer: brand colours and header button, editable without code
 * (Appearance > Customize > Oasis Couleurs).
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
 * Current colours (theme mods, sanitised, with defaults).
 */
function oasis_couleurs_colors(): array {
	$colors = array();
	foreach ( oasis_couleurs_default_colors() as $key => $default ) {
		$value          = sanitize_hex_color( (string) get_theme_mod( 'oc_color_' . $key, $default ) );
		$colors[ $key ] = $value ? $value : $default;
	}
	return $colors;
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
 * CSS custom properties from the Customizer colours.
 */
function oasis_couleurs_color_css(): string {
	$c = oasis_couleurs_colors();
	return sprintf(
		':root{--oc-cyan:%1$s;--oc-magenta:%2$s;--oc-yellow:%3$s;--oc-black:%4$s;--oc-button:%5$s;--oc-button-text:%6$s;--oc-link:%7$s;--oc-black-text:%8$s;}',
		$c['cyan'],
		$c['magenta'],
		$c['yellow'],
		$c['black'],
		$c['button'],
		oasis_couleurs_text_on( $c['button'] ),
		$c['link'],
		oasis_couleurs_text_on( $c['black'] )
	);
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
