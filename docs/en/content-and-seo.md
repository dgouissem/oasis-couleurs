# French, English and Arabic content, and SEO (step 3)

*Version française : [../fr/content-and-seo.md](../fr/content-and-seo.md)*

This document explains what the site contains in the three languages, how to import it,
what remains to be completed before going live, and how search engine optimisation is set up.

## 1. Local setup

```bash
./scripts/bootstrap.sh
# or, on a WordPress that is already installed, in two separate commands:
wp pcc languages   # creates FR, EN, AR in Polylang + recommended settings
wp pcc seed        # imports the content in the three languages
```

In the administration: *Oasis Couleurs > Demo content* (*Contenus de démo*) →
**1. Set up the languages**, then **2. Import the content**.

The import can be run again safely: it never creates duplicates and never replaces a text
that was already edited. It only adds what is missing (for example a deleted translation).

## 2. Languages and addresses

| Language | Address | Direction | WordPress locale |
|---|---|---|---|
| French (main) | `https://oasiscouleurs.com/` | left → right | `fr_FR` |
| English | `https://oasiscouleurs.com/en/` | left → right | `en_GB` (British spelling, as in the specification) |
| Arabic | `https://oasiscouleurs.com/ar/` | right → left (`dir="rtl"`, `lang="ar"`) | `ar` |

Polylang settings applied: language in the URL folder, French without prefix, home page
at `/en/` and `/ar/` (not `/en/home/`), **browser language detection disabled** (otherwise
robots and per-language sitemaps may be redirected).

Limits of free Polylang (known, no harm for SEO):

- the base of record addresses is not translated: `/en/produits/custom-business-cards/`;
- two items cannot have the same address in two languages: the English services page is
  therefore `/en/our-services/` (the French one is `/services/`);
- Arabic addresses are in Arabic (`/ar/خدماتنا/`): readable in the browser and better for
  searches in Arabic; they appear encoded (`%D8%AE…`) when copied into some software,
  which is normal.

## 3. What is imported in each language

| Content | Number | Status |
|---|---|---|
| Pages: Home, About, Services, Products, Portfolio, Request a quote, Contact, Legal notice, Privacy policy | 9 × 3 | initial content |
| Services (records) | 8 × 3 | initial content, ready to publish |
| Portfolio / product categories | 7 + 4, × 3 | initial content |
| Products | 8 × 3 | **demonstration** |
| Portfolio projects | 4 × 3 | **demonstration** (notice "Presentation example – demonstration project" always shown) |
| Testimonials | 2 × 3 | **demonstration** (notice "Example testimonial…" always shown) |
| Main, footer – links, footer – legal information menus | 3 × 3 | assigned per language |
| Site tagline | 3 | FR in *Settings > General*, EN and AR in *Languages > Translations* |

Translations are linked together in Polylang: the language switcher leads to the same page
in the other language, and each page stays editable separately.

Sources of the texts: section 20 of the specification (FR and EN complete, AR for the menu
and the home page); the other Arabic texts, and the English texts missing from section 20,
were translated from French. The Arabic tagline is the one from section 8:
« امنح أفكارك الحياة، واطبع عالمك بالألوان. ».

The texts are stored, per language, in
`wp-content/plugins/printing-company-core/includes/content/` (`fr.php`, `en.php`, `ar.php`).
After the import, they are edited directly in WordPress.

### List pages

Services, Products and Portfolio are **pages** (editable introduction, then the grid)
and no longer automatic archives. The pages used by the site's buttons and links are set
in *Oasis Couleurs > Settings > Site pages* (page in French; its translations are found
automatically).

## 4. Nothing invented, nothing incomplete shown

- No price, lead time, contact detail or review has been invented. Products show "Tarif sur
  devis" / "Price on request" / "السعر عند الطلب".
- Any text still in **[brackets]** containing a space (e.g. `[Adresse physique à renseigner]`,
  `[Retention period for requests to be defined by Oasis Couleurs]`) is **hidden on the
  public site**: the paragraph or list item containing it disappears, and so does a heading
  left without content. In *Pages*, these pages carry the notice **"To be completed"**.
- Demo products and portfolio projects are **noindex** (absent from Google and the
  sitemaps). As soon as "demonstration content" is unticked on a record, it becomes
  indexable again automatically.

### To be completed by Oasis Couleurs before going live

1. **Legal notice** (3 languages): company name and legal form, registered office address,
   registration number, email, phone, publication manager. The host section is already
   complete (OVH SAS: legal form, capital, RCS, registered office, phone 1007), checked on
   https://www.ovhcloud.com/fr/terms-and-conditions/ on 9 December 2026.
2. **Privacy policy** (3 languages): data controller and **retention period of the
   requests** (requests are never deleted automatically; the chosen period must be
   written here).
3. *Oasis Couleurs > Settings*: email, phone, address, opening hours, social networks
   (address and opening hours are then translated in *Languages > Translations*).
4. Services: lead times, deliverable formats, number of proposals, "to be confirmed"
   product examples of print on demand.
5. Replace the demo products, portfolio projects and testimonials with real content, or
   hide them (*Oasis Couleurs > Demo content*).
6. **Service area**: the specification asks to adapt the keywords to the area actually
   served. It is not known: titles and descriptions therefore mention no city or country.
   Once the area is confirmed, add it to the SEO titles and descriptions of the home page
   and the services.

## 5. Search engine optimisation (SEO)

| Item | Handled by | Where to change it |
|---|---|---|
| SEO title and meta description of each page, service, product, project (3 languages) | written by the import | *The SEO Framework* box under the editor |
| Canonical tag, Open Graph, structured data (website, organisation, breadcrumbs) | The SEO Framework | *SEO > Settings* |
| `hreflang` (fr, en, ar) | Polylang | automatic for each translated item |
| `hreflang="x-default"` | `printing-company-core` plugin | points to the French version |
| XML sitemap | The SEO Framework (one per language) | `https://oasiscouleurs.com/sitemap.xml`, per-language links in *SEO > Settings > Sitemap* |
| `robots.txt` | WordPress + The SEO Framework | generated automatically |
| Redirecting a page | The SEO Framework | "301 Redirect" field of the page |
| Heading hierarchy | imported content | a single H1 per page (the title), sections in H2 |
| Image alternative texts | to be entered | *Media*, "Alternative text" field (to do when adding the real photos) |

SEO titles are short: The SEO Framework adds "| Oasis Couleurs" at the end (except on the
home page, whose title already contains the name). Descriptions are between 70 and 160
characters long (checked by `php tests/content.php`).

Locally, indexing is disabled (`blog_public = 0`): to be enabled again when going live
(*Settings > Reading*), step 4.

## 6. Checking

```bash
php tests/content.php   # same content in the 3 languages, unique addresses, SEO lengths,
                        # no invented price / phone / email, valid block markup,
                        # hiding of [brackets], x-default
php tests/unit.php      # forms, files, settings (step 2)
```

Acceptance test in the local WordPress after `bootstrap.sh`:

1. `/`, `/en/`, `/ar/`: texts in the right language, Arabic right-to-left, language
   switcher leading to the same translated page.
2. Source code of a page: `<link rel="alternate" hreflang="fr|en|ar|x-default">`, title
   and meta description in the language.
3. `/sitemap.xml`: no demo product or project.
4. Legal notice page: no line in brackets visible; in *Pages*, "To be completed" notice.
5. *Languages > Translations*: English and Arabic taglines filled in.
6. "Request a quote" button of an English product → English form with the product
   preselected.
