<?php
/**
 * Polylang (free) integration: creates the French, English and Arabic languages, applies the URL and
 * menu settings, translates the tagline, and adds an x-default hreflang link.
 *
 * Languages and settings go through Polylang's own REST API (included in Polylang 3.7+), called
 * internally with an administrator account, with a fallback on the Polylang model for older versions.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Multilingual helper.
 */
final class Multilingual {

	/**
	 * Polylang settings applied by setup(): /fr/ hidden (main language at the root), /en/ and /ar/
	 * directories, no browser detection (keeps crawlers and the per-language sitemaps reachable),
	 * home pages at /en/ and /ar/ rather than /en/home/.
	 */
	public const SETTINGS = array(
		'force_lang'    => 1,
		'hide_default'  => true,
		'rewrite'       => true,
		'redirect_lang' => true,
		'browser'       => false,
		'sync'          => array( 'taxonomies', '_thumbnail_id', 'menu_order' ),
	);

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'pll_rel_hreflang_attributes', array( __CLASS__, 'x_default' ) );
	}

	/**
	 * Whether Polylang is loaded.
	 */
	public static function available(): bool {
		return function_exists( 'pll_languages_list' ) && function_exists( 'PLL' );
	}

	/**
	 * Slugs of the languages defined in Polylang (empty without Polylang).
	 *
	 * @return string[]
	 */
	public static function languages(): array {
		if ( ! self::available() ) {
			return array();
		}
		return array_values( array_filter( (array) pll_languages_list( array( 'fields' => 'slug' ) ) ) );
	}

	/**
	 * Default (main) language slug, "fr" without Polylang.
	 */
	public static function default_language(): string {
		$lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
		return $lang ? $lang : 'fr';
	}

	/**
	 * Create the missing languages and apply the settings.
	 *
	 * @param array $languages Languages from includes/content/structure.php (slug => name, locale, rtl, flag).
	 * @return string[] Log lines (English, for WP-CLI and the admin notice).
	 */
	public static function setup( array $languages ): array {
		if ( ! self::available() ) {
			return array( 'Polylang is not active: nothing done.' );
		}
		$log      = array();
		$existing = self::languages();
		$order    = 0;
		foreach ( $languages as $slug => $language ) {
			if ( in_array( $slug, $existing, true ) ) {
				$log[] = sprintf( 'Language "%s" already exists.', $slug );
				++$order;
				continue;
			}
			$args = array(
				'name'       => $language['name'],
				'slug'       => $slug,
				'locale'     => $language['locale'],
				'is_rtl'     => (bool) $language['rtl'],
				'term_group' => $order,
			);
			if ( $language['flag'] ) {
				$args['flag_code'] = $language['flag'];
			}
			$log[] = self::add_language( $args ) ? sprintf( 'Language "%s" created.', $slug ) : sprintf( 'Language "%s" could not be created: add it in Languages > Languages.', $slug );
			++$order;
		}
		$log[] = self::update_settings( self::SETTINGS ) ? 'Polylang settings applied (URLs /, /en/, /ar/; browser detection off).' : 'Polylang settings could not be applied: check Languages > Settings.';
		return $log;
	}

	/**
	 * Add one language.
	 *
	 * @param array $args REST arguments (name, slug, locale, is_rtl, term_group, flag_code).
	 */
	private static function add_language( array $args ): bool {
		$response = self::rest( 'POST', '/pll/v1/languages', $args );
		if ( null !== $response ) {
			self::clean_cache();
			return ! $response->is_error();
		}
		// Polylang < 3.7: model API.
		$model = PLL()->model ?? null;
		$old   = array(
			'name'       => $args['name'],
			'slug'       => $args['slug'],
			'locale'     => $args['locale'],
			'rtl'        => $args['is_rtl'] ? 1 : 0,
			'term_group' => $args['term_group'],
			'flag'       => $args['flag_code'] ?? '',
		);
		if ( $model && isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'add' ) ) {
			$result = $model->languages->add( $old );
		} elseif ( $model && method_exists( $model, 'add_language' ) ) {
			$result = $model->add_language( $old );
		} else {
			return false;
		}
		self::clean_cache();
		return true === $result || ( ! is_wp_error( $result ) && ! ( is_object( $result ) && method_exists( $result, 'has_errors' ) && $result->has_errors() ) );
	}

	/**
	 * Update Polylang settings.
	 *
	 * @param array $values Settings (keys of the Polylang settings REST API).
	 */
	public static function update_settings( array $values ): bool {
		if ( ! self::available() ) {
			return false;
		}
		$response = self::rest( 'PATCH', '/pll/v1/settings', $values );
		if ( null !== $response ) {
			return ! $response->is_error();
		}
		// Polylang < 3.7: plain option.
		$options = get_option( 'polylang', array() );
		if ( ! is_array( $options ) ) {
			return false;
		}
		foreach ( $values as $key => $value ) {
			$options[ $key ] = is_bool( $value ) ? (int) $value : $value;
		}
		return update_option( 'polylang', $options ) || get_option( 'polylang' ) === $options;
	}

	/**
	 * Assign menus to theme locations for each language.
	 *
	 * @param array<string, array<string, int>> $locations location => ( language slug => menu ID ).
	 */
	public static function assign_menus( array $locations ): bool {
		$options = get_option( 'polylang', array() );
		$current = is_array( $options ) && isset( $options['nav_menus'] ) && is_array( $options['nav_menus'] ) ? $options['nav_menus'] : array();
		$theme   = (string) get_option( 'stylesheet' );
		foreach ( $locations as $location => $menus ) {
			foreach ( $menus as $lang => $menu_id ) {
				$current[ $theme ][ $location ][ $lang ] = (int) $menu_id;
			}
		}
		return self::update_settings( array( 'nav_menus' => $current ) );
	}

	/**
	 * Translate a string registered in Languages > Translations (e.g. the tagline) for one language.
	 * Does not overwrite an existing translation.
	 *
	 * @param string $original    Original (main language) string.
	 * @param string $lang        Language slug.
	 * @param string $translation Translation.
	 */
	public static function translate_string( string $original, string $lang, string $translation ): bool {
		if ( ! self::available() || ! class_exists( '\PLL_MO' ) || ! isset( PLL()->model ) ) {
			return false;
		}
		$language = PLL()->model->get_language( $lang );
		if ( ! $language ) {
			return false;
		}
		$mo = new \PLL_MO();
		$mo->import_from_db( $language );
		$current = $mo->translate( $original );
		if ( '' !== $current && $current !== $original ) {
			return true;
		}
		$mo->add_entry( $mo->make_entry( $original, $translation ) );
		$mo->export_to_db( $language );
		return true;
	}

	/**
	 * Add an x-default hreflang = the page in the main language (French), as recommended by Google for sites
	 * whose language is chosen in the URL.
	 *
	 * @param array<string, string> $hreflangs hreflang => URL.
	 * @return array<string, string>
	 */
	public static function x_default( $hreflangs ) {
		if ( ! is_array( $hreflangs ) || isset( $hreflangs['x-default'] ) ) {
			return $hreflangs;
		}
		$default = self::default_language();
		foreach ( $hreflangs as $code => $url ) {
			if ( 0 === strpos( strtolower( (string) $code ), $default ) ) {
				$hreflangs['x-default'] = $url;
				break;
			}
		}
		return $hreflangs;
	}

	/**
	 * Internal REST request to Polylang as an administrator.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route.
	 * @param array  $body   Parameters.
	 * @return \WP_REST_Response|null Null when the route does not exist (Polylang < 3.7).
	 */
	private static function rest( string $method, string $route, array $body ): ?\WP_REST_Response {
		if ( ! function_exists( 'rest_do_request' ) ) {
			return null;
		}
		$server = rest_get_server();
		if ( ! isset( $server->get_routes()[ $route ] ) ) {
			return null;
		}
		$previous = get_current_user_id();
		if ( ! current_user_can( 'manage_options' ) ) {
			$admins = get_users(
				array(
					'role'   => 'administrator',
					'number' => 1,
					'fields' => 'ID',
				)
			);
			if ( ! $admins ) {
				return null;
			}
			wp_set_current_user( (int) $admins[0] );
		}
		$request = new \WP_REST_Request( $method, $route );
		foreach ( $body as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$response = rest_do_request( $request );
		wp_set_current_user( $previous );
		return $response;
	}

	/**
	 * Refresh Polylang's language cache after a change.
	 */
	private static function clean_cache(): void {
		$model = PLL()->model ?? null;
		if ( $model && method_exists( $model, 'clean_languages_cache' ) ) {
			$model->clean_languages_cache();
		}
	}
}
