<?php
/**
 * Administration of quote and contact requests: list columns, statuses, detail screen.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Requests admin screens.
 */
final class Quotes_Admin {

	private const NONCE = 'pcc_quote_nonce';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		$type = Post_Types::QUOTE;
		add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( "bulk_actions-edit-{$type}", array( __CLASS__, 'bulk_actions' ) );
		add_filter( "handle_bulk_actions-edit-{$type}", array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'meta_boxes' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'apply_status' ), 10, 2 );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save_notes' ) );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'kind_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_query' ) );
		add_filter( 'wp_untrash_post_status', array( __CLASS__, 'untrash_status' ), 10, 3 );
	}

	/**
	 * Restore a request from the trash with its previous status (core would use "draft").
	 *
	 * @param string $new_status      Status proposed by core.
	 * @param int    $post_id         Post ID.
	 * @param string $previous_status Status before trashing.
	 */
	public static function untrash_status( string $new_status, int $post_id, string $previous_status ): string {
		if ( Post_Types::QUOTE !== get_post_type( $post_id ) ) {
			return $new_status;
		}
		return isset( Post_Types::quote_statuses()[ $previous_status ] ) ? $previous_status : 'pcc_new';
	}

	/**
	 * List columns.
	 *
	 * @param array $columns Columns.
	 */
	public static function columns( array $columns ): array {
		return array(
			'cb'         => $columns['cb'] ?? '',
			'title'      => __( 'Request', 'printing-company-core' ),
			'pcc_status' => __( 'Status', 'printing-company-core' ),
			'pcc_kind'   => __( 'Type', 'printing-company-core' ),
			'pcc_email'  => __( 'Email', 'printing-company-core' ),
			'pcc_files'  => __( 'Files', 'printing-company-core' ),
			'date'       => __( 'Received', 'printing-company-core' ),
		);
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'pcc_status':
				echo self::status_badge( (string) get_post_status( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge().
				break;
			case 'pcc_kind':
				echo esc_html( 'contact' === get_post_meta( $post_id, '_pcc_kind', true ) ? __( 'Contact', 'printing-company-core' ) : __( 'Quote', 'printing-company-core' ) );
				break;
			case 'pcc_email':
				$email = (string) get_post_meta( $post_id, '_pcc_email', true );
				if ( $email ) {
					echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
				}
				break;
			case 'pcc_files':
				$files = get_post_meta( $post_id, '_pcc_files', true );
				echo esc_html( (string) ( is_array( $files ) ? count( $files ) : 0 ) );
				break;
		}
	}

	/**
	 * Coloured status label.
	 *
	 * @param string $status Status slug.
	 */
	public static function status_badge( string $status ): string {
		$statuses = Post_Types::quote_statuses();
		$label    = $statuses[ $status ] ?? $status;
		return '<span class="pcc-status pcc-status--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Bulk actions: change status (no core "edit" which would offer unrelated statuses).
	 *
	 * @param array $actions Actions.
	 */
	public static function bulk_actions( array $actions ): array {
		unset( $actions['edit'] );
		foreach ( Post_Types::quote_statuses() as $status => $label ) {
			/* translators: %s: status label. */
			$actions[ 'pcc_set_' . $status ] = sprintf( __( 'Mark as: %s', 'printing-company-core' ), $label );
		}
		return $actions;
	}

	/**
	 * Apply a bulk status change.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Post IDs.
	 */
	public static function handle_bulk( string $redirect, string $action, array $ids ): string {
		if ( 0 !== strpos( $action, 'pcc_set_' ) ) {
			return $redirect;
		}
		$status = substr( $action, 8 );
		if ( ! isset( Post_Types::quote_statuses()[ $status ] ) ) {
			return $redirect;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && Post_Types::QUOTE === get_post_type( $id ) ) {
				wp_update_post(
					array(
						'ID'          => (int) $id,
						'post_status' => $status,
					)
				);
				++$done;
			}
		}
		return add_query_arg( 'pcc_updated', $done, $redirect );
	}

	/**
	 * Notice after bulk change.
	 */
	public static function bulk_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['pcc_updated'] ) && Post_Types::QUOTE === get_current_screen()?->post_type ) {
			$count = absint( $_GET['pcc_updated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of requests. */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d request updated.', '%d requests updated.', $count, 'printing-company-core' ), $count ) ) . '</p></div>';
		}
	}

	/**
	 * Remove quick edit (it only knows core statuses).
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 */
	public static function row_actions( array $actions, \WP_Post $post ): array {
		if ( Post_Types::QUOTE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Open', 'printing-company-core' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Hide core state labels for our statuses in the list (the Status column shows them).
	 *
	 * @param array    $states States.
	 * @param \WP_Post $post   Post.
	 */
	public static function post_states( array $states, \WP_Post $post ): array {
		return Post_Types::QUOTE === $post->post_type ? array() : $states;
	}

	/**
	 * Filter dropdown: quotes / contact messages.
	 *
	 * @param string $post_type Post type.
	 */
	public static function kind_filter( string $post_type ): void {
		if ( Post_Types::QUOTE !== $post_type ) {
			return;
		}
		$current = isset( $_GET['pcc_kind'] ) ? sanitize_key( wp_unslash( $_GET['pcc_kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<label class="screen-reader-text" for="pcc-kind-filter">' . esc_html__( 'Type', 'printing-company-core' ) . '</label><select name="pcc_kind" id="pcc-kind-filter">';
		echo '<option value="">' . esc_html__( 'All types', 'printing-company-core' ) . '</option>';
		echo '<option value="quote" ' . selected( 'quote', $current, false ) . '>' . esc_html__( 'Quote', 'printing-company-core' ) . '</option>';
		echo '<option value="contact" ' . selected( 'contact', $current, false ) . '>' . esc_html__( 'Contact', 'printing-company-core' ) . '</option>';
		echo '</select>';
	}

	/**
	 * Apply the type filter.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function filter_query( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || Post_Types::QUOTE !== $query->get( 'post_type' ) ) {
			return;
		}
		$kind = isset( $_GET['pcc_kind'] ) ? sanitize_key( wp_unslash( $_GET['pcc_kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $kind, array( 'quote', 'contact' ), true ) ) {
			$query->set(
				'meta_query',
				array(
					array(
						'key'   => '_pcc_kind',
						'value' => $kind,
					),
				)
			);
		}
	}

	/**
	 * Detail screen meta boxes.
	 */
	public static function meta_boxes(): void {
		remove_meta_box( 'submitdiv', Post_Types::QUOTE, 'side' );
		remove_meta_box( 'slugdiv', Post_Types::QUOTE, 'normal' );
		add_meta_box( 'pcc-request', __( 'Request details', 'printing-company-core' ), array( __CLASS__, 'render_details' ), Post_Types::QUOTE, 'normal', 'high' );
		add_meta_box( 'pcc-status', __( 'Status and notes', 'printing-company-core' ), array( __CLASS__, 'render_status' ), Post_Types::QUOTE, 'side', 'high' );
	}

	/**
	 * Read-only details of the request.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render_details( \WP_Post $post ): void {
		$kind   = get_post_meta( $post->ID, '_pcc_kind', true );
		$fields = Forms::fields( 'contact' === $kind ? 'contact' : 'quote' );
		echo '<table class="widefat striped pcc-request-table"><tbody>';
		foreach ( $fields as $key => $field ) {
			$value = (string) get_post_meta( $post->ID, '_pcc_' . $key, true );
			if ( in_array( $key, array( 'service', 'product' ), true ) && '' !== $value ) {
				$value = (string) get_post_meta( $post->ID, '_pcc_' . $key . '_label', true );
			} elseif ( 'reply_language' === $key ) {
				$value = Forms::languages()[ $value ] ?? $value;
			}
			echo '<tr><th scope="row">' . esc_html( $field['label'] ) . '</th><td>';
			if ( 'email' === $field['type'] && $value ) {
				echo '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
			} elseif ( 'tel' === $field['type'] && $value ) {
				echo '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
			} else {
				echo '' === $value ? '<span class="description">—</span>' : nl2br( esc_html( $value ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		$files = get_post_meta( $post->ID, '_pcc_files', true );
		echo '<h3>' . esc_html__( 'Attachments', 'printing-company-core' ) . '</h3>';
		if ( is_array( $files ) && $files ) {
			echo '<ul class="pcc-files">';
			foreach ( $files as $index => $file ) {
				printf(
					'<li><a href="%1$s">%2$s</a> <span class="description">(%3$s, %4$s)</span></li>',
					esc_url( Uploads::download_url( $post->ID, (int) $index ) ),
					esc_html( (string) $file['name'] ),
					esc_html( size_format( (int) $file['size'] ) ),
					esc_html( (string) $file['mime'] )
				);
			}
			echo '</ul><p class="description">' . esc_html__( 'Files are stored in a private folder and are always downloaded, never opened in the browser. Open them with care.', 'printing-company-core' ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'No attachment.', 'printing-company-core' ) . '</p>';
		}

		$consent = (string) get_post_meta( $post->ID, '_pcc_consent_at', true );
		echo '<h3>' . esc_html__( 'Consent and traceability', 'printing-company-core' ) . '</h3><ul>';
		if ( $consent ) {
			/* translators: %s: date and time. */
			echo '<li>' . esc_html( sprintf( __( 'Consent given on %s (UTC).', 'printing-company-core' ), $consent ) ) . '</li>';
		}
		$page_lang = (string) get_post_meta( $post->ID, '_pcc_page_lang', true );
		if ( $page_lang ) {
			/* translators: %s: language code. */
			echo '<li>' . esc_html( sprintf( __( 'Sent from the "%s" version of the site.', 'printing-company-core' ), $page_lang ) ) . '</li>';
		}
		$notified = (string) get_post_meta( $post->ID, '_pcc_notified', true );
		if ( 'failed' === $notified ) {
			echo '<li><strong>' . esc_html__( 'The notification email could not be sent: check the email settings (SMTP).', 'printing-company-core' ) . '</strong></li>';
		}
		echo '</ul>';
	}

	/**
	 * Status selector and internal notes.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render_status( \WP_Post $post ): void {
		wp_nonce_field( 'pcc_quote_status', self::NONCE );
		echo '<p><label for="pcc-status-select"><strong>' . esc_html__( 'Status', 'printing-company-core' ) . '</strong></label><br />';
		echo '<select id="pcc-status-select" name="pcc_status" class="widefat">';
		foreach ( Post_Types::quote_statuses() as $status => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $status ), selected( $status, $post->post_status, false ), esc_html( $label ) );
		}
		echo '</select></p>';
		echo '<p><label for="pcc-notes"><strong>' . esc_html__( 'Internal notes', 'printing-company-core' ) . '</strong></label>';
		echo '<textarea id="pcc-notes" name="pcc_notes" rows="6" class="widefat">' . esc_textarea( (string) get_post_meta( $post->ID, '_pcc_notes', true ) ) . '</textarea>';
		echo '<span class="description">' . esc_html__( 'Never shown to the client.', 'printing-company-core' ) . '</span></p>';
		echo '<div class="pcc-status-actions">';
		submit_button( __( 'Save', 'printing-company-core' ), 'primary', 'save', false );
		if ( current_user_can( 'delete_post', $post->ID ) ) {
			echo ' <a class="submitdelete deletion" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to trash', 'printing-company-core' ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Set the chosen status when the detail screen is saved.
	 *
	 * @param array $data    Post data.
	 * @param array $postarr Raw post array.
	 */
	public static function apply_status( array $data, array $postarr ): array {
		if ( Post_Types::QUOTE !== $data['post_type'] || empty( $postarr['ID'] ) ) {
			return $data;
		}
		if ( ! isset( $_POST[ self::NONCE ], $_POST['pcc_status'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'pcc_quote_status' ) ) {
			// Never let core turn a request into "publish"/"draft".
			if ( ! isset( Post_Types::quote_statuses()[ $data['post_status'] ] ) && 'trash' !== $data['post_status'] ) {
				$current             = get_post_status( (int) $postarr['ID'] );
				$data['post_status'] = isset( Post_Types::quote_statuses()[ $current ] ) ? $current : 'pcc_new';
			}
			return $data;
		}
		if ( ! current_user_can( 'edit_post', (int) $postarr['ID'] ) ) {
			return $data;
		}
		$status = sanitize_key( wp_unslash( $_POST['pcc_status'] ) );
		if ( isset( Post_Types::quote_statuses()[ $status ] ) ) {
			$data['post_status'] = $status;
		}
		return $data;
	}

	/**
	 * Save internal notes.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_notes( int $post_id ): void {
		if ( ! isset( $_POST[ self::NONCE ], $_POST['pcc_notes'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'pcc_quote_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_pcc_notes', sanitize_textarea_field( wp_unslash( $_POST['pcc_notes'] ) ) );
	}
}
