<?php
/**
 * English content: texts of the specification, section 20.B (British English, as in the specification),
 * completed with translations of the French texts that section 20 does not cover.
 * Same keys as fr.php and ar.php. Values in [brackets] are placeholders, hidden on the public site.
 *
 * @package PrintingCompanyCore
 */

defined( 'ABSPATH' ) || exit;

$pcc_cta = array(
	'title'  => 'Have a Project in Mind?',
	'text'   => 'Tell us about your ideas. We will help you identify the graphic design and printing solutions that best suit your project.',
	'button' => 'Get a Quote',
);

return array(
	'tagline' => 'Bring your ideas to life, print in full colour.',

	'terms'   => array(
		'pcc_portfolio_cat' => array(
			'identite-visuelle'          => array( 'Visual Identity', 'visual-identity' ),
			'creation-de-logo'           => array( 'Logo Design', 'logo-design' ),
			'supports-imprimes'          => array( 'Printed Materials', 'printed-materials' ),
			'flyers-et-affiches'         => array( 'Flyers and Posters', 'flyers-and-posters' ),
			'packaging'                  => array( 'Packaging', 'packaging-design' ),
			'print-on-demand'            => array( 'Print on Demand', 'on-demand-printing' ),
			'communication-publicitaire' => array( 'Advertising Materials', 'advertising-materials' ),
		),
		'pcc_product_cat'   => array(
			'supports-imprimes'   => array( 'Printed Materials', 'printed-materials' ),
			'textile-accessoires' => array( 'Apparel and Accessories', 'apparel-and-accessories' ),
			'stickers'            => array( 'Stickers', 'custom-stickers' ),
			'packaging'           => array( 'Packaging', 'packaging-products' ),
		),
	),

	'posts'   => array(
		// Services (initial content).
		'service-logo'          => array(
			'title'     => 'Logo Design',
			'slug'      => 'logo-design',
			'excerpt'   => 'Give your business a strong identity with a logo designed to reflect your style and values.',
			'content'   => array( 'We support you in creating a logo suited to your positioning, audience and communication materials.' ),
			'options'   => array( 'Type of design', 'Deliverable formats: [Format to be confirmed]', 'Number of proposals: [To be confirmed]', 'Possible variations' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Custom Logo Design', 'Logo design by Oasis Couleurs: a logo built around your positioning, your audience and your communication materials. Request a quote.' ),
		),
		'service-identite'      => array(
			'title'     => 'Visual Identity',
			'slug'      => 'visual-identity',
			'excerpt'   => 'Build a consistent brand image with a harmonious visual identity, including colours, typography, graphic elements and brand applications.',
			'content'   => array( 'Build a consistent brand image with a harmonious visual identity, including colours, typography, graphic elements and brand applications.' ),
			'options'   => array( 'Colour palette', 'Typeface selection', 'Brand guidelines', 'Applications across materials', 'Usage guide' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Visual Identity and Brand Guidelines', 'Colours, typography, brand guidelines and applications: Oasis Couleurs builds a consistent visual identity for your brand.' ),
		),
		'service-flyers'        => array(
			'title'     => 'Flyers and Leaflets',
			'slug'      => 'flyers-and-leaflets',
			'excerpt'   => 'Present your products, services or events with printed materials designed to communicate your message effectively.',
			'content'   => array( 'Present your products, services or events with printed materials designed to communicate your message effectively.' ),
			'options'   => array( 'Formats: A6, A5, A4 or other', 'Printing: single or double-sided', 'Paper', 'Paper weight', 'Finish', 'Quantity' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Flyer and Leaflet Printing', 'Custom flyers and leaflets, from A6 to A4, single or double-sided, to present your products, services and events.' ),
		),
		'service-cartes'        => array(
			'title'     => 'Business Cards',
			'slug'      => 'business-cards',
			'excerpt'   => 'Make a great first impression with personalised business cards that reflect your brand.',
			'content'   => array( 'Make a great first impression with personalised business cards that reflect your brand.' ),
			'options'   => array( 'Format', 'Paper type', 'Printing', 'Finish', 'Quantity' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Personalised Business Cards', 'Personalised business cards that reflect your brand: choose the format, paper, printing and finish. Request a quote from Oasis Couleurs.' ),
		),
		'service-affiches'      => array(
			'title'     => 'Posters and Displays',
			'slug'      => 'posters-and-displays',
			'excerpt'   => 'Showcase your messages with posters designed for campaigns, events and communication spaces.',
			'content'   => array( 'Showcase your messages with posters designed for campaigns, events and communication spaces.' ),
			'options'   => array( 'Formats: A3, A2, A1 or other', 'Material', 'Finish', 'Quantity' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Poster Printing', 'Custom posters, from A3 to A1, for your campaigns, events and communication spaces.' ),
		),
		'service-packaging'     => array(
			'title'     => 'Custom Packaging',
			'slug'      => 'custom-packaging',
			'excerpt'   => 'Enhance your products with customised packaging and presentation materials that extend your brand identity.',
			'content'   => array( 'Enhance your products with customised packaging and presentation materials that extend your brand identity.' ),
			'options'   => array( 'Packaging type', 'Dimensions', 'Material', 'Printing', 'Quantity' ),
			'features'  => array(),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Custom Packaging', 'Customised packaging and presentation materials that extend your brand identity, with the type, size and material you need.' ),
		),
		'service-pod'           => array(
			'title'     => 'Print on Demand',
			'slug'      => 'print-on-demand',
			'excerpt'   => 'Turn your visuals into customised products with printing solutions tailored to your projects.',
			'content'   => array( 'Turn your visuals into customised products with printing solutions tailored to your projects.' ),
			'options'   => array(),
			// Examples "to be confirmed" in the specification: hidden until the company confirms them.
			'features'  => array( '[Custom T-shirts – to be confirmed]', '[Tote bags – to be confirmed]', '[Mugs – to be confirmed]', '[Promotional items – to be confirmed]', '[Custom accessories – to be confirmed]' ),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Print on Demand', 'Turn your visuals into customised products with print on demand by Oasis Couleurs.' ),
		),
		'service-communication' => array(
			'title'     => 'Communication Materials',
			'slug'      => 'communication-materials',
			'excerpt'   => 'Increase your visibility with printed and graphic materials designed to present your business and strengthen your brand image.',
			'content'   => array( 'Increase your visibility with printed and graphic materials designed to present your business and strengthen your brand image.' ),
			'options'   => array(),
			'features'  => array( 'Brochures', 'Leaflets', 'Banners', 'Stickers', 'Event materials', 'Business documents' ),
			'lead_time' => '[Lead time to be confirmed]',
			'seo'       => array( 'Printed Communication Materials', 'Brochures, leaflets, banners, stickers and event materials to present your business and strengthen your brand image.' ),
		),

		// Products (demonstration).
		'product-carte'         => array(
			'title'   => 'Custom Business Cards',
			'slug'    => 'custom-business-cards',
			'excerpt' => 'Professional materials to introduce your business.',
			'options' => array( 'Format', 'Paper', 'Finish', 'Quantity' ),
			'seo'     => array( 'Custom Business Cards', 'Custom business cards: choose the format, paper, finish and quantity. Price on request.' ),
		),
		'product-flyer'         => array(
			'title'   => 'Promotional Flyers',
			'slug'    => 'promotional-flyers',
			'excerpt' => 'Practical materials to promote your offers and events.',
			'options' => array( 'Format', 'Paper weight', 'Single or double-sided' ),
			'seo'     => array( 'Promotional Flyers', 'Promotional flyers for your offers and events: choose the format, paper weight and single or double-sided printing. Price on request.' ),
		),
		'product-affiche'       => array(
			'title'   => 'Custom Posters',
			'slug'    => 'custom-posters',
			'excerpt' => 'Visual creations for your campaigns and events.',
			'options' => array( 'Dimensions', 'Paper', 'Finish' ),
			'seo'     => array( 'Custom Posters', 'Custom posters for your campaigns and events: choose the size, paper and finish. Price on request.' ),
		),
		'product-brochure'      => array(
			'title'   => 'Professional Brochures',
			'slug'    => 'professional-brochures',
			'excerpt' => 'Documents designed to present your services and company.',
			'options' => array( 'Number of pages', 'Format', 'Binding' ),
			'seo'     => array( 'Professional Brochures', 'Professional brochures to present your services and company: choose the number of pages, format and binding. Price on request.' ),
		),
		'product-tshirt'        => array(
			'title'   => 'Custom T-Shirts',
			'slug'    => 'custom-t-shirts',
			'excerpt' => 'Clothing personalised with your artwork or logo.',
			'options' => array( 'Sizes', 'Colours', 'Fabric', 'Printing' ),
			'seo'     => array( 'Custom T-Shirts', 'T-shirts personalised with your artwork or logo: choose the sizes, colours, fabric and printing. Price on request.' ),
		),
		'product-totebag'       => array(
			'title'   => 'Custom Tote Bags',
			'slug'    => 'custom-tote-bags',
			'excerpt' => 'Reusable bags featuring personalised graphic designs.',
			'options' => array( 'Dimensions', 'Material', 'Colour' ),
			'seo'     => array( 'Custom Tote Bags', 'Reusable tote bags with your graphic identity: choose the size, material and colour. Price on request.' ),
		),
		'product-sticker'       => array(
			'title'   => 'Custom Stickers',
			'slug'    => 'custom-stickers',
			'excerpt' => 'Stickers tailored to your brand or products.',
			'options' => array( 'Dimensions', 'Shape', 'Finish' ),
			'seo'     => array( 'Custom Stickers', 'Stickers tailored to your brand or products: choose the size, shape and finish. Price on request.' ),
		),
		'product-packaging'     => array(
			'title'   => 'Custom Packaging',
			'slug'    => 'custom-packaging',
			'excerpt' => 'Packaging designed to showcase your products.',
			'options' => array( 'Type', 'Dimensions', 'Material' ),
			'seo'     => array( 'Custom Product Packaging', 'Custom packaging to showcase your products: choose the type, size and material. Price on request.' ),
		),

		// Portfolio (demonstration: always labelled publicly).
		'project-boutique'      => array(
			'title'   => 'Retail Brand Identity',
			'slug'    => 'retail-brand-identity',
			'excerpt' => 'Example of a visual identity project for a retail business, including logo design, colour selection and applications across communication materials.',
			'seo'     => array( 'Example: Retail Brand Identity', 'Demonstration project: visual identity for a retail business, from the logo to the colours and communication materials.' ),
		),
		'project-campagne'      => array(
			'title'   => 'Promotional Campaign',
			'slug'    => 'promotional-campaign',
			'excerpt' => 'Example of a promotional flyer and poster designed to showcase a commercial offer.',
			'seo'     => array( 'Example: Promotional Campaign', 'Demonstration project: promotional flyer and poster designed to showcase a commercial offer.' ),
		),
		'project-packaging'     => array(
			'title'   => 'Product Packaging',
			'slug'    => 'product-packaging',
			'excerpt' => 'Example of customised packaging with a consistent visual identity and a layout tailored to the product.',
			'seo'     => array( 'Example: Product Packaging', 'Demonstration project: customised packaging with a consistent visual identity and a layout tailored to the product.' ),
		),
		'project-textile'       => array(
			'title'   => 'Custom Apparel',
			'slug'    => 'custom-apparel',
			'excerpt' => 'Example of a graphic design applied to customised clothing.',
			'seo'     => array( 'Example: Custom Apparel', 'Demonstration project: a graphic design applied to customised clothing.' ),
		),

		// Testimonials (demonstration: always labelled publicly, never presented as real reviews).
		'testimonial-1'         => array(
			'title'   => 'Example client',
			'content' => 'Example testimonial – to be replaced with an authentic client review.',
		),
		'testimonial-2'         => array(
			'title'   => 'Example client',
			'content' => 'Example testimonial – to be replaced with an authentic client review.',
		),
	),

	'pages'   => array(
		'home'      => array(
			'title'     => 'Home',
			'slug'      => 'home',
			'menu'      => 'Home',
			'seo'       => array( 'Oasis Couleurs – Graphic Design and Custom Printing', 'Logo design, visual identity, flyers, business cards, posters, packaging and print on demand. Oasis Couleurs brings your ideas to life.' ),
			'hero'      => array(
				'eyebrow'         => 'Oasis Couleurs · Design & Print',
				'title'           => 'Your ideas come to life in colour.',
				'text'            => 'From graphic design to printing, Oasis Couleurs brings your communication projects to life with creative, customised solutions tailored to your needs.',
				'button_services' => 'Discover Our Services',
				'button_quote'    => 'Request a Quote',
			),
			'intro'     => array(
				'eyebrow'    => 'Our approach',
				'title'      => 'Creativity at the Heart of Your Communication',
				'paragraphs' => array(
					'At Oasis Couleurs, we believe successful communication starts with a well-developed idea and reaches its full potential through quality execution.',
					'We support you in creating your visual identity, designing your graphic materials and bringing your printing projects to life.',
					'Our goal is to turn your ideas into visual materials that enhance your brand image and communicate your message effectively.',
				),
				'button'     => 'Learn More',
			),
			'expertise' => array(
				'eyebrow' => 'Our expertise',
				'title'   => 'Creative Solutions for Every Project',
				'text'    => 'Whether you are an entrepreneur, retailer, association or company, discover our services designed to enhance your image and help you communicate effectively.',
				'cards'   => array(
					array( 'Graphic Design', 'Logos, visual identities and graphic creations that help build a recognisable brand.' ),
					array( 'Custom Printing', 'Printed materials tailored to your needs, formats and projects.' ),
					array( 'Advertising and Marketing Materials', 'Flyers, posters, brochures and materials to promote your business.' ),
					array( 'Print on Demand', 'Customised products created from your visuals and ideas.' ),
				),
			),
			'process'   => array(
				'eyebrow' => 'Our process',
				'title'   => 'From Your Idea to the Final Result',
				'steps'   => array(
					array( 'Discussion', 'Tell us about your needs and objectives.' ),
					array( 'Design', 'We prepare a creative proposal tailored to your project.' ),
					array( 'Approval', 'You review and approve the project details.' ),
					array( 'Production', 'Your project is prepared for production.' ),
					array( 'Delivery', 'Collection or shipping arrangements are agreed with you.' ),
				),
			),
			'portfolio' => array(
				'eyebrow' => 'Portfolio',
				'title'   => 'Our Inspiration and Work',
				'text'    => 'Explore examples of graphic designs, printed materials and customised projects.',
			),
			'cta'       => $pcc_cta,
		),
		'about'     => array(
			'title'      => 'Discover Oasis Couleurs',
			'slug'       => 'about-us',
			'menu'       => 'About Us',
			'seo'        => array( 'About Oasis Couleurs', 'Oasis Couleurs supports professionals, entrepreneurs and individuals with their graphic design, printing and visual communication projects.' ),
			'paragraphs' => array(
				'Oasis Couleurs supports professionals, entrepreneurs and individuals with their graphic design, printing and visual communication projects.',
				'Our ambition is to turn your ideas into visual materials that capture attention, enhance your identity and communicate your message effectively.',
				'From the first sketch to the preparation of your printed materials, we pay particular attention to creativity, visual consistency and the specific needs of every project.',
				'Every project is an opportunity to bring an idea to life and help your communication stand out.',
			),
			'values'     => array(
				'title' => 'Our commitments',
				'items' => array(
					array( 'Creativity', 'Creating visuals that reflect your identity and objectives.' ),
					array( 'Listening', 'Understanding your expectations before designing your project.' ),
					array( 'Customisation', 'Offering solutions tailored to every need.' ),
					array( 'Quality', 'Paying close attention to details and presentation.' ),
					array( 'Support', 'Guiding you through every stage of your project.' ),
				),
			),
			'cta'        => $pcc_cta,
		),
		'services'  => array(
			'title' => 'Our Services',
			'slug'  => 'our-services',
			'menu'  => 'Services',
			'seo'   => array( 'Our Services: Graphic Design and Printing', 'Logo design, visual identity, flyers, business cards, posters, packaging, print on demand and communication materials.' ),
			'text'  => 'Discover our graphic design, printing and visual communication solutions. Every project is considered according to your needs, objectives and material requirements.',
			'cta'   => $pcc_cta,
		),
		'products'  => array(
			'title'  => 'Our Products and Printed Materials',
			'slug'   => 'products',
			'menu'   => 'Products',
			'seo'    => array( 'Custom Products and Printed Materials', 'Custom business cards, flyers, posters, brochures, T-shirts, tote bags, stickers and packaging. Price on request.' ),
			'text'   => 'Discover customised printed materials to present your business, promote your products and bring your creative ideas to life.',
			'notice' => 'Price on request.',
			'cta'    => $pcc_cta,
		),
		'portfolio' => array(
			'title' => 'Our Portfolio',
			'slug'  => 'portfolio',
			'menu'  => 'Portfolio',
			'seo'   => array( 'Our Portfolio and Inspiration', 'Examples of graphic design, printed materials and customised projects, filterable by category.' ),
			'text'  => 'Explore examples of graphic design, printed materials and customised projects.',
		),
		'quote'     => array(
			'title'   => 'Request a Quote',
			'slug'    => 'request-a-quote',
			'menu'    => 'Request a Quote',
			'seo'     => array( 'Request a Quote', 'Describe your graphic design or printing project and attach your files: we review your request to prepare a suitable proposal.' ),
			'heading' => 'Tell Us About Your Project',
			'text'    => 'Describe your requirements in a few simple steps. The more details you provide, the better we can understand your project and prepare a suitable proposal.',
		),
		'contact'   => array(
			'title'   => 'Contact',
			'slug'    => 'contact-us',
			'menu'    => 'Contact',
			'seo'     => array( 'Contact Oasis Couleurs', 'Have a question, an idea or a printing project? Contact Oasis Couleurs using the online form.' ),
			'heading' => 'Contact Oasis Couleurs',
			'text'    => 'Have a question, an idea or a printing project? We would be happy to hear from you. Tell us about your needs using the contact form below.',
		),
		'legal'     => array(
			'title'    => 'Legal Notice',
			'slug'     => 'legal-notice',
			'menu'     => 'Legal Notice',
			'seo'      => array( 'Legal Notice', 'Legal notice for oasiscouleurs.com: publisher, hosting, intellectual property and personal data.' ),
			'sections' => array(
				array(
					'Website publisher',
					array(
						'Trading name: Oasis Couleurs',
						'Company name and legal form: [To be completed]',
						'Registered address: [Address to be completed]',
						'Registration number: [To be completed]',
						'Email address: [Email address to be completed]',
						'Phone: [Phone number to be completed]',
						'Publication manager: [To be completed]',
					),
				),
				array(
					'Hosting',
					array(
						'Host: OVH SAS (OVHcloud), simplified joint-stock company (SAS) with a share capital of €50,000,000',
						'Registration: RCS Lille Métropole 424 761 419',
						'Registered office: 2 rue Kellermann, 59100 Roubaix, France',
						'Telephone: 1007 (OVHcloud customer service, from France)',
						'Website: https://www.ovhcloud.com',
					),
				),
				array(
					'Intellectual property',
					array(
						'The logo, visual identity and content of this website belong to Oasis Couleurs unless stated otherwise. Any reproduction without written permission is prohibited.',
						'Projects shown with the notice "Presentation example – demonstration project" are examples, not work carried out for clients.',
					),
				),
				array(
					'Personal data',
					array( 'How the information sent through the forms is processed is described in the privacy policy.' ),
				),
			),
		),
		'privacy'   => array(
			'title'    => 'Privacy Policy',
			'slug'     => 'privacy-policy',
			'menu'     => 'Privacy Policy',
			'seo'      => array( 'Privacy Policy', 'How Oasis Couleurs uses and protects the information sent through the quote and contact forms, and how to exercise your rights.' ),
			'sections' => array(
				array(
					'Data controller',
					array(
						'Oasis Couleurs – [Company name to be completed]',
						'Address: [Address to be completed]',
						'Contact: [Email address to be completed]',
					),
				),
				array(
					'Data collected',
					array(
						'Quote request form: last name, first name, company, email address, phone number, country, preferred response language, project details and attached files.',
						'Contact form: name, email address, subject and message.',
						'The date of your consent and the accepted wording are recorded with your request.',
					),
				),
				array(
					'How we use your data',
					array(
						'This information is only used to review and answer your request. It is never sold or passed on to third parties for marketing purposes.',
						'Legal basis: your consent, given by ticking the box in the form.',
					),
				),
				array(
					'Storage and security',
					array(
						'Requests are stored in the database of the website, which is hosted by OVHcloud. Attached files are stored in a private folder that the public cannot access. Only authorised Oasis Couleurs staff can read them.',
						'An email notification is sent to the team for each new request.',
						'Anti-spam: your IP address is only used as an irreversible hash, kept for one hour, to limit the number of submissions. No external anti-spam or tracking service is used.',
					),
				),
				array(
					'Retention period',
					array( '[Retention period for requests to be defined by Oasis Couleurs]' ),
				),
				array(
					'Cookies',
					array( 'This website uses no advertising cookies and no audience measurement tools. A technical cookie may remember the language you chose. Login cookies only concern the site administration.' ),
				),
				array(
					'Your rights',
					array(
						'You can ask to access, correct or delete your data, and withdraw your consent at any time, by writing to us through the Contact page.',
						'You can also lodge a complaint with the relevant data protection authority.',
					),
				),
			),
		),
	),

	'menus'   => array(
		'primary' => 'Main menu',
		'footer'  => 'Footer – links',
		'legal'   => 'Footer – legal information',
	),
);
