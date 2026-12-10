# Setting up the local environment

*Version française : [../local-setup.md](../local-setup.md)*

Two equivalent options. Docker is recommended (same configuration for everyone,
installed with one command). XAMPP matches the specification.

## Option A – Docker (recommended)

Requirements: Docker Desktop (Windows / macOS) or Docker Engine + Compose (Linux), Git.

```bash
git clone https://github.com/dgouissem/oasis-couleurs.git
cd oasis-couleurs
cp .env.example .env          # then change the passwords in .env
docker compose up -d
./scripts/bootstrap.sh        # on Windows: run it from Git Bash or WSL
```

| Service | Address |
|---|---|
| Site | http://localhost:8080 |
| Administration | http://localhost:8080/wp-admin |
| phpMyAdmin | http://localhost:8081 |
| Captured emails (Mailpit) | http://localhost:8025 |

The child theme and the plugin are mounted from the repository: any change made
in VS Code shows up immediately.

Useful commands:

```bash
docker compose run --rm wpcli wp plugin list     # WP-CLI
docker compose logs -f wordpress                 # logs
docker compose down                              # stop (data kept)
docker compose down -v                           # stop + delete the local data
```

## Option B – XAMPP

1. Install XAMPP with PHP 8.1 or later (8.4 recommended) from apachefriends.org.
2. Start **Apache** and **MySQL** (MariaDB) from the XAMPP control panel.
3. Open http://localhost/phpmyadmin and create a database `oasis_wp`
   (collation `utf8mb4_unicode_ci`) and a dedicated user.
4. Download WordPress in French from https://fr.wordpress.org/download/
   and unzip it into `xampp/htdocs/oasis-couleurs/`.
5. Open http://localhost/oasis-couleurs and follow the installer:
   table prefix **`oc_`** (not `wp_`).
6. Clone this repository somewhere else, then copy (or link):
   - `wp-content/themes/oasis-couleurs` → `htdocs/oasis-couleurs/wp-content/themes/`
   - `wp-content/plugins/printing-company-core` → `htdocs/oasis-couleurs/wp-content/plugins/`
7. In the administration: install the **GeneratePress** theme, then activate
   **Oasis Couleurs** (child theme). Install and activate **Polylang**,
   **The SEO Framework** and **UpdraftPlus**, then **Printing Company Core**.
8. Settings > Permalinks: "Post name".
9. Settings > Reading: tick "Discourage search engines from indexing this site".
10. In `wp-config.php`, add before "That's all, stop editing!":
    ```php
    define( 'WP_ENVIRONMENT_TYPE', 'local' );
    define( 'WP_DEBUG', true );
    define( 'WP_DEBUG_LOG', true );
    define( 'WP_DEBUG_DISPLAY', false );
    define( 'DISALLOW_FILE_EDIT', true );
    ```

Windows tip: a symbolic link avoids copying the files again after each change
(`mklink /D` in an administrator command prompt).

## Languages (Polylang)

With Docker, `scripts/bootstrap.sh` sets up the three languages (French by default,
English, العربية) with `wp pcc languages`, then imports the content with `wp pcc seed`.
With XAMPP, run these two WP-CLI commands, or follow
[content and SEO](content-and-seo.md).
