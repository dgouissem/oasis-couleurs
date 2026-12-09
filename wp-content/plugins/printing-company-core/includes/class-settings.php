<?php
/**
 * Company settings: contact details, social networks, forms, demo content, data retention.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page (Settings API) stored in a single option.
 */
final class Settings {

	public const OPTION = 'pcc_settings';
	public const PAGE   = 'pcc-settings';

	/**
	 * Cached option.
	 *
	 * @var array|null
	 */
	private static ?array $cache = null;

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'register_polylang_strings' ), 30 );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Default values. Contact details start as visible placeholders from the specification:
	 * they are never displayed on the public site until replaced.
	 */
	public static function defaults(): array {
		return array(
			'notification_email'  => '',
			'contact_email'       => '[Adresse e-mail à renseigner]',
			'phone'               => '[Numéro de téléphone à renseigner]',
			'address'             => '[Adresse physique à renseigner]',
			'hours'               => '[Horaires à renseigner]',
			'instagram'           => '[Liens des réseaux sociaux]',
			'facebook'            => '[Liens des réseaux sociaux]',
			'linkedin'            => '[Liens des réseaux sociaux]',
			'quote_page'          => 0,
			'contact_page'        => 0,
			'about_page'          => 0,
			'services_page'       => 0,
			'products_page'       => 0,
			'portfolio_page'      => 0,
			'legal_page'          => 0,
			'max_file_size'       => 10,
			'max_files'           => 5,
			'rate_limit'          => 5,
			'show_demo'           => 1,
			'retention_months'    => 0,
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Get a setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback when the key is unknown.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache[ $key ] ?? $default;
	}

	/**
	 * Update one setting programmatically (demo switch, CLI, seeding).
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value (already sanitised).
	 */
	public static function set( string $key, $value ): void {
		$stored         = get_option( self::OPTION, array() );
		$stored         = is_array( $stored ) ? $stored : array();
		$stored[ $key ] = $value;
		update_option( self::OPTION, $stored );
		self::flush_cache();
	}

	/**
	 * Store defaults on first activation.
	 */
	public static function ensure_defaults(): void {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Reset cache.
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Settings submenu.
	 */
	public static function menu(): void {
		add_submenu_page( Dashboard::MENU_SLUG, __( 'Settings', 'printing-company-core' ), __( 'Settings', 'printing-company-core' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Fields definitions: key => [section, label, type, help].
	 */
	private static function fields(): array {
		return array(
			'contact_email'       => array( 'contact', __( 'Public email address', 'printing-company-core' ), 'text', '' ),
			'phone'               => array( 'contact', __( 'Phone', 'printing-company-core' ), 'text', '' ),
			'address'             => array( 'contact', __( 'Address', 'printing-company-core' ), 'textarea', __( 'Translatable in Languages > Translations (Polylang).', 'printing-company-core' ) ),
			'hours'               => array( 'contact', __( 'Opening hours', 'printing-company-core' ), 'textarea', __( 'Translatable in Languages > Translations (Polylang).', 'printing-company-core' ) ),
			'instagram'           => array( 'social', 'Instagram', 'text', __( 'Full address of the official page, starting with https://', 'printing-company-core' ) ),
			'facebook'            => array( 'social', 'Facebook', 'text', '' ),
			'linkedin'            => array( 'social', 'LinkedIn', 'text', '' ),
			'notification_email'  => array( 'forms', __( 'Notification email', 'printing-company-core' ), 'email', __( 'Receives new quote and contact requests. Empty: the site administrator email.', 'printing-company-core' ) ),
			'quote_page'          => array( 'forms', __( 'Quote request page', 'printing-company-core' ), 'page', __( 'Page containing [pcc_quote_form], in the main language. "Request a quote" buttons point to it (and to its translations).', 'printing-company-core' ) ),
			'contact_page'        => array( 'forms', __( 'Contact page', 'printing-company-core' ), 'page', '' ),
			'about_page'          => array( 'pages', __( 'About page', 'printing-company-core' ), 'page', __( 'Pages in the main language: links and buttons point to them and to their translations.', 'printing-company-core' ) ),
			'services_page'       => array( 'pages', __( 'Services page', 'printing-company-core' ), 'page', '' ),
			'products_page'       => array( 'pages', __( 'Products page', 'printing-company-core' ), 'page', '' ),
			'portfolio_page'      => array( 'pages', __( 'Portfolio page', 'printing-company-core' ), 'page', '' ),
			'legal_page'          => array( 'pages', __( 'Legal notice page', 'printing-company-core' ), 'page', '' ),
			'max_file_size'       => array( 'forms', __( 'Maximum size per file (MB)', 'printing-company-core' ), 'number', __( 'Also limited by the hosting (upload_max_filesize).', 'printing-company-core' ) ),
			'max_files'           => array( 'forms', __( 'Maximum number of files per request', 'printing-company-core' ), 'number', '' ),
			'rate_limit'          => array( 'forms', __( 'Maximum submissions per hour and per visitor', 'printing-company-core' ), 'number', __( 'Anti-spam. The IP address is only kept as an irreversible hash for one hour.', 'printing-company-core' ) ),
			'show_demo'           => array( 'demo', __( 'Show demonstration content', 'printing-company-core' ), 'checkbox', __( 'Untick before the final launch: fictitious products, projects and testimonials disappear from the public site (they stay in the administration).', 'printing-company-core' ) ),
			'retention_months'    => array( 'privacy', __( 'Delete processed or archived requests after (months)', 'printing-company-core' ), 'number', __( '0 = never delete automatically. Attachments are deleted with the request.', 'printing-company-core' ) ),
			'delete_on_uninstall' => array( 'privacy', __( 'Delete all plugin data when uninstalling', 'printing-company-core' ), 'checkbox', __( 'Requests, attachments and settings. Content (services, products…) is kept.', 'printing-company-core' ) ),
		);
	}

	/**
	 * Register setting, sections and fields.
	 */
	public static function register(): void {
		register_setting(
			'pcc_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		$sections = array(
			'contact' => array( __( 'Contact details', 'printing-company-core' ), __( 'Values still written in [brackets] are placeholders: they are never shown on the public site.', 'printing-company-core' ) ),
			'social'  => array( __( 'Social networks', 'printing-company-core' ), '' ),
			'forms'   => array( __( 'Forms and attachments', 'printing-company-core' ), '' ),
			'pages'   => array( __( 'Site pages', 'printing-company-core' ), '' ),
			'demo'    => array( __( 'Demonstration content', 'printing-company-core' ), '' ),
			'privacy' => array( __( 'Personal data (GDPR)', 'printing-company-core' ), '' ),
		);
		foreach ( $sections as $id => $section ) {
			add_settings_section(
				'pcc_' . $id,
				$section[0],
				static function () use ( $section ) {
					if ( $section[1] ) {
						echo '<p>' . esc_html( $section[1] ) . '</p>';
					}
				},
				self::PAGE
			);
		}

		foreach ( self::fields() as $key => $field ) {
			add_settings_field(
				'pcc_' . $key,
				$field[1],
				array( __CLASS__, 'render_field' ),
				self::PAGE,
				'pcc_' . $field[0],
				array(
					'key'       => $key,
					'type'      => $field[2],
					'help'      => $field[3],
					'label_for' => 'pcc-' . $key,
				)
			);
		}
	}

	/**
	 * Render one field.
	 *
	 * @param array $args Field args.
	 */
	public static function render_field( array $args ): void {
		$key   = $args['key'];
		$value = self::get( $key );
		$name  = self::OPTION . '[' . $key . ']';
		$id    = 'pcc-' . $key;
		switch ( $args['type'] ) {
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'checkbox':
				printf( '<input type="hidden" name="%2$s" value="0" /><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />', esc_attr( $id ), esc_attr( $name ), checked( 1, (int) $value, false ) );
				break;
			case 'number':
				printf( '<input type="number" min="0" step="1" id="%1$s" name="%2$s" value="%3$s" class="small-text" />', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'page':
				wp_dropdown_pages(
					array(
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => (int) $value,
						'show_option_none'  => esc_html__( '— Select —', 'printing-company-core' ),
						'option_none_value' => '0',
					)
				);
				break;
			default:
				printf( '<input type="%4$s" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), 'email' === $args['type'] ? 'email' : 'text' );
		}
		if ( 'checkbox' !== $args['type'] && 'number' !== $args['type'] && 'page' !== $args['type'] && is_string( $value ) && '' !== $value && pcc_is_placeholder( $value ) ) {
			echo ' <span class="pcc-placeholder-warning">' . esc_html__( 'To be completed', 'printing-company-core' ) . '</span>';
		}
		if ( $args['help'] ) {
			echo '<p class="description">' . esc_html( $args['help'] ) . '</p>';
		}
	}

	/**
	 * Sanitise the whole option.
	 *
	 * @param mixed $input Raw input.
	 */
	public static function sanitize( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$output = self::defaults();
		$stored = get_option( self::OPTION, array() );
		$output = array_merge( $output, is_array( $stored ) ? $stored : array() );

		foreach ( self::fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$raw = $input[ $key ];
			switch ( $field[2] ) {
				case 'textarea':
					$output[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				case 'checkbox':
					$output[ $key ] = empty( $raw ) ? 0 : 1;
					break;
				case 'number':
				case 'page':
					$output[ $key ] = absint( $raw );
					break;
				case 'email':
					$output[ $key ] = sanitize_email( (string) $raw );
					break;
				default:
					$value = sanitize_text_field( (string) $raw );
					if ( 'social' === $field[0] && ! pcc_is_placeholder( $value ) ) {
						$value = esc_url_raw( $value, array( 'https', 'http' ) );
					}
					if ( 'contact_email' === $key && ! pcc_is_placeholder( $value ) ) {
						$value = sanitize_email( $value );
					}
					$output[ $key ] = $value;
			}
		}
		$output['max_file_size'] = max( 1, min( 64, (int) $output['max_file_size'] ) );
		$output['max_files']     = max( 0, min( 10, (int) $output['max_files'] ) );
		$output['rate_limit']    = max( 1, min( 100, (int) $output['rate_limit'] ) );
		return $output;
	}

	/**
	 * Settings page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Oasis Couleurs settings', 'printing-company-core' ) . '</h1>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'pcc_settings_group' );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';
		echo '<h2>' . esc_html__( 'Shortcodes', 'printing-company-core' ) . '</h2><p>' . esc_html__( 'Add them with the "Shortcode" block:', 'printing-company-core' ) . '</p><ul class="pcc-shortcodes">';
		$shortcodes = array(
			'[pcc_quote_form]'              => __( 'Quote request form', 'printing-company-core' ),
			'[pcc_contact_form]'            => __( 'Contact form', 'printing-company-core' ),
			'[pcc_services number="8"]'     => __( 'Services grid', 'printing-company-core' ),
			'[pcc_products category=""]'    => __( 'Products grid (optional category slug)', 'printing-company-core' ),
			'[pcc_portfolio number="6" filter="yes" more="yes"]' => __( 'Portfolio, filterable by category ("more" adds a link to the Portfolio page)', 'printing-company-core' ),
			'[pcc_testimonials number="3"]' => __( 'Testimonials (only those authorised for publication)', 'printing-company-core' ),
			'[pcc_contact_info]'            => __( 'Contact details (completed fields only)', 'printing-company-core' ),
			'[pcc_social_links]'            => __( 'Social network links (completed fields only)', 'printing-company-core' ),
		);
		foreach ( $shortcodes as $code => $label ) {
			echo '<li><code>' . esc_html( $code ) . '</code> — ' . esc_html( $label ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Let Polylang translate the free-text contact details.
	 */
	public static function register_polylang_strings(): void {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( array( 'address', 'hours' ) as $key ) {
			$value = (string) self::get( $key, '' );
			if ( ! pcc_is_placeholder( $value ) ) {
				pll_register_string( 'pcc_' . $key, $value, 'Oasis Couleurs', true );
			}
		}
	}
}
