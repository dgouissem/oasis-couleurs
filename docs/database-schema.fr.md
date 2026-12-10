# Schéma de la base de données

*English version: [en/database-schema.en.md](en/database-schema.en.md)*

Ce document décrit la base de données MariaDB/MySQL du site oasiscouleurs.com :
architecture, diagrammes entité-relation, détail de chaque table (colonnes, types,
valeurs par défaut, index), relations, et la façon dont l'extension
`printing-company-core`, le thème enfant `oasis-couleurs` et les extensions tierces
(Polylang, The SEO Framework, UpdraftPlus, FluentSMTP, GeneratePress) rangent leurs
données.

> **Sources.** Les définitions de tables viennent directement des fichiers qui les créent :
> `wp-admin/includes/schema.php` de WordPress (branche 7.2, version de base de données
> 64486 ; définitions identiques à WordPress 6.9) et la migration
> `database/migrations/EmailLogs.php` de FluentSMTP (dépôt GitHub officiel, branche
> `master`). Les types de contenu, statuts, taxonomies, métadonnées et options du site
> sont relevés dans le code de ce dépôt (`printing-company-core` 0.4.1, thème 0.4.0).
> Les données de Polylang, The SEO Framework, UpdraftPlus et GeneratePress sont
> décrites **d'après leur documentation**, sans vérification sur une base réelle
> (voir [§ 11](#11-limites-et-mise-à-jour-de-ce-document)).

## Sommaire

1. [Vue d'ensemble](#1-vue-densemble)
2. [Diagrammes entité-relation](#2-diagrammes-entité-relation)
3. [Relations entre les tables](#3-relations-entre-les-tables)
4. [Détail des tables](#4-détail-des-tables)
5. [Données de l'extension `printing-company-core`](#5-données-de-lextension-printing-company-core)
6. [Données du thème enfant](#6-données-du-thème-enfant)
7. [Polylang : langues et liens de traduction](#7-polylang--langues-et-liens-de-traduction)
8. [Autres extensions](#8-autres-extensions)
9. [Fichiers hors base de données](#9-fichiers-hors-base-de-données)
10. [Requêtes SQL utiles](#10-requêtes-sql-utiles)
11. [Limites et mise à jour de ce document](#11-limites-et-mise-à-jour-de-ce-document)

## 1. Vue d'ensemble

| Élément | Valeur |
|---|---|
| Moteur | MariaDB 11.8 en local (Docker), MySQL/MariaDB chez OVHcloud |
| Préfixe des tables | `oc_` (`docker-compose.yml`, `config/production/wp-config-ovh.php`) |
| Jeu de caractères | `utf8mb4` (nécessaire pour l'arabe) ; interclassement choisi par WordPress selon le serveur (`DB_COLLATE` vide) |
| Moteur de stockage | InnoDB (par défaut du serveur) |
| Installation | WordPress simple, **pas de multisite** : les tables réseau (`oc_blogs`, `oc_site`, `oc_sitemeta`, `oc_signups`, `oc_registration_log`, `oc_blogmeta`) n'existent pas |
| Nombre de tables | **13** : 12 tables WordPress + 1 table FluentSMTP |

**Organisation.** WordPress range presque tout dans quelques tables génériques :

- **Contenus** : `oc_posts` contient tout ce qui a un titre (pages, médias, menus,
  révisions, et les cinq types de contenu de l'extension). Les champs propres à chaque
  type sont dans `oc_postmeta` (modèle clé/valeur, dit « EAV »).
- **Classements** : `oc_terms` (le terme), `oc_term_taxonomy` (le terme dans une
  taxonomie), `oc_term_relationships` (jonction contenus ↔ termes), `oc_termmeta`.
  Servent aux catégories de produits et de réalisations, aux menus, et à Polylang
  (langues et groupes de traduction).
- **Comptes** : `oc_users` et `oc_usermeta` (rôles, préférences).
- **Commentaires** : `oc_comments` et `oc_commentmeta` (non utilisés par le site).
- **Réglages** : `oc_options` (réglages de WordPress, du thème et des extensions).
- **Liens** : `oc_links` (fonction abandonnée, table vide).
- **Journal des e-mails** : `oc_fsmpt_email_logs` (FluentSMTP).

**L'extension métier ne crée aucune table.** Services, produits, réalisations,
témoignages et demandes de devis sont des *types de contenu* WordPress stockés dans
`oc_posts` / `oc_postmeta`, et leurs catégories dans les tables de termes. Polylang,
The SEO Framework, UpdraftPlus et GeneratePress n'ajoutent pas de table non plus.

**Clés étrangères.** WordPress ne déclare aucune contrainte `FOREIGN KEY` : les clés
étrangères de ce document sont **logiques**. L'intégrité est assurée par le code PHP
(par exemple `wp_delete_post()` supprime aussi les métadonnées, les liaisons de termes
et les commentaires). Aucune suppression en cascade n'a lieu si l'on supprime une ligne
directement en SQL.

## 2. Diagrammes entité-relation

### 2.1 Tables physiques (toutes les colonnes)

Notation : `PK` clé primaire, `FK` clé étrangère logique, `UK` clé unique. Les types
sont simplifiés (`bigint_unsigned` = `BIGINT(20) UNSIGNED`) ; les types exacts sont au § 4.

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
    oc_links ||--o{ oc_term_relationships : "object_id (liens)"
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

`oc_options` et `oc_fsmpt_email_logs` n'ont pas de relation avec les autres tables :
les réglages qui désignent une page (par exemple `page_on_front` ou
`pcc_settings.quote_page`) contiennent un ID de `oc_posts`, mais à l'intérieur d'une
valeur, pas dans une colonne.

### 2.2 Modèle logique du site (types de contenu sur les tables WordPress)

Chaque entité ci-dessous est une ligne de `oc_posts` (filtrée par `post_type`) ou de
`oc_term_taxonomy` (filtrée par `taxonomy`) ; ses attributs `_pcc_*` sont des lignes de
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
        string post_status "pcc_new a pcc_archived"
        string _pcc_kind "quote ou contact"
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

Les attributs de `QUOTE_REQUEST` sont abrégés (liste complète au § 5.4.2).

### 2.3 Polylang : langue et traductions

Exemple pour un service ; le même schéma vaut pour les pages, produits, réalisations
et témoignages (et, avec `term_language` / `term_translations`, pour les catégories).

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
        string description "locale, rtl, drapeau"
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

## 3. Relations entre les tables

Toutes les relations sont logiques (pas de contrainte en base).

| Table parente | Table enfant | Colonne(s) | Cardinalité | Remarque |
|---|---|---|---|---|
| `oc_users` | `oc_usermeta` | `user_id` → `ID` | 1 à N | Données du compte ; supprimées avec le compte |
| `oc_users` | `oc_posts` | `post_author` → `ID` | 1 à N | `0` = sans auteur (demandes des formulaires) ; à la suppression d'un compte, WordPress propose de réattribuer les contenus |
| `oc_users` | `oc_comments` | `user_id` → `ID` | 0..1 à N | `0` = visiteur non connecté |
| `oc_users` | `oc_links` | `link_owner` → `ID` | 1 à N | Table inutilisée |
| `oc_posts` | `oc_postmeta` | `post_id` → `ID` | 1 à N | Champs personnalisés ; supprimés avec le contenu |
| `oc_posts` | `oc_posts` | `post_parent` → `ID` | 0..1 à N (réflexive) | Hiérarchie de pages, révisions, médias attachés ; `0` = pas de parent |
| `oc_posts` | `oc_comments` | `comment_post_ID` → `ID` | 1 à N | |
| `oc_comments` | `oc_commentmeta` | `comment_id` → `comment_ID` | 1 à N | |
| `oc_comments` | `oc_comments` | `comment_parent` → `comment_ID` | 0..1 à N (réflexive) | Réponses |
| `oc_terms` | `oc_term_taxonomy` | `term_id` → `term_id` | 1 à N (1 par taxonomie, index unique) | En pratique 1 à 1 depuis WordPress 4.2 (les termes partagés ont été séparés) |
| `oc_terms` | `oc_termmeta` | `term_id` → `term_id` | 1 à N | |
| `oc_term_taxonomy` | `oc_term_taxonomy` | `parent` → `term_id` | 0..1 à N (réflexive) | Catégories hiérarchiques ; `0` = racine |
| `oc_posts` ↔ `oc_term_taxonomy` | via `oc_term_relationships` | `object_id` → `oc_posts.ID`, `term_taxonomy_id` → `oc_term_taxonomy.term_taxonomy_id` | N à N | **Table de jonction** : catégories, langue Polylang, groupe de traduction, entrées de menu ↔ menu |
| `oc_links` ↔ `oc_term_taxonomy` | via `oc_term_relationships` | `object_id` → `oc_links.link_id` | N à N | Taxonomie `link_category`, inutilisée |

Relations stockées **dans des valeurs** (métadonnées ou options), donc sans index ni
contrainte :

| Source | Cible | Cardinalité | Détail |
|---|---|---|---|
| `products`, `portfolio` (`_pcc_related_service`) | `services` | N à 0..1 | Service lié, dans la même langue |
| `quote_requests` (`_pcc_service`, `_pcc_product`) | `services`, `products` | N à 0..1 | ID ou `other` ; le nom est copié dans `_pcc_service_label` / `_pcc_product_label` pour rester lisible si le contenu disparaît |
| `services`, `products`, `portfolio` (`_pcc_gallery`) | `attachment` | N à N | Liste d'ID séparés par des virgules |
| Tout contenu (`_thumbnail_id`) | `attachment` | N à 0..1 | Image principale |
| Groupe `post_translations` (`description`) | contenus traduits | 1 à N (1 par langue) | Tableau sérialisé `langue => ID` |
| `pcc_settings` (`*_page`), `page_on_front`, `wp_page_for_privacy_policy` | `page` | 1 à 1 | Page de la langue par défaut ; Polylang trouve les traductions |
| `theme_mods_oasis-couleurs` (`nav_menu_locations`), `polylang` (`nav_menus`) | termes `nav_menu` | 1 à 1 par emplacement et par langue | |

## 4. Détail des tables

Colonnes « NULL » : `non` = `NOT NULL`. « Défaut » `—` = aucune valeur par défaut
déclarée. `IDX` = index non unique (le nom de l'index suit). Pour les index sur une
partie d'une colonne texte, la longueur indexée est entre parenthèses
(`meta_key(191)` = 191 premiers caractères).

### `oc_options`

Réglages du site : WordPress, thème, extensions, et *transients* (cache temporaire `_transient_*` / `_transient_timeout_*`). Options propres au site : § 5.6 et § 6.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `option_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant technique. |
| `option_name` | VARCHAR(191) | non | `''` | UNIQUE `option_name` | Nom du réglage, unique. |
| `option_value` | LONGTEXT | non | — | — | Valeur ; les tableaux PHP sont sérialisés (`a:3:{…}`). |
| `autoload` | VARCHAR(20) | non | `'yes'` | IDX `autoload` | `on`/`yes` (ou `auto-on`, `auto`) = chargé en mémoire à chaque page ; `off`/`no` = chargé à la demande. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `option_id` |
| `option_name` | UNIQUE | `option_name` |
| `autoload` | INDEX | `autoload` |

Règle : `option_name` limité à 191 caractères (index unique en `utf8mb4`).

### `oc_posts`

Table centrale : pages, médias, menus, révisions et **tous les types de contenu de l’extension** (services, produits, réalisations, témoignages, demandes).

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `ID` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant du contenu. |
| `post_author` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_users.ID`<br>IDX `post_author` | Auteur. `0` pour les demandes envoyées par les formulaires. |
| `post_date` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Date de publication (ou de réception d’une demande), heure du site. |
| `post_date_gmt` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Même date en UTC. |
| `post_content` | LONGTEXT | non | — | — | Contenu (blocs de l’éditeur). |
| `post_title` | TEXT | non | — | — | Titre. |
| `post_excerpt` | TEXT | non | — | — | Extrait (résumé affiché dans les listes). |
| `post_status` | VARCHAR(20) | non | `'publish'` | — | `publish`, `draft`, `pending`, `private`, `future`, `trash`, `inherit` (révisions, médias), `auto-draft` et `pcc_*` pour les demandes. |
| `comment_status` | VARCHAR(20) | non | `'open'` | — | Commentaires ouverts (`open`) ou fermés (`closed`). |
| `ping_status` | VARCHAR(20) | non | `'open'` | — | Pings/rétroliens ouverts ou fermés. |
| `post_password` | VARCHAR(255) | non | `''` | — | Mot de passe de protection (en clair, vide le plus souvent). |
| `post_name` | VARCHAR(200) | non | `''` | IDX `post_name` | Slug, partie de l’URL. |
| `to_ping` | TEXT | non | — | — | URL à notifier (rétroliens), non utilisé ici. |
| `pinged` | TEXT | non | — | — | URL déjà notifiées. |
| `post_modified` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Dernière modification, heure du site. |
| `post_modified_gmt` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Dernière modification en UTC. Sert à la durée de conservation des demandes. |
| `post_content_filtered` | LONGTEXT | non | — | — | Copie filtrée du contenu, utilisée par certaines extensions ; vide ici. |
| `post_parent` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_posts.ID`<br>IDX `post_parent` | Contenu parent : page parente, contenu d’une révision ou d’un média. |
| `guid` | VARCHAR(255) | non | `''` | — | Identifiant unique historique (URL à la création). Ne jamais le modifier. |
| `menu_order` | INT(11) | non | `0` | — | Ordre d’affichage (pages, services, produits, réalisations, témoignages, entrées de menu). |
| `post_type` | VARCHAR(20) | non | `'post'` | IDX `type_status_date`<br>IDX `type_status_author` | Type de contenu (liste au § 5.1). |
| `post_mime_type` | VARCHAR(100) | non | `''` | — | Type MIME des médias (`image/jpeg`…). |
| `comment_count` | BIGINT(20) | non | `0` | — | Nombre de commentaires approuvés (cache). |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `ID` |
| `post_name` | INDEX | `post_name(191)` |
| `type_status_date` | INDEX | `post_type, post_status, post_date, ID` |
| `post_parent` | INDEX | `post_parent` |
| `post_author` | INDEX | `post_author` |
| `type_status_author` | INDEX | `post_type, post_status, post_author` |

Règles : `wp_delete_post()` supprime aussi les métadonnées, les liaisons de termes, les commentaires et les révisions ; pour une demande, l’extension supprime en plus les pièces jointes du disque.

### `oc_postmeta`

Champs personnalisés des contenus (modèle clé/valeur). Clés du site : § 5.4.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant technique. |
| `post_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_posts.ID`<br>IDX `post_id` | Contenu auquel la donnée appartient. |
| `meta_key` | VARCHAR(255) | oui | NULL | IDX `meta_key` | Nom de la donnée. Les clés qui commencent par `_` sont masquées dans l’interface « Champs personnalisés ». |
| `meta_value` | LONGTEXT | oui | NULL | — | Valeur. Les tableaux PHP sont stockés sérialisés. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `post_id` | INDEX | `post_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_users`

Comptes de l’administration (table « site simple » : pas de colonnes `spam`/`deleted` du multisite).

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `ID` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant du compte. |
| `user_login` | VARCHAR(60) | non | `''` | IDX `user_login_key` | Identifiant de connexion. |
| `user_pass` | VARCHAR(255) | non | `''` | — | Mot de passe haché (jamais en clair). |
| `user_nicename` | VARCHAR(50) | non | `''` | IDX `user_nicename` | Slug de l’auteur (URL). |
| `user_email` | VARCHAR(100) | non | `''` | IDX `user_email` | Adresse e-mail. |
| `user_url` | VARCHAR(100) | non | `''` | — | Site web. |
| `user_registered` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Date de création du compte (UTC). |
| `user_activation_key` | VARCHAR(255) | non | `''` | — | Jeton de réinitialisation du mot de passe (haché). |
| `user_status` | INT(11) | non | `0` | — | Inutilisé (toujours `0`). |
| `display_name` | VARCHAR(250) | non | `''` | — | Nom affiché publiquement. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `ID` |
| `user_login_key` | INDEX | `user_login` |
| `user_nicename` | INDEX | `user_nicename` |
| `user_email` | INDEX | `user_email` |

### `oc_usermeta`

Données des comptes. Clés importantes : `oc_capabilities` (rôle ; la clé porte le préfixe de table, à renommer si le préfixe change), `oc_user_level`, `session_tokens`, `locale` (langue de l’administration), préférences d’écran, réglages The SEO Framework (`autodescription-user-settings`).

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `umeta_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant technique. |
| `user_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_users.ID`<br>IDX `user_id` | Compte auquel la donnée appartient. |
| `meta_key` | VARCHAR(255) | oui | NULL | IDX `meta_key` | Nom de la donnée. Les clés qui commencent par `_` sont masquées dans l’interface « Champs personnalisés ». |
| `meta_value` | LONGTEXT | oui | NULL | — | Valeur. Les tableaux PHP sont stockés sérialisés. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `umeta_id` |
| `user_id` | INDEX | `user_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_terms`

Termes : catégories, menus, langues Polylang, groupes de traduction.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `term_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant du terme. |
| `name` | VARCHAR(200) | non | `''` | IDX `name` | Nom affiché. |
| `slug` | VARCHAR(200) | non | `''` | IDX `slug` | Slug (URL). |
| `term_group` | BIGINT(10) | non | `0` | — | Regroupement d’alias, non utilisé. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `term_id` |
| `slug` | INDEX | `slug(191)` |
| `name` | INDEX | `name(191)` |

### `oc_term_taxonomy`

Place d’un terme dans une taxonomie. Un même `term_id` n’apparaît qu’une fois par taxonomie.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `term_taxonomy_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant du terme *dans* sa taxonomie ; c’est lui que les liaisons utilisent. |
| `term_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_terms.term_id`<br>UNIQUE `term_id_taxonomy` | Terme concerné. |
| `taxonomy` | VARCHAR(32) | non | `''` | IDX `taxonomy` | Nom de la taxonomie (liste au § 5.3). |
| `description` | LONGTEXT | non | — | — | Description. Polylang y range les données des langues et des groupes de traduction (tableaux sérialisés). |
| `parent` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_term_taxonomy.term_id` | `term_id` du terme parent (catégories hiérarchiques), `0` sinon. |
| `count` | BIGINT(20) | non | `0` | — | Nombre de contenus liés (cache). |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `term_taxonomy_id` |
| `term_id_taxonomy` | UNIQUE | `term_id, taxonomy` |
| `taxonomy` | INDEX | `taxonomy` |

### `oc_term_relationships`

**Table de jonction** plusieurs-à-plusieurs entre contenus (`oc_posts`) et termes (`oc_term_taxonomy`).

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `object_id` | BIGINT(20) UNSIGNED | non | `0` | PK<br>FK → `oc_posts.ID / oc_links.link_id` | Contenu lié (ID de `oc_posts`, ou de `oc_links` pour la taxonomie `link_category`). |
| `term_taxonomy_id` | BIGINT(20) UNSIGNED | non | `0` | PK<br>FK → `oc_term_taxonomy.term_taxonomy_id`<br>IDX `term_taxonomy_id` | Terme lié. |
| `term_order` | INT(11) | non | `0` | — | Ordre du terme pour ce contenu (rarement utilisé). |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `object_id, term_taxonomy_id` |
| `term_taxonomy_id` | INDEX | `term_taxonomy_id` |

Règle : clé primaire composée (`object_id`, `term_taxonomy_id`) : un contenu n’est lié qu’une fois à un même terme.

### `oc_termmeta`

Données des termes. Polylang y range les traductions des chaînes (`_pll_strings_translations`) ; The SEO Framework, `autodescription-term-settings`.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant technique. |
| `term_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_terms.term_id`<br>IDX `term_id` | Terme auquel la donnée appartient. |
| `meta_key` | VARCHAR(255) | oui | NULL | IDX `meta_key` | Nom de la donnée. Les clés qui commencent par `_` sont masquées dans l’interface « Champs personnalisés ». |
| `meta_value` | LONGTEXT | oui | NULL | — | Valeur. Les tableaux PHP sont stockés sérialisés. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `term_id` | INDEX | `term_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_comments`

Commentaires. **Non utilisés par le site** (les témoignages sont un type de contenu à part, avec consentement) ; la table existe quand même.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `comment_ID` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant du commentaire. |
| `comment_post_ID` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_posts.ID`<br>IDX `comment_post_ID` | Contenu commenté. |
| `comment_author` | TINYTEXT | non | — | — | Nom de l’auteur. |
| `comment_author_email` | VARCHAR(100) | non | `''` | IDX `comment_author_email` | E-mail de l’auteur. |
| `comment_author_url` | VARCHAR(200) | non | `''` | — | Site de l’auteur. |
| `comment_author_IP` | VARCHAR(100) | non | `''` | — | Adresse IP de l’auteur. |
| `comment_date` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Date, heure du site. |
| `comment_date_gmt` | DATETIME | non | `'0000-00-00 00:00:00'` | IDX `comment_date_gmt` | Date en UTC. |
| `comment_content` | TEXT | non | — | — | Texte du commentaire. |
| `comment_karma` | INT(11) | non | `0` | — | Inutilisé. |
| `comment_approved` | VARCHAR(20) | non | `1` | IDX `comment_approved_date_gmt` | `1` approuvé, `0` en attente, `spam`, `trash`. |
| `comment_agent` | VARCHAR(255) | non | `''` | — | Navigateur (user agent). |
| `comment_type` | VARCHAR(20) | non | `'comment'` | — | `comment`, `pingback`, `trackback`, `note`… |
| `comment_parent` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_comments.comment_ID`<br>IDX `comment_parent` | Commentaire auquel il répond, `0` sinon. |
| `user_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_users.ID` | Compte de l’auteur s’il était connecté, `0` sinon. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `comment_ID` |
| `comment_post_ID` | INDEX | `comment_post_ID` |
| `comment_approved_date_gmt` | INDEX | `comment_approved, comment_date_gmt` |
| `comment_date_gmt` | INDEX | `comment_date_gmt` |
| `comment_parent` | INDEX | `comment_parent` |
| `comment_author_email` | INDEX | `comment_author_email(10)` |

### `oc_commentmeta`

Données des commentaires.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `meta_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant technique. |
| `comment_id` | BIGINT(20) UNSIGNED | non | `0` | FK → `oc_comments.comment_ID`<br>IDX `comment_id` | Commentaire auquel la donnée appartient. |
| `meta_key` | VARCHAR(255) | oui | NULL | IDX `meta_key` | Nom de la donnée. Les clés qui commencent par `_` sont masquées dans l’interface « Champs personnalisés ». |
| `meta_value` | LONGTEXT | oui | NULL | — | Valeur. Les tableaux PHP sont stockés sérialisés. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `meta_id` |
| `comment_id` | INDEX | `comment_id` |
| `meta_key` | INDEX | `meta_key(191)` |

### `oc_links`

Ancien gestionnaire de liens, masqué depuis WordPress 3.5. Vide.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `link_id` | BIGINT(20) UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant. |
| `link_url` | VARCHAR(255) | non | `''` | — | Adresse du lien. |
| `link_name` | VARCHAR(255) | non | `''` | — | Nom. |
| `link_image` | VARCHAR(255) | non | `''` | — | Image. |
| `link_target` | VARCHAR(25) | non | `''` | — | Cible (`_blank`…). |
| `link_description` | VARCHAR(255) | non | `''` | — | Description. |
| `link_visible` | VARCHAR(20) | non | `'y'` | IDX `link_visible` | `Y` visible, `N` masqué. |
| `link_owner` | BIGINT(20) UNSIGNED | non | `1` | FK → `oc_users.ID` | Compte propriétaire. |
| `link_rating` | INT(11) | non | `0` | — | Note. |
| `link_updated` | DATETIME | non | `'0000-00-00 00:00:00'` | — | Date de mise à jour. |
| `link_rel` | VARCHAR(255) | non | `''` | — | Attribut `rel`. |
| `link_notes` | MEDIUMTEXT | non | — | — | Notes. |
| `link_rss` | VARCHAR(255) | non | `''` | — | Flux RSS. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `link_id` |
| `link_visible` | INDEX | `link_visible` |

### `oc_fsmpt_email_logs`

**Ajoutée par FluentSMTP** (créée à l’activation, utilisée quand le journal des e-mails est actif). Garde une copie de chaque e-mail envoyé par le site, y compris les notifications de demandes de devis.

| Colonne | Type | NULL | Défaut | Clés | Description |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | non | — | PK<br>AUTO_INCREMENT | Identifiant de l’entrée du journal. |
| `site_id` | INT UNSIGNED | oui | NULL | — | Site (multisite) ; sans objet ici. |
| `to` | TEXT | oui | NULL | — | Destinataires (tableau sérialisé). |
| `from` | VARCHAR(255) | oui | NULL | — | Expéditeur. |
| `subject` | VARCHAR(255) | oui | NULL | — | Objet. |
| `body` | LONGTEXT | oui | NULL | — | Corps de l’e-mail. **Données personnelles** pour les notifications de demandes. |
| `headers` | LONGTEXT | oui | NULL | — | En-têtes (dont `Reply-To` = e-mail du client). |
| `attachments` | LONGTEXT | oui | NULL | — | Pièces jointes de l’e-mail (aucune pour les notifications de l’extension). |
| `status` | VARCHAR(20) | oui | `'pending'` | — | `sent`, `failed` ou `pending`. |
| `response` | TEXT | oui | NULL | — | Réponse du serveur SMTP (sérialisée). |
| `extra` | TEXT | oui | NULL | — | Informations techniques (fournisseur utilisé…). |
| `retries` | INT UNSIGNED | oui | `0` | — | Nombre de nouveaux essais. |
| `resent_count` | INT UNSIGNED | oui | `0` | — | Nombre de renvois manuels. |
| `source` | VARCHAR(255) | oui | NULL | — | Origine de l’envoi. |
| `created_at` | TIMESTAMP | oui | NULL | IDX `created_at_status` | Date de création. |
| `updated_at` | TIMESTAMP | oui | NULL | — | Date de mise à jour. |

Index :

| Nom | Type | Colonnes |
|---|---|---|
| `PRIMARY` | PRIMARY KEY | `id` |
| `created_at_status` | INDEX | `created_at, status` |

Règle (RGPD) : régler une durée de conservation courte du journal dans *Réglages > FluentSMTP* (par exemple 30 jours) ou le désactiver. Les colonnes `from` et `subject` n’ont pas de `NOT NULL` : elles acceptent `NULL`.

## 5. Données de l'extension `printing-company-core`

### 5.1 Types de contenu (`oc_posts.post_type`)

| `post_type` | Origine | Public | Traduit (Polylang) | URL | Contenu |
|---|---|---|---|---|---|
| `page` | WordPress | oui | oui | `/<slug>/` | Pages (accueil, services, produits, réalisations, devis, contact, à propos, mentions légales, confidentialité), une par langue |
| `post` | WordPress | oui | oui | – | Articles (non utilisés pour l'instant) |
| `attachment` | WordPress | oui | non (réglage Polylang par défaut) | – | Médias |
| `revision` | WordPress | non | – | – | Révisions (`post_parent` = contenu) |
| `nav_menu_item` | WordPress | non | – | – | Entrées de menu (un menu par langue) |
| `wp_block`, `wp_template`, `wp_template_part`, `wp_global_styles`, `wp_navigation`, `customize_changeset`, `custom_css`… | WordPress | non | – | – | Données de l'éditeur et du Customizer |
| `services` | extension | oui | oui | `/services/<slug>/` | Services |
| `products` | extension | oui | oui | `/produits/<slug>/` | Produits |
| `portfolio` | extension | oui | oui | `/realisations/<slug>/` | Réalisations |
| `testimonials` | extension | non (affichés par blocs) | oui | – | Témoignages |
| `quote_requests` | extension | non, privé | non | – | Demandes de devis et messages de contact |

Règles métier :

- Les listes Services / Produits / Réalisations ne sont pas des archives mais des pages
  (`has_archive` = `false`), désignées par `services_page`, `products_page`,
  `portfolio_page` dans `pcc_settings`.
- Une demande (`quote_requests`) a `post_author = 0`, un titre du type
  « Devis – Prénom Nom – Service » ou « Contact – Nom – Sujet », et ne peut pas être
  créée depuis l'administration (seulement par les formulaires). Elle n'a qu'un titre :
  tout le reste est en métadonnées. Elle est protégée par des capacités propres
  (`edit_pcc_quotes`, `edit_others_pcc_quotes`, `edit_private_pcc_quotes`,
  `read_private_pcc_quotes`, `delete_pcc_quotes`, `delete_others_pcc_quotes`,
  `delete_private_pcc_quotes`) données aux rôles Administrateur et Éditeur.
- Prix jamais inventé : `_pcc_price` vide ou entre [crochets] affiche « Prix sur demande ».
- Un témoignage sans `_pcc_consent = 1` n'est jamais affiché.

### 5.2 Statuts des demandes (`oc_posts.post_status`)

| Statut | Libellé | Remarque |
|---|---|---|
| `pcc_new` | Nouvelle | Statut à la réception |
| `pcc_progress` | En cours | |
| `pcc_waiting` | En attente | |
| `pcc_done` | Traitée | Concernée par la suppression automatique si une durée est réglée |
| `pcc_archived` | Archivée | Masquée de la liste « Tous » ; concernée par la suppression automatique |

Statuts non publics et protégés. La tâche planifiée quotidienne
`pcc_retention_cleanup` supprime les demandes `pcc_done` / `pcc_archived` dont
`post_modified_gmt` dépasse `retention_months` mois, seulement si ce réglage est
supérieur à 0. Par décision du 09/12/2026, il reste à 0 : aucune suppression automatique.

### 5.3 Taxonomies (`oc_term_taxonomy.taxonomy`)

| `taxonomy` | Origine | S'applique à | Hiérarchique | Traduite |
|---|---|---|---|---|
| `category`, `post_tag` | WordPress | `post` | oui / non | oui |
| `nav_menu` | WordPress | `nav_menu_item` (un terme = un menu) | non | – |
| `link_category` | WordPress | `oc_links` | non | – |
| `post_format`, `wp_theme`, `wp_template_part_area`, `wp_pattern_category` | WordPress | données de l'éditeur | non | – |
| `pcc_product_cat` | extension | `products` (URL `/categorie-produit/…`) | oui | oui |
| `pcc_portfolio_cat` | extension | `portfolio` (URL `/categorie-realisation/…`) | oui | oui |
| `language` | Polylang | langue des contenus | non | – |
| `term_language` | Polylang | langue des termes | non | – |
| `post_translations` | Polylang | groupes de traduction des contenus | non | – |
| `term_translations` | Polylang | groupes de traduction des termes | non | – |

Les catégories de l'extension sont préfixées `pcc_` pour éviter un conflit avec
`product_cat` de WooCommerce.

### 5.4 Métadonnées (`oc_postmeta.meta_key`)

Toutes les valeurs sont des chaînes, sauf mention contraire.

#### 5.4.1 Services, produits, réalisations, témoignages

Déclarées avec `register_post_meta()` (valeur unique, typée, nettoyée, visible dans l'API REST).

| Clé | Types | Contenu |
|---|---|---|
| `_pcc_features` | services, products | Caractéristiques, une par ligne (« Libellé : valeur ») |
| `_pcc_options` | services, products | Options disponibles, une par ligne |
| `_pcc_lead_time` | services | Délai indicatif |
| `_pcc_price` | services, products | Prix officiel ; vide = « Prix sur demande » |
| `_pcc_related_service` | products, portfolio | ID d'un `services`, dans la même langue |
| `_pcc_gallery` | services, products, portfolio | ID de médias séparés par des virgules |
| `_pcc_client` | portfolio | Nom du client (avec son accord) |
| `_pcc_company` | testimonials | Entreprise de l'auteur du témoignage |
| `_pcc_date` | testimonials | Date `AAAA-MM-JJ` |
| `_pcc_rating` | testimonials | Note de `1` à `5`, ou vide |
| `_pcc_consent` | testimonials | `1` = publication autorisée |
| `_pcc_is_demo` | les quatre | `1` = contenu de démonstration (masqué si `show_demo` = 0) |
| `_thumbnail_id` | tous (WordPress) | Image principale (ID d'un `attachment`) |

#### 5.4.2 Demandes de devis et de contact (`quote_requests`)

Chaque champ rempli du formulaire est enregistré sous `_pcc_<champ>`.

| Clé | Formulaire | Contenu |
|---|---|---|
| `_pcc_kind` | les deux | `quote` ou `contact` |
| `_pcc_name` | contact | Nom |
| `_pcc_subject` | contact | Sujet |
| `_pcc_message` | contact | Message |
| `_pcc_last_name`, `_pcc_first_name` | devis | Nom, prénom |
| `_pcc_company` | devis | Entreprise |
| `_pcc_email` | les deux | E-mail (sert aussi à l'export et à l'effacement RGPD) |
| `_pcc_phone` | devis | Téléphone |
| `_pcc_country` | devis | Pays |
| `_pcc_reply_language` | devis | Langue de réponse souhaitée |
| `_pcc_service` | devis | ID d'un `services` ou `other` |
| `_pcc_service_label` | devis | Nom du service au moment de la demande |
| `_pcc_product` | devis | ID d'un `products` ou `other` |
| `_pcc_product_label` | devis | Nom du produit au moment de la demande |
| `_pcc_format`, `_pcc_quantity`, `_pcc_material`, `_pcc_finish`, `_pcc_deadline`, `_pcc_description` | devis | Détails du projet |
| `_pcc_consent` | les deux | `1` = consentement donné (obligatoire) |
| `_pcc_consent_at` | les deux | Date ISO 8601 (UTC) du consentement |
| `_pcc_consent_text` | les deux | Texte exact accepté |
| `_pcc_page_lang` | les deux | Langue de la page du formulaire (`fr`, `en`, `ar`) |
| `_pcc_files` | devis | Tableau PHP sérialisé : `[{file, name, mime, size}, …]` (voir § 9) |
| `_pcc_notified` | les deux | `yes` / `failed` : résultat de l'e-mail de notification |
| `_pcc_notes` | les deux | Notes internes de l'équipe |

#### 5.4.3 Clés techniques

| Clé | Contenus | Rôle |
|---|---|---|
| `_pcc_seed_key` | pages et contenus importés | Clé stable de l'import `wp pcc seed` (par exemple `page-home`) : relancer l'import ne crée pas de doublon |
| `_pcc_demo_noindex` | contenus de démonstration | Le `noindex` SEO a été posé par l'extension (qui peut donc le retirer) |
| `_genesis_title`, `_genesis_description`, `_genesis_noindex`, `_tsf_title_no_blogname` | pages, contenus | Champs de The SEO Framework remplis par l'import ou pour les démonstrations (voir § 8) |

### 5.5 Menus

Un menu par langue (terme `nav_menu` + entrées `nav_menu_item` dans `oc_posts`),
créé par l'import et affecté aux emplacements par
`theme_mods_oasis-couleurs` (`nav_menu_locations`) et, par langue, par l'option
`polylang` (`nav_menus`).

### 5.6 Options (`oc_options.option_name`)

| Option | Contenu |
|---|---|
| `pcc_version` | Version installée de l'extension (migrations) |
| `pcc_settings` | Tableau sérialisé des réglages « Oasis Couleurs > Réglages » (détail ci-dessous) |
| `pcc_theme_styles` | Styles de « Oasis Couleurs > Apparence du site » (détail ci-dessous) |
| `_transient_pcc_rl_<hash>` | Compteur anti-spam par IP hachée, 1 heure (limite `rate_limit`) |
| `_transient_pcc_style_preview_<id utilisateur>` | Style en aperçu pour un administrateur, 1 heure |
| `cron` | Contient la tâche quotidienne `pcc_retention_cleanup` |
| `oc_user_roles` | Rôles WordPress, avec les capacités `*_pcc_quotes` |

**`pcc_settings`** (valeur par défaut entre parenthèses ; une valeur entre [crochets]
est un emplacement à remplir, jamais affiché publiquement) :

| Clé | Rôle |
|---|---|
| `notification_email` (vide) | Adresse qui reçoit les demandes ; vide = e-mail d'administration |
| `contact_email`, `phone`, `address`, `hours` ([…]) | Coordonnées affichées |
| `instagram`, `facebook`, `linkedin` ([…]) | Réseaux sociaux |
| `quote_page`, `contact_page`, `about_page`, `services_page`, `products_page`, `portfolio_page`, `legal_page` (0) | ID des pages (langue par défaut) |
| `max_file_size` (10), `max_files` (5) | Pièces jointes : taille maximale en Mo, nombre |
| `rate_limit` (5) | Envois maximum par heure et par visiteur |
| `show_demo` (1) | Afficher les contenus de démonstration |
| `retention_months` (0) | Suppression automatique des demandes traitées/archivées ; 0 = jamais |
| `delete_on_uninstall` (0) | Supprimer demandes, pièces jointes et réglages à la désinstallation |

Les textes de ces réglages sont enregistrés comme chaînes Polylang (`pcc_<clé>`).

**`pcc_theme_styles`** (tableau sérialisé) :

```
active  => 'oasis'                      // identifiant du style actif
seen    => ['oasis', 'elegant', …]      // styles prêts à l'emploi déjà proposés
styles  => [
  'oasis'    => ['name' => 'Oasis Couleurs (CMYK)', 'values' => [ … ]],
  'elegant'  => […], 'friendly' => […], 'readable' => […],
  'prestige' => […], 'nature'   => […],
  '<copie>'  => […]                      // styles créés par l'administrateur
]
```

Chaque `values` contient : couleurs `cyan`, `magenta`, `yellow`, `black`, `button`,
`link` ; typographie `font_body`, `font_headings`, `font_arabic`, `font_size`,
`heading_weight` ; mise en page `container_width`, `radius`, `button_shape`,
`cmyk_stripe` ; en-tête `header_sticky`, `header_cta`, `header_cta_label`,
`header_languages`, `topbar`, `logo_subtitle` ; bandeau `announcement`,
`announcement_text`, `announcement_link`, `announcement_color` ; pied de page
`footer_slogan`, `footer_contact`, `footer_social`, `footer_copyright` ; avancé
`custom_css`. Les textes traduisibles sont enregistrés comme chaînes Polylang
`pcc_style_<clé>`. Au premier chargement, le style `oasis` reprend les réglages du
Customizer (§ 6).

À la désinstallation, `pcc_settings` et `pcc_theme_styles` ne sont supprimées que si
`delete_on_uninstall` = 1 ; services, produits, réalisations et témoignages ne sont
jamais supprimés.

## 6. Données du thème enfant

Le thème `oasis-couleurs` n'a ni table ni option propre. Ses réglages du Customizer
sont dans l'option **`theme_mods_oasis-couleurs`** (tableau sérialisé) :

| Clé | Rôle |
|---|---|
| `oc_color_cyan`, `oc_color_magenta`, `oc_color_yellow`, `oc_color_black`, `oc_color_button`, `oc_color_link` | Couleurs (anciens réglages, repris par `pcc_theme_styles`) |
| `oc_header_cta`, `oc_header_languages`, `oc_logo_subtitle` | En-tête (idem) |
| `nav_menu_locations` | Menus affectés aux emplacements |
| `custom_logo`, `custom_css_post_id` | Réglages WordPress standard (logo, CSS additionnel) |

Quand l'extension est active, le thème lit d'abord `pcc_theme_styles` ; ces réglages ne
servent que de repli. Le thème actif est indiqué par les options `template`
(`generatepress`) et `stylesheet` (`oasis-couleurs`).

## 7. Polylang : langues et liens de traduction

Polylang n'ajoute aucune table : il utilise les taxonomies WordPress
*(d'après la documentation de Polylang)*.

| Élément | Stockage |
|---|---|
| Une langue (`fr`, `en`, `ar`) | Un terme `oc_terms` + deux lignes `oc_term_taxonomy` : `language` (la `description` sérialisée contient la locale `fr_FR`/`en_GB`/`ar`, le sens `rtl` et le drapeau) et `term_language` |
| Langue d'un contenu | Une ligne `oc_term_relationships` entre le contenu et le terme `language` |
| Langue d'une catégorie | Une ligne `oc_term_relationships` entre le terme et le terme `term_language` |
| Traductions d'un contenu | Un terme `post_translations` (nom unique `pll_…`) dont la `description` contient le tableau sérialisé `langue => ID` (par exemple `fr => 12, en => 34, ar => 56`) ; chaque contenu du groupe y est relié par `oc_term_relationships` |
| Traductions d'une catégorie | Même principe avec `term_translations` |
| Traductions des chaînes (slogan, réglages `pcc_*`, styles `pcc_style_*`) | Métadonnée `_pll_strings_translations` du terme de langue (`oc_termmeta`) |
| Réglages | Option `polylang` (langue par défaut, URL par répertoire `/en/`, types traduits, `nav_menus`…) ; widget `widget_polylang` ; cache `_transient_pll_languages_list` |

Types traduits : `page`, `post`, `services`, `products`, `portfolio`, `testimonials`,
`pcc_product_cat`, `pcc_portfolio_cat` (les quatre types et deux taxonomies de
l'extension sont ajoutés par les filtres `pll_get_post_types` / `pll_get_taxonomies`).
`quote_requests` n'est **pas** traduit : la langue de la demande est gardée dans
`_pcc_page_lang`. L'import (`wp pcc seed`) crée les traductions et leurs liens avec
`pll_set_post_language()` / `pll_save_post_translations()` et leurs équivalents pour
les termes.

## 8. Autres extensions

*(d'après la documentation de chaque extension, sauf les clés que l'extension métier
écrit elle-même, vérifiées dans le code)*

| Extension | Tables | Options | Métadonnées |
|---|---|---|---|
| The SEO Framework | aucune | `autodescription-site-settings` (réglages), `the_seo_framework_*` (version, cache) | Contenus : `_genesis_title`, `_genesis_description`, `_genesis_noindex`, `_genesis_nofollow`, `_genesis_canonical`, `_social_image_url`, `_open_graph_*`, `_twitter_*`, `_tsf_title_no_blogname`… ; termes : `autodescription-term-settings` ; comptes : `autodescription-user-settings` |
| UpdraftPlus | aucune | `updraft_*` (planning, destinations distantes, clés), `updraftplus_*` | – |
| FluentSMTP | `oc_fsmpt_email_logs` (§ 4) | `fluentmail-settings` (connexions ; les identifiants SMTP sont dans `wp-config.php`, constantes `FLUENTMAIL_SMTP_*`, pas en base) | – |
| GeneratePress | aucune | `generate_settings` (mise en page, largeur…) | `_generate-sidebar-layout-meta`, `_generate-full-width-content`… (options par page) |

Les clés `_genesis_*` sont historiques (compatibilité avec Genesis) et appartiennent
bien à The SEO Framework.

## 9. Fichiers hors base de données

| Données | Emplacement | Lien avec la base |
|---|---|---|
| Médias | `wp-content/uploads/AAAA/MM/` | `oc_posts` (`attachment`) + `_wp_attached_file`, `_wp_attachment_metadata`, `_wp_attachment_image_alt` dans `oc_postmeta` |
| Pièces jointes des demandes | `wp-content/uploads/pcc-private/` (ou `PCC_PRIVATE_DIR` dans `wp-config.php`), protégé par `.htaccess` | `_pcc_files[].file` = nom aléatoire de 32 caractères hexadécimaux, sans extension ; `name` = nom d'origine. Supprimées avec la demande |
| Sauvegardes UpdraftPlus | `wp-content/updraft/` (et destination distante) | Options `updraft_*` |
| Identifiants (base, SMTP, clés) | `wp-config.php` | aucun |

Une sauvegarde complète comprend donc la base **et** `wp-content/uploads/` (dont
`pcc-private`) : voir [sauvegarde-et-maintenance.md](sauvegarde-et-maintenance.md).

## 10. Requêtes SQL utiles

À lancer dans phpMyAdmin (local : http://localhost:8081 ; OVHcloud : depuis
l'espace client). Ces requêtes ne font que lire ; faire une sauvegarde avant toute
modification.

```sql
-- Nombre de demandes par statut
SELECT post_status, COUNT(*) FROM oc_posts
WHERE post_type = 'quote_requests' GROUP BY post_status;

-- Les 20 dernières demandes avec type et e-mail
SELECT p.ID, p.post_date, p.post_status, k.meta_value AS kind, e.meta_value AS email
FROM oc_posts p
LEFT JOIN oc_postmeta k ON k.post_id = p.ID AND k.meta_key = '_pcc_kind'
LEFT JOIN oc_postmeta e ON e.post_id = p.ID AND e.meta_key = '_pcc_email'
WHERE p.post_type = 'quote_requests'
ORDER BY p.post_date DESC LIMIT 20;

-- Langue de chaque service (Polylang)
SELECT p.ID, p.post_title, t.slug AS lang
FROM oc_posts p
JOIN oc_term_relationships r ON r.object_id = p.ID
JOIN oc_term_taxonomy tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'language'
JOIN oc_terms t ON t.term_id = tt.term_id
WHERE p.post_type = 'services';

-- Groupe de traduction d'une page (remplacer 12 par l'ID de la page)
SELECT tt.description FROM oc_term_taxonomy tt
JOIN oc_term_relationships r ON r.term_taxonomy_id = tt.term_taxonomy_id
WHERE tt.taxonomy = 'post_translations' AND r.object_id = 12;

-- Contenus de démonstration encore présents
SELECT p.ID, p.post_type, p.post_title FROM oc_posts p
JOIN oc_postmeta m ON m.post_id = p.ID AND m.meta_key = '_pcc_is_demo' AND m.meta_value = '1';

-- Options chargées à chaque page, les plus lourdes
SELECT option_name, LENGTH(option_value) AS size FROM oc_options
WHERE autoload IN ('yes', 'on', 'auto-on', 'auto') ORDER BY size DESC LIMIT 20;
```

Ne jamais modifier à la main une valeur sérialisée (`a:3:{…}`) sans recalculer les
longueurs : utiliser WP-CLI (`wp option patch`, `wp post meta update`,
`wp search-replace`), qui gère la sérialisation.

## 11. Limites et mise à jour de ce document

**Non vérifié sur une base réelle.** Les définitions du § 4 viennent des fichiers
sources de WordPress et de FluentSMTP, pas d'un export de la base du site (WordPress ne
peut pas être téléchargé depuis l'environnement où ce document a été rédigé). Points à
contrôler sur la base réelle :

- l'interclassement exact (par exemple `utf8mb4_unicode_520_ci` ou
  `utf8mb4_uca1400_ai_ci` sur MariaDB 11) ;
- la présence de `oc_fsmpt_email_logs`, qui n'existe qu'une fois FluentSMTP activé
  (installé à la mise en ligne, pas par `scripts/bootstrap.sh`) ; ses colonnes
  correspondent à la branche `master` de FluentSMTP et peuvent évoluer ;
- les clés d'options et de métadonnées de Polylang, The SEO Framework, UpdraftPlus,
  FluentSMTP et GeneratePress (§ 7 et § 8), décrites d'après leur documentation et
  susceptibles de changer d'une version à l'autre ;
- les données créées par des extensions ajoutées plus tard.

**Vérifier ou mettre à jour.** Après une mise à jour de WordPress ou l'ajout d'une
extension :

```bash
docker compose run --rm wpcli wp db tables          # liste des tables
docker compose run --rm wpcli wp db query "SHOW CREATE TABLE oc_posts\G"
docker compose run --rm wpcli wp db export - --no-data > schema.sql   # structure seule
```

Comparer avec le § 4, puis mettre à jour **les deux versions** de ce document
(français : référence ; anglais : `docs/en/database-schema.en.md`), diagrammes compris.
Pour une nouvelle métadonnée ou option de l'extension, mettre à jour le § 5 (les clés
sont déclarées dans `includes/class-fields.php`, `class-forms.php`,
`class-settings.php` et `class-theme-styles.php`).
