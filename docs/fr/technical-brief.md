# Note technique – choix des outils (étape 1)

*English version: [../en/technical-brief.md](../en/technical-brief.md)*

Projet : site WordPress d'Oasis Couleurs (oasiscouleurs.com)
Date : 8 décembre 2026
Statut : validée ; étapes 1 à 4 réalisées (mise à jour du 10 décembre 2026, voir ci-dessous)

> **Mise à jour du 10 décembre 2026.** Cette note est le dossier de décision de l'étape 1 ;
> les choix ci-dessous ont tous été appliqués. Depuis : versions actuelles du thème enfant
> 0.4.0 et de l'extension 0.4.1 ; polices retenues Inter et Noto Sans Arabic (plus cinq
> polices libres au choix dans les styles, voir [chartes graphiques](brand-guidelines.md)) ;
> couleurs, polices et options d'en-tête et de pied de page modifiables dans
> *Oasis Couleurs > Apparence du site* ([extension et thème](plugin-and-theme.md)) ;
> FluentSMTP retenu pour les e-mails (§ 8). Points encore ouverts : voir § 13.

Cette note confirme les outils retenus et explique pourquoi. Chaque outil est
gratuit et sous licence libre (GPL). Les versions et licences ont été relevées
le 8 décembre 2026 sur les pages officielles (wordpress.org, fichiers d'en-tête
des thèmes et extensions) ; elles seront re-vérifiées au moment de l'installation.

## 1. Résumé des choix

| Besoin | Outil retenu | Licence | Version relevée | Payant indispensable ? |
|---|---|---|---|---|
| CMS | WordPress 7.x (dernière version stable) | GPLv2+ | 7.1 (7.2 annoncée pour le 8 déc. 2026) | Non |
| Base de données | MariaDB 11.8 LTS en local, MySQL/MariaDB chez OVHcloud | GPLv2 | 11.8 LTS | Non |
| PHP | 8.4 recommandé (8.1 minimum pour notre code) | PHP License | — | Non |
| Thème parent | GeneratePress (version gratuite) | GPLv2+ | 3.6.1 | Non (GP Premium non utilisé) |
| Thème enfant | `oasis-couleurs` (ce dépôt) | GPLv2+ | 0.1.0 (0.4.0 au 10 déc.) | — |
| Extension métier | `printing-company-core` (ce dépôt) | GPLv2+ | 0.1.0 (0.4.1 au 10 déc.) | — |
| Multilingue FR/EN/AR | Polylang (gratuit) | GPLv3+ | 3.9.3 | Non |
| SEO | The SEO Framework (gratuit) | GPL | 5.2.3 | Non |
| Formulaires + anti-spam | Développés dans `printing-company-core` | GPLv2+ | — | Non |
| Sauvegardes / migration | UpdraftPlus (gratuit) | GPLv3+ | 1.26.16 | Non |
| Envoi des e-mails (SMTP) | FluentSMTP (gratuit, sans version payante) — choisi à l'étape 4 | open source, compatible GPL (exigé par wordpress.org) | 2.5.0 | Non |
| Remplacement d'adresses sans ligne de commande | Better Search Replace (gratuit), seulement pendant la migration | open source, compatible GPL | 1.4.11 | Non |
| Transfert de fichiers | FileZilla Client | GPLv2+ | — | Non |
| Polices | Polices libres auto-hébergées (licence SIL OFL) | OFL 1.1 | — | Non |

## 2. Thème parent : GeneratePress (gratuit)

- **Licence vérifiée** : en-tête `style.css` : « GNU General Public License v2 or later ».
- **Fiche wordpress.org** : version 3.6.1, 500 000+ installations actives,
  WordPress 6.5+ et PHP 7.4+, étiquette « RTL language support ».
- **Pourquoi** : thème très léger, compatible Gutenberg, maintenu depuis
  longtemps, prise en charge RTL native (utile pour l'arabe). La version
  gratuite suffit : la mise en page spécifique sera faite dans le thème enfant
  et avec les blocs natifs de WordPress.
- **Ce qu'on n'utilise pas** : GP Premium et GenerateBlocks Pro (payants).
- **Alternatives écartées** : Kadence et Astra (gratuits, GPL) sont aussi
  valables, mais poussent davantage vers leurs offres payantes et chargent plus
  d'options dont on n'a pas besoin. Ce choix peut être revu si vous préférez.

Règle : on ne modifie jamais le thème parent ni le cœur WordPress. Tout passe
par le thème enfant et l'extension.

## 3. Multilingue : Polylang (gratuit)

- **Licence vérifiée** : readme : « GPLv3 or later ».
- **Fiche wordpress.org** : version 3.9.3, 900 000+ installations actives,
  testé jusqu'à WordPress 7.2, WordPress 6.8+ et PHP 7.4+.
- **Ce que la version gratuite couvre (vérifié sur la fiche)** :
  - traduction des pages, articles, médias, menus, **types de contenus et
    taxonomies personnalisés** (donc services, produits, réalisations, témoignages) ;
  - **langues RTL prises en charge** (arabe) : WordPress passe alors en
    `dir="rtl"` et `lang="ar"` ;
  - sélecteur de langue en bloc, widget ou élément de menu (pour l'en-tête) ;
  - traduction de chaînes (textes du footer, coordonnées, etc.) ;
  - une langue par URL (`/en/`, `/ar/`), avec balises `hreflang` (à confirmer
    sur l'installation locale à l'étape 3).
- **Limites de la version gratuite (vérifiées) et comment on les contourne** :
  - *Pas de traduction des slugs de base des types de contenus* (ex. `/ar/services/…`
    garde « services ») : acceptable ; les titres et slugs de chaque fiche restent
    traduisibles.
  - *Pas de duplication automatique d'une page vers sa traduction* : les
    traductions seront créées par script WP-CLI à l'étape 3, puis restent éditables.
  - *Pas de traduction automatique DeepL* : non nécessaire, les textes FR/EN/AR
    sont fournis dans le cahier des charges.
- **Alternative écartée** : TranslatePress gratuit ne permet qu'**une seule
  langue de traduction** (site bilingue) ; il faudrait l'add-on payant pour avoir
  FR + EN + AR. WPML est payant.

## 4. SEO : The SEO Framework (gratuit)

- **Fiche wordpress.org** : version 5.2.3, 200 000+ installations actives,
  WordPress 7.0+, PHP 7.4+.
- **Couvre** : titres et méta-descriptions par page, sitemap XML (intégré aux
  sitemaps WordPress), données structurées Schema.org (JSON-LD), balises
  canoniques, robots.txt. Polylang est listé parmi les extensions de traduction
  compatibles.
- **Pourquoi** : léger, sans publicité ni « upsell » dans l'administration,
  toutes les fonctions utiles dans la version gratuite.
- **Alternative** : Yoast SEO gratuit, explicitement compatible avec Polylang,
  reste un plan B si l'intégration pose problème à l'étape 3.
- `hreflang` est géré par Polylang, pas par l'extension SEO.

## 5. Formulaires (devis, contact) et anti-spam

**Choix : développés dans `printing-company-core`, sans extension de formulaires.**

Raisons :
- le cahier des charges demande d'**enregistrer les demandes en base** avec des
  **statuts** (Nouvelle, En cours, En attente, Traitée, Archivée), un tableau de
  bord et le **préremplissage** depuis un produit. Les extensions gratuites
  courantes (ex. Contact Form 7) n'enregistrent pas les envois, ou réservent ces
  fonctions à leur version payante ;
- la sécurité des pièces jointes doit être maîtrisée de bout en bout.

Sécurité prévue (étape 2) :
- nonces WordPress, validation et échappement côté serveur, requêtes préparées ;
- pièces jointes : liste blanche d'extensions **et** contrôle du type MIME réel,
  taille maximale, noms de fichiers aléatoires, stockage dans un dossier privé
  non accessible par URL, téléchargement réservé aux administrateurs ;
- anti-spam **sans service externe** : champ piège (honeypot), délai minimal de
  remplissage, limitation du nombre d'envois par adresse IP (IP hachée, RGPD).
  Pas de reCAPTCHA : c'est un service Google qui dépose des cookies et
  transfère des données hors UE.
- case de consentement RGPD avec lien vers la politique de confidentialité.

Antispam Bee a été étudié : il ne protège que les commentaires et pas les
formulaires (selon sa FAQ). Il n'est donc pas retenu.

## 6. Champs personnalisés

Champs déclarés avec l'API native de WordPress (`register_post_meta`, meta boxes
et panneaux Gutenberg), sans ACF. Une dépendance de moins à maintenir, et tout
reste dans l'extension métier.

## 7. Sauvegardes et migration : UpdraftPlus (gratuit)

- **Licence vérifiée** : GNU GPL v3 or later. Version 1.26.16, testé jusqu'à WordPress 7.2.
- **Gratuit** : sauvegardes manuelles ou planifiées, envoi vers Google Drive,
  Dropbox, S3, FTP ou e-mail, restauration, migration avec remplacement d'URL
  compatible avec les données sérialisées.
- **Payant (non nécessaire)** : sauvegarde avant mise à jour, SFTP, sauvegardes
  incrémentales, etc.
- Complété par les sauvegardes de l'hébergement OVHcloud et par des exports
  manuels de la base (phpMyAdmin) : voir [sauvegarde et maintenance](backup-and-maintenance.md).
- La mise en ligne initiale n'utilise pas UpdraftPlus : `scripts/prepare-ovh.sh`
  remplace les adresses avec WP-CLI (`wp search-replace`, compatible données
  sérialisées) ; Better Search Replace (gratuit, open source) sert de solution
  sans ligne de commande. Voir [mise en ligne](ovhcloud-deployment.md).

## 8. E-mails

Les notifications utilisent `wp_mail()`. En local, elles sont capturées par
Mailpit (rien ne part réellement). En production, l'envoi passera par la
messagerie OVHcloud en SMTP (`smtp.mail.ovh.net`, port 465 SSL) avec
**FluentSMTP** (open source, entièrement gratuite, sans version payante, testée
jusqu'à WordPress 7.2, version 2.5.0 en décembre 2026). Les identifiants SMTP
sont lus dans `wp-config.php` (constantes `FLUENTMAIL_SMTP_USERNAME` /
`FLUENTMAIL_SMTP_PASSWORD`), jamais stockés en base. WP Mail SMTP (version
gratuite d'un produit payant) reste un plan B. Voir
[mise en ligne, § 5.9.4](ovhcloud-deployment.md#594-notifications-e-mail-fluentsmtp).

## 9. Polices et identité visuelle

- Palette de marque relevée sur le logo : cyan `#08A2ED`, magenta `#F50683`,
  jaune `#FAD20F`, noir `#111111`, avec des neutres. Ces valeurs sont des valeurs
  par défaut, modifiables depuis l'administration (étape 2).
- Polices libres (SIL Open Font License) **hébergées sur le site**, pas chargées
  depuis Google Fonts (RGPD). Une police latine moderne et une police arabe
  compatible (famille Noto Sans Arabic ou équivalent) seront choisies à l'étape 2.
- Logo fourni : `assets/brand/logo-oasis-couleurs.jpg`. Une version vectorielle
  ou PNG transparente serait idéale pour l'en-tête et le favicon.

## 10. Environnements

| Environnement | Où | `WP_ENVIRONMENT_TYPE` | Indexation |
|---|---|---|---|
| Local | Docker (fourni) ou XAMPP | `local` | Non |
| Préproduction | Sous-domaine OVHcloud (ex. `preprod.oasiscouleurs.com`), protégé par mot de passe | `staging` | Non |
| Production | `https://oasiscouleurs.com` sur OVHcloud | `production` | Oui |

Les identifiants (base, SMTP, sel WordPress) ne sont jamais dans Git : `.env`
en local, `wp-config.php` sur le serveur.

## 11. Architecture du dépôt

```
assets/brand/                     logo et palette
config/                           réglages PHP et mu-plugins du local
docs/fr/                          documentation en français (référence) : cette note, installation, déploiement…
docs/en/                          versions anglaises, mêmes noms de fichiers
docs/assets/                      captures d'écran utilisées par la documentation
scripts/bootstrap.sh              installation automatique en local (WP-CLI)
wp-content/themes/oasis-couleurs/ thème enfant
wp-content/plugins/printing-company-core/ extension métier
docker-compose.yml                environnement local
```

Seul notre code est versionné. Le cœur WordPress, GeneratePress et les
extensions tierces sont installés par `scripts/bootstrap.sh` (ou à la main sous
XAMPP) et ne sont jamais modifiés.

## 12. Évolutions futures sans dépendance payante

Boutique et paiement en ligne : WooCommerce (GPL, gratuit) s'ajoutera
naturellement. Espace client, suivi de commandes et devis automatisés pourront
s'appuyer sur les types de contenus et le module de devis de
`printing-company-core`.

## 13. Points à confirmer

1. GeneratePress comme thème parent (ou préférez-vous Kadence / Astra ?). *Appliqué :
   GeneratePress est utilisé depuis l'étape 2.*
2. Zone géographique desservie (pour le SEO local et le fuseau horaire du site). *Toujours ouvert.*
3. Disponibilité d'un logo vectoriel (SVG/AI/PDF) ou PNG transparent. *Toujours ouvert.*
4. Offre d'hébergement OVHcloud retenue (pour la version de PHP et les limites d'envoi). *Toujours ouvert.*

## Sources

- GeneratePress : https://wordpress.org/themes/generatepress/
- Polylang : https://wordpress.org/plugins/polylang/ et https://wordpress.org/plugins/polylang/faq/
- TranslatePress : https://wordpress.org/plugins/translatepress-multilingual/
- The SEO Framework : https://wordpress.org/plugins/autodescription/
- Antispam Bee : https://wordpress.org/plugins/antispam-bee/
- UpdraftPlus : https://wordpress.org/plugins/updraftplus/
- Environnement serveur WordPress : https://make.wordpress.org/hosting/handbook/server-environment/
