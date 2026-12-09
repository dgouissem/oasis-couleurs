<?php
/**
 * Secure handling of files attached to quote requests.
 *
 * - allow-list of extensions AND check of the real MIME type (finfo), size and count limits;
 * - random file names without extension, stored in a private folder that is not reachable by URL;
 * - download only through an authenticated, nonce-protected admin action.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Private attachments.
 */
final class Uploads {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_post_pcc_download', array( __CLASS__, 'download' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_files_of_post' ) );
	}

	/**
	 * Allowed extensions and the real MIME types accepted for each.
	 * Filter: pcc_allowed_file_types.
	 *
	 * @return array<string, string[]>
	 */
	public static function allowed_types(): array {
		$types = array(
			'pdf'  => array( 'application/pdf' ),
			'jpg'  => array( 'image/jpeg' ),
			'jpeg' => array( 'image/jpeg' ),
			'png'  => array( 'image/png' ),
			'webp' => array( 'image/webp' ),
			'tif'  => array( 'image/tiff' ),
			'tiff' => array( 'image/tiff' ),
			'svg'  => array( 'image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain' ),
			'ai'   => array( 'application/pdf', 'application/postscript', 'application/illustrator' ),
			'eps'  => array( 'application/postscript', 'image/x-eps', 'application/eps' ),
			'psd'  => array( 'image/vnd.adobe.photoshop', 'application/x-photoshop', 'image/x-photoshop' ),
			'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip' ),
			'odt'  => array( 'application/vnd.oasis.opendocument.text', 'application/zip' ),
		);
		return (array) apply_filters( 'pcc_allowed_file_types', $types );
	}

	/**
	 * Private storage folder (outside web access). Define PCC_PRIVATE_DIR in wp-config.php
	 * to store files outside the web root (recommended on OVHcloud: a folder next to "www").
	 */
	public static function private_dir(): string {
		if ( defined( 'PCC_PRIVATE_DIR' ) && PCC_PRIVATE_DIR ) {
			return untrailingslashit( (string) PCC_PRIVATE_DIR );
		}
		$uploads = wp_upload_dir( null, false );
		return untrailingslashit( $uploads['basedir'] ) . '/pcc-private';
	}

	/**
	 * Create the private folder with deny rules (Apache) and an empty index.
	 */
	public static function ensure_private_dir(): bool {
		$dir = self::private_dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules = "# Printing Company Core: private attachments, no web access.\n"
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n"
				. "Options -Indexes\n";
			file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return is_writable( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
	}

	/**
	 * Normalise the $_FILES structure of a multiple file input into a list.
	 *
	 * @param array $files One entry of $_FILES.
	 * @return array<int, array{name: string, type: string, tmp_name: string, error: int, size: int}>
	 */
	public static function normalize( array $files ): array {
		$list = array();
		if ( ! isset( $files['name'] ) ) {
			return $list;
		}
		$names = (array) $files['name'];
		foreach ( array_keys( $names ) as $i ) {
			$error = (int) ( (array) $files['error'] )[ $i ];
			if ( UPLOAD_ERR_NO_FILE === $error ) {
				continue;
			}
			$list[] = array(
				'name'     => (string) $names[ $i ],
				'type'     => (string) ( (array) $files['type'] )[ $i ],
				'tmp_name' => (string) ( (array) $files['tmp_name'] )[ $i ],
				'error'    => $error,
				'size'     => (int) ( (array) $files['size'] )[ $i ],
			);
		}
		return $list;
	}

	/**
	 * Validate a list of uploaded files. Returns human-readable errors (empty = valid).
	 *
	 * @param array $files          Normalised files.
	 * @param bool  $check_uploaded Check is_uploaded_file() (disabled in unit tests only).
	 * @return string[]
	 */
	public static function validate( array $files, bool $check_uploaded = true ): array {
		$errors    = array();
		$max_files = (int) pcc_get_setting( 'max_files', 5 );
		$max_bytes = (int) pcc_get_setting( 'max_file_size', 10 ) * MB_IN_BYTES;
		$allowed   = self::allowed_types();

		if ( count( $files ) > $max_files ) {
			/* translators: %d: maximum number of files. */
			$errors[] = sprintf( _n( 'You can attach at most %d file.', 'You can attach at most %d files.', $max_files, 'printing-company-core' ), $max_files );
			return $errors;
		}

		foreach ( $files as $file ) {
			$name = sanitize_file_name( wp_basename( $file['name'] ) );
			if ( UPLOAD_ERR_OK !== $file['error'] ) {
				if ( in_array( $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
					/* translators: 1: file name, 2: maximum size in MB. */
					$errors[] = sprintf( __( '%1$s is too large (maximum %2$d MB).', 'printing-company-core' ), $name, (int) pcc_get_setting( 'max_file_size', 10 ) );
				} else {
					/* translators: %s: file name. */
					$errors[] = sprintf( __( '%s could not be uploaded. Please try again.', 'printing-company-core' ), $name );
				}
				continue;
			}
			if ( $check_uploaded && ! is_uploaded_file( $file['tmp_name'] ) ) {
				/* translators: %s: file name. */
				$errors[] = sprintf( __( '%s could not be uploaded. Please try again.', 'printing-company-core' ), $name );
				continue;
			}
			if ( $file['size'] <= 0 || $file['size'] > $max_bytes || filesize( $file['tmp_name'] ) > $max_bytes ) {
				/* translators: 1: file name, 2: maximum size in MB. */
				$errors[] = sprintf( __( '%1$s is too large (maximum %2$d MB).', 'printing-company-core' ), $name, (int) pcc_get_setting( 'max_file_size', 10 ) );
				continue;
			}
			$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			$mime = self::real_mime( $file['tmp_name'] );
			if ( ! isset( $allowed[ $ext ] ) || ! in_array( $mime, $allowed[ $ext ], true ) || ( 'svg' === $ext && ! self::looks_like_svg( $file['tmp_name'] ) ) ) {
				/* translators: 1: file name, 2: list of allowed extensions. */
				$errors[] = sprintf( __( '%1$s: file type not allowed. Allowed types: %2$s.', 'printing-company-core' ), $name, implode( ', ', array_keys( $allowed ) ) );
			}
		}
		return $errors;
	}

	/**
	 * Real MIME type from the file content (never trusts the browser).
	 *
	 * @param string $path File path.
	 */
	public static function real_mime( string $path ): string {
		if ( ! function_exists( 'finfo_open' ) ) {
			return '';
		}
		$finfo = finfo_open( FILEINFO_MIME_TYPE );
		$mime  = $finfo ? (string) finfo_file( $finfo, $path ) : '';
		if ( $finfo ) {
			finfo_close( $finfo );
		}
		return $mime;
	}

	/**
	 * An SVG must really be an SVG document (it is never displayed, only downloaded).
	 *
	 * @param string $path File path.
	 */
	private static function looks_like_svg( string $path ): bool {
		$head = (string) file_get_contents( $path, false, null, 0, 4096 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		return false !== stripos( $head, '<svg' );
	}

	/**
	 * Move validated files to the private folder.
	 *
	 * @param array $files          Normalised, validated files.
	 * @param bool  $check_uploaded Use move_uploaded_file() (disabled in unit tests only).
	 * @return array<int, array{file: string, name: string, mime: string, size: int}>|null Null on failure.
	 */
	public static function store( array $files, bool $check_uploaded = true ): ?array {
		if ( ! $files ) {
			return array();
		}
		if ( ! self::ensure_private_dir() ) {
			return null;
		}
		$stored = array();
		foreach ( $files as $file ) {
			$random = bin2hex( random_bytes( 16 ) );
			$target = self::private_dir() . '/' . $random;
			$moved  = $check_uploaded ? move_uploaded_file( $file['tmp_name'], $target ) : rename( $file['tmp_name'], $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
			if ( ! $moved ) {
				foreach ( $stored as $done ) {
					wp_delete_file( self::private_dir() . '/' . $done['file'] );
				}
				return null;
			}
			chmod( $target, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
			$stored[] = array(
				'file' => $random,
				'name' => sanitize_file_name( wp_basename( $file['name'] ) ),
				'mime' => self::real_mime( $target ),
				'size' => (int) filesize( $target ),
			);
		}
		return $stored;
	}

	/**
	 * Download URL for one attachment (admin only).
	 *
	 * @param int $post_id Request ID.
	 * @param int $index   File index.
	 */
	public static function download_url( int $post_id, int $index ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'pcc_download',
					'request' => $post_id,
					'file'    => $index,
				),
				admin_url( 'admin-post.php' )
			),
			'pcc_download_' . $post_id . '_' . $index
		);
	}

	/**
	 * Stream an attachment to an authorised user, always as a download.
	 */
	public static function download(): void {
		$post_id = isset( $_GET['request'] ) ? absint( $_GET['request'] ) : 0;
		$index   = isset( $_GET['file'] ) ? absint( $_GET['file'] ) : 0;
		check_admin_referer( 'pcc_download_' . $post_id . '_' . $index );
		if ( ! $post_id || Post_Types::QUOTE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to download this file.', 'printing-company-core' ), '', array( 'response' => 403 ) );
		}
		$files = get_post_meta( $post_id, '_pcc_files', true );
		$file  = is_array( $files ) ? ( $files[ $index ] ?? null ) : null;
		if ( ! $file || ! preg_match( '/^[a-f0-9]{32}$/', (string) $file['file'] ) ) {
			wp_die( esc_html__( 'File not found.', 'printing-company-core' ), '', array( 'response' => 404 ) );
		}
		$path = self::private_dir() . '/' . $file['file'];
		if ( ! is_readable( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'printing-company-core' ), '', array( 'response' => 404 ) );
		}
		$name = sanitize_file_name( (string) $file['name'] );
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $name ) . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; sandbox" );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Delete the stored files when a request is permanently deleted.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function delete_files_of_post( int $post_id ): void {
		if ( Post_Types::QUOTE !== get_post_type( $post_id ) ) {
			return;
		}
		$files = get_post_meta( $post_id, '_pcc_files', true );
		if ( ! is_array( $files ) ) {
			return;
		}
		foreach ( $files as $file ) {
			if ( isset( $file['file'] ) && preg_match( '/^[a-f0-9]{32}$/', (string) $file['file'] ) ) {
				wp_delete_file( self::private_dir() . '/' . $file['file'] );
			}
		}
	}
}
