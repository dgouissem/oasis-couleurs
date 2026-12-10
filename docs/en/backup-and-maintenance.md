# Backups, restoring and maintenance

*Version française : [../fr/backup-and-maintenance.md](../fr/backup-and-maintenance.md)*

This guide is for the person who maintains the site https://oasiscouleurs.com after it goes
live ([go-live guide](ovhcloud-deployment.md)). Everything is done with free tools:
UpdraftPlus (free), the backups included in the OVHcloud hosting, phpMyAdmin and FileZilla.

The WordPress administration is usually displayed in French: menu names are given in
English, with the French label in brackets when it helps.

## 1. What to back up

| Item | Where | Contains |
|---|---|---|
| Database | OVHcloud MySQL/MariaDB | pages, services, products, portfolio, testimonials, **quote requests**, translations, menus, settings, accounts |
| Media | `www/wp-content/uploads/` | images and documents added in *Media* |
| Quote attachments | `pcc-private/` next to `www` (or `www/wp-content/uploads/pcc-private/`) | files sent by customers (personal data) |
| Child theme and business plugin | `www/wp-content/themes/oasis-couleurs/`, `…/plugins/printing-company-core/` | **already backed up in Git** (GitHub repository) |
| WordPress, GeneratePress, third-party plugins | `www/` | reinstalled from wordpress.org |
| `wp-config.php` | `www/` | passwords: keep a copy in a password manager, **never in Git** |

## 2. Three levels of backup

### 2.1 Automatic at OVHcloud (nothing to do)

- **Files**: the storage space can be restored to **D-1, D-2, D-3, 1 week and 2 weeks**
  (OVHcloud provides nothing older). Includes `pcc-private/`.
- **Database**: OVHcloud keeps a history of backups visible in
  *Databases > ⋮ > Restore a backup* (with the deletion date of each one).

Useful for troubleshooting, but not to be considered as the only backup: it is in the same
place as the site and does not go back far.

### 2.2 UpdraftPlus (main backup, outside the hosting)

*Settings > UpdraftPlus Backups > Settings tab* (*Réglages > Sauvegardes UpdraftPlus*):

| Setting | Recommended value |
|---|---|
| Files backup schedule | **Weekly**, keep **4** backups |
| Database backup schedule | **Daily**, keep **14** backups |
| Remote storage | **Google Drive** or **Dropbox** (free in UpdraftPlus) on an account in the name of Oasis Couleurs; click the authorisation link after saving |
| Files to include | Plugins, Themes, Uploads (ticked), Others |
| Email report | administrator email |

Then **Save Changes** and **Backup Now** (tick database + files) to check that the backup
does arrive on Google Drive / Dropbox.

**Warning:** if the quote attachments are stored outside `www` (`PCC_PRIVATE_DIR`,
recommended), UpdraftPlus does not see them. They are covered by the OVHcloud backups
(2 weeks) and by the monthly copy of § 2.3.

The remote storage account contains personal data (quote requests): a strong password and
two-step verification are mandatory.

### 2.3 Monthly manual copy (5 minutes)

On the first Monday of the month, for example:

1. *Databases > ⋮ > Restore a backup > History* > **Download** the latest backup (or
   phpMyAdmin > *Export* > *Quick* > *SQL*);
2. FileZilla: download `pcc-private/` and `www/wp-content/uploads/`;
3. store everything in a dated folder on an external drive or an encrypted storage, and
   delete the copies older than 12 months.

## 3. Before each significant change

Before a WordPress or plugin update, a new file upload or a mass change:
**UpdraftPlus > Backup Now** (database + files). The free version does not do it
automatically before updates.

## 4. Restoring

Choose the method according to the problem, from the most targeted to the broadest.

### 4.1 Deleted or damaged content

- Page or record changed by mistake: in the editor, right panel > **Revisions** > choose a
  version > **Restore This Revision**.
- Item deleted less than 30 days ago: *Trash* of the relevant list > **Restore**.

### 4.2 Site broken after an update: UpdraftPlus

*Settings > UpdraftPlus Backups > Existing backups* > **Restore** on the chosen backup >
tick the items (often: Plugins and/or Database) > **Next** > **Restore**. The backup is
fetched from Google Drive / Dropbox if it is no longer on the server.

### 4.3 Administration not reachable

1. FileZilla: rename `www/wp-content/plugins/` to `plugins-off` to disable all plugins (or
   only the folder of the plugin at fault), then try to log in; put the original name back
   afterwards and reactivate them one by one.
2. If that is not enough: OVHcloud restore.

### 4.4 OVHcloud restore (files and/or database)

- **Files**: *Web hosting > FTP-SSH tab > Restore a backup* > choose the date >
  **Restore**. This **replaces the whole storage space** with its state at that date
  (including the attachments received since). To recover a single file, connect instead
  over FTP with the login followed by `-snap0` (D-1), `-snap1` (D-2), `-snap2` (D-3),
  `-snap3` (1 week) or `-snap4` (2 weeks) and download only what is needed.
- **Database**: *Databases > ⋮ > Restore a backup* > choose the date > restore.
  Quote requests received **after** that date are lost: export them first
  (*Oasis Couleurs > Quote and contact requests*, or write down their contact details).

### 4.5 Starting from scratch (hosting lost, hacking)

1. New empty hosting / database, § 5.4 of the [go-live guide](ovhcloud-deployment.md).
2. Install WordPress in French, then UpdraftPlus, connect it to the same Google Drive /
   Dropbox, **Rescan remote storage**, and restore everything.
3. Or: reinstall from Git + latest database export + latest copy of the media
   (§ 5.6 to 5.9 of the go-live guide).
4. After a hack: change **all** passwords (WordPress, database, FTP, email, customer area)
   and use new secret keys in `wp-config.php`.

## 5. Testing the restore (every 3 months)

The specification requires **tested** restore procedures. A risk-free test, on a computer,
with the repository's Docker environment:

1. Download from Google Drive / Dropbox the latest full UpdraftPlus backup
   (`…-db.gz`, `…-plugins.zip`, `…-themes.zip`, `…-uploads.zip`, `…-others.zip` files).
2. Locally: `docker compose up -d` then http://localhost:8080/wp-admin > *Settings >
   UpdraftPlus Backups* > **Upload backup files** > choose these files > **Restore** (tick
   everything). UpdraftPlus replaces `https://oasiscouleurs.com` with
   `http://localhost:8080`.
3. Check: FR / EN / AR home page, a service record, the latest requests received, the media.
4. Record the result (date, backup tested, duration, any problem) in the table below or in
   a file kept by Oasis Couleurs.

| Date | Backup tested | Result | By |
|---|---|---|---|
| | | | |

The personal data of the requests then ends up on the computer: delete the local test
environment afterwards (`docker compose down -v`).

## 6. Updates

| Frequency | What | How |
|---|---|---|
| Every week (10 min) | *Dashboard > Updates*: WordPress, plugins, themes, translations | backup (§ 3), then update **one thing at a time**; check the FR / AR home page and the quote form after each important plugin |
| Security updates | WordPress applies minor updates on its own (7.x.**y**) | leave enabled |
| Every month | *Tools > Site Health*: handle the recommendations; check the PHP version | |
| Every year | PHP version (`.ovhconfig`, § 5.4.6 of the go-live guide) | move to the next version offered by OVHcloud, **locally first** (change the image in `docker-compose.yml`), then online |

Recommended order when everything needs updating: plugins → parent theme → WordPress →
translations. GeneratePress (parent theme) can be updated safely: the customisations are in
the child theme.

**Never** edit the files of GeneratePress or of third-party plugins: they would be
overwritten by the update. Any customisation goes into the child theme or into
`printing-company-core`, through Git.

## 7. Day-to-day security

- One account per person, minimal role: **Editor** to manage content and requests,
  **Administrator** only for the settings (*Users*).
- Long and unique passwords, in a free password manager (Bitwarden, KeePassXC).
- Delete the accounts of people who leave.
- Delete unused disabled plugins and themes (*Plugins*, *Appearance > Themes*: keep
  GeneratePress and Oasis Couleurs; a recent WordPress default theme can stay as a fallback).
- The administration file editor is disabled (`DISALLOW_FILE_EDIT`): this is intentional.
- Form anti-spam built into the plugin (honeypot field, minimum delay, hourly limit):
  *Oasis Couleurs > Settings*.
- Never install a "nulled" plugin (pirated paid version).

## 8. GDPR: requests and personal data

- Requests are **never deleted automatically** (Oasis Couleurs' choice). The retention
  period written in the privacy policy must therefore be **applied by hand**: once a
  quarter, *Oasis Couleurs > Quote and contact requests*, filter by status *Done* /
  *Archived*, sort by date, select those older than this period, **Delete Permanently**
  (attachments are deleted with the request). Automatic deletion can also be enabled in
  *Oasis Couleurs > Settings* (number of months, 0 = never).
- A person asks to access or erase their data: *Tools > Export Personal Data* or *Erase
  Personal Data*, enter their email, send the confirmation request, then process it.
  Answer within the legal deadline (one month).
- Backups also contain this data: it disappears when the backups expire (§ 2).

## 9. Common problems

| Problem | Solution |
|---|---|
| Quote notifications no longer arrive | *Settings > FluentSMTP > Email Test*; *Email Logs* for the error; has the password of the email address changed? (update it in `wp-config.php`). The request is always saved in *Oasis Couleurs > Quote and contact requests* |
| A customer says their submission failed | file size or type: limits in *Oasis Couleurs > Settings*; too many submissions from the same connection (anti-spam hourly limit) |
| A page shows text in another language | the translation does not exist: *Pages*, flag column, **+** to create it ([administration guide](administration-guide.md), § 9) |
| A translated page returns a 404 error | *Settings > Permalinks > Save Changes* |
| Arabic is displayed left-to-right | *Languages*: the Arabic language must have the "Right to left" option; clear the browser cache |
| "There has been a critical error on this website" message | WordPress sends the administrator an email with a recovery mode link: open it, disable the plugin at fault, then § 4.2 |
| "Error establishing a database connection" | database password changed in the customer area without updating `wp-config.php`; OVHcloud incident (https://www.status-ovhcloud.com/) |
| Slow site | images too heavy (resize them to 2000 px at most and prefer WebP before uploading); unnecessary plugins; https://pagespeed.web.dev/ |
| Disk space full | UpdraftPlus keeps local copies: keep fewer (§ 2.2); delete old files from `wp-content/updraft/` |
| Update stuck ("Briefly unavailable for scheduled maintenance") | FileZilla: delete the `www/.maintenance` file |

## 10. Future developments

The site can later host, without any mandatory paid dependency: a shop and online payment
(WooCommerce, free), a customer area, order tracking, product customisation and automated
quotes (building on the content types and the quote module of `printing-company-core`).
Each of these developments is built and tested locally, then deployed as in § 5.10.3 of the
go-live guide.

## Sources

- Restoring the OVHcloud storage space: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ftp-save-and-backup
- Retrieving an OVHcloud database backup: https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/sql-database-export
- UpdraftPlus: https://wordpress.org/plugins/updraftplus/ and https://teamupdraft.com/blog/updraftplus-releases-free-wordpress-migration-features/
