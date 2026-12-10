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
| `docs/` | Documentation technique et guides (versions anglaises dans `docs/en/`) |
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

Installation et déploiement (`docs/fr/`, versions anglaises de même nom dans `docs/en/`) :

- [Installation de l'environnement de développement local (Docker, Linux natif, XAMPP)](docs/fr/local-development-setup.md)
- [Déploiement Docker : environnement local et image de production](docs/fr/docker-deployment.md)
- [Mise en ligne sur OVHcloud : choix de l'hébergement, hébergement web avec FileZilla, VPS, Docker, exploitation](docs/fr/ovhcloud-deployment.md)

Autres documents (`docs/`) :

- [Note technique : choix des outils et licences](docs/technical-brief.md)
- [Extension métier et thème enfant : fonctionnement, administration, tests](docs/plugin-and-theme.md)
- [Contenus FR / EN / AR et SEO : import, traductions, éléments à compléter](docs/content-and-seo.md)
- [Liste de contrôle avant la mise en ligne](docs/checklist-mise-en-ligne.md)
- [Sauvegardes, restauration et maintenance](docs/sauvegarde-et-maintenance.md)
- [Guide d'administration des contenus](docs/guide-administration.md)
- [Chartes graphiques des styles du site (CMJN, Prestige, Nature)](docs/chartes-graphiques.md)
- [Schéma de la base de données : tables, colonnes, relations, données de l'extension](docs/database-schema.fr.md)

### Documentation in English

Each French document has an English version in `docs/en/`. The three installation and deployment guides live in `docs/fr/` and `docs/en/` with identical file names (`local-development-setup.md`, `docker-deployment.md`, `ovhcloud-deployment.md`); the other French documents are in `docs/` (English names listed below).
The French version is the reference; update both when one changes.

- [Technical brief: choice of tools and licences](docs/en/technical-brief.md)
- [Local development environment setup (Docker, native Linux, XAMPP)](docs/en/local-development-setup.md)
- [Docker deployment: local environment and production image](docs/en/docker-deployment.md)
- [Business plugin and child theme: features, administration, tests](docs/en/plugin-and-theme.md)
- [FR / EN / AR content and SEO: import, translations, items to complete](docs/en/content-and-seo.md)
- [Going live on OVHcloud: hosting choice, Web Hosting with FileZilla, VPS, Docker, operations](docs/en/ovhcloud-deployment.md)
- [Go-live checklist](docs/en/go-live-checklist.md)
- [Backups, restoring and maintenance](docs/en/backup-and-maintenance.md)
- [Content administration guide](docs/en/administration-guide.md)
- [Brand guidelines of the site styles (CMYK, Prestige, Nature)](docs/en/brand-guidelines.md)
- [Database schema: tables, columns, relationships, plugin data](docs/en/database-schema.en.md)

## Avancement

1. ✅ Fondations : dépôt, environnement local, choix des outils
2. ✅ Extension `printing-company-core` et thème enfant
3. ✅ Contenus FR / EN / AR et SEO
4. ✅ Déploiement OVHcloud et documentation de maintenance
5. ✅ Apparence du site modifiable depuis l'administration (styles commutables, chartes Prestige et Nature)
6. ✅ Documentation en anglais (`docs/en/`)
7. ✅ Guides d'installation et de déploiement bilingues (`docs/fr/`, `docs/en/`) et configuration Docker de production

## Règles du projet

- Uniquement des outils gratuits et libres, licences vérifiées.
- Ne jamais inventer de prix, coordonnées, chiffres ou avis clients.
  Les contenus de démonstration sont signalés comme tels.
- Aucun secret (mots de passe, clés) dans Git.

## Licence

Le code de ce dépôt (thème enfant et extension) est distribué sous licence
GPLv2 ou ultérieure, comme WordPress. Le logo et l'identité visuelle restent
la propriété d'Oasis Couleurs.
