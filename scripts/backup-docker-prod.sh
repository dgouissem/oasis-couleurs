#!/usr/bin/env bash
# Sauvegarde de l'installation Docker de PRODUCTION (docker-compose.prod.yml).
#
#   ./scripts/backup-docker-prod.sh            # depuis la racine du dépôt, sur le serveur
#   KEEP_DAYS=30 ./scripts/backup-docker-prod.sh
#
# Résultat dans backups/AAAA-MM-JJ_HHMM/ (jamais versionné) :
#   base.sql.gz        export complet de la base (mariadb-dump, transaction cohérente)
#   fichiers.tar.gz    wp-config.php, wp-content (médias, extensions, traductions)
#                      et pièces jointes des devis (pcc-private)
# Les sauvegardes de plus de KEEP_DAYS jours (14 par défaut) sont supprimées.
# Copier ensuite backups/ HORS du serveur (voir docs/fr/docker-deployment.md, § 9).
set -euo pipefail
cd "$(dirname "$0")/.."

ENV_FILE="${ENV_FILE:-.env.production}"
KEEP_DAYS="${KEEP_DAYS:-14}"
if [ ! -f "$ENV_FILE" ]; then
	echo "Fichier $ENV_FILE manquant (voir .env.production.example)." >&2
	exit 1
fi

dc() { docker compose -f docker-compose.prod.yml --env-file "$ENV_FILE" "$@"; }

OUT="backups/$(date +%Y-%m-%d_%H%M)"
mkdir -p "$OUT"
chmod 700 backups "$OUT"

echo "→ Base de données"
dc exec -T db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --default-character-set=utf8mb4 --routines "$MARIADB_DATABASE"' \
	| gzip -9 > "$OUT/base.sql.gz"

echo "→ Fichiers (wp-config.php, wp-content, pcc-private)"
dc exec -T wordpress tar -C /var/www -czf - \
	--exclude=html/wp-content/updraft \
	--exclude=html/wp-content/cache \
	--exclude=html/wp-content/upgrade \
	html/wp-config.php html/wp-content pcc-private \
	> "$OUT/fichiers.tar.gz"

chmod 600 "$OUT"/*
gzip -t "$OUT/base.sql.gz" && tar -tzf "$OUT/fichiers.tar.gz" >/dev/null

echo "→ Suppression des sauvegardes de plus de $KEEP_DAYS jours"
find backups -mindepth 1 -maxdepth 1 -type d -mtime +"$KEEP_DAYS" -exec rm -rf {} +

echo "✔ Sauvegarde : $OUT ($(du -sh "$OUT" | cut -f1))"
