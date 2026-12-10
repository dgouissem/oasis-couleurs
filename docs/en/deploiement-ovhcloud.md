# Going live on OVHcloud with FileZilla

*Version française : [../deploiement-ovhcloud.md](../deploiement-ovhcloud.md)*

This guide explains how to move from the local site (Docker or XAMPP) to the public site
**https://oasiscouleurs.com** on an OVHcloud web hosting plan, with FileZilla Client for
the files and phpMyAdmin (or the OVHcloud console) for the database.

It follows the 7 steps of the specification (§ 15). Before starting, also read the
[go-live checklist](checklist-mise-en-ligne.md).

The OVHcloud Control Panel menu names are those of its documentation in December 2026;
they may change slightly. The OVHcloud Control Panel is often used in French: French
labels are given in brackets when it helps. Links to the official documentation are given
at the end.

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
> separately (§ 8).

---

## 1. What you need before starting

| Item | Where to find it |
|---|---|
| Access to the OVHcloud Control Panel | https://www.ovhcloud.com/fr/ → Customer area |
| An active OVHcloud web hosting plan (Perso, Pro or higher) | Web Cloud > Web hosting |
| The `oasiscouleurs.com` domain (at OVHcloud or elsewhere) | Web Cloud > Domain names |
| An email address on the domain, to send the notifications (e.g. `contact@oasiscouleurs.com`) | Web Cloud > Emails (MX Plan included with the hosting) |
| FileZilla **Client** (free, GPL) | https://filezilla-project.org/ — take the *Client*, not the *Server* |
| The local site finished and tested | [local setup](local-setup.md) |

**Which plan?** All plans are suitable. **Pro** plans and above also give **SSH** access,
useful but not essential: this whole guide works without SSH.

---

## 2. Step 1 – Preparing the site locally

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
     (see the [checklist](checklist-mise-en-ligne.md));
   - *Users*: delete the test accounts.
4. **Full backup of the local site**: the script of § 3 makes one automatically
   (`base-locale-sauvegarde.sql`). With XAMPP: export the database in phpMyAdmin and copy
   the `htdocs/oasis-couleurs` folder somewhere else.

---

## 3. Preparing the go-live package

### 3.1 With Docker (recommended): one command

```bash
./scripts/prepare-ovh.sh                 # default final address: https://oasiscouleurs.com
./scripts/prepare-ovh.sh https://preprod.oasiscouleurs.com   # for a staging site
```

The script creates `deploy/YYYY-MM-DD_HHMM/` (folder ignored by Git):

| File | Role | Destination on OVHcloud |
|---|---|---|
| `www/` | complete WordPress: core in French, GeneratePress, child theme, plugins, translations, media | content of the `www/` folder |
| `.ovhconfig` | PHP 8.4, PHP-FPM | root of the hosting, next to `www/` |
| `wp-config.php` | template **to be completed** (§ 7) | `www/wp-config.php` |
| `base-production.sql.gz` | database, addresses already replaced | import (§ 8) |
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

### 3.2 With XAMPP: by hand

1. **Files**: copy the whole `htdocs/oasis-couleurs/` folder into a working folder, then
   delete `wp-config.php`, `wp-content/debug.log`, `wp-content/updraft/`,
   `wp-content/cache/` and `wp-content/uploads/pcc-private/` from it. Copy
   `config/production/htaccess-ovh` into this folder as `.htaccess` (replaces the local
   one), and prepare `config/production/ovhconfig` as `.ovhconfig` and
   `config/production/wp-config-ovh.php` as `wp-config.php`.
2. **Database**: local phpMyAdmin (http://localhost/phpmyadmin) > `oasis_wp` database >
   **Export** > *Quick* method, *SQL* format > **Export**. The `http://localhost/oasis-couleurs`
   addresses will be replaced **after** the import, on the server (§ 8.4).

---

## 4. Step 2 – Configuring OVHcloud

### 4.1 Attaching the domain to the hosting

*Web Cloud > Web hosting > (your hosting) > **Multisite** tab*.

- Check that `oasiscouleurs.com` **and** `www.oasiscouleurs.com` are listed, with the
  **root folder `www`**. Otherwise: **Add a domain or subdomain**, folder `www`.
- If the domain is at OVHcloud, tick the automatic configuration of the DNS zone.

### 4.2 Checking the DNS

- Domain at OVHcloud: *Web Cloud > Domain names > oasiscouleurs.com > DNS zone*: the `A`
  (and `AAAA`) records of `oasiscouleurs.com` and `www` must point to the IP address of the
  hosting (*General information* tab of the hosting).
- Domain at another registrar: create the same records there.
- A DNS change can take **up to 24 h** (often less). Check with a free tool such as
  https://www.whatsmydns.net/ (search for `oasiscouleurs.com`, type A).
- Email: keep (or add) the **MX**, **SPF**, **DKIM** and **DMARC** records offered by
  OVHcloud, so that the site's notifications do not end up in spam.

### 4.3 Enabling the SSL certificate (HTTPS)

- **Multisite** tab: for `oasiscouleurs.com` and `www.oasiscouleurs.com`, SSL column, choose
  **Modify** and tick SSL (or the **Enable SSL** button, depending on the interface).
- **General information** tab > *SSL certificate*: **Order a certificate** > **Let's
  Encrypt** certificate (free, renewed automatically), or **Regenerate** if it already exists.
- The certificate is only issued once the DNS points to the hosting (§ 4.2).
- Check that https://oasiscouleurs.com shows a padlock before enabling the HTTPS redirect
  of § 9.1.

### 4.4 Creating (or choosing) the database

***Databases** tab*:

- **Create a database**: type **MySQL** (or MariaDB if offered), latest version offered.
  Choose a strong password (password manager).
- Write down, somewhere safe (never in Git, never by email):
  **database name**, **user**, **password**, **server** ("Server" or "Address" column, in
  the form `xxxxxx.mysql.db`).
- If a database already exists and contains another site: create another one rather than
  mixing the tables.

### 4.5 Getting the SFTP credentials

***FTP-SSH** tab*:

- write down the **FTP server** (`ftp.clusterXXX.hosting.ovh.net`), the **login** and the
  **home directory path** (useful in § 7.3);
- **SFTP** column of the user: if "Disabled", button **⋮ > Modify** > *Connection
  protocols*: **FTP and SFTP** (or **FTP, SFTP and SSH** on Pro plans and above) >
  **Confirm**. SFTP is free on all plans;
- forgotten password: **⋮ > Change password**.

### 4.6 PHP version

The package's `.ovhconfig` file sets **PHP 8.4** (PHP-FPM engine, `stable64` image).
It is uploaded in § 6. To check afterwards: *General information* tab, "Global PHP
version" line, or in WordPress *Tools > Site Health > Info > Server*.

### 4.7 Sending email address

*Web Cloud > Emails > oasiscouleurs.com*: create (if needed) the address that will send the
site's notifications, for example `contact@oasiscouleurs.com`, with a strong password.
It will be the sender of the quote notifications (§ 9.4).

---

## 5. Step 3 – FileZilla connection

In FileZilla: **File > Site Manager > New site** (name: *Oasis Couleurs – OVHcloud*).

| Field | Value |
|---|---|
| Protocol | **SFTP – SSH File Transfer Protocol** |
| Host | `ftp.clusterXXX.hosting.ovh.net` (FTP-SSH tab, § 4.5) |
| Port | **22** (*Cloud Web* hosting: the port shown in the FTP-SSH tab) |
| Logon type | Normal |
| User | the FTP login (§ 4.5) |
| Password | the FTP password |

Then **Connect**. On the first connection, FileZilla shows the server fingerprint: tick
*Always trust this host* and confirm.

- If SFTP refuses the connection, check that it is enabled (§ 4.5) and wait a few minutes.
  **Avoid plain FTP (port 21, unencrypted)**: it sends the password in clear text.
- Do not let FileZilla remember the password on a shared computer
  (*Logon type: Ask for password*).
- Recommended setting: *Edit > Settings > Transfers*: 2 simultaneous transfers at most
  (avoids disconnections on shared hosting).

---

## 6. Step 4 – Transferring the files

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
5. Complete `wp-config.php` (§ 7), then upload it into `www/`.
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

## 7. Completing `wp-config.php`

Open `deploy/…/wp-config.php` with a text editor (VS Code, Notepad++ — not Word).

### 7.1 Database

Replace `[nom-de-la-base]`, `[utilisateur-de-la-base]`, `[mot-de-passe-de-la-base]` and
`[serveur].mysql.db` with the values written down in § 4.4. **Keep `$table_prefix = 'oc_';`**:
it is the prefix of the exported database.

### 7.2 Secret keys

Open https://api.wordpress.org/secret-key/1.1/salt/: the page shows 8 fresh lines.
Copy them in place of the 8 lines `define( '…_KEY', '[à générer]' );` / `…_SALT`.

### 7.3 Quote attachments outside `www` (recommended)

The files sent with the quote requests are already protected in
`wp-content/uploads/pcc-private/`. It is safer to store them **outside the public folder**
`www`:

1. In FileZilla, at the root (next to `www`): right-click > *Create directory*:
   `pcc-private`.
2. Full path: **home directory path** (FTP-SSH tab, § 4.5) + `/pcc-private`,
   for example `/home/oasisxx/pcc-private`. It can also be found after installation in
   *Tools > Site Health > Info > Directories and Sizes* (WordPress directory location =
   `…/www`; replace `www` with `pcc-private`).
3. In `wp-config.php`, remove the `//` in front of the line `define( 'PCC_PRIVATE_DIR', … );`
   and put this path in it.

To be done **before** receiving the first real requests (otherwise the files already
received stay in the old location and have to be moved by hand).

### 7.4 Email (SMTP)

Replace `[adresse-e-mail-ovh-complete]` and `[mot-de-passe-de-cette-adresse]` with the
address created in § 4.7 and its password. FluentSMTP reads them directly from this file
(§ 9.4): the password is therefore never stored in the database.

Save, upload the file into `www/` (§ 6, item 5), then **delete it from the `deploy/`
folder** or store that folder somewhere safe: it contains passwords.

---

## 8. Step 5 – Migrating the database

FileZilla **does not migrate** the database. It is imported separately.

### 8.1 Importing the file

**Method A – OVHcloud console (the simplest)**: *Web hosting > Databases tab > ⋮ (row of
the database) > **Import a file*** > upload `base-production.sql.gz` (accepted formats:
SQL, TXT, GZ). Tick **Empty the database before the import** if the database is not new.
An email confirms the end of the import.

**Method B – phpMyAdmin**: same menu **⋮ > Go to phpMyAdmin**, log in with the database
user and password, choose the database on the left, **Import** tab, choose the file,
**Import**. If the file exceeds the limit shown by phpMyAdmin, use method A.

### 8.2 Checking the connection

Open https://oasiscouleurs.com (or `http://` if the certificate is not active yet):

| What is shown | Probable cause |
|---|---|
| The Oasis Couleurs home page | ✔ |
| "Error establishing a database connection" | wrong value in `wp-config.php` (§ 7.1): server, name, user or password |
| The WordPress installation screen | wrong `$table_prefix` (must be `oc_`) or incomplete import |
| OVHcloud "Site under construction" page | OVHcloud `index.html` left in `www/` (delete it) |
| Error 500 | see § 11 |

### 8.3 Checking the addresses

Log in to https://oasiscouleurs.com/wp-admin with the administrator account of the local
site, then:

- *Settings > General*: **WordPress Address** and **Site Address** =
  `https://oasiscouleurs.com`;
- open `/`, `/en/` and `/ar/`, click some menu links and the language switcher: no address
  must lead to `localhost`;
- view the source code of a page (Ctrl+U) and search for `localhost`: no result.

### 8.4 Replacing the addresses on the server (XAMPP, or if `localhost` remains)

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
4. Redo § 8.3, then **deactivate and delete** Better Search Replace.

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

## 9. Step 6 – Going live

### 9.1 HTTPS

1. Check that https://oasiscouleurs.com opens with the padlock (§ 4.3).
2. In FileZilla, edit `www/.htaccess` (right-click > *View/Edit*): remove the `# ` at the
   start of the 6 lines of the block "1. Tout en HTTPS, sans www" (everything over HTTPS,
   without www; from `<IfModule…` to `</IfModule>`). Save; FileZilla offers to upload the
   file again: **Yes**.
3. Test: `http://oasiscouleurs.com`, `http://www.oasiscouleurs.com` and
   `https://www.oasiscouleurs.com/en/` must arrive at `https://oasiscouleurs.com/…`.

If the site becomes unreachable ("too many redirects"), put the `#` back and check the
certificate.

### 9.2 Permalinks

*Settings > Permalinks*: check "Post name" and click **Save Changes** (even without changing
anything: this regenerates the rules). Then open an Arabic page, for example
https://oasiscouleurs.com/ar/ and a service page: no 404 error.

### 9.3 Production settings

- *Settings > Reading*: **untick** "Discourage search engines from indexing this site" (the
  local site had it ticked). **To be done last**, once the
  [checklist](checklist-mise-en-ligne.md) is complete.
- *Settings > General*: administration email = a real address that is read.
- *Oasis Couleurs > Settings*: notification email for the requests, contact details.

### 9.4 Email notifications (FluentSMTP)

Without SMTP settings, emails are sent through the hosting's mail function and often end
up in spam. Chosen plugin: **FluentSMTP** (free, open source, no paid version).

1. *Plugins > Add New Plugin*: **FluentSMTP** > Install > Activate.
2. *Settings > FluentSMTP* > **Other SMTP** (generic SMTP):

   | Field | Value |
   |---|---|
   | From Email (sender) | the address of § 4.7, tick *Force From Email* |
   | From Name | `Oasis Couleurs` |
   | SMTP Host | `smtp.mail.ovh.net` (`smtp.mail.ovh.ca` for an OVHcloud Canada account) |
   | SMTP Port | **465** |
   | Encryption | **SSL** |
   | Use Auto TLS | enabled |
   | Authentication | Yes |
   | Access Keys Storage | **Access Keys in Config File** (credentials read from `wp-config.php`, § 7.4) |

   (If port 465 is refused: 587 with *TLS* / STARTTLS.)
3. **Save Connection Settings**, then the **Email Test** tab: send a test to an external
   address (Gmail, etc.). Check that it arrives in the inbox, not in spam.
4. OVHcloud limits: about 200 emails per hour and per MX Plan address. More than enough for
   quote notifications; do not use this address for a newsletter.

### 9.5 Functional tests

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

### 9.6 Backups

Before opening to the public: set up UpdraftPlus and make a **first full backup**
([backup and maintenance](sauvegarde-et-maintenance.md), § 2).

---

## 10. Step 7 – Final check and rollback

### 10.1 Final check

- Desktop: Chrome or Firefox, and Safari or Edge.
- Mobile: an Android phone and an iPhone if possible, in FR and AR.
- Free tools: https://pagespeed.web.dev/ (performance, on the home page and a service
  page); https://validator.w3.org/ (markup); https://www.ssllabs.com/ssltest/
  (certificate, grade A expected).
- Optional but recommended: declare the site in **Google Search Console** and **Bing
  Webmaster Tools** (free) and submit `https://oasiscouleurs.com/sitemap.xml` there.

### 10.2 Rollback procedure

Keep it at hand on the go-live day.

| Situation | What to do |
|---|---|
| The site does not work after the **first** go-live | nothing is lost: the local site and `base-locale-sauvegarde.sql` are intact. Fix (§ 11) then redo § 6 to 8. To put the placeholder page back: empty `www/` |
| An **update** or a **new file upload** breaks a site already live | restore the previous day's UpdraftPlus backup, or the OVHcloud storage space (D-1, D-2, D-3, 1 or 2 weeks): [backup and maintenance, § 4](sauvegarde-et-maintenance.md#4-restoring) |
| A **database error** (failed import, wrong replacement) | *Databases > ⋮ > Restore a backup* (OVHcloud automatic backups) or re-import of the latest export |

Golden rule: **always a full backup right before** a go-live, a significant update or a new
file upload.

### 10.3 Later releases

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

## 11. Common problems during the go-live

| Symptom | Solution |
|---|---|
| FileZilla: "Connection refused" / "Could not connect to server" | SFTP not enabled (§ 4.5), wrong host, wrong port; wait 5 min after a password change |
| FileZilla: "Authentication failed" | wrong FTP login or password; reset it in the FTP-SSH tab |
| Error 500 | `.htaccess` badly edited (upload the one from the package again); `.ovhconfig` misplaced or badly written; file badly transferred (rerun the failed transfers) |
| Error 403 on the whole site | permissions: folders 705, files 604; `www` at 705 |
| Blank page | temporarily set `WP_DEBUG_LOG` to `true` in `wp-config.php`, reload, read `wp-content/debug.log`, then set it back to `false` and delete the log |
| 404 error on every page except the home page | `.htaccess` missing (hidden file not uploaded); *Settings > Permalinks > Save Changes* |
| English or Arabic pages in 404 | *Settings > Permalinks > Save Changes*; *Languages > Settings > URL modifications*: "The language is set from the directory name in pretty permalinks" |
| Broken layout, missing images | remaining `localhost` addresses (§ 8.4); clear the browser cache |
| SQL import: "#1273 – Unknown collation" | file not produced by `prepare-ovh.sh`: redo the export with the script, or replace `utf8mb4_uca1400_ai_ci` with `utf8mb4_unicode_520_ci` **in the uncompressed .sql** (the only text change allowed in this file) |
| SQL import: "ERROR at line 1" / "sandbox mode" | same cause: redo the export with the script, or delete the very first line `/*M!999999\- enable the sandbox mode */` |
| Emails do not arrive | FluentSMTP > *Email Logs* to see the error; password of the address; port 465 SSL or 587 TLS; SPF/DKIM records |
| "Too many redirects" | HTTPS redirect enabled without a valid certificate (§ 9.1) |

---

## Sources (official OVHcloud documentation and tools)

The OVHcloud guides below are linked in their French version.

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
