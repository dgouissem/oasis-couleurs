# Contenus français, anglais et arabe, et SEO (étape 3)

*English version: [../en/content-and-seo.md](../en/content-and-seo.md)*

Ce document explique ce que contient le site dans les trois langues, comment l'importer,
ce qui reste à compléter avant la mise en ligne, et comment le référencement est réglé.

## 1. Mise en place en local

```bash
./scripts/bootstrap.sh
# ou, sur un WordPress déjà installé, en deux commandes séparées :
wp pcc languages   # crée FR, EN, AR dans Polylang + réglages recommandés
wp pcc seed        # importe les contenus dans les trois langues
```

Dans l'administration : *Oasis Couleurs > Contenus de démo* → **1. Configurer les langues**,
puis **2. Importer les contenus**.

L'import peut être relancé sans risque : il ne crée aucun doublon et ne remplace jamais un
texte déjà modifié. Il ajoute seulement ce qui manque (par exemple une traduction supprimée).

## 2. Langues et adresses

| Langue | Adresse | Sens | Locale WordPress |
|---|---|---|---|
| Français (principale) | `https://oasiscouleurs.com/` | gauche → droite | `fr_FR` |
| Anglais | `https://oasiscouleurs.com/en/` | gauche → droite | `en_GB` (orthographe britannique du cahier des charges) |
| Arabe | `https://oasiscouleurs.com/ar/` | droite → gauche (`dir="rtl"`, `lang="ar"`) | `ar` |

Réglages Polylang appliqués : langue dans le dossier de l'URL, français sans préfixe, page
d'accueil à `/en/` et `/ar/` (et non `/en/home/`), **détection de la langue du navigateur
désactivée** (sinon les robots et les plans de site par langue peuvent être redirigés).

Limites de Polylang gratuit (connues, sans gêne pour le référencement) :

- la base des adresses des fiches n'est pas traduite : `/en/produits/custom-business-cards/` ;
- deux contenus ne peuvent pas avoir la même adresse dans deux langues : la page anglaise des
  services est donc `/en/our-services/` (la française est `/services/`) ;
- les adresses arabes sont en arabe (`/ar/خدماتنا/`) : lisibles dans le navigateur et meilleures
  pour la recherche en arabe ; elles apparaissent encodées (`%D8%AE…`) si on les copie dans
  certains logiciels, c'est normal.

## 3. Ce qui est importé dans chaque langue

| Contenu | Nombre | Statut |
|---|---|---|
| Pages : Accueil, À propos, Services, Produits, Réalisations, Demander un devis, Contact, Mentions légales, Politique de confidentialité | 9 × 3 | contenu initial |
| Services (fiches) | 8 × 3 | contenu initial, prêt à publier |
| Catégories de réalisations / de produits | 7 + 4, × 3 | contenu initial |
| Produits | 8 × 3 | **démonstration** |
| Réalisations | 4 × 3 | **démonstration** (mention « Exemple de présentation – projet de démonstration » toujours affichée) |
| Témoignages | 2 × 3 | **démonstration** (mention « Exemple de témoignage… » toujours affichée) |
| Menus principal, pied de page – liens, pied de page – informations légales | 3 × 3 | assignés par langue |
| Slogan du site | 3 | FR dans *Réglages > Général*, EN et AR dans *Langues > Traductions* |

Les traductions sont liées entre elles dans Polylang : le sélecteur de langue mène à la
même page dans l'autre langue, et chaque page reste modifiable séparément.

Sources des textes : section 20 du cahier des charges (FR et EN complets, AR pour le menu et
la page d'accueil) ; les autres textes arabes, et les textes anglais absents de la section 20,
ont été traduits à partir du français. Le slogan arabe est celui de la section 8 :
« امنح أفكارك الحياة، واطبع عالمك بالألوان. ».

Les textes sont rangés, par langue, dans
`wp-content/plugins/printing-company-core/includes/content/` (`fr.php`, `en.php`, `ar.php`).
Après l'import, on les modifie directement dans WordPress.

### Pages de liste

Services, Produits et Réalisations sont des **pages** (introduction modifiable, puis la grille)
et non plus des archives automatiques. Les pages utilisées par les boutons et liens du site
se règlent dans *Oasis Couleurs > Réglages > Pages du site* (page en français ; ses
traductions sont trouvées automatiquement).

## 4. Rien d'inventé, rien d'incomplet affiché

- Aucun prix, délai, coordonnée ou avis n'a été inventé. Les produits affichent « Tarif sur
  devis » / « Price on request » / « السعر عند الطلب ».
- Tout texte encore entre **[crochets]** avec une espace (ex. `[Adresse physique à renseigner]`,
  `[Retention period for requests to be defined by Oasis Couleurs]`) est **masqué sur le site
  public** : le paragraphe ou la ligne de liste qui le contient disparaît, et un titre resté
  sans contenu aussi. Dans *Pages*, ces pages portent la mention **« À compléter »**.
- Les produits et réalisations de démonstration sont en **noindex** (absents de Google et
  des plans de site). Dès qu'on décoche « contenu de démonstration » sur une fiche, elle
  redevient indexable automatiquement.

### À compléter par Oasis Couleurs avant la mise en ligne

1. **Mentions légales** (3 langues) : raison sociale et forme juridique, adresse du siège,
   numéro d'immatriculation, e-mail, téléphone, responsable de la publication. L'hébergeur
   est déjà complet (OVH SAS : forme, capital, RCS, siège, téléphone 1007), vérifié sur
   https://www.ovhcloud.com/fr/terms-and-conditions/ le 9 décembre 2026.
2. **Politique de confidentialité** (3 langues) : responsable du traitement et **durée de
   conservation des demandes** (les demandes ne sont jamais supprimées automatiquement ;
   la durée choisie doit être écrite ici).
3. *Oasis Couleurs > Réglages* : e-mail, téléphone, adresse, horaires, réseaux sociaux
   (adresse et horaires se traduisent ensuite dans *Langues > Traductions*).
4. Services : délais, formats livrables, nombre de propositions, exemples de produits
   « à confirmer » de l'impression à la demande.
5. Remplacer les produits, réalisations et témoignages de démonstration par des contenus
   réels, ou les masquer (*Oasis Couleurs > Contenus de démo*).
6. **Zone géographique desservie** : le cahier des charges demande d'adapter les mots-clés
   à la zone réellement desservie. Elle n'est pas connue : les titres et descriptions sont
   donc sans ville ni pays. Une fois la zone confirmée, l'ajouter dans les titres et
   descriptions SEO de l'accueil et des services.

## 5. Référencement (SEO)

| Élément | Qui s'en charge | Où le modifier |
|---|---|---|
| Titre SEO et méta-description de chaque page, service, produit, réalisation (3 langues) | rédigés par l'import | encadré *The SEO Framework* sous l'éditeur |
| Balise canonique, Open Graph, données structurées (site, organisation, fil d'Ariane) | The SEO Framework | *SEO > Réglages* |
| `hreflang` (fr, en, ar) | Polylang | automatique pour chaque contenu traduit |
| `hreflang="x-default"` | extension `printing-company-core` | pointe vers la version française |
| Plan de site XML | The SEO Framework (un par langue) | `https://oasiscouleurs.com/sitemap.xml`, liens par langue dans *SEO > Réglages > Plan du site* |
| `robots.txt` | WordPress + The SEO Framework | généré automatiquement |
| Redirections d'une page | The SEO Framework | champ « Redirection 301 » de la page |
| Hiérarchie des titres | contenus importés | un seul H1 par page (le titre), sections en H2 |
| Textes alternatifs des images | à saisir | *Médias*, champ « Texte alternatif » (à faire en ajoutant les vraies photos) |

Les titres SEO sont courts : The SEO Framework ajoute « | Oasis Couleurs » à la fin (sauf
sur l'accueil, dont le titre contient déjà le nom). Les descriptions font entre 70 et 160
caractères (vérifié par `php tests/content.php`).

En local, l'indexation est désactivée (`blog_public = 0`) : à réactiver à la mise en ligne
(*Réglages > Lecture*), étape 4.

## 6. Vérifier

```bash
php tests/content.php   # mêmes contenus dans les 3 langues, adresses uniques, longueurs SEO,
                        # aucun prix / téléphone / e-mail inventé, balisage des blocs valide,
                        # masquage des [crochets], x-default
php tests/unit.php      # formulaires, fichiers, réglages (étape 2)
```

Recette dans le WordPress local après `bootstrap.sh` :

1. `/`, `/en/`, `/ar/` : textes dans la bonne langue, arabe de droite à gauche, sélecteur de
   langue qui mène à la même page traduite.
2. Code source d'une page : `<link rel="alternate" hreflang="fr|en|ar|x-default">`, titre et
   méta-description de la langue.
3. `/sitemap.xml` : pas de produit ni de réalisation de démonstration.
4. Page Mentions légales : aucune ligne entre crochets visible ; dans *Pages*, mention
   « À compléter ».
5. *Langues > Traductions* : slogan anglais et arabe renseignés.
6. Bouton « Demander un devis » d'un produit anglais → formulaire anglais avec le produit
   présélectionné.
