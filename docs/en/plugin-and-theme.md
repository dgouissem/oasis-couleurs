# `printing-company-core` plugin and `oasis-couleurs` child theme (step 2)

*Version française : [../fr/plugin-and-theme.md](../fr/plugin-and-theme.md)*

This document describes what the business plugin and the child theme do, how to use
them in the administration, and how to test them locally.

## 1. Local start

```bash
docker compose up -d
./scripts/bootstrap.sh     # installs WordPress, GeneratePress, Polylang… then "wp pcc languages" and "wp pcc seed"
```

`wp pcc seed` imports the content in French, English and Arabic (no duplicates when run
again). Details are in [content and SEO](content-and-seo.md) (step 3).

The same import exists in the administration: *Oasis Couleurs > Demo content*
(*Contenus de démo*).

## 2. What the plugin contains

| Item | Where in the administration | Details |
|---|---|---|
| Services (`services`) | **Services** menu | title, excerpt (short description), content (detailed description), main image, gallery, features, options, indicative lead time, price |
| Products (`products`) | **Products** menu | same + product category + related service (prefilled in the quote form) |
| Portfolio (`portfolio`) | **Portfolio** menu | filterable categories, client (optional), gallery, related service |
| Testimonials (`testimonials`) | **Testimonials** menu | name (title), company, photo, text, date, optional rating, **publication consent** (required for display) |
| Requests (`quote_requests`) | *Oasis Couleurs > Quote and contact requests* | quote requests **and** contact messages, with statuses |
| Dashboard | *Oasis Couleurs > Dashboard* + WordPress dashboard widget | number of requests, new, in progress, waiting, latest requests, shortcuts |
| Settings | *Oasis Couleurs > Settings* (*Réglages*) | contact details, social networks, notification email, quote page, file limits, anti-spam, demo, GDPR |
| Site appearance | *Oasis Couleurs > Site appearance* (*Apparence du site*) | switchable styles: colours, fonts, shapes, header, footer, announcement bar (see §4) |

### "Never invent" rules

- Empty **price** → the site shows "Price on request" ("Tarif sur devis"). No price is
  entered by default.
- Any value still in **[brackets]** (e.g. `[Numéro de téléphone à renseigner]`,
  `[Délai à confirmer]`) is a placeholder to fill in: it is **hidden on the public site**
  and flagged "To be completed" in the administration.
- The "to be confirmed" product examples of the *Print on Demand* service
  (T-shirts, mugs…) are entered in brackets: they stay hidden until confirmed.
- Demo portfolio projects always show "Presentation example – demonstration project";
  demo testimonials show "Example testimonial – to be replaced by a genuine customer review".

### Hiding or deleting the demo before going live

*Oasis Couleurs > Demo content*: **Hide** (items stay in the administration) or
**Delete permanently**. From the command line: `wp pcc demo hide`, `wp pcc demo delete`.

## 3. Forms

Shortcodes ("Shortcode" block): `[pcc_quote_form]`, `[pcc_contact_form]`,
`[pcc_services]`, `[pcc_products category="slug"]`, `[pcc_portfolio number="6" filter="yes" more="yes"]`,
`[pcc_testimonials]`, `[pcc_contact_info]`, `[pcc_social_links]`.

- Fields, labels, confirmation message and error message: those of the specification,
  translated into French, English and Arabic.
- A product's "Request a quote" button opens the quote page with the **product and its
  service preselected** (`?pcc_product=ID`).
- Each request is **saved in the database** (status "New") then an **email** is sent to
  the notification address (or to the administrator email). If the email fails, the
  request stays saved and the failure is flagged on its record.
- Statuses: New, In progress, Waiting, Done, Archived (on the record or as a bulk action
  in the list). Internal notes are never visible to the customer.

### Security

- WordPress nonces, server-side validation and sanitising of every field, escaping on
  output, queries through the WordPress API (prepared).
- Anti-spam without any external service: invisible honeypot field, minimum delay of 3 s
  (signed timestamp), limit of submissions per hour and per visitor (hashed IP address,
  kept 1 h).
- Attachments: allow-list of extensions (pdf, jpg, jpeg, png, webp, tif, tiff, svg, ai,
  eps, psd, docx, odt) **and** check of the real file type, maximum size (10 MB by
  default), 5 files maximum. Files are given random names, without extension, in
  `wp-content/uploads/pcc-private/`, protected by `.htaccess` (Apache/OVHcloud). They can
  only be downloaded from the administration, by an administrator or an editor, always as
  a download (never displayed).
- Recommended in production: store these files **outside the `www` folder** by adding to
  `wp-config.php`: `define( 'PCC_PRIVATE_DIR', '/homez.xxx/youraccount/pcc-private' );`
  (exact path: [going live, § 5.7.3](ovhcloud-deployment.md#573-quote-attachments-outside-www-recommended)).
- Only administrators and editors see the requests (dedicated capabilities).

### GDPR

- Mandatory consent checkbox with a link to the privacy policy; consent date and accepted
  text are saved with the request.
- *Tools > Export / Erase Personal Data*: requests linked to an email address are
  exported or deleted (with their files).
- Suggested text for the privacy policy in *Settings > Privacy*.
- Optional automatic deletion of done/archived requests after N months (*Settings*,
  0 = disabled). The period is to be decided by Oasis Couleurs.
- On uninstall, nothing is deleted unless the matching option was ticked.

## 4. Child theme

- **Logo**: *Appearance > Customize > Site Identity*. Without an image, a **provisional
  logo** is shown (CMYK palm tree + site name + "Design & Print", editable).
  Same provisional favicon as long as no site icon is set.
- **Site styles** (since version 0.4.0): *Oasis Couleurs > Site appearance*. The
  plugin module `includes/class-theme-styles.php` stores **styles** (option
  `pcc_theme_styles`, 30 at most) that the administrator creates, duplicates, previews
  (only them, one-hour transient), activates, exports and imports as JSON.
  Settings of a style: 6 colours, fonts (Inter, Montserrat, Nunito, Playfair Display
  or system font; Arabic: Noto Sans Arabic, Cairo, Noto Kufi Arabic or system),
  text size, heading weight, content width, rounding, button shape, CMYK stripe,
  sticky header, quote button and its text, language switcher, top bar (only filled-in
  phone / email), announcement bar, footer items, copyright line and additional CSS
  (restricted to the `unfiltered_html` capability).
  The active style can also be edited in the Customizer ("Site appearance" panel, live
  preview); the theme's "Oasis Couleurs" section no longer appears there when the plugin
  is active. On first load, the "Oasis Couleurs (CMYK)" style takes over the colours and
  options already set in the Customizer. Ready-made styles: 6, including the Prestige and
  Nature brand guidelines ([brand-guidelines.md](brand-guidelines.md)); the `seen`
  key of the store adds those shipped by an update to existing sites only once.
  The theme reads the values with `oasis_couleurs_setting()` (→ `pcc_style_value()`) and
  `oasis_couleurs_text()` (→ `pcc_style_text()`, translated by Polylang), then applies
  them as CSS variables (`--oc-font`, `--oc-font-headings`, `--oc-font-size`,
  `--oc-heading-weight`, `--oc-radius`, `--oc-button-radius`…). All fonts are self-hosted
  (SIL OFL licence, Fontsource files); the browser only downloads those of the active style.
  Without the plugin, the theme keeps its original settings below.
- **Colours** (theme alone, without the plugin): *Customize > Oasis Couleurs*: cyan,
  magenta, yellow, black (decoration), button colour and link colour. By default buttons
  use a dark magenta `#C8056B` and links a dark cyan `#0477B3`: the pure magenta and cyan
  of the logo do not reach the minimum contrast (4.5:1) on a white background for text.
  The button text colour (white or black) is chosen automatically to stay readable.
  The same colours are offered in the block editor.
- **Header**: language switcher (Polylang: FR / EN / عربي) and "Get a Quote" button
  (hidden on small screens, it stays in the menu and the pages). Both can be switched off.
- **Footer**: name and slogan (= site tagline, translatable with Polylang), "Footer –
  links" menu, contact details and social networks **only when filled in**, "legal
  information" menu, copyright with the automatic year.
- **Block patterns** (*add a block > Patterns > Oasis Couleurs*) with the texts of the
  specification: home banner, introduction, expertise, 5-step method, portfolio,
  testimonials, call to action, commitments, and a "Full home page". Everything stays
  editable in the editor.
- **Fonts**: Inter (Latin) and Noto Sans Arabic by default, plus Montserrat, Nunito,
  Playfair Display, Cairo and Noto Kufi Arabic to choose from in the styles; SIL OFL
  licence, hosted on the site (no call to Google Fonts).
- **Arabic (RTL)**: WordPress switches to `dir="rtl"` / `lang="ar"`; GeneratePress mirrors
  its layout, the theme uses logical CSS properties and `rtl.css` handles the Arabic font,
  no letter-spacing, LTR email/phone fields, etc.
- **Lists**: services, products and portfolio are shown on pages (Services, Products,
  Portfolio) with an editable and translated introduction (since step 3); category pages
  are shown as a grid of cards.
- Accessibility: visible keyboard focus, touch targets ≥ 40 px, AA contrast, animations
  disabled when the visitor asks for it (`prefers-reduced-motion`).

![Site appearance: list of styles](../assets/apercu-apparence-styles.png)

## 5. Translations

- Interface texts: `languages/` of the plugin and the theme (`.po` files editable with
  Poedit or the free Loco Translate plugin). French and Arabic are complete for everything
  a visitor sees; English is the source language.
- After editing a `.po`: `python3 tools/i18n/compile_mo.py path/file.po`.
  After adding texts in the code: `python3 tools/i18n/extract.py <folder> <domain> <file.pot>`.
- Contact details (address, opening hours): translatable in *Languages > Translations* (Polylang).
- Content (services, products, pages) in English and Arabic: see [content and SEO](content-and-seo.md).

## 6. Tests

```bash
php tests/unit.php          # 79 checks without WordPress (files, forms, settings, colours, styles)
php tests/content.php       # 600+ checks of the FR / EN / AR content (step 3)
```

Manual acceptance test locally (after `bootstrap.sh`):

1. Send a quote request with a PDF and an image → the request appears
   (*Oasis Couleurs > Quote and contact requests*), the email arrives in Mailpit
   (http://localhost:8025), the file downloads from the record.
2. Try a `.php` file renamed to `.jpg` → refused.
3. Open `http://localhost:8080/wp-content/uploads/pcc-private/` → access denied (403).
4. Change the status, add a note, filter the list by status and by type.
5. Hide the demo → fictitious products, projects and testimonials disappear from the site.
6. Fill in the phone number in *Settings* → it appears in the footer.
7. Switch the site to Arabic (/ar/) → right-to-left display.
8. *Site appearance*: preview "Friendly", check that a private browsing window still shows
   the previous style, activate it, then activate "Oasis Couleurs (CMYK)" again.

Previews (approximate: generated without GeneratePress, only with the theme and plugin
styles): [French, desktop](../assets/apercu-fr-ordinateur.png) ·
[Arabic, mobile](../assets/apercu-ar-mobile.png).
