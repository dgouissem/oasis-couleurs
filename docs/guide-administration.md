# Guide d'administration des contenus

*English version: [en/administration-guide.md](en/administration-guide.md)*

Pour l'équipe d'Oasis Couleurs : comment modifier le site https://oasiscouleurs.com sans
connaissances en programmation. Tout se fait dans l'administration WordPress.

Détails techniques (champs, codes courts, sécurité) : [extension et thème](plugin-and-theme.md).
Sauvegardes et mises à jour : [sauvegarde et maintenance](sauvegarde-et-maintenance.md).

## 1. Se connecter

- Adresse : **https://oasiscouleurs.com/wp-admin**
- Identifiant et mot de passe personnels (un compte par personne, jamais partagé).
- Mot de passe oublié : lien « Mot de passe oublié ? » sur la page de connexion.

| Rôle | Peut faire | Pour qui |
|---|---|---|
| Administrateur | tout : réglages, extensions, utilisateurs | 1 ou 2 personnes |
| Éditeur | toutes les pages et fiches, médias, **demandes de devis** | l'équipe |
| Auteur / Contributeur | rien d'utile ici | à ne pas utiliser |

Ajouter quelqu'un : *Utilisateurs > Ajouter*, rôle **Éditeur**, case « Envoyer un e-mail » cochée.

## 2. Le tableau de bord

*Oasis Couleurs > Tableau de bord* (aussi en widget sur l'accueil de l'administration) :
nombre de demandes, nouvelles, en cours, en attente, les dernières reçues et des accès
rapides. Une pastille sur le menu **Oasis Couleurs** indique les nouvelles demandes.

## 3. Les demandes de devis et de contact

*Oasis Couleurs > Demandes*. Chaque envoi de formulaire (devis ou contact, dans les trois
langues) y est enregistré, même si l'e-mail de notification n'est pas parti.

1. Cliquer une demande : coordonnées, projet, service ou produit demandé, langue, date du
   consentement, **pièces jointes** (bouton Télécharger).
2. Changer le **statut** au fur et à mesure : *Nouvelle → En cours → En attente* (réponse du
   client attendue) *→ Traitée → Archivée*.
3. **Notes internes** : jamais visibles par le client.
4. Dans la liste : filtrer par statut ou par type (devis / contact), changer le statut de
   plusieurs demandes à la fois (*Actions groupées*).
5. Répondre au client depuis sa propre messagerie (l'adresse est sur la fiche).

Les pièces jointes sont des fichiers de clients : ne les ouvrir que si on en attend, et ne
jamais les transférer hors de l'entreprise. Durée de conservation et demandes RGPD :
[sauvegarde et maintenance, § 8](sauvegarde-et-maintenance.md#8-rgpd--demandes-et-données-personnelles).

E-mail qui reçoit les notifications : *Oasis Couleurs > Réglages*.

## 4. Modifier une page

*Pages* > survoler la page > **Modifier**. L'éditeur de blocs s'ouvre.

- Cliquer dans un texte pour le modifier ; **+** pour ajouter un bloc (paragraphe, titre,
  image, bouton…) ; les sections d'Oasis Couleurs sont dans **+ > Compositions >
  Oasis Couleurs** (bannière, méthode en 5 étapes, appel à l'action…).
- Un seul grand titre (H1) par page : le titre de la page. Les sections utilisent des titres
  H2, les sous-parties H3.
- Bouton **Enregistrer** (brouillon) ou **Mettre à jour** (en ligne). **Aperçu** pour voir
  avant de publier.
- Erreur ? Panneau de droite > **Révisions** pour revenir à une version précédente.

Pages existantes (dans chaque langue) : Accueil, À propos, Services, Produits,
Réalisations, Demander un devis, Contact, Mentions légales, Politique de confidentialité.
Les pages **Services**, **Produits** et **Réalisations** ont une introduction modifiable,
puis la liste s'affiche automatiquement.

**Texte entre [crochets]** (ex. `[Adresse physique à renseigner]`) : c'est une information
à compléter. Elle est **masquée** sur le site tant qu'elle reste entre crochets. La page porte
la mention « À compléter » dans la liste *Pages*. Remplacer le crochet entier par la vraie
information.

## 5. Les services

Menu **Services**. Huit services sont déjà rédigés dans les trois langues.

| Champ | Où | Affiché |
|---|---|---|
| Titre | en haut | nom du service |
| Extrait | panneau de droite | description courte sur les cartes |
| Contenu | éditeur | description détaillée |
| Image mise en avant | panneau de droite | image de la carte et de la fiche |
| Galerie d'images, caractéristiques, options disponibles, délai indicatif, tarif | encadré sous l'éditeur | sur la fiche |

**Tarif** : laisser **vide** pour afficher « Tarif sur devis ». N'écrire un prix que s'il est
réel et à jour. **Délai** : écrire un délai réel ou laisser vide.

Ordre d'affichage : champ **Ordre** (panneau *Attributs*) ; le plus petit en premier.

## 6. Les produits

Menu **Produits** : comme les services, plus :

- **Catégorie de produits** (panneau de droite ; gérer la liste dans *Produits > Catégories*) ;
- **Service associé** : il sera présélectionné quand un client clique « Demander un devis »
  sur ce produit.

Les produits livrés sont des **exemples de démonstration** : les remplacer par les vrais
produits (§ 10).

## 7. Les réalisations (portfolio)

Menu **Réalisations** :

1. **Ajouter** : titre, texte de présentation (le besoin, la solution, le résultat),
   **image mise en avant** (obligatoire pour une belle grille) et galerie.
2. **Catégories de réalisations** (panneau de droite) : ce sont les **filtres** de la page
   Réalisations (Identité visuelle, Packaging…). Gérer la liste dans *Réalisations >
   Catégories*.
3. **Client** (facultatif) : seulement avec l'accord du client.
4. **Service associé** : crée le lien vers le service.
5. Décocher **Contenu de démonstration** sur un projet réel.

## 8. Les témoignages

Menu **Témoignages** : nom de la personne (titre), entreprise, photo, texte, date, note.
La case **Le client a autorisé la publication** doit être cochée, sinon le témoignage ne s'affiche
pas. Ne publier que des avis **réels**, avec l'accord écrit de leur auteur. Les deux
témoignages livrés sont des exemples à supprimer.

## 9. Les traductions (français, anglais, arabe)

Le site utilise **Polylang**. Chaque page ou fiche existe en trois exemplaires liés : un par
langue. On les modifie séparément.

- Dans les listes (*Pages*, *Services*…), les colonnes à drapeaux montrent les traductions :
  **crayon** = modifier la traduction existante, **+** = la créer.
- **Nouvelle page ou fiche** : la créer d'abord en **français**, la publier, puis cliquer
  **+** sous le drapeau anglais et le drapeau arabe. Le texte de la traduction s'ouvre
  **vide** (la copie du contenu est réservée à la version payante de Polylang) : y coller le
  texte traduit, vérifier l'image mise en avant, les catégories (dans la langue) et les
  champs de l'encadré sous l'éditeur, puis publier.
- Le panneau **Langues** de l'éditeur (à droite) indique la langue de la page et ses
  traductions.
- **Arabe** : l'éditeur passe de droite à gauche. Écrire normalement ; les nombres et
  adresses e-mail restent dans le bon sens.
- **Menus** : *Apparence > Menus* : un menu par langue (« Menu principal », « Pied de page –
  liens », « Pied de page – informations légales », chacun en FR / EN / AR). Penser à
  ajouter la nouvelle page dans les trois.
- **Slogan, adresse, horaires** : *Langues > Traductions*, rechercher le texte français et
  saisir l'anglais et l'arabe.
- **Textes de l'interface** (boutons, libellés des formulaires) : déjà traduits. Pour en
  changer un : extension gratuite **Loco Translate** (domaines `printing-company-core` et
  `oasis-couleurs`), ou demander à la personne qui maintient le code.

Une page sans traduction n'apparaît pas dans le sélecteur de langue de cette langue.

## 10. Contenus de démonstration

Produits, réalisations et témoignages livrés sont des **exemples** (ils affichent une mention
« démonstration » et ne sont pas référencés sur Google).

*Oasis Couleurs > Contenus de démo* :

- **Masquer** : ils disparaissent du site mais restent dans l'administration ;
- **Supprimer définitivement** : quand les vrais contenus sont en place.

Sur une fiche, décocher **Contenu de démonstration** la rend « réelle » (elle perd la
mention et redevient référençable).

## 11. Médias (images, documents)

*Médias > Ajouter*. Avant l'envoi : redimensionner à **2000 px** maximum de large et
préférer le format **WebP** ou JPEG (outil gratuit : https://squoosh.app/).

Pour chaque image, remplir **Texte alternatif** : une courte description de ce qu'on voit,
dans la langue de la page (« Cartes de visite pelliculées mat pour un cabinet d'architecte »).
C'est utile aux personnes malvoyantes et au référencement.

N'utiliser que des images dont Oasis Couleurs détient les droits (créations propres, photos
achetées ou libres de droits, réalisations clients avec accord).

## 12. Coordonnées, réseaux sociaux, logo, couleurs

- *Oasis Couleurs > Réglages* : e-mail, téléphone, adresse, horaires, liens des réseaux
  sociaux, e-mail de notification, limites des fichiers joints, antispam, RGPD. Un champ
  vide n'est pas affiché sur le site.
- *Apparence > Personnaliser > Identité du site* : logo, icône du site (favicon), titre,
  slogan (français ; anglais et arabe dans *Langues > Traductions*).
- *Oasis Couleurs > Apparence du site* : les **styles** du site (voir ci-dessous).

### Changer l'apparence du site (styles)

Un **style** regroupe tous les réglages visuels : couleurs, polices, taille du texte,
arrondis et forme des boutons, en-tête (fixe ou non, bouton « Obtenir un devis » et son
texte, sélecteur de langue, barre supérieure téléphone / e-mail), barre d'annonce
(promotion, fermeture exceptionnelle…), pied de page (slogan, coordonnées, réseaux, ligne
de copyright) et CSS additionnel. Les visiteurs voient le **style actif**.

Six styles prêts à l'emploi sont fournis : *Oasis Couleurs (CMJN)* (celui d'origine),
*Élégant (noir et blanc)*, *Convivial (arrondi, cyan)*, *Lisibilité renforcée*, et deux
chartes graphiques complètes, *Prestige (marine et or)* et *Nature (vert et kraft)*,
décrites dans [chartes-graphiques.md](chartes-graphiques.md). Un style prêt à l'emploi
ajouté par une mise à jour apparaît automatiquement dans la liste (sans être activé) ;
un style supprimé ne revient pas, sauf avec « Rajouter les styles prêts à l'emploi ».

1. *Oasis Couleurs > Apparence du site* : liste des styles avec leurs couleurs.
2. **Modifier** un style, ou **Dupliquer** puis modifier la copie (conseillé : on garde
   l'original intact).
3. **Aperçu** (ou « Enregistrer et prévisualiser ») : le site s'ouvre avec ce style, **vous
   seul** le voyez (une heure au maximum). Un bandeau en bas de l'écran propose « Activer
   ce style » ou « Quitter l'aperçu ».
4. **Activer** : tout le monde voit le nouveau style immédiatement. Pour revenir en
   arrière, il suffit de réactiver l'ancien style.
5. **Exporter / Importer** : un style se sauvegarde dans un fichier `.json` et se recharge
   sur un autre site (par exemple de la copie locale vers le site en ligne).

Le style actif se règle aussi avec aperçu en direct dans *Apparence > Personnaliser >
Apparence du site*. Un avertissement s'affiche si une couleur de lien ou de bouton rend le
texte difficile à lire. Les textes libres (texte du bouton, annonce, copyright, ligne sous
le logo provisoire) se traduisent en anglais et en arabe dans *Langues > Traductions*
(groupe « Oasis Couleurs – Apparence du site »).

## 13. Référencement (SEO)

Sous l'éditeur de chaque page ou fiche, l'encadré **The SEO Framework** :

- **Titre** : 50 à 60 caractères, le sujet de la page (« | Oasis Couleurs » est ajouté seul) ;
- **Méta-description** : 120 à 160 caractères, donne envie de cliquer ;
- **Redirection 301** : si une page est remplacée, y mettre l'adresse de la nouvelle.

Chaque langue a ses propres titre et description. Le plan du site
(https://oasiscouleurs.com/sitemap.xml) et les liens entre langues (`hreflang`) sont
générés automatiquement.

Changer l'adresse (slug) d'une page déjà publiée lui fait perdre son référencement :
l'éviter, ou ajouter une redirection depuis l'ancienne adresse.

## 14. Bonnes pratiques

- **Ne jamais inventer** prix, délais, chiffres, coordonnées ou avis clients sur le site.
- Faire relire les textes en anglais et en arabe par une personne qui maîtrise la langue.
- Sauvegarde avant toute modification importante (*Réglages > Sauvegardes UpdraftPlus >
  Sauvegarder maintenant*).
- Les mises à jour de WordPress et des extensions sont faites par l'administrateur
  ([sauvegarde et maintenance, § 6](sauvegarde-et-maintenance.md#6-mises-à-jour)).
