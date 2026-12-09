<?php
/**
 * GDPR: personal data export / erasure (Tools > Export / Erase Personal Data),
 * suggested privacy policy text, and automatic deletion after the retention period.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy tools.
 */
final class Privacy {

	public const CRON_HOOK = 'pcc_retention_cleanup';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_content' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup' ) );
	}

	/**
	 * Requests sent with an email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page (1-based).
	 * @return \WP_Post[]
	 */
	private static function requests_for( string $email, int $page ): array {
		return get_posts(
			array(
				'post_type'      => Post_Types::QUOTE,
				'post_status'    => array_merge( array_keys( Post_Types::quote_statuses() ), array( 'trash' ) ),
				'posts_per_page' => 50,
				'paged'          => $page,
				'meta_key'       => '_pcc_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 */
	public static function register_exporter( array $exporters ): array {
		$exporters['printing-company-core'] = array(
			'exporter_friendly_name' => __( 'Quote and contact requests', 'printing-company-core' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 */
	public static function register_eraser( array $erasers ): array {
		$erasers['printing-company-core'] = array(
			'eraser_friendly_name' => __( 'Quote and contact requests', 'printing-company-core' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export personal data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 */
	public static function export( string $email, int $page = 1 ): array {
		$items = array();
		$posts = self::requests_for( $email, $page );
		foreach ( $posts as $post ) {
			$kind = get_post_meta( $post->ID, '_pcc_kind', true );
			$data = array(
				array(
					'name'  => __( 'Received', 'printing-company-core' ),
					'value' => $post->post_date,
				),
			);
			foreach ( Forms::fields( 'contact' === $kind ? 'contact' : 'quote' ) as $key => $field ) {
				$value = (string) get_post_meta( $post->ID, '_pcc_' . $key, true );
				if ( in_array( $key, array( 'service', 'product' ), true ) && '' !== $value ) {
					$value = (string) get_post_meta( $post->ID, '_pcc_' . $key . '_label', true );
				}
				if ( '' !== $value ) {
					$data[] = array(
						'name'  => $field['label'],
						'value' => $value,
					);
				}
			}
			$files = get_post_meta( $post->ID, '_pcc_files', true );
			if ( is_array( $files ) && $files ) {
				$data[] = array(
					'name'  => __( 'Attachments', 'printing-company-core' ),
					'value' => implode( ', ', wp_list_pluck( $files, 'name' ) ),
				);
			}
			$items[] = array(
				'group_id'    => 'pcc-requests',
				'group_label' => __( 'Quote and contact requests', 'printing-company-core' ),
				'item_id'     => 'pcc-request-' . $post->ID,
				'data'        => $data,
			);
		}
		return array(
			'data' => $items,
			'done' => count( $posts ) < 50,
		);
	}

	/**
	 * Erase personal data: the whole request is deleted, with its files.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 */
	public static function erase( string $email, int $page = 1 ): array {
		unset( $page ); // Always page 1: deleted items leave the result set.
		$posts   = self::requests_for( $email, 1 );
		$removed = false;
		foreach ( $posts as $post ) {
			$removed = (bool) wp_delete_post( $post->ID, true ) || $removed;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $posts ) < 50,
		);
	}

	/**
	 * Suggested text for the privacy policy (Settings > Privacy > Policy guide).
	 */
	public static function policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p>' . esc_html__( 'Quote and contact forms: we collect the information you enter (name, email address, phone number, company, country, project details) and the files you attach, only to answer your request. The legal basis is your consent, given by ticking the box in the form.', 'printing-company-core' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Requests are stored in the site database and the files in a private folder that is not publicly accessible. Only authorised staff can read them. A notification email is sent to our team. No data is sold or passed to third parties for marketing purposes.', 'printing-company-core' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Retention period: [to be defined by Oasis Couleurs]. You can ask to access, rectify or delete your data at any time using the contact details on this site.', 'printing-company-core' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Anti-spam: your IP address is only used as an irreversible hash, kept for one hour, to limit the number of submissions. No third-party anti-spam or tracking service is used.', 'printing-company-core' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Oasis Couleurs – forms', 'printing-company-core' ), wp_kses_post( $text ) );
	}

	/**
	 * Daily: delete processed/archived requests older than the retention period.
	 */
	public static function cleanup(): void {
		$months = (int) pcc_get_setting( 'retention_months', 0 );
		if ( $months <= 0 ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => Post_Types::QUOTE,
				'post_status'    => array( 'pcc_done', 'pcc_archived' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'column' => 'post_modified_gmt',
						'before' => $months . ' months ago',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
}
