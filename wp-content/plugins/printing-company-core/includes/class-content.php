<?php
/**
 * Initial content import in French, English and Arabic (specification sections 6, 7, 8 and 20):
 * pages, services, products, portfolio, testimonials, categories, menus, tagline and SEO meta,
 * linked as translations in Polylang.
 *
 * Safe to run again: nothing is duplicated and nothing already edited is overwritten. Missing
 * items and missing translations are created; existing ones only get empty SEO fields filled in.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Multilingual content importer.
 */
final class Content {

	/**
	 * Meta key marking imported items.
	 */
	public const SEED_KEY = '_pcc_seed_key';

	/**
	 * The SEO Framework post meta keys.
	 */
	public const SEO_TITLE       = '_genesis_title';
	public const SEO_DESCRIPTION = '_genesis_description';
	public const SEO_NOINDEX     = '_genesis_noindex';
	public const SEO_NO_BLOGNAME = '_tsf_title_no_blogname';

	/**
	 * Default WordPress taglines that may be replaced by the Oasis Couleurs slogan.
	 */
	private const DEFAULT_TAGLINES = array( '', 'Just another WordPress site', 'Un site utilisant WordPress', 'Un site WordPress de plus' );

	/**
	 * Language-independent structure.
	 */
	public static function structure(): array {
		return require PCC_PATH . 'includes/content/structure.php';
	}

	/**
	 * Texts of one language.
	 *
	 * @param string $lang Language slug (fr, en, ar).
	 */
	public static function texts( string $lang ): array {
		$file = PCC_PATH . 'includes/content/' . sanitize_key( $lang ) . '.php';
		return is_readable( $file ) ? require $file : array();
	}

	/**
	 * Languages to import: those of the structure that exist in Polylang (French only without Polylang).
	 *
	 * @return string[]
	 */
	public static function target_languages(): array {
		$wanted = array_keys( self::structure()['languages'] );
		$active = Multilingual::languages();
		if ( ! $active ) {
			return array( 'fr' );
		}
		return array_values( array_intersect( $wanted, $active ) );
	}

	/**
	 * Import everything.
	 *
	 * @return int Number of items created.
	 */
	public static function import(): int {
		$structure = self::structure();
		$langs     = self::target_languages();
		$texts     = array();
		foreach ( $langs as $lang ) {
			$texts[ $lang ] = self::texts( $lang );
		}
		$created = 0;

		$terms = self::import_terms( $structure['terms'], $texts, $created );
		self::import_posts( $structure['posts'], $texts, $terms, $created );
		$pages = self::import_pages( $structure['pages'], $texts, $created );
		self::import_menus( $structure['menus'], $texts, $pages );
		self::import_tagline( $texts );
		flush_rewrite_rules( false );
		return $created;
	}

	/**
	 * Categories, translated and linked.
	 *
	 * @param array $taxonomies taxonomy => term keys.
	 * @param array $texts      Texts by language.
	 * @param int   $created    Counter.
	 * @return array taxonomy => key => lang => term ID.
	 */
	private static function import_terms( array $taxonomies, array $texts, int &$created ): array {
		$map = array();
		foreach ( $taxonomies as $taxonomy => $keys ) {
			foreach ( $keys as $key ) {
				$translations = array();
				foreach ( $texts as $lang => $text ) {
					if ( empty( $text['terms'][ $taxonomy ][ $key ] ) ) {
						continue;
					}
					list( $name, $slug ) = $text['terms'][ $taxonomy ][ $key ];
					$found               = get_terms(
						array(
							'taxonomy'   => $taxonomy,
							'slug'       => sanitize_title( $slug ),
							'hide_empty' => false,
							'number'     => 1,
							'lang'       => '',
						)
					);
					if ( $found && ! is_wp_error( $found ) ) {
						$term_id = (int) $found[0]->term_id;
					} else {
						$term = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
						if ( is_wp_error( $term ) ) {
							continue;
						}
						$term_id = (int) $term['term_id'];
						++$created;
					}
					$is_new = empty( $found ) || is_wp_error( $found );
					// Polylang gives new terms the admin language: always set ours on creation.
					if ( function_exists( 'pll_set_term_language' ) && function_exists( 'pll_get_term_language' ) && ( $is_new || ! pll_get_term_language( $term_id ) ) ) {
						pll_set_term_language( $term_id, $lang );
					}
					$translations[ $lang ]           = $term_id;
					$map[ $taxonomy ][ $key ][ $lang ] = $term_id;
				}
				if ( count( $translations ) > 1 && function_exists( 'pll_save_term_translations' ) ) {
					pll_save_term_translations( $translations );
				}
			}
		}
		return $map;
	}

	/**
	 * Imported items of one key, by language.
	 *
	 * @param string $type Post type.
	 * @param string $key  Seed key.
	 * @return array<string, int> lang => post ID.
	 */
	private static function existing( string $type, string $key ): array {
		$ids     = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => 'any',
				'posts_per_page'   => 20,
				'fields'           => 'ids',
				'meta_key'         => self::SEED_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'             => '',
				'pcc_include_demo' => true,
				'orderby'          => 'ID',
				'order'            => 'ASC',
			)
		);
		$default = Multilingual::default_language();
		$by_lang = array();
		foreach ( $ids as $id ) {
			$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( (int) $id ) : '';
			// Items imported before the languages existed belong to the main language.
			$lang = $lang ? $lang : $default;
			if ( ! isset( $by_lang[ $lang ] ) ) {
				$by_lang[ $lang ] = (int) $id;
			}
		}
		return $by_lang;
	}

	/**
	 * Services, products, projects and testimonials.
	 *
	 * @param array $items   Structure items.
	 * @param array $texts   Texts by language.
	 * @param array $terms   Term map.
	 * @param int   $created Counter.
	 * @return array key => lang => post ID.
	 */
	private static function import_posts( array $items, array $texts, array $terms, int &$created ): array {
		$map = array();
		foreach ( $items as $key => $item ) {
			$existing = self::existing( $item['type'], $key );
			foreach ( $texts as $lang => $text ) {
				$t = $text['posts'][ $key ] ?? null;
				if ( ! $t ) {
					continue;
				}
				if ( isset( $existing[ $lang ] ) ) {
					$post_id = $existing[ $lang ];
					self::set_language( $post_id, $lang, false );
				} else {
					$post_id = self::insert_post( $item, $t, $key );
					if ( ! $post_id ) {
						continue;
					}
					++$created;
					self::set_language( $post_id, $lang, true );
					foreach ( $item['terms'] ?? array() as $taxonomy => $term_keys ) {
						$ids = array();
						foreach ( $term_keys as $term_key ) {
							if ( isset( $terms[ $taxonomy ][ $term_key ][ $lang ] ) ) {
								$ids[] = $terms[ $taxonomy ][ $term_key ][ $lang ];
							}
						}
						wp_set_object_terms( $post_id, $ids, $taxonomy );
					}
				}
				if ( ! empty( $t['seo'] ) ) {
					self::fill_seo( $post_id, $t['seo'][0], $t['seo'][1] );
				}
				if ( ! empty( $item['demo'] ) && in_array( $item['type'], array( Post_Types::PRODUCT, Post_Types::PORTFOLIO ), true ) ) {
					SEO::noindex_demo( $post_id );
				}
				$map[ $key ][ $lang ] = $post_id;
			}
			self::link( $map[ $key ] ?? array() );
		}

		// Product/project -> service, in the same language.
		foreach ( $items as $key => $item ) {
			if ( empty( $item['service'] ) ) {
				continue;
			}
			foreach ( $map[ $key ] ?? array() as $lang => $post_id ) {
				$service_id = $map[ $item['service'] ][ $lang ] ?? 0;
				if ( $service_id && ! get_post_meta( $post_id, '_pcc_related_service', true ) ) {
					update_post_meta( $post_id, '_pcc_related_service', (string) $service_id );
				}
			}
		}
		return $map;
	}

	/**
	 * Create one item.
	 *
	 * @param array  $item Structure.
	 * @param array  $t    Texts.
	 * @param string $key  Seed key.
	 */
	private static function insert_post( array $item, array $t, string $key ): int {
		$content = '';
		if ( Post_Types::TESTIMONIAL === $item['type'] ) {
			$content = $t['content'] ?? '';
		} elseif ( ! empty( $t['content'] ) ) {
			$content = Blocks::paragraphs( (array) $t['content'] );
		}
		$post_id = wp_insert_post(
			array(
				'post_type'    => $item['type'],
				'post_status'  => 'publish',
				'post_title'   => $t['title'],
				'post_name'    => $t['slug'] ?? '',
				'post_excerpt' => $t['excerpt'] ?? '',
				'post_content' => $content,
				'menu_order'   => $item['order'] ?? 0,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return 0;
		}
		update_post_meta( $post_id, self::SEED_KEY, $key );
		$meta = $item['meta'] ?? array();
		if ( isset( $t['options'] ) ) {
			$meta['_pcc_options'] = implode( "\n", $t['options'] );
		}
		if ( isset( $t['features'] ) ) {
			$meta['_pcc_features'] = implode( "\n", $t['features'] );
		}
		if ( isset( $t['lead_time'] ) ) {
			$meta['_pcc_lead_time'] = $t['lead_time'];
		}
		foreach ( $meta as $meta_key => $value ) {
			if ( '' !== $value ) {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}
		if ( ! empty( $item['demo'] ) ) {
			update_post_meta( $post_id, '_pcc_is_demo', '1' );
		}
		return (int) $post_id;
	}

	/**
	 * Pages, translated and linked, with links between them.
	 *
	 * @param array $pages   Structure pages.
	 * @param array $texts   Texts by language.
	 * @param int   $created Counter.
	 * @return array key => lang => page ID.
	 */
	private static function import_pages( array $pages, array $texts, int &$created ): array {
		$default = Multilingual::default_language();
		$map     = array();
		$new     = array();
		foreach ( $pages as $key => $page ) {
			$existing = self::existing( 'page', 'page-' . $key );
			// Pages created before step 3 (quote and contact pages, WordPress privacy page).
			if ( ! isset( $existing[ $default ] ) ) {
				$legacy = self::legacy_page( $key, $page['setting'] );
				if ( $legacy ) {
					$existing[ $default ] = $legacy;
					update_post_meta( $legacy, self::SEED_KEY, 'page-' . $key );
				}
			}
			foreach ( $texts as $lang => $text ) {
				$t = $text['pages'][ $key ] ?? null;
				if ( ! $t ) {
					continue;
				}
				if ( isset( $existing[ $lang ] ) ) {
					$page_id = $existing[ $lang ];
					if ( 'privacy' === $key && self::is_untouched_privacy_draft( $page_id ) ) {
						// WordPress' default draft: becomes the main-language privacy policy.
						wp_update_post(
							array(
								'ID'          => $page_id,
								'post_title'  => $t['title'],
								'post_name'   => $t['slug'],
								'post_status' => 'publish',
							)
						);
						$new[ $key ][ $lang ] = $page_id;
					}
				} else {
					$page_id = wp_insert_post(
						array(
							'post_type'   => 'page',
							'post_status' => 'publish',
							'post_title'  => $t['title'],
							'post_name'   => $t['slug'],
						),
						true
					);
					if ( is_wp_error( $page_id ) ) {
						continue;
					}
					update_post_meta( $page_id, self::SEED_KEY, 'page-' . $key );
					$new[ $key ][ $lang ] = (int) $page_id;
					++$created;
				}
				self::set_language( (int) $page_id, $lang, isset( $new[ $key ][ $lang ] ) && ! isset( $existing[ $lang ] ) );
				self::fill_seo( (int) $page_id, $t['seo'][0], $t['seo'][1] );
				if ( 'home' === $key && '' === (string) get_post_meta( $page_id, self::SEO_NO_BLOGNAME, true ) ) {
					// The home title already contains the brand name.
					update_post_meta( $page_id, self::SEO_NO_BLOGNAME, 1 );
				}
				$map[ $key ][ $lang ] = (int) $page_id;
			}
			self::link( $map[ $key ] ?? array() );
		}

		// Content of the pages created now, with the URLs of the pages in the same language.
		foreach ( $new as $key => $by_lang ) {
			foreach ( $by_lang as $lang => $page_id ) {
				$urls = array();
				foreach ( $map as $other => $ids ) {
					if ( isset( $ids[ $lang ] ) ) {
						$urls[ $other ] = (string) get_permalink( $ids[ $lang ] );
					}
				}
				wp_update_post(
					array(
						'ID'           => $page_id,
						'post_content' => Blocks::page( $key, $texts[ $lang ]['pages'][ $key ], $urls ),
					)
				);
			}
		}

		self::page_settings( $pages, $map, $default );
		return $map;
	}

	/**
	 * Main-language page that existed before this import.
	 *
	 * @param string $key     Page key.
	 * @param string $setting Plugin setting holding its ID.
	 */
	private static function legacy_page( string $key, string $setting ): int {
		$id = 0;
		if ( $setting ) {
			$id = (int) pcc_get_setting( $setting, 0 );
		} elseif ( 'privacy' === $key ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
		} elseif ( 'home' === $key && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_on_front' );
		}
		$post = $id ? get_post( $id ) : null;
		return $post && 'page' === $post->post_type && 'trash' !== $post->post_status ? (int) $post->ID : 0;
	}

	/**
	 * WordPress' default privacy policy draft, never edited.
	 *
	 * @param int $page_id Page ID.
	 */
	private static function is_untouched_privacy_draft( int $page_id ): bool {
		$post = get_post( $page_id );
		return $post && 'draft' === $post->post_status && $post->post_modified_gmt === $post->post_date_gmt
			&& (int) get_option( 'wp_page_for_privacy_policy' ) === $page_id;
	}

	/**
	 * Store the main-language page IDs in the settings, set the static front page and the privacy page.
	 *
	 * @param array  $pages   Structure pages.
	 * @param array  $map     Page map.
	 * @param string $default Main language.
	 */
	private static function page_settings( array $pages, array $map, string $default ): void {
		foreach ( $pages as $key => $page ) {
			$id = $map[ $key ][ $default ] ?? 0;
			if ( ! $id ) {
				continue;
			}
			if ( $page['setting'] ) {
				$current = (int) pcc_get_setting( $page['setting'], 0 );
				if ( ! $current || ! get_post( $current ) ) {
					Settings::set( $page['setting'], $id );
				}
			}
		}
		if ( ! empty( $map['home'][ $default ] ) && ( 'page' !== get_option( 'show_on_front' ) || ! get_option( 'page_on_front' ) ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $map['home'][ $default ] );
		}
		if ( ! empty( $map['privacy'][ $default ] ) ) {
			update_option( 'wp_page_for_privacy_policy', $map['privacy'][ $default ] );
		}
	}

	/**
	 * Navigation menus per language and location. Existing menus (same name) are left as they are.
	 *
	 * @param array $menus Structure menus: location => page keys.
	 * @param array $texts Texts by language.
	 * @param array $pages Page map.
	 * @return array location => lang => menu ID.
	 */
	private static function import_menus( array $menus, array $texts, array $pages ): array {
		$default   = Multilingual::default_language();
		$assigned  = array();
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations = is_array( $locations ) ? $locations : array();
		foreach ( $menus as $location => $keys ) {
			foreach ( $texts as $lang => $text ) {
				$name = $text['menus'][ $location ] . ' (' . strtoupper( $lang ) . ')';
				$menu = wp_get_nav_menu_object( $name );
				if ( $menu ) {
					$menu_id = (int) $menu->term_id;
				} else {
					$menu_id = wp_create_nav_menu( $name );
					if ( is_wp_error( $menu_id ) ) {
						continue;
					}
					$position = 0;
					foreach ( $keys as $key ) {
						$page_id = $pages[ $key ][ $lang ] ?? 0;
						if ( ! $page_id ) {
							continue;
						}
						wp_update_nav_menu_item(
							$menu_id,
							0,
							array(
								'menu-item-title'     => $text['pages'][ $key ]['menu'],
								'menu-item-object'    => 'page',
								'menu-item-object-id' => $page_id,
								'menu-item-type'      => 'post_type',
								'menu-item-status'    => 'publish',
								'menu-item-position'  => ++$position,
							)
						);
					}
				}
				$assigned[ $location ][ $lang ] = (int) $menu_id;
				if ( $lang === $default && empty( $locations[ $location ] ) ) {
					$locations[ $location ] = (int) $menu_id;
				}
			}
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		if ( Multilingual::available() ) {
			Multilingual::assign_menus( $assigned );
		}
		return $assigned;
	}

	/**
	 * Tagline: specification slogan in French, translated in Languages > Translations.
	 *
	 * @param array $texts Texts by language.
	 */
	private static function import_tagline( array $texts ): void {
		$default = Multilingual::default_language();
		if ( empty( $texts[ $default ]['tagline'] ) ) {
			return;
		}
		$original = $texts[ $default ]['tagline'];
		if ( in_array( (string) get_option( 'blogdescription' ), self::DEFAULT_TAGLINES, true ) ) {
			update_option( 'blogdescription', $original );
		}
		if ( get_option( 'blogdescription' ) !== $original ) {
			return; // Changed by the administrator: their translations are theirs too.
		}
		foreach ( $texts as $lang => $text ) {
			if ( $lang !== $default && ! empty( $text['tagline'] ) ) {
				Multilingual::translate_string( $original, $lang, $text['tagline'] );
			}
		}
	}

	/**
	 * Set the language of a post: always for a post created by the import (Polylang gives new posts the
	 * admin language), only when it has none for an existing post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $lang    Language.
	 * @param bool   $force   Created by the import.
	 */
	private static function set_language( int $post_id, string $lang, bool $force ): void {
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_get_post_language' ) && ( $force || ! pll_get_post_language( $post_id ) ) ) {
			pll_set_post_language( $post_id, $lang );
		}
	}

	/**
	 * Link translations together.
	 *
	 * @param array<string, int> $translations lang => post ID.
	 */
	private static function link( array $translations ): void {
		if ( count( $translations ) > 1 && function_exists( 'pll_save_post_translations' ) ) {
			pll_save_post_translations( $translations );
		}
	}

	/**
	 * Fill the SEO title and description (The SEO Framework) when they are empty.
	 *
	 * @param int    $post_id     Post ID.
	 * @param string $title       Title.
	 * @param string $description Meta description.
	 */
	private static function fill_seo( int $post_id, string $title, string $description ): void {
		if ( '' === (string) get_post_meta( $post_id, self::SEO_TITLE, true ) ) {
			update_post_meta( $post_id, self::SEO_TITLE, $title );
		}
		if ( '' === (string) get_post_meta( $post_id, self::SEO_DESCRIPTION, true ) ) {
			update_post_meta( $post_id, self::SEO_DESCRIPTION, $description );
		}
	}
}
