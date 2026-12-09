<?php
/**
 * Initial (French) content from the specification ("cahier des charges", sections 6.3 to 6.6).
 *
 * - Services: initial content, ready to publish (not flagged as demo).
 * - Products, portfolio projects, testimonials: demonstration content ("demo" => true).
 * - Prices are never set: products and services show "Price on request".
 * - Values in [brackets] are placeholders: kept in the administration, never shown publicly.
 * English and Arabic translations are added in step 3 (Polylang).
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

$pcc_p = static fn( string ...$paragraphs ): string => implode(
	"\n\n",
	array_map( static fn( $text ) => "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->", $paragraphs )
);

$pcc_service = static fn( int $order, string $title, string $excerpt, string $content, array $options, array $features = array() ): array => array(
	'type'    => 'services',
	'order'   => $order,
	'title'   => $title,
	'excerpt' => $excerpt,
	'content' => $content,
	'meta'    => array(
		'_pcc_options'   => implode( "\n", $options ),
		'_pcc_features'  => implode( "\n", $features ),
		'_pcc_lead_time' => '[Délai à confirmer]',
	),
);

$pcc_product = static fn( int $order, string $title, string $excerpt, string $category, string $service, array $options ): array => array(
	'type'    => 'products',
	'order'   => $order,
	'title'   => $title,
	'excerpt' => $excerpt,
	'content' => '',
	'demo'    => true,
	'service' => $service,
	'terms'   => array( 'pcc_product_cat' => array( $category ) ),
	'meta'    => array( '_pcc_options' => implode( "\n", $options ) ),
);

$pcc_project = static fn( int $order, string $title, string $category, string $description ): array => array(
	'type'    => 'portfolio',
	'order'   => $order,
	'title'   => $title,
	'excerpt' => $description,
	'content' => '',
	'demo'    => true,
	'terms'   => array( 'pcc_portfolio_cat' => array( $category ) ),
);

return array(
	'terms' => array(
		'pcc_portfolio_cat' => array(
			'identite-visuelle'          => 'Identité visuelle',
			'creation-de-logo'           => 'Création de logo',
			'supports-imprimes'          => 'Supports imprimés',
			'flyers-et-affiches'         => 'Flyers et affiches',
			'packaging'                  => 'Packaging',
			'print-on-demand'            => 'Print on Demand',
			'communication-publicitaire' => 'Communication publicitaire',
		),
		'pcc_product_cat'   => array(
			'supports-imprimes'   => 'Supports imprimés',
			'textile-accessoires' => 'Textile et accessoires',
			'stickers'            => 'Stickers',
			'packaging'           => 'Packaging',
		),
	),
	'posts' => array(
		// Services (initial content).
		'service-logo'          => $pcc_service(
			1,
			'Création de logo',
			'Donnez une identité forte à votre activité grâce à un logo conçu pour refléter votre univers et vos valeurs.',
			$pcc_p( 'Nous vous accompagnons dans la conception d\'un logo adapté à votre positionnement, à votre public et à vos supports de communication.' ),
			array( 'Type de création', 'Formats livrables : [Format à confirmer]', 'Nombre de propositions : [À confirmer]', 'Déclinaisons éventuelles' )
		),
		'service-identite'      => $pcc_service(
			2,
			'Identité visuelle',
			'Construisez une image cohérente grâce à un univers graphique harmonieux : couleurs, typographies, éléments visuels et déclinaisons de votre identité.',
			$pcc_p( 'Construisez une image cohérente grâce à un univers graphique harmonieux : couleurs, typographies, éléments visuels et déclinaisons de votre identité.' ),
			array( 'Palette de couleurs', 'Sélection typographique', 'Charte graphique', 'Déclinaisons sur supports', 'Guide d\'utilisation' )
		),
		'service-flyers'        => $pcc_service(
			3,
			'Flyers et dépliants',
			'Présentez vos produits, vos services ou vos événements avec des supports imprimés conçus pour transmettre votre message efficacement.',
			$pcc_p( 'Présentez vos produits, vos services ou vos événements avec des supports imprimés conçus pour transmettre votre message efficacement.' ),
			array( 'Formats : A6, A5, A4 ou autres', 'Impression : recto ou recto verso', 'Papier', 'Grammage', 'Finition', 'Quantité' )
		),
		'service-cartes'        => $pcc_service(
			4,
			'Cartes de visite',
			'Faites bonne impression dès le premier contact avec des cartes de visite personnalisées à votre image.',
			$pcc_p( 'Faites bonne impression dès le premier contact avec des cartes de visite personnalisées à votre image.' ),
			array( 'Format', 'Type de papier', 'Impression', 'Finition', 'Quantité' )
		),
		'service-affiches'      => $pcc_service(
			5,
			'Affiches et posters',
			'Mettez vos messages en valeur avec des affiches adaptées à vos campagnes, événements et espaces de communication.',
			$pcc_p( 'Mettez vos messages en valeur avec des affiches adaptées à vos campagnes, événements et espaces de communication.' ),
			array( 'Formats : A3, A2, A1 ou autres', 'Support', 'Finition', 'Quantité' )
		),
		'service-packaging'     => $pcc_service(
			6,
			'Packaging personnalisé',
			'Valorisez vos produits grâce à des emballages et supports de présentation personnalisés qui prolongent l\'identité de votre marque.',
			$pcc_p( 'Valorisez vos produits grâce à des emballages et supports de présentation personnalisés qui prolongent l\'identité de votre marque.' ),
			array( 'Type d\'emballage', 'Dimensions', 'Matière', 'Impression', 'Quantité' )
		),
		'service-pod'           => $pcc_service(
			7,
			'Impression à la demande',
			'Transformez vos visuels en produits personnalisés grâce à des solutions d\'impression adaptées à vos projets.',
			$pcc_p( 'Transformez vos visuels en produits personnalisés grâce à des solutions d\'impression adaptées à vos projets.' ),
			array(),
			// Examples "to be confirmed" in the specification: hidden until the company confirms them.
			array( '[T-shirts personnalisés – à confirmer]', '[Tote bags – à confirmer]', '[Mugs – à confirmer]', '[Objets promotionnels – à confirmer]', '[Accessoires personnalisés – à confirmer]' )
		),
		'service-communication' => $pcc_service(
			8,
			'Supports de communication',
			'Développez votre visibilité avec des supports imprimés et graphiques conçus pour présenter votre activité et renforcer votre image.',
			$pcc_p( 'Développez votre visibilité avec des supports imprimés et graphiques conçus pour présenter votre activité et renforcer votre image.' ),
			array(),
			array( 'Brochures', 'Dépliants', 'Bannières', 'Autocollants', 'Supports événementiels', 'Documents commerciaux' )
		),

		// Products (demonstration).
		'product-carte'         => $pcc_product( 1, 'Carte de visite personnalisée', 'Un support professionnel pour présenter votre activité.', 'supports-imprimes', 'service-cartes', array( 'Format', 'Papier', 'Finition', 'Quantité' ) ),
		'product-flyer'         => $pcc_product( 2, 'Flyer publicitaire', 'Un support pratique pour promouvoir vos offres et événements.', 'supports-imprimes', 'service-flyers', array( 'Format', 'Grammage', 'Recto/verso' ) ),
		'product-affiche'       => $pcc_product( 3, 'Affiche personnalisée', 'Une création visuelle pour vos campagnes et événements.', 'supports-imprimes', 'service-affiches', array( 'Dimensions', 'Papier', 'Finition' ) ),
		'product-brochure'      => $pcc_product( 4, 'Brochure professionnelle', 'Un document pour présenter vos services et votre entreprise.', 'supports-imprimes', 'service-communication', array( 'Nombre de pages', 'Format', 'Reliure' ) ),
		'product-tshirt'        => $pcc_product( 5, 'T-shirt personnalisé', 'Un textile personnalisé avec votre visuel ou votre logo.', 'textile-accessoires', 'service-pod', array( 'Tailles', 'Couleurs', 'Textile', 'Impression' ) ),
		'product-totebag'       => $pcc_product( 6, 'Tote bag personnalisé', 'Un sac réutilisable avec une identité graphique personnalisée.', 'textile-accessoires', 'service-pod', array( 'Dimensions', 'Matière', 'Couleur' ) ),
		'product-sticker'       => $pcc_product( 7, 'Sticker personnalisé', 'Des autocollants adaptés à votre marque ou vos produits.', 'stickers', 'service-communication', array( 'Dimensions', 'Forme', 'Finition' ) ),
		'product-packaging'     => $pcc_product( 8, 'Packaging personnalisé', 'Un emballage conçu pour mettre vos produits en valeur.', 'packaging', 'service-packaging', array( 'Type', 'Dimensions', 'Matière' ) ),

		// Portfolio (demonstration: always labelled publicly).
		'project-boutique'      => $pcc_project( 1, 'Identité visuelle d\'une boutique', 'identite-visuelle', 'Exemple de création d\'une identité graphique pour une boutique : conception du logo, choix des couleurs et déclinaison sur des supports de communication.' ),
		'project-campagne'      => $pcc_project( 2, 'Campagne promotionnelle', 'supports-imprimes', 'Exemple de conception d\'un flyer promotionnel et d\'une affiche destinés à présenter une offre commerciale.' ),
		'project-packaging'     => $pcc_project( 3, 'Packaging produit', 'packaging', 'Exemple de présentation d\'un emballage personnalisé avec une identité visuelle cohérente et une mise en page adaptée au produit.' ),
		'project-textile'       => $pcc_project( 4, 'Textile personnalisé', 'print-on-demand', 'Exemple de déclinaison d\'un visuel graphique sur un textile personnalisé.' ),

		// Testimonials (demonstration: always labelled publicly, never presented as real reviews).
		'testimonial-1'         => array(
			'type'    => 'testimonials',
			'order'   => 1,
			'title'   => 'Client exemple',
			'content' => 'Exemple de témoignage – à remplacer par un avis client authentique.',
			'demo'    => true,
			'meta'    => array( '_pcc_consent' => '1' ),
		),
		'testimonial-2'         => array(
			'type'    => 'testimonials',
			'order'   => 2,
			'title'   => 'Cliente exemple',
			'content' => 'Exemple de témoignage – à remplacer par un avis client authentique.',
			'demo'    => true,
			'meta'    => array( '_pcc_consent' => '1' ),
		),
	),
);
