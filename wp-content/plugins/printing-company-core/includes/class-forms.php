<?php
/**
 * Quote request and contact forms: rendering, validation, anti-spam, storage, notification.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Forms.
 */
final class Forms {

	/**
	 * Minimum seconds between display and submission (bots submit instantly).
	 */
	private const MIN_SECONDS = 3;

	/**
	 * Result of the submission handled during this request, per form.
	 *
	 * @var array<string, array{errors: array<string, string>, values: array<string, string>, general: string[]}>
	 */
	private static array $state = array();

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_shortcode( 'pcc_quote_form', array( __CLASS__, 'quote_shortcode' ) );
		add_shortcode( 'pcc_contact_form', array( __CLASS__, 'contact_shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_handle' ), 5 );
	}

	/**
	 * Field definitions. Keys are stored as _pcc_{key} meta.
	 *
	 * @param string $form quote|contact.
	 * @return array<string, array{label: string, type: string, required?: bool, group?: string, max?: int, autocomplete?: string}>
	 */
	public static function fields( string $form ): array {
		if ( 'contact' === $form ) {
			return array(
				'name'    => array(
					'label'        => __( 'Name', 'printing-company-core' ),
					'type'         => 'text',
					'required'     => true,
					'max'          => 120,
					'autocomplete' => 'name',
				),
				'email'   => array(
					'label'        => __( 'Email address', 'printing-company-core' ),
					'type'         => 'email',
					'required'     => true,
					'max'          => 190,
					'autocomplete' => 'email',
				),
				'subject' => array(
					'label'    => __( 'Subject', 'printing-company-core' ),
					'type'     => 'text',
					'required' => true,
					'max'      => 190,
				),
				'message' => array(
					'label'    => __( 'Message', 'printing-company-core' ),
					'type'     => 'textarea',
					'required' => true,
					'max'      => 5000,
				),
			);
		}

		return array(
			'last_name'      => array(
				'label'        => __( 'Last name', 'printing-company-core' ),
				'type'         => 'text',
				'required'     => true,
				'group'        => 'person',
				'max'          => 100,
				'autocomplete' => 'family-name',
			),
			'first_name'     => array(
				'label'        => __( 'First name', 'printing-company-core' ),
				'type'         => 'text',
				'required'     => true,
				'group'        => 'person',
				'max'          => 100,
				'autocomplete' => 'given-name',
			),
			'company'        => array(
				'label'        => __( 'Company', 'printing-company-core' ),
				'type'         => 'text',
				'group'        => 'person',
				'max'          => 150,
				'autocomplete' => 'organization',
			),
			'email'          => array(
				'label'        => __( 'Email address', 'printing-company-core' ),
				'type'         => 'email',
				'required'     => true,
				'group'        => 'person',
				'max'          => 190,
				'autocomplete' => 'email',
			),
			'phone'          => array(
				'label'        => __( 'Phone number', 'printing-company-core' ),
				'type'         => 'tel',
				'group'        => 'person',
				'max'          => 30,
				'autocomplete' => 'tel',
			),
			'country'        => array(
				'label'        => __( 'Country', 'printing-company-core' ),
				'type'         => 'text',
				'group'        => 'person',
				'max'          => 100,
				'autocomplete' => 'country-name',
			),
			'reply_language' => array(
				'label' => __( 'Preferred response language', 'printing-company-core' ),
				'type'  => 'language',
				'group' => 'person',
			),
			'service'        => array(
				'label'    => __( 'Service required', 'printing-company-core' ),
				'type'     => 'service',
				'required' => true,
				'group'    => 'project',
			),
			'product'        => array(
				'label' => __( 'Product or printed material', 'printing-company-core' ),
				'type'  => 'product',
				'group' => 'project',
			),
			'format'         => array(
				'label' => __( 'Format and dimensions', 'printing-company-core' ),
				'type'  => 'text',
				'group' => 'project',
				'max'   => 150,
			),
			'quantity'       => array(
				'label' => __( 'Quantity', 'printing-company-core' ),
				'type'  => 'text',
				'group' => 'project',
				'max'   => 60,
			),
			'material'       => array(
				'label' => __( 'Material', 'printing-company-core' ),
				'type'  => 'text',
				'group' => 'project',
				'max'   => 150,
			),
			'finish'         => array(
				'label' => __( 'Finish', 'printing-company-core' ),
				'type'  => 'text',
				'group' => 'project',
				'max'   => 150,
			),
			'deadline'       => array(
				'label' => __( 'Required deadline', 'printing-company-core' ),
				'type'  => 'text',
				'group' => 'project',
				'max'   => 100,
			),
			'description'    => array(
				'label'    => __( 'Project description', 'printing-company-core' ),
				'type'     => 'textarea',
				'required' => true,
				'group'    => 'project',
				'max'      => 5000,
			),
		);
	}

	/**
	 * Response languages offered.
	 *
	 * @return array<string, string>
	 */
	public static function languages(): array {
		return array(
			'fr' => 'Français',
			'en' => 'English',
			'ar' => 'العربية',
		);
	}

	/**
	 * Shortcode [pcc_quote_form].
	 */
	public static function quote_shortcode(): string {
		return self::render( 'quote' );
	}

	/**
	 * Shortcode [pcc_contact_form].
	 */
	public static function contact_shortcode(): string {
		return self::render( 'contact' );
	}

	/**
	 * Messages.
	 *
	 * @param string $form quote|contact.
	 */
	private static function success_message( string $form ): string {
		return 'contact' === $form
			? __( 'Thank you for your message. We have received your enquiry.', 'printing-company-core' )
			: __( 'Thank you for your enquiry! Your project details have been successfully submitted. Our team can review the information provided and contact you using the details supplied.', 'printing-company-core' );
	}

	/**
	 * Render a form.
	 *
	 * @param string $form quote|contact.
	 */
	public static function render( string $form ): string {
		wp_enqueue_style( 'pcc-frontend' );
		wp_enqueue_script( 'pcc-frontend' );

		$id     = 'pcc-' . $form . '-form';
		$state  = self::$state[ $form ] ?? array(
			'errors'  => array(),
			'values'  => array(),
			'general' => array(),
		);
		$values = $state['values'] ? $state['values'] : self::prefill( $form );
		$fields = self::fields( $form );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, after the redirect that follows a valid submission.
		$success = isset( $_GET['pcc_sent'] ) && sanitize_key( wp_unslash( $_GET['pcc_sent'] ) ) === $form;

		ob_start();
		echo '<div class="pcc-form-wrap" id="' . esc_attr( $id ) . '">';

		if ( $success ) {
			echo '<div class="pcc-notice pcc-notice--success" role="status" tabindex="-1">' . esc_html( self::success_message( $form ) ) . '</div>';
		}
		if ( $state['errors'] || $state['general'] ) {
			echo '<div class="pcc-notice pcc-notice--error" role="alert" tabindex="-1"><p>' . esc_html__( 'Your request could not be submitted. Please check the required fields and try again.', 'printing-company-core' ) . '</p>';
			$messages = array_merge( $state['general'], array_values( $state['errors'] ) );
			echo '<ul>';
			foreach ( $messages as $message ) {
				echo '<li>' . esc_html( $message ) . '</li>';
			}
			echo '</ul></div>';
		}

		$has_files = 'quote' === $form && (int) pcc_get_setting( 'max_files', 5 ) > 0;
		printf(
			'<form class="pcc-form pcc-form--%1$s" method="post" action="%2$s#%3$s" %4$s novalidate>',
			esc_attr( $form ),
			esc_url( self::current_url() ),
			esc_attr( $id ),
			$has_files ? 'enctype="multipart/form-data"' : ''
		);
		wp_nonce_field( 'pcc_submit_' . $form, 'pcc_nonce' );
		echo '<input type="hidden" name="pcc_form" value="' . esc_attr( $form ) . '" />';
		echo '<input type="hidden" name="pcc_lang" value="' . esc_attr( pcc_current_language() ) . '" />';
		echo '<input type="hidden" name="pcc_ts" value="' . esc_attr( self::timestamp_token() ) . '" />';
		// Honeypot: invisible to people (and to screen readers), filled in by bots.
		echo '<div class="pcc-hp" aria-hidden="true"><label for="' . esc_attr( $id ) . '-website">Website</label><input type="text" id="' . esc_attr( $id ) . '-website" name="pcc_website" value="" tabindex="-1" autocomplete="off" /></div>';

		echo '<p class="pcc-required-note">' . wp_kses( __( 'Fields marked <span aria-hidden="true">*</span> are required.', 'printing-company-core' ), array( 'span' => array( 'aria-hidden' => true ) ) ) . '</p>';

		if ( 'quote' === $form ) {
			$groups = array(
				'person'  => __( 'Your details', 'printing-company-core' ),
				'project' => __( 'Your project', 'printing-company-core' ),
			);
			foreach ( $groups as $group => $legend ) {
				echo '<fieldset class="pcc-fieldset pcc-fieldset--' . esc_attr( $group ) . '"><legend>' . esc_html( $legend ) . '</legend><div class="pcc-grid">';
				foreach ( $fields as $key => $field ) {
					if ( ( $field['group'] ?? '' ) === $group ) {
						self::render_field( $form, $key, $field, $values[ $key ] ?? '', $state['errors'][ $key ] ?? '' );
					}
				}
				echo '</div></fieldset>';
			}
			if ( $has_files ) {
				self::render_files_field( $form, $state['errors']['files'] ?? '' );
			}
		} else {
			echo '<div class="pcc-grid">';
			foreach ( $fields as $key => $field ) {
				self::render_field( $form, $key, $field, $values[ $key ] ?? '', $state['errors'][ $key ] ?? '' );
			}
			echo '</div>';
		}

		self::render_consent( $form, ! empty( $values['consent'] ), $state['errors']['consent'] ?? '' );

		printf(
			'<p class="pcc-submit"><button type="submit" class="pcc-button">%s</button></p>',
			esc_html( 'contact' === $form ? __( 'Send My Message', 'printing-company-core' ) : __( 'Submit My Request', 'printing-company-core' ) )
		);
		echo '</form></div>';
		return (string) ob_get_clean();
	}

	/**
	 * Render one field.
	 *
	 * @param string $form  Form.
	 * @param string $key   Key.
	 * @param array  $field Definition.
	 * @param string $value Value.
	 * @param string $error Error message.
	 */
	private static function render_field( string $form, string $key, array $field, string $value, string $error ): void {
		$id       = 'pcc-' . $form . '-' . $key;
		$name     = 'pcc[' . $key . ']';
		$required = ! empty( $field['required'] );
		$wide     = in_array( $field['type'], array( 'textarea' ), true ) || in_array( $key, array( 'service', 'product' ), true );
		$attrs    = ( $required ? ' required aria-required="true"' : '' )
			. ( $error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $id ) . '-error"' : '' )
			. ( ! empty( $field['autocomplete'] ) ? ' autocomplete="' . esc_attr( $field['autocomplete'] ) . '"' : '' )
			. ( ! empty( $field['max'] ) && 'textarea' !== $field['type'] ? ' maxlength="' . (int) $field['max'] . '"' : '' );

		echo '<p class="pcc-field pcc-field--' . esc_attr( $key ) . ( $wide ? ' pcc-field--wide' : '' ) . ( $error ? ' pcc-field--error' : '' ) . '">';
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . ( $required ? ' <span class="pcc-required" aria-hidden="true">*</span>' : '' ) . '</label>';

		switch ( $field['type'] ) {
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="6"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), $attrs, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is built from escaped parts.
				break;
			case 'language':
			case 'service':
			case 'product':
				printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				if ( 'language' !== $field['type'] ) {
					echo '<option value="">' . esc_html__( '— Select —', 'printing-company-core' ) . '</option>';
				}
				foreach ( self::choices( $field['type'] ) as $option_value => $option_label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( (string) $option_value ), selected( (string) $option_value, $value, false ), esc_html( $option_label ) );
				}
				echo '</select>';
				break;
			default:
				printf( '<input type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s />', esc_attr( $field['type'] ), esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $error ) {
			echo '<span class="pcc-error" id="' . esc_attr( $id ) . '-error">' . esc_html( $error ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * File input.
	 *
	 * @param string $form  Form.
	 * @param string $error Error.
	 */
	private static function render_files_field( string $form, string $error ): void {
		$id        = 'pcc-' . $form . '-files';
		$max_files = (int) pcc_get_setting( 'max_files', 5 );
		$max_mb    = (int) pcc_get_setting( 'max_file_size', 10 );
		$exts      = array_keys( Uploads::allowed_types() );
		echo '<fieldset class="pcc-fieldset pcc-fieldset--files"><legend>' . esc_html__( 'Attachments', 'printing-company-core' ) . '</legend>';
		echo '<p class="pcc-field pcc-field--wide' . ( $error ? ' pcc-field--error' : '' ) . '">';
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Upload Files', 'printing-company-core' ) . '</label>';
		printf(
			'<input type="file" id="%1$s" name="pcc_files[]" multiple accept="%2$s" data-max-files="%3$d" data-max-bytes="%4$d" aria-describedby="%1$s-help%5$s" />',
			esc_attr( $id ),
			esc_attr( '.' . implode( ',.', $exts ) ),
			(int) $max_files,
			(int) $max_mb * MB_IN_BYTES,
			$error ? ' ' . esc_attr( $id ) . '-error' : ''
		);
		echo '<span class="pcc-help" id="' . esc_attr( $id ) . '-help">';
		echo esc_html(
			sprintf(
				/* translators: 1: max number of files, 2: max size in MB, 3: list of extensions. */
				__( 'Logo, images, graphic files or reference documents. Up to %1$d files, %2$d MB each. Accepted formats: %3$s.', 'printing-company-core' ),
				$max_files,
				$max_mb,
				implode( ', ', $exts )
			)
		);
		echo '</span>';
		if ( $error ) {
			echo '<span class="pcc-error" id="' . esc_attr( $id ) . '-error">' . esc_html( $error ) . '</span>';
		}
		echo '<span class="pcc-file-list" aria-live="polite"></span></p></fieldset>';
	}

	/**
	 * GDPR consent checkbox with link to the privacy policy.
	 *
	 * @param string $form    Form.
	 * @param bool   $checked Checked.
	 * @param string $error   Error.
	 */
	private static function render_consent( string $form, bool $checked, string $error ): void {
		$id      = 'pcc-' . $form . '-consent';
		$privacy = pcc_privacy_url();
		$label   = esc_html__( 'I agree that my information may be used to process my enquiry in accordance with the Privacy Policy.', 'printing-company-core' );
		if ( $privacy ) {
			$policy = esc_html__( 'Privacy Policy', 'printing-company-core' );
			$label  = str_replace( $policy, '<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . $policy . '</a>', $label );
		}
		echo '<p class="pcc-field pcc-field--consent pcc-field--wide' . ( $error ? ' pcc-field--error' : '' ) . '">';
		printf(
			'<input type="checkbox" id="%1$s" name="pcc[consent]" value="1" required aria-required="true" %2$s%3$s /> <label for="%1$s">%4$s <span class="pcc-required" aria-hidden="true">*</span></label>',
			esc_attr( $id ),
			checked( $checked, true, false ),
			$error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $id ) . '-error"' : '',
			$label // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
		if ( $error ) {
			echo '<span class="pcc-error" id="' . esc_attr( $id ) . '-error">' . esc_html( $error ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * Options for select fields.
	 *
	 * @param string $type language|service|product.
	 * @return array<string, string>
	 */
	public static function choices( string $type ): array {
		if ( 'language' === $type ) {
			return self::languages();
		}
		$post_type = 'service' === $type ? Post_Types::SERVICE : Post_Types::PRODUCT;
		$posts     = get_posts(
			array(
				'post_type'        => $post_type,
				'posts_per_page'   => 100,
				'orderby'          => 'menu_order title',
				'order'            => 'ASC',
				'suppress_filters' => false, // Lets Polylang keep the current language and the demo filter apply.
			)
		);
		$choices   = array();
		foreach ( $posts as $post ) {
			$choices[ (string) $post->ID ] = get_the_title( $post );
		}
		$choices['other'] = __( 'Other / not listed', 'printing-company-core' );
		return $choices;
	}

	/**
	 * Prefill from the URL (?pcc_product=ID or ?pcc_service=ID) and the current language.
	 *
	 * @param string $form Form.
	 * @return array<string, string>
	 */
	private static function prefill( string $form ): array {
		$values = array();
		if ( 'quote' !== $form ) {
			return $values;
		}
		$lang                     = pcc_current_language();
		$values['reply_language'] = isset( self::languages()[ $lang ] ) ? $lang : 'fr';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only prefill.
		$product = isset( $_GET['pcc_product'] ) ? absint( $_GET['pcc_product'] ) : 0;
		$service = isset( $_GET['pcc_service'] ) ? absint( $_GET['pcc_service'] ) : 0;
		// phpcs:enable
		if ( $product && Post_Types::PRODUCT === get_post_type( $product ) && 'publish' === get_post_status( $product ) ) {
			$values['product'] = (string) $product;
			if ( ! $service ) {
				$service = (int) get_post_meta( $product, '_pcc_related_service', true );
				$service = pcc_translated_post_id( $service );
			}
		}
		if ( $service && Post_Types::SERVICE === get_post_type( $service ) && 'publish' === get_post_status( $service ) ) {
			$values['service'] = (string) $service;
		}
		return $values;
	}

	/**
	 * Current page URL without our query args.
	 */
	private static function current_url(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return remove_query_arg( array( 'pcc_sent' ), home_url( $uri ) );
	}

	/**
	 * Signed timestamp: proves when the form was displayed.
	 */
	private static function timestamp_token(): string {
		$time = (string) time();
		return $time . '.' . hash_hmac( 'sha256', $time, wp_salt( 'nonce' ) );
	}

	/**
	 * Whether the form was submitted too quickly or with a forged timestamp.
	 *
	 * @param string $token Token.
	 */
	private static function too_fast( string $token ): bool {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), $parts[1] ) ) {
			return true;
		}
		return ( time() - (int) $parts[0] ) < self::MIN_SECONDS;
	}

	/**
	 * Rate limit per hashed IP. Returns true when the limit is reached.
	 */
	private static function rate_limited(): bool {
		$key   = 'pcc_rl_' . substr( pcc_visitor_hash(), 0, 32 );
		$count = (int) get_transient( $key );
		if ( $count >= (int) pcc_get_setting( 'rate_limit', 5 ) ) {
			return true;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return false;
	}

	/**
	 * Handle a POST submission (before any output).
	 */
	public static function maybe_handle(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'post' !== $method || empty( $_POST['pcc_form'] ) ) {
			return;
		}
		$form = sanitize_key( wp_unslash( $_POST['pcc_form'] ) );
		if ( ! in_array( $form, array( 'quote', 'contact' ), true ) ) {
			return;
		}
		$state = array(
			'errors'  => array(),
			'values'  => array(),
			'general' => array(),
		);

		$nonce = isset( $_POST['pcc_nonce'] ) ? sanitize_key( wp_unslash( $_POST['pcc_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'pcc_submit_' . $form ) ) {
			$state['general'][]   = __( 'Your session has expired. Please submit the form again.', 'printing-company-core' );
			self::$state[ $form ] = $state;
			return;
		}

		// Spam traps: pretend success, store nothing.
		$honeypot = isset( $_POST['pcc_website'] ) ? sanitize_text_field( wp_unslash( $_POST['pcc_website'] ) ) : '';
		$ts       = isset( $_POST['pcc_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['pcc_ts'] ) ) : '';
		if ( '' !== $honeypot || self::too_fast( $ts ) ) {
			self::redirect_success( $form );
		}

		// Values are validated and sanitised field by field in validate().
		$raw   = isset( $_POST['pcc'] ) && is_array( $_POST['pcc'] ) ? wp_unslash( $_POST['pcc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$state = self::validate( $form, $raw );
		$files = array();
		if ( 'quote' === $form && isset( $_FILES['pcc_files'] ) && is_array( $_FILES['pcc_files'] ) && (int) pcc_get_setting( 'max_files', 5 ) > 0 ) {
			$files       = Uploads::normalize( $_FILES['pcc_files'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by Uploads::validate().
			$file_errors = Uploads::validate( $files );
			if ( $file_errors ) {
				$state['errors']['files'] = implode( ' ', $file_errors ) . ' ' . __( 'Please select your files again.', 'printing-company-core' );
			}
		}
		if ( ! $state['errors'] && self::rate_limited() ) {
			$state['general'][] = __( 'Too many submissions in a short time. Please try again later.', 'printing-company-core' );
		}
		if ( $state['errors'] || $state['general'] ) {
			self::$state[ $form ] = $state;
			return;
		}

		$lang = isset( $_POST['pcc_lang'] ) ? sanitize_key( wp_unslash( $_POST['pcc_lang'] ) ) : '';
		$id   = self::save( $form, $state['values'], $files, $lang );
		if ( ! $id ) {
			$state['general'][]   = __( 'A technical error occurred. Please try again later.', 'printing-company-core' );
			self::$state[ $form ] = $state;
			return;
		}
		self::notify( $id );
		self::redirect_success( $form );
	}

	/**
	 * Validate and sanitise submitted values.
	 *
	 * @param string $form Form.
	 * @param array  $raw  Raw values.
	 * @return array{errors: array<string, string>, values: array<string, string>, general: string[]}
	 */
	public static function validate( string $form, array $raw ): array {
		$errors = array();
		$values = array();
		foreach ( self::fields( $form ) as $key => $field ) {
			$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
			$value = 'textarea' === $field['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			if ( ! empty( $field['max'] ) && mb_strlen( $value ) > $field['max'] ) {
				/* translators: 1: field label, 2: maximum length. */
				$errors[ $key ] = sprintf( __( '%1$s: %2$d characters maximum.', 'printing-company-core' ), $field['label'], $field['max'] );
			}
			switch ( $field['type'] ) {
				case 'email':
					$value = sanitize_email( $value );
					if ( '' !== $value && ! is_email( $value ) ) {
						/* translators: %s: field label. */
						$errors[ $key ] = sprintf( __( '%s: please enter a valid email address.', 'printing-company-core' ), $field['label'] );
					}
					break;
				case 'tel':
					if ( '' !== $value && ! preg_match( '/^[0-9+().\s-]{6,30}$/', $value ) ) {
						/* translators: %s: field label. */
						$errors[ $key ] = sprintf( __( '%s: please enter a valid phone number.', 'printing-company-core' ), $field['label'] );
					}
					break;
				case 'language':
				case 'service':
				case 'product':
					if ( '' !== $value && ! array_key_exists( $value, self::choices( $field['type'] ) ) ) {
						$value = '';
					}
					break;
			}
			if ( ! empty( $field['required'] ) && '' === $value && ! isset( $errors[ $key ] ) ) {
				/* translators: %s: field label. */
				$errors[ $key ] = sprintf( __( '%s is required.', 'printing-company-core' ), $field['label'] );
			}
			$values[ $key ] = $value;
		}
		$values['consent'] = empty( $raw['consent'] ) ? '' : '1';
		if ( '' === $values['consent'] ) {
			$errors['consent'] = __( 'Please accept the processing of your data so that we can answer you.', 'printing-company-core' );
		}
		return array(
			'errors'  => $errors,
			'values'  => $values,
			'general' => array(),
		);
	}

	/**
	 * Store the request.
	 *
	 * @param string $form   Form.
	 * @param array  $values Clean values.
	 * @param array  $files  Validated files.
	 * @param string $lang   Language of the page.
	 */
	private static function save( string $form, array $values, array $files, string $lang ): int {
		if ( 'contact' === $form ) {
			$who = $values['name'];
			/* translators: 1: person name, 2: subject. */
			$title = sprintf( __( 'Contact – %1$s – %2$s', 'printing-company-core' ), $who, $values['subject'] );
		} else {
			$who  = trim( $values['first_name'] . ' ' . $values['last_name'] );
			$what = self::label_of( 'service', $values['service'] );
			/* translators: 1: person name, 2: service. */
			$title = sprintf( __( 'Quote – %1$s – %2$s', 'printing-company-core' ), $who, $what );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => Post_Types::QUOTE,
				'post_status' => 'pcc_new',
				'post_title'  => wp_strip_all_tags( $title ),
				'post_author' => 0,
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return 0;
		}

		$stored = Uploads::store( $files );
		if ( null === $stored ) {
			wp_delete_post( $post_id, true );
			return 0;
		}

		foreach ( $values as $key => $value ) {
			if ( '' !== $value ) {
				update_post_meta( $post_id, '_pcc_' . $key, $value );
			}
		}
		// Keep readable labels too, in case a service/product is renamed or deleted later.
		foreach ( array( 'service', 'product' ) as $key ) {
			if ( ! empty( $values[ $key ] ) ) {
				update_post_meta( $post_id, '_pcc_' . $key . '_label', self::label_of( $key, $values[ $key ] ) );
			}
		}
		update_post_meta( $post_id, '_pcc_kind', $form );
		update_post_meta( $post_id, '_pcc_page_lang', $lang );
		update_post_meta( $post_id, '_pcc_consent_at', gmdate( 'c' ) );
		update_post_meta( $post_id, '_pcc_consent_text', __( 'I agree that my information may be used to process my enquiry in accordance with the Privacy Policy.', 'printing-company-core' ) );
		if ( $stored ) {
			update_post_meta( $post_id, '_pcc_files', $stored );
		}
		return (int) $post_id;
	}

	/**
	 * Human label of a service/product choice.
	 *
	 * @param string $type  service|product.
	 * @param string $value Value.
	 */
	public static function label_of( string $type, string $value ): string {
		if ( 'other' === $value ) {
			return __( 'Other / not listed', 'printing-company-core' );
		}
		if ( ctype_digit( $value ) ) {
			return get_the_title( (int) $value );
		}
		return $value;
	}

	/**
	 * Email the management address. Sent in the site language, with a link to the request.
	 *
	 * @param int $post_id Request ID.
	 */
	public static function notify( int $post_id ): void {
		$to = (string) pcc_get_setting( 'notification_email', '' );
		if ( ! is_email( $to ) ) {
			$to = (string) get_option( 'admin_email' );
		}
		$switched = switch_to_locale( (string) get_option( 'WPLANG' ) ? (string) get_option( 'WPLANG' ) : 'en_US' );

		$kind   = get_post_meta( $post_id, '_pcc_kind', true );
		$fields = self::fields( 'contact' === $kind ? 'contact' : 'quote' );
		$lines  = array();
		foreach ( $fields as $key => $field ) {
			$value = (string) get_post_meta( $post_id, '_pcc_' . $key, true );
			if ( '' === $value ) {
				continue;
			}
			if ( in_array( $key, array( 'service', 'product' ), true ) ) {
				$value = (string) get_post_meta( $post_id, '_pcc_' . $key . '_label', true );
			} elseif ( 'reply_language' === $key ) {
				$value = self::languages()[ $value ] ?? $value;
			}
			$lines[] = $field['label'] . ' : ' . $value;
		}
		$files = get_post_meta( $post_id, '_pcc_files', true );
		if ( is_array( $files ) && $files ) {
			/* translators: %d: number of attached files. */
			$lines[] = sprintf( _n( '%d attached file (download it from the administration).', '%d attached files (download them from the administration).', count( $files ), 'printing-company-core' ), count( $files ) );
		}
		$lines[] = '';
		$lines[] = __( 'Manage this request:', 'printing-company-core' ) . ' ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' );

		$subject = 'contact' === $kind
			/* translators: %s: site name. */
			? sprintf( __( '[%s] New contact message', 'printing-company-core' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) )
			/* translators: %s: site name. */
			: sprintf( __( '[%s] New quote request', 'printing-company-core' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$email   = (string) get_post_meta( $post_id, '_pcc_email', true );
		if ( is_email( $email ) ) {
			$headers[] = 'Reply-To: ' . $email;
		}
		$sent = wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
		update_post_meta( $post_id, '_pcc_notified', $sent ? 'yes' : 'failed' );

		if ( $switched ) {
			restore_previous_locale();
		}
	}

	/**
	 * Redirect after a successful submission (Post/Redirect/Get).
	 *
	 * @param string $form Form.
	 */
	private static function redirect_success( string $form ): void {
		wp_safe_redirect( add_query_arg( 'pcc_sent', $form, self::current_url() ) . '#pcc-' . $form . '-form', 303 );
		exit;
	}
}
