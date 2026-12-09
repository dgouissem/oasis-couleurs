<?php
/**
 * Public display: listing shortcodes, details added to single services / products / projects.
 * Markup only; the visual design comes from the Oasis Couleurs child theme.
 *
 * @package PrintingCompanyCore
 */

namespace PrintingCompanyCore;

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
final class Frontend {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'single_content' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, 'archive_order' ) );
		add_shortcode( 'pcc_services', array( __CLASS__, 'services_shortcode' ) );
		add_shortcode( 'pcc_products', array( __CLASS__, 'products_shortcode' ) );
		add_shortcode( 'pcc_portfolio', array( __CLASS__, 'portfolio_shortcode' ) );
		add_shortcode( 'pcc_testimonials', array( __CLASS__, 'testimonials_shortcode' ) );
		add_shortcode( 'pcc_contact_info', array( __CLASS__, 'contact_info_shortcode' ) );
		add_shortcode( 'pcc_social_links', array( __CLASS__, 'social_links_shortcode' ) );
	}

	/**
	 * Register CSS/JS (enqueued only where used).
	 */
	public static function register_assets(): void {
		wp_register_style( 'pcc-frontend', PCC_URL . 'assets/css/frontend.css', array(), PCC_VERSION );
		wp_register_script( 'pcc-frontend', PCC_URL . 'assets/js/frontend.js', array(), PCC_VERSION, array( 'strategy' => 'defer' ) );
		wp_localize_script(
			'pcc-frontend',
			'pccFront',
			array(
				/* translators: %d: maximum number of files. */
				'tooMany'  => __( 'You can attach at most %d files.', 'printing-company-core' ),
				/* translators: %s: file name. */
				'tooLarge' => __( '%s is too large.', 'printing-company-core' ),
				/* translators: %d: number of projects shown. */
				'shown'    => __( '%d project(s) shown.', 'printing-company-core' ),
			)
		);
		if ( is_singular( array( Post_Types::SERVICE, Post_Types::PRODUCT, Post_Types::PORTFOLIO ) ) || is_post_type_archive( Post_Types::public_types() ) || is_tax( array( Post_Types::PRODUCT_CAT, Post_Types::PORTFOLIO_CAT ) ) ) {
			wp_enqueue_style( 'pcc-frontend' );
		}
	}

	/**
	 * Order services/products/projects by their "Order" attribute on archives.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function archive_order( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_post_type_archive( Post_Types::public_types() ) || $query->is_tax( array( Post_Types::PRODUCT_CAT, Post_Types::PORTFOLIO_CAT ) ) ) {
			$query->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
			$query->set( 'posts_per_page', 24 );
		}
	}

	/**
	 * Notice shown on demonstration projects (required by the specification).
	 */
	public static function demo_project_notice(): string {
		return '<p class="pcc-demo-notice">' . esc_html__( 'Presentation example – demonstration project', 'printing-company-core' ) . '</p>';
	}

	/**
	 * Notice shown on demonstration testimonials.
	 */
	public static function demo_testimonial_notice(): string {
		return '<p class="pcc-demo-notice">' . esc_html__( 'Example testimonial – to be replaced with an authentic client review.', 'printing-company-core' ) . '</p>';
	}

	/**
	 * Append details, gallery and call to action to single services, products and projects.
	 *
	 * @param string $content Content.
	 */
	public static function single_content( string $content ): string {
		if ( ! is_singular( array( Post_Types::SERVICE, Post_Types::PRODUCT, Post_Types::PORTFOLIO ) ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post ) {
			return $content;
		}
		$before = '';
		$after  = '';

		if ( Post_Types::PORTFOLIO === $post->post_type ) {
			if ( pcc_is_demo( $post ) ) {
				$before .= self::demo_project_notice();
			}
			if ( '' === trim( wp_strip_all_tags( $content ) ) && has_excerpt( $post ) ) {
				$before .= '<p class="pcc-lead">' . esc_html( get_the_excerpt( $post ) ) . '</p>';
			}
			$client = (string) get_post_meta( $post->ID, '_pcc_client', true );
			$terms  = get_the_terms( $post, Post_Types::PORTFOLIO_CAT );
			$meta   = array();
			if ( $terms && ! is_wp_error( $terms ) ) {
				$meta[ __( 'Category', 'printing-company-core' ) ] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
			}
			if ( ! pcc_is_placeholder( $client ) ) {
				$meta[ __( 'Client', 'printing-company-core' ) ] = $client;
			}
			$after .= self::definition_list( $meta );
			$after .= self::gallery( $post->ID );
			$after .= self::cta( array( 'pcc_service' => (int) get_post_meta( $post->ID, '_pcc_related_service', true ) ) );
			return $before . $content . $after;
		}

		// Services and products.
		if ( has_excerpt( $post ) ) {
			$before .= '<p class="pcc-lead">' . esc_html( get_the_excerpt( $post ) ) . '</p>';
		}
		$meta = array( __( 'Price', 'printing-company-core' ) => pcc_price_label( $post ) );
		if ( Post_Types::SERVICE === $post->post_type ) {
			$lead = (string) get_post_meta( $post->ID, '_pcc_lead_time', true );
			if ( ! pcc_is_placeholder( $lead ) ) {
				$meta[ __( 'Indicative lead time', 'printing-company-core' ) ] = $lead;
			}
		} else {
			$terms = get_the_terms( $post, Post_Types::PRODUCT_CAT );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$meta[ __( 'Category', 'printing-company-core' ) ] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
			}
		}
		$after .= '<div class="pcc-details">';
		$after .= self::lines_block( __( 'Features', 'printing-company-core' ), (string) get_post_meta( $post->ID, '_pcc_features', true ) );
		$after .= self::lines_block( Post_Types::PRODUCT === $post->post_type ? __( 'Customisable options', 'printing-company-core' ) : __( 'Available options', 'printing-company-core' ), (string) get_post_meta( $post->ID, '_pcc_options', true ) );
		$after .= self::definition_list( $meta );
		$after .= '</div>';
		$after .= self::gallery( $post->ID );
		$args   = Post_Types::PRODUCT === $post->post_type ? array( 'pcc_product' => $post->ID ) : array( 'pcc_service' => $post->ID );
		$after .= self::cta( $args );

		return $before . $content . $after;
	}

	/**
	 * "Request a quote" button.
	 *
	 * @param array $args Prefill args.
	 */
	public static function cta( array $args = array() ): string {
		$args = array_filter( $args );
		return '<p class="pcc-cta"><a class="pcc-button" href="' . esc_url( pcc_quote_url( $args ) ) . '">' . esc_html__( 'Request a Quote', 'printing-company-core' ) . '</a></p>';
	}

	/**
	 * Titled list from a "one per line" field.
	 *
	 * @param string $title Title.
	 * @param string $raw   Raw lines.
	 */
	private static function lines_block( string $title, string $raw ): string {
		$items = pcc_parse_lines( $raw );
		if ( ! $items ) {
			return '';
		}
		$html = '<section class="pcc-block"><h2 class="pcc-block__title">' . esc_html( $title ) . '</h2><ul class="pcc-list">';
		foreach ( $items as $item ) {
			$html .= '<li>' . esc_html( $item['label'] ) . ( '' !== $item['value'] ? ' : <span class="pcc-list__value">' . esc_html( $item['value'] ) . '</span>' : '' ) . '</li>';
		}
		return $html . '</ul></section>';
	}

	/**
	 * Key/value list.
	 *
	 * @param array<string, string> $items Items.
	 */
	private static function definition_list( array $items ): string {
		if ( ! $items ) {
			return '';
		}
		$html = '<dl class="pcc-meta">';
		foreach ( $items as $label => $value ) {
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		return $html . '</dl>';
	}

	/**
	 * Image gallery.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function gallery( int $post_id ): string {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, '_pcc_gallery', true ) ) ) );
		if ( ! $ids ) {
			return '';
		}
		$html = '<section class="pcc-block"><h2 class="pcc-block__title">' . esc_html__( 'Gallery', 'printing-company-core' ) . '</h2><ul class="pcc-gallery">';
		foreach ( $ids as $id ) {
			$full = wp_get_attachment_image_url( $id, 'full' );
			if ( ! $full ) {
				continue;
			}
			$html .= '<li><a href="' . esc_url( $full ) . '">' . wp_get_attachment_image( $id, 'medium_large', false, array( 'loading' => 'lazy' ) ) . '</a></li>';
		}
		return $html . '</ul></section>';
	}

	/**
	 * Card grid for a list of posts.
	 *
	 * @param \WP_Post[] $posts   Posts.
	 * @param string     $variant CSS variant.
	 * @param bool       $cta     Add a quote button to each card.
	 */
	private static function cards( array $posts, string $variant, bool $cta = false ): string {
		if ( ! $posts ) {
			return '';
		}
		$html = '<ul class="pcc-cards pcc-cards--' . esc_attr( $variant ) . '">';
		foreach ( $posts as $post ) {
			$terms = Post_Types::PORTFOLIO === $post->post_type ? get_the_terms( $post, Post_Types::PORTFOLIO_CAT ) : false;
			$slugs = $terms && ! is_wp_error( $terms ) ? implode( ' ', wp_list_pluck( $terms, 'slug' ) ) : '';
			$html .= '<li class="pcc-card" data-categories="' . esc_attr( $slugs ) . '">';
			$html .= '<a class="pcc-card__media" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">';
			$html .= has_post_thumbnail( $post ) ? get_the_post_thumbnail(
				$post,
				'medium_large',
				array(
					'loading' => 'lazy',
					'alt'     => '',
				)
			) : '<span class="pcc-card__placeholder"></span>';
			$html .= '</a><div class="pcc-card__body">';
			$html .= '<h3 class="pcc-card__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
			if ( Post_Types::PORTFOLIO === $post->post_type && pcc_is_demo( $post ) ) {
				$html .= self::demo_project_notice();
			}
			if ( has_excerpt( $post ) ) {
				$html .= '<p class="pcc-card__excerpt">' . esc_html( get_the_excerpt( $post ) ) . '</p>';
			}
			if ( Post_Types::PRODUCT === $post->post_type ) {
				$html .= '<p class="pcc-card__price">' . esc_html( pcc_price_label( $post ) ) . '</p>';
			}
			if ( $cta ) {
				$args  = Post_Types::PRODUCT === $post->post_type ? array( 'pcc_product' => $post->ID ) : array( 'pcc_service' => $post->ID );
				$html .= '<p class="pcc-card__actions"><a class="pcc-link" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'Learn more', 'printing-company-core' ) . '<span class="screen-reader-text"> : ' . esc_html( get_the_title( $post ) ) . '</span></a> <a class="pcc-button pcc-button--small" href="' . esc_url( pcc_quote_url( $args ) ) . '">' . esc_html__( 'Request a Quote', 'printing-company-core' ) . '<span class="screen-reader-text"> : ' . esc_html( get_the_title( $post ) ) . '</span></a></p>';
			}
			$html .= '</div></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Query helper (Polylang keeps the current language, demo filter applies).
	 *
	 * @param string $type   Post type.
	 * @param int    $number Number.
	 * @param array  $extra  Extra args.
	 * @return \WP_Post[]
	 */
	private static function query( string $type, int $number, array $extra = array() ): array {
		return get_posts(
			array_merge(
				array(
					'post_type'        => $type,
					'posts_per_page'   => $number > 0 ? $number : 100,
					'orderby'          => array(
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					),
					'suppress_filters' => false,
				),
				$extra
			)
		);
	}

	/**
	 * [pcc_services number="8"].
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function services_shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'number' => 8 ), $atts, 'pcc_services' );
		wp_enqueue_style( 'pcc-frontend' );
		return self::cards( self::query( Post_Types::SERVICE, (int) $atts['number'] ), 'services', true );
	}

	/**
	 * [pcc_products category="slug" number="12"].
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function products_shortcode( $atts ): string {
		$atts  = shortcode_atts(
			array(
				'number'   => 12,
				'category' => '',
			),
			$atts,
			'pcc_products'
		);
		$extra = array();
		if ( $atts['category'] ) {
			$extra['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Post_Types::PRODUCT_CAT,
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_title', explode( ',', (string) $atts['category'] ) ),
				),
			);
		}
		wp_enqueue_style( 'pcc-frontend' );
		return self::cards( self::query( Post_Types::PRODUCT, (int) $atts['number'], $extra ), 'products', true );
	}

	/**
	 * [pcc_portfolio number="6" filter="yes" more="yes"]: grid with accessible category filter buttons.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function portfolio_shortcode( $atts ): string {
		$atts  = shortcode_atts(
			array(
				'number' => 12,
				'filter' => 'yes',
				'more'   => 'yes',
			),
			$atts,
			'pcc_portfolio'
		);
		$posts = self::query( Post_Types::PORTFOLIO, (int) $atts['number'] );
		if ( ! $posts ) {
			return '';
		}
		wp_enqueue_style( 'pcc-frontend' );
		$html = '<div class="pcc-portfolio">';
		if ( 'yes' === $atts['filter'] ) {
			wp_enqueue_script( 'pcc-frontend' );
			$used = array();
			foreach ( $posts as $post ) {
				$terms = get_the_terms( $post, Post_Types::PORTFOLIO_CAT );
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$used[ $term->slug ] = $term;
					}
				}
			}
			if ( count( $used ) > 1 ) {
				$html .= '<div class="pcc-filter" role="group" aria-label="' . esc_attr__( 'Filter projects by category', 'printing-company-core' ) . '">';
				$html .= '<button type="button" class="pcc-filter__button" data-filter="" aria-pressed="true">' . esc_html__( 'All', 'printing-company-core' ) . '</button>';
				foreach ( $used as $term ) {
					$html .= '<a class="pcc-filter__button" data-filter="' . esc_attr( $term->slug ) . '" href="' . esc_url( (string) get_term_link( $term ) ) . '" aria-pressed="false">' . esc_html( $term->name ) . '</a>';
				}
				$html .= '</div><p class="screen-reader-text pcc-filter__status" aria-live="polite"></p>';
			}
		}
		$html .= self::cards( $posts, 'portfolio' );
		if ( 'no' !== $atts['more'] ) {
			$html .= '<p class="pcc-portfolio__more"><a class="pcc-button pcc-button--outline" href="' . esc_url( pcc_page_url( 'portfolio' ) ) . '">' . esc_html__( 'View All Projects', 'printing-company-core' ) . '</a></p>';
		}
		return $html . '</div>';
	}

	/**
	 * [pcc_testimonials number="3"]: only testimonials with publication consent.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function testimonials_shortcode( $atts ): string {
		$atts  = shortcode_atts( array( 'number' => 3 ), $atts, 'pcc_testimonials' );
		$posts = self::query(
			Post_Types::TESTIMONIAL,
			(int) $atts['number'],
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_pcc_consent',
						'value' => '1',
					),
				),
			)
		);
		if ( ! $posts ) {
			return '';
		}
		wp_enqueue_style( 'pcc-frontend' );
		$html = '<ul class="pcc-testimonials">';
		foreach ( $posts as $post ) {
			$company = (string) get_post_meta( $post->ID, '_pcc_company', true );
			$rating  = (int) get_post_meta( $post->ID, '_pcc_rating', true );
			$date    = (string) get_post_meta( $post->ID, '_pcc_date', true );
			$html   .= '<li class="pcc-testimonial' . ( pcc_is_demo( $post ) ? ' pcc-testimonial--demo' : '' ) . '"><figure>';
			if ( pcc_is_demo( $post ) ) {
				$html .= self::demo_testimonial_notice();
			}
			if ( $rating ) {
				/* translators: %d: rating out of 5. */
				$html .= '<p class="pcc-rating" aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'printing-company-core' ), $rating ) ) . '">' . str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) . '</p>';
			}
			$html .= '<blockquote class="pcc-testimonial__text">' . wp_kses_post( wpautop( $post->post_content ) ) . '</blockquote><figcaption class="pcc-testimonial__author">';
			if ( has_post_thumbnail( $post ) ) {
				$html .= get_the_post_thumbnail(
					$post,
					'thumbnail',
					array(
						'class' => 'pcc-testimonial__photo',
						'alt'   => '',
					)
				);
			}
			$html .= '<span class="pcc-testimonial__name">' . esc_html( get_the_title( $post ) ) . '</span>';
			if ( ! pcc_is_placeholder( $company ) ) {
				$html .= '<span class="pcc-testimonial__company">' . esc_html( $company ) . '</span>';
			}
			if ( $date ) {
				$html .= '<time class="pcc-testimonial__date" datetime="' . esc_attr( $date ) . '">' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ) . '</time>';
			}
			$html .= '</figcaption></figure></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * [pcc_contact_info]: completed contact details only.
	 */
	public static function contact_info_shortcode(): string {
		$details = pcc_contact_details();
		if ( ! $details ) {
			return '';
		}
		wp_enqueue_style( 'pcc-frontend' );
		$html = '<dl class="pcc-contact">';
		foreach ( $details as $key => $item ) {
			$value = $item['url']
				? '<a href="' . esc_url( $item['url'] ) . '"' . ( 'phone' === $key ? ' dir="ltr"' : '' ) . '>' . esc_html( $item['value'] ) . '</a>'
				: nl2br( esc_html( $item['value'] ) );
			$html .= '<div class="pcc-contact__item pcc-contact__item--' . esc_attr( $key ) . '"><dt>' . esc_html( $item['label'] ) . '</dt><dd>' . $value . '</dd></div>';
		}
		return $html . '</dl>';
	}

	/**
	 * [pcc_social_links]: completed social links only.
	 */
	public static function social_links_shortcode(): string {
		$links = pcc_social_links();
		if ( ! $links ) {
			return '';
		}
		$html = '<ul class="pcc-social">';
		foreach ( $links as $key => $link ) {
			$html .= '<li class="pcc-social__item pcc-social__item--' . esc_attr( $key ) . '"><a href="' . esc_url( $link['url'] ) . '" rel="noopener me" target="_blank">' . esc_html( $link['label'] ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'printing-company-core' ) . '</span></a></li>';
		}
		return $html . '</ul>';
	}
}
