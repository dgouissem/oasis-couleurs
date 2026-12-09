<?php
/**
 * Initial and demonstration content: admin page (languages, import), visibility switch, removal, badges.
 *
 * - Pages, services and categories from the specification are initial content (ready to publish),
 *   imported in French, English and Arabic by Content::import().
 * - Products, portfolio projects and testimonials are demonstration content, flagged with
 *   _pcc_is_demo = 1, labelled in the administration and hidden from the public site when the
 *   "Show demonstration content" setting is off.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Demonstration content manager.
 */
final class Demo {

	public const PAGE = 'pcc-demo';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'pre_get_posts', array( __CLASS__, 'hide_on_front' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'admin_post_pcc_demo', array( __CLASS__, 'handle' ) );
		foreach ( Post_Types::public_types() as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'column_header' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		}
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	/**
	 * Exclude demo content from every public query when the switch is off.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function hide_on_front( \WP_Query $query ): void {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		if ( pcc_show_demo() || $query->get( 'pcc_include_demo' ) ) {
			return;
		}
		$types = (array) $query->get( 'post_type' );
		$ours  = array_intersect( $types, Post_Types::public_types() );
		$tax   = $query->is_tax( array( Post_Types::PRODUCT_CAT, Post_Types::PORTFOLIO_CAT ) );
		if ( ! $ours && ! $tax && ! in_array( 'any', $types, true ) && ! $query->is_search() ) {
			return;
		}
		$meta_query   = (array) $query->get( 'meta_query' );
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_pcc_is_demo',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_pcc_is_demo',
				'value'   => '1',
				'compare' => '!=',
			),
		);
		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Number of demo items.
	 */
	public static function count(): int {
		$query = new \WP_Query(
			array(
				'post_type'        => Post_Types::public_types(),
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => '_pcc_is_demo', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'             => '',
				'pcc_include_demo' => true,
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Admin submenu.
	 */
	public static function menu(): void {
		add_submenu_page( Dashboard::MENU_SLUG, __( 'Demonstration content', 'printing-company-core' ), __( 'Demo content', 'printing-company-core' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Admin page.
	 */
	public static function render(): void {
		$count = self::count();
		$shown = pcc_show_demo();
		echo '<div class="wrap"><h1>' . esc_html__( 'Initial and demonstration content', 'printing-company-core' ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$done = isset( $_GET['pcc_done'] ) ? sanitize_key( wp_unslash( $_GET['pcc_done'] ) ) : '';
		if ( $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Done.', 'printing-company-core' ) . '</p></div>';
		}

		if ( Multilingual::available() ) {
			$missing = array_diff( array_keys( Content::structure()['languages'] ), Multilingual::languages() );
			echo '<h2>' . esc_html__( '1. Languages', 'printing-company-core' ) . '</h2><p>' . esc_html__( 'Creates French (main language, at the root of the site), English (/en/) and Arabic (/ar/, right to left) in Polylang and applies the recommended settings.', 'printing-company-core' ) . '</p>';
			echo '<p><strong>' . esc_html( $missing ? __( 'Missing languages:', 'printing-company-core' ) . ' ' . implode( ', ', $missing ) : __( 'The three languages are configured.', 'printing-company-core' ) ) . '</strong></p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'pcc_demo_languages' );
			echo '<input type="hidden" name="action" value="pcc_demo" /><input type="hidden" name="pcc_action" value="languages" />';
			submit_button( __( 'Set up the languages', 'printing-company-core' ), $missing ? 'primary' : 'secondary', 'submit', false );
			echo '</form><h2>' . esc_html__( '2. Content', 'printing-company-core' ) . '</h2>';
		} else {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Polylang is not active: the content will only be imported in French.', 'printing-company-core' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'The import creates, in each language, the pages (home, about, services, products, portfolio, quote, contact, legal notice, privacy policy), the 8 services, the categories, the menus and the SEO titles and descriptions from the specification, plus example products, portfolio projects and testimonials flagged as demonstration content. Running it again never creates duplicates and never overwrites what you edited.', 'printing-company-core' ) . '</p>';
		echo '<p>' . esc_html__( 'Demonstration items carry a "Demonstration content" label in the lists. Portfolio projects show "Presentation example – demonstration project" and testimonials show "Example testimonial – to be replaced with an authentic client review" on the public site.', 'printing-company-core' ) . '</p>';

		/* translators: %d: number of items. */
		echo '<p><strong>' . esc_html( sprintf( _n( '%d demonstration item.', '%d demonstration items.', $count, 'printing-company-core' ), $count ) ) . '</strong> ';
		echo esc_html( $shown ? __( 'Currently visible on the public site.', 'printing-company-core' ) : __( 'Currently hidden from the public site.', 'printing-company-core' ) ) . '</p>';

		$actions = array(
			'import' => array( __( 'Import initial and demonstration content', 'printing-company-core' ), 'primary' ),
			'toggle' => array( $shown ? __( 'Hide demonstration content', 'printing-company-core' ) : __( 'Show demonstration content', 'printing-company-core' ), 'secondary' ),
			'delete' => array( __( 'Delete demonstration content permanently', 'printing-company-core' ), 'delete' ),
		);
		echo '<div class="pcc-demo-actions">';
		foreach ( $actions as $action => $button ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'pcc_demo_' . $action );
			echo '<input type="hidden" name="action" value="pcc_demo" /><input type="hidden" name="pcc_action" value="' . esc_attr( $action ) . '" />';
			$attrs = 'delete' === $action ? array( 'onclick' => 'return confirm(' . wp_json_encode( __( 'Delete all demonstration content permanently?', 'printing-company-core' ) ) . ');' ) : null;
			submit_button( $button[0], $button[1], 'submit', false, $attrs );
			echo '</form>';
		}
		echo '</div></div>';
	}

	/**
	 * Handle the admin actions.
	 */
	public static function handle(): void {
		$action = isset( $_POST['pcc_action'] ) ? sanitize_key( wp_unslash( $_POST['pcc_action'] ) ) : '';
		check_admin_referer( 'pcc_demo_' . $action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'printing-company-core' ), '', array( 'response' => 403 ) );
		}
		switch ( $action ) {
			case 'languages':
				Multilingual::setup( Content::structure()['languages'] );
				break;
			case 'import':
				self::import();
				break;
			case 'toggle':
				Settings::set( 'show_demo', pcc_show_demo() ? 0 : 1 );
				break;
			case 'delete':
				self::delete();
				break;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&pcc_done=' . $action ) );
		exit;
	}

	/**
	 * Import the initial content in every configured language (see Content::import()).
	 *
	 * @return int Number of items created.
	 */
	public static function import(): int {
		return Content::import();
	}

	/**
	 * Permanently delete demonstration items (and their translations flagged as demo).
	 *
	 * @return int Number deleted.
	 */
	public static function delete(): int {
		$ids = get_posts(
			array(
				'post_type'        => Post_Types::public_types(),
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => '_pcc_is_demo', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'             => '',
				'pcc_include_demo' => true,
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		return count( $ids );
	}

	/**
	 * "Demo" column header.
	 *
	 * @param array $columns Columns.
	 */
	public static function column_header( array $columns ): array {
		$columns['pcc_demo'] = __( 'Demo', 'printing-company-core' );
		return $columns;
	}

	/**
	 * "Demo" column.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column( string $column, int $post_id ): void {
		if ( 'pcc_demo' === $column && pcc_is_demo( $post_id ) ) {
			echo '<span class="pcc-demo-badge">' . esc_html__( 'Demonstration content', 'printing-company-core' ) . '</span>';
		}
	}

	/**
	 * State label next to the title in lists.
	 *
	 * @param array    $states States.
	 * @param \WP_Post $post   Post.
	 */
	public static function post_state( array $states, \WP_Post $post ): array {
		if ( in_array( $post->post_type, Post_Types::public_types(), true ) && pcc_is_demo( $post ) ) {
			$states['pcc_demo'] = __( 'Demo', 'printing-company-core' );
		}
		return $states;
	}
}
