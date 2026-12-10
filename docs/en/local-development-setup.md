# Local development environment setup

*Version française : [../fr/local-development-setup.md](../fr/local-development-setup.md)*

This guide explains how to install, configure and run the Oasis Couleurs WordPress site on a
development computer, starting from a clean environment.

Three methods are available. They produce the same site (same plugins, same `oc_` table
prefix, same FR / EN / AR content):

| Method | For whom | Guide |
|---|---|---|
| **Docker (recommended)** | everyone: one command, identical configuration for the whole team | [Docker deployment](docker-deployment.md) (summary in § 4) |
| **Native Linux** (Apache + PHP + MariaDB installed on the machine) | developers on Debian / Ubuntu who do not want Docker | § 5 |
| **XAMPP** (Windows / macOS) | method planned in the specifications, no command line required | § 6 |

Related guides: [Docker deployment](docker-deployment.md) ·
[OVHcloud deployment](ovhcloud-deployment.md) ·
[plugin and theme](plugin-and-theme.md) · [content and SEO](content-and-seo.md) ·
[database schema](database-schema.en.md).

## Contents

1. [What the repository contains](#1-what-the-repository-contains)
2. [Differences between local, Docker and production](#2-differences-between-local-docker-and-production)
3. [Prerequisites](#3-prerequisites)
4. [Method A – Docker (recommended)](#4-method-a--docker-recommended)
5. [Method B – Native Linux (Debian / Ubuntu)](#5-method-b--native-linux-debian--ubuntu)
6. [Method C – XAMPP (Windows / macOS)](#6-method-c--xampp-windows--macos)
7. [Configuration reference](#7-configuration-reference)
8. [Build, tests and tools](#8-build-tests-and-tools)
9. [Checking that everything works](#9-checking-that-everything-works)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. What the repository contains

The repository only versions **the project's own code**. WordPress, the parent theme and the
third-party plugins are installed separately and are never modified.

| Item | Location | Versioned |
|---|---|---|
| Child theme `oasis-couleurs` | `wp-content/themes/oasis-couleurs/` | yes |
| Business plugin `printing-company-core` | `wp-content/plugins/printing-company-core/` | yes |
| Local Docker environment | `docker-compose.yml`, `.env.example`, `config/php-uploads.ini`, `config/mu-plugins/` | yes |
| Installation script (Docker) | `scripts/bootstrap.sh` | yes |
| Going live | `scripts/prepare-ovh.sh`, `config/production/` | yes |
| Docker production (VPS) | `Dockerfile`, `docker-compose.prod.yml`, `.env.production.example`, `config/production/docker/`, `scripts/backup-docker-prod.sh` | yes |
| Tests without WordPress | `tests/unit.php`, `tests/content.php` | yes |
| Translation tools | `tools/i18n/` (Python 3, standard library) | yes |
| WordPress core, GeneratePress, Polylang, The SEO Framework, UpdraftPlus | installed from wordpress.org | no |
| `.env`, `wp-config.php`, media, SQL exports, `deploy/`, `backups/` | specific to each machine | no (`.gitignore`) |

**No Composer and no Node.js in the project.** The repository contains neither a
`composer.json` nor a `package.json`: the theme and plugin CSS and JavaScript are hand-written
and ready to serve, and the fonts are self-hosted in the theme. There is therefore **no asset
build step**. Composer is only useful, optionally, to run PHPCS (§ 8.3).

WordPress plugins used (all free and open source, details in the
[technical brief](technical-brief.md)):

| Plugin / theme | wordpress.org slug | Installed by `bootstrap.sh` | Role |
|---|---|---|---|
| GeneratePress (parent theme) | `generatepress` | yes | base of the child theme |
| Polylang | `polylang` | yes | FR (root), EN (`/en/`), AR (`/ar/`, RTL) |
| The SEO Framework | `autodescription` | yes | SEO, sitemap |
| UpdraftPlus | `updraftplus` | yes | backups |
| FluentSMTP | `fluent-smtp` | no: locally, emails go to Mailpit (Docker) | SMTP sending in production |

## 2. Differences between local, Docker and production

| Topic | Native local (Linux / XAMPP) | Local Docker (`docker-compose.yml`) | OVHcloud production |
|---|---|---|---|
| Address | `http://oasis.test` or `http://localhost/oasis-couleurs` | `http://localhost:8080` | `https://oasiscouleurs.com` |
| `WP_ENVIRONMENT_TYPE` | `local` | `local` | `production` |
| Debugging | `WP_DEBUG` + log | `WP_DEBUG` + log, `SCRIPT_DEBUG` | disabled |
| Emails | not sent (or a local tool of your choice) | captured by Mailpit | FluentSMTP + OVHcloud SMTP |
| Search engine indexing | disabled | disabled | enabled last |
| Child theme / plugin | symbolic link or copy from the repository | mounted from the repository | copied (FileZilla) or built into the Docker image |
| Database | the machine's MariaDB / MySQL | MariaDB 11.8 container | OVHcloud database (MySQL / MariaDB) or MariaDB container (VPS) |
| Quote attachments | `wp-content/uploads/pcc-private/` | same | outside `www/` (`PCC_PRIVATE_DIR`) |

## 3. Prerequisites

### 3.1 Software

| Software | Recommended version | Minimum | Required for | Check with |
|---|---|---|---|---|
| Git | recent | 2.x | all methods | `git --version` |
| Docker Engine + Compose v2 (or Docker Desktop) | recent | Compose v2 (`docker compose`) | method A | `docker --version` and `docker compose version` |
| PHP | **8.4** (the Docker image's and production's version) | 8.1 (plugin and theme requirement); WordPress recommends 8.3 or later | methods B and C; tests (§ 8) | `php -v` |
| MariaDB | **11.8** (as in Docker) | MariaDB 10.11 or MySQL 8.4 (WordPress recommendations) | methods B and C | `mariadb --version` or `mysql --version` |
| Apache | 2.4 with `mod_rewrite` | 2.4 | methods B and C | `apache2 -v` (Linux) / XAMPP panel |
| WordPress | latest stable (7.2 in December 2026) | 6.8 (plugin and theme `Requires at least`) | all | *Dashboard > Updates* or `wp core version` |
| WP-CLI | latest | 2.x | method B; optional in C (included in Docker) | `wp --info` |
| Python 3 | 3.10 or later | 3.8 | optional: translation tools (§ 8.2) | `python3 --version` |
| Composer | 2.x | 2.x | optional: PHPCS (§ 8.3) | `composer --version` |
| Node.js / npm | — | — | **not used** by the project | — |
| Nginx | — | — | **not used**: Apache everywhere (local, Docker, OVHcloud) to keep the same `.htaccess` rules | — |

### 3.2 PHP extensions

WordPress and the business plugin need: `mysqli`, `curl`, `dom`, `exif`,
`fileinfo` (checks the real type of files attached to quotes: **required**),
`gd` or `imagick` (thumbnails), `intl`, `mbstring` (Arabic text), `openssl`, `xml`,
`zip`, `sodium`. `opcache` is recommended. To run the tests (§ 8.3), the command-line PHP
needs `gd` and `fileinfo`.

Check:

```bash
php -m | grep -Ei 'mysqli|curl|dom|exif|fileinfo|gd|imagick|intl|mbstring|openssl|xml|zip|sodium|opcache'
```

The `wordpress:php8.4-apache` Docker image already provides all these extensions.

### 3.3 PHP settings

Project values (`config/php-uploads.ini`, identical in production):

```ini
upload_max_filesize = 16M
post_max_size = 20M
max_execution_time = 120
memory_limit = 256M
```

They allow the quote form attachments (5 files of 10 MB by default, adjustable in
*Oasis Couleurs > Settings*).

---

## 4. Method A – Docker (recommended)

Summary; the complete guide (architecture, volumes, reset, validation) is
[Docker deployment](docker-deployment.md).

```bash
git clone https://github.com/dgouissem/oasis-couleurs.git
cd oasis-couleurs
cp .env.example .env          # then change the passwords in .env
docker compose up -d
./scripts/bootstrap.sh        # on Windows: run from Git Bash or WSL
```

Expected result: the script ends with `✔ Prêt : http://localhost:8080 …`.

| Service | Address |
|---|---|
| Site | http://localhost:8080 |
| Administration | http://localhost:8080/wp-admin (`WP_ADMIN_USER` / `WP_ADMIN_PASSWORD` from `.env`) |
| phpMyAdmin | http://localhost:8081 |
| Captured emails (Mailpit) | http://localhost:8025 |

The child theme and the plugin are mounted from the repository: every change is visible
immediately (reload the page).

---

## 5. Method B – Native Linux (Debian / Ubuntu)

Example for **Debian 13**, which ships PHP 8.4 and MariaDB 11.8 in its repositories. On Ubuntu,
package names are the same but the PHP version depends on the Ubuntu release
(`apt-cache policy php` shows it; use at least 8.1, ideally 8.3 or later, and adapt `8.4` in the
commands).

### 5.1 Install the software

```bash
sudo apt update
sudo apt install -y git unzip curl apache2 mariadb-server \
  php8.4 libapache2-mod-php8.4 php8.4-mysql php8.4-curl php8.4-xml php8.4-mbstring \
  php8.4-intl php8.4-gd php8.4-imagick php8.4-zip php8.4-bcmath
sudo a2enmod rewrite headers expires
sudo systemctl enable --now apache2 mariadb
```

`fileinfo`, `exif`, `openssl`, `sodium`, `dom` and `opcache` are included in the
`php8.4-common` / `php8.4-opcache` packages installed automatically. Check with the command in § 3.2.

### 5.2 Install WP-CLI

```bash
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
php wp-cli.phar --info
chmod +x wp-cli.phar
sudo mv wp-cli.phar /usr/local/bin/wp
wp --info
```

### 5.3 Get the project

```bash
mkdir -p ~/projets && cd ~/projets
git clone https://github.com/dgouissem/oasis-couleurs.git
```

### 5.4 Prepare the database

```bash
sudo mariadb <<'SQL'
CREATE DATABASE oasis_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'oasis_wp'@'localhost' IDENTIFIED BY '[local-password]';
GRANT ALL PRIVILEGES ON oasis_wp.* TO 'oasis_wp'@'localhost';
FLUSH PRIVILEGES;
SQL
mariadb -u oasis_wp -p -e 'SELECT VERSION();'   # must print the version, without error
```

### 5.5 Install WordPress (French) and link the repository code

```bash
sudo mkdir -p /var/www/oasis.test
sudo chown "$USER":www-data /var/www/oasis.test
cd /var/www/oasis.test
wp core download --locale=fr_FR
wp config create --dbname=oasis_wp --dbuser=oasis_wp --dbpass='[local-password]' \
  --dbhost=localhost --dbprefix=oc_ --locale=fr_FR --extra-php <<'PHP'
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );
define( 'DISALLOW_FILE_EDIT', true );
PHP

# Project code: symbolic links to the repository (changes visible immediately)
ln -s ~/projets/oasis-couleurs/wp-content/themes/oasis-couleurs wp-content/themes/oasis-couleurs
ln -s ~/projets/oasis-couleurs/wp-content/plugins/printing-company-core wp-content/plugins/printing-company-core
```

The **`oc_`** prefix is mandatory (specifications § 14, and it is the one the go-live scripts
expect).

### 5.6 Apache virtual host and local domain

```bash
sudo tee /etc/apache2/sites-available/oasis.test.conf >/dev/null <<'APACHE'
<VirtualHost *:80>
    ServerName oasis.test
    DocumentRoot /var/www/oasis.test
    <Directory /var/www/oasis.test>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/oasis.test-error.log
    CustomLog ${APACHE_LOG_DIR}/oasis.test-access.log combined
</VirtualHost>
APACHE
sudo a2ensite oasis.test
echo '127.0.0.1 oasis.test' | sudo tee -a /etc/hosts
sudo apache2ctl configtest && sudo systemctl reload apache2
```

`AllowOverride All` is required: WordPress writes its permalink rules to `.htaccess`.
Apache must be able to read the symbolic links: your home folder must be traversable by
`www-data` (`chmod o+x ~ ~/projets`), otherwise use a copy (§ 6, step 6).

### 5.7 PHP settings

```bash
sudo cp ~/projets/oasis-couleurs/config/php-uploads.ini /etc/php/8.4/apache2/conf.d/90-oasis.ini
sudo systemctl reload apache2
php -r 'echo ini_get("upload_max_filesize"), PHP_EOL;'   # CLI; for Apache: Tools > Site Health
```

### 5.8 Install WordPress, the plugins and the content

Same steps as `scripts/bootstrap.sh`, run directly with WP-CLI:

```bash
cd /var/www/oasis.test
wp core install --url=http://oasis.test --title="Oasis Couleurs" \
  --admin_user=oc-admin --admin_password='[admin-password]' \
  --admin_email=admin@example.test --skip-email
wp language core install fr_FR en_GB ar --activate=fr_FR
wp theme install generatepress
wp theme activate oasis-couleurs
wp plugin install polylang autodescription updraftplus --activate
wp plugin activate printing-company-core
wp rewrite structure '/%postname%/' --hard
wp pcc languages     # Polylang: French (root), English (/en/), Arabic (/ar/, RTL)
wp pcc seed          # pages, 8 services, categories, menus, tagline, SEO + flagged demo content
wp option update blog_public 0   # no indexing locally
```

`wp pcc languages` and `wp pcc seed` are the project's initialisation commands (provided by the
`printing-company-core` plugin). There is **no other migration**: the plugin creates no
table, its data lives in the WordPress tables (see the
[database schema](database-schema.en.md)).

### 5.9 File permissions

```bash
cd /var/www/oasis.test
sudo chown -R "$USER":www-data .
find . -type d -exec chmod 775 {} +   # find and chown do not follow symbolic links
find . -type f -exec chmod 664 {} +
chmod 640 wp-config.php
```

Apache (`www-data`) must be able to write to `wp-content/uploads/`, `wp-content/languages/`,
`wp-content/upgrade/` and `wp-content/plugins/` (updates). The repository code (symbolic
links) keeps the permissions of your home folder.

Open http://oasis.test. Administration: http://oasis.test/wp-admin.

---

## 6. Method C – XAMPP (Windows / macOS)

1. Install XAMPP with PHP 8.1 or later (**8.4 advised**) from https://www.apachefriends.org/.
2. Start **Apache** and **MySQL** (MariaDB) from the XAMPP control panel.
3. Open http://localhost/phpmyadmin and create an `oasis_wp` database
   (collation `utf8mb4_unicode_ci`) and a dedicated user with all privileges on that
   database.
4. Download WordPress in French from https://fr.wordpress.org/download/
   and unzip it into `xampp/htdocs/oasis-couleurs/`.
5. Open http://localhost/oasis-couleurs and follow the installer:
   table prefix **`oc_`** (not `wp_`).
6. Clone this repository elsewhere, then copy (or link):
   - `wp-content/themes/oasis-couleurs` → `htdocs/oasis-couleurs/wp-content/themes/`
   - `wp-content/plugins/printing-company-core` → `htdocs/oasis-couleurs/wp-content/plugins/`

   Windows tip: a symbolic link avoids copying the files after every change
   (`mklink /D` in an **administrator** command prompt). macOS: `ln -s`.
7. In the administration: install the **GeneratePress** theme, then activate
   **Oasis Couleurs** (child theme). Install and activate **Polylang**,
   **The SEO Framework** and **UpdraftPlus**, then **Printing Company Core**.
8. *Settings > Permalinks*: "Post name".
9. *Settings > Reading*: tick "Discourage search engines from indexing this site".
10. In `wp-config.php`, add before "That's all, stop editing!" (French: « C'est tout ») :
    ```php
    define( 'WP_ENVIRONMENT_TYPE', 'local' );
    define( 'WP_DEBUG', true );
    define( 'WP_DEBUG_LOG', true );
    define( 'WP_DEBUG_DISPLAY', false );
    define( 'DISALLOW_FILE_EDIT', true );
    ```
11. PHP settings: in `xampp/php/php.ini`, set the values from § 3.3, then restart Apache.
12. Languages and content: run `wp pcc languages` then `wp pcc seed` with WP-CLI
    (install WP-CLI: https://wp-cli.org/), or follow [content and SEO](content-and-seo.md).

**Optional: local `oasis.test` domain with XAMPP.**

1. In `xampp/apache/conf/extra/httpd-vhosts.conf` (Windows) or
   `/Applications/XAMPP/etc/extra/httpd-vhosts.conf` (macOS), add (adapt the path):
   ```apache
   <VirtualHost *:80>
       ServerName oasis.test
       DocumentRoot "C:/xampp/htdocs/oasis-couleurs"
       <Directory "C:/xampp/htdocs/oasis-couleurs">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
   (On macOS, check that the `Include etc/extra/httpd-vhosts.conf` line in `httpd.conf` is
   not commented out.)
2. Add `127.0.0.1 oasis.test` to the hosts file
   (`C:\Windows\System32\drivers\etc\hosts` as administrator, or `/etc/hosts` on macOS).
3. Restart Apache, then replace the address in the database:
   `wp search-replace 'http://localhost/oasis-couleurs' 'http://oasis.test' --all-tables-with-prefix --precise`.

---

## 7. Configuration reference

### 7.1 `.env` file variables (local Docker)

Read by `docker-compose.yml`, `scripts/bootstrap.sh` and `scripts/prepare-ovh.sh`.
Template: `.env.example`. **Never commit `.env`.**

| Variable | Example | Role |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `oasis-couleurs` | prefix of containers and volumes |
| `DB_NAME`, `DB_USER` | `oasis_wp` | MariaDB database and user |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | `[password]` | MariaDB passwords (to change) |
| `DB_TABLE_PREFIX` | `oc_` | table prefix (do not use `wp_`) |
| `WP_PORT`, `PMA_PORT`, `MAILPIT_PORT` | `8080`, `8081`, `8025` | ports published on the computer |
| `WP_URL` | `http://localhost:8080` | local site address (also used for the address replacement in `prepare-ovh.sh`) |
| `WP_TITLE` | `"Oasis Couleurs"` | title at install time |
| `WP_ADMIN_USER`, `WP_ADMIN_PASSWORD`, `WP_ADMIN_EMAIL` | `oc-admin`, `[password]`, `admin@example.test` | first administrator account |

### 7.2 `wp-config.php` constants

| Constant | Local | Production | Role |
|---|---|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` | local database | OVHcloud database | database connection |
| `$table_prefix` | `oc_` | `oc_` | table prefix |
| `WP_ENVIRONMENT_TYPE` | `local` | `production` | enables the Mailpit plugin locally (Docker); `staging` for a pre-production site |
| `WP_DEBUG`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY` | `true`, `true`, `false` | `false` | log in `wp-content/debug.log` |
| `SCRIPT_DEBUG` | `true` | absent | non-minified core JS/CSS |
| `DISALLOW_FILE_EDIT` | `true` | `true` | no code editor in the administration |
| `FORCE_SSL_ADMIN` | absent | `true` | administration over HTTPS |
| `SMTP_HOST`, `SMTP_PORT` | `mailpit`, `1025` (Docker only) | absent | read by `config/mu-plugins/oc-local-mailpit.php` |
| `PCC_PRIVATE_DIR` | absent (default: `wp-content/uploads/pcc-private`) | path outside `www/` | private folder for quote attachments |
| `FLUENTMAIL_SMTP_USERNAME`, `FLUENTMAIL_SMTP_PASSWORD` | absent | SMTP email address and password | read by FluentSMTP ("Access Keys in Config File") |

### 7.3 Project-specific settings (in the administration)

- *Oasis Couleurs > Settings*: contact details, notification email, attachment limits.
- *Oasis Couleurs > Site appearance*: active style (CMYK, Prestige, Nature…).
- *Languages* (Polylang): French by default, "directory name" URLs (`/en/`, `/ar/`).
- Details: [plugin and theme](plugin-and-theme.md), [administration guide](administration-guide.md).

---

## 8. Build, tests and tools

### 8.1 Asset build

**None.** No `package.json`, no bundler: the files in
`wp-content/themes/oasis-couleurs/assets/` and in the plugin are served as they are. After a
CSS or JS change, reload the page (Ctrl+F5 to bypass the cache).

### 8.2 Interface translations

```bash
python3 tools/i18n/compile_mo.py wp-content/themes/oasis-couleurs/languages/fr_FR.po   # .po → .mo
python3 tools/i18n/extract.py <dossier> <domaine> <fichier.pot>                         # regenerate a .pot
```

### 8.3 Tests and code checks

```bash
php tests/unit.php      # checks without WordPress: attachments, forms, settings, colours, styles
php tests/content.php   # checks of the FR / EN / AR content
```

Expected result: `… checks, 0 failure(s)` for each.

PHPCS (optional, WordPress coding standards) — the repository has no `composer.json`, install
the tool outside the repository:

```bash
composer global require --dev wp-coding-standards/wpcs dealerdirect/phpcodesniffer-composer-installer
~/.config/composer/vendor/bin/phpcs --standard=WordPress wp-content/plugins/printing-company-core wp-content/themes/oasis-couleurs
```

(The `vendor/bin` path depends on the system: `composer global config bin-dir --absolute`.)

---

## 9. Checking that everything works

1. The home page is displayed in French; `/en/` in English; `/ar/` in Arabic, right to
   left.
2. The administration opens; *Plugins*: Polylang, The SEO Framework, UpdraftPlus and
   Printing Company Core active; *Appearance > Themes*: Oasis Couleurs active.
3. *Tools > Site Health > Info > Server*: PHP 8.1 or later; "Upload max filesize" 16 MB.
4. Run the local acceptance test described in [plugin and theme, § 6](plugin-and-theme.md#6-tests)
   (quote form, rejected attachment, private folder returning 403…).
5. `php tests/unit.php && php tests/content.php`: 0 failures.

---

## 10. Troubleshooting

### 10.1 Where to look

| Log | Docker | Native Linux | XAMPP |
|---|---|---|---|
| PHP / WordPress errors | `docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log` | `tail -f /var/www/oasis.test/wp-content/debug.log` | `htdocs/oasis-couleurs/wp-content/debug.log` |
| Web server | `docker compose logs -f wordpress` | `/var/log/apache2/oasis.test-error.log` | `xampp/apache/logs/error.log` |
| Database | `docker compose logs db` | `sudo journalctl -u mariadb` | `xampp/mysql/data/*.err` |

Test the database connection:

```bash
docker compose run --rm wpcli wp db check     # Docker
wp db check                                   # native Linux / XAMPP with WP-CLI
mariadb -u oasis_wp -p -h localhost oasis_wp -e 'SHOW TABLES;'
```

### 10.2 Common problems

| Symptom | Probable cause | Solution |
|---|---|---|
| "Error establishing a database connection" | wrong credentials, MariaDB stopped | check `wp-config.php` (or `.env`); start MariaDB; `wp db check` |
| WordPress installation screen although the database exists | prefix other than `oc_` | fix `$table_prefix` |
| The Oasis Couleurs theme is "broken" / missing | GeneratePress (parent) not installed | `wp theme install generatepress` |
| 404 on every page except the home page | `mod_rewrite` missing or `AllowOverride None` | `sudo a2enmod rewrite`, `AllowOverride All`, *Settings > Permalinks > Save* |
| `/en/` or `/ar/` returns 404 | languages not configured | `wp pcc languages` then *Settings > Permalinks > Save* |
| Attachments rejected ("file type") for valid files | PHP `fileinfo` extension missing | install / enable it in `php.ini` |
| Large uploads impossible | PHP limits | values from § 3.3 |
| Port 8080 already in use (Docker) | other software | change `WP_PORT` in `.env`, then `docker compose up -d` |
| `bootstrap.sh`: "Fichier .env manquant" | `.env` not created | `cp .env.example .env` |
| `bootstrap.sh` fails on `wp plugin install` | no access to wordpress.org | check the Internet connection or proxy |
| Symbolic links ignored (403) | home folder not traversable by Apache | `chmod o+x ~ ~/projets`, or copy the folders |
| Blank page | fatal PHP error | read `wp-content/debug.log` |
| No emails (Docker) | Mailpit | open http://localhost:8025; check `WP_ENVIRONMENT_TYPE` = `local` |

More cases: [Docker deployment, § 10](docker-deployment.md#10-troubleshooting) and
[backup and maintenance, § 9](backup-and-maintenance.md#9-common-problems).
