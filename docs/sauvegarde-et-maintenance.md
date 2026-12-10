# Sauvegardes, restauration et maintenance

*English version: [en/backup-and-maintenance.md](en/backup-and-maintenance.md)*

Ce guide s'adresse à la personne qui entretient le site https://oasiscouleurs.com après sa
mise en ligne ([guide de mise en ligne](fr/ovhcloud-deployment.md)). Tout se fait avec des
outils gratuits : UpdraftPlus (gratuit), les sauvegardes incluses dans l'hébergement
OVHcloud, phpMyAdmin et FileZilla.

## 1. Ce qu'il faut sauvegarder

| Élément | Où | Contient |
|---|---|---|
| Base de données | MySQL/MariaDB OVHcloud | pages, services, produits, réalisations, témoignages, **demandes de devis**, traductions, menus, réglages, comptes |
| Médias | `www/wp-content/uploads/` | images et documents ajoutés dans *Médias* |
| Pièces jointes des devis | `pcc-private/` à côté de `www` (ou `www/wp-content/uploads/pcc-private/`) | fichiers envoyés par les clients (données personnelles) |
| Thème enfant et extension métier | `www/wp-content/themes/oasis-couleurs/`, `…/plugins/printing-company-core/` | **déjà sauvegardés dans Git** (dépôt GitHub) |
| WordPress, GeneratePress, extensions tierces | `www/` | se réinstallent depuis wordpress.org |
| `wp-config.php` | `www/` | mots de passe : en garder une copie dans un gestionnaire de mots de passe, **jamais dans Git** |

## 2. Trois niveaux de sauvegarde

### 2.1 Automatique chez OVHcloud (rien à faire)

- **Fichiers** : l'espace de stockage peut être restauré à **J-1, J-2, J-3, 1 semaine et
  2 semaines** (OVHcloud ne fournit rien de plus ancien). Inclut `pcc-private/`.
- **Base de données** : OVHcloud garde un historique de sauvegardes visible dans
  *Bases de données > ⋮ > Restaurer une sauvegarde* (avec la date de suppression de chacune).

Utile en dépannage, mais à ne pas considérer comme la seule sauvegarde : elle est au même
endroit que le site et ne remonte pas loin.

### 2.2 UpdraftPlus (sauvegarde principale, hors de l'hébergement)

*Réglages > Sauvegardes UpdraftPlus > onglet Réglages* :

| Réglage | Valeur conseillée |
|---|---|
| Planification des fichiers | **Hebdomadaire**, conserver **4** sauvegardes |
| Planification de la base de données | **Quotidienne**, conserver **14** sauvegardes |
| Stockage distant | **Google Drive** ou **Dropbox** (gratuits dans UpdraftPlus) sur un compte au nom d'Oasis Couleurs ; cliquer le lien d'autorisation après l'enregistrement |
| Fichiers à inclure | Extensions, Thèmes, Téléversements (cochés), Autres |
| Envoyer un rapport | e-mail de l'administrateur |

Puis **Enregistrer les modifications** et **Sauvegarder maintenant** (cocher base + fichiers)
pour vérifier que la sauvegarde arrive bien sur Google Drive / Dropbox.

**Attention :** si les pièces jointes des devis sont rangées hors de `www`
(`PCC_PRIVATE_DIR`, recommandé), UpdraftPlus ne les voit pas. Elles sont couvertes par
les sauvegardes OVHcloud (2 semaines) et par la copie mensuelle du § 2.3.

Le compte de stockage distant contient des données personnelles (demandes de devis) :
mot de passe fort et validation en deux étapes obligatoires.

### 2.3 Copie manuelle mensuelle (5 minutes)

Le premier lundi du mois, par exemple :

1. *Bases de données > ⋮ > Restaurer une sauvegarde > Historique* > **Télécharger** la
   dernière sauvegarde (ou phpMyAdmin > *Exporter* > *Rapide* > *SQL*) ;
2. FileZilla : télécharger `pcc-private/` et `www/wp-content/uploads/` ;
3. ranger le tout dans un dossier daté sur un disque externe ou un stockage chiffré, et
   supprimer les copies de plus de 12 mois.

## 3. Avant chaque intervention importante

Avant une mise à jour de WordPress ou d'extension, un nouvel envoi de fichiers ou une
modification de masse : **UpdraftPlus > Sauvegarder maintenant** (base + fichiers). La
version gratuite ne le fait pas automatiquement avant les mises à jour.

## 4. Restaurer

Choisir la méthode selon le problème, de la plus ciblée à la plus large.

### 4.1 Un contenu supprimé ou abîmé

- Page ou fiche modifiée par erreur : dans l'éditeur, panneau de droite > **Révisions** >
  choisir une version > **Restaurer cette révision**.
- Élément supprimé depuis moins de 30 jours : *Corbeille* de la liste concernée > **Restaurer**.

### 4.2 Site cassé après une mise à jour : UpdraftPlus

*Réglages > Sauvegardes UpdraftPlus > Sauvegardes existantes* > **Restaurer** sur la
sauvegarde voulue > cocher les éléments (souvent : Extensions et/ou Base de données) >
**Suivant** > **Restaurer**. La sauvegarde est récupérée sur Google Drive / Dropbox si
elle n'est plus sur le serveur.

### 4.3 Administration inaccessible

1. FileZilla : renommer `www/wp-content/plugins/` en `plugins-off` pour désactiver toutes les
   extensions (ou seulement le dossier de l'extension en cause), puis essayer de se
   connecter ; remettre le nom d'origine ensuite et réactiver une par une.
2. Si ce n'est pas suffisant : restauration OVHcloud.

### 4.4 Restauration OVHcloud (fichiers et/ou base)

- **Fichiers** : *Hébergements web > onglet FTP-SSH > Restaurer une sauvegarde* > choisir la
  date > **Restaurer**. Cela **remplace tout l'espace de stockage** par l'état de cette date
  (y compris les pièces jointes reçues depuis). Pour récupérer un seul fichier, se connecter
  plutôt en FTP avec l'identifiant suivi de `-snap0` (J-1), `-snap1` (J-2), `-snap2` (J-3),
  `-snap3` (1 semaine) ou `-snap4` (2 semaines) et télécharger seulement ce qu'il faut.
- **Base** : *Bases de données > ⋮ > Restaurer une sauvegarde* > choisir la date > restaurer.
  Les demandes de devis reçues **après** cette date sont perdues : les exporter avant
  (*Oasis Couleurs > Demandes*, ou noter leurs coordonnées).

### 4.5 Repartir de zéro (hébergement perdu, piratage)

1. Nouvel hébergement / base vides, § 5.4 du [guide de mise en ligne](fr/ovhcloud-deployment.md).
2. Installer WordPress en français, puis UpdraftPlus, le connecter au même Google Drive /
   Dropbox, **Récupérer les sauvegardes distantes**, et restaurer tout.
3. Ou : réinstaller à partir de Git + dernier export de base + dernière copie des médias
   (§ 5.6 à 5.9 du guide de mise en ligne).
4. Après un piratage : changer **tous** les mots de passe (WordPress, base, FTP, e-mail,
   espace client) et de nouvelles clés secrètes dans `wp-config.php`.

## 5. Tester la restauration (tous les 3 mois)

Le cahier des charges demande des procédures de restauration **testées**. Test sans risque,
sur l'ordinateur, avec l'environnement Docker du dépôt :

1. Télécharger depuis Google Drive / Dropbox la dernière sauvegarde UpdraftPlus complète
   (fichiers `…-db.gz`, `…-plugins.zip`, `…-themes.zip`, `…-uploads.zip`, `…-others.zip`).
2. En local : `docker compose up -d` puis http://localhost:8080/wp-admin > *Réglages >
   Sauvegardes UpdraftPlus* > **Envoyer des fichiers de sauvegarde** > choisir ces fichiers >
   **Restaurer** (tout cocher). UpdraftPlus remplace `https://oasiscouleurs.com` par
   `http://localhost:8080`.
3. Vérifier : accueil FR / EN / AR, une fiche service, les dernières demandes reçues, les
   médias.
4. Noter le résultat (date, sauvegarde testée, durée, problème éventuel) dans le tableau
   ci-dessous ou dans un fichier tenu par Oasis Couleurs.

| Date | Sauvegarde testée | Résultat | Par |
|---|---|---|---|
| | | | |

Les données personnelles des demandes se retrouvent alors sur l'ordinateur : supprimer
l'environnement local de test après (`docker compose down -v`).

## 6. Mises à jour

| Rythme | Quoi | Comment |
|---|---|---|
| Chaque semaine (10 min) | *Tableau de bord > Mises à jour* : WordPress, extensions, thèmes, traductions | sauvegarde (§ 3), puis mettre à jour **une chose à la fois** ; vérifier l'accueil FR / AR et le formulaire de devis après chaque extension importante |
| Mises à jour de sécurité | WordPress applique seul les mises à jour mineures (7.x.**y**) | laisser activé |
| Chaque mois | *Outils > Santé du site* : traiter les recommandations ; vérifier la version de PHP | |
| Chaque année | version de PHP (`.ovhconfig`, § 5.4.6 du guide de mise en ligne) | passer à la version supérieure proposée par OVHcloud **d'abord en local** (changer l'image dans `docker-compose.yml`), puis en ligne |

Ordre conseillé quand tout est à mettre à jour : extensions → thème parent → WordPress →
traductions. GeneratePress (thème parent) se met à jour sans risque : les personnalisations
sont dans le thème enfant.

**Ne jamais** modifier les fichiers de GeneratePress ou des extensions tierces : ils seraient
écrasés à la mise à jour. Toute personnalisation va dans le thème enfant ou dans
`printing-company-core`, via Git.

## 7. Sécurité au quotidien

- Un compte par personne, rôle minimal : **Éditeur** pour gérer contenus et demandes,
  **Administrateur** seulement pour les réglages (*Utilisateurs*).
- Mots de passe longs et uniques, dans un gestionnaire de mots de passe libre (Bitwarden,
  KeePassXC).
- Supprimer les comptes des personnes qui partent.
- Supprimer les extensions et thèmes désactivés inutiles (*Extensions*, *Apparence > Thèmes* :
  garder GeneratePress et Oasis Couleurs, un thème par défaut WordPress récent peut rester
  en secours).
- L'éditeur de fichiers de l'administration est désactivé (`DISALLOW_FILE_EDIT`) : c'est voulu.
- Antispam des formulaires intégré à l'extension (champ piège, délai minimal, limite par
  heure) : *Oasis Couleurs > Réglages*.
- Ne jamais installer d'extension « nulled » (version payante piratée).

## 8. RGPD : demandes et données personnelles

- Les demandes ne sont **jamais supprimées automatiquement** (choix d'Oasis Couleurs).
  La durée de conservation écrite dans la politique de confidentialité doit donc être
  **appliquée à la main** : une fois par trimestre, *Oasis Couleurs > Demandes*, filtrer par statut
  *Traitée* / *Archivée*, trier par date, sélectionner celles plus anciennes que cette durée, **Supprimer
  définitivement** (les pièces jointes sont supprimées avec la demande). Il est aussi
  possible d'activer la suppression automatique dans *Oasis Couleurs > Réglages* (nombre
  de mois, 0 = jamais).
- Une personne demande l'accès à ses données ou leur effacement : *Outils > Exporter les
  données personnelles* ou *Effacer les données personnelles*, saisir son e-mail, envoyer la
  demande de confirmation, puis traiter. Répondre dans le délai légal (un mois).
- Les sauvegardes contiennent aussi ces données : elles disparaissent à l'expiration des
  sauvegardes (§ 2).

## 9. Problèmes courants

| Problème | Solution |
|---|---|
| Les notifications de devis n'arrivent plus | *Réglages > FluentSMTP > Email Test* ; *Email Logs* pour l'erreur ; mot de passe de l'adresse e-mail changé ? (le mettre à jour dans `wp-config.php`). La demande reste toujours enregistrée dans *Oasis Couleurs > Demandes* |
| Un client dit que son envoi a échoué | taille ou type de fichier : limites dans *Oasis Couleurs > Réglages* ; trop d'envois depuis la même connexion (limite antispam par heure) |
| Une page affiche du texte d'une autre langue | la traduction n'existe pas : *Pages*, colonne du drapeau, **+** pour la créer ([guide d'administration](guide-administration.md), § 9) |
| Une page traduite renvoie une erreur 404 | *Réglages > Permaliens > Enregistrer* |
| L'arabe s'affiche de gauche à droite | *Langues* : la langue arabe doit avoir l'option « De droite à gauche » ; vider le cache du navigateur |
| Message « Le site rencontre des difficultés techniques » | WordPress envoie un e-mail à l'administrateur avec un lien de mode de récupération : l'ouvrir, désactiver l'extension en cause, puis § 4.2 |
| « Erreur lors de la connexion à la base de données » | mot de passe de la base changé dans l'espace client sans mettre à jour `wp-config.php` ; incident OVHcloud (https://www.status-ovhcloud.com/) |
| Site lent | images trop lourdes (les redimensionner à 2000 px maximum et préférer WebP avant l'envoi) ; extensions inutiles ; https://pagespeed.web.dev/ |
| Espace disque plein | UpdraftPlus garde des copies locales : en conserver moins (§ 2.2) ; supprimer les vieux fichiers de `wp-content/updraft/` |
| Mise à jour bloquée (« Briefly unavailable for scheduled maintenance ») | FileZilla : supprimer le fichier `www/.maintenance` |

## 10. Évolutions futures

Le site peut accueillir plus tard, sans dépendance payante obligatoire : une boutique et le
paiement en ligne (WooCommerce, gratuit), un espace client, le suivi des commandes, la
personnalisation de produits et des devis automatisés (en s'appuyant sur les types de
contenus et le module de devis de `printing-company-core`). Chacune de ces évolutions se
développe et se teste en local, puis se déploie comme au § 5.10.3 du guide de mise en ligne.

## Sources

- Restaurer l'espace de stockage OVHcloud : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/ftp-save-and-backup
- Récupérer une sauvegarde de base OVHcloud : https://docs.ovhcloud.com/fr/guides/web-cloud/web-hosting/sql-database-export
- UpdraftPlus : https://wordpress.org/plugins/updraftplus/ et https://teamupdraft.com/blog/updraftplus-releases-free-wordpress-migration-features/
