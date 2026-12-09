<?php
/**
 * French content (main language): texts of the specification, sections 6, 7 and 20.A.
 * Same keys as en.php and ar.php. Values in [brackets] are placeholders, hidden on the public site.
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

$pcc_cta = array(
	'title'  => 'Vous avez un projet en tête ?',
	'text'   => 'Parlez-nous de vos idées. Nous vous aiderons à identifier les solutions graphiques et imprimées adaptées à votre projet.',
	'button' => 'Obtenir un devis',
);

return array(
	'tagline' => 'Donnez vie à vos idées, imprimez vos couleurs.',

	'terms'   => array(
		'pcc_portfolio_cat' => array(
			'identite-visuelle'          => array( 'Identité visuelle', 'identite-visuelle' ),
			'creation-de-logo'           => array( 'Création de logo', 'creation-de-logo' ),
			'supports-imprimes'          => array( 'Supports imprimés', 'supports-imprimes' ),
			'flyers-et-affiches'         => array( 'Flyers et affiches', 'flyers-et-affiches' ),
			'packaging'                  => array( 'Packaging', 'packaging' ),
			'print-on-demand'            => array( 'Print on Demand', 'print-on-demand' ),
			'communication-publicitaire' => array( 'Communication publicitaire', 'communication-publicitaire' ),
		),
		'pcc_product_cat'   => array(
			'supports-imprimes'   => array( 'Supports imprimés', 'supports-imprimes' ),
			'textile-accessoires' => array( 'Textile et accessoires', 'textile-accessoires' ),
			'stickers'            => array( 'Stickers', 'stickers' ),
			'packaging'           => array( 'Packaging', 'packaging' ),
		),
	),

	'posts'   => array(
		// Services (initial content).
		'service-logo'          => array(
			'title'     => 'Création de logo',
			'slug'      => 'creation-de-logo',
			'excerpt'   => 'Donnez une identité forte à votre activité grâce à un logo conçu pour refléter votre univers et vos valeurs.',
			'content'   => array( 'Nous vous accompagnons dans la conception d\'un logo adapté à votre positionnement, à votre public et à vos supports de communication.' ),
			'options'   => array( 'Type de création', 'Formats livrables : [Format à confirmer]', 'Nombre de propositions : [À confirmer]', 'Déclinaisons éventuelles' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Création de logo sur mesure', 'Création de logo par Oasis Couleurs : un logo pensé pour votre positionnement, votre public et vos supports de communication. Demandez votre devis.' ),
		),
		'service-identite'      => array(
			'title'     => 'Identité visuelle',
			'slug'      => 'identite-visuelle',
			'excerpt'   => 'Construisez une image cohérente grâce à un univers graphique harmonieux : couleurs, typographies, éléments visuels et déclinaisons de votre identité.',
			'content'   => array( 'Construisez une image cohérente grâce à un univers graphique harmonieux : couleurs, typographies, éléments visuels et déclinaisons de votre identité.' ),
			'options'   => array( 'Palette de couleurs', 'Sélection typographique', 'Charte graphique', 'Déclinaisons sur supports', 'Guide d\'utilisation' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Identité visuelle et charte graphique', 'Couleurs, typographies, charte graphique et déclinaisons : Oasis Couleurs construit une identité visuelle cohérente pour votre marque.' ),
		),
		'service-flyers'        => array(
			'title'     => 'Flyers et dépliants',
			'slug'      => 'flyers-et-depliants',
			'excerpt'   => 'Présentez vos produits, vos services ou vos événements avec des supports imprimés conçus pour transmettre votre message efficacement.',
			'content'   => array( 'Présentez vos produits, vos services ou vos événements avec des supports imprimés conçus pour transmettre votre message efficacement.' ),
			'options'   => array( 'Formats : A6, A5, A4 ou autres', 'Impression : recto ou recto verso', 'Papier', 'Grammage', 'Finition', 'Quantité' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Impression de flyers et dépliants', 'Flyers et dépliants personnalisés, du format A6 au A4, en recto ou recto verso, pour présenter vos produits, services et événements.' ),
		),
		'service-cartes'        => array(
			'title'     => 'Cartes de visite',
			'slug'      => 'cartes-de-visite',
			'excerpt'   => 'Faites bonne impression dès le premier contact avec des cartes de visite personnalisées à votre image.',
			'content'   => array( 'Faites bonne impression dès le premier contact avec des cartes de visite personnalisées à votre image.' ),
			'options'   => array( 'Format', 'Type de papier', 'Impression', 'Finition', 'Quantité' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Cartes de visite personnalisées', 'Cartes de visite personnalisées à votre image : format, papier, impression et finition au choix. Demandez votre devis à Oasis Couleurs.' ),
		),
		'service-affiches'      => array(
			'title'     => 'Affiches et posters',
			'slug'      => 'affiches-et-posters',
			'excerpt'   => 'Mettez vos messages en valeur avec des affiches adaptées à vos campagnes, événements et espaces de communication.',
			'content'   => array( 'Mettez vos messages en valeur avec des affiches adaptées à vos campagnes, événements et espaces de communication.' ),
			'options'   => array( 'Formats : A3, A2, A1 ou autres', 'Support', 'Finition', 'Quantité' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Impression d\'affiches et posters', 'Affiches et posters personnalisés, du A3 au A1, pour vos campagnes, vos événements et vos espaces de communication.' ),
		),
		'service-packaging'     => array(
			'title'     => 'Packaging personnalisé',
			'slug'      => 'packaging-personnalise',
			'excerpt'   => 'Valorisez vos produits grâce à des emballages et supports de présentation personnalisés qui prolongent l\'identité de votre marque.',
			'content'   => array( 'Valorisez vos produits grâce à des emballages et supports de présentation personnalisés qui prolongent l\'identité de votre marque.' ),
			'options'   => array( 'Type d\'emballage', 'Dimensions', 'Matière', 'Impression', 'Quantité' ),
			'features'  => array(),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Packaging personnalisé', 'Emballages et supports de présentation personnalisés qui prolongent l\'identité de votre marque. Type, dimensions et matière sur mesure.' ),
		),
		'service-pod'           => array(
			'title'     => 'Impression à la demande',
			'slug'      => 'impression-a-la-demande',
			'excerpt'   => 'Transformez vos visuels en produits personnalisés grâce à des solutions d\'impression adaptées à vos projets.',
			'content'   => array( 'Transformez vos visuels en produits personnalisés grâce à des solutions d\'impression adaptées à vos projets.' ),
			'options'   => array(),
			// Examples "to be confirmed" in the specification: hidden until the company confirms them.
			'features'  => array( '[T-shirts personnalisés – à confirmer]', '[Tote bags – à confirmer]', '[Mugs – à confirmer]', '[Objets promotionnels – à confirmer]', '[Accessoires personnalisés – à confirmer]' ),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Impression à la demande (Print on Demand)', 'Transformez vos visuels en produits personnalisés grâce à l\'impression à la demande d\'Oasis Couleurs.' ),
		),
		'service-communication' => array(
			'title'     => 'Supports de communication',
			'slug'      => 'supports-de-communication',
			'excerpt'   => 'Développez votre visibilité avec des supports imprimés et graphiques conçus pour présenter votre activité et renforcer votre image.',
			'content'   => array( 'Développez votre visibilité avec des supports imprimés et graphiques conçus pour présenter votre activité et renforcer votre image.' ),
			'options'   => array(),
			'features'  => array( 'Brochures', 'Dépliants', 'Bannières', 'Autocollants', 'Supports événementiels', 'Documents commerciaux' ),
			'lead_time' => '[Délai à confirmer]',
			'seo'       => array( 'Supports de communication imprimés', 'Brochures, dépliants, bannières, autocollants et supports événementiels pour présenter votre activité et renforcer votre image.' ),
		),

		// Products (demonstration).
		'product-carte'         => array(
			'title'   => 'Carte de visite personnalisée',
			'slug'    => 'carte-de-visite-personnalisee',
			'excerpt' => 'Un support professionnel pour présenter votre activité.',
			'options' => array( 'Format', 'Papier', 'Finition', 'Quantité' ),
			'seo'     => array( 'Carte de visite personnalisée', 'Carte de visite personnalisée : format, papier, finition et quantité au choix. Tarif sur devis.' ),
		),
		'product-flyer'         => array(
			'title'   => 'Flyer publicitaire',
			'slug'    => 'flyer-publicitaire',
			'excerpt' => 'Un support pratique pour promouvoir vos offres et événements.',
			'options' => array( 'Format', 'Grammage', 'Recto/verso' ),
			'seo'     => array( 'Flyer publicitaire personnalisé', 'Flyer publicitaire pour promouvoir vos offres et événements : format, grammage, recto ou recto verso. Tarif sur devis.' ),
		),
		'product-affiche'       => array(
			'title'   => 'Affiche personnalisée',
			'slug'    => 'affiche-personnalisee',
			'excerpt' => 'Une création visuelle pour vos campagnes et événements.',
			'options' => array( 'Dimensions', 'Papier', 'Finition' ),
			'seo'     => array( 'Affiche personnalisée', 'Affiche personnalisée pour vos campagnes et événements : dimensions, papier et finition au choix. Tarif sur devis.' ),
		),
		'product-brochure'      => array(
			'title'   => 'Brochure professionnelle',
			'slug'    => 'brochure-professionnelle',
			'excerpt' => 'Un document pour présenter vos services et votre entreprise.',
			'options' => array( 'Nombre de pages', 'Format', 'Reliure' ),
			'seo'     => array( 'Brochure professionnelle', 'Brochure professionnelle pour présenter vos services et votre entreprise : pages, format et reliure au choix. Tarif sur devis.' ),
		),
		'product-tshirt'        => array(
			'title'   => 'T-shirt personnalisé',
			'slug'    => 't-shirt-personnalise',
			'excerpt' => 'Un textile personnalisé avec votre visuel ou votre logo.',
			'options' => array( 'Tailles', 'Couleurs', 'Textile', 'Impression' ),
			'seo'     => array( 'T-shirt personnalisé', 'T-shirt personnalisé avec votre visuel ou votre logo : tailles, couleurs, textile et impression au choix. Tarif sur devis.' ),
		),
		'product-totebag'       => array(
			'title'   => 'Tote bag personnalisé',
			'slug'    => 'tote-bag-personnalise',
			'excerpt' => 'Un sac réutilisable avec une identité graphique personnalisée.',
			'options' => array( 'Dimensions', 'Matière', 'Couleur' ),
			'seo'     => array( 'Tote bag personnalisé', 'Tote bag réutilisable à votre identité graphique : dimensions, matière et couleur au choix. Tarif sur devis.' ),
		),
		'product-sticker'       => array(
			'title'   => 'Sticker personnalisé',
			'slug'    => 'sticker-personnalise',
			'excerpt' => 'Des autocollants adaptés à votre marque ou vos produits.',
			'options' => array( 'Dimensions', 'Forme', 'Finition' ),
			'seo'     => array( 'Stickers personnalisés', 'Stickers et autocollants adaptés à votre marque ou à vos produits : dimensions, forme et finition au choix. Tarif sur devis.' ),
		),
		'product-packaging'     => array(
			'title'   => 'Packaging personnalisé',
			'slug'    => 'packaging-personnalise',
			'excerpt' => 'Un emballage conçu pour mettre vos produits en valeur.',
			'options' => array( 'Type', 'Dimensions', 'Matière' ),
			'seo'     => array( 'Packaging produit personnalisé', 'Emballage personnalisé pour mettre vos produits en valeur : type, dimensions et matière au choix. Tarif sur devis.' ),
		),

		// Portfolio (demonstration: always labelled publicly).
		'project-boutique'      => array(
			'title'   => 'Identité visuelle d\'une boutique',
			'slug'    => 'identite-visuelle-boutique',
			'excerpt' => 'Exemple de création d\'une identité graphique pour une boutique : conception du logo, choix des couleurs et déclinaison sur des supports de communication.',
			'seo'     => array( 'Exemple : identité visuelle d\'une boutique', 'Projet de démonstration : identité graphique d\'une boutique, du logo aux couleurs et aux supports de communication.' ),
		),
		'project-campagne'      => array(
			'title'   => 'Campagne promotionnelle',
			'slug'    => 'campagne-promotionnelle',
			'excerpt' => 'Exemple de conception d\'un flyer promotionnel et d\'une affiche destinés à présenter une offre commerciale.',
			'seo'     => array( 'Exemple : campagne promotionnelle', 'Projet de démonstration : flyer promotionnel et affiche pour présenter une offre commerciale.' ),
		),
		'project-packaging'     => array(
			'title'   => 'Packaging produit',
			'slug'    => 'packaging-produit',
			'excerpt' => 'Exemple de présentation d\'un emballage personnalisé avec une identité visuelle cohérente et une mise en page adaptée au produit.',
			'seo'     => array( 'Exemple : packaging produit', 'Projet de démonstration : emballage personnalisé avec une identité visuelle cohérente et une mise en page adaptée au produit.' ),
		),
		'project-textile'       => array(
			'title'   => 'Textile personnalisé',
			'slug'    => 'textile-personnalise',
			'excerpt' => 'Exemple de déclinaison d\'un visuel graphique sur un textile personnalisé.',
			'seo'     => array( 'Exemple : textile personnalisé', 'Projet de démonstration : déclinaison d\'un visuel graphique sur un textile personnalisé.' ),
		),

		// Testimonials (demonstration: always labelled publicly, never presented as real reviews).
		'testimonial-1'         => array(
			'title'   => 'Client exemple',
			'content' => 'Exemple de témoignage – à remplacer par un avis client authentique.',
		),
		'testimonial-2'         => array(
			'title'   => 'Cliente exemple',
			'content' => 'Exemple de témoignage – à remplacer par un avis client authentique.',
		),
	),

	'pages'   => array(
		'home'      => array(
			'title'     => 'Accueil',
			'slug'      => 'accueil',
			'menu'      => 'Accueil',
			'seo'       => array( 'Oasis Couleurs – Design graphique et impression personnalisée', 'Création de logo, identité visuelle, flyers, cartes de visite, affiches, packaging et impression à la demande. Oasis Couleurs donne vie à vos idées.' ),
			'hero'      => array(
				'eyebrow'         => 'Oasis Couleurs · Design & Print',
				'title'           => 'Vos idées prennent des couleurs.',
				'text'            => 'De la création graphique à l\'impression, Oasis Couleurs donne vie à vos projets de communication avec des solutions créatives, personnalisées et adaptées à vos besoins.',
				'button_services' => 'Découvrir nos services',
				'button_quote'    => 'Demander un devis',
			),
			'intro'     => array(
				'eyebrow'    => 'Notre approche',
				'title'      => 'La créativité au service de votre communication',
				'paragraphs' => array(
					'Chez Oasis Couleurs, nous croyons qu\'une communication réussie commence par une idée bien conçue et prend toute sa dimension grâce à une réalisation de qualité.',
					'Nous vous accompagnons dans la création de votre identité visuelle, la conception de vos supports graphiques et la réalisation de vos projets d\'impression.',
					'Notre objectif est de transformer vos idées en supports visuels qui valorisent votre image et transmettent efficacement votre message.',
				),
				'button'     => 'En savoir plus',
			),
			'expertise' => array(
				'eyebrow' => 'Nos expertises',
				'title'   => 'Des solutions créatives pour chaque projet',
				'text'    => 'Que vous soyez entrepreneur, commerçant, association ou entreprise, découvrez nos prestations pour valoriser votre image et communiquer efficacement.',
				'cards'   => array(
					array( 'Création graphique', 'Logos, identités visuelles et créations graphiques pour construire une image de marque reconnaissable.' ),
					array( 'Impression personnalisée', 'Des supports imprimés adaptés à vos besoins, à vos formats et à vos projets.' ),
					array( 'Communication publicitaire', 'Flyers, affiches, brochures et supports pour faire connaître votre activité.' ),
					array( 'Print on Demand', 'Des produits personnalisés conçus à partir de vos visuels et de vos idées.' ),
				),
			),
			'process'   => array(
				'eyebrow' => 'Méthode',
				'title'   => 'De votre idée au résultat final',
				'steps'   => array(
					array( 'Échange', 'Vous nous présentez votre besoin et vos objectifs.' ),
					array( 'Conception', 'Nous préparons une proposition graphique adaptée.' ),
					array( 'Validation', 'Vous vérifiez et validez les éléments du projet.' ),
					array( 'Réalisation', 'Votre projet est préparé pour sa production.' ),
					array( 'Livraison', 'Les modalités de remise ou d\'expédition sont définies avec vous.' ),
				),
			),
			'portfolio' => array(
				'eyebrow' => 'Portfolio',
				'title'   => 'Nos inspirations et réalisations',
				'text'    => 'Découvrez des exemples de créations graphiques, de supports imprimés et de projets personnalisés.',
			),
			'cta'       => $pcc_cta,
		),
		'about'     => array(
			'title'      => 'L\'univers Oasis Couleurs',
			'slug'       => 'a-propos',
			'menu'       => 'À propos',
			'seo'        => array( 'À propos d\'Oasis Couleurs', 'Oasis Couleurs accompagne professionnels, entrepreneurs et particuliers dans leurs projets de création graphique, d\'impression et de communication visuelle.' ),
			'paragraphs' => array(
				'Oasis Couleurs accompagne les professionnels, les entrepreneurs et les particuliers dans leurs projets de création graphique, d\'impression et de communication visuelle.',
				'Notre ambition est de transformer vos idées en supports visuels qui attirent l\'attention, valorisent votre identité et transmettent efficacement votre message.',
				'De la première esquisse à la préparation de vos supports, nous accordons une attention particulière à la créativité, à la cohérence graphique et aux besoins de chaque projet.',
				'Chaque réalisation est une occasion de donner forme à une idée et de faire rayonner votre communication.',
			),
			'values'     => array(
				'title' => 'Nos engagements',
				'items' => array(
					array( 'Créativité', 'Imaginer des visuels adaptés à votre identité et à vos objectifs.' ),
					array( 'Écoute', 'Comprendre vos attentes avant de concevoir votre projet.' ),
					array( 'Personnalisation', 'Proposer des solutions adaptées à chaque besoin.' ),
					array( 'Qualité', 'Apporter une attention particulière aux détails et à la présentation.' ),
					array( 'Accompagnement', 'Vous guider à chaque étape de votre projet.' ),
				),
			),
			'cta'        => $pcc_cta,
		),
		'services'  => array(
			'title' => 'Nos services',
			'slug'  => 'services',
			'menu'  => 'Services',
			'seo'   => array( 'Nos services : création graphique et impression', 'Création de logo, identité visuelle, flyers, cartes de visite, affiches, packaging, impression à la demande et supports de communication.' ),
			'text'  => 'Découvrez nos solutions de création graphique, d\'impression et de communication visuelle. Chaque projet est étudié selon vos besoins, vos objectifs et les caractéristiques de vos supports.',
			'cta'   => $pcc_cta,
		),
		'products'  => array(
			'title'  => 'Nos produits et supports',
			'slug'   => 'produits',
			'menu'   => 'Produits',
			'seo'    => array( 'Produits et supports personnalisés', 'Cartes de visite, flyers, affiches, brochures, t-shirts, tote bags, stickers et packaging personnalisés. Tarif sur devis.' ),
			'text'   => 'Découvrez des idées de supports personnalisés pour présenter votre activité, promouvoir vos produits et donner vie à vos créations.',
			'notice' => 'Tarif sur devis.',
			'cta'    => $pcc_cta,
		),
		'portfolio' => array(
			'title' => 'Nos réalisations',
			'slug'  => 'realisations',
			'menu'  => 'Réalisations',
			'seo'   => array( 'Nos réalisations et inspirations', 'Exemples de créations graphiques, de supports imprimés et de projets personnalisés, filtrables par catégorie.' ),
			'text'  => 'Découvrez des exemples de créations graphiques, de supports imprimés et de projets personnalisés.',
		),
		'quote'     => array(
			'title'   => 'Demander un devis',
			'slug'    => 'demander-un-devis',
			'menu'    => 'Demander un devis',
			'seo'     => array( 'Demander un devis', 'Décrivez votre projet de création graphique ou d\'impression et joignez vos fichiers : nous étudions votre demande pour préparer une proposition adaptée.' ),
			'heading' => 'Parlons de votre projet',
			'text'    => 'Décrivez votre besoin en quelques étapes. Plus votre demande sera précise, mieux nous pourrons comprendre votre projet et préparer une proposition adaptée.',
		),
		'contact'   => array(
			'title'   => 'Contact',
			'slug'    => 'contact',
			'menu'    => 'Contact',
			'seo'     => array( 'Contactez Oasis Couleurs', 'Une question, une idée ou un projet d\'impression ? Contactez Oasis Couleurs grâce au formulaire en ligne.' ),
			'heading' => 'Contactez Oasis Couleurs',
			'text'    => 'Une question, une idée ou un projet d\'impression ? Nous sommes à votre écoute. Présentez-nous votre besoin et utilisez le formulaire ci-dessous pour nous contacter.',
		),
		'legal'     => array(
			'title'    => 'Mentions légales',
			'slug'     => 'mentions-legales',
			'menu'     => 'Mentions légales',
			'seo'      => array( 'Mentions légales', 'Mentions légales du site oasiscouleurs.com : éditeur, hébergement, propriété intellectuelle et données personnelles.' ),
			'sections' => array(
				array(
					'Éditeur du site',
					array(
						'Nom commercial : Oasis Couleurs',
						'Raison sociale et forme juridique : [À renseigner]',
						'Adresse du siège : [Adresse physique à renseigner]',
						'Numéro d\'immatriculation : [À renseigner]',
						'Adresse e-mail : [Adresse e-mail à renseigner]',
						'Téléphone : [Numéro de téléphone à renseigner]',
						'Responsable de la publication : [À renseigner]',
					),
				),
				array(
					'Hébergement',
					array(
						'Hébergeur : OVH SAS (OVHcloud), société par actions simplifiée au capital de 50 000 000 €',
						'Immatriculation : RCS Lille Métropole 424 761 419',
						'Siège social : 2 rue Kellermann, 59100 Roubaix, France',
						'Téléphone : 1007 (service client OVHcloud, appel depuis la France)',
						'Site : https://www.ovhcloud.com',
					),
				),
				array(
					'Propriété intellectuelle',
					array(
						'Le logo, l\'identité visuelle et les contenus de ce site sont la propriété d\'Oasis Couleurs, sauf mention contraire. Toute reproduction sans autorisation écrite est interdite.',
						'Les projets présentés avec la mention « Exemple de présentation – projet de démonstration » sont des exemples et non des réalisations pour des clients.',
					),
				),
				array(
					'Données personnelles',
					array( 'Le traitement des informations envoyées par les formulaires est décrit dans la politique de confidentialité.' ),
				),
			),
		),
		'privacy'   => array(
			'title'    => 'Politique de confidentialité',
			'slug'     => 'politique-de-confidentialite',
			'menu'     => 'Politique de confidentialité',
			'seo'      => array( 'Politique de confidentialité', 'Comment Oasis Couleurs utilise et protège les informations envoyées par les formulaires de devis et de contact, et comment exercer vos droits.' ),
			'sections' => array(
				array(
					'Responsable du traitement',
					array(
						'Oasis Couleurs – [Raison sociale à renseigner]',
						'Adresse : [Adresse physique à renseigner]',
						'Contact : [Adresse e-mail à renseigner]',
					),
				),
				array(
					'Données collectées',
					array(
						'Formulaire de demande de devis : nom, prénom, entreprise, adresse e-mail, téléphone, pays, langue de réponse souhaitée, informations sur votre projet et fichiers joints.',
						'Formulaire de contact : nom, adresse e-mail, objet et message.',
						'La date de votre consentement et le texte accepté sont enregistrés avec votre demande.',
					),
				),
				array(
					'Utilisation des données',
					array(
						'Ces informations servent uniquement à étudier et à répondre à votre demande. Elles ne sont ni vendues ni transmises à des tiers à des fins commerciales.',
						'Base légale : votre consentement, donné en cochant la case du formulaire.',
					),
				),
				array(
					'Stockage et sécurité',
					array(
						'Les demandes sont enregistrées dans la base de données du site, hébergé par OVHcloud. Les fichiers joints sont stockés dans un dossier privé, inaccessible au public. Seules les personnes autorisées d\'Oasis Couleurs peuvent les consulter.',
						'Une notification par e-mail est envoyée à l\'équipe à chaque nouvelle demande.',
						'Anti-spam : votre adresse IP n\'est utilisée que sous forme d\'empreinte irréversible, conservée une heure, pour limiter le nombre d\'envois. Aucun service anti-spam ou de suivi externe n\'est utilisé.',
					),
				),
				array(
					'Durée de conservation',
					array( '[Durée de conservation des demandes à définir par Oasis Couleurs]' ),
				),
				array(
					'Cookies',
					array( 'Ce site n\'utilise ni cookie publicitaire ni outil de mesure d\'audience. Un cookie technique peut mémoriser la langue choisie. Les cookies de connexion ne concernent que l\'administration du site.' ),
				),
				array(
					'Vos droits',
					array(
						'Vous pouvez demander à accéder à vos données, à les rectifier ou à les supprimer, et retirer votre consentement à tout moment, en nous écrivant via la page Contact.',
						'Vous pouvez également adresser une réclamation à l\'autorité de protection des données compétente.',
					),
				),
			),
		),
	),

	'menus'   => array(
		'primary' => 'Menu principal',
		'footer'  => 'Pied de page – liens',
		'legal'   => 'Pied de page – informations légales',
	),
);
