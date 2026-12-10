# Installation de l'environnement local

*English version: [en/local-setup.md](en/local-setup.md)*

Deux options équivalentes. Docker est recommandé (même configuration pour tout
le monde, installation en une commande). XAMPP correspond au cahier des charges.

## Option A – Docker (recommandé)

Prérequis : Docker Desktop (Windows / macOS) ou Docker Engine + Compose (Linux), Git.

```bash
git clone https://github.com/dgouissem/oasis-couleurs.git
cd oasis-couleurs
cp .env.example .env          # puis changer les mots de passe dans .env
docker compose up -d
./scripts/bootstrap.sh        # sous Windows : lancer depuis Git Bash ou WSL
```

| Service | Adresse |
|---|---|
| Site | http://localhost:8080 |
| Administration | http://localhost:8080/wp-admin |
| phpMyAdmin | http://localhost:8081 |
| E-mails capturés (Mailpit) | http://localhost:8025 |

Le thème enfant et l'extension sont montés depuis le dépôt : toute modification
dans VS Code est visible immédiatement.

Commandes utiles :

```bash
docker compose run --rm wpcli wp plugin list     # WP-CLI
docker compose logs -f wordpress                 # journaux
docker compose down                              # arrêt (données conservées)
docker compose down -v                           # arrêt + suppression des données locales
```

## Option B – XAMPP

1. Installer XAMPP avec PHP 8.1 ou plus (8.4 conseillé) depuis apachefriends.org.
2. Démarrer **Apache** et **MySQL** (MariaDB) depuis le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin et créer une base `oasis_wp`
   (interclassement `utf8mb4_unicode_ci`) et un utilisateur dédié.
4. Télécharger WordPress en français sur https://fr.wordpress.org/download/
   et le décompresser dans `xampp/htdocs/oasis-couleurs/`.
5. Lancer http://localhost/oasis-couleurs et suivre l'installation :
   préfixe de tables **`oc_`** (pas `wp_`).
6. Cloner ce dépôt ailleurs, puis copier (ou lier) :
   - `wp-content/themes/oasis-couleurs` → `htdocs/oasis-couleurs/wp-content/themes/`
   - `wp-content/plugins/printing-company-core` → `htdocs/oasis-couleurs/wp-content/plugins/`
7. Dans l'administration : installer le thème **GeneratePress**, puis activer
   **Oasis Couleurs** (thème enfant). Installer et activer **Polylang**,
   **The SEO Framework** et **UpdraftPlus**, puis **Printing Company Core**.
8. Réglages > Permaliens : « Titre de la publication ».
9. Réglages > Lecture : cocher « Demander aux moteurs de recherche de ne pas indexer ce site ».
10. Dans `wp-config.php`, ajouter avant « C'est tout » :
    ```php
    define( 'WP_ENVIRONMENT_TYPE', 'local' );
    define( 'WP_DEBUG', true );
    define( 'WP_DEBUG_LOG', true );
    define( 'WP_DEBUG_DISPLAY', false );
    define( 'DISALLOW_FILE_EDIT', true );
    ```

Astuce Windows : un lien symbolique évite de recopier les fichiers à chaque
modification (`mklink /D` dans une invite de commandes administrateur).

## Langues (Polylang)

Avec Docker, `scripts/bootstrap.sh` configure les trois langues (Français par défaut,
English, العربية) avec `wp pcc languages`, puis importe les contenus avec `wp pcc seed`.
Sous XAMPP, lancer ces deux commandes WP-CLI, ou suivre
[contenus et SEO](content-and-seo.md).
