<?php
/**
 * Uninstall.
 *
 * Quote requests are client data (GDPR): they are only deleted when the
 * "Delete all plugin data when uninstalling" setting was ticked beforehand.
 * Services, products, portfolio and testimonials are never deleted here.
 *
 * @package PrintingCompanyCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$pcc_settings = get_option( 'pcc_settings', array() );

wp_clear_scheduled_hook( 'pcc_retention_cleanup' );

if ( ! is_array( $pcc_settings ) || empty( $pcc_settings['delete_on_uninstall'] ) ) {
	return;
}

$pcc_ids = get_posts(
	array(
		'post_type'      => 'quote_requests',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
$pcc_dir = defined( 'PCC_PRIVATE_DIR' ) && PCC_PRIVATE_DIR ? untrailingslashit( PCC_PRIVATE_DIR ) : untrailingslashit( wp_upload_dir( null, false )['basedir'] ) . '/pcc-private';

foreach ( $pcc_ids as $pcc_id ) {
	$pcc_files = get_post_meta( $pcc_id, '_pcc_files', true );
	if ( is_array( $pcc_files ) ) {
		foreach ( $pcc_files as $pcc_file ) {
			if ( isset( $pcc_file['file'] ) && preg_match( '/^[a-f0-9]{32}$/', (string) $pcc_file['file'] ) ) {
				wp_delete_file( $pcc_dir . '/' . $pcc_file['file'] );
			}
		}
	}
	wp_delete_post( $pcc_id, true );
}

foreach ( array( 'administrator', 'editor' ) as $pcc_role_name ) {
	$pcc_role = get_role( $pcc_role_name );
	if ( $pcc_role ) {
		foreach ( array( 'edit_pcc_quotes', 'edit_others_pcc_quotes', 'edit_private_pcc_quotes', 'read_private_pcc_quotes', 'delete_pcc_quotes', 'delete_others_pcc_quotes', 'delete_private_pcc_quotes' ) as $pcc_cap ) {
			$pcc_role->remove_cap( $pcc_cap );
		}
	}
}

delete_option( 'pcc_settings' );
delete_option( 'pcc_theme_styles' );
