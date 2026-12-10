# Installation de l'environnement de développement local

*English version: [../en/local-development-setup.md](../en/local-development-setup.md)*

Ce guide explique comment installer, configurer et lancer le site WordPress d'Oasis Couleurs
sur un ordinateur de développement, à partir d'un environnement vierge.

Trois méthodes sont possibles. Elles produisent le même site (mêmes extensions, même
préfixe de tables `oc_`, mêmes contenus FR / EN / AR) :

| Méthode | Pour qui | Guide |
|---|---|---|
| **Docker (recommandé)** | tout le monde : une commande, configuration identique pour toute l'équipe | [Déploiement Docker](docker-deployment.md) (résumé au § 4) |
| **Linux natif** (Apache + PHP + MariaDB installés sur la machine) | développeurs sous Debian / Ubuntu qui ne veulent pas de Docker | § 5 |
| **XAMPP** (Windows / macOS) | méthode prévue par le cahier des charges, sans ligne de commande obligatoire | § 6 |

Guides liés : [déploiement Docker](docker-deployment.md) ·
[mise en ligne OVHcloud](ovhcloud-deployment.md) ·
[extension et thème](../plugin-and-theme.md) · [contenus et SEO](../content-and-seo.md) ·
[schéma de la base de données](../database-schema.fr.md).

## Sommaire

1. [Ce que contient le dépôt](#1-ce-que-contient-le-dépôt)
2. [Différences entre local, Docker et production](#2-différences-entre-local-docker-et-production)
3. [Prérequis](#3-prérequis)
4. [Méthode A – Docker (recommandé)](#4-méthode-a--docker-recommandé)
5. [Méthode B – Linux natif (Debian / Ubuntu)](#5-méthode-b--linux-natif-debian--ubuntu)
6. [Méthode C – XAMPP (Windows / macOS)](#6-méthode-c--xampp-windows--macos)
7. [Référence de configuration](#7-référence-de-configuration)
8. [Compilation, tests et outils](#8-compilation-tests-et-outils)
9. [Vérifier que tout fonctionne](#9-vérifier-que-tout-fonctionne)
10. [Dépannage](#10-dépannage)

---

## 1. Ce que contient le dépôt

Le dépôt ne versionne **que le code propre au projet**. WordPress, le thème parent et les
extensions tierces sont installés à part et ne sont jamais modifiés.

| Élément | Emplacement | Versionné |
|---|---|---|
| Thème enfant `oasis-couleurs` | `wp-content/themes/oasis-couleurs/` | oui |
| Extension métier `printing-company-core` | `wp-content/plugins/printing-company-core/` | oui |
| Environnement Docker local | `docker-compose.yml`, `.env.example`, `config/php-uploads.ini`, `config/mu-plugins/` | oui |
| Script d'installation (Docker) | `scripts/bootstrap.sh` | oui |
| Mise en ligne | `scripts/prepare-ovh.sh`, `config/production/` | oui |
| Production Docker (VPS) | `Dockerfile`, `docker-compose.prod.yml`, `.env.production.example`, `config/production/docker/`, `scripts/backup-docker-prod.sh` | oui |
| Tests sans WordPress | `tests/unit.php`, `tests/content.php` | oui |
| Outils de traduction | `tools/i18n/` (Python 3, bibliothèque standard) | oui |
| Cœur WordPress, GeneratePress, Polylang, The SEO Framework, UpdraftPlus | installés depuis wordpress.org | non |
| `.env`, `wp-config.php`, médias, exports SQL, `deploy/`, `backups/` | propres à chaque machine | non (`.gitignore`) |

**Pas de Composer ni de Node.js dans le projet.** Le dépôt ne contient ni `composer.json`
ni `package.json` : les CSS et JavaScript du thème et de l'extension sont écrits à la main,
déjà prêts à servir, et les polices sont auto-hébergées dans le thème. Il n'y a donc
**aucune étape de compilation** des ressources. Composer n'est utile qu'en option, pour
lancer PHPCS (§ 8.3).

Extensions WordPress utilisées (toutes gratuites et libres, détail dans la
[note technique](../technical-brief.md)) :

| Extension / thème | Slug wordpress.org | Installée par `bootstrap.sh` | Rôle |
|---|---|---|---|
| GeneratePress (thème parent) | `generatepress` | oui | base du thème enfant |
| Polylang | `polylang` | oui | FR (racine), EN (`/en/`), AR (`/ar/`, RTL) |
| The SEO Framework | `autodescription` | oui | SEO, sitemap |
| UpdraftPlus | `updraftplus` | oui | sauvegardes |
| FluentSMTP | `fluent-smtp` | non : en local, les e-mails partent vers Mailpit (Docker) | envoi SMTP en production |

## 2. Différences entre local, Docker et production

| Point | Local natif (Linux / XAMPP) | Docker local (`docker-compose.yml`) | Production OVHcloud |
|---|---|---|---|
| Adresse | `http://oasis.test` ou `http://localhost/oasis-couleurs` | `http://localhost:8080` | `https://oasiscouleurs.com` |
| `WP_ENVIRONMENT_TYPE` | `local` | `local` | `production` |
| Débogage | `WP_DEBUG` + journal | `WP_DEBUG` + journal, `SCRIPT_DEBUG` | désactivé |
| E-mails | non envoyés (ou outil local au choix) | capturés par Mailpit | FluentSMTP + SMTP OVHcloud |
| Indexation moteurs | désactivée | désactivée | activée en dernier |
| Thème enfant / extension | lien symbolique ou copie depuis le dépôt | montés depuis le dépôt | copiés (FileZilla) ou intégrés à l'image Docker |
| Base de données | MariaDB / MySQL de la machine | conteneur MariaDB 11.8 | base OVHcloud (MySQL / MariaDB) ou conteneur MariaDB (VPS) |
| Pièces jointes des devis | `wp-content/uploads/pcc-private/` | idem | hors de `www/` (`PCC_PRIVATE_DIR`) |

## 3. Prérequis

### 3.1 Logiciels

| Logiciel | Version recommandée | Minimum | Obligatoire pour | Vérifier avec |
|---|---|---|---|---|
| Git | récente | 2.x | toutes les méthodes | `git --version` |
| Docker Engine + Compose v2 (ou Docker Desktop) | récente | Compose v2 (`docker compose`) | méthode A | `docker --version` et `docker compose version` |
| PHP | **8.4** (celle de l'image Docker et de la production) | 8.1 (exigence de l'extension et du thème) ; WordPress recommande 8.3 ou plus | méthodes B et C ; tests (§ 8) | `php -v` |
| MariaDB | **11.8** (comme Docker) | MariaDB 10.11 ou MySQL 8.4 (recommandations WordPress) | méthodes B et C | `mariadb --version` ou `mysql --version` |
| Apache | 2.4 avec `mod_rewrite` | 2.4 | méthodes B et C | `apache2 -v` (Linux) / panneau XAMPP |
| WordPress | dernière version stable (7.2 en décembre 2026) | 6.8 (`Requires at least` de l'extension et du thème) | toutes | *Tableau de bord > Mises à jour* ou `wp core version` |
| WP-CLI | dernière | 2.x | méthode B ; facultatif en C (inclus dans Docker) | `wp --info` |
| Python 3 | 3.10 ou plus | 3.8 | facultatif : outils de traduction (§ 8.2) | `python3 --version` |
| Composer | 2.x | 2.x | facultatif : PHPCS (§ 8.3) | `composer --version` |
| Node.js / npm | — | — | **non utilisé** par le projet | — |
| Nginx | — | — | **non utilisé** : Apache partout (local, Docker, OVHcloud) pour garder les mêmes règles `.htaccess` | — |

### 3.2 Extensions PHP

WordPress et l'extension métier ont besoin de : `mysqli`, `curl`, `dom`, `exif`,
`fileinfo` (contrôle du vrai type des fichiers joints aux devis : **obligatoire**),
`gd` ou `imagick` (miniatures), `intl`, `mbstring` (textes arabes), `openssl`, `xml`,
`zip`, `sodium`. `opcache` est recommandé. Pour lancer les tests (§ 8.3), le PHP en ligne de
commande doit avoir `gd` et `fileinfo`.

Vérifier :

```bash
php -m | grep -Ei 'mysqli|curl|dom|exif|fileinfo|gd|imagick|intl|mbstring|openssl|xml|zip|sodium|opcache'
```

L'image Docker `wordpress:php8.4-apache` fournit déjà toutes ces extensions.

### 3.3 Réglages PHP

Valeurs du projet (`config/php-uploads.ini`, identiques en production) :

```ini
upload_max_filesize = 16M
post_max_size = 20M
max_execution_time = 120
memory_limit = 256M
```

Elles permettent les pièces jointes du formulaire de devis (5 fichiers de 10 Mo par défaut,
réglable dans *Oasis Couleurs > Réglages*).

---

## 4. Méthode A – Docker (recommandé)

Résumé ; le guide complet (architecture, volumes, réinitialisation, validation) est
[Déploiement Docker](docker-deployment.md).

```bash
git clone https://github.com/dgouissem/oasis-couleurs.git
cd oasis-couleurs
cp .env.example .env          # puis changer les mots de passe dans .env
docker compose up -d
./scripts/bootstrap.sh        # sous Windows : lancer depuis Git Bash ou WSL
```

Résultat attendu : le script se termine par `✔ Prêt : http://localhost:8080 …`.

| Service | Adresse |
|---|---|
| Site | http://localhost:8080 |
| Administration | http://localhost:8080/wp-admin (identifiants `WP_ADMIN_USER` / `WP_ADMIN_PASSWORD` du `.env`) |
| phpMyAdmin | http://localhost:8081 |
| E-mails capturés (Mailpit) | http://localhost:8025 |

Le thème enfant et l'extension sont montés depuis le dépôt : toute modification est visible
immédiatement (recharger la page).

---

## 5. Méthode B – Linux natif (Debian / Ubuntu)

Exemple pour **Debian 13**, qui fournit PHP 8.4 et MariaDB 11.8 dans ses dépôts. Sur Ubuntu,
les noms de paquets sont les mêmes mais la version de PHP dépend de la version d'Ubuntu
(`apt-cache policy php` pour la connaître ; prendre au moins 8.1, idéalement 8.3 ou plus, et
adapter `8.4` dans les commandes).

### 5.1 Installer les logiciels

```bash
sudo apt update
sudo apt install -y git unzip curl apache2 mariadb-server \
  php8.4 libapache2-mod-php8.4 php8.4-mysql php8.4-curl php8.4-xml php8.4-mbstring \
  php8.4-intl php8.4-gd php8.4-imagick php8.4-zip php8.4-bcmath
sudo a2enmod rewrite headers expires
sudo systemctl enable --now apache2 mariadb
```

`fileinfo`, `exif`, `openssl`, `sodium`, `dom` et `opcache` sont inclus dans les paquets
`php8.4-common` / `php8.4-opcache` installés automatiquement. Vérifier avec la commande du § 3.2.

### 5.2 Installer WP-CLI

```bash
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
php wp-cli.phar --info
chmod +x wp-cli.phar
sudo mv wp-cli.phar /usr/local/bin/wp
wp --info
```

### 5.3 Récupérer le projet

```bash
mkdir -p ~/projets && cd ~/projets
git clone https://github.com/dgouissem/oasis-couleurs.git
```

### 5.4 Préparer la base de données

```bash
sudo mariadb <<'SQL'
CREATE DATABASE oasis_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'oasis_wp'@'localhost' IDENTIFIED BY '[mot-de-passe-local]';
GRANT ALL PRIVILEGES ON oasis_wp.* TO 'oasis_wp'@'localhost';
FLUSH PRIVILEGES;
SQL
mariadb -u oasis_wp -p -e 'SELECT VERSION();'   # doit afficher la version, sans erreur
```

### 5.5 Installer WordPress (français) et relier le code du dépôt

```bash
sudo mkdir -p /var/www/oasis.test
sudo chown "$USER":www-data /var/www/oasis.test
cd /var/www/oasis.test
wp core download --locale=fr_FR
wp config create --dbname=oasis_wp --dbuser=oasis_wp --dbpass='[mot-de-passe-local]' \
  --dbhost=localhost --dbprefix=oc_ --locale=fr_FR --extra-php <<'PHP'
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );
define( 'DISALLOW_FILE_EDIT', true );
PHP

# Code du projet : liens symboliques vers le dépôt (modifications visibles immédiatement)
ln -s ~/projets/oasis-couleurs/wp-content/themes/oasis-couleurs wp-content/themes/oasis-couleurs
ln -s ~/projets/oasis-couleurs/wp-content/plugins/printing-company-core wp-content/plugins/printing-company-core
```

Le préfixe **`oc_`** est obligatoire (cahier des charges § 14, et c'est celui attendu par les
scripts de mise en ligne).

### 5.6 Hôte virtuel Apache et domaine local

```bash
sudo tee /etc/apache2/sites-available/oasis.test.conf >/dev/null <<'APACHE'
<VirtualHost *:80>
    ServerName oasis.test
    DocumentRoot /var/www/oasis.test
    <Directory /var/www/oasis.test>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/oasis.test-error.log
    CustomLog ${APACHE_LOG_DIR}/oasis.test-access.log combined
</VirtualHost>
APACHE
sudo a2ensite oasis.test
echo '127.0.0.1 oasis.test' | sudo tee -a /etc/hosts
sudo apache2ctl configtest && sudo systemctl reload apache2
```

`AllowOverride All` est nécessaire : WordPress écrit ses règles de permaliens dans `.htaccess`.
Apache doit pouvoir lire les liens symboliques : votre dossier personnel doit être
traversable par `www-data` (`chmod o+x ~ ~/projets`), sinon utiliser une copie (§ 6, étape 6).

### 5.7 Réglages PHP

```bash
sudo cp ~/projets/oasis-couleurs/config/php-uploads.ini /etc/php/8.4/apache2/conf.d/90-oasis.ini
sudo systemctl reload apache2
php -r 'echo ini_get("upload_max_filesize"), PHP_EOL;'   # CLI ; pour Apache : Outils > Santé du site
```

### 5.8 Installer WordPress, les extensions et les contenus

Mêmes étapes que `scripts/bootstrap.sh`, lancées directement avec WP-CLI :

```bash
cd /var/www/oasis.test
wp core install --url=http://oasis.test --title="Oasis Couleurs" \
  --admin_user=oc-admin --admin_password='[mot-de-passe-admin]' \
  --admin_email=admin@example.test --skip-email
wp language core install fr_FR en_GB ar --activate=fr_FR
wp theme install generatepress
wp theme activate oasis-couleurs
wp plugin install polylang autodescription updraftplus --activate
wp plugin activate printing-company-core
wp rewrite structure '/%postname%/' --hard
wp pcc languages     # Polylang : français (racine), anglais (/en/), arabe (/ar/, RTL)
wp pcc seed          # pages, 8 services, catégories, menus, slogan, SEO + démonstration signalée
wp option update blog_public 0   # pas d'indexation en local
```

`wp pcc languages` et `wp pcc seed` sont les commandes d'initialisation du projet (fournies par
l'extension `printing-company-core`). Il n'y a **pas d'autre migration** : l'extension ne crée
aucune table, ses données sont dans les tables WordPress (voir
[schéma de la base](../database-schema.fr.md)).

### 5.9 Permissions des fichiers

```bash
cd /var/www/oasis.test
sudo chown -R "$USER":www-data .
find . -type d -exec chmod 775 {} +   # find et chown ne suivent pas les liens symboliques
find . -type f -exec chmod 664 {} +
chmod 640 wp-config.php
```

Apache (`www-data`) doit pouvoir écrire dans `wp-content/uploads/`, `wp-content/languages/`,
`wp-content/upgrade/` et `wp-content/plugins/` (mises à jour). Le code du dépôt (liens
symboliques) garde les permissions de votre dossier personnel.

Ouvrir http://oasis.test. Administration : http://oasis.test/wp-admin.

---

## 6. Méthode C – XAMPP (Windows / macOS)

1. Installer XAMPP avec PHP 8.1 ou plus (**8.4 conseillé**) depuis https://www.apachefriends.org/.
2. Démarrer **Apache** et **MySQL** (MariaDB) depuis le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin et créer une base `oasis_wp`
   (interclassement `utf8mb4_unicode_ci`) et un utilisateur dédié avec tous les droits sur
   cette base.
4. Télécharger WordPress en français sur https://fr.wordpress.org/download/
   et le décompresser dans `xampp/htdocs/oasis-couleurs/`.
5. Ouvrir http://localhost/oasis-couleurs et suivre l'installation :
   préfixe de tables **`oc_`** (pas `wp_`).
6. Cloner ce dépôt ailleurs, puis copier (ou lier) :
   - `wp-content/themes/oasis-couleurs` → `htdocs/oasis-couleurs/wp-content/themes/`
   - `wp-content/plugins/printing-company-core` → `htdocs/oasis-couleurs/wp-content/plugins/`

   Astuce Windows : un lien symbolique évite de recopier les fichiers à chaque modification
   (`mklink /D` dans une invite de commandes **administrateur**). macOS : `ln -s`.
7. Dans l'administration : installer le thème **GeneratePress**, puis activer
   **Oasis Couleurs** (thème enfant). Installer et activer **Polylang**,
   **The SEO Framework** et **UpdraftPlus**, puis **Printing Company Core**.
8. *Réglages > Permaliens* : « Titre de la publication ».
9. *Réglages > Lecture* : cocher « Demander aux moteurs de recherche de ne pas indexer ce site ».
10. Dans `wp-config.php`, ajouter avant « C'est tout » :
    ```php
    define( 'WP_ENVIRONMENT_TYPE', 'local' );
    define( 'WP_DEBUG', true );
    define( 'WP_DEBUG_LOG', true );
    define( 'WP_DEBUG_DISPLAY', false );
    define( 'DISALLOW_FILE_EDIT', true );
    ```
11. Réglages PHP : dans `xampp/php/php.ini`, mettre les valeurs du § 3.3, puis redémarrer
    Apache.
12. Langues et contenus : lancer `wp pcc languages` puis `wp pcc seed` avec WP-CLI
    (installer WP-CLI : https://wp-cli.org/), ou suivre [contenus et SEO](../content-and-seo.md).

**Facultatif : domaine local `oasis.test` avec XAMPP.**

1. Fichier `xampp/apache/conf/extra/httpd-vhosts.conf` (Windows) ou
   `/Applications/XAMPP/etc/extra/httpd-vhosts.conf` (macOS), ajouter (adapter le chemin) :
   ```apache
   <VirtualHost *:80>
       ServerName oasis.test
       DocumentRoot "C:/xampp/htdocs/oasis-couleurs"
       <Directory "C:/xampp/htdocs/oasis-couleurs">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
   (Sur macOS, vérifier que la ligne `Include etc/extra/httpd-vhosts.conf` de `httpd.conf`
   n'est pas commentée.)
2. Ajouter `127.0.0.1 oasis.test` dans le fichier hosts
   (`C:\Windows\System32\drivers\etc\hosts` en administrateur, ou `/etc/hosts` sous macOS).
3. Redémarrer Apache, puis remplacer l'adresse dans la base :
   `wp search-replace 'http://localhost/oasis-couleurs' 'http://oasis.test' --all-tables-with-prefix --precise`.

---

## 7. Référence de configuration

### 7.1 Variables du fichier `.env` (Docker local)

Lues par `docker-compose.yml`, `scripts/bootstrap.sh` et `scripts/prepare-ovh.sh`.
Modèle : `.env.example`. **Ne jamais committer `.env`.**

| Variable | Exemple | Rôle |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `oasis-couleurs` | préfixe des conteneurs et volumes |
| `DB_NAME`, `DB_USER` | `oasis_wp` | base et utilisateur MariaDB |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | `[mot-de-passe]` | mots de passe MariaDB (à changer) |
| `DB_TABLE_PREFIX` | `oc_` | préfixe des tables (ne pas utiliser `wp_`) |
| `WP_PORT`, `PMA_PORT`, `MAILPIT_PORT` | `8080`, `8081`, `8025` | ports publiés sur l'ordinateur |
| `WP_URL` | `http://localhost:8080` | adresse du site local (sert aussi au remplacement d'adresse de `prepare-ovh.sh`) |
| `WP_TITLE` | `"Oasis Couleurs"` | titre à l'installation |
| `WP_ADMIN_USER`, `WP_ADMIN_PASSWORD`, `WP_ADMIN_EMAIL` | `oc-admin`, `[mot-de-passe]`, `admin@example.test` | premier compte administrateur |

### 7.2 Constantes de `wp-config.php`

| Constante | Local | Production | Rôle |
|---|---|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` | base locale | base OVHcloud | connexion à la base |
| `$table_prefix` | `oc_` | `oc_` | préfixe des tables |
| `WP_ENVIRONMENT_TYPE` | `local` | `production` | active l'extension Mailpit en local (Docker) ; `staging` pour une préproduction |
| `WP_DEBUG`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY` | `true`, `true`, `false` | `false` | journal dans `wp-content/debug.log` |
| `SCRIPT_DEBUG` | `true` | absent | fichiers JS/CSS non minifiés du cœur |
| `DISALLOW_FILE_EDIT` | `true` | `true` | pas d'éditeur de code dans l'administration |
| `FORCE_SSL_ADMIN` | absent | `true` | administration en HTTPS |
| `SMTP_HOST`, `SMTP_PORT` | `mailpit`, `1025` (Docker seulement) | absent | lues par `config/mu-plugins/oc-local-mailpit.php` |
| `PCC_PRIVATE_DIR` | absent (défaut : `wp-content/uploads/pcc-private`) | chemin hors de `www/` | dossier privé des pièces jointes des devis |
| `FLUENTMAIL_SMTP_USERNAME`, `FLUENTMAIL_SMTP_PASSWORD` | absent | adresse e-mail et mot de passe SMTP | lus par FluentSMTP (« Access Keys in Config File ») |

### 7.3 Réglages propres au projet (dans l'administration)

- *Oasis Couleurs > Réglages* : coordonnées, e-mail de notification, limites des pièces jointes.
- *Oasis Couleurs > Apparence du site* : style actif (CMJN, Prestige, Nature…).
- *Langues* (Polylang) : français par défaut, URL « nom du dossier » (`/en/`, `/ar/`).
- Détails : [extension et thème](../plugin-and-theme.md), [guide d'administration](../guide-administration.md).

---

## 8. Compilation, tests et outils

### 8.1 Compilation des ressources

**Aucune.** Pas de `package.json`, pas de bundler : les fichiers de
`wp-content/themes/oasis-couleurs/assets/` et de l'extension sont servis tels quels. Après une
modification de CSS ou de JS, recharger la page (Ctrl+F5 pour ignorer le cache).

### 8.2 Traductions de l'interface

```bash
python3 tools/i18n/compile_mo.py wp-content/themes/oasis-couleurs/languages/fr_FR.po   # .po → .mo
python3 tools/i18n/extract.py <dossier> <domaine> <fichier.pot>                         # régénérer un .pot
```

### 8.3 Tests et contrôle de code

```bash
php tests/unit.php      # vérifications sans WordPress : fichiers joints, formulaires, réglages, couleurs, styles
php tests/content.php   # vérifications des contenus FR / EN / AR
```

Résultat attendu : `… checks, 0 failure(s)` pour chacun.

PHPCS (facultatif, normes WordPress) — le dépôt n'a pas de `composer.json`, installer
l'outil hors du dépôt :

```bash
composer global require --dev wp-coding-standards/wpcs dealerdirect/phpcodesniffer-composer-installer
~/.config/composer/vendor/bin/phpcs --standard=WordPress wp-content/plugins/printing-company-core wp-content/themes/oasis-couleurs
```

(Le chemin de `vendor/bin` dépend du système : `composer global config bin-dir --absolute`.)

---

## 9. Vérifier que tout fonctionne

1. La page d'accueil s'affiche en français ; `/en/` en anglais ; `/ar/` en arabe, de droite à
   gauche.
2. L'administration s'ouvre ; *Extensions* : Polylang, The SEO Framework, UpdraftPlus et
   Printing Company Core actives ; *Apparence > Thèmes* : Oasis Couleurs actif.
3. *Outils > Santé du site > Informations > Serveur* : PHP 8.1 ou plus ; « Taille maximale de
   téléversement » 16 Mo.
4. Faire la recette locale décrite dans [extension et thème, § 6](../plugin-and-theme.md#6-tests)
   (formulaire de devis, pièce jointe refusée, dossier privé en 403…).
5. `php tests/unit.php && php tests/content.php` : 0 échec.

---

## 10. Dépannage

### 10.1 Où regarder

| Journal | Docker | Linux natif | XAMPP |
|---|---|---|---|
| Erreurs PHP / WordPress | `docker compose exec wordpress tail -f /var/www/html/wp-content/debug.log` | `tail -f /var/www/oasis.test/wp-content/debug.log` | `htdocs/oasis-couleurs/wp-content/debug.log` |
| Serveur web | `docker compose logs -f wordpress` | `/var/log/apache2/oasis.test-error.log` | `xampp/apache/logs/error.log` |
| Base de données | `docker compose logs db` | `sudo journalctl -u mariadb` | `xampp/mysql/data/*.err` |

Tester la connexion à la base :

```bash
docker compose run --rm wpcli wp db check     # Docker
wp db check                                   # Linux natif / XAMPP avec WP-CLI
mariadb -u oasis_wp -p -h localhost oasis_wp -e 'SHOW TABLES;'
```

### 10.2 Problèmes courants

| Symptôme | Cause probable | Solution |
|---|---|---|
| « Erreur lors de la connexion à la base de données » | identifiants faux, MariaDB arrêtée | vérifier `wp-config.php` (ou `.env`) ; démarrer MariaDB ; `wp db check` |
| Écran d'installation de WordPress alors que la base existe | préfixe différent de `oc_` | corriger `$table_prefix` |
| Le thème Oasis Couleurs est « cassé » / absent | GeneratePress (parent) non installé | `wp theme install generatepress` |
| 404 sur toutes les pages sauf l'accueil | `mod_rewrite` absent ou `AllowOverride None` | `sudo a2enmod rewrite`, `AllowOverride All`, *Réglages > Permaliens > Enregistrer* |
| `/en/` ou `/ar/` en 404 | langues non configurées | `wp pcc languages` puis *Réglages > Permaliens > Enregistrer* |
| Pièces jointes refusées (« type de fichier ») pour des fichiers valides | extension PHP `fileinfo` absente | l'installer / l'activer dans `php.ini` |
| Envoi de gros fichiers impossible | limites PHP | valeurs du § 3.3 |
| Port 8080 déjà utilisé (Docker) | autre logiciel | changer `WP_PORT` dans `.env`, puis `docker compose up -d` |
| `bootstrap.sh` : « Fichier .env manquant » | `.env` non créé | `cp .env.example .env` |
| `bootstrap.sh` échoue sur `wp plugin install` | pas d'accès à wordpress.org | vérifier la connexion Internet ou le proxy |
| Liens symboliques ignorés (403) | dossier personnel non traversable par Apache | `chmod o+x ~ ~/projets`, ou copier les dossiers |
| Page blanche | erreur PHP fatale | lire `wp-content/debug.log` |
| E-mails absents (Docker) | Mailpit | ouvrir http://localhost:8025 ; vérifier `WP_ENVIRONMENT_TYPE` = `local` |

Plus de cas : [Déploiement Docker, § 10](docker-deployment.md#10-dépannage) et
[sauvegarde et maintenance, § 9](../sauvegarde-et-maintenance.md#9-problèmes-courants).
