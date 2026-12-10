#!/usr/bin/env bash
# Prépare le paquet de mise en ligne OVHcloud à partir de l'environnement Docker local.
#
#   ./scripts/prepare-ovh.sh [https://oasiscouleurs.com]
#
# Résultat dans deploy/AAAA-MM-JJ_HHMM/ (jamais versionné) :
#   www/                       fichiers à envoyer avec FileZilla dans le dossier www/ d'OVHcloud
#   .ovhconfig                 à envoyer à la racine de l'hébergement (à côté de www/)
#   wp-config.php              modèle à compléter, puis à envoyer dans www/
#   base-production.sql.gz     base prête à importer (adresses déjà remplacées)
#   base-locale-sauvegarde.sql sauvegarde de la base locale telle quelle (retour arrière)
#
# La base locale n'est jamais modifiée : le remplacement des adresses se fait
# dans une copie temporaire (base « oc_export »), supprimée à la fin.
# Guide complet : docs/fr/ovhcloud-deployment.md (English: docs/en/ovhcloud-deployment.md)
set -euo pipefail
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
	echo "Fichier .env manquant (voir docs/fr/local-development-setup.md)." >&2
	exit 1
fi
set -a; . ./.env; set +a

PROD_URL="${1:-https://oasiscouleurs.com}"
PROD_URL="${PROD_URL%/}"
LOCAL_URL="${WP_URL%/}"
EXPORT_DB="oc_export"
OUT="deploy/$(date +%Y-%m-%d_%H%M)"

case "$PROD_URL" in
	https://*) ;;
	*) echo "L'adresse de production doit commencer par https:// (reçu : $PROD_URL)" >&2; exit 1 ;;
esac

sql() { docker compose exec -T db mariadb -uroot -p"$DB_ROOT_PASSWORD" "$@"; }
dump() {
	docker compose exec -T db mariadb-dump -uroot -p"$DB_ROOT_PASSWORD" \
		--single-transaction --default-character-set=utf8mb4 --skip-dump-date "$1"
}
# WP-CLI branché sur la copie temporaire de la base (wp-config.php de l'image Docker lit ces variables).
wp_export() {
	docker compose run --rm -T \
		-e WORDPRESS_DB_NAME="$EXPORT_DB" \
		-e WORDPRESS_DB_USER=root \
		-e WORDPRESS_DB_PASSWORD="$DB_ROOT_PASSWORD" \
		wpcli wp "$@"
}
cleanup() { sql -e "DROP DATABASE IF EXISTS \`$EXPORT_DB\`;" >/dev/null 2>&1 || true; }
trap cleanup EXIT

docker compose exec -T wordpress test -f /var/www/html/wp-settings.php || {
	echo "WordPress local introuvable : lancer « docker compose up -d » puis « ./scripts/bootstrap.sh »." >&2
	exit 1
}

mkdir -p "$OUT"
echo "→ Dossier de sortie : $OUT"
echo "→ Remplacement d'adresse : $LOCAL_URL → $PROD_URL"

# ---------------------------------------------------------------- 1. Fichiers
echo "→ Copie des fichiers WordPress depuis le conteneur"
docker compose cp wordpress:/var/www/html "$OUT/www" >/dev/null

# Notre code : toujours la version du dépôt (pas une éventuelle copie périmée).
for dir in themes/oasis-couleurs plugins/printing-company-core; do
	rm -rf "$OUT/www/wp-content/$dir"
	cp -R "wp-content/$dir" "$OUT/www/wp-content/$dir"
done

# Ce qui ne doit pas partir en production.
rm -f  "$OUT/www/wp-config.php" \
       "$OUT/www/wp-config-docker.php" \
       "$OUT/www/wp-content/debug.log" \
       "$OUT/www/wp-content/mu-plugins/oc-local-mailpit.php"
rmdir  "$OUT/www/wp-content/mu-plugins" 2>/dev/null || true
rm -rf "$OUT/www/wp-content/updraft" \
       "$OUT/www/wp-content/cache" \
       "$OUT/www/wp-content/upgrade" \
       "$OUT/www/wp-content/uploads/pcc-private"   # pièces jointes des demandes de test locales

cp config/production/htaccess-ovh "$OUT/www/.htaccess"
cp config/production/ovhconfig "$OUT/.ovhconfig"
cp config/production/wp-config-ovh.php "$OUT/wp-config.php"

# --------------------------------------------------------- 2. Base de données
echo "→ Sauvegarde de la base locale"
dump "$DB_NAME" > "$OUT/base-locale-sauvegarde.sql"

echo "→ Copie temporaire de la base"
sql -e "DROP DATABASE IF EXISTS \`$EXPORT_DB\`; CREATE DATABASE \`$EXPORT_DB\` CHARACTER SET utf8mb4;"
sql "$EXPORT_DB" < "$OUT/base-locale-sauvegarde.sql"

echo "→ Remplacement des adresses (compatible avec les données sérialisées)"
# a) adresses normales : http://localhost:8080/…, /en/…, /ar/… (la langue est dans le chemin)
wp_export search-replace "$LOCAL_URL" "$PROD_URL" --all-tables-with-prefix --precise --report-changed-only
# b) adresses échappées dans le JSON des blocs : http:\/\/localhost:8080
wp_export search-replace "${LOCAL_URL//\//\\/}" "${PROD_URL//\//\\/}" --all-tables-with-prefix --precise --report-changed-only

echo "→ Export de la base de production"
# Compatibilité MySQL / anciennes MariaDB d'OVHcloud :
#  - retirer la ligne « sandbox mode » ajoutée par mariadb-dump récent ;
#  - remplacer l'interclassement utf8mb4_uca1400_* (MariaDB 11) par utf8mb4_unicode_520_ci.
dump "$EXPORT_DB" \
	| sed -e '1{/999999.*sandbox/d;}' -e 's/utf8mb4_uca1400_[a-z0-9_]*/utf8mb4_unicode_520_ci/g' \
	> "$OUT/base-production.sql"

LOCAL_HOST="${LOCAL_URL#*://}"
LEFT=$(grep -o "$LOCAL_HOST" "$OUT/base-production.sql" | wc -l | tr -d ' ' || true)
gzip -9 "$OUT/base-production.sql"

echo
echo "✔ Paquet prêt : $OUT"
if [ "$LEFT" -gt 0 ]; then
	echo "⚠ « $LOCAL_HOST » apparaît encore $LEFT fois dans la base exportée."
	echo "  Vérifier après l'import avec Better Search Replace (docs/fr/ovhcloud-deployment.md, § 5.8.4)."
fi
echo "Étapes suivantes : compléter $OUT/wp-config.php, puis suivre docs/fr/ovhcloud-deployment.md (§ 5.6 à 5.9)."
