<?php
/**
 * Placeholders in page content ("[Adresse à renseigner]", "[To be completed]"…) are never shown on
 * the public site: the paragraph or list item that contains one is hidden until it is filled in, and a
 * heading left without content is hidden too. In the administration, such pages are labelled
 * "To be completed" in the page list.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder hiding.
 */
final class Placeholders {

	/**
	 * Blocks whose output is hidden when it contains a placeholder.
	 */
	private const BLOCKS = array( 'core/paragraph', 'core/list-item', 'core/heading', 'core/quote', 'core/pullquote', 'core/verse', 'core/preformatted' );

	/**
	 * Whether something was hidden while rendering the current content.
	 *
	 * @var bool
	 */
	private static $hidden = false;

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'render_block', array( __CLASS__, 'render_block' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'tidy' ), 12 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	/**
	 * Hide a block that still contains a placeholder (public site only).
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Block.
	 */
	public static function render_block( $content, $block ) {
		if ( is_admin() || wp_is_serving_rest_request() || ! is_string( $content ) || ! in_array( $block['blockName'] ?? '', self::BLOCKS, true ) ) {
			return $content;
		}
		if ( pcc_has_placeholder( wp_strip_all_tags( $content ) ) ) {
			self::$hidden = true;
			return '';
		}
		return $content;
	}

	/**
	 * After hiding: remove empty lists and headings left without content.
	 *
	 * @param string $content Rendered content.
	 */
	public static function tidy( $content ) {
		if ( ! self::$hidden || ! is_string( $content ) ) {
			return $content;
		}
		self::$hidden = false;
		return self::remove_orphans( $content );
	}

	/**
	 * Remove empty lists, then headings followed directly by another heading of the same or a higher
	 * level, or by nothing. Pure function, unit-tested.
	 *
	 * @param string $html HTML.
	 */
	public static function remove_orphans( string $html ): string {
		$html = (string) preg_replace( '#<(ul|ol)\b[^>]*>\s*</\1>#u', '', $html );
		do {
			$before = $html;
			$html   = (string) preg_replace_callback(
				'#<h([1-6])\b[^>]*>.*?</h\1>\s*(?=<h([1-6])\b|$)#su',
				static function ( $m ) {
					return ( ! isset( $m[2] ) || '' === $m[2] || (int) $m[2] <= (int) $m[1] ) ? '' : $m[0];
				},
				$html
			);
		} while ( $html !== $before );
		return $html;
	}

	/**
	 * "To be completed" label in the page list.
	 *
	 * @param array    $states States.
	 * @param \WP_Post $post   Post.
	 */
	public static function post_state( array $states, \WP_Post $post ): array {
		if ( 'page' === $post->post_type && pcc_has_placeholder( wp_strip_all_tags( $post->post_content ) ) ) {
			$states['pcc_placeholder'] = __( 'To be completed', 'printing-company-core' );
		}
		return $states;
	}
}
