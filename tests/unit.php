<?php
/**
 * Lightweight unit tests that run without WordPress (pure PHP + minimal stubs).
 * Covers: placeholders, "Label: value" lines, attachment validation (extension + real MIME + size + count),
 * form validation, settings sanitising, colour contrast helper.
 *
 * Usage: php tests/unit.php
 * Full tests (forms, emails, RTL) are done in the local WordPress: see docs/fr/plugin-and-theme.md (English: docs/en/plugin-and-theme.md).
 *
 * @package PrintingCompanyCore
 */

// phpcs:disable

define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'PCC_PATH', dirname( __DIR__ ) . '/wp-content/plugins/printing-company-core/' );
define( 'PCC_URL', '' );
define( 'PCC_VERSION', 'test' );

$GLOBALS['pcc_test_options'] = array();
function __( $t ) { return $t; }
function _x( $t ) { return $t; }
function _n( $s, $p, $n ) { return 1 === $n ? $s : $p; }
function _n_noop( $s, $p ) { return array( $s, $p ); }
function esc_html__( $t ) { return $t; }
function apply_filters( $h, $v ) { return $v; }
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_option( $k, $d = false ) { return $GLOBALS['pcc_test_options'][ $k ] ?? $d; }
function sanitize_text_field( $s ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $s ) { return filter_var( trim( (string) $s ), FILTER_SANITIZE_EMAIL ); }
function is_email( $s ) { return false !== filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function sanitize_file_name( $s ) { return preg_replace( '/[^A-Za-z0-9._-]/', '-', (string) $s ); }
function wp_basename( $s ) { return basename( (string) $s ); }
function esc_url_raw( $s ) { return filter_var( $s, FILTER_VALIDATE_URL ) ? $s : ''; }
function absint( $n ) { return abs( (int) $n ); }
function get_posts() { return array(); }
function get_the_title( $p ) { return 'Title ' . $p; }
function sanitize_hex_color( $c ) { return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c ) ? $c : ''; }
function get_theme_mod( $k, $d ) { return $GLOBALS['pcc_test_mods'][ $k ] ?? $d; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s ) ) ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }

require PCC_PATH . 'includes/helpers.php';
require PCC_PATH . 'includes/class-post-types.php';
require PCC_PATH . 'includes/class-settings.php';
require PCC_PATH . 'includes/class-uploads.php';
require PCC_PATH . 'includes/class-forms.php';
require PCC_PATH . 'includes/class-theme-styles.php';
require dirname( __DIR__ ) . '/wp-content/themes/oasis-couleurs/inc/customizer.php';

use PrintingCompanyCore\Forms;
use PrintingCompanyCore\Settings;
use PrintingCompanyCore\Theme_Styles;
use PrintingCompanyCore\Uploads;

$failures = 0;
$count    = 0;
function check( string $label, bool $ok ): void {
	global $failures, $count;
	++$count;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL: $label\n";
	}
}

// Placeholders.
check( 'bracket placeholder', pcc_is_placeholder( '[Numéro de téléphone à renseigner]' ) );
check( 'empty is placeholder', pcc_is_placeholder( '  ' ) );
check( 'real value', ! pcc_is_placeholder( '+216 00 000 000' ) );
check( 'text with brackets inside is real', ! pcc_is_placeholder( 'Format [A4] standard' ) );

// Lines.
$lines = pcc_parse_lines( "Formats : A6, A5, A4 ou autres\nPapier\nFormats livrables : [Format à confirmer]\n[Mugs – à confirmer]\n\n" );
check( 'lines count', 3 === count( $lines ) );
check( 'line with value', 'Formats' === $lines[0]['label'] && 'A6, A5, A4 ou autres' === $lines[0]['value'] );
check( 'placeholder value hidden', 'Formats livrables' === $lines[2]['label'] && '' === $lines[2]['value'] );

// Attachments.
$tmp = sys_get_temp_dir() . '/pcc-tests';
@mkdir( $tmp );
$png = $tmp . '/a.png';
$img = imagecreatetruecolor( 4, 4 );
imagepng( $img, $png );
file_put_contents( $tmp . '/shell.jpg', "<?php echo 'x';" );
file_put_contents( $tmp . '/logo.svg', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>' );
file_put_contents( $tmp . '/fake.svg', 'hello' );
file_put_contents( $tmp . '/big.pdf', '%PDF-1.4' . str_repeat( 'x', 11 * MB_IN_BYTES ) );
file_put_contents( $tmp . '/doc.pdf', "%PDF-1.4\n%%EOF" );
$f = static fn( $name, $path ) => array( 'name' => $name, 'type' => 'whatever', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize( $path ) );

check( 'png accepted', array() === Uploads::validate( array( $f( 'logo.png', $png ) ), false ) );
check( 'pdf accepted', array() === Uploads::validate( array( $f( 'brief.pdf', $tmp . '/doc.pdf' ) ), false ) );
check( 'svg accepted', array() === Uploads::validate( array( $f( 'logo.svg', $tmp . '/logo.svg' ) ), false ) );
check( 'php disguised as jpg rejected', 1 === count( Uploads::validate( array( $f( 'photo.jpg', $tmp . '/shell.jpg' ) ), false ) ) );
check( 'php extension rejected', 1 === count( Uploads::validate( array( $f( 'logo.php', $png ) ), false ) ) );
check( 'double extension rejected', 1 === count( Uploads::validate( array( $f( 'logo.png.php', $png ) ), false ) ) );
check( 'png renamed pdf rejected', 1 === count( Uploads::validate( array( $f( 'logo.pdf', $png ) ), false ) ) );
check( 'text renamed svg rejected', 1 === count( Uploads::validate( array( $f( 'x.svg', $tmp . '/fake.svg' ) ), false ) ) );
check( 'oversize rejected', 1 === count( Uploads::validate( array( $f( 'big.pdf', $tmp . '/big.pdf' ) ), false ) ) );
check( 'too many files rejected', 1 === count( Uploads::validate( array_fill( 0, 6, $f( 'logo.png', $png ) ), false ) ) );
check( 'upload error reported', 1 === count( Uploads::validate( array( array( 'name' => 'a.png', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0 ) ), false ) ) );
check( 'not an uploaded file rejected', 1 === count( Uploads::validate( array( $f( 'logo.png', $png ) ), true ) ) );
$normalized = Uploads::normalize( array( 'name' => array( 'a.png', '' ), 'type' => array( 'image/png', '' ), 'tmp_name' => array( $png, '' ), 'error' => array( 0, UPLOAD_ERR_NO_FILE ), 'size' => array( 10, 0 ) ) );
check( 'normalize skips empty inputs', 1 === count( $normalized ) && 'a.png' === $normalized[0]['name'] );

// Forms.
$ok = Forms::validate(
	'contact',
	array( 'name' => ' Dhaker <b>x</b> ', 'email' => 'test@example.com', 'subject' => 'Hello', 'message' => "Line 1\nLine 2", 'consent' => '1' )
);
check( 'valid contact form', array() === $ok['errors'] );
check( 'tags stripped', 'Dhaker x' === $ok['values']['name'] );
$bad = Forms::validate( 'contact', array( 'email' => 'not-an-email', 'message' => str_repeat( 'a', 5001 ) ) );
check( 'missing name', isset( $bad['errors']['name'] ) );
check( 'invalid email', isset( $bad['errors']['email'] ) );
check( 'message too long', isset( $bad['errors']['message'] ) );
check( 'consent required', isset( $bad['errors']['consent'] ) );
$quote = Forms::validate( 'quote', array( 'last_name' => 'A', 'first_name' => 'B', 'email' => 'a@b.co', 'service' => 'other', 'description' => 'x', 'phone' => 'abc', 'reply_language' => 'xx', 'consent' => '1' ) );
check( 'quote: bad phone', isset( $quote['errors']['phone'] ) && 1 === count( $quote['errors'] ) );
check( 'quote: unknown language dropped', '' === $quote['values']['reply_language'] );
check( 'quote: "other" service accepted', 'other' === $quote['values']['service'] );
$forged = Forms::validate( 'quote', array( 'service' => '999' ) );
check( 'quote: forged service id rejected', '' === $forged['values']['service'] && isset( $forged['errors']['service'] ) );

// Settings.
$s = Settings::sanitize( array( 'max_file_size' => '500', 'max_files' => '-3', 'instagram' => 'javascript:alert(1)', 'facebook' => '[Liens des réseaux sociaux]', 'linkedin' => 'https://www.linkedin.com/company/x', 'show_demo' => '0' ) );
check( 'max size clamped', 64 === $s['max_file_size'] );
check( 'max files clamped', 3 === $s['max_files'] );
check( 'bad url removed', '' === $s['instagram'] );
check( 'placeholder kept', '[Liens des réseaux sociaux]' === $s['facebook'] );
check( 'good url kept', 'https://www.linkedin.com/company/x' === $s['linkedin'] );
check( 'demo off', 0 === $s['show_demo'] );

// Colours: automatic readable text on buttons.
check( 'white on dark magenta', '#ffffff' === oasis_couleurs_text_on( '#c8056b' ) );
check( 'black on yellow', '#111111' === oasis_couleurs_text_on( '#fad20f' ) );

// Theme styles (Site appearance).
$v = Theme_Styles::sanitize_values(
	array(
		'cyan'              => 'red',
		'magenta'           => '#ABCDEF',
		'font_body'         => '../../evil',
		'font_arabic'       => 'cairo',
		'font_size'         => '99',
		'heading_weight'    => '730',
		'container_width'   => '500',
		'header_sticky'     => '1',
		'header_cta'        => '0',
		'announcement_text' => '<b>Promo</b> <script>x</script>',
		'announcement_link' => 'javascript:alert(1)',
		'custom_css'        => 'a{color:red}</style><script>alert(1)</script>',
		'unknown'           => 'x',
	)
);
check( 'style: bad colour falls back to default', '#08a2ed' === $v['cyan'] );
check( 'style: colour lower-cased', '#abcdef' === $v['magenta'] );
check( 'style: unknown font rejected', 'inter' === $v['font_body'] );
check( 'style: known font kept', 'cairo' === $v['font_arabic'] );
check( 'style: font size clamped', 21 === $v['font_size'] );
check( 'style: weight rounded to step', 750 === $v['heading_weight'] );
check( 'style: too narrow width raised to 960', 960 === $v['container_width'] );
check( 'style: booleans', 1 === $v['header_sticky'] && 0 === $v['header_cta'] );
check( 'style: text stripped', false === strpos( $v['announcement_text'], '<' ) );
check( 'style: javascript link removed', '' === $v['announcement_link'] );
check( 'style: css cannot close the style tag', false === stripos( $v['custom_css'], '</style' ) && false === stripos( $v['custom_css'], '<script' ) );
check( 'style: unknown key dropped', ! isset( $v['unknown'] ) );
check( 'style: missing keys get defaults', 1 === $v['cmyk_stripe'] && 'pill' === $v['button_shape'] );
check( 'style: width 0 = GeneratePress setting', 0 === Theme_Styles::sanitize_values( array( 'container_width' => '0' ) )['container_width'] );

$builtins = Theme_Styles::builtin_styles();
check( 'style: 6 ready-made styles', 6 === count( $builtins ) );
foreach ( $builtins as $bid => $b ) {
	check( "style $bid: values valid", $b['values'] === Theme_Styles::sanitize_values( $b['values'] ) );
	check( "style $bid: readable links and buttons (AA)", array() === Theme_Styles::warnings( $b['values'] ) );
}
check( 'style: warning for light link colour', 1 === count( Theme_Styles::warnings( array_merge( $builtins['oasis']['values'], array( 'link' => '#08a2ed' ) ) ) ) );

$store = Theme_Styles::sanitize_store( array( 'active' => 'nope', 'styles' => array( 'My Style!' => array( 'name' => '', 'values' => array() ), 'x' => 'bad' ) ) );
check( 'store: ids sanitised, invalid styles dropped', array( 'mystyle' ) === array_keys( $store['styles'] ) );
check( 'store: unknown active falls back to first style', 'mystyle' === $store['active'] );
check( 'store: empty name replaced by id', 'mystyle' === $store['styles']['mystyle']['name'] );
check( 'store: empty store gets ready-made styles', 'oasis' === Theme_Styles::sanitize_store( array() )['active'] );

$old_store = array( 'active' => 'oasis', 'styles' => array( 'oasis' => $builtins['oasis'], 'friendly' => $builtins['friendly'] ) );
$upgraded  = Theme_Styles::add_new_builtins( $old_store );
check( 'upgrade: new brand styles added to an existing site', isset( $upgraded['styles']['prestige'], $upgraded['styles']['nature'] ) && ! empty( $upgraded['changed'] ) );
check( 'upgrade: deleted older ready-made styles do not come back', ! isset( $upgraded['styles']['elegant'] ) );
unset( $upgraded['changed'], $upgraded['styles']['nature'] );
$again = Theme_Styles::add_new_builtins( $upgraded );
check( 'upgrade: a deleted new style does not come back', ! isset( $again['styles']['nature'] ) && empty( $again['changed'] ) );
check( 'store: seen list kept by sanitising', in_array( 'nature', Theme_Styles::sanitize_store( $upgraded )['seen'], true ) );

$GLOBALS['pcc_test_mods'] = array( 'oc_color_button' => '#123456', 'oc_header_cta' => false, 'oc_logo_subtitle' => 'Print' );
$migrated = Theme_Styles::values_from_theme_mods( Theme_Styles::defaults() );
check( 'store: Customizer colours migrated', '#123456' === $migrated['button'] );
check( 'store: header options migrated', 0 === $migrated['header_cta'] && 'Print' === $migrated['logo_subtitle'] );
$GLOBALS['pcc_test_mods'] = array();

$export = json_encode( array( 'format' => 'pcc-theme-style', 'version' => 1, 'name' => 'Imported', 'values' => array( 'button' => '#000000', 'font_body' => 'nunito' ) ) );
$parsed = Theme_Styles::parse_export( $export );
check( 'import: valid file', $parsed && 'Imported' === $parsed['name'] && '#000000' === $parsed['values']['button'] && 'nunito' === $parsed['values']['font_body'] );
check( 'import: wrong format refused', null === Theme_Styles::parse_export( '{"values":{}}' ) );
check( 'import: not JSON refused', null === Theme_Styles::parse_export( 'hello' ) );

array_map( 'unlink', glob( $tmp . '/*' ) );
echo "$count checks, $failures failure(s)\n";
exit( $failures ? 1 : 0 );
