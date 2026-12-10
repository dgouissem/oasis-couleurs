# Mise en ligne sur OVHcloud (production)

*English version: [../en/ovhcloud-deployment.md](../en/ovhcloud-deployment.md)*

Ce guide explique comment passer du site local (Docker, Linux natif ou XAMPP) au site public
**https://oasiscouleurs.com** sur OVHcloud, puis comment l'exploiter. Il couvre trois
variantes :

- **Variante A (recommandée)** : hébergement web OVHcloud, fichiers envoyés avec FileZilla
  (§ 5). C'est la cible du cahier des charges et celle pour laquelle les outils du dépôt ont
  été écrits (`scripts/prepare-ovh.sh`, `config/production/`).
- **Variante B** : VPS ou instance Public Cloud OVHcloud, sans Docker (Apache, PHP-FPM,
  MariaDB installés sur le serveur) (§ 6).
- **Variante C** : VPS ou instance Public Cloud OVHcloud, avec Docker
  (`docker-compose.prod.yml`) (§ 7).

Avant de commencer, lire la [liste de contrôle avant la mise en ligne](../checklist-mise-en-ligne.md).
Guides liés : [installation locale](local-development-setup.md) ·
[déploiement Docker](docker-deployment.md) ·
[sauvegarde et maintenance](../sauvegarde-et-maintenance.md) ·
[guide d'administration](../guide-administration.md).

Les noms de menus de l'espace client OVHcloud sont ceux de sa documentation en
décembre 2026 ; ils peuvent changer légèrement. Les liens vers la documentation officielle
sont donnés à la fin. **Aucune de ces procédures n'a pu être exécutée sur une infrastructure
OVHcloud réelle** pendant leur rédaction : voir le § 9.

## Sommaire

1. [Résumé](#1-résumé)
2. [Choisir l'hébergement OVHcloud](#2-choisir-lhébergement-ovhcloud)
3. [Préparer l'infrastructure OVHcloud](#3-préparer-linfrastructure-ovhcloud)
4. [Du local à la production : ce qui change](#4-du-local-à-la-production--ce-qui-change)
5. [Variante A – Hébergement web OVHcloud avec FileZilla (recommandé)](#5-variante-a--hébergement-web-ovhcloud-avec-filezilla-recommandé)
6. [Variante B – VPS ou Public Cloud sans Docker](#6-variante-b--vps-ou-public-cloud-sans-docker)
7. [Variante C – Docker sur VPS ou Public Cloud](#7-variante-c--docker-sur-vps-ou-public-cloud)
8. [Exploitation et maintenance](#8-exploitation-et-maintenance)
9. [Ce qui n'a pas pu être vérifié, hypothèses](#9-ce-qui-na-pas-pu-être-vérifié-hypothèses)

---

## 1. Résumé

```mermaid
flowchart TD
    local["Site local terminé et testé<br/>Docker, Linux natif ou XAMPP"]
    pkg["scripts/prepare-ovh.sh<br/>deploy/AAAA-MM-JJ_HHMM/<br/>www/ + base-production.sql.gz"]
    choice{"Hébergement OVHcloud"}
    a["Variante A : hébergement web<br/>FileZilla SFTP + import de la base<br/>(recommandé)"]
    b["Variante B : VPS / Public Cloud<br/>Apache + PHP-FPM + MariaDB<br/>rsync + import de la base"]
    c["Variante C : VPS / Public Cloud<br/>docker-compose.prod.yml<br/>image construite + import"]
    prod["https://oasiscouleurs.com"]
    local --> pkg --> choice
    choice --> a --> prod
    choice --> b --> prod
    choice --> c --> prod
```

| | A – Hébergement web | B – VPS sans Docker | C – VPS avec Docker |
|---|---|---|---|
| Qui administre le serveur | OVHcloud | vous | vous |
| Outils du dépôt utilisés | `prepare-ovh.sh`, `config/production/*` | `prepare-ovh.sh`, `wp-config-ovh.php`, `htaccess-ovh` | `Dockerfile`, `docker-compose.prod.yml`, `config/production/docker/*`, `backup-docker-prod.sh`, `prepare-ovh.sh` (migration) |
| Compétences nécessaires | espace client, FileZilla | administration Linux | administration Linux + Docker |
| Recommandé pour Oasis Couleurs | **oui** | si besoins particuliers | si l'équipe utilise déjà Docker en production |

---

## 2. Choisir l'hébergement OVHcloud

### 2.1 Besoins techniques du projet

D'après le dépôt :

- WordPress 6.8 ou plus, PHP **8.1 minimum** (8.4 utilisé partout), extensions PHP standard
  (dont `fileinfo` et `mbstring`), MySQL / MariaDB, Apache avec `mod_rewrite` (permaliens,
  règles `.htaccess`).
- Aucun service supplémentaire : pas de Node.js, pas de Composer en production, pas de Redis,
  pas de file d'attente, pas de tâche longue. Les tâches planifiées sont celles de WP-Cron
  (UpdraftPlus, nettoyages).
- Un dossier privé, si possible hors de la racine web, pour les pièces jointes des devis
  (`PCC_PRIVATE_DIR`).
- Envoi d'e-mails (notifications de devis) via SMTP authentifié.
- Trafic attendu : site vitrine d'une entreprise locale, trois langues ; pas de boutique en
  ligne, pas de compte client.

### 2.2 Comparaison des offres

| Critère | Hébergement web (Perso, Pro, Performance) | VPS | Public Cloud (instances) | Docker sur VPS / Public Cloud |
|---|---|---|---|---|
| Dépendances du projet | toutes disponibles (PHP 8.4 via `.ovhconfig`, MySQL/MariaDB, Apache + `.htaccess`) | toutes, à installer | toutes, à installer | toutes, dans les images |
| Configuration serveur | limitée à `.ovhconfig`, `.htaccess` et l'espace client ; pas d'accès root | complète (root) | complète (root) | complète (root) |
| Docker | **non disponible** | oui | oui | oui |
| Base de données | incluse (MySQL / MariaDB OVHcloud), sauvegardes automatiques | à installer et sauvegarder soi-même | à installer, ou base gérée (*Managed Databases*) en option | conteneur MariaDB, sauvegardes à organiser |
| Performances | ressources partagées ; suffisantes pour un site vitrine | ressources dédiées (vCPU, RAM) | ressources dédiées, facturation à l'heure ou au mois | idem VPS ; léger surcoût mémoire |
| Évolutivité | changer d'offre | changer de gamme de VPS (redimensionnement) | la plus souple (changer de gabarit, ajouter des instances, répartiteur de charge) | idem, et portabilité des images |
| Sécurité | système, PHP et pare-feu gérés par OVHcloud | à votre charge : mises à jour, SSH, pare-feu | à votre charge (+ groupes de sécurité réseau) | à votre charge + mises à jour des images |
| HTTPS | Let's Encrypt gratuit, en un clic | Certbot | Certbot | Caddy (automatique) |
| E-mail | MX Plan inclus | à prévoir (MX Plan, ou autre) | à prévoir | à prévoir |
| Complexité d'exploitation | **faible** | moyenne à élevée | élevée | élevée |
| Maintenance | mises à jour WordPress uniquement | WordPress + système + PHP + MariaDB + Apache | idem VPS | WordPress + système + Docker + images |

**Limites de l'hébergement web par rapport à un VPS** (à connaître avant de choisir) :

- pas de Docker, pas d'accès root, pas de modules Apache ou PHP personnalisés ;
- accès **SSH uniquement sur les offres Pro et supérieures** (la variante A n'en a pas besoin) ;
- tâches planifiées (*Cron*) au plus **une fois par heure**, sur un script de l'hébergement
  (pas d'URL) ;
- envoi d'e-mails limité (environ 200 par heure et par adresse MX Plan) ;
- ressources partagées avec d'autres clients ;
- réglages PHP : ceux autorisés par OVHcloud (vérifier les limites d'envoi de fichiers dans
  *Outils > Santé du site*, § 5.9.5).

### 2.3 Recommandation

**Hébergement web OVHcloud, offre Pro** (ou Perso si le budget l'impose), **variante A**.

1. Toutes les dépendances du projet y sont disponibles ; rien n'exige Docker ni root.
2. OVHcloud maintient le système, PHP, le serveur web et la base, et fournit des sauvegardes
   automatiques des fichiers (J-1 à 2 semaines) et de la base : c'est le meilleur niveau de
   sécurité pour une entreprise sans administrateur système.
3. Certificat Let's Encrypt et adresse e-mail MX Plan inclus.
4. Tout l'outillage du dépôt a été conçu pour cette cible : `scripts/prepare-ovh.sh`,
   `.ovhconfig`, `.htaccess` et `wp-config.php` de production, procédure FileZilla.
5. L'offre Pro ajoute SSH, donc WP-CLI (`wp search-replace`, mises à jour en ligne de commande)
   et SFTP avec plusieurs utilisateurs ; utile mais pas indispensable.

Passer à un **VPS (variante B ou C)** si l'un de ces besoins apparaît : configuration serveur
particulière, plusieurs sites ou une préproduction sur le même serveur, trafic nettement plus
élevé, ou équipe qui maîtrise déjà Linux / Docker. Choisir **Public Cloud** seulement pour une
architecture évolutive (plusieurs instances, base gérée, répartiteur de charge) : c'est
disproportionné pour ce site aujourd'hui.

Entre B et C, **C (Docker)** est préférable si l'équipe utilise Docker : même image en local et
en production, configuration versionnée, mise à jour et retour arrière par étiquette d'image.
**B** reste plus simple à diagnostiquer pour un administrateur Linux sans Docker.

---

## 3. Préparer l'infrastructure OVHcloud

### 3.1 Services OVHcloud nécessaires

| Service | Variante A | Variantes B et C |
|---|---|---|
| Nom de domaine `oasiscouleurs.com` (OVHcloud ou autre registraire) | oui | oui |
| Hébergement web (Perso / Pro) | oui | non |
| VPS ou instance Public Cloud | non | oui |
| Base de données | incluse dans l'hébergement | MariaDB sur le serveur (ou *Managed Databases* en Public Cloud) |
| Adresse e-mail sur le domaine (MX Plan inclus avec l'hébergement, ou offre e-mail séparée) | oui | oui (à commander si pas d'hébergement web) |
| Sauvegarde du serveur (option *Automated Backup* / *Snapshot* du VPS) | non (incluse) | recommandé |

### 3.2 Serveur (variantes B et C)

- **Système** : Debian 13 (recommandé : fournit PHP 8.4 et MariaDB 11.8, comme le local) ou
  Ubuntu LTS récent. Image choisie à la commande du VPS ou de l'instance.
- **Taille** : l'entrée de gamme suffit pour ce site ; prévoir au moins **2 Go de RAM** (4 Go
  confortable avec Docker) et **20 Go de disque** plus la place des médias et des sauvegardes
  locales.
- **Accès SSH** : par **clé** (ajoutée à la commande ou dans l'espace client), puis mot de
  passe désactivé (§ 6.3). L'utilisateur initial est indiqué dans l'e-mail d'installation
  d'OVHcloud (pour une image Debian, souvent `debian`).

### 3.3 Domaine et DNS

| Enregistrement | A – Hébergement web | B / C – VPS |
|---|---|---|
| `A` de `oasiscouleurs.com` | IP de l'hébergement (*Informations générales*) | IPv4 du VPS |
| `A` de `www.oasiscouleurs.com` | idem (ou `CNAME` vers `oasiscouleurs.com`) | idem |
| `AAAA` (IPv6) | IPv6 de l'hébergement si fournie | IPv6 du VPS, **ou aucun** si le serveur web n'écoute pas en IPv6 |
| `MX`, `SPF`, `DKIM`, `DMARC` | ceux proposés par OVHcloud pour l'offre e-mail | idem (l'e-mail ne dépend pas du serveur web) |

Zone DNS : *Web Cloud > Noms de domaine > oasiscouleurs.com > Zone DNS*. Une modification peut
prendre jusqu'à 24 h. Vérifier : `dig +short oasiscouleurs.com A` ou https://www.whatsmydns.net/.

### 3.4 Certificats SSL/TLS

- A : Let's Encrypt de l'hébergement (§ 5.4.3), renouvelé par OVHcloud.
- B : Certbot avec Apache (§ 6.9), renouvelé par un minuteur systemd.
- C : Caddy obtient et renouvelle les certificats seul (§ 7).

Dans tous les cas, les DNS doivent **d'abord** pointer vers le serveur.

### 3.5 Pare-feu et réseau

- A : géré par OVHcloud ; rien à faire (le `.htaccess` du projet bloque les fichiers sensibles).
- B / C : pare-feu du système (UFW) n'ouvrant que **SSH, 80 et 443**, et, en option, le
  **Edge Network Firewall** d'OVHcloud (*Bare Metal Cloud > Réseau > Adresses IP > Edge
  Firewall*) qui filtre avant le serveur : IPv4 uniquement, 20 règles au plus, terminer par
  une règle de refus, le QUIC (HTTP/3) y est bloqué. En Public Cloud : groupes de sécurité.

### 3.6 Stockage

| Donnée | Taille aujourd'hui | Croissance |
|---|---|---|
| WordPress + extensions + traductions | environ 100 à 150 Mo | faible |
| Médias (`uploads`) | selon les photos ajoutées | moyenne (images optimisées en WebP conseillées) |
| Pièces jointes des devis (`pcc-private`) | 0 | **continue** : les demandes ne sont jamais supprimées automatiquement (choix du projet) ; jusqu'à 5 × 10 Mo par demande |
| Base de données | quelques Mo | faible |
| Sauvegardes locales (UpdraftPlus, `backups/`) | — | à purger (rotation) |

Surveiller l'espace (espace client pour A ; `df -h` et `docker system df` pour B / C).

### 3.7 Stratégie de sauvegarde

Règle **3-2-1** : au moins 3 copies, sur 2 supports, dont 1 hors du serveur.

| Niveau | A | B | C |
|---|---|---|---|
| Automatique OVHcloud | fichiers (J-1 à 2 semaines) + base | option *Automated Backup* ou *Snapshot* du VPS | idem B |
| Applicatif, hors serveur | UpdraftPlus vers un stockage distant | UpdraftPlus et/ou export SQL + archive de fichiers (§ 6.13) | `scripts/backup-docker-prod.sh` + copie hors serveur (§ 7.10), UpdraftPlus en complément |
| Manuel | copie mensuelle (FileZilla + export) | idem | idem |

Détails : § 8.1 et [sauvegarde et maintenance](../sauvegarde-et-maintenance.md).

---

## 4. Du local à la production : ce qui change

| Point | Local | Production | Comment c'est géré |
|---|---|---|---|
| Adresse du site | `http://localhost:8080` (ou `http://oasis.test`) | `https://oasiscouleurs.com` | `wp search-replace` dans `prepare-ovh.sh` (copie temporaire de la base), ou Better Search Replace / WP-CLI après import (§ 5.8.4) |
| Données sérialisées (réglages, widgets, Polylang) | contiennent l'adresse locale avec sa longueur | doivent contenir la nouvelle adresse **et** la bonne longueur | **ne jamais** modifier un `.sql` avec un éditeur de texte : toujours `wp search-replace` (ou Better Search Replace / UpdraftPlus), qui recalcule les longueurs |
| Adresses échappées dans les blocs (`http:\/\/localhost:8080`) | présentes | à remplacer aussi | seconde passe de `prepare-ovh.sh` |
| Adresses par langue | `/en/`, `/ar/` sous l'adresse locale | idem sous le domaine | un seul remplacement suffit (la langue est dans le chemin) |
| Médias | `wp-content/uploads/` | même chemin | copiés avec les fichiers (A, B) ou dans le volume (C) |
| Pièces jointes des devis | `wp-content/uploads/pcc-private/` (données de test) | hors de la racine web (`PCC_PRIVATE_DIR`) | jamais copiées (supprimées par `prepare-ovh.sh`) |
| `wp-config.php` | généré par Docker ou l'installation locale | modèle `config/production/wp-config-ovh.php` (A, B) ou variables `.env.production` (C) | nouvelles clés secrètes, `WP_ENVIRONMENT_TYPE=production`, `WP_DEBUG` à `false` |
| Version de PHP | 8.4 (Docker) | 8.4 (`.ovhconfig`, paquet Debian ou image) | identique |
| Interclassement de la base | `utf8mb4_uca1400_ai_ci` (MariaDB 11) | peut être inconnu de MySQL / anciennes MariaDB | remplacé par `utf8mb4_unicode_520_ci` dans l'export |
| E-mails | Mailpit | FluentSMTP + SMTP OVHcloud | extension installée en production (§ 5.9.4) |
| Indexation | désactivée | activée **en dernier** | *Réglages > Lecture* |
| Extension Mailpit (`mu-plugins`) | présente | absente | retirée par `prepare-ovh.sh` |

Après la première mise en ligne, **la base de production devient la référence** : ne plus
jamais réimporter la base locale par-dessus (§ 5.10.3).

---

## 5. Variante A – Hébergement web OVHcloud avec FileZilla (recommandé)

Fichiers envoyés avec FileZilla Client, base importée par la console OVHcloud ou phpMyAdmin.
Cette procédure suit les 7 étapes du cahier des charges (§ 15).

```
 ORDINATEUR (local)                          OVHcloud (hébergement web)
 ┌──────────────────────────┐   FileZilla    ┌──────────────────────────────┐
 │ deploy/…/www/            │ ─── SFTP ────▶ │ www/  (fichiers WordPress)   │
 │ deploy/…/.ovhconfig      │ ─── SFTP ────▶ │ .ovhconfig  (version PHP)    │
 │                          │                │ pcc-private/ (pièces jointes)│
 │ base-production.sql.gz   │ ─ import ────▶ │ base MySQL / MariaDB         │
 └──────────────────────────┘  console ou    └──────────────────────────────┘
                                phpMyAdmin
```

> **À retenir :** FileZilla transfère les **fichiers**. Il ne transfère **pas** la base de
> données (textes, pages, réglages, traductions, demandes). La base s'exporte et s'importe
> séparément (§ 5.8).

### 5.1 Ce qu'il faut avant de commencer

| Élément | Où le trouver |
|---|---|
| Accès à l'espace client OVHcloud | https://www.ovhcloud.com/fr/ → Espace client |
| Un hébergement web OVHcloud actif (offre Perso, Pro ou supérieure) | Web Cloud > Hébergements web |
| Le domaine `oasiscouleurs.com` (chez OVHcloud ou ailleurs) | Web Cloud > Noms de domaine |
| Une adresse e-mail sur le domaine, pour l'envoi des notifications (ex. `contact@oasiscouleurs.com`) | Web Cloud > E-mails (MX Plan inclus avec l'hébergement) |
| FileZilla **Client** (gratuit, GPL) | https://filezilla-project.org/ — prendre le *Client*, pas le *Server* |
| Le site local terminé et testé | [installation locale](local-development-setup.md) |

**Quelle offre ?** Toutes les offres conviennent. Les offres **Pro** et supérieures donnent
en plus un accès **SSH**, utile mais pas indispensable : tout ce guide se fait sans SSH.

---

### 5.2 Étape 1 – Préparer le site en local

1. Le site local fonctionne : `docker compose up -d` puis http://localhost:8080
   (ou XAMPP). Tests du dépôt au vert :
   ```bash
   php tests/unit.php && php tests/content.php
   ```
2. Faire la recette locale décrite dans [extension et thème, § 6](../plugin-and-theme.md#6-tests)
   et [contenus et SEO, § 6](../content-and-seo.md#6-vérifier).
3. **Nettoyer ce qui ne doit pas partir en ligne** :
   - *Oasis Couleurs > Demandes* : mettre à la corbeille puis supprimer définitivement les
     demandes de test (elles contiennent des données fictives et des fichiers de test) ;
   - *Oasis Couleurs > Contenus de démo* : masquer ou supprimer la démonstration si les
     vrais contenus sont prêts (voir la [liste de contrôle](../checklist-mise-en-ligne.md)) ;
   - *Utilisateurs* : supprimer les comptes de test.
4. **Sauvegarde complète du local** : le script du § 5.3 en fait une automatiquement
   (`base-locale-sauvegarde.sql`). Sous XAMPP : exporter la base dans phpMyAdmin et copier
   le dossier `htdocs/oasis-couleurs` ailleurs.

---

### 5.3 Préparer le paquet de mise en ligne

#### 5.3.1 Avec Docker (recommandé) : une commande

```bash
./scripts/prepare-ovh.sh                 # adresse finale par défaut : https://oasiscouleurs.com
./scripts/prepare-ovh.sh https://preprod.oasiscouleurs.com   # pour une préproduction
```

Le script crée `deploy/AAAA-MM-JJ_HHMM/` (dossier ignoré par Git) :

| Fichier | Rôle | Destination sur OVHcloud |
|---|---|---|
| `www/` | WordPress complet : cœur en français, GeneratePress, thème enfant, extensions, traductions, médias | contenu du dossier `www/` |
| `.ovhconfig` | version PHP 8.4, PHP-FPM | racine de l'hébergement, à côté de `www/` |
| `wp-config.php` | modèle **à compléter** (§ 5.7) | `www/wp-config.php` |
| `base-production.sql.gz` | base de données, adresses déjà remplacées | import (§ 5.8) |
| `base-locale-sauvegarde.sql` | sauvegarde de la base locale, inchangée | à garder sur l'ordinateur |

Ce que fait le script, pour information :

- copie les fichiers depuis le conteneur, remet le thème enfant et l'extension du dépôt,
  retire ce qui est propre au local (configuration Docker, extension Mailpit, journaux,
  sauvegardes UpdraftPlus, pièces jointes des demandes de test) ;
- ajoute le `.htaccess` de production (`config/production/htaccess-ovh`) ;
- exporte la base dans une **copie temporaire** et y remplace `http://localhost:8080` par
  `https://oasiscouleurs.com` avec `wp search-replace` (WP-CLI), qui respecte les données
  sérialisées de WordPress. Comme la langue est dans le chemin (`/en/`, `/ar/`), les
  adresses anglaises et arabes sont remplacées en même temps ;
  `http://localhost:8080/en/our-services/` devient `https://oasiscouleurs.com/en/our-services/`.
  Une seconde passe traite la forme échappée `http:\/\/localhost:8080` présente dans
  certains blocs ;
- rend le fichier SQL compatible avec MySQL et les versions de MariaDB d'OVHcloud
  (retire la première ligne « sandbox mode » des exports MariaDB récents et remplace
  l'interclassement `utf8mb4_uca1400_ai_ci` de MariaDB 11, inconnu de MySQL, par
  `utf8mb4_unicode_520_ci`) ;
- la base locale n'est **jamais** modifiée.

#### 5.3.2 Avec XAMPP : à la main

1. **Fichiers** : copier tout le dossier `htdocs/oasis-couleurs/` dans un dossier de travail,
   puis y supprimer `wp-config.php`, `wp-content/debug.log`, `wp-content/updraft/`,
   `wp-content/cache/` et `wp-content/uploads/pcc-private/`. Copier
   `config/production/htaccess-ovh` dans ce dossier sous le nom `.htaccess`
   (remplace celui du local), et préparer `config/production/ovhconfig` sous le nom
   `.ovhconfig` et `config/production/wp-config-ovh.php` sous le nom `wp-config.php`.
2. **Base** : phpMyAdmin local (http://localhost/phpmyadmin) > base `oasis_wp` > **Exporter** >
   méthode *Rapide*, format *SQL* > **Exporter**. Les adresses `http://localhost/oasis-couleurs`
   seront remplacées **après** l'import, sur le serveur (§ 5.8.4).

---

### 5.4 Étape 2 – Configurer OVHcloud

#### 5.4.1 Associer le domaine à l'hébergement

*Web Cloud > Hébergements web > (votre hébergement) > onglet **Multisite***.

- Vérifier que `oasiscouleurs.com` **et** `www.oasiscouleurs.com` sont présents, avec le
  **dossier racine `www`**. Sinon : **Ajouter un domaine ou sous-domaine**, dossier `www`.
- Si le domaine est chez OVHcloud, cocher la configuration automatique de la zone DNS.

#### 5.4.2 Vérifier les DNS

- Domaine chez OVHcloud : *Web Cloud > Noms de domaine > oasiscouleurs.com > Zone DNS* : les
  enregistrements `A` (et `AAAA`) de `oasiscouleurs.com` et `www` doivent pointer vers
  l'adresse IP de l'hébergement (onglet *Informations générales* de l'hébergement).
- Domaine chez un autre registraire : créer ces mêmes enregistrements chez lui.
- Une modification DNS peut prendre **jusqu'à 24 h** (souvent moins). Vérifier avec un outil
  gratuit comme https://www.whatsmydns.net/ (rechercher `oasiscouleurs.com`, type A).
- E-mail : garder (ou ajouter) les enregistrements **MX**, **SPF**, **DKIM** et **DMARC**
  proposés par OVHcloud, pour que les notifications du site ne partent pas en spam.

#### 5.4.3 Activer le certificat SSL (HTTPS)

- Onglet **Multisite** : pour `oasiscouleurs.com` et `www.oasiscouleurs.com`, colonne SSL,
  choisir **Modifier** et cocher SSL (ou bouton **Activer le SSL** selon l'interface).
- Onglet **Informations générales** > *Certificat SSL* : **Commander un certificat** >
  certificat **Let's Encrypt** (gratuit, renouvelé automatiquement), ou **Régénérer** s'il
  existe déjà.
- Le certificat n'est délivré qu'une fois les DNS pointés vers l'hébergement (§ 5.4.2).
- Vérifier que https://oasiscouleurs.com affiche un cadenas avant d'activer la redirection
  HTTPS du § 5.9.1.

#### 5.4.4 Créer (ou choisir) la base de données

*Onglet **Bases de données*** :

- **Créer une base de données** : type **MySQL** (ou MariaDB si proposé), version la plus
  récente proposée. Choisir un mot de passe fort (gestionnaire de mots de passe).
- Noter, dans un endroit sûr (jamais dans Git, jamais par e-mail) :
  **nom de la base**, **utilisateur**, **mot de passe**, **serveur** (colonne « Serveur » ou
  « Adresse », de la forme `xxxxxx.mysql.db`).
- Si une base existe déjà et contient un autre site : en créer une autre plutôt que de
  mélanger les tables.

#### 5.4.5 Récupérer les identifiants SFTP

*Onglet **FTP-SSH*** :

- noter le **serveur FTP** (`ftp.clusterXXX.hosting.ovh.net`), l'**identifiant** et le
  **chemin du répertoire home** (utile au § 5.7.3) ;
- colonne **SFTP** de l'utilisateur : si « Désactivé », bouton **⋮ > Modifier** > *Protocoles
  de connexion* : **FTP et SFTP** (ou **FTP, SFTP et SSH** sur les offres Pro et plus) >
  **Valider**. SFTP est gratuit sur toutes les offres ;
- mot de passe oublié : **⋮ > Modifier le mot de passe**.

#### 5.4.6 Version de PHP

Le fichier `.ovhconfig` du paquet règle **PHP 8.4** (moteur PHP-FPM, image `stable64`).
Il est envoyé au § 5.6. Pour vérifier ensuite : onglet *Informations générales*, ligne
« Version PHP globale », ou dans WordPress *Outils > Santé du site > Informations > Serveur*.

#### 5.4.7 Adresse e-mail d'envoi

*Web Cloud > E-mails > oasiscouleurs.com* : créer (si besoin) l'adresse qui enverra les
notifications du site, par exemple `contact@oasiscouleurs.com`, avec un mot de passe fort.
Ce sera l'expéditeur des notifications de devis (§ 5.9.4).

---

### 5.5 Étape 3 – Connexion FileZilla

Dans FileZilla : **Fichier > Gestionnaire de sites > Nouveau site** (nom : *Oasis Couleurs –
OVHcloud*).

| Champ | Valeur |
|---|---|
| Protocole | **SFTP – SSH File Transfer Protocol** |
| Hôte | `ftp.clusterXXX.hosting.ovh.net` (onglet FTP-SSH, § 5.4.5) |
| Port | **22** (hébergement *Cloud Web* : le port indiqué dans l'onglet FTP-SSH) |
| Type d'authentification | Normale |
| Identifiant | l'identifiant FTP (§ 5.4.5) |
| Mot de passe | le mot de passe FTP |

Puis **Connexion**. À la première connexion, FileZilla affiche l'empreinte du serveur :
cocher *Toujours faire confiance à cet hôte* et valider.

- Si SFTP refuse la connexion, vérifier qu'il est bien activé (§ 5.4.5) et attendre quelques
  minutes. **Éviter le FTP simple (port 21, non chiffré)** : il transmet le mot de passe en
  clair.
- Ne pas laisser FileZilla mémoriser le mot de passe sur un ordinateur partagé
  (*Type d'authentification : Demander le mot de passe*).
- Réglage conseillé : *Édition > Paramètres > Transferts* : 2 transferts simultanés au
  maximum (évite les déconnexions sur hébergement mutualisé).

---

### 5.6 Étape 4 – Transférer les fichiers

À gauche (*Site local*) : le dossier `deploy/AAAA-MM-JJ_HHMM/`. À droite (*Site distant*) :
la racine de l'hébergement, qui contient le dossier **`www`**.

1. **Afficher les fichiers cachés** : menu *Serveur > Forcer l'affichage des fichiers cachés*
   (sinon `.htaccess` et `.ovhconfig` sont invisibles).
2. **Vider `www/`** s'il contient la page d'attente d'OVHcloud (`index.html`, ou un ancien
   site). Ancien site à conserver : le télécharger d'abord sur l'ordinateur (glisser `www/`
   vers la gauche).
3. Envoyer **`.ovhconfig`** à la **racine** (à côté de `www`, pas dedans).
4. Ouvrir `www/` à gauche **et** à droite, sélectionner **tout le contenu** de `www/` à gauche
   (Ctrl+A) et le glisser à droite. Compter 10 à 40 minutes selon la connexion et le nombre
   d'images.
5. Compléter `wp-config.php` (§ 5.7), puis l'envoyer dans `www/`.
6. **Vérifier le chemin d'installation** : à droite, `www/` doit contenir directement
   `wp-admin/`, `wp-content/`, `wp-includes/`, `index.php`, `wp-config.php`, `.htaccess`.
   Pas de dossier intermédiaire (`www/www/` ou `www/oasis-couleurs/`), sinon le site
   s'afficherait à une mauvaise adresse.
7. **Contrôler les échecs** : onglet *Transferts échoués* en bas de FileZilla. S'il n'est pas
   vide : clic droit > *Réinitialiser et remettre en file d'attente*, puis *Traiter la file*.
8. **Permissions** (clic droit > *Droits d'accès au fichier…*) : valeurs recommandées par
   OVHcloud : dossiers **705**, fichiers **604**. FileZilla conserve en général celles-ci ;
   ne corriger qu'en cas d'erreur « 403 Forbidden ». Pour `wp-config.php`, **600** est
   possible (lisible uniquement par l'hébergement).

> Ne jamais envoyer en ligne : le fichier `.env`, `docker-compose.yml`, les fichiers `.sql`,
> le dossier `deploy/` entier ou le dépôt Git. Seul le **contenu** de `deploy/…/www/` va dans
> `www/`.

---

### 5.7 Compléter `wp-config.php`

Ouvrir `deploy/…/wp-config.php` avec un éditeur de texte (VS Code, Notepad++ — pas Word).

#### 5.7.1 Base de données

Remplacer `[nom-de-la-base]`, `[utilisateur-de-la-base]`, `[mot-de-passe-de-la-base]` et
`[serveur].mysql.db` par les valeurs notées au § 5.4.4. **Garder `$table_prefix = 'oc_';`** :
c'est le préfixe de la base exportée.

#### 5.7.2 Clés secrètes

Ouvrir https://api.wordpress.org/secret-key/1.1/salt/ : la page affiche 8 lignes neuves.
Les copier à la place des 8 lignes `define( '…_KEY', '[à générer]' );` / `…_SALT`.

#### 5.7.3 Pièces jointes des devis hors de `www` (recommandé)

Les fichiers envoyés avec les demandes de devis sont déjà protégés dans
`wp-content/uploads/pcc-private/`. Il est plus sûr de les ranger **hors du dossier public**
`www` :

1. Dans FileZilla, à la racine (à côté de `www`) : clic droit > *Créer un dossier* :
   `pcc-private`.
2. Chemin complet : **chemin du répertoire home** (onglet FTP-SSH, § 5.4.5) + `/pcc-private`,
   par exemple `/home/oasisxx/pcc-private`. On le retrouve aussi après installation dans
   *Outils > Santé du site > Informations > Répertoires et tailles* (emplacement de
   WordPress = `…/www` ; remplacer `www` par `pcc-private`).
3. Dans `wp-config.php`, retirer les `//` devant la ligne `define( 'PCC_PRIVATE_DIR', … );`
   et y mettre ce chemin.

À faire **avant** de recevoir les premières demandes réelles (sinon les fichiers déjà reçus
restent à l'ancien emplacement et doivent être déplacés à la main).

#### 5.7.4 E-mail (SMTP)

Remplacer `[adresse-e-mail-ovh-complete]` et `[mot-de-passe-de-cette-adresse]` par l'adresse
créée au § 5.4.7 et son mot de passe. FluentSMTP les lira directement dans ce fichier (§ 5.9.4) :
le mot de passe n'est ainsi jamais stocké dans la base.

Enregistrer, envoyer le fichier dans `www/` (§ 5.6, point 5), puis **le supprimer du dossier
`deploy/`** ou ranger ce dossier en lieu sûr : il contient des mots de passe.

---

### 5.8 Étape 5 – Migrer la base de données

FileZilla **ne migre pas** la base. Elle s'importe séparément.

#### 5.8.1 Importer le fichier

**Méthode A – console OVHcloud (la plus simple)** : *Hébergements web > onglet Bases de
données > ⋮ (ligne de la base) > **Importer un fichier*** > envoyer
`base-production.sql.gz` (formats acceptés : SQL, TXT, GZ). Cocher **Vider la base de données
avant l'import** si la base n'est pas neuve. Un e-mail confirme la fin de l'import.

**Méthode B – phpMyAdmin** : même menu **⋮ > Accéder à phpMyAdmin**, se connecter avec
l'utilisateur et le mot de passe de la base, choisir la base à gauche, onglet **Importer**,
choisir le fichier, **Importer**. Si le fichier dépasse la limite affichée par phpMyAdmin,
utiliser la méthode A.

#### 5.8.2 Vérifier la connexion

Ouvrir https://oasiscouleurs.com (ou `http://` si le certificat n'est pas encore actif) :

| Ce qui s'affiche | Cause probable |
|---|---|
| La page d'accueil Oasis Couleurs | ✔ |
| « Erreur lors de la connexion à la base de données » | valeur erronée dans `wp-config.php` (§ 5.7.1) : serveur, nom, utilisateur ou mot de passe |
| L'écran d'installation de WordPress | mauvais `$table_prefix` (doit être `oc_`) ou import incomplet |
| Page OVHcloud « Site en construction » | `index.html` d'OVHcloud resté dans `www/` (le supprimer) |
| Erreur 500 | voir § 5.11 |

#### 5.8.3 Vérifier les adresses

Se connecter à https://oasiscouleurs.com/wp-admin avec le compte administrateur du local,
puis :

- *Réglages > Général* : **Adresse web de WordPress** et **Adresse web du site** =
  `https://oasiscouleurs.com` ;
- ouvrir `/`, `/en/` et `/ar/`, cliquer quelques liens de menu et le sélecteur de langue :
  aucune adresse ne doit renvoyer vers `localhost` ;
- afficher le code source d'une page (Ctrl+U) et rechercher `localhost` : aucun résultat.

#### 5.8.4 Remplacer les adresses sur le serveur (XAMPP, ou s'il reste `localhost`)

Méthode compatible avec les données sérialisées de WordPress, sans SSH :

1. *Extensions > Ajouter* : **Better Search Replace** (gratuit, open source) > Installer >
   Activer.
2. *Outils > Better Search Replace* :
   - Rechercher : `http://localhost/oasis-couleurs` (XAMPP) ou `http://localhost:8080` (Docker) ;
   - Remplacer par : `https://oasiscouleurs.com` ;
   - sélectionner **toutes les tables** (Ctrl+A dans la liste) ;
   - laisser **« Exécuter en tant que test »** coché > **Lancer** : le nombre de
     modifications prévues s'affiche ;
   - décocher le test > **Lancer** pour de bon.
3. Recommencer avec la forme échappée : `http:\/\/localhost\/oasis-couleurs` (ou
   `http:\/\/localhost:8080`) → `https:\/\/oasiscouleurs.com`.
4. Refaire le § 5.8.3, puis **désactiver et supprimer** Better Search Replace.

Une seule adresse de base est à remplacer : `/en/` et `/ar/` suivent automatiquement.
**Ne pas** faire de rechercher-remplacer directement dans le fichier `.sql` avec un éditeur
de texte : cela casse les données sérialisées (réglages, widgets, Polylang).

*Avec SSH (offres Pro et plus) :* `wp search-replace 'http://localhost:8080' 'https://oasiscouleurs.com' --all-tables-with-prefix --precise --dry-run`
puis la même commande sans `--dry-run`, si WP-CLI est disponible sur l'hébergement.

*Autre méthode possible :* UpdraftPlus (gratuit) sait aussi migrer : sauvegarde complète en
local, installation d'un WordPress vierge avec UpdraftPlus sur OVHcloud, envoi des fichiers de
sauvegarde dans `wp-content/updraft/` avec FileZilla, puis *Réglages > UpdraftPlus >
Restaurer* : il remplace les adresses lui-même. La méthode décrite dans ce guide reste la
référence parce qu'elle est entièrement contrôlée.

---

### 5.9 Étape 6 – Mise en service

#### 5.9.1 HTTPS

1. Vérifier que https://oasiscouleurs.com s'ouvre avec le cadenas (§ 5.4.3).
2. Dans FileZilla, modifier `www/.htaccess` (clic droit > *Afficher/Éditer*) : retirer les
   `# ` au début des 6 lignes du bloc « 1. Tout en HTTPS, sans www » (de `<IfModule…` à
   `</IfModule>`). Enregistrer, FileZilla propose de renvoyer le fichier : **Oui**.
3. Tester : `http://oasiscouleurs.com`, `http://www.oasiscouleurs.com` et
   `https://www.oasiscouleurs.com/en/` doivent arriver sur `https://oasiscouleurs.com/…`.

Si le site devient inaccessible (« trop de redirections »), remettre les `#` et vérifier le
certificat.

#### 5.9.2 Permaliens

*Réglages > Permaliens* : vérifier « Titre de la publication » et cliquer **Enregistrer**
(même sans rien changer : cela régénère les règles). Puis ouvrir une page arabe, par exemple
https://oasiscouleurs.com/ar/ et une page de service : pas d'erreur 404.

#### 5.9.3 Réglages de production

- *Réglages > Lecture* : **décocher** « Demander aux moteurs de recherche de ne pas indexer
  ce site » (le local l'avait coché). **À faire en dernier**, quand la
  [liste de contrôle](../checklist-mise-en-ligne.md) est complète.
- *Réglages > Général* : e-mail d'administration = une adresse réelle et consultée.
- *Oasis Couleurs > Réglages* : e-mail de notification des demandes, coordonnées.

#### 5.9.4 Notifications e-mail (FluentSMTP)

Sans réglage SMTP, les e-mails partent par la fonction mail de l'hébergement et finissent
souvent en spam. Extension retenue : **FluentSMTP** (gratuite, open source, sans version
payante).

1. *Extensions > Ajouter* : **FluentSMTP** > Installer > Activer.
2. *Réglages > FluentSMTP* > **Other SMTP** (*SMTP générique*) :

   | Champ | Valeur |
   |---|---|
   | From Email (expéditeur) | l'adresse du § 5.4.7, cocher *Force From Email* |
   | From Name | `Oasis Couleurs` |
   | SMTP Host | `smtp.mail.ovh.net` (`smtp.mail.ovh.ca` pour un compte OVHcloud Canada) |
   | SMTP Port | **465** |
   | Encryption | **SSL** |
   | Use Auto TLS | activé |
   | Authentication | Yes |
   | Access Keys Storage | **Access Keys in Config File** (identifiants lus dans `wp-config.php`, § 5.7.4) |

   (Si le port 465 est refusé : 587 avec *TLS* / STARTTLS.)
3. **Save Connection Settings**, puis onglet **Email Test** : envoyer un test à une adresse
   externe (Gmail, etc.). Vérifier qu'il arrive en boîte de réception, pas en spam.
4. Limites d'OVHcloud : environ 200 e-mails par heure et par adresse MX Plan. Largement
   suffisant pour des notifications de devis ; ne pas utiliser cette adresse pour une
   newsletter.

#### 5.9.5 Tests fonctionnels

| Test | Attendu |
|---|---|
| Formulaire de devis (FR) avec un PDF et une image | message de confirmation ; demande visible dans *Oasis Couleurs > Demandes* ; e-mail reçu ; fichiers téléchargeables depuis la fiche |
| Même test en anglais (`/en/…`) et en arabe (`/ar/…`) | messages dans la bonne langue |
| Formulaire de contact | même chose |
| Fichier `.php` renommé en `.jpg` | refusé |
| Ouvrir `https://oasiscouleurs.com/wp-content/uploads/pcc-private/` | « 403 Forbidden » (ou 404 si `PCC_PRIVATE_DIR` est hors de `www`) |
| Fichier de 9 Mo, puis plusieurs fichiers | acceptés. En cas d'échec : *Outils > Santé du site > Informations > Serveur* : « Taille maximale de téléversement » et « Taille maximale des données POST » doivent dépasser la limite réglée dans *Oasis Couleurs > Réglages* (10 Mo par défaut, 5 fichiers) ; sinon baisser la limite du formulaire |
| Accueil, services, produits, réalisations (filtres), à propos, contact | en FR, EN et AR |
| Arabe | texte de droite à gauche, menu et pied de page inversés, police arabe |
| Sélecteur de langue | mène à la même page dans l'autre langue |
| `https://oasiscouleurs.com/sitemap.xml` et `/robots.txt` | s'affichent, adresses en `https://oasiscouleurs.com` |
| Connexion de chaque compte administrateur et éditeur | fonctionne ; mots de passe forts |

Ensuite, supprimer les demandes de test créées pendant ces essais.

#### 5.9.6 Sauvegardes

Avant l'ouverture au public : configurer UpdraftPlus et faire une **première sauvegarde
complète** ([sauvegarde et maintenance](../sauvegarde-et-maintenance.md), § 2).

---

### 5.10 Étape 7 – Contrôle final et retour arrière

#### 5.10.1 Contrôle final

- Ordinateur : Chrome ou Firefox, et Safari ou Edge.
- Mobile : un téléphone Android et un iPhone si possible, en FR et en AR.
- Outils gratuits : https://pagespeed.web.dev/ (performance, sur l'accueil et une page de
  service) ; https://validator.w3.org/ (balisage) ; https://www.ssllabs.com/ssltest/
  (certificat, note A attendue).
- Facultatif mais conseillé : déclarer le site dans **Google Search Console** et **Bing
  Webmaster Tools** (gratuits) et y envoyer `https://oasiscouleurs.com/sitemap.xml`.

#### 5.10.2 Procédure de retour arrière

À garder à portée de main le jour de la mise en ligne.

| Situation | Que faire |
|---|---|
| Le site ne marche pas après la **première** mise en ligne | rien n'est perdu : le local et `base-locale-sauvegarde.sql` sont intacts. Corriger (§ 5.11) puis recommencer les § 5.6 à 5.8. Pour remettre la page d'attente : vider `www/` |
| Une **mise à jour** ou un **nouvel envoi de fichiers** casse un site déjà en ligne | restaurer la sauvegarde UpdraftPlus de la veille, ou l'espace de stockage d'OVHcloud (J-1, J-2, J-3, 1 ou 2 semaines) : [sauvegarde et maintenance, § 4](../sauvegarde-et-maintenance.md#4-restaurer) |
| Une **erreur dans la base** (import raté, mauvais remplacement) | *Bases de données > ⋮ > Restaurer une sauvegarde* (sauvegardes automatiques d'OVHcloud) ou réimport du dernier export |

Règle d'or : **toujours une sauvegarde complète juste avant** une mise en ligne, une
mise à jour importante ou un nouvel envoi de fichiers.

#### 5.10.3 Mises en ligne suivantes

Une fois le site public, **la base de production devient la référence** : on ne réimporte
plus jamais la base locale par-dessus (on écraserait les demandes reçues et les
modifications faites en ligne). Pour une évolution du thème ou de l'extension :

1. faire la modification en local, la tester, la committer dans Git ;
2. sauvegarde UpdraftPlus en production ;
3. avec FileZilla, envoyer **uniquement** le dossier modifié
   (`wp-content/themes/oasis-couleurs/` ou `wp-content/plugins/printing-company-core/`)
   en remplaçant les fichiers existants ;
4. vérifier le site, sinon restaurer.

Pour travailler en local sur des données récentes : restaurer en local une sauvegarde
UpdraftPlus de la production (UpdraftPlus remplace les adresses).

---

### 5.11 Problèmes courants pendant la mise en ligne

| Symptôme | Solution |
|---|---|
| FileZilla : « Connection refused » / « Could not connect to server » | SFTP non activé (§ 5.4.5), mauvais hôte, port erroné ; attendre 5 min après un changement de mot de passe |
| FileZilla : « Authentication failed » | identifiant ou mot de passe FTP faux ; le réinitialiser dans l'onglet FTP-SSH |
| Erreur 500 | `.htaccess` mal modifié (renvoyer celui du paquet) ; `.ovhconfig` mal placé ou mal écrit ; fichier mal transféré (relancer les transferts échoués) |
| Erreur 403 sur tout le site | permissions : dossiers 705, fichiers 604 ; `www` en 705 |
| Page blanche | activer temporairement `WP_DEBUG_LOG` à `true` dans `wp-config.php`, recharger, lire `wp-content/debug.log`, puis remettre à `false` et supprimer le journal |
| Erreur 404 sur toutes les pages sauf l'accueil | `.htaccess` absent (fichier caché non envoyé) ; *Réglages > Permaliens > Enregistrer* |
| Pages anglaises ou arabes en 404 | *Réglages > Permaliens > Enregistrer* ; *Langues > Réglages > URL* : « La langue est déterminée par le nom du dossier » |
| Mise en page cassée, images manquantes | adresses `localhost` restantes (§ 5.8.4) ; vider le cache du navigateur |
| Import SQL : « #1273 – Unknown collation » | fichier non issu de `prepare-ovh.sh` : refaire l'export avec le script, ou remplacer `utf8mb4_uca1400_ai_ci` par `utf8mb4_unicode_520_ci` **dans le .sql non compressé** (seule modification de texte autorisée dans ce fichier) |
| Import SQL : « ERROR at line 1 » / « sandbox mode » | même cause : refaire l'export avec le script, ou supprimer la toute première ligne `/*M!999999\- enable the sandbox mode */` |
| Les e-mails n'arrivent pas | FluentSMTP > *Email Logs* pour voir l'erreur ; mot de passe de l'adresse ; port 465 SSL ou 587 TLS ; enregistrements SPF/DKIM |
| « Trop de redirections » | redirection HTTPS activée sans certificat valide (§ 5.9.1) |

---

## 6. Variante B – VPS ou Public Cloud sans Docker

Pile installée directement sur le serveur : **Debian 13, Apache 2.4 (mpm_event) + PHP 8.4-FPM,
MariaDB 11.8, Certbot**. Les commandes supposent un utilisateur avec `sudo`. Remplacer
`oasiscouleurs.com` par le domaine réel et chaque valeur entre `[ ]`.

### 6.1 Provisionner le serveur

1. Espace client : *Bare Metal Cloud > VPS > Commander* (ou *Public Cloud > Instances >
   Créer une instance*). Image **Debian 13**. Ajouter votre **clé SSH publique**.
2. Noter l'**adresse IPv4** (et IPv6) et l'utilisateur indiqué dans l'e-mail d'installation.
3. Première connexion : `ssh [utilisateur]@[ip-du-serveur]`.

Résultat attendu : invite de commande du serveur ; `cat /etc/debian_version` affiche `13.x`.

### 6.2 Mettre à jour le système

```bash
sudo apt update && sudo apt full-upgrade -y
sudo apt install -y unattended-upgrades
sudo dpkg-reconfigure -plow unattended-upgrades     # répondre « Oui » : correctifs de sécurité automatiques
sudo timedatectl set-timezone Europe/Paris           # adapter au fuseau de l'entreprise
sudo reboot                                          # si le noyau a été mis à jour
```

### 6.3 Sécuriser SSH

Vérifier d'abord qu'une connexion **par clé** fonctionne (`ssh -i ~/.ssh/[cle] [utilisateur]@[ip]`)
dans un second terminal, puis :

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

Garder le terminal ouvert tant qu'une nouvelle connexion n'a pas été testée. Changer le port SSH
(recommandation d'OVHcloud) est possible : l'autoriser dans le pare-feu **avant** de recharger
SSH.

### 6.4 Pare-feu

```bash
sudo apt install -y ufw
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow OpenSSH          # ou le port SSH choisi : sudo ufw allow [port]/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status verbose
```

En complément : Edge Network Firewall d'OVHcloud (§ 3.5).

### 6.5 PHP 8.4 (FPM) et extensions

```bash
sudo apt install -y php8.4-fpm php8.4-mysql php8.4-curl php8.4-xml php8.4-mbstring \
  php8.4-intl php8.4-gd php8.4-imagick php8.4-zip php8.4-bcmath php8.4-opcache
php -v
php -m | grep -Ei 'mysqli|curl|dom|exif|fileinfo|gd|imagick|intl|mbstring|openssl|xml|zip|sodium|opcache'
```

Réglages de production (mêmes limites qu'en local) :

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
sudo mariadb-secure-installation        # pas de mot de passe root distant, supprimer les comptes anonymes et la base test
sudo mariadb <<'SQL'
CREATE DATABASE oasis_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
CREATE USER 'oasis_wp'@'localhost' IDENTIFIED BY '[mot-de-passe-fort]';
GRANT ALL PRIVILEGES ON oasis_wp.* TO 'oasis_wp'@'localhost';
FLUSH PRIVILEGES;
SQL
sudo ss -ltnp | grep 3306                # doit écouter sur 127.0.0.1 uniquement
```

Le paquet Debian n'écoute que sur `127.0.0.1` : ne pas ouvrir le port 3306. En Public Cloud, une
base gérée (*Managed Databases for MySQL*) est possible : remplacer `DB_HOST` par son adresse et
autoriser l'IP de l'instance.

### 6.7 Apache et hôte virtuel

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

`AllowOverride All` est nécessaire : le `.htaccess` de production du projet
(`config/production/htaccess-ovh`) contient les règles WordPress, la protection des fichiers
sensibles, les en-têtes de sécurité et la redirection HTTPS.

### 6.8 Domaine

Faire pointer `oasiscouleurs.com` et `www.oasiscouleurs.com` vers l'IP du serveur (§ 3.3), puis
vérifier : `dig +short oasiscouleurs.com A` renvoie l'IP du VPS.

### 6.9 HTTPS (Let's Encrypt avec Certbot)

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d oasiscouleurs.com -d www.oasiscouleurs.com \
  --redirect -m [adresse-e-mail-admin] --agree-tos --no-eff-email
sudo certbot renew --dry-run
systemctl list-timers | grep certbot     # renouvellement automatique
```

Certbot crée l'hôte virtuel HTTPS (`oasiscouleurs.com-le-ssl.conf`) et redirige HTTP vers HTTPS.
Résultat attendu : https://oasiscouleurs.com affiche le cadenas (page vide ou erreur 403 tant que
WordPress n'est pas copié).

### 6.10 WP-CLI

```bash
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
php wp-cli.phar --info && chmod +x wp-cli.phar && sudo mv wp-cli.phar /usr/local/bin/wp
```

Toujours lancer WP-CLI avec l'utilisateur du serveur web :
`sudo -u www-data wp --path=/var/www/oasiscouleurs/www …`.

### 6.11 Déployer WordPress

Composer et Node.js ne sont **pas** nécessaires : aucune dépendance à installer, aucune
ressource à compiler.

1. **En local**, préparer le paquet (§ 5.3) :
   ```bash
   ./scripts/prepare-ovh.sh https://oasiscouleurs.com
   ```
2. **Compléter `deploy/…/wp-config.php`** comme au § 5.7, avec ces différences :
   `DB_HOST` = `localhost` ; `DB_NAME` / `DB_USER` / `DB_PASSWORD` du § 6.6 ;
   `PCC_PRIVATE_DIR` décommenté avec `/var/www/oasiscouleurs/pcc-private` ; et ajouter
   `define( 'DISABLE_WP_CRON', true );` (tâches planifiées du système, § 6.12).
   Le fichier `.ovhconfig` ne sert **pas** sur un VPS.
3. **Transférer les fichiers** (SFTP / FileZilla vers le serveur, ou `rsync` via SSH) :
   ```bash
   D=deploy/AAAA-MM-JJ_HHMM
   rsync -avz --chmod=D755,F644 "$D/www/" [utilisateur]@[ip-du-serveur]:/tmp/oasis-www/
   scp "$D/wp-config.php" "$D/base-production.sql.gz" [utilisateur]@[ip-du-serveur]:/tmp/
   ```
4. **Sur le serveur**, installer les fichiers et la base :
   ```bash
   sudo rsync -a /tmp/oasis-www/ /var/www/oasiscouleurs/www/
   sudo mv /tmp/wp-config.php /var/www/oasiscouleurs/www/wp-config.php
   gunzip -c /tmp/base-production.sql.gz | sudo mariadb oasis_wp
   rm -rf /tmp/oasis-www /tmp/base-production.sql.gz
   ```
5. **Permissions** :
   ```bash
   sudo chown -R www-data:www-data /var/www/oasiscouleurs
   sudo find /var/www/oasiscouleurs/www -type d -exec chmod 755 {} +
   sudo find /var/www/oasiscouleurs/www -type f -exec chmod 644 {} +
   sudo chmod 640 /var/www/oasiscouleurs/www/wp-config.php
   sudo chmod 750 /var/www/oasiscouleurs/pcc-private
   ```
   `www-data` propriétaire permet les mises à jour depuis l'administration. Plus strict
   (mises à jour seulement par WP-CLI) : propriétaire `root`, groupe `www-data`, et `www-data`
   propriétaire de `wp-content/uploads`, `wp-content/languages`, `wp-content/upgrade` seulement.
6. **Vérifier et finaliser** :
   ```bash
   W="sudo -u www-data wp --path=/var/www/oasiscouleurs/www"
   $W core is-installed && $W option get home      # https://oasiscouleurs.com
   $W search-replace 'http://localhost:8080' 'https://oasiscouleurs.com' --all-tables-with-prefix --precise --dry-run   # doit annoncer 0 remplacement
   $W rewrite flush
   $W plugin install fluent-smtp --activate
   ```
7. **Redirection `www`** : décommenter le bloc « 1. Tout en HTTPS, sans www » de
   `/var/www/oasiscouleurs/www/.htaccess` (comme au § 5.9.1).
8. Faire la **mise en service** des § 5.9.2 à 5.9.6 (permaliens, réglages de production,
   FluentSMTP, tests fonctionnels, sauvegardes) et le **contrôle final** du § 5.10.

### 6.12 Tâches planifiées (cron)

WP-Cron se déclenche normalement aux visites. Sur un VPS, le confier au système (plus fiable),
avec `DISABLE_WP_CRON` à `true` dans `wp-config.php` (§ 6.11, étape 2) :

```bash
echo '*/5 * * * * www-data /usr/local/bin/wp --path=/var/www/oasiscouleurs/www cron event run --due-now --quiet' \
  | sudo tee /etc/cron.d/oasis-wp-cron
sudo -u www-data wp --path=/var/www/oasiscouleurs/www cron event list    # vérifier
```

### 6.13 Sauvegardes sur le serveur

En plus d'UpdraftPlus (vers un stockage distant) et de l'option de sauvegarde du VPS :

```bash
sudo install -d -m 700 /var/backups/oasis
sudo tee /etc/cron.d/oasis-backup >/dev/null <<'EOF'
30 3 * * * root mariadb-dump --single-transaction --default-character-set=utf8mb4 oasis_wp | gzip -9 > /var/backups/oasis/base-$(date +\%F).sql.gz
45 3 * * * root tar -C /var/www/oasiscouleurs --exclude=www/wp-content/updraft --exclude=www/wp-content/cache -czf /var/backups/oasis/fichiers-$(date +\%F).tar.gz www/wp-config.php www/wp-content pcc-private
0 5 * * * root find /var/backups/oasis -type f -mtime +14 -delete
EOF
```

Copier ensuite `/var/backups/oasis/` **hors du serveur** (§ 8.1).

---

## 7. Variante C – Docker sur VPS ou Public Cloud

Fichiers utilisés : `Dockerfile`, `docker-compose.prod.yml`, `.env.production.example`,
`config/production/docker/` et `scripts/backup-docker-prod.sh` (description complète :
[déploiement Docker, § 9](docker-deployment.md#9-configuration-docker-de-production)).
Architecture : Caddy (HTTPS) → WordPress (image du projet) → MariaDB sur un réseau interne.

### 7.1 Provisionner et sécuriser le serveur

Suivre les § 6.1 à 6.3 (serveur Debian 13, mises à jour, SSH par clé, fail2ban). PHP, MariaDB et
Apache ne sont **pas** installés sur le système : ils sont dans les conteneurs.

### 7.2 Installer Docker Engine et Docker Compose

Commandes du [déploiement Docker, § 4](docker-deployment.md#4-installer-docker-engine-et-docker-compose)
(dépôt officiel Docker, paquet `docker-compose-plugin`), puis :

```bash
docker --version && docker compose version
sudo systemctl enable --now docker      # démarrage automatique au boot
```

### 7.3 Pare-feu

```bash
sudo apt install -y ufw
sudo ufw default deny incoming && sudo ufw default allow outgoing
sudo ufw allow OpenSSH && sudo ufw allow 80/tcp && sudo ufw allow 443/tcp
sudo ufw enable
```

> **Attention :** les ports **publiés** par Docker contournent les règles UFW (Docker écrit ses
> propres règles iptables). `docker-compose.prod.yml` ne publie que 80 et 443 (Caddy) ; ne
> jamais y ajouter de `ports:` pour `db` ou `wordpress`. L'Edge Network Firewall d'OVHcloud
> (§ 3.5), placé avant le serveur, n'a pas cette limite.

### 7.4 Récupérer le code

```bash
sudo mkdir -p /opt/oasis-couleurs && sudo chown "$USER": /opt/oasis-couleurs
git clone https://github.com/dgouissem/oasis-couleurs.git /opt/oasis-couleurs
cd /opt/oasis-couleurs
```

Dépôt privé : utiliser une **clé de déploiement** GitHub en lecture seule
(*Settings > Deploy keys*) et l'adresse `git@github.com:dgouissem/oasis-couleurs.git`.

### 7.5 Variables et secrets de production

```bash
cp .env.production.example .env.production
chmod 600 .env.production
nano .env.production       # DOMAIN, ACME_EMAIL, mots de passe (openssl rand -base64 32), SMTP_*
```

Ne jamais réutiliser les mots de passe du `.env` local. `.env.production` est ignoré par Git et
exclu de l'image.

### 7.6 DNS

Faire pointer `DOMAIN` et `www.DOMAIN` vers l'IP du serveur (§ 3.3) **avant** le premier
démarrage : Caddy demande les certificats dès qu'il démarre.

### 7.7 Construire et démarrer

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
dcp config -q                         # aucune sortie = configuration valide
dcp build --pull                      # construit oasis-couleurs-wordpress:${IMAGE_TAG}
dcp up -d
dcp ps                                # db (healthy), wordpress (healthy), caddy (Up)
dcp logs caddy | grep -i certificate  # « certificate obtained successfully »
```

Ajouter l'alias à `~/.bashrc` pour les sessions suivantes.

### 7.8 Installer le contenu

**Cas normal : migrer le site local.**

1. En local : `./scripts/prepare-ovh.sh https://oasiscouleurs.com`, puis
   ```bash
   D=deploy/AAAA-MM-JJ_HHMM
   tar -C "$D/www" -czf "$D/wp-content.tar.gz" wp-content
   scp "$D/base-production.sql.gz" "$D/wp-content.tar.gz" [utilisateur]@[ip-du-serveur]:/opt/oasis-couleurs/backups/
   ```
   (`wp-config.php`, `.htaccess` et `.ovhconfig` du paquet ne servent pas ici : la configuration
   vient de `.env.production`.)
2. Sur le serveur :
   ```bash
   cd /opt/oasis-couleurs
   gunzip -c backups/base-production.sql.gz | dcp exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
   dcp exec -T wordpress tar -C /var/www/html -xzf - < backups/wp-content.tar.gz
   dcp exec wordpress chown -R www-data:www-data /var/www/html/wp-content
   dcp restart wordpress                 # recopie le thème et l'extension de l'image
   rm backups/base-production.sql.gz backups/wp-content.tar.gz
   ```
3. Vérifier et finaliser :
   ```bash
   dcp run --rm wpcli wp option get home            # https://oasiscouleurs.com
   dcp run --rm wpcli wp plugin list --status=active
   dcp run --rm wpcli wp rewrite flush
   dcp run --rm wpcli wp plugin install fluent-smtp --activate
   ```

**Autre cas : site neuf** (sans migration), mêmes étapes que `scripts/bootstrap.sh` :

```bash
dcp run --rm wpcli wp core install --url=https://oasiscouleurs.com --title="Oasis Couleurs" \
  --admin_user=[identifiant] --admin_password='[mot-de-passe-fort]' --admin_email=[adresse] --skip-email
dcp run --rm wpcli wp language core install fr_FR en_GB ar --activate=fr_FR
dcp run --rm wpcli wp theme install generatepress
dcp run --rm wpcli wp theme activate oasis-couleurs
dcp run --rm wpcli wp plugin install polylang autodescription updraftplus fluent-smtp --activate
dcp run --rm wpcli wp plugin activate printing-company-core
dcp run --rm wpcli wp rewrite structure '/%postname%/'
dcp run --rm wpcli wp pcc languages
dcp run --rm wpcli wp pcc seed
```

4. Faire la mise en service des § 5.9.2 à 5.9.6 (dans FluentSMTP, choisir « Access Keys in
   Config File » : les identifiants viennent de `SMTP_USERNAME` / `SMTP_PASSWORD`) et le
   contrôle final du § 5.10. La redirection `www` et HTTPS est déjà faite par Caddy : ne
   **pas** décommenter de bloc `.htaccess`.

### 7.9 Mises à jour et retour arrière

Voir [déploiement Docker, § 9.5](docker-deployment.md#95-mettre-à-jour-le-code-en-production) :
`git pull` puis `IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build` ; retour arrière en
remettant l'`IMAGE_TAG` précédent. Correctifs système : `unattended-upgrades` (§ 6.2) ;
correctifs PHP / Apache / MariaDB / Caddy : `dcp build --pull && dcp pull && dcp up -d` chaque
mois (après une sauvegarde).

### 7.10 Sauvegardes et restauration

```bash
crontab -e
# ajouter :
30 3 * * * cd /opt/oasis-couleurs && ./scripts/backup-docker-prod.sh >> backups/backup.log 2>&1
```

Copier `backups/` hors du serveur chaque jour, par exemple depuis une autre machine :
`rsync -az [utilisateur]@[ip-du-serveur]:/opt/oasis-couleurs/backups/ ~/sauvegardes-oasis/`.
Restauration : [déploiement Docker, § 9.6](docker-deployment.md#96-sauvegarde-et-restauration).

### 7.11 Surveillance

```bash
dcp ps                                   # état et santé
docker stats --no-stream                 # CPU / mémoire
df -h / && docker system df              # disque
dcp logs --since 24h wordpress | grep -i 'fatal\|error' | tail
```

---

## 8. Exploitation et maintenance

Le guide détaillé pour l'hébergement web (UpdraftPlus, restaurations, mises à jour, RGPD) est
[sauvegarde et maintenance](../sauvegarde-et-maintenance.md). Ce chapitre résume les
procédures pour les trois variantes.

### 8.1 Sauvegardes

| | A – Hébergement web | B – VPS | C – Docker |
|---|---|---|---|
| Base | sauvegardes OVHcloud + UpdraftPlus quotidien (14 copies) | `mariadb-dump` quotidien (§ 6.13) + UpdraftPlus | `backup-docker-prod.sh` quotidien + UpdraftPlus |
| Fichiers | OVHcloud (J-1 à 2 semaines) + UpdraftPlus hebdomadaire (4 copies) | archive quotidienne (§ 6.13) + sauvegarde du VPS | archive du script + sauvegarde du VPS |
| Copie hors serveur | UpdraftPlus vers un stockage distant (Google Drive, Dropbox, FTP…) | `rsync` vers une autre machine, ou UpdraftPlus | idem B |
| Contrôle | tester une restauration **tous les 3 mois** ([procédure](../sauvegarde-et-maintenance.md#5-tester-la-restauration-tous-les-3-mois)) | idem | idem |

Les sauvegardes contiennent des **données personnelles** (demandes de devis) : stockage chiffré
ou à accès restreint.

### 8.2 Restauration

- A : [sauvegarde et maintenance, § 4](../sauvegarde-et-maintenance.md#4-restaurer).
- B : `gunzip -c base-AAAA-MM-JJ.sql.gz | sudo mariadb oasis_wp` puis
  `sudo tar -C /var/www/oasiscouleurs -xzf fichiers-AAAA-MM-JJ.tar.gz` et
  `sudo chown -R www-data:www-data /var/www/oasiscouleurs`.
- C : [déploiement Docker, § 9.6](docker-deployment.md#96-sauvegarde-et-restauration).
- Toutes : UpdraftPlus > *Restaurer* (remplace aussi les adresses si le domaine change).

### 8.3 Mises à jour de WordPress, des extensions et du thème parent

1. Sauvegarde complète juste avant.
2. *Tableau de bord > Mises à jour* (A, B, C), ou WP-CLI (B, C ; A avec offre Pro) :
   ```bash
   wp core update && wp core update-db
   wp plugin update --all
   wp theme update generatepress
   wp language core update && wp language plugin update --all
   ```
3. Vérifier l'accueil en FR / EN / AR et un envoi de formulaire.
4. Rythme : correctifs de sécurité dès leur sortie, le reste une fois par mois.

Le thème enfant et l'extension métier ne se mettent **pas** à jour par wordpress.org : voir § 8.4.

### 8.4 Déployer une nouvelle version du thème ou de l'extension

| Variante | Procédure |
|---|---|
| A | modifier, tester et committer en local ; sauvegarde UpdraftPlus ; envoyer **uniquement** `wp-content/themes/oasis-couleurs/` ou `wp-content/plugins/printing-company-core/` avec FileZilla (§ 5.10.3) |
| B | même chose avec `rsync -av --delete wp-content/plugins/printing-company-core/ [utilisateur]@[ip]:/tmp/pcc/` puis `sudo rsync -a --delete /tmp/pcc/ /var/www/oasiscouleurs/www/wp-content/plugins/printing-company-core/` et `sudo chown -R www-data:www-data …` |
| C | `git pull` puis `IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build` |

Ne jamais réimporter la base locale en production (elle écraserait les demandes reçues).

### 8.5 Retour arrière

| Variante | Code | Données |
|---|---|---|
| A | renvoyer l'ancienne version du dossier (tag Git) avec FileZilla | UpdraftPlus ou restauration OVHcloud |
| B | idem avec `rsync` | § 8.2 |
| C | `IMAGE_TAG=[ancienne-étiquette] dcp up -d` | § 8.2 |

Étiqueter chaque version déployée dans Git (`git tag v0.4.1 && git push --tags`) pour savoir
quoi remettre.

### 8.6 Surveillance

- Disponibilité : un service gratuit de surveillance d'URL (alerte par e-mail) sur
  `https://oasiscouleurs.com/` et `https://oasiscouleurs.com/en/`.
- *Outils > Santé du site* : à consulter chaque mois.
- FluentSMTP > *Email Logs* : échecs d'envoi des notifications.
- B / C : espace disque, mémoire, état des services (`systemctl --failed`, `dcp ps`).
- Google Search Console : erreurs d'indexation, sécurité.

### 8.7 Journaux

| | Où | Rotation |
|---|---|---|
| A | espace client > *Statistiques et logs* ; `wp-content/debug.log` seulement le temps d'un diagnostic | OVHcloud |
| B | `/var/log/apache2/oasiscouleurs-*.log`, `journalctl -u php8.4-fpm`, `journalctl -u mariadb` | `logrotate` (installé par défaut) |
| C | `dcp logs [service]` | `json-file`, 5 × 10 Mo par conteneur (`docker-compose.prod.yml`) |

Ne jamais laisser `WP_DEBUG_LOG` actif en production : le journal peut contenir des données
personnelles.

### 8.8 Sécurité

- Comptes : mots de passe forts et uniques, un compte par personne, rôle **Éditeur** pour la
  gestion des contenus, administrateurs limités ; supprimer les comptes inutilisés.
- `DISALLOW_FILE_EDIT` actif ; extensions uniquement depuis wordpress.org et maintenues.
- Fichiers sensibles bloqués (`.htaccess` en A / B, Caddyfile en C) ; `wp-config.php` en 600 / 640.
- Pièces jointes des devis hors de la racine web (`PCC_PRIVATE_DIR`).
- B / C : SSH par clé uniquement, fail2ban, pare-feu, `unattended-upgrades`, aucun port de base
  de données ouvert, `.env.production` en 600.
- Détails : [sauvegarde et maintenance, § 7](../sauvegarde-et-maintenance.md#7-sécurité-au-quotidien).

### 8.9 Renouvellement des certificats SSL

| | Renouvellement | Vérifier |
|---|---|---|
| A | automatique (Let's Encrypt OVHcloud) | cadenas du navigateur ; https://www.ssllabs.com/ssltest/ |
| B | minuteur `certbot.timer` | `sudo certbot certificates` ; `sudo certbot renew --dry-run` |
| C | automatique par Caddy | `dcp logs caddy` (lignes « renew » / « certificate obtained ») |

Un certificat Let's Encrypt dure 90 jours (durée en cours de réduction par Let's Encrypt) ; le
renouvellement automatique doit donc fonctionner : en cas d'échec, vérifier les DNS et le port 80.

### 8.10 Performances

- OPcache activé (image Docker, paquet Debian ; OVHcloud : moteur PHP-FPM de `.ovhconfig`).
- Images : envoyer des photos redimensionnées (2000 px maximum), WebP de préférence.
- Compression et cache navigateur : `.htaccess` du projet (A, B) ; Caddy (C).
- Le projet n'utilise pas d'extension de cache de pages ; à évaluer seulement si les mesures
  (https://pagespeed.web.dev/) le justifient.
- Limiter les extensions installées au strict nécessaire.

### 8.11 Tâches planifiées

| | Mécanisme |
|---|---|
| A | WP-Cron (déclenché par les visites). Le *Cron* de l'hébergement (au plus une fois par heure, script `www/wp-cron.php`) est possible avec `DISABLE_WP_CRON`, mais n'apporte rien pour ce site |
| B | cron système toutes les 5 minutes (§ 6.12) |
| C | WP-Cron (déclenché par les visites) ; ou, avec `DISABLE_WP_CRON`, `*/5 * * * * cd /opt/oasis-couleurs && docker compose -f docker-compose.prod.yml --env-file .env.production run --rm -T wpcli wp cron event run --due-now --quiet` |

Vérifier : `wp cron event list` ou *Outils > Santé du site* (« Les tâches planifiées »).

### 8.12 Maintenance de la base

Tous les trimestres, après une sauvegarde :

```bash
wp transient delete --expired
wp db optimize
wp db size --tables --human-readable
```

(A : phpMyAdmin > sélectionner les tables > *Optimiser la table*.) Les révisions sont limitées
à 15 par contenu (`WP_POST_REVISIONS`).

### 8.13 Stockage

- Supprimer les sauvegardes UpdraftPlus locales une fois envoyées à distance (réglage
  UpdraftPlus) ; rotation des sauvegardes locales (`KEEP_DAYS`, § 6.13).
- Les pièces jointes des devis s'accumulent : appliquer la durée de conservation de la
  politique de confidentialité (suppression des demandes traitées depuis l'administration).
- C : `docker image prune` après les mises à jour (garder l'image précédente pour le retour
  arrière).

---

## 9. Ce qui n'a pas pu être vérifié, hypothèses

**Vérifié pendant la rédaction (décembre 2026, hors OVHcloud) :**

- `docker-compose.yml` (local) : démarrage, installation de WordPress par WP-CLI, connexion à
  la base, préfixe `oc_`, capture d'un e-mail par Mailpit, export de la base.
- `docker-compose.prod.yml` : construction de l'image, démarrage des trois services, contrôles
  de santé, HTTPS par Caddy (certificat **local** pour `localhost`, pas Let's Encrypt),
  redirections `www` et HTTP → HTTPS, en-têtes de sécurité, blocage de `xmlrpc.php`,
  transmission de l'IP réelle à Apache, `PCC_PRIVATE_DIR` et constantes SMTP lues dans
  l'environnement, `scripts/backup-docker-prod.sh` puis restauration, persistance après
  `down` / `up`.
- Tests du dépôt : `php tests/unit.php` et `php tests/content.php` sans échec.

**Non vérifié (nécessite l'infrastructure réelle) :** toutes les étapes dans l'espace client
OVHcloud, FileZilla vers l'hébergement, l'import de base OVHcloud, l'obtention réelle de
certificats Let's Encrypt, l'envoi SMTP par `smtp.mail.ovh.net`, les commandes `apt` de la
variante B sur un VPS Debian 13, l'Edge Network Firewall, l'installation des extensions depuis
wordpress.org (bloqué dans l'environnement de rédaction), et `scripts/prepare-ovh.sh` sur un
site complet.

**Hypothèses à confirmer :**

- Le domaine est (ou sera) géré dans l'espace client OVHcloud.
- L'image Debian 13 est proposée pour le VPS choisi (sinon Debian 12 : PHP 8.2 et MariaDB 10.11,
  adapter `8.4` dans les commandes).
- L'adresse d'envoi des notifications est une adresse MX Plan OVHcloud.
- Le trafic reste celui d'un site vitrine (pas de dimensionnement plus fin effectué).
- Le dépôt GitHub reste privé (clé de déploiement en variante C).

---

## Sources (documentation officielle OVHcloud et outils)

- FileZilla et hébergement web : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ftp-filezilla-user-guide
- Activer SFTP : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/enable-sftp
- Accès SSH : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ssh-on-webhosting
- `.ovhconfig` et version PHP : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/configure-your-web-hosting
- Importer une base : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/sql-importing-mysql-database
- Bonnes pratiques d'envoi d'e-mail (SMTP, limites, SPF/DKIM) : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/email-sending-best-practices
- FileZilla Client : https://filezilla-project.org/
- FluentSMTP : https://wordpress.org/plugins/fluent-smtp/ et https://docs.fluentsmtp.com/any-hosting-email-service-with-fluentsmtp
- Better Search Replace : https://wordpress.org/plugins/better-search-replace/
- Changement des exports MariaDB : https://mariadb.org/mariadb-dump-file-compatibility-change/
- Tâches planifiées (Cron) de l'hébergement web : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/cron-tasks
- Sécuriser un VPS : https://docs.ovhcloud.com/fr/guides/bare-metal-cloud/virtual-private-servers/secure-your-vps
- Installer Docker et Docker Compose sur un VPS : https://docs.ovhcloud.com/fr/guides/bare-metal-cloud/virtual-private-servers/install-docker-on-vps
- Edge Network Firewall : https://docs.ovhcloud.com/fr/guides/bare-metal-cloud/dedicated-servers/firewall-network
- Pare-feu iptables sur un VPS : https://docs.ovhcloud.com/fr/guides/bare-metal-cloud/virtual-private-servers/firewall-linux-iptable
- Exigences de WordPress : https://wordpress.org/about/requirements/
- Docker Engine sur Debian / Ubuntu : https://docs.docker.com/engine/install/
- Image officielle WordPress : https://hub.docker.com/_/wordpress
- Caddy (HTTPS automatique) : https://caddyserver.com/docs/automatic-https
- Certbot : https://certbot.eff.org/
