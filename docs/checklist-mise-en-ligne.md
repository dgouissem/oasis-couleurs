# Liste de contrôle avant la mise en ligne

*English version: [en/go-live-checklist.md](en/go-live-checklist.md)*

À imprimer ou copier, et cocher dans l'ordre. Les références renvoient au
[guide de mise en ligne](fr/ovhcloud-deployment.md) (MEL), au [guide d'administration](guide-administration.md)
(ADM), au guide [sauvegarde et maintenance](sauvegarde-et-maintenance.md) (SAV) et au document
[contenus et SEO](content-and-seo.md) (SEO).

## A. Informations à fournir par Oasis Couleurs (bloquant)

Sans ces informations, les lignes concernées restent masquées sur le site, mais certaines
sont **obligatoires légalement** avant d'ouvrir le site au public.

- [ ] **Mentions légales** (FR, EN, AR) : raison sociale et forme juridique, adresse du siège,
      numéro d'immatriculation, e-mail, téléphone, responsable de la publication.
      *(SEO § 4, point 1)*
- [x] **Hébergeur** dans les mentions légales (FR, EN, AR) : OVH SAS, SAS au capital de
      50 000 000 €, RCS Lille Métropole 424 761 419, 2 rue Kellermann, 59100 Roubaix, France,
      téléphone 1007 (vérifié le 9 décembre 2026 sur https://www.ovhcloud.com/fr/terms-and-conditions/ ;
      le téléphone n'y figure pas, il vient du forum officiel OVHcloud). Si le contrat est
      signé avec une autre entité OVHcloud (ex. OVHcloud Canada), adapter ces lignes.
      Sur un site déjà importé avant cette mise à jour, les recopier dans la page
      *Mentions légales* de chaque langue (l'import ne remplace pas un texte existant).
- [ ] **Politique de confidentialité** (FR, EN, AR) : responsable du traitement et **durée de
      conservation des demandes**. Les demandes ne sont jamais supprimées automatiquement :
      la durée écrite ici est appliquée à la main (SAV § 8). *(SEO § 4, point 2)*
- [ ] **Zone géographique desservie** : à ajouter dans les titres et descriptions SEO de
      l'accueil et des services, dans les trois langues (ADM § 13). *(SEO § 4, point 6)*
- [ ] **Coordonnées** : e-mail, téléphone, adresse, horaires, réseaux sociaux dans
      *Oasis Couleurs > Réglages* ; adresse et horaires traduits dans *Langues > Traductions*.
      *(SEO § 4, point 3)*
- [ ] **Services** : délais, formats livrables, nombre de propositions, produits « à
      confirmer » de l'impression à la demande (ou laisser masqués). *(SEO § 4, point 4)*
- [ ] Logo en haute définition (SVG ou PNG transparent) et icône du site (ADM § 12).
- [ ] Plus aucune page marquée « À compléter » dans *Pages* (pour les pages obligatoires).

## B. Contenus

- [ ] Produits, réalisations et témoignages de démonstration remplacés par de vrais contenus,
      ou masqués / supprimés (*Oasis Couleurs > Contenus de démo*, ADM § 10). *(SEO § 4, point 5)*
- [ ] Aucun prix, délai, chiffre ou avis inventé.
- [ ] Textes anglais et arabes relus par une personne qui maîtrise la langue (recommandé).
- [ ] Images : droits vérifiés, taille raisonnable, **texte alternatif** renseigné (ADM § 11).
- [ ] Demandes de test et comptes de test supprimés (MEL § 5.2).
- [ ] Extensions et thèmes inutiles supprimés en local avant l'export (Hello Dolly, Akismet s'il
      n'est pas utilisé, anciens thèmes par défaut ; garder GeneratePress, Oasis Couleurs et un
      thème Twenty… récent en secours).
- [ ] Style actif choisi dans *Oasis Couleurs > Apparence du site* (ADM § 12).

## C. OVHcloud

- [ ] Domaine `oasiscouleurs.com` **et** `www` associés à l'hébergement, dossier `www` (MEL § 5.4.1).
- [ ] DNS pointés vers l'hébergement ; MX, SPF, DKIM, DMARC en place (MEL § 5.4.2).
- [ ] Certificat SSL Let's Encrypt actif pour les deux noms (MEL § 5.4.3).
- [ ] Base de données créée, identifiants rangés dans un gestionnaire de mots de passe (MEL § 5.4.4).
- [ ] SFTP activé ; FileZilla connecté en **SFTP** (MEL § 5.4.5 et § 5.5).
- [ ] Adresse e-mail d'envoi créée (MEL § 5.4.7).

## D. Transfert et base

- [ ] Paquet préparé (`./scripts/prepare-ovh.sh`) et sauvegarde locale conservée (MEL § 5.3).
- [ ] `.ovhconfig` à la racine, contenu de `www/` envoyé, aucun transfert échoué (MEL § 5.6).
- [ ] `wp-config.php` complété : base, **nouvelles** clés secrètes, préfixe `oc_`, SMTP,
      `PCC_PRIVATE_DIR` (MEL § 5.7). Copie locale supprimée ou rangée en lieu sûr.
- [ ] Base importée ; aucune adresse `localhost` restante (MEL § 5.8).

## E. Mise en service

- [ ] Redirection HTTPS et sans `www` activée dans `.htaccess` et testée (MEL § 5.9.1).
- [ ] Permaliens enregistrés ; pages FR, EN et AR sans erreur 404 (MEL § 5.9.2).
- [ ] FluentSMTP configuré, e-mail de test reçu hors spam (MEL § 5.9.4).
- [ ] Tests du tableau MEL § 5.9.5 réussis (formulaires dans les 3 langues, pièces jointes,
      dossier privé inaccessible, RTL, sélecteur de langue, sitemap, comptes).
- [ ] Demandes créées pendant les tests supprimées.
- [ ] Comptes : mots de passe forts, rôles minimaux, compte administrateur nominatif (pas
      « admin »), e-mail d'administration réel (ADM § 1).

## F. Sauvegardes

- [ ] UpdraftPlus planifié (base quotidienne, fichiers hebdomadaires) vers Google Drive ou
      Dropbox, compte distant protégé par validation en deux étapes (SAV § 2.2).
- [ ] Première sauvegarde complète faite et visible sur le stockage distant.
- [ ] Premier **test de restauration** en local réussi et noté (SAV § 5).

## G. Ouverture au public (en dernier)

- [ ] *Réglages > Lecture* : « Demander aux moteurs de recherche de ne pas indexer ce site »
      **décoché** (MEL § 5.9.3).
- [ ] Contrôle final ordinateur + mobile, FR / EN / AR (MEL § 5.10.1).
- [ ] Google Search Console et Bing Webmaster Tools : site déclaré, `sitemap.xml` envoyé
      (facultatif, conseillé).
- [ ] Procédure de retour arrière relue (MEL § 5.10.2).

Date de mise en ligne : ____________ Vérifiée par : ____________
