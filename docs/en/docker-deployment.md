# Docker deployment (local development and production image)

*Version française : [../fr/docker-deployment.md](../fr/docker-deployment.md)*

This guide explains how to run the Oasis Couleurs WordPress site with Docker and Docker
Compose: the **local development environment** (`docker-compose.yml`, existing since step 1)
and the **production Docker configuration** (`Dockerfile`, `docker-compose.prod.yml`) used for
an OVHcloud VPS or Public Cloud instance.

Related guides: [local setup (all methods)](local-development-setup.md) ·
[OVHcloud deployment](ovhcloud-deployment.md) (including
[Docker deployment on a VPS](ovhcloud-deployment.md#7-option-c--docker-on-a-vps-or-public-cloud)) ·
[backup and maintenance](backup-and-maintenance.md).

## Contents

1. [Two separate configurations](#1-two-separate-configurations)
2. [Architecture](#2-architecture)
3. [Configuration files](#3-configuration-files)
4. [Installing Docker Engine and Docker Compose](#4-installing-docker-engine-and-docker-compose)
5. [Local installation and start-up](#5-local-installation-and-start-up)
6. [Day-to-day work with Docker](#6-day-to-day-work-with-docker)
7. [Stop, remove, rebuild: what keeps the data](#7-stop-remove-rebuild-what-keeps-the-data)
8. [Validating the environment](#8-validating-the-environment)
9. [Production Docker configuration](#9-production-docker-configuration)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. Two separate configurations

| | Local development | Production (VPS / Public Cloud) |
|---|---|---|
| Compose file | `docker-compose.yml` | `docker-compose.prod.yml` |
| Variables | `.env` (template `.env.example`) | `.env.production` (template `.env.production.example`) |
| WordPress image | official `wordpress:php8.4-apache`, **no build** | `oasis-couleurs-wordpress` image **built** by the `Dockerfile` (same base + theme + plugin + production PHP) |
| Project code | **mounted** from the repository (changes are immediate) | **copied into the image** (an update = rebuild the image) |
| Services | WordPress, MariaDB, phpMyAdmin, Mailpit, WP-CLI | WordPress, MariaDB, Caddy (HTTPS proxy), WP-CLI |
| Published ports | 8080 (site), 8081 (phpMyAdmin), 8025 (Mailpit) | 80 and 443 (Caddy) only |
| HTTPS | no | yes, automatic Let's Encrypt (Caddy) |
| Debugging | `WP_DEBUG`, log, `SCRIPT_DEBUG` | disabled; PHP errors in the container logs |
| Emails | captured by Mailpit | FluentSMTP to a real SMTP server (OVHcloud) |
| Database exposed | no (port 3306 internal); access via phpMyAdmin | no, isolated internal network, no phpMyAdmin |

> **Security:** never run `docker-compose.yml` on a public server. It publishes phpMyAdmin,
> Mailpit and a site in debug mode, with the example passwords.

The default production hosting remains **OVHcloud Web Hosting** (without Docker, see
[OVHcloud deployment](ovhcloud-deployment.md)). The production Docker configuration is the
option for a VPS; it was added for that case and is not needed for Web Hosting.

---

## 2. Architecture

### 2.1 Local development (`docker-compose.yml`)

```mermaid
flowchart LR
    dev["Developer's browser"]
    repo[/"Git repository: child theme + plugin"/]
    subgraph compose["docker-compose.yml: default network oasis-couleurs_default"]
        wp["wordpress<br/>wordpress:php8.4-apache<br/>port 8080"]
        db[("db<br/>mariadb:11.8<br/>internal port 3306")]
        pma["phpmyadmin<br/>phpmyadmin:5<br/>port 8081"]
        mp["mailpit<br/>axllent/mailpit<br/>port 8025"]
        cli["wpcli (tools profile)<br/>wordpress:cli-php8.4"]
    end
    vdb[("db_data volume")]
    vcore[("wp_core volume")]
    dev -->|"http://localhost:8080"| wp
    dev -->|"http://localhost:8081"| pma
    dev -->|"http://localhost:8025"| mp
    wp -->|"MySQL 3306"| db
    pma -->|"MySQL 3306"| db
    cli -->|"MySQL 3306"| db
    wp -->|"SMTP 1025"| mp
    repo -.->|"mount"| wp
    repo -.->|"mount"| cli
    db --- vdb
    wp --- vcore
    cli --- vcore
```

| Service | Image | Role | Published port | Data |
|---|---|---|---|---|
| `wordpress` | `wordpress:php8.4-apache` | PHP 8.4 + Apache, serves the site | `${WP_PORT:-8080}` → 80 | `wp_core` volume (`/var/www/html`) + repository mounts |
| `db` | `mariadb:11.8` | database, built-in health check | none | `db_data` volume (`/var/lib/mysql`) |
| `phpmyadmin` | `phpmyadmin:5` | database administration | `${PMA_PORT:-8081}` → 80 | none |
| `mailpit` | `axllent/mailpit:latest` | captures every email sent by WordPress | `${MAILPIT_PORT:-8025}` → 8025 | none (memory) |
| `wpcli` | `wordpress:cli-php8.4` | WP-CLI on demand (`profiles: ["tools"]`, does not start with `up`) | none | same volumes as `wordpress` |

No reverse proxy locally: Apache answers directly on port 8080. No Redis (the project uses no
object cache) and no Nginx (Apache, as on OVHcloud Web Hosting, so that the `.htaccess` rules
are the same everywhere).

### 2.2 Production (`docker-compose.prod.yml`)

```mermaid
flowchart LR
    visitor["Visitors"]
    smtp["SMTP server<br/>smtp.mail.ovh.net:465"]
    subgraph host["OVHcloud server: VPS or Public Cloud"]
        subgraph front["frontend network"]
            caddy["caddy<br/>caddy:2<br/>ports 80 and 443"]
        end
        subgraph back["backend network, internal: true"]
            db[("db<br/>mariadb:11.8")]
        end
        wp["wordpress<br/>oasis-couleurs-wordpress<br/>built by the Dockerfile"]
        vdb[("db_data")]
        vhtml[("wp_html")]
        vpriv[("pcc_private")]
        vcaddy[("caddy_data, caddy_config")]
    end
    visitor -->|"HTTPS 443, HTTP 80 to HTTPS"| caddy
    caddy -->|"HTTP 80, X-Forwarded-For/Proto"| wp
    wp -->|"MySQL 3306"| db
    wp -->|"SMTP"| smtp
    db --- vdb
    wp --- vhtml
    wp --- vpriv
    caddy --- vcaddy
```

| Service | Role | Networks | Published port | Volumes |
|---|---|---|---|---|
| `caddy` | reverse proxy, Let's Encrypt certificates (automatic issuance and renewal), `www` and HTTP → HTTPS redirects, security headers, compression, blocking of sensitive files | `frontend` | 80, 443 | `caddy_data` (certificates), `caddy_config` |
| `wordpress` | project image: WordPress + child theme + plugin, production PHP | `frontend` (Internet access: updates, SMTP) and `backend` | none | `wp_html` (`/var/www/html`), `pcc_private` (`/var/www/pcc-private`) |
| `db` | MariaDB 11.8 | `backend` only (`internal: true`: no access from or to the Internet) | none | `db_data` |
| `wpcli` | WP-CLI on demand (`tools` profile) | `frontend` and `backend` | none | `wp_html`, `pcc_private` |

All services have `restart: unless-stopped` (automatic restart after a crash or a server
reboot) and capped logs (`json-file`, 5 files of 10 MB).

---

## 3. Configuration files

| File | Status | Role |
|---|---|---|
| `docker-compose.yml` | existing (step 1) | local environment |
| `.env.example` | existing | template of the local variables |
| `config/php-uploads.ini` | existing | PHP limits (16 MB per file, 20 MB per upload) mounted locally |
| `config/mu-plugins/oc-local-mailpit.php` | existing | sends emails to Mailpit when `WP_ENVIRONMENT_TYPE` = `local` |
| `scripts/bootstrap.sh` | existing | installs WordPress, languages, theme, plugins and content in local Docker |
| `scripts/prepare-ovh.sh` | existing | prepares the go-live package from local Docker |
| `Dockerfile` | **added** | production image |
| `.dockerignore` | **added** | reduces the build context, excludes `.env*`, `deploy/`, `backups/` |
| `docker-compose.prod.yml` | **added** | production services |
| `.env.production.example` | **added** | template of the production variables |
| `config/production/docker/oasis-entrypoint.sh` | **added** | copies the theme and plugin from the image into the volume, prepares `pcc-private` |
| `config/production/docker/php-production.ini` | **added** | production PHP (limits, no error display, secure cookies) |
| `config/production/docker/Caddyfile` | **added** | HTTPS reverse proxy |
| `scripts/backup-docker-prod.sh` | **added** | database + files backup of the Docker production |

### 3.1 Local variables (`.env`)

See [local setup, § 7.1](local-development-setup.md#71-env-file-variables-local-docker).
The `wp-config.php` file is generated **automatically** by the WordPress image from the
`WORDPRESS_*` variables in `docker-compose.yml` (with random secret keys), on first start, in
the `wp_core` volume. Local constants added by `WORDPRESS_CONFIG_EXTRA`:
`WP_ENVIRONMENT_TYPE=local`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY=false`, `SCRIPT_DEBUG`,
`DISALLOW_FILE_EDIT`, `SMTP_HOST=mailpit`, `SMTP_PORT=1025`.

### 3.2 Local volumes and mounts

| Mount | Type | Content | Persistent |
|---|---|---|---|
| `db_data:/var/lib/mysql` | named volume | database | yes, until `docker compose down -v` |
| `wp_core:/var/www/html` | named volume | WordPress core, `wp-config.php`, third-party plugins and theme, translations, media (`uploads`) | yes, until `down -v` |
| `./wp-content/themes/oasis-couleurs` | repository mount | child theme | it is the Git repository |
| `./wp-content/plugins/printing-company-core` | repository mount | business plugin | it is the Git repository |
| `./config/php-uploads.ini` | mount, read-only | PHP settings | — |
| `./config/mu-plugins` | mount, read-only | Mailpit plugin (local only) | — |

### 3.3 Permissions

- Apache and WP-CLI run as the `www-data` user (UID/GID **33**): the `wpcli` service is
  declared with `user: "33:33"` so that the files it creates (plugins, translations) belong
  to the same user as Apache.
- Mounted repository files keep your machine's owner; WordPress only needs to **read**
  them. On Linux, they must be world-readable (`chmod -R a+rX wp-content/themes/oasis-couleurs wp-content/plugins/printing-company-core` if needed).
- Do not run `docker compose run wpcli` with `--user root`: the files it creates would then
  not be writable by Apache.

---

## 4. Installing Docker Engine and Docker Compose

**Windows / macOS**: install **Docker Desktop** (https://docs.docker.com/desktop/), which
includes Docker Engine and Compose v2. On Windows, enable the WSL 2 engine and run the scripts
from **WSL** or **Git Bash**.

**Linux (Debian / Ubuntu)** — official Docker repository:

```bash
sudo apt update && sudo apt install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
. /etc/os-release
sudo curl -fsSL "https://download.docker.com/linux/${ID}/gpg" -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/${ID} ${VERSION_CODENAME} stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker "$USER"    # then log out / log back in
```

`${ID}` is `debian` or `ubuntu` (read from `/etc/os-release`).

Check:

```bash
docker --version
docker compose version      # Compose v2: "docker compose" (with a space)
docker run --rm hello-world
```

Expected result: versions displayed and the "Hello from Docker!" message.

---

## 5. Local installation and start-up

1. **Get the project**
   ```bash
   git clone https://github.com/dgouissem/oasis-couleurs.git
   cd oasis-couleurs
   ```
2. **Configure the variables**
   ```bash
   cp .env.example .env
   ```
   Change at least `DB_PASSWORD`, `DB_ROOT_PASSWORD` and `WP_ADMIN_PASSWORD`. Change the ports
   if 8080, 8081 or 8025 are already in use.
3. **Build the images**: nothing to build locally (official images). Download the images in
   advance (optional):
   ```bash
   docker compose pull
   ```
4. **Start the containers**
   ```bash
   docker compose up -d
   ```
   Expected result: `db`, `wordpress`, `phpmyadmin`, `mailpit` in the *Started* state;
   `wordpress` waits until `db` is *healthy*.
5. **Initialise the database**: MariaDB creates the `DB_NAME` database and the `DB_USER` user
   when the `db_data` volume is first started (`MARIADB_*` variables). Nothing to do.
6. **Install and configure WordPress**
   ```bash
   ./scripts/bootstrap.sh
   ```
   The script waits for `wp-config.php`, installs WordPress, the `fr_FR`, `en_GB` and `ar`
   languages, GeneratePress, activates the child theme, installs Polylang, The SEO Framework
   and UpdraftPlus, activates the business plugin, sets the permalinks, runs
   `wp pcc languages` then `wp pcc seed` and disables indexing. It can safely be run again
   (WordPress is not reinstalled if it already is). Internet access to wordpress.org is
   required.
7. **Open the site**: http://localhost:8080; administration http://localhost:8080/wp-admin
   (`WP_ADMIN_USER` / `WP_ADMIN_PASSWORD`).
8. **Database administration**: http://localhost:8081 (phpMyAdmin), user `DB_USER` and
   `DB_PASSWORD` (or `root` and `DB_ROOT_PASSWORD`).
9. **Status and logs**
   ```bash
   docker compose ps
   docker compose logs -f wordpress      # Ctrl+C to quit
   docker compose logs --tail=100 db
   ```
10. **Stop, restart, rebuild, clean up**: see § 7.

Emails sent by the site (forms): http://localhost:8025.

---

## 6. Day-to-day work with Docker

### 6.1 Source code synchronisation

The child theme and the plugin are **mounts** of the repository: edit the files in the
editor, reload the page. No copy, no restart. PHP files are re-read on each request (OPcache
revalidates files locally).

### 6.2 Dependencies and assets

- Third-party plugins and themes: `docker compose run --rm wpcli wp plugin install <slug> --activate`.
  They go into the `wp_core` volume, not into the repository.
- No Composer and no npm: **no asset build** (see
  [local setup, § 8](local-development-setup.md#8-build-tests-and-tools)).
- Tests: `php tests/unit.php && php tests/content.php` on the machine (PHP with `gd` and
  `fileinfo`), or without local PHP, with the already downloaded WordPress image:
  ```bash
  docker run --rm -v "$PWD":/app -w /app --entrypoint sh wordpress:php8.4-apache -c 'php tests/unit.php && php tests/content.php'
  ```

### 6.3 WP-CLI

```bash
docker compose run --rm wpcli wp plugin list
docker compose run --rm wpcli wp pcc seed           # re-import the initial content
docker compose run --rm wpcli wp pcc demo hide      # hide the demo content
```

### 6.4 Database persistence

The database lives in the `db_data` volume: it survives `docker compose down`, `restart`,
`up --force-recreate` and image updates. It is only deleted by `docker compose down -v` or
`docker volume rm`.

### 6.5 Exporting and importing the database

```bash
mkdir -p backups
# Export (file ignored by Git)
docker compose exec -T db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --default-character-set=utf8mb4 "$MARIADB_DATABASE"' > backups/local.sql

# Import (replaces the tables with the same name)
docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < backups/local.sql
```

The passwords are read **inside the container** (`MARIADB_*` variables): they do not appear
in the terminal history.

Import a production database locally, then replace the addresses (safe for serialised
data):

```bash
docker compose run --rm wpcli wp search-replace 'https://oasiscouleurs.com' 'http://localhost:8080' --all-tables-with-prefix --precise
docker compose run --rm wpcli wp search-replace 'https:\/\/oasiscouleurs.com' 'http:\/\/localhost:8080' --all-tables-with-prefix --precise
docker compose run --rm wpcli wp option update blog_public 0
```

Warning: a production database contains **personal data** (quote requests). Delete it from
the computer after use.

To **export to production** (OVHcloud Web Hosting), use `./scripts/prepare-ovh.sh`: see
[OVHcloud deployment, § 5.3](ovhcloud-deployment.md#53-preparing-the-go-live-package).

### 6.6 Debugging

- WordPress log: `docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log`.
- Apache / PHP logs: `docker compose logs -f wordpress`.
- Shell in the container: `docker compose exec wordpress bash`.
- SQL queries: phpMyAdmin (http://localhost:8081) or
  `docker compose exec db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'`.
- Xdebug is not included (possible improvement: a derived image with `pecl install xdebug`,
  local only).

### 6.7 Updating the containers

```bash
docker compose pull          # new image versions (PHP, Apache, MariaDB, phpMyAdmin, Mailpit)
docker compose up -d         # recreates the containers whose image changed; data kept
docker image prune           # removes old unused images
```

**WordPress core is not updated by the image**: it lives in the `wp_core` volume. Update it
with WP-CLI or the administration:

```bash
docker compose run --rm wpcli wp core update
docker compose run --rm wpcli wp plugin update --all
docker compose run --rm wpcli wp language core update
```

Moving to a new **major** MariaDB version: export the database first (§ 6.5).

### 6.8 Resetting the environment

Start again from a fresh site (**deletes the local database and media**):

```bash
docker compose down -v
docker compose up -d
./scripts/bootstrap.sh
```

---

## 7. Stop, remove, rebuild: what keeps the data

| Command | Effect | Database (`db_data`) | WordPress, media (`wp_core`) | Repository code |
|---|---|---|---|---|
| `docker compose stop` | stops the containers | kept | kept | intact |
| `docker compose start` / `restart` | restarts the existing containers | kept | kept | intact |
| `docker compose down` | stops **and removes** containers and network | kept | kept | intact |
| `docker compose up -d --force-recreate` | recreates the containers | kept | kept | intact |
| `docker compose pull && docker compose up -d` | updates the images | kept | kept | intact |
| `docker compose build` | rebuilds an image (production only, § 9) | kept | kept | intact |
| `docker compose down -v` | also removes the **volumes** | **LOST** | **LOST** | intact |
| `docker volume rm oasis-couleurs_db_data` | removes a volume | **LOST** | — | intact |
| `docker system prune -a --volumes` | cleans all of Docker (every application) | **LOST** (if containers are stopped) | **LOST** | intact |

> **Before any command with `-v`, `volume rm` or `prune --volumes`: export the database
> (§ 6.5).** On a production server, never use them without a verified backup.

---

## 8. Validating the environment

| Check | Command | Expected result |
|---|---|---|
| Container health | `docker compose ps` | `db` and `mailpit` *(healthy)*; `wordpress` and `phpmyadmin` *Up* |
| Compose configuration | `docker compose config -q` | no output, exit code 0 |
| Site available | `curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/` | `200` |
| WordPress installed | `docker compose run --rm wpcli wp core is-installed && echo OK` | `OK` |
| Database connection | `docker compose run --rm wpcli wp db check` | `Success: Database checked.` |
| Internal name resolution | `docker compose exec wordpress getent hosts db` | an IP address followed by `db` |
| Table prefix | `docker compose run --rm wpcli wp db prefix` | `oc_` |
| Active plugins | `docker compose run --rm wpcli wp plugin list --status=active` | polylang, autodescription, updraftplus, printing-company-core |
| Polylang languages | `docker compose run --rm wpcli wp eval 'echo implode(",", pll_languages_list());'` | `fr,en,ar` |
| Emails | submit the contact form then open http://localhost:8025 | the message appears |
| Persistence | `docker compose down && docker compose up -d`, then reload the site | content and settings unchanged |
| Logs | `docker compose logs --tail=50 wordpress` | no `PHP Fatal error` |

---

## 9. Production Docker configuration

This section describes the files. The server steps (OVHcloud VPS, DNS, firewall, go-live) are
in [OVHcloud deployment, § 7](ovhcloud-deployment.md#7-option-c--docker-on-a-vps-or-public-cloud).

### 9.1 Image (`Dockerfile`)

- Base: `wordpress:php8.4-apache` (build argument `WORDPRESS_IMAGE` to change it), the same as
  locally: PHP 8.4, Apache, all required PHP extensions, OPcache, and `mod_remoteip` already
  configured to read the visitors' real address behind the proxy (essential for the form
  rate limiting).
- Adds `config/production/docker/php-production.ini`, the child theme and the plugin (in
  `/opt/oasis-couleurs/`), and the `oasis-entrypoint.sh` entrypoint.
- Health check: `curl` on `/wp-includes/images/blank.gif`.

On every start, `oasis-entrypoint.sh` replaces the child theme and the plugin in the
`wp_html` volume with the image's version, prepares `/var/www/pcc-private` (owner
`www-data`, mode 750), then runs the official WordPress entrypoint (copies the core on first
start, generates `wp-config.php` from the `WORDPRESS_*` variables).

### 9.2 Production variables (`.env.production`)

```bash
cp .env.production.example .env.production
chmod 600 .env.production
openssl rand -base64 32     # run once per password
```

| Variable | Role |
|---|---|
| `COMPOSE_PROJECT_NAME`, `IMAGE_TAG` | Compose project name; tag of the built image (e.g. date or commit, to roll back) |
| `DOMAIN` | main domain without `https://` or `www` (e.g. `oasiscouleurs.com`) |
| `ACME_EMAIL` | Let's Encrypt contact email |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `DB_TABLE_PREFIX` | MariaDB database (prefix `oc_`) |
| `SMTP_USERNAME`, `SMTP_PASSWORD` | SMTP credentials read by FluentSMTP |

WordPress constants set by `docker-compose.prod.yml` (`WORDPRESS_CONFIG_EXTRA`):
`WP_ENVIRONMENT_TYPE=production`, `DISALLOW_FILE_EDIT`, `FORCE_SSL_ADMIN`,
`WP_POST_REVISIONS=15`, `AUTOSAVE_INTERVAL=120`, `PCC_PRIVATE_DIR=/var/www/pcc-private`,
`FLUENTMAIL_SMTP_USERNAME` / `FLUENTMAIL_SMTP_PASSWORD` (read from the `SMTP_*` variables).
`WP_DEBUG` stays `false` (`WORDPRESS_DEBUG` variable not set). The secret keys (`AUTH_KEY`…)
are generated randomly on first start and kept in `wp-config.php`, in the `wp_html` volume.

Variables are read only from `.env.production` thanks to `--env-file`; the local `.env` is
never used in production. **Never commit `.env.production`** (ignored by Git and excluded from
the image by `.dockerignore`).

### 9.3 Production commands

All commands are run at the root of the repository cloned on the server. To shorten them:

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
```

| Action | Command |
|---|---|
| Check the configuration | `dcp config -q` |
| Build the image and start | `dcp up -d --build` |
| Status | `dcp ps` |
| Logs | `dcp logs -f --tail=100 wordpress` (or `caddy`, `db`) |
| WP-CLI | `dcp run --rm wpcli wp plugin list` |
| Restart a service | `dcp restart wordpress` |
| Stop (data kept) | `dcp down` |

### 9.4 Production volumes

| Volume | Content | To back up |
|---|---|---|
| `db_data` | MariaDB database | **yes** (SQL export) |
| `wp_html` | WordPress core, `wp-config.php` (secret keys), third-party plugins, translations, media | **yes** (`wp-config.php` and `wp-content`) |
| `pcc_private` | quote request attachments (personal data) | **yes** |
| `caddy_data` | TLS certificates and ACME account | optional (recreated automatically) |
| `caddy_config` | Caddy internal configuration | no |

### 9.5 Updating the code in production

```bash
git pull
IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build
```

or change `IMAGE_TAG` in `.env.production`. Only the `wordpress` container is recreated; the
new entrypoint copies the updated theme and plugin into the volume. Rollback: set the previous
`IMAGE_TAG` back (the previous image stays available until it is removed) then `dcp up -d`.

WordPress core and third-party plugins are updated as on classic hosting (administration or
`dcp run --rm wpcli wp core update`), because they live in the `wp_html` volume. Rebuild the
image regularly (`dcp build --pull && dcp up -d`) to receive PHP and Apache fixes.

### 9.6 Backup and restore

```bash
./scripts/backup-docker-prod.sh           # creates backups/YYYY-MM-DD_HHMM/
```

The script exports the database (`base.sql.gz`) and archives `wp-config.php`, `wp-content`
(without `updraft/`, `cache/`, `upgrade/`) and `pcc-private` (`fichiers.tar.gz`), checks the
archives and deletes those older than 14 days (`KEEP_DAYS`). Backups stay **on the server**:
copy them elsewhere (see [OVHcloud deployment, § 8.1](ovhcloud-deployment.md#81-backups)).

Daily schedule (crontab of the user who manages Docker):

```cron
30 3 * * * cd /opt/oasis-couleurs && ./scripts/backup-docker-prod.sh >> backups/backup.log 2>&1
```

Restore (replaces the current database and files):

```bash
B=backups/AAAA-MM-JJ_HHMM
gunzip -c "$B/base.sql.gz" | dcp exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
dcp exec -T wordpress tar -C /var/www -xzf - < "$B/fichiers.tar.gz"
dcp restart wordpress
```

### 9.7 What is never in production

phpMyAdmin, Mailpit, `config/mu-plugins/oc-local-mailpit.php`, `WP_DEBUG`, ports 3306, 8080,
8081 and 8025, and the local `.env` passwords. To query the database occasionally:
`dcp exec db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'`, or an
SSH tunnel to a local tool, never a published port.

---

## 10. Troubleshooting

| Symptom | Probable cause | Solution |
|---|---|---|
| `bind: address already in use` at start-up | port 8080, 8081 or 8025 already taken | change `WP_PORT`, `PMA_PORT` or `MAILPIT_PORT` in `.env` |
| `wordpress` keeps waiting | `db` not *healthy* yet (first start: 20 to 60 s) | `docker compose logs db` |
| "Error establishing a database connection" after changing `DB_PASSWORD` | MariaDB only reads the `MARIADB_*` variables when the volume is **created** | set the old password back, or change it inside MariaDB (`ALTER USER`), or reset (§ 6.8) |
| `bootstrap.sh` loops on "Attente de WordPress…" | `wordpress` container stopped or failing | `docker compose ps`, `docker compose logs wordpress` |
| `wp plugin install` fails | no access to wordpress.org (proxy, firewall) | check the workstation's connection; `docker compose run --rm wpcli wp cli info` |
| Files created by WP-CLI not writable | `wpcli` run as root | run again without `--user root`; `docker compose exec wordpress chown -R www-data:www-data /var/www/html/wp-content` |
| Theme changes not visible | browser cache | Ctrl+F5; check the mount: `docker compose exec wordpress ls -la /var/www/html/wp-content/themes/oasis-couleurs` |
| No emails in Mailpit | `WP_ENVIRONMENT_TYPE` other than `local`, or an active SMTP plugin taking over | check `docker compose run --rm wpcli wp eval 'echo wp_get_environment_type();'` |
| Windows: `bootstrap.sh`: `bad interpreter` or `\r` | Windows line endings | run from WSL; `git config core.autocrlf input` then clone again |
| Production: certificate not obtained | DNS does not point to the server, ports 80/443 closed | `dcp logs caddy`; check DNS and firewall ([OVHcloud, § 7](ovhcloud-deployment.md#7-option-c--docker-on-a-vps-or-public-cloud)) |
| Production: "too many redirects" | an extra proxy in front of Caddy (CDN) | Caddy must receive the traffic directly, or set the CDN to "Full (strict)" |
| Production: forms blocked "too many submissions" for everyone | real IP address not forwarded | check in `dcp logs wordpress` that visitor IPs (not Caddy's) appear; do not remove `mod_remoteip` |
