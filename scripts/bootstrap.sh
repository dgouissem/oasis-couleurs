#!/usr/bin/env bash
# Installe WordPress et les outils libres retenus dans l'environnement Docker local.
# Usage : ./scripts/bootstrap.sh   (après "docker compose up -d")
set -euo pipefail
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
	echo "Fichier .env manquant : copiez .env.example en .env et adaptez les mots de passe." >&2
	exit 1
fi
set -a; . ./.env; set +a

wp() { docker compose run --rm wpcli wp "$@"; }

echo "→ Attente de WordPress…"
until docker compose exec -T wordpress test -f /var/www/html/wp-config.php; do sleep 2; done

if ! wp core is-installed 2>/dev/null; then
	wp core install \
		--url="$WP_URL" \
		--title="$WP_TITLE" \
		--admin_user="$WP_ADMIN_USER" \
		--admin_password="$WP_ADMIN_PASSWORD" \
		--admin_email="$WP_ADMIN_EMAIL" \
		--skip-email
fi

echo "→ Langues (français principal, anglais, arabe)"
wp language core install fr_FR en_GB ar --activate=fr_FR || true
wp site switch-language fr_FR || true

echo "→ Thème parent (GPL) + thème enfant"
wp theme install generatepress
wp theme activate oasis-couleurs

echo "→ Extensions libres retenues (voir docs/fr/technical-brief.md)"
wp plugin install polylang autodescription updraftplus --activate
wp plugin activate printing-company-core || true

echo "→ Réglages de base"
wp rewrite structure '/%postname%/' --hard

echo "→ Langues Polylang : français (racine), anglais (/en/), arabe (/ar/, RTL)"
wp pcc languages || true

echo "→ Contenus FR / EN / AR : pages, 8 services, catégories, menus, slogan, SEO + démonstration signalée"
wp pcc seed || true

wp option update blog_public 0   # pas d'indexation en local

echo "✔ Prêt : $WP_URL (admin : $WP_URL/wp-admin) — e-mails : http://localhost:${MAILPIT_PORT:-8025}"
