<?php
/**
 * Theme styles: named sets of theme settings (colours, fonts, layout, header, footer,
 * announcement bar…) that an administrator creates, edits, previews and switches from
 * the back office (Oasis Couleurs > Site appearance) or the Customizer.
 *
 * The plugin stores and manages the styles; the oasis-couleurs child theme reads the
 * active style through pcc_style_value() / pcc_style_text() and renders it.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Styles store, admin page, Customizer bridge and preview mode.
 */
final class Theme_Styles {

	public const OPTION     = 'pcc_theme_styles';
	public const PAGE       = 'pcc-theme-styles';
	public const CAPABILITY = 'edit_theme_options';
	public const MAX_STYLES = 30;
	public const FORMAT     = 'pcc-theme-style';

	/**
	 * Request cache of the option.
	 *
	 * @var array|null
	 */
	private static ?array $cache = null;

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'sanitize_option_' . self::OPTION, array( __CLASS__, 'sanitize_store' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'customize_preview_init', array( __CLASS__, 'flush_cache' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'customize_register', array( __CLASS__, 'customize_register' ), 50 );
		add_action( 'init', array( __CLASS__, 'register_polylang_strings' ), 30 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'custom_css' ), 100 );
		add_action( 'wp_footer', array( __CLASS__, 'preview_bar' ) );
		foreach ( array( 'activate', 'save', 'duplicate', 'delete', 'export', 'import', 'preview', 'preview_stop', 'restore' ) as $action ) {
			add_action( 'admin_post_pcc_style_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	// Schema.

	/**
	 * Sections of the settings form.
	 */
	public static function sections(): array {
		return array(
			'colors'       => __( 'Colours', 'printing-company-core' ),
			'typography'   => __( 'Typography', 'printing-company-core' ),
			'layout'       => __( 'Layout and shapes', 'printing-company-core' ),
			'header'       => __( 'Header', 'printing-company-core' ),
			'announcement' => __( 'Announcement bar', 'printing-company-core' ),
			'footer'       => __( 'Footer', 'printing-company-core' ),
			'advanced'     => __( 'Advanced', 'printing-company-core' ),
		);
	}

	/**
	 * Every setting of a style: key => definition.
	 * Types: color, bool, select, number, text, url, css. "translatable" texts are
	 * registered in Polylang (Languages > Translations) for the active style.
	 */
	public static function schema(): array {
		$latin_fonts = array(
			'inter'      => 'Inter',
			'montserrat' => 'Montserrat',
			'nunito'     => 'Nunito',
			'playfair'   => 'Playfair Display',
			'system'     => __( 'System font (fastest)', 'printing-company-core' ),
		);
		$schema      = array(
			// Colours.
			'cyan'               => array( 'colors', 'color', '#08a2ed', __( 'Cyan (decorations)', 'printing-company-core' ) ),
			'magenta'            => array( 'colors', 'color', '#f50683', __( 'Magenta (decorations)', 'printing-company-core' ) ),
			'yellow'             => array( 'colors', 'color', '#fad20f', __( 'Yellow (decorations)', 'printing-company-core' ) ),
			'black'              => array( 'colors', 'color', '#111111', __( 'Black (text, footer)', 'printing-company-core' ) ),
			'button'             => array(
				'colors',
				'color',
				'#c8056b',
				__( 'Buttons', 'printing-company-core' ),
				'help' => __( 'Button text turns black or white automatically to stay readable.', 'printing-company-core' ),
			),
			'link'               => array(
				'colors',
				'color',
				'#0477b3',
				__( 'Links', 'printing-company-core' ),
				'help' => __( 'Keep a dark enough colour so that text stays readable (contrast 4.5:1).', 'printing-company-core' ),
			),
			// Typography.
			'font_body'          => array(
				'typography',
				'select',
				'inter',
				__( 'Text font (French, English)', 'printing-company-core' ),
				'choices' => $latin_fonts,
			),
			'font_headings'      => array(
				'typography',
				'select',
				'same',
				__( 'Headings font (French, English)', 'printing-company-core' ),
				'choices' => array( 'same' => __( 'Same as text', 'printing-company-core' ) ) + $latin_fonts,
			),
			'font_arabic'        => array(
				'typography',
				'select',
				'noto-sans-arabic',
				__( 'Arabic font', 'printing-company-core' ),
				'choices' => array(
					'noto-sans-arabic' => 'Noto Sans Arabic',
					'cairo'            => 'Cairo',
					'noto-kufi-arabic' => 'Noto Kufi Arabic',
					'system'           => __( 'System font (fastest)', 'printing-company-core' ),
				),
			),
			'font_size'          => array(
				'typography',
				'number',
				17,
				__( 'Text size (pixels)', 'printing-company-core' ),
				'min' => 15,
				'max' => 21,
			),
			'heading_weight'     => array(
				'typography',
				'number',
				750,
				__( 'Headings weight (400 = normal, 900 = very bold)', 'printing-company-core' ),
				'min'  => 400,
				'max'  => 900,
				'step' => 50,
			),
			// Layout.
			'container_width'    => array(
				'layout',
				'number',
				0,
				__( 'Content width (pixels)', 'printing-company-core' ),
				'min'  => 0,
				'max'  => 1600,
				'step' => 10,
				'help' => __( '0 = keep the GeneratePress setting (Customize > Layout). Otherwise between 960 and 1600.', 'printing-company-core' ),
			),
			'radius'             => array(
				'layout',
				'number',
				14,
				__( 'Corner rounding of cards and images (pixels)', 'printing-company-core' ),
				'min' => 0,
				'max' => 32,
			),
			'button_shape'       => array(
				'layout',
				'select',
				'pill',
				__( 'Button shape', 'printing-company-core' ),
				'choices' => array(
					'pill'    => __( 'Pill (fully rounded)', 'printing-company-core' ),
					'rounded' => __( 'Rounded corners', 'printing-company-core' ),
					'square'  => __( 'Square', 'printing-company-core' ),
				),
			),
			'cmyk_stripe'        => array( 'layout', 'bool', 1, __( 'Show the CMYK stripe under the header and above the footer', 'printing-company-core' ) ),
			// Header.
			'header_sticky'      => array( 'header', 'bool', 0, __( 'Keep the header visible when scrolling (sticky)', 'printing-company-core' ) ),
			'header_cta'         => array( 'header', 'bool', 1, __( 'Show the "Get a Quote" button', 'printing-company-core' ) ),
			'header_cta_label'   => array(
				'header',
				'text',
				'',
				__( 'Button text', 'printing-company-core' ),
				'translatable' => true,
				'help'         => __( 'Empty: "Get a Quote", already translated in every language. A custom text is translated in Languages > Translations.', 'printing-company-core' ),
			),
			'header_languages'   => array( 'header', 'bool', 1, __( 'Show the language switcher (requires Polylang)', 'printing-company-core' ) ),
			'topbar'             => array(
				'header',
				'bool',
				0,
				__( 'Show a top bar with the phone number and email', 'printing-company-core' ),
				'help' => __( 'Uses the contact details of Oasis Couleurs > Settings; values still in [brackets] are never shown.', 'printing-company-core' ),
			),
			'logo_subtitle'      => array(
				'header',
				'text',
				'Design & Print',
				__( 'Provisional logo: line under the name', 'printing-company-core' ),
				'translatable' => true,
				'help'         => __( 'Only used while no logo image is set (Customize > Site Identity).', 'printing-company-core' ),
			),
			// Announcement bar.
			'announcement'       => array( 'announcement', 'bool', 0, __( 'Show an announcement bar at the top of every page', 'printing-company-core' ) ),
			'announcement_text'  => array(
				'announcement',
				'text',
				'',
				__( 'Announcement text', 'printing-company-core' ),
				'translatable' => true,
				'help'         => __( 'Translated in Languages > Translations. Not shown while empty.', 'printing-company-core' ),
			),
			'announcement_link'  => array( 'announcement', 'url', '', __( 'Link (optional)', 'printing-company-core' ) ),
			'announcement_color' => array(
				'announcement',
				'color',
				'#fad20f',
				__( 'Bar colour', 'printing-company-core' ),
				'help' => __( 'The text colour is chosen automatically.', 'printing-company-core' ),
			),
			// Footer.
			'footer_slogan'      => array( 'footer', 'bool', 1, __( 'Show the slogan', 'printing-company-core' ) ),
			'footer_contact'     => array( 'footer', 'bool', 1, __( 'Show the contact details', 'printing-company-core' ) ),
			'footer_social'      => array( 'footer', 'bool', 1, __( 'Show the social network links', 'printing-company-core' ) ),
			'footer_copyright'   => array(
				'footer',
				'text',
				'',
				__( 'Copyright line', 'printing-company-core' ),
				'translatable' => true,
				'help'         => __( 'Empty: "© {year} {site}. All rights reserved." in each language. {year} and {site} are replaced automatically.', 'printing-company-core' ),
			),
			// Advanced.
			'custom_css'         => array(
				'advanced',
				'css',
				'',
				__( 'Additional CSS for this style', 'printing-company-core' ),
				'help' => __( 'Only applied while this style is active. Reserved for administrators allowed to publish unfiltered HTML.', 'printing-company-core' ),
			),
		);
		return (array) apply_filters( 'pcc_theme_style_schema', $schema );
	}

	/**
	 * Default values of a style.
	 */
	public static function defaults(): array {
		$values = array();
		foreach ( self::schema() as $key => $field ) {
			$values[ $key ] = $field[2];
		}
		return $values;
	}

	/**
	 * Names of the ready-made styles. They are stored untranslated and shown in the
	 * language of the administrator until renamed.
	 */
	private static function builtin_names(): array {
		return array(
			'oasis'    => array( 'Oasis Couleurs (CMYK)', __( 'Oasis Couleurs (CMYK)', 'printing-company-core' ) ),
			'elegant'  => array( 'Elegant (black and white)', __( 'Elegant (black and white)', 'printing-company-core' ) ),
			'friendly' => array( 'Friendly (rounded, cyan)', __( 'Friendly (rounded, cyan)', 'printing-company-core' ) ),
			'readable' => array( 'High readability', __( 'High readability', 'printing-company-core' ) ),
			'prestige' => array( 'Prestige (navy and gold)', __( 'Prestige (navy and gold)', 'printing-company-core' ) ),
			'nature'   => array( 'Nature (green and kraft)', __( 'Nature (green and kraft)', 'printing-company-core' ) ),
		);
	}

	/**
	 * Name of a style for display (ready-made names translated).
	 *
	 * @param string $id    Style id.
	 * @param array  $style Style.
	 */
	public static function display_name( string $id, array $style ): string {
		$names = self::builtin_names();
		$name  = (string) ( $style['name'] ?? $id );
		return isset( $names[ $id ] ) && $names[ $id ][0] === $name ? $names[ $id ][1] : $name;
	}

	/**
	 * Ready-made styles (names untranslated, see display_name()).
	 */
	public static function builtin_styles(): array {
		$base = self::defaults();
		return array(
			'oasis'    => array(
				'name'   => 'Oasis Couleurs (CMYK)',
				'values' => $base,
			),
			'elegant'  => array(
				'name'   => 'Elegant (black and white)',
				'values' => array_merge(
					$base,
					array(
						'cyan'           => '#6b6b6b',
						'magenta'        => '#3d3d3d',
						'yellow'         => '#d9d9d6',
						'button'         => '#111111',
						'link'           => '#3d3d3d',
						'font_headings'  => 'playfair',
						'heading_weight' => 600,
						'radius'         => 4,
						'button_shape'   => 'square',
						'cmyk_stripe'    => 0,
					)
				),
			),
			'friendly' => array(
				'name'   => 'Friendly (rounded, cyan)',
				'values' => array_merge(
					$base,
					array(
						'button'        => '#0477b3',
						'link'          => '#c8056b',
						'font_body'     => 'nunito',
						'font_arabic'   => 'cairo',
						'radius'        => 24,
						'header_sticky' => 1,
					)
				),
			),
			'readable' => array(
				'name'   => 'High readability',
				'values' => array_merge(
					$base,
					array(
						'button'         => '#111111',
						'link'           => '#00538a',
						'font_size'      => 19,
						'heading_weight' => 800,
						'radius'         => 8,
						'button_shape'   => 'rounded',
					)
				),
			),
			// Brand guide: docs/fr/brand-guidelines.md, section "Prestige".
			'prestige' => array(
				'name'   => 'Prestige (navy and gold)',
				'values' => array_merge(
					$base,
					array(
						'cyan'               => '#3d5a80',
						'magenta'            => '#7a1f3d',
						'yellow'             => '#c9a227',
						'black'              => '#14213d',
						'button'             => '#14213d',
						'link'               => '#7a1f3d',
						'font_body'          => 'inter',
						'font_headings'      => 'playfair',
						'font_arabic'        => 'noto-kufi-arabic',
						'heading_weight'     => 600,
						'radius'             => 2,
						'button_shape'       => 'square',
						'cmyk_stripe'        => 0,
						'announcement_color' => '#14213d',
					)
				),
			),
			// Brand guide: docs/fr/brand-guidelines.md, section "Nature".
			'nature'   => array(
				'name'   => 'Nature (green and kraft)',
				'values' => array_merge(
					$base,
					array(
						'cyan'               => '#52b788',
						'magenta'            => '#bc4b2b',
						'yellow'             => '#e9c46a',
						'black'              => '#1b2a24',
						'button'             => '#2d6a4f',
						'link'               => '#1d5c46',
						'font_body'          => 'nunito',
						'font_headings'      => 'montserrat',
						'font_arabic'        => 'cairo',
						'font_size'          => 18,
						'heading_weight'     => 700,
						'radius'             => 20,
						'button_shape'       => 'pill',
						'cmyk_stripe'        => 0,
						'announcement_color' => '#e9c46a',
					)
				),
			),
		);
	}

	// Sanitising.

	/**
	 * Sanitise one value against its definition.
	 *
	 * @param array $field Definition.
	 * @param mixed $raw   Raw value.
	 * @return mixed
	 */
	public static function sanitize_value( array $field, $raw ) {
		$default = $field[2];
		switch ( $field[1] ) {
			case 'color':
				$color = sanitize_hex_color( is_string( $raw ) ? trim( $raw ) : '' );
				return $color ? strtolower( $color ) : $default;
			case 'bool':
				return ( ! empty( $raw ) && 'false' !== $raw ) ? 1 : 0;
			case 'select':
				$raw = is_scalar( $raw ) ? (string) $raw : '';
				return array_key_exists( $raw, $field['choices'] ) ? $raw : $default;
			case 'number':
				if ( ! is_numeric( $raw ) ) {
					return $default;
				}
				$min   = $field['min'] ?? 0;
				$max   = $field['max'] ?? PHP_INT_MAX;
				$value = (int) round( (float) $raw );
				$step  = $field['step'] ?? 1;
				$value = (int) ( round( $value / $step ) * $step );
				return max( $min, min( $max, $value ) );
			case 'url':
				$raw = is_string( $raw ) ? trim( $raw ) : '';
				return '' === $raw ? '' : esc_url_raw( $raw, array( 'https', 'http' ) );
			case 'css':
				$css = is_string( $raw ) ? wp_strip_all_tags( $raw ) : '';
				return substr( str_ireplace( '</style', '', $css ), 0, 20000 );
			default:
				$text = is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : '';
				return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 160 ) : substr( $text, 0, 160 );
		}
	}

	/**
	 * Sanitise the values of a style. Missing keys take the default; unknown keys are dropped.
	 *
	 * @param mixed $values Raw values.
	 * @param array $keep   Values kept when the current user may not change them (custom CSS).
	 */
	public static function sanitize_values( $values, array $keep = array() ): array {
		$values = is_array( $values ) ? $values : array();
		$clean  = array();
		foreach ( self::schema() as $key => $field ) {
			$clean[ $key ] = array_key_exists( $key, $values ) ? self::sanitize_value( $field, $values[ $key ] ) : $field[2];
		}
		if ( 0 !== $clean['container_width'] && $clean['container_width'] < 960 ) {
			$clean['container_width'] = 960;
		}
		if ( ! self::can_edit_css() ) {
			$clean['custom_css'] = isset( $keep['custom_css'] ) ? (string) $keep['custom_css'] : '';
		}
		return $clean;
	}

	/**
	 * Only users allowed to publish raw HTML may change the additional CSS.
	 */
	private static function can_edit_css(): bool {
		return ! function_exists( 'current_user_can' ) || current_user_can( 'unfiltered_html' ) || ( defined( 'WP_CLI' ) && WP_CLI );
	}

	/**
	 * Sanitise a style name.
	 *
	 * @param mixed  $name     Raw name.
	 * @param string $fallback Used when empty.
	 */
	public static function sanitize_name( $name, string $fallback ): string {
		$name = is_scalar( $name ) ? sanitize_text_field( (string) $name ) : '';
		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 60 ) : substr( $name, 0, 60 );
		return '' === $name ? $fallback : $name;
	}

	/**
	 * Sanitise the whole store (runs on every update_option, Customizer included).
	 *
	 * @param mixed $store Raw store.
	 */
	public static function sanitize_store( $store ): array {
		$store    = is_array( $store ) ? $store : array();
		$previous = self::$cache ?? self::raw_store();
		$styles   = array();
		foreach ( (array) ( $store['styles'] ?? array() ) as $id => $style ) {
			$id = sanitize_key( (string) $id );
			if ( '' === $id || ! is_array( $style ) || count( $styles ) >= self::MAX_STYLES ) {
				continue;
			}
			$old           = $previous['styles'][ $id ]['values'] ?? array();
			$styles[ $id ] = array(
				'name'   => self::sanitize_name( $style['name'] ?? '', $id ),
				'values' => self::sanitize_values( $style['values'] ?? array(), is_array( $old ) ? $old : array() ),
			);
		}
		if ( ! $styles ) {
			$styles = self::builtin_styles();
		}
		$active = sanitize_key( (string) ( $store['active'] ?? '' ) );
		if ( ! isset( $styles[ $active ] ) ) {
			$active = (string) array_key_first( $styles );
		}
		$seen = array();
		foreach ( (array) ( $store['seen'] ?? array() ) as $seen_id ) {
			$seen[] = sanitize_key( (string) $seen_id );
		}
		return array(
			'active' => $active,
			'styles' => $styles,
			'seen'   => array_values( array_unique( array_merge( $seen, array_intersect( array_keys( self::builtin_styles() ), array_keys( $styles ) ) ) ) ),
		);
	}

	/**
	 * Add the ready-made styles released after the store was created (once: a ready-made
	 * style the administrator deleted does not come back, see "seen").
	 *
	 * @param array $stored Store.
	 * @return array Store, with "changed" set when something was added.
	 */
	public static function add_new_builtins( array $stored ): array {
		// Stores created before the list existed already offered the first four styles.
		$seen    = isset( $stored['seen'] ) && is_array( $stored['seen'] ) ? $stored['seen'] : array( 'oasis', 'elegant', 'friendly', 'readable' );
		$changed = false;
		foreach ( self::builtin_styles() as $id => $style ) {
			if ( in_array( $id, $seen, true ) ) {
				continue;
			}
			$seen[] = $id;
			if ( ! isset( $stored['styles'][ $id ] ) && count( $stored['styles'] ) < self::MAX_STYLES ) {
				$stored['styles'][ $id ] = $style;
			}
			$changed = true;
		}
		$stored['seen'] = $seen;
		if ( $changed ) {
			$stored['changed'] = true;
		}
		return $stored;
	}

	// Store.

	/**
	 * Option as saved (may be empty before the first run).
	 */
	private static function raw_store(): array {
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * The store, created on first use from the ready-made styles. The first style
	 * takes over the colours and header options already set in the Customizer.
	 */
	public static function store(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$stored = self::raw_store();
		if ( empty( $stored['styles'] ) ) {
			$styles                    = self::builtin_styles();
			$styles['oasis']['values'] = self::values_from_theme_mods( $styles['oasis']['values'] );
			$stored                    = array(
				'active' => 'oasis',
				'styles' => $styles,
				'seen'   => array_keys( $styles ),
			);
			if ( function_exists( 'update_option' ) ) {
				update_option( self::OPTION, $stored );
			}
		}
		$stored = self::add_new_builtins( $stored );
		if ( ! empty( $stored['changed'] ) && function_exists( 'update_option' ) ) {
			unset( $stored['changed'] );
			update_option( self::OPTION, $stored );
		}
		self::$cache = array(
			'active' => (string) ( $stored['active'] ?? '' ),
			'styles' => (array) $stored['styles'],
			'seen'   => (array) ( $stored['seen'] ?? array() ),
		);
		if ( ! isset( self::$cache['styles'][ self::$cache['active'] ] ) ) {
			self::$cache['active'] = (string) array_key_first( self::$cache['styles'] );
		}
		return self::$cache;
	}

	/**
	 * Import the settings made with the theme's own Customizer section (before this module).
	 *
	 * @param array $values Base values.
	 */
	public static function values_from_theme_mods( array $values ): array {
		if ( ! function_exists( 'get_theme_mod' ) ) {
			return $values;
		}
		$schema = self::schema();
		foreach ( array( 'cyan', 'magenta', 'yellow', 'black', 'button', 'link' ) as $key ) {
			$values[ $key ] = self::sanitize_value( $schema[ $key ], get_theme_mod( 'oc_color_' . $key, $values[ $key ] ) );
		}
		$values['header_cta']       = self::sanitize_value( $schema['header_cta'], get_theme_mod( 'oc_header_cta', true ) );
		$values['header_languages'] = self::sanitize_value( $schema['header_languages'], get_theme_mod( 'oc_header_languages', true ) );
		$values['logo_subtitle']    = self::sanitize_value( $schema['logo_subtitle'], get_theme_mod( 'oc_logo_subtitle', $values['logo_subtitle'] ) );
		return $values;
	}

	/**
	 * Save the store.
	 *
	 * @param array $store Store.
	 */
	private static function save_store( array $store ): void {
		update_option( self::OPTION, $store );
		self::flush_cache();
	}

	/**
	 * Reset the request cache.
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * A style by id, or null.
	 *
	 * @param string $id Style id.
	 */
	public static function get_style( string $id ): ?array {
		$store = self::store();
		return $store['styles'][ $id ] ?? null;
	}

	/**
	 * Id of the style shown to the current visitor: the one being previewed by this
	 * administrator, otherwise the active one.
	 */
	public static function current_id(): string {
		$store   = self::store();
		$preview = self::preview_id();
		if ( '' !== $preview && isset( $store['styles'][ $preview ] ) ) {
			return $preview;
		}
		return $store['active'];
	}

	/**
	 * Value of one setting for the current visitor.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback for unknown keys.
	 * @return mixed
	 */
	public static function value( string $key, $default = null ) {
		$store  = self::store();
		$id     = self::current_id();
		$values = $store['styles'][ $id ]['values'] ?? array();
		if ( array_key_exists( $key, $values ) ) {
			return $values[ $key ];
		}
		$defaults = self::cached_defaults();
		return array_key_exists( $key, $defaults ) ? $defaults[ $key ] : $default;
	}

	/**
	 * Default values, computed once per request (they do not depend on the language).
	 */
	private static function cached_defaults(): array {
		static $defaults = null;
		if ( null === $defaults ) {
			$defaults = self::defaults();
		}
		return $defaults;
	}

	/**
	 * New unique id from a name.
	 *
	 * @param string $name Name.
	 */
	private static function new_id( string $name ): string {
		$store = self::store();
		$base  = sanitize_key( function_exists( 'sanitize_title' ) ? sanitize_title( $name ) : $name );
		$base  = '' === $base ? 'style' : substr( $base, 0, 40 );
		$id    = $base;
		$i     = 2;
		while ( isset( $store['styles'][ $id ] ) ) {
			$id = $base . '-' . $i;
			++$i;
		}
		return $id;
	}

	// Contrast (warnings in the admin page).

	/**
	 * WCAG contrast ratio between two hex colours.
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 */
	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Relative luminance.
	 *
	 * @param string $hex Colour.
	 */
	private static function luminance( string $hex ): float {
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
	 * Readability warnings for a style.
	 *
	 * @param array $values Values.
	 * @return string[]
	 */
	public static function warnings( array $values ): array {
		$warnings = array();
		if ( self::contrast( $values['link'], '#ffffff' ) < 4.5 ) {
			$warnings[] = __( 'Links are hard to read on a white background (contrast below 4.5:1). Choose a darker colour.', 'printing-company-core' );
		}
		$button = max( self::contrast( $values['button'], '#ffffff' ), self::contrast( $values['button'], '#111111' ) );
		if ( $button < 4.5 ) {
			$warnings[] = __( 'Button text is hard to read on this button colour (contrast below 4.5:1).', 'printing-company-core' );
		}
		return $warnings;
	}

	// Preview mode (one administrator sees another style while visitors keep the active one).

	/**
	 * Style previewed by the current user, or ''.
	 */
	public static function preview_id(): string {
		if ( ! function_exists( 'get_current_user_id' ) || ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() || is_admin() ) {
			return '';
		}
		if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
			return '';
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return '';
		}
		$id = get_transient( 'pcc_style_preview_' . get_current_user_id() );
		return is_string( $id ) ? $id : '';
	}

	/**
	 * Floating bar shown to the administrator during a preview.
	 */
	public static function preview_bar(): void {
		$id = self::preview_id();
		if ( '' === $id ) {
			return;
		}
		$style = self::get_style( $id );
		if ( ! $style ) {
			return;
		}
		$activate = wp_nonce_url( admin_url( 'admin-post.php?action=pcc_style_activate&style=' . rawurlencode( $id ) ), 'pcc_style_activate_' . $id );
		$stop     = wp_nonce_url( admin_url( 'admin-post.php?action=pcc_style_preview_stop' ), 'pcc_style_preview_stop' );
		?>
		<div class="pcc-style-preview-bar" role="region" aria-label="<?php esc_attr_e( 'Style preview', 'printing-company-core' ); ?>">
			<span>
				<?php
				/* translators: %s: style name. */
				echo esc_html( sprintf( __( 'Preview of the style "%s" — only you can see it.', 'printing-company-core' ), self::display_name( $id, $style ) ) );
				?>
			</span>
			<a href="<?php echo esc_url( $activate ); ?>"><?php esc_html_e( 'Activate this style', 'printing-company-core' ); ?></a>
			<a href="<?php echo esc_url( $stop ); ?>"><?php esc_html_e( 'Exit preview', 'printing-company-core' ); ?></a>
		</div>
		<style>
			.pcc-style-preview-bar{position:fixed;inset-inline:16px;bottom:16px;z-index:99999;display:flex;flex-wrap:wrap;gap:8px 18px;align-items:center;justify-content:center;padding:12px 18px;border-radius:10px;background:#1d2327;color:#fff;font:600 14px/1.4 system-ui,sans-serif;box-shadow:0 10px 30px rgb(0 0 0/.3)}
			.pcc-style-preview-bar a{color:#fad20f;text-decoration:underline}
		</style>
		<?php
	}

	// Front end.

	/**
	 * Additional CSS of the current style, printed after every other stylesheet.
	 */
	public static function custom_css(): void {
		$css = trim( (string) self::value( 'custom_css', '' ) );
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'pcc-style-custom', false, array(), PCC_VERSION );
		wp_enqueue_style( 'pcc-style-custom' );
		wp_add_inline_style( 'pcc-style-custom', $css );
	}

	/**
	 * Register the free texts of the active style in Polylang.
	 */
	public static function register_polylang_strings(): void {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( self::schema() as $key => $field ) {
			if ( empty( $field['translatable'] ) ) {
				continue;
			}
			$value = trim( (string) self::value( $key, '' ) );
			if ( '' !== $value ) {
				pll_register_string( 'pcc_style_' . $key, $value, 'Oasis Couleurs – ' . __( 'Site appearance', 'printing-company-core' ) );
			}
		}
	}

	// Customizer: edits the active style with live preview.

	/**
	 * Replace the theme's own section by controls bound to the active style.
	 *
	 * @param \WP_Customize_Manager $wp_customize Manager.
	 */
	public static function customize_register( $wp_customize ): void {
		$store = self::store();
		$id    = $store['active'];
		$style = $store['styles'][ $id ];

		// The theme section (used when this plugin is off) would edit values that are no longer read.
		foreach ( array( 'cyan', 'magenta', 'yellow', 'black', 'button', 'link' ) as $color ) {
			$wp_customize->remove_control( 'oc_color_' . $color );
		}
		foreach ( array( 'oc_header_cta', 'oc_header_languages', 'oc_logo_subtitle' ) as $control ) {
			$wp_customize->remove_control( $control );
		}
		$wp_customize->remove_section( 'oasis_couleurs' );

		$wp_customize->add_panel(
			'pcc_theme_style',
			array(
				/* translators: %s: style name. */
				'title'       => sprintf( __( 'Site appearance: %s', 'printing-company-core' ), self::display_name( $id, $style ) ),
				'description' => __( 'You are editing the active style. To create, switch, preview or export styles: Oasis Couleurs > Site appearance.', 'printing-company-core' ),
				'priority'    => 25,
			)
		);
		foreach ( self::sections() as $section => $title ) {
			if ( 'advanced' === $section ) {
				continue; // Additional CSS: WordPress already has its own Customizer section.
			}
			$wp_customize->add_section(
				'pcc_style_' . $section,
				array(
					'title' => $title,
					'panel' => 'pcc_theme_style',
				)
			);
		}

		foreach ( self::schema() as $key => $field ) {
			if ( 'css' === $field[1] ) {
				continue;
			}
			$setting_id = self::OPTION . '[styles][' . $id . '][values][' . $key . ']';
			$wp_customize->add_setting(
				$setting_id,
				array(
					'type'              => 'option',
					'capability'        => self::CAPABILITY,
					'default'           => $field[2],
					'transport'         => 'refresh',
					'sanitize_callback' => static function ( $value ) use ( $field ) {
						return Theme_Styles::sanitize_value( $field, $value );
					},
				)
			);
			$args = array(
				'label'       => $field[3],
				'description' => $field['help'] ?? '',
				'section'     => 'pcc_style_' . $field[0],
			);
			if ( 'color' === $field[1] ) {
				$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, $setting_id, $args ) );
				continue;
			}
			$types        = array(
				'bool'   => 'checkbox',
				'select' => 'select',
				'number' => 'number',
				'url'    => 'url',
				'text'   => 'text',
			);
			$args['type'] = $types[ $field[1] ] ?? 'text';
			if ( 'select' === $field[1] ) {
				$args['choices'] = $field['choices'];
			}
			if ( 'number' === $field[1] ) {
				$args['input_attrs'] = array(
					'min'  => $field['min'] ?? 0,
					'max'  => $field['max'] ?? 9999,
					'step' => $field['step'] ?? 1,
				);
			}
			$wp_customize->add_control( $setting_id, $args );
		}
	}

	// Admin page.

	/**
	 * Submenu under Oasis Couleurs.
	 */
	public static function menu(): void {
		add_submenu_page( Dashboard::MENU_SLUG, __( 'Site appearance', 'printing-company-core' ), __( 'Site appearance', 'printing-company-core' ), self::CAPABILITY, self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Colour picker on the edit screen.
	 *
	 * @param string $hook Current screen hook.
	 */
	public static function admin_assets( string $hook ): void {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".pcc-color-field").wpColorPicker();});' );
	}

	/**
	 * URL of the admin page.
	 *
	 * @param array $args Query args.
	 */
	public static function page_url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Signed admin-post URL for a style action.
	 *
	 * @param string $action Action.
	 * @param string $id     Style id.
	 */
	private static function action_url( string $action, string $id ): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=pcc_style_' . $action . '&style=' . rawurlencode( $id ) ), 'pcc_style_' . $action . '_' . $id );
	}

	/**
	 * Page router.
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen selection.
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		echo '<div class="wrap pcc-styles">';
		self::notices();
		if ( '' !== $edit && self::get_style( $edit ) ) {
			self::render_edit( $edit );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	/**
	 * Result notices after an action.
	 */
	private static function notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$done     = isset( $_GET['pcc_done'] ) ? sanitize_key( wp_unslash( $_GET['pcc_done'] ) ) : '';
		$messages = array(
			'activated'  => array( 'success', __( 'Style activated: visitors now see it.', 'printing-company-core' ) ),
			'saved'      => array( 'success', __( 'Style saved.', 'printing-company-core' ) ),
			'duplicated' => array( 'success', __( 'Style duplicated.', 'printing-company-core' ) ),
			'deleted'    => array( 'success', __( 'Style deleted.', 'printing-company-core' ) ),
			'imported'   => array( 'success', __( 'Style imported. It is not active yet: preview it, then activate it.', 'printing-company-core' ) ),
			'restored'   => array( 'success', __( 'Missing ready-made styles have been added again.', 'printing-company-core' ) ),
			'stopped'    => array( 'success', __( 'Preview ended.', 'printing-company-core' ) ),
			'bad_import' => array( 'error', __( 'Import failed: the file is not a valid style export (JSON).', 'printing-company-core' ) ),
			'too_many'   => array( 'error', __( 'Maximum number of styles reached. Delete a style first.', 'printing-company-core' ) ),
			'active'     => array( 'error', __( 'The active style cannot be deleted. Activate another style first.', 'printing-company-core' ) ),
		);
		if ( isset( $messages[ $done ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $done ][0] ), esc_html( $messages[ $done ][1] ) );
		}
	}

	/**
	 * Colour swatches of a style.
	 *
	 * @param array $values Values.
	 */
	private static function swatches( array $values ): string {
		$html = '<span class="pcc-swatches" aria-hidden="true">';
		foreach ( array( 'cyan', 'magenta', 'yellow', 'black', 'button', 'link' ) as $key ) {
			$html .= '<span style="background:' . esc_attr( $values[ $key ] ) . '"></span>';
		}
		return $html . '</span>';
	}

	/**
	 * List of styles + import.
	 */
	private static function render_list(): void {
		$store   = self::store();
		$preview = self::preview_id_admin();
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Site appearance', 'printing-company-core' ) . '</h1>';
		echo '<p class="description">' . esc_html__( 'A style groups colours, fonts, shapes and header, footer and announcement options. Visitors see the active style. Preview another style to check it on the real site (only you see it), then activate it in one click.', 'printing-company-core' ) . '</p>';

		echo '<div class="pcc-style-grid">';
		foreach ( $store['styles'] as $id => $style ) {
			$is_active = $id === $store['active'];
			$values    = self::sanitize_values( $style['values'], $style['values'] );
			echo '<div class="pcc-style-card' . ( $is_active ? ' is-active' : '' ) . '">';
			echo self::swatches( $values ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in swatches().
			echo '<h2>' . esc_html( self::display_name( $id, $style ) );
			if ( $is_active ) {
				echo ' <span class="pcc-style-badge">' . esc_html__( 'Active', 'printing-company-core' ) . '</span>';
			}
			if ( $id === $preview ) {
				echo ' <span class="pcc-style-badge is-preview">' . esc_html__( 'In preview', 'printing-company-core' ) . '</span>';
			}
			echo '</h2>';
			$fonts = self::schema()['font_body']['choices'];
			echo '<p class="pcc-style-meta">' . esc_html( $fonts[ $values['font_body'] ] ?? '' ) . ' · ' . esc_html( self::schema()['button_shape']['choices'][ $values['button_shape'] ] ?? '' ) . '</p>';
			echo '<p class="pcc-style-actions">';
			if ( ! $is_active ) {
				echo '<a class="button button-primary" href="' . esc_url( self::action_url( 'activate', $id ) ) . '">' . esc_html__( 'Activate', 'printing-company-core' ) . '</a> ';
				echo '<a class="button" href="' . esc_url( self::action_url( 'preview', $id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'printing-company-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'printing-company-core' ) . '</span></a> ';
			}
			echo '<a class="button" href="' . esc_url( self::page_url( array( 'edit' => $id ) ) ) . '">' . esc_html__( 'Edit', 'printing-company-core' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( self::action_url( 'duplicate', $id ) ) . '">' . esc_html__( 'Duplicate', 'printing-company-core' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( self::action_url( 'export', $id ) ) . '">' . esc_html__( 'Export', 'printing-company-core' ) . '</a> ';
			if ( ! $is_active ) {
				echo '<a class="button-link-delete" href="' . esc_url( self::action_url( 'delete', $id ) ) . '" onclick="return confirm(this.dataset.confirm);" data-confirm="' . esc_attr__( 'Delete this style? This cannot be undone (export it first to keep a copy).', 'printing-company-core' ) . '">' . esc_html__( 'Delete', 'printing-company-core' ) . '</a>';
			}
			echo '</p></div>';
		}
		echo '</div>';

		echo '<p><a class="button" href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=pcc_theme_style' ) ) . '">' . esc_html__( 'Edit the active style with live preview (Customizer)', 'printing-company-core' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( self::action_url( 'restore', 'builtin' ) ) . '">' . esc_html__( 'Add the ready-made styles again', 'printing-company-core' ) . '</a></p>';

		echo '<h2>' . esc_html__( 'Import a style', 'printing-company-core' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'File exported from this page (here or on another site, e.g. the local copy). The imported style is added without being activated.', 'printing-company-core' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
		wp_nonce_field( 'pcc_style_import' );
		echo '<input type="hidden" name="action" value="pcc_style_import" />';
		echo '<label for="pcc-style-file" class="screen-reader-text">' . esc_html__( 'Style file (.json)', 'printing-company-core' ) . '</label>';
		echo '<input type="file" id="pcc-style-file" name="style_file" accept=".json,application/json" required /> ';
		submit_button( __( 'Import', 'printing-company-core' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Preview id for the current user, read from the admin side.
	 */
	private static function preview_id_admin(): string {
		$id = get_transient( 'pcc_style_preview_' . get_current_user_id() );
		return is_string( $id ) ? $id : '';
	}

	/**
	 * Edit form of one style.
	 *
	 * @param string $id Style id.
	 */
	private static function render_edit( string $id ): void {
		$store  = self::store();
		$style  = $store['styles'][ $id ];
		$values = self::sanitize_values( $style['values'], $style['values'] );
		/* translators: %s: style name. */
		echo '<h1>' . esc_html( sprintf( __( 'Edit style: %s', 'printing-company-core' ), self::display_name( $id, $style ) ) ) . '</h1>';
		echo '<p><a href="' . esc_url( self::page_url() ) . '">&larr; ' . esc_html__( 'All styles', 'printing-company-core' ) . '</a></p>';
		foreach ( self::warnings( $values ) as $warning ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pcc_style_save_' . $id );
		echo '<input type="hidden" name="action" value="pcc_style_save" /><input type="hidden" name="style" value="' . esc_attr( $id ) . '" />';
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="pcc-style-name">' . esc_html__( 'Style name', 'printing-company-core' ) . '</label></th>';
		echo '<td><input type="text" id="pcc-style-name" name="name" value="' . esc_attr( self::display_name( $id, $style ) ) . '" class="regular-text" maxlength="60" required /></td></tr></table>';

		$schema = self::schema();
		foreach ( self::sections() as $section => $title ) {
			echo '<h2>' . esc_html( $title ) . '</h2><table class="form-table" role="presentation">';
			foreach ( $schema as $key => $field ) {
				if ( $field[0] !== $section ) {
					continue;
				}
				$field_id = 'pcc-style-' . $key;
				$name     = 'values[' . $key . ']';
				$value    = $values[ $key ];
				echo '<tr><th scope="row">';
				if ( 'bool' !== $field[1] ) {
					echo '<label for="' . esc_attr( $field_id ) . '">' . esc_html( $field[3] ) . '</label>';
				}
				echo '</th><td>';
				switch ( $field[1] ) {
					case 'color':
						printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="pcc-color-field" data-default-color="%4$s" />', esc_attr( $field_id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $field[2] ) );
						break;
					case 'bool':
						printf( '<input type="hidden" name="%2$s" value="0" /><label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>', esc_attr( $field_id ), esc_attr( $name ), checked( 1, (int) $value, false ), esc_html( $field[3] ) );
						break;
					case 'select':
						printf( '<select id="%1$s" name="%2$s">', esc_attr( $field_id ), esc_attr( $name ) );
						foreach ( $field['choices'] as $choice => $label ) {
							printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $label ) );
						}
						echo '</select>';
						break;
					case 'number':
						printf( '<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="%6$d" class="small-text" />', esc_attr( $field_id ), esc_attr( $name ), esc_attr( (string) $value ), (int) ( $field['min'] ?? 0 ), (int) ( $field['max'] ?? 9999 ), (int) ( $field['step'] ?? 1 ) );
						break;
					case 'css':
						$readonly = self::can_edit_css() ? '' : ' readonly';
						printf( '<textarea id="%1$s" name="%2$s" rows="8" class="large-text code" dir="ltr"%4$s>%3$s</textarea>', esc_attr( $field_id ), esc_attr( $name ), esc_textarea( (string) $value ), esc_attr( $readonly ) );
						break;
					default:
						printf( '<input type="%4$s" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />', esc_attr( $field_id ), esc_attr( $name ), esc_attr( (string) $value ), 'url' === $field[1] ? 'url' : 'text' );
				}
				if ( ! empty( $field['help'] ) ) {
					echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
				}
				echo '</td></tr>';
			}
			echo '</table>';
		}

		echo '<p class="submit">';
		submit_button( __( 'Save', 'printing-company-core' ), 'primary', 'save', false );
		if ( $id !== $store['active'] ) {
			echo ' ';
			submit_button( __( 'Save and preview', 'printing-company-core' ), 'secondary', 'save_preview', false );
			echo ' ';
			submit_button( __( 'Save and activate', 'printing-company-core' ), 'secondary', 'save_activate', false );
		}
		echo '</p></form>';
	}

	// Actions (admin-post.php).

	/**
	 * Capability + nonce check; returns the style id from the request.
	 *
	 * @param string $action Action name.
	 * @param bool   $exists The style must exist.
	 */
	private static function verify( string $action, bool $exists = true ): string {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'printing-company-core' ), '', array( 'response' => 403 ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification -- verified just below.
		$id = isset( $_REQUEST['style'] ) ? sanitize_key( wp_unslash( $_REQUEST['style'] ) ) : '';
		check_admin_referer( 'pcc_style_' . $action . ( '' !== $id ? '_' . $id : '' ) );
		if ( $exists && ! self::get_style( $id ) ) {
			wp_die( esc_html__( 'This style does not exist.', 'printing-company-core' ), '', array( 'response' => 404 ) );
		}
		return $id;
	}

	/**
	 * Redirect back to the list with a notice.
	 *
	 * @param string $done Notice key.
	 * @param array  $args More args.
	 */
	private static function back( string $done, array $args = array() ): void {
		wp_safe_redirect( self::page_url( array_merge( array( 'pcc_done' => $done ), $args ) ) );
		exit;
	}

	/**
	 * Make a style active.
	 */
	public static function handle_activate(): void {
		$id              = self::verify( 'activate' );
		$store           = self::store();
		$store['active'] = $id;
		self::save_store( $store );
		delete_transient( 'pcc_style_preview_' . get_current_user_id() );
		self::back( 'activated' );
	}

	/**
	 * Save the edit form.
	 */
	public static function handle_save(): void {
		$id    = self::verify( 'save' );
		$store = self::store();
		$old   = $store['styles'][ $id ];
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in verify().
		$values                 = isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by sanitize_values().
		$name                   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$store['styles'][ $id ] = array(
			'name'   => self::sanitize_name( $name, $old['name'] ),
			'values' => self::sanitize_values( $values, $old['values'] ),
		);
		$activate               = isset( $_POST['save_activate'] );
		$preview                = isset( $_POST['save_preview'] );
		// phpcs:enable
		if ( $activate ) {
			$store['active'] = $id;
		}
		self::save_store( $store );
		if ( $preview ) {
			set_transient( 'pcc_style_preview_' . get_current_user_id(), $id, HOUR_IN_SECONDS );
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		self::back( $activate ? 'activated' : 'saved', array( 'edit' => $id ) );
	}

	/**
	 * Copy a style.
	 */
	public static function handle_duplicate(): void {
		$id    = self::verify( 'duplicate' );
		$store = self::store();
		if ( count( $store['styles'] ) >= self::MAX_STYLES ) {
			self::back( 'too_many' );
		}
		/* translators: %s: style name. */
		$name                    = sprintf( __( '%s (copy)', 'printing-company-core' ), self::display_name( $id, $store['styles'][ $id ] ) );
		$new                     = self::new_id( $name );
		$store['styles'][ $new ] = array(
			'name'   => self::sanitize_name( $name, $new ),
			'values' => $store['styles'][ $id ]['values'],
		);
		self::save_store( $store );
		self::back( 'duplicated', array( 'edit' => $new ) );
	}

	/**
	 * Delete a style (never the active one).
	 */
	public static function handle_delete(): void {
		$id    = self::verify( 'delete' );
		$store = self::store();
		if ( $id === $store['active'] ) {
			self::back( 'active' );
		}
		unset( $store['styles'][ $id ] );
		self::save_store( $store );
		self::back( 'deleted' );
	}

	/**
	 * Download a style as JSON.
	 */
	public static function handle_export(): void {
		$id    = self::verify( 'export' );
		$style = self::get_style( $id );
		$data  = array(
			'format'  => self::FORMAT,
			'version' => 1,
			'name'    => self::display_name( $id, $style ),
			'values'  => $style['values'],
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="style-' . $id . '.json"' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Parse an exported style; null when invalid.
	 *
	 * @param string $json File content.
	 */
	public static function parse_export( string $json ): ?array {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || self::FORMAT !== ( $data['format'] ?? '' ) || ! isset( $data['values'] ) || ! is_array( $data['values'] ) ) {
			return null;
		}
		return array(
			'name'   => self::sanitize_name( $data['name'] ?? '', __( 'Imported style', 'printing-company-core' ) ),
			'values' => self::sanitize_values( $data['values'] ),
		);
	}

	/**
	 * Import a JSON file.
	 */
	public static function handle_import(): void {
		self::verify( 'import', false );
		$store = self::store();
		if ( count( $store['styles'] ) >= self::MAX_STYLES ) {
			self::back( 'too_many' );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- verified in verify(); only the temporary path is used.
		$file = $_FILES['style_file'] ?? null;
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? 1 ) || (int) $file['size'] > 200 * 1024 || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::back( 'bad_import' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temporary upload.
		$style = self::parse_export( (string) file_get_contents( $file['tmp_name'] ) );
		if ( ! $style ) {
			self::back( 'bad_import' );
		}
		$id                     = self::new_id( $style['name'] );
		$store['styles'][ $id ] = $style;
		self::save_store( $store );
		self::back( 'imported' );
	}

	/**
	 * Start previewing a style on the public site (current user only, one hour).
	 */
	public static function handle_preview(): void {
		$id = self::verify( 'preview' );
		set_transient( 'pcc_style_preview_' . get_current_user_id(), $id, HOUR_IN_SECONDS );
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	/**
	 * End the preview.
	 */
	public static function handle_preview_stop(): void {
		self::verify( 'preview_stop', false );
		delete_transient( 'pcc_style_preview_' . get_current_user_id() );
		self::back( 'stopped' );
	}

	/**
	 * Add back the ready-made styles that were deleted (existing ones are not touched).
	 */
	public static function handle_restore(): void {
		self::verify( 'restore', false );
		$store = self::store();
		foreach ( self::builtin_styles() as $id => $style ) {
			if ( ! isset( $store['styles'][ $id ] ) && count( $store['styles'] ) < self::MAX_STYLES ) {
				$store['styles'][ $id ] = $style;
			}
		}
		self::save_store( $store );
		self::back( 'restored' );
	}
}
