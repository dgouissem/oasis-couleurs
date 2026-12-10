# Oasis Couleurs – site WordPress

Site officiel d'**Oasis Couleurs** (https://oasiscouleurs.com) — Agence de communication visuelle, design graphique, identité de marque, packaging et impression à la demande (Print on Demand).

*Donnez vie à vos idées, imprimez vos couleurs.*

Site WordPress multilingue (français, anglais, arabe en RTL), construit
uniquement avec des outils gratuits et libres, hébergé sur OVHcloud.

## Contenu du dépôt

| Dossier | Rôle |
|---|---|
| `wp-content/themes/oasis-couleurs/` | Thème enfant (basé sur GeneratePress) |
| `wp-content/plugins/printing-company-core/` | Extension métier : services, produits, réalisations, témoignages, devis |
| `docs/` | Documentation : `docs/fr/` (référence), `docs/en/` (anglais, mêmes noms), `docs/assets/` (captures) |
| `assets/brand/` | Logo et palette de couleurs |
| `config/`, `scripts/`, `docker-compose.yml` | Environnement local ; `config/production/` et `scripts/prepare-ovh.sh` pour la mise en ligne |
| `Dockerfile`, `docker-compose.prod.yml`, `config/production/docker/` | Production Docker sur VPS / Public Cloud OVHcloud (variante facultative) |
| `tests/`, `tools/` | Tests sans WordPress, outils de traduction |

Le cœur WordPress, le thème parent et les extensions tierces ne sont pas
versionnés : ils sont installés à part et ne sont jamais modifiés.

## Démarrage rapide

```bash
cp .env.example .env
docker compose up -d
./scripts/bootstrap.sh
```

Puis ouvrir http://localhost:8080. Détails, Linux natif et XAMPP :
[docs/fr/local-development-setup.md](docs/fr/local-development-setup.md).

## Documentation

Index complet / *full index* : [docs/README.md](docs/README.md).

Structure / *Layout* :

- `docs/fr/` : documentation en français, **version de référence** ;
- `docs/en/` : *English documentation, same file names as in `docs/fr/`* ;
- `docs/assets/` : captures d'écran utilisées par les deux versions / *screenshots used by both versions*.

Chaque document existe dans les deux langues sous le **même nom de fichier**, avec un lien
vers l'autre langue en tête. Toute modification technique se fait dans les deux versions.
*Each document exists in both languages under the same file name, with a link to the other
language at the top. Update both versions whenever one changes.*

| Document | Français (référence) | English |
|---|---|---|
| Note technique : choix des outils et licences / *Technical brief: choice of tools and licences* | [technical-brief.md](docs/fr/technical-brief.md) | [technical-brief.md](docs/en/technical-brief.md) |
| Installation de l'environnement de développement local (Docker, Linux natif, XAMPP) / *Local development environment setup (Docker, native Linux, XAMPP)* | [local-development-setup.md](docs/fr/local-development-setup.md) | [local-development-setup.md](docs/en/local-development-setup.md) |
| Déploiement Docker : environnement local et image de production / *Docker deployment: local environment and production image* | [docker-deployment.md](docs/fr/docker-deployment.md) | [docker-deployment.md](docs/en/docker-deployment.md) |
| Mise en ligne sur OVHcloud : choix de l'hébergement, hébergement web avec FileZilla, VPS, Docker, exploitation / *Going live on OVHcloud: hosting choice, Web Hosting with FileZilla, VPS, Docker, operations* | [ovhcloud-deployment.md](docs/fr/ovhcloud-deployment.md) | [ovhcloud-deployment.md](docs/en/ovhcloud-deployment.md) |
| Liste de contrôle avant la mise en ligne / *Go-live checklist* | [go-live-checklist.md](docs/fr/go-live-checklist.md) | [go-live-checklist.md](docs/en/go-live-checklist.md) |
| Sauvegardes, restauration et maintenance / *Backups, restoring and maintenance* | [backup-and-maintenance.md](docs/fr/backup-and-maintenance.md) | [backup-and-maintenance.md](docs/en/backup-and-maintenance.md) |
| Extension métier et thème enfant : fonctionnement, administration, tests / *Business plugin and child theme: features, administration, tests* | [plugin-and-theme.md](docs/fr/plugin-and-theme.md) | [plugin-and-theme.md](docs/en/plugin-and-theme.md) |
| Contenus FR / EN / AR et SEO : import, traductions, éléments à compléter / *FR / EN / AR content and SEO: import, translations, items to complete* | [content-and-seo.md](docs/fr/content-and-seo.md) | [content-and-seo.md](docs/en/content-and-seo.md) |
| Guide d'administration des contenus / *Content administration guide* | [administration-guide.md](docs/fr/administration-guide.md) | [administration-guide.md](docs/en/administration-guide.md) |
| Chartes graphiques des styles du site (CMJN, Prestige, Nature) / *Brand guidelines of the site styles (CMYK, Prestige, Nature)* | [brand-guidelines.md](docs/fr/brand-guidelines.md) | [brand-guidelines.md](docs/en/brand-guidelines.md) |
| Schéma de la base de données : tables, colonnes, relations, données de l'extension / *Database schema: tables, columns, relationships, plugin data* | [database-schema.md](docs/fr/database-schema.md) | [database-schema.md](docs/en/database-schema.md) |

## Avancement

1. ✅ Fondations : dépôt, environnement local, choix des outils
2. ✅ Extension `printing-company-core` et thème enfant
3. ✅ Contenus FR / EN / AR et SEO
4. ✅ Déploiement OVHcloud et documentation de maintenance
5. ✅ Apparence du site modifiable depuis l'administration (styles commutables, chartes Prestige et Nature)
6. ✅ Documentation en anglais (`docs/en/`)
7. ✅ Guides d'installation et de déploiement bilingues (`docs/fr/`, `docs/en/`) et configuration Docker de production
8. ✅ Documentation réorganisée : `docs/fr/`, `docs/en/` (mêmes noms de fichiers), `docs/assets/`

## Règles du projet

- Uniquement des outils gratuits et libres, licences vérifiées.
- Ne jamais inventer de prix, coordonnées, chiffres ou avis clients.
  Les contenus de démonstration sont signalés comme tels.
- Aucun secret (mots de passe, clés) dans Git.

## Licence

Le code de ce dépôt (thème enfant et extension) est distribué sous licence
GPLv2 ou ultérieure, comme WordPress. Le logo et l'identité visuelle restent
la propriété d'Oasis Couleurs.
