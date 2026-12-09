<?php
/**
 * Checks of the multilingual initial content (step 3), without WordPress:
 * same keys in French, English and Arabic, slugs, SEO lengths, no invented prices or contacts,
 * demonstration flags, block markup, placeholder hiding, x-default hreflang.
 *
 * Usage: php tests/content.php
 *
 * @package PrintingCompanyCore
 */

// phpcs:disable

define( 'ABSPATH', __DIR__ . '/' );
define( 'PCC_PATH', dirname( __DIR__ ) . '/wp-content/plugins/printing-company-core/' );

function __( $t ) { return $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return (string) $u; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function shortcode_exists( $tag ) { return 0 === strpos( $tag, 'pcc_' ); }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function add_filter() {}
function add_action() {}
function pll_default_language() { return 'fr'; }

require PCC_PATH . 'includes/helpers.php';
require PCC_PATH . 'includes/class-blocks.php';
require PCC_PATH . 'includes/class-placeholders.php';
require PCC_PATH . 'includes/class-multilingual.php';

use PrintingCompanyCore\Blocks;
use PrintingCompanyCore\Multilingual;
use PrintingCompanyCore\Placeholders;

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

$structure = require PCC_PATH . 'includes/content/structure.php';
$langs     = array_keys( $structure['languages'] );
$texts     = array();
foreach ( $langs as $lang ) {
	$texts[ $lang ] = require PCC_PATH . 'includes/content/' . $lang . '.php';
}

check( 'languages fr, en, ar', array( 'fr', 'en', 'ar' ) === $langs );
check( 'only Arabic is RTL', $structure['languages']['ar']['rtl'] && ! $structure['languages']['fr']['rtl'] && ! $structure['languages']['en']['rtl'] );

// Taglines (specification section 8; Arabic version decided on 2026-12-09).
check( 'FR tagline', 'Donnez vie à vos idées, imprimez vos couleurs.' === $texts['fr']['tagline'] );
check( 'EN tagline', 'Bring your ideas to life, print in full colour.' === $texts['en']['tagline'] );
check( 'AR tagline', 'امنح أفكارك الحياة، واطبع عالمك بالألوان.' === $texts['ar']['tagline'] );

// Same keys everywhere.
foreach ( $langs as $lang ) {
	$t = $texts[ $lang ];
	check( "$lang: posts match structure", array_keys( $structure['posts'] ) === array_keys( $t['posts'] ) );
	check( "$lang: pages match structure", array_keys( $structure['pages'] ) === array_keys( $t['pages'] ) );
	check( "$lang: menus match structure", array_keys( $structure['menus'] ) === array_keys( $t['menus'] ) );
	foreach ( $structure['terms'] as $tax => $keys ) {
		check( "$lang: terms $tax", $keys === array_keys( $t['terms'][ $tax ] ) );
	}
	foreach ( $t['pages'] as $key => $page ) {
		check( "$lang/$key: same page fields as French", array_keys( $texts['fr']['pages'][ $key ] ) === array_keys( $page ) );
	}
	foreach ( $t['posts'] as $key => $post ) {
		check( "$lang/$key: same post fields as French", array_keys( $texts['fr']['posts'][ $key ] ) === array_keys( $post ) );
		foreach ( array( 'options', 'features' ) as $list ) {
			if ( isset( $post[ $list ] ) ) {
				check( "$lang/$key: same number of $list", count( $texts['fr']['posts'][ $key ][ $list ] ) === count( $post[ $list ] ) );
			}
		}
	}
}

// Collect every text string of a language.
function strings_of( $value ): array {
	if ( is_string( $value ) ) {
		return array( $value );
	}
	$out = array();
	foreach ( (array) $value as $v ) {
		$out = array_merge( $out, strings_of( $v ) );
	}
	return $out;
}

foreach ( $langs as $lang ) {
	$all = strings_of( $texts[ $lang ] );
	check( "$lang: no empty text", ! in_array( '', array_map( 'trim', $all ), true ) );
	$prices = preg_grep( '/\d\s*(€|\$|£|DT|TND|EUR|MAD|DZD|د\.ت|دينار|dinars?)/u', $all );
	// Share capital of the host (OVH SAS, legal notice) is a legal fact, not a price.
	$prices = preg_grep( '/au capital de|share capital|رأس مال/u', $prices, PREG_GREP_INVERT );
	check( "$lang: no price", ! $prices );
	$phones = preg_grep( '/(\+\d{2,3}[\s.]?\d|\b0\d[\s.]?\d\d[\s.]?\d\d[\s.]?\d\d)/u', $all );
	check( "$lang: no phone number", ! $phones );
	$emails = preg_grep( '/[\w.+-]+@[\w-]+\.[\w.]+/u', $all );
	check( "$lang: no email address", ! $emails );
	if ( 'ar' === $lang ) {
		foreach ( $texts['ar']['pages'] as $key => $page ) {
			check( "ar/$key: Arabic title", (bool) preg_match( '/\p{Arabic}/u', $page['title'] ) );
		}
		foreach ( $texts['ar']['posts'] as $key => $post ) {
			check( "ar/$key: Arabic title", (bool) preg_match( '/\p{Arabic}/u', $post['title'] ) );
		}
	}
}

// Slugs: unique per content type and across languages (Polylang free does not share slugs).
$slugs = array();
foreach ( $langs as $lang ) {
	foreach ( $texts[ $lang ]['pages'] as $key => $page ) {
		$slugs['page'][] = $page['slug'];
	}
	foreach ( $texts[ $lang ]['posts'] as $key => $post ) {
		if ( isset( $post['slug'] ) ) {
			$slugs[ $structure['posts'][ $key ]['type'] ][] = $post['slug'];
		}
	}
	foreach ( $texts[ $lang ]['terms'] as $tax => $terms ) {
		foreach ( $terms as $term ) {
			$slugs[ $tax ][] = $term[1];
		}
	}
}
foreach ( $slugs as $type => $list ) {
	check( "unique slugs: $type", count( $list ) === count( array_unique( $list ) ) );
}
// A page slug must not hide a content type base (services/, produits/, realisations/ are fine: no archives).
check( 'no page slug with a slash', ! preg_grep( '#/#', $slugs['page'] ) );

// SEO titles (The SEO Framework adds " | Oasis Couleurs" except on the home page) and descriptions.
foreach ( $langs as $lang ) {
	$items = $texts[ $lang ]['pages'] + $texts[ $lang ]['posts'];
	foreach ( $items as $key => $item ) {
		if ( empty( $item['seo'] ) ) {
			continue;
		}
		list( $title, $description ) = $item['seo'];
		$max_title                   = 'home' === $key ? 65 : 48;
		check( "$lang/$key: SEO title ≤ $max_title (" . mb_strlen( $title ) . ')', mb_strlen( $title ) <= $max_title );
		$len = mb_strlen( $description );
		check( "$lang/$key: SEO description 70–160 ($len)", $len >= 70 && $len <= 160 );
	}
}

// Demonstration content.
foreach ( $structure['posts'] as $key => $item ) {
	$must_be_demo = in_array( $item['type'], array( 'products', 'portfolio', 'testimonials' ), true );
	check( "$key: demo flag", $must_be_demo === ! empty( $item['demo'] ) );
	if ( 'portfolio' === $item['type'] ) {
		check( "$key: fr excerpt says example", 0 === strpos( $texts['fr']['posts'][ $key ]['excerpt'], 'Exemple' ) );
		check( "$key: en excerpt says example", 0 === strpos( $texts['en']['posts'][ $key ]['excerpt'], 'Example' ) );
		check( "$key: ar excerpt says example", 0 === strpos( $texts['ar']['posts'][ $key ]['excerpt'], 'مثال' ) );
	}
	if ( 'testimonials' === $item['type'] ) {
		foreach ( $langs as $lang ) {
			check( "$key/$lang: testimonial is the demo notice", (bool) preg_match( '/(Exemple|Example|مثال)/u', $texts[ $lang ]['posts'][ $key ]['content'] ) );
		}
	}
	if ( isset( $item['service'] ) ) {
		check( "$key: related service exists", isset( $structure['posts'][ $item['service'] ] ) && 'services' === $structure['posts'][ $item['service'] ]['type'] );
	}
}
foreach ( $langs as $lang ) {
	foreach ( $texts[ $lang ]['posts'] as $key => $post ) {
		if ( isset( $post['lead_time'] ) ) {
			check( "$lang/$key: lead time stays a hidden placeholder", pcc_is_placeholder( $post['lead_time'] ) );
		}
	}
}

// Privacy policy: retention period is a visible-in-admin placeholder, hidden publicly.
foreach ( $langs as $lang ) {
	$retention = $texts[ $lang ]['pages']['privacy']['sections'][4][1][0];
	check( "$lang: retention period placeholder", pcc_is_placeholder( $retention ) );
}

// Block markup.
$urls = array();
foreach ( array_keys( $structure['pages'] ) as $key ) {
	$urls[ $key ] = 'https://example.test/' . $key . '/';
}
foreach ( $langs as $lang ) {
	foreach ( $texts[ $lang ]['pages'] as $key => $page ) {
		$html   = Blocks::page( $key, $page, $urls );
		$opens  = preg_match_all( '/<!-- wp:([a-z\/-]+)(?: \{.*?\})? -->/', $html, $o );
		$closes = preg_match_all( '/<!-- \/wp:([a-z\/-]+) -->/', $html, $c );
		check( "$lang/$key: markup not empty", '' !== $html );
		check( "$lang/$key: balanced blocks", $opens === $closes && array_count_values( $o[1] ) == array_count_values( $c[1] ) );
		check( "$lang/$key: H1 only on home", ( 'home' === $key ) === ( false !== strpos( $html, '<h1' ) ) );
		check( "$lang/$key: valid JSON attributes", ! preg_grep( '/^\{/', array_filter( array_map( static fn( $m ) => null === json_decode( $m ) ? $m : '', ( preg_match_all( '/<!-- wp:[a-z\/-]+ (\{.*?\}) -->/', $html, $j ) ? $j[1] : array() ) ) ) ) );
	}
	$home = Blocks::page( 'home', $texts[ $lang ]['pages']['home'], $urls );
	check( "$lang: home links to services, about and quote pages", false !== strpos( $home, $urls['services'] ) && false !== strpos( $home, $urls['about'] ) && false !== strpos( $home, $urls['quote'] ) );
}
$quote = Blocks::page( 'quote', $texts['fr']['pages']['quote'], $urls );
check( 'quote page has the form', false !== strpos( $quote, '[pcc_quote_form]' ) );
$contact = Blocks::page( 'contact', $texts['fr']['pages']['contact'], $urls );
check( 'contact page has the form and details', false !== strpos( $contact, '[pcc_contact_form]' ) && false !== strpos( $contact, '[pcc_contact_info]' ) );
check( 'escaping in markup', false !== strpos( Blocks::paragraph( 'a < b & "c"' ), 'a &lt; b &amp; &quot;c&quot;' ) );

// Placeholder detection inside text.
check( 'placeholder inside a sentence', pcc_has_placeholder( 'Adresse : [Adresse physique à renseigner]' ) );
check( 'Arabic placeholder', pcc_has_placeholder( 'الهاتف: [رقم الهاتف يُستكمل لاحقاً]' ) );
check( 'registered shortcode is not a placeholder', ! pcc_has_placeholder( '[pcc_products category="flyers"]' ) );
check( 'closing shortcode is not a placeholder', ! pcc_has_placeholder( '[/pcc_x]' ) );
check( 'single word in brackets is not a placeholder', ! pcc_has_placeholder( 'Format [A4] standard' ) );
check( 'plain text', ! pcc_has_placeholder( 'Nom commercial : Oasis Couleurs' ) );

// Headings left without content are removed after hiding.
$html = "<h2>A</h2>\n<ul class=\"wp-block-list\">\n</ul>\n<h2>B</h2><p>ok</p><h2>C</h2>\n<h3>D</h3>\n<p>x</p><h2>E</h2>\n";
$out  = Placeholders::remove_orphans( $html );
check( 'empty list removed', false === strpos( $out, '<ul' ) );
check( 'orphan heading removed', false === strpos( $out, '<h2>A</h2>' ) && false === strpos( $out, '<h2>E</h2>' ) );
check( 'headings with content kept', false !== strpos( $out, '<h2>B</h2>' ) && false !== strpos( $out, '<h2>C</h2>' ) && false !== strpos( $out, '<h3>D</h3>' ) );

// x-default hreflang points to French.
$h = Multilingual::x_default( array( 'fr' => 'https://oasiscouleurs.com/', 'en' => 'https://oasiscouleurs.com/en/', 'ar' => 'https://oasiscouleurs.com/ar/' ) );
check( 'x-default = French URL', 'https://oasiscouleurs.com/' === ( $h['x-default'] ?? '' ) );
$h = Multilingual::x_default( array( 'en' => 'https://oasiscouleurs.com/en/x/' ) );
check( 'no x-default without French translation', ! isset( $h['x-default'] ) );

echo "$count checks, $failures failure(s)\n";
exit( $failures ? 1 : 0 );
