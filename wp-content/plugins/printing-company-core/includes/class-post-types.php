<?php
/**
 * Content types, taxonomies, quote statuses and capabilities.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the business content types.
 */
final class Post_Types {

	public const SERVICE     = 'services';
	public const PRODUCT     = 'products';
	public const PORTFOLIO   = 'portfolio';
	public const TESTIMONIAL = 'testimonials';
	public const QUOTE       = 'quote_requests';

	public const PRODUCT_CAT   = 'pcc_product_cat';
	public const PORTFOLIO_CAT = 'pcc_portfolio_cat';

	/**
	 * Capabilities given to administrators and editors to manage quote requests (personal data).
	 */
	public const QUOTE_CAPS = array(
		'edit_pcc_quotes',
		'edit_others_pcc_quotes',
		'edit_private_pcc_quotes',
		'read_private_pcc_quotes',
		'delete_pcc_quotes',
		'delete_others_pcc_quotes',
		'delete_private_pcc_quotes',
	);

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_filter( 'pll_get_post_types', array( __CLASS__, 'polylang_post_types' ), 10, 2 );
		add_filter( 'pll_get_taxonomies', array( __CLASS__, 'polylang_taxonomies' ), 10, 2 );
	}

	/**
	 * Quote request statuses: slug => label.
	 *
	 * @return array<string, string>
	 */
	public static function quote_statuses(): array {
		return array(
			'pcc_new'      => _x( 'New', 'quote status', 'printing-company-core' ),
			'pcc_progress' => _x( 'In progress', 'quote status', 'printing-company-core' ),
			'pcc_waiting'  => _x( 'On hold', 'quote status', 'printing-company-core' ),
			'pcc_done'     => _x( 'Processed', 'quote status', 'printing-company-core' ),
			'pcc_archived' => _x( 'Archived', 'quote status', 'printing-company-core' ),
		);
	}

	/**
	 * Public content types handled by this plugin.
	 *
	 * @return string[]
	 */
	public static function public_types(): array {
		return array( self::SERVICE, self::PRODUCT, self::PORTFOLIO, self::TESTIMONIAL );
	}

	/**
	 * Register everything.
	 */
	public static function register(): void {
		$common = array(
			'public'        => true,
			'show_in_rest'  => true,
			'menu_position' => 25,
			// Lists are pages (Services, Products, Portfolio) with an editable, translated introduction.
			'has_archive'   => false,
		);

		register_post_type(
			self::SERVICE,
			$common + array(
				'labels'    => self::labels( __( 'Services', 'printing-company-core' ), __( 'Service', 'printing-company-core' ) ),
				'menu_icon' => 'dashicons-art',
				'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
				'rewrite'   => array(
					'slug'       => 'services',
					'with_front' => false,
				),
			)
		);

		register_post_type(
			self::PRODUCT,
			array_merge(
				$common,
				array(
					'labels'        => self::labels( __( 'Products', 'printing-company-core' ), __( 'Product', 'printing-company-core' ) ),
					'menu_icon'     => 'dashicons-products',
					'menu_position' => 26,
					'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
					'rewrite'       => array(
						'slug'       => 'produits',
						'with_front' => false,
					),
				)
			)
		);

		register_post_type(
			self::PORTFOLIO,
			array_merge(
				$common,
				array(
					'labels'        => self::labels( __( 'Portfolio', 'printing-company-core' ), __( 'Project', 'printing-company-core' ) ),
					'menu_icon'     => 'dashicons-format-gallery',
					'menu_position' => 27,
					'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
					'rewrite'       => array(
						'slug'       => 'realisations',
						'with_front' => false,
					),
				)
			)
		);

		register_post_type(
			self::TESTIMONIAL,
			array(
				'labels'              => self::labels( __( 'Testimonials', 'printing-company-core' ), __( 'Testimonial', 'printing-company-core' ) ),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'menu_position'       => 28,
				'menu_icon'           => 'dashicons-format-quote',
				'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
			)
		);

		register_post_type(
			self::QUOTE,
			array(
				'labels'              => array(
					'name'               => __( 'Requests', 'printing-company-core' ),
					'singular_name'      => __( 'Request', 'printing-company-core' ),
					'menu_name'          => __( 'Requests', 'printing-company-core' ),
					'all_items'          => __( 'Quote and contact requests', 'printing-company-core' ),
					'edit_item'          => __( 'Request details', 'printing-company-core' ),
					'search_items'       => __( 'Search requests', 'printing-company-core' ),
					'not_found'          => __( 'No request yet.', 'printing-company-core' ),
					'not_found_in_trash' => __( 'No request in the trash.', 'printing-company-core' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => Dashboard::MENU_SLUG,
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'capability_type'     => array( 'pcc_quote', 'pcc_quotes' ),
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			)
		);

		foreach ( self::quote_statuses() as $status => $label ) {
			register_post_status(
				$status,
				array(
					'label'                     => $label,
					'public'                    => false,
					'protected'                 => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => 'pcc_archived' !== $status,
					'show_in_admin_status_list' => true,
					/* translators: %s: number of requests. */
					'label_count'               => _n_noop( '%s request', '%s requests', 'printing-company-core' ),
				)
			);
		}
		// Status labels in the views list ("New (3)") need the label itself.
		global $wp_post_statuses;
		foreach ( self::quote_statuses() as $status => $label ) {
			if ( isset( $wp_post_statuses[ $status ] ) ) {
				$wp_post_statuses[ $status ]->label_count = array(
					0          => $label . ' <span class="count">(%s)</span>',
					1          => $label . ' <span class="count">(%s)</span>',
					'singular' => $label . ' <span class="count">(%s)</span>',
					'plural'   => $label . ' <span class="count">(%s)</span>',
					'context'  => null,
					'domain'   => null,
				);
			}
		}

		register_taxonomy(
			self::PRODUCT_CAT,
			array( self::PRODUCT ),
			array(
				'labels'            => self::tax_labels( __( 'Product categories', 'printing-company-core' ), __( 'Product category', 'printing-company-core' ) ),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'categorie-produit',
					'with_front' => false,
				),
			)
		);

		register_taxonomy(
			self::PORTFOLIO_CAT,
			array( self::PORTFOLIO ),
			array(
				'labels'            => self::tax_labels( __( 'Project categories', 'printing-company-core' ), __( 'Project category', 'printing-company-core' ) ),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'categorie-realisation',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Post type labels.
	 *
	 * @param string $plural   Plural.
	 * @param string $singular Singular.
	 */
	private static function labels( string $plural, string $singular ): array {
		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'menu_name'          => $plural,
			/* translators: %s: item type, e.g. "Service". */
			'add_new_item'       => sprintf( __( 'Add: %s', 'printing-company-core' ), $singular ),
			/* translators: %s: item type, e.g. "Service". */
			'edit_item'          => sprintf( __( 'Edit: %s', 'printing-company-core' ), $singular ),
			/* translators: %s: item type, e.g. "Service". */
			'new_item'           => sprintf( __( 'New: %s', 'printing-company-core' ), $singular ),
			/* translators: %s: item type, e.g. "Service". */
			'view_item'          => sprintf( __( 'View: %s', 'printing-company-core' ), $singular ),
			'all_items'          => $plural,
			'search_items'       => __( 'Search', 'printing-company-core' ),
			'not_found'          => __( 'Nothing found.', 'printing-company-core' ),
			'not_found_in_trash' => __( 'Nothing found in the trash.', 'printing-company-core' ),
			'featured_image'     => __( 'Main image', 'printing-company-core' ),
			'set_featured_image' => __( 'Set main image', 'printing-company-core' ),
		);
	}

	/**
	 * Taxonomy labels.
	 *
	 * @param string $plural   Plural.
	 * @param string $singular Singular.
	 */
	private static function tax_labels( string $plural, string $singular ): array {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			'menu_name'     => __( 'Categories', 'printing-company-core' ),
			/* translators: %s: taxonomy name. */
			'add_new_item'  => sprintf( __( 'Add: %s', 'printing-company-core' ), $singular ),
			/* translators: %s: taxonomy name. */
			'edit_item'     => sprintf( __( 'Edit: %s', 'printing-company-core' ), $singular ),
			'search_items'  => __( 'Search', 'printing-company-core' ),
			'all_items'     => $plural,
		);
	}

	/**
	 * Make the public content types translatable in Polylang (quote requests stay single-language).
	 *
	 * @param array $post_types Post types.
	 * @param bool  $is_settings Whether on the Polylang settings screen.
	 */
	public static function polylang_post_types( $post_types, $is_settings ) {
		if ( ! $is_settings ) {
			foreach ( self::public_types() as $type ) {
				$post_types[ $type ] = $type;
			}
		}
		return $post_types;
	}

	/**
	 * Make our taxonomies translatable in Polylang.
	 *
	 * @param array $taxonomies Taxonomies.
	 * @param bool  $is_settings Whether on the Polylang settings screen.
	 */
	public static function polylang_taxonomies( $taxonomies, $is_settings ) {
		if ( ! $is_settings ) {
			$taxonomies[ self::PRODUCT_CAT ]   = self::PRODUCT_CAT;
			$taxonomies[ self::PORTFOLIO_CAT ] = self::PORTFOLIO_CAT;
		}
		return $taxonomies;
	}

	/**
	 * Activation: capabilities, private upload folder, rewrite rules.
	 */
	public static function activate(): void {
		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				foreach ( self::QUOTE_CAPS as $cap ) {
					$role->add_cap( $cap );
				}
			}
		}
		Uploads::ensure_private_dir();
		Settings::ensure_defaults();
		self::register();
		flush_rewrite_rules();
		if ( ! wp_next_scheduled( Privacy::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Privacy::CRON_HOOK );
		}
	}

	/**
	 * Deactivation: keep data, drop rewrite rules and cron.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Privacy::CRON_HOOK );
		flush_rewrite_rules();
	}
}
