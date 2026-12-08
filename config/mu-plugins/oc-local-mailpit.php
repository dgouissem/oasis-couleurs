<?php
/**
 * Plugin Name: Oasis Couleurs – Mailpit (local uniquement)
 * Description: Redirige les e-mails de WordPress vers Mailpit en développement local. Monté uniquement par docker-compose, jamais déployé.
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() || ! defined( 'SMTP_HOST' ) ) {
	return;
}

add_action(
	'phpmailer_init',
	static function ( $phpmailer ) {
		$phpmailer->isSMTP();
		$phpmailer->Host     = SMTP_HOST;
		$phpmailer->Port     = defined( 'SMTP_PORT' ) ? SMTP_PORT : 1025;
		$phpmailer->SMTPAuth = false;
	}
);

// « wordpress@localhost » est refusé par PHPMailer : adresse d'expédition locale valide.
add_filter(
	'wp_mail_from',
	static function ( $from ) {
		return str_ends_with( $from, '@localhost' ) ? 'wordpress@localhost.test' : $from;
	}
);
