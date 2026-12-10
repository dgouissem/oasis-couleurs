# Go-live checklist

*Version française : [../checklist-mise-en-ligne.md](../checklist-mise-en-ligne.md)*

Print or copy it, and tick in order. References point to the
[go-live guide](ovhcloud-deployment.md) (GL), the [administration guide](administration-guide.md)
(ADM), the [backup and maintenance](backup-and-maintenance.md) guide (BAK) and the
[content and SEO](content-and-seo.md) document (SEO).

## A. Information to be provided by Oasis Couleurs (blocking)

Without this information, the related lines stay hidden on the site, but some of them are
**legally mandatory** before opening the site to the public.

- [ ] **Legal notice** (FR, EN, AR): company name and legal form, registered office address,
      registration number, email, phone, publication manager.
      *(SEO § 4, item 1)*
- [x] **Host** in the legal notice (FR, EN, AR): OVH SAS, SAS with a capital of
      €50,000,000, RCS Lille Métropole 424 761 419, 2 rue Kellermann, 59100 Roubaix, France,
      phone 1007 (checked on 9 December 2026 on https://www.ovhcloud.com/fr/terms-and-conditions/;
      the phone number is not on that page, it comes from the official OVHcloud forum). If the
      contract is signed with another OVHcloud entity (e.g. OVHcloud Canada), adapt these lines.
      On a site imported before this update, copy them into the *Legal notice* page of each
      language (the import does not replace existing text).
- [ ] **Privacy policy** (FR, EN, AR): data controller and **retention period of the
      requests**. Requests are never deleted automatically: the period written here is
      applied by hand (BAK § 8). *(SEO § 4, item 2)*
- [ ] **Service area**: to be added to the SEO titles and descriptions of the home page and
      the services, in the three languages (ADM § 13). *(SEO § 4, item 6)*
- [ ] **Contact details**: email, phone, address, opening hours, social networks in
      *Oasis Couleurs > Settings*; address and opening hours translated in
      *Languages > Translations*. *(SEO § 4, item 3)*
- [ ] **Services**: lead times, deliverable formats, number of proposals, "to be confirmed"
      print-on-demand products (or leave them hidden). *(SEO § 4, item 4)*
- [ ] High-definition logo (SVG or transparent PNG) and site icon (ADM § 12).
- [ ] No page marked "To be completed" left in *Pages* (for the mandatory pages).

## B. Content

- [ ] Demo products, portfolio projects and testimonials replaced with real content, or
      hidden / deleted (*Oasis Couleurs > Demo content*, ADM § 10). *(SEO § 4, item 5)*
- [ ] No invented price, lead time, figure or review.
- [ ] English and Arabic texts proofread by a fluent speaker (recommended).
- [ ] Images: rights checked, reasonable size, **alternative text** filled in (ADM § 11).
- [ ] Test requests and test accounts deleted (GL § 5.2).
- [ ] Unused plugins and themes deleted locally before the export (Hello Dolly, Akismet if
      unused, old default themes; keep GeneratePress, Oasis Couleurs and a recent Twenty…
      theme as a fallback).
- [ ] Active style chosen in *Oasis Couleurs > Site appearance* (ADM § 12).

## C. OVHcloud

- [ ] Domain `oasiscouleurs.com` **and** `www` attached to the hosting, `www` folder (GL § 5.4.1).
- [ ] DNS pointing to the hosting; MX, SPF, DKIM, DMARC in place (GL § 5.4.2).
- [ ] Let's Encrypt SSL certificate active for both names (GL § 5.4.3).
- [ ] Database created, credentials stored in a password manager (GL § 5.4.4).
- [ ] SFTP enabled; FileZilla connected over **SFTP** (GL § 5.4.5 and § 5.5).
- [ ] Sending email address created (GL § 5.4.7).

## D. Transfer and database

- [ ] Package prepared (`./scripts/prepare-ovh.sh`) and local backup kept (GL § 5.3).
- [ ] `.ovhconfig` at the root, content of `www/` uploaded, no failed transfer (GL § 5.6).
- [ ] `wp-config.php` completed: database, **new** secret keys, `oc_` prefix, SMTP,
      `PCC_PRIVATE_DIR` (GL § 5.7). Local copy deleted or stored somewhere safe.
- [ ] Database imported; no `localhost` address left (GL § 5.8).

## E. Going live

- [ ] HTTPS and non-`www` redirect enabled in `.htaccess` and tested (GL § 5.9.1).
- [ ] Permalinks saved; FR, EN and AR pages without 404 errors (GL § 5.9.2).
- [ ] FluentSMTP configured, test email received outside the spam folder (GL § 5.9.4).
- [ ] Tests of the GL § 5.9.5 table passed (forms in the 3 languages, attachments, private
      folder not reachable, RTL, language switcher, sitemap, accounts).
- [ ] Requests created during the tests deleted.
- [ ] Accounts: strong passwords, minimal roles, named administrator account (not
      "admin"), real administration email (ADM § 1).

## F. Backups

- [ ] UpdraftPlus scheduled (database daily, files weekly) to Google Drive or Dropbox,
      remote account protected by two-step verification (BAK § 2.2).
- [ ] First full backup done and visible on the remote storage.
- [ ] First **restore test** done locally, successful and recorded (BAK § 5).

## G. Opening to the public (last)

- [ ] *Settings > Reading*: "Discourage search engines from indexing this site"
      **unticked** (GL § 5.9.3).
- [ ] Final check on desktop + mobile, FR / EN / AR (GL § 5.10.1).
- [ ] Google Search Console and Bing Webmaster Tools: site declared, `sitemap.xml` submitted
      (optional, recommended).
- [ ] Rollback procedure reread (GL § 5.10.2).

Go-live date: ____________ Checked by: ____________
