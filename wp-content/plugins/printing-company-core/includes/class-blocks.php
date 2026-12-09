<?php
/**
 * Block markup (Gutenberg) for the initial pages, built from the texts in includes/content/{lang}.php.
 * Same structure and CSS classes as the child theme's block patterns, so every language looks the same
 * and stays fully editable in the block editor.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Pure markup builder (no database access).
 */
final class Blocks {

	/**
	 * Page content for a page key.
	 *
	 * @param string $key  Page key (home, about, services…).
	 * @param array  $text Texts of that page in one language.
	 * @param array  $urls Page URLs in the same language, by page key.
	 */
	public static function page( string $key, array $text, array $urls ): string {
		switch ( $key ) {
			case 'home':
				return implode(
					"\n\n",
					array(
						self::hero( $text['hero'], $urls['services'] ?? '', $urls['quote'] ?? '' ),
						self::intro( $text['intro'], $urls['about'] ?? '' ),
						self::expertise( $text['expertise'] ),
						self::process( $text['process'] ),
						self::portfolio( $text['portfolio'] ),
						self::cta( $text['cta'], $urls['quote'] ?? '' ),
					)
				);
			case 'about':
				return implode(
					"\n\n",
					array(
						self::section( self::paragraphs( $text['paragraphs'] ) ),
						self::values( $text['values'] ),
						self::cta( $text['cta'], $urls['quote'] ?? '' ),
					)
				);
			case 'services':
				return self::paragraph( $text['text'] ) . "\n\n" . self::shortcode( '[pcc_services number="24"]' ) . "\n\n" . self::cta( $text['cta'], $urls['quote'] ?? '' );
			case 'products':
				return self::paragraph( $text['text'] ) . "\n\n" . self::paragraph( $text['notice'], 'oc-notice' ) . "\n\n" . self::shortcode( '[pcc_products number="48"]' ) . "\n\n" . self::cta( $text['cta'], $urls['quote'] ?? '' );
			case 'portfolio':
				return self::paragraph( $text['text'] ) . "\n\n" . self::shortcode( '[pcc_portfolio number="48" filter="yes" more="no"]' );
			case 'quote':
				return self::heading( $text['heading'] ) . "\n\n" . self::paragraph( $text['text'] ) . "\n\n" . self::shortcode( '[pcc_quote_form]' );
			case 'contact':
				return self::heading( $text['heading'] ) . "\n\n" . self::paragraph( $text['text'] ) . "\n\n" . self::shortcode( '[pcc_contact_info]' ) . "\n\n" . self::shortcode( '[pcc_social_links]' ) . "\n\n" . self::shortcode( '[pcc_contact_form]' );
			case 'legal':
			case 'privacy':
				return self::legal( $text['sections'] );
		}
		return '';
	}

	/**
	 * Paragraph block.
	 *
	 * @param string $text      Plain text.
	 * @param string $css_class Optional class.
	 */
	public static function paragraph( string $text, string $css_class = '' ): string {
		if ( $css_class ) {
			return '<!-- wp:paragraph {"className":"' . esc_attr( $css_class ) . '"} -->' . "\n" . '<p class="' . esc_attr( $css_class ) . '">' . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->";
		}
		return "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * Several paragraph blocks.
	 *
	 * @param string[] $paragraphs Plain texts.
	 */
	public static function paragraphs( array $paragraphs ): string {
		return implode( "\n\n", array_map( array( __CLASS__, 'paragraph' ), $paragraphs ) );
	}

	/**
	 * Heading block.
	 *
	 * @param string $text  Text.
	 * @param int    $level Level (2 by default: the page title is the H1).
	 */
	public static function heading( string $text, int $level = 2 ): string {
		$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
		return '<!-- wp:heading' . $attrs . " -->\n<h{$level} class=\"wp-block-heading\">" . esc_html( $text ) . "</h{$level}>\n<!-- /wp:heading -->";
	}

	/**
	 * Shortcode block.
	 *
	 * @param string $code Shortcode.
	 */
	public static function shortcode( string $code ): string {
		return "<!-- wp:shortcode -->\n" . $code . "\n<!-- /wp:shortcode -->";
	}

	/**
	 * Button block (inside a buttons block).
	 *
	 * @param string $label   Label.
	 * @param string $url     URL.
	 * @param bool   $outline Outline style.
	 */
	private static function button( string $label, string $url, bool $outline = false ): string {
		$attrs = $outline ? ' {"className":"is-style-outline"}' : '';
		$class = $outline ? 'wp-block-button is-style-outline' : 'wp-block-button';
		return '<!-- wp:button' . $attrs . " -->\n<div class=\"" . $class . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . "</a></div>\n<!-- /wp:button -->";
	}

	/**
	 * Buttons block.
	 *
	 * @param string[] $buttons Button blocks.
	 * @param bool     $center  Centred.
	 */
	private static function buttons( array $buttons, bool $center = false ): string {
		$attrs = $center ? ' {"layout":{"type":"flex","justifyContent":"center"}}' : '';
		return '<!-- wp:buttons' . $attrs . " -->\n<div class=\"wp-block-buttons\">" . implode( "\n\n", $buttons ) . "</div>\n<!-- /wp:buttons -->";
	}

	/**
	 * Section group (same wrapper as the theme patterns).
	 *
	 * @param string $inner     Inner blocks.
	 * @param string $css_class Extra class.
	 * @param string $width     Content width.
	 */
	private static function section( string $inner, string $css_class = '', string $width = '1100px' ): string {
		$class = trim( 'oc-section ' . $css_class );
		return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"constrained","contentSize":"' . $width . "\"}} -->\n<div class=\"wp-block-group " . $class . '">' . $inner . "</div>\n<!-- /wp:group -->";
	}

	/**
	 * Small label above a section title.
	 *
	 * @param string $text Text.
	 */
	private static function eyebrow( string $text ): string {
		return self::paragraph( $text, 'oc-eyebrow' );
	}

	/**
	 * List of "title + description" items.
	 *
	 * @param array  $items     Pairs [title, description].
	 * @param string $css_class List class.
	 * @param bool   $ordered   Ordered list.
	 */
	private static function pairs_list( array $items, string $css_class, bool $ordered = false ): string {
		$tag   = $ordered ? 'ol' : 'ul';
		$attrs = $ordered ? '{"ordered":true,"className":"' . $css_class . '"}' : '{"className":"' . $css_class . '"}';
		$lis   = array();
		foreach ( $items as $item ) {
			$lis[] = "<!-- wp:list-item -->\n<li><strong>" . esc_html( $item[0] ) . '</strong>' . esc_html( $item[1] ) . "</li>\n<!-- /wp:list-item -->";
		}
		return '<!-- wp:list ' . $attrs . " -->\n<{$tag} class=\"wp-block-list {$css_class}\">" . implode( "\n\n", $lis ) . "</{$tag}>\n<!-- /wp:list -->";
	}

	/**
	 * Home: main banner.
	 *
	 * @param array  $t            Texts.
	 * @param string $services_url Services page URL.
	 * @param string $quote_url    Quote page URL.
	 */
	public static function hero( array $t, string $services_url, string $quote_url ): string {
		$inner = '<!-- wp:group {"className":"oc-hero__content","layout":{"type":"default"}} -->' . "\n<div class=\"wp-block-group oc-hero__content\">"
			. self::eyebrow( $t['eyebrow'] ) . "\n\n"
			. "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">" . esc_html( $t['title'] ) . "</h1>\n<!-- /wp:heading -->\n\n"
			. self::paragraph( $t['text'] ) . "\n\n"
			. self::buttons( array( self::button( $t['button_services'], $services_url ), self::button( $t['button_quote'], $quote_url, true ) ) )
			. "</div>\n<!-- /wp:group -->";
		return self::section( $inner, 'oc-hero' );
	}

	/**
	 * Home: introduction.
	 *
	 * @param array  $t         Texts.
	 * @param string $about_url About page URL.
	 */
	public static function intro( array $t, string $about_url ): string {
		$inner = "<!-- wp:columns {\"verticalAlignment\":\"center\"} -->\n<div class=\"wp-block-columns are-vertically-aligned-center\">"
			. "<!-- wp:column {\"verticalAlignment\":\"center\",\"width\":\"42%\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\" style=\"flex-basis:42%\">"
			. self::eyebrow( $t['eyebrow'] ) . "\n\n" . self::heading( $t['title'] )
			. "</div>\n<!-- /wp:column -->\n\n"
			. "<!-- wp:column {\"verticalAlignment\":\"center\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\">"
			. self::paragraphs( $t['paragraphs'] ) . "\n\n"
			. self::buttons( array( self::button( $t['button'], $about_url, true ) ) )
			. "</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->";
		return self::section( $inner );
	}

	/**
	 * Home: four expertise cards.
	 *
	 * @param array $t Texts.
	 */
	public static function expertise( array $t ): string {
		$columns = array();
		foreach ( $t['cards'] as $card ) {
			$columns[] = "<!-- wp:column -->\n<div class=\"wp-block-column\">" . self::heading( $card[0], 3 ) . "\n\n" . self::paragraph( $card[1] ) . "</div>\n<!-- /wp:column -->";
		}
		$inner = self::eyebrow( $t['eyebrow'] ) . "\n\n" . self::heading( $t['title'] ) . "\n\n" . self::paragraph( $t['text'] ) . "\n\n"
			. "<!-- wp:columns {\"className\":\"oc-cards\"} -->\n<div class=\"wp-block-columns oc-cards\">" . implode( "\n\n", $columns ) . "</div>\n<!-- /wp:columns -->";
		return self::section( $inner );
	}

	/**
	 * Home: five-step method.
	 *
	 * @param array $t Texts.
	 */
	public static function process( array $t ): string {
		return self::section( self::eyebrow( $t['eyebrow'] ) . "\n\n" . self::heading( $t['title'] ) . "\n\n" . self::pairs_list( $t['steps'], 'oc-steps', true ) );
	}

	/**
	 * Home: portfolio selection (the shortcode adds "View All Projects").
	 *
	 * @param array $t Texts.
	 */
	public static function portfolio( array $t ): string {
		return self::section( self::eyebrow( $t['eyebrow'] ) . "\n\n" . self::heading( $t['title'] ) . "\n\n" . self::paragraph( $t['text'] ) . "\n\n" . self::shortcode( '[pcc_portfolio number="4" filter="no"]' ) );
	}

	/**
	 * Call to action.
	 *
	 * @param array  $t         Texts.
	 * @param string $quote_url Quote page URL.
	 */
	public static function cta( array $t, string $quote_url ): string {
		$inner = "<!-- wp:heading {\"textAlign\":\"center\"} -->\n<h2 class=\"wp-block-heading has-text-align-center\">" . esc_html( $t['title'] ) . "</h2>\n<!-- /wp:heading -->\n\n"
			. "<!-- wp:paragraph {\"align\":\"center\"} -->\n<p class=\"has-text-align-center\">" . esc_html( $t['text'] ) . "</p>\n<!-- /wp:paragraph -->\n\n"
			. self::buttons( array( self::button( $t['button'], $quote_url ) ), true );
		return self::section( $inner, 'oc-cta', '760px' );
	}

	/**
	 * About: commitments.
	 *
	 * @param array $t Texts.
	 */
	public static function values( array $t ): string {
		return self::section( self::heading( $t['title'] ) . "\n\n" . self::pairs_list( $t['items'], 'oc-values' ) );
	}

	/**
	 * Legal pages: one heading and one list per section. Each list item holds one piece of information,
	 * so an item still containing a [placeholder] can be hidden on its own (see Placeholders).
	 *
	 * @param array $sections Pairs [title, items].
	 */
	public static function legal( array $sections ): string {
		$out = array();
		foreach ( $sections as $section ) {
			$out[] = self::heading( $section[0] );
			if ( 1 === count( $section[1] ) ) {
				$out[] = self::paragraph( $section[1][0] );
				continue;
			}
			$lis = array();
			foreach ( $section[1] as $item ) {
				$lis[] = "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->";
			}
			$out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( "\n\n", $lis ) . "</ul>\n<!-- /wp:list -->";
		}
		return implode( "\n\n", $out );
	}
}
