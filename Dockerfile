# syntax=docker/dockerfile:1
#
# Image de PRODUCTION Oasis Couleurs (VPS ou Public Cloud OVHcloud avec Docker).
# Base : image officielle WordPress (PHP 8.4 + Apache), identique à l'environnement local.
# Ajoute le thème enfant, l'extension métier et des réglages PHP de production.
#
# Utilisée par docker-compose.prod.yml. L'environnement local (docker-compose.yml)
# n'utilise PAS cette image : il monte le code du dépôt directement.
# Guides : docs/fr/docker-deployment.md et docs/fr/ovhcloud-deployment.md
# (English: docs/en/docker-deployment.md, docs/en/ovhcloud-deployment.md).

ARG WORDPRESS_IMAGE=wordpress:php8.4-apache
FROM ${WORDPRESS_IMAGE}

# Réglages PHP de production (limites d'envoi alignées sur config/php-uploads.ini).
COPY config/production/docker/php-production.ini /usr/local/etc/php/conf.d/zz-oasis-production.ini

# Code du projet. Copié dans le volume WordPress à chaque démarrage par l'entrypoint
# ci-dessous, pour que la version de l'image soit toujours celle qui tourne.
COPY wp-content/themes/oasis-couleurs /opt/oasis-couleurs/themes/oasis-couleurs
COPY wp-content/plugins/printing-company-core /opt/oasis-couleurs/plugins/printing-company-core

COPY --chmod=755 config/production/docker/oasis-entrypoint.sh /usr/local/bin/oasis-entrypoint.sh

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
	CMD curl -fsS -o /dev/null http://127.0.0.1/wp-includes/images/blank.gif || exit 1

ENTRYPOINT ["oasis-entrypoint.sh"]
CMD ["apache2-foreground"]
