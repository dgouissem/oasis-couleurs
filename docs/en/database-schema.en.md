# Database schema

*Version française : [../database-schema.fr.md](../database-schema.fr.md)*

This document describes the MariaDB/MySQL database of oasiscouleurs.com:
architecture, entity-relationship diagrams, details of every table (columns, types,
default values, indexes), relationships, and how the `printing-company-core` plugin,
the `oasis-couleurs` child theme and the third-party plugins (Polylang, The SEO
Framework, UpdraftPlus, FluentSMTP, GeneratePress) store their data.

> **Sources.** Table definitions come straight from the files that create them:
> WordPress' `wp-admin/includes/schema.php` (7.2 branch, database version 64486;
> definitions identical to WordPress 6.9) and FluentSMTP's
> `database/migrations/EmailLogs.php` migration (official GitHub repository, `master`
> branch). The site's content types, statuses, taxonomies, meta and options are taken
> from the code in this repository (`printing-company-core` 0.4.1, theme 0.4.0).
> Polylang, The SEO Framework, UpdraftPlus and GeneratePress data are described
> **from their documentation**, without checking a real database
> (see [§ 11](#11-limits-and-keeping-this-document-up-to-date)).

## Contents

1. [Overview](#1-overview)
2. [Entity-relationship diagrams](#2-entity-relationship-diagrams)
3. [Relationships between tables](#3-relationships-between-tables)
4. [Table details](#4-table-details)
5. [`printing-company-core` plugin data](#5-printing-company-core-plugin-data)
6. [Child theme data](#6-child-theme-data)
7. [Polylang: languages and translation links](#7-polylang-languages-and-translation-links)
8. [Other plugins](#8-other-plugins)
9. [Files outside the database](#9-files-outside-the-database)
10. [Useful SQL queries](#10-useful-sql-queries)
11. [Limits and keeping this document up to date](#11-limits-and-keeping-this-document-up-to-date)

## 1. Overview

| Item | Value |
|---|---|
| Server | MariaDB 11.8 locally (Docker), MySQL/MariaDB at OVHcloud |
| Table prefix | `oc_` (`docker-compose.yml`, `config/production/wp-config-ovh.php`) |
| Character set | `utf8mb4` (required for Arabic); collation chosen by WordPress for the server (`DB_COLLATE` empty) |
| Storage engine | InnoDB (server default) |
| Installation | Single WordPress site, **no multisite**: the network tables (`oc_blogs`, `oc_site`, `oc_sitemeta`, `oc_signups`, `oc_registration_log`, `oc_blogmeta`) do not exist |
| Number of tables | **13**: 12 WordPress tables + 1 FluentSMTP table |

**Organisation.** WordPress stores almost everything in a few generic tables:

- **Content**: `oc_posts` holds everything that has a title (pages, media, menus,
  revisions, and the plugin's five content types). Type-specific fields are in
  `oc_postmeta` (key/value model, known as "EAV").
- **Classification**: `oc_terms` (the term), `oc_term_taxonomy` (the term within a
  taxonomy), `oc_term_relationships` (content ↔ term junction), `oc_termmeta`.
  Used for product and project categories, menus, and Polylang (languages and
  translation groups).
- **Accounts**: `oc_users` and `oc_usermeta` (roles, preferences).
- **Comments**: `oc_comments` and `oc_commentmeta` (not used by the site).
- **Settings**: `oc_options` (WordPress, theme and plugin settings).
- **Links**: `oc_links` (abandoned feature, empty table).
- **Email log**: `oc_fsmpt_email_logs` (FluentSMTP).

**The business plugin creates no table.** Services, products, projects, testimonials
and quote requests are WordPress *content types* stored in `oc_posts` /
`oc_postmeta`, and their categories in the term tables. Polylang, The SEO Framework,
UpdraftPlus and GeneratePress add no table either.

**Foreign keys.** WordPress declares no `FOREIGN KEY` constraint: the foreign keys in
this document are **logical**. Integrity is handled by PHP code (for example
`wp_delete_post()` also deletes the meta, term links and comments). Nothing cascades
if a row is deleted directly in SQL.

## 2. Entity-relationship diagrams

### 2.1 Physical tables (all columns)

Notation: `PK` primary key, `FK` logical foreign key, `UK` unique key. Types are
simplified (`bigint_unsigned` = `BIGINT(20) UNSIGNED`); exact types are in § 4.

```mermaid
erDiagram
    oc_users ||--o{ oc_usermeta : "user_id"
    oc_users ||--o{ oc_posts : "post_author"
    oc_users ||--o{ oc_comments : "user_id"
    oc_users ||--o{ oc_links : "link_owner"
    oc_posts ||--o{ oc_postmeta : "post_id"
    oc_posts ||--o{ oc_posts : "post_parent"
    oc_posts ||--o{ oc_comments : "comment_post_ID"
    oc_posts ||--o{ oc_term_relationships : "object_id"
    oc_links ||--o{ oc_term_relationships : "object_id (links)"
    oc_comments ||--o{ oc_commentmeta : "comment_id"
    oc_comments ||--o{ oc_comments : "comment_parent"
    oc_terms ||--o{ oc_term_taxonomy : "term_id"
    oc_terms ||--o{ oc_termmeta : "term_id"
    oc_term_taxonomy ||--o{ oc_term_relationships : "term_taxonomy_id"
    oc_term_taxonomy ||--o{ oc_term_taxonomy : "parent (term_id)"
    oc_options {
        bigint_unsigned option_id PK
        varchar option_name UK
        longtext option_value
        varchar autoload
    }
    oc_posts {
        bigint_unsigned ID PK
        bigint_unsigned post_author FK
        datetime post_date
        datetime post_date_gmt
        longtext post_content
        text post_title
        text post_excerpt
        varchar post_status
        varchar comment_status
        varchar ping_status
        varchar post_password
        varchar post_name
        text to_ping
        text pinged
        datetime post_modified
        datetime post_modified_gmt
        longtext post_content_filtered
        bigint_unsigned post_parent FK
        varchar guid
        int menu_order
        varchar post_type
        varchar post_mime_type
        bigint comment_count
    }
    oc_postmeta {
        bigint_unsigned meta_id PK
        bigint_unsigned post_id FK
        varchar meta_key
        longtext meta_value
    }
    oc_users {
        bigint_unsigned ID PK
        varchar user_login
        varchar user_pass
        varchar user_nicename
        varchar user_email
        varchar user_url
        datetime user_registered
        varchar user_activation_key
        int user_status
        varchar display_name
    }
    oc_usermeta {
        bigint_unsigned umeta_id PK
        bigint_unsigned user_id FK
        varchar meta_key
        longtext meta_value
    }
    oc_terms {
        bigint_unsigned term_id PK
        varchar name
        varchar slug
        bigint term_group
    }
    oc_term_taxonomy {
        bigint_unsigned term_taxonomy_id PK
        bigint_unsigned term_id FK, UK
        varchar taxonomy UK
        longtext description
        bigint_unsigned parent FK
        bigint count
    }
    oc_term_relationships {
        bigint_unsigned object_id PK, FK
        bigint_unsigned term_taxonomy_id PK, FK
        int term_order
    }
    oc_termmeta {
        bigint_unsigned meta_id PK
        bigint_unsigned term_id FK
        varchar meta_key
        longtext meta_value
    }
    oc_comments {
        bigint_unsigned comment_ID PK
        bigint_unsigned comment_post_ID FK
        tinytext comment_author
        varchar comment_author_email
        varchar comment_author_url
        varchar comment_author_IP
        datetime comment_date
        datetime comment_date_gmt
        text comment_content
        int comment_karma
        varchar comment_approved
        varchar comment_agent
        varchar comment_type
        bigint_unsigned comment_parent FK
        bigint_unsigned user_id FK
    }
    oc_commentmeta {
        bigint_unsigned meta_id PK
        bigint_unsigned comment_id FK
        varchar meta_key
        longtext meta_value
    }
    oc_links {
        bigint_unsigned link_id PK
        varchar link_url
        varchar link_name
        varchar link_image
        varchar link_target
        varchar link_description
        varchar link_visible
        bigint_unsigned link_owner FK
        int link_rating
        datetime link_updated
        varchar link_rel
        mediumtext link_notes
        varchar link_rss
    }
    oc_fsmpt_email_logs {
        int_unsigned id PK
        int_unsigned site_id
        text to
        varchar from
        varchar subject
        longtext body
        longtext headers
        longtext attachments
        varchar status
        text response
        text extra
        int_unsigned retries
        int_unsigned resent_count
        varchar source
        timestamp created_at
        timestamp updated_at
    }
```

`oc_options` and `oc_fsmpt_email_logs` have no relationship with the other tables:
settings that point to a page (for example `page_on_front` or
`pcc_settings.quote_page`) hold an `oc_posts` ID, but inside a value, not in a column.

### 2.2 Logical model of the site (content types on the WordPress tables)

Each entity below is a row of `oc_posts` (filtered by `post_type`) or of
`oc_term_taxonomy` (filtered by `taxonomy`); its `_pcc_*` attributes are rows of
`oc_postmeta`.

```mermaid
erDiagram
    SERVICE ||--o{ PRODUCT : "_pcc_related_service"
    SERVICE ||--o{ PORTFOLIO : "_pcc_related_service"
    SERVICE |o--o{ QUOTE_REQUEST : "_pcc_service"
    PRODUCT |o--o{ QUOTE_REQUEST : "_pcc_product"
    PRODUCT_CAT }o--o{ PRODUCT : "pcc_product_cat"
    PORTFOLIO_CAT }o--o{ PORTFOLIO : "pcc_portfolio_cat"
    ATTACHMENT |o--o{ SERVICE : "_thumbnail_id, _pcc_gallery"
    ATTACHMENT |o--o{ PRODUCT : "_thumbnail_id, _pcc_gallery"
    ATTACHMENT |o--o{ PORTFOLIO : "_thumbnail_id, _pcc_gallery"
    ATTACHMENT |o--o{ TESTIMONIAL : "_thumbnail_id"

    SERVICE {
        string post_type "services"
        string _pcc_features
        string _pcc_options
        string _pcc_lead_time
        string _pcc_price
        string _pcc_gallery
        string _pcc_is_demo
    }
    PRODUCT {
        string post_type "products"
        string _pcc_features
        string _pcc_options
        string _pcc_price
        int _pcc_related_service
        string _pcc_gallery
        string _pcc_is_demo
    }
    PORTFOLIO {
        string post_type "portfolio"
        string _pcc_client
        int _pcc_related_service
        string _pcc_gallery
        string _pcc_is_demo
    }
    TESTIMONIAL {
        string post_type "testimonials"
        string _pcc_company
        string _pcc_date
        string _pcc_rating
        string _pcc_consent
        string _pcc_is_demo
    }
    QUOTE_REQUEST {
        string post_type "quote_requests"
        string post_status "pcc_new to pcc_archived"
        string _pcc_kind "quote or contact"
        string _pcc_email
        int _pcc_service
        int _pcc_product
        array _pcc_files
        string _pcc_notes
    }
    ATTACHMENT {
        string post_type "attachment"
    }
    PRODUCT_CAT {
        string taxonomy "pcc_product_cat"
        int parent
    }
    PORTFOLIO_CAT {
        string taxonomy "pcc_portfolio_cat"
        int parent
    }
```

`QUOTE_REQUEST` attributes are abridged (full list in § 5.4.2).

### 2.3 Polylang: language and translations

Example for a service; the same pattern applies to pages, products, projects and
testimonials (and, with `term_language` / `term_translations`, to categories).

```mermaid
erDiagram
    SERVICE_FR }o--|| LANGUAGE : "oc_term_relationships"
    SERVICE_EN }o--|| LANGUAGE : "oc_term_relationships"
    SERVICE_AR }o--|| LANGUAGE : "oc_term_relationships"
    SERVICE_FR }o--|| TRANSLATION_GROUP : "oc_term_relationships"
    SERVICE_EN }o--|| TRANSLATION_GROUP : "oc_term_relationships"
    SERVICE_AR }o--|| TRANSLATION_GROUP : "oc_term_relationships"
    LANGUAGE ||--o| STRINGS : "oc_termmeta"

    LANGUAGE {
        string taxonomy "language"
        string slug "fr, en, ar"
        string description "locale, rtl, flag"
    }
    TRANSLATION_GROUP {
        string taxonomy "post_translations"
        string description "fr=ID, en=ID, ar=ID"
    }
    STRINGS {
        string meta_key "_pll_strings_translations"
    }
    SERVICE_FR {
        string post_type "services"
    }
    SERVICE_EN {
        string post_type "services"
    }
    SERVICE_AR {
        string post_type "services"
    }
```

## 3. Relationships between tables

All relationships are logical (no constraint in the database).

| Parent table | Child table | Column(s) | Cardinality | Note |
|---|---|---|---|---|
| `oc_users` | `oc_usermeta` | `user_id` → `ID` | 1 to N | Account data; deleted with the account |
| `oc_users` | `oc_posts` | `post_author` → `ID` | 1 to N | `0` = no author (form requests); when an account is deleted, WordPress offers to reassign its content |
| `oc_users` | `oc_comments` | `user_id` → `ID` | 0..1 to N | `0` = visitor not logged in |
| `oc_users` | `oc_links` | `link_owner` → `ID` | 1 to N | Unused table |
| `oc_posts` | `oc_postmeta` | `post_id` → `ID` | 1 to N | Custom fields; deleted with the content |
| `oc_posts` | `oc_posts` | `post_parent` → `ID` | 0..1 to N (self) | Page hierarchy, revisions, attached media; `0` = no parent |
| `oc_posts` | `oc_comments` | `comment_post_ID` → `ID` | 1 to N | |
| `oc_comments` | `oc_commentmeta` | `comment_id` → `comment_ID` | 1 to N | |
| `oc_comments` | `oc_comments` | `comment_parent` → `comment_ID` | 0..1 to N (self) | Replies |
| `oc_terms` | `oc_term_taxonomy` | `term_id` → `term_id` | 1 to N (1 per taxonomy, unique index) | In practice 1 to 1 since WordPress 4.2 (shared terms were split) |
| `oc_terms` | `oc_termmeta` | `term_id` → `term_id` | 1 to N | |
| `oc_term_taxonomy` | `oc_term_taxonomy` | `parent` → `term_id` | 0..1 to N (self) | Hierarchical categories; `0` = root |
| `oc_posts` ↔ `oc_term_taxonomy` | via `oc_term_relationships` | `object_id` → `oc_posts.ID`, `term_taxonomy_id` → `oc_term_taxonomy.term_taxonomy_id` | N to N | **Junction table**: categories, Polylang language, translation group, menu items ↔ menu |
| `oc_links` ↔ `oc_term_taxonomy` | via `oc_term_relationships` | `object_id` → `oc_links.link_id` | N to N | `link_category` taxonomy, unused |

Relationships stored **inside values** (meta or options), so without index or
constraint:

| Source | Target | Cardinality | Detail |
|---|---|---|---|
| `products`, `portfolio` (`_pcc_related_service`) | `services` | N to 0..1 | Related service, in the same language |
| `quote_requests` (`_pcc_service`, `_pcc_product`) | `services`, `products` | N to 0..1 | ID or `other`; the name is copied to `_pcc_service_label` / `_pcc_product_label` so it stays readable if the content disappears |
| `services`, `products`, `portfolio` (`_pcc_gallery`) | `attachment` | N to N | Comma-separated list of IDs |
| Any content (`_thumbnail_id`) | `attachment` | N to 0..1 | Main image |
| `post_translations` group (`description`) | translated content | 1 to N (1 per language) | Serialized `language => ID` array |
| `pcc_settings` (`*_page`), `page_on_front`, `wp_page_for_privacy_policy` | `page` | 1 to 1 | Default-language page; Polylang finds the translations |
| `theme_mods_oasis-couleurs` (`nav_menu_locations`), `polylang` (`nav_menus`) | `nav_menu` terms | 1 to 1 per location and language | |

## 4. Table details

"NULL" column: `no` = `NOT NULL`. "Default" `—` = no declared default value. `IDX` =
non-unique index (the index name follows). For indexes on part of a text column, the
indexed length is in brackets (`meta_key(191)` = first 191 characters).

### `oc_options`

Site settings: WordPress, theme, plugins, and *transients* (temporary cache `_transient_*` / `_transient_timeout_*`). Site-specific options: § 5.6 and § 6.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `option_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Technical identifier. |
| `option_name` | VARCHAR(191) | no | `''` | UNIQUE `option_name` | Setting name, unique. |
| `option_value` | LONGTEXT | no | — | — | Value; PHP arrays are serialized (`a:3:{…}`). |
| `autoload` | VARCHAR(20) | no | `'yes'` | IDX `autoload` | `on`/`yes` (or `auto-on`, `auto`) = loaded on every page; `off`/`no` = loaded on demand. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `option_id` |
| `option_name` | UNIQUE | `option_name` |
| `autoload` | INDEX | `autoload` |

Rule: `option_name` limited to 191 characters (unique index in `utf8mb4`).

### `oc_posts`

Central table: pages, media, menus, revisions and **all the plugin content types** (services, products, projects, testimonials, requests).

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `ID` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Content identifier. |
| `post_author` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_users.ID`<br>IDX `post_author` | Author. `0` for requests sent through the forms. |
| `post_date` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Publication date (or date a request was received), site time. |
| `post_date_gmt` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Same date in UTC. |
| `post_content` | LONGTEXT | no | — | — | Content (editor blocks). |
| `post_title` | TEXT | no | — | — | Title. |
| `post_excerpt` | TEXT | no | — | — | Excerpt (summary shown in lists). |
| `post_status` | VARCHAR(20) | no | `'publish'` | — | `publish`, `draft`, `pending`, `private`, `future`, `trash`, `inherit` (revisions, media), `auto-draft`, and `pcc_*` for requests. |
| `comment_status` | VARCHAR(20) | no | `'open'` | — | Comments open (`open`) or closed (`closed`). |
| `ping_status` | VARCHAR(20) | no | `'open'` | — | Pings/trackbacks open or closed. |
| `post_password` | VARCHAR(255) | no | `''` | — | Protection password (plain text, usually empty). |
| `post_name` | VARCHAR(200) | no | `''` | IDX `post_name` | Slug, part of the URL. |
| `to_ping` | TEXT | no | — | — | URLs to ping (trackbacks), not used here. |
| `pinged` | TEXT | no | — | — | URLs already pinged. |
| `post_modified` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Last modification, site time. |
| `post_modified_gmt` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Last modification in UTC. Used for the request retention period. |
| `post_content_filtered` | LONGTEXT | no | — | — | Filtered copy of the content used by some plugins; empty here. |
| `post_parent` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_posts.ID`<br>IDX `post_parent` | Parent content: parent page, content of a revision or media. |
| `guid` | VARCHAR(255) | no | `''` | — | Historical unique identifier (URL at creation). Never change it. |
| `menu_order` | INT(11) | no | `0` | — | Display order (pages, services, products, projects, testimonials, menu items). |
| `post_type` | VARCHAR(20) | no | `'post'` | IDX `type_status_date`<br>IDX `type_status_author` | Content type (list in § 5.1). |
| `post_mime_type` | VARCHAR(100) | no | `''` | — | MIME type of media (`image/jpeg`…). |
| `comment_count` | BIGINT(20) | no | `0` | — | Number of approved comments (cache). |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `ID` |
| `post_name` | INDEX | `post_name(191)` |
| `type_status_date` | INDEX | `post_type, post_status, post_date, ID` |
| `post_parent` | INDEX | `post_parent` |
| `post_author` | INDEX | `post_author` |
| `type_status_author` | INDEX | `post_type, post_status, post_author` |

Rules: `wp_delete_post()` also deletes the meta, term links, comments and revisions; for a request, the plugin also deletes the attachments from disk.

### `oc_postmeta`

Custom fields of content (key/value model). Site keys: § 5.4.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Technical identifier. |
| `post_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_posts.ID`<br>IDX `post_id` | Content the data belongs to. |
| `meta_key` | VARCHAR(255) | yes | NULL | IDX `meta_key` | Data name. Keys starting with `_` are hidden from the "Custom Fields" interface. |
| `meta_value` | LONGTEXT | yes | NULL | — | Value. PHP arrays are stored serialized. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `post_id` | INDEX | `post_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_users`

Administration accounts (single-site table: no multisite `spam`/`deleted` columns).

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `ID` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Account identifier. |
| `user_login` | VARCHAR(60) | no | `''` | IDX `user_login_key` | Login name. |
| `user_pass` | VARCHAR(255) | no | `''` | — | Hashed password (never plain text). |
| `user_nicename` | VARCHAR(50) | no | `''` | IDX `user_nicename` | Author slug (URL). |
| `user_email` | VARCHAR(100) | no | `''` | IDX `user_email` | Email address. |
| `user_url` | VARCHAR(100) | no | `''` | — | Website. |
| `user_registered` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Account creation date (UTC). |
| `user_activation_key` | VARCHAR(255) | no | `''` | — | Password reset token (hashed). |
| `user_status` | INT(11) | no | `0` | — | Unused (always `0`). |
| `display_name` | VARCHAR(250) | no | `''` | — | Publicly displayed name. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `ID` |
| `user_login_key` | INDEX | `user_login` |
| `user_nicename` | INDEX | `user_nicename` |
| `user_email` | INDEX | `user_email` |

### `oc_usermeta`

Account data. Important keys: `oc_capabilities` (role; the key carries the table prefix and must be renamed if the prefix changes), `oc_user_level`, `session_tokens`, `locale` (administration language), screen preferences, The SEO Framework settings (`autodescription-user-settings`).

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `umeta_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Technical identifier. |
| `user_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_users.ID`<br>IDX `user_id` | Account the data belongs to. |
| `meta_key` | VARCHAR(255) | yes | NULL | IDX `meta_key` | Data name. Keys starting with `_` are hidden from the "Custom Fields" interface. |
| `meta_value` | LONGTEXT | yes | NULL | — | Value. PHP arrays are stored serialized. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `umeta_id` |
| `user_id` | INDEX | `user_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_terms`

Terms: categories, menus, Polylang languages, translation groups.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `term_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Term identifier. |
| `name` | VARCHAR(200) | no | `''` | IDX `name` | Displayed name. |
| `slug` | VARCHAR(200) | no | `''` | IDX `slug` | Slug (URL). |
| `term_group` | BIGINT(10) | no | `0` | — | Alias grouping, not used. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `term_id` |
| `slug` | INDEX | `slug(191)` |
| `name` | INDEX | `name(191)` |

### `oc_term_taxonomy`

A term’s place in a taxonomy. A given `term_id` appears only once per taxonomy.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `term_taxonomy_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Identifier of the term *within* its taxonomy; this is what links use. |
| `term_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_terms.term_id`<br>UNIQUE `term_id_taxonomy` | Term. |
| `taxonomy` | VARCHAR(32) | no | `''` | IDX `taxonomy` | Taxonomy name (list in § 5.3). |
| `description` | LONGTEXT | no | — | — | Description. Polylang stores language data and translation groups here (serialized arrays). |
| `parent` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_term_taxonomy.term_id` | `term_id` of the parent term (hierarchical categories), `0` otherwise. |
| `count` | BIGINT(20) | no | `0` | — | Number of linked items (cache). |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `term_taxonomy_id` |
| `term_id_taxonomy` | UNIQUE | `term_id, taxonomy` |
| `taxonomy` | INDEX | `taxonomy` |

### `oc_term_relationships`

**Junction table** (many-to-many) between content (`oc_posts`) and terms (`oc_term_taxonomy`).

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `object_id` | BIGINT(20) UNSIGNED | no | `0` | PK<br>FK → `oc_posts.ID / oc_links.link_id` | Linked item (ID in `oc_posts`, or in `oc_links` for the `link_category` taxonomy). |
| `term_taxonomy_id` | BIGINT(20) UNSIGNED | no | `0` | PK<br>FK → `oc_term_taxonomy.term_taxonomy_id`<br>IDX `term_taxonomy_id` | Linked term. |
| `term_order` | INT(11) | no | `0` | — | Term order for this item (rarely used). |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `object_id, term_taxonomy_id` |
| `term_taxonomy_id` | INDEX | `term_taxonomy_id` |

Rule: composite primary key (`object_id`, `term_taxonomy_id`): an item is linked to a given term only once.

### `oc_termmeta`

Term data. Polylang stores string translations here (`_pll_strings_translations`); The SEO Framework, `autodescription-term-settings`.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Technical identifier. |
| `term_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_terms.term_id`<br>IDX `term_id` | Term the data belongs to. |
| `meta_key` | VARCHAR(255) | yes | NULL | IDX `meta_key` | Data name. Keys starting with `_` are hidden from the "Custom Fields" interface. |
| `meta_value` | LONGTEXT | yes | NULL | — | Value. PHP arrays are stored serialized. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `term_id` | INDEX | `term_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_comments`

Comments. **Not used by the site** (testimonials are a separate content type, with consent); the table exists anyway.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `comment_ID` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Comment identifier. |
| `comment_post_ID` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_posts.ID`<br>IDX `comment_post_ID` | Commented content. |
| `comment_author` | TINYTEXT | no | — | — | Author name. |
| `comment_author_email` | VARCHAR(100) | no | `''` | IDX `comment_author_email` | Author email. |
| `comment_author_url` | VARCHAR(200) | no | `''` | — | Author website. |
| `comment_author_IP` | VARCHAR(100) | no | `''` | — | Author IP address. |
| `comment_date` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Date, site time. |
| `comment_date_gmt` | DATETIME | no | `'0000-00-00 00:00:00'` | IDX `comment_date_gmt` | Date in UTC. |
| `comment_content` | TEXT | no | — | — | Comment text. |
| `comment_karma` | INT(11) | no | `0` | — | Unused. |
| `comment_approved` | VARCHAR(20) | no | `1` | IDX `comment_approved_date_gmt` | `1` approved, `0` pending, `spam`, `trash`. |
| `comment_agent` | VARCHAR(255) | no | `''` | — | Browser (user agent). |
| `comment_type` | VARCHAR(20) | no | `'comment'` | — | `comment`, `pingback`, `trackback`, `note`… |
| `comment_parent` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_comments.comment_ID`<br>IDX `comment_parent` | Comment it replies to, `0` otherwise. |
| `user_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_users.ID` | Author account if logged in, `0` otherwise. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `comment_ID` |
| `comment_post_ID` | INDEX | `comment_post_ID` |
| `comment_approved_date_gmt` | INDEX | `comment_approved, comment_date_gmt` |
| `comment_date_gmt` | INDEX | `comment_date_gmt` |
| `comment_parent` | INDEX | `comment_parent` |
| `comment_author_email` | INDEX | `comment_author_email(10)` |

### `oc_commentmeta`

Comment data.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Technical identifier. |
| `comment_id` | BIGINT(20) UNSIGNED | no | `0` | FK → `oc_comments.comment_ID`<br>IDX `comment_id` | Comment the data belongs to. |
| `meta_key` | VARCHAR(255) | yes | NULL | IDX `meta_key` | Data name. Keys starting with `_` are hidden from the "Custom Fields" interface. |
| `meta_value` | LONGTEXT | yes | NULL | — | Value. PHP arrays are stored serialized. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `comment_id` | INDEX | `comment_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_links`

Former link manager, hidden since WordPress 3.5. Empty.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `link_id` | BIGINT(20) UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Identifier. |
| `link_url` | VARCHAR(255) | no | `''` | — | Link URL. |
| `link_name` | VARCHAR(255) | no | `''` | — | Name. |
| `link_image` | VARCHAR(255) | no | `''` | — | Image. |
| `link_target` | VARCHAR(25) | no | `''` | — | Target (`_blank`…). |
| `link_description` | VARCHAR(255) | no | `''` | — | Description. |
| `link_visible` | VARCHAR(20) | no | `'y'` | IDX `link_visible` | `Y` visible, `N` hidden. |
| `link_owner` | BIGINT(20) UNSIGNED | no | `1` | FK → `oc_users.ID` | Owner account. |
| `link_rating` | INT(11) | no | `0` | — | Rating. |
| `link_updated` | DATETIME | no | `'0000-00-00 00:00:00'` | — | Update date. |
| `link_rel` | VARCHAR(255) | no | `''` | — | `rel` attribute. |
| `link_notes` | MEDIUMTEXT | no | — | — | Notes. |
| `link_rss` | VARCHAR(255) | no | `''` | — | RSS feed. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `link_id` |
| `link_visible` | INDEX | `link_visible` |

### `oc_fsmpt_email_logs`

**Added by FluentSMTP** (created on activation, used when email logging is on). Keeps a copy of every email sent by the site, including quote request notifications.

| Column | Type | NULL | Default | Keys | Description |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | no | — | PK<br>AUTO_INCREMENT | Log entry identifier. |
| `site_id` | INT UNSIGNED | yes | NULL | — | Site (multisite); not relevant here. |
| `to` | TEXT | yes | NULL | — | Recipients (serialized array). |
| `from` | VARCHAR(255) | yes | NULL | — | Sender. |
| `subject` | VARCHAR(255) | yes | NULL | — | Subject. |
| `body` | LONGTEXT | yes | NULL | — | Email body. **Personal data** for request notifications. |
| `headers` | LONGTEXT | yes | NULL | — | Headers (including `Reply-To` = client email). |
| `attachments` | LONGTEXT | yes | NULL | — | Email attachments (none for the plugin notifications). |
| `status` | VARCHAR(20) | yes | `'pending'` | — | `sent`, `failed` or `pending`. |
| `response` | TEXT | yes | NULL | — | SMTP server response (serialized). |
| `extra` | TEXT | yes | NULL | — | Technical details (provider used…). |
| `retries` | INT UNSIGNED | yes | `0` | — | Number of retries. |
| `resent_count` | INT UNSIGNED | yes | `0` | — | Number of manual resends. |
| `source` | VARCHAR(255) | yes | NULL | — | Origin of the email. |
| `created_at` | TIMESTAMP | yes | NULL | IDX `created_at_status` | Creation date. |
| `updated_at` | TIMESTAMP | yes | NULL | — | Update date. |

Indexes:

| Name | Type | Columns |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `id` |
| `created_at_status` | INDEX | `created_at, status` |

Rule (GDPR): set a short log retention in *Settings > FluentSMTP* (for example 30 days) or turn logging off. The `from` and `subject` columns have no `NOT NULL`: they accept `NULL`.

## 5. `printing-company-core` plugin data

### 5.1 Content types (`oc_posts.post_type`)

| `post_type` | Origin | Public | Translated (Polylang) | URL | Content |
|---|---|---|---|---|---|
| `page` | WordPress | yes | yes | `/<slug>/` | Pages (home, services, products, portfolio, quote, contact, about, legal notice, privacy), one per language |
| `post` | WordPress | yes | yes | – | Blog posts (not used yet) |
| `attachment` | WordPress | yes | no (Polylang default setting) | – | Media |
| `revision` | WordPress | no | – | – | Revisions (`post_parent` = content) |
| `nav_menu_item` | WordPress | no | – | – | Menu items (one menu per language) |
| `wp_block`, `wp_template`, `wp_template_part`, `wp_global_styles`, `wp_navigation`, `customize_changeset`, `custom_css`… | WordPress | no | – | – | Editor and Customizer data |
| `services` | plugin | yes | yes | `/services/<slug>/` | Services |
| `products` | plugin | yes | yes | `/produits/<slug>/` | Products |
| `portfolio` | plugin | yes | yes | `/realisations/<slug>/` | Portfolio projects |
| `testimonials` | plugin | no (shown through blocks) | yes | – | Testimonials |
| `quote_requests` | plugin | no, private | no | – | Quote requests and contact messages |

Business rules:

- The Services / Products / Portfolio lists are not archives but pages
  (`has_archive` = `false`), set by `services_page`, `products_page`, `portfolio_page`
  in `pcc_settings`.
- A request (`quote_requests`) has `post_author = 0`, a title like
  "Quote – First Last – Service" or "Contact – Name – Subject", and cannot be created
  from the administration (only through the forms). It only has a title: everything
  else is in meta. It is protected by its own capabilities (`edit_pcc_quotes`,
  `edit_others_pcc_quotes`, `edit_private_pcc_quotes`, `read_private_pcc_quotes`,
  `delete_pcc_quotes`, `delete_others_pcc_quotes`, `delete_private_pcc_quotes`) given
  to the Administrator and Editor roles.
- Prices are never invented: an empty or [bracketed] `_pcc_price` shows "Price on request".
- A testimonial without `_pcc_consent = 1` is never displayed.

### 5.2 Request statuses (`oc_posts.post_status`)

| Status | Label | Note |
|---|---|---|
| `pcc_new` | New | Status on arrival |
| `pcc_progress` | In progress | |
| `pcc_waiting` | On hold | |
| `pcc_done` | Processed | Affected by automatic deletion if a period is set |
| `pcc_archived` | Archived | Hidden from the "All" list; affected by automatic deletion |

Non-public, protected statuses. The daily scheduled task `pcc_retention_cleanup`
deletes `pcc_done` / `pcc_archived` requests whose `post_modified_gmt` is older than
`retention_months` months, only if that setting is above 0. As decided on 2026-12-09,
it stays at 0: no automatic deletion.

### 5.3 Taxonomies (`oc_term_taxonomy.taxonomy`)

| `taxonomy` | Origin | Applies to | Hierarchical | Translated |
|---|---|---|---|---|
| `category`, `post_tag` | WordPress | `post` | yes / no | yes |
| `nav_menu` | WordPress | `nav_menu_item` (one term = one menu) | no | – |
| `link_category` | WordPress | `oc_links` | no | – |
| `post_format`, `wp_theme`, `wp_template_part_area`, `wp_pattern_category` | WordPress | editor data | no | – |
| `pcc_product_cat` | plugin | `products` (URL `/categorie-produit/…`) | yes | yes |
| `pcc_portfolio_cat` | plugin | `portfolio` (URL `/categorie-realisation/…`) | yes | yes |
| `language` | Polylang | content language | no | – |
| `term_language` | Polylang | term language | no | – |
| `post_translations` | Polylang | content translation groups | no | – |
| `term_translations` | Polylang | term translation groups | no | – |

The plugin categories are prefixed `pcc_` to avoid a clash with WooCommerce's
`product_cat`.

### 5.4 Meta (`oc_postmeta.meta_key`)

All values are strings unless stated otherwise.

#### 5.4.1 Services, products, projects, testimonials

Declared with `register_post_meta()` (single value, typed, sanitised, exposed in the REST API).

| Key | Types | Content |
|---|---|---|
| `_pcc_features` | services, products | Features, one per line ("Label: value") |
| `_pcc_options` | services, products | Available options, one per line |
| `_pcc_lead_time` | services | Indicative lead time |
| `_pcc_price` | services, products | Official price; empty = "Price on request" |
| `_pcc_related_service` | products, portfolio | ID of a `services` item, in the same language |
| `_pcc_gallery` | services, products, portfolio | Comma-separated media IDs |
| `_pcc_client` | portfolio | Client name (with their agreement) |
| `_pcc_company` | testimonials | Company of the testimonial author |
| `_pcc_date` | testimonials | Date `YYYY-MM-DD` |
| `_pcc_rating` | testimonials | Rating from `1` to `5`, or empty |
| `_pcc_consent` | testimonials | `1` = publication authorised |
| `_pcc_is_demo` | all four | `1` = demonstration content (hidden if `show_demo` = 0) |
| `_thumbnail_id` | all (WordPress) | Main image (ID of an `attachment`) |

#### 5.4.2 Quote and contact requests (`quote_requests`)

Each filled-in form field is stored as `_pcc_<field>`.

| Key | Form | Content |
|---|---|---|
| `_pcc_kind` | both | `quote` or `contact` |
| `_pcc_name` | contact | Name |
| `_pcc_subject` | contact | Subject |
| `_pcc_message` | contact | Message |
| `_pcc_last_name`, `_pcc_first_name` | quote | Last name, first name |
| `_pcc_company` | quote | Company |
| `_pcc_email` | both | Email (also used for GDPR export and erasure) |
| `_pcc_phone` | quote | Phone |
| `_pcc_country` | quote | Country |
| `_pcc_reply_language` | quote | Preferred reply language |
| `_pcc_service` | quote | ID of a `services` item or `other` |
| `_pcc_service_label` | quote | Service name at the time of the request |
| `_pcc_product` | quote | ID of a `products` item or `other` |
| `_pcc_product_label` | quote | Product name at the time of the request |
| `_pcc_format`, `_pcc_quantity`, `_pcc_material`, `_pcc_finish`, `_pcc_deadline`, `_pcc_description` | quote | Project details |
| `_pcc_consent` | both | `1` = consent given (required) |
| `_pcc_consent_at` | both | ISO 8601 date (UTC) of consent |
| `_pcc_consent_text` | both | Exact text accepted |
| `_pcc_page_lang` | both | Language of the form page (`fr`, `en`, `ar`) |
| `_pcc_files` | quote | Serialized PHP array: `[{file, name, mime, size}, …]` (see § 9) |
| `_pcc_notified` | both | `yes` / `failed`: result of the notification email |
| `_pcc_notes` | both | Team's internal notes |

#### 5.4.3 Technical keys

| Key | Content | Role |
|---|---|---|
| `_pcc_seed_key` | imported pages and content | Stable key of the `wp pcc seed` import (for example `page-home`): running the import again creates no duplicate |
| `_pcc_demo_noindex` | demonstration content | The SEO `noindex` was set by the plugin (which may therefore remove it) |
| `_genesis_title`, `_genesis_description`, `_genesis_noindex`, `_tsf_title_no_blogname` | pages, content | The SEO Framework fields filled by the import or for demonstrations (see § 8) |

### 5.5 Menus

One menu per language (`nav_menu` term + `nav_menu_item` entries in `oc_posts`),
created by the import and assigned to locations through `theme_mods_oasis-couleurs`
(`nav_menu_locations`) and, per language, through the `polylang` option (`nav_menus`).

### 5.6 Options (`oc_options.option_name`)

| Option | Content |
|---|---|
| `pcc_version` | Installed plugin version (migrations) |
| `pcc_settings` | Serialized array of the "Oasis Couleurs > Settings" page (details below) |
| `pcc_theme_styles` | Styles of the "Oasis Couleurs > Site appearance" page (details below) |
| `_transient_pcc_rl_<hash>` | Anti-spam counter per hashed IP, 1 hour (`rate_limit` limit) |
| `_transient_pcc_style_preview_<user id>` | Style being previewed by an administrator, 1 hour |
| `cron` | Holds the daily `pcc_retention_cleanup` task |
| `oc_user_roles` | WordPress roles, with the `*_pcc_quotes` capabilities |

**`pcc_settings`** (default value in brackets; a value in [square brackets] is a
placeholder to fill in, never shown publicly):

| Key | Role |
|---|---|
| `notification_email` (empty) | Address that receives requests; empty = administration email |
| `contact_email`, `phone`, `address`, `hours` ([…]) | Displayed contact details |
| `instagram`, `facebook`, `linkedin` ([…]) | Social networks |
| `quote_page`, `contact_page`, `about_page`, `services_page`, `products_page`, `portfolio_page`, `legal_page` (0) | Page IDs (default language) |
| `max_file_size` (10), `max_files` (5) | Attachments: maximum size in MB, number |
| `rate_limit` (5) | Maximum submissions per hour and visitor |
| `show_demo` (1) | Show demonstration content |
| `retention_months` (0) | Automatic deletion of processed/archived requests; 0 = never |
| `delete_on_uninstall` (0) | Delete requests, attachments and settings on uninstall |

The texts of these settings are registered as Polylang strings (`pcc_<key>`).

**`pcc_theme_styles`** (serialized array):

```
active  => 'oasis'                      // id of the active style
seen    => ['oasis', 'elegant', …]      // ready-made styles already offered
styles  => [
  'oasis'    => ['name' => 'Oasis Couleurs (CMYK)', 'values' => [ … ]],
  'elegant'  => […], 'friendly' => […], 'readable' => […],
  'prestige' => […], 'nature'   => […],
  '<copy>'   => […]                      // styles created by the administrator
]
```

Each `values` holds: colours `cyan`, `magenta`, `yellow`, `black`, `button`, `link`;
typography `font_body`, `font_headings`, `font_arabic`, `font_size`,
`heading_weight`; layout `container_width`, `radius`, `button_shape`, `cmyk_stripe`;
header `header_sticky`, `header_cta`, `header_cta_label`, `header_languages`,
`topbar`, `logo_subtitle`; announcement bar `announcement`, `announcement_text`,
`announcement_link`, `announcement_color`; footer `footer_slogan`, `footer_contact`,
`footer_social`, `footer_copyright`; advanced `custom_css`. Translatable texts are
registered as Polylang strings `pcc_style_<key>`. On first load, the `oasis` style
takes over the Customizer settings (§ 6).

On uninstall, `pcc_settings` and `pcc_theme_styles` are deleted only if
`delete_on_uninstall` = 1; services, products, projects and testimonials are never
deleted.

## 6. Child theme data

The `oasis-couleurs` theme has no table or option of its own. Its Customizer settings
are in the **`theme_mods_oasis-couleurs`** option (serialized array):

| Key | Role |
|---|---|
| `oc_color_cyan`, `oc_color_magenta`, `oc_color_yellow`, `oc_color_black`, `oc_color_button`, `oc_color_link` | Colours (former settings, taken over by `pcc_theme_styles`) |
| `oc_header_cta`, `oc_header_languages`, `oc_logo_subtitle` | Header (same) |
| `nav_menu_locations` | Menus assigned to locations |
| `custom_logo`, `custom_css_post_id` | Standard WordPress settings (logo, additional CSS) |

When the plugin is active, the theme reads `pcc_theme_styles` first; these settings are
only a fallback. The active theme is given by the `template` (`generatepress`) and
`stylesheet` (`oasis-couleurs`) options.

## 7. Polylang: languages and translation links

Polylang adds no table: it uses WordPress taxonomies *(from the Polylang
documentation)*.

| Item | Storage |
|---|---|
| A language (`fr`, `en`, `ar`) | One `oc_terms` term + two `oc_term_taxonomy` rows: `language` (the serialized `description` holds the locale `fr_FR`/`en_GB`/`ar`, the `rtl` direction and the flag) and `term_language` |
| Language of a content item | One `oc_term_relationships` row between the item and the `language` term |
| Language of a category | One `oc_term_relationships` row between the term and the `term_language` term |
| Translations of a content item | One `post_translations` term (unique name `pll_…`) whose `description` holds the serialized `language => ID` array (for example `fr => 12, en => 34, ar => 56`); each item of the group is linked to it through `oc_term_relationships` |
| Translations of a category | Same pattern with `term_translations` |
| String translations (tagline, `pcc_*` settings, `pcc_style_*` styles) | `_pll_strings_translations` meta of the language term (`oc_termmeta`) |
| Settings | `polylang` option (default language, `/en/` directory URLs, translated types, `nav_menus`…); `widget_polylang` widget; `_transient_pll_languages_list` cache |

Translated types: `page`, `post`, `services`, `products`, `portfolio`,
`testimonials`, `pcc_product_cat`, `pcc_portfolio_cat` (the plugin's four types and
two taxonomies are added through the `pll_get_post_types` / `pll_get_taxonomies`
filters). `quote_requests` is **not** translated: the request language is kept in
`_pcc_page_lang`. The import (`wp pcc seed`) creates translations and their links with
`pll_set_post_language()` / `pll_save_post_translations()` and their term
equivalents.

## 8. Other plugins

*(from each plugin's documentation, except the keys the business plugin writes itself,
checked in the code)*

| Plugin | Tables | Options | Meta |
|---|---|---|---|
| The SEO Framework | none | `autodescription-site-settings` (settings), `the_seo_framework_*` (version, cache) | Content: `_genesis_title`, `_genesis_description`, `_genesis_noindex`, `_genesis_nofollow`, `_genesis_canonical`, `_social_image_url`, `_open_graph_*`, `_twitter_*`, `_tsf_title_no_blogname`…; terms: `autodescription-term-settings`; accounts: `autodescription-user-settings` |
| UpdraftPlus | none | `updraft_*` (schedule, remote destinations, keys), `updraftplus_*` | – |
| FluentSMTP | `oc_fsmpt_email_logs` (§ 4) | `fluentmail-settings` (connections; SMTP credentials are in `wp-config.php`, `FLUENTMAIL_SMTP_*` constants, not in the database) | – |
| GeneratePress | none | `generate_settings` (layout, width…) | `_generate-sidebar-layout-meta`, `_generate-full-width-content`… (per-page options) |

The `_genesis_*` keys are historical (Genesis compatibility) and do belong to The SEO
Framework.

## 9. Files outside the database

| Data | Location | Link with the database |
|---|---|---|
| Media | `wp-content/uploads/YYYY/MM/` | `oc_posts` (`attachment`) + `_wp_attached_file`, `_wp_attachment_metadata`, `_wp_attachment_image_alt` in `oc_postmeta` |
| Request attachments | `wp-content/uploads/pcc-private/` (or `PCC_PRIVATE_DIR` in `wp-config.php`), protected by `.htaccess` | `_pcc_files[].file` = random 32-character hexadecimal name, no extension; `name` = original name. Deleted with the request |
| UpdraftPlus backups | `wp-content/updraft/` (and remote destination) | `updraft_*` options |
| Credentials (database, SMTP, keys) | `wp-config.php` | none |

A full backup therefore includes the database **and** `wp-content/uploads/` (including
`pcc-private`): see [backup-and-maintenance.md](backup-and-maintenance.md).

## 10. Useful SQL queries

Run them in phpMyAdmin (locally: http://localhost:8081; OVHcloud: from the customer
area). These queries only read; back up before any change.

```sql
-- Number of requests per status
SELECT post_status, COUNT(*) FROM oc_posts
WHERE post_type = 'quote_requests' GROUP BY post_status;

-- The last 20 requests with kind and email
SELECT p.ID, p.post_date, p.post_status, k.meta_value AS kind, e.meta_value AS email
FROM oc_posts p
LEFT JOIN oc_postmeta k ON k.post_id = p.ID AND k.meta_key = '_pcc_kind'
LEFT JOIN oc_postmeta e ON e.post_id = p.ID AND e.meta_key = '_pcc_email'
WHERE p.post_type = 'quote_requests'
ORDER BY p.post_date DESC LIMIT 20;

-- Language of each service (Polylang)
SELECT p.ID, p.post_title, t.slug AS lang
FROM oc_posts p
JOIN oc_term_relationships r ON r.object_id = p.ID
JOIN oc_term_taxonomy tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'language'
JOIN oc_terms t ON t.term_id = tt.term_id
WHERE p.post_type = 'services';

-- Translation group of a page (replace 12 with the page ID)
SELECT tt.description FROM oc_term_taxonomy tt
JOIN oc_term_relationships r ON r.term_taxonomy_id = tt.term_taxonomy_id
WHERE tt.taxonomy = 'post_translations' AND r.object_id = 12;

-- Demonstration content still present
SELECT p.ID, p.post_type, p.post_title FROM oc_posts p
JOIN oc_postmeta m ON m.post_id = p.ID AND m.meta_key = '_pcc_is_demo' AND m.meta_value = '1';

-- Heaviest options loaded on every page
SELECT option_name, LENGTH(option_value) AS size FROM oc_options
WHERE autoload IN ('yes', 'on', 'auto-on', 'auto') ORDER BY size DESC LIMIT 20;
```

Never edit a serialized value (`a:3:{…}`) by hand without recomputing the lengths: use
WP-CLI (`wp option patch`, `wp post meta update`, `wp search-replace`), which handles
serialization.

## 11. Limits and keeping this document up to date

**Not checked on a real database.** The definitions in § 4 come from the WordPress and
FluentSMTP source files, not from an export of the site's database (WordPress cannot be
downloaded from the environment where this document was written). To check on the
real database:

- the exact collation (for example `utf8mb4_unicode_520_ci` or
  `utf8mb4_uca1400_ai_ci` on MariaDB 11);
- the presence of `oc_fsmpt_email_logs`, which only exists once FluentSMTP is activated
  (installed at go-live, not by `scripts/bootstrap.sh`); its columns match FluentSMTP's
  `master` branch and may change;
- the option and meta keys of Polylang, The SEO Framework, UpdraftPlus, FluentSMTP and
  GeneratePress (§ 7 and § 8), described from their documentation and liable to change
  between versions;
- data created by plugins added later.

**Checking or updating.** After a WordPress update or a new plugin:

```bash
docker compose run --rm wpcli wp db tables          # list of tables
docker compose run --rm wpcli wp db query "SHOW CREATE TABLE oc_posts\G"
docker compose run --rm wpcli wp db export - --no-data > schema.sql   # structure only
```

Compare with § 4, then update **both versions** of this document (French: reference,
`docs/database-schema.fr.md`; English: this file), diagrams included. For a new plugin
meta key or option, update § 5 (keys are declared in `includes/class-fields.php`,
`class-forms.php`, `class-settings.php` and `class-theme-styles.php`).
