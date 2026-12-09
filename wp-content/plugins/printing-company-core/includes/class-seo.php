<?php
/**
 * SEO basics on top of The SEO Framework (titles, descriptions, canonical, robots.txt, XML sitemap,
 * structured data) and Polylang (hreflang):
 * - demonstration products and projects are kept out of search engines and sitemaps (noindex),
 *   and indexed again automatically once they are no longer flagged as demonstration content;
 * - per-page SEO titles and descriptions are written by the content import (Content::import()).
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * SEO helper.
 */
final class SEO {

	/**
	 * Marker: noindex added by this plugin because the item is demonstration content.
	 */
	private const DEMO_NOINDEX = '_pcc_demo_noindex';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'added_post_meta', array( __CLASS__, 'demo_flag_changed' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'demo_flag_changed' ), 10, 4 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'demo_flag_deleted' ), 10, 3 );
	}

	/**
	 * Set noindex on a demonstration item, unless an SEO robots choice was already made.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function noindex_demo( int $post_id ): void {
		if ( '' === (string) get_post_meta( $post_id, Content::SEO_NOINDEX, true ) ) {
			update_post_meta( $post_id, Content::SEO_NOINDEX, 1 );
			update_post_meta( $post_id, self::DEMO_NOINDEX, 1 );
		}
	}

	/**
	 * Remove the noindex this plugin added.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function release_demo( int $post_id ): void {
		if ( get_post_meta( $post_id, self::DEMO_NOINDEX, true ) ) {
			delete_post_meta( $post_id, Content::SEO_NOINDEX );
			delete_post_meta( $post_id, self::DEMO_NOINDEX );
		}
	}

	/**
	 * Follow the "demonstration content" flag.
	 *
	 * @param int    $meta_id    Meta ID.
	 * @param int    $post_id    Post ID.
	 * @param string $meta_key   Key.
	 * @param mixed  $meta_value Value.
	 */
	public static function demo_flag_changed( $meta_id, $post_id, $meta_key, $meta_value ): void {
		if ( '_pcc_is_demo' !== $meta_key || ! in_array( get_post_type( (int) $post_id ), array( Post_Types::PRODUCT, Post_Types::PORTFOLIO ), true ) ) {
			return;
		}
		if ( '1' === (string) $meta_value ) {
			self::noindex_demo( (int) $post_id );
		} else {
			self::release_demo( (int) $post_id );
		}
	}

	/**
	 * Flag removed.
	 *
	 * @param array  $meta_ids Meta IDs.
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Key.
	 */
	public static function demo_flag_deleted( $meta_ids, $post_id, $meta_key ): void {
		if ( '_pcc_is_demo' === $meta_key ) {
			self::release_demo( (int) $post_id );
		}
	}
}
