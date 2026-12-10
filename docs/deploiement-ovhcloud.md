# Mise en ligne sur OVHcloud avec FileZilla

*English version: [en/deploiement-ovhcloud.md](en/deploiement-ovhcloud.md)*

Ce guide explique comment passer du site local (Docker ou XAMPP) au site public
**https://oasiscouleurs.com** sur un hébergement web OVHcloud, avec FileZilla Client
pour les fichiers et phpMyAdmin (ou la console OVHcloud) pour la base de données.

Il suit les 7 étapes du cahier des charges (§ 15). Avant de commencer, lire aussi la
[liste de contrôle avant la mise en ligne](checklist-mise-en-ligne.md).

Les noms de menus de l'espace client OVHcloud sont ceux de sa documentation en
décembre 2026 ; ils peuvent changer légèrement. Les liens vers la documentation
officielle sont donnés à la fin.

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
> séparément (§ 8).

---

## 1. Ce qu'il faut avant de commencer

| Élément | Où le trouver |
|---|---|
| Accès à l'espace client OVHcloud | https://www.ovhcloud.com/fr/ → Espace client |
| Un hébergement web OVHcloud actif (offre Perso, Pro ou supérieure) | Web Cloud > Hébergements web |
| Le domaine `oasiscouleurs.com` (chez OVHcloud ou ailleurs) | Web Cloud > Noms de domaine |
| Une adresse e-mail sur le domaine, pour l'envoi des notifications (ex. `contact@oasiscouleurs.com`) | Web Cloud > E-mails (MX Plan inclus avec l'hébergement) |
| FileZilla **Client** (gratuit, GPL) | https://filezilla-project.org/ — prendre le *Client*, pas le *Server* |
| Le site local terminé et testé | [installation locale](local-setup.md) |

**Quelle offre ?** Toutes les offres conviennent. Les offres **Pro** et supérieures donnent
en plus un accès **SSH**, utile mais pas indispensable : tout ce guide se fait sans SSH.

---

## 2. Étape 1 – Préparer le site en local

1. Le site local fonctionne : `docker compose up -d` puis http://localhost:8080
   (ou XAMPP). Tests du dépôt au vert :
   ```bash
   php tests/unit.php && php tests/content.php
   ```
2. Faire la recette locale décrite dans [extension et thème, § 6](plugin-and-theme.md#6-tests)
   et [contenus et SEO, § 6](content-and-seo.md#6-vérifier).
3. **Nettoyer ce qui ne doit pas partir en ligne** :
   - *Oasis Couleurs > Demandes* : mettre à la corbeille puis supprimer définitivement les
     demandes de test (elles contiennent des données fictives et des fichiers de test) ;
   - *Oasis Couleurs > Contenus de démo* : masquer ou supprimer la démonstration si les
     vrais contenus sont prêts (voir la [liste de contrôle](checklist-mise-en-ligne.md)) ;
   - *Utilisateurs* : supprimer les comptes de test.
4. **Sauvegarde complète du local** : le script du § 3 en fait une automatiquement
   (`base-locale-sauvegarde.sql`). Sous XAMPP : exporter la base dans phpMyAdmin et copier
   le dossier `htdocs/oasis-couleurs` ailleurs.

---

## 3. Préparer le paquet de mise en ligne

### 3.1 Avec Docker (recommandé) : une commande

```bash
./scripts/prepare-ovh.sh                 # adresse finale par défaut : https://oasiscouleurs.com
./scripts/prepare-ovh.sh https://preprod.oasiscouleurs.com   # pour une préproduction
```

Le script crée `deploy/AAAA-MM-JJ_HHMM/` (dossier ignoré par Git) :

| Fichier | Rôle | Destination sur OVHcloud |
|---|---|---|
| `www/` | WordPress complet : cœur en français, GeneratePress, thème enfant, extensions, traductions, médias | contenu du dossier `www/` |
| `.ovhconfig` | version PHP 8.4, PHP-FPM | racine de l'hébergement, à côté de `www/` |
| `wp-config.php` | modèle **à compléter** (§ 7) | `www/wp-config.php` |
| `base-production.sql.gz` | base de données, adresses déjà remplacées | import (§ 8) |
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

### 3.2 Avec XAMPP : à la main

1. **Fichiers** : copier tout le dossier `htdocs/oasis-couleurs/` dans un dossier de travail,
   puis y supprimer `wp-config.php`, `wp-content/debug.log`, `wp-content/updraft/`,
   `wp-content/cache/` et `wp-content/uploads/pcc-private/`. Copier
   `config/production/htaccess-ovh` dans ce dossier sous le nom `.htaccess`
   (remplace celui du local), et préparer `config/production/ovhconfig` sous le nom
   `.ovhconfig` et `config/production/wp-config-ovh.php` sous le nom `wp-config.php`.
2. **Base** : phpMyAdmin local (http://localhost/phpmyadmin) > base `oasis_wp` > **Exporter** >
   méthode *Rapide*, format *SQL* > **Exporter**. Les adresses `http://localhost/oasis-couleurs`
   seront remplacées **après** l'import, sur le serveur (§ 8.4).

---

## 4. Étape 2 – Configurer OVHcloud

### 4.1 Associer le domaine à l'hébergement

*Web Cloud > Hébergements web > (votre hébergement) > onglet **Multisite***.

- Vérifier que `oasiscouleurs.com` **et** `www.oasiscouleurs.com` sont présents, avec le
  **dossier racine `www`**. Sinon : **Ajouter un domaine ou sous-domaine**, dossier `www`.
- Si le domaine est chez OVHcloud, cocher la configuration automatique de la zone DNS.

### 4.2 Vérifier les DNS

- Domaine chez OVHcloud : *Web Cloud > Noms de domaine > oasiscouleurs.com > Zone DNS* : les
  enregistrements `A` (et `AAAA`) de `oasiscouleurs.com` et `www` doivent pointer vers
  l'adresse IP de l'hébergement (onglet *Informations générales* de l'hébergement).
- Domaine chez un autre registraire : créer ces mêmes enregistrements chez lui.
- Une modification DNS peut prendre **jusqu'à 24 h** (souvent moins). Vérifier avec un outil
  gratuit comme https://www.whatsmydns.net/ (rechercher `oasiscouleurs.com`, type A).
- E-mail : garder (ou ajouter) les enregistrements **MX**, **SPF**, **DKIM** et **DMARC**
  proposés par OVHcloud, pour que les notifications du site ne partent pas en spam.

### 4.3 Activer le certificat SSL (HTTPS)

- Onglet **Multisite** : pour `oasiscouleurs.com` et `www.oasiscouleurs.com`, colonne SSL,
  choisir **Modifier** et cocher SSL (ou bouton **Activer le SSL** selon l'interface).
- Onglet **Informations générales** > *Certificat SSL* : **Commander un certificat** >
  certificat **Let's Encrypt** (gratuit, renouvelé automatiquement), ou **Régénérer** s'il
  existe déjà.
- Le certificat n'est délivré qu'une fois les DNS pointés vers l'hébergement (§ 4.2).
- Vérifier que https://oasiscouleurs.com affiche un cadenas avant d'activer la redirection
  HTTPS du § 9.1.

### 4.4 Créer (ou choisir) la base de données

*Onglet **Bases de données*** :

- **Créer une base de données** : type **MySQL** (ou MariaDB si proposé), version la plus
  récente proposée. Choisir un mot de passe fort (gestionnaire de mots de passe).
- Noter, dans un endroit sûr (jamais dans Git, jamais par e-mail) :
  **nom de la base**, **utilisateur**, **mot de passe**, **serveur** (colonne « Serveur » ou
  « Adresse », de la forme `xxxxxx.mysql.db`).
- Si une base existe déjà et contient un autre site : en créer une autre plutôt que de
  mélanger les tables.

### 4.5 Récupérer les identifiants SFTP

*Onglet **FTP-SSH*** :

- noter le **serveur FTP** (`ftp.clusterXXX.hosting.ovh.net`), l'**identifiant** et le
  **chemin du répertoire home** (utile au § 7.3) ;
- colonne **SFTP** de l'utilisateur : si « Désactivé », bouton **⋮ > Modifier** > *Protocoles
  de connexion* : **FTP et SFTP** (ou **FTP, SFTP et SSH** sur les offres Pro et plus) >
  **Valider**. SFTP est gratuit sur toutes les offres ;
- mot de passe oublié : **⋮ > Modifier le mot de passe**.

### 4.6 Version de PHP

Le fichier `.ovhconfig` du paquet règle **PHP 8.4** (moteur PHP-FPM, image `stable64`).
Il est envoyé au § 6. Pour vérifier ensuite : onglet *Informations générales*, ligne
« Version PHP globale », ou dans WordPress *Outils > Santé du site > Informations > Serveur*.

### 4.7 Adresse e-mail d'envoi

*Web Cloud > E-mails > oasiscouleurs.com* : créer (si besoin) l'adresse qui enverra les
notifications du site, par exemple `contact@oasiscouleurs.com`, avec un mot de passe fort.
Ce sera l'expéditeur des notifications de devis (§ 9.4).

---

## 5. Étape 3 – Connexion FileZilla

Dans FileZilla : **Fichier > Gestionnaire de sites > Nouveau site** (nom : *Oasis Couleurs –
OVHcloud*).

| Champ | Valeur |
|---|---|
| Protocole | **SFTP – SSH File Transfer Protocol** |
| Hôte | `ftp.clusterXXX.hosting.ovh.net` (onglet FTP-SSH, § 4.5) |
| Port | **22** (hébergement *Cloud Web* : le port indiqué dans l'onglet FTP-SSH) |
| Type d'authentification | Normale |
| Identifiant | l'identifiant FTP (§ 4.5) |
| Mot de passe | le mot de passe FTP |

Puis **Connexion**. À la première connexion, FileZilla affiche l'empreinte du serveur :
cocher *Toujours faire confiance à cet hôte* et valider.

- Si SFTP refuse la connexion, vérifier qu'il est bien activé (§ 4.5) et attendre quelques
  minutes. **Éviter le FTP simple (port 21, non chiffré)** : il transmet le mot de passe en
  clair.
- Ne pas laisser FileZilla mémoriser le mot de passe sur un ordinateur partagé
  (*Type d'authentification : Demander le mot de passe*).
- Réglage conseillé : *Édition > Paramètres > Transferts* : 2 transferts simultanés au
  maximum (évite les déconnexions sur hébergement mutualisé).

---

## 6. Étape 4 – Transférer les fichiers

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
5. Compléter `wp-config.php` (§ 7), puis l'envoyer dans `www/`.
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

## 7. Compléter `wp-config.php`

Ouvrir `deploy/…/wp-config.php` avec un éditeur de texte (VS Code, Notepad++ — pas Word).

### 7.1 Base de données

Remplacer `[nom-de-la-base]`, `[utilisateur-de-la-base]`, `[mot-de-passe-de-la-base]` et
`[serveur].mysql.db` par les valeurs notées au § 4.4. **Garder `$table_prefix = 'oc_';`** :
c'est le préfixe de la base exportée.

### 7.2 Clés secrètes

Ouvrir https://api.wordpress.org/secret-key/1.1/salt/ : la page affiche 8 lignes neuves.
Les copier à la place des 8 lignes `define( '…_KEY', '[à générer]' );` / `…_SALT`.

### 7.3 Pièces jointes des devis hors de `www` (recommandé)

Les fichiers envoyés avec les demandes de devis sont déjà protégés dans
`wp-content/uploads/pcc-private/`. Il est plus sûr de les ranger **hors du dossier public**
`www` :

1. Dans FileZilla, à la racine (à côté de `www`) : clic droit > *Créer un dossier* :
   `pcc-private`.
2. Chemin complet : **chemin du répertoire home** (onglet FTP-SSH, § 4.5) + `/pcc-private`,
   par exemple `/home/oasisxx/pcc-private`. On le retrouve aussi après installation dans
   *Outils > Santé du site > Informations > Répertoires et tailles* (emplacement de
   WordPress = `…/www` ; remplacer `www` par `pcc-private`).
3. Dans `wp-config.php`, retirer les `//` devant la ligne `define( 'PCC_PRIVATE_DIR', … );`
   et y mettre ce chemin.

À faire **avant** de recevoir les premières demandes réelles (sinon les fichiers déjà reçus
restent à l'ancien emplacement et doivent être déplacés à la main).

### 7.4 E-mail (SMTP)

Remplacer `[adresse-e-mail-ovh-complete]` et `[mot-de-passe-de-cette-adresse]` par l'adresse
créée au § 4.7 et son mot de passe. FluentSMTP les lira directement dans ce fichier (§ 9.4) :
le mot de passe n'est ainsi jamais stocké dans la base.

Enregistrer, envoyer le fichier dans `www/` (§ 6, point 5), puis **le supprimer du dossier
`deploy/`** ou ranger ce dossier en lieu sûr : il contient des mots de passe.

---

## 8. Étape 5 – Migrer la base de données

FileZilla **ne migre pas** la base. Elle s'importe séparément.

### 8.1 Importer le fichier

**Méthode A – console OVHcloud (la plus simple)** : *Hébergements web > onglet Bases de
données > ⋮ (ligne de la base) > **Importer un fichier*** > envoyer
`base-production.sql.gz` (formats acceptés : SQL, TXT, GZ). Cocher **Vider la base de données
avant l'import** si la base n'est pas neuve. Un e-mail confirme la fin de l'import.

**Méthode B – phpMyAdmin** : même menu **⋮ > Accéder à phpMyAdmin**, se connecter avec
l'utilisateur et le mot de passe de la base, choisir la base à gauche, onglet **Importer**,
choisir le fichier, **Importer**. Si le fichier dépasse la limite affichée par phpMyAdmin,
utiliser la méthode A.

### 8.2 Vérifier la connexion

Ouvrir https://oasiscouleurs.com (ou `http://` si le certificat n'est pas encore actif) :

| Ce qui s'affiche | Cause probable |
|---|---|
| La page d'accueil Oasis Couleurs | ✔ |
| « Erreur lors de la connexion à la base de données » | valeur erronée dans `wp-config.php` (§ 7.1) : serveur, nom, utilisateur ou mot de passe |
| L'écran d'installation de WordPress | mauvais `$table_prefix` (doit être `oc_`) ou import incomplet |
| Page OVHcloud « Site en construction » | `index.html` d'OVHcloud resté dans `www/` (le supprimer) |
| Erreur 500 | voir § 11 |

### 8.3 Vérifier les adresses

Se connecter à https://oasiscouleurs.com/wp-admin avec le compte administrateur du local,
puis :

- *Réglages > Général* : **Adresse web de WordPress** et **Adresse web du site** =
  `https://oasiscouleurs.com` ;
- ouvrir `/`, `/en/` et `/ar/`, cliquer quelques liens de menu et le sélecteur de langue :
  aucune adresse ne doit renvoyer vers `localhost` ;
- afficher le code source d'une page (Ctrl+U) et rechercher `localhost` : aucun résultat.

### 8.4 Remplacer les adresses sur le serveur (XAMPP, ou s'il reste `localhost`)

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
4. Refaire le § 8.3, puis **désactiver et supprimer** Better Search Replace.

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

## 9. Étape 6 – Mise en service

### 9.1 HTTPS

1. Vérifier que https://oasiscouleurs.com s'ouvre avec le cadenas (§ 4.3).
2. Dans FileZilla, modifier `www/.htaccess` (clic droit > *Afficher/Éditer*) : retirer les
   `# ` au début des 6 lignes du bloc « 1. Tout en HTTPS, sans www » (de `<IfModule…` à
   `</IfModule>`). Enregistrer, FileZilla propose de renvoyer le fichier : **Oui**.
3. Tester : `http://oasiscouleurs.com`, `http://www.oasiscouleurs.com` et
   `https://www.oasiscouleurs.com/en/` doivent arriver sur `https://oasiscouleurs.com/…`.

Si le site devient inaccessible (« trop de redirections »), remettre les `#` et vérifier le
certificat.

### 9.2 Permaliens

*Réglages > Permaliens* : vérifier « Titre de la publication » et cliquer **Enregistrer**
(même sans rien changer : cela régénère les règles). Puis ouvrir une page arabe, par exemple
https://oasiscouleurs.com/ar/ et une page de service : pas d'erreur 404.

### 9.3 Réglages de production

- *Réglages > Lecture* : **décocher** « Demander aux moteurs de recherche de ne pas indexer
  ce site » (le local l'avait coché). **À faire en dernier**, quand la
  [liste de contrôle](checklist-mise-en-ligne.md) est complète.
- *Réglages > Général* : e-mail d'administration = une adresse réelle et consultée.
- *Oasis Couleurs > Réglages* : e-mail de notification des demandes, coordonnées.

### 9.4 Notifications e-mail (FluentSMTP)

Sans réglage SMTP, les e-mails partent par la fonction mail de l'hébergement et finissent
souvent en spam. Extension retenue : **FluentSMTP** (gratuite, open source, sans version
payante).

1. *Extensions > Ajouter* : **FluentSMTP** > Installer > Activer.
2. *Réglages > FluentSMTP* > **Other SMTP** (*SMTP générique*) :

   | Champ | Valeur |
   |---|---|
   | From Email (expéditeur) | l'adresse du § 4.7, cocher *Force From Email* |
   | From Name | `Oasis Couleurs` |
   | SMTP Host | `smtp.mail.ovh.net` (`smtp.mail.ovh.ca` pour un compte OVHcloud Canada) |
   | SMTP Port | **465** |
   | Encryption | **SSL** |
   | Use Auto TLS | activé |
   | Authentication | Yes |
   | Access Keys Storage | **Access Keys in Config File** (identifiants lus dans `wp-config.php`, § 7.4) |

   (Si le port 465 est refusé : 587 avec *TLS* / STARTTLS.)
3. **Save Connection Settings**, puis onglet **Email Test** : envoyer un test à une adresse
   externe (Gmail, etc.). Vérifier qu'il arrive en boîte de réception, pas en spam.
4. Limites d'OVHcloud : environ 200 e-mails par heure et par adresse MX Plan. Largement
   suffisant pour des notifications de devis ; ne pas utiliser cette adresse pour une
   newsletter.

### 9.5 Tests fonctionnels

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

### 9.6 Sauvegardes

Avant l'ouverture au public : configurer UpdraftPlus et faire une **première sauvegarde
complète** ([sauvegarde et maintenance](sauvegarde-et-maintenance.md), § 2).

---

## 10. Étape 7 – Contrôle final et retour arrière

### 10.1 Contrôle final

- Ordinateur : Chrome ou Firefox, et Safari ou Edge.
- Mobile : un téléphone Android et un iPhone si possible, en FR et en AR.
- Outils gratuits : https://pagespeed.web.dev/ (performance, sur l'accueil et une page de
  service) ; https://validator.w3.org/ (balisage) ; https://www.ssllabs.com/ssltest/
  (certificat, note A attendue).
- Facultatif mais conseillé : déclarer le site dans **Google Search Console** et **Bing
  Webmaster Tools** (gratuits) et y envoyer `https://oasiscouleurs.com/sitemap.xml`.

### 10.2 Procédure de retour arrière

À garder à portée de main le jour de la mise en ligne.

| Situation | Que faire |
|---|---|
| Le site ne marche pas après la **première** mise en ligne | rien n'est perdu : le local et `base-locale-sauvegarde.sql` sont intacts. Corriger (§ 11) puis recommencer les § 6 à 8. Pour remettre la page d'attente : vider `www/` |
| Une **mise à jour** ou un **nouvel envoi de fichiers** casse un site déjà en ligne | restaurer la sauvegarde UpdraftPlus de la veille, ou l'espace de stockage d'OVHcloud (J-1, J-2, J-3, 1 ou 2 semaines) : [sauvegarde et maintenance, § 4](sauvegarde-et-maintenance.md#4-restaurer) |
| Une **erreur dans la base** (import raté, mauvais remplacement) | *Bases de données > ⋮ > Restaurer une sauvegarde* (sauvegardes automatiques d'OVHcloud) ou réimport du dernier export |

Règle d'or : **toujours une sauvegarde complète juste avant** une mise en ligne, une
mise à jour importante ou un nouvel envoi de fichiers.

### 10.3 Mises en ligne suivantes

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

## 11. Problèmes courants pendant la mise en ligne

| Symptôme | Solution |
|---|---|
| FileZilla : « Connection refused » / « Could not connect to server » | SFTP non activé (§ 4.5), mauvais hôte, port erroné ; attendre 5 min après un changement de mot de passe |
| FileZilla : « Authentication failed » | identifiant ou mot de passe FTP faux ; le réinitialiser dans l'onglet FTP-SSH |
| Erreur 500 | `.htaccess` mal modifié (renvoyer celui du paquet) ; `.ovhconfig` mal placé ou mal écrit ; fichier mal transféré (relancer les transferts échoués) |
| Erreur 403 sur tout le site | permissions : dossiers 705, fichiers 604 ; `www` en 705 |
| Page blanche | activer temporairement `WP_DEBUG_LOG` à `true` dans `wp-config.php`, recharger, lire `wp-content/debug.log`, puis remettre à `false` et supprimer le journal |
| Erreur 404 sur toutes les pages sauf l'accueil | `.htaccess` absent (fichier caché non envoyé) ; *Réglages > Permaliens > Enregistrer* |
| Pages anglaises ou arabes en 404 | *Réglages > Permaliens > Enregistrer* ; *Langues > Réglages > URL* : « La langue est déterminée par le nom du dossier » |
| Mise en page cassée, images manquantes | adresses `localhost` restantes (§ 8.4) ; vider le cache du navigateur |
| Import SQL : « #1273 – Unknown collation » | fichier non issu de `prepare-ovh.sh` : refaire l'export avec le script, ou remplacer `utf8mb4_uca1400_ai_ci` par `utf8mb4_unicode_520_ci` **dans le .sql non compressé** (seule modification de texte autorisée dans ce fichier) |
| Import SQL : « ERROR at line 1 » / « sandbox mode » | même cause : refaire l'export avec le script, ou supprimer la toute première ligne `/*M!999999\- enable the sandbox mode */` |
| Les e-mails n'arrivent pas | FluentSMTP > *Email Logs* pour voir l'erreur ; mot de passe de l'adresse ; port 465 SSL ou 587 TLS ; enregistrements SPF/DKIM |
| « Trop de redirections » | redirection HTTPS activée sans certificat valide (§ 9.1) |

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
