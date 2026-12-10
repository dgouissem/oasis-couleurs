<?php
/**
 * Public helper functions (also used by the Oasis Couleurs child theme).
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a value is empty or still a placeholder such as "[Numéro à renseigner]".
 * Placeholders are never shown on the public site.
 *
 * @param mixed $value Value to test.
 */
function pcc_is_placeholder( $value ): bool {
	if ( ! is_scalar( $value ) ) {
		return true;
	}
	$value = trim( (string) $value );
	return '' === $value || (bool) preg_match( '/^\[[^\]]*\]$/u', $value );
}

/**
 * Whether a text still contains a placeholder such as "[Adresse à renseigner]" somewhere inside it.
 * A placeholder is a bracketed text containing at least one space; registered shortcodes such as
 * [pcc_products category="x"] are not placeholders.
 *
 * @param string $text Text (HTML allowed).
 */
function pcc_has_placeholder( string $text ): bool {
	if ( false === strpos( $text, '[' ) || ! preg_match_all( '/\[([^\[\]\/][^\[\]]*)\]/u', $text, $matches ) ) {
		return false;
	}
	foreach ( $matches[1] as $inner ) {
		if ( ! preg_match( '/\s/u', $inner ) ) {
			continue;
		}
		if ( preg_match( '/^([\w-]+)[\s\]]/', $inner . ']', $tag ) && function_exists( 'shortcode_exists' ) && shortcode_exists( $tag[1] ) ) {
			continue;
		}
		return true;
	}
	return false;
}

/**
 * Read one plugin setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function pcc_get_setting( string $key, $default = null ) {
	return PrintingCompanyCore\Settings::get( $key, $default );
}

/**
 * Translate an admin-entered string through Polylang when available.
 *
 * @param string $value Original value.
 */
function pcc_translate( string $value ): string {
	if ( function_exists( 'pll__' ) ) {
		return (string) pll__( $value );
	}
	return $value;
}

/**
 * Current front-end language code (fr, en, ar…).
 */
function pcc_current_language(): string {
	if ( function_exists( 'pll_current_language' ) ) {
		$lang = pll_current_language( 'slug' );
		if ( $lang ) {
			return (string) $lang;
		}
	}
	return substr( determine_locale(), 0, 2 );
}

/**
 * Translated ID of a page in the current language (Polylang), or the ID itself.
 *
 * @param int $page_id Page ID in any language.
 */
function pcc_translated_post_id( int $page_id ): int {
	if ( $page_id && function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $page_id );
		if ( $translated ) {
			return (int) $translated;
		}
	}
	return $page_id;
}

/**
 * URL of the quote request page in the current language, optionally prefilled.
 *
 * @param array $args Optional query args, e.g. array( 'pcc_product' => 12 ).
 */
function pcc_quote_url( array $args = array() ): string {
	$url = pcc_page_url( 'quote' );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
}

/**
 * URL of one of the site pages (about, services, products, portfolio, quote, contact, legal) in the
 * current language. Falls back to the home page when the page is not set in Oasis Couleurs > Settings.
 *
 * @param string $key Page key.
 */
function pcc_page_url( string $key ): string {
	$page_id = pcc_translated_post_id( (int) pcc_get_setting( $key . '_page', 0 ) );
	$url     = $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
	if ( ! $url ) {
		$url = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
	}
	return $url;
}

/**
 * URL of the privacy policy page in the current language.
 */
function pcc_privacy_url(): string {
	$page_id = pcc_translated_post_id( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		return (string) get_permalink( $page_id );
	}
	return '';
}

/**
 * Public contact details, without any placeholder or empty value.
 *
 * @return array<string, array{label: string, value: string, url: string}>
 */
function pcc_contact_details(): array {
	$details = array();
	$email   = (string) pcc_get_setting( 'contact_email', '' );
	if ( ! pcc_is_placeholder( $email ) && is_email( $email ) ) {
		$details['email'] = array(
			'label' => __( 'Email', 'printing-company-core' ),
			'value' => antispambot( $email ),
			'url'   => 'mailto:' . antispambot( $email ),
		);
	}
	$phone = (string) pcc_get_setting( 'phone', '' );
	if ( ! pcc_is_placeholder( $phone ) ) {
		$details['phone'] = array(
			'label' => __( 'Phone', 'printing-company-core' ),
			'value' => $phone,
			'url'   => 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ),
		);
	}
	$address = (string) pcc_get_setting( 'address', '' );
	if ( ! pcc_is_placeholder( $address ) ) {
		$details['address'] = array(
			'label' => __( 'Address', 'printing-company-core' ),
			'value' => pcc_translate( $address ),
			'url'   => '',
		);
	}
	$hours = (string) pcc_get_setting( 'hours', '' );
	if ( ! pcc_is_placeholder( $hours ) ) {
		$details['hours'] = array(
			'label' => __( 'Opening hours', 'printing-company-core' ),
			'value' => pcc_translate( $hours ),
			'url'   => '',
		);
	}
	return $details;
}

/**
 * Social network links that have been filled in.
 *
 * @return array<string, array{label: string, url: string}>
 */
function pcc_social_links(): array {
	$networks = array(
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
		'linkedin'  => 'LinkedIn',
	);
	$links    = array();
	foreach ( $networks as $key => $label ) {
		$url = (string) pcc_get_setting( $key, '' );
		if ( ! pcc_is_placeholder( $url ) && wp_http_validate_url( $url ) ) {
			$links[ $key ] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return $links;
}

/**
 * Whether demonstration content is currently shown on the public site.
 */
function pcc_show_demo(): bool {
	return (bool) pcc_get_setting( 'show_demo', 1 );
}

/**
 * Whether a post is flagged as demonstration content.
 *
 * @param int|WP_Post|null $post Post.
 */
function pcc_is_demo( $post = null ): bool {
	$post = get_post( $post );
	return $post && '1' === (string) get_post_meta( $post->ID, '_pcc_is_demo', true );
}

/**
 * Price label for a service or product: the admin-entered price, or "Price on request".
 * Prices are never invented: an empty or placeholder price always shows "Price on request".
 *
 * @param int|WP_Post|null $post Post.
 */
function pcc_price_label( $post = null ): string {
	$post  = get_post( $post );
	$price = $post ? (string) get_post_meta( $post->ID, '_pcc_price', true ) : '';
	if ( pcc_is_placeholder( $price ) ) {
		return __( 'Price on request', 'printing-company-core' );
	}
	return $price;
}

/**
 * Split a "one item per line" meta value into clean lines. Lines whose value is a placeholder are dropped.
 * A line may be "Label: value"; it is returned as array( 'label' => …, 'value' => … ).
 *
 * @param string $raw Raw text.
 * @return array<int, array{label: string, value: string}>
 */
function pcc_parse_lines( string $raw ): array {
	$items = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || pcc_is_placeholder( $line ) ) {
			continue;
		}
		$label = $line;
		$value = '';
		if ( preg_match( '/^([^:]{1,80})\s*:\s*(.*)$/u', $line, $m ) ) {
			$label = trim( $m[1] );
			$value = trim( $m[2] );
			if ( pcc_is_placeholder( $value ) ) {
				$value = '';
			}
		}
		$items[] = array(
			'label' => $label,
			'value' => $value,
		);
	}
	return $items;
}

/**
 * Hash of the visitor IP (never stored in clear, GDPR).
 */
function pcc_visitor_hash(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
}

/**
 * Value of a theme setting from the style shown to the current visitor
 * (Oasis Couleurs > Site appearance). Read by the oasis-couleurs child theme.
 *
 * @param string $key     Setting key (see PrintingCompanyCore\Theme_Styles::schema()).
 * @param mixed  $default Fallback for unknown keys.
 * @return mixed
 */
function pcc_style_value( string $key, $default = null ) {
	return PrintingCompanyCore\Theme_Styles::value( $key, $default );
}

/**
 * Free text of the current style, translated through Polylang when available.
 * Returns '' when the text is empty.
 *
 * @param string $key Setting key.
 */
function pcc_style_text( string $key ): string {
	$value = trim( (string) pcc_style_value( $key, '' ) );
	return '' === $value ? '' : pcc_translate( $value );
}
