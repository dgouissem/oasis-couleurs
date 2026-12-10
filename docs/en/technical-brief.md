# Technical brief – choice of tools (step 1)

*Version française : [../fr/technical-brief.md](../fr/technical-brief.md)*

Project: Oasis Couleurs WordPress site (oasiscouleurs.com)
Date: 8 December 2026
Status: approved; steps 1 to 4 completed (update of 10 December 2026, see below)

> **Update of 10 December 2026.** This brief is the decision record of step 1; all the
> choices below have been applied. Since then: current versions are 0.4.0 for the child
> theme and 0.4.1 for the plugin; fonts chosen are Inter and Noto Sans Arabic (plus five
> free fonts to choose from in the styles, see [brand guidelines](brand-guidelines.md));
> colours, fonts and header and footer options can be changed in
> *Oasis Couleurs > Site appearance* ([plugin and theme](plugin-and-theme.md));
> FluentSMTP chosen for the emails (§ 8). Points still open: see § 13.

This brief confirms the tools chosen and explains why. Each tool is free and under a free
software licence (GPL). Versions and licences were recorded on 8 December 2026 from the
official pages (wordpress.org, header files of the themes and plugins); they will be
checked again at installation time.

## 1. Summary of the choices

| Need | Tool chosen | Licence | Version recorded | Paid version required? |
|---|---|---|---|---|
| CMS | WordPress 7.x (latest stable version) | GPLv2+ | 7.1 (7.2 announced for 8 Dec. 2026) | No |
| Database | MariaDB 11.8 LTS locally, MySQL/MariaDB at OVHcloud | GPLv2 | 11.8 LTS | No |
| PHP | 8.4 recommended (8.1 minimum for our code) | PHP License | — | No |
| Parent theme | GeneratePress (free version) | GPLv2+ | 3.6.1 | No (GP Premium not used) |
| Child theme | `oasis-couleurs` (this repository) | GPLv2+ | 0.1.0 (0.4.0 on 10 Dec.) | — |
| Business plugin | `printing-company-core` (this repository) | GPLv2+ | 0.1.0 (0.4.1 on 10 Dec.) | — |
| Multilingual FR/EN/AR | Polylang (free) | GPLv3+ | 3.9.3 | No |
| SEO | The SEO Framework (free) | GPL | 5.2.3 | No |
| Forms + anti-spam | Built into `printing-company-core` | GPLv2+ | — | No |
| Backups / migration | UpdraftPlus (free) | GPLv3+ | 1.26.16 | No |
| Sending emails (SMTP) | FluentSMTP (free, no paid version) — chosen in step 4 | open source, GPL-compatible (required by wordpress.org) | 2.5.0 | No |
| Address replacement without the command line | Better Search Replace (free), only during the migration | open source, GPL-compatible | 1.4.11 | No |
| File transfer | FileZilla Client | GPLv2+ | — | No |
| Fonts | Self-hosted free fonts (SIL OFL licence) | OFL 1.1 | — | No |

## 2. Parent theme: GeneratePress (free)

- **Licence checked**: `style.css` header: "GNU General Public License v2 or later".
- **wordpress.org page**: version 3.6.1, 500,000+ active installations, WordPress 6.5+ and
  PHP 7.4+, "RTL language support" tag.
- **Why**: very light theme, Gutenberg-compatible, maintained for a long time, native RTL
  support (useful for Arabic). The free version is enough: the specific layout will be
  done in the child theme and with the native WordPress blocks.
- **What we do not use**: GP Premium and GenerateBlocks Pro (paid).
- **Alternatives set aside**: Kadence and Astra (free, GPL) are also valid, but push more
  towards their paid offers and load more options than we need. This choice can be
  reviewed if you prefer.

Rule: the parent theme and the WordPress core are never changed. Everything goes through
the child theme and the plugin.

## 3. Multilingual: Polylang (free)

- **Licence checked**: readme: "GPLv3 or later".
- **wordpress.org page**: version 3.9.3, 900,000+ active installations, tested up to
  WordPress 7.2, WordPress 6.8+ and PHP 7.4+.
- **What the free version covers (checked on the page)**:
  - translation of pages, posts, media, menus, **custom post types and taxonomies**
    (so services, products, portfolio, testimonials);
  - **RTL languages supported** (Arabic): WordPress then switches to `dir="rtl"` and
    `lang="ar"`;
  - language switcher as a block, widget or menu item (for the header);
  - string translation (footer texts, contact details, etc.);
  - one language per URL (`/en/`, `/ar/`), with `hreflang` tags (to be confirmed on the
    local installation in step 3).
- **Limits of the free version (checked) and how we work around them**:
  - *No translation of the base slugs of content types* (e.g. `/ar/services/…` keeps
    "services"): acceptable; the titles and slugs of each record stay translatable.
  - *No automatic duplication of a page into its translation*: translations will be created
    by a WP-CLI script in step 3, then stay editable.
  - *No DeepL automatic translation*: not needed, the FR/EN/AR texts are provided in the
    specification.
- **Alternative set aside**: free TranslatePress only allows **one translation language**
  (bilingual site); the paid add-on would be needed for FR + EN + AR. WPML is paid.

## 4. SEO: The SEO Framework (free)

- **wordpress.org page**: version 5.2.3, 200,000+ active installations, WordPress 7.0+,
  PHP 7.4+.
- **Covers**: titles and meta descriptions per page, XML sitemap (integrated with the
  WordPress sitemaps), Schema.org structured data (JSON-LD), canonical tags, robots.txt.
  Polylang is listed among the compatible translation plugins.
- **Why**: light, no advertising or upselling in the administration, all useful features
  in the free version.
- **Alternative**: free Yoast SEO, explicitly compatible with Polylang, remains a plan B
  if the integration causes problems in step 3.
- `hreflang` is handled by Polylang, not by the SEO plugin.

## 5. Forms (quote, contact) and anti-spam

**Choice: built into `printing-company-core`, without a forms plugin.**

Reasons:
- the specification asks to **save the requests in the database** with **statuses** (New,
  In progress, Waiting, Done, Archived), a dashboard and **prefilling** from a product.
  The usual free plugins (e.g. Contact Form 7) do not save submissions, or reserve these
  features for their paid version;
- the security of attachments must be controlled end to end.

Planned security (step 2):
- WordPress nonces, server-side validation and escaping, prepared queries;
- attachments: allow-list of extensions **and** check of the real MIME type, maximum size,
  random file names, storage in a private folder not reachable by URL, download reserved
  for administrators;
- anti-spam **without any external service**: honeypot field, minimum filling time, limit
  on the number of submissions per IP address (hashed IP, GDPR). No reCAPTCHA: it is a
  Google service that sets cookies and transfers data outside the EU.
- GDPR consent checkbox with a link to the privacy policy.

Antispam Bee was considered: it only protects comments, not forms (according to its FAQ).
It is therefore not used.

## 6. Custom fields

Fields declared with the native WordPress API (`register_post_meta`, meta boxes and
Gutenberg panels), without ACF. One dependency less to maintain, and everything stays in
the business plugin.

## 7. Backups and migration: UpdraftPlus (free)

- **Licence checked**: GNU GPL v3 or later. Version 1.26.16, tested up to WordPress 7.2.
- **Free**: manual or scheduled backups, upload to Google Drive, Dropbox, S3, FTP or email,
  restore, migration with URL replacement compatible with serialised data.
- **Paid (not needed)**: backup before updates, SFTP, incremental backups, etc.
- Complemented by the OVHcloud hosting backups and by manual exports of the database
  (phpMyAdmin): see [backup and maintenance](backup-and-maintenance.md).
- The initial go-live does not use UpdraftPlus: `scripts/prepare-ovh.sh` replaces the
  addresses with WP-CLI (`wp search-replace`, compatible with serialised data); Better
  Search Replace (free, open source) is the solution without the command line. See
  [going live](ovhcloud-deployment.md).

## 8. Emails

Notifications use `wp_mail()`. Locally, they are captured by Mailpit (nothing is actually
sent). In production, sending will go through OVHcloud email over SMTP
(`smtp.mail.ovh.net`, port 465 SSL) with **FluentSMTP** (open source, entirely free, no
paid version, tested up to WordPress 7.2, version 2.5.0 in December 2026). The SMTP
credentials are read from `wp-config.php` (constants `FLUENTMAIL_SMTP_USERNAME` /
`FLUENTMAIL_SMTP_PASSWORD`), never stored in the database. WP Mail SMTP (free version of a
paid product) remains a plan B. See
[going live, § 5.9.4](ovhcloud-deployment.md#594-email-notifications-fluentsmtp).

## 9. Fonts and visual identity

- Brand palette taken from the logo: cyan `#08A2ED`, magenta `#F50683`, yellow `#FAD20F`,
  black `#111111`, with neutrals. These are default values, editable from the
  administration (step 2).
- Free fonts (SIL Open Font License) **hosted on the site**, not loaded from Google Fonts
  (GDPR). A modern Latin font and a compatible Arabic font (Noto Sans Arabic family or
  equivalent) will be chosen in step 2.
- Logo provided: `assets/brand/logo-oasis-couleurs.jpg`. A vector or transparent PNG
  version would be ideal for the header and the favicon.

## 10. Environments

| Environment | Where | `WP_ENVIRONMENT_TYPE` | Indexing |
|---|---|---|---|
| Local | Docker (provided) or XAMPP | `local` | No |
| Staging | OVHcloud subdomain (e.g. `preprod.oasiscouleurs.com`), password-protected | `staging` | No |
| Production | `https://oasiscouleurs.com` on OVHcloud | `production` | Yes |

Credentials (database, SMTP, WordPress salts) are never in Git: `.env` locally,
`wp-config.php` on the server.

## 11. Repository structure

```
assets/brand/                     logo and palette
config/                           PHP settings and mu-plugins of the local site
docs/fr/                          French documentation (reference): this brief, setup, deployment…
docs/en/                          English versions, same file names
docs/assets/                      screenshots used by the documentation
scripts/bootstrap.sh              automatic local installation (WP-CLI)
wp-content/themes/oasis-couleurs/ child theme
wp-content/plugins/printing-company-core/ business plugin
docker-compose.yml                local environment
```

Only our code is versioned. The WordPress core, GeneratePress and the third-party plugins
are installed by `scripts/bootstrap.sh` (or by hand with XAMPP) and are never changed.

## 12. Future developments without paid dependencies

Shop and online payment: WooCommerce (GPL, free) will fit in naturally. Customer area,
order tracking and automated quotes can build on the content types and the quote module of
`printing-company-core`.

## 13. Points to confirm

1. GeneratePress as the parent theme (or do you prefer Kadence / Astra?). *Applied:
   GeneratePress has been used since step 2.*
2. Service area (for local SEO and the site's time zone). *Still open.*
3. Availability of a vector logo (SVG/AI/PDF) or transparent PNG. *Still open.*
4. OVHcloud hosting plan chosen (for the PHP version and the sending limits). *Still open.*

## Sources

- GeneratePress: https://wordpress.org/themes/generatepress/
- Polylang: https://wordpress.org/plugins/polylang/ and https://wordpress.org/plugins/polylang/faq/
- TranslatePress: https://wordpress.org/plugins/translatepress-multilingual/
- The SEO Framework: https://wordpress.org/plugins/autodescription/
- Antispam Bee: https://wordpress.org/plugins/antispam-bee/
- UpdraftPlus: https://wordpress.org/plugins/updraftplus/
- WordPress server environment: https://make.wordpress.org/hosting/handbook/server-environment/
