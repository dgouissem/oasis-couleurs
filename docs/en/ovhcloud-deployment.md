# Going live on OVHcloud (production)

*Version française : [../fr/ovhcloud-deployment.md](../fr/ovhcloud-deployment.md)*

This guide explains how to move from the local site (Docker, native Linux or XAMPP) to the
public site **https://oasiscouleurs.com** on OVHcloud, then how to operate it. It covers three
options:

- **Option A (recommended)**: OVHcloud Web Hosting, files uploaded with FileZilla (§ 5). It is
  the target of the specifications and the one the repository tools were written for
  (`scripts/prepare-ovh.sh`, `config/production/`).
- **Option B**: OVHcloud VPS or Public Cloud instance, without Docker (Apache, PHP-FPM,
  MariaDB installed on the server) (§ 6).
- **Option C**: OVHcloud VPS or Public Cloud instance, with Docker
  (`docker-compose.prod.yml`) (§ 7).

Before starting, read the [go-live checklist](go-live-checklist.md).
Related guides: [local setup](local-development-setup.md) ·
[Docker deployment](docker-deployment.md) ·
[backup and maintenance](backup-and-maintenance.md) ·
[administration guide](administration-guide.md).

The OVHcloud Control Panel menu names are those of its documentation in December 2026; they
may change slightly. The OVHcloud Control Panel is often used in French: French labels are
given in brackets when it helps. Links to the official documentation are given at the end.
**None of these procedures could be run on real OVHcloud infrastructure** while they were
written: see § 9.

## Contents

1. [Summary](#1-summary)
2. [Choosing the OVHcloud hosting](#2-choosing-the-ovhcloud-hosting)
3. [Preparing the OVHcloud infrastructure](#3-preparing-the-ovhcloud-infrastructure)
4. [From local to production: what changes](#4-from-local-to-production-what-changes)
5. [Option A – OVHcloud Web Hosting with FileZilla (recommended)](#5-option-a--ovhcloud-web-hosting-with-filezilla-recommended)
6. [Option B – VPS or Public Cloud without Docker](#6-option-b--vps-or-public-cloud-without-docker)
7. [Option C – Docker on a VPS or Public Cloud](#7-option-c--docker-on-a-vps-or-public-cloud)
8. [Operations and maintenance](#8-operations-and-maintenance)
9. [What could not be verified, assumptions](#9-what-could-not-be-verified-assumptions)

---

## 1. Summary

```mermaid
flowchart TD
    local["Local site finished and tested<br/>Docker, native Linux or XAMPP"]
    pkg["scripts/prepare-ovh.sh<br/>deploy/AAAA-MM-JJ_HHMM/<br/>www/ + base-production.sql.gz"]
    choice{"OVHcloud hosting"}
    a["Option A: Web Hosting<br/>FileZilla SFTP + database import<br/>(recommended)"]
    b["Option B: VPS / Public Cloud<br/>Apache + PHP-FPM + MariaDB<br/>rsync + database import"]
    c["Option C: VPS / Public Cloud<br/>docker-compose.prod.yml<br/>built image + import"]
    prod["https://oasiscouleurs.com"]
    local --> pkg --> choice
    choice --> a --> prod
    choice --> b --> prod
    choice --> c --> prod
```

| | A – Web Hosting | B – VPS without Docker | C – VPS with Docker |
|---|---|---|---|
| Who administers the server | OVHcloud | you | you |
| Repository tools used | `prepare-ovh.sh`, `config/production/*` | `prepare-ovh.sh`, `wp-config-ovh.php`, `htaccess-ovh` | `Dockerfile`, `docker-compose.prod.yml`, `config/production/docker/*`, `backup-docker-prod.sh`, `prepare-ovh.sh` (migration) |
| Skills needed | Control Panel, FileZilla | Linux administration | Linux administration + Docker |
| Recommended for Oasis Couleurs | **yes** | for specific needs | if the team already runs Docker in production |

---

## 2. Choosing the OVHcloud hosting

### 2.1 Technical needs of the project

From the repository:

- WordPress 6.8 or later, PHP **8.1 minimum** (8.4 used everywhere), standard PHP extensions
  (including `fileinfo` and `mbstring`), MySQL / MariaDB, Apache with `mod_rewrite`
  (permalinks, `.htaccess` rules).
- No extra service: no Node.js, no Composer in production, no Redis, no queue, no long-running
  task. Scheduled tasks are those of WP-Cron (UpdraftPlus, clean-ups).
- A private folder, outside the web root if possible, for quote attachments
  (`PCC_PRIVATE_DIR`).
- Sending emails (quote notifications) through authenticated SMTP.
- Expected traffic: showcase site of a local business, three languages; no online shop, no
  customer accounts.

### 2.2 Comparison of the offers

| Criterion | Web Hosting (Perso, Pro, Performance) | VPS | Public Cloud (instances) | Docker on VPS / Public Cloud |
|---|---|---|---|---|
| Project dependencies | all available (PHP 8.4 via `.ovhconfig`, MySQL/MariaDB, Apache + `.htaccess`) | all, to install | all, to install | all, in the images |
| Server configuration | limited to `.ovhconfig`, `.htaccess` and the Control Panel; no root access | full (root) | full (root) | full (root) |
| Docker | **not available** | yes | yes | yes |
| Database | included (OVHcloud MySQL / MariaDB), automatic backups | to install and back up yourself | to install, or managed database (*Managed Databases*) as an option | MariaDB container, backups to organise |
| Performance | shared resources; enough for a showcase site | dedicated resources (vCPU, RAM) | dedicated resources, hourly or monthly billing | same as VPS; slight memory overhead |
| Scalability | change plan | change VPS range (resize) | the most flexible (change flavour, add instances, load balancer) | same, plus image portability |
| Security | system, PHP and firewall managed by OVHcloud | your responsibility: updates, SSH, firewall | your responsibility (+ network security groups) | your responsibility + image updates |
| HTTPS | free Let's Encrypt, one click | Certbot | Certbot | Caddy (automatic) |
| Email | MX Plan included | to plan (MX Plan, or other) | to plan | to plan |
| Operational complexity | **low** | medium to high | high | high |
| Maintenance | WordPress updates only | WordPress + system + PHP + MariaDB + Apache | same as VPS | WordPress + system + Docker + images |

**Limits of Web Hosting compared with a VPS** (to know before choosing):

- no Docker, no root access, no custom Apache or PHP modules;
- **SSH only on Pro plans and above** (option A does not need it);
- scheduled tasks (*Cron*) at most **once an hour**, on a script of the hosting (not a URL);
- limited email sending (about 200 per hour per MX Plan address);
- resources shared with other customers;
- PHP settings: those allowed by OVHcloud (check the upload limits in *Tools > Site Health*,
  § 5.9.5).

### 2.3 Recommendation

**OVHcloud Web Hosting, Pro plan** (or Perso if the budget requires it), **option A**.

1. All the project dependencies are available; nothing requires Docker or root.
2. OVHcloud maintains the system, PHP, the web server and the database, and provides automatic
   backups of the files (D-1 to 2 weeks) and of the database: it is the best security level
   for a business without a system administrator.
3. Let's Encrypt certificate and MX Plan email address included.
4. All the repository tooling was designed for this target: `scripts/prepare-ovh.sh`,
   production `.ovhconfig`, `.htaccess` and `wp-config.php`, FileZilla procedure.
5. The Pro plan adds SSH, hence WP-CLI (`wp search-replace`, command-line updates) and SFTP
   with several users; useful but not essential.

Move to a **VPS (option B or C)** if one of these needs appears: a specific server
configuration, several sites or a pre-production site on the same server, much higher
traffic, or a team that already masters Linux / Docker. Choose **Public Cloud** only for a
scalable architecture (several instances, managed database, load balancer): it is
disproportionate for this site today.

Between B and C, **C (Docker)** is preferable if the team uses Docker: same image locally and in
production, versioned configuration, update and rollback by image tag. **B** remains simpler to
troubleshoot for a Linux administrator without Docker.

---

## 3. Preparing the OVHcloud infrastructure

### 3.1 OVHcloud services needed

| Service | Option A | Options B and C |
|---|---|---|
| Domain name `oasiscouleurs.com` (OVHcloud or another registrar) | yes | yes |
| Web Hosting (Perso / Pro) | yes | no |
| VPS or Public Cloud instance | no | yes |
| Database | included in the hosting | MariaDB on the server (or *Managed Databases* on Public Cloud) |
| Email address on the domain (MX Plan included with the hosting, or a separate email offer) | yes | yes (to order if there is no Web Hosting) |
| Server backup (*Automated Backup* / *Snapshot* VPS option) | no (included) | recommended |

### 3.2 Server (options B and C)

- **System**: Debian 13 (recommended: ships PHP 8.4 and MariaDB 11.8, like the local
  environment) or a recent Ubuntu LTS. Image chosen when ordering the VPS or instance.
- **Size**: the entry-level range is enough for this site; plan at least **2 GB of RAM**
  (4 GB comfortable with Docker) and **20 GB of disk** plus room for media and local backups.
- **SSH access**: by **key** (added when ordering or in the Control Panel), then password
  disabled (§ 6.3). The initial user is given in the OVHcloud installation email (for a Debian
  image, often `debian`).

### 3.3 Domain and DNS

| Record | A – Web Hosting | B / C – VPS |
|---|---|---|
| `A` for `oasiscouleurs.com` | hosting IP (*General information*) | VPS IPv4 |
| `A` for `www.oasiscouleurs.com` | same (or `CNAME` to `oasiscouleurs.com`) | same |
| `AAAA` (IPv6) | hosting IPv6 if provided | VPS IPv6, **or none** if the web server does not listen on IPv6 |
| `MX`, `SPF`, `DKIM`, `DMARC` | those suggested by OVHcloud for the email offer | same (email does not depend on the web server) |

DNS zone: *Web Cloud > Domain names > oasiscouleurs.com > DNS zone*. A change can take up to
24 h. Check: `dig +short oasiscouleurs.com A` or https://www.whatsmydns.net/.

### 3.4 SSL/TLS certificates

- A: the hosting's Let's Encrypt (§ 5.4.3), renewed by OVHcloud.
- B: Certbot with Apache (§ 6.9), renewed by a systemd timer.
- C: Caddy obtains and renews the certificates on its own (§ 7).

In every case, the DNS must **first** point to the server.

### 3.5 Firewall and network

- A: managed by OVHcloud; nothing to do (the project's `.htaccess` blocks sensitive files).
- B / C: system firewall (UFW) opening only **SSH, 80 and 443**, and, optionally, the
  OVHcloud **Edge Network Firewall** (*Bare Metal Cloud > Network > IP addresses > Edge
  Firewall*) which filters before the server: IPv4 only, 20 rules at most, end with a deny
  rule, QUIC (HTTP/3) is blocked there. On Public Cloud: security groups.

### 3.6 Storage

| Data | Size today | Growth |
|---|---|---|
| WordPress + plugins + translations | about 100 to 150 MB | low |
| Media (`uploads`) | depends on the photos added | medium (optimised WebP images advised) |
| Quote attachments (`pcc-private`) | 0 | **continuous**: requests are never deleted automatically (project choice); up to 5 × 10 MB per request |
| Database | a few MB | low |
| Local backups (UpdraftPlus, `backups/`) | — | to purge (rotation) |

Monitor the space (Control Panel for A; `df -h` and `docker system df` for B / C).

### 3.7 Backup strategy

**3-2-1** rule: at least 3 copies, on 2 media, 1 of them off the server.

| Level | A | B | C |
|---|---|---|---|
| OVHcloud automatic | files (D-1 to 2 weeks) + database | *Automated Backup* or *Snapshot* VPS option | same as B |
| Application, off the server | UpdraftPlus to remote storage | UpdraftPlus and/or SQL export + file archive (§ 6.13) | `scripts/backup-docker-prod.sh` + off-server copy (§ 7.10), UpdraftPlus as a complement |
| Manual | monthly copy (FileZilla + export) | same | same |

Details: § 8.1 and [backup and maintenance](backup-and-maintenance.md).

---

## 4. From local to production: what changes

| Topic | Local | Production | How it is handled |
|---|---|---|---|
| Site address | `http://localhost:8080` (or `http://oasis.test`) | `https://oasiscouleurs.com` | `wp search-replace` in `prepare-ovh.sh` (temporary copy of the database), or Better Search Replace / WP-CLI after import (§ 5.8.4) |
| Serialised data (settings, widgets, Polylang) | contain the local address with its length | must contain the new address **and** the right length | **never** edit a `.sql` with a text editor: always `wp search-replace` (or Better Search Replace / UpdraftPlus), which recalculates the lengths |
| Escaped addresses in blocks (`http:\/\/localhost:8080`) | present | must be replaced too | second pass of `prepare-ovh.sh` |
| Per-language addresses | `/en/`, `/ar/` under the local address | same under the domain | a single replacement is enough (the language is in the path) |
| Media | `wp-content/uploads/` | same path | copied with the files (A, B) or into the volume (C) |
| Quote attachments | `wp-content/uploads/pcc-private/` (test data) | outside the web root (`PCC_PRIVATE_DIR`) | never copied (removed by `prepare-ovh.sh`) |
| `wp-config.php` | generated by Docker or the local installer | template `config/production/wp-config-ovh.php` (A, B) or `.env.production` variables (C) | new secret keys, `WP_ENVIRONMENT_TYPE=production`, `WP_DEBUG` set to `false` |
| PHP version | 8.4 (Docker) | 8.4 (`.ovhconfig`, Debian package or image) | identical |
| Database collation | `utf8mb4_uca1400_ai_ci` (MariaDB 11) | may be unknown to MySQL / older MariaDB | replaced by `utf8mb4_unicode_520_ci` in the export |
| Emails | Mailpit | FluentSMTP + OVHcloud SMTP | plugin installed in production (§ 5.9.4) |
| Indexing | disabled | enabled **last** | *Settings > Reading* |
| Mailpit plugin (`mu-plugins`) | present | absent | removed by `prepare-ovh.sh` |

After the first go-live, **the production database becomes the reference**: never import the
local database over it again (§ 5.10.3).

---

## 5. Option A – OVHcloud Web Hosting with FileZilla (recommended)

Files uploaded with FileZilla Client, database imported through the OVHcloud console or
phpMyAdmin. This procedure follows the 7 steps of the specifications (§ 15).

```
 COMPUTER (local)                            OVHcloud (web hosting)
 ┌──────────────────────────┐   FileZilla    ┌──────────────────────────────┐
 │ deploy/…/www/            │ ─── SFTP ────▶ │ www/  (WordPress files)      │
 │ deploy/…/.ovhconfig      │ ─── SFTP ────▶ │ .ovhconfig  (PHP version)    │
 │                          │                │ pcc-private/ (attachments)   │
 │ base-production.sql.gz   │ ─ import ────▶ │ MySQL / MariaDB database     │
 └──────────────────────────┘  console or    └──────────────────────────────┘
                                phpMyAdmin
```

> **Key point:** FileZilla transfers the **files**. It does **not** transfer the database
> (texts, pages, settings, translations, requests). The database is exported and imported
> separately (§ 5.8).

### 5.1 What you need before starting

| Item | Where to find it |
|---|---|
| Access to the OVHcloud Control Panel | https://www.ovhcloud.com/fr/ → Customer area |
| An active OVHcloud web hosting plan (Perso, Pro or higher) | Web Cloud > Web hosting |
| The `oasiscouleurs.com` domain (at OVHcloud or elsewhere) | Web Cloud > Domain names |
| An email address on the domain, to send the notifications (e.g. `contact@oasiscouleurs.com`) | Web Cloud > Emails (MX Plan included with the hosting) |
| FileZilla **Client** (free, GPL) | https://filezilla-project.org/ — take the *Client*, not the *Server* |
| The local site finished and tested | [local setup](local-development-setup.md) |

**Which plan?** All plans are suitable. **Pro** plans and above also give **SSH** access,
useful but not essential: this whole guide works without SSH.

---

### 5.2 Step 1 – Preparing the site locally

1. The local site works: `docker compose up -d` then http://localhost:8080
   (or XAMPP). The repository tests pass:
   ```bash
   php tests/unit.php && php tests/content.php
   ```
2. Run the local acceptance tests described in [plugin and theme, § 6](plugin-and-theme.md#6-tests)
   and [content and SEO, § 6](content-and-seo.md#6-checking).
3. **Clean up what must not go online**:
   - *Oasis Couleurs > Quote and contact requests*: move the test requests to the trash,
     then delete them permanently (they contain fictitious data and test files);
   - *Oasis Couleurs > Demo content*: hide or delete the demo if the real content is ready
     (see the [checklist](go-live-checklist.md));
   - *Users*: delete the test accounts.
4. **Full backup of the local site**: the script of § 5.3 makes one automatically
   (`base-locale-sauvegarde.sql`). With XAMPP: export the database in phpMyAdmin and copy
   the `htdocs/oasis-couleurs` folder somewhere else.

---

### 5.3 Preparing the go-live package

#### 5.3.1 With Docker (recommended): one command

```bash
./scripts/prepare-ovh.sh                 # default final address: https://oasiscouleurs.com
./scripts/prepare-ovh.sh https://preprod.oasiscouleurs.com   # for a staging site
```

The script creates `deploy/YYYY-MM-DD_HHMM/` (folder ignored by Git):

| File | Role | Destination on OVHcloud |
|---|---|---|
| `www/` | complete WordPress: core in French, GeneratePress, child theme, plugins, translations, media | content of the `www/` folder |
| `.ovhconfig` | PHP 8.4, PHP-FPM | root of the hosting, next to `www/` |
| `wp-config.php` | template **to be completed** (§ 5.7) | `www/wp-config.php` |
| `base-production.sql.gz` | database, addresses already replaced | import (§ 5.8) |
| `base-locale-sauvegarde.sql` | backup of the local database, unchanged | keep it on the computer |

What the script does, for information:

- copies the files from the container, puts back the child theme and the plugin from the
  repository, removes what is specific to the local site (Docker configuration, Mailpit
  plugin, logs, UpdraftPlus backups, attachments of the test requests);
- adds the production `.htaccess` (`config/production/htaccess-ovh`);
- exports the database into a **temporary copy** and replaces `http://localhost:8080` with
  `https://oasiscouleurs.com` there using `wp search-replace` (WP-CLI), which respects
  WordPress' serialised data. As the language is in the path (`/en/`, `/ar/`), the English
  and Arabic addresses are replaced at the same time;
  `http://localhost:8080/en/our-services/` becomes `https://oasiscouleurs.com/en/our-services/`.
  A second pass handles the escaped form `http:\/\/localhost:8080` found in some blocks;
- makes the SQL file compatible with MySQL and with the MariaDB versions of OVHcloud
  (removes the first "sandbox mode" line of recent MariaDB exports and replaces the
  MariaDB 11 collation `utf8mb4_uca1400_ai_ci`, unknown to MySQL, with
  `utf8mb4_unicode_520_ci`);
- the local database is **never** changed.

#### 5.3.2 With XAMPP: by hand

1. **Files**: copy the whole `htdocs/oasis-couleurs/` folder into a working folder, then
   delete `wp-config.php`, `wp-content/debug.log`, `wp-content/updraft/`,
   `wp-content/cache/` and `wp-content/uploads/pcc-private/` from it. Copy
   `config/production/htaccess-ovh` into this folder as `.htaccess` (replaces the local
   one), and prepare `config/production/ovhconfig` as `.ovhconfig` and
   `config/production/wp-config-ovh.php` as `wp-config.php`.
2. **Database**: local phpMyAdmin (http://localhost/phpmyadmin) > `oasis_wp` database >
   **Export** > *Quick* method, *SQL* format > **Export**. The `http://localhost/oasis-couleurs`
   addresses will be replaced **after** the import, on the server (§ 5.8.4).

---

### 5.4 Step 2 – Configuring OVHcloud

#### 5.4.1 Attaching the domain to the hosting

*Web Cloud > Web hosting > (your hosting) > **Multisite** tab*.

- Check that `oasiscouleurs.com` **and** `www.oasiscouleurs.com` are listed, with the
  **root folder `www`**. Otherwise: **Add a domain or subdomain**, folder `www`.
- If the domain is at OVHcloud, tick the automatic configuration of the DNS zone.

#### 5.4.2 Checking the DNS

- Domain at OVHcloud: *Web Cloud > Domain names > oasiscouleurs.com > DNS zone*: the `A`
  (and `AAAA`) records of `oasiscouleurs.com` and `www` must point to the IP address of the
  hosting (*General information* tab of the hosting).
- Domain at another registrar: create the same records there.
- A DNS change can take **up to 24 h** (often less). Check with a free tool such as
  https://www.whatsmydns.net/ (search for `oasiscouleurs.com`, type A).
- Email: keep (or add) the **MX**, **SPF**, **DKIM** and **DMARC** records offered by
  OVHcloud, so that the site's notifications do not end up in spam.

#### 5.4.3 Enabling the SSL certificate (HTTPS)

- **Multisite** tab: for `oasiscouleurs.com` and `www.oasiscouleurs.com`, SSL column, choose
  **Modify** and tick SSL (or the **Enable SSL** button, depending on the interface).
- **General information** tab > *SSL certificate*: **Order a certificate** > **Let's
  Encrypt** certificate (free, renewed automatically), or **Regenerate** if it already exists.
- The certificate is only issued once the DNS points to the hosting (§ 5.4.2).
- Check that https://oasiscouleurs.com shows a padlock before enabling the HTTPS redirect
  of § 5.9.1.

#### 5.4.4 Creating (or choosing) the database

***Databases** tab*:

- **Create a database**: type **MySQL** (or MariaDB if offered), latest version offered.
  Choose a strong password (password manager).
- Write down, somewhere safe (never in Git, never by email):
  **database name**, **user**, **password**, **server** ("Server" or "Address" column, in
  the form `xxxxxx.mysql.db`).
- If a database already exists and contains another site: create another one rather than
  mixing the tables.

#### 5.4.5 Getting the SFTP credentials

***FTP-SSH** tab*:

- write down the **FTP server** (`ftp.clusterXXX.hosting.ovh.net`), the **login** and the
  **home directory path** (useful in § 5.7.3);
- **SFTP** column of the user: if "Disabled", button **⋮ > Modify** > *Connection
  protocols*: **FTP and SFTP** (or **FTP, SFTP and SSH** on Pro plans and above) >
  **Confirm**. SFTP is free on all plans;
- forgotten password: **⋮ > Change password**.

#### 5.4.6 PHP version

The package's `.ovhconfig` file sets **PHP 8.4** (PHP-FPM engine, `stable64` image).
It is uploaded in § 5.6. To check afterwards: *General information* tab, "Global PHP
version" line, or in WordPress *Tools > Site Health > Info > Server*.

#### 5.4.7 Sending email address

*Web Cloud > Emails > oasiscouleurs.com*: create (if needed) the address that will send the
site's notifications, for example `contact@oasiscouleurs.com`, with a strong password.
It will be the sender of the quote notifications (§ 5.9.4).

---

### 5.5 Step 3 – FileZilla connection

In FileZilla: **File > Site Manager > New site** (name: *Oasis Couleurs – OVHcloud*).

| Field | Value |
|---|---|
| Protocol | **SFTP – SSH File Transfer Protocol** |
| Host | `ftp.clusterXXX.hosting.ovh.net` (FTP-SSH tab, § 5.4.5) |
| Port | **22** (*Cloud Web* hosting: the port shown in the FTP-SSH tab) |
| Logon type | Normal |
| User | the FTP login (§ 5.4.5) |
| Password | the FTP password |

Then **Connect**. On the first connection, FileZilla shows the server fingerprint: tick
*Always trust this host* and confirm.

- If SFTP refuses the connection, check that it is enabled (§ 5.4.5) and wait a few minutes.
  **Avoid plain FTP (port 21, unencrypted)**: it sends the password in clear text.
- Do not let FileZilla remember the password on a shared computer
  (*Logon type: Ask for password*).
- Recommended setting: *Edit > Settings > Transfers*: 2 simultaneous transfers at most
  (avoids disconnections on shared hosting).

---

### 5.6 Step 4 – Transferring the files

On the left (*Local site*): the `deploy/YYYY-MM-DD_HHMM/` folder. On the right (*Remote
site*): the root of the hosting, which contains the **`www`** folder.

1. **Show hidden files**: menu *Server > Force showing hidden files* (otherwise `.htaccess`
   and `.ovhconfig` are invisible).
2. **Empty `www/`** if it contains the OVHcloud placeholder page (`index.html`, or an old
   site). Old site to keep: download it to the computer first (drag `www/` to the left).
3. Upload **`.ovhconfig`** to the **root** (next to `www`, not inside it).
4. Open `www/` on the left **and** on the right, select **all the content** of `www/` on
   the left (Ctrl+A) and drag it to the right. Allow 10 to 40 minutes depending on the
   connection and the number of images.
5. Complete `wp-config.php` (§ 5.7), then upload it into `www/`.
6. **Check the installation path**: on the right, `www/` must directly contain
   `wp-admin/`, `wp-content/`, `wp-includes/`, `index.php`, `wp-config.php`, `.htaccess`.
   No intermediate folder (`www/www/` or `www/oasis-couleurs/`), otherwise the site would
   show at the wrong address.
7. **Check for failures**: *Failed transfers* tab at the bottom of FileZilla. If it is not
   empty: right-click > *Reset and requeue all*, then *Process Queue*.
8. **Permissions** (right-click > *File permissions…*): values recommended by OVHcloud:
   folders **705**, files **604**. FileZilla usually keeps these; only correct them in case
   of a "403 Forbidden" error. For `wp-config.php`, **600** is possible (readable only by
   the hosting).

> Never upload: the `.env` file, `docker-compose.yml`, `.sql` files, the whole `deploy/`
> folder or the Git repository. Only the **content** of `deploy/…/www/` goes into `www/`.

---

### 5.7 Completing `wp-config.php`

Open `deploy/…/wp-config.php` with a text editor (VS Code, Notepad++ — not Word).

#### 5.7.1 Database

Replace `[nom-de-la-base]`, `[utilisateur-de-la-base]`, `[mot-de-passe-de-la-base]` and
`[serveur].mysql.db` with the values written down in § 5.4.4. **Keep `$table_prefix = 'oc_';`**:
it is the prefix of the exported database.

#### 5.7.2 Secret keys

Open https://api.wordpress.org/secret-key/1.1/salt/: the page shows 8 fresh lines.
Copy them in place of the 8 lines `define( '…_KEY', '[à générer]' );` / `…_SALT`.

#### 5.7.3 Quote attachments outside `www` (recommended)

The files sent with the quote requests are already protected in
`wp-content/uploads/pcc-private/`. It is safer to store them **outside the public folder**
`www`:

1. In FileZilla, at the root (next to `www`): right-click > *Create directory*:
   `pcc-private`.
2. Full path: **home directory path** (FTP-SSH tab, § 5.4.5) + `/pcc-private`,
   for example `/home/oasisxx/pcc-private`. It can also be found after installation in
   *Tools > Site Health > Info > Directories and Sizes* (WordPress directory location =
   `…/www`; replace `www` with `pcc-private`).
3. In `wp-config.php`, remove the `//` in front of the line `define( 'PCC_PRIVATE_DIR', … );`
   and put this path in it.

To be done **before** receiving the first real requests (otherwise the files already
received stay in the old location and have to be moved by hand).

#### 5.7.4 Email (SMTP)

Replace `[adresse-e-mail-ovh-complete]` and `[mot-de-passe-de-cette-adresse]` with the
address created in § 5.4.7 and its password. FluentSMTP reads them directly from this file
(§ 5.9.4): the password is therefore never stored in the database.

Save, upload the file into `www/` (§ 5.6, item 5), then **delete it from the `deploy/`
folder** or store that folder somewhere safe: it contains passwords.

---

### 5.8 Step 5 – Migrating the database

FileZilla **does not migrate** the database. It is imported separately.

#### 5.8.1 Importing the file

**Method A – OVHcloud console (the simplest)**: *Web hosting > Databases tab > ⋮ (row of
the database) > **Import a file*** > upload `base-production.sql.gz` (accepted formats:
SQL, TXT, GZ). Tick **Empty the database before the import** if the database is not new.
An email confirms the end of the import.

**Method B – phpMyAdmin**: same menu **⋮ > Go to phpMyAdmin**, log in with the database
user and password, choose the database on the left, **Import** tab, choose the file,
**Import**. If the file exceeds the limit shown by phpMyAdmin, use method A.

#### 5.8.2 Checking the connection

Open https://oasiscouleurs.com (or `http://` if the certificate is not active yet):

| What is shown | Probable cause |
|---|---|
| The Oasis Couleurs home page | ✔ |
| "Error establishing a database connection" | wrong value in `wp-config.php` (§ 5.7.1): server, name, user or password |
| The WordPress installation screen | wrong `$table_prefix` (must be `oc_`) or incomplete import |
| OVHcloud "Site under construction" page | OVHcloud `index.html` left in `www/` (delete it) |
| Error 500 | see § 5.11 |

#### 5.8.3 Checking the addresses

Log in to https://oasiscouleurs.com/wp-admin with the administrator account of the local
site, then:

- *Settings > General*: **WordPress Address** and **Site Address** =
  `https://oasiscouleurs.com`;
- open `/`, `/en/` and `/ar/`, click some menu links and the language switcher: no address
  must lead to `localhost`;
- view the source code of a page (Ctrl+U) and search for `localhost`: no result.

#### 5.8.4 Replacing the addresses on the server (XAMPP, or if `localhost` remains)

Method compatible with WordPress' serialised data, without SSH:

1. *Plugins > Add New Plugin*: **Better Search Replace** (free, open source) > Install >
   Activate.
2. *Tools > Better Search Replace*:
   - Search for: `http://localhost/oasis-couleurs` (XAMPP) or `http://localhost:8080` (Docker);
   - Replace with: `https://oasiscouleurs.com`;
   - select **all tables** (Ctrl+A in the list);
   - leave **"Run as dry run?"** ticked > **Run Search/Replace**: the number of planned
     changes is shown;
   - untick the dry run > **Run Search/Replace** for real.
3. Repeat with the escaped form: `http:\/\/localhost\/oasis-couleurs` (or
   `http:\/\/localhost:8080`) → `https:\/\/oasiscouleurs.com`.
4. Redo § 5.8.3, then **deactivate and delete** Better Search Replace.

Only one base address needs replacing: `/en/` and `/ar/` follow automatically.
**Do not** search-and-replace directly in the `.sql` file with a text editor: it breaks the
serialised data (settings, widgets, Polylang).

*With SSH (Pro plans and above):* `wp search-replace 'http://localhost:8080' 'https://oasiscouleurs.com' --all-tables-with-prefix --precise --dry-run`
then the same command without `--dry-run`, if WP-CLI is available on the hosting.

*Another possible method:* UpdraftPlus (free) can also migrate: full backup locally,
installation of a blank WordPress with UpdraftPlus on OVHcloud, upload of the backup files
into `wp-content/updraft/` with FileZilla, then *Settings > UpdraftPlus > Restore*: it
replaces the addresses itself. The method described in this guide remains the reference
because it is fully controlled.

---

### 5.9 Step 6 – Going live

#### 5.9.1 HTTPS

1. Check that https://oasiscouleurs.com opens with the padlock (§ 5.4.3).
2. In FileZilla, edit `www/.htaccess` (right-click > *View/Edit*): remove the `# ` at the
   start of the 6 lines of the block "1. Tout en HTTPS, sans www" (everything over HTTPS,
   without www; from `<IfModule…` to `</IfModule>`). Save; FileZilla offers to upload the
   file again: **Yes**.
3. Test: `http://oasiscouleurs.com`, `http://www.oasiscouleurs.com` and
   `https://www.oasiscouleurs.com/en/` must arrive at `https://oasiscouleurs.com/…`.

If the site becomes unreachable ("too many redirects"), put the `#` back and check the
certificate.

#### 5.9.2 Permalinks

*Settings > Permalinks*: check "Post name" and click **Save Changes** (even without changing
anything: this regenerates the rules). Then open an Arabic page, for example
https://oasiscouleurs.com/ar/ and a service page: no 404 error.

#### 5.9.3 Production settings

- *Settings > Reading*: **untick** "Discourage search engines from indexing this site" (the
  local site had it ticked). **To be done last**, once the
  [checklist](go-live-checklist.md) is complete.
- *Settings > General*: administration email = a real address that is read.
- *Oasis Couleurs > Settings*: notification email for the requests, contact details.

#### 5.9.4 Email notifications (FluentSMTP)

Without SMTP settings, emails are sent through the hosting's mail function and often end
up in spam. Chosen plugin: **FluentSMTP** (free, open source, no paid version).

1. *Plugins > Add New Plugin*: **FluentSMTP** > Install > Activate.
2. *Settings > FluentSMTP* > **Other SMTP** (generic SMTP):

   | Field | Value |
   |---|---|
   | From Email (sender) | the address of § 5.4.7, tick *Force From Email* |
   | From Name | `Oasis Couleurs` |
   | SMTP Host | `smtp.mail.ovh.net` (`smtp.mail.ovh.ca` for an OVHcloud Canada account) |
   | SMTP Port | **465** |
   | Encryption | **SSL** |
   | Use Auto TLS | enabled |
   | Authentication | Yes |
   | Access Keys Storage | **Access Keys in Config File** (credentials read from `wp-config.php`, § 5.7.4) |

   (If port 465 is refused: 587 with *TLS* / STARTTLS.)
3. **Save Connection Settings**, then the **Email Test** tab: send a test to an external
   address (Gmail, etc.). Check that it arrives in the inbox, not in spam.
4. OVHcloud limits: about 200 emails per hour and per MX Plan address. More than enough for
   quote notifications; do not use this address for a newsletter.

#### 5.9.5 Functional tests

| Test | Expected |
|---|---|
| Quote form (FR) with a PDF and an image | confirmation message; request visible in *Oasis Couleurs > Quote and contact requests*; email received; files downloadable from the record |
| Same test in English (`/en/…`) and in Arabic (`/ar/…`) | messages in the right language |
| Contact form | same |
| `.php` file renamed to `.jpg` | refused |
| Open `https://oasiscouleurs.com/wp-content/uploads/pcc-private/` | "403 Forbidden" (or 404 if `PCC_PRIVATE_DIR` is outside `www`) |
| 9 MB file, then several files | accepted. If it fails: *Tools > Site Health > Info > Server*: "Upload max filesize" and "PHP post max size" must exceed the limit set in *Oasis Couleurs > Settings* (10 MB by default, 5 files); otherwise lower the form limit |
| Home, services, products, portfolio (filters), about, contact | in FR, EN and AR |
| Arabic | right-to-left text, mirrored menu and footer, Arabic font |
| Language switcher | leads to the same page in the other language |
| `https://oasiscouleurs.com/sitemap.xml` and `/robots.txt` | shown, addresses in `https://oasiscouleurs.com` |
| Login of each administrator and editor account | works; strong passwords |

Then delete the test requests created during these tests.

#### 5.9.6 Backups

Before opening to the public: set up UpdraftPlus and make a **first full backup**
([backup and maintenance](backup-and-maintenance.md), § 2).

---

### 5.10 Step 7 – Final check and rollback

#### 5.10.1 Final check

- Desktop: Chrome or Firefox, and Safari or Edge.
- Mobile: an Android phone and an iPhone if possible, in FR and AR.
- Free tools: https://pagespeed.web.dev/ (performance, on the home page and a service
  page); https://validator.w3.org/ (markup); https://www.ssllabs.com/ssltest/
  (certificate, grade A expected).
- Optional but recommended: declare the site in **Google Search Console** and **Bing
  Webmaster Tools** (free) and submit `https://oasiscouleurs.com/sitemap.xml` there.

#### 5.10.2 Rollback procedure

Keep it at hand on the go-live day.

| Situation | What to do |
|---|---|
| The site does not work after the **first** go-live | nothing is lost: the local site and `base-locale-sauvegarde.sql` are intact. Fix (§ 5.11) then redo § 5.6 to 5.8. To put the placeholder page back: empty `www/` |
| An **update** or a **new file upload** breaks a site already live | restore the previous day's UpdraftPlus backup, or the OVHcloud storage space (D-1, D-2, D-3, 1 or 2 weeks): [backup and maintenance, § 4](backup-and-maintenance.md#4-restoring) |
| A **database error** (failed import, wrong replacement) | *Databases > ⋮ > Restore a backup* (OVHcloud automatic backups) or re-import of the latest export |

Golden rule: **always a full backup right before** a go-live, a significant update or a new
file upload.

#### 5.10.3 Later releases

Once the site is public, **the production database becomes the reference**: never import
the local database over it again (you would overwrite the requests received and the
changes made online). For a change to the theme or the plugin:

1. make the change locally, test it, commit it to Git;
2. UpdraftPlus backup in production;
3. with FileZilla, upload **only** the changed folder
   (`wp-content/themes/oasis-couleurs/` or `wp-content/plugins/printing-company-core/`),
   replacing the existing files;
4. check the site, otherwise restore.

To work locally on recent data: restore a production UpdraftPlus backup locally
(UpdraftPlus replaces the addresses).

---

### 5.11 Common problems during the go-live

| Symptom | Solution |
|---|---|
| FileZilla: "Connection refused" / "Could not connect to server" | SFTP not enabled (§ 5.4.5), wrong host, wrong port; wait 5 min after a password change |
| FileZilla: "Authentication failed" | wrong FTP login or password; reset it in the FTP-SSH tab |
| Error 500 | `.htaccess` badly edited (upload the one from the package again); `.ovhconfig` misplaced or badly written; file badly transferred (rerun the failed transfers) |
| Error 403 on the whole site | permissions: folders 705, files 604; `www` at 705 |
| Blank page | temporarily set `WP_DEBUG_LOG` to `true` in `wp-config.php`, reload, read `wp-content/debug.log`, then set it back to `false` and delete the log |
| 404 error on every page except the home page | `.htaccess` missing (hidden file not uploaded); *Settings > Permalinks > Save Changes* |
| English or Arabic pages in 404 | *Settings > Permalinks > Save Changes*; *Languages > Settings > URL modifications*: "The language is set from the directory name in pretty permalinks" |
| Broken layout, missing images | remaining `localhost` addresses (§ 5.8.4); clear the browser cache |
| SQL import: "#1273 – Unknown collation" | file not produced by `prepare-ovh.sh`: redo the export with the script, or replace `utf8mb4_uca1400_ai_ci` with `utf8mb4_unicode_520_ci` **in the uncompressed .sql** (the only text change allowed in this file) |
| SQL import: "ERROR at line 1" / "sandbox mode" | same cause: redo the export with the script, or delete the very first line `/*M!999999\- enable the sandbox mode */` |
| Emails do not arrive | FluentSMTP > *Email Logs* to see the error; password of the address; port 465 SSL or 587 TLS; SPF/DKIM records |
| "Too many redirects" | HTTPS redirect enabled without a valid certificate (§ 5.9.1) |

---

## 6. Option B – VPS or Public Cloud without Docker

Stack installed directly on the server: **Debian 13, Apache 2.4 (mpm_event) + PHP 8.4-FPM,
MariaDB 11.8, Certbot**. The commands assume a user with `sudo`. Replace `oasiscouleurs.com`
with the real domain and every value in `[ ]`.

### 6.1 Provisioning the server

1. Control Panel: *Bare Metal Cloud > VPS > Order* (or *Public Cloud > Instances > Create an
   instance*). **Debian 13** image. Add your **public SSH key**.
2. Write down the **IPv4 address** (and IPv6) and the user given in the installation email.
3. First connection: `ssh [user]@[server-ip]`.

Expected result: the server's prompt; `cat /etc/debian_version` prints `13.x`.

### 6.2 Updating the system

```bash
sudo apt update && sudo apt full-upgrade -y
sudo apt install -y unattended-upgrades
sudo dpkg-reconfigure -plow unattended-upgrades     # answer "Yes": automatic security fixes
sudo timedatectl set-timezone Europe/Paris           # adapt to the business's time zone
sudo reboot                                          # if the kernel was updated
```

### 6.3 Securing SSH

First check that a **key-based** connection works (`ssh -i ~/.ssh/[key] [user]@[ip]`) in a
second terminal, then:

```bash
sudo tee /etc/ssh/sshd_config.d/99-oasis.conf >/dev/null <<'EOF'
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
PubkeyAuthentication yes
MaxAuthTries 3
EOF
sudo sshd -t && sudo systemctl reload ssh
sudo apt install -y fail2ban python3-systemd
sudo tee /etc/fail2ban/jail.local >/dev/null <<'EOF'
[sshd]
enabled = true
backend = systemd
maxretry = 5
bantime = 1h
EOF
sudo systemctl enable --now fail2ban
sudo fail2ban-client status sshd
```

Keep the terminal open until a new connection has been tested. Changing the SSH port
(OVHcloud recommendation) is possible: allow it in the firewall **before** reloading SSH.

### 6.4 Firewall

```bash
sudo apt install -y ufw
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow OpenSSH          # or the chosen SSH port: sudo ufw allow [port]/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status verbose
```

In addition: OVHcloud Edge Network Firewall (§ 3.5).

### 6.5 PHP 8.4 (FPM) and extensions

```bash
sudo apt install -y php8.4-fpm php8.4-mysql php8.4-curl php8.4-xml php8.4-mbstring \
  php8.4-intl php8.4-gd php8.4-imagick php8.4-zip php8.4-bcmath php8.4-opcache
php -v
php -m | grep -Ei 'mysqli|curl|dom|exif|fileinfo|gd|imagick|intl|mbstring|openssl|xml|zip|sodium|opcache'
```

Production settings (same limits as locally):

```bash
sudo tee /etc/php/8.4/fpm/conf.d/90-oasis.ini >/dev/null <<'EOF'
upload_max_filesize = 16M
post_max_size = 20M
max_execution_time = 120
memory_limit = 256M
display_errors = Off
log_errors = On
expose_php = Off
session.cookie_httponly = 1
session.cookie_secure = 1
EOF
sudo systemctl restart php8.4-fpm
```

### 6.6 MariaDB

```bash
sudo apt install -y mariadb-server
sudo mariadb-secure-installation        # no remote root password, remove anonymous accounts and the test database
sudo mariadb <<'SQL'
CREATE DATABASE oasis_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
CREATE USER 'oasis_wp'@'localhost' IDENTIFIED BY '[strong-password]';
GRANT ALL PRIVILEGES ON oasis_wp.* TO 'oasis_wp'@'localhost';
FLUSH PRIVILEGES;
SQL
sudo ss -ltnp | grep 3306                # must listen on 127.0.0.1 only
```

The Debian package only listens on `127.0.0.1`: do not open port 3306. On Public Cloud, a
managed database (*Managed Databases for MySQL*) is possible: set `DB_HOST` to its address and
allow the instance's IP.

### 6.7 Apache and virtual host

```bash
sudo apt install -y apache2
sudo a2enmod proxy_fcgi setenvif rewrite headers expires http2 ssl
sudo a2enconf php8.4-fpm
sudo a2dissite 000-default
sudo sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf

sudo mkdir -p /var/www/oasiscouleurs/www /var/www/oasiscouleurs/pcc-private
sudo tee /etc/apache2/sites-available/oasiscouleurs.com.conf >/dev/null <<'EOF'
<VirtualHost *:80>
    ServerName oasiscouleurs.com
    ServerAlias www.oasiscouleurs.com
    DocumentRoot /var/www/oasiscouleurs/www
    Protocols h2 http/1.1
    <Directory /var/www/oasiscouleurs/www>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/oasiscouleurs-error.log
    CustomLog ${APACHE_LOG_DIR}/oasiscouleurs-access.log combined
</VirtualHost>
EOF
sudo a2ensite oasiscouleurs.com
sudo apache2ctl configtest && sudo systemctl reload apache2
```

`AllowOverride All` is required: the project's production `.htaccess`
(`config/production/htaccess-ovh`) contains the WordPress rules, the protection of sensitive
files, the security headers and the HTTPS redirect.

### 6.8 Domain

Point `oasiscouleurs.com` and `www.oasiscouleurs.com` to the server IP (§ 3.3), then check:
`dig +short oasiscouleurs.com A` returns the VPS IP.

### 6.9 HTTPS (Let's Encrypt with Certbot)

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d oasiscouleurs.com -d www.oasiscouleurs.com \
  --redirect -m [admin-email-address] --agree-tos --no-eff-email
sudo certbot renew --dry-run
systemctl list-timers | grep certbot     # automatic renewal
```

Certbot creates the HTTPS virtual host (`oasiscouleurs.com-le-ssl.conf`) and redirects HTTP to
HTTPS. Expected result: https://oasiscouleurs.com shows the padlock (empty page or 403 error
until WordPress is copied).

### 6.10 WP-CLI

```bash
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
php wp-cli.phar --info && chmod +x wp-cli.phar && sudo mv wp-cli.phar /usr/local/bin/wp
```

Always run WP-CLI as the web server user:
`sudo -u www-data wp --path=/var/www/oasiscouleurs/www …`.

### 6.11 Deploying WordPress

Composer and Node.js are **not** needed: no dependency to install, no asset to build.

1. **Locally**, prepare the package (§ 5.3):
   ```bash
   ./scripts/prepare-ovh.sh https://oasiscouleurs.com
   ```
2. **Complete `deploy/…/wp-config.php`** as in § 5.7, with these differences:
   `DB_HOST` = `localhost`; `DB_NAME` / `DB_USER` / `DB_PASSWORD` from § 6.6;
   `PCC_PRIVATE_DIR` uncommented with `/var/www/oasiscouleurs/pcc-private`; and add
   `define( 'DISABLE_WP_CRON', true );` (system scheduled tasks, § 6.12).
   The `.ovhconfig` file is **not** used on a VPS.
3. **Transfer the files** (SFTP / FileZilla to the server, or `rsync` over SSH):
   ```bash
   D=deploy/AAAA-MM-JJ_HHMM
   rsync -avz --chmod=D755,F644 "$D/www/" [user]@[server-ip]:/tmp/oasis-www/
   scp "$D/wp-config.php" "$D/base-production.sql.gz" [user]@[server-ip]:/tmp/
   ```
4. **On the server**, install the files and the database:
   ```bash
   sudo rsync -a /tmp/oasis-www/ /var/www/oasiscouleurs/www/
   sudo mv /tmp/wp-config.php /var/www/oasiscouleurs/www/wp-config.php
   gunzip -c /tmp/base-production.sql.gz | sudo mariadb oasis_wp
   rm -rf /tmp/oasis-www /tmp/base-production.sql.gz
   ```
5. **Permissions**:
   ```bash
   sudo chown -R www-data:www-data /var/www/oasiscouleurs
   sudo find /var/www/oasiscouleurs/www -type d -exec chmod 755 {} +
   sudo find /var/www/oasiscouleurs/www -type f -exec chmod 644 {} +
   sudo chmod 640 /var/www/oasiscouleurs/www/wp-config.php
   sudo chmod 750 /var/www/oasiscouleurs/pcc-private
   ```
   `www-data` as owner allows updates from the administration. Stricter (updates only through
   WP-CLI): owner `root`, group `www-data`, and `www-data` owning only `wp-content/uploads`,
   `wp-content/languages`, `wp-content/upgrade`.
6. **Check and finish**:
   ```bash
   W="sudo -u www-data wp --path=/var/www/oasiscouleurs/www"
   $W core is-installed && $W option get home      # https://oasiscouleurs.com
   $W search-replace 'http://localhost:8080' 'https://oasiscouleurs.com' --all-tables-with-prefix --precise --dry-run   # must report 0 replacements
   $W rewrite flush
   $W plugin install fluent-smtp --activate
   ```
7. **`www` redirect**: uncomment the "1. Tout en HTTPS, sans www" block of
   `/var/www/oasiscouleurs/www/.htaccess` (as in § 5.9.1).
8. Carry out the **go-live steps** of § 5.9.2 to 5.9.6 (permalinks, production settings,
   FluentSMTP, functional tests, backups) and the **final check** of § 5.10.

### 6.12 Scheduled tasks (cron)

WP-Cron is normally triggered by visits. On a VPS, hand it over to the system (more reliable),
with `DISABLE_WP_CRON` set to `true` in `wp-config.php` (§ 6.11, step 2):

```bash
echo '*/5 * * * * www-data /usr/local/bin/wp --path=/var/www/oasiscouleurs/www cron event run --due-now --quiet' \
  | sudo tee /etc/cron.d/oasis-wp-cron
sudo -u www-data wp --path=/var/www/oasiscouleurs/www cron event list    # check
```

### 6.13 Backups on the server

In addition to UpdraftPlus (to remote storage) and the VPS backup option:

```bash
sudo install -d -m 700 /var/backups/oasis
sudo tee /etc/cron.d/oasis-backup >/dev/null <<'EOF'
30 3 * * * root mariadb-dump --single-transaction --default-character-set=utf8mb4 oasis_wp | gzip -9 > /var/backups/oasis/base-$(date +\%F).sql.gz
45 3 * * * root tar -C /var/www/oasiscouleurs --exclude=www/wp-content/updraft --exclude=www/wp-content/cache -czf /var/backups/oasis/fichiers-$(date +\%F).tar.gz www/wp-config.php www/wp-content pcc-private
0 5 * * * root find /var/backups/oasis -type f -mtime +14 -delete
EOF
```

Then copy `/var/backups/oasis/` **off the server** (§ 8.1).

---

## 7. Option C – Docker on a VPS or Public Cloud

Files used: `Dockerfile`, `docker-compose.prod.yml`, `.env.production.example`,
`config/production/docker/` and `scripts/backup-docker-prod.sh` (full description:
[Docker deployment, § 9](docker-deployment.md#9-production-docker-configuration)).
Architecture: Caddy (HTTPS) → WordPress (project image) → MariaDB on an internal network.

### 7.1 Provisioning and securing the server

Follow § 6.1 to 6.3 (Debian 13 server, updates, key-based SSH, fail2ban). PHP, MariaDB and
Apache are **not** installed on the system: they are in the containers.

### 7.2 Installing Docker Engine and Docker Compose

Commands from [Docker deployment, § 4](docker-deployment.md#4-installing-docker-engine-and-docker-compose)
(official Docker repository, `docker-compose-plugin` package), then:

```bash
docker --version && docker compose version
sudo systemctl enable --now docker      # start at boot
```

### 7.3 Firewall

```bash
sudo apt install -y ufw
sudo ufw default deny incoming && sudo ufw default allow outgoing
sudo ufw allow OpenSSH && sudo ufw allow 80/tcp && sudo ufw allow 443/tcp
sudo ufw enable
```

> **Warning:** ports **published** by Docker bypass the UFW rules (Docker writes its own
> iptables rules). `docker-compose.prod.yml` only publishes 80 and 443 (Caddy); never add
> `ports:` to `db` or `wordpress`. The OVHcloud Edge Network Firewall (§ 3.5), placed before the
> server, does not have this limit.

### 7.4 Getting the code

```bash
sudo mkdir -p /opt/oasis-couleurs && sudo chown "$USER": /opt/oasis-couleurs
git clone https://github.com/dgouissem/oasis-couleurs.git /opt/oasis-couleurs
cd /opt/oasis-couleurs
```

Private repository: use a read-only GitHub **deploy key** (*Settings > Deploy keys*) and the
address `git@github.com:dgouissem/oasis-couleurs.git`.

### 7.5 Production variables and secrets

```bash
cp .env.production.example .env.production
chmod 600 .env.production
nano .env.production       # DOMAIN, ACME_EMAIL, passwords (openssl rand -base64 32), SMTP_*
```

Never reuse the local `.env` passwords. `.env.production` is ignored by Git and excluded from
the image.

### 7.6 DNS

Point `DOMAIN` and `www.DOMAIN` to the server IP (§ 3.3) **before** the first start: Caddy
requests the certificates as soon as it starts.

### 7.7 Building and starting

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
dcp config -q                         # no output = valid configuration
dcp build --pull                      # builds oasis-couleurs-wordpress:${IMAGE_TAG}
dcp up -d
dcp ps                                # db (healthy), wordpress (healthy), caddy (Up)
dcp logs caddy | grep -i certificate  # "certificate obtained successfully"
```

Add the alias to `~/.bashrc` for the next sessions.

### 7.8 Installing the content

**Normal case: migrating the local site.**

1. Locally: `./scripts/prepare-ovh.sh https://oasiscouleurs.com`, then
   ```bash
   D=deploy/AAAA-MM-JJ_HHMM
   tar -C "$D/www" -czf "$D/wp-content.tar.gz" wp-content
   scp "$D/base-production.sql.gz" "$D/wp-content.tar.gz" [user]@[server-ip]:/opt/oasis-couleurs/backups/
   ```
   (The package's `wp-config.php`, `.htaccess` and `.ovhconfig` are not used here: the
   configuration comes from `.env.production`.)
2. On the server:
   ```bash
   cd /opt/oasis-couleurs
   gunzip -c backups/base-production.sql.gz | dcp exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
   dcp exec -T wordpress tar -C /var/www/html -xzf - < backups/wp-content.tar.gz
   dcp exec wordpress chown -R www-data:www-data /var/www/html/wp-content
   dcp restart wordpress                 # copies the theme and plugin from the image again
   rm backups/base-production.sql.gz backups/wp-content.tar.gz
   ```
3. Check and finish:
   ```bash
   dcp run --rm wpcli wp option get home            # https://oasiscouleurs.com
   dcp run --rm wpcli wp plugin list --status=active
   dcp run --rm wpcli wp rewrite flush
   dcp run --rm wpcli wp plugin install fluent-smtp --activate
   ```

**Other case: fresh site** (no migration), same steps as `scripts/bootstrap.sh`:

```bash
dcp run --rm wpcli wp core install --url=https://oasiscouleurs.com --title="Oasis Couleurs" \
  --admin_user=[login] --admin_password='[strong-password]' --admin_email=[address] --skip-email
dcp run --rm wpcli wp language core install fr_FR en_GB ar --activate=fr_FR
dcp run --rm wpcli wp theme install generatepress
dcp run --rm wpcli wp theme activate oasis-couleurs
dcp run --rm wpcli wp plugin install polylang autodescription updraftplus fluent-smtp --activate
dcp run --rm wpcli wp plugin activate printing-company-core
dcp run --rm wpcli wp rewrite structure '/%postname%/'
dcp run --rm wpcli wp pcc languages
dcp run --rm wpcli wp pcc seed
```

4. Carry out the go-live steps of § 5.9.2 to 5.9.6 (in FluentSMTP, choose "Access Keys in
   Config File": the credentials come from `SMTP_USERNAME` / `SMTP_PASSWORD`) and the final
   check of § 5.10. The `www` and HTTPS redirect is already done by Caddy: do **not** uncomment
   any `.htaccess` block.

### 7.9 Updates and rollback

See [Docker deployment, § 9.5](docker-deployment.md#95-updating-the-code-in-production):
`git pull` then `IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build`; rollback by setting
the previous `IMAGE_TAG` back. System fixes: `unattended-upgrades` (§ 6.2); PHP / Apache /
MariaDB / Caddy fixes: `dcp build --pull && dcp pull && dcp up -d` every month (after a backup).

### 7.10 Backups and restore

```bash
crontab -e
# add:
30 3 * * * cd /opt/oasis-couleurs && ./scripts/backup-docker-prod.sh >> backups/backup.log 2>&1
```

Copy `backups/` off the server every day, for example from another machine:
`rsync -az [user]@[server-ip]:/opt/oasis-couleurs/backups/ ~/oasis-backups/`.
Restore: [Docker deployment, § 9.6](docker-deployment.md#96-backup-and-restore).

### 7.11 Monitoring

```bash
dcp ps                                   # status and health
docker stats --no-stream                 # CPU / memory
df -h / && docker system df              # disk
dcp logs --since 24h wordpress | grep -i 'fatal\|error' | tail
```

---

## 8. Operations and maintenance

The detailed guide for Web Hosting (UpdraftPlus, restores, updates, GDPR) is
[backup and maintenance](backup-and-maintenance.md). This chapter summarises the procedures
for the three options.

### 8.1 Backups

| | A – Web Hosting | B – VPS | C – Docker |
|---|---|---|---|
| Database | OVHcloud backups + daily UpdraftPlus (14 copies) | daily `mariadb-dump` (§ 6.13) + UpdraftPlus | daily `backup-docker-prod.sh` + UpdraftPlus |
| Files | OVHcloud (D-1 to 2 weeks) + weekly UpdraftPlus (4 copies) | daily archive (§ 6.13) + VPS backup | script archive + VPS backup |
| Off-server copy | UpdraftPlus to remote storage (Google Drive, Dropbox, FTP…) | `rsync` to another machine, or UpdraftPlus | same as B |
| Check | test a restore **every 3 months** ([procedure](backup-and-maintenance.md#5-testing-the-restore-every-3-months)) | same | same |

Backups contain **personal data** (quote requests): encrypted or restricted-access storage.

### 8.2 Restore

- A: [backup and maintenance, § 4](backup-and-maintenance.md#4-restoring).
- B: `gunzip -c base-AAAA-MM-JJ.sql.gz | sudo mariadb oasis_wp` then
  `sudo tar -C /var/www/oasiscouleurs -xzf fichiers-AAAA-MM-JJ.tar.gz` and
  `sudo chown -R www-data:www-data /var/www/oasiscouleurs`.
- C: [Docker deployment, § 9.6](docker-deployment.md#96-backup-and-restore).
- All: UpdraftPlus > *Restore* (also replaces the addresses if the domain changes).

### 8.3 Updating WordPress, plugins and the parent theme

1. Full backup right before.
2. *Dashboard > Updates* (A, B, C), or WP-CLI (B, C; A with the Pro plan):
   ```bash
   wp core update && wp core update-db
   wp plugin update --all
   wp theme update generatepress
   wp language core update && wp language plugin update --all
   ```
3. Check the home page in FR / EN / AR and a form submission.
4. Pace: security fixes as soon as they are released, the rest once a month.

The child theme and the business plugin are **not** updated through wordpress.org: see § 8.4.

### 8.4 Deploying a new version of the theme or plugin

| Option | Procedure |
|---|---|
| A | change, test and commit locally; UpdraftPlus backup; upload **only** `wp-content/themes/oasis-couleurs/` or `wp-content/plugins/printing-company-core/` with FileZilla (§ 5.10.3) |
| B | same with `rsync -av --delete wp-content/plugins/printing-company-core/ [user]@[ip]:/tmp/pcc/` then `sudo rsync -a --delete /tmp/pcc/ /var/www/oasiscouleurs/www/wp-content/plugins/printing-company-core/` and `sudo chown -R www-data:www-data …` |
| C | `git pull` then `IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build` |

Never import the local database into production (it would overwrite the requests received).

### 8.5 Rollback

| Option | Code | Data |
|---|---|---|
| A | upload the previous version of the folder (Git tag) with FileZilla | UpdraftPlus or OVHcloud restore |
| B | same with `rsync` | § 8.2 |
| C | `IMAGE_TAG=[previous-tag] dcp up -d` | § 8.2 |

Tag each deployed version in Git (`git tag v0.4.1 && git push --tags`) to know what to put back.

### 8.6 Monitoring

- Availability: a free URL monitoring service (email alert) on `https://oasiscouleurs.com/`
  and `https://oasiscouleurs.com/en/`.
- *Tools > Site Health*: check every month.
- FluentSMTP > *Email Logs*: failed notification emails.
- B / C: disk space, memory, service status (`systemctl --failed`, `dcp ps`).
- Google Search Console: indexing errors, security.

### 8.7 Logs

| | Where | Rotation |
|---|---|---|
| A | Control Panel > *Statistics and logs*; `wp-content/debug.log` only during a diagnosis | OVHcloud |
| B | `/var/log/apache2/oasiscouleurs-*.log`, `journalctl -u php8.4-fpm`, `journalctl -u mariadb` | `logrotate` (installed by default) |
| C | `dcp logs [service]` | `json-file`, 5 × 10 MB per container (`docker-compose.prod.yml`) |

Never leave `WP_DEBUG_LOG` enabled in production: the log can contain personal data.

### 8.8 Security

- Accounts: strong unique passwords, one account per person, **Editor** role for content
  management, few administrators; delete unused accounts.
- `DISALLOW_FILE_EDIT` enabled; plugins only from wordpress.org and maintained.
- Sensitive files blocked (`.htaccess` in A / B, Caddyfile in C); `wp-config.php` in 600 / 640.
- Quote attachments outside the web root (`PCC_PRIVATE_DIR`).
- B / C: key-only SSH, fail2ban, firewall, `unattended-upgrades`, no database port open,
  `.env.production` in 600.
- Details: [backup and maintenance, § 7](backup-and-maintenance.md#7-day-to-day-security).

### 8.9 SSL certificate renewal

| | Renewal | Check |
|---|---|---|
| A | automatic (OVHcloud Let's Encrypt) | browser padlock; https://www.ssllabs.com/ssltest/ |
| B | `certbot.timer` timer | `sudo certbot certificates`; `sudo certbot renew --dry-run` |
| C | automatic by Caddy | `dcp logs caddy` ("renew" / "certificate obtained" lines) |

A Let's Encrypt certificate lasts 90 days (a duration Let's Encrypt is reducing), so automatic
renewal must work: if it fails, check the DNS and port 80.

### 8.10 Performance

- OPcache enabled (Docker image, Debian package; OVHcloud: PHP-FPM engine from `.ovhconfig`).
- Images: upload resized photos (2000 px maximum), WebP preferably.
- Compression and browser cache: the project's `.htaccess` (A, B); Caddy (C).
- The project uses no page cache plugin; evaluate one only if measurements
  (https://pagespeed.web.dev/) justify it.
- Keep the installed plugins to the strict minimum.

### 8.11 Scheduled tasks

| | Mechanism |
|---|---|
| A | WP-Cron (triggered by visits). The hosting *Cron* (at most once an hour, script `www/wp-cron.php`) is possible with `DISABLE_WP_CRON`, but brings nothing for this site |
| B | system cron every 5 minutes (§ 6.12) |
| C | WP-Cron (triggered by visits); or, with `DISABLE_WP_CRON`, `*/5 * * * * cd /opt/oasis-couleurs && docker compose -f docker-compose.prod.yml --env-file .env.production run --rm -T wpcli wp cron event run --due-now --quiet` |

Check: `wp cron event list` or *Tools > Site Health* ("Scheduled events").

### 8.12 Database maintenance

Every quarter, after a backup:

```bash
wp transient delete --expired
wp db optimize
wp db size --tables --human-readable
```

(A: phpMyAdmin > select the tables > *Optimize table*.) Revisions are limited to 15 per item
(`WP_POST_REVISIONS`).

### 8.13 Storage

- Delete local UpdraftPlus backups once sent remotely (UpdraftPlus setting); rotate local
  backups (`KEEP_DAYS`, § 6.13).
- Quote attachments accumulate: apply the retention period of the privacy policy (delete
  processed requests from the administration).
- C: `docker image prune` after updates (keep the previous image for rollback).

---

## 9. What could not be verified, assumptions

**Verified while writing (December 2026, outside OVHcloud):**

- `docker-compose.yml` (local): start-up, WordPress installation with WP-CLI, database
  connection, `oc_` prefix, an email captured by Mailpit, database export.
- `docker-compose.prod.yml`: image build, start of the three services, health checks, HTTPS by
  Caddy (**local** certificate for `localhost`, not Let's Encrypt), `www` and HTTP → HTTPS
  redirects, security headers, blocking of `xmlrpc.php`, real IP forwarded to Apache,
  `PCC_PRIVATE_DIR` and SMTP constants read from the environment,
  `scripts/backup-docker-prod.sh` then restore, persistence after `down` / `up`.
- Repository tests: `php tests/unit.php` and `php tests/content.php` without failure.

**Not verified (requires the real infrastructure):** every step in the OVHcloud Control
Panel, FileZilla to the hosting, the OVHcloud database import, real Let's Encrypt
certificate issuance, SMTP sending through `smtp.mail.ovh.net`, the option B `apt` commands on a
Debian 13 VPS, the Edge Network Firewall, plugin installation from wordpress.org (blocked in the
writing environment), and `scripts/prepare-ovh.sh` on a complete site.

**Assumptions to confirm:**

- The domain is (or will be) managed in the OVHcloud Control Panel.
- The Debian 13 image is offered for the chosen VPS (otherwise Debian 12: PHP 8.2 and MariaDB
  10.11, adapt `8.4` in the commands).
- The notification sending address is an OVHcloud MX Plan address.
- Traffic stays that of a showcase site (no finer sizing done).
- The GitHub repository stays private (deploy key in option C).

---

## Sources (official OVHcloud documentation and tools)

The first OVHcloud guides below are linked in their French version (replace `/fr/` with `/en/` in the address for the English version).

- FileZilla and web hosting: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ftp-filezilla-user-guide
- Enabling SFTP: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/enable-sftp
- SSH access: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ssh-on-webhosting
- `.ovhconfig` and PHP version: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/configure-your-web-hosting
- Importing a database: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/sql-importing-mysql-database
- Email sending best practices (SMTP, limits, SPF/DKIM): https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/email-sending-best-practices
- FileZilla Client: https://filezilla-project.org/
- FluentSMTP: https://wordpress.org/plugins/fluent-smtp/ and https://docs.fluentsmtp.com/any-hosting-email-service-with-fluentsmtp
- Better Search Replace: https://wordpress.org/plugins/better-search-replace/
- Change to MariaDB exports: https://mariadb.org/mariadb-dump-file-compatibility-change/
- Web hosting scheduled tasks (Cron): https://docs.ovhcloud.com/en/guides/web-cloud/web-hosting/cron-tasks
- Securing a VPS: https://docs.ovhcloud.com/en/guides/bare-metal-cloud/virtual-private-servers/secure-your-vps
- Installing Docker and Docker Compose on a VPS: https://docs.ovhcloud.com/en/guides/bare-metal-cloud/virtual-private-servers/install-docker-on-vps
- Edge Network Firewall: https://docs.ovhcloud.com/en/guides/bare-metal-cloud/dedicated-servers/firewall-network
- iptables firewall on a VPS: https://docs.ovhcloud.com/en/guides/bare-metal-cloud/virtual-private-servers/firewall-linux-iptable
- WordPress requirements: https://wordpress.org/about/requirements/
- Docker Engine on Debian / Ubuntu: https://docs.docker.com/engine/install/
- Official WordPress image: https://hub.docker.com/_/wordpress
- Caddy (automatic HTTPS): https://caddyserver.com/docs/automatic-https
- Certbot: https://certbot.eff.org/
