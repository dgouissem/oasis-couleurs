<?php
/**
 * Header: announcement bar, top bar (phone, email), provisional logo, language switcher
 * and "Get a Quote" button. Each part follows the style chosen in Oasis Couleurs > Site appearance.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

/**
 * CMYK palm mark used as provisional logo and favicon. Colours follow the Customizer.
 */
function oasis_couleurs_logo_mark(): string {
	return '<svg class="oc-mark" viewBox="0 0 64 64" width="48" height="48" aria-hidden="true" focusable="false">'
		. '<path class="oc-mark__k" d="M33.5 61c-1.6-10.5-2.2-21.2-2-31.5l3.2.2c-.2 10.2.4 20.6 2 30.8z"/>'
		. '<path class="oc-mark__c" d="M32.5 29C25 16.5 13 12.5 3 19.5c10-2 19.5 1.5 29.5 9.5z"/>'
		. '<path class="oc-mark__m" d="M32.5 29c-2.5-12 3-22.5 14-26-7.5 6.5-11 15-14 26z"/>'
		. '<path class="oc-mark__y" d="M32.5 29c9-9.5 21-11 29.5-3.5-9.5-2.5-19.5-1-29.5 3.5z"/>'
		. '<path class="oc-mark__c2" d="M32.5 29C21 28 11.5 33 7 43.5c7-6.5 15.5-10.5 25.5-14.5z"/>'
		. '<path class="oc-mark__m2" d="M32.5 29c10 1.5 17 8 19 18-4.5-7.5-11-13.5-19-18z"/>'
		. '</svg>';
}

/**
 * Provisional logo: when no logo image is set, show the CMYK mark next to the site title.
 *
 * @param string $output Site title HTML from GeneratePress.
 */
function oasis_couleurs_site_title( $output ) {
	if ( has_custom_logo() ) {
		return $output;
	}
	$subtitle = (string) oasis_couleurs_setting( 'logo_subtitle', 'Design & Print' );
	if ( function_exists( 'pcc_style_text' ) ) {
		$subtitle = pcc_style_text( 'logo_subtitle' );
	}
	return '<div class="oc-provisional-logo">'
		. '<a class="oc-provisional-logo__mark" href="' . esc_url( home_url( '/' ) ) . '" tabindex="-1" aria-hidden="true">' . oasis_couleurs_logo_mark() . '</a>'
		. '<div class="oc-provisional-logo__text">' . $output
		. ( '' !== trim( $subtitle ) ? '<span class="oc-provisional-logo__subtitle">' . esc_html( $subtitle ) . '</span>' : '' )
		. '</div></div>';
}
add_filter( 'generate_site_title_output', 'oasis_couleurs_site_title' );

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_setting(
			'oc_logo_subtitle',
			array(
				'default'           => 'Design & Print',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'oc_logo_subtitle',
			array(
				'type'        => 'text',
				'label'       => __( 'Provisional logo: line under the name', 'oasis-couleurs' ),
				'description' => __( 'Only used while no logo image is set.', 'oasis-couleurs' ),
				'section'     => 'oasis_couleurs',
			)
		);
	},
	20
);

/**
 * Short visible labels for the language switcher.
 *
 * @param string $slug Language slug.
 * @param string $name Language name from Polylang.
 */
function oasis_couleurs_language_label( string $slug, string $name ): string {
	$labels = array(
		'fr' => 'FR',
		'en' => 'EN',
		'ar' => 'عربي',
	);
	return $labels[ $slug ] ?? strtoupper( $name );
}

/**
 * Language switcher (Polylang free). Each link carries lang/hreflang so assistive
 * technologies pronounce it correctly.
 */
function oasis_couleurs_language_switcher(): string {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}
	$languages = pll_the_languages(
		array(
			'raw'                    => 1,
			'hide_if_empty'          => 0,
			'hide_if_no_translation' => 0,
		)
	);
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return '';
	}
	$html = '<nav class="oc-languages" aria-label="' . esc_attr__( 'Language', 'oasis-couleurs' ) . '"><ul>';
	foreach ( $languages as $language ) {
		$slug    = (string) $language['slug'];
		$current = ! empty( $language['current_lang'] );
		$html   .= sprintf(
			'<li><a href="%1$s" lang="%2$s" hreflang="%2$s" title="%3$s"%4$s>%5$s<span class="screen-reader-text"> (%3$s)</span></a></li>',
			esc_url( $language['url'] ),
			esc_attr( (string) ( $language['locale'] ? str_replace( '_', '-', $language['locale'] ) : $slug ) ),
			esc_attr( (string) $language['name'] ),
			$current ? ' aria-current="true" class="is-current"' : '',
			esc_html( oasis_couleurs_language_label( $slug, (string) $language['name'] ) )
		);
	}
	return $html . '</ul></nav>';
}

/**
 * Items at the end of the navigation bar: languages + quote button.
 */
add_action(
	'generate_menu_bar_items',
	static function () {
		if ( oasis_couleurs_setting( 'header_languages', true ) ) {
			echo oasis_couleurs_language_switcher(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
		}
		if ( oasis_couleurs_setting( 'header_cta', true ) ) {
			$url = function_exists( 'pcc_quote_url' ) ? pcc_quote_url() : home_url( '/' );
			echo '<a class="oc-header-cta" href="' . esc_url( $url ) . '">' . esc_html( oasis_couleurs_text( 'header_cta_label', __( 'Get a Quote', 'oasis-couleurs' ) ) ) . '</a>';
		}
	}
);

/**
 * Announcement bar and top bar, above the header (both optional, off by default).
 */
add_action(
	'generate_before_header',
	static function () {
		if ( oasis_couleurs_setting( 'announcement', false ) ) {
			$text = function_exists( 'pcc_style_text' ) ? pcc_style_text( 'announcement_text' ) : '';
			$link = (string) oasis_couleurs_setting( 'announcement_link', '' );
			if ( '' !== $text ) {
				echo '<div class="oc-announcement" role="region" aria-label="' . esc_attr__( 'Announcement', 'oasis-couleurs' ) . '"><p class="grid-container">';
				if ( '' !== $link ) {
					echo '<a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>';
				} else {
					echo esc_html( $text );
				}
				echo '</p></div>';
			}
		}

		if ( oasis_couleurs_setting( 'topbar', false ) && function_exists( 'pcc_contact_details' ) ) {
			$contact = array_intersect_key( pcc_contact_details(), array_flip( array( 'phone', 'email' ) ) );
			if ( $contact ) {
				echo '<div class="oc-topbar"><ul class="grid-container">';
				foreach ( $contact as $key => $item ) {
					printf(
						'<li class="oc-topbar__%1$s"><span class="screen-reader-text">%2$s : </span><a href="%3$s"%4$s>%5$s</a></li>',
						esc_attr( $key ),
						esc_html( $item['label'] ),
						esc_url( $item['url'] ),
						'phone' === $key ? ' dir="ltr"' : '',
						esc_html( $item['value'] )
					);
				}
				echo '</ul></div>';
			}
		}
	},
	1
);
