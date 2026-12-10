# Extension `printing-company-core` et thème enfant `oasis-couleurs` (étape 2)

*English version: [../en/plugin-and-theme.md](../en/plugin-and-theme.md)*

Ce document décrit ce que font l'extension métier et le thème enfant, comment
les utiliser dans l'administration, et comment les tester en local.

## 1. Démarrage en local

```bash
docker compose up -d
./scripts/bootstrap.sh     # installe WordPress, GeneratePress, Polylang… puis « wp pcc languages » et « wp pcc seed »
```

`wp pcc seed` importe les contenus en français, anglais et arabe (sans doublon si on le
relance). Le détail est dans [contenus et SEO](content-and-seo.md) (étape 3).

Le même import existe dans l'administration : *Oasis Couleurs > Contenus de démo*.

## 2. Ce que contient l'extension

| Élément | Où dans l'administration | Détails |
|---|---|---|
| Services (`services`) | menu **Services** | titre, extrait (description courte), contenu (description détaillée), image principale, galerie, caractéristiques, options, délai indicatif, tarif |
| Produits (`products`) | menu **Produits** | idem + catégorie de produits + service associé (prérempli dans le devis) |
| Réalisations (`portfolio`) | menu **Réalisations** | catégories filtrables, client (facultatif), galerie, service associé |
| Témoignages (`testimonials`) | menu **Témoignages** | nom (titre), entreprise, photo, texte, date, note facultative, **autorisation de publication** (obligatoire pour l'affichage) |
| Demandes (`quote_requests`) | *Oasis Couleurs > Demandes* | demandes de devis **et** messages de contact, avec statuts |
| Tableau de bord | *Oasis Couleurs > Tableau de bord* + widget du tableau de bord WordPress | nombre de demandes, nouvelles, en cours, en attente, dernières demandes, accès rapides |
| Réglages | *Oasis Couleurs > Réglages* | coordonnées, réseaux sociaux, e-mail de notification, page de devis, limites des fichiers, anti-spam, démo, RGPD |
| Apparence du site | *Oasis Couleurs > Apparence du site* | styles commutables : couleurs, polices, formes, en-tête, pied de page, barre d'annonce (voir § 4) |

### Règles « ne jamais inventer »

- **Tarif** vide → le site affiche « Tarif sur devis ». Aucun prix n'est saisi par défaut.
- Toute valeur encore entre **[crochets]** (ex. `[Numéro de téléphone à renseigner]`,
  `[Délai à confirmer]`) est un emplacement à compléter : elle est **masquée sur le site
  public** et signalée « À compléter » dans l'administration.
- Les exemples de produits « à confirmer » du service *Impression à la demande*
  (T-shirts, mugs…) sont saisis entre crochets : ils restent masqués tant qu'ils ne sont
  pas confirmés.
- Les réalisations de démonstration affichent toujours « Exemple de présentation – projet
  de démonstration » ; les témoignages de démonstration affichent « Exemple de témoignage –
  à remplacer par un avis client authentique ».

### Masquer ou supprimer la démonstration avant la mise en ligne

*Oasis Couleurs > Contenus de démo* : **Masquer** (les éléments restent dans
l'administration) ou **Supprimer définitivement**. En ligne de commande :
`wp pcc demo hide`, `wp pcc demo delete`.

## 3. Formulaires

Codes courts (bloc « Code court ») : `[pcc_quote_form]`, `[pcc_contact_form]`,
`[pcc_services]`, `[pcc_products category="slug"]`, `[pcc_portfolio number="6" filter="yes" more="yes"]`,
`[pcc_testimonials]`, `[pcc_contact_info]`, `[pcc_social_links]`.

- Champs, libellés, message de confirmation et message d'erreur : ceux du cahier des
  charges, traduits en français, anglais et arabe.
- Le bouton « Demander un devis » d'un produit ouvre la page de devis avec le **produit et
  son service présélectionnés** (`?pcc_product=ID`).
- Chaque demande est **enregistrée en base** (statut « Nouvelle ») puis un **e-mail** est
  envoyé à l'adresse de notification (ou à l'e-mail de l'administrateur). Si l'e-mail
  échoue, la demande reste enregistrée et l'échec est signalé sur sa fiche.
- Statuts : Nouvelle, En cours, En attente, Traitée, Archivée (sur la fiche ou en action
  groupée dans la liste). Notes internes jamais visibles par le client.

### Sécurité

- Nonces WordPress, validation et nettoyage côté serveur de chaque champ, échappement à
  l'affichage, requêtes via l'API WordPress (préparées).
- Anti-spam sans service externe : champ piège invisible, délai minimal de 3 s (horodatage
  signé), limite d'envois par heure et par visiteur (adresse IP hachée, conservée 1 h).
- Pièces jointes : liste blanche d'extensions (pdf, jpg, jpeg, png, webp, tif, tiff, svg,
  ai, eps, psd, docx, odt) **et** contrôle du type réel du fichier, taille maximale
  (10 Mo par défaut), 5 fichiers maximum. Les fichiers sont renommés au hasard, sans
  extension, dans `wp-content/uploads/pcc-private/` protégé par `.htaccess`
  (Apache/OVHcloud). Ils ne sont téléchargeables que depuis l'administration, par un
  administrateur ou un éditeur, toujours en téléchargement (jamais affichés).
- Recommandé en production : stocker ces fichiers **hors du dossier `www`** en ajoutant
  dans `wp-config.php` : `define( 'PCC_PRIVATE_DIR', '/homez.xxx/votrecompte/pcc-private' );`
  (chemin exact : [mise en ligne, § 5.7.3](ovhcloud-deployment.md#573-pièces-jointes-des-devis-hors-de-www-recommandé)).
- Seuls les administrateurs et éditeurs voient les demandes (capacités dédiées).

### RGPD

- Case de consentement obligatoire avec lien vers la politique de confidentialité ;
  date du consentement et texte accepté enregistrés avec la demande.
- *Outils > Exporter / Effacer les données personnelles* : les demandes liées à une adresse
  e-mail sont exportées ou supprimées (avec leurs fichiers).
- Texte proposé pour la politique de confidentialité dans *Réglages > Confidentialité*.
- Suppression automatique optionnelle des demandes traitées/archivées après N mois
  (*Réglages*, 0 = désactivé). La durée est à décider par Oasis Couleurs.
- À la désinstallation, rien n'est supprimé sauf si l'option correspondante a été cochée.

## 4. Thème enfant

- **Logo** : *Apparence > Personnaliser > Identité du site*. Sans image, un **logo
  provisoire** s'affiche (palmier CMJN + nom du site + « Design & Print », modifiable).
  Favicon provisoire identique tant qu'aucune icône de site n'est définie.
- **Styles du site** (depuis la version 0.4.0) : *Oasis Couleurs > Apparence du site*. Le
  module `includes/class-theme-styles.php` de l'extension enregistre des **styles**
  (option `pcc_theme_styles`, 30 au maximum) que l'administrateur crée, duplique,
  prévisualise (lui seul, transitoire d'une heure), active, exporte et importe en JSON.
  Réglages d'un style : 6 couleurs, polices (Inter, Montserrat, Nunito, Playfair Display
  ou police système ; arabe : Noto Sans Arabic, Cairo, Noto Kufi Arabic ou système),
  taille du texte, graisse des titres, largeur du contenu, arrondis, forme des boutons,
  bande CMJN, en-tête fixe, bouton devis et son texte, sélecteur de langue, barre
  supérieure (téléphone / e-mail renseignés seulement), barre d'annonce, éléments du pied de
  page, ligne de copyright et CSS additionnel (réservé au droit `unfiltered_html`).
  Le style actif est aussi modifiable dans le Personnalisateur (panneau « Apparence du
  site », aperçu en direct) ; la section « Oasis Couleurs » du thème n'y apparaît plus
  quand l'extension est active. Au premier chargement, le style « Oasis Couleurs (CMJN) »
  reprend les couleurs et options déjà réglées dans le Personnalisateur. Styles prêts à
  l'emploi : 6, dont les chartes Prestige et Nature ([chartes graphiques](brand-guidelines.md)) ;
  la clé `seen` du stockage ajoute une seule fois aux sites existants ceux qui arrivent
  avec une mise à jour.
  Le thème lit les valeurs avec `oasis_couleurs_setting()` (→ `pcc_style_value()`) et
  `oasis_couleurs_text()` (→ `pcc_style_text()`, traduit par Polylang) puis les applique en
  variables CSS (`--oc-font`, `--oc-font-headings`, `--oc-font-size`, `--oc-heading-weight`,
  `--oc-radius`, `--oc-button-radius`…). Toutes les polices sont auto-hébergées (licence
  SIL OFL, fichiers Fontsource) ; le navigateur ne télécharge que celles du style actif.
  Sans l'extension, le thème garde ses réglages d'origine ci-dessous.
- **Couleurs** (thème seul, sans l'extension) : *Personnaliser > Oasis Couleurs* : cyan, magenta, jaune, noir (décors),
  couleur des boutons et des liens. Par défaut les boutons utilisent un magenta foncé
  `#C8056B` et les liens un cyan foncé `#0477B3` : le magenta et le cyan purs du logo
  n'atteignent pas le contraste minimal (4,5:1) sur fond blanc pour du texte. La couleur
  du texte des boutons (blanc ou noir) est choisie automatiquement pour rester lisible.
  Les mêmes couleurs sont proposées dans l'éditeur de blocs.
- **En-tête** : sélecteur de langue (Polylang : FR / EN / عربي) et bouton « Obtenir un
  devis » (masqué sur petit écran, il reste dans le menu et les pages). Les deux sont
  désactivables.
- **Pied de page** : nom et slogan (= slogan du site, traduisible par Polylang), menu
  « Pied de page – liens », coordonnées et réseaux sociaux **renseignés uniquement**,
  menu « informations légales », copyright avec l'année automatique.
- **Compositions de blocs** (*ajouter un bloc > Compositions > Oasis Couleurs*) avec les
  textes du cahier des charges : bannière d'accueil, présentation, expertises,
  méthode en 5 étapes, réalisations, témoignages, appel à l'action, engagements, et une
  « Page d'accueil complète ». Tout reste modifiable dans l'éditeur.
- **Polices** : Inter (latin) et Noto Sans Arabic par défaut, plus Montserrat, Nunito,
  Playfair Display, Cairo et Noto Kufi Arabic au choix dans les styles ; licence SIL OFL,
  hébergées sur le site (aucun appel à Google Fonts).

- **Arabe (RTL)** : WordPress passe en `dir="rtl"` / `lang="ar"` ; GeneratePress inverse sa
  mise en page, le thème utilise des propriétés CSS logiques et `rtl.css` gère la police
  arabe, l'absence d'espacement entre lettres, les champs e-mail/téléphone en LTR, etc.
- **Listes** : les services, produits et réalisations sont présentés sur des pages (Services,
  Produits, Réalisations) avec une introduction modifiable et traduite (depuis l'étape 3) ;
  les pages de catégories sont affichées en grille de cartes.
- Accessibilité : focus clavier visible, cibles tactiles ≥ 40 px, contrastes AA,
  animations désactivées si le visiteur le demande (`prefers-reduced-motion`).

![Apparence du site : liste des styles](../assets/apercu-apparence-styles.png)

## 5. Traductions

- Textes de l'interface : `languages/` de l'extension et du thème (`.po` modifiables avec
  Poedit ou l'extension gratuite Loco Translate). Français et arabe complets pour tout ce
  que voit un visiteur ; l'anglais est la langue source.
- Après modification d'un `.po` : `python3 tools/i18n/compile_mo.py chemin/fichier.po`.
  Après ajout de textes dans le code : `python3 tools/i18n/extract.py <dossier> <domaine> <fichier.pot>`.
- Coordonnées (adresse, horaires) : traduisibles dans *Langues > Traductions* (Polylang).
- Contenus (services, produits, pages) en anglais et arabe : voir [contenus et SEO](content-and-seo.md).

## 6. Tests

```bash
php tests/unit.php          # 79 vérifications sans WordPress (fichiers, formulaires, réglages, couleurs, styles)
php tests/content.php       # 600+ vérifications des contenus FR / EN / AR (étape 3)
```

Recette manuelle en local (à faire après `bootstrap.sh`) :

1. Envoyer une demande de devis avec un PDF et une image → la demande apparaît
   (*Oasis Couleurs > Demandes*), l'e-mail arrive dans Mailpit (http://localhost:8025),
   le fichier se télécharge depuis la fiche.
2. Essayer un fichier `.php` renommé en `.jpg` → refusé.
3. Ouvrir `http://localhost:8080/wp-content/uploads/pcc-private/` → accès refusé (403).
4. Changer le statut, ajouter une note, filtrer la liste par statut et par type.
5. Masquer la démo → produits, réalisations et témoignages fictifs disparaissent du site.
6. Renseigner le téléphone dans *Réglages* → il apparaît dans le pied de page.
7. Passer le site en arabe (/ar/) → affichage de droite à gauche.
8. *Apparence du site* : prévisualiser « Convivial », vérifier qu'une fenêtre de navigation
   privée montre toujours l'ancien style, activer, puis réactiver « Oasis Couleurs (CMJN) ».

Aperçus (approximatifs : générés sans GeneratePress, seulement avec les styles du thème
et de l'extension) : [français, ordinateur](../assets/apercu-fr-ordinateur.png) ·
[arabe, mobile](../assets/apercu-ar-mobile.png).
