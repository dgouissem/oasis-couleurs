<?php
/**
 * Custom fields (native meta boxes, no ACF).
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Declares, renders and saves the custom fields of each content type.
 */
final class Fields {

	private const NONCE = 'pcc_fields_nonce';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Field definitions per content type.
	 *
	 * Types: text, textarea, lines, url, date, rating, checkbox, gallery, service.
	 *
	 * @return array<string, array<string, array{label: string, type: string, help?: string}>>
	 */
	public static function definitions(): array {
		$demo       = array(
			'label' => __( 'Demonstration content', 'printing-company-core' ),
			'type'  => 'checkbox',
			'help'  => __( 'Fictitious example. Hidden from the public site when demonstration content is switched off (Oasis Couleurs > Settings).', 'printing-company-core' ),
		);
		$lines_help = __( 'One item per line. Use "Label: value" to show a value, e.g. "Paper: 350 g coated". Items still in [brackets] are not shown publicly.', 'printing-company-core' );

		return array(
			Post_Types::SERVICE     => array(
				'_pcc_features'  => array(
					'label' => __( 'Features', 'printing-company-core' ),
					'type'  => 'lines',
					'help'  => $lines_help,
				),
				'_pcc_options'   => array(
					'label' => __( 'Available options', 'printing-company-core' ),
					'type'  => 'lines',
					'help'  => $lines_help,
				),
				'_pcc_lead_time' => array(
					'label' => __( 'Indicative lead time', 'printing-company-core' ),
					'type'  => 'text',
					'help'  => __( 'Leave empty or "[Lead time to be confirmed]" to hide it.', 'printing-company-core' ),
				),
				'_pcc_price'     => array(
					'label' => __( 'Price', 'printing-company-core' ),
					'type'  => 'text',
					'help'  => __( 'Official price only. Empty shows "Price on request".', 'printing-company-core' ),
				),
				'_pcc_gallery'   => array(
					'label' => __( 'Image gallery', 'printing-company-core' ),
					'type'  => 'gallery',
				),
				'_pcc_is_demo'   => $demo,
			),
			Post_Types::PRODUCT     => array(
				'_pcc_features'        => array(
					'label' => __( 'Features', 'printing-company-core' ),
					'type'  => 'lines',
					'help'  => $lines_help,
				),
				'_pcc_options'         => array(
					'label' => __( 'Customisable options', 'printing-company-core' ),
					'type'  => 'lines',
					'help'  => $lines_help,
				),
				'_pcc_price'           => array(
					'label' => __( 'Price', 'printing-company-core' ),
					'type'  => 'text',
					'help'  => __( 'Official price only. Empty shows "Price on request".', 'printing-company-core' ),
				),
				'_pcc_related_service' => array(
					'label' => __( 'Related service', 'printing-company-core' ),
					'type'  => 'service',
					'help'  => __( 'Preselected in the quote form.', 'printing-company-core' ),
				),
				'_pcc_gallery'         => array(
					'label' => __( 'Image gallery', 'printing-company-core' ),
					'type'  => 'gallery',
				),
				'_pcc_is_demo'         => $demo,
			),
			Post_Types::PORTFOLIO   => array(
				'_pcc_client'          => array(
					'label' => __( 'Client (optional)', 'printing-company-core' ),
					'type'  => 'text',
					'help'  => __( 'Only with the client\'s agreement.', 'printing-company-core' ),
				),
				'_pcc_related_service' => array(
					'label' => __( 'Related service', 'printing-company-core' ),
					'type'  => 'service',
				),
				'_pcc_gallery'         => array(
					'label' => __( 'Image gallery', 'printing-company-core' ),
					'type'  => 'gallery',
				),
				'_pcc_is_demo'         => $demo,
			),
			Post_Types::TESTIMONIAL => array(
				'_pcc_company' => array(
					'label' => __( 'Company', 'printing-company-core' ),
					'type'  => 'text',
				),
				'_pcc_date'    => array(
					'label' => __( 'Date', 'printing-company-core' ),
					'type'  => 'date',
				),
				'_pcc_rating'  => array(
					'label' => __( 'Rating (optional)', 'printing-company-core' ),
					'type'  => 'rating',
				),
				'_pcc_consent' => array(
					'label' => __( 'The client has authorised publication', 'printing-company-core' ),
					'type'  => 'checkbox',
					'help'  => __( 'Required: a testimonial without this authorisation is never displayed.', 'printing-company-core' ),
				),
				'_pcc_is_demo' => $demo,
			),
		);
	}

	/**
	 * Register meta so it is typed, sanitised and available in the block editor / REST API.
	 */
	public static function register_meta(): void {
		foreach ( self::definitions() as $post_type => $fields ) {
			foreach ( $fields as $key => $field ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => static fn( $value ) => self::sanitize( $value, $field['type'] ),
						'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
					)
				);
			}
		}
	}

	/**
	 * Sanitise a value according to its field type.
	 *
	 * @param mixed  $value Raw value.
	 * @param string $type  Field type.
	 */
	public static function sanitize( $value, string $type ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $type ) {
			case 'textarea':
			case 'lines':
				return sanitize_textarea_field( $value );
			case 'url':
				return esc_url_raw( $value );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
			case 'rating':
				$n = absint( $value );
				return $n >= 1 && $n <= 5 ? (string) $n : '';
			case 'checkbox':
				return $value ? '1' : '';
			case 'gallery':
				return implode( ',', array_filter( array_map( 'absint', explode( ',', $value ) ) ) );
			case 'service':
				$id = absint( $value );
				return $id && Post_Types::SERVICE === get_post_type( $id ) ? (string) $id : '';
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Add one meta box per content type.
	 */
	public static function add_meta_boxes(): void {
		foreach ( array_keys( self::definitions() ) as $post_type ) {
			add_meta_box( 'pcc-fields', __( 'Details', 'printing-company-core' ), array( __CLASS__, 'render' ), $post_type, 'normal', 'high' );
		}
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render( \WP_Post $post ): void {
		$fields = self::definitions()[ $post->post_type ] ?? array();
		wp_nonce_field( 'pcc_save_fields', self::NONCE );

		if ( pcc_is_demo( $post ) ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Demonstration content', 'printing-company-core' ) . '</strong> — ' . esc_html__( 'replace it with real content before the final launch.', 'printing-company-core' ) . '</p></div>';
		}
		if ( in_array( $post->post_type, array( Post_Types::SERVICE, Post_Types::PRODUCT ), true ) ) {
			echo '<p class="description">' . esc_html__( 'Short description: use the "Excerpt" panel. Detailed description: the main editor.', 'printing-company-core' ) . '</p>';
		}
		if ( Post_Types::TESTIMONIAL === $post->post_type ) {
			echo '<p class="description">' . esc_html__( 'Title = client name. Main editor = testimonial text. Featured image = optional photo.', 'printing-company-core' ) . '</p>';
		}

		echo '<table class="form-table pcc-fields" role="presentation"><tbody>';
		foreach ( $fields as $key => $field ) {
			$value = (string) get_post_meta( $post->ID, $key, true );
			$id    = 'pcc-field-' . sanitize_html_class( $key );
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
			self::render_input( $id, $key, $field['type'], $value );
			if ( ! empty( $field['help'] ) ) {
				echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
			}
			if ( 'checkbox' !== $field['type'] && 'gallery' !== $field['type'] && '' !== $value && pcc_is_placeholder( $value ) ) {
				echo '<p class="pcc-placeholder-warning">' . esc_html__( 'To be completed: not shown on the public site.', 'printing-company-core' ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Render one input.
	 *
	 * @param string $id    HTML id.
	 * @param string $key   Meta key.
	 * @param string $type  Type.
	 * @param string $value Current value.
	 */
	private static function render_input( string $id, string $key, string $type, string $value ): void {
		$name = 'pcc_fields[' . $key . ']';
		switch ( $type ) {
			case 'lines':
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="5" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'checkbox':
				printf( '<input type="hidden" name="%2$s" value="" /><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />', esc_attr( $id ), esc_attr( $name ), checked( '1', $value, false ) );
				break;
			case 'date':
				printf( '<input type="date" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;
			case 'rating':
				printf( '<select id="%1$s" name="%2$s"><option value="">%3$s</option>', esc_attr( $id ), esc_attr( $name ), esc_html__( 'No rating', 'printing-company-core' ) );
				for ( $i = 1; $i <= 5; $i++ ) {
					printf( '<option value="%1$d" %2$s>%1$d / 5</option>', (int) $i, selected( (string) $i, $value, false ) );
				}
				echo '</select>';
				break;
			case 'service':
				$services = get_posts(
					array(
						'post_type'      => Post_Types::SERVICE,
						'posts_per_page' => 100,
						'orderby'        => 'menu_order title',
						'order'          => 'ASC',
						'post_status'    => array( 'publish', 'draft' ),
						'lang'           => '',
					)
				);
				printf( '<select id="%1$s" name="%2$s"><option value="">—</option>', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $services as $service ) {
					printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $service->ID, selected( (string) $service->ID, $value, false ), esc_html( get_the_title( $service ) ) );
				}
				echo '</select>';
				break;
			case 'gallery':
				printf( '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" class="pcc-gallery-input" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				echo '<ul class="pcc-gallery-preview">';
				foreach ( array_filter( array_map( 'absint', explode( ',', $value ) ) ) as $attachment_id ) {
					echo '<li>' . wp_get_attachment_image( $attachment_id, 'thumbnail' ) . '</li>';
				}
				echo '</ul>';
				printf(
					'<button type="button" class="button pcc-gallery-select" data-target="%1$s">%2$s</button> <button type="button" class="button-link pcc-gallery-clear" data-target="%1$s">%3$s</button>',
					esc_attr( $id ),
					esc_html__( 'Choose images', 'printing-company-core' ),
					esc_html__( 'Remove all', 'printing-company-core' )
				);
				break;
			default:
				printf( '<input type="%4$s" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), 'url' === $type ? 'url' : 'text' );
		}
	}

	/**
	 * Save the meta box.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'pcc_save_fields' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$fields = self::definitions()[ $post->post_type ] ?? array();
		// Values are sanitised per field type in self::sanitize() (also registered as sanitize_callback).
		$input = isset( $_POST['pcc_fields'] ) && is_array( $_POST['pcc_fields'] ) ? wp_unslash( $_POST['pcc_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( $fields as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = self::sanitize( $input[ $key ], $field['type'] );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	/**
	 * Admin assets (media picker for galleries, styles).
	 *
	 * @param string $hook Current admin page.
	 */
	public static function assets( string $hook ): void {
		wp_enqueue_style( 'pcc-admin', PCC_URL . 'assets/css/admin.css', array(), PCC_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && in_array( get_post_type(), array_keys( self::definitions() ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'pcc-admin', PCC_URL . 'assets/js/admin.js', array( 'jquery' ), PCC_VERSION, true );
			wp_localize_script(
				'pcc-admin',
				'pccAdmin',
				array(
					'galleryTitle'  => __( 'Image gallery', 'printing-company-core' ),
					'galleryButton' => __( 'Use these images', 'printing-company-core' ),
				)
			);
		}
	}
}
