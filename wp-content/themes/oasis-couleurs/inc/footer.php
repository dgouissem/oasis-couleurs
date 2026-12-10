<?php
/**
 * Footer: brand + slogan, links menu, contact details, social networks, legal menu, dynamic copyright.
 * Contact details and social links come from the printing-company-core settings and are only
 * displayed once they have been filled in (placeholders are never shown). Slogan, contact,
 * social links and copyright line follow the style chosen in Oasis Couleurs > Site appearance.
 *
 * @package OasisCouleurs
 */

defined( 'ABSPATH' ) || exit;

/**
 * Footer columns, before GeneratePress' footer widgets and copyright bar.
 */
add_action(
	'generate_footer',
	static function () {
		$slogan  = oasis_couleurs_setting( 'footer_slogan', true ) ? get_bloginfo( 'description' ) : '';
		$contact = function_exists( 'pcc_contact_details' ) && oasis_couleurs_setting( 'footer_contact', true ) ? pcc_contact_details() : array();
		$social  = function_exists( 'pcc_social_links' ) && oasis_couleurs_setting( 'footer_social', true ) ? pcc_social_links() : array();
		?>
		<div class="oc-footer">
			<div class="oc-footer__inner grid-container">
				<div class="oc-footer__brand">
					<p class="oc-footer__name"><?php echo oasis_couleurs_logo_mark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php bloginfo( 'name' ); ?></p>
					<?php if ( $slogan ) : ?>
						<p class="oc-footer__slogan"><?php echo esc_html( $slogan ); ?></p>
					<?php endif; ?>
					<?php if ( $social ) : ?>
						<ul class="oc-footer__social">
							<?php foreach ( $social as $key => $link ) : ?>
								<li><a class="oc-social oc-social--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener me"><?php echo esc_html( $link['label'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'oasis-couleurs' ); ?></span></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<nav class="oc-footer__links" aria-label="<?php esc_attr_e( 'Footer links', 'oasis-couleurs' ); ?>">
						<p class="oc-footer__title"><?php esc_html_e( 'Links', 'oasis-couleurs' ); ?></p>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'depth'          => 1,
							)
						);
						?>
					</nav>
				<?php endif; ?>

				<?php if ( $contact ) : ?>
					<div class="oc-footer__contact">
						<p class="oc-footer__title"><?php esc_html_e( 'Contact', 'oasis-couleurs' ); ?></p>
						<ul>
							<?php foreach ( $contact as $key => $item ) : ?>
								<li class="oc-footer__contact-<?php echo esc_attr( $key ); ?>">
									<span class="screen-reader-text"><?php echo esc_html( $item['label'] ); ?> : </span>
									<?php if ( $item['url'] ) : ?>
										<a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo 'phone' === $key ? ' dir="ltr"' : ''; ?>><?php echo esc_html( $item['value'] ); ?></a>
									<?php else : ?>
										<?php echo nl2br( esc_html( $item['value'] ) ); ?>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( has_nav_menu( 'legal' ) ) : ?>
				<nav class="oc-footer__legal grid-container" aria-label="<?php esc_attr_e( 'Legal information', 'oasis-couleurs' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'legal',
							'container'      => false,
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	},
	4
);

/**
 * Dynamic copyright: "© {year} Oasis Couleurs. All rights reserved." (translated), or the
 * line set in the current style, where {year} and {site} are replaced.
 */
add_filter(
	'generate_copyright',
	static function () {
		$custom = oasis_couleurs_text( 'footer_copyright', '' );
		if ( '' !== $custom ) {
			return esc_html(
				strtr(
					$custom,
					array(
						'{year}' => wp_date( 'Y' ),
						'{site}' => get_bloginfo( 'name' ),
					)
				)
			);
		}
		return esc_html(
			sprintf(
				/* translators: 1: current year, 2: site name. */
				__( '© %1$s %2$s. All rights reserved.', 'oasis-couleurs' ),
				wp_date( 'Y' ),
				get_bloginfo( 'name' )
			)
		);
	}
);
