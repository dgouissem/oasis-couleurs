# Chartes graphiques des styles du site

*English version: [../en/brand-guidelines.md](../en/brand-guidelines.md)*

Le site propose plusieurs **styles** dans *Oasis Couleurs > Apparence du site* (voir le
[guide d'administration](administration-guide.md), §12). Ce document décrit les trois
chartes complètes : la charte principale **Oasis Couleurs (CMJN)**, issue du logo, et deux
chartes alternatives, **Prestige** et **Nature**. Elles s'activent en un clic, avec un
aperçu privé avant l'activation.

Règles communes à toutes les chartes :

- Le contraste des liens et des boutons avec leur texte est d'au moins **4,5:1** (niveau AA
  des règles d'accessibilité WCAG), ce que vérifient les tests automatiques (`php tests/unit.php`).
- Toutes les polices sont libres (licence SIL OFL) et hébergées sur le site (aucun appel à
  Google Fonts). L'arabe a toujours sa propre police, et la mise en page passe de droite à gauche.
- Le **logo image** (*Personnaliser > Identité du site*) ne change pas d'un style à l'autre.
  Le logo provisoire (palmier dessiné) prend les couleurs du style. Pour un usage durable de
  Prestige ou Nature, prévoir une déclinaison du logo dans ces couleurs (à faire réaliser
  par Oasis Couleurs ; non fournie ici).

## 1. Oasis Couleurs (CMJN), charte principale

Esprit : imprimerie colorée, créative et accessible. Les quatre encres CMJN du logo.

| Rôle | Couleur | Code |
| --- | --- | --- |
| Décor 1 (cyan) | Cyan du logo | `#08A2ED` |
| Décor 2 (magenta) | Magenta du logo | `#F50683` |
| Décor 3 (jaune) | Jaune du logo | `#FAD20F` |
| Texte, pied de page | Noir | `#111111` |
| Boutons | Magenta foncé (texte blanc) | `#C8056B` |
| Liens | Cyan foncé | `#0477B3` |

- Polices : **Inter** (texte et titres), **Noto Sans Arabic** (arabe). Titres gras (750).
- Formes : boutons en pilule, arrondis de 14 px, bande CMJN sous l'en-tête et au-dessus du pied de page.
- Le magenta et le cyan purs ne servent qu'aux décors : trop clairs pour du texte sur fond blanc.

## 2. Prestige (marine et or)

Esprit : impression haut de gamme (papeterie de luxe, faire-part, packaging premium,
dorure). Sobre, élégant, typographie classique.

| Rôle | Couleur | Code | Contraste |
| --- | --- | --- | --- |
| Décor 1 | Bleu acier | `#3D5A80` | – |
| Décor 2 | Bordeaux | `#7A1F3D` | – |
| Décor 3 (titres du pied de page) | Or | `#C9A227` | 6,6:1 sur le marine |
| Texte, pied de page | Marine profond | `#14213D` | 16:1 sur blanc |
| Boutons | Marine (texte blanc) | `#14213D` | 16:1 |
| Liens | Bordeaux | `#7A1F3D` | 10:1 sur blanc |
| Barre d'annonce | Marine (texte blanc) | `#14213D` | 16:1 |

- Polices : titres en **Playfair Display** (empattements, graisse 600), texte en **Inter**,
  arabe en **Noto Kufi Arabic** (style coufique, plus formel).
- Formes : boutons carrés, arrondis de 2 px, pas de bande CMJN.
- Usage : réserver l'or aux petits éléments (titres, filets, icônes), jamais pour du texte
  courant sur fond blanc (contraste 2,4:1 seulement).

## 3. Nature (vert et kraft)

Esprit : impression responsable (papier recyclé, kraft, encres végétales), chaleureuse et
proche. Formes douces, typographie arrondie.

| Rôle | Couleur | Code | Contraste |
| --- | --- | --- | --- |
| Décor 1 | Vert feuille | `#52B788` | – |
| Décor 2 | Terre cuite | `#BC4B2B` | – |
| Décor 3 (titres du pied de page) | Kraft | `#E9C46A` | > 9:1 sur le vert sombre |
| Texte, pied de page | Vert très sombre | `#1B2A24` | 15:1 sur blanc |
| Boutons | Vert forêt (texte blanc) | `#2D6A4F` | 6,4:1 |
| Liens | Vert sapin | `#1D5C46` | 7,9:1 sur blanc |
| Barre d'annonce | Kraft (texte sombre) | `#E9C46A` | > 11:1 |

- Polices : texte en **Nunito** (arrondie, 18 px), titres en **Montserrat** (graisse 700),
  arabe en **Cairo**.
- Formes : boutons en pilule, arrondis de 20 px, pas de bande CMJN.
- Usage : le vert feuille et le kraft servent aux décors et aux fonds, pas au texte sur blanc.
- Ne pas utiliser ce style pour affirmer des engagements écologiques (labels, papiers
  certifiés…) qu'Oasis Couleurs n'aurait pas confirmés : c'est une ambiance visuelle,
  pas une promesse.

## Aperçus

Générés avec un thème parent simplifié (sans GeneratePress) : l'allure générale est juste,
pas chaque détail. [Prestige](../assets/apercu-style-prestige.png) · [Nature, bas de page](../assets/apercu-style-nature.png)

## Modifier ou créer une charte

Dupliquez le style le plus proche, puis modifiez la copie (*Modifier*) : couleurs, polices,
formes, en-tête, pied de page. Un avertissement s'affiche si une couleur rend les liens ou
les boutons difficiles à lire. Exportez le style (fichier `.json`) pour le conserver ou le
reporter sur le site en ligne.
