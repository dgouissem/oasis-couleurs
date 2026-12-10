# Content administration guide

*Version française : [../guide-administration.md](../guide-administration.md)*

For the Oasis Couleurs team: how to edit the site https://oasiscouleurs.com without any
programming knowledge. Everything is done in the WordPress administration.

The administration is usually displayed in French. This guide gives the English labels,
with the French label in brackets the first time when it helps to find it.

Technical details (fields, shortcodes, security): [plugin and theme](plugin-and-theme.md).
Backups and updates: [backup and maintenance](sauvegarde-et-maintenance.md).

## 1. Logging in

- Address: **https://oasiscouleurs.com/wp-admin**
- Personal username and password (one account per person, never shared).
- Forgotten password: "Lost your password?" link on the login page.

| Role | Can do | For whom |
|---|---|---|
| Administrator | everything: settings, plugins, users | 1 or 2 people |
| Editor | all pages and records, media, **quote requests** | the team |
| Author / Contributor | nothing useful here | not to be used |

Adding someone: *Users > Add New User*, role **Editor**, "Send the new user an email"
ticked.

## 2. The dashboard

*Oasis Couleurs > Dashboard* (*Tableau de bord*; also as a widget on the administration
home page): number of requests, new, in progress, waiting, the latest received and
shortcuts. A badge on the **Oasis Couleurs** menu shows the new requests.

## 3. Quote and contact requests

*Oasis Couleurs > Quote and contact requests* (*Demandes de devis et de contact*). Each form
submission (quote or contact, in the three languages) is saved there, even if the
notification email was not sent.

1. Click a request: contact details, project, requested service or product, language,
   consent date, **attachments** (Download button).
2. Change the **status** as you go: *New → In progress → Waiting* (waiting for the
   customer's answer) *→ Done → Archived*.
3. **Internal notes**: never visible to the customer.
4. In the list: filter by status or by type (quote / contact), change the status of several
   requests at once (*Bulk actions*).
5. Answer the customer from your own mailbox (the address is on the record).

Attachments are customer files: only open them when you expect them, and never forward
them outside the company. Retention period and GDPR requests:
[backup and maintenance, § 8](sauvegarde-et-maintenance.md#8-gdpr-requests-and-personal-data).

Email address that receives the notifications: *Oasis Couleurs > Settings* (*Réglages*).

## 4. Editing a page

*Pages* > hover over the page > **Edit**. The block editor opens.

- Click in a text to edit it; **+** to add a block (paragraph, heading, image, button…);
  the Oasis Couleurs sections are in **+ > Patterns > Oasis Couleurs** (banner, 5-step
  method, call to action…).
- A single main heading (H1) per page: the page title. Sections use H2 headings,
  sub-parts H3.
- **Save draft** button or **Update** (live). **Preview** to see it before publishing.
- Mistake? Right panel > **Revisions** to go back to a previous version.

Existing pages (in each language): Home, About, Services, Products, Portfolio, Request a
quote, Contact, Legal notice, Privacy policy. The **Services**, **Products** and
**Portfolio** pages have an editable introduction, then the list is shown automatically.

**Text in [brackets]** (e.g. `[Adresse physique à renseigner]`): this is information to be
completed. It is **hidden** on the site as long as it stays in brackets. The page carries
the notice "To be completed" in the *Pages* list. Replace the whole bracket with the real
information.

## 5. Services

**Services** menu. Eight services are already written in the three languages.

| Field | Where | Shown |
|---|---|---|
| Title | at the top | name of the service |
| Excerpt | right panel | short description on the cards |
| Content | editor | detailed description |
| Featured image | right panel | image of the card and of the record |
| Image gallery, features, available options, indicative lead time, price | box under the editor | on the record |

**Price**: leave it **empty** to show "Price on request". Only write a price if it is real
and up to date. **Lead time**: write a real lead time or leave it empty.

Display order: **Order** field (*Attributes* panel); the smallest comes first.

## 6. Products

**Products** menu (*Produits*): like the services, plus:

- **Product category** (right panel; manage the list in *Products > Categories*);
- **Related service**: it will be preselected when a customer clicks "Request a quote" on
  this product.

The products delivered are **demonstration examples**: replace them with the real products
(§ 10).

## 7. Portfolio

**Portfolio** menu (*Réalisations*):

1. **Add**: title, presentation text (the need, the solution, the result), **featured
   image** (required for a nice grid) and gallery.
2. **Portfolio categories** (right panel): these are the **filters** of the Portfolio page
   (Visual identity, Packaging…). Manage the list in *Portfolio > Categories*.
3. **Client** (optional): only with the client's agreement.
4. **Related service**: creates the link to the service.
5. Untick **Demonstration content** on a real project.

## 8. Testimonials

**Testimonials** menu (*Témoignages*): person's name (title), company, photo, text, date,
rating. The box **The client has authorised publication** must be ticked, otherwise the
testimonial is not shown. Only publish **real** reviews, with the written agreement of
their author. The two testimonials delivered are examples to delete.

## 9. Translations (French, English, Arabic)

The site uses **Polylang**. Each page or record exists in three linked copies: one per
language. They are edited separately.

- In the lists (*Pages*, *Services*…), the flag columns show the translations:
  **pencil** = edit the existing translation, **+** = create it.
- **New page or record**: create it first in **French**, publish it, then click **+**
  under the English flag and the Arabic flag. The translation opens **empty** (copying the
  content is reserved for the paid version of Polylang): paste the translated text, check
  the featured image, the categories (in the language) and the fields of the box under the
  editor, then publish.
- The **Languages** panel of the editor (on the right) shows the language of the page and
  its translations.
- **Arabic**: the editor switches to right-to-left. Write normally; numbers and email
  addresses keep the right direction.
- **Menus**: *Appearance > Menus*: one menu per language ("Main menu", "Footer – links",
  "Footer – legal information", each in FR / EN / AR). Remember to add a new page to all
  three.
- **Tagline, address, opening hours**: *Languages > Translations*, search for the French
  text and enter the English and Arabic ones.
- **Interface texts** (buttons, form labels): already translated. To change one: free
  **Loco Translate** plugin (domains `printing-company-core` and `oasis-couleurs`), or ask
  the person who maintains the code.

A page without a translation does not appear in the language switcher of that language.

## 10. Demonstration content

The products, portfolio projects and testimonials delivered are **examples** (they show a
"demonstration" notice and are not indexed by Google).

*Oasis Couleurs > Demo content* (*Contenus de démo*):

- **Hide**: they disappear from the site but stay in the administration;
- **Delete permanently**: once the real content is in place.

On a record, unticking **Demonstration content** makes it "real" (it loses the notice and
becomes indexable again).

## 11. Media (images, documents)

*Media > Add New Media File*. Before uploading: resize to **2000 px** wide at most and
prefer the **WebP** or JPEG format (free tool: https://squoosh.app/).

For each image, fill in **Alternative text**: a short description of what can be seen, in
the language of the page ("Matt laminated business cards for an architecture firm").
It helps visually impaired people and search engines.

Only use images whose rights Oasis Couleurs holds (own creations, purchased or royalty-free
photos, client projects with their agreement).

## 12. Contact details, social networks, logo, colours

- *Oasis Couleurs > Settings*: email, phone, address, opening hours, social network links,
  notification email, attachment limits, anti-spam, GDPR. An empty field is not shown on
  the site.
- *Appearance > Customize > Site Identity*: logo, site icon (favicon), title, tagline
  (French; English and Arabic in *Languages > Translations*).
- *Oasis Couleurs > Site appearance* (*Apparence du site*): the site **styles** (see below).

### Changing the look of the site (styles)

A **style** groups all the visual settings: colours, fonts, text size, rounding and button
shape, header (sticky or not, "Get a Quote" button and its text, language switcher, top bar
with phone / email), announcement bar (promotion, exceptional closure…), footer (tagline,
contact details, social networks, copyright line) and additional CSS. Visitors see the
**active style**.

Six ready-made styles are provided: *Oasis Couleurs (CMYK)* (the original one),
*Elegant (black and white)*, *Friendly (rounded, cyan)*, *High readability*, and two
complete brand guidelines, *Prestige (navy and gold)* and *Nature (green and kraft)*,
described in [chartes-graphiques.md](chartes-graphiques.md). A ready-made style added by an
update appears automatically in the list (without being activated); a deleted style does
not come back, except with "Add the ready-made styles again".

1. *Oasis Couleurs > Site appearance*: list of the styles with their colours.
2. **Edit** a style, or **Duplicate** it and then edit the copy (recommended: the original
   stays intact).
3. **Preview** (or "Save and preview"): the site opens with this style, **only you** see it
   (for one hour at most). A bar at the bottom of the screen offers "Activate this style"
   or "Exit preview".
4. **Activate**: everyone sees the new style immediately. To go back, just activate the
   previous style again.
5. **Export / Import**: a style is saved in a `.json` file and loaded on another site (for
   example from the local copy to the live site).

The active style can also be adjusted with a live preview in *Appearance > Customize >
Site appearance*. A warning appears if a link or button colour makes the text hard to read.
The free texts (button text, announcement, copyright, line under the provisional logo) are
translated into English and Arabic in *Languages > Translations* (group "Oasis Couleurs –
Site appearance").

## 13. Search engine optimisation (SEO)

Under the editor of each page or record, the **The SEO Framework** box:

- **Title**: 50 to 60 characters, the subject of the page ("| Oasis Couleurs" is added
  automatically);
- **Meta description**: 120 to 160 characters, makes people want to click;
- **301 Redirect**: if a page is replaced, enter the address of the new one.

Each language has its own title and description. The sitemap
(https://oasiscouleurs.com/sitemap.xml) and the links between languages (`hreflang`) are
generated automatically.

Changing the address (slug) of a page already published makes it lose its ranking: avoid
it, or add a redirect from the old address.

## 14. Good practices

- **Never invent** prices, lead times, figures, contact details or customer reviews on the site.
- Have the English and Arabic texts proofread by a fluent speaker.
- Back up before any significant change (*Settings > UpdraftPlus Backups > Backup Now*).
- WordPress and plugin updates are done by the administrator
  ([backup and maintenance, § 6](sauvegarde-et-maintenance.md#6-updates)).
