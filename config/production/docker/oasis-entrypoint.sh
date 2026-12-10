#!/usr/bin/env bash
# Entrypoint de l'image de production (voir Dockerfile).
# 1. Copie le thème enfant et l'extension de l'image dans le volume WordPress
#    (remplace la version précédente : une mise à jour = reconstruire l'image).
# 2. Prépare le dossier privé des pièces jointes de devis (PCC_PRIVATE_DIR).
# 3. Passe la main à l'entrypoint officiel de l'image WordPress.
set -euo pipefail

html=/var/www/html
src=/opt/oasis-couleurs

if [ "$(id -u)" = '0' ]; then
	mkdir -p "$html/wp-content/themes" "$html/wp-content/plugins"
	for dir in themes/oasis-couleurs plugins/printing-company-core; do
		rm -rf "${html:?}/wp-content/$dir"
		cp -a "$src/$dir" "$html/wp-content/$dir"
	done
	chown www-data:www-data "$html" "$html/wp-content" "$html/wp-content/themes" "$html/wp-content/plugins"
	chown -R www-data:www-data "$html/wp-content/themes/oasis-couleurs" "$html/wp-content/plugins/printing-company-core"

	if [ -n "${PCC_PRIVATE_DIR:-}" ]; then
		mkdir -p "$PCC_PRIVATE_DIR"
		chown www-data:www-data "$PCC_PRIVATE_DIR"
		chmod 750 "$PCC_PRIVATE_DIR"
	fi
fi

exec docker-entrypoint.sh "$@"
