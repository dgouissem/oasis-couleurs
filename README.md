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
| `docs/` | Documentation technique et guides |
| `assets/brand/` | Logo et palette de couleurs |
| `config/`, `scripts/`, `docker-compose.yml` | Environnement local ; `config/production/` et `scripts/prepare-ovh.sh` pour la mise en ligne |
| `tests/`, `tools/` | Tests sans WordPress, outils de traduction |

Le cœur WordPress, le thème parent et les extensions tierces ne sont pas
versionnés : ils sont installés à part et ne sont jamais modifiés.

## Démarrage rapide

```bash
cp .env.example .env
docker compose up -d
./scripts/bootstrap.sh
```

Puis ouvrir http://localhost:8080. Détails et alternative XAMPP :
[docs/local-setup.md](docs/local-setup.md).

## Documentation

- [Note technique : choix des outils et licences](docs/technical-brief.md)
- [Installation locale (Docker ou XAMPP)](docs/local-setup.md)
- [Extension métier et thème enfant : fonctionnement, administration, tests](docs/plugin-and-theme.md)
- [Contenus FR / EN / AR et SEO : import, traductions, éléments à compléter](docs/content-and-seo.md)
- [Mise en ligne sur OVHcloud avec FileZilla (fichiers, base de données, HTTPS, e-mails)](docs/deploiement-ovhcloud.md)
- [Liste de contrôle avant la mise en ligne](docs/checklist-mise-en-ligne.md)
- [Sauvegardes, restauration et maintenance](docs/sauvegarde-et-maintenance.md)
- [Guide d'administration des contenus](docs/guide-administration.md)

## Avancement

1. ✅ Fondations : dépôt, environnement local, choix des outils
2. ✅ Extension `printing-company-core` et thème enfant
3. ✅ Contenus FR / EN / AR et SEO
4. ✅ Déploiement OVHcloud et documentation de maintenance

## Règles du projet

- Uniquement des outils gratuits et libres, licences vérifiées.
- Ne jamais inventer de prix, coordonnées, chiffres ou avis clients.
  Les contenus de démonstration sont signalés comme tels.
- Aucun secret (mots de passe, clés) dans Git.

## Licence

Le code de ce dépôt (thème enfant et extension) est distribué sous licence
GPLv2 ou ultérieure, comme WordPress. Le logo et l'identité visuelle restent
la propriété d'Oasis Couleurs.
