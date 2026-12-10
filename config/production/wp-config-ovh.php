<?php
/**
 * wp-config.php de PRODUCTION pour OVHcloud – MODÈLE À COMPLÉTER.
 *
 * 1. Remplacer chaque valeur entre « [ ] » (voir docs/fr/ovhcloud-deployment.md, § 5.7 ; variante VPS : § 6.11).
 * 2. Enregistrer sous le nom wp-config.php et l'envoyer dans le dossier www/ avec FileZilla.
 * 3. Ne JAMAIS committer la version complétée dans Git (elle contient des mots de passe).
 */

// ** Base de données : Espace client OVHcloud > Hébergements web > Bases de données ** //
define( 'DB_NAME', '[nom-de-la-base]' );          // ex. oasisxxwp
define( 'DB_USER', '[utilisateur-de-la-base]' );  // souvent identique au nom de la base
define( 'DB_PASSWORD', '[mot-de-passe-de-la-base]' );
define( 'DB_HOST', '[serveur].mysql.db' );        // colonne « Serveur » (ex. oasisxxwp.mysql.db)
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

/**
 * Clés secrètes : générer un jeu NEUF sur https://api.wordpress.org/secret-key/1.1/salt/
 * et remplacer les 8 lignes ci-dessous (ne pas réutiliser celles du local).
 */
define( 'AUTH_KEY',         '[à générer]' );
define( 'SECURE_AUTH_KEY',  '[à générer]' );
define( 'LOGGED_IN_KEY',    '[à générer]' );
define( 'NONCE_KEY',        '[à générer]' );
define( 'AUTH_SALT',        '[à générer]' );
define( 'SECURE_AUTH_SALT', '[à générer]' );
define( 'LOGGED_IN_SALT',   '[à générer]' );
define( 'NONCE_SALT',       '[à générer]' );

// Même préfixe qu'en local (cahier des charges § 14).
$table_prefix = 'oc_';

// ** Environnement ** //
define( 'WP_ENVIRONMENT_TYPE', 'production' ); // 'staging' pour une préproduction
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );

// ** Sécurité ** //
define( 'DISALLOW_FILE_EDIT', true );  // pas d'éditeur de code dans l'administration
define( 'FORCE_SSL_ADMIN', true );     // administration toujours en HTTPS
define( 'WP_POST_REVISIONS', 15 );     // limite la taille de la base
define( 'AUTOSAVE_INTERVAL', 120 );

// Pièces jointes des demandes de devis HORS du dossier www (recommandé).
// Chemin absolu : voir docs/fr/ovhcloud-deployment.md, § 5.7.3. Décommenter une fois le dossier créé.
// define( 'PCC_PRIVATE_DIR', '/home/[identifiant-ftp]/pcc-private' );

// ** E-mails : identifiants SMTP pour FluentSMTP (option « Access Keys in Config File ») ** //
define( 'FLUENTMAIL_SMTP_USERNAME', '[adresse-e-mail-ovh-complete]' ); // ex. contact@oasiscouleurs.com
define( 'FLUENTMAIL_SMTP_PASSWORD', '[mot-de-passe-de-cette-adresse]' );

/* C'est tout, ne touchez pas à ce qui suit ! Bonne publication. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
