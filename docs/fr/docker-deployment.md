# Déploiement Docker (développement local et image de production)

*English version: [../en/docker-deployment.md](../en/docker-deployment.md)*

Ce guide explique comment lancer le site WordPress d'Oasis Couleurs avec Docker et Docker
Compose : l'**environnement de développement local** (`docker-compose.yml`, existant depuis
l'étape 1) et la **configuration Docker de production** (`Dockerfile`,
`docker-compose.prod.yml`) utilisée pour un VPS ou une instance Public Cloud OVHcloud.

Guides liés : [installation locale (toutes méthodes)](local-development-setup.md) ·
[mise en ligne OVHcloud](ovhcloud-deployment.md) (dont le
[déploiement Docker sur VPS](ovhcloud-deployment.md#7-variante-c--docker-sur-vps-ou-public-cloud)) ·
[sauvegarde et maintenance](../sauvegarde-et-maintenance.md).

## Sommaire

1. [Deux configurations distinctes](#1-deux-configurations-distinctes)
2. [Architecture](#2-architecture)
3. [Fichiers de configuration](#3-fichiers-de-configuration)
4. [Installer Docker Engine et Docker Compose](#4-installer-docker-engine-et-docker-compose)
5. [Installation et lancement en local](#5-installation-et-lancement-en-local)
6. [Travailler au quotidien avec Docker](#6-travailler-au-quotidien-avec-docker)
7. [Arrêter, supprimer, reconstruire : ce qui conserve les données](#7-arrêter-supprimer-reconstruire--ce-qui-conserve-les-données)
8. [Valider l'environnement](#8-valider-lenvironnement)
9. [Configuration Docker de production](#9-configuration-docker-de-production)
10. [Dépannage](#10-dépannage)

---

## 1. Deux configurations distinctes

| | Développement local | Production (VPS / Public Cloud) |
|---|---|---|
| Fichier Compose | `docker-compose.yml` | `docker-compose.prod.yml` |
| Variables | `.env` (modèle `.env.example`) | `.env.production` (modèle `.env.production.example`) |
| Image WordPress | `wordpress:php8.4-apache` officielle, **sans construction** | image `oasis-couleurs-wordpress` **construite** par le `Dockerfile` (même base + thème + extension + PHP de production) |
| Code du projet | **monté** depuis le dépôt (modifications immédiates) | **copié dans l'image** (une mise à jour = reconstruire l'image) |
| Services | WordPress, MariaDB, phpMyAdmin, Mailpit, WP-CLI | WordPress, MariaDB, Caddy (proxy HTTPS), WP-CLI |
| Ports publiés | 8080 (site), 8081 (phpMyAdmin), 8025 (Mailpit) | 80 et 443 (Caddy) uniquement |
| HTTPS | non | oui, Let's Encrypt automatique (Caddy) |
| Débogage | `WP_DEBUG`, journal, `SCRIPT_DEBUG` | désactivé ; erreurs PHP dans les journaux du conteneur |
| E-mails | capturés par Mailpit | FluentSMTP vers un vrai serveur SMTP (OVHcloud) |
| Base exposée | non (port 3306 interne) ; accès via phpMyAdmin | non, réseau interne isolé, sans phpMyAdmin |

> **Sécurité :** ne jamais lancer `docker-compose.yml` sur un serveur public. Il publie
> phpMyAdmin, Mailpit et un site en mode débogage, avec les mots de passe d'exemple.

L'hébergement retenu par défaut pour la production reste l'**hébergement web OVHcloud**
(sans Docker, voir [mise en ligne OVHcloud](ovhcloud-deployment.md)). La configuration Docker
de production est l'option pour un VPS ; elle a été ajoutée pour ce cas et n'est pas
nécessaire à l'hébergement web.

---

## 2. Architecture

### 2.1 Développement local (`docker-compose.yml`)

```mermaid
flowchart LR
    dev["Navigateur du développeur"]
    repo[/"Dépôt Git : thème enfant + extension"/]
    subgraph compose["docker-compose.yml : réseau par défaut oasis-couleurs_default"]
        wp["wordpress<br/>wordpress:php8.4-apache<br/>port 8080"]
        db[("db<br/>mariadb:11.8<br/>port 3306 interne")]
        pma["phpmyadmin<br/>phpmyadmin:5<br/>port 8081"]
        mp["mailpit<br/>axllent/mailpit<br/>port 8025"]
        cli["wpcli (profil tools)<br/>wordpress:cli-php8.4"]
    end
    vdb[("volume db_data")]
    vcore[("volume wp_core")]
    dev -->|"http://localhost:8080"| wp
    dev -->|"http://localhost:8081"| pma
    dev -->|"http://localhost:8025"| mp
    wp -->|"MySQL 3306"| db
    pma -->|"MySQL 3306"| db
    cli -->|"MySQL 3306"| db
    wp -->|"SMTP 1025"| mp
    repo -.->|"montage"| wp
    repo -.->|"montage"| cli
    db --- vdb
    wp --- vcore
    cli --- vcore
```

| Service | Image | Rôle | Port publié | Données |
|---|---|---|---|---|
| `wordpress` | `wordpress:php8.4-apache` | PHP 8.4 + Apache, sert le site | `${WP_PORT:-8080}` → 80 | volume `wp_core` (`/var/www/html`) + montages du dépôt |
| `db` | `mariadb:11.8` | base de données, contrôle de santé intégré | aucun | volume `db_data` (`/var/lib/mysql`) |
| `phpmyadmin` | `phpmyadmin:5` | administration de la base | `${PMA_PORT:-8081}` → 80 | aucune |
| `mailpit` | `axllent/mailpit:latest` | capture tous les e-mails envoyés par WordPress | `${MAILPIT_PORT:-8025}` → 8025 | aucune (mémoire) |
| `wpcli` | `wordpress:cli-php8.4` | WP-CLI à la demande (`profiles: ["tools"]`, ne démarre pas avec `up`) | aucun | mêmes volumes que `wordpress` |

Aucun proxy inverse en local : Apache répond directement sur le port 8080. Pas de Redis
(aucun cache objet n'est utilisé par le projet) et pas de Nginx (Apache comme sur
l'hébergement OVHcloud, pour que les règles `.htaccess` soient les mêmes partout).

### 2.2 Production (`docker-compose.prod.yml`)

```mermaid
flowchart LR
    visitor["Visiteurs"]
    smtp["Serveur SMTP<br/>smtp.mail.ovh.net:465"]
    subgraph host["Serveur OVHcloud : VPS ou Public Cloud"]
        subgraph front["réseau frontend"]
            caddy["caddy<br/>caddy:2<br/>ports 80 et 443"]
        end
        subgraph back["réseau backend, internal: true"]
            db[("db<br/>mariadb:11.8")]
        end
        wp["wordpress<br/>oasis-couleurs-wordpress<br/>construite par le Dockerfile"]
        vdb[("db_data")]
        vhtml[("wp_html")]
        vpriv[("pcc_private")]
        vcaddy[("caddy_data, caddy_config")]
    end
    visitor -->|"HTTPS 443, HTTP 80 vers HTTPS"| caddy
    caddy -->|"HTTP 80, X-Forwarded-For/Proto"| wp
    wp -->|"MySQL 3306"| db
    wp -->|"SMTP"| smtp
    db --- vdb
    wp --- vhtml
    wp --- vpriv
    caddy --- vcaddy
```

| Service | Rôle | Réseaux | Port publié | Volumes |
|---|---|---|---|---|
| `caddy` | proxy inverse, certificats Let's Encrypt (obtention et renouvellement automatiques), redirection `www` et HTTP → HTTPS, en-têtes de sécurité, compression, blocage de fichiers sensibles | `frontend` | 80, 443 | `caddy_data` (certificats), `caddy_config` |
| `wordpress` | image du projet : WordPress + thème enfant + extension, PHP de production | `frontend` (accès Internet : mises à jour, SMTP) et `backend` | aucun | `wp_html` (`/var/www/html`), `pcc_private` (`/var/www/pcc-private`) |
| `db` | MariaDB 11.8 | `backend` uniquement (`internal: true` : aucun accès depuis ou vers Internet) | aucun | `db_data` |
| `wpcli` | WP-CLI à la demande (profil `tools`) | `frontend` et `backend` | aucun | `wp_html`, `pcc_private` |

Tous les services ont `restart: unless-stopped` (redémarrage automatique après un plantage
ou un redémarrage du serveur) et des journaux limités (`json-file`, 5 fichiers de 10 Mo).

---

## 3. Fichiers de configuration

| Fichier | Statut | Rôle |
|---|---|---|
| `docker-compose.yml` | existant (étape 1) | environnement local |
| `.env.example` | existant | modèle des variables locales |
| `config/php-uploads.ini` | existant | limites PHP (16 Mo par fichier, 20 Mo par envoi) montées en local |
| `config/mu-plugins/oc-local-mailpit.php` | existant | redirige les e-mails vers Mailpit si `WP_ENVIRONMENT_TYPE` = `local` |
| `scripts/bootstrap.sh` | existant | installe WordPress, langues, thème, extensions et contenus dans le Docker local |
| `scripts/prepare-ovh.sh` | existant | prépare le paquet de mise en ligne à partir du Docker local |
| `Dockerfile` | **ajouté** | image de production |
| `.dockerignore` | **ajouté** | réduit le contexte de construction, exclut `.env*`, `deploy/`, `backups/` |
| `docker-compose.prod.yml` | **ajouté** | services de production |
| `.env.production.example` | **ajouté** | modèle des variables de production |
| `config/production/docker/oasis-entrypoint.sh` | **ajouté** | copie le thème et l'extension de l'image dans le volume, prépare `pcc-private` |
| `config/production/docker/php-production.ini` | **ajouté** | PHP de production (limites, pas d'affichage d'erreurs, cookies sécurisés) |
| `config/production/docker/Caddyfile` | **ajouté** | proxy inverse HTTPS |
| `scripts/backup-docker-prod.sh` | **ajouté** | sauvegarde base + fichiers de la production Docker |

### 3.1 Variables locales (`.env`)

Voir [installation locale, § 7.1](local-development-setup.md#71-variables-du-fichier-env-docker-local).
Le fichier `wp-config.php` est généré **automatiquement** par l'image WordPress à partir des
variables `WORDPRESS_*` de `docker-compose.yml` (avec des clés secrètes aléatoires), au premier
démarrage, dans le volume `wp_core`. Les constantes locales ajoutées par
`WORDPRESS_CONFIG_EXTRA` : `WP_ENVIRONMENT_TYPE=local`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY=false`,
`SCRIPT_DEBUG`, `DISALLOW_FILE_EDIT`, `SMTP_HOST=mailpit`, `SMTP_PORT=1025`.

### 3.2 Volumes et montages en local

| Montage | Type | Contenu | Persistant |
|---|---|---|---|
| `db_data:/var/lib/mysql` | volume nommé | base de données | oui, jusqu'à `docker compose down -v` |
| `wp_core:/var/www/html` | volume nommé | cœur WordPress, `wp-config.php`, extensions et thème tiers, traductions, médias (`uploads`) | oui, jusqu'à `down -v` |
| `./wp-content/themes/oasis-couleurs` | montage du dépôt | thème enfant | c'est le dépôt Git |
| `./wp-content/plugins/printing-company-core` | montage du dépôt | extension métier | c'est le dépôt Git |
| `./config/php-uploads.ini` | montage, lecture seule | réglages PHP | — |
| `./config/mu-plugins` | montage, lecture seule | extension Mailpit (local uniquement) | — |

### 3.3 Permissions

- Apache et WP-CLI tournent avec l'utilisateur `www-data` (UID/GID **33**) : le service `wpcli`
  est déclaré avec `user: "33:33"` pour que les fichiers qu'il crée (extensions, traductions)
  appartiennent au même utilisateur qu'Apache.
- Les fichiers du dépôt montés gardent le propriétaire de votre machine ; WordPress n'a besoin
  que de les **lire**. Sous Linux, ils doivent être lisibles par tous (`chmod -R a+rX wp-content/themes/oasis-couleurs wp-content/plugins/printing-company-core` si besoin).
- Ne pas lancer `docker compose run wpcli` avec `--user root` : les fichiers créés seraient
  ensuite non modifiables par Apache.

---

## 4. Installer Docker Engine et Docker Compose

**Windows / macOS** : installer **Docker Desktop** (https://docs.docker.com/desktop/), qui
inclut Docker Engine et Compose v2. Sous Windows, activer le moteur WSL 2 et lancer les scripts
depuis **WSL** ou **Git Bash**.

**Linux (Debian / Ubuntu)** — dépôt officiel Docker :

```bash
sudo apt update && sudo apt install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
. /etc/os-release
sudo curl -fsSL "https://download.docker.com/linux/${ID}/gpg" -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/${ID} ${VERSION_CODENAME} stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker "$USER"    # puis se déconnecter / reconnecter
```

`${ID}` vaut `debian` ou `ubuntu` (lu dans `/etc/os-release`).

Vérifier :

```bash
docker --version
docker compose version      # Compose v2 : « docker compose » (avec un espace)
docker run --rm hello-world
```

Résultat attendu : versions affichées et message « Hello from Docker! ».

---

## 5. Installation et lancement en local

1. **Récupérer le projet**
   ```bash
   git clone https://github.com/dgouissem/oasis-couleurs.git
   cd oasis-couleurs
   ```
2. **Configurer les variables**
   ```bash
   cp .env.example .env
   ```
   Changer au minimum `DB_PASSWORD`, `DB_ROOT_PASSWORD` et `WP_ADMIN_PASSWORD`. Changer les
   ports si 8080, 8081 ou 8025 sont déjà utilisés.
3. **Construire les images** : rien à construire en local (images officielles). Télécharger
   les images à l'avance (facultatif) :
   ```bash
   docker compose pull
   ```
4. **Démarrer les conteneurs**
   ```bash
   docker compose up -d
   ```
   Résultat attendu : `db`, `wordpress`, `phpmyadmin`, `mailpit` à l'état *Started* ;
   `wordpress` attend que `db` soit *healthy*.
5. **Initialiser la base** : MariaDB crée la base `DB_NAME` et l'utilisateur `DB_USER` au
   premier démarrage du volume `db_data` (variables `MARIADB_*`). Rien à faire.
6. **Installer et configurer WordPress**
   ```bash
   ./scripts/bootstrap.sh
   ```
   Le script attend `wp-config.php`, installe WordPress, les langues `fr_FR`, `en_GB` et `ar`,
   GeneratePress, active le thème enfant, installe Polylang, The SEO Framework et UpdraftPlus,
   active l'extension métier, règle les permaliens, lance `wp pcc languages` puis
   `wp pcc seed` et désactive l'indexation. Il peut être relancé sans risque (WordPress n'est
   pas réinstallé s'il l'est déjà). Accès Internet vers wordpress.org nécessaire.
7. **Ouvrir le site** : http://localhost:8080 ; administration http://localhost:8080/wp-admin
   (`WP_ADMIN_USER` / `WP_ADMIN_PASSWORD`).
8. **Administration de la base** : http://localhost:8081 (phpMyAdmin), utilisateur `DB_USER`
   et `DB_PASSWORD` (ou `root` et `DB_ROOT_PASSWORD`).
9. **État et journaux**
   ```bash
   docker compose ps
   docker compose logs -f wordpress      # Ctrl+C pour quitter
   docker compose logs --tail=100 db
   ```
10. **Arrêter, redémarrer, reconstruire, nettoyer** : voir le § 7.

E-mails envoyés par le site (formulaires) : http://localhost:8025.

---

## 6. Travailler au quotidien avec Docker

### 6.1 Synchronisation du code

Le thème enfant et l'extension sont des **montages** du dépôt : modifier les fichiers dans
l'éditeur, recharger la page. Pas de copie, pas de redémarrage. Les fichiers PHP sont relus à
chaque requête (OPcache revalide les fichiers en local).

### 6.2 Dépendances et ressources

- Extensions et thèmes tiers : `docker compose run --rm wpcli wp plugin install <slug> --activate`.
  Ils vont dans le volume `wp_core`, pas dans le dépôt.
- Pas de Composer ni de npm : **aucune compilation** de ressources (voir
  [installation locale, § 8](local-development-setup.md#8-compilation-tests-et-outils)).
- Tests : `php tests/unit.php && php tests/content.php` sur la machine (PHP avec `gd` et
  `fileinfo`), ou sans PHP local, avec l'image WordPress déjà téléchargée :
  ```bash
  docker run --rm -v "$PWD":/app -w /app --entrypoint sh wordpress:php8.4-apache -c 'php tests/unit.php && php tests/content.php'
  ```

### 6.3 WP-CLI

```bash
docker compose run --rm wpcli wp plugin list
docker compose run --rm wpcli wp pcc seed           # réimporter les contenus de départ
docker compose run --rm wpcli wp pcc demo hide      # masquer la démonstration
```

### 6.4 Persistance de la base

La base est dans le volume `db_data` : elle survit à `docker compose down`, `restart`,
`up --force-recreate` et à une mise à jour d'image. Elle n'est supprimée que par
`docker compose down -v` ou `docker volume rm`.

### 6.5 Exporter et importer la base

```bash
mkdir -p backups
# Export (fichier ignoré par Git)
docker compose exec -T db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --default-character-set=utf8mb4 "$MARIADB_DATABASE"' > backups/local.sql

# Import (remplace les tables du même nom)
docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < backups/local.sql
```

Les mots de passe sont lus **dans le conteneur** (variables `MARIADB_*`) : ils n'apparaissent
pas dans l'historique du terminal.

Importer en local une base venant de la production, puis remplacer les adresses (compatible
avec les données sérialisées) :

```bash
docker compose run --rm wpcli wp search-replace 'https://oasiscouleurs.com' 'http://localhost:8080' --all-tables-with-prefix --precise
docker compose run --rm wpcli wp search-replace 'https:\/\/oasiscouleurs.com' 'http:\/\/localhost:8080' --all-tables-with-prefix --precise
docker compose run --rm wpcli wp option update blog_public 0
```

Attention : une base de production contient des **données personnelles** (demandes de devis).
La supprimer de l'ordinateur après usage.

Pour **exporter vers la production** (hébergement web OVHcloud), utiliser
`./scripts/prepare-ovh.sh` : voir [mise en ligne OVHcloud, § 5.3](ovhcloud-deployment.md#53-préparer-le-paquet-de-mise-en-ligne).

### 6.6 Débogage

- Journal WordPress : `docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log`.
- Journaux Apache / PHP : `docker compose logs -f wordpress`.
- Shell dans le conteneur : `docker compose exec wordpress bash`.
- Requêtes SQL : phpMyAdmin (http://localhost:8081) ou
  `docker compose exec db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'`.
- Xdebug n'est pas inclus (amélioration possible : une image dérivée avec `pecl install xdebug`,
  à réserver au local).

### 6.7 Mettre à jour les conteneurs

```bash
docker compose pull          # nouvelles versions des images (PHP, Apache, MariaDB, phpMyAdmin, Mailpit)
docker compose up -d         # recrée les conteneurs dont l'image a changé ; données conservées
docker image prune           # supprime les anciennes images inutilisées
```

**Le cœur WordPress n'est pas mis à jour par l'image** : il est dans le volume `wp_core`.
Le mettre à jour avec WP-CLI ou l'administration :

```bash
docker compose run --rm wpcli wp core update
docker compose run --rm wpcli wp plugin update --all
docker compose run --rm wpcli wp language core update
```

Passer à une nouvelle version **majeure** de MariaDB : exporter la base avant (§ 6.5).

### 6.8 Réinitialiser l'environnement

Repartir d'un site neuf (**supprime la base et les médias locaux**) :

```bash
docker compose down -v
docker compose up -d
./scripts/bootstrap.sh
```

---

## 7. Arrêter, supprimer, reconstruire : ce qui conserve les données

| Commande | Effet | Base (`db_data`) | WordPress, médias (`wp_core`) | Code du dépôt |
|---|---|---|---|---|
| `docker compose stop` | arrête les conteneurs | conservée | conservé | intact |
| `docker compose start` / `restart` | relance les conteneurs existants | conservée | conservé | intact |
| `docker compose down` | arrête **et supprime** conteneurs et réseau | conservée | conservé | intact |
| `docker compose up -d --force-recreate` | recrée les conteneurs | conservée | conservé | intact |
| `docker compose pull && docker compose up -d` | met à jour les images | conservée | conservé | intact |
| `docker compose build` | reconstruit une image (production uniquement, § 9) | conservée | conservé | intact |
| `docker compose down -v` | supprime aussi les **volumes** | **PERDUE** | **PERDU** | intact |
| `docker volume rm oasis-couleurs_db_data` | supprime un volume | **PERDUE** | — | intact |
| `docker system prune -a --volumes` | nettoie tout Docker (toutes les applications) | **PERDUE** (si conteneurs arrêtés) | **PERDU** | intact |

> **Avant toute commande avec `-v`, `volume rm` ou `prune --volumes` : exporter la base
> (§ 6.5).** Sur un serveur de production, ne jamais les utiliser sans sauvegarde vérifiée.

---

## 8. Valider l'environnement

| Contrôle | Commande | Résultat attendu |
|---|---|---|
| Santé des conteneurs | `docker compose ps` | `db` et `mailpit` *(healthy)* ; `wordpress` et `phpmyadmin` *Up* |
| Configuration Compose | `docker compose config -q` | aucune sortie, code de retour 0 |
| Site disponible | `curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/` | `200` |
| WordPress installé | `docker compose run --rm wpcli wp core is-installed && echo OK` | `OK` |
| Connexion à la base | `docker compose run --rm wpcli wp db check` | `Success: Database checked.` |
| Résolution réseau interne | `docker compose exec wordpress getent hosts db` | une adresse IP suivie de `db` |
| Préfixe des tables | `docker compose run --rm wpcli wp db prefix` | `oc_` |
| Extensions actives | `docker compose run --rm wpcli wp plugin list --status=active` | polylang, autodescription, updraftplus, printing-company-core |
| Langues Polylang | `docker compose run --rm wpcli wp eval 'echo implode(",", pll_languages_list());'` | `fr,en,ar` |
| E-mails | envoyer le formulaire de contact puis ouvrir http://localhost:8025 | le message apparaît |
| Persistance | `docker compose down && docker compose up -d`, puis recharger le site | contenus et réglages inchangés |
| Journaux | `docker compose logs --tail=50 wordpress` | pas d'erreur `PHP Fatal error` |

---

## 9. Configuration Docker de production

Cette section décrit les fichiers. Les étapes sur le serveur (VPS OVHcloud, DNS, pare-feu,
mise en ligne) sont dans [mise en ligne OVHcloud, § 7](ovhcloud-deployment.md#7-variante-c--docker-sur-vps-ou-public-cloud).

### 9.1 Image (`Dockerfile`)

- Base : `wordpress:php8.4-apache` (argument `WORDPRESS_IMAGE` pour la changer), la même qu'en
  local : PHP 8.4, Apache, toutes les extensions PHP nécessaires, OPcache, et `mod_remoteip`
  déjà réglé pour lire l'adresse réelle des visiteurs derrière le proxy (indispensable à la
  limitation d'envois des formulaires).
- Ajoute `config/production/docker/php-production.ini`, le thème enfant et l'extension
  (dans `/opt/oasis-couleurs/`), et l'entrypoint `oasis-entrypoint.sh`.
- Contrôle de santé : `curl` sur `/wp-includes/images/blank.gif`.

À chaque démarrage, `oasis-entrypoint.sh` remplace le thème enfant et l'extension dans le
volume `wp_html` par ceux de l'image, prépare `/var/www/pcc-private` (propriétaire
`www-data`, droits 750), puis lance l'entrypoint officiel de WordPress (copie du cœur au
premier démarrage, génération de `wp-config.php` à partir des variables `WORDPRESS_*`).

### 9.2 Variables de production (`.env.production`)

```bash
cp .env.production.example .env.production
chmod 600 .env.production
openssl rand -base64 32     # à lancer pour chaque mot de passe
```

| Variable | Rôle |
|---|---|
| `COMPOSE_PROJECT_NAME`, `IMAGE_TAG` | nom du projet Compose ; étiquette de l'image construite (ex. date ou commit, pour revenir en arrière) |
| `DOMAIN` | domaine principal sans `https://` ni `www` (ex. `oasiscouleurs.com`) |
| `ACME_EMAIL` | e-mail de contact Let's Encrypt |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `DB_TABLE_PREFIX` | base MariaDB (préfixe `oc_`) |
| `SMTP_USERNAME`, `SMTP_PASSWORD` | identifiants SMTP lus par FluentSMTP |

Constantes WordPress fixées par `docker-compose.prod.yml` (`WORDPRESS_CONFIG_EXTRA`) :
`WP_ENVIRONMENT_TYPE=production`, `DISALLOW_FILE_EDIT`, `FORCE_SSL_ADMIN`,
`WP_POST_REVISIONS=15`, `AUTOSAVE_INTERVAL=120`, `PCC_PRIVATE_DIR=/var/www/pcc-private`,
`FLUENTMAIL_SMTP_USERNAME` / `FLUENTMAIL_SMTP_PASSWORD` (lus dans les variables `SMTP_*`).
`WP_DEBUG` reste à `false` (variable `WORDPRESS_DEBUG` non définie). Les clés secrètes
(`AUTH_KEY`…) sont générées aléatoirement au premier démarrage et conservées dans
`wp-config.php`, dans le volume `wp_html`.

Les variables sont lues uniquement depuis `.env.production` grâce à `--env-file` ; le `.env`
local n'est jamais utilisé en production. **Ne jamais committer `.env.production`** (ignoré
par Git et exclu de l'image par `.dockerignore`).

### 9.3 Commandes de production

Toutes les commandes se lancent à la racine du dépôt cloné sur le serveur. Pour les raccourcir :

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
```

| Action | Commande |
|---|---|
| Vérifier la configuration | `dcp config -q` |
| Construire l'image et démarrer | `dcp up -d --build` |
| État | `dcp ps` |
| Journaux | `dcp logs -f --tail=100 wordpress` (ou `caddy`, `db`) |
| WP-CLI | `dcp run --rm wpcli wp plugin list` |
| Redémarrer un service | `dcp restart wordpress` |
| Arrêter (données conservées) | `dcp down` |

### 9.4 Volumes de production

| Volume | Contenu | À sauvegarder |
|---|---|---|
| `db_data` | base MariaDB | **oui** (export SQL) |
| `wp_html` | cœur WordPress, `wp-config.php` (clés secrètes), extensions tierces, traductions, médias | **oui** (`wp-config.php` et `wp-content`) |
| `pcc_private` | pièces jointes des demandes de devis (données personnelles) | **oui** |
| `caddy_data` | certificats TLS et compte ACME | facultatif (recréés automatiquement) |
| `caddy_config` | configuration interne de Caddy | non |

### 9.5 Mettre à jour le code en production

```bash
git pull
IMAGE_TAG=$(git rev-parse --short HEAD) dcp up -d --build
```

ou modifier `IMAGE_TAG` dans `.env.production`. Seul le conteneur `wordpress` est recréé ; le
nouvel entrypoint copie le thème et l'extension à jour dans le volume. Retour arrière : remettre
l'ancien `IMAGE_TAG` (l'image précédente reste disponible tant qu'elle n'est pas supprimée)
puis `dcp up -d`.

Le cœur WordPress et les extensions tierces se mettent à jour comme sur un hébergement
classique (administration ou `dcp run --rm wpcli wp core update`), car ils sont dans le volume
`wp_html`. Reconstruire l'image régulièrement (`dcp build --pull && dcp up -d`) pour recevoir
les correctifs de PHP et d'Apache.

### 9.6 Sauvegarde et restauration

```bash
./scripts/backup-docker-prod.sh           # crée backups/AAAA-MM-JJ_HHMM/
```

Le script exporte la base (`base.sql.gz`) et archive `wp-config.php`, `wp-content` (sans
`updraft/`, `cache/`, `upgrade/`) et `pcc-private` (`fichiers.tar.gz`), vérifie les archives
et supprime celles de plus de 14 jours (`KEEP_DAYS`). Les sauvegardes restent **sur le
serveur** : les copier ailleurs (voir [mise en ligne OVHcloud, § 8.1](ovhcloud-deployment.md#81-sauvegardes)).

Planification quotidienne (crontab de l'utilisateur qui gère Docker) :

```cron
30 3 * * * cd /opt/oasis-couleurs && ./scripts/backup-docker-prod.sh >> backups/backup.log 2>&1
```

Restaurer (remplace la base et les fichiers actuels) :

```bash
B=backups/AAAA-MM-JJ_HHMM
gunzip -c "$B/base.sql.gz" | dcp exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
dcp exec -T wordpress tar -C /var/www -xzf - < "$B/fichiers.tar.gz"
dcp restart wordpress
```

### 9.7 Ce qui n'est jamais en production

phpMyAdmin, Mailpit, `config/mu-plugins/oc-local-mailpit.php`, `WP_DEBUG`, les ports 3306,
8080, 8081 et 8025, et les mots de passe du `.env` local. Pour consulter la base ponctuellement :
`dcp exec db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'`, ou un
tunnel SSH vers un outil local, jamais un port publié.

---

## 10. Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| `bind: address already in use` au démarrage | port 8080, 8081 ou 8025 déjà pris | changer `WP_PORT`, `PMA_PORT` ou `MAILPIT_PORT` dans `.env` |
| `wordpress` reste en attente | `db` pas encore *healthy* (premier démarrage : 20 à 60 s) | `docker compose logs db` |
| « Erreur lors de la connexion à la base de données » après changement de `DB_PASSWORD` | MariaDB ne lit les variables `MARIADB_*` qu'à la **création** du volume | remettre l'ancien mot de passe, ou le changer dans MariaDB (`ALTER USER`), ou réinitialiser (§ 6.8) |
| `bootstrap.sh` boucle sur « Attente de WordPress… » | conteneur `wordpress` arrêté ou en erreur | `docker compose ps`, `docker compose logs wordpress` |
| `wp plugin install` échoue | pas d'accès à wordpress.org (proxy, pare-feu) | vérifier la connexion du poste ; `docker compose run --rm wpcli wp cli info` |
| Fichiers créés par WP-CLI non modifiables | `wpcli` lancé en root | relancer sans `--user root` ; `docker compose exec wordpress chown -R www-data:www-data /var/www/html/wp-content` |
| Modifications du thème invisibles | cache navigateur | Ctrl+F5 ; vérifier le montage : `docker compose exec wordpress ls -la /var/www/html/wp-content/themes/oasis-couleurs` |
| E-mails absents de Mailpit | `WP_ENVIRONMENT_TYPE` différent de `local`, ou extension SMTP active qui prend la main | vérifier `docker compose run --rm wpcli wp eval 'echo wp_get_environment_type();'` |
| Windows : `bootstrap.sh` : `bad interpreter` ou `\r` | fins de ligne Windows | lancer depuis WSL ; `git config core.autocrlf input` puis recloner |
| Production : certificat non obtenu | DNS ne pointe pas vers le serveur, ports 80/443 fermés | `dcp logs caddy` ; vérifier DNS et pare-feu ([OVHcloud, § 7](ovhcloud-deployment.md#7-variante-c--docker-sur-vps-ou-public-cloud)) |
| Production : « trop de redirections » | proxy supplémentaire devant Caddy (CDN) | Caddy doit recevoir le trafic directement, ou régler le CDN en « Full (strict) » |
| Production : formulaires bloqués « trop d'envois » pour tous | adresse IP réelle non transmise | vérifier dans `dcp logs wordpress` que les IP des visiteurs (pas celle de Caddy) apparaissent ; ne pas retirer `mod_remoteip` |
