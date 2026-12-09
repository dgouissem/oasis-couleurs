<?php
/**
 * "Oasis Couleurs" admin menu, dashboard page and WordPress dashboard widget.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Business dashboard.
 */
final class Dashboard {

	public const MENU_SLUG = 'pcc-dashboard';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
	}

	/**
	 * Top-level menu with a "new requests" counter.
	 */
	public static function menu(): void {
		$new    = self::counts()['pcc_new'];
		$bubble = $new ? ' <span class="awaiting-mod count-' . (int) $new . '"><span class="pending-count">' . (int) $new . '</span></span>' : '';
		add_menu_page(
			__( 'Oasis Couleurs', 'printing-company-core' ),
			__( 'Oasis Couleurs', 'printing-company-core' ) . $bubble,
			'edit_pcc_quotes',
			self::MENU_SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-art',
			3
		);
		add_submenu_page( self::MENU_SLUG, __( 'Dashboard', 'printing-company-core' ), __( 'Dashboard', 'printing-company-core' ), 'edit_pcc_quotes', self::MENU_SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Number of requests per status, plus total.
	 *
	 * @return array<string, int>
	 */
	public static function counts(): array {
		$raw    = wp_count_posts( Post_Types::QUOTE );
		$counts = array( 'total' => 0 );
		foreach ( array_keys( Post_Types::quote_statuses() ) as $status ) {
			$counts[ $status ] = isset( $raw->$status ) ? (int) $raw->$status : 0;
			$counts['total']  += $counts[ $status ];
		}
		return $counts;
	}

	/**
	 * Latest requests.
	 *
	 * @param int $number How many.
	 * @return \WP_Post[]
	 */
	private static function latest( int $number ): array {
		return get_posts(
			array(
				'post_type'      => Post_Types::QUOTE,
				'post_status'    => array_keys( Post_Types::quote_statuses() ),
				'posts_per_page' => $number,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}

	/**
	 * Summary block shared by the page and the widget.
	 *
	 * @param int $latest Number of latest requests.
	 */
	private static function summary( int $latest ): void {
		$counts   = self::counts();
		$list_url = admin_url( 'edit.php?post_type=' . Post_Types::QUOTE );
		$cards    = array(
			'total'        => __( 'Requests received', 'printing-company-core' ),
			'pcc_new'      => __( 'New', 'printing-company-core' ),
			'pcc_progress' => __( 'In progress', 'printing-company-core' ),
			'pcc_waiting'  => __( 'On hold', 'printing-company-core' ),
		);
		echo '<div class="pcc-cards">';
		foreach ( $cards as $key => $label ) {
			$url = 'total' === $key ? $list_url : add_query_arg( 'post_status', $key, $list_url );
			printf( '<a class="pcc-card pcc-card--%1$s" href="%2$s"><span class="pcc-card__number">%3$d</span><span class="pcc-card__label">%4$s</span></a>', esc_attr( $key ), esc_url( $url ), (int) $counts[ $key ], esc_html( $label ) );
		}
		echo '</div>';

		echo '<h2>' . esc_html__( 'Latest requests', 'printing-company-core' ) . '</h2>';
		$posts = self::latest( $latest );
		if ( ! $posts ) {
			echo '<p>' . esc_html__( 'No request yet.', 'printing-company-core' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Request', 'printing-company-core' ) . '</th><th>' . esc_html__( 'Status', 'printing-company-core' ) . '</th><th>' . esc_html__( 'Received', 'printing-company-core' ) . '</th></tr></thead><tbody>';
		foreach ( $posts as $post ) {
			printf(
				'<tr><td><a href="%1$s">%2$s</a></td><td>%3$s</td><td>%4$s</td></tr>',
				esc_url( (string) get_edit_post_link( $post->ID ) ),
				esc_html( get_the_title( $post ) ),
				Quotes_Admin::status_badge( $post->post_status ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge().
				esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) )
			);
		}
		echo '</tbody></table>';
		echo '<p><a class="button" href="' . esc_url( $list_url ) . '">' . esc_html__( 'All requests', 'printing-company-core' ) . '</a></p>';
	}

	/**
	 * Dashboard page.
	 */
	public static function render(): void {
		echo '<div class="wrap pcc-dashboard"><h1>' . esc_html__( 'Oasis Couleurs – Dashboard', 'printing-company-core' ) . '</h1>';

		if ( pcc_show_demo() && Demo::count() > 0 ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Demonstration content is visible on the public site. Hide it or delete it before the final launch.', 'printing-company-core' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=' . Demo::PAGE ) ) . '">' . esc_html__( 'Manage demonstration content', 'printing-company-core' ) . '</a></p></div>';
		}
		self::missing_settings_notice();

		self::summary( 10 );

		echo '<h2>' . esc_html__( 'Quick access', 'printing-company-core' ) . '</h2><div class="pcc-quick">';
		$links = array(
			array( Post_Types::SERVICE, __( 'Services', 'printing-company-core' ) ),
			array( Post_Types::PRODUCT, __( 'Products', 'printing-company-core' ) ),
			array( Post_Types::PORTFOLIO, __( 'Portfolio', 'printing-company-core' ) ),
			array( Post_Types::TESTIMONIAL, __( 'Testimonials', 'printing-company-core' ) ),
		);
		foreach ( $links as $link ) {
			echo '<div class="pcc-quick__item"><strong>' . esc_html( $link[1] ) . '</strong> ';
			echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . $link[0] ) ) . '">' . esc_html__( 'Manage', 'printing-company-core' ) . '</a> · ';
			echo '<a href="' . esc_url( admin_url( 'post-new.php?post_type=' . $link[0] ) ) . '">' . esc_html__( 'Add', 'printing-company-core' ) . '</a></div>';
		}
		if ( current_user_can( 'manage_options' ) ) {
			echo '<div class="pcc-quick__item"><strong>' . esc_html__( 'Contact details and settings', 'printing-company-core' ) . '</strong> <a href="' . esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ) . '">' . esc_html__( 'Open', 'printing-company-core' ) . '</a></div>';
			echo '<div class="pcc-quick__item"><strong>' . esc_html__( 'Logo, colours and menus', 'printing-company-core' ) . '</strong> <a href="' . esc_url( admin_url( 'customize.php' ) ) . '">' . esc_html__( 'Customise', 'printing-company-core' ) . '</a></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Warn when important settings are still placeholders.
	 */
	private static function missing_settings_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$labels  = array(
			'contact_email' => __( 'public email', 'printing-company-core' ),
			'phone'         => __( 'phone', 'printing-company-core' ),
			'address'       => __( 'address', 'printing-company-core' ),
			'hours'         => __( 'opening hours', 'printing-company-core' ),
			'instagram'     => 'Instagram',
			'facebook'      => 'Facebook',
			'linkedin'      => 'LinkedIn',
		);
		$missing = array();
		foreach ( $labels as $key => $label ) {
			if ( pcc_is_placeholder( pcc_get_setting( $key, '' ) ) ) {
				$missing[] = $label;
			}
		}
		if ( ! (int) pcc_get_setting( 'quote_page', 0 ) ) {
			$missing[] = __( 'quote request page', 'printing-company-core' );
		}
		if ( $missing ) {
			/* translators: %s: comma-separated list of settings. */
			echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf( __( 'To be completed (hidden on the site until then): %s.', 'printing-company-core' ), implode( ', ', $missing ) ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ) . '">' . esc_html__( 'Settings', 'printing-company-core' ) . '</a></p></div>';
		}
	}

	/**
	 * WordPress dashboard widget.
	 */
	public static function widget(): void {
		if ( current_user_can( 'edit_pcc_quotes' ) ) {
			wp_add_dashboard_widget(
				'pcc_requests',
				__( 'Oasis Couleurs – Requests', 'printing-company-core' ),
				static function () {
					self::summary( 5 );
				}
			);
		}
	}
}
