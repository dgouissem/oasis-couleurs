<?php
/**
 * Language-independent structure of the initial site content (specification sections 6, 7, 8 and 20).
 *
 * The texts themselves live in fr.php, en.php and ar.php, under the same keys.
 * - Services: initial content, ready to publish.
 * - Products, portfolio projects, testimonials: demonstration content ("demo" => true).
 * - Prices are never set. Values in [brackets] are placeholders, never shown publicly.
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

return array(
	// Polylang languages, in switcher order. French is the main language.
	'languages' => array(
		'fr' => array(
			'name'   => 'Français',
			'locale' => 'fr_FR',
			'rtl'    => false,
			'flag'   => 'fr',
		),
		'en' => array(
			'name'   => 'English',
			'locale' => 'en_GB',
			'rtl'    => false,
			'flag'   => 'gb',
		),
		'ar' => array(
			'name'   => 'العربية',
			'locale' => 'ar',
			'rtl'    => true,
			'flag'   => '',
		),
	),

	// Term keys are the French slugs used since step 2.
	'terms'     => array(
		'pcc_portfolio_cat' => array( 'identite-visuelle', 'creation-de-logo', 'supports-imprimes', 'flyers-et-affiches', 'packaging', 'print-on-demand', 'communication-publicitaire' ),
		'pcc_product_cat'   => array( 'supports-imprimes', 'textile-accessoires', 'stickers', 'packaging' ),
	),

	'posts'     => array(
		'service-logo'          => array(
			'type'  => 'services',
			'order' => 1,
		),
		'service-identite'      => array(
			'type'  => 'services',
			'order' => 2,
		),
		'service-flyers'        => array(
			'type'  => 'services',
			'order' => 3,
		),
		'service-cartes'        => array(
			'type'  => 'services',
			'order' => 4,
		),
		'service-affiches'      => array(
			'type'  => 'services',
			'order' => 5,
		),
		'service-packaging'     => array(
			'type'  => 'services',
			'order' => 6,
		),
		'service-pod'           => array(
			'type'  => 'services',
			'order' => 7,
		),
		'service-communication' => array(
			'type'  => 'services',
			'order' => 8,
		),

		'product-carte'         => array(
			'type'    => 'products',
			'order'   => 1,
			'demo'    => true,
			'service' => 'service-cartes',
			'terms'   => array( 'pcc_product_cat' => array( 'supports-imprimes' ) ),
		),
		'product-flyer'         => array(
			'type'    => 'products',
			'order'   => 2,
			'demo'    => true,
			'service' => 'service-flyers',
			'terms'   => array( 'pcc_product_cat' => array( 'supports-imprimes' ) ),
		),
		'product-affiche'       => array(
			'type'    => 'products',
			'order'   => 3,
			'demo'    => true,
			'service' => 'service-affiches',
			'terms'   => array( 'pcc_product_cat' => array( 'supports-imprimes' ) ),
		),
		'product-brochure'      => array(
			'type'    => 'products',
			'order'   => 4,
			'demo'    => true,
			'service' => 'service-communication',
			'terms'   => array( 'pcc_product_cat' => array( 'supports-imprimes' ) ),
		),
		'product-tshirt'        => array(
			'type'    => 'products',
			'order'   => 5,
			'demo'    => true,
			'service' => 'service-pod',
			'terms'   => array( 'pcc_product_cat' => array( 'textile-accessoires' ) ),
		),
		'product-totebag'       => array(
			'type'    => 'products',
			'order'   => 6,
			'demo'    => true,
			'service' => 'service-pod',
			'terms'   => array( 'pcc_product_cat' => array( 'textile-accessoires' ) ),
		),
		'product-sticker'       => array(
			'type'    => 'products',
			'order'   => 7,
			'demo'    => true,
			'service' => 'service-communication',
			'terms'   => array( 'pcc_product_cat' => array( 'stickers' ) ),
		),
		'product-packaging'     => array(
			'type'    => 'products',
			'order'   => 8,
			'demo'    => true,
			'service' => 'service-packaging',
			'terms'   => array( 'pcc_product_cat' => array( 'packaging' ) ),
		),

		'project-boutique'      => array(
			'type'    => 'portfolio',
			'order'   => 1,
			'demo'    => true,
			'service' => 'service-identite',
			'terms'   => array( 'pcc_portfolio_cat' => array( 'identite-visuelle' ) ),
		),
		'project-campagne'      => array(
			'type'    => 'portfolio',
			'order'   => 2,
			'demo'    => true,
			'service' => 'service-flyers',
			'terms'   => array( 'pcc_portfolio_cat' => array( 'supports-imprimes' ) ),
		),
		'project-packaging'     => array(
			'type'    => 'portfolio',
			'order'   => 3,
			'demo'    => true,
			'service' => 'service-packaging',
			'terms'   => array( 'pcc_portfolio_cat' => array( 'packaging' ) ),
		),
		'project-textile'       => array(
			'type'    => 'portfolio',
			'order'   => 4,
			'demo'    => true,
			'service' => 'service-pod',
			'terms'   => array( 'pcc_portfolio_cat' => array( 'print-on-demand' ) ),
		),

		'testimonial-1'         => array(
			'type'  => 'testimonials',
			'order' => 1,
			'demo'  => true,
			'meta'  => array( '_pcc_consent' => '1' ),
		),
		'testimonial-2'         => array(
			'type'  => 'testimonials',
			'order' => 2,
			'demo'  => true,
			'meta'  => array( '_pcc_consent' => '1' ),
		),
	),

	// Pages, in menu order. "setting" = plugin setting that stores the main-language page ID.
	'pages'     => array(
		'home'      => array( 'setting' => '' ),
		'about'     => array( 'setting' => 'about_page' ),
		'services'  => array( 'setting' => 'services_page' ),
		'products'  => array( 'setting' => 'products_page' ),
		'portfolio' => array( 'setting' => 'portfolio_page' ),
		'quote'     => array( 'setting' => 'quote_page' ),
		'contact'   => array( 'setting' => 'contact_page' ),
		'legal'     => array( 'setting' => 'legal_page' ),
		'privacy'   => array( 'setting' => '' ),
	),

	// Menus per theme location (GeneratePress "primary" + child theme "footer" and "legal").
	'menus'     => array(
		'primary' => array( 'home', 'about', 'services', 'products', 'portfolio', 'quote', 'contact' ),
		'footer'  => array( 'home', 'about', 'services', 'products', 'portfolio', 'quote', 'contact' ),
		'legal'   => array( 'legal', 'privacy' ),
	),
);
